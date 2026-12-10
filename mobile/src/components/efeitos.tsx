/**
 * Efeitos reutilizáveis, feitos só com Animated + react-native-svg (correm no Expo Go).
 * Regra: movimento só quando explica alguma coisa. Uma curva (ease-out), durações curtas.
 *
 *  - Entrada          → o conteúdo principal aparece com um fade curto e sobe 8 px (pouco atraso entre itens).
 *  - MolduraBrilhante → cartão escuro com contorno fino (aviso de bordo, cartão NFC). Estático.
 *  - Cupao            → código com recorte picotado, como um bilhete de papel.
 *  - BotaoSegurar     → "mantém premido para confirmar", com barra a encher e vibração.
 *  - Contador         → número que conta até ao valor final (mostra a mudança).
 *  - BarraAnimada     → barra de progresso que enche uma vez.
 *  - Salto            → o visto de sucesso aparece (escala curta, sem ressalto).
 */
import * as Haptics from 'expo-haptics';
import React, { useEffect, useRef, useState } from 'react';
import { Animated, Easing, Pressable, StyleSheet, Text, TextStyle, View, ViewStyle } from 'react-native';
import { cores, raio } from '../tema';
import { useIdioma } from '../i18n';

/* ------------------------------------------------------------------ Entrada */
export const SAIDA = Easing.bezier(0.2, 0.8, 0.2, 1);   // a única curva da app

export function Entrada({ indice = 0, children, estilo }: { indice?: number; children: React.ReactNode; estilo?: ViewStyle }) {
  const v = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    Animated.timing(v, { toValue: 1, duration: 240, delay: Math.min(indice, 5) * 40, easing: SAIDA, useNativeDriver: true }).start();
  }, [v, indice]);
  return (
    <Animated.View style={[estilo, {
      opacity: v,
      transform: [{ translateY: v.interpolate({ inputRange: [0, 1], outputRange: [8, 0] }) }],
    }]}>
      {children}
    </Animated.View>
  );
}

/* ---------------------------------------------- MolduraBrilhante (cartão escuro) */
export function MolduraBrilhante({ children, r = raio.grande, fundo = cores.azulEscuro, estilo }: {
  children: React.ReactNode; r?: number; espessura?: number; fundo?: string; estilo?: ViewStyle; velocidade?: number;
}) {
  return (
    <View style={[{ borderRadius: r, backgroundColor: fundo, borderWidth: 1, borderColor: 'rgba(255,255,255,0.12)', overflow: 'hidden' }, estilo]}>
      {children}
    </View>
  );
}

/* -------------------------------------------------------------------- Cupao */
export function Cupao({ destaque, legenda, children, cor = cores.ocre, apagado, fundo = cores.cal }: {
  destaque: string; legenda?: string; children: React.ReactNode; cor?: string; apagado?: boolean; fundo?: string;
}) {
  const STUB = 92;
  return (
    <View style={[est.cupao, apagado && { opacity: 0.45 }]}>
      <View style={[est.cupaoStub, { width: STUB, backgroundColor: apagado ? '#CFC8B9' : cor }]}>
        <Text style={est.cupaoDestaque} numberOfLines={1} adjustsFontSizeToFit>{destaque}</Text>
        {legenda ? <Text style={est.cupaoLegenda}>{legenda}</Text> : null}
      </View>
      <View style={est.cupaoCorpo}>{children}</View>
      {/* recortes em meia-lua na linha do picotado */}
      <View style={[est.recorte, { left: STUB - 9, top: -9, backgroundColor: fundo }]} />
      <View style={[est.recorte, { left: STUB - 9, bottom: -9, backgroundColor: fundo }]} />
      <View style={[est.picotado, { left: STUB - 1 }]} />
    </View>
  );
}

