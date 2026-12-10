<?php
/**
 * JSON Web Tokens (HS256) sem bibliotecas externas.
 * Token de acesso curto (15 min) + refresh token longo, opaco e guardado só como hash na BD.
 */
class Jwt
{
    private static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    private static function deb64(string $s): string|false
    {
        return base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    }

    private static function segredo(): string
    {
        return config('api')['jwt_segredo'];
    }

    /** Cria um token de acesso para o utilizador. */
    public static function emitir(array $u): string
    {
        $cfg = config('api');
        $agora = time();
        $cabecalho = ['alg' => 'HS256', 'typ' => 'JWT'];
        $dados = [
            'iss'  => $cfg['jwt_emissor'],
            'sub'  => (int) $u['id'],
            'role' => $u['role'],
            'iat'  => $agora,
            'exp'  => $agora + $cfg['access_ttl_min'] * 60,
            'jti'  => bin2hex(random_bytes(8)),
        ];
        $parte = self::b64(json_encode($cabecalho)) . '.' . self::b64(json_encode($dados));
        return $parte . '.' . self::b64(hash_hmac('sha256', $parte, self::segredo(), true));
    }

    /** Valida assinatura, emissor e validade. Devolve o payload ou null. */
    public static function validar(string $token): ?array
    {
        $partes = explode('.', $token);
        if (count($partes) !== 3) {
            return null;
        }
        [$c, $d, $a] = $partes;
        $cab = json_decode((string) self::deb64($c), true);
        if (($cab['alg'] ?? '') !== 'HS256') {      // recusa "alg: none" e outros algoritmos
            return null;
        }
        $esperada = self::b64(hash_hmac('sha256', "$c.$d", self::segredo(), true));
        if (!hash_equals($esperada, $a)) {
            return null;
        }
        $dados = json_decode((string) self::deb64($d), true);
        if (!is_array($dados) || ($dados['iss'] ?? '') !== config('api')['jwt_emissor'] || ($dados['exp'] ?? 0) < time()) {
            return null;
        }
        return $dados;
    }

    /** Gera um refresh token novo, guarda o hash e devolve o token em claro (só existe no telemóvel). */
    public static function novoRefresh(int $utilizadorId, ?string $dispositivo): array
    {
        $token = bin2hex(random_bytes(32));
        $dias = config('api')['refresh_ttl_dias'];
        Database::query(
            'INSERT INTO refresh_tokens (utilizador_id, token_hash, dispositivo, ip, expira_em)
             VALUES (?, ?, ?, ?, UTC_TIMESTAMP() + INTERVAL ? DAY)',
            [$utilizadorId, hash('sha256', $token), $dispositivo ? mb_substr($dispositivo, 0, 120) : null, ip_cliente(), $dias]
        );
        return ['token' => $token, 'id' => Database::lastId()];
    }

    /**
     * Troca um refresh token por um par novo (rotação).
     * Se alguém reutilizar um token já trocado, assume-se roubo e revogam-se todas as sessões desse utilizador.
     */
    public static function rodarRefresh(string $token, ?string $dispositivo): ?array
    {
        return Database::transacao(function () use ($token, $dispositivo) {
            $rt = Database::one(
                'SELECT r.*, u.role, u.ativo FROM refresh_tokens r JOIN utilizadores u ON u.id = r.utilizador_id
                  WHERE r.token_hash = ? FOR UPDATE',
                [hash('sha256', $token)]
            );
            if (!$rt) {
                return null;
            }
            if ($rt['revogado_em'] !== null) {
                Database::query('UPDATE refresh_tokens SET revogado_em = UTC_TIMESTAMP() WHERE utilizador_id = ? AND revogado_em IS NULL',
                    [$rt['utilizador_id']]);
                return null;
            }
            if (strtotime($rt['expira_em'] . ' UTC') < time() || !$rt['ativo']) {
                return null;
            }
            $novo = self::novoRefresh((int) $rt['utilizador_id'], $dispositivo ?? $rt['dispositivo']);
            Database::query('UPDATE refresh_tokens SET revogado_em = UTC_TIMESTAMP(), substituido_por = ? WHERE id = ?', [$novo['id'], $rt['id']]);
            return [
                'access_token'  => self::emitir(['id' => $rt['utilizador_id'], 'role' => $rt['role']]),
                'refresh_token' => $novo['token'],
            ];
        });
    }

    public static function revogar(string $token): void
    {
        Database::query('UPDATE refresh_tokens SET revogado_em = UTC_TIMESTAMP() WHERE token_hash = ? AND revogado_em IS NULL',
            [hash('sha256', $token)]);
    }
}
