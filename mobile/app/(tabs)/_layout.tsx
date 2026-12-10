import { Ionicons } from '@expo/vector-icons';
import { Redirect, Tabs } from 'expo-router';
import React from 'react';
import { useAuth } from '../../src/auth';
import { ACarregar } from '../../src/components/ui';
import { cores, titulo } from '../../src/tema';
import { useIdioma } from '../../src/i18n';

type Icone = React.ComponentProps<typeof Ionicons>['name'];

export default function TabsLayout() {
  const { utilizador, aCarregar } = useAuth();
  const { t } = useIdioma();
  if (aCarregar) return <ACarregar />;
  if (!utilizador) return <Redirect href="/login" />;

  const icone = (nome: Icone) => ({ color, size }: { color: unknown; size: number }) => <Ionicons name={nome} color={color as string} size={size} />;
  return (
    <Tabs
      screenOptions={{
        tabBarActiveTintColor: cores.azul,
        tabBarInactiveTintColor: cores.cinza,
        tabBarStyle: { backgroundColor: '#fff', borderTopColor: cores.linha, paddingTop: 4 },
        headerStyle: { backgroundColor: cores.cal },
        headerTitleStyle: { ...titulo, fontSize: 19, color: cores.azulEscuro },
        headerShadowVisible: false,
        sceneStyle: { backgroundColor: cores.cal },
      }}>
      <Tabs.Screen name="index" options={{ title: t('menu.inicio'), headerShown: false, tabBarIcon: icone('earth') }} />
      <Tabs.Screen name="voos" options={{ title: t('menu.voos'), tabBarIcon: icone('airplane') }} />
      <Tabs.Screen name="bilhetes" options={{ title: t('menu.bilhetes'), tabBarIcon: icone('qr-code') }} />
      <Tabs.Screen name="pontos" options={{ title: t('menu.pontos'), tabBarIcon: icone('star') }} />
    </Tabs>
  );
}
