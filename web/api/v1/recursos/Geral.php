<?php
/** Recursos públicos simples. */
class Geral
{
    /** GET /estado — verifica se a API e a BD respondem. */
    public static function estado(): void
    {
        Api::json(['ok' => true, 'api' => 'v1', 'hora_utc' => Api::iso(Database::value('SELECT UTC_TIMESTAMP()'))]);
    }

    /** GET /aeroportos */
    public static function aeroportos(): void
    {
        $lista = Database::all(
            'SELECT a.codigo_iata, a.cidade, a.nome, p.nome AS pais, p.codigo_iso2 AS pais_iso2, a.latitude, a.longitude, a.fuso_horario
               FROM aeroportos a JOIN paises p ON p.id = a.pais_id WHERE a.ativo = 1 ORDER BY a.cidade'
        );
        Api::json(['aeroportos' => array_map(fn($a) => Api::num($a, [], ['latitude', 'longitude']), $lista)]);
    }

    /**
     * GET /trafego?max=600&caixa=-35,20,40,65 — aviões reais no ar (OpenSky) + voos da companhia a decorrer.
     * max: limite de aviões (a app usa ~600); caixa: lomin,lamin,lomax,lamax.
     */
    public static function trafego(): void
    {
        $max = max(50, min(12000, (int) ($_GET['max'] ?? 1000)));
        $caixa = null;
        if (isset($_GET['caixa']) && preg_match('/^-?\d+(\.\d+)?(,-?\d+(\.\d+)?){3}$/', (string) $_GET['caixa'])) {
            $caixa = array_map('floatval', explode(',', (string) $_GET['caixa']));
        }
        header('Cache-Control: public, max-age=30');
        Api::json(Trafego::dados($max, $caixa));
    }
}
