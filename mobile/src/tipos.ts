/** Tipos das respostas da API (ver documentos/03_api.md). */

export interface Utilizador {
  id: number;
  nome: string;
  apelido: string;
  email: string;
  pontos_saldo: number;
  pontos_acumulados: number;
  nivel: string;
  nivel_cor: string;
  regalias: string;
  desconto_percent: number;
  desconto_bordo_percent: number;
  proximo_nivel: string | null;
  proximo_nivel_pontos: number | null;
}

export interface Aeroporto {
  codigo_iata: string;
  cidade: string;
  pais: string;
  pais_iso2: string;
}

export interface Voo {
  id: number;
  numero_voo: string;
  partida: string;
  chegada: string;
  estado: string;
  origem_iata: string;
  origem_cidade: string;
  origem_fuso: string;
  destino_iata: string;
  destino_cidade: string;
  destino_fuso: string;
  modelo: string;
  aviao_nome: string;
  preco: number;
  livres: number;
  disponivel?: boolean;
  classe_nome?: string;
  bagagem_incluida_kg?: number;
}

export interface Lugar {
  id: number;
  fila: number;
  letra: string;
  classe_id: number;
  tipo: 'janela' | 'meio' | 'corredor';
  saida_emergencia: boolean;
  ocupado: boolean;
}

export interface Local { iata: string; cidade: string; fuso?: string; pais?: string; lat?: number; lon?: number }

export interface Bilhete {
  id: number;
  nome: string;
  apelido: string;
  titular: boolean;
  lugar: string | null;
  classe: string;
  estado: string;
  qr: string;
  reserva?: string;
  voo: { numero: string; partida: string; chegada: string; embarque: string; estado: string; porta: string | null; origem: Local; destino: Local };
}

export interface Reserva {
  id: number;
  codigo: string;
  estado: string;
  total: number;
  pontos_ganhos: number;
  bilhetes: Bilhete[];
}

export interface VooMapa { bilhete_id: number; numero: string; partida: string; origem: Required<Pick<Local, 'iata' | 'cidade' | 'lat' | 'lon'>> & Local; destino: Required<Pick<Local, 'iata' | 'cidade' | 'lat' | 'lon'>> & Local }

export interface Mapa {
  paises: { codigo_iso2: string; nome: string }[];
  realizados: VooMapa[];
  proximos: VooMapa[];
  estatisticas: { voos: number; paises: number; km: number; cidades: number };
}

export interface Recompensa {
  id: number;
  nome: string;
  descricao: string;
  custo_pontos: number;
  nivel_minimo: string | null;
  pode_trocar: boolean;
  motivo: 'nivel' | 'esgotada' | 'pontos' | null;
}

export interface Produto {
  id: number;
  nome: string;
  descricao: string | null;
  categoria: string;
  preco: number;
  preco_final: number;
  maiores_18: boolean;
  exclusivo_nivel: string | null;
  stock: number;
  esgotado: boolean;
}

export interface EstadoBordo {
  aberta: boolean;
  voo: null | { id: number; numero: string; lugar: string | null; partida: string; chegada: string; origem: Local; destino: Local };
}
