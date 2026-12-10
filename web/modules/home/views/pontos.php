<section class="container py-5">
    <h1 class="secao-titulo">Programa de pontos</h1>
    <p class="text-muted col-lg-7">Cada euro gasto em bilhetes dá pontos. Quanto mais voas, mais sobes de nível,
        e trocar pontos nunca te faz descer de nível.</p>

    <div class="row g-3 mt-2">
        <?php foreach ($niveis as $n): ?>
            <div class="col-md-4">
                <div class="cartao h-100 overflow-hidden">
                    <div class="p-3 topo-nivel" style="--nivel:<?= e($n['cor_hex']) ?>">
                        <div class="h4 mb-0 titulo"><?= e($n['nome']) ?></div>
                        <small>a partir de <?= number_format((int) $n['pontos_minimos'], 0, ',', ' ') ?> pontos</small>
                    </div>
                    <div class="p-3">
                        <p class="mb-0"><?= e($n['regalias']) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 class="h3 mt-5 mb-3">O que podes trocar</h2>
    <div class="row g-3">
        <?php foreach ($recompensas as $r): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="cartao p-3 h-100 d-flex flex-column">
                    <div class="fw-semibold"><?= e($r['nome']) ?></div>
                    <p class="small text-muted flex-grow-1"><?= e($r['descricao']) ?></p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-azul fw-semibold"><?= number_format((int) $r['custo_pontos'], 0, ',', ' ') ?> pts</span>
                        <?php if ($r['nivel_nome']): ?><span class="badge text-bg-light">Nível <?= e($r['nivel_nome']) ?>+</span><?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (!Auth::logado()): ?>
        <div class="cartao p-4 mt-5 d-md-flex justify-content-between align-items-center">
            <div><strong>Ainda não tens conta?</strong> Cria-a em 1 minuto e começa a ganhar pontos já no próximo voo.</div>
            <a class="btn btn-azul mt-3 mt-md-0" href="<?= e(url('auth', 'registo')) ?>">Criar conta</a>
        </div>
    <?php endif; ?>
</section>
