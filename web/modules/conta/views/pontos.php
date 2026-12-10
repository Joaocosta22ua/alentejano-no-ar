<?php /** Variáveis: $u, $movimentos, $recompensas, $resgates */ ?>
<section class="container py-4">
    <?php require __DIR__ . '/_menu.php'; ?>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h2 titulo mb-0">Os meus pontos</h1>
        </div>
        <div class="text-end">
            <div class="fs-2 fw-semibold text-azul lh-1"><?= number_format((int) $u['pontos_saldo'], 0, ',', ' ') ?></div>
            <div class="small text-muted">disponíveis · nível <span class="badge selo-nivel" style="--nivel:<?= e($u['nivel_cor']) ?>"><?= e($u['nivel_nome']) ?></span></div>
        </div>
    </div>

    <h2 class="h5 mt-4 mb-3">Trocar pontos</h2>
    <div class="row g-3">
        <?php foreach ($recompensas as $r):
            $semNivel = $r['nivel_pontos'] !== null && (int) $u['pontos_acumulados'] < (int) $r['nivel_pontos'];
            $semPontos = (int) $u['pontos_saldo'] < (int) $r['custo_pontos'];
            $esgotado = $r['stock'] !== null && (int) $r['stock'] <= 0; ?>
            <div class="col-sm-6 col-lg-3">
                <div class="cartao p-3 h-100 d-flex flex-column">
                    <div class="fw-semibold"><?= e($r['nome']) ?></div>
                    <p class="small text-muted flex-grow-1"><?= e($r['descricao']) ?></p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-azul fw-semibold"><?= number_format((int) $r['custo_pontos'], 0, ',', ' ') ?> pts</span>
                        <?php if ($semNivel): ?>
                            <span class="badge text-bg-light">Nível <?= e($r['nivel_nome']) ?>+</span>
                        <?php elseif ($esgotado): ?>
                            <span class="badge text-bg-secondary">Esgotado</span>
                        <?php else: ?>
                            <form method="post" action="<?= e(url('conta', 'trocar')) ?>" onsubmit="return confirm('Trocar <?= (int) $r['custo_pontos'] ?> pontos por esta recompensa?')">
                                <?= Csrf::campo() ?>
                                <input type="hidden" name="recompensa" value="<?= (int) $r['id'] ?>">
                                <button class="btn btn-sm btn-ocre" <?= $semPontos ? 'disabled title="Pontos insuficientes"' : '' ?>>Trocar</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-3 mt-2">
        <div class="col-lg-7">
            <div class="cartao">
                <div class="p-3 border-bottom fw-semibold">Histórico</div>
                <?php foreach ($movimentos as $m): $pos = (int) $m['pontos'] > 0; ?>
                    <div class="px-3 py-2 border-bottom d-flex justify-content-between">
                        <div>
                            <div class="small"><?= e($m['descricao']) ?></div>
                            <div class="small text-muted"><?= e(date('d/m/Y', strtotime($m['criado_em']))) ?></div>
                        </div>
                        <span class="fw-semibold <?= $pos ? 'text-success' : 'text-barro' ?>"><?= $pos ? '+' : '' ?><?= number_format((int) $m['pontos'], 0, ',', ' ') ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if (!$movimentos): ?><div class="p-3 text-muted">Sem movimentos.</div><?php endif; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="cartao">
                <div class="p-3 border-bottom fw-semibold">As minhas trocas</div>
                <?php foreach ($resgates as $s): ?>
                    <div class="px-3 py-2 border-bottom">
                        <div class="small fw-semibold"><?= e($s['nome']) ?></div>
                        <div class="small text-muted">Código <code><?= e($s['codigo']) ?></code> · <?= e($s['estado']) ?> · <?= e(date('d/m/Y', strtotime($s['criado_em']))) ?></div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$resgates): ?><div class="p-3 text-muted">Ainda não trocaste pontos.</div><?php endif; ?>
            </div>
        </div>
    </div>
</section>
