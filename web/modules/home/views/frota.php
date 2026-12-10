<section class="container py-5">
    <h1 class="secao-titulo mb-1">A nossa frota</h1>
    <p class="text-muted">Cada avião tem o nome de uma terra alentejana.</p>

    <div class="row g-3 mt-2">
        <?php foreach ($avioes as $a): ?>
            <div class="col-md-6 col-lg-4">
                <div class="cartao p-4 h-100">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="h5 titulo mb-0"><?= e($a['nome']) ?></div>
                            <div class="text-muted small"><?= e($a['fabricante'] . ' ' . $a['modelo']) ?> · <?= e($a['matricula']) ?></div>
                        </div>
                        <?php if ($a['estado'] === 'manutencao'): ?>
                            <span class="badge text-bg-warning align-self-start text-nowrap">Em manutenção</span>
                        <?php endif; ?>
                    </div>
                    <ul class="list-unstyled small text-muted mt-3 mb-0">
                        <li><?= (int) $a['lugares'] ?> lugares
                            (<?= (int) $a['pri'] ? (int) $a['pri'] . ' Primeira · ' : '' ?><?= (int) $a['exe'] ? (int) $a['exe'] . ' Executiva · ' : '' ?><?= (int) $a['eco'] ?> Económica)</li>
                        <li>Autonomia de <?= number_format((int) $a['autonomia_km'], 0, ',', ' ') ?> km</li>
                        <li>Fabricado em <?= e($a['ano_fabrico']) ?></li>
                    </ul>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
