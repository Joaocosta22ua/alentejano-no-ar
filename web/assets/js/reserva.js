/* Página de compra: preencher com viajantes guardados e aplicar códigos de desconto (Vanilla JS). */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    // ---- Viajantes guardados -> preenche os campos do passageiro
    document.querySelectorAll('[data-preencher-viajante]').forEach(sel => {
        sel.addEventListener('change', () => {
            const i = sel.dataset.preencherViajante;
            const o = sel.selectedOptions[0];
            if (!o || !o.value) return;
            const campo = nome => document.querySelector(`[name="p[${i}][${nome}]"]`);
            campo('nome').value = o.dataset.nome || '';
            campo('apelido').value = o.dataset.apelido || '';
            campo('data_nascimento').value = o.dataset.dn || '';
            if (o.dataset.docTipo) campo('documento_tipo').value = o.dataset.docTipo;
            campo('documento_numero').value = o.dataset.docNum || '';
        });
    });

    // ---- Código de desconto: pré-visualização no resumo
    const caixa = document.getElementById('caixa-codigo');
    if (!caixa) return;
    const input = document.getElementById('codigo_desconto');
    const msg = document.getElementById('msg-codigo');
    const linha = document.getElementById('linha-codigo');
    const totalEl = document.getElementById('total-final');
    const totalBase = parseFloat(totalEl.dataset.total);
    const euros = v => v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' €';

    const pontosEl = document.getElementById('pontos-previstos');
    function limpar() {
        linha.classList.add('d-none');
        totalEl.textContent = euros(totalBase);
        if (pontosEl) pontosEl.textContent = pontosEl.dataset.original;
    }

    async function aplicar() {
        const codigo = input.value.trim().toUpperCase();
        input.value = codigo;
        msg.className = 'small mt-1';
        if (!codigo) { msg.textContent = ''; limpar(); return; }
        msg.textContent = 'A verificar…';
        const dados = new FormData();
        dados.append('_csrf', document.querySelector('meta[name="csrf-token"]').content);
        dados.append('voo', caixa.dataset.voo);
        dados.append('classe', caixa.dataset.classe);
        dados.append('passageiros', caixa.dataset.passageiros);
        dados.append('codigo', codigo);
        try {
            const r = await fetch(caixa.dataset.url, { method: 'POST', body: dados, credentials: 'same-origin' });
            const d = await r.json();
            if (d.ok) {
                msg.classList.add('text-success');
                msg.textContent = d.descricao;
                document.getElementById('linha-codigo-nome').textContent = 'Código ' + codigo;
                document.getElementById('linha-codigo-valor').textContent = '−' + euros(d.desconto);
                linha.classList.remove('d-none');
                totalEl.textContent = euros(d.total);
                if (pontosEl) pontosEl.textContent = 'Os pontos são calculados sobre o valor final';
            } else {
                msg.classList.add('text-danger');
                msg.textContent = d.erro || 'Código inválido.';
                limpar();
            }
        } catch {
            msg.classList.add('text-danger');
            msg.textContent = 'Não foi possível verificar o código.';
        }
    }

    document.getElementById('aplicar-codigo').addEventListener('click', aplicar);
    input.addEventListener('keydown', ev => { if (ev.key === 'Enter') { ev.preventDefault(); aplicar(); } });
    document.querySelectorAll('[data-usar-codigo]').forEach(b => b.addEventListener('click', () => {
        input.value = b.dataset.usarCodigo;
        aplicar();
    }));
    if (input.value) aplicar();   // depois de um erro de validação, volta a mostrar o desconto
});
