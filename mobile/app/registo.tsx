import { Redirect } from 'expo-router';
import React, { useState } from 'react';
import { ScrollView, Text } from 'react-native';
import { ErroApi } from '../src/api';
import { useAuth } from '../src/auth';
import { Aviso, Botao, Campo, s } from '../src/components/ui';
import { cores } from '../src/tema';
import { useIdioma } from '../src/i18n';

export default function Registo() {
  const { utilizador, registar } = useAuth();
  const { t } = useIdioma();
  const [d, setD] = useState({ nome: '', apelido: '', email: '', data_nascimento: '', password: '' });
  const [erro, setErro] = useState<string | null>(null);
  const [campos, setCampos] = useState<Record<string, string>>({});
  const [aEnviar, setAEnviar] = useState(false);
  const muda = (k: keyof typeof d) => (v: string) => setD(x => ({ ...x, [k]: v }));

  if (utilizador) return <Redirect href="/" />;

  async function submeter() {
    setErro(null); setCampos({});
    setAEnviar(true);
    try {
      await registar({ ...d, email: d.email.trim().toLowerCase() });
    } catch (e) {
      if (e instanceof ErroApi) { setErro(e.message); setCampos(e.campos ?? {}); } else setErro(t('comum.erro'));
    } finally {
      setAEnviar(false);
    }
  }

  return (
    <ScrollView style={s.ecra} contentContainerStyle={s.conteudo} keyboardShouldPersistTaps="handled" automaticallyAdjustKeyboardInsets>
      <Text style={{ color: cores.cinza, marginBottom: 16 }}>{t('registo.sub1')}<Text style={{ fontWeight: '600', color: cores.ocreEscuro }}>{t('registo.sub2')}</Text>.</Text>
      {erro && <Aviso texto={erro} />}
      <Campo rotulo={t('comum.nome')} value={d.nome} onChangeText={muda('nome')} autoComplete="given-name" erro={campos.nome} />
      <Campo rotulo={t('comum.apelido')} value={d.apelido} onChangeText={muda('apelido')} autoComplete="family-name" erro={campos.apelido} />
      <Campo rotulo={t('comum.email')} value={d.email} onChangeText={muda('email')} autoCapitalize="none" keyboardType="email-address" autoComplete="email" erro={campos.email} />
      <Campo rotulo={t('comum.nascimento')} value={d.data_nascimento} onChangeText={muda('data_nascimento')} placeholder="1999-05-14"
        keyboardType="numbers-and-punctuation" erro={campos.data_nascimento} />
      <Campo rotulo={t('registo.password')} value={d.password} onChangeText={muda('password')} secureTextEntry
        autoComplete="new-password" erro={campos.password} />
      <Botao titulo={t('registo.botao')} onPress={submeter} aCarregar={aEnviar} variante="azul" />
    </ScrollView>
  );
}
