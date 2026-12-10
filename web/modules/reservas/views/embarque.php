<?php /** Variáveis: $r (reserva), $b (bilhete) */ ?>
<section class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print" style="max-width:760px;margin:0 auto">
        <a href="<?= e(url('reservas', 'ver', ['id' => $r['id']])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Voltar à reserva</a>
        <button class="btn btn-sm btn-azul" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
    </div>

    <div class="cartao-embarque">
        <div class="topo d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2"><img class="logo-simbolo" src="<?= e(asset('img/simbolo.svg')) ?>" alt="" width="34" height="34"><span class="logo-texto text-white fs-5">alentejano <em>no ar</em></span></div>
            <div class="text-end">
                <div class="small text-white-50">Cartão de embarque</div>
                <div class="fw-semibold"><?= e($b['classe_nome']) ?></div>
            </div>
        </div>
        <div class="row g-0">
            <div class="col-md-8 corpo">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <div class="iata-grande"><?= e($b['origem_iata']) ?></div>
                        <div class="text-muted"><?= e($b['origem_cidade']) ?></div>
                    </div>
                    <div class="rota-linha flex-grow-1 mx-4" aria-hidden="true"><i class="bi bi-airplane-fill"></i></div>
                    <div class="text-end">
                        <div class="iata-grande"><?= e($b['destino_iata']) ?></div>
                        <div class="text-muted"><?= e($b['destino_cidade']) ?></div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-6"><div class="rotulo">Passageiro</div><div class="valor"><?= e(mb_strtoupper($b['apelido'] . ' / ' . $b['nome'])) ?></div></div>
                    <div class="col-3"><div class="rotulo">Voo</div><div class="valor"><?= e($b['numero_voo']) ?></div></div>
                    <div class="col-3"><div class="rotulo">Data</div><div class="valor"><?= e(hora_local($b['partida'], $b['origem_fuso'], 'd/m')) ?></div></div>
                    <div class="col-3"><div class="rotulo">Partida</div><div class="valor"><?= e(hora_local($b['partida'], $b['origem_fuso'], 'H:i')) ?></div></div>
                    <div class="col-3"><div class="rotulo">Embarque</div><div class="valor"><?= e(hora_local(date('Y-m-d H:i:s', strtotime($b['partida'] . ' -40 minutes')), $b['origem_fuso'], 'H:i')) ?></div></div>
                    <div class="col-3"><div class="rotulo">Porta</div><div class="valor"><?= e($b['porta'] ?: '—') ?></div></div>
                    <div class="col-3"><div class="rotulo">Lugar</div><div class="valor text-azul fs-4"><?= e($b['lugar'] ?? '—') ?></div></div>
                </div>
            </div>
            <div class="col-md-4 corpo picotado text-center d-flex flex-column justify-content-center align-items-center">
                <div id="qr" data-codigo="<?= e($b['codigo_embarque']) ?>" class="mb-2"></div>
                <div class="rotulo">Reserva</div>
                <div class="valor"><?= e($r['codigo']) ?></div>
            </div>
        </div>
    </div>
    <p class="text-center small text-muted mt-3 no-print">A porta de embarque fecha 20 minutos antes da partida. Horas em hora local.</p>
</section>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    // QR code gerado no browser a partir do código de embarque (o mesmo que a app mostra)
    (function () {
        const el = document.getElementById('qr');
        if (window.QRCode && el) {
            new QRCode(el, { text: 'ANA:' + el.dataset.codigo, width: 150, height: 150, colorDark: '#13336A', colorLight: '#ffffff' });
        }
    })();
</script>
