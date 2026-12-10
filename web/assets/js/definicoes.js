/* Página de definições (Vanilla JS). */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    // Pedir a palavra-passe só quando o email muda
    const email = document.getElementById('email');
    const caixaPw = document.getElementById('caixa-password-email');
    if (email && caixaPw) {
        email.addEventListener('input', () => caixaPw.classList.toggle('d-none', email.value.trim().toLowerCase() === email.dataset.emailOriginal));
    }

    // Viajantes: abrir formulário (novo / editar)
    const formV = document.getElementById('form-viajante');
    const abrirV = (v = {}) => {
        formV.classList.remove('d-none');
        document.getElementById('viajante_id').value = v.id || '';
        ['nome', 'apelido', 'data_nascimento', 'documento_tipo', 'documento_numero', 'documento_validade'].forEach(c => {
            document.getElementById('v_' + c).value = v[c] || '';
        });
        document.getElementById('v_eu_proprio').checked = String(v.eu_proprio) === '1';
        document.getElementById('v_nome').focus();
    };
    document.querySelector('[data-novo-viajante]')?.addEventListener('click', () => abrirV());
    document.querySelectorAll('[data-editar-viajante]').forEach(b => b.addEventListener('click', () => abrirV(JSON.parse(b.dataset.editarViajante))));
    document.querySelector('[data-cancelar-viajante]')?.addEventListener('click', () => formV.classList.add('d-none'));

    // Métodos de pagamento: mostrar campos de cartão ou de MB WAY
    const formM = document.getElementById('form-metodo');
    const atualizarTipo = () => {
        const mbway = document.getElementById('m_mbway').checked;
        formM.querySelectorAll('.so-cartao').forEach(e => e.classList.toggle('d-none', mbway));
        formM.querySelectorAll('.so-mbway').forEach(e => e.classList.toggle('d-none', !mbway));
    };
    if (formM) {
        formM.querySelectorAll('[name="m_tipo"]').forEach(r => r.addEventListener('change', atualizarTipo));
        atualizarTipo();
        document.querySelector('[data-novo-metodo]')?.addEventListener('click', () => { formM.classList.remove('d-none'); document.getElementById('m_alias').focus(); });
        document.querySelector('[data-cancelar-metodo]')?.addEventListener('click', () => formM.classList.add('d-none'));
        // Validade: escreve "0829" e fica "08/29"
        const val = document.getElementById('m_validade');
        val.addEventListener('input', () => {
            const d = val.value.replace(/\D/g, '').slice(0, 4);
            val.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
        });
        // Nunca deixar escrever mais de 4 algarismos (evita colar o número inteiro do cartão)
        const u4 = document.getElementById('m_ultimos4');
        u4.addEventListener('input', () => { u4.value = u4.value.replace(/\D/g, '').slice(-4); });
    }
});
