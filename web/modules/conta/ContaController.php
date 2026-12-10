<?php
/** Módulo CONTA: área do cliente com sessão iniciada (mapa, viagens, pontos). */
require_once __DIR__ . '/../reservas/ReservaService.php';

class ContaController extends Controller
{
    public function __construct(string $modulo)
    {
        parent::__construct($modulo);
        Auth::exigirCliente();          // todo o módulo é só para clientes
    }

    /** Página principal: mapa do mundo com os voos feitos + resumo. */
    public function index(): void
    {
        $u = Auth::utilizador();
        $dados = self::dadosMapa((int) $u['id']);
        $niveis = Database::all('SELECT id, nome, pontos_minimos, cor_hex FROM niveis ORDER BY pontos_minimos');
        $proximo = null;
        foreach ($niveis as $n) {
            if ((int) $n['pontos_minimos'] > (int) $u['pontos_acumulados']) {
                $proximo = $n;
                break;
            }
        }
        $regalias = Database::value('SELECT regalias FROM niveis WHERE id = ?', [$u['nivel_id']]);
        $this->render('index', $dados + compact('u', 'proximo', 'regalias'), 'A minha conta');
    }

    /**
     * Dados para o mapa (também usado pela API do mobile).
     * Devolve voos realizados + próximos, países visitados e estatísticas.
     */
    public static function dadosMapa(int $utilizadorId): array
    {
        $voos = Database::all(
            'SELECT * FROM vw_voos_cliente WHERE utilizador_id = ? ORDER BY partida',
            [$utilizadorId]
        );
        $realizados = array_values(array_filter($voos, fn($v) => (int) $v['realizado'] === 1));
        $proximos = array_values(array_filter($voos, fn($v) => (int) $v['realizado'] === 0));

        $paises = [];
        foreach ($realizados as $v) {
            $paises[$v['origem_pais']] = true;
            $paises[$v['destino_pais']] = true;
        }
        $nomesPaises = $paises ? Database::all(
            'SELECT codigo_iso2, nome FROM paises WHERE codigo_iso2 IN (' . implode(',', array_fill(0, count($paises), '?')) . ') ORDER BY nome',
            array_keys($paises)
        ) : [];

        return [
            'realizados' => $realizados,
            'proximos'   => $proximos,
            'paises'     => $nomesPaises,
            'stats'      => [
                'voos'   => count($realizados),
                'paises' => count($paises),
                'km'     => array_sum(array_map(fn($v) => (int) $v['distancia_km'], $realizados)),
                'cidades'=> count(array_unique(array_merge(array_column($realizados, 'origem_iata'), array_column($realizados, 'destino_iata')))),
            ],
        ];
    }

    public function reservas(): void
    {
        $reservas = Database::all(
            "SELECT r.id, r.codigo, r.estado, r.total, r.pontos_ganhos, r.criado_em,
                    v.numero_voo, v.partida, v.chegada,
                    ao.codigo_iata AS origem_iata, ao.cidade AS origem_cidade, ao.fuso_horario AS origem_fuso,
                    ad.codigo_iata AS destino_iata, ad.cidade AS destino_cidade,
                    COUNT(b.id) AS passageiros, MIN(c.nome) AS classe
               FROM reservas r
               JOIN bilhetes b    ON b.reserva_id = r.id
               JOIN voos v        ON v.id = b.voo_id
               JOIN classes c     ON c.id = b.classe_id
               JOIN aeroportos ao ON ao.id = v.origem_id
               JOIN aeroportos ad ON ad.id = v.destino_id
              WHERE r.utilizador_id = ?
              GROUP BY r.id, v.id, ao.id, ad.id
              ORDER BY v.partida DESC",
            [Auth::id()]
        );
        $agora = gmdate('Y-m-d H:i:s');
        $futuras = array_values(array_filter($reservas, fn($r) => $r['partida'] > $agora));
        $passadas = array_values(array_filter($reservas, fn($r) => $r['partida'] <= $agora));
        usort($futuras, fn($a, $b) => strcmp($a['partida'], $b['partida']));
        $this->render('reservas', compact('futuras', 'passadas'), 'As minhas viagens');
    }

