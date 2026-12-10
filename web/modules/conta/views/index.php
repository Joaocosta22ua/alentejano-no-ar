<?php
/** Variáveis: $u, $realizados, $proximos, $paises, $stats, $proximo (próximo nível), $regalias */
$progresso = $proximo ? min(100, round((int) $u['pontos_acumulados'] / (int) $proximo['pontos_minimos'] * 100)) : 100;

// Dados para o mapa (só o necessário, em JSON)
$linha = fn($v) => [
    'de' => [(float) $v['origem_lon'], (float) $v['origem_lat'], $v['origem_iata'], $v['origem_cidade']],
    'para' => [(float) $v['destino_lon'], (float) $v['destino_lat'], $v['destino_iata'], $v['destino_cidade']],
    'voo' => $v['numero_voo'],
    'data' => date('d/m/Y', strtotime($v['partida'])),
];
$dadosMapa = [
    'paises'     => array_column($paises, 'nome', 'codigo_iso2'),
    'realizados' => array_map($linha, $realizados),
    'proximos'   => array_map($linha, $proximos),
];
?>
<section class="container py-4">
    <?php require __DIR__ . '/_menu.php'; ?>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h2 titulo mb-0">A minha conta</h1>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-ocre" href="<?= e(url('voos', 'pesquisar')) ?>"><i class="bi bi-search"></i> Nova viagem</a>
        </div>
    </div>

    <!-- MAPA -->
    <div class="cartao mapa-cartao mb-3">
        <div class="mapa-cabecalho">
            <div>
                <div class="fw-semibold">O meu mapa de viagens</div>
                <div class="small text-muted">Os países por onde já passaste ficam pintados.</div>
            </div>
            <div class="mapa-legenda small">
                <span><i class="leg-pais"></i> Visitado</span>
                <span><i class="leg-linha"></i> Voo feito</span>
                <span><i class="leg-proximo"></i> Próxima viagem</span>
            </div>
        </div>
        <div id="mapa-mundo" class="mapa-mundo" data-mapa='<?= e(json_encode($dadosMapa, JSON_UNESCAPED_UNICODE)) ?>'>
            <div class="mapa-a-carregar"><div class="spinner-border text-azul" role="status"></div></div>
        </div>
        <div id="mapa-tooltip" class="mapa-tooltip" hidden></div>
        <dl class="mapa-numeros">
            <?php foreach ([
                [$stats['voos'], 'voos feitos'], [$stats['paises'], 'países'],
                [$stats['cidades'], 'cidades'], [number_format($stats['km'], 0, ',', ' '), 'km voados'],
            ] as [$num, $txt]): ?>
                <div><dt><?= e($txt) ?></dt><dd><?= e($num) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </div>

    <div class="row g-3">
        <!-- NÍVEL E PONTOS -->
        <div class="col-lg-5">
            <div class="cartao overflow-hidden h-100">
                <div class="p-4 text-white" style="background: #13336A">
                    <div class="small text-white-50">Nível</div>
                    <div class="h2 titulo mb-0 d-flex align-items-center gap-2"><span class="ponto-nivel" style="background: <?= e($u['nivel_cor']) ?>" aria-hidden="true"></span><?= e($u['nivel_nome']) ?></div>
                    <div class="mt-3 d-flex justify-content-between align-items-end">
                        <div>
                            <div class="fs-3 fw-semibold lh-1"><?= number_format((int) $u['pontos_saldo'], 0, ',', ' ') ?></div>
                            <div class="small text-white-50">pontos disponíveis</div>
                        </div>
                        <a href="<?= e(url('conta', 'pontos')) ?>" class="btn btn-sm btn-ocre">Trocar pontos</a>
                    </div>
                </div>
                <div class="p-4">
                    <?php if ($proximo): ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span><?= number_format((int) $u['pontos_acumulados'], 0, ',', ' ') ?> acumulados</span>
                            <span><?= e($proximo['nome']) ?> aos <?= number_format((int) $proximo['pontos_minimos'], 0, ',', ' ') ?></span>
                        </div>
                        <div class="progress" role="progressbar" aria-valuenow="<?= $progresso ?>" aria-valuemin="0" aria-valuemax="100" style="height:.6rem">
                            <div class="progress-bar" style="width:<?= $progresso ?>%;background:<?= e($proximo['cor_hex']) ?>"></div>
                        </div>
                    <?php else: ?>
                        <div class="small text-muted">Estás no nível máximo</div>
                    <?php endif; ?>
                    <div class="small mt-3"><strong>As tuas regalias:</strong> <?= e($regalias) ?></div>
                </div>
            </div>
        </div>

        <!-- PRÓXIMAS VIAGENS -->
        <div class="col-lg-7">
            <div class="cartao h-100">
                <div class="p-3 border-bottom fw-semibold">Próximas viagens</div>
                <?php if (!$proximos): ?>
                    <div class="p-4 text-muted">Não tens viagens marcadas. <a href="<?= e(url('voos', 'pesquisar')) ?>">Que tal planear uma?</a></div>
                <?php endif; ?>
                <?php foreach (array_slice($proximos, 0, 4) as $v): ?>
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold"><?= e($v['origem_cidade']) ?> <i class="bi bi-arrow-right"></i> <?= e($v['destino_cidade']) ?></div>
                            <div class="small text-muted"><?= e($v['numero_voo']) ?> · <?= e(date('d/m/Y H:i', strtotime($v['partida']))) ?> UTC</div>
                        </div>
                        <a class="btn btn-sm btn-outline-azul" href="<?= e(url('reservas', 'embarque', ['bilhete' => $v['bilhete_id']])) ?>">
                            <i class="bi bi-qr-code"></i> Embarque
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/topojson-client@3/dist/topojson-client.min.js"></script>
<script src="<?= e(asset('js/mapa.js')) ?>"></script>
