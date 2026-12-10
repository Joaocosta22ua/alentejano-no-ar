<?php
/**
 * ALENTEJANO NO AR — Front controller (ponto de entrada único do site).
 *
 * Arquitetura modular:
 *   index.php?m=<módulo>&a=<ação>
 *   -> modules/<módulo>/<Modulo>Controller.php  ->  método <ação>()
 *   -> modules/<módulo>/views/<ação>.php
 *
 * Só módulos da lista $MODULOS podem ser carregados (whitelist).
 */

declare(strict_types=1);

require __DIR__ . '/core/helpers.php';
require __DIR__ . '/core/Database.php';
require __DIR__ . '/core/Sessao.php';
require __DIR__ . '/core/Csrf.php';
require __DIR__ . '/core/Validador.php';
require __DIR__ . '/core/Auth.php';
require __DIR__ . '/core/Captcha.php';
require __DIR__ . '/core/Trafego.php';
require __DIR__ . '/core/Controller.php';

date_default_timezone_set(config('app')['fuso']);

// Cabeçalhos de segurança
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

$debug = config('app')['debug'];
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

Sessao::iniciar();
limpar_cookies_sem_consentimento();

// Módulos disponíveis: nome no URL => classe do controlador
$MODULOS = [
    'home'  => 'HomeController',
    'voos'  => 'VoosController',
    'auth'  => 'AuthController',
    'reservas' => 'ReservasController',
    'conta' => 'ContaController',
    'admin' => 'AdminController',
];

$modulo = $_GET['m'] ?? 'home';
$acao   = $_GET['a'] ?? 'index';

if (!isset($MODULOS[$modulo]) || !preg_match('/^[a-z][a-zA-Z0-9]*$/', $acao)) {
    erro_http(404);
}

$classe = $MODULOS[$modulo];
require __DIR__ . "/modules/$modulo/$classe.php";
$controller = new $classe($modulo);

// Só métodos públicos definidos no próprio controlador (não os herdados) são ações
if (!method_exists($controller, $acao)
    || (new ReflectionMethod($controller, $acao))->getDeclaringClass()->getName() !== $classe
    || !(new ReflectionMethod($controller, $acao))->isPublic()) {
    erro_http(404);
}

// Todos os POST têm de trazer um token CSRF válido
if (metodo_post()) {
    Csrf::verificar();
}

try {
    $controller->$acao();
} catch (PDOException $e) {
    error_log('[BD] ' . $e->getMessage());
    if ($debug) {
        throw $e;
    }
    erro_http(500);
}