    public function pontos(): void
    {
        $u = Auth::utilizador();
        $movimentos = Database::all(
            'SELECT tipo, pontos, descricao, criado_em FROM pontos_movimentos WHERE utilizador_id = ? ORDER BY criado_em DESC, id DESC LIMIT 50',
            [$u['id']]
        );
        $recompensas = Database::all(
            'SELECT r.*, n.nome AS nivel_nome, n.pontos_minimos AS nivel_pontos
               FROM recompensas r LEFT JOIN niveis n ON n.id = r.nivel_minimo_id
              WHERE r.ativo = 1 ORDER BY r.custo_pontos'
        );
        $resgates = Database::all(
            'SELECT s.codigo, s.estado, s.pontos_gastos, s.criado_em, r.nome
               FROM resgates s JOIN recompensas r ON r.id = s.recompensa_id
              WHERE s.utilizador_id = ? ORDER BY s.criado_em DESC',
            [$u['id']]
        );
        $this->render('pontos', compact('u', 'movimentos', 'recompensas', 'resgates'), 'Os meus pontos');
    }

    /** Troca de pontos por uma recompensa (POST, em transação). */
    public function trocar(): void
    {
        if (!metodo_post()) {
            erro_http(404);
        }
        $recompensaId = (int) ($_POST['recompensa'] ?? 0);
        try {
            $codigo = self::trocarPontos(Auth::id(), $recompensaId);
            flash('sucesso', "Troca feita. O teu código é $codigo");
        } catch (ErroNegocio $e) {
            flash('erro', $e->getMessage());
        }
        redirecionar(url('conta', 'pontos'));
    }

    /** Lógica da troca (também usada pela API). Devolve o código do voucher. */
    public static function trocarPontos(int $utilizadorId, int $recompensaId): string
    {
        return Database::transacao(function () use ($utilizadorId, $recompensaId) {
            // FOR UPDATE: bloqueia o saldo e o stock enquanto a troca decorre
            $u = Database::one('SELECT id, pontos_saldo, pontos_acumulados FROM utilizadores WHERE id = ? FOR UPDATE', [$utilizadorId]);
            $r = Database::one(
                'SELECT r.*, n.pontos_minimos AS nivel_pontos, n.nome AS nivel_nome
                   FROM recompensas r LEFT JOIN niveis n ON n.id = r.nivel_minimo_id
                  WHERE r.id = ? AND r.ativo = 1 FOR UPDATE',
                [$recompensaId]
            );
            if (!$u || !$r) {
                throw new ErroNegocio('Recompensa não encontrada.');
            }
            if ($r['nivel_pontos'] !== null && (int) $u['pontos_acumulados'] < (int) $r['nivel_pontos']) {
                throw new ErroNegocio("Esta recompensa é para o nível {$r['nivel_nome']} ou superior.");
            }
            if ((int) $u['pontos_saldo'] < (int) $r['custo_pontos']) {
                throw new ErroNegocio('Não tens pontos suficientes para esta troca.');
            }
            if ($r['stock'] !== null && (int) $r['stock'] <= 0) {
                throw new ErroNegocio('Esta recompensa esgotou.');
            }

            $codigo = strtoupper(substr(bin2hex(random_bytes(8)), 0, 10));
            Database::query(
                'INSERT INTO resgates (utilizador_id, recompensa_id, pontos_gastos, codigo, expira_em)
                 VALUES (?, ?, ?, ?, UTC_TIMESTAMP() + INTERVAL 1 YEAR)',
                [$utilizadorId, $recompensaId, $r['custo_pontos'], $codigo]
            );
            $resgateId = Database::lastId();
            // Trocar pontos baixa o saldo, mas NÃO os acumulados (o nível não desce)
            Database::query('UPDATE utilizadores SET pontos_saldo = pontos_saldo - ? WHERE id = ?', [$r['custo_pontos'], $utilizadorId]);
            Database::query(
                'INSERT INTO pontos_movimentos (utilizador_id, tipo, pontos, descricao, resgate_id) VALUES (?, \'resgate\', ?, ?, ?)',
                [$utilizadorId, -(int) $r['custo_pontos'], 'Troca: ' . $r['nome'], $resgateId]
            );
            if ($r['stock'] !== null) {
                Database::query('UPDATE recompensas SET stock = stock - 1 WHERE id = ?', [$recompensaId]);
            }
            return $codigo;
        });
    }

