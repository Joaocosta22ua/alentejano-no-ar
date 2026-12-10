<?php
/** Variáveis: $produtos, $resumo, $movimentos, $categorias, $f */
$motivos = ['venda' => ['Venda', 'text-bg-light'], 'reposicao' => ['Reposição', 'text-bg-success'],
            'ajuste' => ['Ajuste', 'text-bg-info'], 'cancelamento' => ['Cancelamento', 'text-bg-warning']];
?>
<div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h2 titulo mb-0">Produtos e stock</h1>
    </div>
    <a class="btn btn-ocre" href="<?= e(url('admin', 'produto')) ?>"><i class="bi bi-plus-lg"></i> Novo produto</a>
</div>

<div class="row g-3 mb-3">
    <?php foreach ([
        ['Produtos ativos', (int) $resumo['ativos'] . ' / ' . (int) $resumo['total'], 'bi-basket2', '', ''],
        ['Stock baixo', (int) $resumo['baixos'], 'bi-exclamation-triangle', 'baixo', (int) $resumo['baixos'] ? 'text-warning' : ''],
        ['Esgotados', (int) $resumo['esgotados'], 'bi-x-octagon', 'esgotado', (int) $resumo['esgotados'] ? 'text-danger' : ''],
        ['Valor em stock', euros($resumo['valor_stock']), 'bi-box-seam', '', ''],
    ] as [$rotulo, $valor, $icone, $filtro, $cor]): ?>
        <div class="col-sm-6 col-xl-3">
            <<?= $filtro ? 'a href="' . e(url('admin', 'produtos', ['filtro' => $filtro])) . '"' : 'div' ?> class="cartao p-3 d-flex align-items-center gap-3 h-100 text-decoration-none text-reset">
                <div class="kpi-icone <?= $cor ?>"><i class="bi <?= $icone ?>"></i></div>
                <div>
                    <div class="small text-muted"><?= e($rotulo) ?></div>
                    <div class="fs-4 fw-semibold lh-1 <?= $cor ?>"><?= e((string) $valor) ?></div>
                </div>
            </<?= $filtro ? 'a' : 'div' ?>>
        </div>
    <?php endforeach; ?>
</div>

<form class="cartao p-3 mb-3 row g-2 align-items-end" method="get">
    <input type="hidden" name="m" value="admin"><input type="hidden" name="a" value="produtos">
    <div class="col-12 col-md-4"><label class="form-label small" for="f-q">Procurar</label>
        <input class="form-control form-control-sm" id="f-q" name="q" value="<?= e($f['q']) ?>" placeholder="Nome do produto"></div>
    <div class="col-6 col-md-3"><label class="form-label small" for="f-cat">Categoria</label>
        <select class="form-select form-select-sm" id="f-cat" name="cat">
            <option value="">Todas</option>
            <?php foreach ($categorias as $k => $nome): ?>
                <option value="<?= e($k) ?>" <?= $f['cat'] === $k ? 'selected' : '' ?>><?= e($nome) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-6 col-md-3"><label class="form-label small" for="f-filtro">Stock</label>
        <select class="form-select form-select-sm" id="f-filtro" name="filtro">
            <?php foreach (['' => 'Todos', 'baixo' => 'Stock baixo', 'esgotado' => 'Esgotados', 'inativo' => 'Inativos'] as $k => $nome): ?>
                <option value="<?= e($k) ?>" <?= $f['filtro'] === $k ? 'selected' : '' ?>><?= e($nome) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-12 col-md-2 d-flex gap-2">
        <button class="btn btn-sm btn-azul flex-fill" type="submit">Filtrar</button>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin', 'produtos')) ?>" title="Limpar filtros"><i class="bi bi-x-lg"></i></a>
    </div>
</form>

