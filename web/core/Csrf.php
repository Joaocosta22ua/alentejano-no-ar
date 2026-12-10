<?php
/**
 * Proteção CSRF: um token por sessão, enviado em todos os formulários POST
 * (campo escondido _csrf) e validado em todos os pedidos POST.
 */
class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    /** HTML do campo escondido para colocar dentro de cada <form method="post">. */
    public static function campo(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function valido(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }

    /** Pára o pedido se o token não for válido. */
    public static function verificar(): void
    {
        $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!self::valido($token)) {
            http_response_code(419);
            flash('erro', 'O formulário expirou. Tenta novamente.');
            redirecionar($_SERVER['HTTP_REFERER'] ?? url());
        }
    }
}
