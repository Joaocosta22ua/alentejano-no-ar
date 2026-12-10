/**
 * Marca da companhia (proposta B "Sol da planície"):
 *  - Simbolo → ícone quadrado arredondado: sol ocre a pôr-se na planície, avião a cruzar o céu.
 *  - Marca   → símbolo + "alentejano no ar" em minúsculas grossas (Bricolage Grotesque).
 * Os ficheiros PNG do ícone da app (assets/icon.png, …) foram gerados a partir deste mesmo desenho.
 */
import React from 'react';
import { Text, TextStyle, View } from 'react-native';
import Svg, { Circle, ClipPath, Defs, G, Path, Rect } from 'react-native-svg';
import { cores } from '../tema';

const AVIAO = 'M12 2C13 2 13.6 3 13.6 4.5V9.5L21 14V16L13.6 13.8V18.6L16 20.3V22L12 21L8 22V20.3L10.4 18.6V13.8L3 16V14L10.4 9.5V4.5C10.4 3 11 2 12 2Z';
export const FONTE_MARCA = 'BricolageGrotesque_800ExtraBold';

let contador = 0;

export function Simbolo({ tamanho = 40 }: { tamanho?: number }) {
  // id único por instância (vários símbolos no mesmo ecrã)
  const id = React.useMemo(() => `marca-${++contador}`, []);
  const simples = tamanho < 48; // em pequeno: sem sulcos nem rasto, avião maior
  return (
    <Svg width={tamanho} height={tamanho} viewBox="0 0 100 100" accessibilityLabel="Alentejano no Ar">
      <Defs>
        <ClipPath id={id}><Rect width={100} height={100} rx={22} /></ClipPath>
      </Defs>
      <G clipPath={`url(#${id})`}>
        <Rect width={100} height={100} fill={cores.azulEscuro} />
        {simples ? (
          <>
            <Circle cx={40} cy={64} r={26} fill={cores.ocre} />
            <Path d="M0 64C20 59 34 60 50 64S82 69 100 63V100H0Z" fill={cores.cal} />
            <G transform="translate(72 28) rotate(62) scale(1.25) translate(-12 -12)"><Path d={AVIAO} fill={cores.cal} /></G>
          </>
        ) : (
          <>
            <Circle cx={50} cy={60} r={25} fill={cores.ocre} />
            <Path d="M0 62C20 57 34 58 50 62S82 67 100 61V100H0Z" fill={cores.cal} />
            <Path d="M10 76C30 72 60 74 90 70" fill="none" stroke={cores.azul} strokeWidth={1.6} opacity={0.35} />
            <Path d="M4 88C30 84 66 86 96 82" fill="none" stroke={cores.azul} strokeWidth={1.6} opacity={0.35} />
            <Path d="M20 56C32 48 42 42 53 38" fill="none" stroke={cores.cal} strokeWidth={2.4} strokeLinecap="round" strokeDasharray="0.1 5" />
            <G transform="translate(62 33) rotate(62) scale(0.72) translate(-12 -12)"><Path d={AVIAO} fill={cores.cal} /></G>
          </>
        )}
      </G>
    </Svg>
  );
}

/** Logótipo completo. `fundo`: 'claro' (texto azul-noite) ou 'escuro' (texto cal). */
export function Marca({ tamanho = 22, fundo = 'claro', simbolo = true }: { tamanho?: number; fundo?: 'claro' | 'escuro'; simbolo?: boolean }) {
  const base: TextStyle = {
    fontFamily: FONTE_MARCA, fontSize: tamanho, letterSpacing: -tamanho * 0.035,
    color: fundo === 'claro' ? cores.azulEscuro : cores.cal,
  };
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: tamanho * 0.4 }} accessibilityRole="header" accessibilityLabel="Alentejano no Ar">
      {simbolo && <Simbolo tamanho={Math.round(tamanho * 1.6)} />}
      <Text style={base}>alentejano <Text style={{ color: fundo === 'claro' ? '#9A6A0C' : cores.ocre }}>no ar</Text></Text>
    </View>
  );
}
