<section class="pt-4">
    <div class="container">
        <?php if (!empty($origem) && !empty($destino)): ?>
            <h1 class="h2 mb-0"><?= e($origem['cidade']) ?> <i class="bi bi-arrow-right"></i> <?= e($destino['cidade']) ?></h1>
            <div class="text-muted"><?= e(date('d/m/Y', strtotime($p['data']))) ?> · <?= (int) $p['passageiros'] ?> <?= (int) $p['passageiros'] === 1 ? 'passageiro' : 'passageiros' ?></div>
        <?php else: ?>
            <h1 class="h2 mb-0">Procurar voos</h1>
        <?php endif; ?>
    </div>
</section>

<div class="container">
    <div class="caixa-pesquisa mt-4" style="margin-top:1.5rem!important">
        <?php if ($erros): ?>
            <div class="alert alert-warning py-2">
                <?php foreach ($erros as $campo => $msg): ?><div><?= e($msg) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php require __DIR__ . '/../../home/views/_form_pesquisa.php'; ?>
    </div>

    <?php if ($dias): ?>
        <div class="faixa-dias mt-4">
            <?php foreach ($dias as $dia => $min): $ativo = $dia === $p['data']; ?>
                <a class="dia<?= $ativo ? ' ativo' : '' ?>"<?= $ativo ? ' aria-current="date"' : '' ?>
                   href="<?= e(url('voos', 'pesquisar', ['data' => $dia] + $p)) ?>">
                    <div class="small text-muted"><?= ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'][(int) date('w', strtotime($dia))] ?> <?= e(date('d/m', strtotime($dia))) ?></div>
                    <div class="fw-semibold"><?= $min !== null ? euros($min) : '—' ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (is_array($voos)): ?>
        <div class="mt-4 d-grid gap-3">
            <?php if (!$voos && !$erros): ?>
                <div class="cartao p-5 text-center">
                    <i class="bi bi-cloud-sun fs-1 text-ocre"></i>
                    <p class="mt-2 mb-0">Não há voos nesta rota neste dia. Experimenta outro dia na barra acima.</p>
                </div>
            <?php endif; ?>

            <?php foreach ($voos as $v): ?>
                <div class="cartao voo">
                    <div class="row align-items-center g-3">
                        <div class="col-md-7">
                            <div class="d-flex align-items-center gap-3">
                                <div class="text-center">
                                    <div class="hora"><?= e(hora_local($v['partida'], $v['origem_fuso'], 'H:i')) ?></div>
                                    <div class="iata"><?= e($v['origem_iata']) ?></div>
                                </div>
                                <div class="flex-grow-1 text-center">
                                    <div class="small text-muted mb-1"><?= e(duracao($v['partida'], $v['chegada'])) ?> · direto</div>
                                    <div class="rota-linha"><i class="bi bi-airplane-fill"></i></div>
                                    <div class="small text-muted mt-1"><?= e($v['numero_voo']) ?> · <?= e($v['modelo']) ?> "<?= e($v['aviao_nome']) ?>"</div>
                                </div>
                                <div class="text-center">
                                    <div class="hora"><?= e(hora_local($v['chegada'], $v['destino_fuso'], 'H:i')) ?></div>
                                    <div class="iata"><?= e($v['destino_iata']) ?></div>
                                </div>
                            </div>
                            <?php if ($v['estado'] === 'atrasado'): ?>
                                <span class="badge text-bg-warning mt-2">Atrasado</span>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-5 text-md-end">
                            <div class="small text-muted">por pessoa</div>
                            <div class="preco"><?= euros($v['preco']) ?></div>
                            <?php if ($v['esgotado']): ?>
                                <button class="btn btn-secondary mt-2" disabled>Esgotado</button>
                            <?php else: ?>
                                <?php if ((int) $v['livres'] <= 9): ?>
                                    <div class="small text-barro">Só restam <?= (int) $v['livres'] ?> lugares</div>
                                <?php endif; ?>
                                <a class="btn btn-ocre mt-2 px-4"
                                   href="<?= e(url('reservas', 'nova', ['voo' => $v['id'], 'classe' => $p['classe'], 'passageiros' => $p['passageiros']])) ?>">
                                    Escolher
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
