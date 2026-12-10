# Alentejano no Ar — App Android (Expo + React Native + TypeScript)

## O que a app faz

| Separador / ecrã | Funcionalidade |
|---|---|
| **Entrar / Criar conta** | Login com JWT; tokens guardados no **SecureStore** (Android Keystore) |
| **Início** | Nível e pontos, **mapa do mundo** com países visitados e rotas, estatísticas, regalias. Durante um voo aparece o cartão **"Estás a bordo!"** |
| **Voos** | Pesquisa (origem, destino, dia, pessoas, classe) |
| **Reservar** | Passageiros, **mapa de lugares**, pagamento simulado, **animação do avião** ao comprar |
| **Bilhetes** | Cartões de embarque com **QR code** (desliza entre bilhetes) |
| **Pontos** | Recompensas (trocar), histórico |
| **Loja de bordo** | Menu por categorias, carrinho e pagamento só por aproximação (**NFC**, cartão branco) — cabine sem dinheiro |

Estrutura:
```
mobile/
├── app/                  ← ecrãs (expo-router: um ficheiro = um ecrã)
│   ├── _layout.tsx       ← navegação + sessão
│   ├── login.tsx · registo.tsx
│   ├── (tabs)/           ← separadores: index (início), voos, bilhetes, pontos
│   ├── voo/[id].tsx      ← compra
│   └── bordo/            ← loja de bordo (index) e pagamento (pagar)
└── src/
    ├── api.ts            ← pedidos à API, JWT, renovação automática com refresh token
    ├── auth.tsx          ← contexto da sessão
    ├── nfc.ts            ← leitura do UID dos cartões NFC
    ├── carrinho.ts       ← carrinho da loja de bordo
    ├── tema.ts · tipos.ts
    └── components/       ← ui, MapaMundo, VooComprado (animação)
```

## Preparar (uma vez)

Precisas de **Node.js 20+** (`node -v` no Terminal; se não tiveres: https://nodejs.org → versão LTS)
e do **Android Studio** (para o SDK do Android e o emulador).

```bash
cd ~/Desktop/"Alentejano no Ar"/mobile
npm install
npx expo install --fix        # acerta as versões das bibliotecas à versão do Expo
cp .env.example .env          # e edita o endereço da API (ver abaixo)
```

## Correr (Expo Go, iPhone e emulador Android)

A app usa a API publicada no servidor da escola (`.env` já aponta para lá). Não é preciso VPN nem o PHP do Mac.

1. No Mac:
   ```bash
   cd ~/Desktop/"Alentejano no Ar"/mobile
   npm run go
   ```
   Com a cache guardada, abre em cerca de 30 segundos. Se a app ficar estranha, `npm run go:limpo` apaga a cache (demora vários minutos).
2. **iPhone:** o iPhone e o Mac na mesma rede (o hotspot do iPhone serve). Abrir a Câmara, apontar ao QR do terminal e tocar em "Abrir no Expo Go". O Expo Go tem de ter sessão iniciada na mesma conta Expo do Mac.
3. **Emulador Android:** abrir o emulador (Android Studio → Device Manager → Medium_Phone) e carregar em `a` no terminal do Expo.
4. O botão flutuante "Tools" do Expo Go fica no canto de cima à direita. É do Expo, não da app. O "Terminar sessão" está no fim do Início.

Para testar com o PHP do Mac em vez do servidor da escola, mudar o `.env` (emulador: `http://10.0.2.2:8000/api/v1/index.php?r=`; telemóvel: `http://<IP do Mac>:8000/api/v1/index.php?r=`) e reiniciar o Expo.

### Build nativa com NFC

1. **Com NFC (telemóvel real, Xiaomi Redmi Note 9 Pro):** ligar o telemóvel por USB com a *Depuração USB* ativa
   (Definições → Sobre o telemóvel → tocar 7× em "Versão MIUI" → Definições adicionais → Opções de programador → Depuração USB) e:
   ```bash
   npx expo run:android
   ```
   Isto cria uma *development build* com o módulo nativo de NFC (a Expo Go não tem NFC).
   Nas vezes seguintes basta `npm start` e abrir a app "Alentejano no Ar" no telemóvel.
No Expo Go não há NFC: na loja de bordo aparece um botão para simular o cartão demo.

## Demonstração da loja de bordo

1. Entrar na app com `joao@exemplo.pt` / `Cliente@2026`.
2. No back-office do site (admin), abrir o voo **AN999** e mudar o estado para **em_voo**.
3. Na app, puxar para atualizar o Início → aparece "Estás a bordo do AN999!" → loja → carrinho → **Cartão (NFC)** → aproximar o cartão.
4. Se o cartão ainda não estiver registado, a app mostra o UID → registá-lo em **Back-office → Cartões NFC** com um saldo e repetir.

## Segurança

- Tokens só no **SecureStore** (encriptado pelo Android Keystore), nunca em AsyncStorage.
- Access token de 15 min em memória; renovação automática com **refresh token rodado** a cada uso.
- Ao terminar sessão, o refresh token é revogado no servidor.
- Os preços da loja de bordo e dos bilhetes são sempre calculados no servidor.
- O cartão NFC só envia o **UID**; o saldo é fictício e está no servidor.
