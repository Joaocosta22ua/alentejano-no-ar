/** Carrinho da loja de bordo: estado partilhado simples entre o menu e o pagamento. */
import { useSyncExternalStore } from 'react';
import type { Produto } from './tipos';

export type Linha = { produto: Produto; quantidade: number };
let linhas: Linha[] = [];
const ouvintes = new Set<() => void>();
const avisar = () => ouvintes.forEach(f => f());

export const carrinho = {
  adicionar(p: Produto) {
    const l = linhas.find(x => x.produto.id === p.id);
    linhas = l ? linhas.map(x => (x === l ? { ...x, quantidade: Math.min(20, x.quantidade + 1) } : x)) : [...linhas, { produto: p, quantidade: 1 }];
    avisar();
  },
  remover(id: number) {
    linhas = linhas.map(x => (x.produto.id === id ? { ...x, quantidade: x.quantidade - 1 } : x)).filter(x => x.quantidade > 0);
    avisar();
  },
  limpar() {
    linhas = [];
    avisar();
  },
};

export function useCarrinho() {
  const atual = useSyncExternalStore(f => { ouvintes.add(f); return () => ouvintes.delete(f); }, () => linhas);
  const total = atual.reduce((t, l) => t + l.produto.preco_final * l.quantidade, 0);
  const itens = atual.reduce((t, l) => t + l.quantidade, 0);
  const qtd = (id: number) => atual.find(l => l.produto.id === id)?.quantidade ?? 0;
  return { linhas: atual, total: Math.round(total * 100) / 100, itens, qtd };
}
