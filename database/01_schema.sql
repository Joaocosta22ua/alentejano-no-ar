-- =====================================================================
--  ALENTEJANO NO AR — Base de dados
--  MySQL 8+ / MariaDB 10.4+  ·  InnoDB  ·  utf8mb4
--
--  Ordem de execução:
--    1) 01_schema.sql   (estrutura)
--    2) 02_seed.sql     (dados iniciais e de demonstração)
--
--  Convenções:
--    - Datas/horas dos voos guardadas em UTC; cada aeroporto tem o seu
--      fuso horário (fuso_horario) para mostrar a hora local.
--    - Valores monetários em DECIMAL(10,2), em euros.
--    - Palavras-passe e tokens NUNCA em texto simples (só hashes).
-- =====================================================================

-- No servidor da escola a base de dados já pode existir com outro nome.
-- Nesse caso, apaga/comenta as duas linhas seguintes e seleciona a tua BD.
CREATE DATABASE IF NOT EXISTS alentejano_no_ar
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE alentejano_no_ar;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW  IF EXISTS vw_ocupacao_voos;
DROP TABLE IF EXISTS recuperacao_password;   -- removida (nunca foi usada)
DROP TABLE IF EXISTS contas_externas;        -- removida (login social retirado)
DROP VIEW  IF EXISTS vw_voos_cliente;
DROP TABLE IF EXISTS auditoria;
DROP TABLE IF EXISTS tentativas_login;
DROP TABLE IF EXISTS metodos_pagamento;
DROP TABLE IF EXISTS viajantes;
DROP TABLE IF EXISTS refresh_tokens;
DROP TABLE IF EXISTS movimentos_stock;
DROP TABLE IF EXISTS encomenda_bordo_itens;
DROP TABLE IF EXISTS encomendas_bordo;
DROP TABLE IF EXISTS cartoes_nfc;
DROP TABLE IF EXISTS produtos_bordo;
DROP TABLE IF EXISTS resgates;
DROP TABLE IF EXISTS recompensas;
DROP TABLE IF EXISTS pontos_movimentos;
DROP TABLE IF EXISTS pagamentos;
DROP TABLE IF EXISTS bilhetes;
DROP TABLE IF EXISTS reservas;
DROP TABLE IF EXISTS tarifas_voo;
DROP TABLE IF EXISTS voos;
DROP TABLE IF EXISTS lugares;
DROP TABLE IF EXISTS avioes;
DROP TABLE IF EXISTS utilizadores;
DROP TABLE IF EXISTS niveis;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS aeroportos;
DROP TABLE IF EXISTS paises;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
--  GEOGRAFIA
-- ---------------------------------------------------------------------

