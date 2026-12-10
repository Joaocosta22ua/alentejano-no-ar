<?php
/**
 * /bordo — loja de bordo.
 * Só abre para um cliente com bilhete num voo que está a decorrer:
 *   estado = 'em_voo' (o admin pode forçar para a demonstração)
 *   OU hora atual entre partida e chegada (e o voo não foi cancelado).
 */
class BordoApi
{
    /** Bilhete do cliente num voo a decorrer agora (ou null). */
    private static function vooAtual(int $uid): ?array
    {
        return Database::one(
            "SELECT b.id AS bilhete_id, CONCAT(l.fila, l.letra) AS lugar, v.id AS voo_id, v.numero_voo, v.partida, v.chegada, v.estado,
                    ao.codigo_iata AS origem, ao.cidade AS origem_cidade, ad.codigo_iata AS destino, ad.cidade AS destino_cidade
               FROM bilhetes b
               JOIN reservas r    ON r.id = b.reserva_id
               JOIN voos v        ON v.id = b.voo_id
               JOIN aeroportos ao ON ao.id = v.origem_id
               JOIN aeroportos ad ON ad.id = v.destino_id
               LEFT JOIN lugares l ON l.id = b.lugar_id
              WHERE r.utilizador_id = ? AND r.estado = 'confirmada' AND b.estado <> 'cancelado'
                AND (v.estado = 'em_voo'
                     OR (UTC_TIMESTAMP() BETWEEN v.partida AND v.chegada AND v.estado NOT IN ('cancelado','aterrado')))
              ORDER BY b.titular DESC, v.partida DESC
              LIMIT 1",
            [$uid]
        );
    }

    private static function exigirVoo(int $uid): array
    {
        $v = self::vooAtual($uid);
        if (!$v) {
            Api::erro(403, 'loja_fechada', 'A loja de bordo só abre durante o voo.');
        }
        return $v;
    }

    /** GET /bordo — a loja está aberta? Em que voo? (a app chama isto periodicamente) */
    public static function estado(): void
    {
        $v = self::vooAtual(Api::cliente());
        Api::json([
            'aberta' => $v !== null,
            'voo' => $v ? [
                'id' => (int) $v['voo_id'], 'numero' => $v['numero_voo'], 'lugar' => $v['lugar'],
                'partida' => Api::iso($v['partida']), 'chegada' => Api::iso($v['chegada']),
                'origem' => ['iata' => $v['origem'], 'cidade' => $v['origem_cidade']],
                'destino' => ['iata' => $v['destino'], 'cidade' => $v['destino_cidade']],
            ] : null,
        ]);
    }

