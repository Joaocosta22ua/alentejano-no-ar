<?php
/** Variáveis: $r (reserva com $r['bilhetes']) */
$b0 = $r['bilhetes'][0] ?? null;
$estados = ['confirmada' => 'success', 'pendente' => 'warning', 'cancelada' => 'secondary'];
?>
<?php if (!empty($animar) && $b0) { require __DIR__ . '/_animacao_compra.php'; } ?>
<section class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h1 class="h2 mb-0 titulo"><?= e($r['codigo']) ?>
                <span class="badge text-bg-<?= $estados[$r['estado']] ?? 'secondary' ?> fs-6 align-middle"><?= e(ucfirst($r['estado'])) ?></span>
            </h1>
        </div>
        <div class="text-muted small">Feita em <?= e(date('d/m/Y H:i', strtotime($r['criado_em']))) ?></div>
    </div>

    <?php if ($b0): ?>
        <div class="cartao voo mb-3">
            <div class="d-flex align-items-center gap-3">
                <div class="text-center">
                    <div class="hora"><?= e(hora_local($b0['partida'], $b0['origem_fuso'], 'H:i')) ?></div>
                    <div class="iata"><?= e($b0['origem_iata']) ?></div>
                </div>
                <div class="flex-grow-1 text-center">
                    <div class="small text-muted mb-1"><?= e(hora_local($b0['partida'], $b0['origem_fuso'], 'd/m/Y')) ?> · <?= e(duracao($b0['partida'], $b0['chegada'])) ?></div>
                    <div class="rota-linha"><i class="bi bi-airplane-fill"></i></div>
                    <div class="small text-muted mt-1"><?= e($b0['numero_voo']) ?> · <?= e($b0['classe_nome']) ?></div>
                </div>
                <div class="text-center">
                    <div class="hora"><?= e(hora_local($b0['chegada'], $b0['destino_fuso'], 'H:i')) ?></div>
                    <div class="iata"><?= e($b0['destino_iata']) ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="cartao">
                <div class="p-3 border-bottom fw-semibold">Passageiros</div>
                <?php foreach ($r['bilhetes'] as $b): ?>
                    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold"><?= e($b['nome'] . ' ' . $b['apelido']) ?>
                                <?php if ($b['titular']): ?><span class="badge text-bg-light">Titular</span><?php endif; ?>
                            </div>
                            <div class="small text-muted">
                                Lugar <?= e($b['lugar'] ?? '—') ?> · <?= e(ucfirst($b['tipo_passageiro'])) ?> · <?= e($b['estado']) ?>
                            </div>
                        </div>
                        <?php if ($b['estado'] !== 'cancelado' && $r['estado'] === 'confirmada'): ?>
                            <a class="btn btn-sm btn-outline-azul" href="<?= e(url('reservas', 'embarque', ['bilhete' => $b['id']])) ?>">
                                <i class="bi bi-qr-code"></i> Cartão de embarque
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="cartao p-4">
                <h2 class="h5">Pagamento</h2>
                <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= euros($r['subtotal']) ?></span></div>
                <?php if ((float) $r['desconto_nivel'] > 0): ?>
                    <div class="d-flex justify-content-between text-success"><span>Desconto de nível</span><span>−<?= euros($r['desconto_nivel']) ?></span></div>
                <?php endif; ?>
                <?php if ((float) ($r['desconto_recompensa'] ?? 0) > 0): ?>
                    <div class="d-flex justify-content-between text-success"><span>Código <?= e($r['codigo_desconto']) ?></span><span>−<?= euros($r['desconto_recompensa']) ?></span></div>
                <?php endif; ?>
                <hr>
                <div class="d-flex justify-content-between fw-semibold"><span>Total pago</span><span class="text-azul"><?= euros($r['total']) ?></span></div>
                <?php if ($r['pontos_ganhos']): ?>
                    <div class="small text-ocre mt-2"><i class="bi bi-award"></i> <?= number_format((int) $r['pontos_ganhos'], 0, ',', ' ') ?> pontos ganhos</div>
                <?php endif; ?>
                <hr>
                <div class="small text-muted">Contacto: <?= e($r['nome_contacto']) ?> · <?= e($r['email_contacto']) ?></div>
            </div>
        </div>
    </div>
</section>
