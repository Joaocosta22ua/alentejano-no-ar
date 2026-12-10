<?php
/** Módulo HOME: página inicial e páginas informativas. */
class HomeController extends Controller
{
    public function index(): void
    {
        $aeroportos = self::aeroportos();

        // Destinos em destaque: preço mais baixo em económica a partir de Lisboa nos próximos 60 dias
        $destaques = Database::all(
            "SELECT ad.codigo_iata, ad.cidade, ad.latitude, ad.longitude, p.nome AS pais, MIN(t.preco) AS desde
               FROM voos v
               JOIN aeroportos ao ON ao.id = v.origem_id
               JOIN aeroportos ad ON ad.id = v.destino_id
               JOIN paises p      ON p.id = ad.pais_id
               JOIN tarifas_voo t ON t.voo_id = v.id AND t.classe_id = 1
              WHERE ao.codigo_iata = 'LIS'
                AND v.estado IN ('agendado','atrasado')
                AND v.partida BETWEEN UTC_TIMESTAMP() AND UTC_TIMESTAMP() + INTERVAL 60 DAY
              GROUP BY ad.id, ad.codigo_iata, ad.cidade, ad.latitude, ad.longitude, p.nome
              ORDER BY RAND()
              LIMIT 8"
        );

        $this->render('index', compact('aeroportos', 'destaques'));
    }

    public function destinos(): void
    {
        $destinos = Database::all(
            "SELECT a.codigo_iata, a.cidade, a.nome, p.nome AS pais, p.continente,
                    (SELECT MIN(t.preco) FROM voos v JOIN tarifas_voo t ON t.voo_id = v.id AND t.classe_id = 1
                      WHERE v.destino_id = a.id AND v.partida > UTC_TIMESTAMP() AND v.estado IN ('agendado','atrasado')) AS desde
               FROM aeroportos a JOIN paises p ON p.id = a.pais_id
              WHERE a.ativo = 1
              ORDER BY p.continente, a.cidade"
        );
        $porContinente = [];
        foreach ($destinos as $d) {
            $porContinente[$d['continente']][] = $d;
        }
        $this->render('destinos', compact('porContinente'), 'Destinos');
    }

    public function pontos(): void
    {
        $niveis = Database::all('SELECT * FROM niveis ORDER BY pontos_minimos');
        $recompensas = Database::all(
            'SELECT r.*, n.nome AS nivel_nome FROM recompensas r LEFT JOIN niveis n ON n.id = r.nivel_minimo_id
              WHERE r.ativo = 1 ORDER BY r.custo_pontos'
        );
        $this->render('pontos', compact('niveis', 'recompensas'), 'Programa de pontos');
    }

    public function frota(): void
    {
        $avioes = Database::all(
            "SELECT a.*, COUNT(l.id) AS lugares,
                    SUM(l.classe_id = 1) AS eco, SUM(l.classe_id = 2) AS exe, SUM(l.classe_id = 3) AS pri
               FROM avioes a LEFT JOIN lugares l ON l.aviao_id = a.id
              WHERE a.estado <> 'inativo'
              GROUP BY a.id ORDER BY a.modelo, a.matricula"
        );
        $this->render('frota', compact('avioes'), 'A nossa frota');
    }

    /** JSON para o mapa "O céu agora" (público). */
    public function trafego(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=30');
        echo json_encode(Trafego::dados(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function cookies(): void
    {
        $this->render('cookies', [], 'Política de cookies');
    }

    /** Lista de aeroportos para os selects de pesquisa (usada também pelo módulo voos). */
    public static function aeroportos(): array
    {
        return Database::all(
            'SELECT a.codigo_iata, a.cidade, p.nome AS pais
               FROM aeroportos a JOIN paises p ON p.id = a.pais_id
              WHERE a.ativo = 1 ORDER BY a.cidade'
        );
    }
}
