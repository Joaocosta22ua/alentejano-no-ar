<?php
/**
 * Lógica de negócio das reservas. Usada pelo site (ReservasController)
 * e pela API do mobile (api/v1), para as regras serem iguais nos dois.
 */
class ReservaService
{
    public const CLASSES = ['ECO' => 1, 'EXE' => 2, 'PRI' => 3];
    private const ALFABETO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // sem 0/O, 1/I

    /** Dados do voo com a tarifa da classe e lugares livres. Null se não estiver à venda. */
    public static function vooParaVenda(int $vooId, int $classeId): ?array
    {
        return Database::one(
            "SELECT v.id, v.numero_voo, v.partida, v.chegada, v.estado, v.aviao_id, v.distancia_km,
                    ao.codigo_iata AS origem_iata, ao.cidade AS origem_cidade, ao.fuso_horario AS origem_fuso,
                    ad.codigo_iata AS destino_iata, ad.cidade AS destino_cidade, ad.fuso_horario AS destino_fuso,
                    a.modelo, a.nome AS aviao_nome, c.id AS classe_id, c.codigo AS classe_codigo, c.nome AS classe_nome,
                    c.bagagem_incluida_kg, c.multiplicador_pontos, t.preco,
                    (SELECT COUNT(*) FROM lugares l WHERE l.aviao_id = v.aviao_id AND l.classe_id = c.id)
                  - (SELECT COUNT(*) FROM bilhetes b WHERE b.voo_id = v.id AND b.classe_id = c.id AND b.estado <> 'cancelado') AS livres
               FROM voos v
               JOIN aeroportos ao ON ao.id = v.origem_id
               JOIN aeroportos ad ON ad.id = v.destino_id
               JOIN avioes a      ON a.id  = v.aviao_id
               JOIN classes c     ON c.id  = ?
               JOIN tarifas_voo t ON t.voo_id = v.id AND t.classe_id = c.id
              WHERE v.id = ? AND v.estado IN ('agendado','atrasado')
                AND v.partida > UTC_TIMESTAMP() + INTERVAL 1 HOUR",
            [$classeId, $vooId]
        );
    }

    /** Mapa de lugares do avião do voo, com indicação de ocupado. */
    public static function mapaLugares(int $vooId): array
    {
        return Database::all(
            "SELECT l.id, l.fila, l.letra, l.classe_id, l.tipo, l.saida_emergencia,
                    (b.id IS NOT NULL) AS ocupado
               FROM voos v
               JOIN lugares l ON l.aviao_id = v.aviao_id
               LEFT JOIN bilhetes b ON b.voo_id = v.id AND b.lugar_id = l.id AND b.estado <> 'cancelado'
              WHERE v.id = ?
              ORDER BY l.fila, l.letra",
            [$vooId]
        );
    }

    /** Nível do utilizador (desconto e multiplicador de pontos). */
    public static function nivel(?int $utilizadorId): ?array
    {
        if (!$utilizadorId) {
            return null;
        }
        return Database::one(
            'SELECT n.* FROM utilizadores u JOIN niveis n ON n.id = u.nivel_id WHERE u.id = ?',
            [$utilizadorId]
        );
    }

    /** Calcula preços e pontos (sem gravar nada). */
    public static function calcular(array $voo, int $numPassageiros, ?array $nivel): array
    {
        $subtotal = round((float) $voo['preco'] * $numPassageiros, 2);
        $descPct = $nivel ? (float) $nivel['desconto_percent'] : 0.0;
        $desconto = round($subtotal * $descPct / 100, 2);
        $total = round($subtotal - $desconto, 2);
        $pontos = $nivel
            ? (int) floor($total * (float) $voo['multiplicador_pontos'] * (float) $nivel['multiplicador_pontos'])
            : 0;
        return compact('subtotal', 'descPct', 'desconto', 'total', 'pontos');
    }

