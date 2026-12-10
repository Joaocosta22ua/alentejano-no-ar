<?php require __DIR__ . '/_estado.php';
/** Variáveis: $kpi, $proximos, $vendas */
// O gráfico mostra só até hoje (os dados de demonstração têm reservas com data futura)
$vendas = array_filter($vendas, fn($v) => $v['dia'] <= date('Y-m-d'));
$maxReceita = max(1, ...array_map(fn($v) => (float) $v['receita'], $vendas ?: [['receita' => 1]]));
?>
<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h1 class="h2 titulo mb-0">Painel</h1>
    </div>
    <a class="btn btn-ocre" href="<?= e(url('admin', 'vooNovo')) ?>"><i class="bi bi-plus-lg"></i> Novo voo</a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Voos hoje', $kpi['voos_hoje'], 'bi-calendar-event', null],
        ['Em voo agora', $kpi['em_voo'], 'bi-airplane-engines', null],
        ['Bilhetes (30 dias)', number_format((int) $kpi['bilhetes_30d'], 0, ',', ' '), 'bi-ticket-perforated', null],
        ['Receita bilhetes (30 dias)', euros($kpi['receita_30d']), 'bi-cash-coin', null],
        ['Loja de bordo (30 dias)', euros($kpi['bordo_30d']), 'bi-cup-hot', null],
        ['Clientes registados', number_format((int) $kpi['clientes'], 0, ',', ' '), 'bi-people', null],
    ] as [$rotulo, $valor, $icone]): ?>
        <div class="col-6 col-xl-4">
            <div class="cartao p-3 d-flex align-items-center gap-3 h-100">
                <div class="kpi-icone"><i class="bi <?= $icone ?>"></i></div>
                <div>
                    <div class="small text-muted"><?= e($rotulo) ?></div>
                    <div class="fs-4 fw-semibold lh-1"><?= e($valor) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="cartao h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <strong>Próximas 48 horas</strong>
                <a class="small" href="<?= e(url('admin', 'voos')) ?>">Todos os voos</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 tabela-admin">
                    <thead><tr><th>Voo</th><th>Rota</th><th>Partida (UTC)</th><th>Estado</th><th>Ocupação</th></tr></thead>
                    <tbody>
                    <?php foreach ($proximos as $v): ?>
                        <tr onclick="location.href='<?= e(url('admin', 'voo', ['id' => $v['voo_id']])) ?>'" style="cursor:pointer">
                            <td class="fw-semibold"><?= e($v['numero_voo']) ?></td>
                            <td class="text-nowrap"><?= e($v['origem']) ?> → <?= e($v['destino']) ?></td>
                            <td class="text-nowrap"><?= e(date('d/m H:i', strtotime($v['partida']))) ?></td>
                            <td><?= estado_voo($v['estado']) ?></td>
                            <td style="min-width:180px"><?= barra_ocupacao((int) $v['lugares_ocupados'], (int) $v['lugares_total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$proximos): ?><tr><td colspan="5" class="text-muted p-4">Sem voos nas próximas 48 horas.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="cartao p-3">
            <strong>Receita por dia (14 dias)</strong>
            <div class="grafico-barras mt-3">
                <?php foreach ($vendas as $v): $h = round((float) $v['receita'] / $maxReceita * 100); ?>
                    <div class="barra-col" title="<?= e(date('d/m', strtotime($v['dia']))) ?>: <?= e(euros($v['receita'])) ?> · <?= (int) $v['reservas'] ?> reservas">
                        <div class="barra" style="height:<?= max(2, $h) ?>%"></div>
                        <span><?= e(date('d', strtotime($v['dia']))) ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if (!$vendas): ?><p class="text-muted small">Sem vendas no período.</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>
