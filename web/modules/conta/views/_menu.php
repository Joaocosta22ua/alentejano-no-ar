<?php /** Navegação entre as páginas da área de cliente. */
$aqui = $_GET['a'] ?? 'index'; ?>
<nav class="conta-menu mb-4" aria-label="A minha conta">
    <?php foreach (['index' => 'Mapa e nível', 'reservas' => 'Viagens', 'pontos' => 'Pontos', 'definicoes' => 'Definições'] as $acao => $nome): ?>
        <a href="<?= e(url('conta', $acao)) ?>"<?= $aqui === $acao ? ' class="ativo" aria-current="page"' : '' ?>><?= $nome ?></a>
    <?php endforeach; ?>
</nav>
