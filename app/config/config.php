<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Configuración general
|--------------------------------------------------------------------------
| Los valores pueden sobrescribirse con variables de entorno. En un entorno
| local con XAMPP basta con editar las claves de la sección "db".
*/

$config = [
    'app' => [
        'nombre' => 'Lumen Ventas',
        'cliente' => 'Distribuidora Lumen S.R.L.',
        'zona_horaria' => 'America/La_Paz',
        'entorno' => getenv('APP_ENV') ?: 'local',
        'debug' => (getenv('APP_DEBUG') ?: '1') === '1',
        'moneda' => 'BOB',
        'iva' => 0.13,
        'urls_amigables' => (getenv('APP_PRETTY_URLS') ?: '1') === '1',
    ],
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'puerto' => getenv('DB_PORT') ?: '3306',
        'nombre' => getenv('DB_NAME') ?: 'ventas_db',
        'usuario' => getenv('DB_USER') ?: 'root',
        'clave' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'paginacion' => [
        'por_pagina' => 8,
    ],
];

$configLocal = __DIR__ . '/config.local.php';

if (is_file($configLocal)) {
    $config = array_replace_recursive($config, require $configLocal);
}

return $config;