    // =================================================================== DEFINIÇÕES

    public function definicoes(): void
    {
        $id = Auth::id();
        $perfil = Database::one('SELECT id, nome, apelido, email, telefone, data_nascimento, nif, criado_em FROM utilizadores WHERE id = ?', [$id]);
        $viajantes = Database::all('SELECT * FROM viajantes WHERE utilizador_id = ? ORDER BY eu_proprio DESC, nome', [$id]);
        $metodos = Database::all('SELECT * FROM metodos_pagamento WHERE utilizador_id = ? ORDER BY predefinido DESC, criado_em', [$id]);
        $sessoesApp = (int) Database::value('SELECT COUNT(*) FROM refresh_tokens WHERE utilizador_id = ? AND revogado_em IS NULL AND expira_em > UTC_TIMESTAMP()', [$id]);
        $erros = $_SESSION['_erros_def'] ?? [];
        unset($_SESSION['_erros_def']);
        $this->render('definicoes', compact('perfil', 'viajantes', 'metodos', 'sessoesApp', 'erros'), 'Definições');
        limpar_old();
    }

    /** Volta às definições com erros de validação de um formulário. */
    private function voltar(array $erros = [], string $ancora = ''): never
    {
        if ($erros) {
            $_SESSION['_erros_def'] = $erros;
            guardar_old($_POST);
        }
        redirecionar(url('conta', 'definicoes') . ($ancora ? "#$ancora" : ''));
    }

    private function exigirPost(): void
    {
        if (!metodo_post()) {
            erro_http(404);
        }
    }

    /** Confirma a palavra-passe atual. */
    private static function passwordAtualCerta(int $id, string $password): bool
    {
        $hash = (string) Database::value('SELECT password_hash FROM utilizadores WHERE id = ?', [$id]);
        return password_verify($password, $hash);
    }

    /** Nome, apelido, telefone, data de nascimento, NIF e email (o email exige a palavra-passe). */
    public function perfil(): void
    {
        $this->exigirPost();
        $id = Auth::id();
        $d = [
            'nome' => trim((string) ($_POST['nome'] ?? '')), 'apelido' => trim((string) ($_POST['apelido'] ?? '')),
            'telefone' => trim((string) ($_POST['telefone'] ?? '')), 'data_nascimento' => trim((string) ($_POST['data_nascimento'] ?? '')),
            'nif' => trim((string) ($_POST['nif'] ?? '')), 'email' => mb_strtolower(trim((string) ($_POST['email'] ?? ''))),
        ];
        $v = (new Validador($d))->obrigatorio('nome', 'apelido', 'email')
            ->max('nome', 60)->max('apelido', 60)
            ->regex('nome', "/^[\p{L} '\-]+$/u", 'Só letras.')->regex('apelido', "/^[\p{L} '\-]+$/u", 'Só letras.')
            ->regex('telefone', '/^\+?[0-9 ]{9,15}$/', 'Telefone inválido.')
            ->data('data_nascimento')->regex('nif', '/^\d{9}$/', 'O NIF tem 9 algarismos.')
            ->email('email')->max('email', 160);
        $erros = $v->erros();
        $atual = Database::one('SELECT email FROM utilizadores WHERE id = ?', [$id]);
        if (!$erros && $d['email'] !== $atual['email']) {
            if (Database::value('SELECT 1 FROM utilizadores WHERE email = ? AND id <> ?', [$d['email'], $id])) {
                $erros['email'] = 'Já existe uma conta com este email.';
            } elseif (!self::passwordAtualCerta($id, (string) ($_POST['password_email'] ?? ''))) {
                $erros['password_email'] = 'Para mudar o email confirma a palavra-passe atual.';
            }
        }
        if ($erros) {
            $this->voltar($erros, 'perfil');
        }
        Database::query('UPDATE utilizadores SET nome = ?, apelido = ?, telefone = ?, data_nascimento = ?, nif = ?, email = ? WHERE id = ?',
            [$d['nome'], $d['apelido'], $d['telefone'] ?: null, $d['data_nascimento'] ?: null, $d['nif'] ?: null, $d['email'], $id]);
        flash('sucesso', 'Dados pessoais guardados.');
        $this->voltar([], 'perfil');
    }

