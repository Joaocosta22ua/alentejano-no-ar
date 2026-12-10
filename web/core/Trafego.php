<?php
/**
 * "O céu agora": aviões reais no ar (OpenSky Network) + voos da Alentejano no Ar a decorrer.
 *
 * - O servidor é o único a falar com a OpenSky; o resultado fica em cache num ficheiro
 *   (todos os visitantes partilham o mesmo pedido, poupando os créditos diários).
 * - Se a OpenSky falhar ou o limite acabar, devolvemos os últimos dados guardados.
 * - OAuth2 "client credentials" opcional (conta gratuita) para atualizar mais vezes.
 * Fonte dos dados: The OpenSky Network, https://opensky-network.org (uso académico, não comercial).
 */
class Trafego
{
    private const URL_ESTADOS = 'https://opensky-network.org/api/states/all';
    private const URL_TOKEN = 'https://auth.opensky-network.org/auth/realms/opensky-network/protocol/openid-connect/token';

    private static function pasta(): string
    {
        // No servidor da escola a pasta temporária pode não ter escrita: config 'trafego' => ['pasta_cache' => ...]
        $p = (self::cfg()['pasta_cache'] ?? '') ?: sys_get_temp_dir() . '/alentejano_no_ar';
        if (!is_dir($p)) {
            @mkdir($p, 0700, true);
        }
        return $p;
    }

    private static function cfg(): array
    {
        return config('trafego');
    }

    private static function autenticado(): bool
    {
        return self::cfg()['client_id'] !== '' && self::cfg()['client_secret'] !== '';
    }

    /** Token OAuth2 (válido ~30 min), guardado em cache. */
    private static function token(): ?string
    {
        if (!self::autenticado()) {
            return null;
        }
        $f = self::pasta() . '/opensky_token.json';
        $t = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        if ($t && ($t['expira'] ?? 0) > time() + 60) {
            return $t['token'];
        }
        $r = Captcha::post(self::URL_TOKEN, [
            'grant_type' => 'client_credentials', 'client_id' => self::cfg()['client_id'], 'client_secret' => self::cfg()['client_secret'],
        ]);
        if (empty($r['access_token'])) {
            return null;
        }
        @file_put_contents($f, json_encode(['token' => $r['access_token'], 'expira' => time() + (int) ($r['expires_in'] ?? 1800)]), LOCK_EX);
        return $r['access_token'];
    }

