/** Estado da sessão (contexto React): utilizador atual, entrar, registar, sair. */
import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import Constants from 'expo-constants';
import { api, definirAoTerminarSessao, tokens } from './api';
import type { Utilizador } from './tipos';

interface RespostaLogin { access_token: string; refresh_token: string; utilizador: Utilizador }

interface Ctx {
  utilizador: Utilizador | null;
  aCarregar: boolean;
  entrar: (email: string, password: string) => Promise<void>;
  registar: (dados: Record<string, string>) => Promise<void>;
  sair: () => Promise<void>;
  atualizar: () => Promise<void>;
}

const AuthCtx = createContext<Ctx | null>(null);
const dispositivo = () => `App Android · ${Constants.deviceName ?? 'telemóvel'}`;

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [utilizador, setUtilizador] = useState<Utilizador | null>(null);
  const [aCarregar, setACarregar] = useState(true);

  const atualizar = useCallback(async () => {
    const d = await api<{ utilizador: Utilizador }>('eu');
    setUtilizador(d.utilizador);
  }, []);

  useEffect(() => {
    definirAoTerminarSessao(() => setUtilizador(null));
    (async () => {
      try {
        if (await tokens.carregar()) await atualizar();
      } catch {
        await tokens.apagar();
      } finally {
        setACarregar(false);
      }
    })();
  }, [atualizar]);

  const entrar = useCallback(async (email: string, password: string) => {
    const d = await api<RespostaLogin>('auth/login', { metodo: 'POST', semAuth: true, corpo: { email, password, dispositivo: dispositivo() } });
    await tokens.guardar(d.access_token, d.refresh_token);
    setUtilizador(d.utilizador);
  }, []);

  const registar = useCallback(async (dados: Record<string, string>) => {
    const d = await api<RespostaLogin>('auth/registo', { metodo: 'POST', semAuth: true, corpo: { ...dados, dispositivo: dispositivo() } });
    await tokens.guardar(d.access_token, d.refresh_token);
    setUtilizador(d.utilizador);
  }, []);

  const sair = useCallback(async () => {
    const rt = await tokens.refresh();
    if (rt) await api('auth/logout', { metodo: 'POST', semAuth: true, corpo: { refresh_token: rt } }).catch(() => {});
    await tokens.apagar();
    setUtilizador(null);
  }, []);

  const valor = useMemo(() => ({ utilizador, aCarregar, entrar, registar, sair, atualizar }), [utilizador, aCarregar, entrar, registar, sair, atualizar]);
  return <AuthCtx.Provider value={valor}>{children}</AuthCtx.Provider>;
}

export function useAuth(): Ctx {
  const c = useContext(AuthCtx);
  if (!c) throw new Error('useAuth fora do AuthProvider');
  return c;
}
