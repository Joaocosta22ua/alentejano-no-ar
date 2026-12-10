<section class="container">
    <div class="auth-wrap cartao p-4 p-md-5">
        <h1 class="h3 titulo mb-1">Entrar</h1>
        <p class="text-muted">Acede às tuas viagens, ao cartão de embarque e aos teus pontos.</p>

        <?php if (!empty($erros['geral'])): ?>
            <div class="alert alert-danger py-2"><?= e($erros['geral']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('auth', 'login')) ?>" class="needs-validation" novalidate>
            <?= Csrf::campo() ?>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control<?= campo_invalido($erros, 'email') ?>" type="email" id="email" name="email"
                       value="<?= old('email') ?>" autocomplete="email" required autofocus>
                <?= msg_erro($erros, 'email') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Palavra-passe</label>
                <div class="input-group">
                    <input class="form-control<?= campo_invalido($erros, 'password') ?>" type="password" id="password" name="password"
                           autocomplete="current-password" required>
                    <button class="btn btn-outline-secondary" type="button" data-ver-password="password" aria-label="Mostrar palavra-passe"><i class="bi bi-eye"></i></button>
                    <?= msg_erro($erros, 'password') ?>
                </div>
            </div>
            <?php if ($pedirCaptcha): ?>
                <?= Captcha::campo($erros['captcha'] ?? null) ?>
            <?php endif; ?>
            <button class="btn btn-azul w-100 py-2" type="submit">Entrar</button>
        </form>
        

        <hr class="my-4">
        <p class="mb-0 text-center">Ainda não tens conta? <a href="<?= e(url('auth', 'registo')) ?>">Cria uma aqui</a>.</p>
    </div>
</section>
