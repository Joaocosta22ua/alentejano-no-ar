/** Pesquisa de voos: origem, destino, data, pessoas e classe -> lista de voos. */
import { Ionicons } from '@expo/vector-icons';
import { router } from 'expo-router';
import React, { useEffect, useState } from 'react';
import { FlatList, Modal, Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import { api, ErroApi } from '../../src/api';
import { Rota } from '../../src/components/Rota';
import { Aviso, Botao, Cartao, s } from '../../src/components/ui';
import { cores, euros, horaLocal, numeros, raio } from '../../src/tema';
import type { Aeroporto, Voo } from '../../src/tipos';
import { localeAtual, useIdioma } from '../../src/i18n';

const CLASSES = ['ECO', 'EXE', 'PRI'] as const;
const hojeMais = (dias: number) => { const d = new Date(); d.setDate(d.getDate() + dias); return d; };
const ymd = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

export default function Voos() {
  const { t, idioma } = useIdioma();
  const [aeroportos, setAeroportos] = useState<Aeroporto[]>([]);
  const [origem, setOrigem] = useState('LIS');
  const [destino, setDestino] = useState('');
  const [data, setData] = useState(hojeMais(7));
  const [pax, setPax] = useState(1);
  const [classe, setClasse] = useState<'ECO' | 'EXE' | 'PRI'>('ECO');
  const [escolher, setEscolher] = useState<null | 'origem' | 'destino'>(null);
  const [filtro, setFiltro] = useState('');
  const [voos, setVoos] = useState<Voo[] | null>(null);
  const [erro, setErro] = useState<string | null>(null);
  const [aProcurar, setAProcurar] = useState(false);

  useEffect(() => { api<{ aeroportos: Aeroporto[] }>('aeroportos', { semAuth: true }).then(d => setAeroportos(d.aeroportos)).catch(() => {}); }, []);
  const nome = (iata: string) => aeroportos.find(a => a.codigo_iata === iata)?.cidade ?? iata;

  async function procurar() {
    if (!destino) { setErro(t('voos.escolhe_destino')); return; }
    if (origem === destino) { setErro(t('voos.iguais')); return; }
    setErro(null); setAProcurar(true);
    try {
      const d = await api<{ voos: Voo[] }>('voos', { semAuth: true, query: { origem, destino, data: ymd(data), passageiros: pax, classe } });
      setVoos(d.voos);
    } catch (e) {
      setErro(e instanceof ErroApi ? e.message : t('voos.erro'));
    } finally {
      setAProcurar(false);
    }
  }

  const mudarDia = (n: number) => {
    const d = new Date(data); d.setDate(d.getDate() + n);
    if (d >= hojeMais(0) || n > 0) { setData(d); setVoos(null); }
  };
  const listaFiltrada = aeroportos.filter(a => (a.cidade + a.codigo_iata + a.pais).toLowerCase().includes(filtro.toLowerCase()));

  // Cartão de um voo na lista de resultados (toca para abrir o detalhe)
  const itemVoo = ({ item: v }: { item: Voo }) => (
    <Pressable disabled={!v.disponivel}
      onPress={() => router.push({ pathname: '/voo/[id]', params: { id: String(v.id), classe, pax: String(pax) } })}>
      <Cartao estilo={{ opacity: v.disponivel ? 1 : 0.5 }}>
        <View style={{ flexDirection: 'row', alignItems: 'center' }}>
          <View><Text style={est.hora}>{horaLocal(v.partida, v.origem_fuso)}</Text><Text style={est.cid}>{v.origem_iata}</Text></View>
          <View style={{ flex: 1, alignItems: 'center' }}>
            <Text style={est.cid}>{v.numero_voo}</Text>
            <Rota largura={110} />
          </View>
          <View style={{ alignItems: 'flex-end' }}><Text style={est.hora}>{horaLocal(v.chegada, v.destino_fuso)}</Text><Text style={est.cid}>{v.destino_iata}</Text></View>
        </View>
        <View style={{ flexDirection: 'row', justifyContent: 'space-between', marginTop: 10, alignItems: 'center' }}>
          <Text style={{ color: v.livres <= 9 ? cores.barro : cores.cinza, fontSize: 13 }}>
            {!v.disponivel ? t('comum.esgotado') : v.livres <= 9 ? t('voos.so_lugares', { n: v.livres }) : v.estado === 'atrasado' ? t('voos.atrasado') : `${v.modelo} "${v.aviao_nome}"`}
          </Text>
          <Text style={est.preco}>{euros(v.preco)}</Text>
        </View>
      </Cartao>
    </Pressable>
  );

  return (
    <View style={s.ecra}>
    <FlatList
      data={voos ?? []}
      keyExtractor={v => String(v.id)}
      renderItem={itemVoo}
      extraData={idioma}
      contentContainerStyle={s.conteudo}
      ItemSeparatorComponent={() => <View style={{ height: 12 }} />}
      keyboardShouldPersistTaps="handled"
      automaticallyAdjustKeyboardInsets
      ListEmptyComponent={voos ? <Aviso tipo="info" texto={t('voos.nenhum')} /> : undefined}
      ListHeaderComponent={<View style={{ marginBottom: 16 }}>
      <Cartao>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
          <Pressable style={est.local} onPress={() => setEscolher('origem')}>
            <Text style={est.rot}>{t('voos.de')}</Text><Text style={est.iata}>{origem}</Text><Text style={est.cid}>{nome(origem)}</Text>
          </Pressable>
          <Pressable onPress={() => { setOrigem(destino || origem); setDestino(origem); setVoos(null); }} style={est.trocar} accessibilityLabel={t('voos.trocar')}>
            <Ionicons name="swap-horizontal" size={20} color={cores.azul} />
          </Pressable>
          <Pressable style={est.local} onPress={() => setEscolher('destino')}>
            <Text style={est.rot}>{t('voos.para')}</Text><Text style={est.iata}>{destino || '—'}</Text><Text style={est.cid}>{destino ? nome(destino) : t('voos.escolher')}</Text>
          </Pressable>
        </View>

        <View style={est.linha}>
          <Text style={est.rot}>{t('voos.ida')}</Text>
          <View style={est.stepper}>
            <Pressable onPress={() => mudarDia(-1)} style={est.passo}><Ionicons name="chevron-back" size={18} color={cores.azul} /></Pressable>
            <Text style={est.valor}>{data.toLocaleDateString(localeAtual(), { weekday: 'short', day: '2-digit', month: 'short' })}</Text>
            <Pressable onPress={() => mudarDia(1)} style={est.passo}><Ionicons name="chevron-forward" size={18} color={cores.azul} /></Pressable>
          </View>
        </View>
        <View style={est.linha}>
          <Text style={est.rot}>{t('voos.pessoas')}</Text>
          <View style={est.stepper}>
            <Pressable onPress={() => setPax(Math.max(1, pax - 1))} style={est.passo}><Ionicons name="remove" size={18} color={cores.azul} /></Pressable>
            <Text style={est.valor}>{pax}</Text>
            <Pressable onPress={() => setPax(Math.min(9, pax + 1))} style={est.passo}><Ionicons name="add" size={18} color={cores.azul} /></Pressable>
          </View>
        </View>
        <View style={est.classes}>
          {CLASSES.map(c => (
            <Pressable key={c} onPress={() => setClasse(c)} style={[est.classe, classe === c && est.classeAtiva]}>
              <Text style={{ color: classe === c ? '#fff' : cores.texto, fontWeight: '500', fontSize: 14 }}>{t(`voos.${c}`)}</Text>
            </Pressable>
          ))}
        </View>
        {erro && <Aviso texto={erro} />}
        <Botao titulo={t('voos.procurar')} onPress={procurar} aCarregar={aProcurar} />
      </Cartao>
      </View>}
    />

      <Modal visible={escolher !== null} animationType="slide" onRequestClose={() => setEscolher(null)}>
        <View style={[s.ecra, { padding: 16, paddingTop: 48 }]}>
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, marginBottom: 12 }}>
            <Pressable onPress={() => setEscolher(null)} accessibilityLabel={t('comum.fechar')} hitSlop={10}><Ionicons name="close" size={26} color={cores.texto} /></Pressable>
            <TextInput autoFocus placeholder={t('voos.pesquisa')} value={filtro} onChangeText={setFiltro} style={[s.input, { flex: 1 }]} />
          </View>
          <FlatList data={listaFiltrada} keyExtractor={a => a.codigo_iata} keyboardShouldPersistTaps="handled"
            renderItem={({ item }) => (
              <Pressable style={est.itemAero} onPress={() => {
                if (escolher === 'origem') setOrigem(item.codigo_iata); else setDestino(item.codigo_iata);
                setEscolher(null); setFiltro(''); setVoos(null);
              }}>
                <Text style={{ fontWeight: '600', color: cores.azul, width: 48 }}>{item.codigo_iata}</Text>
                <View><Text style={{ fontSize: 16, color: cores.texto }}>{item.cidade}</Text><Text style={est.cid}>{item.pais}</Text></View>
              </Pressable>
            )} />
        </View>
      </Modal>
    </View>
  );
}

