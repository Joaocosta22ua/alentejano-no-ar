/**
 * Internacionalização (I18N): português e inglês.
 * - O idioma inicial é o do telemóvel (expo-localization); a escolha manual fica guardada no SecureStore.
 * - Nos ecrãs: const { t } = useIdioma();  t('login.titulo')  ou  t('voos.so_lugares', { n: 3 })
 * - Fora de componentes (api.ts, tema.ts): t() e localeAtual() usam o idioma atual.
 * - Os textos que vêm da base de dados (cidades, produtos, recompensas) ficam na língua em que estão guardados.
 */
import { getLocales } from 'expo-localization';
import * as SecureStore from 'expo-secure-store';
import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';

export type Idioma = 'pt' | 'en';

const pt = {
  'comum.a_carregar': 'A carregar…',
  'comum.erro': 'Ocorreu um erro.',
  'comum.cancelar': 'Cancelar',
  'comum.total': 'Total',
  'comum.fechar': 'Fechar',
  'comum.nivel': 'Nível',
  'comum.pontos': 'Pontos',
  'comum.nome': 'Nome',
  'comum.apelido': 'Apelido',
  'comum.email': 'Email',
  'comum.nascimento': 'Data de nascimento (AAAA-MM-DD)',
  'comum.esgotado': 'Esgotado',
  'idioma.mudar': 'English',

  'menu.inicio': 'Início',
  'menu.voos': 'Voos',
  'menu.bilhetes': 'Bilhetes',
  'menu.pontos': 'Pontos',
  'titulo.registo': 'Criar conta',
  'titulo.reservar': 'Reservar',
  'titulo.loja': 'Loja de bordo',
  'titulo.pagamento': 'Pagamento',

  'login.slogan': 'Voa com a calma de quem é do Alentejo',
  'login.titulo': 'Entrar',
  'login.sub': 'O teu bilhete, os teus pontos e a loja de bordo.',
  'login.password': 'Palavra-passe',
  'login.botao': 'Entrar',
  'login.sem_conta': 'Ainda não tens conta? ',
  'login.cria': 'Cria uma',
  'login.preenche': 'Preenche o email e a palavra-passe.',

  'registo.sub1': 'Cria conta e ganha logo ',
  'registo.sub2': '500 pontos',
  'registo.password': 'Palavra-passe (8+, maiúscula, minúscula e número)',
  'registo.botao': 'Criar conta',

  'inicio.para_nivel': '{a} de {b} pontos para {nivel}',
  'inicio.nivel_max': 'Nível máximo',
  'inicio.em_voo': 'Em voo · {voo}',
  'inicio.loja_aberta': 'Lugar {lugar} · loja de bordo aberta ›',
  'inicio.mapa': 'O meu mapa de viagens',
  'inicio.visitado': 'Visitado',
  'inicio.voo_feito': 'Voo feito',
  'inicio.proxima': 'Próxima',
  'inicio.voos': 'voos',
  'inicio.paises': 'países',
  'inicio.cidades': 'cidades',
  'inicio.km': 'km',
  'inicio.sair': 'Terminar sessão',
  'inicio.sair_pergunta': 'Queres sair da tua conta?',
  'inicio.sair_botao': 'Sair',

  'ceu.titulo': 'O céu agora',
  'ceu.avioes': '{n} aviões no ar',
  'ceu.sem_dados': 'Sem dados de momento',
  'ceu.fonte': 'Dados: The OpenSky Network',
  'ceu.pes': 'pés',
  'mapa.erro': 'Não foi possível carregar o mapa.',

  'voos.de': 'De',
  'voos.para': 'Para',
  'voos.escolher': 'Escolher',
  'voos.trocar': 'Trocar origem e destino',
  'voos.ida': 'Ida',
  'voos.pessoas': 'Pessoas',
  'voos.ECO': 'Económica',
  'voos.EXE': 'Executiva',
  'voos.PRI': 'Primeira',
  'voos.procurar': 'Procurar voos',
  'voos.escolhe_destino': 'Escolhe o destino.',
  'voos.iguais': 'A origem e o destino têm de ser diferentes.',
  'voos.erro': 'Erro na pesquisa.',
  'voos.nenhum': 'Não há voos nesta rota neste dia. Experimenta outro dia.',
  'voos.so_lugares': 'Só {n} lugares',
  'voos.atrasado': 'Atrasado',
  'voos.pesquisa': 'Cidade, país ou código',

  'reserva.erro_voo': 'Erro ao carregar o voo.',
  'reserva.automatico': 'automático',
  'reserva.passageiro': 'Passageiro {n}',
  'reserva.tu': ' (tu)',
  'reserva.lugar': 'Lugar: {lugar}',
  'reserva.escolhe_lugar': 'Escolhe o lugar do passageiro {n}',
  'reserva.lugar_ajuda': 'Opcional. Toca num lugar livre (contorno azul).',
  'reserva.pagamento': 'Pagamento (simulado)',
  'reserva.sem_dados': 'Não é pedido nenhum dado bancário.',
  'reserva.cartao': 'Cartão',
  'reserva.desconto_nivel': 'Desconto nível {nivel}',
  'reserva.codigo': 'Código {codigo}',
  'reserva.codigo_campo': 'Código de desconto (pontos)',
  'reserva.aplicar': 'Aplicar',
  'reserva.codigo_invalido': 'Código inválido.',
  'reserva.pagar': 'Pagar e confirmar',
  'reserva.a_confirmar': 'A confirmar a compra…',
  'reserva.falhou': 'Não foi possível concluir a compra.',

  'segurar.continua': 'Continua a segurar…',
  'segurar.confirmar': 'A confirmar…',
  'segurar.dica': 'Mantém premido para confirmar',
  'segurar.mantem': 'mantém premido',

  'comprado.titulo': 'Voo comprado',
  'comprado.a_emitir': 'A emitir o teu bilhete…',
  'comprado.reserva': 'Reserva ',
  'comprado.pontos': '  · +{n} pontos',
  'comprado.ver': 'Ver o meu bilhete',

  'bilhetes.vazio': 'Não tens viagens marcadas. Compra um voo no separador Voos.',
  'bilhetes.contador': 'Bilhete {a} de {b} · desliza para o lado',
  'bilhetes.passageiro': 'Passageiro',
  'bilhetes.voo': 'Voo',
  'bilhetes.data': 'Data',
  'bilhetes.partida': 'Partida',
  'bilhetes.embarque': 'Embarque',
  'bilhetes.porta': 'Porta',
  'bilhetes.lugar': 'Lugar',
  'bilhetes.reserva': 'Reserva {codigo} · {estado}',
  'estado.agendado': 'agendado',
  'estado.em_voo': 'em voo',
  'estado.atrasado': 'atrasado',
  'estado.cancelado': 'cancelado',
  'estado.concluido': 'concluído',
  'estado.embarque': 'embarque',

  'pontos.trocar_titulo': 'Trocar pontos',
  'pontos.trocar_pergunta': 'Trocar {n} pontos por "{nome}"?',
  'pontos.trocar': 'Trocar',
  'pontos.trocar_por': 'Trocar por {nome}',
  'pontos.feito': 'Troca feita',
  'pontos.feito_msg': 'O teu código é {codigo}. Aparece em "Os meus códigos".',
  'pontos.nao_possivel': 'Não foi possível',
  'pontos.erro_troca': 'Erro na troca.',
  'pontos.disponiveis': 'Pontos disponíveis',
  'pontos.resumo': 'Nível {nivel} · {n} acumulados',
  'pontos.recompensas': 'Recompensas',
  'pontos.pts': '{n} pts',
  'pontos.nivel_min': ' · nível {nivel}+',
  'pontos.m_nivel': 'Nível superior',
  'pontos.m_esgotada': 'Esgotada',
  'pontos.m_pontos': 'Faltam pontos',
  'pontos.codigos': 'Os meus códigos',
  'pontos.c_codigo': 'código',
  'pontos.c_usado': 'usado',
  'pontos.c_expirado': 'expirado',
  'pontos.ja_usado': 'Já usado',
  'pontos.expirado': 'Expirado',
  'pontos.usa_compra': 'Usa-o no fim da compra de um voo',
  'pontos.mostra': 'Mostra-o no aeroporto ou à tripulação',
  'pontos.historico': 'Histórico',
  'pontos.voo': 'Voo',
  'pontos.brinde': 'Brinde',

  'loja.erro': 'Erro ao abrir a loja.',
  'loja.a_ligar': 'A ligar à loja de bordo…',
  'loja.fechada': 'A loja de bordo só abre durante o voo.',
  'loja.cabecalho': 'Voo {voo} · lugar {lugar}',
  'loja.desconto': 'O teu nível dá {n}% de desconto',
  'loja.nivel': '  · nível {nivel}',
  'loja.ultimas': 'Últimas {n}',
  'loja.tirar': 'Tirar {nome}',
  'loja.adicionar': 'Adicionar {nome}',
  'loja.carrinho': 'Ver carrinho e pagar',
  'cat.refeicoes': 'Refeições',
  'cat.snacks': 'Snacks',
  'cat.bebidas': 'Bebidas',
  'cat.bebidas_alcoolicas': 'Bebidas alcoólicas',
  'cat.duty_free': 'Duty free',
  'cat.conforto': 'Conforto',

  'pagar.falhou': 'O pagamento falhou.',
  'pagar.ler_falhou': 'Não foi possível ler o cartão.',
  'pagar.aprovado': 'Pagamento aprovado',
  'pagar.saldo': 'Saldo restante no cartão: {valor}',
  'pagar.voltar': 'Voltar à loja',
  'pagar.a_pagar': 'A pagar',
  'pagar.aproxima': 'Aproxima o cartão',
  'pagar.a_processar': 'A processar…',
  'pagar.encosta': 'Encosta o cartão às costas do telemóvel, perto da câmara.',
  'pagar.a_confirmar': 'A confirmar o pagamento com o servidor.',
  'pagar.pedido': 'O teu pedido',
  'pagar.vazio': 'O carrinho está vazio.',
  'pagar.aproximacao': 'Pagar por aproximação',
  'pagar.cartao_nfc': 'Cartão (NFC)',
  'pagar.verificar': 'A verificar NFC…',
  'pagar.sem_nfc': 'Este telemóvel/build não tem NFC.',
  'pagar.liga_nfc': 'Liga o NFC nas definições do telemóvel.',
  'pagar.pronto': 'Aproxima o cartão e fica pago na hora.',
  'pagar.simular': 'Simular cartão (demo)',
  'pagar.simular_info': 'Este telemóvel/Expo Go não lê NFC: usa o cartão demo 1 (04A1…E580).',
  'pagar.sem_dinheiro': 'A bordo não aceitamos dinheiro. Paga com cartão ou telemóvel por aproximação.',

  'api.sem_ligacao': 'Sem ligação ao servidor. Verifica a internet.',
  'api.sessao_expirada': 'A sessão expirou. Entra novamente.',
};

