<?php
/** Variáveis: $perfil, $viajantes, $metodos, $sociais, $sessoesApp, $erros */
$ci = fn(string $c) => campo_invalido($erros, $c);
$me = fn(string $c) => msg_erro($erros, $c);
$val = fn(string $c, $padrao = '') => isset($_SESSION['_old'][$c]) ? old($c) : e((string) $padrao);
$redes = ['visa' => 'Visa', 'mastercard' => 'Mastercard', 'amex' => 'American Express', 'outro' => 'Outro'];
?>
<section class="container py-4">
    <?php require __DIR__ . '/_menu.php'; ?>
    <h1 class="h2 titulo mb-3">Definições</h1>

    <div class="row g-4">
        <div class="col-lg-3">
            <nav class="cartao p-2 position-sticky definicoes-menu" style="top:90px" aria-label="Secções das definições">
                <a href="#perfil"><i class="bi bi-person"></i> Dados pessoais</a>
                <a href="#seguranca"><i class="bi bi-shield-lock"></i> Segurança</a>
                <a href="#viajantes"><i class="bi bi-people"></i> Viajantes e documentos</a>
                <a href="#pagamentos"><i class="bi bi-credit-card"></i> Métodos de pagamento</a>
                <a href="#aparencia"><i class="bi bi-circle-half"></i> Aparência</a>
                <a href="#apagar"><i class="bi bi-file-earmark-lock"></i> Privacidade e conta</a>
            </nav>
        </div>

        <div class="col-lg-9 d-grid gap-4">

            <!-- DADOS PESSOAIS -->
            <form id="perfil" class="cartao p-4" method="post" action="<?= e(url('conta', 'perfil')) ?>" novalidate>
                <?= Csrf::campo() ?>
                <h2 class="h5 mb-3">Dados pessoais</h2>
                <div class="row g-3">
                    <div class="col-sm-6"><label class="form-label" for="nome">Nome</label>
                        <input class="form-control<?= $ci('nome') ?>" id="nome" name="nome" value="<?= $val('nome', $perfil['nome']) ?>" maxlength="60" required><?= $me('nome') ?></div>
                    <div class="col-sm-6"><label class="form-label" for="apelido">Apelido</label>
                        <input class="form-control<?= $ci('apelido') ?>" id="apelido" name="apelido" value="<?= $val('apelido', $perfil['apelido']) ?>" maxlength="60" required><?= $me('apelido') ?></div>
                    <div class="col-sm-6"><label class="form-label" for="telefone">Telemóvel</label>
                        <input class="form-control<?= $ci('telefone') ?>" type="tel" id="telefone" name="telefone" value="<?= $val('telefone', $perfil['telefone']) ?>"><?= $me('telefone') ?></div>
                    <div class="col-sm-3"><label class="form-label" for="data_nascimento">Nascimento</label>
                        <input class="form-control<?= $ci('data_nascimento') ?>" type="date" id="data_nascimento" name="data_nascimento" value="<?= $val('data_nascimento', $perfil['data_nascimento']) ?>" max="<?= date('Y-m-d') ?>"><?= $me('data_nascimento') ?></div>
                    <div class="col-sm-3"><label class="form-label" for="nif">NIF <span class="text-muted small">(faturas)</span></label>
                        <input class="form-control<?= $ci('nif') ?>" id="nif" name="nif" value="<?= $val('nif', $perfil['nif']) ?>" inputmode="numeric" maxlength="9"><?= $me('nif') ?></div>
                    <div class="col-sm-6"><label class="form-label" for="email">Email</label>
                        <input class="form-control<?= $ci('email') ?>" type="email" id="email" name="email" value="<?= $val('email', $perfil['email']) ?>" data-email-original="<?= e($perfil['email']) ?>" required><?= $me('email') ?></div>
                    <div class="col-sm-6<?= isset($erros['password_email']) ? '' : ' d-none' ?>" id="caixa-password-email"><label class="form-label" for="password_email">Palavra-passe atual <span class="text-muted small">(para mudar o email)</span></label>
                        <input class="form-control<?= $ci('password_email') ?>" type="password" id="password_email" name="password_email" autocomplete="current-password"><?= $me('password_email') ?></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="small text-muted">Cliente desde <?= e(date('m/Y', strtotime($perfil['criado_em']))) ?></span>
                    <button class="btn btn-azul" type="submit">Guardar dados</button>
                </div>
            </form>

            <!-- SEGURANÇA -->
            <div id="seguranca" class="cartao p-4">
                <h2 class="h5 mb-3">Segurança</h2>
                <form method="post" action="<?= e(url('conta', 'password')) ?>" class="row g-3" novalidate>
                    <?= Csrf::campo() ?>
                    <?php if (!$sociais): ?>
                        <div class="col-sm-4"><label class="form-label" for="atual">Palavra-passe atual</label>
                            <input class="form-control<?= $ci('atual') ?>" type="password" id="atual" name="atual" autocomplete="current-password" required><?= $me('atual') ?></div>
                    <?php endif; ?>
                    <div class="col-sm-4"><label class="form-label" for="nova">Nova palavra-passe</label>
                        <input class="form-control<?= $ci('nova') ?>" type="password" id="nova" name="nova" autocomplete="new-password" minlength="8" required><?= $me('nova') ?></div>
                    <div class="col-sm-4"><label class="form-label" for="nova2">Repetir</label>
                        <input class="form-control<?= $ci('nova2') ?>" type="password" id="nova2" name="nova2" autocomplete="new-password" required><?= $me('nova2') ?></div>
                    <div class="col-12 d-flex justify-content-between align-items-center">
                        <span class="form-text">8+ caracteres com maiúscula, minúscula e número. Termina as sessões da app.</span>
                        <button class="btn btn-azul" type="submit"><?= $sociais ? 'Definir palavra-passe' : 'Mudar palavra-passe' ?></button>
                    </div>
                </form>
                <hr>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-semibold"><i class="bi bi-phone"></i> Sessões na app</div>
                        <div class="small text-muted"><?= $sessoesApp ?> dispositivo(s) com sessão iniciada</div>
                    </div>
                    <form method="post" action="<?= e(url('conta', 'terminarSessoes')) ?>">
                        <?= Csrf::campo() ?>
                        <button class="btn btn-sm btn-outline-secondary" <?= $sessoesApp ? '' : 'disabled' ?>>Terminar todas</button>
                    </form>
                </div>
            </div>

            <!-- VIAJANTES -->
            <div id="viajantes" class="cartao p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 mb-0">Viajantes e documentos</h2>
                    <button class="btn btn-sm btn-ocre" type="button" data-novo-viajante><i class="bi bi-plus-lg"></i> Adicionar</button>
                </div>
                <p class="small text-muted">Guarda os teus dados e os de quem costuma viajar contigo para preencher as compras num clique.</p>
                <?php foreach ($viajantes as $vj): ?>
                    <div class="linha-def">
                        <div>
                            <div class="fw-semibold"><?= e($vj['nome'] . ' ' . $vj['apelido']) ?> <?= $vj['eu_proprio'] ? '<span class="badge text-bg-light">Eu</span>' : '' ?></div>
                            <div class="small text-muted">
                                <?= $vj['data_nascimento'] ? e(date('d/m/Y', strtotime($vj['data_nascimento']))) : 'Sem data de nascimento' ?>
                                <?php if ($vj['documento_numero']): ?> · <?= $vj['documento_tipo'] === 'cc' ? 'CC' : 'Passaporte' ?> <?= e($vj['documento_numero']) ?>
                                    <?php if ($vj['documento_validade']): ?>(válido até <?= e(date('m/Y', strtotime($vj['documento_validade']))) ?>)<?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex gap-1">
                            <button class="btn btn-sm btn-outline-azul" type="button" data-editar-viajante='<?= e(json_encode($vj, JSON_UNESCAPED_UNICODE)) ?>'>Editar</button>
                            <form method="post" action="<?= e(url('conta', 'viajanteApagar')) ?>">
                                <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int) $vj['id'] ?>">
                                <button class="btn btn-sm btn-outline-secondary" aria-label="Remover <?= e($vj['nome']) ?>"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$viajantes): ?><div class="small text-muted">Ainda não guardaste viajantes.</div><?php endif; ?>

                <form method="post" action="<?= e(url('conta', 'viajante')) ?>" class="sub-form mt-3<?= array_filter(array_keys($erros), fn($k) => str_starts_with($k, 'v_')) ? '' : ' d-none' ?>" id="form-viajante" novalidate>
                    <?= Csrf::campo() ?>
                    <input type="hidden" name="viajante_id" id="viajante_id" value="<?= old('viajante_id') ?>">
                    <div class="row g-3">
                        <div class="col-sm-6"><label class="form-label" for="v_nome">Nome</label>
                            <input class="form-control<?= $ci('v_nome') ?>" id="v_nome" name="v_nome" value="<?= old('v_nome') ?>" maxlength="60" required><?= $me('v_nome') ?></div>
                        <div class="col-sm-6"><label class="form-label" for="v_apelido">Apelido</label>
                            <input class="form-control<?= $ci('v_apelido') ?>" id="v_apelido" name="v_apelido" value="<?= old('v_apelido') ?>" maxlength="60" required><?= $me('v_apelido') ?></div>
                        <div class="col-sm-4"><label class="form-label" for="v_data_nascimento">Nascimento</label>
                            <input class="form-control<?= $ci('v_data_nascimento') ?>" type="date" id="v_data_nascimento" name="v_data_nascimento" value="<?= old('v_data_nascimento') ?>"><?= $me('v_data_nascimento') ?></div>
                        <div class="col-sm-3"><label class="form-label" for="v_documento_tipo">Documento</label>
                            <select class="form-select" id="v_documento_tipo" name="v_documento_tipo">
                                <option value="">—</option>
                                <option value="cc" <?= old('v_documento_tipo') === 'cc' ? 'selected' : '' ?>>Cartão de Cidadão</option>
                                <option value="passaporte" <?= old('v_documento_tipo') === 'passaporte' ? 'selected' : '' ?>>Passaporte</option>
                            </select></div>
                        <div class="col-sm-5"><label class="form-label" for="v_documento_numero">N.º do documento</label>
                            <input class="form-control font-monospace<?= $ci('v_documento_numero') ?>" id="v_documento_numero" name="v_documento_numero" value="<?= old('v_documento_numero') ?>" placeholder="12345678 9 ZZ1" maxlength="20"><?= $me('v_documento_numero') ?></div>
                        <div class="col-sm-4"><label class="form-label" for="v_documento_validade">Válido até</label>
                            <input class="form-control<?= $ci('v_documento_validade') ?>" type="date" id="v_documento_validade" name="v_documento_validade" value="<?= old('v_documento_validade') ?>"><?= $me('v_documento_validade') ?></div>
                        <div class="col-sm-8 d-flex align-items-end">
                            <div class="form-check"><input class="form-check-input" type="checkbox" id="v_eu_proprio" name="v_eu_proprio" value="1" <?= old('v_eu_proprio') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="v_eu_proprio">Sou eu (preenche automaticamente o titular nas compras)</label></div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-cancelar-viajante>Cancelar</button>
                        <button class="btn btn-sm btn-azul" type="submit">Guardar viajante</button>
                    </div>
                </form>
            </div>

            <!-- MÉTODOS DE PAGAMENTO -->
            <div id="pagamentos" class="cartao p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 mb-0">Métodos de pagamento</h2>
                    <button class="btn btn-sm btn-ocre" type="button" data-novo-metodo><i class="bi bi-plus-lg"></i> Adicionar</button>
                </div>
                <div class="alert alert-info small py-2"><i class="bi bi-shield-check"></i>
                    Por segurança <strong>nunca guardamos o número completo do cartão</strong>: só um nome à tua escolha, a rede e os últimos 4 algarismos.
                    Os pagamentos neste projeto são simulados.</div>
                <?php foreach ($metodos as $mp): ?>
                    <div class="linha-def">
                        <div class="d-flex align-items-center gap-3">
                            <span class="icone-metodo"><i class="bi <?= $mp['tipo'] === 'mbway_simulado' ? 'bi-phone' : 'bi-credit-card-2-front' ?>"></i></span>
                            <div>
                                <div class="fw-semibold"><?= e($mp['alias']) ?> <?= $mp['predefinido'] ? '<span class="badge text-bg-primary">Predefinido</span>' : '' ?></div>
                                <div class="small text-muted"><?= $mp['tipo'] === 'mbway_simulado' ? 'MB WAY · ' . e($mp['telemovel_mascara'])
                                    : e($redes[$mp['rede']] ?? 'Cartão') . ' •••• ' . e($mp['ultimos4']) . ' · validade ' . e($mp['validade']) ?></div>
                            </div>
                        </div>
                        <div class="d-flex gap-1">
                            <?php if (!$mp['predefinido']): ?>
                                <form method="post" action="<?= e(url('conta', 'metodoPredefinido')) ?>">
                                    <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int) $mp['id'] ?>">
                                    <button class="btn btn-sm btn-outline-azul">Tornar predefinido</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('conta', 'metodoApagar')) ?>">
                                <?= Csrf::campo() ?><input type="hidden" name="id" value="<?= (int) $mp['id'] ?>">
                                <button class="btn btn-sm btn-outline-secondary" aria-label="Remover <?= e($mp['alias']) ?>"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$metodos): ?><div class="small text-muted">Ainda não guardaste métodos de pagamento.</div><?php endif; ?>

                <form method="post" action="<?= e(url('conta', 'metodo')) ?>" class="sub-form mt-3<?= array_filter(array_keys($erros), fn($k) => str_starts_with($k, 'm_')) ? '' : ' d-none' ?>" id="form-metodo" novalidate>
                    <?= Csrf::campo() ?>
                    <div class="d-flex gap-3 mb-3">
                        <div class="form-check"><input class="form-check-input" type="radio" name="m_tipo" id="m_cartao" value="cartao_simulado" <?= old('m_tipo', 'cartao_simulado') === 'cartao_simulado' ? 'checked' : '' ?>><label class="form-check-label" for="m_cartao">Cartão</label></div>
                        <div class="form-check"><input class="form-check-input" type="radio" name="m_tipo" id="m_mbway" value="mbway_simulado" <?= old('m_tipo') === 'mbway_simulado' ? 'checked' : '' ?>><label class="form-check-label" for="m_mbway">MB WAY</label></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6"><label class="form-label" for="m_alias">Nome para o reconheceres</label>
                            <input class="form-control<?= $ci('m_alias') ?>" id="m_alias" name="m_alias" value="<?= old('m_alias') ?>" maxlength="40" placeholder="Ex.: Visa pessoal" required><?= $me('m_alias') ?></div>
                        <div class="col-sm-6 so-cartao"><label class="form-label" for="m_rede">Rede</label>
                            <select class="form-select<?= $ci('m_rede') ?>" id="m_rede" name="m_rede">
                                <?php foreach ($redes as $k => $n): ?><option value="<?= $k ?>" <?= old('m_rede') === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?>
                            </select><?= $me('m_rede') ?></div>
                        <div class="col-sm-6 so-cartao"><label class="form-label" for="m_ultimos4">Últimos 4 algarismos</label>
                            <div class="input-group"><span class="input-group-text font-monospace">•••• •••• ••••</span>
                                <input class="form-control font-monospace<?= $ci('m_ultimos4') ?>" id="m_ultimos4" name="m_ultimos4" value="<?= old('m_ultimos4') ?>" inputmode="numeric" maxlength="4" pattern="\d{4}" autocomplete="off"><?= $me('m_ultimos4') ?></div></div>
                        <div class="col-sm-6 so-cartao"><label class="form-label" for="m_validade">Validade (MM/AA)</label>
                            <input class="form-control<?= $ci('m_validade') ?>" id="m_validade" name="m_validade" value="<?= old('m_validade') ?>" placeholder="08/29" maxlength="5" autocomplete="off"><?= $me('m_validade') ?></div>
                        <div class="col-sm-6 so-mbway d-none"><label class="form-label" for="m_telemovel">Telemóvel MB WAY</label>
                            <input class="form-control<?= $ci('m_telemovel') ?>" type="tel" id="m_telemovel" name="m_telemovel" value="<?= old('m_telemovel') ?>" placeholder="912 345 678"><?= $me('m_telemovel') ?>
                            <div class="form-text">Só guardamos uma versão mascarada (9•• ••• 678).</div></div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-cancelar-metodo>Cancelar</button>
                        <button class="btn btn-sm btn-azul" type="submit">Guardar método</button>
                    </div>
                </form>
            </div>

            <!-- APARÊNCIA -->
            <div id="aparencia" class="cartao p-4">
                <h2 class="h5 mb-3">Aparência</h2>
                <div class="btn-group" role="group" aria-label="Tema do site">
                    <input type="radio" class="btn-check" name="tema" id="tema-auto" value="auto" data-escolher-tema>
                    <label class="btn btn-outline-azul" for="tema-auto"><i class="bi bi-circle-half"></i> Automático</label>
                    <input type="radio" class="btn-check" name="tema" id="tema-claro" value="claro" data-escolher-tema>
                    <label class="btn btn-outline-azul" for="tema-claro"><i class="bi bi-sun"></i> Claro</label>
                    <input type="radio" class="btn-check" name="tema" id="tema-escuro" value="escuro" data-escolher-tema>
                    <label class="btn btn-outline-azul" for="tema-escuro"><i class="bi bi-moon-stars"></i> Escuro</label>
                </div>
                <div class="form-text">"Automático" segue o tema do teu computador ou telemóvel.</div>
            </div>

            <!-- PRIVACIDADE / APAGAR -->
            <div id="apagar" class="cartao p-4">
                <h2 class="h5 mb-3">Privacidade e conta</h2>
                <div class="linha-def">
                    <div><div class="fw-semibold">Descarregar os meus dados</div>
                        <div class="small text-muted">Um ficheiro com tudo o que guardamos sobre ti (RGPD, direito de portabilidade).</div></div>
                    <a class="btn btn-sm btn-outline-azul" href="<?= e(url('conta', 'exportar')) ?>"><i class="bi bi-download"></i> Descarregar</a>
                </div>
                <div class="zona-perigo mt-3">
                    <div class="fw-semibold text-danger">Apagar conta</div>
                    <p class="small mb-2">Apaga os teus dados pessoais, viajantes, métodos de pagamento e pontos. As reservas ficam guardadas sem os teus dados,
                        porque a lei obriga a manter os registos de faturação. <strong>Não dá para desfazer.</strong></p>
                    <form method="post" action="<?= e(url('conta', 'apagar')) ?>" class="row g-2 align-items-end" novalidate>
                        <?= Csrf::campo() ?>
                        <?php if (!$sociais): ?>
                            <div class="col-sm-4"><label class="form-label small" for="password_apagar">Palavra-passe</label>
                                <input class="form-control form-control-sm<?= $ci('password_apagar') ?>" type="password" id="password_apagar" name="password_apagar" autocomplete="current-password"><?= $me('password_apagar') ?></div>
                        <?php endif; ?>
                        <div class="col-sm-4"><label class="form-label small" for="confirmar">Escreve <strong>APAGAR</strong></label>
                            <input class="form-control form-control-sm<?= $ci('confirmar') ?>" id="confirmar" name="confirmar" autocomplete="off"><?= $me('confirmar') ?></div>
                        <div class="col-sm-4"><button class="btn btn-sm btn-danger w-100" type="submit">Apagar a minha conta</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<script src="<?= e(asset('js/definicoes.js')) ?>"></script>
