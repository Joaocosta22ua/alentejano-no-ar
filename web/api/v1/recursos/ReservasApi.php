<?php
/** /reservas e /bilhetes — compra e consulta (cliente autenticado). */
class ReservasApi
{
    private static function bilhete(array $b): array
    {
        return [
            'id' => (int) $b['id'], 'nome' => $b['nome'], 'apelido' => $b['apelido'], 'titular' => (bool) $b['titular'],
            'tipo_passageiro' => $b['tipo_passageiro'], 'lugar' => $b['lugar'], 'classe' => $b['classe_nome'],
            'classe_codigo' => $b['classe_codigo'], 'estado' => $b['estado'], 'codigo_embarque' => $b['codigo_embarque'],
            'qr' => 'ANA:' . $b['codigo_embarque'],
            'voo' => [
                'numero' => $b['numero_voo'], 'partida' => Api::iso($b['partida']), 'chegada' => Api::iso($b['chegada']),
                'embarque' => Api::iso(date('Y-m-d H:i:s', strtotime($b['partida'] . ' -40 minutes'))),
                'estado' => $b['estado_voo'], 'porta' => $b['porta'],
                'origem' => ['iata' => $b['origem_iata'], 'cidade' => $b['origem_cidade'], 'fuso' => $b['origem_fuso']],
                'destino' => ['iata' => $b['destino_iata'], 'cidade' => $b['destino_cidade'], 'fuso' => $b['destino_fuso']],
            ],
        ];
    }

    private static function reserva(array $r): array
    {
        return [
            'id' => (int) $r['id'], 'codigo' => $r['codigo'], 'estado' => $r['estado'],
            'subtotal' => (float) $r['subtotal'], 'desconto_nivel' => (float) $r['desconto_nivel'],
            'desconto_codigo' => (float) ($r['desconto_recompensa'] ?? 0), 'codigo_desconto' => $r['codigo_desconto'] ?? null, 'total' => (float) $r['total'],
            'pontos_ganhos' => (int) $r['pontos_ganhos'], 'criada_em' => Api::iso($r['criado_em']),
            'bilhetes' => array_map([self::class, 'bilhete'], $r['bilhetes']),
        ];
    }

    /** GET /reservas */
    public static function lista(): void
    {
        $uid = Api::cliente();
        $ids = Database::all(
            'SELECT r.id FROM reservas r JOIN bilhetes b ON b.reserva_id = r.id JOIN voos v ON v.id = b.voo_id
              WHERE r.utilizador_id = ? GROUP BY r.id ORDER BY MIN(v.partida) DESC LIMIT 50',
            [$uid]
        );
        Api::json(['reservas' => array_map(fn($x) => self::reserva(ReservaService::detalhe((int) $x['id'])), $ids)]);
    }

    /** GET /reservas/{id} */
    public static function detalhe(int $id): void
    {
        $uid = Api::cliente();
        $r = ReservaService::detalhe($id);
        if (!$r || (int) $r['utilizador_id'] !== $uid) {
            Api::erro(404, 'nao_encontrado', 'Reserva não encontrada.');
        }
        Api::json(['reserva' => self::reserva($r)]);
    }

    /**
     * POST /reservas
     * { voo_id, classe: "ECO"|"EXE"|"PRI", metodo: "cartao_simulado"|"mbway_simulado",
     *   passageiros: [{ nome, apelido, data_nascimento, documento_tipo?, documento_numero?, lugar_id?, titular? }],
     *   contacto?: { nome, email, telefone? } }
     */
    public static function criar(): void
    {
        $uid = Api::cliente();
        $c = Api::corpo();
        $classe = strtoupper((string) ($c['classe'] ?? 'ECO'));
        $vooId = (int) ($c['voo_id'] ?? 0);
        $pax = is_array($c['passageiros'] ?? null) ? $c['passageiros'] : [];
        if (!isset(ReservaService::CLASSES[$classe]) || $vooId < 1 || count($pax) < 1 || count($pax) > 9) {
            Api::erro(422, 'dados_invalidos', 'Voo, classe ou passageiros inválidos.');
        }
        [$limpos, $erros] = ReservaService::validarPassageiros($pax, count($pax));
        if ($erros) {
            Api::erro(422, 'dados_invalidos', $erros['geral'] ?? 'Há dados de passageiros inválidos.', $erros);
        }
        $u = Database::one('SELECT nome, apelido, email, telefone FROM utilizadores WHERE id = ?', [$uid]);
        $contacto = [
            'nome' => trim((string) ($c['contacto']['nome'] ?? $u['nome'] . ' ' . $u['apelido'])),
            'email' => mb_strtolower(trim((string) ($c['contacto']['email'] ?? $u['email']))),
            'telefone' => trim((string) ($c['contacto']['telefone'] ?? ($u['telefone'] ?? ''))),
        ];
        Api::validar((new Validador($contacto))->obrigatorio('nome', 'email')->email('email')->max('nome', 120));

        $res = ReservaService::criar($vooId, ReservaService::CLASSES[$classe], $limpos, $contacto,
            (string) ($c['metodo'] ?? 'cartao_simulado'), $uid, 'mobile', isset($c['codigo_desconto']) ? (string) $c['codigo_desconto'] : null);
        Api::json(['reserva' => self::reserva(ReservaService::detalhe($res['id']))], 201);
    }

    /** POST /reservas/codigo { voo_id, classe, passageiros (n.º), codigo } — pré-visualiza um código de desconto */
    public static function codigo(): void
    {
        $uid = Api::cliente();
        $c = Api::corpo();
        $classeId = ReservaService::CLASSES[strtoupper((string) ($c['classe'] ?? 'ECO'))] ?? 1;
        $n = max(1, min(9, (int) ($c['passageiros'] ?? 1)));
        $voo = ReservaService::vooParaVenda((int) ($c['voo_id'] ?? 0), $classeId);
        if (!$voo) {
            Api::erro(404, 'voo_indisponivel', 'Voo não disponível.');
        }
        $calc = ReservaService::calcular($voo, $n, ReservaService::nivel($uid));
        $v = ReservaService::avaliarCodigo($uid, (string) ($c['codigo'] ?? ''), $voo, $n, $calc['total']);   // ErroNegocio -> 409
        Api::json(['descricao' => $v['descricao'], 'desconto' => $v['desconto'], 'total_antes' => $calc['total'],
                   'total' => round($calc['total'] - $v['desconto'], 2)]);
    }

    /** GET /bilhetes — bilhetes do cliente para voos que ainda não aterraram (cartões de embarque). */
    public static function bilhetes(): void
    {
        $uid = Api::cliente();
        $ids = Database::all(
            "SELECT DISTINCT r.id FROM reservas r JOIN bilhetes b ON b.reserva_id = r.id JOIN voos v ON v.id = b.voo_id
              WHERE r.utilizador_id = ? AND r.estado = 'confirmada' AND b.estado <> 'cancelado'
                AND v.chegada > UTC_TIMESTAMP() - INTERVAL 2 HOUR AND v.estado NOT IN ('cancelado')",
            [$uid]
        );
        $bilhetes = [];
        foreach ($ids as $x) {
            $r = ReservaService::detalhe((int) $x['id']);
            foreach ($r['bilhetes'] as $b) {
                if ($b['estado'] !== 'cancelado') {
                    $bilhetes[] = self::bilhete($b) + ['reserva' => $r['codigo']];
                }
            }
        }
        usort($bilhetes, fn($a, $b) => strcmp($a['voo']['partida'], $b['voo']['partida']));
        Api::json(['bilhetes' => $bilhetes]);
    }
}