type Chave = keyof typeof pt;

const en: Record<Chave, string> = {
  'comum.a_carregar': 'Loading…',
  'comum.erro': 'Something went wrong.',
  'comum.cancelar': 'Cancel',
  'comum.total': 'Total',
  'comum.fechar': 'Close',
  'comum.nivel': 'Tier',
  'comum.pontos': 'Points',
  'comum.nome': 'First name',
  'comum.apelido': 'Last name',
  'comum.email': 'Email',
  'comum.nascimento': 'Date of birth (YYYY-MM-DD)',
  'comum.esgotado': 'Sold out',
  'idioma.mudar': 'Português',

  'menu.inicio': 'Home',
  'menu.voos': 'Flights',
  'menu.bilhetes': 'Tickets',
  'menu.pontos': 'Points',
  'titulo.registo': 'Create account',
  'titulo.reservar': 'Book',
  'titulo.loja': 'Onboard shop',
  'titulo.pagamento': 'Payment',

  'login.slogan': 'Fly with the calm of the Alentejo',
  'login.titulo': 'Sign in',
  'login.sub': 'Your ticket, your points and the onboard shop.',
  'login.password': 'Password',
  'login.botao': 'Sign in',
  'login.sem_conta': 'No account yet? ',
  'login.cria': 'Create one',
  'login.preenche': 'Fill in your email and password.',

  'registo.sub1': 'Create an account and get ',
  'registo.sub2': '500 points',
  'registo.password': 'Password (8+, upper case, lower case and a number)',
  'registo.botao': 'Create account',

  'inicio.para_nivel': '{a} of {b} points to {nivel}',
  'inicio.nivel_max': 'Top tier',
  'inicio.em_voo': 'In flight · {voo}',
  'inicio.loja_aberta': 'Seat {lugar} · onboard shop open ›',
  'inicio.mapa': 'My travel map',
  'inicio.visitado': 'Visited',
  'inicio.voo_feito': 'Past flight',
  'inicio.proxima': 'Next',
  'inicio.voos': 'flights',
  'inicio.paises': 'countries',
  'inicio.cidades': 'cities',
  'inicio.km': 'km',
  'inicio.sair': 'Sign out',
  'inicio.sair_pergunta': 'Do you want to sign out?',
  'inicio.sair_botao': 'Sign out',

  'ceu.titulo': 'The sky now',
  'ceu.avioes': '{n} planes in the air',
  'ceu.sem_dados': 'No data right now',
  'ceu.fonte': 'Data: The OpenSky Network',
  'ceu.pes': 'ft',
  'mapa.erro': 'The map could not be loaded.',

  'voos.de': 'From',
  'voos.para': 'To',
  'voos.escolher': 'Choose',
  'voos.trocar': 'Swap origin and destination',
  'voos.ida': 'Departure',
  'voos.pessoas': 'Passengers',
  'voos.ECO': 'Economy',
  'voos.EXE': 'Business',
  'voos.PRI': 'First',
  'voos.procurar': 'Search flights',
  'voos.escolhe_destino': 'Choose a destination.',
  'voos.iguais': 'Origin and destination must be different.',
  'voos.erro': 'The search failed.',
  'voos.nenhum': 'No flights on this route on this day. Try another day.',
  'voos.so_lugares': 'Only {n} seats left',
  'voos.atrasado': 'Delayed',
  'voos.pesquisa': 'City, country or code',

  'reserva.erro_voo': 'The flight could not be loaded.',
  'reserva.automatico': 'automatic',
  'reserva.passageiro': 'Passenger {n}',
  'reserva.tu': ' (you)',
  'reserva.lugar': 'Seat: {lugar}',
  'reserva.escolhe_lugar': 'Choose a seat for passenger {n}',
  'reserva.lugar_ajuda': 'Optional. Tap a free seat (blue outline).',
  'reserva.pagamento': 'Payment (simulated)',
  'reserva.sem_dados': 'No bank details are requested.',
  'reserva.cartao': 'Card',
  'reserva.desconto_nivel': '{nivel} tier discount',
  'reserva.codigo': 'Code {codigo}',
  'reserva.codigo_campo': 'Discount code (points)',
  'reserva.aplicar': 'Apply',
  'reserva.codigo_invalido': 'Invalid code.',
  'reserva.pagar': 'Pay and confirm',
  'reserva.a_confirmar': 'Confirming your purchase…',
  'reserva.falhou': 'The purchase could not be completed.',

  'segurar.continua': 'Keep holding…',
  'segurar.confirmar': 'Confirming…',
  'segurar.dica': 'Press and hold to confirm',
  'segurar.mantem': 'press and hold',

  'comprado.titulo': 'Flight booked',
  'comprado.a_emitir': 'Issuing your ticket…',
  'comprado.reserva': 'Booking ',
  'comprado.pontos': '  · +{n} points',
  'comprado.ver': 'See my ticket',

  'bilhetes.vazio': 'You have no upcoming trips. Book a flight in the Flights tab.',
  'bilhetes.contador': 'Ticket {a} of {b} · swipe sideways',
  'bilhetes.passageiro': 'Passenger',
  'bilhetes.voo': 'Flight',
  'bilhetes.data': 'Date',
  'bilhetes.partida': 'Departs',
  'bilhetes.embarque': 'Boarding',
  'bilhetes.porta': 'Gate',
  'bilhetes.lugar': 'Seat',
  'bilhetes.reserva': 'Booking {codigo} · {estado}',
  'estado.agendado': 'scheduled',
  'estado.em_voo': 'in flight',
  'estado.atrasado': 'delayed',
  'estado.cancelado': 'cancelled',
  'estado.concluido': 'completed',
  'estado.embarque': 'boarding',

  'pontos.trocar_titulo': 'Redeem points',
  'pontos.trocar_pergunta': 'Redeem {n} points for "{nome}"?',
  'pontos.trocar': 'Redeem',
  'pontos.trocar_por': 'Redeem for {nome}',
  'pontos.feito': 'Redeemed',
  'pontos.feito_msg': 'Your code is {codigo}. You can find it in "My codes".',
  'pontos.nao_possivel': 'Not possible',
  'pontos.erro_troca': 'The redemption failed.',
  'pontos.disponiveis': 'Available points',
  'pontos.resumo': '{nivel} tier · {n} earned',
  'pontos.recompensas': 'Rewards',
  'pontos.pts': '{n} pts',
  'pontos.nivel_min': ' · {nivel} tier+',
  'pontos.m_nivel': 'Higher tier',
  'pontos.m_esgotada': 'Sold out',
  'pontos.m_pontos': 'Not enough points',
  'pontos.codigos': 'My codes',
  'pontos.c_codigo': 'code',
  'pontos.c_usado': 'used',
  'pontos.c_expirado': 'expired',
  'pontos.ja_usado': 'Already used',
  'pontos.expirado': 'Expired',
  'pontos.usa_compra': 'Use it at the end of a flight booking',
  'pontos.mostra': 'Show it at the airport or to the crew',
  'pontos.historico': 'History',
  'pontos.voo': 'Flight',
  'pontos.brinde': 'Gift',

  'loja.erro': 'The shop could not be opened.',
  'loja.a_ligar': 'Connecting to the onboard shop…',
  'loja.fechada': 'The onboard shop only opens during the flight.',
  'loja.cabecalho': 'Flight {voo} · seat {lugar}',
  'loja.desconto': 'Your tier gives you {n}% off',
  'loja.nivel': '  · {nivel} tier',
  'loja.ultimas': 'Last {n}',
  'loja.tirar': 'Remove {nome}',
  'loja.adicionar': 'Add {nome}',
  'loja.carrinho': 'See cart and pay',
  'cat.refeicoes': 'Meals',
  'cat.snacks': 'Snacks',
  'cat.bebidas': 'Drinks',
  'cat.bebidas_alcoolicas': 'Alcoholic drinks',
  'cat.duty_free': 'Duty free',
  'cat.conforto': 'Comfort',

  'pagar.falhou': 'The payment failed.',
  'pagar.ler_falhou': 'The card could not be read.',
  'pagar.aprovado': 'Payment approved',
  'pagar.saldo': 'Remaining card balance: {valor}',
  'pagar.voltar': 'Back to the shop',
  'pagar.a_pagar': 'To pay',
  'pagar.aproxima': 'Hold your card near',
  'pagar.a_processar': 'Processing…',
  'pagar.encosta': 'Hold the card against the back of the phone, near the camera.',
  'pagar.a_confirmar': 'Confirming the payment with the server.',
  'pagar.pedido': 'Your order',
  'pagar.vazio': 'Your cart is empty.',
  'pagar.aproximacao': 'Contactless payment',
  'pagar.cartao_nfc': 'Card (NFC)',
  'pagar.verificar': 'Checking NFC…',
  'pagar.sem_nfc': 'This phone or build has no NFC.',
  'pagar.liga_nfc': 'Turn on NFC in the phone settings.',
  'pagar.pronto': 'Hold your card near and it is paid at once.',
  'pagar.simular': 'Simulate card (demo)',
  'pagar.simular_info': 'This phone or Expo Go cannot read NFC: uses demo card 1 (04A1…E580).',
  'pagar.sem_dinheiro': 'Cash is not accepted on board. Pay by card or phone, contactless.',

  'api.sem_ligacao': 'No connection to the server. Check your internet.',
  'api.sessao_expirada': 'Your session has expired. Please sign in again.',
};

