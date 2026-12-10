/** Loja de bordo: menu por categorias, carrinho e botão para pagar. Só abre durante o voo. */
import { Ionicons } from '@expo/vector-icons';
import { router } from 'expo-router';
import React, { useEffect, useState } from 'react';
import { Pressable, SectionList, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { api, ErroApi } from '../../src/api';
import { carrinho, useCarrinho } from '../../src/carrinho';
import { ACarregar, Aviso, s } from '../../src/components/ui';
import { cores, euros, numeros, raio, sombra, titulo } from '../../src/tema';
import type { EstadoBordo, Produto } from '../../src/tipos';
import { useIdioma } from '../../src/i18n';

const CATEGORIAS = ['refeicoes', 'snacks', 'bebidas', 'bebidas_alcoolicas', 'duty_free', 'conforto'] as const;

export default function Loja() {
  const { t } = useIdioma();
  const [estado, setEstado] = useState<EstadoBordo | null>(null);
  const [produtos, setProdutos] = useState<Produto[] | null>(null);
  const [desconto, setDesconto] = useState(0);
  const [erro, setErro] = useState<string | null>(null);
  const { total, itens, qtd } = useCarrinho();

  useEffect(() => {
    (async () => {
      try {
        const e = await api<EstadoBordo>('bordo');
        setEstado(e);
        if (e.aberta) {
          const d = await api<{ produtos: Produto[]; desconto_percent: number }>('bordo/produtos');
          setProdutos(d.produtos);
          setDesconto(d.desconto_percent);
        }
      } catch (e) {
        setErro(e instanceof ErroApi ? e.message : t('loja.erro'));
      }
    })();
  }, []);

  if (erro) return <View style={s.conteudo}><Aviso texto={erro} /></View>;
  if (!estado) return <ACarregar texto={t('loja.a_ligar')} />;
  if (!estado.aberta) return <View style={s.conteudo}><Aviso tipo="info" texto={t('loja.fechada')} /></View>;
  if (!produtos) return <ACarregar />;

  const secoes = CATEGORIAS
    .map(c => ({ title: t(`cat.${c}`), data: produtos.filter(p => p.categoria === c) }))
    .filter(sec => sec.data.length);

  return (
    <SafeAreaView style={s.ecra} edges={['bottom']}>
      <SectionList
        sections={secoes}
        keyExtractor={p => String(p.id)}
        contentContainerStyle={{ padding: 16, paddingBottom: 120 }}
        stickySectionHeadersEnabled={false}
        ListHeaderComponent={
          <View style={est.cabecalho}>
            <Text style={{ color: 'rgba(255,255,255,0.8)', fontSize: 13 }}>{t('loja.cabecalho', { voo: estado.voo?.numero ?? '', lugar: estado.voo?.lugar ?? '—' })}</Text>
            <Text style={{ ...titulo, color: '#fff', fontSize: 23, marginTop: 4 }}>{estado.voo ? `${estado.voo.origem.cidade} → ${estado.voo.destino.cidade}` : t('titulo.loja')}</Text>
            {desconto > 0 && <Text style={{ color: cores.ocre, fontWeight: '600' }}>{t('loja.desconto', { n: desconto })}</Text>}
          </View>
        }
        renderSectionHeader={({ section }) => <Text style={est.secao}>{section.title}</Text>}
        renderItem={({ item: p }) => {
          const q = qtd(p.id);
          const semMais = p.esgotado || q >= p.stock;
          return (
            <View style={[est.produto, p.esgotado && { opacity: 0.55 }]}>
              <View style={{ flex: 1 }}>
                <Text style={{ fontWeight: '600', color: cores.texto }}>
                  {p.nome}{p.exclusivo_nivel ? <Text style={{ color: cores.cinza, fontWeight: '400', fontSize: 12 }}>{t('loja.nivel', { nivel: p.exclusivo_nivel })}</Text> : null}
                </Text>
                {p.descricao ? <Text style={{ color: cores.cinza, fontSize: 12 }}>{p.descricao}</Text> : null}
                <View style={{ flexDirection: 'row', gap: 6, alignItems: 'baseline', marginTop: 4 }}>
                  <Text style={{ fontWeight: '600', color: cores.azul, ...numeros }}>{euros(p.preco_final)}</Text>
                  {p.preco_final < p.preco && <Text style={{ color: cores.cinza, fontSize: 12, textDecorationLine: 'line-through' }}>{euros(p.preco)}</Text>}
                  {p.maiores_18 && <Text style={{ color: cores.barro, fontSize: 12 }}>+18</Text>}
                  {p.esgotado
                    ? <Text style={est.esgotado}>{t('comum.esgotado')}</Text>
                    : p.stock <= 5 && <Text style={{ color: cores.barro, fontSize: 12, fontWeight: '600' }}>{t('loja.ultimas', { n: p.stock })}</Text>}
                </View>
              </View>
              <View style={est.qtd}>
                {q > 0 && (
                  <>
                    <Pressable onPress={() => carrinho.remover(p.id)} style={est.btnQtd} accessibilityLabel={t('loja.tirar', { nome: p.nome })}>
                      <Ionicons name="remove" size={18} color={cores.azul} />
                    </Pressable>
                    <Text style={{ fontWeight: '600', minWidth: 18, textAlign: 'center' }}>{q}</Text>
                  </>
                )}
                <Pressable disabled={semMais} onPress={() => carrinho.adicionar(p)} style={[est.btnQtd, est.btnMais, semMais && { opacity: 0.35 }]} accessibilityLabel={t('loja.adicionar', { nome: p.nome })}>
                  <Ionicons name="add" size={18} color="#fff" />
                </Pressable>
              </View>
            </View>
          );
        }}
      />
      {itens > 0 && (
        <Pressable onPress={() => router.push('/bordo/pagar')} style={est.barraCarrinho}>
          <View style={est.badge}><Text style={{ fontWeight: '600', color: cores.azul }}>{itens}</Text></View>
          <Text style={{ color: '#fff', fontWeight: '600', fontSize: 16, flex: 1 }}>{t('loja.carrinho')}</Text>
          <Text style={{ color: '#fff', fontWeight: '600', fontSize: 16 }}>{euros(total)}</Text>
        </Pressable>
      )}
    </SafeAreaView>
  );
}

const est = StyleSheet.create({
  cabecalho: { backgroundColor: cores.azulEscuro, borderRadius: raio.grande, padding: 18, marginBottom: 8 },
  secao: { ...titulo, color: cores.azulEscuro, fontSize: 17, marginTop: 16, marginBottom: 8 },
  produto: { flexDirection: 'row', alignItems: 'center', backgroundColor: '#fff', borderRadius: 16, padding: 14, marginBottom: 8, borderWidth: 1, borderColor: cores.linha, gap: 10 },
  qtd: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  btnQtd: { width: 44, height: 44, borderRadius: 22, borderWidth: 1.5, borderColor: cores.azul, alignItems: 'center', justifyContent: 'center' },
  btnMais: { backgroundColor: cores.azul },
  barraCarrinho: { position: 'absolute', left: 16, right: 16, bottom: 24, backgroundColor: cores.azulEscuro, borderRadius: raio.grande, padding: 16, flexDirection: 'row', alignItems: 'center', gap: 12, ...sombra },
  esgotado: { color: cores.erro, fontSize: 12, fontWeight: '600' },
  badge: { backgroundColor: cores.ocre, width: 30, height: 30, borderRadius: 15, alignItems: 'center', justifyContent: 'center' },
});
