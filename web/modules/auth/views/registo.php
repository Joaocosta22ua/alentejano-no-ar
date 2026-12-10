<section class="container">
    <div class="auth-wrap cartao p-4 p-md-5" style="max-width:620px">
        <h1 class="h3 titulo mb-1">Criar conta</h1>
        <p class="text-muted">Ganha <strong>500 pontos</strong> já e acumula mais em cada voo.</p>

        <form method="post" action="<?= e(url('auth', 'registo')) ?>" class="needs-validation" novalidate>
            <?= Csrf::campo() ?>
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="nome">Nome</label>
                    <input class="form-control<?= campo_invalido($erros, 'nome') ?>" id="nome" name="nome" value="<?= old('nome') ?>"
                           maxlength="60" autocomplete="given-name" required>
                    <?= msg_erro($erros, 'nome') ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="apelido">Apelido</label>
                    <input class="form-control<?= campo_invalido($erros, 'apelido') ?>" id="apelido" name="apelido" value="<?= old('apelido') ?>"
                           maxlength="60" autocomplete="family-name" required>
                    <?= msg_erro($erros, 'apelido') ?>
                </div>
                <div class="col-12">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control<?= campo_invalido($erros, 'email') ?>" type="email" id="email" name="email" value="<?= old('email') ?>"
                           maxlength="160" autocomplete="email" required>
                    <?= msg_erro($erros, 'email') ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="telefone">Telemóvel <span class="text-muted small">(opcional)</span></label>
                    <input class="form-control<?= campo_invalido($erros, 'telefone') ?>" type="tel" id="telefone" name="telefone" value="<?= old('telefone') ?>"
                           autocomplete="tel">
                    <?= msg_erro($erros, 'telefone') ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="data_nascimento">Data de nascimento</label>
                    <input class="form-control<?= campo_invalido($erros, 'data_nascimento') ?>" type="date" id="data_nascimento" name="data_nascimento"
                           value="<?= old('data_nascimento') ?>" max="<?= date('Y-m-d') ?>" required>
                    <?= msg_erro($erros, 'data_nascimento') ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="password">Palavra-passe</label>
                    <input class="form-control<?= campo_invalido($erros, 'password') ?>" type="password" id="password" name="password"
                           minlength="8" autocomplete="new-password" required>
                    <?= msg_erro($erros, 'password') ?>
                    <div class="form-text">8+ caracteres, com maiúscula, minúscula e número.</div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="password2">Repetir palavra-passe</label>
                    <input class="form-control<?= campo_invalido($erros, 'password2') ?>" type="password" id="password2" name="password2"
                           minlength="8" autocomplete="new-password" required>
                    <?= msg_erro($erros, 'password2') ?>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input<?= campo_invalido($erros, 'termos') ?>" type="checkbox" id="termos" name="termos" value="1" required>
                        <label class="form-check-label" for="termos">Aceito os termos e a política de privacidade.</label>
                        <?= msg_erro($erros, 'termos') ?>
                    </div>
                </div>
            </div>
            <div class="mt-3"><?= Captcha::campo($erros['captcha'] ?? null) ?></div>
            <button class="btn btn-azul w-100 py-2" type="submit">Criar conta</button>
        </form>
        

        <hr class="my-4">
        <p class="mb-0 text-center">Já tens conta? <a href="<?= e(url('auth', 'login')) ?>">Entra aqui</a>.</p>
    </div>
</section>
