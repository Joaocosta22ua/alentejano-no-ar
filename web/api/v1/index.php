<?php
/**
 * ALENTEJANO NO AR — API REST v1 (usada pela app mobile)
 *
 * URL:  /api/v1/<recurso>      (com o .htaccess)  ou  /api/v1/index.php?r=<recurso>
 * Autenticação: "Authorization: Bearer <access_token>" (JWT, 15 min) + refresh token com rotação.
 * Respostas sempre em JSON. Erros: { "erro": { "codigo", "mensagem", "campos"? } }
 * Documentação completa: documentos/03_api.md
 */

declare(strict_types=1);

$RAIZ = dirname(__DIR__, 2);
require "$RAIZ/core/helpers.php";
require "$RAIZ/core/Database.php";
require "$RAIZ/core/Validador.php";
require "$RAIZ/core/Jwt.php";
require "$RAIZ/core/Auth.php";
require "$RAIZ/core/Captcha.php";
require "$RAIZ/core/Trafego.php";
require __DIR__ . '/Api.php';
require "$RAIZ/core/Controller.php";
require "$RAIZ/modules/reservas/ReservaService.php";
require "$RAIZ/modules/conta/ContaController.php";      // reutiliza dadosMapa() e trocarPontos()
foreach (glob(__DIR__ . '/recursos/*.php') as $f) {
    require $f;
}

date_default_timezone_set('UTC');
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

// CORS só para as origens de desenvolvimento configuradas (a app nativa não precisa de CORS)
$origem = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origem && in_array($origem, config('api')['cors_origens'], true)) {
    header("Access-Control-Allow-Origin: $origem");
    header('Vary: Origin');
    header('Access-Control-Allow-Headers: Authorization, Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Caminho pedido: PATH_INFO (/api/v1/voos) ou ?r=voos
$caminho = $_GET['r'] ?? ($_SERVER['PATH_INFO'] ?? '');
if ($caminho === '' && isset($_SERVER['REQUEST_URI'])) {
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '';
    $pos = strpos($uri, '/api/v1/');
    $caminho = $pos !== false ? substr($uri, $pos + 8) : '';
}
$caminho = trim((string) $caminho, '/');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Tabela de rotas: [método, padrão, função]
$ROTAS = [
    ['GET',  'estado',                    [Geral::class, 'estado']],
    ['POST', 'auth/login',                [AuthApi::class, 'login']],
    ['POST', 'auth/registo',              [AuthApi::class, 'registo']],
    ['POST', 'auth/refresh',              [AuthApi::class, 'refresh']],
    ['POST', 'auth/logout',               [AuthApi::class, 'logout']],
    ['GET',  'eu',                        [ContaApi::class, 'eu']],
    ['GET',  'mapa',                      [ContaApi::class, 'mapa']],
    ['GET',  'pontos',                    [ContaApi::class, 'pontos']],
    ['POST', 'pontos/trocar',             [ContaApi::class, 'trocar']],
    ['GET',  'aeroportos',                [Geral::class, 'aeroportos']],
    ['GET',  'trafego',                   [Geral::class, 'trafego']],
    ['GET',  'voos',                      [VoosApi::class, 'pesquisar']],
    ['GET',  'voos/(\d+)',                [VoosApi::class, 'detalhe']],
    ['GET',  'voos/(\d+)/lugares',        [VoosApi::class, 'lugares']],
    ['GET',  'reservas',                  [ReservasApi::class, 'lista']],
    ['POST', 'reservas',                  [ReservasApi::class, 'criar']],
    ['POST', 'reservas/codigo',           [ReservasApi::class, 'codigo']],
    ['GET',  'reservas/(\d+)',            [ReservasApi::class, 'detalhe']],
    ['GET',  'bilhetes',                  [ReservasApi::class, 'bilhetes']],
    ['GET',  'bordo',                     [BordoApi::class, 'estado']],
    ['GET',  'bordo/produtos',            [BordoApi::class, 'produtos']],
    ['GET',  'bordo/encomendas',          [BordoApi::class, 'encomendas']],
    ['POST', 'bordo/encomendas',          [BordoApi::class, 'encomendar']],
];

try {
    $metodoErrado = false;
    foreach ($ROTAS as [$m, $padrao, $funcao]) {
        if (preg_match('#^' . $padrao . '$#', $caminho, $args)) {
            if ($m !== $metodo) {
                $metodoErrado = true;
                continue;
            }
            array_shift($args);
            call_user_func_array($funcao, array_map('intval', $args));
            exit;
        }
    }
    $metodoErrado
        ? Api::erro(405, 'metodo_nao_permitido', 'Método não permitido neste recurso.')
        : Api::erro(404, 'nao_encontrado', 'Recurso não encontrado.');
} catch (ErroNegocio $e) {
    Api::erro(409, 'operacao_recusada', $e->getMessage());
} catch (Throwable $e) {
    error_log('[API] ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    Api::erro(500, 'erro_interno', config('app')['debug'] ? $e->getMessage() : 'Erro interno.');
}
