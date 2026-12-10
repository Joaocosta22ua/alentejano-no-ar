<?php
/** /voos — pesquisa, detalhe e mapa de lugares. */
require_once dirname(__DIR__, 3) . '/modules/voos/VoosController.php';

class VoosApi
{
    private static function formatar(array $v): array
    {
        $v = Api::num($v, ['id', 'livres', 'distancia_km'], ['preco']);
        $v['partida'] = Api::iso($v['partida']);
        $v['chegada'] = Api::iso($v['chegada']);
        return $v;
    }

    /** GET /voos?origem=LIS&destino=FNC&data=2026-12-10&passageiros=1&classe=ECO */
    public static function pesquisar(): void
    {
        $p = [
            'origem' => strtoupper((string) ($_GET['origem'] ?? '')), 'destino' => strtoupper((string) ($_GET['destino'] ?? '')),
            'data' => (string) ($_GET['data'] ?? ''), 'passageiros' => (string) ($_GET['passageiros'] ?? '1'),
            'classe' => strtoupper((string) ($_GET['classe'] ?? 'ECO')),
        ];
        Api::validar((new Validador($p))->obrigatorio('origem', 'destino', 'data')
            ->regex('origem', '/^[A-Z]{3}$/', 'Aeroporto inválido.')->regex('destino', '/^[A-Z]{3}$/', 'Aeroporto inválido.')
            ->data('data')->inteiro('passageiros', 1, 9)->emLista('classe', ['ECO', 'EXE', 'PRI']));

        $o = Database::one('SELECT id, fuso_horario FROM aeroportos WHERE codigo_iata = ?', [$p['origem']]);
        $d = Database::one('SELECT id FROM aeroportos WHERE codigo_iata = ?', [$p['destino']]);
        if (!$o || !$d) {
            Api::erro(404, 'aeroporto_desconhecido', 'Aeroporto desconhecido.');
        }
        [$ini, $fim] = VoosController::intervaloUtc($p['data'], $o['fuso_horario']);
        $voos = VoosController::procurar((int) $o['id'], (int) $d['id'], ReservaService::CLASSES[$p['classe']], $ini, $fim);
        $voos = array_map(function ($v) use ($p) {
            $v = self::formatar($v);
            $v['disponivel'] = $v['livres'] >= (int) $p['passageiros'];
            return $v;
        }, $voos);
        Api::json(['voos' => $voos]);
    }

    /** GET /voos/{id}?classe=ECO */
    public static function detalhe(int $id): void
    {
        $classe = ReservaService::CLASSES[strtoupper((string) ($_GET['classe'] ?? 'ECO'))] ?? 1;
        $v = ReservaService::vooParaVenda($id, $classe);
        if (!$v) {
            Api::erro(404, 'voo_indisponivel', 'Voo não disponível para venda.');
        }
        unset($v['aviao_id']);
        Api::json(['voo' => self::formatar(Api::num($v, ['classe_id', 'bagagem_incluida_kg'], ['multiplicador_pontos']))]);
    }

    /** GET /voos/{id}/lugares */
    public static function lugares(int $id): void
    {
        $lugares = array_map(fn($l) => [
            'id' => (int) $l['id'], 'fila' => (int) $l['fila'], 'letra' => $l['letra'], 'classe_id' => (int) $l['classe_id'],
            'tipo' => $l['tipo'], 'saida_emergencia' => (bool) $l['saida_emergencia'], 'ocupado' => (bool) $l['ocupado'],
        ], ReservaService::mapaLugares($id));
        if (!$lugares) {
            Api::erro(404, 'nao_encontrado', 'Voo não encontrado.');
        }
        Api::json(['lugares' => $lugares]);
    }
}
