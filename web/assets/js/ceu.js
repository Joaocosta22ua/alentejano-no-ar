/* =====================================================================
   "O céu agora" — aviões reais no ar (OpenSky Network) num mapa em canvas.
   - Terra desenhada a partir do world-atlas (Natural Earth, domínio público).
   - Cada avião é um pequeno triângulo apontado no rumo; entre atualizações
     avança sozinho com a velocidade e o rumo (estimativa de posição).
   - Voos da Alentejano no Ar a decorrer: a ocre, com o número do voo.
   ===================================================================== */
'use strict';

(function () {
    const caixa = document.getElementById('ceu');
    if (!caixa) return;

    const canvas = caixa.querySelector('canvas');
    const ctx = canvas.getContext('2d');
    const dica = caixa.querySelector('.ceu-dica');
    const contador = document.getElementById('ceu-total');
    const horaEl = document.getElementById('ceu-hora');
    const URL_DADOS = caixa.dataset.url;
    const URL_MUNDO = 'https://cdn.jsdelivr.net/npm/world-atlas@2/countries-110m.json';
    const reduzido = matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Vistas: [lon mín, lat máx, lon máx, lat mín]
    const VISTAS = { europa: [-32, 66, 42, 24], mundo: [-180, 76, 180, -56] };
    let vista = VISTAS.europa;
    let terra = [];        // anéis [[lon,lat],...]
    let avioes = [];       // {lon, lat, rumo, vel, alt, ind, pais}
    let nossos = [];
    let ultimoFrame = performance.now();
    let rato = null;

    const cores = () => {
        const escuro = document.documentElement.getAttribute('data-tema') === 'escuro';
        return {
            mar: escuro ? '#081226' : '#0f2350',
            terra: escuro ? '#18284a' : '#1d3466',
            borda: escuro ? '#22365e' : '#2a457d',
            aviao: 'rgba(235, 242, 255, .85)',
            alto: '#9cc2ff',
            nosso: '#E0A526',
        };
    };

    // ---------- projeção equirretangular ajustada à vista
    function escala() {
        const [lo1, la1, lo2, la2] = vista;
        return { sx: canvas.width / (lo2 - lo1), sy: canvas.height / (la1 - la2), lo1, la1 };
    }
    const X = (lon, e) => (lon - e.lo1) * e.sx;
    const Y = (lat, e) => (e.la1 - lat) * e.sy;

    function redimensionar() {
        const r = caixa.getBoundingClientRect();
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        const [lo1, la1, lo2, la2] = vista;
        const altura = Math.min(520, Math.max(260, r.width * (la1 - la2) / (lo2 - lo1) * 1.25));
        canvas.style.height = altura + 'px';
        canvas.width = Math.round(r.width * dpr);
        canvas.height = Math.round(altura * dpr);
        desenhar();                                  // mudar o tamanho apaga o canvas: volta a desenhar já
    }

    // ---------- desenho
    function desenharTerra(c, e) {
        ctx.fillStyle = c.mar;
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = c.terra;
        ctx.strokeStyle = c.borda;
        ctx.lineWidth = 1;
        for (const anel of terra) {
            ctx.beginPath();
            let ant = null;
            anel.forEach(([lon, lat], i) => {
                const salto = ant !== null && Math.abs(lon - ant) > 180;
                if (i === 0 || salto) ctx.moveTo(X(lon, e), Y(lat, e)); else ctx.lineTo(X(lon, e), Y(lat, e));
                ant = lon;
            });
            ctx.closePath();
            ctx.fill();
            ctx.stroke();
        }
    }

    function triangulo(x, y, rumo, tam, cor) {
        const a = (rumo - 90) * Math.PI / 180;   // rumo 0 = norte
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(a);
        ctx.fillStyle = cor;
        ctx.beginPath();
        ctx.moveTo(tam, 0);
        ctx.lineTo(-tam * .7, tam * .6);
        ctx.lineTo(-tam * .35, 0);
        ctx.lineTo(-tam * .7, -tam * .6);
        ctx.closePath();
        ctx.fill();
        ctx.restore();
    }

    function desenhar() {
        const c = cores();
        const e = escala();
        const dpr = canvas.width / caixa.getBoundingClientRect().width;
        desenharTerra(c, e);

        const tam = (vista === VISTAS.mundo ? 2.2 : 3.2) * dpr;
        for (const p of avioes) {
            const x = X(p.lon, e), y = Y(p.lat, e);
            if (x < -5 || y < -5 || x > canvas.width + 5 || y > canvas.height + 5) continue;
            triangulo(x, y, p.rumo, tam, p.alt > 9000 ? c.alto : c.aviao);
        }

        // Voos da companhia: rota tracejada + avião maior + etiqueta
        ctx.font = `${11 * dpr}px Inter, sans-serif`;
        const ocupadas = [];   // caixas das etiquetas já escritas
        for (const n of nossos) {
            ctx.setLineDash([4 * dpr, 4 * dpr]);
            ctx.strokeStyle = 'rgba(224,165,38,.6)';
            ctx.lineWidth = 1.4 * dpr;
            ctx.beginPath();
            ctx.moveTo(X(n.origem[0], e), Y(n.origem[1], e));
            ctx.lineTo(X(n.destino[0], e), Y(n.destino[1], e));
            ctx.stroke();
            ctx.setLineDash([]);
            const x = X(n.lon, e), y = Y(n.lat, e);
            triangulo(x, y, n.rumo, 7 * dpr, c.nosso);
            const texto = `${n.voo} ${n.de}→${n.para}`;
            const larg = ctx.measureText(texto).width, alt = 14 * dpr, tx = x + 10 * dpr;
            const ty = [y - 8 * dpr, y + 18 * dpr].find(v => !ocupadas.some(o => tx < o.x + o.l && tx + larg > o.x && v < o.y + alt && v + alt > o.y));
            if (ty === undefined) continue;          // sem espaço: os detalhes ficam na dica
            ocupadas.push({ x: tx, y: ty, l: larg });
            ctx.fillStyle = 'rgba(8,18,38,.78)';
            ctx.fillRect(tx - 4 * dpr, ty - 11 * dpr, larg + 8 * dpr, 15 * dpr);
            ctx.fillStyle = '#fff';
            ctx.fillText(texto, tx, ty);
        }
    }

    // ---------- movimento entre atualizações (estimativa a partir da velocidade e do rumo)
    function avancar(dt) {
        const mover = p => {
            const r = p.rumo * Math.PI / 180;
            const dist = p.vel * dt;                        // metros
            p.lat += (dist * Math.cos(r)) / 111320;
            p.lon += (dist * Math.sin(r)) / (111320 * Math.cos(p.lat * Math.PI / 180) || 1);
            if (p.lon > 180) p.lon -= 360;
            if (p.lon < -180) p.lon += 360;
        };
        avioes.forEach(mover);
    }

    function ciclo(agora) {
        const dt = Math.min(1, (agora - ultimoFrame) / 1000);
        ultimoFrame = agora;
        if (!reduzido && !document.hidden) avancar(dt);
        desenhar();
        if (rato) mostrarDica();
        setTimeout(() => requestAnimationFrame(ciclo), reduzido ? 2000 : 100);   // ~10 fps chega e poupa bateria
    }

    // ---------- dados
    async function carregarTerra() {
        const topo = await (await fetch(URL_MUNDO)).json();
        const fc = topojson.feature(topo, topo.objects.countries);
        terra = [];
        for (const f of fc.features) {
            if (!f.geometry) continue;
            const polis = f.geometry.type === 'Polygon' ? [f.geometry.coordinates] : f.geometry.coordinates;
            polis.forEach(p => terra.push(p[0]));
        }
    }

    async function carregarAvioes() {
        try {
            const d = await (await fetch(URL_DADOS, { headers: { Accept: 'application/json' } })).json();
            avioes = d.avioes.map(a => ({ lon: a[0], lat: a[1], rumo: a[2], vel: a[3], alt: a[4], ind: a[5], pais: a[6] }));
            nossos = d.nossos || [];
            contador.textContent = d.total ? d.total.toLocaleString('pt-PT') : '—';
            horaEl.textContent = d.hora
                ? 'dados de ' + new Date(d.hora).toLocaleTimeString('pt-PT', { hour: '2-digit', minute: '2-digit' })
                : 'sem dados de momento';
        } catch {
            horaEl.textContent = 'sem ligação aos dados';
        }
    }

    // ---------- dica ao passar o rato
    function mostrarDica() {
        const e = escala();
        const dpr = canvas.width / caixa.getBoundingClientRect().width;
        const mx = rato.x * dpr, my = rato.y * dpr;
        let melhor = null, dMin = (10 * dpr) ** 2;
        for (const n of nossos) {
            const d = (X(n.lon, e) - mx) ** 2 + (Y(n.lat, e) - my) ** 2;
            if (d < dMin * 2) { dMin = d; melhor = { nosso: n }; }
        }
        if (!melhor) {
            for (const p of avioes) {
                const d = (X(p.lon, e) - mx) ** 2 + (Y(p.lat, e) - my) ** 2;
                if (d < dMin) { dMin = d; melhor = { p }; }
            }
        }
        if (!melhor) { dica.hidden = true; return; }
        dica.hidden = false;
        dica.style.left = (rato.x + 14) + 'px';
        dica.style.top = (rato.y + 14) + 'px';
        dica.textContent = '';
        const t = document.createElement('strong');
        const l = document.createElement('div');
        if (melhor.nosso) {
            const n = melhor.nosso;
            t.textContent = `${n.voo} · Alentejano no Ar`;
            l.textContent = `${n.de} → ${n.para} · avião "${n.aviao}" · ${Math.round(n.progresso * 100)}% do percurso`;
        } else {
            const p = melhor.p;
            t.textContent = p.ind || 'Sem indicativo';
            l.textContent = `${p.pais} · ${Math.round(p.alt * 3.281 / 100) * 100} pés · ${Math.round(p.vel * 3.6)} km/h`;
        }
        dica.append(t, l);
    }
    canvas.addEventListener('mousemove', ev => {
        const r = canvas.getBoundingClientRect();
        rato = { x: ev.clientX - r.left, y: ev.clientY - r.top };
    });
    canvas.addEventListener('mouseleave', () => { rato = null; dica.hidden = true; });

    // ---------- vistas
    caixa.querySelectorAll('[data-vista]').forEach(b => b.addEventListener('click', () => {
        vista = VISTAS[b.dataset.vista];
        caixa.querySelectorAll('[data-vista]').forEach(x => x.classList.toggle('ativo', x === b));
        redimensionar();
    }));

    window.addEventListener('resize', redimensionar);

    (async () => {
        redimensionar();
        try { await carregarTerra(); } catch { /* sem mapa de fundo: mostra só os aviões */ }
        requestAnimationFrame(ciclo);                // o mapa aparece já; os aviões entram quando chegarem
        carregarAvioes();
        setInterval(carregarAvioes, 60000);
    })();
})();
