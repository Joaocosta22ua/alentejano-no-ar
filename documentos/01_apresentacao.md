# Guia da apresentação: que código abrir e o que dizer

Ordem sugerida: estrutura, index principal, um módulo, segurança, API, app, base de dados.

## 1. A estrutura do projeto

```
web/        o site e a API (o único sítio onde está o código PHP)
mobile/     a app Expo
database/   o SQL e a explicação das tabelas (documentos/06_tabelas.md)
deploy/     só o script de publicação e a configuração do servidor da escola
```

O que dizer: há um único código do site, em `web/`. O site e a app usam a mesma base de dados e a mesma lógica.

## 2. O index principal: `web/index.php`

É o único ponto de entrada do site. Todos os URLs têm a forma `index.php?m=<módulo>&a=<ação>`.

- Linhas 15 a 23: carrega o núcleo (`core/`).
- Linha 40: a lista dos módulos permitidos (whitelist). Um módulo fora da lista dá 404.
- Linhas 60 a 64: a ação tem de ser um método público do próprio controlador. Assim, ninguém chama métodos internos pelo URL.
- Linha 69: todos os POST passam pelo CSRF antes de chegarem ao controlador.
- No fim, os erros da BD nunca aparecem ao utilizador: dá 500 e fica no log.

Exemplo para mostrar no browser: `?m=voos&a=pesquisar` abre `modules/voos/VoosController.php`, método `pesquisar()`, que mostra `modules/voos/views/pesquisar.php`.

## 3. Um módulo: `web/modules/voos/`

Cada módulo tem a mesma forma:

```
modules/<módulo>/<Modulo>Controller.php   a lógica (lê pedidos, fala com a BD)
modules/<módulo>/views/*.php              só HTML, com os dados já prontos
```

Os 6 módulos: `home` (páginas públicas), `voos` (pesquisa), `auth` (login e registo), `reservas` (compra), `conta` (área do cliente) e `admin` (backoffice).

- `core/Controller.php`: a classe base. O `render()` junta a view ao layout (`views/layout/main.php` ou `admin.php`).
- Os ficheiros que começam por `_` (por exemplo `_menu.php`) são pedaços de página reutilizados, não páginas.

### Páginas com o mesmo nome não são repetidas

| Ficheiro | Para quem | O que faz |
|---|---|---|
| `home/views/frota.php` | público | mostra os aviões |
| `admin/views/frota.php` | admin | muda o estado dos aviões |
| `home/views/pontos.php` | público | explica o programa de pontos |
| `conta/views/pontos.php` | cliente com sessão | saldo, histórico e troca de pontos |

O que parecia "o site duas vezes" era a pasta `deploy/projeto`, uma cópia inteira de `web/` usada para publicar. Já foi tirada: agora o `deploy/publicar.sh` copia diretamente de `web/` para o servidor.

## 4. Segurança (ficheiros em `web/core/`)

- `Database.php` linha 18: prepared statements reais (`ATTR_EMULATE_PREPARES` false), contra SQL injection. Linha 59: `transacao()`.
- `Auth.php` linhas 66 a 80: `password_verify` e rehash. Linhas 105 a 120: `exigirCliente()` e `exigirAdmin()` separam as permissões.
- `Sessao.php` linha 19 (strict mode), 28 (HttpOnly), 46 (ID novo no login).
- `Csrf.php`: token em todos os formulários (`Csrf::campo()`) e verificação no index.
- `helpers.php` linha 19: `e()` escapa tudo o que vai para o HTML, contra XSS.
- `Validador.php`: valida os campos dos formulários.

### Transação com concorrência: `web/modules/reservas/ReservaService.php`

- Linha 185: `criar()` faz a compra toda numa transação.
- Linha 194: `SELECT … FOR UPDATE` bloqueia o voo, para dois clientes não comprarem o mesmo lugar ao mesmo tempo.

Este ficheiro é usado pelo site e pela API, por isso a regra da compra só existe num sítio.

## 5. A API REST: `web/api/v1/`

- `index.php` linha 59: a tabela de rotas (método, caminho e função).
- `recursos/*Api.php`: um ficheiro por área (auth, voos, reservas, conta, bordo).
- `Api.php`: respostas JSON e erros no formato `{erro:{codigo,mensagem,campos}}`.
- `core/Jwt.php`: token de acesso de 15 minutos e refresh token com rotação.
- `documentos/03_api.md`: a lista de todos os pedidos.

## 6. A app: `mobile/`

- `app/`: um ficheiro por ecrã (expo-router). `(tabs)` são os separadores de baixo.
- `src/api.ts`: todos os pedidos à API. Se o token expirar (401), renova com o refresh token e repete o pedido (linhas 5 e 60).
- `src/auth.tsx`: guarda os tokens no SecureStore.
- `src/nfc.ts`: leitura do cartão NFC na loja de bordo.

## 7. A base de dados: `database/`

- `documentos/06_tabelas.md`: o que faz cada uma das 25 tabelas e 2 vistas.
- Importar por esta ordem: `01_schema.sql`, `02_seed.sql`, `03_dados_demo.sql`.

## Antes da apresentação

- Reimportar a BD da escola para limpar os dados de teste.
- Pôr o voo AN999 em `em_voo` se quiseres mostrar a loja de bordo.