    /** GET /bordo/produtos — menu (com produtos exclusivos do nível do cliente e preço com desconto). */
    public static function produtos(): void
    {
        $uid = Api::cliente();
        self::exigirVoo($uid);
        $u = Database::one('SELECT u.pontos_acumulados, n.desconto_bordo_percent FROM utilizadores u JOIN niveis n ON n.id = u.nivel_id WHERE u.id = ?', [$uid]);
        $desc = (float) $u['desconto_bordo_percent'];
        $produtos = Database::all(
            'SELECT p.id, p.nome, p.descricao, p.categoria, p.preco, p.stock, p.maiores_18, n.nome AS exclusivo_nivel
               FROM produtos_bordo p LEFT JOIN niveis n ON n.id = p.nivel_minimo_id
              WHERE p.ativo = 1 AND (n.id IS NULL OR n.pontos_minimos <= ?)
              ORDER BY FIELD(p.categoria, \'refeicoes\',\'snacks\',\'bebidas\',\'bebidas_alcoolicas\',\'duty_free\',\'conforto\'), p.preco',
            [$u['pontos_acumulados']]
        );
        Api::json([
            'desconto_percent' => $desc,
            'produtos' => array_map(fn($p) => [
                'id' => (int) $p['id'], 'nome' => $p['nome'], 'descricao' => $p['descricao'], 'categoria' => $p['categoria'],
                'preco' => (float) $p['preco'], 'preco_final' => round((float) $p['preco'] * (1 - $desc / 100), 2),
                'maiores_18' => (bool) $p['maiores_18'], 'exclusivo_nivel' => $p['exclusivo_nivel'],
                'stock' => (int) $p['stock'], 'esgotado' => (int) $p['stock'] === 0,
            ], $produtos),
        ]);
    }

    /** GET /bordo/encomendas — encomendas do cliente no voo atual. */
    public static function encomendas(): void
    {
        $uid = Api::cliente();
        $v = self::exigirVoo($uid);
        $lista = Database::all(
            "SELECT e.id, e.total, e.metodo_pagamento, e.estado, e.criado_em,
                    (SELECT GROUP_CONCAT(CONCAT(i.quantidade, '× ', p.nome) SEPARATOR ', ')
                       FROM encomenda_bordo_itens i JOIN produtos_bordo p ON p.id = i.produto_id WHERE i.encomenda_id = e.id) AS itens
               FROM encomendas_bordo e WHERE e.utilizador_id = ? AND e.voo_id = ? ORDER BY e.criado_em DESC",
            [$uid, $v['voo_id']]
        );
        Api::json(['encomendas' => array_map(fn($e) => [
            'id' => (int) $e['id'], 'total' => (float) $e['total'], 'metodo' => $e['metodo_pagamento'],
            'estado' => $e['estado'], 'itens' => $e['itens'], 'data' => Api::iso($e['criado_em']),
        ], $lista)]);
    }

    /**
     * POST /bordo/encomendas
     * { itens: [{ produto_id, quantidade }], metodo: "nfc", nfc_uid: "04A1B2C3D4E580" }
     * A cabine é "cashless" (como na Ryanair, easyJet, TUI, BA…): só se paga com cartão por aproximação (NFC).
     * Tudo numa transação: valida produtos e preços no servidor (nunca confia no preço enviado pela app),
     * e no NFC desconta o saldo do cartão com bloqueio da linha.
     */
    public static function encomendar(): void
    {
        $uid = Api::cliente();
        $v = self::exigirVoo($uid);
        $c = Api::corpo();
        $metodo = (string) ($c['metodo'] ?? '');
        $itens = is_array($c['itens'] ?? null) ? $c['itens'] : [];
        if ($metodo === 'dinheiro') {
            Api::erro(422, 'sem_dinheiro', 'A bordo não aceitamos dinheiro. Paga com cartão por aproximação.');
        }
        if ($metodo !== 'nfc' || !$itens || count($itens) > 30) {
            Api::erro(422, 'dados_invalidos', 'Carrinho ou método de pagamento inválido.');
        }
        $qtd = [];
        foreach ($itens as $i) {
            $pid = (int) ($i['produto_id'] ?? 0);
            $q = (int) ($i['quantidade'] ?? 0);
            if ($pid < 1 || $q < 1 || $q > 20) {
                Api::erro(422, 'dados_invalidos', 'Quantidades inválidas.');
            }
            $qtd[$pid] = ($qtd[$pid] ?? 0) + $q;
        }
        $uidNfc = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', (string) ($c['nfc_uid'] ?? '')));
        if (!preg_match('/^[0-9A-F]{8,20}$/', $uidNfc)) {
            Api::erro(422, 'nfc_invalido', 'Não foi possível ler o cartão. Aproxima-o novamente.');
        }

        $res = Database::transacao(function () use ($uid, $v, $qtd, $uidNfc) {
            $u = Database::one('SELECT u.pontos_acumulados, u.data_nascimento, n.desconto_bordo_percent
                                  FROM utilizadores u JOIN niveis n ON n.id = u.nivel_id WHERE u.id = ?', [$uid]);
            $marcadores = implode(',', array_fill(0, count($qtd), '?'));
            $produtos = Database::all(
                "SELECT p.id, p.nome, p.preco, p.stock, p.maiores_18, n.pontos_minimos AS nivel_pontos
                   FROM produtos_bordo p LEFT JOIN niveis n ON n.id = p.nivel_minimo_id
                  WHERE p.ativo = 1 AND p.id IN ($marcadores)
                  FOR UPDATE",
                array_keys($qtd)
            );
            if (count($produtos) !== count($qtd)) {
                throw new ErroNegocio('Um dos produtos já não está disponível.');
            }
            $menor = $u['data_nascimento'] && $u['data_nascimento'] > date('Y-m-d', strtotime('-18 years'));
            $subtotal = 0.0;
            foreach ($produtos as $p) {
                if ($p['nivel_pontos'] !== null && (int) $u['pontos_acumulados'] < (int) $p['nivel_pontos']) {
                    throw new ErroNegocio("{$p['nome']} é exclusivo de um nível superior.");
                }
                if ($p['maiores_18'] && $menor) {
                    throw new ErroNegocio("{$p['nome']} só pode ser vendido a maiores de 18 anos.");
                }
                // Stock (a linha do produto fica bloqueada com FOR UPDATE até ao fim da transação)
                if ((int) $p['stock'] < $qtd[(int) $p['id']]) {
                    throw new ErroNegocio((int) $p['stock'] === 0
                        ? "{$p['nome']} está esgotado."
                        : "Só restam {$p['stock']} unidades de {$p['nome']}.");
                }
                $subtotal += (float) $p['preco'] * $qtd[(int) $p['id']];
            }
            $subtotal = round($subtotal, 2);
            $desconto = round($subtotal * (float) $u['desconto_bordo_percent'] / 100, 2);
            $total = round($subtotal - $desconto, 2);

            $cartao = Database::one('SELECT id, saldo, ativo FROM cartoes_nfc WHERE uid = ? FOR UPDATE', [$uidNfc]);
            if (!$cartao) {
                throw new ErroNegocio("Cartão não reconhecido (UID $uidNfc). Pede à tripulação para o registar.");
            }
            if (!$cartao['ativo']) {
                throw new ErroNegocio('Este cartão está bloqueado.');
            }
            if ((float) $cartao['saldo'] < $total) {
                throw new ErroNegocio('Saldo insuficiente no cartão (' . number_format((float) $cartao['saldo'], 2, ',', ' ') . ' €).');
            }
            Database::query('UPDATE cartoes_nfc SET saldo = saldo - ? WHERE id = ?', [$total, $cartao['id']]);
            $cartaoId = (int) $cartao['id'];

            Database::query(
                'INSERT INTO encomendas_bordo (bilhete_id, voo_id, utilizador_id, subtotal, desconto, total, metodo_pagamento, cartao_nfc_id, estado, lugar_texto, pago_em)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
                [$v['bilhete_id'], $v['voo_id'], $uid, $subtotal, $desconto, $total, 'nfc', $cartaoId, 'paga', $v['lugar']]
            );
            $encId = Database::lastId();
            foreach ($produtos as $p) {
                $q = $qtd[(int) $p['id']];
                Database::query('INSERT INTO encomenda_bordo_itens (encomenda_id, produto_id, quantidade, preco_unitario) VALUES (?, ?, ?, ?)',
                    [$encId, $p['id'], $q, $p['preco']]);
                Database::query('UPDATE produtos_bordo SET stock = stock - ? WHERE id = ?', [$q, $p['id']]);
                Database::query("INSERT INTO movimentos_stock (produto_id, quantidade, motivo, encomenda_id, stock_final) VALUES (?, ?, 'venda', ?, ?)",
                    [$p['id'], -$q, $encId, (int) $p['stock'] - $q]);
            }
            $saldo = (float) Database::value('SELECT saldo FROM cartoes_nfc WHERE id = ?', [$cartaoId]);
            return ['id' => $encId, 'subtotal' => $subtotal, 'desconto' => $desconto, 'total' => $total,
                    'estado' => 'paga', 'saldo_cartao' => $saldo];
        });

        $res['mensagem'] = 'Pagamento aprovado. A tripulação vai levar a tua encomenda ao lugar ' . ($v['lugar'] ?? '') . '.';
        Api::json(['encomenda' => $res], 201);
    }
}
