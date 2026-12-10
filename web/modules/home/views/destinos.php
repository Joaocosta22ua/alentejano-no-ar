<section class="container py-5">
    <h1 class="secao-titulo mb-0">Destinos</h1>

    <?php foreach ($porContinente as $continente => $lista): ?>
        <h2 class="h4 mt-5 mb-2"><?= e($continente) ?></h2>
        <div class="lista-destinos">
            <?php foreach ($lista as $d):
                $tag = $d['desde'] !== null ? 'a' : 'div'; ?>
                <<?= $tag ?> class="linha-destino"<?php if ($d['desde'] !== null): ?> href="<?= e(url('voos', 'pesquisar', ['origem' => $d['codigo_iata'] === 'LIS' ? 'OPO' : 'LIS', 'destino' => $d['codigo_iata'], 'data' => date('Y-m-d', strtotime('+7 days')), 'passageiros' => 1, 'classe' => 'ECO'])) ?>"<?php endif; ?>>
                    <span class="codigo"><?= e($d['codigo_iata']) ?></span>
                    <span class="nome"><strong><?= e($d['cidade']) ?></strong><small><?= e($d['pais']) ?></small></span>
                    <?php if ($d['desde'] !== null): ?><span class="preco-desde">desde <strong><?= euros($d['desde']) ?></strong></span><?php endif; ?>
                </<?= $tag ?>>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</section>
