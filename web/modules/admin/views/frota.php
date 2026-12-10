<?php /** Variáveis: $avioes */
$cores = ['ativo' => 'success', 'manutencao' => 'warning', 'inativo' => 'secondary']; ?>
<h1 class="h2 titulo mb-3">Frota</h1>

<div class="row g-3">
    <?php foreach ($avioes as $a): ?>
        <div class="col-md-6 col-xl-4">
            <div class="cartao p-3 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="h5 titulo mb-0"><?= e($a['nome']) ?></div>
                        <div class="small text-muted"><?= e($a['matricula']) ?> · <?= e($a['fabricante'] . ' ' . $a['modelo']) ?> · <?= e($a['ano_fabrico']) ?></div>
                    </div>
                    <span class="badge text-bg-<?= $cores[$a['estado']] ?> align-self-start"><?= e($a['estado']) ?></span>
                </div>
                <ul class="list-unstyled small my-3">
                    <li><i class="bi bi-people"></i> <?= (int) $a['lugares'] ?> lugares · <?= number_format((int) $a['autonomia_km'], 0, ',', ' ') ?> km de autonomia</li>
                    <li><i class="bi bi-calendar-week"></i> <?= (int) $a['voos_futuros'] ?> voos programados</li>
                    <li><i class="bi bi-arrow-right-circle"></i> Próximo: <?= e($a['proximo_voo'] ?: '—') ?></li>
                </ul>
                <form method="post" action="<?= e(url('admin', 'aviaoAtualizar')) ?>" class="mt-auto">
                    <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <div class="input-group input-group-sm">
                        <select class="form-select" name="estado" aria-label="Estado do avião">
                            <?php foreach (['ativo', 'manutencao', 'inativo'] as $es): ?>
                                <option value="<?= $es ?>" <?= $a['estado'] === $es ? 'selected' : '' ?>><?= $es ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-outline-azul" type="submit">Guardar</button>
                    </div>
                    <textarea class="form-control form-control-sm mt-2" name="observacoes" rows="2" maxlength="1000" placeholder="Observações (ex.: revisão marcada)"><?= e($a['observacoes']) ?></textarea>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>
