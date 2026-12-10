/**
 * "O céu agora": aviões reais no ar (OpenSky, via a nossa API em cache) sobre a Europa e o Atlântico.
 * Os aviões avançam sozinhos entre atualizações (velocidade + rumo). Os voos da Alentejano no Ar
 * aparecem a ocre com o número do voo. Toca num avião para ver os detalhes.
 */
import React, { useEffect, useMemo, useRef, useState } from 'react';
import { LayoutChangeEvent, Pressable, StyleSheet, Text, View } from 'react-native';
import Svg, { G, Line, Path, Polygon, Rect, Text as SvgText } from 'react-native-svg';
import { api } from '../api';
import { cores, titulo as letraTitulo } from '../tema';
import { carregarAneis } from './MapaMundo';
import { localeAtual, useIdioma } from '../i18n';

// Vista: [lon mín, lat máx, lon máx, lat mín]
const VISTA = [-30, 64, 40, 26] as const;
const CAIXA = '-30,26,40,64';
const MAX = 500;

type Aviao = { lon: number; lat: number; rumo: number; vel: number; alt: number; ind: string; pais: string };
type Nosso = { voo: string; de: string; para: string; aviao: string; lon: number; lat: number; rumo: number; origem: [number, number]; destino: [number, number] };
interface Resposta { total: number; hora: string | null; avioes: [number, number, number, number, number, string, string][]; nossos: Nosso[] }

const TRI = '6,0 -4,3.5 -2,0 -4,-3.5';   // avião apontado para a direita (rumo 90°)

