<?php require __DIR__ . '/_estado.php';
/** Variáveis: $voos, $f, $aeroportos, $pagina, $paginas, $total, $estados */ ?>
<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <h1 class="h2 titulo mb-0">Voos <span class="text-muted fs-6 fw-normal">(<?= number_format($total, 0, ',', ' ') ?>)</span></h1>
    </div>
    <a class="btn btn-ocre" href="<?= e(url('admin', 'vooNovo')) ?>"><i class="bi bi-plus-lg"></i> Novo voo</a>
</div>

<form class="cartao p-3 mb-3 row g-2 align-items-end" method="get">
    <input type="hidden" name="m" value="admin"><input type="hidden" name="a" value="voos">
    <div class="col-6 col-md-2"><label class="form-label small" for="f-num">N.º voo</label>
        <input class="form-control form-control-sm" id="f-num" name="num" value="<?= e($f['num']) ?>" placeholder="AN160"></div>
    <div class="col-6 col-md-2"><label class="form-label small" for="f-data">Data</label>
        <input class="form-control form-control-sm" type="date" id="f-data" name="data" value="<?= e($f['data']) ?>"></div>
    <?php foreach (['origem' => 'Origem', 'destino' => 'Destino'] as $campo => $rot): ?>
        <div class="col-6 col-md-2"><label class="form-label small" for="f-<?= $campo ?>"><?= $rot ?></label>
            <select class="form-select form-select-sm" id="f-<?= $campo ?>" name="<?= $campo ?>">
                <option value="">Todos</option>
                <?php foreach ($aeroportos as $a): ?>
                    <option value="<?= e($a['codigo_iata']) ?>" <?= $f[$campo] === $a['codigo_iata'] ? 'selected' : '' ?>><?= e($a['codigo_iata'] . ' · ' . $a['cidade']) ?></option>
                <?php endforeach; ?>
            </select></div>
    <?php endforeach; ?>
    <div class="col-6 col-md-2"><label class="form-label small" for="f-estado">Estado</label>
        <select class="form-select form-select-sm" id="f-estado" name="estado">
            <option value="">Todos</option>
            <?php foreach ($estados as $es): ?><option value="<?= e($es) ?>" <?= $f['estado'] === $es ? 'selected' : '' ?>><?= e($es) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-6 col-md-2 d-flex gap-2">
        <button class="btn btn-sm btn-azul flex-grow-1" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin', 'voos')) ?>" title="Limpar filtros"><i class="bi bi-x-lg"></i></a>
    </div>
</form>

<div class="cartao">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 tabela-admin">
            <thead><tr><th>Voo</th><th>Rota</th><th>Partida (UTC)</th><th>Avião</th><th>Estado</th><th>Ocupação</th><th class="text-end">Receita</th></tr></thead>
            <tbody>
            <?php foreach ($voos as $v): ?>
                <tr onclick="location.href='<?= e(url('admin', 'voo', ['id' => $v['voo_id']])) ?>'" style="cursor:pointer">
                    <td class="fw-semibold"><?= e($v['numero_voo']) ?></td>
                    <td class="text-nowrap"><?= e($v['origem']) ?> → <?= e($v['destino']) ?></td>
                    <td><?= e(date('d/m/Y H:i', strtotime($v['partida']))) ?></td>
                    <td class="small"><?= e($v['matricula']) ?><br><span class="text-muted"><?= e($v['modelo']) ?></span></td>
                    <td><?= estado_voo($v['estado']) ?></td>
                    <td style="min-width:190px"><?= barra_ocupacao((int) $v['lugares_ocupados'], (int) $v['lugares_total']) ?></td>
                    <td class="text-end"><?= euros($v['receita']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$voos): ?><tr><td colspan="7" class="text-muted p-4">Nenhum voo encontrado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($paginas > 1): ?>
    <nav class="mt-3 d-flex justify-content-center gap-2 align-items-center small">
        <?php if ($pagina > 1): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin', 'voos', ['p' => $pagina - 1] + array_filter($f))) ?>">‹ Anterior</a><?php endif; ?>
        <span>Página <?= $pagina ?> de <?= $paginas ?></span>
        <?php if ($pagina < $paginas): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin', 'voos', ['p' => $pagina + 1] + array_filter($f))) ?>">Seguinte ›</a><?php endif; ?>
    </nav>
<?php endif; ?>