/** Mensagens que a API envia em português (erros e validações) e a tradução para inglês. */
const servidorEn: Record<string, string> = {
  'Campo obrigatório.': 'Required field.',
  'Há campos inválidos.': 'Some fields are invalid.',
  'Email inválido.': 'Invalid email.',
  'Data inválida.': 'Invalid date.',
  'A data não pode ser no futuro.': 'The date cannot be in the future.',
  'Só letras.': 'Letters only.',
  'Tens de ter pelo menos 16 anos.': 'You must be at least 16 years old.',
  'Mínimo 8 caracteres, com maiúscula, minúscula e número.': 'At least 8 characters, with upper case, lower case and a number.',
  'Já existe uma conta com este email.': 'An account with this email already exists.',
  'Email ou palavra-passe incorretos.': 'Wrong email or password.',
  'A conta está desativada.': 'This account is disabled.',
  'Sessão inválida ou expirada.': 'Invalid or expired session.',
  'Sessão expirada. Entra novamente.': 'Session expired. Please sign in again.',
  'Demasiadas tentativas falhadas. Tenta daqui a 15 minutos.': 'Too many failed attempts. Try again in 15 minutes.',
  'A app é só para clientes. Os administradores usam o back-office no site.': 'The app is for customers only. Administrators use the back office on the website.',
  'Esta funcionalidade é só para clientes.': 'This feature is for customers only.',
  'Voo não encontrado.': 'Flight not found.',
  'Voo não disponível.': 'Flight not available.',
  'Voo não disponível para venda.': 'Flight not available for sale.',
  'Este voo já não está disponível para venda.': 'This flight is no longer for sale.',
  'Reserva não encontrada.': 'Booking not found.',
  'Aeroporto desconhecido.': 'Unknown airport.',
  'Aeroporto inválido.': 'Invalid airport.',
  'Voo, classe ou passageiros inválidos.': 'Invalid flight, class or passengers.',
  'Há dados de passageiros inválidos.': 'Some passenger details are invalid.',
  'Número de passageiros inválido.': 'Invalid number of passengers.',
  'A reserva tem de incluir pelo menos um adulto.': 'The booking must include at least one adult.',
  'Escolheste o mesmo lugar para dois passageiros.': 'You chose the same seat for two passengers.',
  'Um dos lugares escolhidos acabou de ser ocupado. Escolhe outro.': 'One of the chosen seats was just taken. Choose another.',
  'Já não há lugares suficientes nesta classe.': 'There are not enough seats left in this class.',
  'Só um passageiro pode ser o titular da conta.': 'Only one passenger can be the account holder.',
  'Método de pagamento inválido.': 'Invalid payment method.',
  'Código inválido.': 'Invalid code.',
  'Este código não existe ou não é teu.': 'This code does not exist or is not yours.',
  'Este código já foi usado ou expirou.': 'This code has already been used or has expired.',
  'Entra na tua conta para usar um código de pontos.': 'Sign in to use a points code.',
  'Este código é de um brinde/upgrade: apresenta-o no aeroporto ou à tripulação.': 'This code is for a gift or upgrade: show it at the airport or to the crew.',
  'O voo grátis só vale para voos dentro de Portugal.': 'The free flight is only valid within Portugal.',
  'Não tens pontos suficientes para esta troca.': 'You do not have enough points for this.',
  'Esta recompensa esgotou.': 'This reward is sold out.',
  'Recompensa não encontrada.': 'Reward not found.',
  'A loja de bordo só abre durante o voo.': 'The onboard shop only opens during the flight.',
  'Carrinho ou método de pagamento inválido.': 'Invalid cart or payment method.',
  'Quantidades inválidas.': 'Invalid quantities.',
  'Um dos produtos já não está disponível.': 'One of the products is no longer available.',
  'Não foi possível ler o cartão. Aproxima-o novamente.': 'The card could not be read. Hold it near again.',
  'Este cartão está bloqueado.': 'This card is blocked.',
  'Este cartão já expirou.': 'This card has expired.',
  'A bordo não aceitamos dinheiro. Paga com cartão por aproximação.': 'Cash is not accepted on board. Pay by contactless card.',
  'Recurso não encontrado.': 'Resource not found.',
  'Erro interno.': 'Internal error.',
};

