/**
 * Leitura de cartões NFC (tags NTAG brancas) com react-native-nfc-manager.
 * Só lemos o UID do cartão: o servidor sabe que cartão é e qual o saldo fictício.
 * Na Expo Go / emulador o módulo nativo não existe: nfcDisponivel() devolve false
 * e a app oferece um botão de simulação (só em desenvolvimento).
 */
type NfcModulo = typeof import('react-native-nfc-manager');

let modulo: NfcModulo | null = null;
try {
  // require dinâmico: não rebenta se o módulo nativo não estiver na build (Expo Go)
  // eslint-disable-next-line @typescript-eslint/no-require-imports
  modulo = require('react-native-nfc-manager') as NfcModulo;
} catch {
  modulo = null;
}

let iniciado = false;

export async function nfcDisponivel(): Promise<{ suportado: boolean; ligado: boolean }> {
  if (!modulo) return { suportado: false, ligado: false };
  try {
    const NfcManager = modulo.default;
    const suportado = await NfcManager.isSupported();
    if (!suportado) return { suportado: false, ligado: false };
    if (!iniciado) {
      await NfcManager.start();
      iniciado = true;
    }
    return { suportado: true, ligado: await NfcManager.isEnabled() };
  } catch {
    return { suportado: false, ligado: false };
  }
}

/** Espera que um cartão seja aproximado e devolve o UID em hexadecimal maiúsculo (ex.: "04A1B2C3D4E580"). */
export async function lerUidCartao(): Promise<string> {
  if (!modulo) throw new Error('NFC indisponível nesta build.');
  const NfcManager = modulo.default;
  const { NfcTech } = modulo;
  try {
    await NfcManager.requestTechnology([NfcTech.NfcA, NfcTech.MifareUltralight, NfcTech.Ndef]);
    const tag = await NfcManager.getTag();
    const id = tag?.id;
    if (!id) throw new Error('Não foi possível ler o cartão.');
    return String(id).replace(/[^0-9a-f]/gi, '').toUpperCase();
  } finally {
    NfcManager.cancelTechnologyRequest().catch(() => {});
  }
}

export function cancelarLeitura() {
  modulo?.default.cancelTechnologyRequest().catch(() => {});
}
