<?php
/**
 * CAPTCHA contra bots (registo e login após falhas).
 *  - 'turnstile': Cloudflare Turnstile (widget + verificação no servidor)
 *  - 'proprio'  : pergunta aritmética guardada na sessão (funciona sem internet no servidor)
 */
class Captcha
{
    private static function cfg(): array
    {
        return config('captcha');
    }

    private static function usaTurnstile(): bool
    {
        $c = self::cfg();
        return $c['fornecedor'] === 'turnstile' && $c['turnstile_site'] !== '' && $c['turnstile_secret'] !== '';
    }

    /** HTML do CAPTCHA para pôr dentro do formulário. */
    public static function campo(?string $erro = null): string
    {
        $msgErro = $erro ? '<div class="text-danger small mt-1">' . e($erro) . '</div>' : '';
        if (self::usaTurnstile()) {
            return '<div class="mb-3"><div class="cf-turnstile" data-sitekey="' . e(self::cfg()['turnstile_site']) . '" data-language="pt-PT" data-theme="light"></div>'
                . $msgErro . '</div>'
                . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
        }
        // Pergunta própria: números por extenso para ser mais difícil de resolver por um bot simples
        $extenso = ['zero', 'um', 'dois', 'três', 'quatro', 'cinco', 'seis', 'sete', 'oito', 'nove'];
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        $_SESSION['_captcha'] = ['resposta' => $a + $b, 'expira' => time() + 600];
        return '<div class="mb-3"><label class="form-label" for="captcha">Verificação: quanto é <strong>' . $extenso[$a] . ' mais ' . $b . '</strong>?</label>'
            . '<input class="form-control' . ($erro ? ' is-invalid' : '') . '" id="captcha" name="captcha" inputmode="numeric" autocomplete="off" required style="max-width:140px">'
            . $msgErro . '</div>';
    }

    /** Verifica a resposta enviada no POST. */
    public static function valido(): bool
    {
        if (self::usaTurnstile()) {
            $token = (string) ($_POST['cf-turnstile-response'] ?? '');
            if ($token === '' || strlen($token) > 2048) {
                return false;
            }
            $resp = self::post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => self::cfg()['turnstile_secret'], 'response' => $token, 'remoteip' => ip_cliente(),
            ]);
            return ($resp['success'] ?? false) === true;
        }
        $c = $_SESSION['_captcha'] ?? null;
        unset($_SESSION['_captcha']);            // cada pergunta só serve uma vez
        return $c && $c['expira'] >= time() && trim((string) ($_POST['captcha'] ?? '')) === (string) $c['resposta'];
    }

    /** POST de formulário com cURL; devolve o JSON da resposta. */
    public static function post(string $url, array $campos, array $cabecalhos = []): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($campos),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $cabecalhos),
        ]);
        $raw = curl_exec($ch);
        $d = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($d) ? $d : [];
    }
}
