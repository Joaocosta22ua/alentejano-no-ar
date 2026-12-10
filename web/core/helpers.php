<?php
/** Funções auxiliares usadas em toda a aplicação. */

function config(string $chave): mixed
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../config/config.php';
        // config.local.php (opcional, não se partilha): sobrepõe valores, p. ex. a BD da escola.
        $local = __DIR__ . '/../config/config.local.php';
        if (is_file($local)) {
            $cfg = array_replace_recursive($cfg, require $local);
        }
    }
    return $cfg[$chave] ?? null;
}

/** Escapa texto para HTML (proteção contra XSS). Usar SEMPRE ao imprimir dados. */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Constrói um URL interno: url('voos', 'pesquisar', ['origem' => 'LIS']) */
function url(string $modulo = 'home', string $acao = 'index', array $params = []): string
{
    $base = rtrim(config('app')['url_base'], '/') . '/index.php';
    $q = ['m' => $modulo];
    if ($acao !== 'index') {
        $q['a'] = $acao;
    }
    $q += $params;
    return ($modulo === 'home' && $acao === 'index' && !$params) ? (rtrim(config('app')['url_base'], '/') . '/') : $base . '?' . http_build_query($q);
}

function asset(string $caminho): string
{
    return rtrim(config('app')['url_base'], '/') . '/assets/' . ltrim($caminho, '/');
}

function redirecionar(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}

