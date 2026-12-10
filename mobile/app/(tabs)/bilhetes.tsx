/** Cartões de embarque com QR code (um por bilhete, desliza para o lado). */
import { useFocusEffect, useLocalSearchParams } from 'expo-router';
import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Dimensions, FlatList, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import QRCode from 'react-native-qrcode-svg';
import { api } from '../../src/api';
import { Entrada } from '../../src/components/efeitos';
import { Marca } from '../../src/components/Marca';
import { Rota } from '../../src/components/Rota';
import { ACarregar, Aviso, s } from '../../src/components/ui';
import { cores, dataCurta, horaLocal, numeros, raio, sombra } from '../../src/tema';
import type { Bilhete } from '../../src/tipos';
import { t, useIdioma } from '../../src/i18n';

const LARG = Dimensions.get('window').width - 32;

export default function Bilhetes() {
  const { t, idioma } = useIdioma();
  const [bilhetes, setBilhetes] = useState<Bilhete[] | null>(null);
  const [aAtualizar, setAAtualizar] = useState(false);
  const [atual, setAtual] = useState(0);
  const lista = useRef<FlatList<Bilhete>>(null);
  const { reserva } = useLocalSearchParams<{ reserva?: string }>();
  const carregar = useCallback(() => api<{ bilhetes: Bilhete[] }>('bilhetes').then(d => setBilhetes(d.bilhetes)), []);
  useFocusEffect(useCallback(() => { carregar().catch(() => setBilhetes([])); }, [carregar]));

  // Depois de uma compra, abre no bilhete dessa reserva
  useEffect(() => {
    if (!bilhetes || !reserva) return;
    const i = bilhetes.findIndex(b => b.reserva === reserva);
    if (i > 0) setTimeout(() => lista.current?.scrollToIndex({ index: i, animated: false }), 50);
    setAtual(Math.max(i, 0));
  }, [bilhetes, reserva]);

  if (!bilhetes) return <ACarregar />;
  if (!bilhetes.length) return <View style={s.conteudo}><Aviso tipo="info" texto={t('bilhetes.vazio')} /></View>;

  return (
    <ScrollView style={s.ecra}
      refreshControl={<RefreshControl refreshing={aAtualizar} onRefresh={async () => { setAAtualizar(true); await carregar().catch(() => {}); setAAtualizar(false); }} />}>
    {bilhetes.length > 1 && (
      <Text style={est.contador}>{t('bilhetes.contador', { a: atual + 1, b: bilhetes.length })}</Text>
    )}
    <FlatList
      ref={lista}
      contentContainerStyle={{ padding: 16, gap: 16 }}
      data={bilhetes}
      extraData={idioma}
      getItemLayout={(_, i) => ({ length: LARG + 16, offset: (LARG + 16) * i, index: i })}
      onMomentumScrollEnd={e => setAtual(Math.round(e.nativeEvent.contentOffset.x / (LARG + 16)))}
      horizontal
      pagingEnabled
      snapToInterval={LARG + 16}
      decelerationRate="fast"
      showsHorizontalScrollIndicator={false}
      keyExtractor={b => String(b.id)}
      renderItem={({ item: b, index }) => (
        <Entrada indice={index}>
        <View style={[est.cartao, { width: LARG }]}>
          <View style={est.topo}>
            <Marca tamanho={17} fundo="escuro" />
            <Text style={{ color: '#fff', fontWeight: '600' }}>{b.classe}</Text>
          </View>
          <View style={{ padding: 18 }}>
            <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }}>
              <View><Text style={est.iata}>{b.voo.origem.iata}</Text><Text style={est.cid}>{b.voo.origem.cidade}</Text></View>
              <Rota largura={112} />
              <View style={{ alignItems: 'flex-end' }}><Text style={est.iata}>{b.voo.destino.iata}</Text><Text style={est.cid}>{b.voo.destino.cidade}</Text></View>
            </View>
            <View style={est.grelha}>
              <Info r={t('bilhetes.passageiro')} v={`${b.apelido.toUpperCase()} / ${b.nome.toUpperCase()}`} largo />
              <Info r={t('bilhetes.voo')} v={b.voo.numero} />
              <Info r={t('bilhetes.data')} v={dataCurta(b.voo.partida, b.voo.origem.fuso)} />
              <Info r={t('bilhetes.partida')} v={horaLocal(b.voo.partida, b.voo.origem.fuso)} />
              <Info r={t('bilhetes.embarque')} v={horaLocal(b.voo.embarque, b.voo.origem.fuso)} />
              <Info r={t('bilhetes.porta')} v={b.voo.porta ?? '—'} />
              <Info r={t('bilhetes.lugar')} v={b.lugar ?? '—'} destaque />
            </View>
          </View>
          <View style={est.corte}>
            <View style={[est.meiaLua, { left: -12 }]} />
            <View style={est.picotado} />
            <View style={[est.meiaLua, { right: -12 }]} />
          </View>
          <View style={{ alignItems: 'center', padding: 18 }}>
            <QRCode value={b.qr} size={170} color={cores.azulEscuro} backgroundColor="#fff" />
            <Text style={[est.cid, { marginTop: 8 }]}>{t('bilhetes.reserva', { codigo: b.reserva ?? '', estado: estadoVoo(b.voo.estado) })}</Text>
          </View>
        </View>
        </Entrada>
      )}
    />
    </ScrollView>
  );
}

/** Estado do voo traduzido (se não for conhecido, fica como vem da API). */
function estadoVoo(e: string): string {
  const k = `estado.${e}` as const;
  const r = t(k as Parameters<typeof t>[0]);
  return r === k ? e : r;
}

function Info({ r, v, largo, destaque }: { r: string; v: string; largo?: boolean; destaque?: boolean }) {
  return (
    <View style={{ width: largo ? '100%' : '25%', marginTop: 12 }}>
      <Text style={{ fontSize: 13, color: cores.cinza }}>{r}</Text>
      <Text style={{ fontSize: destaque ? 20 : 15, fontWeight: '600', color: destaque ? cores.azul : cores.texto, ...numeros }}>{v}</Text>
    </View>
  );
}

const est = StyleSheet.create({
  contador: { color: cores.cinza, fontSize: 13, paddingHorizontal: 16, paddingTop: 12 },
  cartao: { backgroundColor: '#fff', borderRadius: raio.grande, overflow: 'hidden', ...sombra, alignSelf: 'flex-start' },
  topo: { backgroundColor: cores.azul, overflow: 'hidden', padding: 16, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  iata: { fontSize: 36, fontWeight: '600', color: cores.texto },
  cid: { color: cores.cinza, fontSize: 13 },
  grelha: { flexDirection: 'row', flexWrap: 'wrap' },
  corte: { height: 24, justifyContent: 'center' },
  meiaLua: { position: 'absolute', width: 24, height: 24, borderRadius: 12, backgroundColor: cores.cal },
  picotado: { borderTopWidth: 2, borderStyle: 'dashed', borderColor: cores.linha, marginHorizontal: 18 },
});
