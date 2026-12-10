<?php
/**
 * Copia este ficheiro para config.local.php e preenche.
 * O config.local.php sobrepõe o config.php e não deve ir para o Git nem ser partilhado.
 * Apaga (ou renomeia) o config.local.php para voltar à BD local.
 */
return [
    'db' => [
        'host' => 'servidor-da-bd',
        'porta' => 3306,
        'nome' => 'nome-da-bd',
        'user' => 'utilizador-da-bd',
        'pass' => '',   // escreve aqui a password da BD da escola
    ],
];