function metodo_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Mensagens que aparecem uma vez (depois de um redirect). Tipos: sucesso, erro, aviso, info */
function flash(string $tipo, string $msg): void
{
    $_SESSION['_flash'][] = ['tipo' => $tipo, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

/** Guarda os dados do formulário para voltar a preencher depois de um erro. */
function guardar_old(array $dados): void
{
    unset($dados['password'], $dados['password2'], $dados['_csrf']);
    $_SESSION['_old'] = $dados;
}

function old(string $campo, string $padrao = ''): string
{
    return e($_SESSION['_old'][$campo] ?? $padrao);
}

function limpar_old(): void
{
    unset($_SESSION['_old']);
}

function ip_cliente(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

/** Renderiza uma vista dentro do layout. */
function vista(string $ficheiro, array $dados = [], string $titulo = '', string $layout = 'main'): void
{
    extract($dados, EXTR_SKIP);
    ob_start();
    require $ficheiro;
    $conteudo = ob_get_clean();
    require __DIR__ . '/../views/layout/' . $layout . '.php';
}

function erro_http(int $codigo): never
{
    http_response_code($codigo);
    $mensagens = [
        403 => ['Acesso negado', 'Não tens permissão para ver esta página.'],
        404 => ['Página não encontrada', 'Esta página voou para outro destino.'],
        500 => ['Erro interno', 'Algo correu mal do nosso lado. Tenta novamente mais tarde.'],
    ];
    [$t, $m] = $mensagens[$codigo] ?? ['Erro', 'Ocorreu um erro.'];
    vista(__DIR__ . '/../views/erro.php', ['codigo' => $codigo, 'mensagem' => $m], $t);
    exit;
}

/** Formata euros: 1234.5 -> "1 234,50 €" */
function euros(float|string|null $v): string
{
    return number_format((float) $v, 2, ',', ' ') . ' €';
}

/** Converte uma data UTC da BD para a hora local de um fuso. */
function hora_local(string $utc, string $fuso, string $formato = 'd/m/Y H:i'): string
{
    $d = new DateTime($utc, new DateTimeZone('UTC'));
    $d->setTimezone(new DateTimeZone($fuso));
    return $d->format($formato);
}

function duracao(string $partida, string $chegada): string
{
    $min = (int) ((strtotime($chegada) - strtotime($partida)) / 60);
    return sprintf('%dh%02d', intdiv($min, 60), $min % 60);
}

/** Erros de validação por campo -> classe Bootstrap + mensagem */
function campo_invalido(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? ' is-invalid' : '';
}

function msg_erro(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? '<div class="invalid-feedback">' . e($erros[$campo]) . '</div>' : '';
}

/**
 * Erro de regra de negócio com mensagem para mostrar ao utilizador
 * (ex.: "Já não há lugares suficientes"). Não é RuntimeException de propósito:
 * assim um erro da base de dados (PDOException) nunca é mostrado ao utilizador por engano.
 */
class ErroNegocio extends Exception {}

// ---------------------------------------------------------------- Cookies (RGPD)

/** O visitante aceitou cookies de preferências? (cookie "ana_consentimento" = "todos") */
function aceita_cookies_preferencias(): bool
{
    return ($_COOKIE['ana_consentimento'] ?? '') === 'todos';
}

/** Já escolheu alguma opção no aviso de cookies? */
function consentimento_dado(): bool
{
    return in_array($_COOKIE['ana_consentimento'] ?? '', ['todos', 'essenciais'], true);
}

/** Cria um cookie de preferências (só se o visitante deixou). */
function cookie_preferencia(string $nome, string $valor, int $dias): void
{
    if (aceita_cookies_preferencias()) {
        setcookie($nome, $valor, [
            'expires' => time() + $dias * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
    }
}

/** Apaga os cookies de preferências se o consentimento foi retirado. */
function limpar_cookies_sem_consentimento(): void
{
    if (!aceita_cookies_preferencias() && isset($_COOKIE['ana_ultima_pesquisa'])) {
        setcookie('ana_ultima_pesquisa', '', ['expires' => time() - 3600, 'path' => '/']);
        unset($_COOKIE['ana_ultima_pesquisa']);
    }
}

/** Última pesquisa guardada (para pré-preencher o formulário), já validada. */
function ultima_pesquisa(): array
{
    $d = json_decode((string) ($_COOKIE['ana_ultima_pesquisa'] ?? ''), true);
    if (!is_array($d) || !aceita_cookies_preferencias()) {
        return [];
    }
    $r = [];
    foreach (['origem', 'destino'] as $k) {
        if (isset($d[$k]) && preg_match('/^[A-Z]{3}$/', $d[$k])) { $r[$k] = $d[$k]; }
    }
    if (isset($d['classe']) && in_array($d['classe'], ['ECO', 'EXE', 'PRI'], true)) { $r['classe'] = $d['classe']; }
    return $r;
}

/** Distância em km entre dois pontos (fórmula de haversine). */
function distancia_km(float $la1, float $lo1, float $la2, float $lo2): int
{
    $r = 6371;
    $dLa = deg2rad($la2 - $la1);
    $dLo = deg2rad($lo2 - $lo1);
    $a = sin($dLa / 2) ** 2 + cos(deg2rad($la1)) * cos(deg2rad($la2)) * sin($dLo / 2) ** 2;
    return (int) round(2 * $r * asin(min(1, sqrt($a))));
}

/**
 * Assinatura visual: a rota tracejada com o avião (a mesma do logótipo).
 * Desenha origem → destino num arco cuja altura cresce com a distância.
 */
function rota_svg(string $de, string $para, int $km): string
{
    $h = (int) min(58, 16 + $km / 180);               // voos longos fazem arcos mais altos
    [$x1, $y, $x2] = [24, 84, 296];
    $cx = ($x1 + $x2) / 2; $cy = $y - 2 * $h;          // ponto de controlo da curva quadrática
    $t = 0.62;                                          // o avião vai a 62% do caminho
    $px = (1 - $t) ** 2 * $x1 + 2 * (1 - $t) * $t * $cx + $t ** 2 * $x2;
    $py = (1 - $t) ** 2 * $y + 2 * (1 - $t) * $t * $cy + $t ** 2 * $y;
    $dx = 2 * (1 - $t) * ($cx - $x1) + 2 * $t * ($x2 - $cx);
    $dy = 2 * (1 - $t) * ($cy - $y) + 2 * $t * ($y - $cy);
    $ang = rad2deg(atan2($dy, $dx)) + 90;               // o avião desenhado aponta para cima
    $aviao = 'M12 2C13 2 13.6 3 13.6 4.5V9.5L21 14V16L13.6 13.8V18.6L16 20.3V22L12 21L8 22V20.3L10.4 18.6V13.8L3 16V14L10.4 9.5V4.5C10.4 3 11 2 12 2Z';
    return sprintf(
        '<svg viewBox="0 0 320 108" role="img" aria-label="Rota %1$s para %2$s, %3$s km">'
        . '<path class="rota-arco" d="M%4$d %5$d Q%6$.1f %7$.1f %8$d %5$d"/>'
        . '<circle class="rota-pino" cx="%4$d" cy="%5$d" r="4"/><circle class="rota-pino fim" cx="%8$d" cy="%5$d" r="4"/>'
        . '<g transform="translate(%9$.1f %10$.1f) rotate(%11$.1f) scale(.62) translate(-12 -12)"><path class="rota-aviao" d="%12$s"/></g>'
        . '<text x="%4$d" y="102" text-anchor="start">%1$s</text><text x="%8$d" y="102" text-anchor="end">%2$s</text>'
        . '</svg>',
        e($de), e($para), number_format($km, 0, ',', ' '), $x1, $y, $cx, $cy, $x2, $px, $py, $ang, $aviao
    );
}
