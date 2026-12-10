/** A assinatura da marca: rota ponteada com o avião (a mesma dos cartões de destino do site). */
import React from 'react';
import Svg, { Circle, G, Path } from 'react-native-svg';
import { cores } from '../tema';

export function Rota({ largura = 120, cor = cores.azul, corFim = cores.barro }: { largura?: number; cor?: string; corFim?: string }) {
  return (
    <Svg width={largura} height={largura * 0.3} viewBox="0 0 120 36">
      <Path d="M6 30Q60 -8 114 30" fill="none" stroke={cor} strokeWidth={1.8} strokeLinecap="round" strokeDasharray="0.1 5" />
      <Circle cx={6} cy={30} r={3.2} fill={cor} />
      <Circle cx={114} cy={30} r={3.2} fill={corFim} />
      <G transform="translate(60 11) rotate(90) scale(0.85) translate(-12 -12)">
        <Path fill={cor} d="M12 2C13 2 13.6 3 13.6 4.5V9.5L21 14V16L13.6 13.8V18.6L16 20.3V22L12 21L8 22V20.3L10.4 18.6V13.8L3 16V14L10.4 9.5V4.5C10.4 3 11 2 12 2Z" />
      </G>
    </Svg>
  );
}
