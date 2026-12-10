<?php /** Variáveis: $erros, $d, $aeroportos, $avioes */ ?>
<a class="small text-decoration-none" href="<?= e(url('admin', 'voos')) ?>"><i class="bi bi-arrow-left"></i> Voos</a>
<h1 class="h2 titulo mt-1 mb-3">Novo voo</h1>

<form method="post" action="<?= e(url('admin', 'vooNovo')) ?>" class="cartao p-4" style="max-width:820px" novalidate>
    <?= Csrf::campo() ?>
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label" for="numero_voo">N.º do voo</label>
            <input class="form-control<?= campo_invalido($erros, 'numero_voo') ?>" id="numero_voo" name="numero_voo" value="<?= e($d['numero_voo']) ?>" placeholder="AN123" required>
            <?= msg_erro($erros, 'numero_voo') ?>
        </div>
        <?php foreach (['origem_id' => 'Origem', 'destino_id' => 'Destino'] as $campo => $rot): ?>
            <div class="col-md-3">
                <label class="form-label" for="<?= $campo ?>"><?= $rot ?></label>
                <select class="form-select<?= campo_invalido($erros, $campo) ?>" id="<?= $campo ?>" name="<?= $campo ?>" required>
                    <option value="">Escolher…</option>
                    <?php foreach ($aeroportos as $a): ?>
                        <option value="<?= (int) $a['id'] ?>" <?= $d[$campo] === (string) $a['id'] ? 'selected' : '' ?>><?= e($a['codigo_iata'] . ' · ' . $a['cidade']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= msg_erro($erros, $campo) ?>
            </div>
        <?php endforeach; ?>
        <div class="col-md-3">
            <label class="form-label" for="porta">Porta <span class="text-muted small">(opcional)</span></label>
            <input class="form-control<?= campo_invalido($erros, 'porta') ?>" id="porta" name="porta" value="<?= e($d['porta']) ?>" placeholder="B12">
            <?= msg_erro($erros, 'porta') ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="aviao_id">Avião</label>
            <select class="form-select<?= campo_invalido($erros, 'aviao_id') ?>" id="aviao_id" name="aviao_id" required>
                <option value="">Escolher…</option>
                <?php foreach ($avioes as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" <?= $d['aviao_id'] === (string) $a['id'] ? 'selected' : '' ?>><?= e($a['matricula'] . ' · ' . $a['nome'] . ' (' . $a['modelo'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
            <?= msg_erro($erros, 'aviao_id') ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="partida">Partida <span class="text-muted small">(hora UTC)</span></label>
            <input class="form-control<?= campo_invalido($erros, 'partida') ?>" type="datetime-local" id="partida" name="partida" value="<?= e($d['partida']) ?>" required>
            <?= msg_erro($erros, 'partida') ?>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="duracao">Duração (min)</label>
            <input class="form-control<?= campo_invalido($erros, 'duracao') ?>" type="number" id="duracao" name="duracao" min="20" max="1200" value="<?= e($d['duracao']) ?>" required>
            <?= msg_erro($erros, 'duracao') ?>
        </div>
        <div class="col-12"><hr class="my-1"><strong>Preços por classe</strong>
            <div class="small text-muted">Só são usados os preços das classes que o avião tem. Executiva e Primeira em branco = calculados a partir da Económica.</div></div>
        <?php foreach (['preco_eco' => 'Económica', 'preco_exe' => 'Executiva', 'preco_pri' => 'Primeira'] as $campo => $rot): ?>
            <div class="col-md-4">
                <label class="form-label" for="<?= $campo ?>"><?= $rot ?> (€)</label>
                <input class="form-control<?= campo_invalido($erros, $campo) ?>" id="<?= $campo ?>" name="<?= $campo ?>" value="<?= e($d[$campo]) ?>" inputmode="decimal" placeholder="0.00" <?= $campo === 'preco_eco' ? 'required' : '' ?>>
                <?= msg_erro($erros, $campo) ?>
            </div>
        <?php endforeach; ?>
    </div>
    <button class="btn btn-ocre mt-4 px-4" type="submit"><i class="bi bi-check-lg"></i> Criar voo</button>
</form>
