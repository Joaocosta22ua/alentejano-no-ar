/* Animação "voo comprado" (Vanilla JS + SVG).
   1) o bilhete encolhe e transforma-se num avião em cima da cidade de partida
   2) o avião segue o arco até ao destino, deixando um rasto tracejado
   3) chega ao destino: onda no pino e mensagem de confirmação */
'use strict';

(function () {
    const fundo = document.getElementById('voo-confirmado');
    if (!fundo) return;

    const arco = document.getElementById('vc-arco');
    const rasto = document.getElementById('vc-rasto');
    const bilhete = document.getElementById('vc-bilhete');
    const aviao = document.getElementById('vc-aviao');
    const fechar = document.getElementById('vc-fechar');
    const comprimento = arco.getTotalLength();
    const reduzido = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    rasto.style.strokeDasharray = `${comprimento}`;
    rasto.style.strokeDashoffset = `${comprimento}`;

    const suave = t => t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;   // easeInOutCubic

    function animar(duracao, passo) {
        return new Promise(resolve => {
            const inicio = performance.now();
            function frame(agora) {
                const t = Math.min(1, (agora - inicio) / duracao);
                passo(t);
                t < 1 ? requestAnimationFrame(frame) : resolve();
            }
            requestAnimationFrame(frame);
        });
    }

    function posicionarAviao(t) {
        const d = comprimento * t;
        const p = arco.getPointAtLength(d);
        const q = arco.getPointAtLength(Math.min(comprimento, d + 1));
        const r = arco.getPointAtLength(Math.max(0, d - 1));
        const angulo = Math.atan2(q.y - r.y, q.x - r.x) * 180 / Math.PI;
        aviao.setAttribute('transform', `translate(${p.x},${p.y}) rotate(${angulo}) scale(1.15)`);
        rasto.style.strokeDashoffset = `${comprimento * (1 - t)}`;
    }

    function chegou() {
        fundo.classList.add('chegou');
        fechar.focus();
    }

    async function correr() {
        fundo.classList.add('ativo');
        if (reduzido) {                       // sem animação: mostra logo o resultado final
            bilhete.style.display = 'none';
            posicionarAviao(1);
            chegou();
            return;
        }
        await animar(500, () => {});          // pequena pausa para se ver o bilhete
        // 1) bilhete -> avião
        await animar(650, t => {
            const e = suave(t);
            bilhete.setAttribute('transform', `translate(70,122) scale(${1 - e}) rotate(${-25 * e})`);
            bilhete.style.opacity = String(1 - e);
            aviao.setAttribute('transform', `translate(70,122) rotate(-35) scale(${1.15 * e})`);
        });
        // 2) voo
        await animar(2300, t => posicionarAviao(suave(t)));
        // 3) chegada
        chegou();
    }

    function esconder() {
        fundo.classList.add('sair');
        setTimeout(() => fundo.remove(), 400);
    }
    fechar.addEventListener('click', esconder);
    fundo.addEventListener('click', ev => { if (ev.target === fundo && fundo.classList.contains('chegou')) esconder(); });
    document.addEventListener('keydown', ev => { if (ev.key === 'Escape' && fundo.classList.contains('chegou')) esconder(); });

    correr();
})();