const est = StyleSheet.create({
  local: { flex: 1, backgroundColor: cores.cal, borderRadius: raio.medio, padding: 12 },
  rot: { fontSize: 13, color: cores.cinza },
  iata: { fontSize: 26, fontWeight: '600', color: cores.azulEscuro },
  cid: { fontSize: 13, color: cores.cinza },
  trocar: { width: 44, height: 44, borderRadius: 22, borderWidth: 1, borderColor: cores.linha, alignItems: 'center', justifyContent: 'center', backgroundColor: '#fff' },
  linha: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: 14 },
  stepper: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  passo: { width: 44, height: 44, borderRadius: 22, borderWidth: 1, borderColor: cores.linha, alignItems: 'center', justifyContent: 'center' },
  valor: { minWidth: 110, textAlign: 'center', fontSize: 16, fontWeight: '600', color: cores.texto, ...numeros },
  classes: { flexDirection: 'row', gap: 4, marginVertical: 14, padding: 4, borderRadius: raio.medio, backgroundColor: '#F1ECE0' },
  classe: { flex: 1, minHeight: 44, justifyContent: 'center', borderRadius: 10, alignItems: 'center' },
  classeAtiva: { backgroundColor: cores.azul },
  hora: { fontSize: 22, fontWeight: '600', color: cores.texto, ...numeros },
  preco: { fontSize: 20, fontWeight: '600', color: cores.azul, ...numeros },
  itemAero: { flexDirection: 'row', alignItems: 'center', paddingVertical: 12, borderBottomWidth: 1, borderBottomColor: cores.linha },
});
