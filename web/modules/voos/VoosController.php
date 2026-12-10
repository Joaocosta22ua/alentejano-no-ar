<?php
/** Módulo VOOS: pesquisa pública de voos. */
require_once __DIR__ . '/../home/HomeController.php';

class VoosController extends Controller
{
    public function pesquisar(): void
    {
        $aeroportos = HomeController::aeroportos();
        $p = [
            'origem'      => strtoupper(trim($_GET['origem'] ?? '')),
            'destino'     => strtoupper(trim($_GET['destino'] ?? '')),
            'data'        => trim($_GET['data'] ?? ''),
            'passageiros' => trim($_GET['passageiros'] ?? '1'),
            'classe'      => strtoupper(trim($_GET['classe'] ?? 'ECO')),
        ];

        // Sem pesquisa feita: mostra só o formulário
        if ($p['destino'] === '') {
            $p['data'] = $p['data'] ?: date('Y-m-d', strtotime('+7 days'));
            $this->render('pesquisar', ['aeroportos' => $aeroportos, 'p' => $p, 'voos' => null, 'erros' => [], 'dias' => []], 'Procurar voos');
            return;
        }

        $v = (new Validador($p))
            ->obrigatorio('origem', 'destino', 'data')
            ->regex('origem', '/^[A-Z]{3}$/', 'Aeroporto inválido.')
            ->regex('destino', '/^[A-Z]{3}$/', 'Aeroporto inválido.')
            ->data('data')
            ->inteiro('passageiros', 1, 9)
            ->emLista('classe', ['ECO', 'EXE', 'PRI']);
        if ($p['origem'] === $p['destino']) {
            $v->regex('destino', '/^$/', 'A origem e o destino têm de ser diferentes.');
        }
        if ($v->falhou()) {
            $this->render('pesquisar', ['aeroportos' => $aeroportos, 'p' => $p, 'voos' => [], 'erros' => $v->erros(), 'dias' => []], 'Procurar voos');
            return;
        }

        $origem = Database::one('SELECT id, cidade, fuso_horario FROM aeroportos WHERE codigo_iata = ? AND ativo = 1', [$p['origem']]);
        $destino = Database::one('SELECT id, cidade FROM aeroportos WHERE codigo_iata = ? AND ativo = 1', [$p['destino']]);
        if (!$origem || !$destino) {
            erro_http(404);
        }
        $classeId = ['ECO' => 1, 'EXE' => 2, 'PRI' => 3][$p['classe']];
        // Cookie de preferências: lembrar a última rota (só com consentimento)
        cookie_preferencia('ana_ultima_pesquisa', json_encode(['origem' => $p['origem'], 'destino' => $p['destino'], 'classe' => $p['classe']]), 90);
        $pax = (int) $p['passageiros'];

        // O dia escolhido é no fuso da origem -> converter para intervalo UTC
        [$ini, $fim] = self::intervaloUtc($p['data'], $origem['fuso_horario']);
        $voos = self::procurar($origem['id'], $destino['id'], $classeId, $ini, $fim);
        foreach ($voos as &$voo) {
            $voo['esgotado'] = $voo['livres'] < $pax;
        }
        unset($voo);

        // Faixa de dias à volta (−3 a +3) com o preço mais baixo de cada dia
        $dias = [];
        for ($i = -3; $i <= 3; $i++) {
            $dia = date('Y-m-d', strtotime($p['data'] . " $i day"));
            if ($dia < date('Y-m-d')) {
                continue;
            }
            [$di, $df] = self::intervaloUtc($dia, $origem['fuso_horario']);
            $dias[$dia] = Database::value(
                'SELECT MIN(t.preco) FROM voos v JOIN tarifas_voo t ON t.voo_id = v.id AND t.classe_id = ?
                  WHERE v.origem_id = ? AND v.destino_id = ? AND v.partida BETWEEN ? AND ? AND v.estado IN (\'agendado\',\'atrasado\')',
                [$classeId, $origem['id'], $destino['id'], $di, $df]
            );
        }

        $this->render('pesquisar', compact('aeroportos', 'p', 'voos', 'dias', 'origem', 'destino') + ['erros' => []],
            "{$origem['cidade']} → {$destino['cidade']}");
    }

    /** Voos de uma rota num intervalo UTC, com preço e lugares livres na classe pedida. */
    public static function procurar(int $origemId, int $destinoId, int $classeId, string $iniUtc, string $fimUtc): array
    {
        return Database::all(
            "SELECT v.id, v.numero_voo, v.partida, v.chegada, v.estado, v.distancia_km,
                    ao.codigo_iata AS origem_iata, ao.cidade AS origem_cidade, ao.fuso_horario AS origem_fuso,
                    ad.codigo_iata AS destino_iata, ad.cidade AS destino_cidade, ad.fuso_horario AS destino_fuso,
                    a.modelo, a.nome AS aviao_nome, t.preco,
                    (SELECT COUNT(*) FROM lugares l WHERE l.aviao_id = v.aviao_id AND l.classe_id = t.classe_id)
                  - (SELECT COUNT(*) FROM bilhetes b WHERE b.voo_id = v.id AND b.classe_id = t.classe_id AND b.estado <> 'cancelado') AS livres
               FROM voos v
               JOIN aeroportos ao ON ao.id = v.origem_id
               JOIN aeroportos ad ON ad.id = v.destino_id
               JOIN avioes a      ON a.id  = v.aviao_id
               JOIN tarifas_voo t ON t.voo_id = v.id AND t.classe_id = ?
              WHERE v.origem_id = ? AND v.destino_id = ?
                AND v.partida BETWEEN ? AND ?
                AND v.partida > UTC_TIMESTAMP() + INTERVAL 1 HOUR
                AND v.estado IN ('agendado','atrasado')
              ORDER BY v.partida",
            [$classeId, $origemId, $destinoId, $iniUtc, $fimUtc]
        );
    }

    /** Converte um dia (Y-m-d) num fuso horário para [início, fim] em UTC. */
    public static function intervaloUtc(string $dia, string $fuso): array
    {
        $tz = new DateTimeZone($fuso);
        $utc = new DateTimeZone('UTC');
        $ini = (new DateTime("$dia 00:00:00", $tz))->setTimezone($utc)->format('Y-m-d H:i:s');
        $fim = (new DateTime("$dia 23:59:59", $tz))->setTimezone($utc)->format('Y-m-d H:i:s');
        return [$ini, $fim];
    }
}
