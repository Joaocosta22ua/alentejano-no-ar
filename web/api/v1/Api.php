<?php
/** Funções comuns da API: respostas JSON, erros, corpo do pedido e autenticação por JWT. */
class Api
{
    private static ?array $token = null;

    public static function json(mixed $dados, int $codigo = 200): never
    {
        http_response_code($codigo);
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        exit;
    }

    /** Erro no formato { "erro": { "codigo": "...", "mensagem": "...", "campos": {...} } } */
    public static function erro(int $http, string $codigo, string $mensagem, array $campos = []): never
    {
        $e = ['codigo' => $codigo, 'mensagem' => $mensagem];
        if ($campos) {
            $e['campos'] = $campos;
        }
        self::json(['erro' => $e], $http);
    }

    /** Corpo JSON do pedido (array). Rejeita JSON inválido. */
    public static function corpo(): array
    {
        static $corpo = null;
        if ($corpo === null) {
            $raw = file_get_contents('php://input') ?: '';
            if ($raw === '') {
                $corpo = [];
            } else {
                $corpo = json_decode($raw, true);
                if (!is_array($corpo)) {
                    self::erro(400, 'json_invalido', 'O corpo do pedido tem de ser JSON válido.');
                }
            }
        }
        return $corpo;
    }

    /** Lê o "Authorization: Bearer <token>" e valida o JWT. */
    public static function token(): ?array
    {
        if (self::$token !== null) {
            return self::$token;
        }
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!$h && function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strcasecmp($k, 'Authorization') === 0) { $h = $v; }
            }
        }
        if (!preg_match('/^Bearer\s+(\S+)$/i', $h, $m)) {
            return null;
        }
        return self::$token = Jwt::validar($m[1]);
    }

    /** Exige um cliente autenticado (a app é só para clientes). Devolve o id. */
    public static function cliente(): int
    {
        $t = self::token();
        if (!$t) {
            self::erro(401, 'nao_autenticado', 'Sessão inválida ou expirada.');
        }
        if (($t['role'] ?? '') !== 'cliente') {
            self::erro(403, 'sem_permissao', 'Esta funcionalidade é só para clientes.');
        }
        // Conta desativada entretanto?
        if (!Database::value('SELECT ativo FROM utilizadores WHERE id = ?', [$t['sub']])) {
            self::erro(401, 'conta_inativa', 'A conta está desativada.');
        }
        return (int) $t['sub'];
    }

    /** Valida e devolve erros 422 automaticamente. */
    public static function validar(Validador $v): void
    {
        if ($v->falhou()) {
            self::erro(422, 'dados_invalidos', 'Há campos inválidos.', $v->erros());
        }
    }

    /** Converte valores numéricos vindos da BD (strings) para números no JSON. */
    public static function num(array $linha, array $inteiros = [], array $decimais = []): array
    {
        foreach ($inteiros as $c) { if (isset($linha[$c])) { $linha[$c] = (int) $linha[$c]; } }
        foreach ($decimais as $c) { if (isset($linha[$c])) { $linha[$c] = (float) $linha[$c]; } }
        return $linha;
    }

    /** Datas UTC da BD em ISO 8601 (o telemóvel converte para a hora local). */
    public static function iso(?string $utc): ?string
    {
        return $utc ? (new DateTime($utc, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z') : null;
    }
}
