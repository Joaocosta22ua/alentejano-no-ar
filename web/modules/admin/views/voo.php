<?php require __DIR__ . '/_estado.php';
/** Variáveis: $voo, $extra, $porClasse, $passageiros, $encomendas, $lugares, $estados */
$filas = [];
foreach ($lugares as $l) { $filas[(int) $l['fila']][] = $l; }
$ocupadoPor = [];
foreach ($passageiros as $p) { if ($p['lugar']) { $ocupadoPor[$p['lugar']] = $p['nome'] . ' ' . $p['apelido']; } }
?>
<a class="small text-decoration-none" href="<?= e(url('admin', 'voos')) ?>"><i class="bi bi-arrow-left"></i> Voos</a>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3 mt-1">
    <div>
        <h1 class="h2 titulo mb-0"><?= e($voo['numero_voo']) ?> · <?= e($voo['origem']) ?> → <?= e($voo['destino']) ?> <?= estado_voo($voo['estado']) ?></h1>
        <div class="text-muted"><?= e(date('d/m/Y H:i', strtotime($voo['partida']))) ?> → <?= e(date('H:i', strtotime($voo['chegada']))) ?> UTC ·
            <?= e($voo['modelo']) ?> "<?= e($extra['aviao_nome']) ?>" (<?= e($voo['matricula']) ?>) · <?= number_format((int) $extra['distancia_km'], 0, ',', ' ') ?> km</div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="cartao p-3 h-100">
            <strong>Estado do voo</strong>
            <form method="post" action="<?= e(url('admin', 'vooAtualizar')) ?>" class="mt-2">
                <?= Csrf::campo() ?>
                <input type="hidden" name="id" value="<?= (int) $voo['voo_id'] ?>">
                <div class="row g-2">
                    <div class="col-7">
                        <label class="form-label small" for="estado">Estado</label>
                        <select class="form-select" id="estado" name="estado">
                            <?php foreach ($estados as $es): ?><option value="<?= e($es) ?>" <?= $voo['estado'] === $es ? 'selected' : '' ?>><?= e($es) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small" for="porta">Porta</label>
                        <input class="form-control" id="porta" name="porta" value="<?= e($extra['porta']) ?>" maxlength="4" placeholder="B12">
                    </div>
                </div>
                <button class="btn btn-azul w-100 mt-2" type="submit">Guardar</button>
            </form>
            <div class="small text-muted mt-2"><i class="bi bi-info-circle"></i> Em <strong>em_voo</strong> a loja de bordo abre na app para os passageiros deste voo.</div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="cartao p-3 h-100">
            <strong>Vendas por classe</strong>
            <div class="table-responsive">
                <table class="table align-middle mb-0 mt-2 tabela-admin">
                    <thead><tr><th>Classe</th><th>Preço</th><th>Ocupação</th><th class="text-end">Receita</th></tr></thead>
                    <tbody>
                    <?php foreach ($porClasse as $c): ?>
                        <tr>
                            <td><?= e($c['nome']) ?></td><td class="text-nowrap"><?= euros($c['preco']) ?></td>
                            <td style="min-width:200px"><?= barra_ocupacao((int) $c['vendidos'], (int) $c['lugares']) ?></td>
                            <td class="text-end text-nowrap"><?= euros((float) $c['preco'] * (int) $c['vendidos']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="fw-semibold"><td colspan="2">Total</td>
                        <td><?= barra_ocupacao((int) $voo['lugares_ocupados'], (int) $voo['lugares_total']) ?></td>
                        <td class="text-end text-nowrap"><?= euros($voo['receita']) ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="cartao p-3">
            <strong>Mapa de lugares</strong>
            <div class="aviao mt-2" style="max-height:560px">
                <div class="aviao-nariz">Frente</div>
                <?php foreach ($filas as $fila => $ls): ?>
                    <div class="fila">
                        <span class="num-fila"><?= $fila ?></span>
                        <?php foreach ($ls as $k => $l):
                            $nome = $fila . $l['letra'];
                            $corredor = $k > 0 && $ls[$k - 1]['tipo'] === 'corredor' && $l['tipo'] === 'corredor'; ?>
                            <?php if ($corredor): ?><span class="corredor"></span><?php endif; ?>
                            <span class="lugar <?= $l['ocupado'] ? 'meu' : 'livre' ?> d-inline-grid" style="place-items:center;cursor:default"
                                  title="<?= e($nome . ($l['ocupado'] ? ' · ' . ($ocupadoPor[$nome] ?? 'ocupado') : ' · livre')) ?>"><?= e($l['letra']) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="cartao mb-3" id="encomendas">
            <div class="p-3 border-bottom"><strong>Loja de bordo</strong> <span class="text-muted small">(<?= count($encomendas) ?> encomendas)</span></div>
            <?php foreach ($encomendas as $en): ?>
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <div class="small fw-semibold">Lugar <?= e($en['lugar_texto'] ?: '—') ?> · <?= e($en['nome'] . ' ' . $en['apelido']) ?></div>
                        <div class="small text-muted"><?= e($en['itens']) ?></div>
                        <div class="small"><?= euros($en['total']) ?> · <?= $en['metodo_pagamento'] === 'nfc' ? '<i class="bi bi-wifi"></i> Cartão (NFC)' : e((string) $en['metodo_pagamento']) ?> ·
                            <span class="badge text-bg-<?= $en['estado'] === 'entregue' ? 'success' : ($en['estado'] === 'paga' ? 'primary' : ($en['estado'] === 'cancelada' ? 'secondary' : 'warning')) ?>"><?= e($en['estado']) ?></span></div>
                    </div>
                    <?php if (in_array($en['estado'], ['pendente', 'paga'], true)): ?>
                        <div class="d-flex flex-column gap-1">
                            <form method="post" action="<?= e(url('admin', 'encomendaEntregue')) ?>">
                                <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int) $en['id'] ?>">
                                <button class="btn btn-sm btn-outline-azul w-100">Entregue</button>
                            </form>
                            <form method="post" action="<?= e(url('admin', 'encomendaCancelar')) ?>" onsubmit="return confirm('Cancelar esta encomenda? O stock é reposto e, se foi paga por cartão, o valor é devolvido.')">
                                <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int) $en['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger w-100">Cancelar</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if (!$encomendas): ?><div class="p-3 text-muted small">Ainda sem encomendas neste voo.</div><?php endif; ?>
        </div>

        <div class="cartao">
            <div class="p-3 border-bottom"><strong>Passageiros</strong> <span class="text-muted small">(<?= count($passageiros) ?>)</span></div>
            <div class="table-responsive" style="max-height:420px">
                <table class="table table-sm align-middle mb-0 tabela-admin">
                    <thead><tr><th>Lugar</th><th>Nome</th><th>Classe</th><th>Reserva</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?php foreach ($passageiros as $p): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($p['lugar'] ?? '—') ?></td>
                            <td><?= e($p['nome'] . ' ' . $p['apelido']) ?><?= $p['utilizador_id'] ? ' <i class="bi bi-person-check text-azul" title="Cliente com conta"></i>' : '' ?></td>
                            <td><?= e($p['classe']) ?></td>
                            <td><code><?= e($p['reserva']) ?></code></td>
                            <td class="small"><?= e($p['estado']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
