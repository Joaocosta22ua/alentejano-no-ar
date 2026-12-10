<?php $escolha = $_COOKIE['ana_consentimento'] ?? null; ?>
<section class="container py-5" style="max-width:860px">
    <h1 class="secao-titulo">Política de cookies</h1>
    <p>Um cookie é um pequeno ficheiro que o site guarda no teu browser. Usamos o mínimo possível e
        <strong>nenhum cookie de publicidade ou de rastreamento</strong>.</p>

    <div class="cartao p-3 my-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>A tua escolha atual: <strong><?= $escolha === 'todos' ? 'essenciais + preferências' : ($escolha === 'essenciais' ? 'só essenciais' : 'ainda não escolheste') ?></strong></div>
        <button type="button" class="btn btn-sm btn-outline-azul" data-abrir-cookies>Alterar preferências</button>
    </div>

    <div class="cartao">
        <div class="table-responsive">
            <table class="table align-middle mb-0 tabela-admin">
                <thead><tr><th>Cookie</th><th>Tipo</th><th>Para que serve</th><th>Duração</th></tr></thead>
                <tbody>
                <tr><td><code>ANA_SESSAO</code></td><td><span class="badge text-bg-light">Essencial</span></td>
                    <td>Mantém a sessão iniciada e guarda o token anti-falsificação dos formulários (CSRF). HttpOnly e SameSite.</td><td>Até fechares o browser (expira após 60 min sem atividade)</td></tr>
                <tr><td><code>ana_consentimento</code></td><td><span class="badge text-bg-light">Essencial</span></td>
                    <td>Guarda a escolha que fizeste neste aviso.</td><td>1 ano</td></tr>
                <tr><td><code>ana_ultima_pesquisa</code></td><td><span class="badge text-bg-warning">Preferências</span></td>
                    <td>Lembra a última origem, destino e classe que pesquisaste. Só é criado se aceitares.</td><td>90 dias</td></tr>
                <tr><td><code>ana_tema</code> <span class="small text-muted">(armazenamento local)</span></td><td><span class="badge text-bg-light">Funcional</span></td>
                    <td>Lembra o tema claro/escuro que escolheste. Só é criado quando mudas o tema e nunca sai do teu browser.</td><td>Até mudares</td></tr>
                <tr><td>Cloudflare Turnstile</td><td><span class="badge text-bg-light">Essencial · terceiros</span></td>
                    <td>Verificação anti-robô (CAPTCHA) nos formulários de registo e de login.</td><td>Sessão</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <p class="small text-muted mt-3">Podes também apagar os cookies a qualquer momento nas definições do teu browser.</p>
</section>
