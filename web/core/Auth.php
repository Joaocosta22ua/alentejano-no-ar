<?php
/**
 * Autenticação e permissões (cliente / admin) do site.
 * A API (mobile) usa JWT — ver api/v1.
 */
class Auth
{
    public static function utilizador(): ?array
    {
        static $cache = null;
        if (empty($_SESSION['utilizador_id'])) {
            return null;
        }
        if ($cache === null || $cache['id'] !== $_SESSION['utilizador_id']) {
            $cache = Database::one(
                'SELECT u.id, u.role, u.nome, u.apelido, u.email, u.pontos_saldo, u.pontos_acumulados,
                        u.nivel_id, n.nome AS nivel_nome, n.cor_hex AS nivel_cor
                   FROM utilizadores u JOIN niveis n ON n.id = u.nivel_id
                  WHERE u.id = ? AND u.ativo = 1',
                [$_SESSION['utilizador_id']]
            );
            if (!$cache) {           // conta desativada ou apagada
                Sessao::destruir();
                return null;
            }
        }
        return $cache;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['utilizador_id']) ? (int) $_SESSION['utilizador_id'] : null;
    }

    public static function logado(): bool { return self::id() !== null; }

    public static function isAdmin(): bool
    {
        return ($_SESSION['role'] ?? null) === 'admin';
    }

    /** Bloqueio por força bruta: demasiadas tentativas falhadas recentes. */
    public static function bloqueado(string $email): bool
    {
        return self::falhasRecentes($email) >= config('seguranca')['max_tentativas_login'];
    }

    /** Tentativas falhadas recentes deste email a partir deste IP. */
    public static function falhasRecentes(string $email): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM tentativas_login
              WHERE email = ? AND ip = ? AND sucesso = 0
                AND criado_em > (UTC_TIMESTAMP() - INTERVAL ? MINUTE)',
            [$email, ip_cliente(), config('seguranca')['janela_tentativas_min']]
        );
    }

    public static function registarTentativa(string $email, bool $sucesso): void
    {
        Database::query('INSERT INTO tentativas_login (email, ip, sucesso, criado_em) VALUES (?, ?, ?, UTC_TIMESTAMP())',
            [$email, ip_cliente(), $sucesso ? 1 : 0]);
    }

    /** Verifica email + password. Devolve o utilizador ou null. */
    public static function verificar(string $email, string $password): ?array
    {
        $u = Database::one('SELECT id, role, password_hash, ativo FROM utilizadores WHERE email = ?', [$email]);
        // password_verify corre sempre (mesmo sem utilizador) para não revelar quais emails existem pelo tempo de resposta
        $hash = $u['password_hash'] ?? '$2y$10$J2ZgeCILk8mB/Cyz0II7qeDEvUQbAbJcdlDUKg21r.JVfZX0aBbp2';
        $ok = password_verify($password, $hash);
        if (!$u || !$ok || !$u['ativo']) {
            return null;
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            Database::query('UPDATE utilizadores SET password_hash = ? WHERE id = ?',
                [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
        }
        return $u;
    }

    public static function entrar(array $u): void
    {
        Sessao::regenerar();                    // evita session fixation
        $_SESSION['utilizador_id'] = (int) $u['id'];
        $_SESSION['role'] = $u['role'];
        Database::query('UPDATE utilizadores SET ultimo_login = UTC_TIMESTAMP() WHERE id = ?', [$u['id']]);
    }

    public static function sair(): void
    {
        Sessao::destruir();
    }

    /** Exige sessão iniciada; caso contrário vai para o login. */
    public static function exigirLogin(): void
    {
        if (!self::logado()) {
            $_SESSION['depois_login'] = $_SERVER['REQUEST_URI'] ?? url();
            flash('aviso', 'Entra na tua conta para continuar.');
            redirecionar(url('auth', 'login'));
        }
    }

    public static function exigirCliente(): void
    {
        self::exigirLogin();
        if (($_SESSION['role'] ?? '') !== 'cliente') {
            erro_http(403);
        }
    }

    public static function exigirAdmin(): void
    {
        self::exigirLogin();
        if (!self::isAdmin()) {
            erro_http(403);
        }
    }

    /** Regista uma ação do admin na tabela de auditoria. */
    public static function auditar(string $acao, ?string $entidade = null, ?int $entidadeId = null, array $detalhes = []): void
    {
        Database::query(
            'INSERT INTO auditoria (utilizador_id, acao, entidade, entidade_id, detalhes, ip) VALUES (?, ?, ?, ?, ?, ?)',
            [self::id(), $acao, $entidade, $entidadeId, $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE) : null, ip_cliente()]
        );
    }
}
