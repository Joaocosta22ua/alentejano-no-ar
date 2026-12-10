# Alentejano no Ar — as tabelas da base de dados

A base de dados chama-se `alentejano_no_ar` (na escola tem o nome da área do grupo). Tem **25 tabelas** e **2 vistas**, em MySQL/MariaDB, InnoDB e utf8mb4. É a mesma base de dados para o site, a API e a app.

Regras gerais:

- As horas dos voos estão em **UTC**. Cada aeroporto tem o seu fuso horário para mostrar a hora local.
- O dinheiro está em `DECIMAL(10,2)`, em euros.
- As palavras-passe e os tokens nunca ficam em texto simples, só em hash.
- Operações que mexem em várias tabelas (comprar bilhete, trocar pontos, pagar a bordo) são feitas numa transação, com `SELECT … FOR UPDATE` onde há concorrência.

## Resumo

| Área | Tabelas |
|---|---|
| Geografia | `paises`, `aeroportos` |
| Frota | `avioes`, `lugares` |
| Voos e preços | `classes`, `voos`, `tarifas_voo` |
| Clientes | `utilizadores`, `viajantes`, `metodos_pagamento` |
| Vendas | `reservas`, `bilhetes`, `pagamentos` |
| Programa de pontos | `niveis`, `pontos_movimentos`, `recompensas`, `resgates` |
| Loja de bordo | `produtos_bordo`, `cartoes_nfc`, `encomendas_bordo`, `encomenda_bordo_itens`, `movimentos_stock` |
| Segurança | `refresh_tokens`, `tentativas_login`, `auditoria` |
| Vistas | `vw_ocupacao_voos`, `vw_voos_cliente` |

---

## Geografia

### `paises`
Lista de países onde a companhia voa (21).
- **Para que serve:** saber o país de cada aeroporto e pintar os países visitados no mapa de viagens do cliente.
- **Colunas principais:** `codigo_iso2` (ex.: `PT`, é o mesmo código usado no mapa), `nome`, `continente` (usado para agrupar os destinos no site).
- **Ligações:** um país tem vários aeroportos; um utilizador pode ter um país.

### `aeroportos`
Os 30 aeroportos da rede.
- **Para que serve:** origem e destino dos voos, pesquisa de voos, linhas no mapa e hora local.
- **Colunas principais:** `codigo_iata` (ex.: `LIS`), `cidade`, `latitude` e `longitude` (para o mapa), `fuso_horario` (ex.: `Europe/Lisbon`), `ativo`.
- **Ligações:** pertence a um país; aparece em `voos` como origem e como destino.

## Frota

### `avioes`
Os 10 aviões da companhia.
- **Para que serve:** saber que avião opera cada voo, mostrar a frota no site e geri-la no back-office.
- **Colunas principais:** `matricula`, `nome` (nome de batismo, ex.: "Évora"), `fabricante`, `modelo`, `estado` (ativo, manutenção, inativo).
- **Ligações:** tem vários lugares e opera vários voos.

### `lugares`
O mapa de lugares de cada avião (cerca de 1900 lugares).
- **Para que serve:** desenhar o mapa de lugares na compra (site e app) e impedir vender o mesmo lugar duas vezes.
- **Colunas principais:** `fila`, `letra`, `classe_id`, `tipo` (janela, meio, corredor), `saida_emergencia`.
- **Ligações:** pertence a um avião e a uma classe; um bilhete pode ter um lugar.

## Voos e preços

### `classes`
As três classes: Económica, Executiva e Primeira.
- **Para que serve:** o preço, a bagagem e os pontos mudam com a classe.
- **Colunas principais:** `codigo` (ECO, EXE, PRI), `bagagem_incluida_kg`, `multiplicador_pontos`, `ordem` (para as listar sempre pela mesma ordem).

### `voos`
Os voos agendados, de setembro de 2026 a março de 2027 (cerca de 7000).
- **Para que serve:** é o centro do sistema. Pesquisa, compra, cartão de embarque, loja de bordo e mapa "O céu agora".
- **Colunas principais:** `numero_voo` (ex.: AN999), `origem_id`, `destino_id`, `aviao_id`, `partida` e `chegada` (UTC), `distancia_km`, `porta`, `estado` (agendado, embarque, em voo, aterrado, atrasado, cancelado).
- **Regras:** a origem tem de ser diferente do destino e a chegada tem de ser depois da partida (`CHECK`). A loja de bordo abre quando o estado é `em_voo` ou quando a hora atual está entre a partida e a chegada.

### `tarifas_voo`
O preço de cada classe em cada voo.
- **Para que serve:** mostrar e cobrar o preço certo. É uma tabela separada porque cada voo tem três preços, um por classe.
- **Colunas principais:** `voo_id` + `classe_id` (chave primária), `preco`.