    /**
     * Avalia um código de recompensa (de pontos trocados) para uma compra.
     * Devolve ['resgate_id', 'codigo', 'desconto', 'descricao'] ou lança ErroNegocio.
     * Tipos aceites na compra: desconto_valor (€), desconto_percent (%), voo (um bilhete nacional grátis).
     * $bloquear = true usa FOR UPDATE (dentro da transação da compra) para o código não ser usado duas vezes.
     */
    public static function avaliarCodigo(?int $utilizadorId, string $codigo, array $voo, int $n, float $totalAposNivel, bool $bloquear = false): array
    {
        $codigo = strtoupper(trim($codigo));
        if (!$utilizadorId) {
            throw new ErroNegocio('Entra na tua conta para usar um código de pontos.');
        }
        if (!preg_match('/^[A-Z0-9]{10}$/', $codigo)) {
            throw new ErroNegocio('Código inválido.');
        }
        $r = Database::one(
            'SELECT s.id, s.estado, s.expira_em, r.tipo, r.valor, r.nome
               FROM resgates s JOIN recompensas r ON r.id = s.recompensa_id
              WHERE s.codigo = ? AND s.utilizador_id = ?' . ($bloquear ? ' FOR UPDATE' : ''),
            [$codigo, $utilizadorId]
        );
        if (!$r) {
            throw new ErroNegocio('Este código não existe ou não é teu.');
        }
        if ($r['estado'] !== 'ativo' || ($r['expira_em'] && strtotime($r['expira_em'] . ' UTC') < time())) {
            throw new ErroNegocio('Este código já foi usado ou expirou.');
        }
        switch ($r['tipo']) {
            case 'desconto_valor':
                $desconto = min((float) $r['valor'], $totalAposNivel);
                break;
            case 'desconto_percent':
                $desconto = round($totalAposNivel * (float) $r['valor'] / 100, 2);
                break;
            case 'voo':
                $nacional = Database::value(
                    "SELECT COUNT(*) FROM aeroportos a JOIN paises p ON p.id = a.pais_id
                      WHERE a.codigo_iata IN (?, ?) AND p.codigo_iso2 = 'PT'", [$voo['origem_iata'], $voo['destino_iata']]);
                if ((int) $nacional !== 2) {
                    throw new ErroNegocio('O voo grátis só vale para voos dentro de Portugal.');
                }
                $desconto = round($totalAposNivel / $n, 2);   // um bilhete
                break;
            default:
                throw new ErroNegocio('Este código é de um brinde/upgrade: apresenta-o no aeroporto ou à tripulação.');
        }
        return ['resgate_id' => (int) $r['id'], 'codigo' => $codigo, 'desconto' => round($desconto, 2), 'descricao' => $r['nome']];
    }

    /**
     * Valida os dados dos passageiros. Devolve [passageiros limpos, erros].
     * $lista: [['nome'=>, 'apelido'=>, 'data_nascimento'=>, 'documento_tipo'=>, 'documento_numero'=>, 'lugar_id'=>], ...]
     */
    public static function validarPassageiros(array $lista, int $esperados): array
    {
        $erros = [];
        $limpos = [];
        if (count($lista) !== $esperados) {
            return [[], ['geral' => 'Número de passageiros inválido.']];
        }
        foreach (array_values($lista) as $i => $p) {
            $p = is_array($p) ? $p : [];
            $v = (new Validador($p))
                ->obrigatorio('nome', 'apelido', 'data_nascimento')
                ->max('nome', 60)->max('apelido', 60)
                ->regex('nome', "/^[\p{L} '\-]+$/u", 'Só letras.')
                ->regex('apelido', "/^[\p{L} '\-]+$/u", 'Só letras.')
                ->data('data_nascimento')
                ->emLista('documento_tipo', ['cc', 'passaporte'])
                ->regex('documento_numero', '/^[A-Za-z0-9 ]{5,20}$/', 'Número de documento inválido.')
                ->inteiro('lugar_id', 1);
            $dn = trim((string) ($p['data_nascimento'] ?? ''));
            if (!$v->falhou() && $dn > date('Y-m-d')) {
                $v->regex('data_nascimento', '/^$/', 'A data não pode ser no futuro.');
            }
            foreach ($v->erros() as $campo => $msg) {
                $erros["p{$i}_{$campo}"] = $msg;
            }
            $idade = $dn ? (int) date_diff(date_create($dn), date_create('today'))->y : 30;
            $limpos[] = [
                'nome'             => trim((string) ($p['nome'] ?? '')),
                'apelido'          => trim((string) ($p['apelido'] ?? '')),
                'data_nascimento'  => $dn ?: null,
                'tipo_passageiro'  => $idade < 2 ? 'bebe' : ($idade < 12 ? 'crianca' : 'adulto'),
                'documento_tipo'   => ($p['documento_tipo'] ?? '') ?: null,
                'documento_numero' => trim((string) ($p['documento_numero'] ?? '')) ?: null,
                'lugar_id'         => ($p['lugar_id'] ?? '') !== '' ? (int) $p['lugar_id'] : null,
                'titular'          => !empty($p['titular']) ? 1 : 0,
            ];
        }
        // Pelo menos um adulto
        if (!$erros && !array_filter($limpos, fn($x) => $x['tipo_passageiro'] === 'adulto')) {
            $erros['geral'] = 'A reserva tem de incluir pelo menos um adulto.';
        }
        // Lugares repetidos
        $lugares = array_filter(array_column($limpos, 'lugar_id'));
        if (count($lugares) !== count(array_unique($lugares))) {
            $erros['geral'] = 'Escolheste o mesmo lugar para dois passageiros.';
        }
        // Só um titular
        if (count(array_filter(array_column($limpos, 'titular'))) > 1) {
            $erros['geral'] = 'Só um passageiro pode ser o titular da conta.';
        }
        return [$limpos, $erros];
    }

    /**
     * Cria a reserva completa numa TRANSAÇÃO:
     * bloqueia o voo, confirma lugares, grava reserva + bilhetes + pagamento + pontos + nível.
     * Lança ErroNegocio com mensagem para o utilizador se algo falhar.
     */
    public static function criar(int $vooId, int $classeId, array $passageiros, array $contacto,
                                 string $metodoPagamento, ?int $utilizadorId, string $canal = 'web', ?string $codigoDesconto = null): array
    {
        if (!in_array($metodoPagamento, ['cartao_simulado', 'mbway_simulado'], true)) {
            throw new ErroNegocio('Método de pagamento inválido.');
        }

        return Database::transacao(function () use ($vooId, $classeId, $passageiros, $contacto, $metodoPagamento, $utilizadorId, $canal, $codigoDesconto) {
            // Bloqueia a linha do voo: duas compras ao mesmo tempo não vendem o mesmo lugar
            Database::query('SELECT id FROM voos WHERE id = ? FOR UPDATE', [$vooId]);

            $voo = self::vooParaVenda($vooId, $classeId);
            if (!$voo) {
                throw new ErroNegocio('Este voo já não está disponível para venda.');
            }
            $n = count($passageiros);
            if ((int) $voo['livres'] < $n) {
                throw new ErroNegocio('Já não há lugares suficientes nesta classe.');
            }

            // Lugares: valida os escolhidos e atribui automaticamente os restantes
            $livres = Database::all(
                "SELECT l.id FROM voos v JOIN lugares l ON l.aviao_id = v.aviao_id
                  WHERE v.id = ? AND l.classe_id = ?
                    AND NOT EXISTS (SELECT 1 FROM bilhetes b WHERE b.voo_id = v.id AND b.lugar_id = l.id AND b.estado <> 'cancelado')
                  ORDER BY l.fila, l.letra",
                [$vooId, $classeId]
            );
            $livresIds = array_map('intval', array_column($livres, 'id'));
            foreach ($passageiros as $p) {
                if ($p['lugar_id'] !== null && !in_array($p['lugar_id'], $livresIds, true)) {
                    throw new ErroNegocio('Um dos lugares escolhidos acabou de ser ocupado. Escolhe outro.');
                }
            }
            $porAtribuir = array_values(array_diff($livresIds, array_filter(array_column($passageiros, 'lugar_id'))));
            foreach ($passageiros as &$p) {
                $p['lugar_id'] ??= array_shift($porAtribuir);
            }
            unset($p);

            $nivel = self::nivel($utilizadorId);
            $c = self::calcular($voo, $n, $nivel);
            $codigo = self::novoCodigo();

            // Código de recompensa (pontos trocados): desconto extra, e o código fica usado
            $vale = null;
            if ($codigoDesconto !== null && trim($codigoDesconto) !== '') {
                $vale = self::avaliarCodigo($utilizadorId, $codigoDesconto, $voo, $n, $c['total'], true);
                $c['total'] = round($c['total'] - $vale['desconto'], 2);
                $c['pontos'] = $nivel ? (int) floor($c['total'] * (float) $voo['multiplicador_pontos'] * (float) $nivel['multiplicador_pontos']) : 0;
            }

            Database::query(
                'INSERT INTO reservas (codigo, utilizador_id, nome_contacto, email_contacto, telefone_contacto,
                                       subtotal, desconto_nivel, desconto_recompensa, codigo_desconto, total, pontos_ganhos, estado, canal)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'confirmada\', ?)',
                [$codigo, $utilizadorId, $contacto['nome'], $contacto['email'], $contacto['telefone'] ?: null,
                 $c['subtotal'], $c['desconto'], $vale['desconto'] ?? 0, $vale['codigo'] ?? null, $c['total'], $c['pontos'], $canal]
            );
            $reservaId = Database::lastId();
            if ($vale) {
                Database::query("UPDATE resgates SET estado = 'usado', usado_reserva_id = ? WHERE id = ?", [$reservaId, $vale['resgate_id']]);
            }
            $precoUnit = round($c['total'] / $n, 2);

            foreach ($passageiros as $p) {
                Database::query(
                    'INSERT INTO bilhetes (reserva_id, voo_id, classe_id, lugar_id, titular, nome, apelido, data_nascimento,
                                           tipo_passageiro, documento_tipo, documento_numero, preco, codigo_embarque)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$reservaId, $vooId, $classeId, $p['lugar_id'], $utilizadorId ? $p['titular'] : 0,
                     $p['nome'], $p['apelido'], $p['data_nascimento'], $p['tipo_passageiro'],
                     $p['documento_tipo'], $p['documento_numero'], $precoUnit, bin2hex(random_bytes(16))]
                );
            }

            // Pagamento simulado (nenhum dado de cartão é recebido ou guardado)
            Database::query(
                'INSERT INTO pagamentos (reserva_id, metodo, valor, referencia, estado) VALUES (?, ?, ?, ?, \'aprovado\')',
                [$reservaId, $metodoPagamento, $c['total'], 'PAG-' . strtoupper(bin2hex(random_bytes(4)))]
            );

            if ($utilizadorId && $c['pontos'] > 0) {
                self::adicionarPontos($utilizadorId, $c['pontos'], 'ganho',
                    "Reserva $codigo · {$voo['numero_voo']} {$voo['origem_iata']}→{$voo['destino_iata']}", $reservaId);
            }

            return ['id' => $reservaId, 'codigo' => $codigo, 'total' => $c['total'], 'pontos' => $c['pontos']];
        });
    }

    /** Soma pontos, regista o movimento e atualiza o nível (chamar dentro de uma transação). */
    public static function adicionarPontos(int $utilizadorId, int $pontos, string $tipo, string $descricao, ?int $reservaId = null): void
    {
        Database::query(
            'UPDATE utilizadores SET pontos_saldo = pontos_saldo + ?, pontos_acumulados = pontos_acumulados + ? WHERE id = ?',
            [$pontos, $pontos, $utilizadorId]
        );
        Database::query(
            'INSERT INTO pontos_movimentos (utilizador_id, tipo, pontos, descricao, reserva_id) VALUES (?, ?, ?, ?, ?)',
            [$utilizadorId, $tipo, $pontos, $descricao, $reservaId]
        );
        Database::query(
            'UPDATE utilizadores u
                SET u.nivel_id = (SELECT n.id FROM niveis n WHERE n.pontos_minimos <= u.pontos_acumulados
                                   ORDER BY n.pontos_minimos DESC LIMIT 1)
              WHERE u.id = ?',
            [$utilizadorId]
        );
    }

    /** Reserva completa com bilhetes (para mostrar). */
    public static function detalhe(int $reservaId): ?array
    {
        $r = Database::one('SELECT * FROM reservas WHERE id = ?', [$reservaId]);
        if (!$r) {
            return null;
        }
        $r['bilhetes'] = Database::all(
            "SELECT b.*, CONCAT(l.fila, l.letra) AS lugar, c.nome AS classe_nome, c.codigo AS classe_codigo,
                    v.numero_voo, v.partida, v.chegada, v.estado AS estado_voo, v.porta,
                    ao.codigo_iata AS origem_iata, ao.cidade AS origem_cidade, ao.fuso_horario AS origem_fuso,
                    ad.codigo_iata AS destino_iata, ad.cidade AS destino_cidade, ad.fuso_horario AS destino_fuso
               FROM bilhetes b
               JOIN voos v        ON v.id = b.voo_id
               JOIN classes c     ON c.id = b.classe_id
               JOIN aeroportos ao ON ao.id = v.origem_id
               JOIN aeroportos ad ON ad.id = v.destino_id
               LEFT JOIN lugares l ON l.id = b.lugar_id
              WHERE b.reserva_id = ?
              ORDER BY b.id",
            [$reservaId]
        );
        return $r;
    }

    /** Procura reserva por código + apelido de um passageiro (para quem comprou sem conta). */
    public static function procurarPorCodigo(string $codigo, string $apelido): ?int
    {
        $id = Database::value(
            'SELECT r.id FROM reservas r JOIN bilhetes b ON b.reserva_id = r.id
              WHERE r.codigo = ? AND LOWER(b.apelido) = LOWER(?) LIMIT 1',
            [strtoupper($codigo), $apelido]
        );
        return $id ? (int) $id : null;
    }

    private static function novoCodigo(): string
    {
        do {
            $c = '';
            for ($i = 0; $i < 6; $i++) {
                $c .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
            }
        } while (Database::value('SELECT 1 FROM reservas WHERE codigo = ?', [$c]));
        return $c;
    }
}