    /** Mudar palavra-passe: termina as sessões da app noutros dispositivos. */
    public function password(): void
    {
        $this->exigirPost();
        $id = Auth::id();
        $v = (new Validador($_POST))->obrigatorio('nova', 'nova2')->passwordForte('nova')->igual('nova', 'nova2', 'As palavras-passe não coincidem.');
        $erros = $v->erros();
        if (!self::passwordAtualCerta($id, (string) ($_POST['atual'] ?? ''))) {
            $erros['atual'] = 'A palavra-passe atual não está certa.';
        }
        if ($erros) {
            $this->voltar($erros, 'seguranca');
        }
        Database::transacao(function () use ($id) {
            Database::query('UPDATE utilizadores SET password_hash = ? WHERE id = ?', [password_hash((string) $_POST['nova'], PASSWORD_DEFAULT), $id]);
            Database::query('UPDATE refresh_tokens SET revogado_em = UTC_TIMESTAMP() WHERE utilizador_id = ? AND revogado_em IS NULL', [$id]);
        });
        Sessao::regenerar();
        flash('sucesso', 'Palavra-passe alterada. Por segurança, terminámos as sessões da app nos outros dispositivos.');
        $this->voltar([], 'seguranca');
    }

    /** Termina todas as sessões da app (revoga os refresh tokens). */
    public function terminarSessoes(): void
    {
        $this->exigirPost();
        Database::query('UPDATE refresh_tokens SET revogado_em = UTC_TIMESTAMP() WHERE utilizador_id = ? AND revogado_em IS NULL', [Auth::id()]);
        flash('sucesso', 'Sessões da app terminadas em todos os dispositivos.');
        $this->voltar([], 'seguranca');
    }

