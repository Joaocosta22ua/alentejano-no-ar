<section class="container py-5 text-center">
    <div class="display-1 text-muted" style="font-family: Fraunces, serif; font-weight: 500"><?= (int) $codigo ?></div>
    <h1 class="h3 titulo"><?= e($titulo) ?></h1>
    <p class="text-muted"><?= e($mensagem) ?></p>
    <a class="btn btn-azul mt-2" href="<?= e(url()) ?>"><i class="bi bi-house"></i> Voltar ao início</a>
</section>
