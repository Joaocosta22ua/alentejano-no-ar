/**
 * Cliente da API REST.
 * - Tokens guardados no SecureStore (Android Keystore) — nunca em AsyncStorage.
 * - Envia o JWT em "Authorization: Bearer".
 * - Se a resposta for 401, tenta UMA vez renovar com o refresh token (rotação) e repete o pedido.
 */
import * as SecureStore from 'expo-secure-store';
import { t, traduzirServidor } from './i18n';

export const API_URL = process.env.EXPO_PUBLIC_API_URL ?? 'http://10.0.2.2:8000/api/v1/index.php?r=';

const CHAVE_ACCESS = 'ana_access_token';
const CHAVE_REFRESH = 'ana_refresh_token';

let accessEmMemoria: string | null = null;
let aoTerminarSessao: (() => void) | null = null;
let refreshEmCurso: Promise<boolean> | null = null;

export class ErroApi extends Error {
  constructor(public estado: number, public codigo: string, mensagem: string, public campos?: Record<string, string>) {
    super(traduzirServidor(mensagem));
    if (campos) this.campos = Object.fromEntries(Object.entries(campos).map(([k, v]) => [k, traduzirServidor(v)]));
  }
}

export const tokens = {
  async guardar(access: string, refresh: string) {
    accessEmMemoria = access;
    await SecureStore.setItemAsync(CHAVE_ACCESS, access);
    await SecureStore.setItemAsync(CHAVE_REFRESH, refresh);
  },
  async carregar(): Promise<boolean> {
    accessEmMemoria = await SecureStore.getItemAsync(CHAVE_ACCESS);
    return !!(await SecureStore.getItemAsync(CHAVE_REFRESH));
  },
  async refresh() {
    return SecureStore.getItemAsync(CHAVE_REFRESH);
  },
  async apagar() {
    accessEmMemoria = null;
    await SecureStore.deleteItemAsync(CHAVE_ACCESS);
    await SecureStore.deleteItemAsync(CHAVE_REFRESH);
  },
};

/** Chamado pelo AuthProvider para voltar ao login quando a sessão acaba. */
export function definirAoTerminarSessao(fn: () => void) {
  aoTerminarSessao = fn;
}

function montarUrl(caminho: string, query?: Record<string, string | number>): string {
  let url = API_URL + caminho;
  if (query) {
    const q = Object.entries(query).map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(String(v))}`).join('&');
    url += (url.includes('?') ? '&' : '?') + q;
  }
  return url;
}

async function renovar(): Promise<boolean> {
  // Vários pedidos ao mesmo tempo partilham a mesma renovação
  if (!refreshEmCurso) {
    refreshEmCurso = (async () => {
      const rt = await tokens.refresh();
      if (!rt) return false;
      const r = await fetch(montarUrl('auth/refresh'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ refresh_token: rt }),
      }).catch(() => null);
      if (!r || !r.ok) return false;
      const d = await r.json();
      await tokens.guardar(d.access_token, d.refresh_token);
      return true;
    })().finally(() => setTimeout(() => (refreshEmCurso = null), 0));
  }
  return refreshEmCurso;
}

interface Opcoes {
  metodo?: 'GET' | 'POST';
  corpo?: unknown;
  query?: Record<string, string | number>;
  semAuth?: boolean;
}

export async function api<T>(caminho: string, op: Opcoes = {}, tentativa = 0): Promise<T> {
  const cabecalhos: Record<string, string> = { Accept: 'application/json' };
  if (op.corpo !== undefined) cabecalhos['Content-Type'] = 'application/json';
  if (!op.semAuth && accessEmMemoria) cabecalhos.Authorization = `Bearer ${accessEmMemoria}`;

  let resp: Response;
  try {
    resp = await fetch(montarUrl(caminho, op.query), {
      method: op.metodo ?? 'GET',
      headers: cabecalhos,
      body: op.corpo !== undefined ? JSON.stringify(op.corpo) : undefined,
    });
  } catch (e) {
    if (__DEV__) console.warn(`[api] falhou ${montarUrl(caminho, op.query)}: ${String(e)}`);
    throw new ErroApi(0, 'sem_ligacao', t('api.sem_ligacao'));
  }

  if (resp.status === 401 && !op.semAuth && tentativa === 0) {
    if (await renovar()) return api<T>(caminho, op, 1);
    await tokens.apagar();
    aoTerminarSessao?.();
    throw new ErroApi(401, 'sessao_expirada', t('api.sessao_expirada'));
  }

  const dados = await resp.json().catch(() => null);
  if (!resp.ok) {
    const e = dados?.erro ?? {};
    throw new ErroApi(resp.status, e.codigo ?? 'erro', e.mensagem ?? t('comum.erro'), e.campos);
  }
  return dados as T;
}
