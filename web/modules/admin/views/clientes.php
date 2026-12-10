<?php /** Variáveis: $clientes, $q */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <h1 class="h2 titulo mb-0">Clientes</h1>
    <form method="get" class="d-flex gap-2">
        <input type="hidden" name="m" value="admin"><input type="hidden" name="a" value="clientes">
        <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Nome ou email" aria-label="Procurar cliente">
        <button class="btn btn-sm btn-azul" type="submit"><i class="bi bi-search"></i></button>
    </form>
</div>
<div class="cartao">
    <div class="table-responsive">
        <table class="table align-middle mb-0 tabela-admin">
            <thead><tr><th>Cliente</th><th>Nível</th><th class="text-end">Pontos</th><th>Reservas</th><th>Último login</th><th>Conta</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($clientes as $c): ?>
                <tr class="<?= $c['ativo'] ? '' : 'text-muted' ?>">
                    <td><div class="fw-semibold"><?= e($c['nome'] . ' ' . $c['apelido']) ?></div><div class="small text-muted"><?= e($c['email']) ?></div></td>
                    <td><span class="badge selo-nivel" style="--nivel:<?= e($c['cor_hex']) ?>"><?= e($c['nivel']) ?></span></td>
                    <td class="text-end"><?= number_format((int) $c['pontos_saldo'], 0, ',', ' ') ?><div class="small text-muted"><?= number_format((int) $c['pontos_acumulados'], 0, ',', ' ') ?> acum.</div></td>
                    <td><?= (int) $c['reservas'] ?></td>
                    <td class="small"><?= $c['ultimo_login'] ? e(date('d/m/Y H:i', strtotime($c['ultimo_login']))) : '—' ?></td>
                    <td><span class="badge text-bg-<?= $c['ativo'] ? 'success' : 'secondary' ?>"><?= $c['ativo'] ? 'ativa' : 'desativada' ?></span></td>
                    <td class="text-end">
                        <form method="post" action="<?= e(url('admin', 'clienteAtivo')) ?>">
                            <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <button class="btn btn-sm btn-outline-secondary"><?= $c['ativo'] ? 'Desativar' : 'Ativar' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$clientes): ?><tr><td colspan="7" class="text-muted p-3">Nenhum cliente encontrado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
