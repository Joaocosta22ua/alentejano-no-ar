<?php
/**
 * Módulo ADMIN: back-office (só administradores).
 * Painel, voos, frota, loja de bordo (produtos/stock), encomendas de bordo, cartões NFC, clientes e auditoria.
 */
require_once __DIR__ . '/../reservas/ReservaService.php';

class AdminController extends Controller
{
    private const ESTADOS_VOO = ['agendado', 'embarque', 'em_voo', 'aterrado', 'atrasado', 'cancelado'];
    private const POR_PAGINA = 25;

    public function __construct(string $modulo)
    {
        parent::__construct($modulo);
        Auth::exigirAdmin();
    }

    protected function render(string $nome, array $dados = [], string $titulo = '', string $layout = 'admin'): void
    {
        parent::render($nome, $dados + ['seccao' => $dados['seccao'] ?? $nome], $titulo, $layout);
    }

    // ------------------------------------------------------------------ PAINEL
    public function index(): void
    {
        $kpi = Database::one(
            "SELECT
               (SELECT COUNT(*) FROM voos WHERE DATE(partida) = UTC_DATE())                                    AS voos_hoje,
               (SELECT COUNT(*) FROM voos WHERE estado = 'em_voo')                                             AS em_voo,
               (SELECT COUNT(*) FROM bilhetes WHERE estado <> 'cancelado' AND criado_em > UTC_TIMESTAMP() - INTERVAL 30 DAY) AS bilhetes_30d,
               (SELECT COALESCE(SUM(total),0) FROM reservas WHERE estado = 'confirmada' AND criado_em > UTC_TIMESTAMP() - INTERVAL 30 DAY) AS receita_30d,
               (SELECT COUNT(*) FROM utilizadores WHERE role = 'cliente')                                      AS clientes,
               (SELECT COALESCE(SUM(total),0) FROM encomendas_bordo WHERE estado IN ('paga','entregue') AND criado_em > UTC_TIMESTAMP() - INTERVAL 30 DAY) AS bordo_30d"
        );
        $proximos = Database::all(
            "SELECT * FROM vw_ocupacao_voos
              WHERE partida BETWEEN UTC_TIMESTAMP() - INTERVAL 3 HOUR AND UTC_TIMESTAMP() + INTERVAL 48 HOUR
                 OR estado = 'em_voo'
              ORDER BY partida LIMIT 15"
        );
        // Vendas por dia (últimos 14 dias) para o gráfico
        $vendas = Database::all(
            "SELECT DATE(criado_em) AS dia, COUNT(*) AS reservas, SUM(total) AS receita
               FROM reservas WHERE estado = 'confirmada' AND criado_em >= UTC_DATE() - INTERVAL 13 DAY
              GROUP BY DATE(criado_em) ORDER BY dia"
        );
        $this->render('index', compact('kpi', 'proximos', 'vendas') + ['seccao' => 'painel'], 'Painel');
    }