-- Países. codigo_iso2 é o mesmo identificador usado no mapa SVG
-- (ex.: "PT", "MA") para pintar os países visitados.
CREATE TABLE paises (
  id            SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo_iso2   CHAR(2)      NOT NULL,
  nome          VARCHAR(80)  NOT NULL,
  continente    ENUM('Europa','África','América do Norte','América do Sul','Ásia','Oceania') NOT NULL,
  CONSTRAINT uq_paises_iso2 UNIQUE (codigo_iso2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE aeroportos (
  id            SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo_iata   CHAR(3)       NOT NULL,
  nome          VARCHAR(120)  NOT NULL,
  cidade        VARCHAR(80)   NOT NULL,
  pais_id       SMALLINT UNSIGNED NOT NULL,
  latitude      DECIMAL(9,6)  NOT NULL,   -- para desenhar as linhas no mapa
  longitude     DECIMAL(9,6)  NOT NULL,
  fuso_horario  VARCHAR(40)   NOT NULL,   -- ex.: 'Europe/Lisbon'
  ativo         TINYINT(1)    NOT NULL DEFAULT 1,
  CONSTRAINT uq_aeroportos_iata UNIQUE (codigo_iata),
  CONSTRAINT fk_aeroportos_pais FOREIGN KEY (pais_id) REFERENCES paises(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  CLASSES DE VOO E NÍVEIS DE FIDELIZAÇÃO
-- ---------------------------------------------------------------------

CREATE TABLE classes (
  id                    TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo                CHAR(3)      NOT NULL,      -- ECO, EXE, PRI
  nome                  VARCHAR(40)  NOT NULL,
  descricao             VARCHAR(255) NULL,
  bagagem_incluida_kg   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  multiplicador_pontos  DECIMAL(4,2) NOT NULL DEFAULT 1.00, -- executiva/primeira ganham mais pontos
  ordem                 TINYINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT uq_classes_codigo UNIQUE (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Níveis do programa de pontos (Bronze, Prata, Ouro).
-- O nível depende dos pontos ACUMULADOS (nunca descem ao gastar pontos).
CREATE TABLE niveis (
  id                    TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome                  VARCHAR(30)  NOT NULL,
  pontos_minimos        INT UNSIGNED NOT NULL,
  multiplicador_pontos  DECIMAL(4,2) NOT NULL DEFAULT 1.00, -- bónus de pontos por compra
  desconto_percent      DECIMAL(5,2) NOT NULL DEFAULT 0.00, -- desconto em bilhetes
  desconto_bordo_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00, -- desconto na loja de bordo
  bagagem_extra_kg      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  regalias              TEXT NULL,       -- texto para mostrar no site/app
  cor_hex               CHAR(7) NOT NULL DEFAULT '#999999',
  CONSTRAINT uq_niveis_nome   UNIQUE (nome),
  CONSTRAINT uq_niveis_pontos UNIQUE (pontos_minimos)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  UTILIZADORES (clientes e administradores)
-- ---------------------------------------------------------------------

CREATE TABLE utilizadores (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role               ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
  nome               VARCHAR(60)  NOT NULL,
  apelido            VARCHAR(60)  NOT NULL,
  email              VARCHAR(160) NOT NULL,
  password_hash      VARCHAR(255) NOT NULL,          -- password_hash() do PHP
  telefone           VARCHAR(20)  NULL,
  data_nascimento    DATE         NULL,
  nif                CHAR(9)      NULL,
  pais_id            SMALLINT UNSIGNED NULL,
  nivel_id           TINYINT UNSIGNED NOT NULL DEFAULT 1,
  pontos_saldo       INT UNSIGNED NOT NULL DEFAULT 0, -- pontos disponíveis para trocar
  pontos_acumulados  INT UNSIGNED NOT NULL DEFAULT 0, -- total histórico (define o nível)
  ativo              TINYINT(1)   NOT NULL DEFAULT 1,
  ultimo_login       DATETIME     NULL,
  criado_em          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_utilizadores_email UNIQUE (email),
  CONSTRAINT fk_utilizadores_pais  FOREIGN KEY (pais_id)  REFERENCES paises(id) ON DELETE SET NULL,
  CONSTRAINT fk_utilizadores_nivel FOREIGN KEY (nivel_id) REFERENCES niveis(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Viajantes guardados (o próprio e família/amigos) para preencher compras mais depressa.
CREATE TABLE viajantes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilizador_id    INT UNSIGNED NOT NULL,
  nome             VARCHAR(60)  NOT NULL,
  apelido          VARCHAR(60)  NOT NULL,
  data_nascimento  DATE         NULL,
  documento_tipo   ENUM('cc','passaporte') NULL,
  documento_numero VARCHAR(20)  NULL,
  documento_validade DATE       NULL,
  eu_proprio       TINYINT(1)   NOT NULL DEFAULT 0,
  criado_em        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_viajantes_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
  INDEX idx_viajantes_utilizador (utilizador_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Métodos de pagamento guardados (SIMULADOS). Nunca se guarda o número completo do cartão:
-- só um nome, a rede e os últimos 4 dígitos (como fazem os sites reais via "tokenização").
CREATE TABLE metodos_pagamento (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilizador_id  INT UNSIGNED NOT NULL,
  tipo           ENUM('cartao_simulado','mbway_simulado') NOT NULL,
  alias          VARCHAR(40)  NOT NULL,                 -- ex.: "Visa pessoal"
  rede           ENUM('visa','mastercard','amex','outro') NULL,
  ultimos4       CHAR(4)      NULL,                     -- cartão
  validade       CHAR(5)      NULL,                     -- MM/AA
  telemovel_mascara VARCHAR(16) NULL,                   -- MB WAY: "9•• ••• 678"
  predefinido    TINYINT(1)   NOT NULL DEFAULT 0,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_metodos_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
  INDEX idx_metodos_utilizador (utilizador_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  FROTA
-- ---------------------------------------------------------------------

CREATE TABLE avioes (
  id             SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  matricula      VARCHAR(10)  NOT NULL,         -- ex.: CS-ANA
  nome           VARCHAR(60)  NULL,             -- nome de baptismo, ex.: "Évora"
  fabricante     VARCHAR(40)  NOT NULL,
  modelo         VARCHAR(40)  NOT NULL,
  ano_fabrico    YEAR         NULL,
  autonomia_km   INT UNSIGNED NULL,
  estado         ENUM('ativo','manutencao','inativo') NOT NULL DEFAULT 'ativo',
  observacoes    TEXT NULL,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_avioes_matricula UNIQUE (matricula)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mapa de lugares de cada avião (fila + letra + classe).
CREATE TABLE lugares (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  aviao_id  SMALLINT UNSIGNED NOT NULL,
  fila      TINYINT UNSIGNED  NOT NULL,
  letra     CHAR(1)           NOT NULL,
  classe_id TINYINT UNSIGNED  NOT NULL,
  tipo      ENUM('janela','meio','corredor') NOT NULL,
  saida_emergencia TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT uq_lugares UNIQUE (aviao_id, fila, letra),
  CONSTRAINT fk_lugares_aviao  FOREIGN KEY (aviao_id)  REFERENCES avioes(id) ON DELETE CASCADE,
  CONSTRAINT fk_lugares_classe FOREIGN KEY (classe_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  VOOS E PREÇOS
-- ---------------------------------------------------------------------

-- Estado 'em_voo' pode ser forçado pelo admin (para a demonstração).
-- A loja de bordo abre quando: estado = 'em_voo'
--   OU (UTC_TIMESTAMP() entre partida e chegada E estado não cancelado).
CREATE TABLE voos (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  numero_voo    VARCHAR(8)   NOT NULL,          -- ex.: AN1203
  origem_id     SMALLINT UNSIGNED NOT NULL,
  destino_id    SMALLINT UNSIGNED NOT NULL,
  aviao_id      SMALLINT UNSIGNED NOT NULL,
  partida       DATETIME     NOT NULL,          -- UTC
  chegada       DATETIME     NOT NULL,          -- UTC
  distancia_km  INT UNSIGNED NULL,
  porta         VARCHAR(5)   NULL,
  estado        ENUM('agendado','embarque','em_voo','aterrado','atrasado','cancelado')
                NOT NULL DEFAULT 'agendado',
  criado_em     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_voos_numero_partida UNIQUE (numero_voo, partida),
  CONSTRAINT fk_voos_origem  FOREIGN KEY (origem_id)  REFERENCES aeroportos(id),
  CONSTRAINT fk_voos_destino FOREIGN KEY (destino_id) REFERENCES aeroportos(id),
  CONSTRAINT fk_voos_aviao   FOREIGN KEY (aviao_id)   REFERENCES avioes(id),
  CONSTRAINT ck_voos_rota    CHECK (origem_id <> destino_id),
  CONSTRAINT ck_voos_horas   CHECK (chegada > partida),
  INDEX idx_voos_pesquisa (origem_id, destino_id, partida),
  INDEX idx_voos_partida (partida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preço de cada classe em cada voo (o admin define).
CREATE TABLE tarifas_voo (
  voo_id     INT UNSIGNED     NOT NULL,
  classe_id  TINYINT UNSIGNED NOT NULL,
  preco      DECIMAL(10,2)    NOT NULL,
  PRIMARY KEY (voo_id, classe_id),
  CONSTRAINT fk_tarifas_voo    FOREIGN KEY (voo_id)    REFERENCES voos(id) ON DELETE CASCADE,
  CONSTRAINT fk_tarifas_classe FOREIGN KEY (classe_id) REFERENCES classes(id),
  CONSTRAINT ck_tarifas_preco  CHECK (preco >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  RESERVAS E BILHETES
-- ---------------------------------------------------------------------

-- Uma reserva pode ser feita SEM conta (utilizador_id NULL).
-- Quem comprou sem conta consulta a reserva com: codigo + apelido de um passageiro.
CREATE TABLE reservas (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo             CHAR(6)       NOT NULL,     -- ex.: K7Q2ZP
  utilizador_id      INT UNSIGNED  NULL,
  nome_contacto      VARCHAR(120)  NOT NULL,
  email_contacto     VARCHAR(160)  NOT NULL,
  telefone_contacto  VARCHAR(20)   NULL,
  subtotal           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  desconto_nivel     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  desconto_recompensa DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  codigo_desconto    CHAR(10)      NULL,          -- código de recompensa usado nesta compra
  total              DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  pontos_ganhos      INT UNSIGNED  NOT NULL DEFAULT 0,
  estado             ENUM('pendente','confirmada','cancelada') NOT NULL DEFAULT 'pendente',
  canal              ENUM('web','mobile') NOT NULL DEFAULT 'web',
  criado_em          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_reservas_codigo UNIQUE (codigo),
  CONSTRAINT fk_reservas_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE SET NULL,
  INDEX idx_reservas_email (email_contacto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Um bilhete = um passageiro num voo.
-- lugar_id é único por voo; ao cancelar, o lugar_id passa a NULL para libertar o lugar.
CREATE TABLE bilhetes (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reserva_id         INT UNSIGNED     NOT NULL,
  voo_id             INT UNSIGNED     NOT NULL,
  classe_id          TINYINT UNSIGNED NOT NULL,
  lugar_id           INT UNSIGNED     NULL,
  titular            TINYINT(1)       NOT NULL DEFAULT 0, -- 1 = é o próprio dono da conta (conta para o mapa)
  nome               VARCHAR(60)  NOT NULL,
  apelido            VARCHAR(60)  NOT NULL,
  data_nascimento    DATE         NULL,
  tipo_passageiro    ENUM('adulto','crianca','bebe') NOT NULL DEFAULT 'adulto',
  documento_tipo     ENUM('cc','passaporte') NULL,
  documento_numero   VARCHAR(20)  NULL,
  preco              DECIMAL(10,2) NOT NULL,
  codigo_embarque    CHAR(32)     NOT NULL,     -- token aleatório para o QR code do cartão de embarque
  estado             ENUM('emitido','checkin','embarcado','cancelado') NOT NULL DEFAULT 'emitido',
  checkin_em         DATETIME NULL,
  criado_em          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_bilhetes_embarque UNIQUE (codigo_embarque),
  CONSTRAINT uq_bilhetes_lugar    UNIQUE (voo_id, lugar_id),
  CONSTRAINT fk_bilhetes_reserva FOREIGN KEY (reserva_id) REFERENCES reservas(id) ON DELETE CASCADE,
  CONSTRAINT fk_bilhetes_voo     FOREIGN KEY (voo_id)     REFERENCES voos(id),
  CONSTRAINT fk_bilhetes_classe  FOREIGN KEY (classe_id)  REFERENCES classes(id),
  CONSTRAINT fk_bilhetes_lugar   FOREIGN KEY (lugar_id)   REFERENCES lugares(id),
  INDEX idx_bilhetes_apelido (apelido)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pagamentos simulados (nenhum dado real de cartão é guardado).
CREATE TABLE pagamentos (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reserva_id   INT UNSIGNED  NOT NULL,
  metodo       ENUM('cartao_simulado','mbway_simulado','pontos') NOT NULL,
  valor        DECIMAL(10,2) NOT NULL,
  referencia   VARCHAR(40)   NOT NULL,          -- referência gerada pelo sistema
  estado       ENUM('pendente','aprovado','recusado','reembolsado') NOT NULL DEFAULT 'pendente',
  criado_em    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pagamentos_reserva FOREIGN KEY (reserva_id) REFERENCES reservas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  PROGRAMA DE PONTOS
-- ---------------------------------------------------------------------

-- Histórico de todos os movimentos de pontos (ganhos, trocas, ajustes).
CREATE TABLE pontos_movimentos (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilizador_id  INT UNSIGNED NOT NULL,
  tipo           ENUM('ganho','resgate','ajuste','bonus') NOT NULL,
  pontos         INT NOT NULL,                  -- positivo = entra, negativo = sai
  descricao      VARCHAR(160) NOT NULL,
  reserva_id     INT UNSIGNED NULL,
  resgate_id     INT UNSIGNED NULL,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pontos_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
  CONSTRAINT fk_pontos_reserva    FOREIGN KEY (reserva_id)    REFERENCES reservas(id) ON DELETE SET NULL,
  INDEX idx_pontos_utilizador (utilizador_id, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catálogo de recompensas trocáveis por pontos.
CREATE TABLE recompensas (
  id               SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome             VARCHAR(100)  NOT NULL,
  descricao        VARCHAR(255)  NULL,
  tipo             ENUM('desconto_valor','desconto_percent','brinde','voo','upgrade') NOT NULL,
  valor            DECIMAL(10,2) NULL,          -- € ou % conforme o tipo
  custo_pontos     INT UNSIGNED  NOT NULL,
  nivel_minimo_id  TINYINT UNSIGNED NULL,       -- NULL = disponível para todos
  stock            INT UNSIGNED  NULL,          -- NULL = ilimitado
  ativo            TINYINT(1)    NOT NULL DEFAULT 1,
  CONSTRAINT fk_recompensas_nivel FOREIGN KEY (nivel_minimo_id) REFERENCES niveis(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Recompensas que cada cliente já trocou.
CREATE TABLE resgates (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilizador_id       INT UNSIGNED NOT NULL,
  recompensa_id       SMALLINT UNSIGNED NOT NULL,
  pontos_gastos       INT UNSIGNED NOT NULL,
  codigo              CHAR(10)     NOT NULL,     -- código do voucher
  estado              ENUM('ativo','usado','expirado') NOT NULL DEFAULT 'ativo',
  usado_reserva_id    INT UNSIGNED NULL,
  expira_em           DATETIME     NULL,
  criado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_resgates_codigo UNIQUE (codigo),
  CONSTRAINT fk_resgates_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
  CONSTRAINT fk_resgates_recompensa FOREIGN KEY (recompensa_id) REFERENCES recompensas(id),
  CONSTRAINT fk_resgates_reserva    FOREIGN KEY (usado_reserva_id) REFERENCES reservas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE pontos_movimentos
  ADD CONSTRAINT fk_pontos_resgate FOREIGN KEY (resgate_id) REFERENCES resgates(id) ON DELETE SET NULL;

-- ---------------------------------------------------------------------
--  LOJA DE BORDO + NFC
-- ---------------------------------------------------------------------

CREATE TABLE produtos_bordo (
  id               SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome             VARCHAR(100)  NOT NULL,
  descricao        VARCHAR(255)  NULL,
  categoria        ENUM('refeicoes','snacks','bebidas','bebidas_alcoolicas','duty_free','conforto') NOT NULL,
  preco            DECIMAL(8,2)  NOT NULL,
  stock            INT UNSIGNED  NOT NULL DEFAULT 50,   -- stock global (armazém de catering)
  stock_alerta     SMALLINT UNSIGNED NOT NULL DEFAULT 10,  -- abaixo disto aparece alerta no back-office
  nivel_minimo_id  TINYINT UNSIGNED NULL,       -- produto exclusivo de um nível (NULL = todos)
  maiores_18       TINYINT(1)    NOT NULL DEFAULT 0,
  ativo            TINYINT(1)    NOT NULL DEFAULT 1,
  CONSTRAINT fk_produtos_nivel FOREIGN KEY (nivel_minimo_id) REFERENCES niveis(id) ON DELETE SET NULL,
  CONSTRAINT ck_produtos_preco CHECK (preco >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cartões NFC de demonstração (tags NTAG brancas). Simulam um meio de pagamento
-- com saldo fictício. NÃO são cartões bancários.
CREATE TABLE cartoes_nfc (
  id             SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uid            VARCHAR(32)   NOT NULL,         -- UID da tag, em hexadecimal maiúsculo, sem ':'
  descricao      VARCHAR(80)   NOT NULL,
  saldo          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  utilizador_id  INT UNSIGNED  NULL,
  ativo          TINYINT(1)    NOT NULL DEFAULT 1,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_cartoes_uid UNIQUE (uid),
  CONSTRAINT fk_cartoes_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE SET NULL,
  CONSTRAINT ck_cartoes_saldo CHECK (saldo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE encomendas_bordo (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bilhete_id     INT UNSIGNED  NOT NULL,
  voo_id         INT UNSIGNED  NOT NULL,
  utilizador_id  INT UNSIGNED  NOT NULL,
  subtotal       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  desconto       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  metodo_pagamento ENUM('nfc') NOT NULL DEFAULT 'nfc',   -- cabine sem dinheiro: só cartão por aproximação
  cartao_nfc_id  SMALLINT UNSIGNED NULL,
  estado         ENUM('pendente','paga','entregue','cancelada') NOT NULL DEFAULT 'pendente',
  lugar_texto    VARCHAR(4)    NULL,             -- ex.: "12C", para a tripulação entregar
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  pago_em        DATETIME NULL,
  CONSTRAINT fk_encomendas_bilhete    FOREIGN KEY (bilhete_id)    REFERENCES bilhetes(id),
  CONSTRAINT fk_encomendas_voo        FOREIGN KEY (voo_id)        REFERENCES voos(id),
  CONSTRAINT fk_encomendas_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id),
  CONSTRAINT fk_encomendas_cartao     FOREIGN KEY (cartao_nfc_id) REFERENCES cartoes_nfc(id) ON DELETE SET NULL,
  INDEX idx_encomendas_voo (voo_id, estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE encomenda_bordo_itens (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  encomenda_id    INT UNSIGNED      NOT NULL,
  produto_id      SMALLINT UNSIGNED NOT NULL,
  quantidade      TINYINT UNSIGNED  NOT NULL,
  preco_unitario  DECIMAL(8,2)      NOT NULL,   -- preço no momento da compra
  CONSTRAINT fk_itens_encomenda FOREIGN KEY (encomenda_id) REFERENCES encomendas_bordo(id) ON DELETE CASCADE,
  CONSTRAINT fk_itens_produto   FOREIGN KEY (produto_id)   REFERENCES produtos_bordo(id),
  CONSTRAINT ck_itens_qtd       CHECK (quantidade > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Histórico de entradas/saídas de stock da loja de bordo.
CREATE TABLE movimentos_stock (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  produto_id     SMALLINT UNSIGNED NOT NULL,
  quantidade     INT               NOT NULL,          -- positivo = entrada, negativo = saída
  motivo         ENUM('venda','reposicao','ajuste','cancelamento') NOT NULL,
  encomenda_id   INT UNSIGNED      NULL,
  utilizador_id  INT UNSIGNED      NULL,
  nota           VARCHAR(160)      NULL,
  stock_final    INT UNSIGNED      NOT NULL,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_movstock_produto   FOREIGN KEY (produto_id)    REFERENCES produtos_bordo(id) ON DELETE CASCADE,
  CONSTRAINT fk_movstock_encomenda FOREIGN KEY (encomenda_id)  REFERENCES encomendas_bordo(id) ON DELETE SET NULL,
  CONSTRAINT fk_movstock_admin     FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE SET NULL,
  INDEX idx_movstock_produto (produto_id, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  SEGURANÇA
-- ---------------------------------------------------------------------

-- Refresh tokens da API (JWT de acesso é de curta duração e não é guardado).
-- Guarda-se só o hash SHA-256 do token. Rotação: ao usar um token,
-- ele é revogado e é emitido outro (substituido_por).
CREATE TABLE refresh_tokens (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilizador_id   INT UNSIGNED NOT NULL,
  token_hash      CHAR(64)     NOT NULL,
  dispositivo     VARCHAR(120) NULL,
  ip              VARCHAR(45)  NULL,
  expira_em       DATETIME     NOT NULL,
  revogado_em     DATETIME     NULL,
  substituido_por INT UNSIGNED NULL,
  criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_refresh_hash UNIQUE (token_hash),
  CONSTRAINT fk_refresh_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
  CONSTRAINT fk_refresh_substituto FOREIGN KEY (substituido_por) REFERENCES refresh_tokens(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Para bloquear ataques de força bruta ao login (web e API).
CREATE TABLE tentativas_login (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(160) NOT NULL,
  ip         VARCHAR(45)  NOT NULL,
  sucesso    TINYINT(1)   NOT NULL DEFAULT 0,
  criado_em  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentativas (email, ip, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registo das ações dos administradores.
CREATE TABLE auditoria (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilizador_id  INT UNSIGNED NULL,
  acao           VARCHAR(40)  NOT NULL,          -- ex.: 'voo.criar', 'voo.estado'
  entidade       VARCHAR(40)  NULL,
  entidade_id    INT UNSIGNED NULL,
  detalhes       TEXT         NULL,              -- JSON com o antes/depois
  ip             VARCHAR(45)  NULL,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_auditoria_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE SET NULL,
  INDEX idx_auditoria_data (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  VISTAS (consultas prontas a usar)
-- ---------------------------------------------------------------------

-- Painel do admin: ocupação e receita de cada voo.
CREATE VIEW vw_ocupacao_voos AS
SELECT
  v.id                       AS voo_id,
  v.numero_voo,
  ao.codigo_iata             AS origem,
  ad.codigo_iata             AS destino,
  v.partida,
  v.chegada,
  v.estado,
  a.matricula,
  a.modelo,
  (SELECT COUNT(*) FROM lugares l WHERE l.aviao_id = v.aviao_id)                       AS lugares_total,
  (SELECT COUNT(*) FROM bilhetes b WHERE b.voo_id = v.id AND b.estado <> 'cancelado')  AS bilhetes_vendidos,
  (SELECT COUNT(*) FROM bilhetes b WHERE b.voo_id = v.id AND b.estado <> 'cancelado'
                                     AND b.lugar_id IS NOT NULL)                       AS lugares_ocupados,
  (SELECT COALESCE(SUM(b.preco),0) FROM bilhetes b WHERE b.voo_id = v.id AND b.estado <> 'cancelado') AS receita
FROM voos v
JOIN aeroportos ao ON ao.id = v.origem_id
JOIN aeroportos ad ON ad.id = v.destino_id
JOIN avioes a      ON a.id  = v.aviao_id;

-- Voos de cada cliente (alimenta o MAPA: só bilhetes do titular da conta).
CREATE VIEW vw_voos_cliente AS
SELECT
  r.utilizador_id,
  b.id            AS bilhete_id,
  v.id            AS voo_id,
  v.numero_voo,
  v.partida,
  v.chegada,
  v.estado        AS estado_voo,
  v.distancia_km,
  ao.codigo_iata  AS origem_iata,  ao.cidade AS origem_cidade,
  ao.latitude     AS origem_lat,   ao.longitude AS origem_lon,
  po.codigo_iso2  AS origem_pais,
  ad.codigo_iata  AS destino_iata, ad.cidade AS destino_cidade,
  ad.latitude     AS destino_lat,  ad.longitude AS destino_lon,
  pd.codigo_iso2  AS destino_pais,
  pd.nome         AS destino_pais_nome,
  CASE WHEN v.chegada < UTC_TIMESTAMP() THEN 1 ELSE 0 END AS realizado
FROM bilhetes b
JOIN reservas r    ON r.id  = b.reserva_id
JOIN voos v        ON v.id  = b.voo_id
JOIN aeroportos ao ON ao.id = v.origem_id
JOIN aeroportos ad ON ad.id = v.destino_id
JOIN paises po     ON po.id = ao.pais_id
JOIN paises pd     ON pd.id = ad.pais_id
WHERE r.utilizador_id IS NOT NULL
  AND b.titular = 1
  AND b.estado <> 'cancelado'
  AND r.estado = 'confirmada'
  AND v.estado <> 'cancelado';