/* ------------------------------------------------------------- BotaoSegurar */
export function BotaoSegurar({ titulo, tituloAPremir, aoConfirmar, duracao = 1100, desativado, aCarregar }: {
  titulo: string; tituloAPremir?: string; aoConfirmar: () => void; duracao?: number; desativado?: boolean; aCarregar?: boolean;
}) {
  const { t } = useIdioma();
  const p = useRef(new Animated.Value(0)).current;
  const [aPremir, setAPremir] = useState(false);
  const feito = useRef(false);

  function comecar() {
    if (desativado || aCarregar) return;
    feito.current = false;
    setAPremir(true);
    Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light).catch(() => {});
    Animated.timing(p, { toValue: 1, duration: duracao, easing: Easing.linear, useNativeDriver: true }).start(({ finished }) => {
      if (!finished) return;
      feito.current = true;
      setAPremir(false);
      Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success).catch(() => {});
      aoConfirmar();
      Animated.timing(p, { toValue: 0, duration: 200, easing: SAIDA, useNativeDriver: true }).start();
    });
  }
  function largar() {
    if (feito.current) return;
    setAPremir(false);
    Animated.timing(p, { toValue: 0, duration: 200, easing: SAIDA, useNativeDriver: true }).start();
  }

  return (
    <Pressable onPressIn={comecar} onPressOut={largar} disabled={desativado || aCarregar} accessibilityRole="button"
      accessibilityHint={t('segurar.dica')}
      style={[est.segurar, (desativado) && { opacity: 0.5 }]}>
      <Animated.View style={[est.segurarEnche, { transformOrigin: 'left', transform: [{ scaleX: p }] }]} />
      <Text style={est.segurarTexto}>{aCarregar ? t('segurar.confirmar') : aPremir ? tituloAPremir ?? t('segurar.continua') : titulo}</Text>
      {!aCarregar && !aPremir && <Text style={est.segurarDica}>{t('segurar.mantem')}</Text>}
    </Pressable>
  );
}

/* ----------------------------------------------------------------- Contador */
export function Contador({ valor, formatar = (n: number) => String(n), estilo, duracao = 900 }: {
  valor: number; formatar?: (n: number) => string; estilo?: TextStyle | TextStyle[]; duracao?: number;
}) {
  const v = useRef(new Animated.Value(0)).current;
  const [mostrado, setMostrado] = useState(0);
  useEffect(() => {
    const id = v.addListener(({ value }) => setMostrado(Math.round(value)));
    Animated.timing(v, { toValue: valor, duration: duracao, easing: SAIDA, useNativeDriver: false }).start();
    return () => v.removeListener(id);
  }, [v, valor, duracao]);
  return <Text style={estilo}>{formatar(mostrado)}</Text>;
}

/* ---------------------------------------------------------- BarraAnimada */
export function BarraAnimada({ progresso, cor = '#fff', fundo = 'rgba(255,255,255,0.3)', altura = 8 }: { progresso: number; cor?: string; fundo?: string; altura?: number }) {
  const v = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    Animated.timing(v, { toValue: progresso, duration: 700, delay: 120, easing: SAIDA, useNativeDriver: true }).start();
  }, [v, progresso]);
  return (
    <View style={{ height: altura, backgroundColor: fundo, borderRadius: altura / 2, overflow: 'hidden', marginVertical: 10 }}>
      <Animated.View style={{ height: altura, width: '100%', backgroundColor: cor, borderRadius: altura / 2, transformOrigin: 'left', transform: [{ scaleX: v }] }} />
    </View>
  );
}

/* ------------------------------------------------------------------ Salto */
/** O visto de sucesso aparece: fade + escala curta, sem ressalto. */
export function Salto({ children }: { children: React.ReactNode }) {
  const v = useRef(new Animated.Value(0)).current;
  useEffect(() => { Animated.timing(v, { toValue: 1, duration: 200, easing: SAIDA, useNativeDriver: true }).start(); }, [v]);
  return <Animated.View style={{ opacity: v, transform: [{ scale: v.interpolate({ inputRange: [0, 1], outputRange: [0.92, 1] }) }] }}>{children}</Animated.View>;
}

const est = StyleSheet.create({
  cupao: { flexDirection: 'row', backgroundColor: '#fff', borderRadius: 16, marginBottom: 10, borderWidth: 1, borderColor: cores.linha, overflow: 'hidden', minHeight: 84 },
  cupaoStub: { borderTopLeftRadius: 15, borderBottomLeftRadius: 15, alignItems: 'center', justifyContent: 'center', padding: 8 },
  cupaoDestaque: { fontSize: 22, fontWeight: '600', color: cores.texto },
  cupaoLegenda: { fontSize: 12, color: cores.texto, opacity: 0.75 },
  cupaoCorpo: { flex: 1, padding: 14, paddingLeft: 18, justifyContent: 'center' },
  recorte: { position: 'absolute', width: 18, height: 18, borderRadius: 9, borderWidth: 1, borderColor: cores.linha },
  picotado: { position: 'absolute', top: 12, bottom: 12, width: 0, borderLeftWidth: 2, borderStyle: 'dashed', borderColor: cores.linha },
  segurar: { borderRadius: raio.medio, minHeight: 56, backgroundColor: cores.azulEscuro, overflow: 'hidden', alignItems: 'center', justifyContent: 'center' },
  segurarEnche: { position: 'absolute', left: 0, top: 0, bottom: 0, right: 0, backgroundColor: cores.azul },
  segurarTexto: { color: '#fff', fontSize: 16, fontWeight: '600' },
  segurarDica: { color: 'rgba(255,255,255,0.65)', fontSize: 11, marginTop: 1 },
});