    /** Pede os estados à OpenSky e reduz cada avião a [lon, lat, rumo, vel m/s, alt m, indicativo, país]. */
    private static function pedirOpenSky(): ?array
    {
        $ch = curl_init(self::URL_ESTADOS);
        $cab = ['Accept: application/json'];
        if ($tk = self::token()) {
            $cab[] = 'Authorization: Bearer ' . $tk;
        }
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $cab, CURLOPT_ENCODING => '']);
        $raw = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($http !== 200 || !is_string($raw)) {
            return null;
        }
        $d = json_decode($raw, true);
        if (!is_array($d) || !isset($d['states']) || !is_array($d['states'])) {
            return null;
        }
        $avioes = [];
        foreach ($d['states'] as $s) {
            // índices: 1 indicativo, 2 país, 5 lon, 6 lat, 7 alt. baro, 8 no chão, 9 velocidade, 10 rumo, 13 alt. geo
            if (!is_array($s) || ($s[8] ?? true) || $s[5] === null || $s[6] === null) {
                continue;
            }
            $alt = $s[7] ?? $s[13];
            if ($alt !== null && $alt < 300) {
                continue;   // a aterrar/descolar: menos ruído no mapa
            }
            $avioes[] = [
                round((float) $s[5], 3), round((float) $s[6], 3), (int) round((float) ($s[10] ?? 0)),
                (int) round((float) ($s[9] ?? 0)), (int) round((float) ($alt ?? 0)),
                trim((string) ($s[1] ?? '')), (string) ($s[2] ?? ''),
            ];
        }
        return ['hora' => (int) ($d['time'] ?? time()), 'avioes' => $avioes];
    }

    /** Aviões reais (do cache, ou acabados de pedir). */
    public static function reais(): array
    {
        $f = self::pasta() . '/opensky_estados.json';
        $ttl = self::autenticado() ? self::cfg()['ttl_autenticado'] : self::cfg()['ttl_anonimo'];
        $cache = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;

        if (!$cache || ($cache['obtido'] ?? 0) + $ttl < time()) {
            // Evita que dois visitantes ao mesmo tempo façam dois pedidos à OpenSky
            $lock = @fopen(self::pasta() . '/opensky.lock', 'c');
            if (!$lock) {
                // Sem escrita na pasta de cache: pede na mesma, só não guarda
                return (self::pedirOpenSky() ?: $cache) ?: ['hora' => null, 'avioes' => [], 'obtido' => null];
            }
            if (flock($lock, LOCK_EX | LOCK_NB)) {
                $novo = self::pedirOpenSky();
                if ($novo) {
                    $cache = $novo + ['obtido' => time()];
                    @file_put_contents($f, json_encode($cache), LOCK_EX);
                } elseif ($cache) {
                    $cache['obtido'] = time() - $ttl + 120;   // falhou: tenta de novo daqui a 2 min, mantém os dados antigos
                    @file_put_contents($f, json_encode($cache), LOCK_EX);
                }
                flock($lock, LOCK_UN);
            }
            if ($lock) {
                fclose($lock);
            }
        }
        return $cache ?: ['hora' => null, 'avioes' => [], 'obtido' => null];
    }

    /** Voos da Alentejano no Ar a decorrer agora, com a posição calculada ao longo do arco de círculo máximo. */
    public static function nossos(): array
    {
        $voos = Database::all(
            "SELECT v.numero_voo, v.partida, v.chegada, v.estado, ao.codigo_iata AS o, ad.codigo_iata AS d,
                    ao.latitude AS la1, ao.longitude AS lo1, ad.latitude AS la2, ad.longitude AS lo2, a.nome AS aviao
               FROM voos v
               JOIN aeroportos ao ON ao.id = v.origem_id JOIN aeroportos ad ON ad.id = v.destino_id JOIN avioes a ON a.id = v.aviao_id
              WHERE v.estado = 'em_voo'
                 OR (UTC_TIMESTAMP() BETWEEN v.partida AND v.chegada AND v.estado NOT IN ('cancelado','aterrado'))
              LIMIT 60"
        );
        $agora = time();
        $res = [];
        foreach ($voos as $v) {
            $ini = strtotime($v['partida'] . ' UTC');
            $fim = strtotime($v['chegada'] . ' UTC');
            // voo forçado em_voo fora do horário (demonstração): mostra-o a meio do caminho
            $t = ($agora >= $ini && $agora <= $fim) ? ($agora - $ini) / max(1, $fim - $ini) : 0.5;
            [$lat, $lon, $rumo] = self::intermedio((float) $v['la1'], (float) $v['lo1'], (float) $v['la2'], (float) $v['lo2'], $t);
            $res[] = [
                'voo' => $v['numero_voo'], 'de' => $v['o'], 'para' => $v['d'], 'aviao' => $v['aviao'],
                'lon' => round($lon, 3), 'lat' => round($lat, 3), 'rumo' => (int) round($rumo),
                'progresso' => round($t, 3), 'origem' => [(float) $v['lo1'], (float) $v['la1']], 'destino' => [(float) $v['lo2'], (float) $v['la2']],
            ];
        }
        return $res;
    }

    /** Ponto intermédio do círculo máximo (fração t) e rumo nesse ponto. */
    private static function intermedio(float $la1, float $lo1, float $la2, float $lo2, float $t): array
    {
        [$p1, $l1, $p2, $l2] = array_map('deg2rad', [$la1, $lo1, $la2, $lo2]);
        $d = 2 * asin(sqrt(sin(($p2 - $p1) / 2) ** 2 + cos($p1) * cos($p2) * sin(($l2 - $l1) / 2) ** 2));
        if ($d < 1e-9) {
            return [$la1, $lo1, 0];
        }
        $a = sin((1 - $t) * $d) / sin($d);
        $b = sin($t * $d) / sin($d);
        $x = $a * cos($p1) * cos($l1) + $b * cos($p2) * cos($l2);
        $y = $a * cos($p1) * sin($l1) + $b * cos($p2) * sin($l2);
        $z = $a * sin($p1) + $b * sin($p2);
        $lat = atan2($z, sqrt($x * $x + $y * $y));
        $lon = atan2($y, $x);
        $rumo = atan2(sin($l2 - $lon) * cos($p2), cos($lat) * sin($p2) - sin($lat) * cos($p2) * cos($l2 - $lon));
        return [rad2deg($lat), rad2deg($lon), fmod(rad2deg($rumo) + 360, 360)];
    }

    /**
     * Resposta completa. $max limita o número de aviões (a app pede menos);
     * $caixa = [lomin, lamin, lomax, lamax] filtra por região.
     */
    public static function dados(int $max = 12000, ?array $caixa = null): array
    {
        $r = self::reais();
        $avioes = $r['avioes'];
        if ($caixa) {
            [$lomin, $lamin, $lomax, $lamax] = $caixa;
            $avioes = array_values(array_filter($avioes, fn($a) => $a[0] >= $lomin && $a[0] <= $lomax && $a[1] >= $lamin && $a[1] <= $lamax));
        }
        $total = count($avioes);
        if ($total > $max) {      // amostra uniforme para não sobrecarregar o telemóvel
            $passo = $total / $max;
            $amostra = [];
            for ($i = 0; $i < $max; $i++) {
                $amostra[] = $avioes[(int) floor($i * $passo)];
            }
            $avioes = $amostra;
        }
        return [
            'fonte'   => 'The OpenSky Network (opensky-network.org)',
            'hora'    => $r['hora'] ? gmdate('Y-m-d\TH:i:s\Z', $r['hora']) : null,
            'total'   => $total,
            'campos'  => ['lon', 'lat', 'rumo', 'velocidade_ms', 'altitude_m', 'indicativo', 'pais'],
            'avioes'  => $avioes,
            'nossos'  => self::nossos(),
        ];
    }
}
