# Alentejano no Ar — Site (PHP modular)

## Estrutura

```
web/
├── index.php              ← ponto de entrada único do site (front controller)
├── api/v1/                ← API REST para a app (JWT + refresh tokens) — ver documentos/03_api.md
├── config/config.php      ← dados da BD e definições
├── core/                  ← núcleo reutilizável
│   ├── Database.php       ← PDO + prepared statements + transações
│   ├── Sessao.php         ← sessões seguras (HttpOnly, SameSite, expiração)
│   ├── Csrf.php           ← tokens CSRF em todos os POST
│   ├── Auth.php           ← login, permissões cliente/admin, anti força bruta, auditoria
│   ├── Validador.php      ← validação de dados
│   ├── Controller.php     ← classe base dos módulos
│   └── helpers.php        ← e() anti-XSS, url(), flash(), vista()...
├── modules/               ← um módulo = uma pasta (controlador + vistas)
│   ├── home/              ← início, destinos, programa de pontos, frota
│   ├── voos/              ← pesquisa de voos
│   ├── admin/             ← back-office: painel, voos, frota, loja de bordo, cartões NFC, clientes, auditoria
│   ├── conta/             ← área de cliente: mapa do mundo, viagens, pontos e trocas
│   ├── reservas/          ← compra (lugares, passageiros, pagamento simulado, pontos), gerir reserva, cartão de embarque
│   └── auth/              ← entrar, criar conta, sair
├── views/layout/main.php  ← layout comum (menu + rodapé)
└── assets/                ← CSS e JavaScript (Vanilla JS)
```

URLs: `index.php?m=<módulo>&a=<ação>` → `modules/<módulo>/<Modulo>Controller.php` → método `<ação>()`.
Para criar um módulo novo: criar a pasta, o controlador e acrescentá-lo à lista `$MODULOS` no `index.php`.

## Correr localmente

```bash
cd "Alentejano no Ar/web"
php -S localhost:8000
```
e abrir http://localhost:8000 (precisa da base de dados importada — ver `05_base_de_dados.md`).

## Segurança implementada

| Requisito | Onde |
|---|---|
| PDO + prepared statements | `core/Database.php` (ATTR_EMULATE_PREPARES = false) |
| Password hashing | `password_hash()` / `password_verify()` em `Auth.php` e registo |
| CSRF | `core/Csrf.php`, verificado no `index.php` para todos os POST |
| XSS | `e()` em todos os dados impressos; JS usa `textContent` |
| SQL Injection | só prepared statements; módulos e ações por whitelist |
| Validação | `core/Validador.php` (servidor) + HTML5 (cliente) |
| Sessões seguras | `core/Sessao.php`: regeneração de ID no login, expiração, cookies HttpOnly/SameSite |
| Permissões cliente/admin | `Auth::exigirCliente()` / `Auth::exigirAdmin()` |
| Transações | `Database::transacao()` (compra, troca de pontos, loja de bordo, refresh tokens) |
| JWT + refresh tokens | `core/Jwt.php` (HS256, 15 min) + rotação de refresh tokens guardados como hash |
| Força bruta | máx. 5 tentativas falhadas / 15 min por email+IP |
| CAPTCHA | `core/Captcha.php`: Cloudflare Turnstile no registo e no login após 2 falhas (alternativa própria sem internet) |
| Cookies (RGPD) | aviso com escolha "só essenciais / aceitar todos", política em `?m=home&a=cookies` |

## CAPTCHA (Cloudflare Turnstile)

Vem configurado com as **chaves de teste** da Cloudflare (o widget aparece e passa sempre).
Para chaves reais: dash.cloudflare.com → Turnstile → Add site → copiar *Site Key* e *Secret Key* para `config/config.php` → `captcha`.
Se o servidor não conseguir aceder à internet, muda `'fornecedor' => 'proprio'` (pergunta aritmética, sem serviços externos).
