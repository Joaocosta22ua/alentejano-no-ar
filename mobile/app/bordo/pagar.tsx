/**
 * Pagamento a bordo: resumo do carrinho + pagamento com cartão por aproximação (NFC).
 * A cabine é "cashless" (como na maioria das companhias): não se aceita dinheiro.
 * NFC: animação "aproxima o cartão", lê o UID da tag e o servidor aprova/recusa (saldo fictício).
 */
import { Ionicons } from '@expo/vector-icons';
import * as Haptics from 'expo-haptics';
import { router } from 'expo-router';
import React, { useEffect, useRef, useState } from 'react';
import { Animated, Easing, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api, ErroApi } from '../../src/api';
import { carrinho, useCarrinho } from '../../src/carrinho';
import { Entrada, MolduraBrilhante, Salto } from '../../src/components/efeitos';
import { Marca } from '../../src/components/Marca';
import { Aviso, Botao, Cartao, s } from '../../src/components/ui';
import { cancelarLeitura, lerUidCartao, nfcDisponivel } from '../../src/nfc';
import { cores, euros, titulo } from '../../src/tema';
import { useIdioma } from '../../src/i18n';

type Fase = 'escolher' | 'nfc' | 'a_processar' | 'sucesso' | 'erro';
interface Resultado { total: number; estado: string; saldo_cartao: number | null; mensagem: string }