    // ------------------------------------------------------------------ VOOS
    public function voos(): void
    {
        $f = [
            'data'   => trim((string) ($_GET['data'] ?? '')),
            'origem' => strtoupper(trim((string) ($_GET['origem'] ?? ''))),
            'destino'=> strtoupper(trim((string) ($_GET['destino'] ?? ''))),
            'estado' => trim((string) ($_GET['estado'] ?? '')),
            'num'    => strtoupper(trim((string) ($_GET['num'] ?? ''))),
        ];
        $where = [];
        $params = [];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['data'])) { $where[] = 'DATE(partida) = ?'; $params[] = $f['data']; }
        if (preg_match('/^[A-Z]{3}$/', $f['origem']))       { $where[] = 'origem = ?';       $params[] = $f['origem']; }
        if (preg_match('/^[A-Z]{3}$/', $f['destino']))      { $where[] = 'destino = ?';      $params[] = $f['destino']; }
        if (in_array($f['estado'], self::ESTADOS_VOO, true)){ $where[] = 'estado = ?';       $params[] = $f['estado']; }
        if (preg_match('/^AN\d{1,4}$/', $f['num']))         { $where[] = 'numero_voo = ?';   $params[] = $f['num']; }
        if (!$where) { $where[] = 'partida >= UTC_TIMESTAMP() - INTERVAL 1 DAY'; }

        $pagina = max(1, (int) ($_GET['p'] ?? 1));
        $sqlWhere = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM vw_ocupacao_voos WHERE $sqlWhere", $params);
        $voos = Database::all(
            "SELECT * FROM vw_ocupacao_voos WHERE $sqlWhere ORDER BY partida LIMIT " . self::POR_PAGINA . ' OFFSET ' . (($pagina - 1) * self::POR_PAGINA),
            $params
        );
        $aeroportos = Database::all('SELECT codigo_iata, cidade FROM aeroportos ORDER BY cidade');
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $this->render('voos', compact('voos', 'f', 'aeroportos', 'pagina', 'paginas', 'total') + ['estados' => self::ESTADOS_VOO], 'Voos');
    }

    public function voo(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $voo = Database::one('SELECT * FROM vw_ocupacao_voos WHERE voo_id = ?', [$id]);
        if (!$voo) {
            erro_http(404);
        }
        $extra = Database::one('SELECT v.porta, v.distancia_km, v.aviao_id, a.nome AS aviao_nome FROM voos v JOIN avioes a ON a.id = v.aviao_id WHERE v.id = ?', [$id]);
        $porClasse = Database::all(
            "SELECT c.nome, t.preco,
                    (SELECT COUNT(*) FROM lugares l WHERE l.aviao_id = ? AND l.classe_id = c.id) AS lugares,
                    (SELECT COUNT(*) FROM bilhetes b WHERE b.voo_id = ? AND b.classe_id = c.id AND b.estado <> 'cancelado') AS vendidos
               FROM tarifas_voo t JOIN classes c ON c.id = t.classe_id
              WHERE t.voo_id = ? ORDER BY c.ordem",
            [$extra['aviao_id'], $id, $id]
        );
        $passageiros = Database::all(
            "SELECT b.id, b.nome, b.apelido, b.estado, b.tipo_passageiro, CONCAT(l.fila, l.letra) AS lugar, c.codigo AS classe,
                    r.codigo AS reserva, r.utilizador_id
               FROM bilhetes b JOIN reservas r ON r.id = b.reserva_id JOIN classes c ON c.id = b.classe_id
               LEFT JOIN lugares l ON l.id = b.lugar_id
              WHERE b.voo_id = ? AND b.estado <> 'cancelado'
              ORDER BY l.fila, l.letra",
            [$id]
        );
        $encomendas = Database::all(
            "SELECT e.*, u.nome, u.apelido,
                    (SELECT GROUP_CONCAT(CONCAT(i.quantidade, '× ', p.nome) SEPARATOR ', ')
                       FROM encomenda_bordo_itens i JOIN produtos_bordo p ON p.id = i.produto_id WHERE i.encomenda_id = e.id) AS itens
               FROM encomendas_bordo e JOIN utilizadores u ON u.id = e.utilizador_id
              WHERE e.voo_id = ? ORDER BY e.criado_em DESC",
            [$id]
        );
        $lugares = ReservaService::mapaLugares($id);
        $this->render('voo', compact('voo', 'extra', 'porClasse', 'passageiros', 'encomendas', 'lugares') + ['estados' => self::ESTADOS_VOO, 'seccao' => 'voos'],
            'Voo ' . $voo['numero_voo']);
    }

    /** Muda estado e porta de um voo (ex.: forçar 'em_voo' para a demonstração da loja de bordo). */
    public function vooAtualizar(): void
    {
        if (!metodo_post()) {
            erro_http(404);
        }
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        $porta = strtoupper(trim((string) ($_POST['porta'] ?? '')));
        $antes = Database::one('SELECT estado, porta FROM voos WHERE id = ?', [$id]);
        if (!$antes || !in_array($estado, self::ESTADOS_VOO, true) || ($porta !== '' && !preg_match('/^[A-Z]\d{1,3}$/', $porta))) {
            flash('erro', 'Dados inválidos.');
            redirecionar(url('admin', 'voo', ['id' => $id]));
        }
        Database::query('UPDATE voos SET estado = ?, porta = ? WHERE id = ?', [$estado, $porta ?: null, $id]);
        Auth::auditar('voo.atualizar', 'voos', $id, ['antes' => $antes, 'depois' => ['estado' => $estado, 'porta' => $porta]]);
        flash('sucesso', 'Voo atualizado.' . ($estado === 'em_voo' ? ' A loja de bordo está aberta na app.' : ''));
        redirecionar(url('admin', 'voo', ['id' => $id]));
    }

    public function vooNovo(): void
    {
        $erros = [];
        $aeroportos = Database::all('SELECT id, codigo_iata, cidade FROM aeroportos WHERE ativo = 1 ORDER BY cidade');
        $avioes = Database::all("SELECT id, matricula, nome, modelo FROM avioes WHERE estado = 'ativo' ORDER BY modelo, matricula");
        $d = [
            'numero_voo' => strtoupper(trim((string) ($_POST['numero_voo'] ?? ''))),
            'origem_id'  => (string) ($_POST['origem_id'] ?? ''),
            'destino_id' => (string) ($_POST['destino_id'] ?? ''),
            'aviao_id'   => (string) ($_POST['aviao_id'] ?? ''),
            'partida'    => (string) ($_POST['partida'] ?? ''),     // hora UTC (datetime-local)
            'duracao'    => (string) ($_POST['duracao'] ?? ''),     // minutos
            'porta'      => strtoupper(trim((string) ($_POST['porta'] ?? ''))),
            'preco_eco'  => (string) ($_POST['preco_eco'] ?? ''),
            'preco_exe'  => (string) ($_POST['preco_exe'] ?? ''),
            'preco_pri'  => (string) ($_POST['preco_pri'] ?? ''),
        ];

        if (metodo_post()) {
            $v = (new Validador($d))
                ->obrigatorio('numero_voo', 'origem_id', 'destino_id', 'aviao_id', 'partida', 'duracao', 'preco_eco')
                ->regex('numero_voo', '/^AN\d{1,4}$/', 'Formato: AN seguido de 1 a 4 algarismos.')
                ->inteiro('origem_id', 1)->inteiro('destino_id', 1)->inteiro('aviao_id', 1)
                ->data('partida', 'Y-m-d\TH:i')
                ->inteiro('duracao', 20, 1200)
                ->regex('porta', '/^[A-Z]\d{1,3}$/', 'Ex.: B12')
                ->regex('preco_eco', '/^\d{1,5}(\.\d{1,2})?$/', 'Preço inválido.')
                ->regex('preco_exe', '/^\d{1,5}(\.\d{1,2})?$/', 'Preço inválido.')
                ->regex('preco_pri', '/^\d{1,5}(\.\d{1,2})?$/', 'Preço inválido.');
            $erros = $v->erros();
            if (!$erros && $d['origem_id'] === $d['destino_id']) {
                $erros['destino_id'] = 'O destino tem de ser diferente da origem.';
            }
            if (!$erros && strtotime($d['partida']) < time()) {
                $erros['partida'] = 'A partida tem de ser no futuro.';
            }

            if (!$erros) {
                $partida = date('Y-m-d H:i:s', strtotime($d['partida']));
                $chegada = date('Y-m-d H:i:s', strtotime($d['partida']) + (int) $d['duracao'] * 60);
                // O avião não pode ter outro voo sobreposto
                $conflito = Database::value(
                    "SELECT numero_voo FROM voos WHERE aviao_id = ? AND estado <> 'cancelado'
                      AND partida < ? + INTERVAL 45 MINUTE AND chegada + INTERVAL 45 MINUTE > ? LIMIT 1",
                    [$d['aviao_id'], $chegada, $partida]
                );
                if ($conflito) {
                    $erros['aviao_id'] = "Este avião já tem o voo $conflito nesse horário.";
                }
            }

            if (!$erros) {
                try {
                    $id = Database::transacao(function () use ($d, $partida, $chegada) {
                        $o = Database::one('SELECT latitude, longitude FROM aeroportos WHERE id = ?', [$d['origem_id']]);
                        $de = Database::one('SELECT latitude, longitude FROM aeroportos WHERE id = ?', [$d['destino_id']]);
                        $km = self::distanciaKm((float) $o['latitude'], (float) $o['longitude'], (float) $de['latitude'], (float) $de['longitude']);
                        Database::query(
                            'INSERT INTO voos (numero_voo, origem_id, destino_id, aviao_id, partida, chegada, distancia_km, porta)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                            [$d['numero_voo'], $d['origem_id'], $d['destino_id'], $d['aviao_id'], $partida, $chegada, $km, $d['porta'] ?: null]
                        );
                        $id = Database::lastId();
                        // Tarifas só para as classes que o avião tem
                        $classes = Database::all('SELECT DISTINCT classe_id FROM lugares WHERE aviao_id = ?', [$d['aviao_id']]);
                        $precos = [1 => $d['preco_eco'], 2 => $d['preco_exe'], 3 => $d['preco_pri']];
                        foreach ($classes as $c) {
                            $preco = $precos[(int) $c['classe_id']] ?: round((float) $d['preco_eco'] * [1 => 1, 2 => 2.6, 3 => 5.2][(int) $c['classe_id']], 2);
                            Database::query('INSERT INTO tarifas_voo (voo_id, classe_id, preco) VALUES (?, ?, ?)', [$id, $c['classe_id'], $preco]);
                        }
                        return $id;
                    });
                    Auth::auditar('voo.criar', 'voos', $id, $d);
                    flash('sucesso', "Voo {$d['numero_voo']} criado.");
                    redirecionar(url('admin', 'voo', ['id' => $id]));
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $erros['numero_voo'] = 'Já existe um voo com este número nesta hora.';
                    } else {
                        throw $e;
                    }
                }
            }
        }
        $this->render('voo_novo', compact('erros', 'd', 'aeroportos', 'avioes') + ['seccao' => 'voos'], 'Novo voo');
    }

    /** Tripulação marca uma encomenda de bordo como entregue. */
    public function encomendaEntregue(): void
    {
        if (!metodo_post()) {
            erro_http(404);
        }
        $id = (int) ($_POST['id'] ?? 0);
        $vooId = (int) Database::value('SELECT voo_id FROM encomendas_bordo WHERE id = ?', [$id]);
        Database::query("UPDATE encomendas_bordo SET estado = 'entregue', pago_em = COALESCE(pago_em, UTC_TIMESTAMP()) WHERE id = ? AND estado IN ('pendente','paga')", [$id]);
        Auth::auditar('bordo.entregue', 'encomendas_bordo', $id);
        flash('sucesso', 'Encomenda marcada como entregue.');
        redirecionar(url('admin', 'voo', ['id' => $vooId]) . '#encomendas');
    }

    // ------------------------------------------------------------------ FROTA
    public function frota(): void
    {
        $avioes = Database::all(
            "SELECT a.*, COUNT(l.id) AS lugares,
                    (SELECT COUNT(*) FROM voos v WHERE v.aviao_id = a.id AND v.partida > UTC_TIMESTAMP() AND v.estado <> 'cancelado') AS voos_futuros,
                    (SELECT CONCAT(v.numero_voo, ' · ', DATE_FORMAT(v.partida, '%d/%m %H:%i')) FROM voos v
                      WHERE v.aviao_id = a.id AND v.partida > UTC_TIMESTAMP() AND v.estado <> 'cancelado' ORDER BY v.partida LIMIT 1) AS proximo_voo
               FROM avioes a LEFT JOIN lugares l ON l.aviao_id = a.id
              GROUP BY a.id ORDER BY a.modelo, a.matricula"
        );
        $this->render('frota', compact('avioes'), 'Frota');
    }

    public function aviaoAtualizar(): void
    {
        if (!metodo_post()) {
            erro_http(404);
        }
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        $obs = trim((string) ($_POST['observacoes'] ?? ''));
        if (!in_array($estado, ['ativo', 'manutencao', 'inativo'], true) || mb_strlen($obs) > 1000) {
            flash('erro', 'Dados inválidos.');
            redirecionar(url('admin', 'frota'));
        }
        Database::query('UPDATE avioes SET estado = ?, observacoes = ? WHERE id = ?', [$estado, $obs ?: null, $id]);
        Auth::auditar('aviao.atualizar', 'avioes', $id, ['estado' => $estado]);
        flash('sucesso', 'Avião atualizado.');
        redirecionar(url('admin', 'frota'));
    }

    // ------------------------------------------------------------------ LOJA DE BORDO (produtos e stock)
    private const CATEGORIAS = [
        'refeicoes' => 'Refeições', 'snacks' => 'Snacks', 'bebidas' => 'Bebidas',
        'bebidas_alcoolicas' => 'Bebidas alcoólicas', 'duty_free' => 'Duty free', 'conforto' => 'Conforto',
    ];

    public function produtos(): void
    {
        $f = [
            'cat'    => (string) ($_GET['cat'] ?? ''),
            'filtro' => (string) ($_GET['filtro'] ?? ''),   // '', 'baixo', 'esgotado', 'inativo'
            'q'      => trim((string) ($_GET['q'] ?? '')),
        ];
        $where = ['1 = 1'];
        $params = [];
        if (isset(self::CATEGORIAS[$f['cat']])) {
            $where[] = 'p.categoria = ?';
            $params[] = $f['cat'];
        }
        if ($f['filtro'] === 'baixo') {
            $where[] = 'p.stock > 0 AND p.stock <= p.stock_alerta';
        } elseif ($f['filtro'] === 'esgotado') {
            $where[] = 'p.stock = 0';
        } elseif ($f['filtro'] === 'inativo') {
            $where[] = 'p.ativo = 0';
        }
        if ($f['q'] !== '') {
            $where[] = 'p.nome LIKE ?';
            $params[] = '%' . str_replace(['%', '_'], ['\%', '\_'], $f['q']) . '%';
        }
        $produtos = Database::all(
            "SELECT p.*, n.nome AS nivel,
                    (SELECT COALESCE(SUM(i.quantidade), 0) FROM encomenda_bordo_itens i JOIN encomendas_bordo e ON e.id = i.encomenda_id
                      WHERE i.produto_id = p.id AND e.estado <> 'cancelada' AND e.criado_em > UTC_TIMESTAMP() - INTERVAL 30 DAY) AS vendidos_30d
               FROM produtos_bordo p LEFT JOIN niveis n ON n.id = p.nivel_minimo_id
              WHERE " . implode(' AND ', $where) . "
              ORDER BY FIELD(p.categoria, 'refeicoes','snacks','bebidas','bebidas_alcoolicas','duty_free','conforto'), p.nome",
            $params
        );
        $resumo = Database::one(
            "SELECT COUNT(*) AS total, SUM(ativo = 1) AS ativos,
                    SUM(stock = 0) AS esgotados, SUM(stock > 0 AND stock <= stock_alerta) AS baixos,
                    COALESCE(SUM(stock * preco), 0) AS valor_stock
               FROM produtos_bordo"
        );
        $movimentos = Database::all(
            'SELECT m.*, p.nome AS produto, u.email
               FROM movimentos_stock m JOIN produtos_bordo p ON p.id = m.produto_id LEFT JOIN utilizadores u ON u.id = m.utilizador_id
              ORDER BY m.criado_em DESC, m.id DESC LIMIT 15'
        );
        $categorias = self::CATEGORIAS;
        $this->render('produtos', compact('produtos', 'resumo', 'movimentos', 'categorias', 'f') + ['seccao' => 'produtos'], 'Loja de bordo');
    }

    /** Criar (sem id) ou editar (com id) um produto. */
    public function produto(): void
    {
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $produto = $id ? Database::one('SELECT * FROM produtos_bordo WHERE id = ?', [$id]) : null;
        if ($id && !$produto) {
            erro_http(404);
        }
        $erros = [];
        if (metodo_post()) {
            $d = [
                'nome'            => trim((string) ($_POST['nome'] ?? '')),
                'descricao'       => trim((string) ($_POST['descricao'] ?? '')),
                'categoria'       => (string) ($_POST['categoria'] ?? ''),
                'preco'           => str_replace(',', '.', trim((string) ($_POST['preco'] ?? ''))),
                'stock_alerta'    => trim((string) ($_POST['stock_alerta'] ?? '10')),
                'nivel_minimo_id' => (string) ($_POST['nivel_minimo_id'] ?? ''),
                'maiores_18'      => isset($_POST['maiores_18']) ? '1' : '0',
                'ativo'           => isset($_POST['ativo']) ? '1' : '0',
            ];
            if (!$id) {
                $d['stock'] = trim((string) ($_POST['stock'] ?? '0'));
            }
            $niveis = array_map('strval', array_column(Database::all('SELECT id FROM niveis'), 'id'));
            $v = (new Validador($d))->obrigatorio('nome', 'categoria', 'preco')
                ->max('nome', 100)->max('descricao', 255)
                ->emLista('categoria', array_keys(self::CATEGORIAS))
                ->regex('preco', '/^\d{1,5}(\.\d{1,2})?$/', 'Preço inválido (ex.: 4.50).')
                ->inteiro('stock_alerta', 0, 9999)
                ->emLista('nivel_minimo_id', $niveis);
            if (!$id) {
                $v->obrigatorio('stock')->inteiro('stock', 0, 99999);
            }
            $erros = $v->erros();
            if (!$erros) {
                $vals = [$d['nome'], $d['descricao'] ?: null, $d['categoria'], $d['preco'], (int) $d['stock_alerta'],
                         $d['nivel_minimo_id'] !== '' ? (int) $d['nivel_minimo_id'] : null, (int) $d['maiores_18'], (int) $d['ativo']];
                if ($id) {
                    Database::query('UPDATE produtos_bordo SET nome = ?, descricao = ?, categoria = ?, preco = ?, stock_alerta = ?,
                                            nivel_minimo_id = ?, maiores_18 = ?, ativo = ? WHERE id = ?', [...$vals, $id]);
                    Auth::auditar('produto.editar', 'produtos_bordo', $id, ['nome' => $d['nome'], 'preco' => $d['preco']]);
                    flash('sucesso', 'Produto atualizado.');
                } else {
                    $stock = (int) $d['stock'];
                    $id = Database::transacao(function () use ($vals, $stock) {
                        Database::query('INSERT INTO produtos_bordo (nome, descricao, categoria, preco, stock_alerta, nivel_minimo_id, maiores_18, ativo, stock)
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$vals, $stock]);
                        $novo = Database::lastId();
                        if ($stock > 0) {
                            Database::query("INSERT INTO movimentos_stock (produto_id, quantidade, motivo, utilizador_id, nota, stock_final)
                                             VALUES (?, ?, 'reposicao', ?, 'Stock inicial', ?)", [$novo, $stock, Auth::id(), $stock]);
                        }
                        return $novo;
                    });
                    Auth::auditar('produto.criar', 'produtos_bordo', $id, ['nome' => $d['nome']]);
                    flash('sucesso', 'Produto criado.');
                }
                redirecionar(url('admin', 'produtos'));
            }
            guardar_old($d);
        }
        $niveis = Database::all('SELECT id, nome FROM niveis ORDER BY pontos_minimos');
        $historico = $id ? Database::all(
            'SELECT m.*, u.email FROM movimentos_stock m LEFT JOIN utilizadores u ON u.id = m.utilizador_id
              WHERE m.produto_id = ? ORDER BY m.criado_em DESC, m.id DESC LIMIT 30', [$id]) : [];
        $categorias = self::CATEGORIAS;
        $this->render('produto', compact('produto', 'erros', 'niveis', 'historico', 'categorias') + ['seccao' => 'produtos'],
            $produto ? 'Editar produto' : 'Novo produto');
        limpar_old();
    }

    /** Repor (somar) ou definir o stock de um produto, com registo do movimento. */
    public function produtoStock(): void
    {
        if (!metodo_post()) {
            erro_http(404);
        }
        $id = (int) ($_POST['id'] ?? 0);
        $modo = (string) ($_POST['modo'] ?? 'repor');
        $qtd = filter_var($_POST['quantidade'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99999]]);
        $nota = mb_substr(trim((string) ($_POST['nota'] ?? '')), 0, 160);
        $voltar = ($_POST['voltar'] ?? '') === 'produto' ? url('admin', 'produto', ['id' => $id]) : url('admin', 'produtos');
        if ($qtd === false || !in_array($modo, ['repor', 'definir'], true) || ($modo === 'repor' && $qtd === 0)) {
            flash('erro', 'Quantidade inválida.');
            redirecionar($voltar);
        }
        try {
            $final = Database::transacao(function () use ($id, $modo, $qtd, $nota) {
                $p = Database::one('SELECT id, stock FROM produtos_bordo WHERE id = ? FOR UPDATE', [$id]);
                if (!$p) {
                    throw new ErroNegocio('Produto não encontrado.');
                }
                $atual = (int) $p['stock'];
                $novo = $modo === 'repor' ? $atual + $qtd : $qtd;
                $delta = $novo - $atual;
                if ($delta === 0) {
                    return $novo;
                }
                Database::query('UPDATE produtos_bordo SET stock = ? WHERE id = ?', [$novo, $id]);
                Database::query('INSERT INTO movimentos_stock (produto_id, quantidade, motivo, utilizador_id, nota, stock_final) VALUES (?, ?, ?, ?, ?, ?)',
                    [$id, $delta, $modo === 'repor' ? 'reposicao' : 'ajuste', Auth::id(), $nota ?: null, $novo]);
                return $novo;
            });
            Auth::auditar('produto.stock', 'produtos_bordo', $id, ['modo' => $modo, 'quantidade' => $qtd, 'stock_final' => $final]);
            flash('sucesso', "Stock atualizado: agora há $final unidades.");
        } catch (ErroNegocio $e) {
            flash('erro', $e->getMessage());
        }
        redirecionar($voltar);
    }

    public function produtoAtivo(): void
    {
        if (!metodo_post()) {
            erro_http(404);
        }
        $id = (int) ($_POST['id'] ?? 0);
        Database::query('UPDATE produtos_bordo SET ativo = 1 - ativo WHERE id = ?', [$id]);
        Auth::auditar('produto.ativo', 'produtos_bordo', $id);
        redirecionar(url('admin', 'produtos'));
    }

    /** Cancela uma encomenda de bordo: devolve o stock e, se foi paga por NFC, o saldo do cartão. */
    public function encomendaCancelar(): void
    {
        if (!metodo_post()) {
            erro_http(404);
        }
        $id = (int) ($_POST['id'] ?? 0);
        $vooId = (int) Database::value('SELECT voo_id FROM encomendas_bordo WHERE id = ?', [$id]);
        try {
            Database::transacao(function () use ($id) {
                $e = Database::one('SELECT * FROM encomendas_bordo WHERE id = ? FOR UPDATE', [$id]);
                if (!$e || !in_array($e['estado'], ['pendente', 'paga'], true)) {
                    throw new ErroNegocio('Esta encomenda já não pode ser cancelada.');
                }
                $itens = Database::all('SELECT produto_id, quantidade FROM encomenda_bordo_itens WHERE encomenda_id = ?', [$id]);
                foreach ($itens as $i) {
                    $stock = (int) Database::value('SELECT stock FROM produtos_bordo WHERE id = ? FOR UPDATE', [$i['produto_id']]);
                    Database::query('UPDATE produtos_bordo SET stock = stock + ? WHERE id = ?', [$i['quantidade'], $i['produto_id']]);
                    Database::query("INSERT INTO movimentos_stock (produto_id, quantidade, motivo, encomenda_id, utilizador_id, stock_final)
                                     VALUES (?, ?, 'cancelamento', ?, ?, ?)",
                        [$i['produto_id'], (int) $i['quantidade'], $id, Auth::id(), $stock + (int) $i['quantidade']]);
                }
                if ($e['metodo_pagamento'] === 'nfc' && $e['estado'] === 'paga' && $e['cartao_nfc_id']) {
                    Database::query('UPDATE cartoes_nfc SET saldo = saldo + ? WHERE id = ?', [$e['total'], $e['cartao_nfc_id']]);
                }
                Database::query("UPDATE encomendas_bordo SET estado = 'cancelada' WHERE id = ?", [$id]);
            });
            Auth::auditar('bordo.cancelar', 'encomendas_bordo', $id);
            flash('sucesso', 'Encomenda cancelada. O stock foi reposto e, se paga por cartão, o valor foi devolvido.');
        } catch (ErroNegocio $e) {
            flash('erro', $e->getMessage());
        }
        redirecionar(url('admin', 'voo', ['id' => $vooId]) . '#encomendas');
    }

    // ------------------------------------------------------------------ CARTÕES NFC
    public function nfc(): void
    {
        $erros = [];
        if (metodo_post()) {
            $d = [
                'uid'       => strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', (string) ($_POST['uid'] ?? ''))),
                'descricao' => trim((string) ($_POST['descricao'] ?? '')),
                'saldo'     => str_replace(',', '.', trim((string) ($_POST['saldo'] ?? '0'))),
            ];
            $v = (new Validador($d))->obrigatorio('uid', 'descricao')
                ->regex('uid', '/^[0-9A-F]{8,20}$/', 'UID inválido (hexadecimal, 8 a 20 caracteres).')
                ->max('descricao', 80)
                ->regex('saldo', '/^\d{1,5}(\.\d{1,2})?$/', 'Saldo inválido.');
            $erros = $v->erros();
            if (!$erros) {
                $existe = Database::value('SELECT id FROM cartoes_nfc WHERE uid = ?', [$d['uid']]);
                if ($existe) {
                    Database::query('UPDATE cartoes_nfc SET descricao = ?, saldo = ?, ativo = 1 WHERE id = ?', [$d['descricao'], $d['saldo'], $existe]);
                } else {
                    Database::query('INSERT INTO cartoes_nfc (uid, descricao, saldo) VALUES (?, ?, ?)', [$d['uid'], $d['descricao'], $d['saldo']]);
                }
                Auth::auditar('nfc.guardar', 'cartoes_nfc', $existe ? (int) $existe : Database::lastId(), $d);
                flash('sucesso', 'Cartão guardado.');
                redirecionar(url('admin', 'nfc'));
            }
            guardar_old($d);
        }
        $cartoes = Database::all(
            "SELECT c.*, (SELECT COUNT(*) FROM encomendas_bordo e WHERE e.cartao_nfc_id = c.id) AS usos
               FROM cartoes_nfc c ORDER BY c.criado_em DESC"
        );
        $this->render('nfc', compact('cartoes', 'erros'), 'Cartões NFC');
        limpar_old();
    }

    public function nfcAtivo(): void
    {
        if (!metodo_post()) {
            erro_http(404);
        }
        $id = (int) ($_POST['id'] ?? 0);
        Database::query('UPDATE cartoes_nfc SET ativo = 1 - ativo WHERE id = ?', [$id]);
        Auth::auditar('nfc.ativo', 'cartoes_nfc', $id);
        redirecionar(url('admin', 'nfc'));
    }

    // ------------------------------------------------------------------ CLIENTES
    public function clientes(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $params = [];
        $sql = "SELECT u.id, u.nome, u.apelido, u.email, u.pontos_saldo, u.pontos_acumulados, u.ativo, u.criado_em, u.ultimo_login,
                       n.nome AS nivel, n.cor_hex,
                       (SELECT COUNT(*) FROM reservas r WHERE r.utilizador_id = u.id) AS reservas
                  FROM utilizadores u JOIN niveis n ON n.id = u.nivel_id
                 WHERE u.role = 'cliente'";
        if ($q !== '') {
            $sql .= ' AND (u.email LIKE ? OR CONCAT(u.nome, \' \', u.apelido) LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $params = [$like, $like];
        }
        $clientes = Database::all($sql . ' ORDER BY u.criado_em DESC LIMIT 100', $params);
        $this->render('clientes', compact('clientes', 'q'), 'Clientes');
    }

    public function clienteAtivo(): void
    {
        if (!metodo_post()) {
            erro_http(404);
        }
        $id = (int) ($_POST['id'] ?? 0);
        Database::query("UPDATE utilizadores SET ativo = 1 - ativo WHERE id = ? AND role = 'cliente'", [$id]);
        // Conta desativada: termina as sessões da app (revoga refresh tokens)
        Database::query('UPDATE refresh_tokens SET revogado_em = UTC_TIMESTAMP() WHERE utilizador_id = ? AND revogado_em IS NULL', [$id]);
        Auth::auditar('cliente.ativo', 'utilizadores', $id);
        flash('sucesso', 'Estado da conta alterado.');
        redirecionar(url('admin', 'clientes'));
    }

    // ------------------------------------------------------------------ AUDITORIA
    public function auditoria(): void
    {
        $registos = Database::all(
            'SELECT a.*, u.email FROM auditoria a LEFT JOIN utilizadores u ON u.id = a.utilizador_id ORDER BY a.criado_em DESC LIMIT 200'
        );
        $this->render('auditoria', compact('registos'), 'Auditoria');
    }

    private static function distanciaKm(float $la1, float $lo1, float $la2, float $lo2): int
    {
        $p1 = deg2rad($la1); $p2 = deg2rad($la2);
        $h = sin(($p2 - $p1) / 2) ** 2 + cos($p1) * cos($p2) * sin(deg2rad($lo2 - $lo1) / 2) ** 2;
        return (int) round(6371 * 2 * asin(sqrt($h)));
    }
}
