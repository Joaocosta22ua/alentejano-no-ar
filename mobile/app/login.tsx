import { Link, Redirect } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import React, { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ErroApi } from '../src/api';
import { useAuth } from '../src/auth';
import CeuAgora from '../src/components/CeuAgora';
import { Aviso, Botao, Campo, s } from '../src/components/ui';
import { Entrada } from '../src/components/efeitos';
import { Marca, Simbolo } from '../src/components/Marca';
import { cores } from '../src/tema';
import { Ionicons } from '@expo/vector-icons';
import { useIdioma } from '../src/i18n';

export default function Login() {
  const { utilizador, entrar } = useAuth();
  const { t, alternar } = useIdioma();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [erro, setErro] = useState<string | null>(null);
  const [campos, setCampos] = useState<Record<string, string>>({});
  const [aEnviar, setAEnviar] = useState(false);

  if (utilizador) return <Redirect href="/" />;

  async function submeter() {
    setErro(null); setCampos({});
    if (!email.trim() || !password) { setErro(t('login.preenche')); return; }
    setAEnviar(true);
    try {
      await entrar(email.trim().toLowerCase(), password);
    } catch (e) {
      if (e instanceof ErroApi) { setErro(e.message); setCampos(e.campos ?? {}); } else setErro(t('comum.erro'));
    } finally {
      setAEnviar(false);
    }
  }

  return (
    <SafeAreaView edges={['top']} style={[s.ecra, { backgroundColor: cores.azul }]}>
      <StatusBar style="light" />
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
        <ScrollView contentContainerStyle={{ flexGrow: 1, justifyContent: 'flex-end' }} keyboardShouldPersistTaps="handled">
          <Entrada estilo={est.topo}>
            <View style={est.logo}><Simbolo tamanho={84} /></View>
            <Marca tamanho={32} fundo="escuro" simbolo={false} />
            <Text style={est.slogan}>{t('login.slogan')}</Text>
          </Entrada>
          <Entrada indice={1} estilo={{ paddingHorizontal: 16, marginBottom: 20 }}>
            <CeuAgora compacto />
          </Entrada>
          <Entrada indice={2} estilo={est.folha}>
            <Text style={s.titulo}>{t('login.titulo')}</Text>
            <Text style={{ color: cores.cinza, marginBottom: 18 }}>{t('login.sub')}</Text>
            {erro && <Aviso texto={erro} />}
            <Campo rotulo={t('comum.email')} value={email} onChangeText={setEmail} autoCapitalize="none" autoComplete="email"
              keyboardType="email-address" textContentType="emailAddress" erro={campos.email} />
            <Campo rotulo={t('login.password')} value={password} onChangeText={setPassword} secureTextEntry autoComplete="password"
              textContentType="password" erro={campos.password} onSubmitEditing={submeter} />
            <Botao titulo={t('login.botao')} onPress={submeter} aCarregar={aEnviar} variante="azul" />
            <Link href="/registo" style={est.link}>{t('login.sem_conta')}<Text style={{ fontWeight: '600' }}>{t('login.cria')}</Text></Link>
            <Pressable onPress={alternar} accessibilityRole="button" style={est.idioma}>
              <Ionicons name="language-outline" size={18} color={cores.cinza} />
              <Text style={{ color: cores.cinza }}>{t('idioma.mudar')}</Text>
            </Pressable>
          </Entrada>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const est = StyleSheet.create({
  topo: { alignItems: 'center', paddingTop: 28, paddingBottom: 18 },
  logo: { marginBottom: 12 },
  slogan: { color: 'rgba(255,255,255,0.8)', marginTop: 6 },
  folha: { backgroundColor: cores.cal, borderTopLeftRadius: 28, borderTopRightRadius: 28, padding: 24, paddingBottom: 40 },
  idioma: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6, minHeight: 44 },
  link: { textAlign: 'center', marginTop: 12, paddingVertical: 10, color: cores.azul },
});
