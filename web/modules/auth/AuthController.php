<?php
/** Módulo AUTH: entrar, criar conta, sair. */
class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::logado()) {
            redirecionar(Auth::isAdmin() ? url('admin') : url('conta'));
        }

        $erros = [];
        if (metodo_post()) {
            $email = mb_strtolower(trim($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            $v = (new Validador($_POST))->obrigatorio('email', 'password')->email('email');
            if ($v->falhou()) {
                $erros = $v->erros();
            } elseif (Auth::bloqueado($email)) {
                $erros['geral'] = 'Demasiadas tentativas falhadas. Tenta novamente daqui a 15 minutos.';
            } elseif (!empty($_SESSION['_login_captcha']) && !Captcha::valido()) {
                $erros['captcha'] = 'Confirma que não és um robô.';
            } else {
                $u = Auth::verificar($email, $password);
                Auth::registarTentativa($email, $u !== null);
                if ($u) {
                    unset($_SESSION['_login_captcha']);
                    Auth::entrar($u);
                    limpar_old();
                    $destino = $_SESSION['depois_login'] ?? ($u['role'] === 'admin' ? url('admin') : url('conta'));
                    unset($_SESSION['depois_login']);
                    // Só redireciona para caminhos internos (evita open redirect)
                    if (!str_starts_with($destino, '/') || str_starts_with($destino, '//')) {
                        $destino = url();
                    }
                    flash('sucesso', 'Sessão iniciada');
                    redirecionar($destino);
                }
                $erros['geral'] = 'Email ou palavra-passe incorretos.';
            }
            // Depois de algumas falhas passa a pedir CAPTCHA (para este browser)
            if ($email !== '' && Auth::falhasRecentes($email) >= config('captcha')['login_apos_falhas']) {
                $_SESSION['_login_captcha'] = true;
            }
            guardar_old($_POST);
        }

        $pedirCaptcha = !empty($_SESSION['_login_captcha']);
        $this->render('login', compact('erros', 'pedirCaptcha'), 'Entrar');
        limpar_old();
    }

    public function registo(): void
    {
        if (Auth::logado()) {
            redirecionar(url('conta'));
        }

        $erros = [];
        if (metodo_post()) {
            $dados = [
                'nome'     => trim($_POST['nome'] ?? ''),
                'apelido'  => trim($_POST['apelido'] ?? ''),
                'email'    => mb_strtolower(trim($_POST['email'] ?? '')),
                'telefone' => trim($_POST['telefone'] ?? ''),
                'data_nascimento' => trim($_POST['data_nascimento'] ?? ''),
                'password' => (string) ($_POST['password'] ?? ''),
                'password2' => (string) ($_POST['password2'] ?? ''),
                'termos'   => isset($_POST['termos']) ? '1' : '',
            ];
            $v = (new Validador($dados))
                ->obrigatorio('nome', 'apelido', 'email', 'password', 'password2', 'data_nascimento')
                ->max('nome', 60)->max('apelido', 60)
                ->regex('nome', "/^[\p{L} '\-]+$/u", 'Só letras, espaços e hífens.')
                ->regex('apelido', "/^[\p{L} '\-]+$/u", 'Só letras, espaços e hífens.')
                ->email('email')->max('email', 160)
                ->regex('telefone', '/^\+?[0-9 ]{9,15}$/', 'Telefone inválido.')
                ->data('data_nascimento')
                ->passwordForte('password')
                ->igual('password', 'password2', 'As palavras-passe não coincidem.');
            if ($dados['termos'] === '') {
                $v->obrigatorio('termos');
            }
            $erros = $v->erros();

            if (!$erros && $dados['data_nascimento'] > date('Y-m-d', strtotime('-16 years'))) {
                $erros['data_nascimento'] = 'Tens de ter pelo menos 16 anos para criar conta.';
            }
            if (!Captcha::valido()) {
                $erros['captcha'] = 'Confirma que não és um robô.';
            }
            if (!$erros && Database::value('SELECT 1 FROM utilizadores WHERE email = ?', [$dados['email']])) {
                $erros['email'] = 'Já existe uma conta com este email.';
            }

            if (!$erros) {
                $id = Database::transacao(function () use ($dados) {
                    Database::query(
                        'INSERT INTO utilizadores (role, nome, apelido, email, password_hash, telefone, data_nascimento, pais_id, nivel_id)
                         VALUES (\'cliente\', ?, ?, ?, ?, ?, ?, (SELECT id FROM paises WHERE codigo_iso2 = \'PT\'), 1)',
                        [$dados['nome'], $dados['apelido'], $dados['email'], password_hash($dados['password'], PASSWORD_DEFAULT),
                         $dados['telefone'] ?: null, $dados['data_nascimento']]
                    );
                    $id = Database::lastId();
                    // Bónus de boas-vindas
                    Database::query('UPDATE utilizadores SET pontos_saldo = 500, pontos_acumulados = 500 WHERE id = ?', [$id]);
                    Database::query(
                        'INSERT INTO pontos_movimentos (utilizador_id, tipo, pontos, descricao) VALUES (?, \'bonus\', 500, \'Bónus de boas-vindas\')',
                        [$id]
                    );
                    return $id;
                });

                Auth::entrar(['id' => $id, 'role' => 'cliente']);
                limpar_old();
                flash('sucesso', 'Conta criada. Já tens 500 pontos de boas-vindas.');
                redirecionar(url('conta'));
            }
            guardar_old($dados);
        }

        $this->render('registo', compact('erros'), 'Criar conta');
        limpar_old();
    }

    public function logout(): void
    {
        if (!metodo_post()) {        // sair só por POST (com CSRF), nunca por um simples link
            erro_http(404);
        }
        Auth::sair();
        Sessao::iniciar();
        flash('info', 'Saíste da tua conta');
        redirecionar(url());
    }
}