    /** Adicionar ou editar um viajante guardado (com documento). */
    public function viajante(): void
    {
        $this->exigirPost();
        $id = Auth::id();
        $vid = (int) ($_POST['viajante_id'] ?? 0);
        $d = [
            'nome' => trim((string) ($_POST['v_nome'] ?? '')), 'apelido' => trim((string) ($_POST['v_apelido'] ?? '')),
            'data_nascimento' => trim((string) ($_POST['v_data_nascimento'] ?? '')),
            'documento_tipo' => (string) ($_POST['v_documento_tipo'] ?? ''),
            'documento_numero' => strtoupper(trim((string) ($_POST['v_documento_numero'] ?? ''))),
            'documento_validade' => trim((string) ($_POST['v_documento_validade'] ?? '')),
        ];
        $v = (new Validador($d))->obrigatorio('nome', 'apelido')->max('nome', 60)->max('apelido', 60)
            ->regex('nome', "/^[\p{L} '\-]+$/u", 'Só letras.')->regex('apelido', "/^[\p{L} '\-]+$/u", 'Só letras.')
            ->data('data_nascimento')->emLista('documento_tipo', ['cc', 'passaporte'])->data('documento_validade');
        if ($d['documento_tipo'] === 'cc') {
            $v->regex('documento_numero', '/^\d{8}\s?\d\s?[A-Z0-9]{2}\d$/', 'Formato do CC: 12345678 9 ZZ1');
        } elseif ($d['documento_tipo'] === 'passaporte') {
            $v->regex('documento_numero', '/^[A-Z0-9]{6,9}$/', 'Passaporte: 6 a 9 letras/algarismos.');
        }
        $erros = [];
        foreach ($v->erros() as $k => $m) { $erros["v_$k"] = $m; }
        $total = (int) Database::value('SELECT COUNT(*) FROM viajantes WHERE utilizador_id = ?', [$id]);
        if (!$vid && $total >= 10) {
            $erros['v_nome'] = 'Podes guardar até 10 viajantes.';
        }
        if ($erros) {
            $this->voltar($erros, 'viajantes');
        }
        $eu = !empty($_POST['v_eu_proprio']) ? 1 : 0;
        Database::transacao(function () use ($id, $vid, $d, $eu) {
            if ($eu) {
                Database::query('UPDATE viajantes SET eu_proprio = 0 WHERE utilizador_id = ?', [$id]);
            }
            $vals = [$d['nome'], $d['apelido'], $d['data_nascimento'] ?: null, $d['documento_tipo'] ?: null, $d['documento_numero'] ?: null, $d['documento_validade'] ?: null, $eu];
            if ($vid) {
                // só altera se o viajante for deste utilizador
                Database::query('UPDATE viajantes SET nome=?, apelido=?, data_nascimento=?, documento_tipo=?, documento_numero=?, documento_validade=?, eu_proprio=?
                                  WHERE id = ? AND utilizador_id = ?', array_merge($vals, [$vid, $id]));
            } else {
                Database::query('INSERT INTO viajantes (nome, apelido, data_nascimento, documento_tipo, documento_numero, documento_validade, eu_proprio, utilizador_id)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)', array_merge($vals, [$id]));
            }
        });
        flash('sucesso', $vid ? 'Viajante atualizado.' : 'Viajante guardado.');
        $this->voltar([], 'viajantes');
    }

    public function viajanteApagar(): void
    {
        $this->exigirPost();
        Database::query('DELETE FROM viajantes WHERE id = ? AND utilizador_id = ?', [(int) ($_POST['id'] ?? 0), Auth::id()]);
        flash('sucesso', 'Viajante removido.');
        $this->voltar([], 'viajantes');
    }

    /**
     * Guardar um método de pagamento (SIMULADO).
     * Nunca recebemos o número completo do cartão: só nome, rede, últimos 4 dígitos e validade.
     */
    public function metodo(): void
    {
        $this->exigirPost();
        $id = Auth::id();
        $tipo = (string) ($_POST['m_tipo'] ?? '');
        $d = [
            'tipo' => $tipo, 'alias' => trim((string) ($_POST['m_alias'] ?? '')), 'rede' => (string) ($_POST['m_rede'] ?? ''),
            'ultimos4' => trim((string) ($_POST['m_ultimos4'] ?? '')), 'validade' => trim((string) ($_POST['m_validade'] ?? '')),
            'telemovel' => preg_replace('/\D/', '', (string) ($_POST['m_telemovel'] ?? '')),
        ];
        $v = (new Validador($d))->obrigatorio('tipo', 'alias')->emLista('tipo', ['cartao_simulado', 'mbway_simulado'])->max('alias', 40);
        if ($tipo === 'cartao_simulado') {
            $v->obrigatorio('rede', 'ultimos4', 'validade')->emLista('rede', ['visa', 'mastercard', 'amex', 'outro'])
              ->regex('ultimos4', '/^\d{4}$/', 'Só os últimos 4 algarismos.')
              ->regex('validade', '/^(0[1-9]|1[0-2])\/\d{2}$/', 'Formato MM/AA.');
            if (preg_match('/^(\d{2})\/(\d{2})$/', $d['validade'], $m) && sprintf('20%s-%s', $m[2], $m[1]) < date('Y-m')) {
                $v->regex('validade', '/^$/', 'Este cartão já expirou.');
            }
        } else {
            $v->obrigatorio('telemovel')->regex('telemovel', '/^9\d{8}$/', 'Número de telemóvel português (9 algarismos).');
        }
        $erros = [];
        foreach ($v->erros() as $k => $m) { $erros["m_$k"] = $m; }
        if ((int) Database::value('SELECT COUNT(*) FROM metodos_pagamento WHERE utilizador_id = ?', [$id]) >= 5) {
            $erros['m_alias'] = 'Podes guardar até 5 métodos.';
        }
        if ($erros) {
            $this->voltar($erros, 'pagamentos');
        }
        $mascara = $tipo === 'mbway_simulado' ? substr($d['telemovel'], 0, 1) . '•• ••• ' . substr($d['telemovel'], -3) : null;
        Database::transacao(function () use ($id, $d, $tipo, $mascara) {
            $primeiro = !Database::value('SELECT 1 FROM metodos_pagamento WHERE utilizador_id = ?', [$id]);
            Database::query(
                'INSERT INTO metodos_pagamento (utilizador_id, tipo, alias, rede, ultimos4, validade, telemovel_mascara, predefinido) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$id, $tipo, $d['alias'], $tipo === 'cartao_simulado' ? $d['rede'] : null, $tipo === 'cartao_simulado' ? $d['ultimos4'] : null,
                 $tipo === 'cartao_simulado' ? $d['validade'] : null, $mascara, $primeiro ? 1 : 0]
            );
        });
        flash('sucesso', 'Método de pagamento guardado.');
        $this->voltar([], 'pagamentos');
    }

