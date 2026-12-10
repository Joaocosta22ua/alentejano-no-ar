<?php /** Variáveis: $registos */ ?>
<h1 class="h2 titulo mb-1">Auditoria</h1>
<p class="text-muted">Últimas 200 ações feitas por administradores.</p>
<div class="cartao">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 tabela-admin">
            <thead><tr><th>Data (UTC)</th><th>Admin</th><th>Ação</th><th>Alvo</th><th>Detalhes</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($registos as $r): ?>
                <tr>
                    <td class="small text-nowrap"><?= e(date('d/m/Y H:i:s', strtotime($r['criado_em']))) ?></td>
                    <td class="small"><?= e($r['email'] ?? '—') ?></td>
                    <td><code><?= e($r['acao']) ?></code></td>
                    <td class="small"><?= e(($r['entidade'] ?? '') . ($r['entidade_id'] ? ' #' . $r['entidade_id'] : '')) ?></td>
                    <td class="small text-muted text-break" style="max-width:380px"><?= e(mb_strimwidth((string) $r['detalhes'], 0, 160, '…')) ?></td>
                    <td class="small text-muted"><?= e($r['ip']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$registos): ?><tr><td colspan="6" class="text-muted p-3">Sem registos.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
