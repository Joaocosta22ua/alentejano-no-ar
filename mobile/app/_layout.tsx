import { BricolageGrotesque_800ExtraBold, useFonts } from '@expo-google-fonts/bricolage-grotesque';
import { Fraunces_500Medium } from '@expo-google-fonts/fraunces';
import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider } from '../src/auth';
import { IdiomaProvider, useIdioma } from '../src/i18n';
import { cores, titulo } from '../src/tema';

export default function RootLayout() {
  // Letras da marca e dos títulos (são pequenas e locais: carrega quase instantaneamente). Se falhar, segue com a letra do sistema.
  const [fonteOk, fonteErro] = useFonts({ BricolageGrotesque_800ExtraBold, Fraunces_500Medium });
  if (!fonteOk && !fonteErro) return null;
  return (
    <SafeAreaProvider>
      <IdiomaProvider>
        <AuthProvider>
          <Navegacao />
        </AuthProvider>
      </IdiomaProvider>
    </SafeAreaProvider>
  );
}

function Navegacao() {
  const { t } = useIdioma();
  return (
    <>
        <StatusBar style="dark" />
        <Stack
          screenOptions={{
            headerStyle: { backgroundColor: cores.cal },
            headerTintColor: cores.azulEscuro,
            headerTitleStyle: { ...titulo, fontSize: 19 },
            contentStyle: { backgroundColor: cores.cal },
            headerShadowVisible: false,
          }}>
          <Stack.Screen name="(tabs)" options={{ headerShown: false }} />
          <Stack.Screen name="login" options={{ headerShown: false }} />
          <Stack.Screen name="registo" options={{ title: t('titulo.registo') }} />
          <Stack.Screen name="voo/[id]" options={{ title: t('titulo.reservar') }} />
          <Stack.Screen name="bordo/index" options={{ title: t('titulo.loja') }} />
          <Stack.Screen name="bordo/pagar" options={{ title: t('titulo.pagamento') }} />
        </Stack>
    </>
  );
}
