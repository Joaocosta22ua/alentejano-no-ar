<?php /** Variáveis: $futuras, $passadas */
$linhaReserva = function (array $r, bool $futura) { ?>
    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="fw-semibold"><?= e($r['origem_cidade']) ?> <i class="bi bi-arrow-right"></i> <?= e($r['destino_cidade']) ?>
                <span class="text-muted small">· <?= e($r['numero_voo']) ?></span></div>
            <div class="small text-muted">
                <?= e(hora_local($r['partida'], $r['origem_fuso'], 'd/m/Y H:i')) ?> · <?= e($r['classe']) ?> ·
                <?= (int) $r['passageiros'] ?> <?= (int) $r['passageiros'] === 1 ? 'passageiro' : 'passageiros' ?> · Reserva <strong><?= e($r['codigo']) ?></strong>
                <?php if ($r['estado'] !== 'confirmada'): ?><span class="badge text-bg-secondary"><?= e($r['estado']) ?></span><?php endif; ?>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="fw-semibold"><?= euros($r['total']) ?></span>
            <a class="btn btn-sm <?= $futura ? 'btn-outline-azul' : 'btn-outline-secondary' ?>" href="<?= e(url('reservas', 'ver', ['id' => $r['id']])) ?>">Ver</a>
        </div>
    </div>
<?php }; ?>
<section class="container py-4">
    <?php require __DIR__ . '/_menu.php'; ?>
    <h1 class="h2 titulo mb-3">As minhas viagens</h1>

    <div class="cartao mb-4">
        <div class="p-3 border-bottom fw-semibold">Próximas</div>
        <?php foreach ($futuras as $r) { $linhaReserva($r, true); } ?>
        <?php if (!$futuras): ?><div class="p-4 text-muted">Sem viagens marcadas.</div><?php endif; ?>
    </div>

    <div class="cartao">
        <div class="p-3 border-bottom fw-semibold">Anteriores</div>
        <?php foreach ($passadas as $r) { $linhaReserva($r, false); } ?>
        <?php if (!$passadas): ?><div class="p-4 text-muted">Ainda não fizeste nenhuma viagem connosco.</div><?php endif; ?>
    </div>
</section>
