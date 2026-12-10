-- =====================================================================
--  ALENTEJANO NO AR — Dados de demonstração extra
--  Executar DEPOIS de 01_schema.sql e 02_seed.sql.
--    - viajantes e método de pagamento guardados do João (definições da conta)
--    - stock inicial da loja de bordo (alguns valores baixos de propósito,
--      para se ver o alerta de stock no back-office)
-- =====================================================================
USE alentejano_no_ar;
SET NAMES utf8mb4;

-- Dados de exemplo para o João (viajantes e métodos)
INSERT INTO viajantes (utilizador_id, nome, apelido, data_nascimento, documento_tipo, documento_numero, documento_validade, eu_proprio)
SELECT 2, 'João', 'Demo', '1998-05-14', 'cc', '12345678 9 ZZ1', '2031-05-14', 1 FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM viajantes WHERE utilizador_id = 2);
INSERT INTO viajantes (utilizador_id, nome, apelido, data_nascimento, documento_tipo, eu_proprio)
SELECT 2, 'Marta', 'Demo', '1999-03-02', 'cc', 0 FROM DUAL
 WHERE (SELECT COUNT(*) FROM viajantes WHERE utilizador_id = 2) = 1;
INSERT INTO metodos_pagamento (utilizador_id, tipo, alias, rede, ultimos4, validade, predefinido)
SELECT 2, 'cartao_simulado', 'Visa pessoal', 'visa', '4417', '08/29', 1 FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM metodos_pagamento WHERE utilizador_id = 2);

-- Valores iniciais realistas (alguns baixos de propósito, para a demonstração do alerta).
UPDATE produtos_bordo SET stock = CASE id
  WHEN 1 THEN 40 WHEN 2 THEN 35 WHEN 3 THEN 20 WHEN 4 THEN 18 WHEN 5 THEN 60 WHEN 6 THEN 30
  WHEN 7 THEN 45 WHEN 8 THEN 50 WHEN 9 THEN 120 WHEN 10 THEN 40 WHEN 11 THEN 80 WHEN 12 THEN 100
  WHEN 13 THEN 25 WHEN 14 THEN 30 WHEN 15 THEN 48 WHEN 16 THEN 6 WHEN 17 THEN 4 WHEN 18 THEN 15
  WHEN 19 THEN 8 WHEN 20 THEN 3 WHEN 21 THEN 20 WHEN 22 THEN 25 WHEN 23 THEN 0 ELSE stock END,
  stock_alerta = CASE WHEN categoria IN ('duty_free','conforto') OR nivel_minimo_id IS NOT NULL THEN 5 ELSE 10 END;
