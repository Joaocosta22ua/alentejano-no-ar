<?php
/** Layout do back-office. Variáveis: $conteudo, $titulo, $seccao */
$u = Auth::utilizador();
$menu = [
    'painel'    => ['index', 'bi-speedometer2', 'Painel'],
    'voos'      => ['voos', 'bi-airplane', 'Voos'],
    'frota'     => ['frota', 'bi-gear-wide-connected', 'Frota'],
    'produtos'  => ['produtos', 'bi-basket2', 'Loja de bordo'],
    'nfc'       => ['nfc', 'bi-credit-card-2-front', 'Cartões NFC'],
    'clientes'  => ['clientes', 'bi-people', 'Clientes'],
    'auditoria' => ['auditoria', 'bi-journal-text', 'Auditoria'],
];
$seccao = $seccao ?? '';
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Back-office · Alentejano no Ar</title>
    <script>
        /* Tema: aplica antes de desenhar a página (sem "piscar"). Escolha guardada só neste browser. */
        (function () {
            var t = 'auto';
            try { t = localStorage.getItem('ana_tema') || 'auto'; } catch (e) {}
            var escuro = t === 'escuro' || (t === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.setAttribute('data-tema', escuro ? 'escuro' : 'claro');
            document.documentElement.setAttribute('data-bs-theme', escuro ? 'dark' : 'light');
        })();
    </script>
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="icon" href="<?= e(asset('img/favicon-32.png')) ?>" sizes="32x32" type="image/png">
    <link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
    <meta name="theme-color" content="#13336A">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="admin">
<div class="admin-grelha">
    <aside class="admin-lado">
        <a class="d-flex align-items-center gap-2 text-decoration-none mb-4" href="<?= e(url('admin')) ?>">
            <img class="logo-simbolo" src="<?= e(asset('img/simbolo.svg')) ?>" alt="" width="36" height="36">
            <span class="logo-texto text-white fs-6">alentejano <em>no ar</em><br><small class="text-white-50 fw-normal" style="font-family:Inter">Back-office</small></span>
        </a>
        <nav class="d-grid gap-1">
            <?php foreach ($menu as $chave => [$acao, $icone, $nome]): ?>
                <a class="admin-link<?= $seccao === $chave ? ' ativo' : '' ?>" href="<?= e(url('admin', $acao)) ?>"><i class="bi <?= $icone ?>"></i> <?= $nome ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="mt-auto pt-4 small">
            <button class="admin-link border-0 bg-transparent w-100 text-start" type="button" data-alternar-tema><i class="bi bi-circle-half"></i> Tema claro/escuro</button>
            <a class="admin-link" href="<?= e(url()) ?>"><i class="bi bi-box-arrow-up-right"></i> Ver site</a>
            <div class="text-white-50 mt-2 px-2"><?= e($u['email'] ?? '') ?></div>
            <form method="post" action="<?= e(url('auth', 'logout')) ?>" class="px-2 mt-1">
                <?= Csrf::campo() ?>
                <button class="btn btn-link p-0 text-white-50 small" type="submit"><i class="bi bi-box-arrow-right"></i> Sair</button>
            </form>
        </div>
    </aside>

    <main class="admin-principal">
        <?php foreach (flashes() as $f):
            $cls = ['sucesso' => 'success', 'erro' => 'danger', 'aviso' => 'warning', 'info' => 'info'][$f['tipo']] ?? 'info'; ?>
            <div class="alert alert-<?= $cls ?> alert-dismissible fade show" role="alert">
                <?= e($f['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        <?php endforeach; ?>
        <?= $conteudo ?>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