    public function metodoPredefinido(): void
    {
        $this->exigirPost();
        $id = Auth::id();
        $mid = (int) ($_POST['id'] ?? 0);
        Database::transacao(function () use ($id, $mid) {
            Database::query('UPDATE metodos_pagamento SET predefinido = (id = ?) WHERE utilizador_id = ?', [$mid, $id]);
        });
        $this->voltar([], 'pagamentos');
    }

    public function metodoApagar(): void
    {
        $this->exigirPost();
        Database::query('DELETE FROM metodos_pagamento WHERE id = ? AND utilizador_id = ?', [(int) ($_POST['id'] ?? 0), Auth::id()]);
        flash('sucesso', 'Método removido.');
        $this->voltar([], 'pagamentos');
    }

    /** RGPD: descarregar todos os dados da conta em JSON. */
    public function exportar(): void
    {
        $id = Auth::id();
        $dados = [
            'exportado_em' => gmdate('c'),
            'conta' => Database::one('SELECT nome, apelido, email, telefone, data_nascimento, nif, pontos_saldo, pontos_acumulados, criado_em, ultimo_login FROM utilizadores WHERE id = ?', [$id]),
            'viajantes' => Database::all('SELECT nome, apelido, data_nascimento, documento_tipo, documento_numero, documento_validade FROM viajantes WHERE utilizador_id = ?', [$id]),
            'metodos_pagamento' => Database::all('SELECT tipo, alias, rede, ultimos4, validade, telemovel_mascara FROM metodos_pagamento WHERE utilizador_id = ?', [$id]),
            'reservas' => Database::all('SELECT r.codigo, r.total, r.estado, r.criado_em, v.numero_voo, v.partida FROM reservas r JOIN bilhetes b ON b.reserva_id = r.id JOIN voos v ON v.id = b.voo_id WHERE r.utilizador_id = ? GROUP BY r.id, v.id', [$id]),
            'pontos' => Database::all('SELECT tipo, pontos, descricao, criado_em FROM pontos_movimentos WHERE utilizador_id = ? ORDER BY criado_em', [$id]),
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="os-meus-dados-alentejano-no-ar.json"');
        echo json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Apagar conta (RGPD). As reservas têm de ser mantidas por obrigação fiscal, por isso a conta é ANONIMIZADA:
     * dados pessoais apagados, viajantes/métodos/logins sociais/tokens removidos, conta desativada.
     */
    public function apagar(): void
    {
        $this->exigirPost();
        $id = Auth::id();
        $erros = [];
        if (trim((string) ($_POST['confirmar'] ?? '')) !== 'APAGAR') {
            $erros['confirmar'] = 'Escreve APAGAR para confirmar.';
        }
        if (!self::passwordAtualCerta($id, (string) ($_POST['password_apagar'] ?? ''))) {
            $erros['password_apagar'] = 'Palavra-passe incorreta.';
        }
        if ($erros) {
            $this->voltar($erros, 'apagar');
        }
        Database::transacao(function () use ($id) {
            Database::query('DELETE FROM viajantes WHERE utilizador_id = ?', [$id]);
            Database::query('DELETE FROM metodos_pagamento WHERE utilizador_id = ?', [$id]);
            Database::query('DELETE FROM refresh_tokens WHERE utilizador_id = ?', [$id]);
            Database::query("UPDATE resgates SET estado = 'expirado' WHERE utilizador_id = ? AND estado = 'ativo'", [$id]);
            Database::query(
                "UPDATE utilizadores SET nome = 'Conta', apelido = 'apagada', email = CONCAT('apagado-', id, '@anonimo.invalid'),
                        telefone = NULL, data_nascimento = NULL, nif = NULL, password_hash = ?, pontos_saldo = 0, ativo = 0
                  WHERE id = ?",
                [password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $id]
            );
            Database::query("UPDATE reservas SET nome_contacto = 'Conta apagada', email_contacto = CONCAT('apagado-', ?, '@anonimo.invalid'), telefone_contacto = NULL
                              WHERE utilizador_id = ?", [$id, $id]);
        });
        Auth::sair();
        Sessao::iniciar();
        flash('info', 'A tua conta foi apagada. Obrigado por teres voado connosco.');
        redirecionar(url());
    }
}
