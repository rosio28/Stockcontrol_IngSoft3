<?php
declare(strict_types=1);
/** Configuración. Los valores pueden sobrescribirse con variables de entorno. */
return [
    'db' => [
        'host'     => getenv('SC_DB_HOST') ?: '127.0.0.1',
        'port'     => getenv('SC_DB_PORT') ?: '5432',
        'name'     => getenv('SC_DB_NAME') ?: 'stockcontrol',
        'user'     => getenv('SC_DB_USER') ?: 'stockcontrol',
        'password' => getenv('SC_DB_PASS') ?: 'stockcontrol',
    ],
    'app' => [
        'nombre'          => 'StockControl',
        'zona_horaria'    => 'America/La_Paz',
        'filas_por_pagina' => 25,
        'dir_respaldos'   => __DIR__ . '/../storage/respaldos',
    ],
];
