<?php
/** /eu, /mapa, /pontos — dados da conta do cliente. */
class ContaApi
{
    /** Perfil com nível e regalias (também devolvido no login). */
    public static function perfil(int $uid): array
    {
        $u = Database::one(
            'SELECT u.id, u.nome, u.apelido, u.email, u.telefone, u.pontos_saldo, u.pontos_acumulados,
                    n.id AS nivel_id, n.nome AS nivel, n.cor_hex AS nivel_cor, n.regalias, n.desconto_percent, n.desconto_bordo_percent,
                    n.multiplicador_pontos, n.bagagem_extra_kg,
                    (SELECT nome FROM niveis WHERE pontos_minimos > u.pontos_acumulados ORDER BY pontos_minimos LIMIT 1) AS proximo_nivel,
                    (SELECT pontos_minimos FROM niveis WHERE pontos_minimos > u.pontos_acumulados ORDER BY pontos_minimos LIMIT 1) AS proximo_nivel_pontos
               FROM utilizadores u JOIN niveis n ON n.id = u.nivel_id WHERE u.id = ?',
            [$uid]
        );
        return Api::num($u, ['id', 'pontos_saldo', 'pontos_acumulados', 'nivel_id', 'bagagem_extra_kg', 'proximo_nivel_pontos'],
            ['desconto_percent', 'desconto_bordo_percent', 'multiplicador_pontos']);
    }

    /** GET /eu */
    public static function eu(): void
    {
        Api::json(['utilizador' => self::perfil(Api::cliente())]);
    }

    /** GET /mapa — países visitados, voos (com coordenadas) e estatísticas, para o mapa da app. */
    public static function mapa(): void
    {
        $d = ContaController::dadosMapa(Api::cliente());
        $voo = fn($v) => [
            'bilhete_id' => (int) $v['bilhete_id'], 'numero' => $v['numero_voo'], 'partida' => Api::iso($v['partida']),
            'origem' => ['iata' => $v['origem_iata'], 'cidade' => $v['origem_cidade'], 'pais' => $v['origem_pais'],
                         'lat' => (float) $v['origem_lat'], 'lon' => (float) $v['origem_lon']],
            'destino' => ['iata' => $v['destino_iata'], 'cidade' => $v['destino_cidade'], 'pais' => $v['destino_pais'],
                          'lat' => (float) $v['destino_lat'], 'lon' => (float) $v['destino_lon']],
        ];
        Api::json([
            'paises'     => $d['paises'],
            'realizados' => array_map($voo, $d['realizados']),
            'proximos'   => array_map($voo, $d['proximos']),
            'estatisticas' => array_map('intval', $d['stats']),
        ]);
    }

    /** GET /pontos — saldo, histórico e recompensas (com indicação se pode trocar). */
    public static function pontos(): void
    {
        $uid = Api::cliente();
        $u = self::perfil($uid);
        $movimentos = Database::all(
            'SELECT tipo, pontos, descricao, criado_em FROM pontos_movimentos WHERE utilizador_id = ? ORDER BY criado_em DESC, id DESC LIMIT 50', [$uid]);
        $recompensas = Database::all(
            'SELECT r.id, r.nome, r.descricao, r.tipo, r.valor, r.custo_pontos, r.stock, n.nome AS nivel_minimo, n.pontos_minimos AS nivel_pontos
               FROM recompensas r LEFT JOIN niveis n ON n.id = r.nivel_minimo_id WHERE r.ativo = 1 ORDER BY r.custo_pontos');
        $codigos = Database::all(
            "SELECT s.codigo, s.estado, s.criado_em, s.expira_em, r.nome, r.tipo
               FROM resgates s JOIN recompensas r ON r.id = s.recompensa_id WHERE s.utilizador_id = ? ORDER BY s.criado_em DESC", [$uid]);
        Api::json([
            'codigos' => array_map(fn($k) => ['codigo' => $k['codigo'], 'nome' => $k['nome'], 'tipo' => $k['tipo'], 'estado' => $k['estado'],
                'usar_na_compra' => in_array($k['tipo'], ['desconto_valor', 'desconto_percent', 'voo'], true), 'data' => Api::iso($k['criado_em'])], $codigos),
            'saldo' => $u['pontos_saldo'], 'acumulados' => $u['pontos_acumulados'], 'nivel' => $u['nivel'],
            'movimentos' => array_map(fn($m) => ['tipo' => $m['tipo'], 'pontos' => (int) $m['pontos'], 'descricao' => $m['descricao'], 'data' => Api::iso($m['criado_em'])], $movimentos),
            'recompensas' => array_map(function ($r) use ($u) {
                $bloqueada = $r['nivel_pontos'] !== null && $u['pontos_acumulados'] < (int) $r['nivel_pontos'];
                $esgotada = $r['stock'] !== null && (int) $r['stock'] <= 0;
                return [
                    'id' => (int) $r['id'], 'nome' => $r['nome'], 'descricao' => $r['descricao'], 'tipo' => $r['tipo'],
                    'custo_pontos' => (int) $r['custo_pontos'], 'nivel_minimo' => $r['nivel_minimo'],
                    'pode_trocar' => !$bloqueada && !$esgotada && $u['pontos_saldo'] >= (int) $r['custo_pontos'],
                    'motivo' => $bloqueada ? 'nivel' : ($esgotada ? 'esgotada' : ($u['pontos_saldo'] < (int) $r['custo_pontos'] ? 'pontos' : null)),
                ];
            }, $recompensas),
        ]);
    }

    /** POST /pontos/trocar { recompensa_id } */
    public static function trocar(): void
    {
        $uid = Api::cliente();
        $id = (int) (Api::corpo()['recompensa_id'] ?? 0);
        $codigo = ContaController::trocarPontos($uid, $id);   // ErroNegocio -> 409 com a mensagem
        Api::json(['codigo' => $codigo, 'utilizador' => self::perfil($uid)], 201);
    }
}
