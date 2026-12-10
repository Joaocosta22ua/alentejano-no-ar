/** Componentes base reutilizados em todos os ecrãs. */
import React, { useRef } from 'react';
import { ActivityIndicator, Animated, Pressable, StyleSheet, Text, TextInput, TextInputProps, View, ViewStyle } from 'react-native';
import { cores, raio, titulo as letraTitulo } from '../tema';
import { useIdioma } from '../i18n';

export function Botao({ titulo, onPress, variante = 'ocre', desativado, aCarregar, estilo }: {
  titulo: string; onPress: () => void; variante?: 'ocre' | 'azul' | 'contorno' | 'perigo';
  desativado?: boolean; aCarregar?: boolean; estilo?: ViewStyle;
}) {
  const fundo = { ocre: cores.ocre, azul: cores.azul, contorno: 'transparent', perigo: cores.erro }[variante];
  const cor = variante === 'ocre' ? cores.texto : variante === 'contorno' ? cores.azul : cores.branco;
  const escala = useRef(new Animated.Value(1)).current;
  const mola = (v: number) => Animated.timing(escala, { toValue: v, duration: 100, useNativeDriver: true }).start();
  return (
    <Animated.View style={[{ transform: [{ scale: escala }] }, estilo?.alignSelf ? { alignSelf: estilo.alignSelf } : null]}>
      <Pressable
        accessibilityRole="button"
        onPress={onPress}
        onPressIn={() => mola(0.97)}
        onPressOut={() => mola(1)}
        disabled={desativado || aCarregar}
        style={({ pressed }) => [
          s.botao,
          { backgroundColor: fundo, opacity: desativado ? 0.5 : pressed ? 0.9 : 1 },
          variante === 'contorno' && { borderWidth: 1.5, borderColor: cores.azul },
          estilo,
        ]}>
        {aCarregar ? <ActivityIndicator color={cor} /> : <Text style={[s.botaoTexto, { color: cor }]}>{titulo}</Text>}
      </Pressable>
    </Animated.View>
  );
}

export function Cartao({ children, estilo }: { children: React.ReactNode; estilo?: ViewStyle }) {
  return <View style={[s.cartao, estilo]}>{children}</View>;
}

export function Campo({ rotulo, erro, ...props }: TextInputProps & { rotulo: string; erro?: string }) {
  return (
    <View style={{ marginBottom: 14 }}>
      <Text style={s.rotulo}>{rotulo}</Text>
      <TextInput placeholderTextColor="#A39E93" style={[s.input, erro ? { borderColor: cores.erro } : null]} {...props} />
      {erro ? <Text style={s.erroCampo}>{erro}</Text> : null}
    </View>
  );
}

export function Titulo({ children }: { children: React.ReactNode }) {
  return <Text style={s.titulo}>{children}</Text>;
}

export function ACarregar({ texto }: { texto?: string }) {
  const { t } = useIdioma();
  return (
    <View style={s.centro}>
      <ActivityIndicator size="large" color={cores.azul} />
      <Text style={{ color: cores.cinza, marginTop: 10 }}>{texto ?? t('comum.a_carregar')}</Text>
    </View>
  );
}

export function Aviso({ texto, tipo = 'erro' }: { texto: string; tipo?: 'erro' | 'sucesso' | 'info' }) {
  const c = { erro: ['#FBE3E0', '#8A2A1F'], sucesso: ['#DFF3E6', '#1E6B3D'], info: ['#E6EEFA', cores.azulEscuro] }[tipo];
  return <View style={[s.aviso, { backgroundColor: c[0] }]}><Text style={{ color: c[1] }}>{texto}</Text></View>;
}

export const s = StyleSheet.create({
  botao: { borderRadius: raio.medio, paddingVertical: 14, paddingHorizontal: 18, alignItems: 'center', justifyContent: 'center', minHeight: 50 },
  botaoTexto: { fontSize: 16, fontWeight: '600' },
  cartao: { backgroundColor: cores.branco, borderRadius: raio.grande, borderWidth: 1, borderColor: cores.linha, padding: 16 },
  rotulo: { fontSize: 14, color: cores.cinza, marginBottom: 6, fontWeight: '500' },
  input: { borderWidth: 1, borderColor: '#D8D0BE', backgroundColor: cores.branco, borderRadius: raio.medio, paddingHorizontal: 14, paddingVertical: 12, fontSize: 16, color: cores.texto },
  erroCampo: { color: cores.erro, fontSize: 12, marginTop: 4 },
  titulo: { ...letraTitulo, fontSize: 28, color: cores.azulEscuro, marginBottom: 4 },
  centro: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24 },
  aviso: { padding: 12, borderRadius: raio.medio, marginBottom: 12 },
  ecra: { flex: 1, backgroundColor: cores.cal },
  conteudo: { padding: 16, paddingBottom: 40 },
});
