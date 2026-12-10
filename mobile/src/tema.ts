import { Platform } from 'react-native';
import { localeAtual } from './i18n';

/** Cores e medidas da app (as mesmas do site: casas alentejanas). */
export const cores = {
  cal: '#FBF8F1',
  branco: '#FFFFFF',
  azul: '#1D4E9E',
  azulEscuro: '#13336A',
  ocre: '#E0A526',
  ocreEscuro: '#9A6A0C',   // texto ocre sobre fundo claro
  barro: '#B5532F',
  texto: '#24221F',
  cinza: '#6E6A63',
  linha: '#E8E2D4',
  verde: '#2E7D50',
  erro: '#C0392B',
  paisBase: '#E4DFD3',
};

export const raio = { pequeno: 8, medio: 14, grande: 20 };
/** Títulos em Fraunces 500, como no site. Sem fontWeight: no Android a letra já traz o peso. */
export const titulo = { fontFamily: 'Fraunces_500Medium', fontWeight: 'normal' as const };
export const mono = Platform.select({ ios: 'Menlo', default: 'monospace' });
export const numeros = { fontVariant: ['tabular-nums' as const] };   // algarismos alinhados
export const espaco = (n: number) => n * 4;

export const sombra = {
  shadowColor: '#13336A',
  shadowOpacity: 0.12,
  shadowRadius: 14,
  shadowOffset: { width: 0, height: 6 },
  elevation: 4,
};

/** Formata euros à portuguesa: 1234.5 -> "1 234,50 €" */
export function euros(v: number): string {
  if (localeAtual() !== 'pt-PT') return '€' + v.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  return v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' €';
}

/** Hora local de um aeroporto a partir de uma data ISO UTC. */
export function horaLocal(iso: string, fuso?: string, opcoes: Intl.DateTimeFormatOptions = { hour: '2-digit', minute: '2-digit' }): string {
  try {
    return new Intl.DateTimeFormat(localeAtual(), { ...opcoes, timeZone: fuso }).format(new Date(iso));
  } catch {
    return new Date(iso).toLocaleTimeString(localeAtual(), { hour: '2-digit', minute: '2-digit' });
  }
}

export function dataCurta(iso: string, fuso?: string): string {
  return horaLocal(iso, fuso, { day: '2-digit', month: 'short' });
}

export function pontos(n: number): string {
  return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, localeAtual() === 'pt-PT' ? ' ' : ',');
}
