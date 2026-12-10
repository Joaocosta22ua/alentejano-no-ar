<?php
/** Etiqueta colorida do estado de um voo. Uso: estado_voo($estado) */
if (!function_exists('estado_voo')) {
    function estado_voo(string $estado): string
    {
        $m = [
            'agendado' => ['secondary', 'Agendado'], 'embarque' => ['info', 'Embarque'], 'em_voo' => ['primary', 'Em voo'],
            'aterrado' => ['success', 'Aterrado'], 'atrasado' => ['warning', 'Atrasado'], 'cancelado' => ['danger', 'Cancelado'],
        ];
        [$c, $t] = $m[$estado] ?? ['secondary', $estado];
        return '<span class="badge text-bg-' . $c . '">' . e($t) . '</span>';
    }
    function barra_ocupacao(int $ocupados, int $total): string
    {
        $pct = $total ? round($ocupados / $total * 100) : 0;
        $cor = $pct >= 85 ? 'var(--ana-barro)' : ($pct >= 50 ? 'var(--ana-ocre)' : 'var(--ana-azul)');
        return '<div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:.5rem;min-width:70px">'
            . '<div class="progress-bar" style="width:' . $pct . '%;background:' . $cor . '"></div></div>'
            . '<span class="small text-muted" style="min-width:5.5em">' . $ocupados . '/' . $total . ' · ' . $pct . '%</span></div>';
    }
}
