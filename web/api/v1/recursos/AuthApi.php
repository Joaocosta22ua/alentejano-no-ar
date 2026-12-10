<?php
/** /auth/* — login, registo, refresh e logout da app. */
class AuthApi
{
    private static function resposta(array $u, ?string $dispositivo): array
    {
        $rt = Jwt::novoRefresh((int) $u['id'], $dispositivo);
        return [
            'access_token'  => Jwt::emitir($u),
            'refresh_token' => $rt['token'],
            'expira_em_seg' => config('api')['access_ttl_min'] * 60,
            'utilizador'    => ContaApi::perfil((int) $u['id']),
        ];
    }

    /** POST /auth/login { email, password, dispositivo? } */
    public static function login(): void
    {
        $c = Api::corpo();
        $email = mb_strtolower(trim((string) ($c['email'] ?? '')));
        Api::validar((new Validador(['email' => $email, 'password' => (string) ($c['password'] ?? '')]))
            ->obrigatorio('email', 'password')->email('email'));

        if (Auth::bloqueado($email)) {
            Api::erro(429, 'demasiadas_tentativas', 'Demasiadas tentativas falhadas. Tenta daqui a 15 minutos.');
        }
        $u = Auth::verificar($email, (string) $c['password']);
        Auth::registarTentativa($email, $u !== null);
        if (!$u) {
            Api::erro(401, 'credenciais_invalidas', 'Email ou palavra-passe incorretos.');
        }
        if ($u['role'] !== 'cliente') {
            Api::erro(403, 'sem_permissao', 'A app é só para clientes. Os administradores usam o back-office no site.');
        }
        Database::query('UPDATE utilizadores SET ultimo_login = UTC_TIMESTAMP() WHERE id = ?', [$u['id']]);
        Api::json(self::resposta($u, $c['dispositivo'] ?? null));
    }

    /** POST /auth/registo { nome, apelido, email, password, data_nascimento, telefone? } */
    public static function registo(): void
    {
        $c = Api::corpo();
        $d = [
            'nome' => trim((string) ($c['nome'] ?? '')), 'apelido' => trim((string) ($c['apelido'] ?? '')),
            'email' => mb_strtolower(trim((string) ($c['email'] ?? ''))), 'password' => (string) ($c['password'] ?? ''),
            'data_nascimento' => trim((string) ($c['data_nascimento'] ?? '')), 'telefone' => trim((string) ($c['telefone'] ?? '')),
        ];
        Api::validar((new Validador($d))
            ->obrigatorio('nome', 'apelido', 'email', 'password', 'data_nascimento')
            ->max('nome', 60)->max('apelido', 60)
            ->regex('nome', "/^[\p{L} '\-]+$/u", 'Só letras.')->regex('apelido', "/^[\p{L} '\-]+$/u", 'Só letras.')
            ->email('email')->max('email', 160)->passwordForte('password')->data('data_nascimento')
            ->regex('telefone', '/^\+?[0-9 ]{9,15}$/', 'Telefone inválido.'));
        if ($d['data_nascimento'] > date('Y-m-d', strtotime('-16 years'))) {
            Api::erro(422, 'dados_invalidos', 'Há campos inválidos.', ['data_nascimento' => 'Tens de ter pelo menos 16 anos.']);
        }
        if (Database::value('SELECT 1 FROM utilizadores WHERE email = ?', [$d['email']])) {
            Api::erro(422, 'dados_invalidos', 'Há campos inválidos.', ['email' => 'Já existe uma conta com este email.']);
        }
        $id = Database::transacao(function () use ($d) {
            Database::query(
                "INSERT INTO utilizadores (role, nome, apelido, email, password_hash, telefone, data_nascimento, pais_id, nivel_id, pontos_saldo, pontos_acumulados)
                 VALUES ('cliente', ?, ?, ?, ?, ?, ?, (SELECT id FROM paises WHERE codigo_iso2 = 'PT'), 1, 500, 500)",
                [$d['nome'], $d['apelido'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT), $d['telefone'] ?: null, $d['data_nascimento']]
            );
            $id = Database::lastId();
            Database::query("INSERT INTO pontos_movimentos (utilizador_id, tipo, pontos, descricao) VALUES (?, 'bonus', 500, 'Bónus de boas-vindas')", [$id]);
            return $id;
        });
        Api::json(self::resposta(['id' => $id, 'role' => 'cliente'], $c['dispositivo'] ?? null), 201);
    }

    /** POST /auth/refresh { refresh_token } -> novo par de tokens (o antigo deixa de funcionar) */
    public static function refresh(): void
    {
        $token = (string) (Api::corpo()['refresh_token'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            Api::erro(401, 'refresh_invalido', 'Sessão expirada. Entra novamente.');
        }
        $par = Jwt::rodarRefresh($token, Api::corpo()['dispositivo'] ?? null);
        if (!$par) {
            Api::erro(401, 'refresh_invalido', 'Sessão expirada. Entra novamente.');
        }
        Api::json($par + ['expira_em_seg' => config('api')['access_ttl_min'] * 60]);
    }

    /** POST /auth/logout { refresh_token } */
    public static function logout(): void
    {
        $token = (string) (Api::corpo()['refresh_token'] ?? '');
        if ($token !== '') {
            Jwt::revogar($token);
        }
        Api::json(['ok' => true]);
    }
}
