# Alentejano no Ar — Base de dados

MySQL 8+ / MariaDB 10.4+ · InnoDB · utf8mb4

## Como instalar

1. Importar **`01_schema.sql`** (cria a base `alentejano_no_ar`, as 25 tabelas e as 2 vistas).
2. Importar **`02_seed.sql`** (dados iniciais e de demonstração).
3. Importar **`03_dados_demo.sql`** (viajantes e cartão guardados do João, stock inicial da loja de bordo).

No Mac: `mysql -u alentejano < 01_schema.sql` (e o mesmo para os outros dois).

**Servidor da escola:** usar `escola/alentejano_escola.sql`, que junta os três ficheiros sem
`CREATE DATABASE` / `USE`. É gerado a partir deles: se mudares um, gera-o de novo.

A explicação de cada tabela está em **`06_tabelas.md`** (nesta pasta).

Podes usar o phpMyAdmin (separador *Importar*) ou a linha de comandos:

```bash
mysql -u root -p < 01_schema.sql
mysql -u root -p < 02_seed.sql
```

> **Servidor da universidade:** lá a base de dados normalmente já existe e tem outro nome.
> Nesse caso, apaga as linhas `CREATE DATABASE` / `USE alentejano_no_ar;` no início dos dois ficheiros
> e seleciona a tua base no phpMyAdmin antes de importar.

## Contas de teste

| Tipo | Email | Palavra-passe | Notas |
|---|---|---|---|
| Admin | admin@alentejanonoar.pt | entregue à parte | Não está no repositório |
| Cliente | joao@exemplo.pt | Cliente@2026 | Prata, tem histórico para o mapa (Marrocos, França, EUA, Madeira, Brasil) |
| Cliente | maria@exemplo.pt | Cliente@2026 | Bronze |
| Cliente | rui@exemplo.pt | Cliente@2026 | Ouro |

**Demo da loja de bordo:** o João tem bilhete para o voo **AN999 Lisboa → Funchal** (10/12/2026).
No admin, muda o estado do voo para `em_voo` e a loja abre na app.

**Cartões NFC:** a tabela `cartoes_nfc` tem 3 cartões com UID de exemplo. Quando tiveres os cartões
físicos, substitui os UID pelos verdadeiros (a app vai mostrar o UID quando lê um cartão).

## O que há na base de dados

| Área | Tabelas |
|---|---|
| Geografia | `paises`, `aeroportos` |
| Frota | `avioes`, `lugares` |
| Voos | `voos`, `tarifas_voo`, `classes` |
| Vendas | `reservas`, `bilhetes`, `pagamentos` |
| Pontos | `niveis`, `pontos_movimentos`, `recompensas`, `resgates` |
| Loja de bordo | `produtos_bordo`, `encomendas_bordo`, `encomenda_bordo_itens`, `cartoes_nfc`, `movimentos_stock` |
| Segurança | `utilizadores`, `refresh_tokens`, `tentativas_login`, `auditoria` |
| Definições | `viajantes` (documentos), `metodos_pagamento` (só alias + últimos 4 dígitos) |
| Vistas | `vw_ocupacao_voos` (painel admin), `vw_voos_cliente` (mapa) |

Dados de demonstração: 21 países, 30 aeroportos, 10 aviões (com mapa de lugares), voos de
01/09/2026 a 31/03/2027, voos de 1 a 14 de dezembro já com bilhetes vendidos, 23 produtos de bordo,
8 recompensas.

## Regras importantes

- **Horas dos voos em UTC.** Cada aeroporto tem `fuso_horario` para mostrar a hora local.
- **Compra sem conta:** `reservas.utilizador_id` fica `NULL`. A reserva é consultada com
  `codigo` + `apelido` de um passageiro.
- **Lugares:** `bilhetes` tem `UNIQUE (voo_id, lugar_id)`, por isso é impossível vender o mesmo lugar duas vezes.
  Ao cancelar um bilhete, pôr `lugar_id = NULL` para libertar o lugar.
- **Pontos:** `pontos_saldo` = pontos para gastar; `pontos_acumulados` = total histórico, que define o nível
  (Bronze 0 · Prata 5000 · Ouro 15000). Trocar pontos não faz descer de nível.
  Todos os movimentos ficam em `pontos_movimentos`.
- **Mapa:** usa `vw_voos_cliente` (só bilhetes com `titular = 1`; `realizado = 1` se o voo já aterrou).
  `paises.codigo_iso2` é o id usado no SVG do mapa.
- **Loja de bordo aberta** quando `voos.estado = 'em_voo'` ou a hora atual (UTC) está entre `partida` e `chegada`.
- **Operações que mexem em várias tabelas** (comprar bilhete, trocar pontos, pagar a bordo) são feitas
  dentro de uma **transação** no PHP.
- **Segurança:** palavras-passe com `password_hash()`; refresh tokens guardados
  só como hash SHA-256; o JWT de acesso não é guardado.

## Diagrama entidade-relação

```mermaid
erDiagram
  paises ||--o{ aeroportos : tem
  paises ||--o{ utilizadores : "nacionalidade"
  aeroportos ||--o{ voos : "origem/destino"
  avioes ||--o{ lugares : tem
  avioes ||--o{ voos : opera
  classes ||--o{ lugares : ""
  voos ||--o{ tarifas_voo : ""
  classes ||--o{ tarifas_voo : ""
  niveis ||--o{ utilizadores : ""
  utilizadores ||--o{ reservas : "faz (opcional)"
  reservas ||--|{ bilhetes : contém
  reservas ||--o{ pagamentos : ""
  voos ||--o{ bilhetes : ""
  lugares |o--o{ bilhetes : ""
  utilizadores ||--o{ pontos_movimentos : ""
  utilizadores ||--o{ resgates : ""
  recompensas ||--o{ resgates : ""
  bilhetes ||--o{ encomendas_bordo : ""
  encomendas_bordo ||--|{ encomenda_bordo_itens : ""
  produtos_bordo ||--o{ encomenda_bordo_itens : ""
  cartoes_nfc |o--o{ encomendas_bordo : "paga"
  produtos_bordo ||--o{ movimentos_stock : ""
  utilizadores ||--o{ viajantes : ""
  utilizadores ||--o{ metodos_pagamento : ""
  utilizadores ||--o{ refresh_tokens : ""
  utilizadores ||--o{ auditoria : ""
```

Os dados de demonstração foram gerados com `gerar_seed.py` (Python 3). Se mudares o script,
volta a correr `python3 gerar_seed.py 02_seed.sql`.
