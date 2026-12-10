<?php
/** Variáveis: $produto (null = novo), $erros, $niveis, $historico, $categorias */
$p = $produto ?? [];
$val = fn(string $c, string $padrao = '') => old($c, isset($p[$c]) ? (string) $p[$c] : $padrao);
$marcado = fn(string $c, bool $padrao) => (isset($_SESSION['_old']) ? ($_SESSION['_old'][$c] ?? '0') === '1' : (isset($p[$c]) ? (bool) $p[$c] : $padrao)) ? 'checked' : '';
$motivos = ['venda' => 'Venda', 'reposicao' => 'Reposição', 'ajuste' => 'Ajuste', 'cancelamento' => 'Cancelamento'];
?>
<a class="small text-decoration-none" href="<?= e(url('admin', 'produtos')) ?>"><i class="bi bi-arrow-left"></i> Loja de bordo</a>
<h1 class="h2 titulo mb-3"><?= $produto ? e($produto['nome']) : 'Novo produto' ?></h1>

<div class="row g-3">
    <div class="col-lg-7">
        <form method="post" action="<?= e(url('admin', 'produto')) ?>" class="cartao p-3" novalidate>
            <?= Csrf::campo() ?>
            <?php if ($produto): ?><input type="hidden" name="id" value="<?= (int) $produto['id'] ?>"><?php endif; ?>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label small" for="nome">Nome</label>
                    <input class="form-control<?= campo_invalido($erros, 'nome') ?>" id="nome" name="nome" value="<?= $val('nome') ?>" maxlength="100" required>
                    <?= msg_erro($erros, 'nome') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label small" for="categoria">Categoria</label>
                    <select class="form-select<?= campo_invalido($erros, 'categoria') ?>" id="categoria" name="categoria" required>
                        <?php foreach ($categorias as $k => $nome): ?>
                            <option value="<?= e($k) ?>" <?= $val('categoria', 'snacks') === $k ? 'selected' : '' ?>><?= e($nome) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= msg_erro($erros, 'categoria') ?>
                </div>
                <div class="col-12">
                    <label class="form-label small" for="descricao">Descrição <span class="text-muted">(opcional)</span></label>
                    <input class="form-control<?= campo_invalido($erros, 'descricao') ?>" id="descricao" name="descricao" value="<?= $val('descricao') ?>" maxlength="255">
                    <?= msg_erro($erros, 'descricao') ?>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small" for="preco">Preço (€)</label>
                    <input class="form-control<?= campo_invalido($erros, 'preco') ?>" id="preco" name="preco" value="<?= $val('preco') ?>" inputmode="decimal" placeholder="4.50" required>
                    <?= msg_erro($erros, 'preco') ?>
                </div>
                <?php if (!$produto): ?>
                    <div class="col-6 col-md-3">
                        <label class="form-label small" for="stock">Stock inicial</label>
                        <input class="form-control<?= campo_invalido($erros, 'stock') ?>" type="number" min="0" id="stock" name="stock" value="<?= $val('stock', '50') ?>" required>
                        <?= msg_erro($erros, 'stock') ?>
                    </div>
                <?php endif; ?>
                <div class="col-6 col-md-3">
                    <label class="form-label small" for="stock_alerta">Alerta abaixo de</label>
                    <input class="form-control<?= campo_invalido($erros, 'stock_alerta') ?>" type="number" min="0" id="stock_alerta" name="stock_alerta" value="<?= $val('stock_alerta', '10') ?>">
                    <?= msg_erro($erros, 'stock_alerta') ?>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small" for="nivel_minimo_id">Exclusivo do nível</label>
                    <select class="form-select<?= campo_invalido($erros, 'nivel_minimo_id') ?>" id="nivel_minimo_id" name="nivel_minimo_id">
                        <option value="">Todos os clientes</option>
                        <?php foreach ($niveis as $n): ?>
                            <option value="<?= (int) $n['id'] ?>" <?= $val('nivel_minimo_id') === (string) $n['id'] ? 'selected' : '' ?>><?= e($n['nome']) ?>+</option>
                        <?php endforeach; ?>
                    </select>
                    <?= msg_erro($erros, 'nivel_minimo_id') ?>
                </div>
                <div class="col-12 d-flex gap-4 flex-wrap">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="ativo" name="ativo" value="1" <?= $marcado('ativo', true) ?>>
                        <label class="form-check-label" for="ativo">Visível no menu da app</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="maiores_18" name="maiores_18" value="1" <?= $marcado('maiores_18', false) ?>>
                        <label class="form-check-label" for="maiores_18">Só maiores de 18</label>
                    </div>
                </div>
            </div>
            <button class="btn btn-azul mt-3" type="submit"><?= $produto ? 'Guardar alterações' : 'Criar produto' ?></button>
        </form>
    </div>

    <?php if ($produto): ?>
    <div class="col-lg-5">
        <div class="cartao p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <strong>Stock</strong>
                <span class="fs-3 fw-semibold <?= (int) $produto['stock'] === 0 ? 'text-danger' : ((int) $produto['stock'] <= (int) $produto['stock_alerta'] ? 'text-warning' : '') ?>"><?= (int) $produto['stock'] ?> un.</span>
            </div>
            <form method="post" action="<?= e(url('admin', 'produtoStock')) ?>" class="row g-2 mt-1">
                <?= Csrf::campo() ?>
                <input type="hidden" name="id" value="<?= (int) $produto['id'] ?>"><input type="hidden" name="voltar" value="produto">
                <div class="col-5">
                    <label class="form-label small" for="modo">Operação</label>
                    <select class="form-select form-select-sm" id="modo" name="modo">
                        <option value="repor">Repor (somar)</option>
                        <option value="definir">Contagem (definir total)</option>
                    </select>
                </div>
                <div class="col-3">
                    <label class="form-label small" for="quantidade">Unidades</label>
                    <input class="form-control form-control-sm" type="number" min="0" max="99999" id="quantidade" name="quantidade" required>
                </div>
                <div class="col-4 d-flex align-items-end">
                    <button class="btn btn-sm btn-ocre w-100" type="submit">Aplicar</button>
                </div>
                <div class="col-12">
                    <input class="form-control form-control-sm" name="nota" maxlength="160" placeholder="Nota (ex.: entrega do catering, inventário mensal)">
                </div>
            </form>
        </div>
        <div class="cartao p-3">
            <strong>Histórico de stock</strong>
            <div class="table-responsive mt-2">
                <table class="table table-sm small mb-0">
                    <thead><tr><th>Data</th><th>Motivo</th><th class="text-end">Qtd.</th><th class="text-end">Fica</th></tr></thead>
                    <tbody>
                    <?php foreach ($historico as $m): ?>
                        <tr>
                            <td class="text-nowrap"><?= e(date('d/m H:i', strtotime($m['criado_em']))) ?></td>
                            <td><?= e($motivos[$m['motivo']] ?? $m['motivo']) ?>
                                <?php if ($m['encomenda_id']): ?><span class="text-muted">#<?= (int) $m['encomenda_id'] ?></span><?php endif; ?>
                                <?php if ($m['nota']): ?><div class="text-muted"><?= e($m['nota']) ?></div><?php endif; ?></td>
                            <td class="text-end fw-semibold <?= (int) $m['quantidade'] > 0 ? 'text-success' : 'text-danger' ?>"><?= (int) $m['quantidade'] > 0 ? '+' : '' ?><?= (int) $m['quantidade'] ?></td>
                            <td class="text-end"><?= (int) $m['stock_final'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$historico): ?><tr><td colspan="4" class="text-muted">Sem movimentos.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