export default function CeuAgora({ compacto = false }: { compacto?: boolean }) {
  const { t } = useIdioma();
  const [largura, setLargura] = useState(0);
  const [aneis, setAneis] = useState<number[][][] | null>(null);
  const [avioes, setAvioes] = useState<Aviao[]>([]);
  const [nossos, setNossos] = useState<Nosso[]>([]);
  const [info, setInfo] = useState<{ total: number; hora: string | null } | null>(null);
  const [sel, setSel] = useState<string | null>(null);
  const [, setTick] = useState(0);
  const refAvioes = useRef<Aviao[]>([]);

  const altura = Math.round(largura * ((VISTA[1] - VISTA[3]) / (VISTA[2] - VISTA[0])) * (compacto ? 1.05 : 1.25));
  const sx = largura / (VISTA[2] - VISTA[0]);
  const sy = altura / (VISTA[1] - VISTA[3]);
  const X = (lon: number) => (lon - VISTA[0]) * sx;
  const Y = (lat: number) => (VISTA[1] - lat) * sy;

  async function carregar() {
    try {
      const d = await api<Resposta>('trafego', { semAuth: true, query: { max: MAX, caixa: CAIXA } });
      refAvioes.current = d.avioes.map(a => ({ lon: a[0], lat: a[1], rumo: a[2], vel: a[3], alt: a[4], ind: a[5], pais: a[6] }));
      setAvioes(refAvioes.current);
      setNossos(d.nossos);
      setInfo({ total: d.total, hora: d.hora });
    } catch {
      setInfo(i => i ?? { total: 0, hora: null });
    }
  }

  useEffect(() => {
    carregarAneis().then(setAneis).catch(() => setAneis([]));
    carregar();
    const dados = setInterval(carregar, 60000);
    // Movimento: a cada 2 s avança cada avião com a sua velocidade e rumo
    const mover = setInterval(() => {
      for (const p of refAvioes.current) {
        const r = (p.rumo * Math.PI) / 180;
        const dist = p.vel * 2;
        p.lat += (dist * Math.cos(r)) / 111320;
        p.lon += (dist * Math.sin(r)) / (111320 * Math.cos((p.lat * Math.PI) / 180) || 1);
      }
      setTick(t => t + 1);
    }, 2000);
    return () => { clearInterval(dados); clearInterval(mover); };
  }, []);

  // Terra num único path (muito mais leve para o telemóvel do que um path por país)
  const terraD = useMemo(() => {
    if (!aneis || !largura) return '';
    let d = '';
    for (const anel of aneis) {
      let ant: number | null = null;
      let visivel = false;
      let parte = '';
      for (const [lon, lat] of anel) {
        if (lon > VISTA[0] - 20 && lon < VISTA[2] + 20 && lat < VISTA[1] + 15 && lat > VISTA[3] - 15) visivel = true;
        const salto = ant !== null && Math.abs(lon - ant) > 180;
        parte += (parte === '' || salto ? 'M' : 'L') + X(lon).toFixed(1) + ',' + Y(lat).toFixed(1);
        ant = lon;
      }
      if (visivel) d += parte + 'Z';
    }
    return d;
  }, [aneis, largura]);

  // Só leva número o voo que não fica por cima de outro já escrito (os restantes veem-se ao tocar)
  const comEtiqueta = new Set<string>();
  const escritas: [number, number][] = [];
  for (const n of largura ? nossos : []) {
    const x = X(n.lon), y = Y(n.lat);
    if (escritas.some(([a, b]) => Math.abs(a - x) < 44 && Math.abs(b - y) < 14)) continue;
    escritas.push([x, y]);
    comEtiqueta.add(n.voo);
  }

  const selecionado = sel ? nossos.find(n => n.voo === sel) ?? avioes.find(a => a.ind === sel) : null;

  return (
    <View style={est.caixa} onLayout={(e: LayoutChangeEvent) => setLargura(e.nativeEvent.layout.width)}>
      {largura > 0 && (
        <Svg width={largura} height={altura}>
          <Rect x={0} y={0} width={largura} height={altura} fill="#0f2350" />
          {terraD ? <Path d={terraD} fill="#1d3466" stroke="#2a457d" strokeWidth={0.6} /> : null}
          {avioes.map((a, i) => (
            <G key={i} x={X(a.lon)} y={Y(a.lat)} rotation={a.rumo - 90} onPress={() => setSel(a.ind || null)}>
              <Polygon points={TRI} fill={a.alt > 9000 ? '#9cc2ff' : 'rgba(235,242,255,0.85)'} scale={compacto ? 0.5 : 0.6} />
            </G>
          ))}
          {nossos.map((n, i) => (
            <G key={`${n.voo}-${i}`}>
              <Line x1={X(n.origem[0])} y1={Y(n.origem[1])} x2={X(n.destino[0])} y2={Y(n.destino[1])}
                stroke="rgba(224,165,38,0.6)" strokeWidth={1.3} strokeDasharray="4 4" />
              <G x={X(n.lon)} y={Y(n.lat)} rotation={n.rumo - 90} onPress={() => setSel(n.voo)}>
                <Polygon points={TRI} fill={cores.ocre} stroke="#fff" strokeWidth={0.5} scale={1.4} />
              </G>
              {comEtiqueta.has(n.voo) && ['#0f2350', 'none'].map(contorno => (
                <SvgText key={contorno} x={X(n.lon) + 9} y={Y(n.lat) - 7} fill="#fff" stroke={contorno} strokeWidth={3} fontSize={11} fontWeight="600">{n.voo}</SvgText>
              ))}
            </G>
          ))}
        </Svg>
      )}

      <View style={est.topo} pointerEvents="none">
        <Text style={est.titulo}>{t('ceu.titulo')}</Text>
        <Text style={est.sub}>
          {info ? (info.hora ? t('ceu.avioes', { n: info.total.toLocaleString(localeAtual()) }) : t('ceu.sem_dados')) : t('comum.a_carregar')}
        </Text>
      </View>

      {selecionado && (
        <Pressable style={est.dica} onPress={() => setSel(null)}>
          {'voo' in selecionado ? (
            <>
              <Text style={est.dicaT}>{selecionado.voo} · Alentejano no Ar</Text>
              <Text style={est.dicaL}>{selecionado.de} → {selecionado.para} · "{selecionado.aviao}"</Text>
            </>
          ) : (
            <>
              <Text style={est.dicaT}>{selecionado.ind}</Text>
              <Text style={est.dicaL}>{selecionado.pais} · {Math.round(selecionado.alt * 3.281 / 100) * 100} {t('ceu.pes')} · {Math.round(selecionado.vel * 3.6)} km/h</Text>
            </>
          )}
        </Pressable>
      )}
      <Text style={est.fonte}>{t('ceu.fonte')}</Text>
    </View>
  );
}

const est = StyleSheet.create({
  caixa: { borderRadius: 20, overflow: 'hidden', backgroundColor: '#0f2350' },
  topo: { position: 'absolute', top: 10, left: 12 },
  titulo: { ...letraTitulo, color: '#fff', fontSize: 18 },
  sub: { color: 'rgba(255,255,255,0.75)', fontSize: 12 },
  dica: { position: 'absolute', bottom: 24, left: 10, right: 10, backgroundColor: 'rgba(8,18,38,0.92)', padding: 10, borderRadius: 12 },
  dicaT: { color: '#fff', fontWeight: '600' },
  dicaL: { color: 'rgba(255,255,255,0.8)', fontSize: 12 },
  fonte: { position: 'absolute', bottom: 6, right: 10, color: 'rgba(255,255,255,0.7)', fontSize: 11 },
});