<div class="row g-3">
    <div class="col-xl-9">
        <div class="cartao">
            <div class="table-responsive">
                <table class="table align-middle mb-0 tabela-admin">
                    <thead><tr><th>Produto</th><th class="text-end">Preço</th><th style="min-width:150px">Stock</th><th class="text-end">Vendidos 30d</th><th style="min-width:150px">Repor</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($produtos as $p):
                        $stock = (int) $p['stock'];
                        $alerta = (int) $p['stock_alerta'];
                        $estado = $stock === 0 ? ['Esgotado', 'danger'] : ($stock <= $alerta ? ['Baixo', 'warning'] : ['OK', 'success']);
                        $perc = min(100, (int) round($stock / max(1, $alerta * 4) * 100));
                    ?>
                        <tr class="<?= $p['ativo'] ? '' : 'opacity-50' ?>">
                            <td>
                                <a class="fw-semibold text-reset text-decoration-none" href="<?= e(url('admin', 'produto', ['id' => $p['id']])) ?>"><?= e($p['nome']) ?></a>
                                <div class="small text-muted">
                                    <?= e($categorias[$p['categoria']] ?? $p['categoria']) ?>
                                    <?php if ($p['nivel']): ?> · <span>nível <?= e($p['nivel']) ?>+</span><?php endif; ?>
                                    <?php if ($p['maiores_18']): ?> · <span class="text-danger">+18</span><?php endif; ?>
                                    <?php if (!$p['ativo']): ?> · <span class="badge text-bg-secondary">inativo</span><?php endif; ?>
                                </div>
                            </td>
                            <td class="text-end"><?= euros($p['preco']) ?></td>
                            <td>
                                <div class="d-flex justify-content-between small mb-1">
                                    <strong><?= $stock ?> un.</strong>
                                    <?php if ($estado[1] !== 'success'): ?><span class="badge text-bg-<?= $estado[1] ?>"><?= $estado[0] ?></span><?php endif; ?>
                                </div>
                                <div class="progress" style="height:6px" role="progressbar" aria-label="Nível de stock" aria-valuenow="<?= $perc ?>" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar bg-<?= $estado[1] ?>" style="width: <?= $perc ?>%"></div>
                                </div>
                                <div class="small text-muted mt-1">mínimo <?= $alerta ?></div>
                            </td>
                            <td class="text-end"><?= (int) $p['vendidos_30d'] ?></td>
                            <td>
                                <form method="post" action="<?= e(url('admin', 'produtoStock')) ?>" class="d-flex gap-1">
                                    <?= Csrf::campo() ?>
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="modo" value="repor">
                                    <input class="form-control form-control-sm" type="number" name="quantidade" min="1" max="99999" value="<?= max(10, $alerta * 2) ?>" aria-label="Unidades a repor de <?= e($p['nome']) ?>" style="width:72px">
                                    <button class="btn btn-sm btn-outline-azul" type="submit" title="Somar ao stock">Repor</button>
                                </form>
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin', 'produto', ['id' => $p['id']])) ?>" title="Editar"><i class="bi bi-pencil"></i></a>
                                <form method="post" action="<?= e(url('admin', 'produtoAtivo')) ?>" class="d-inline">
                                    <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <button class="btn btn-sm btn-outline-secondary" title="<?= $p['ativo'] ? 'Retirar do menu' : 'Voltar a pôr no menu' ?>"><i class="bi <?= $p['ativo'] ? 'bi-eye-slash' : 'bi-eye' ?>"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$produtos): ?><tr><td colspan="6" class="text-muted p-3">Nenhum produto com estes filtros.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-3">
        <div class="cartao p-3">
            <strong>Últimos movimentos</strong>
            <ul class="list-unstyled small mb-0 mt-2">
                <?php foreach ($movimentos as $m): ?>
                    <li class="py-2 border-bottom">
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-truncate"><?= e($m['produto']) ?></span>
                            <strong class="<?= (int) $m['quantidade'] > 0 ? 'text-success' : 'text-danger' ?>"><?= (int) $m['quantidade'] > 0 ? '+' : '' ?><?= (int) $m['quantidade'] ?></strong>
                        </div>
                        <div class="text-muted d-flex justify-content-between gap-2">
                            <span><span class="badge <?= $motivos[$m['motivo']][1] ?? 'text-bg-light' ?>"><?= e($motivos[$m['motivo']][0] ?? $m['motivo']) ?></span>
                                <?= $m['email'] ? e(explode('@', $m['email'])[0]) : '' ?></span>
                            <span><?= e(date('d/m H:i', strtotime($m['criado_em']))) ?></span>
                        </div>
                    </li>
                <?php endforeach; ?>
                <?php if (!$movimentos): ?><li class="text-muted py-2">Ainda sem movimentos.</li><?php endif; ?>
            </ul>
        </div>
    </div>
</div>