## Clientes

### `utilizadores`
Clientes e administradores (no seed: 1 admin e 3 clientes).
- **Para que serve:** login no site e na app, perfil, nível e saldo de pontos.
- **Colunas principais:** `role` (`cliente` ou `admin`), `email`, `password_hash`, `nivel_id`, `pontos_saldo` (pontos para gastar), `pontos_acumulados` (total histórico, define o nível), `ativo`, `ultimo_login`.
- **Regras:** só os clientes entram na app. O admin recebe 403 na API.

### `viajantes`
Pessoas guardadas na conta do cliente (o próprio, família, amigos).
- **Para que serve:** preencher os passageiros de uma compra com um clique.
- **Colunas principais:** `nome`, `apelido`, `data_nascimento`, `documento_tipo` e `documento_numero`, `eu_proprio`.

### `metodos_pagamento`
Cartões e MB WAY guardados, **simulados**.
- **Para que serve:** escolher um método já guardado ao pagar.
- **Regras:** nunca se guarda o número completo do cartão. Só a alcunha, a rede, os últimos 4 dígitos e a validade. O MB WAY fica mascarado (ex.: `9•• ••• 678`).

## Vendas

### `reservas`
Uma compra (cerca de 11 500 no seed).
- **Para que serve:** agrupar os bilhetes de uma compra, guardar os totais e dar o código de reserva.
- **Colunas principais:** `codigo` (6 caracteres, ex.: G2HCF4), `utilizador_id` (pode ser `NULL`: compra sem conta), contacto, `subtotal`, `desconto_nivel`, `desconto_recompensa`, `codigo_desconto`, `total`, `pontos_ganhos`, `estado`, `canal` (web ou mobile).
- **Regras:** quem comprou sem conta consulta a reserva com o código e o apelido de um passageiro.

### `bilhetes`
Um passageiro num voo (cerca de 23 000).
- **Para que serve:** cartão de embarque com QR, lugar escolhido e lista "Bilhetes" na app.
- **Colunas principais:** `reserva_id`, `voo_id`, `classe_id`, `lugar_id`, `titular` (1 se é o dono da conta; só esses contam para o mapa), dados do passageiro, `preco`, `codigo_embarque` (token aleatório do QR), `estado`.
- **Regras:** `UNIQUE (voo_id, lugar_id)` torna impossível vender o mesmo lugar duas vezes. Ao cancelar, o `lugar_id` passa a `NULL` para libertar o lugar.

### `pagamentos`
O pagamento de cada reserva, **simulado**.
- **Para que serve:** registar como e quanto se pagou e em que estado está o pagamento (aprovado, recusado, reembolsado), separado dos totais da reserva.
- **Colunas principais:** `metodo` (cartão, MB WAY ou pontos), `valor`, `referencia`, `estado`.

## Programa de pontos

### `niveis`
Bronze (0 pontos), Prata (5000) e Ouro (15 000).
- **Para que serve:** dar regalias conforme os pontos acumulados.
- **Colunas principais:** `pontos_minimos`, `multiplicador_pontos`, `desconto_percent` (bilhetes), `desconto_bordo_percent` (loja de bordo), `bagagem_extra_kg`, `regalias` (texto mostrado no site e na app), `cor_hex`.
- **Regras:** o nível depende dos pontos acumulados, por isso gastar pontos nunca faz descer de nível.

### `pontos_movimentos`
O extrato de pontos de cada cliente.
- **Para que serve:** mostrar o histórico ("+115 · Reserva ZQVBRH") e justificar o saldo.
- **Colunas principais:** `tipo` (ganho, resgate, ajuste, bónus), `pontos` (positivo entra, negativo sai), `descricao`, `reserva_id` ou `resgate_id`.

### `recompensas`
O catálogo de recompensas que se trocam por pontos (8).
- **Para que serve:** a página "Pontos" do site e da app.
- **Colunas principais:** `tipo` (desconto em €, desconto em %, brinde, voo, upgrade), `valor`, `custo_pontos`, `nivel_minimo_id`, `stock` (`NULL` = ilimitado), `ativo`.

### `resgates`
As recompensas que cada cliente já trocou.
- **Para que serve:** guardar o código do vale e saber se já foi usado numa compra.
- **Colunas principais:** `codigo` (vale de 10 caracteres), `pontos_gastos`, `estado` (ativo, usado, expirado), `usado_reserva_id`, `expira_em`.

## Loja de bordo

A loja é **sem dinheiro**: só se paga com cartão NFC. O stock é **global** (armazém de catering).

