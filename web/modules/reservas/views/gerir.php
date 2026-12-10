<section class="container">
    <div class="auth-wrap cartao p-4 p-md-5">
        <h1 class="h3 titulo mb-1">Gerir reserva</h1>
        <p class="text-muted">Compraste sem conta? Encontra a tua reserva com o código e o apelido de um dos passageiros.</p>

        <?php if ($erro): ?>
            <div class="alert alert-danger py-2"><?= e($erro) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('reservas', 'gerir')) ?>">
            <?= Csrf::campo() ?>
            <div class="mb-3">
                <label class="form-label" for="codigo">Código da reserva</label>
                <input class="form-control text-uppercase" id="codigo" name="codigo" value="<?= old('codigo') ?>"
                       maxlength="6" placeholder="ex.: K7Q2ZP" autocomplete="off" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="apelido">Apelido</label>
                <input class="form-control" id="apelido" name="apelido" value="<?= old('apelido') ?>" maxlength="60" required>
            </div>
            <button class="btn btn-azul w-100 py-2" type="submit">Procurar reserva</button>
        </form>

        <?php if (!Auth::logado()): ?>
            <hr class="my-4">
            <p class="mb-0 text-center small">Tens conta? <a href="<?= e(url('auth', 'login')) ?>">Entra</a> para veres todas as tuas viagens.</p>
        <?php endif; ?>
    </div>
</section>
