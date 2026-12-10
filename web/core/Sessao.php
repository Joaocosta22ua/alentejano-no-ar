<?php
/**
 * Gestão segura de sessões:
 *  - cookie HttpOnly, SameSite=Lax, Secure quando há HTTPS
 *  - só cookies (sem ID na URL), modo estrito
 *  - expira por inatividade
 *  - ID regenerado no login (contra session fixation)
 */
class Sessao
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $cfg = config('sessao');
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        session_name($cfg['nome']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => rtrim((string) (config('app')['url_base'] ?? ''), '/') . '/',   // só a pasta do site (servidor partilhado)
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // Expiração por inatividade
        $agora = time();
        if (isset($_SESSION['_ultima_atividade'])
            && $agora - $_SESSION['_ultima_atividade'] > $cfg['duracao_min'] * 60) {
            self::destruir();
            session_start();
            flash('aviso', 'A tua sessão expirou. Entra novamente.');
        }
        $_SESSION['_ultima_atividade'] = $agora;
    }

    public static function regenerar(): void
    {
        session_regenerate_id(true);
    }

    public static function destruir(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
