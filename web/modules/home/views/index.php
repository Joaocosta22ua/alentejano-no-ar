<section class="hero">
    <?php require __DIR__ . '/_cena.php'; ?>
    <div class="container position-relative" style="z-index:1">
        <h1 class="mb-3">Voa com a calma<br>de quem é do Alentejo</h1>
        <p class="lead">30 destinos em 4 continentes, três classes à tua escolha e pontos em cada viagem.
            Sem pressas, mas sempre a horas.</p>
    </div>
</section>

<div class="container">
    <div class="caixa-pesquisa">
        <?php $p = []; require __DIR__ . '/_form_pesquisa.php'; ?>
    </div>
</div>

<section class="container mt-5 pt-3">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h2 class="secao-titulo mb-0">O céu agora</h2>
            <div class="text-muted small"><strong id="ceu-total">—</strong> aviões no ar neste momento · <span id="ceu-hora">a carregar…</span></div>
        </div>
    </div>
    <div class="ceu" id="ceu" data-url="<?= e(url('home', 'trafego')) ?>">
        <canvas aria-label="Mapa com os aviões que estão no ar neste momento" role="img"></canvas>
        <div class="ceu-vistas" role="group" aria-label="Zona do mapa">
            <button type="button" class="ativo" data-vista="europa">Europa e Atlântico</button>
            <button type="button" data-vista="mundo">Mundo</button>
        </div>
        <div class="ceu-legenda">
            <span><i class="leg-av"></i> Avião real</span>
            <span><i class="leg-av alto"></i> Acima de 9 000 m</span>
            <span><i class="leg-av nosso"></i> Alentejano no Ar</span>
        </div>
        <div class="ceu-dica" hidden></div>
        <a class="ceu-fonte" href="https://opensky-network.org" target="_blank" rel="noopener">Dados: The OpenSky Network</a>
    </div>
</section>

<section class="container mt-5 pt-3">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
            <h2 class="secao-titulo mb-0">Para onde vamos?</h2>
        </div>
        <a href="<?= e(url('home', 'destinos')) ?>" class="text-nowrap">Todos os destinos</a>
    </div>
    <div class="row g-3">
        <?php foreach ($destaques as $d):
            $km = distancia_km(38.7742, -9.1342, (float) $d['latitude'], (float) $d['longitude']); ?>
            <div class="col-6 col-md-3">
                <a class="text-decoration-none text-reset" href="<?= e(url('voos', 'pesquisar', ['origem' => 'LIS', 'destino' => $d['codigo_iata'], 'data' => date('Y-m-d', strtotime('+7 days')), 'passageiros' => 1, 'classe' => 'ECO'])) ?>">
                    <div class="cartao cartao-destino h-100">
                        <div class="rota-cartao"><?= rota_svg('LIS', $d['codigo_iata'], $km) ?></div>
                        <div class="p-3">
                            <div class="d-flex justify-content-between align-items-baseline gap-2">
                                <h3 class="cidade"><?= e($d['cidade']) ?></h3>
                            </div>
                            <div class="d-flex justify-content-between align-items-baseline gap-2">
                                <span class="text-muted small text-truncate"><?= e($d['pais']) ?></span>
                                <span class="km"><?= number_format($km, 0, ',', ' ') ?> km</span>
                            </div>
                            <div class="preco-desde mt-2">desde <strong><?= euros($d['desde']) ?></strong></div>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
        <?php if (!$destaques): ?>
            <p class="text-muted">Ainda não há voos programados.</p>
        <?php endif; ?>
    </div>
</section>

<section class="container mt-5">
    <div class="row g-4 vantagens">
        <div class="col-md-4">
            <div class="vantagem">
                <h3 class="h5 mb-2">Pontos em cada voo</h3>
                <p class="text-muted mb-0">Cria conta e ganha pontos a cada compra. Troca-os por descontos, upgrades, brindes ou voos.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="vantagem">
                <h3 class="h5 mb-2">Cartão de embarque no telemóvel</h3>
                <p class="text-muted mb-0">Com a app tens o bilhete sempre contigo e podes comprar a bordo sem tirar a carteira do bolso.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="vantagem">
                <h3 class="h5 mb-2">Compra sem conta</h3>
                <p class="text-muted mb-0">Não queres registar-te? Sem problema. Compra só com os dados dos passageiros e gere a reserva com o código.</p>
            </div>
        </div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/topojson-client@3/dist/topojson-client.min.js"></script>
<script src="<?= e(asset('js/ceu.js')) ?>"></script>
