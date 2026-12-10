<?php /** Aviso de cookies (RGPD). Aparece até o visitante escolher; pode ser reaberto no rodapé. */ ?>
<div class="aviso-cookies<?= consentimento_dado() ? '' : ' visivel' ?>" id="aviso-cookies" role="dialog" aria-labelledby="aviso-cookies-titulo" aria-live="polite">
    <div class="aviso-cookies-icone" aria-hidden="true"><i class="bi bi-cookie"></i></div>
    <div class="flex-grow-1">
        <div class="fw-semibold" id="aviso-cookies-titulo">Usamos cookies</div>
        <p class="small mb-0">Os <strong>essenciais</strong> mantêm a tua sessão iniciada e protegem os formulários (não dá para os desligar).
            Com a tua autorização usamos também um cookie de <strong>preferências</strong> para lembrar a tua última pesquisa de voos.
            Não usamos publicidade nem rastreamento. <a href="<?= e(url('home', 'cookies')) ?>">Saber mais</a></p>
    </div>
    <div class="d-flex flex-column flex-sm-row gap-2 flex-shrink-0">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-consentimento="essenciais">Só essenciais</button>
        <button type="button" class="btn btn-sm btn-ocre" data-consentimento="todos">Aceitar todos</button>
    </div>
</div>
