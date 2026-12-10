/** Início: nível, aviso da loja de bordo (durante o voo), mapa do mundo e estatísticas. */
import { Ionicons } from '@expo/vector-icons';
import { router, useFocusEffect } from 'expo-router';
import React, { useCallback, useState } from 'react';
import { Alert, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { api } from '../../src/api';
import { useAuth } from '../../src/auth';
import CeuAgora from '../../src/components/CeuAgora';
import MapaMundo from '../../src/components/MapaMundo';
import { BarraAnimada, Contador, Entrada, MolduraBrilhante } from '../../src/components/efeitos';
import { Marca } from '../../src/components/Marca';
import { Cartao, s } from '../../src/components/ui';
import { cores, numeros, pontos, titulo } from '../../src/tema';
import type { EstadoBordo, Mapa } from '../../src/tipos';
import { useIdioma } from '../../src/i18n';

export default function Inicio() {
  const { utilizador: u, atualizar, sair } = useAuth();
  const { t, alternar } = useIdioma();
  const [mapa, setMapa] = useState<Mapa | null>(null);
  const [bordo, setBordo] = useState<EstadoBordo | null>(null);
  const [aAtualizar, setAAtualizar] = useState(false);

  const carregar = useCallback(async () => {
    const [m, b] = await Promise.all([api<Mapa>('mapa'), api<EstadoBordo>('bordo')]);
    setMapa(m);
    setBordo(b);
    atualizar().catch(() => {});
  }, [atualizar]);

  // Recarrega ao voltar a este separador e verifica a loja de bordo a cada 20 s
  useFocusEffect(useCallback(() => {
    carregar().catch(() => {});
    const id = setInterval(() => api<EstadoBordo>('bordo').then(setBordo).catch(() => {}), 20000);
    return () => clearInterval(id);
  }, [carregar]));

  if (!u) return null;
  const progresso = u.proximo_nivel_pontos ? Math.min(1, u.pontos_acumulados / u.proximo_nivel_pontos) : 1;

  return (
    <SafeAreaView style={s.ecra} edges={['top']}>
      <ScrollView contentContainerStyle={s.conteudo}
        refreshControl={<RefreshControl refreshing={aAtualizar} onRefresh={async () => { setAAtualizar(true); await carregar().catch(() => {}); setAAtualizar(false); }} />}>
        <View style={est.cabecalho}>
          <Marca tamanho={20} />
        </View>

        {bordo?.aberta && bordo.voo && (
          <Entrada estilo={{ marginBottom: 14 }}>
            <MolduraBrilhante>
              <Pressable onPress={() => router.push('/bordo')} style={est.bordo}>
                <View style={est.bordoIcone}><Ionicons name="cafe" size={24} color={cores.texto} /></View>
                <View style={{ flex: 1 }}>
                  <Text style={est.bordoEtiqueta}>{t('inicio.em_voo', { voo: bordo.voo.numero })}</Text>
                  <Text style={est.bordoTitulo}>{bordo.voo.origem.cidade} → {bordo.voo.destino.cidade}</Text>
                  <Text style={{ color: 'rgba(255,255,255,0.75)', marginTop: 2 }}>{t('inicio.loja_aberta', { lugar: bordo.voo.lugar ?? '—' })}</Text>
                </View>
              </Pressable>
            </MolduraBrilhante>
          </Entrada>
        )}

        <Entrada indice={1}>
          <Cartao>
            <View style={est.nivelTopo}>
              <View>
                <Text style={est.rotulo}>{t('comum.nivel')}</Text>
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                  <View style={[est.nivelPonto, { backgroundColor: u.nivel_cor }]} />
                  <Text style={est.nivelNome}>{u.nivel}</Text>
                </View>
              </View>
              <View style={{ alignItems: 'flex-end' }}>
                <Text style={est.rotulo}>{t('comum.pontos')}</Text>
                <Contador valor={u.pontos_saldo} formatar={pontos} estilo={est.nivelNome} />
              </View>
            </View>
            <BarraAnimada progresso={progresso} cor={cores.ocre} fundo="#EFEADD" />
            <Text style={[est.rotulo, numeros]}>
              {u.proximo_nivel ? t('inicio.para_nivel', { a: pontos(u.pontos_acumulados), b: pontos(u.proximo_nivel_pontos ?? 0), nivel: u.proximo_nivel }) : t('inicio.nivel_max')}
            </Text>
            <Text style={est.regalias}>{u.regalias}</Text>
          </Cartao>
        </Entrada>

        <Entrada indice={2} estilo={{ marginTop: 14 }}>
          <CeuAgora />
        </Entrada>

        <Entrada indice={3}>
        <Cartao estilo={{ padding: 0, marginTop: 14 }}>
          <View style={{ padding: 14 }}>
            <Text style={est.secao}>{t('inicio.mapa')}</Text>
            {mapa ? <MapaMundo mapa={mapa} /> : <View style={{ height: 180 }} />}
            <View style={est.legenda}>
              <View style={est.leg}><View style={est.legPais} /><Text style={est.rotulo}>{t('inicio.visitado')}</Text></View>
              <View style={est.leg}><View style={[est.legLinha, { borderColor: cores.azul }]} /><Text style={est.rotulo}>{t('inicio.voo_feito')}</Text></View>
              <View style={est.leg}><View style={[est.legLinha, { borderColor: cores.barro }]} /><Text style={est.rotulo}>{t('inicio.proxima')}</Text></View>
            </View>
          </View>
          {mapa && (
            <View style={est.stats}>
              {([[mapa.estatisticas.voos, t('inicio.voos')], [mapa.estatisticas.paises, t('inicio.paises')],
                 [mapa.estatisticas.cidades, t('inicio.cidades')], [pontos(mapa.estatisticas.km), t('inicio.km')]] as const).map(([n, t]) => (
                <View key={t}>
                  <Text style={est.statN}>{n}</Text>
                  <Text style={est.rotulo}>{t}</Text>
                </View>
              ))}
            </View>
          )}
        </Cartao>
        </Entrada>

        {/* No fim do ecrã: o canto de cima à direita fica tapado pelo botão do Expo Go */}
        <Pressable onPress={() => Alert.alert(t('inicio.sair'), t('inicio.sair_pergunta'), [
            { text: t('comum.cancelar'), style: 'cancel' }, { text: t('inicio.sair_botao'), style: 'destructive', onPress: sair }])}
          accessibilityRole="button" style={est.sair}>
          <Ionicons name="log-out-outline" size={20} color={cores.cinza} />
          <Text style={{ color: cores.cinza, fontSize: 15 }}>{t('inicio.sair')}</Text>
        </Pressable>
        <Pressable onPress={alternar} accessibilityRole="button" style={[est.sair, { marginTop: 0 }]}>
          <Ionicons name="language-outline" size={20} color={cores.cinza} />
          <Text style={{ color: cores.cinza, fontSize: 15 }}>{t('idioma.mudar')}</Text>
        </Pressable>
      </ScrollView>
    </SafeAreaView>
  );
}

const est = StyleSheet.create({
  cabecalho: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 14 },
  sair: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, minHeight: 48, marginTop: 20 },
  bordo: { flexDirection: 'row', gap: 12, alignItems: 'center', padding: 16 },
  bordoIcone: { width: 46, height: 46, borderRadius: 23, backgroundColor: cores.ocre, alignItems: 'center', justifyContent: 'center' },
  bordoEtiqueta: { color: cores.ocre, fontSize: 13, fontWeight: '600' },
  bordoTitulo: { ...titulo, fontSize: 18, color: '#fff' },
  nivelTopo: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-end' },
  nivelPonto: { width: 12, height: 12, borderRadius: 6 },
  nivelNome: { ...titulo, color: cores.azulEscuro, fontSize: 28 },
  regalias: { color: cores.texto, lineHeight: 20, marginTop: 12, paddingTop: 12, borderTopWidth: 1, borderTopColor: cores.linha },
  rotulo: { fontSize: 13, color: cores.cinza },
  secao: { ...titulo, color: cores.azulEscuro, fontSize: 17, marginBottom: 10 },
  legenda: { flexDirection: 'row', gap: 16, marginTop: 10 },
  leg: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  legPais: { width: 12, height: 12, borderRadius: 3, backgroundColor: cores.ocre },
  legLinha: { width: 16, height: 0, borderTopWidth: 2, borderStyle: 'dashed' },
  stats: { flexDirection: 'row', justifyContent: 'space-between', padding: 14, borderTopWidth: 1, borderTopColor: cores.linha },
  statN: { fontSize: 20, fontWeight: '600', color: cores.texto, ...numeros },
});
