<?php
/** Layout principal. Variáveis: $conteudo, $titulo */
$u = Auth::utilizador();
$app = config('app')['nome'];
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ? "$titulo · $app" : "$app · Voa com calma") ?></title>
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-ana sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url()) ?>">
            <img class="logo-simbolo" src="<?= e(asset('img/simbolo.svg')) ?>" alt="" width="36" height="36">
            <span class="logo-texto">alentejano <em>no ar</em></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                aria-controls="menu" aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?= e(url('voos', 'pesquisar')) ?>">Voos</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('home', 'destinos')) ?>">Destinos</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('reservas', 'gerir')) ?>">Gerir reserva</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('home', 'pontos')) ?>">Programa de pontos</a></li>
            </ul>
            <ul class="navbar-nav align-items-lg-center gap-lg-2">
                <li class="nav-item"><button class="btn-tema" type="button" data-alternar-tema title="Mudar tema (claro/escuro)" aria-label="Mudar tema">
                    <i class="bi bi-moon-stars"></i><i class="bi bi-sun"></i></button></li>
                <?php if ($u): ?>
                    <?php if ($u['role'] === 'admin'): ?>
                        <li class="nav-item"><a class="btn btn-sm btn-ocre" href="<?= e(url('admin')) ?>"><i class="bi bi-speedometer2"></i> Back-office</a></li>
                    <?php endif; ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar"><?= e(mb_substr($u['nome'], 0, 1)) ?></span>
                            <?= e($u['nome']) ?>
                            <?php if ($u['role'] === 'cliente'): ?>
                                <span class="badge selo-nivel" style="--nivel:<?= e($u['nivel_cor']) ?>"><?= e($u['nivel_nome']) ?></span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if ($u['role'] === 'cliente'): ?>
                                <li><a class="dropdown-item" href="<?= e(url('conta')) ?>"><i class="bi bi-globe-europe-africa"></i> A minha conta</a></li>
                                <li><a class="dropdown-item" href="<?= e(url('conta', 'reservas')) ?>"><i class="bi bi-ticket-perforated"></i> As minhas viagens</a></li>
                                <li><a class="dropdown-item" href="<?= e(url('conta', 'pontos')) ?>"><i class="bi bi-award"></i> <?= number_format((int) $u['pontos_saldo'], 0, ',', ' ') ?> pontos</a></li>
                                <li><a class="dropdown-item" href="<?= e(url('conta', 'definicoes')) ?>"><i class="bi bi-gear"></i> Definições</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li>
                                <form method="post" action="<?= e(url('auth', 'logout')) ?>">
                                    <?= Csrf::campo() ?>
                                    <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right"></i> Sair</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('auth', 'login')) ?>">Entrar</a></li>
                    <li class="nav-item"><a class="btn btn-sm btn-azul" href="<?= e(url('auth', 'registo')) ?>">Criar conta</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main>
    <?php $mensagens = flashes(); if ($mensagens): ?>
        <div class="container mt-3">
            <?php foreach ($mensagens as $f):
                $cls = ['sucesso' => 'success', 'erro' => 'danger', 'aviso' => 'warning', 'info' => 'info'][$f['tipo']] ?? 'info'; ?>
                <div class="alert alert-<?= $cls ?> alert-dismissible fade show" role="alert">
                    <?= e($f['msg']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $conteudo ?>
</main>

<footer class="rodape mt-5">
    <div class="faixa-azul"></div>
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-md-5">
                <div class="d-flex align-items-center gap-2 mb-2"><img class="logo-simbolo" src="<?= e(asset('img/simbolo.svg')) ?>" alt="" width="40" height="40"><span class="logo-texto fs-4">alentejano <em>no ar</em></span></div>
                <p class="text-white-50 mb-0">Com a calma do Alentejo, chegamos a todo o lado.<br>Projeto académico · CTeSP · <?= date('Y') ?></p>
            </div>
            <div class="col-6 col-md-3">
                <h6 class="small text-white-50 fw-normal">Viajar</h6>
                <ul class="list-unstyled">
                    <li><a href="<?= e(url('voos', 'pesquisar')) ?>">Procurar voos</a></li>
                    <li><a href="<?= e(url('reservas', 'gerir')) ?>">Gerir reserva</a></li>
                    <li><a href="<?= e(url('home', 'destinos')) ?>">Destinos</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <h6 class="small text-white-50 fw-normal">A companhia</h6>
                <ul class="list-unstyled">
                    <li><a href="<?= e(url('home', 'pontos')) ?>">Programa de pontos</a></li>
                    <li><a href="<?= e(url('home', 'frota')) ?>">A nossa frota</a></li>
                    <li><a href="<?= e(url('home', 'cookies')) ?>">Política de cookies</a></li>
                    <li><a href="#" data-abrir-cookies>Preferências de cookies</a></li>
                </ul>
            </div>
        </div>
    </div>
</footer>

<?php require __DIR__ . '/_cookies.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
