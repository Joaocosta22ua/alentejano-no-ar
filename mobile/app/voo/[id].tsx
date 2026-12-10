/** Compra: resumo do voo, passageiros, escolha de lugares, pagamento simulado e animação de "voo comprado". */
import { router, useLocalSearchParams } from 'expo-router';
import React, { useEffect, useMemo, useState } from 'react';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api, ErroApi } from '../../src/api';
import { useAuth } from '../../src/auth';
import VooComprado from '../../src/components/VooComprado';
import { BotaoSegurar } from '../../src/components/efeitos';
import { ACarregar, Aviso, Botao, Campo, Cartao, s } from '../../src/components/ui';
import { cores, euros, horaLocal, numeros, titulo } from '../../src/tema';
import type { Lugar, Reserva, Voo } from '../../src/tipos';
import { useIdioma } from '../../src/i18n';

type Pax = { nome: string; apelido: string; data_nascimento: string; lugar_id: number | null };

export default function Comprar() {
  const { id, classe = 'ECO', pax = '1' } = useLocalSearchParams<{ id: string; classe: string; pax: string }>();
  const { utilizador: u, atualizar } = useAuth();
  const { t } = useIdioma();
  const n = Math.max(1, Math.min(9, Number(pax)));
  const [voo, setVoo] = useState<Voo | null>(null);
  const [lugares, setLugares] = useState<Lugar[]>([]);
  const [passageiros, setPassageiros] = useState<Pax[]>(() =>
    Array.from({ length: n }, (_, i) => ({ nome: i === 0 ? u?.nome ?? '' : '', apelido: i === 0 ? u?.apelido ?? '' : '', data_nascimento: '', lugar_id: null })));
  const [ativo, setAtivo] = useState(0);
  const [metodo, setMetodo] = useState<'cartao_simulado' | 'mbway_simulado'>('cartao_simulado');
  const [erro, setErro] = useState<string | null>(null);
  const [campos, setCampos] = useState<Record<string, string>>({});
  const [aComprar, setAComprar] = useState(false);
  const [reserva, setReserva] = useState<Reserva | null>(null);
  const [codigo, setCodigo] = useState('');
  const [vale, setVale] = useState<{ descricao: string; desconto: number; total: number } | null>(null);
  const [msgCodigo, setMsgCodigo] = useState<string | null>(null);

  useEffect(() => {
    Promise.all([
      api<{ voo: Voo }>(`voos/${id}`, { semAuth: true, query: { classe } }),
      api<{ lugares: Lugar[] }>(`voos/${id}/lugares`, { semAuth: true }),
    ]).then(([v, l]) => { setVoo(v.voo); setLugares(l.lugares); })
      .catch(e => setErro(e instanceof ErroApi ? e.message : t('reserva.erro_voo')));
  }, [id, classe]);

  const classeId = { ECO: 1, EXE: 2, PRI: 3 }[classe as 'ECO'] ?? 1;
  const filas = useMemo(() => {
    const m = new Map<number, Lugar[]>();
    lugares.forEach(l => m.set(l.fila, [...(m.get(l.fila) ?? []), l]));
    return [...m.entries()];
  }, [lugares]);
  const nomeLugar = (lid: number | null) => { const l = lugares.find(x => x.id === lid); return l ? `${l.fila}${l.letra}` : t('reserva.automatico'); };

  const subtotal = (voo?.preco ?? 0) * n;
  const desconto = Math.round(subtotal * (u?.desconto_percent ?? 0)) / 100;
  const muda = (i: number, k: keyof Pax, v: string) => setPassageiros(p => p.map((x, j) => (j === i ? { ...x, [k]: v } : x)));

  function tocarLugar(l: Lugar) {
    const dono = passageiros.findIndex(p => p.lugar_id === l.id);
    if (dono >= 0 && dono !== ativo) return;
    setPassageiros(p => p.map((x, j) => (j === ativo ? { ...x, lugar_id: dono === ativo ? null : l.id } : x)));
    const proximo = passageiros.findIndex((p, j) => j !== ativo && p.lugar_id === null);
    if (dono !== ativo && proximo >= 0) setAtivo(proximo);
  }

  async function aplicarCodigo() {
    const c = codigo.trim().toUpperCase();
    setCodigo(c); setVale(null); setMsgCodigo(null);
    if (!c) return;
    try {
      const d = await api<{ descricao: string; desconto: number; total: number }>('reservas/codigo', {
        metodo: 'POST', corpo: { voo_id: Number(id), classe, passageiros: n, codigo: c },
      });
      setVale(d);
    } catch (e) {
      setMsgCodigo(e instanceof ErroApi ? e.message : t('reserva.codigo_invalido'));
    }
  }

  async function comprar() {
    setErro(null); setCampos({});
    setAComprar(true);
    try {
      const d = await api<{ reserva: Reserva }>('reservas', {
        metodo: 'POST',
        corpo: {
          voo_id: Number(id), classe, metodo, codigo_desconto: vale ? codigo : undefined,
          passageiros: passageiros.map((p, i) => ({ ...p, lugar_id: p.lugar_id ?? undefined, titular: i === 0 })),
        },
      });
      setReserva(d.reserva);
      atualizar().catch(() => {});
    } catch (e) {
      if (e instanceof ErroApi) { setErro(e.message); setCampos(e.campos ?? {}); } else setErro(t('reserva.falhou'));
    } finally {
      setAComprar(false);
    }
  }

  const lado = Math.max(0, ...filas.map(([, ls]) => ls.length)) > 6 ? 28 : 36;   // lugares maiores quando a fila é curta

  if (!voo) return erro ? <View style={s.conteudo}><Aviso texto={erro} /></View> : <ACarregar />;

  return (
    <ScrollView style={s.ecra} contentContainerStyle={s.conteudo} keyboardShouldPersistTaps="handled" automaticallyAdjustKeyboardInsets>
      <Cartao estilo={{ backgroundColor: cores.azulEscuro, borderColor: cores.azulEscuro }}>
        <Text style={{ color: 'rgba(255,255,255,0.8)', fontSize: 13 }}>{voo.numero_voo} · {voo.classe_nome} · {voo.modelo} "{voo.aviao_nome}"</Text>
        <Text style={{ ...titulo, color: '#fff', fontSize: 25, marginTop: 4 }}>{voo.origem_cidade} → {voo.destino_cidade}</Text>
        <Text style={{ color: '#fff', marginTop: 4 }}>
          {horaLocal(voo.partida, voo.origem_fuso, { weekday: 'short', day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })} → {horaLocal(voo.chegada, voo.destino_fuso)}
        </Text>
      </Cartao>

      {passageiros.map((p, i) => (
        <Cartao key={i} estilo={{ marginTop: 12, borderColor: ativo === i ? cores.ocre : cores.linha, borderWidth: 1.5 }}>
          <Pressable onPress={() => setAtivo(i)} style={{ flexDirection: 'row', justifyContent: 'space-between', marginBottom: 10 }}>
            <Text style={{ fontWeight: '600', color: cores.azulEscuro, fontSize: 16 }}>{t('reserva.passageiro', { n: i + 1 })}{i === 0 ? t('reserva.tu') : ''}</Text>
            <Text style={{ color: cores.azul, fontWeight: '600' }}>{t('reserva.lugar', { lugar: nomeLugar(p.lugar_id) })}</Text>
          </Pressable>
          <Campo rotulo={t('comum.nome')} value={p.nome} onChangeText={v => muda(i, 'nome', v)} erro={campos[`p${i}_nome`]} />
          <Campo rotulo={t('comum.apelido')} value={p.apelido} onChangeText={v => muda(i, 'apelido', v)} erro={campos[`p${i}_apelido`]} />
          <Campo rotulo={t('comum.nascimento')} value={p.data_nascimento} onChangeText={v => muda(i, 'data_nascimento', v)}
            placeholder="1999-05-14" keyboardType="numbers-and-punctuation" erro={campos[`p${i}_data_nascimento`]} />
        </Cartao>
      ))}

      <Cartao estilo={{ marginTop: 12 }}>
        <Text style={{ ...titulo, color: cores.azulEscuro, fontSize: 18 }}>{t('reserva.escolhe_lugar', { n: ativo + 1 })}</Text>
        <Text style={{ color: cores.cinza, fontSize: 13, marginBottom: 10 }}>{t('reserva.lugar_ajuda')}</Text>
        <ScrollView style={est.aviao} nestedScrollEnabled>
          {filas.map(([fila, ls]) => (
            <View key={fila} style={est.fila}>
              <Text style={est.numFila}>{fila}</Text>
              {ls.map((l, k) => {
                const corredorAntes = k > 0 && ls[k - 1].tipo === 'corredor' && l.tipo === 'corredor';
                const meu = passageiros.some(p => p.lugar_id === l.id);
                const disponivel = l.classe_id === classeId && !l.ocupado;
                return (
                  <React.Fragment key={l.id}>
                    {corredorAntes && <View style={{ width: 14 }} />}
                    <Pressable disabled={!disponivel} onPress={() => tocarLugar(l)}
                      style={[est.lugar, { width: lado, height: lado }, disponivel ? est.livre : l.classe_id === classeId ? est.ocupado : est.outra, meu && est.meu,
                        l.saida_emergencia && { borderStyle: 'dashed' }]}>
                      {disponivel && <Text style={{ fontSize: 12, fontWeight: '600', color: meu ? cores.texto : cores.azul }}>{l.letra}</Text>}
                    </Pressable>
                  </React.Fragment>
                );
              })}
            </View>
          ))}
        </ScrollView>
      </Cartao>

      <Cartao estilo={{ marginTop: 12 }}>
        <Text style={{ ...titulo, color: cores.azulEscuro, fontSize: 18, marginBottom: 4 }}>{t('reserva.pagamento')}</Text>
        <Text style={{ color: cores.cinza, fontSize: 13, marginBottom: 10 }}>{t('reserva.sem_dados')}</Text>
        <View style={{ flexDirection: 'row', gap: 8 }}>
          {([['cartao_simulado', t('reserva.cartao')], ['mbway_simulado', 'MB WAY']] as const).map(([m, t]) => (
            <Pressable key={m} onPress={() => setMetodo(m)} style={[est.metodo, metodo === m && est.metodoAtivo]}>
              <Text style={{ fontWeight: '600', color: metodo === m ? '#fff' : cores.azul }}>{t}</Text>
            </Pressable>
          ))}
        </View>
        <View style={est.total}>
          <Text style={{ color: cores.cinza }}>{n} × {euros(voo.preco)}</Text><Text>{euros(subtotal)}</Text>
        </View>
        {desconto > 0 && <View style={est.total}><Text style={{ color: cores.verde }}>{t('reserva.desconto_nivel', { nivel: u?.nivel ?? '' })}</Text><Text style={{ color: cores.verde }}>−{euros(desconto)}</Text></View>}
        {vale && <View style={est.total}><Text style={{ color: cores.verde }}>{t('reserva.codigo', { codigo })}</Text><Text style={{ color: cores.verde }}>−{euros(vale.desconto)}</Text></View>}
        <View style={[est.total, { marginBottom: 12 }]}>
          <Text style={{ fontWeight: '600', fontSize: 16 }}>{t('comum.total')}</Text>
          <Text style={{ fontWeight: '600', fontSize: 22, color: cores.azul, ...numeros }}>{euros(vale ? vale.total : subtotal - desconto)}</Text>
        </View>
        <View style={{ flexDirection: 'row', gap: 8, alignItems: 'flex-end', marginBottom: 12 }}>
          <View style={{ flex: 1 }}>
            <Campo rotulo={t('reserva.codigo_campo')} value={codigo} onChangeText={t => { setCodigo(t.toUpperCase()); setVale(null); }}
              autoCapitalize="characters" maxLength={10} placeholder="A1B2C3D4E5" erro={msgCodigo ?? undefined} />
          </View>
          <Botao titulo={t('reserva.aplicar')} variante="contorno" onPress={aplicarCodigo} estilo={{ marginBottom: 14, minHeight: 48, paddingVertical: 10 }} />
        </View>
        {vale && <Aviso tipo="sucesso" texto={vale.descricao} />}
        {erro && <Aviso texto={erro} />}
        <BotaoSegurar titulo={t('reserva.pagar')} tituloAPremir={t('reserva.a_confirmar')} aoConfirmar={comprar} aCarregar={aComprar} />
      </Cartao>

      {reserva && (
        <VooComprado visivel
          origem={{ iata: voo.origem_iata, cidade: voo.origem_cidade }} destino={{ iata: voo.destino_iata, cidade: voo.destino_cidade }}
          codigo={reserva.codigo} pontos={reserva.pontos_ganhos}
          aoFechar={() => { setReserva(null); router.replace({ pathname: '/bilhetes', params: { reserva: reserva.codigo } }); }} />
      )}
    </ScrollView>
  );
}

const est = StyleSheet.create({
  aviao: { maxHeight: 360, backgroundColor: '#F4F1EA', borderRadius: 14, padding: 10 },
  fila: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', marginBottom: 5, gap: 4 },
  numFila: { width: 20, fontSize: 12, color: cores.cinza, textAlign: 'right', marginRight: 4 },
  lugar: { borderRadius: 8, alignItems: 'center', justifyContent: 'center', borderWidth: 1.5, borderColor: 'transparent' },
  livre: { backgroundColor: '#fff', borderColor: cores.azul },
  ocupado: { backgroundColor: '#CFC9BC' },
  outra: { backgroundColor: '#EBE6DB' },
  meu: { backgroundColor: cores.ocre, borderColor: cores.ocre },
  metodo: { flex: 1, borderWidth: 1.5, borderColor: cores.azul, borderRadius: 14, minHeight: 48, justifyContent: 'center', alignItems: 'center' },
  metodoAtivo: { backgroundColor: cores.azul },
  total: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 8 },
});
