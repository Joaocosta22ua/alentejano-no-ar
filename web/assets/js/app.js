/* ALENTEJANO NO AR — JavaScript do site (Vanilla JS, sem frameworks) */
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    // Botão de trocar origem <-> destino na pesquisa de voos
    document.querySelectorAll('[data-trocar-rota]').forEach(btn => {
        btn.addEventListener('click', () => {
            const form = btn.closest('form');
            const origem = form.querySelector('[name="origem"]');
            const destino = form.querySelector('[name="destino"]');
            [origem.value, destino.value] = [destino.value, origem.value];
        });
    });

    // Validação no cliente: origem e destino diferentes, data não no passado
    document.querySelectorAll('form[data-pesquisa-voos]').forEach(form => {
        const data = form.querySelector('[name="data"]');
        if (data && !data.min) {
            data.min = new Date().toISOString().slice(0, 10);
        }
        form.addEventListener('submit', ev => {
            const o = form.querySelector('[name="origem"]').value;
            const d = form.querySelector('[name="destino"]').value;
            if (o && d && o === d) {
                ev.preventDefault();
                alertaInline(form, 'A origem e o destino têm de ser diferentes.');
            }
        });
    });

    // Validação HTML5 com estilos do Bootstrap
    document.querySelectorAll('form.needs-validation').forEach(form => {
        form.addEventListener('submit', ev => {
            if (!form.checkValidity()) {
                ev.preventDefault();
                ev.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Aviso de cookies (RGPD): guarda a escolha num cookie de 1 ano
    const aviso = document.getElementById('aviso-cookies');
    if (aviso) {
        aviso.querySelectorAll('[data-consentimento]').forEach(btn => btn.addEventListener('click', () => {
            const seguro = location.protocol === 'https:' ? '; Secure' : '';
            document.cookie = `ana_consentimento=${btn.dataset.consentimento}; Max-Age=${365 * 86400}; Path=/; SameSite=Lax${seguro}`;
            aviso.classList.remove('visivel');
        }));
        document.querySelectorAll('[data-abrir-cookies]').forEach(a => a.addEventListener('click', ev => {
            ev.preventDefault();
            aviso.classList.add('visivel');
        }));
    }

    // Tema claro / escuro
    const aplicarTema = escolha => {
        try { localStorage.setItem('ana_tema', escolha); } catch (e) { /* sem armazenamento: só nesta página */ }
        const escuro = escolha === 'escuro' || (escolha === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-tema', escuro ? 'escuro' : 'claro');
        document.documentElement.setAttribute('data-bs-theme', escuro ? 'dark' : 'light');
    };
    document.querySelectorAll('[data-alternar-tema]').forEach(b => b.addEventListener('click', () => {
        aplicarTema(document.documentElement.getAttribute('data-tema') === 'escuro' ? 'claro' : 'escuro');
        sincronizarRadios();
    }));
    const sincronizarRadios = () => {
        let atual = 'auto';
        try { atual = localStorage.getItem('ana_tema') || 'auto'; } catch (e) {}
        document.querySelectorAll('[data-escolher-tema]').forEach(r => { r.checked = r.value === atual; });
    };
    document.querySelectorAll('[data-escolher-tema]').forEach(r => r.addEventListener('change', () => aplicarTema(r.value)));
    sincronizarRadios();

    // Mostrar/ocultar password
    document.querySelectorAll('[data-ver-password]').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.verPassword);
            const ver = input.type === 'password';
            input.type = ver ? 'text' : 'password';
            btn.querySelector('i').className = ver ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });
});

/** Mostra uma mensagem de erro no topo de um formulário (sem usar alert()). */
function alertaInline(form, msg) {
    let caixa = form.querySelector('.alerta-js');
    if (!caixa) {
        caixa = document.createElement('div');
        caixa.className = 'alert alert-warning alerta-js py-2';
        form.prepend(caixa);
    }
    caixa.textContent = msg; // textContent: nunca innerHTML com texto (evita XSS)
}

/** fetch() que envia sempre o token CSRF (para pedidos AJAX ao próprio site). */
async function pedido(url, opcoes = {}) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const resp = await fetch(url, {
        ...opcoes,
        headers: { 'X-CSRF-Token': token, 'Accept': 'application/json', ...(opcoes.headers || {}) },
        credentials: 'same-origin',
    });
    if (!resp.ok) throw new Error('Pedido falhou: ' + resp.status);
    return resp.json();
}
