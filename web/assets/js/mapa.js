/* =====================================================================
   Mapa do mundo do cliente (Vanilla JS + SVG).
   - Países visitados pintados.
   - Linhas tracejadas entre origem e destino de cada voo.
   Geometria dos países: world-atlas (Natural Earth, domínio público),
   carregada da CDN jsDelivr em formato TopoJSON.
   ===================================================================== */
'use strict';

(function () {
    const contentor = document.getElementById('mapa-mundo');
    if (!contentor) return;

    const dados = JSON.parse(contentor.dataset.mapa || '{}');
    const tooltip = document.getElementById('mapa-tooltip');
    const URL_MUNDO = 'https://cdn.jsdelivr.net/npm/world-atlas@2/countries-110m.json';
    const W = 1000, H = 500;
    const SVG = 'http://www.w3.org/2000/svg';

    // ISO 3166 alfa-2 (usado na BD) -> código numérico (usado pelo world-atlas)
    const ISO_NUM = {
        PT: 620, ES: 724, FR: 250, GB: 826, IT: 380, NL: 528, DE: 276, CH: 756, BE: 56, IE: 372, LU: 442,
        MA: 504, CV: 132, AO: 24, MZ: 508, ST: 678, BR: 76, US: 840, CA: 124, MX: 484, AE: 784,
    };
    const visitados = new Map(Object.entries(dados.paises || {}).map(([iso2, nome]) => [ISO_NUM[iso2], nome]));

    // Projeção equirretangular: longitude/latitude -> x/y
    const px = lon => (lon + 180) / 360 * W;
    const py = lat => (90 - lat) / 180 * H;

    function el(tag, attrs = {}, pai = null) {
        const n = document.createElementNS(SVG, tag);
        for (const [k, v] of Object.entries(attrs)) n.setAttribute(k, v);
        if (pai) pai.appendChild(n);
        return n;
    }

    /** Converte um anel de coordenadas em "d" de um path, partindo-o se atravessar a linha de 180°. */
    function anelParaPath(anel) {
        let d = '';
        let anterior = null;
        for (const [lon, lat] of anel) {
            const salto = anterior !== null && Math.abs(lon - anterior) > 180;
            d += (d === '' || salto ? 'M' : 'L') + px(lon).toFixed(1) + ',' + py(lat).toFixed(1);
            anterior = lon;
        }
        return d + 'Z';
    }

    function geometriaParaPath(geo) {
        if (!geo) return '';
        const poligonos = geo.type === 'Polygon' ? [geo.coordinates] : geo.coordinates;
        return poligonos.map(p => p.map(anelParaPath).join('')).join('');
    }

    /** Curva suave entre dois pontos (arco ligeiro, como as rotas nos mapas das companhias). */
    function arco(de, para) {
        const [x1, y1, x2, y2] = [px(de[0]), py(de[1]), px(para[0]), py(para[1])];
        const mx = (x1 + x2) / 2, my = (y1 + y2) / 2;
        const dist = Math.hypot(x2 - x1, y2 - y1);
        // ponto de controlo desviado na perpendicular, sempre para "cima"
        let nx = -(y2 - y1) / (dist || 1), ny = (x2 - x1) / (dist || 1);
        if (ny > 0) { nx = -nx; ny = -ny; }
        const curva = Math.min(dist * 0.25, 60);
        return `M${x1},${y1} Q${mx + nx * curva},${my + ny * curva} ${x2},${y2}`;
    }

    function mostrarTooltip(ev, html) {
        tooltip.innerHTML = html;
        tooltip.hidden = false;
        const r = contentor.parentElement.getBoundingClientRect();
        tooltip.style.left = (ev.clientX - r.left + 12) + 'px';
        tooltip.style.top = (ev.clientY - r.top + 12) + 'px';
    }
    const esconderTooltip = () => { tooltip.hidden = true; };
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    async function desenhar() {
        let mundo;
        try {
            const resp = await fetch(URL_MUNDO);
            mundo = await resp.json();
        } catch (e) {
            try {
                // Alternativa: a mesma geometria servida como módulo JavaScript
                mundo = (await import(URL_MUNDO + '/+esm')).default;
            } catch (e2) {
                contentor.innerHTML = '<p class="text-muted p-4">Não foi possível carregar o mapa.</p>';
                return;
            }
        }
        const paises = topojson.feature(mundo, mundo.objects.countries).features;

        // Corta a Antártida e o extremo norte: latitudes 84 a -58
        const svg = el('svg', { viewBox: `0 ${py(84)} ${W} ${py(-58) - py(84)}`, class: 'mapa-svg', role: 'img', 'aria-label': 'Mapa dos países visitados' });

        const gPaises = el('g', {}, svg);
        for (const f of paises) {
            const num = Number(f.id);
            const nome = visitados.get(num);
            const path = el('path', { d: geometriaParaPath(f.geometry), class: nome ? 'pais visitado' : 'pais' }, gPaises);
            if (nome) {
                path.addEventListener('mousemove', ev => mostrarTooltip(ev, `<strong>${esc(nome)}</strong><br>País visitado`));
                path.addEventListener('mouseleave', esconderTooltip);
            }
        }

        const gLinhas = el('g', {}, svg);
        const cidades = new Map();
        const addCidade = (p, estado) => {
            const k = p[2];
            if (!cidades.has(k) || estado === 'feito') cidades.set(k, { p, estado });
        };

        for (const [lista, cls, estado] of [[dados.proximos || [], 'rota proxima', 'proximo'], [dados.realizados || [], 'rota feita', 'feito']]) {
            for (const v of lista) {
                const path = el('path', { d: arco(v.de, v.para), class: cls }, gLinhas);
                path.addEventListener('mousemove', ev => mostrarTooltip(ev,
                    `<strong>${esc(v.de[3])} → ${esc(v.para[3])}</strong><br>${esc(v.voo)} · ${esc(v.data)}${estado === 'proximo' ? ' · próxima viagem' : ''}`));
                path.addEventListener('mouseleave', esconderTooltip);
                addCidade(v.de, estado);
                addCidade(v.para, estado);
            }
        }

        const gCidades = el('g', {}, svg);
        for (const { p, estado } of cidades.values()) {
            const c = el('circle', { cx: px(p[0]), cy: py(p[1]), r: 3.2, class: 'cidade ' + estado }, gCidades);
            c.addEventListener('mousemove', ev => mostrarTooltip(ev, `<strong>${esc(p[3])}</strong> (${esc(p[2])})`));
            c.addEventListener('mouseleave', esconderTooltip);
        }

        contentor.innerHTML = '';
        contentor.appendChild(svg);
    }

    desenhar();
})();
