<?php
/** Formulário de pesquisa de voos (partilhado pela home e pela página de resultados).
 *  Variáveis: $aeroportos, $p (valores atuais: origem, destino, data, passageiros, classe) */
$p = ($p ?? []) + ultima_pesquisa();
$p += ['origem' => 'LIS', 'destino' => '', 'data' => date('Y-m-d', strtotime('+7 days')), 'passageiros' => 1, 'classe' => 'ECO'];
?>
<form class="row g-3 align-items-end" method="get" action="<?= e(url('voos', 'pesquisar')) ?>" data-pesquisa-voos>
    <input type="hidden" name="m" value="voos">
    <input type="hidden" name="a" value="pesquisar">

    <div class="col-12 col-md-6 col-xl">
        <label class="form-label" for="origem">De</label>
        <select class="form-select" id="origem" name="origem" required>
            <?php foreach ($aeroportos as $a): ?>
                <option value="<?= e($a['codigo_iata']) ?>" <?= $p['origem'] === $a['codigo_iata'] ? 'selected' : '' ?>>
                    <?= e($a['cidade']) ?> (<?= e($a['codigo_iata']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-auto d-none d-xl-flex pb-1">
        <button type="button" class="btn-trocar" data-trocar-rota title="Trocar origem e destino" aria-label="Trocar origem e destino">
            <i class="bi bi-arrow-left-right"></i>
        </button>
    </div>

    <div class="col-12 col-md-6 col-xl">
        <label class="form-label" for="destino">Para</label>
        <select class="form-select" id="destino" name="destino" required>
            <option value="">Escolhe o destino</option>
            <?php foreach ($aeroportos as $a): ?>
                <option value="<?= e($a['codigo_iata']) ?>" <?= $p['destino'] === $a['codigo_iata'] ? 'selected' : '' ?>>
                    <?= e($a['cidade']) ?> (<?= e($a['codigo_iata']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-6 col-md-3 col-xl-auto">
        <label class="form-label" for="data">Ida</label>
        <input class="form-control" type="date" id="data" name="data" value="<?= e($p['data']) ?>" required>
    </div>

    <div class="col-6 col-md-3 col-xl-1">
        <label class="form-label" for="passageiros">Pessoas</label>
        <input class="form-control" type="number" id="passageiros" name="passageiros" min="1" max="9" value="<?= (int) $p['passageiros'] ?>" required>
    </div>

    <div class="col-6 col-md-3 col-xl-auto">
        <label class="form-label" for="classe">Classe</label>
        <select class="form-select" id="classe" name="classe">
            <option value="ECO" <?= $p['classe'] === 'ECO' ? 'selected' : '' ?>>Económica</option>
            <option value="EXE" <?= $p['classe'] === 'EXE' ? 'selected' : '' ?>>Executiva</option>
            <option value="PRI" <?= $p['classe'] === 'PRI' ? 'selected' : '' ?>>Primeira</option>
        </select>
    </div>

    <div class="col-6 col-md-3 col-xl-auto">
        <button class="btn btn-ocre w-100 px-4 py-2" type="submit"><i class="bi bi-search"></i> Procurar</button>
    </div>
</form>
