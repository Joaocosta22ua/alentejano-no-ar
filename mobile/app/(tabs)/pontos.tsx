/** Pontos: saldo, recompensas (trocar) e histórico. */
import { useFocusEffect } from 'expo-router';
import React, { useCallback, useState } from 'react';
import { Alert, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api, ErroApi } from '../../src/api';
import { useAuth } from '../../src/auth';
import { Contador, Cupao, Entrada } from '../../src/components/efeitos';
import { ACarregar, Cartao, s } from '../../src/components/ui';
import { cores, mono, numeros, pontos, raio, titulo } from '../../src/tema';
import type { Recompensa } from '../../src/tipos';
import { localeAtual, t as tg, useIdioma } from '../../src/i18n';

interface Codigo { codigo: string; nome: string; estado: string; usar_na_compra: boolean }
interface Dados { codigos: Codigo[]; saldo: number; acumulados: number; nivel: string; recompensas: Recompensa[]; movimentos: { tipo: string; pontos: number; descricao: string; data: string }[] }

export default function Pontos() {
  const { atualizar } = useAuth();
  const { t } = useIdioma();
  const [d, setD] = useState<Dados | null>(null);
  const carregar = useCallback(() => api<Dados>('pontos').then(setD), []);
  useFocusEffect(useCallback(() => { carregar().catch(() => {}); }, [carregar]));

  function trocar(r: Recompensa) {
    Alert.alert(t('pontos.trocar_titulo'), t('pontos.trocar_pergunta', { n: pontos(r.custo_pontos), nome: r.nome }), [
      { text: t('comum.cancelar'), style: 'cancel' },
      {
        text: t('pontos.trocar'), onPress: async () => {
          try {
            const res = await api<{ codigo: string }>('pontos/trocar', { metodo: 'POST', corpo: { recompensa_id: r.id } });
            Alert.alert(t('pontos.feito'), t('pontos.feito_msg', { codigo: res.codigo }));
            await Promise.all([carregar(), atualizar()]);
          } catch (e) {
            Alert.alert(t('pontos.nao_possivel'), e instanceof ErroApi ? e.message : t('pontos.erro_troca'));
          }
        },
      },
    ]);
  }

  if (!d) return <ACarregar />;
  const motivo = { nivel: t('pontos.m_nivel'), esgotada: t('pontos.m_esgotada'), pontos: t('pontos.m_pontos') } as const;

  return (
    <ScrollView style={s.ecra} contentContainerStyle={s.conteudo}>
      <Entrada>
        <View style={est.saldo}>
          <Text style={{ color: 'rgba(255,255,255,0.8)', fontSize: 13 }}>{t('pontos.disponiveis')}</Text>
          <Contador valor={d.saldo} formatar={pontos} estilo={{ color: '#fff', fontSize: 40, fontWeight: '600', ...numeros }} />
          <Text style={{ color: '#fff' }}>{t('pontos.resumo', { nivel: d.nivel, n: pontos(d.acumulados) })}</Text>
        </View>
      </Entrada>

      <Text style={est.secao}>{t('pontos.recompensas')}</Text>
      <Cartao estilo={{ padding: 0 }}>
        {d.recompensas.map((r, i) => (
          <View key={r.id} style={[est.mov, i > 0 && est.divisoria]}>
            <View style={{ flex: 1 }}>
              <Text style={{ fontWeight: '600', fontSize: 15, color: cores.texto }}>{r.nome}</Text>
              <Text style={{ color: cores.cinza, fontSize: 13 }}>{r.descricao}</Text>
              <Text style={{ color: cores.azul, fontWeight: '600', marginTop: 4, ...numeros }}>{t('pontos.pts', { n: pontos(r.custo_pontos) })}{r.nivel_minimo ? t('pontos.nivel_min', { nivel: r.nivel_minimo }) : ''}</Text>
            </View>
            {r.pode_trocar ? (
              <Pressable onPress={() => trocar(r)} accessibilityRole="button" accessibilityLabel={t('pontos.trocar_por', { nome: r.nome })}
                style={({ pressed }) => [est.trocar, pressed && { opacity: 0.8 }]}>
                <Text style={{ fontWeight: '600', color: cores.texto }}>{t('pontos.trocar')}</Text>
              </Pressable>
            ) : <Text style={{ color: cores.cinza, fontSize: 13 }}>{motivo[r.motivo ?? 'pontos']}</Text>}
          </View>
        ))}
      </Cartao>

      {d.codigos.length > 0 && (
        <>
          <Text style={est.secao}>{t('pontos.codigos')}</Text>
          {d.codigos.map((k, i) => (
            <Entrada key={k.codigo} indice={i}>
              <Cupao destaque={destaqueCodigo(k.nome)} legenda={k.estado === 'ativo' ? t('pontos.c_codigo') : k.estado === 'usado' ? t('pontos.c_usado') : t('pontos.c_expirado')}
                apagado={k.estado !== 'ativo'} cor={k.usar_na_compra ? cores.ocre : '#9CC0F5'}>
                <Text selectable style={{ fontWeight: '600', fontSize: 18, letterSpacing: 1, fontFamily: mono, color: cores.azulEscuro }}>{k.codigo}</Text>
                <Text style={{ color: cores.texto }} numberOfLines={1}>{k.nome}</Text>
                <Text style={{ color: cores.cinza, fontSize: 12 }}>
                  {k.estado !== 'ativo' ? (k.estado === 'usado' ? t('pontos.ja_usado') : t('pontos.expirado')) : k.usar_na_compra ? t('pontos.usa_compra') : t('pontos.mostra')}
                </Text>
              </Cupao>
            </Entrada>
          ))}
        </>
      )}

      <Text style={est.secao}>{t('pontos.historico')}</Text>
      <Cartao estilo={{ padding: 0 }}>
        {d.movimentos.map((m, i) => (
          <View key={i} style={[est.mov, i > 0 && est.divisoria]}>
            <View style={{ flex: 1 }}>
              <Text style={{ color: cores.texto, fontSize: 14 }}>{m.descricao}</Text>
              <Text style={{ color: cores.cinza, fontSize: 13 }}>{new Date(m.data).toLocaleDateString(localeAtual())}</Text>
            </View>
            <Text style={{ fontWeight: '600', color: m.pontos > 0 ? cores.verde : cores.barro, ...numeros }}>{m.pontos > 0 ? '+' : ''}{pontos(m.pontos)}</Text>
          </View>
        ))}
      </Cartao>
    </ScrollView>
  );
}

/** "Desconto de 10 €" -> "-10€"; "15% em …" -> "-15%"; voo/outros -> ícone. */
function destaqueCodigo(nome: string): string {
  const m = nome.match(/(\d+)\s*(€|%)/);
  if (m) return `-${m[1]}${m[2]}`;
  return /voo/i.test(nome) ? tg('pontos.voo') : tg('pontos.brinde');
}

const est = StyleSheet.create({
  saldo: { backgroundColor: cores.azulEscuro, borderRadius: raio.grande, padding: 20, marginBottom: 6, overflow: 'hidden' },
  secao: { ...titulo, color: cores.azulEscuro, fontSize: 18, marginTop: 18, marginBottom: 10 },
  trocar: { backgroundColor: cores.ocre, borderRadius: raio.medio, paddingHorizontal: 14, minHeight: 44, justifyContent: 'center' },
  divisoria: { borderTopWidth: 1, borderTopColor: cores.linha },
  mov: { flexDirection: 'row', alignItems: 'center', padding: 14, gap: 10 },
});
