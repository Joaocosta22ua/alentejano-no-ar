<?php
/**
 * Configuração da aplicação Alentejano no Ar.
 * Em produção (servidor da universidade) altera os dados da base de dados
 * e põe APP_DEBUG a false.
 */

return [
    'app' => [
        'nome'     => 'Alentejano no Ar',
        'url_base' => '',            // ex.: '/~utilizador/alentejano' se o site não estiver na raiz
        'debug'    => true,
        'fuso'     => 'Europe/Lisbon',
    ],
    'db' => [
        'host'    => '127.0.0.1',
        'porta'   => 3306,
        'nome'    => 'alentejano_no_ar',
        'user'    => 'alentejano',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'sessao' => [
        'nome'          => 'ANA_SESSAO',
        'duracao_min'   => 60,       // sessão expira após 60 min sem atividade
    ],
    'api' => [
        // MUDAR em produção: string aleatória longa (ex.: bin2hex(random_bytes(32)))
        'jwt_segredo'       => 'muda-isto-para-um-segredo-aleatorio-com-64-caracteres-0123456789ab',
        'jwt_emissor'       => 'alentejano-no-ar',
        'access_ttl_min'    => 15,     // token de acesso: 15 minutos
        'refresh_ttl_dias'  => 30,     // refresh token: 30 dias (com rotação)
        'cors_origens'      => ['http://localhost:8081', 'http://localhost:19006'],  // Expo web (desenvolvimento)
    ],
    'captcha' => [
        // 'turnstile' (Cloudflare, recomendado) ou 'proprio' (pergunta simples, não precisa de internet no servidor)
        'fornecedor'       => 'turnstile',
        // Chaves de TESTE da Cloudflare (passam sempre). Para produção cria as tuas em dash.cloudflare.com > Turnstile
        'turnstile_site'   => '1x00000000000000000000AA',
        'turnstile_secret' => '1x0000000000000000000000000000000AA',
        'login_apos_falhas'=> 2,   // no login, o CAPTCHA aparece depois de N tentativas falhadas
    ],
    'trafego' => [
        // OpenSky Network (dados reais de aviões, uso não comercial). Sem conta funciona com limites menores.
        // Para mais atualizações: opensky-network.org > Account > API Client > criar e copiar client_id/client_secret.
        'client_id'       => '',
        'client_secret'   => '',
        'ttl_anonimo'     => 900,   // segundos entre pedidos à OpenSky sem conta (400 créditos/dia = ~100 pedidos)
        'ttl_autenticado' => 90,    // com conta (4000 créditos/dia)
    ],
    'seguranca' => [
        'max_tentativas_login' => 5,  // por email+IP
        'janela_tentativas_min' => 15,
    ],
];
