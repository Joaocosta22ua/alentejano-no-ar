<?php
/**
 * Animação "voo comprado": o bilhete transforma-se num avião por cima da cidade de partida,
 * voa até ao destino e aí confirma a compra. Variáveis: $r (reserva), $b0 (primeiro bilhete)
 */
?>
<div class="vc-fundo" id="voo-confirmado" role="status" aria-live="polite">
    <div class="vc-caixa">
        <div class="vc-titulo">
            <span class="vc-a-processar">A emitir o teu bilhete…</span>
            <span class="vc-ok"><i class="bi bi-check-lg vc-visto" aria-hidden="true"></i> Voo comprado</span>
        </div>

        <div class="vc-palco">
            <svg class="vc-svg" viewBox="0 0 640 220" aria-hidden="true">
                <!-- colinas alentejanas -->
                <path d="M0,200 C120,170 200,185 320,175 C450,165 540,185 640,170 L640,220 L0,220Z" class="vc-colina2"/>
                <path d="M0,210 C140,190 260,205 380,195 C500,188 570,200 640,195 L640,220 L0,220Z" class="vc-colina1"/>
                <!-- rota -->
                <path id="vc-arco" d="M70,122 Q320,-45 570,122" class="vc-rota"/>
                <path id="vc-rasto" d="M70,122 Q320,-45 570,122" class="vc-rasto"/>
                <!-- pontos -->
                <circle cx="70" cy="122" r="7" class="vc-pino origem"/>
                <circle cx="570" cy="122" r="7" class="vc-pino destino" id="vc-pino-destino"/>
                <circle cx="570" cy="122" r="7" class="vc-onda" id="vc-onda"/>
                <!-- bilhete que se transforma em avião -->
                <g id="vc-bilhete" transform="translate(70,122)">
                    <rect x="-34" y="-20" width="68" height="40" rx="6" class="vc-bilhete-corpo"/>
                    <line x1="12" y1="-20" x2="12" y2="20" class="vc-bilhete-picotado"/>
                    <rect x="-26" y="-10" width="30" height="4" rx="2" fill="#fff" opacity=".8"/>
                    <rect x="-26" y="-2" width="20" height="4" rx="2" fill="#fff" opacity=".6"/>
                </g>
                <g id="vc-aviao" transform="translate(70,122) scale(0)">
                    <!-- avião desenhado a apontar para a direita, centrado em 0,0 -->
                    <path d="M-16,-2 L6,-2 L-2,-16 L4,-16 L16,-2 L24,-2 C28,-2 28,2 24,2 L16,2 L4,16 L-2,16 L6,2 L-16,2 L-20,8 L-24,8 L-21,0 L-24,-8 L-20,-8 Z" class="vc-aviao-corpo"/>
                </g>
            </svg>
            <div class="vc-cidade origem">
                <div class="vc-iata"><?= e($b0['origem_iata']) ?></div>
                <div class="vc-nome"><?= e($b0['origem_cidade']) ?></div>
            </div>
            <div class="vc-cidade destino">
                <div class="vc-iata"><?= e($b0['destino_iata']) ?></div>
                <div class="vc-nome"><?= e($b0['destino_cidade']) ?></div>
            </div>
        </div>

        <div class="vc-rodape">
            <div class="vc-codigo">Reserva <strong><?= e($r['codigo']) ?></strong>
                <?php if ($r['pontos_ganhos']): ?> · <span class="text-ocre">+<?= number_format((int) $r['pontos_ganhos'], 0, ',', ' ') ?> pontos</span><?php endif; ?>
            </div>
            <button type="button" class="btn btn-ocre px-4" id="vc-fechar">Ver a minha reserva</button>
        </div>
    </div>
</div>
<script src="<?= e(asset('js/confirmacao.js')) ?>"></script>
