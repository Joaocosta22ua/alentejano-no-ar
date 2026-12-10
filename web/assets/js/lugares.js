/* Escolha de lugares no mapa do avião (Vanilla JS). */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const seletorPax = document.getElementById('pax-ativo');
    if (!seletorPax) return;

    const inputs = [...document.querySelectorAll('[data-lugar-input]')];
    const botoes = [...document.querySelectorAll('.lugar[data-lugar]')];
    const botaoPorId = id => botoes.find(b => b.dataset.lugar === String(id));

    function atualizarEtiqueta(i) {
        const input = inputs[i];
        const etiqueta = document.querySelector(`.lugar-escolhido[data-para="${i}"]`);
        const b = input.value ? botaoPorId(input.value) : null;
        etiqueta.textContent = b ? `Lugar: ${b.dataset.nome}` : 'Lugar: atribuído automaticamente';
        etiqueta.className = 'badge lugar-escolhido ' + (b ? 'text-bg-primary' : 'text-bg-light');
    }

    // Repor lugares já escolhidos (ex.: depois de um erro de validação)
    inputs.forEach((input, i) => {
        const b = input.value ? botaoPorId(input.value) : null;
        if (b && b.classList.contains('livre')) {
            b.classList.add('meu');
            b.dataset.pax = i;
        } else {
            input.value = '';
        }
        atualizarEtiqueta(i);
    });

    botoes.forEach(b => b.addEventListener('click', () => {
        const i = Number(seletorPax.value);
        const input = inputs[i];

        // Clicar no lugar que já é deste passageiro: desmarca
        if (b.dataset.pax === String(i)) {
            b.classList.remove('meu');
            delete b.dataset.pax;
            input.value = '';
            atualizarEtiqueta(i);
            return;
        }
        // Lugar de outro passageiro: não deixa
        if (b.dataset.pax !== undefined) return;

        // Liberta o lugar anterior deste passageiro
        const anterior = input.value ? botaoPorId(input.value) : null;
        if (anterior) {
            anterior.classList.remove('meu');
            delete anterior.dataset.pax;
        }
        b.classList.add('meu');
        b.dataset.pax = i;
        input.value = b.dataset.lugar;
        atualizarEtiqueta(i);

        // Passa automaticamente para o próximo passageiro sem lugar
        const proximo = inputs.findIndex(x => !x.value);
        if (proximo !== -1) seletorPax.value = proximo;
    }));
});