const TEXTOS: Record<Idioma, Record<Chave, string>> = { pt, en };
const CHAVE_IDIOMA = 'ana_idioma';

function idiomaDoTelemovel(): Idioma {
  try {
    return getLocales()[0]?.languageCode === 'pt' ? 'pt' : 'en';
  } catch {
    return 'pt';
  }
}

let atual: Idioma = idiomaDoTelemovel();

/** Tradução com variáveis: t('voos.so_lugares', { n: 3 }) -> "Só 3 lugares". */
export function t(chave: Chave, vars?: Record<string, string | number>): string {
  let texto = TEXTOS[atual][chave] ?? pt[chave] ?? chave;
  if (vars) for (const [k, v] of Object.entries(vars)) texto = texto.split(`{${k}}`).join(String(v));
  return texto;
}

/** Traduz uma mensagem da API (vem em português); se não estiver na lista, fica como veio. */
export function traduzirServidor(msg: string): string {
  return atual === 'en' ? servidorEn[msg] ?? msg : msg;
}

/** Locale para datas e números: pt-PT ou en-GB. */
export function localeAtual(): string {
  return atual === 'pt' ? 'pt-PT' : 'en-GB';
}

interface CtxIdioma { idioma: Idioma; t: typeof t; mudar: (i: Idioma) => void; alternar: () => void }
const IdiomaCtx = createContext<CtxIdioma | null>(null);

export function IdiomaProvider({ children }: { children: React.ReactNode }) {
  const [idioma, setIdioma] = useState<Idioma>(atual);

  useEffect(() => {
    SecureStore.getItemAsync(CHAVE_IDIOMA).then(g => {
      if (g === 'pt' || g === 'en') { atual = g; setIdioma(g); }
    }).catch(() => {});
  }, []);

  const mudar = useCallback((i: Idioma) => {
    atual = i;
    setIdioma(i);
    SecureStore.setItemAsync(CHAVE_IDIOMA, i).catch(() => {});
  }, []);

  // "t" muda de identidade com o idioma, para os ecrãs voltarem a desenhar-se
  const valor = useMemo(() => ({
    idioma,
    t: ((c, v) => t(c, v)) as typeof t,
    mudar,
    alternar: () => mudar(idioma === 'pt' ? 'en' : 'pt'),
  }), [idioma, mudar]);

  return <IdiomaCtx.Provider value={valor}>{children}</IdiomaCtx.Provider>;
}

export function useIdioma(): CtxIdioma {
  const c = useContext(IdiomaCtx);
  if (!c) throw new Error('useIdioma fora do IdiomaProvider');
  return c;
}
