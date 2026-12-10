<?php /** Variáveis: $cartoes, $erros */ ?>
<h1 class="h2 titulo mb-1">Cartões NFC</h1>
<p class="text-muted">Cartões de demonstração (tags NTAG) usados para simular pagamentos a bordo. Não são cartões bancários.
    Quando a app lê um cartão desconhecido mostra o UID: regista-o aqui com um saldo fictício.</p>

<div class="row g-3">
    <div class="col-lg-4">
        <form method="post" action="<?= e(url('admin', 'nfc')) ?>" class="cartao p-3" novalidate>
            <?= Csrf::campo() ?>
            <strong>Registar / atualizar cartão</strong>
            <div class="mt-2">
                <label class="form-label small" for="uid">UID (hexadecimal)</label>
                <input class="form-control font-monospace<?= campo_invalido($erros, 'uid') ?>" id="uid" name="uid" value="<?= old('uid') ?>" placeholder="04A1B2C3D4E580" required>
                <?= msg_erro($erros, 'uid') ?>
            </div>
            <div class="mt-2">
                <label class="form-label small" for="descricao">Descrição</label>
                <input class="form-control<?= campo_invalido($erros, 'descricao') ?>" id="descricao" name="descricao" value="<?= old('descricao') ?>" maxlength="80" placeholder="Cartão da apresentação" required>
                <?= msg_erro($erros, 'descricao') ?>
            </div>
            <div class="mt-2">
                <label class="form-label small" for="saldo">Saldo fictício (€)</label>
                <input class="form-control<?= campo_invalido($erros, 'saldo') ?>" id="saldo" name="saldo" value="<?= old('saldo', '100.00') ?>" inputmode="decimal">
                <?= msg_erro($erros, 'saldo') ?>
            </div>
            <button class="btn btn-azul w-100 mt-3" type="submit">Guardar cartão</button>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="cartao">
            <div class="table-responsive">
                <table class="table align-middle mb-0 tabela-admin">
                    <thead><tr><th>UID</th><th>Descrição</th><th class="text-end">Saldo</th><th>Usos</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($cartoes as $c): ?>
                        <tr class="<?= $c['ativo'] ? '' : 'text-muted' ?>">
                            <td class="font-monospace small"><?= e($c['uid']) ?></td>
                            <td><?= e($c['descricao']) ?></td>
                            <td class="text-end"><?= euros($c['saldo']) ?></td>
                            <td><?= (int) $c['usos'] ?></td>
                            <td><span class="badge text-bg-<?= $c['ativo'] ? 'success' : 'secondary' ?>"><?= $c['ativo'] ? 'ativo' : 'bloqueado' ?></span></td>
                            <td class="text-end">
                                <form method="post" action="<?= e(url('admin', 'nfcAtivo')) ?>">
                                    <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                    <button class="btn btn-sm btn-outline-secondary"><?= $c['ativo'] ? 'Bloquear' : 'Ativar' ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$cartoes): ?><tr><td colspan="6" class="text-muted p-3">Sem cartões registados.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
