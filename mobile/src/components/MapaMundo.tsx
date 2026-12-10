/**
 * Mapa do mundo com os países visitados pintados e as rotas tracejadas (igual ao do site).
 * Geometria: world-atlas (Natural Earth, domínio público), descarregada uma vez e guardada em memória.
 */
import React, { useEffect, useMemo, useState } from 'react';
import { ActivityIndicator, LayoutChangeEvent, Pressable, StyleSheet, Text, View } from 'react-native';
import Svg, { Circle, G, Path } from 'react-native-svg';
import { feature } from 'topojson-client';
import { cores } from '../tema';
import type { Mapa, VooMapa } from '../tipos';
import { useIdioma } from '../i18n';

const URL_MUNDO = 'https://cdn.jsdelivr.net/npm/world-atlas@2/countries-110m.json';
const W = 1000, H = 500;
const LAT_TOPO = 84, LAT_FUNDO = -58;
const px = (lon: number) => ((lon + 180) / 360) * W;
const py = (lat: number) => ((90 - lat) / 180) * H;

// ISO alfa-2 (BD) -> código numérico (world-atlas)
const ISO_NUM: Record<string, number> = {
  PT: 620, ES: 724, FR: 250, GB: 826, IT: 380, NL: 528, DE: 276, CH: 756, BE: 56, IE: 372, LU: 442,
  MA: 504, CV: 132, AO: 24, MZ: 508, ST: 678, BR: 76, US: 840, CA: 124, MX: 484, AE: 784,
};

type Pais = { id: number; d: string };
let cache: Pais[] | null = null;
let cacheAneis: number[][][] | null = null;

function anel(coords: number[][]): string {
  let d = '';
  let ant: number | null = null;
  for (const [lon, lat] of coords) {
    const salto = ant !== null && Math.abs(lon - ant) > 180;
    d += (d === '' || salto ? 'M' : 'L') + px(lon).toFixed(1) + ',' + py(lat).toFixed(1);
    ant = lon;
  }
  return d + 'Z';
}

/** Anéis exteriores de todos os países em [lon, lat] (usado também pelo mapa "O céu agora"). */
export async function carregarAneis(): Promise<number[][][]> {
  if (cacheAneis) return cacheAneis;
  const topo = await (await fetch(URL_MUNDO)).json();
  const fc = feature(topo, topo.objects.countries) as unknown as { features: { geometry: { type: string; coordinates: any } | null }[] };
  cacheAneis = [];
  for (const f of fc.features) {
    if (!f.geometry) continue;
    const polis: number[][][][] = f.geometry.type === 'Polygon' ? [f.geometry.coordinates] : f.geometry.coordinates;
    polis.forEach(p => cacheAneis!.push(p[0]));
  }
  return cacheAneis;
}

async function carregarPaises(): Promise<Pais[]> {
  if (cache) return cache;
  const topo = await (await fetch(URL_MUNDO)).json();
  const fc = feature(topo, topo.objects.countries) as unknown as { features: { id: string; geometry: { type: string; coordinates: any } | null }[] };
  cache = fc.features.filter(f => f.geometry).map(f => {
    const g = f.geometry!;
    const polis: number[][][][] = g.type === 'Polygon' ? [g.coordinates] : g.coordinates;
    return { id: Number(f.id), d: polis.map(p => p.map(anel).join('')).join('') };
  });
  return cache;
}

function arco(v: VooMapa): string {
  const [x1, y1, x2, y2] = [px(v.origem.lon), py(v.origem.lat), px(v.destino.lon), py(v.destino.lat)];
  const mx = (x1 + x2) / 2, my = (y1 + y2) / 2;
  const dist = Math.hypot(x2 - x1, y2 - y1) || 1;
  let nx = -(y2 - y1) / dist, ny = (x2 - x1) / dist;
  if (ny > 0) { nx = -nx; ny = -ny; }
  const c = Math.min(dist * 0.25, 60);
  return `M${x1},${y1} Q${mx + nx * c},${my + ny * c} ${x2},${y2}`;
}

export default function MapaMundo({ mapa }: { mapa: Mapa }) {
  const { t } = useIdioma();
  const [paises, setPaises] = useState<Pais[] | null>(cache);
  const [erro, setErro] = useState(false);
  const [largura, setLargura] = useState(0);
  const [selecionado, setSelecionado] = useState<string | null>(null);

  useEffect(() => {
    if (!paises) carregarPaises().then(setPaises).catch(() => setErro(true));
  }, [paises]);

  const visitados = useMemo(() => new Set(mapa.paises.map(p => ISO_NUM[p.codigo_iso2])), [mapa]);
  const cidades = useMemo(() => {
    const m = new Map<string, { x: number; y: number; nome: string; feito: boolean }>();
    for (const [lista, feito] of [[mapa.proximos, false], [mapa.realizados, true]] as const) {
      for (const v of lista) {
        for (const p of [v.origem, v.destino]) {
          if (!m.has(p.iata) || feito) m.set(p.iata, { x: px(p.lon), y: py(p.lat), nome: `${p.cidade} (${p.iata})`, feito });
        }
      }
    }
    return [...m.values()];
  }, [mapa]);

  const vbY = py(LAT_TOPO), vbH = py(LAT_FUNDO) - vbY;
  const altura = largura * (vbH / W);

  return (
    <View onLayout={(e: LayoutChangeEvent) => setLargura(e.nativeEvent.layout.width)} style={est.caixa}>
      {!paises || !largura ? (
        <View style={[est.carregar, { height: largura ? altura : 180 }]}>
          {erro ? <Text style={{ color: cores.cinza }}>{t('mapa.erro')}</Text> : <ActivityIndicator color={cores.azul} />}
        </View>
      ) : (
        <Svg width={largura} height={altura} viewBox={`0 ${vbY} ${W} ${vbH}`}>
          <G>
            {paises.map((p, i) => (
              <Path key={`pais-${i}`} d={p.d} fill={visitados.has(p.id) ? cores.ocre : cores.paisBase} stroke="#fff" strokeWidth={0.6} />
            ))}
          </G>
          <G>
            {mapa.proximos.map((v, i) => <Path key={'p' + i} d={arco(v)} stroke={cores.barro} strokeWidth={2} strokeDasharray="5 5" fill="none" />)}
            {mapa.realizados.map((v, i) => <Path key={'r' + i} d={arco(v)} stroke={cores.azul} strokeWidth={2} strokeDasharray="5 5" fill="none" opacity={0.8} />)}
          </G>
          <G>
            {cidades.map(c => (
              <Circle key={c.nome} cx={c.x} cy={c.y} r={5} fill={c.feito ? cores.azul : cores.barro} stroke="#fff" strokeWidth={1.5}
                onPress={() => setSelecionado(c.nome)} />
            ))}
          </G>
        </Svg>
      )}
      {selecionado && (
        <Pressable onPress={() => setSelecionado(null)} style={est.etiqueta}>
          <Text style={{ color: '#fff', fontWeight: '600' }}>{selecionado}</Text>
        </Pressable>
      )}
    </View>
  );
}

const est = StyleSheet.create({
  caixa: { backgroundColor: '#EAF1FB', borderRadius: 16, overflow: 'hidden' },
  carregar: { alignItems: 'center', justifyContent: 'center' },
  etiqueta: { position: 'absolute', top: 8, left: 8, backgroundColor: cores.azulEscuro, paddingHorizontal: 10, paddingVertical: 6, borderRadius: 10 },
});
