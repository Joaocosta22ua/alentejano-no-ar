# API REST v1 — Alentejano no Ar

Base: `https://<servidor>/<pasta>/api/v1/` (com `.htaccess`) ou `.../api/v1/index.php?r=<recurso>` (sem rewrite).
Tudo em JSON (`Content-Type: application/json`). Datas em ISO 8601 UTC (`2026-12-10T14:00:00Z`): a app converte para a hora local.

## Autenticação (JWT + refresh tokens)

1. `POST auth/login` devolve `access_token` (JWT HS256, 15 min) e `refresh_token` (opaco, 30 dias).
2. Pedidos protegidos levam `Authorization: Bearer <access_token>`.
3. Quando dá `401`, a app chama `POST auth/refresh` com o `refresh_token` e recebe **um par novo**. O refresh antigo deixa de valer (rotação).
4. Se um refresh token já usado for reutilizado (sinal de roubo), **todas** as sessões desse utilizador são revogadas.
5. Na BD só se guarda o hash SHA-256 do refresh token. Na app, os tokens ficam no **SecureStore** (Keychain / Keystore).
6. Só clientes podem usar a API (o admin usa o back-office). Desativar uma conta revoga os refresh tokens.

## Erros

```json
{ "erro": { "codigo": "dados_invalidos", "mensagem": "Há campos inválidos.", "campos": { "email": "Email inválido." } } }
```
| HTTP | quando |
|---|---|
| 400 | JSON inválido |
| 401 | sem token / token expirado / credenciais erradas |
| 403 | sem permissão (ex.: loja de bordo fechada) |
| 404 | recurso não existe |
| 409 | regra de negócio (ex.: lugar ocupado, saldo NFC insuficiente) |
| 422 | validação |
| 429 | demasiadas tentativas de login |

## Recursos

| Método | Recurso | Auth | Descrição |
|---|---|---|---|
| GET | `estado` | — | API e BD a responder |
| POST | `auth/login` | — | `{email, password, dispositivo?}` |
| POST | `auth/registo` | — | `{nome, apelido, email, password, data_nascimento, telefone?}` → 201 + tokens |
| POST | `auth/refresh` | — | `{refresh_token}` → par novo |
| POST | `auth/logout` | — | `{refresh_token}` |
| GET | `eu` | ✓ | perfil, pontos, nível, regalias, próximo nível |
| GET | `mapa` | ✓ | países visitados, voos com coordenadas, estatísticas |
| GET | `pontos` | ✓ | saldo, histórico, recompensas (`pode_trocar`, `motivo`) |
| POST | `pontos/trocar` | ✓ | `{recompensa_id}` → 201 `{codigo}` |
| GET | `aeroportos` | — | lista com coordenadas e fuso |
| GET | `trafego?max=600&caixa=-35,20,40,65` | — | aviões reais no ar (OpenSky, em cache no servidor) + voos da companhia a decorrer |
| GET | `voos?origem=LIS&destino=FNC&data=2026-12-10&passageiros=1&classe=ECO` | — | pesquisa |
| GET | `voos/{id}?classe=ECO` | — | detalhe para compra |
| GET | `voos/{id}/lugares` | — | mapa de lugares (`ocupado`) |
| GET | `reservas` | ✓ | as minhas reservas |
| POST | `reservas` | ✓ | compra (ver abaixo) → 201 |
| POST | `reservas/codigo` | ✓ | `{voo_id, classe, passageiros, codigo}` → pré-visualiza um código de desconto |
| GET | `reservas/{id}` | ✓ | detalhe |
| GET | `bilhetes` | ✓ | cartões de embarque de voos ainda por aterrar (`qr`) |
| GET | `bordo` | ✓ | `{aberta, voo}` — a app consulta periodicamente |
| GET | `bordo/produtos` | ✓ | menu (exclusivos do nível, `preco_final` com desconto) |
| GET | `bordo/encomendas` | ✓ | as minhas encomendas neste voo |
| POST | `bordo/encomendas` | ✓ | encomendar e pagar (ver abaixo) → 201 |

### POST reservas
```json
{
  "voo_id": 6963, "classe": "ECO", "metodo": "cartao_simulado",
  "passageiros": [
    { "nome": "João", "apelido": "Demo", "data_nascimento": "1998-05-14", "titular": true, "lugar_id": 57 },
    { "nome": "Marta", "apelido": "Demo", "data_nascimento": "1999-03-02" }
  ]
}
```
Opcional: `"codigo_desconto": "A1B2C3D4E5"` (código de pontos trocados; fica marcado como usado).
Sem `lugar_id` o lugar é atribuído automaticamente. Tudo corre numa transação com o voo bloqueado (`SELECT … FOR UPDATE`).

### POST bordo/encomendas
```json
{ "itens": [ { "produto_id": 1, "quantidade": 1 }, { "produto_id": 10, "quantidade": 2 } ],
  "metodo": "nfc", "nfc_uid": "04A1B2C3D4E580" }
```
`metodo`: só `"nfc"` — a cabine é *cashless* (sem dinheiro), como na maioria das companhias atuais. Desconta o saldo fictício do cartão e a encomenda fica `paga`. Enviar `"dinheiro"` devolve `422 sem_dinheiro`.
Os preços são sempre calculados no servidor. Resposta: `{ encomenda: { id, subtotal, desconto, total, estado, saldo_cartao, mensagem } }`.

## Testar rapidamente
```bash
B=http://localhost:8000/api/v1/index.php?r=
curl -s -X POST "${B}auth/login" -H 'Content-Type: application/json' \
     -d '{"email":"joao@exemplo.pt","password":"Cliente@2026"}'
curl -s "${B}eu" -H "Authorization: Bearer <access_token>"
```
Ou corre `bash testes_api.sh` (nesta pasta) com o servidor a correr.