### `produtos_bordo`
O catálogo da loja (23 produtos).
- **Para que serve:** a lista de produtos na app e a gestão de produtos no back-office.
- **Colunas principais:** `categoria`, `preco`, `stock`, `stock_alerta` (abaixo disto aparece um alerta no back-office), `nivel_minimo_id` (produto exclusivo de um nível), `maiores_18`, `ativo`.

### `cartoes_nfc`
Os cartões NFC de demonstração (as tags brancas), com saldo fictício.
- **Para que serve:** pagar a bordo por aproximação. Não são cartões bancários.
- **Colunas principais:** `uid` (identificador da tag em hexadecimal), `descricao`, `saldo`, `ativo`.

### `encomendas_bordo`
Uma compra na loja de bordo.
- **Para que serve:** registar quem comprou, em que voo, quanto pagou e com que cartão, e o lugar para onde a tripulação leva a encomenda.
- **Colunas principais:** `bilhete_id`, `voo_id`, `utilizador_id`, `subtotal`, `desconto`, `total`, `metodo_pagamento` (só `nfc`), `cartao_nfc_id`, `estado`, `lugar_texto` (ex.: 17F).

### `encomenda_bordo_itens`
Os produtos de cada encomenda.
- **Para que serve:** guardar o que se comprou e a que preço. O `preco_unitario` fica guardado porque o preço do produto pode mudar depois.

### `movimentos_stock`
O histórico do stock.
- **Para que serve:** saber quando e porquê o stock mudou (venda, reposição, ajuste, cancelamento) e quem o mudou. Cada venda desconta o stock dentro da mesma transação da encomenda.
- **Colunas principais:** `produto_id`, `quantidade` (positivo entra, negativo sai), `motivo`, `encomenda_id`, `utilizador_id` (admin que repôs ou ajustou), `stock_final`.

## Segurança

### `refresh_tokens`
As sessões da app.
- **Para que serve:** a app recebe um JWT de 15 minutos e um refresh token para o renovar. Só se guarda o hash SHA-256 do refresh token.
- **Regras:** cada vez que é usado, o token é trocado por outro (`substituido_por`). Se alguém reutilizar um token antigo, todas as sessões do cliente são revogadas. A página "Definições" mostra quantas sessões da app estão abertas.

### `tentativas_login`
As tentativas de login (site e API).
- **Para que serve:** proteção contra força bruta. Ao fim de 2 falhas pede captcha; ao fim de 5 falhas em 15 minutos bloqueia esse email nesse IP.

### `auditoria`
O registo das ações dos administradores.
- **Para que serve:** saber quem mudou o quê no back-office (ex.: mudar o estado de um voo, repor stock). Os detalhes guardam o antes e o depois em JSON.

## Vistas

### `vw_ocupacao_voos`
Ocupação e receita de cada voo: lugares totais, bilhetes vendidos, lugares ocupados e receita. É usada no back-office.

### `vw_voos_cliente`
Os voos de cada cliente com as coordenadas e os países de origem e destino. Alimenta o mapa de viagens. Só conta bilhetes do titular da conta, não cancelados, de reservas confirmadas.

---

## O que foi retirado (8 de dezembro de 2026)

| Retirado | Porquê |
|---|---|
| Tabela `recuperacao_password` | Nunca foi usada: o site não tem "Esqueci-me da palavra-passe". |
| Tabela `contas_externas` e o login com Google/Microsoft | Estava desligado (sem credenciais) e não funcionaria no servidor da escola, que não deixa o PHP ligar-se à internet. Foram retirados também `core/OAuth.php`, os botões e a configuração `oauth`. |
| Colunas `imagem` em `recompensas` e `produtos_bordo` | Estavam sempre vazias e nem o site nem a app as mostram. |
| Ficheiros `03_login_social.sql` a `06_sem_dinheiro.sql` | Eram atualizações para bases de dados antigas. O `01_schema.sql` já tem tudo. Os dados de demonstração que estavam neles passaram para `03_dados_demo.sql`. |

A versão anterior está fora do projeto, em `~/Desktop/Alentejano no Ar - cópias/antes-bd-2026-12-08/`.

## Ficheiros da pasta `database`

| Ficheiro | O que é |
|---|---|
| `01_schema.sql` | Estrutura: tabelas, ligações, regras e vistas. |
| `02_seed.sql` | Dados de demonstração, gerados por `gerar_seed.py`. |
| `03_dados_demo.sql` | Viajantes e cartão guardados do João e stock inicial da loja de bordo. |
| `escola/alentejano_escola.sql` | Os três ficheiros juntos, para importar no servidor da escola. |
| `gerar_seed.py` | Script Python que gera o `02_seed.sql`. |
| `documentos/05_base_de_dados.md` | Como instalar, contas de teste e diagrama entidade-relação. |