export default function Pagar() {
  const { linhas, total } = useCarrinho();
  const { t } = useIdioma();
  const [fase, setFase] = useState<Fase>('escolher');
  const [nfc, setNfc] = useState<{ suportado: boolean; ligado: boolean } | null>(null);
  const [resultado, setResultado] = useState<Resultado | null>(null);
  const [erro, setErro] = useState<string | null>(null);
  const onda = useRef(new Animated.Value(0)).current;
  const cancelado = useRef(false);

  useEffect(() => { nfcDisponivel().then(setNfc); return () => cancelarLeitura(); }, []);

  useEffect(() => {
    if (fase !== 'nfc') return;
    const a = Animated.loop(Animated.timing(onda, { toValue: 1, duration: 1600, easing: Easing.out(Easing.ease), useNativeDriver: true }));
    a.start();
    return () => a.stop();
  }, [fase, onda]);

  async function enviar(nfcUid: string) {
    setFase('a_processar');
    try {
      const d = await api<{ encomenda: Resultado }>('bordo/encomendas', {
        metodo: 'POST',
        corpo: { metodo: 'nfc', nfc_uid: nfcUid, itens: linhas.map(l => ({ produto_id: l.produto.id, quantidade: l.quantidade })) },
      });
      setResultado(d.encomenda);
      setFase('sucesso');
      carrinho.limpar();
      Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success).catch(() => {});
    } catch (e) {
      setErro(e instanceof ErroApi ? e.message : t('pagar.falhou'));
      setFase('erro');
      Haptics.notificationAsync(Haptics.NotificationFeedbackType.Error).catch(() => {});
    }
  }

  async function pagarNfc() {
    setErro(null);
    cancelado.current = false;
    setFase('nfc');
    try {
      const uid = await lerUidCartao();
      Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Medium).catch(() => {});
      await enviar(uid);
    } catch (e) {
      if (!cancelado.current) {
        setErro(e instanceof Error ? e.message : t('pagar.ler_falhou'));
        setFase('erro');
      }
    }
  }

  // ------- ecrãs de resultado
  if (fase === 'sucesso' && resultado) {
    return (
      <View style={[s.ecra, s.centro]}>
        <Salto><View style={est.visto}><Ionicons name="checkmark" size={56} color="#fff" /></View></Salto>
        <Text style={[s.titulo, { textAlign: 'center', marginTop: 18 }]}>{t('pagar.aprovado')}</Text>
        <Text style={{ textAlign: 'center', color: cores.texto, marginVertical: 8 }}>{resultado.mensagem}</Text>
        <Text style={{ fontSize: 28, fontWeight: '600', color: cores.azul }}>{euros(resultado.total)}</Text>
        {resultado.saldo_cartao !== null && <Text style={{ color: cores.cinza, marginTop: 4 }}>{t('pagar.saldo', { valor: euros(resultado.saldo_cartao) })}</Text>}
        <Botao titulo={t('pagar.voltar')} onPress={() => router.back()} estilo={{ marginTop: 24, alignSelf: 'stretch' }} />
      </View>
    );
  }

  if (fase === 'nfc' || fase === 'a_processar') {
    const escala = onda.interpolate({ inputRange: [0, 1], outputRange: [1, 2.4] });
    const opacidade = onda.interpolate({ inputRange: [0, 1], outputRange: [0.6, 0] });
    return (
      <View style={[s.ecra, s.centro]}>
        <View style={{ width: 300, height: 230, alignItems: 'center', justifyContent: 'center' }}>
          {fase === 'nfc' && <Animated.View style={[est.onda, { transform: [{ scale: escala }], opacity: opacidade }]} />}
          <MolduraBrilhante r={20} velocidade={fase === 'nfc' ? 2600 : 900}>
            <View style={est.cartaoNfc}>
              <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }}>
                <Marca tamanho={15} fundo="escuro" />
                <Ionicons name={fase === 'nfc' ? 'wifi' : 'sync'} size={26} color="#fff" style={{ transform: [{ rotate: '90deg' }] }} />
              </View>
              <View style={est.chip} />
              <Text style={{ color: 'rgba(255,255,255,0.75)', fontSize: 12 }}>{t('pagar.a_pagar')}</Text>
              <Text style={{ color: '#fff', fontSize: 26, fontWeight: '600' }}>{euros(total)}</Text>
            </View>
          </MolduraBrilhante>
        </View>
        <Text style={[s.titulo, { textAlign: 'center' }]}>{fase === 'nfc' ? t('pagar.aproxima') : t('pagar.a_processar')}</Text>
        <Text style={{ color: cores.cinza, textAlign: 'center', marginTop: 6 }}>
          {fase === 'nfc' ? t('pagar.encosta') : t('pagar.a_confirmar')}
        </Text>
        {fase === 'nfc' && <Botao titulo={t('comum.cancelar')} variante="contorno" onPress={() => { cancelado.current = true; cancelarLeitura(); setFase('escolher'); }} estilo={{ marginTop: 20, alignSelf: 'stretch' }} />}
      </View>
    );
  }

  // ------- escolher método
  return (
    <ScrollView style={s.ecra} contentContainerStyle={s.conteudo}>
      <Cartao>
        <Text style={{ ...titulo, fontSize: 18, color: cores.azulEscuro, marginBottom: 8 }}>{t('pagar.pedido')}</Text>
        {linhas.map(l => (
          <View key={l.produto.id} style={est.linha}>
            <Text style={{ flex: 1, color: cores.texto }}>{l.quantidade}× {l.produto.nome}</Text>
            <Text style={{ fontWeight: '600' }}>{euros(l.produto.preco_final * l.quantidade)}</Text>
          </View>
        ))}
        <View style={[est.linha, { borderTopWidth: 1, borderTopColor: cores.linha, marginTop: 6, paddingTop: 10 }]}>
          <Text style={{ fontWeight: '600', fontSize: 16 }}>{t('comum.total')}</Text>
          <Text style={{ fontWeight: '600', fontSize: 22, color: cores.azul }}>{euros(total)}</Text>
        </View>
      </Cartao>

      {fase === 'erro' && erro && <View style={{ marginTop: 12 }}><Aviso texto={erro} /></View>}
      {!linhas.length && <View style={{ marginTop: 12 }}><Aviso tipo="info" texto={t('pagar.vazio')} /></View>}

      <Text style={{ ...titulo, fontSize: 18, color: cores.azulEscuro, marginTop: 20, marginBottom: 10 }}>{t('pagar.aproximacao')}</Text>
      <Entrada indice={1}>
      <Pressable disabled={!linhas.length || !nfc?.suportado} onPress={pagarNfc} style={[est.metodo, (!nfc?.suportado || !linhas.length) && { opacity: 0.5 }]}>
        <Ionicons name="wifi" size={28} color={cores.azul} style={{ transform: [{ rotate: '90deg' }] }} />
        <View style={{ flex: 1 }}>
          <Text style={est.metodoTitulo}>{t('pagar.cartao_nfc')}</Text>
          <Text style={{ color: cores.cinza, fontSize: 12 }}>
            {nfc === null ? t('pagar.verificar') : !nfc.suportado ? t('pagar.sem_nfc') : !nfc.ligado ? t('pagar.liga_nfc') : t('pagar.pronto')}
          </Text>
        </View>
      </Pressable>
      </Entrada>

      {__DEV__ && nfc && !nfc.suportado && (
        <Entrada indice={2}>
          <Pressable disabled={!linhas.length} onPress={() => enviar('04A1B2C3D4E580')} style={[est.metodo, est.dev, !linhas.length && { opacity: 0.5 }]}>
            <Ionicons name="phone-portrait-outline" size={24} color={cores.cinza} />
            <View style={{ flex: 1 }}>
              <Text style={est.metodoTitulo}>{t('pagar.simular')}</Text>
              <Text style={{ color: cores.cinza, fontSize: 12 }}>{t('pagar.simular_info')}</Text>
            </View>
          </Pressable>
        </Entrada>
      )}

      <View style={est.semDinheiro}>
        <Ionicons name="information-circle-outline" size={18} color={cores.cinza} />
        <Text style={{ color: cores.cinza, fontSize: 12, flex: 1 }}>{t('pagar.sem_dinheiro')}</Text>
      </View>
    </ScrollView>
  );
}

const est = StyleSheet.create({
  linha: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', paddingVertical: 4 },
  metodo: { flexDirection: 'row', alignItems: 'center', gap: 14, backgroundColor: '#fff', borderRadius: 18, borderWidth: 1, borderColor: cores.linha, padding: 18, marginBottom: 10 },
  metodoTitulo: { fontWeight: '600', fontSize: 16, color: cores.texto },
  onda: { position: 'absolute', width: 160, height: 160, borderRadius: 80, backgroundColor: cores.ocre },
  cartaoNfc: { width: 270, height: 166, padding: 18, justifyContent: 'space-between' },
  chip: { width: 38, height: 28, borderRadius: 6, backgroundColor: cores.ocre, opacity: 0.9 },
  telemovel: { width: 120, height: 120, borderRadius: 60, backgroundColor: cores.azul, alignItems: 'center', justifyContent: 'center' },
  visto: { width: 110, height: 110, borderRadius: 55, backgroundColor: cores.verde, alignItems: 'center', justifyContent: 'center' },
  dev: { borderStyle: 'dashed', borderColor: cores.barro },
  semDinheiro: { flexDirection: 'row', gap: 8, alignItems: 'center', marginTop: 8, paddingHorizontal: 4 },
});
