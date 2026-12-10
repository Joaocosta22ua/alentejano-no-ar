<?php
/** Módulo RESERVAS: comprar bilhetes (com ou sem conta), gerir reserva e cartão de embarque. */
require_once __DIR__ . '/ReservaService.php';

class ReservasController extends Controller
{
    /** Passo único de compra: lugares + passageiros + contacto + pagamento. */
    public function nova(): void
    {
        $vooId = (int) ($_GET['voo'] ?? $_POST['voo'] ?? 0);
        $classeCod = strtoupper((string) ($_GET['classe'] ?? $_POST['classe'] ?? 'ECO'));
        $numPax = (int) ($_GET['passageiros'] ?? $_POST['passageiros'] ?? 1);
        $classeId = ReservaService::CLASSES[$classeCod] ?? null;

        if (!$vooId || !$classeId || $numPax < 1 || $numPax > 9) {
            erro_http(404);
        }
        $voo = ReservaService::vooParaVenda($vooId, $classeId);
        if (!$voo) {
            flash('aviso', 'Esse voo já não está disponível. Escolhe outro.');
            redirecionar(url('voos', 'pesquisar'));
        }
        if ((int) $voo['livres'] < $numPax) {
            flash('aviso', 'Já não há lugares suficientes nesse voo para ' . $numPax . ' passageiros.');
            redirecionar(url('voos', 'pesquisar'));
        }

        $u = Auth::utilizador();
        $clienteId = ($u && $u['role'] === 'cliente') ? (int) $u['id'] : null;
        $nivel = ReservaService::nivel($clienteId);
        $calc = ReservaService::calcular($voo, $numPax, $nivel);
        $erros = [];
        $passageiros = $_POST['p'] ?? [];
        $contacto = [
            'nome'     => trim((string) ($_POST['contacto_nome'] ?? ($u ? $u['nome'] . ' ' . $u['apelido'] : ''))),
            'email'    => mb_strtolower(trim((string) ($_POST['contacto_email'] ?? ($u['email'] ?? '')))),
            'telefone' => trim((string) ($_POST['contacto_telefone'] ?? '')),
        ];
        $metodo = (string) ($_POST['metodo'] ?? 'cartao_simulado');
        $codigoDesconto = strtoupper(trim((string) ($_POST['codigo_desconto'] ?? '')));

        // Dados guardados nas definições (viajantes e métodos de pagamento) para preencher mais depressa
        $viajantes = $clienteId ? Database::all('SELECT * FROM viajantes WHERE utilizador_id = ? ORDER BY eu_proprio DESC, nome', [$clienteId]) : [];
        $metodos = $clienteId ? Database::all('SELECT * FROM metodos_pagamento WHERE utilizador_id = ? ORDER BY predefinido DESC, criado_em', [$clienteId]) : [];
        $codigosAtivos = $clienteId ? Database::all(
            "SELECT s.codigo, r.nome FROM resgates s JOIN recompensas r ON r.id = s.recompensa_id
              WHERE s.utilizador_id = ? AND s.estado = 'ativo' AND r.tipo IN ('desconto_valor','desconto_percent','voo')
                AND (s.expira_em IS NULL OR s.expira_em > UTC_TIMESTAMP())", [$clienteId]) : [];
        if (!metodo_post() && $metodos) {
            $metodo = $metodos[0]['tipo'];
        }

        if (metodo_post()) {
            [$limpos, $erros] = ReservaService::validarPassageiros(is_array($passageiros) ? $passageiros : [], $numPax);
            $vc = (new Validador($contacto + ['aceito' => isset($_POST['aceito']) ? '1' : '']))
                ->obrigatorio('nome', 'email', 'aceito')
                ->max('nome', 120)
                ->email('email')
                ->regex('telefone', '/^\+?[0-9 ]{9,15}$/', 'Telefone inválido.');
            foreach ($vc->erros() as $k => $m) {
                $erros["contacto_$k"] = $m;
            }
            if (!in_array($metodo, ['cartao_simulado', 'mbway_simulado'], true)) {
                $erros['metodo'] = 'Escolhe um método de pagamento.';
            }

            if (!$erros) {
                try {
                    $res = ReservaService::criar($vooId, $classeId, $limpos, $contacto, $metodo, $clienteId, 'web', $codigoDesconto ?: null);
                    $_SESSION['reservas_acesso'][] = $res['id'];   // quem comprou sem conta pode ver logo a reserva
                    $_SESSION['animar_reserva'] = $res['id'];      // a página seguinte mostra a animação do voo
                    flash('sucesso', "Reserva confirmada. Código {$res['codigo']}." .
                        ($res['pontos'] ? " Ganhaste {$res['pontos']} pontos." : ''));
                    redirecionar(url('reservas', 'ver', ['id' => $res['id']]));
                } catch (ErroNegocio $e) {
                    $erros['geral'] = $e->getMessage();
                }
            }
        }

        $lugares = ReservaService::mapaLugares($vooId);
        $this->render('nova', compact('voo', 'numPax', 'calc', 'nivel', 'u', 'erros', 'passageiros', 'contacto', 'metodo', 'lugares', 'classeCod',
                                      'viajantes', 'metodos', 'codigosAtivos', 'codigoDesconto'),
            'Reservar ' . $voo['origem_iata'] . ' → ' . $voo['destino_iata']);
    }

    /**
     * Pré-visualização de um código de desconto (pedido AJAX com CSRF, responde em JSON).
     * POST: voo, classe, passageiros, codigo
     */
    public function codigo(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!metodo_post()) {
            http_response_code(405);
            exit(json_encode(['erro' => 'Método inválido.']));
        }
        $u = Auth::utilizador();
        $clienteId = ($u && $u['role'] === 'cliente') ? (int) $u['id'] : null;
        $classeId = ReservaService::CLASSES[strtoupper((string) ($_POST['classe'] ?? ''))] ?? 1;
        $n = max(1, min(9, (int) ($_POST['passageiros'] ?? 1)));
        $voo = ReservaService::vooParaVenda((int) ($_POST['voo'] ?? 0), $classeId);
        if (!$voo) {
            exit(json_encode(['erro' => 'Voo indisponível.']));
        }
        $calc = ReservaService::calcular($voo, $n, ReservaService::nivel($clienteId));
        try {
            $v = ReservaService::avaliarCodigo($clienteId, (string) ($_POST['codigo'] ?? ''), $voo, $n, $calc['total']);
            echo json_encode(['ok' => true, 'descricao' => $v['descricao'], 'desconto' => $v['desconto'],
                              'total' => round($calc['total'] - $v['desconto'], 2)], JSON_UNESCAPED_UNICODE);
        } catch (ErroNegocio $e) {
            echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    /** Formulário "Gerir reserva" (código + apelido). */
    public function gerir(): void
    {
        $erro = null;
        if (metodo_post()) {
            $codigo = strtoupper(trim((string) ($_POST['codigo'] ?? '')));
            $apelido = trim((string) ($_POST['apelido'] ?? ''));
            $v = (new Validador(['codigo' => $codigo, 'apelido' => $apelido]))
                ->obrigatorio('codigo', 'apelido')
                ->regex('codigo', '/^[A-Z0-9]{6}$/', 'O código tem 6 caracteres.');
            if ($v->falhou()) {
                $erro = implode(' ', $v->erros());
            } elseif (Auth::bloqueado('reserva:' . $codigo)) {
                $erro = 'Demasiadas tentativas. Tenta daqui a 15 minutos.';
            } else {
                $id = ReservaService::procurarPorCodigo($codigo, $apelido);
                Auth::registarTentativa('reserva:' . $codigo, $id !== null);
                if ($id) {
                    $_SESSION['reservas_acesso'][] = $id;
                    redirecionar(url('reservas', 'ver', ['id' => $id]));
                }
                $erro = 'Não encontrámos nenhuma reserva com esses dados.';
            }
            guardar_old($_POST);
        }
        $this->render('gerir', compact('erro'), 'Gerir reserva');
        limpar_old();
    }

    public function ver(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $r = $this->reservaPermitida($id);
        // A animação de "voo comprado" só aparece uma vez, logo a seguir à compra
        $animar = ($_SESSION['animar_reserva'] ?? null) === $id;
        unset($_SESSION['animar_reserva']);
        $this->render('ver', ['r' => $r, 'animar' => $animar], 'Reserva ' . $r['codigo']);
    }

    /** Cartão de embarque de um bilhete. */
    public function embarque(): void
    {
        $bilheteId = (int) ($_GET['bilhete'] ?? 0);
        $reservaId = (int) Database::value('SELECT reserva_id FROM bilhetes WHERE id = ?', [$bilheteId]);
        $r = $this->reservaPermitida($reservaId);
        $b = null;
        foreach ($r['bilhetes'] as $x) {
            if ((int) $x['id'] === $bilheteId) {
                $b = $x;
            }
        }
        if (!$b || $b['estado'] === 'cancelado') {
            erro_http(404);
        }
        $this->render('embarque', ['r' => $r, 'b' => $b], 'Cartão de embarque');
    }

    /** Só o dono da reserva, quem a desbloqueou com código+apelido nesta sessão, ou um admin. */
    private function reservaPermitida(int $id): array
    {
        $r = $id ? ReservaService::detalhe($id) : null;
        if (!$r) {
            erro_http(404);
        }
        $permitido = Auth::isAdmin()
            || ($r['utilizador_id'] !== null && (int) $r['utilizador_id'] === Auth::id())
            || in_array($id, $_SESSION['reservas_acesso'] ?? [], true);
        if (!$permitido) {
            erro_http(404);   // 404 e não 403: não revela que a reserva existe
        }
        return $r;
    }
}
