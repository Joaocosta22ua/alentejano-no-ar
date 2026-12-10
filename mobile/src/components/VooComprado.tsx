/**
 * Animação "voo comprado" (a mesma ideia do site): o bilhete transforma-se num avião
 * em cima da cidade de partida, voa pelo arco até ao destino e confirma a compra.
 */
import React, { useEffect, useRef, useState } from 'react';
import { Animated, Easing, Modal, StyleSheet, Text, View } from 'react-native';
import Svg, { Circle, G, Path, Rect } from 'react-native-svg';
import * as Haptics from 'expo-haptics';
import { cores, titulo as letraTitulo } from '../tema';
import { Botao } from './ui';
import { useIdioma } from '../i18n';


// Arco: M60,120 Q200,-30 340,120 (curva de Bézier quadrática)
const P0 = { x: 60, y: 120 }, P1 = { x: 200, y: -30 }, P2 = { x: 340, y: 120 };
const ponto = (t: number) => ({
  x: (1 - t) ** 2 * P0.x + 2 * (1 - t) * t * P1.x + t * t * P2.x,
  y: (1 - t) ** 2 * P0.y + 2 * (1 - t) * t * P1.y + t * t * P2.y,
});
const angulo = (t: number) => {
  const dx = 2 * (1 - t) * (P1.x - P0.x) + 2 * t * (P2.x - P1.x);
  const dy = 2 * (1 - t) * (P1.y - P0.y) + 2 * t * (P2.y - P1.y);
  return (Math.atan2(dy, dx) * 180) / Math.PI;
};
const COMPRIMENTO = 360; // aproximado, para o tracejado do rasto

export default function VooComprado({ visivel, origem, destino, codigo, pontos, aoFechar }: {
  visivel: boolean; origem: { iata: string; cidade: string }; destino: { iata: string; cidade: string };
  codigo: string; pontos: number; aoFechar: () => void;
}) {
  const transformar = useRef(new Animated.Value(0)).current;
  const voo = useRef(new Animated.Value(0)).current;
  const { t: tr } = useIdioma();
  const [t, setT] = useState(0);          // progresso do voo (0 a 1)
  const [m, setM] = useState(0);          // progresso da transformação bilhete -> avião (0 a 1)
  const [chegou, setChegou] = useState(false);

  useEffect(() => {
    if (!visivel) return;
    transformar.setValue(0); voo.setValue(0); setT(0); setM(0); setChegou(false);
    const id = voo.addListener(({ value }) => setT(value));
    const id2 = transformar.addListener(({ value }) => setM(value));
    Animated.sequence([
      Animated.delay(400),
      Animated.timing(transformar, { toValue: 1, duration: 600, easing: Easing.inOut(Easing.cubic), useNativeDriver: false }),
      Animated.timing(voo, { toValue: 1, duration: 2200, easing: Easing.inOut(Easing.cubic), useNativeDriver: false }),
    ]).start(() => {
      setChegou(true);
      Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success).catch(() => {});
    });
    return () => { voo.removeListener(id); transformar.removeListener(id2); };
  }, [visivel, transformar, voo]);

  const p = ponto(t);

  return (
    <Modal visible={visivel} transparent animationType="fade" onRequestClose={() => { if (chegou) aoFechar(); }}>
      <View style={est.fundo}>
        <View style={est.caixa}>
          <Text style={est.titulo}>{chegou ? tr('comprado.titulo') : tr('comprado.a_emitir')}</Text>
          <View style={est.palco}>
            <Svg width="100%" height={200} viewBox="0 0 400 200">
              <Path d="M0,170 C90,150 160,160 240,152 C320,145 360,158 400,150 L400,200 L0,200Z" fill="#E7CD8B" />
              <Path d="M0,182 C100,168 200,178 280,172 C340,168 370,176 400,172 L400,200 L0,200Z" fill="#D9B45A" />
              <Path d={`M${P0.x},${P0.y} Q${P1.x},${P1.y} ${P2.x},${P2.y}`} stroke="rgba(29,78,158,0.25)" strokeWidth={2} strokeDasharray="6 7" fill="none" />
              <Path d={`M${P0.x},${P0.y} Q${P1.x},${P1.y} ${P2.x},${P2.y}`} stroke={cores.azul} strokeWidth={2.5} fill="none"
                strokeDasharray={`${COMPRIMENTO}`} strokeDashoffset={COMPRIMENTO * (1 - t)} />
              <Circle cx={P0.x} cy={P0.y} r={6} fill={cores.azul} stroke="#fff" strokeWidth={2} />
              <Circle cx={P2.x} cy={P2.y} r={chegou ? 8 : 6} fill={chegou ? cores.verde : cores.barro} stroke="#fff" strokeWidth={2} />
              {/* bilhete */}
              <G x={P0.x} y={P0.y} scale={Math.max(0.001, 1 - m)} rotation={-25 * m} opacity={1 - m}>
                <Rect x={-28} y={-17} width={56} height={34} rx={5} fill={cores.ocre} />
                <Path d="M10,-17 L10,17" stroke="#fff" strokeWidth={1.5} strokeDasharray="3 3" />
                <Rect x={-21} y={-8} width={24} height={4} rx={2} fill="#fff" opacity={0.8} />
              </G>
              {/* avião */}
              <G x={p.x} y={p.y} rotation={t === 0 ? -35 : angulo(Math.min(Math.max(t, 0.001), 0.999))} scale={Math.max(0.001, 1.2 * m)}>
                <Path d="M-16,-2 L6,-2 L-2,-16 L4,-16 L16,-2 L24,-2 C28,-2 28,2 24,2 L16,2 L4,16 L-2,16 L6,2 L-16,2 L-20,8 L-24,8 L-21,0 L-24,-8 L-20,-8 Z"
                  fill={cores.azulEscuro} stroke="#fff" strokeWidth={1.2} />
              </G>
            </Svg>
            <View style={[est.cidade, { left: '6%' }]}><Text style={est.iata}>{origem.iata}</Text><Text style={est.nome}>{origem.cidade}</Text></View>
            <View style={[est.cidade, { right: '6%', alignItems: 'flex-end' }]}><Text style={est.iata}>{destino.iata}</Text><Text style={est.nome}>{destino.cidade}</Text></View>
          </View>
          <View style={{ padding: 16, opacity: chegou ? 1 : 0.35 }}>
            <Text style={{ textAlign: 'center', marginBottom: 12, color: cores.texto }}>
              {tr('comprado.reserva')}<Text style={{ fontWeight: '600' }}>{codigo}</Text>
              {pontos > 0 ? <Text style={{ color: cores.ocreEscuro, fontWeight: '600' }}>{tr('comprado.pontos', { n: pontos })}</Text> : null}
            </Text>
            <Botao titulo={tr('comprado.ver')} onPress={aoFechar} desativado={!chegou} />
          </View>
        </View>
      </View>
    </Modal>
  );
}

const est = StyleSheet.create({
  fundo: { flex: 1, backgroundColor: 'rgba(19,51,106,0.6)', justifyContent: 'center', padding: 18 },
  caixa: { backgroundColor: cores.cal, borderRadius: 24, overflow: 'hidden' },
  titulo: { ...letraTitulo, textAlign: 'center', fontSize: 24, color: cores.azulEscuro, paddingTop: 18 },
  palco: { backgroundColor: '#E3EDFB', marginTop: 12 },
  cidade: { position: 'absolute', top: 128 },
  iata: { fontSize: 20, fontWeight: '600', color: cores.azulEscuro },
  nome: { fontSize: 12, color: cores.cinza },
});
