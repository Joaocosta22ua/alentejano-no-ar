<?php
/** Variáveis: $voo, $numPax, $calc, $nivel, $u, $erros, $passageiros, $contacto, $metodo, $lugares, $classeCod */
$val = fn(int $i, string $c, string $padrao = '') => e($passageiros[$i][$c] ?? $padrao);
$err = fn(int $i, string $c) => $erros["p{$i}_{$c}"] ?? null;

// Agrupar lugares por fila
$filas = [];
foreach ($lugares as $l) {
    $filas[(int) $l['fila']][] = $l;
}
?>
<section class="pt-4">
    <div class="container">
        <h1 class="h2 mb-0"><?= e($voo['origem_cidade']) ?> <i class="bi bi-arrow-right"></i> <?= e($voo['destino_cidade']) ?></h1>
        <div class="text-muted">
            <?= e($voo['classe_nome']) ?> · <?= e($voo['numero_voo']) ?> · <?= e(hora_local($voo['partida'], $voo['origem_fuso'], 'd/m/Y H:i')) ?>
            → <?= e(hora_local($voo['chegada'], $voo['destino_fuso'], 'H:i')) ?> (hora local)
        </div>
    </div>
</section>

<div class="container my-4">
    <?php if (!empty($erros['geral'])): ?>
        <div class="alert alert-danger"><?= e($erros['geral']) ?></div>
    <?php elseif ($erros): ?>
        <div class="alert alert-warning">Há campos por corrigir. Revê os dados assinalados a vermelho.</div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('reservas', 'nova')) ?>" id="form-reserva" novalidate>
        <?= Csrf::campo() ?>
        <input type="hidden" name="voo" value="<?= (int) $voo['id'] ?>">
        <input type="hidden" name="classe" value="<?= e($classeCod) ?>">
        <input type="hidden" name="passageiros" value="<?= (int) $numPax ?>">

        <div class="row g-4">
            <div class="col-lg-8">

                <?php if (!$u): ?>
                    <div class="cartao p-3 mb-3 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-award text-ocre"></i> Com conta ganharias <strong>pontos</strong> nesta compra.</span>
                        <a class="btn btn-sm btn-outline-azul" href="<?= e(url('auth', 'login')) ?>">Entrar</a>
                    </div>
                <?php endif; ?>

                <!-- PASSAGEIROS -->
                <?php $eu = array_values(array_filter($viajantes, fn($x) => $x['eu_proprio']))[0] ?? null;
                for ($i = 0; $i < $numPax; $i++):
                    $titular = $u && $u['role'] === 'cliente' && $i === 0; ?>
                    <div class="cartao p-4 mb-3 passageiro" data-indice="<?= $i ?>">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 mb-0">Passageiro <?= $i + 1 ?></h2>
                            <span class="badge text-bg-light lugar-escolhido" data-para="<?= $i ?>">Lugar: atribuído automaticamente</span>
                        </div>
                        <input type="hidden" name="p[<?= $i ?>][lugar_id]" value="<?= $val($i, 'lugar_id') ?>" data-lugar-input="<?= $i ?>">
                        <?php if ($viajantes): ?>
                            <div class="mb-3">
                                <label class="form-label small text-muted" for="viaj<?= $i ?>"><i class="bi bi-person-lines-fill"></i> Preencher com um viajante guardado</label>
                                <select class="form-select form-select-sm" id="viaj<?= $i ?>" data-preencher-viajante="<?= $i ?>">
                                    <option value="">—</option>
                                    <?php foreach ($viajantes as $vj): ?>
                                        <option value="<?= (int) $vj['id'] ?>" data-nome="<?= e($vj['nome']) ?>" data-apelido="<?= e($vj['apelido']) ?>"
                                                data-dn="<?= e($vj['data_nascimento']) ?>" data-doc-tipo="<?= e($vj['documento_tipo']) ?>" data-doc-num="<?= e($vj['documento_numero']) ?>">
                                            <?= e($vj['nome'] . ' ' . $vj['apelido']) ?><?= $vj['eu_proprio'] ? ' (eu)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <?php if ($titular): ?>
                            <input type="hidden" name="p[<?= $i ?>][titular]" value="1">
                        <?php endif; ?>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label" for="p<?= $i ?>nome">Nome</label>
                                <input class="form-control<?= $err($i, 'nome') ? ' is-invalid' : '' ?>" id="p<?= $i ?>nome" name="p[<?= $i ?>][nome]"
                                       value="<?= $val($i, 'nome', $titular ? $u['nome'] : '') ?>" maxlength="60" required>
                                <div class="invalid-feedback"><?= e($err($i, 'nome')) ?></div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="p<?= $i ?>apelido">Apelido</label>
                                <input class="form-control<?= $err($i, 'apelido') ? ' is-invalid' : '' ?>" id="p<?= $i ?>apelido" name="p[<?= $i ?>][apelido]"
                                       value="<?= $val($i, 'apelido', $titular ? $u['apelido'] : '') ?>" maxlength="60" required>
                                <div class="invalid-feedback"><?= e($err($i, 'apelido')) ?></div>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" for="p<?= $i ?>dn">Data de nascimento</label>
                                <input class="form-control<?= $err($i, 'data_nascimento') ? ' is-invalid' : '' ?>" type="date" id="p<?= $i ?>dn"
                                       name="p[<?= $i ?>][data_nascimento]" value="<?= $val($i, 'data_nascimento', $titular && $eu ? (string) $eu['data_nascimento'] : '') ?>" max="<?= date('Y-m-d') ?>" required>
                                <div class="invalid-feedback"><?= e($err($i, 'data_nascimento')) ?></div>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" for="p<?= $i ?>dt">Documento</label>
                                <select class="form-select" id="p<?= $i ?>dt" name="p[<?= $i ?>][documento_tipo]">
                                    <option value="cc" <?= ($passageiros[$i]['documento_tipo'] ?? '') === 'cc' ? 'selected' : '' ?>>Cartão de Cidadão</option>
                                    <option value="passaporte" <?= ($passageiros[$i]['documento_tipo'] ?? '') === 'passaporte' ? 'selected' : '' ?>>Passaporte</option>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" for="p<?= $i ?>dnum">N.º do documento <span class="text-muted small">(opcional)</span></label>
                                <input class="form-control<?= $err($i, 'documento_numero') ? ' is-invalid' : '' ?>" id="p<?= $i ?>dnum"
                                       name="p[<?= $i ?>][documento_numero]" value="<?= $val($i, 'documento_numero', $titular && $eu ? (string) $eu['documento_numero'] : '') ?>" maxlength="20">
                                <div class="invalid-feedback"><?= e($err($i, 'documento_numero')) ?></div>
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>

                <!-- MAPA DE LUGARES -->
                <div class="cartao p-4 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 mb-0">Escolhe os lugares <span class="text-muted small fw-normal">(opcional)</span></h2>
                        <div class="d-flex align-items-center gap-2 small">
                            <span>A escolher para:</span>
                            <select class="form-select form-select-sm w-auto" id="pax-ativo">
                                <?php for ($i = 0; $i < $numPax; $i++): ?>
                                    <option value="<?= $i ?>">Passageiro <?= $i + 1 ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="legenda-lugares small mb-3">
                        <span><i class="lugar-mini livre"></i> Livre</span>
                        <span><i class="lugar-mini ocupado"></i> Ocupado</span>
                        <span><i class="lugar-mini meu"></i> Escolhido</span>
                        <span><i class="lugar-mini outra"></i> Outra classe</span>
                    </div>
                    <div class="aviao">
                        <div class="aviao-nariz"><i class="bi bi-airplane-fill"></i> Frente</div>
                        <?php foreach ($filas as $fila => $ls): ?>
                            <div class="fila">
                                <span class="num-fila"><?= $fila ?></span>
                                <?php foreach ($ls as $k => $l):
                                    $daClasse = (int) $l['classe_id'] === (int) $voo['classe_id'];
                                    $estado = !$daClasse ? 'outra' : ($l['ocupado'] ? 'ocupado' : 'livre');
                                    $corredorAntes = $k > 0 && $ls[$k - 1]['tipo'] === 'corredor' && $l['tipo'] === 'corredor'; ?>
                                    <?php if ($corredorAntes): ?><span class="corredor"></span><?php endif; ?>
                                    <button type="button" class="lugar <?= $estado ?><?= $l['saida_emergencia'] ? ' emergencia' : '' ?>"
                                            data-lugar="<?= (int) $l['id'] ?>" data-nome="<?= $fila . e($l['letra']) ?>"
                                            title="<?= $fila . e($l['letra']) ?> · <?= e($l['tipo']) ?><?= $l['saida_emergencia'] ? ' · saída de emergência' : '' ?>"
                                            <?= $estado !== 'livre' ? 'disabled' : '' ?>><?= e($l['letra']) ?></button>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- CONTACTO -->
                <div class="cartao p-4 mb-3">
                    <h2 class="h5 mb-3">Contacto da reserva</h2>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="cn">Nome</label>
                            <input class="form-control<?= campo_invalido($erros, 'contacto_nome') ?>" id="cn" name="contacto_nome" value="<?= e($contacto['nome']) ?>" maxlength="120" required>
                            <?= msg_erro($erros, 'contacto_nome') ?>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="ce">Email</label>
                            <input class="form-control<?= campo_invalido($erros, 'contacto_email') ?>" type="email" id="ce" name="contacto_email" value="<?= e($contacto['email']) ?>" required>
                            <?= msg_erro($erros, 'contacto_email') ?>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="ct">Telemóvel <span class="text-muted small">(opcional)</span></label>
                            <input class="form-control<?= campo_invalido($erros, 'contacto_telefone') ?>" type="tel" id="ct" name="contacto_telefone" value="<?= e($contacto['telefone']) ?>">
                            <?= msg_erro($erros, 'contacto_telefone') ?>
                        </div>
                    </div>
                </div>

                <!-- PAGAMENTO SIMULADO -->
                <div class="cartao p-4">
                    <h2 class="h5 mb-1">Pagamento</h2>
                    <p class="small text-muted">Pagamento <strong>simulado</strong> para efeitos académicos. Não é pedido nenhum dado bancário.</p>
                    <?php if ($metodos): ?>
                        <div class="small fw-semibold mb-2">Os teus métodos guardados</div>
                        <div class="row g-2 mb-3">
                            <?php foreach ($metodos as $k => $mp): ?>
                                <div class="col-sm-6">
                                    <label class="tarifa d-flex align-items-center gap-2 w-100">
                                        <input class="form-check-input mt-0" type="radio" name="metodo" value="<?= e($mp['tipo']) ?>" <?= $k === 0 && !metodo_post() ? 'checked' : '' ?>>
                                        <i class="bi <?= $mp['tipo'] === 'mbway_simulado' ? 'bi-phone text-barro' : 'bi-credit-card-2-front text-azul' ?> fs-4"></i>
                                        <span><strong><?= e($mp['alias']) ?></strong><br>
                                            <span class="small text-muted"><?= $mp['tipo'] === 'mbway_simulado' ? 'MB WAY ' . e($mp['telemovel_mascara']) : e(ucfirst((string) $mp['rede'])) . ' •••• ' . e($mp['ultimos4']) ?></span></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="small fw-semibold mb-2">Ou outro método</div>
                    <?php endif; ?>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label class="tarifa d-flex align-items-center gap-2 w-100">
                                <input class="form-check-input mt-0" type="radio" name="metodo" value="cartao_simulado" <?= $metodo === 'cartao_simulado' && (!$metodos || metodo_post()) ? 'checked' : '' ?>>
                                <i class="bi bi-credit-card fs-4 text-azul"></i> Cartão (simulado)
                            </label>
                        </div>
                        <div class="col-sm-6">
                            <label class="tarifa d-flex align-items-center gap-2 w-100">
                                <input class="form-check-input mt-0" type="radio" name="metodo" value="mbway_simulado" <?= $metodo === 'mbway_simulado' && (!$metodos || metodo_post()) ? 'checked' : '' ?>>
                                <i class="bi bi-phone fs-4 text-barro"></i> MB WAY (simulado)
                            </label>
                        </div>
                    </div>
                    <div class="form-check mt-3">
                        <input class="form-check-input<?= campo_invalido($erros, 'contacto_aceito') ?>" type="checkbox" id="aceito" name="aceito" value="1" required>
                        <label class="form-check-label" for="aceito">Confirmo que os dados estão corretos e aceito as condições da tarifa.</label>
                    </div>
                </div>
            </div>

            <!-- RESUMO -->
            <div class="col-lg-4">
                <div class="cartao p-4 position-sticky" style="top:90px">
                    <h2 class="h5">Resumo</h2>
                    <ul class="list-unstyled small mb-3">
                        <li><i class="bi bi-airplane"></i> <?= e($voo['numero_voo']) ?> · <?= e($voo['modelo']) ?> "<?= e($voo['aviao_nome']) ?>"</li>
                        <li><i class="bi bi-clock"></i> Duração <?= e(duracao($voo['partida'], $voo['chegada'])) ?></li>
                        <li><i class="bi bi-suitcase"></i> <?= $voo['bagagem_incluida_kg'] ? (int) $voo['bagagem_incluida_kg'] . ' kg de bagagem incluída' : 'Só bagagem de mão' ?></li>
                    </ul>
                    <div class="d-flex justify-content-between"><span><?= (int) $numPax ?> × <?= euros($voo['preco']) ?></span><span class="text-nowrap"><?= euros($calc['subtotal']) ?></span></div>
                    <?php if ($calc['desconto'] > 0): ?>
                        <div class="d-flex justify-content-between text-success">
                            <span>Desconto nível <?= e($nivel['nome']) ?> (<?= rtrim(rtrim(number_format($calc['descPct'], 2, ',', ''), '0'), ',') ?>%)</span>
                            <span class="text-nowrap">−<?= euros($calc['desconto']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between text-success<?= $codigoDesconto ? '' : ' d-none' ?>" id="linha-codigo">
                        <span id="linha-codigo-nome">Código de pontos</span><span id="linha-codigo-valor" class="text-nowrap"></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-end">
                        <strong>Total</strong><span class="preco text-azul fs-3 fw-semibold" id="total-final" data-total="<?= e($calc['total']) ?>"><?= euros($calc['total']) ?></span>
                    </div>

                    <?php if ($u && $u['role'] === 'cliente'): ?>
                        <div class="mt-3" id="caixa-codigo" data-url="<?= e(url('reservas', 'codigo')) ?>"
                             data-voo="<?= (int) $voo['id'] ?>" data-classe="<?= e($classeCod) ?>" data-passageiros="<?= (int) $numPax ?>">
                            <label class="form-label small mb-1" for="codigo_desconto"><i class="bi bi-ticket-perforated"></i> Código de desconto (pontos)</label>
                            <div class="input-group input-group-sm">
                                <input class="form-control text-uppercase font-monospace<?= campo_invalido($erros, 'codigo_desconto') ?>" id="codigo_desconto"
                                       name="codigo_desconto" value="<?= e($codigoDesconto) ?>" maxlength="10" placeholder="A1B2C3D4E5" autocomplete="off">
                                <button class="btn btn-outline-azul" type="button" id="aplicar-codigo">Aplicar</button>
                            </div>
                            <div class="small mt-1" id="msg-codigo"></div>
                            <?php if ($codigosAtivos): ?>
                                <div class="small text-muted mt-2">Os teus códigos:</div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <?php foreach ($codigosAtivos as $ca): ?>
                                        <button type="button" class="btn btn-sm chip-codigo" data-usar-codigo="<?= e($ca['codigo']) ?>" title="<?= e($ca['nome']) ?>">
                                            <?= e($ca['codigo']) ?> · <?= e(mb_strimwidth($ca['nome'], 0, 22, '…')) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($calc['pontos']): ?>
                        <div class="small text-ocre mt-1" id="pontos-previstos" data-original="Vais ganhar <?= number_format($calc['pontos'], 0, ',', ' ') ?> pontos"><i class="bi bi-award"></i> Vais ganhar <?= number_format($calc['pontos'], 0, ',', ' ') ?> pontos</div>
                    <?php endif; ?>
                    <button class="btn btn-ocre w-100 py-2 mt-3" type="submit"><i class="bi bi-lock"></i> Pagar e confirmar</button>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="<?= e(asset('js/lugares.js')) ?>"></script>
<script src="<?= e(asset('js/reserva.js')) ?>"></script>
