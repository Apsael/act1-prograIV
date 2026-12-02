<?php

declare(strict_types=1);

define('APP_PATH', __DIR__);
define('BASE_PATH', dirname(__DIR__));

$config = require APP_PATH . '/config/config.php';

define('APP_NOMBRE', $config['app']['nombre']);
define('APP_CLIENTE', $config['app']['cliente']);
define('APP_DEBUG', (bool) $config['app']['debug']);
define('TASA_IVA', (float) $config['app']['iva']);
define('URLS_AMIGABLES', (bool) $config['app']['urls_amigables']);

date_default_timezone_set($config['app']['zona_horaria']);

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

spl_autoload_register(static function (string $clase): void {
    $prefijo = 'App\\';

    if (!str_starts_with($clase, $prefijo)) {
        return;
    }

    $ruta = APP_PATH . '/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';

    if (is_file($ruta)) {
        require $ruta;
    }
});

require APP_PATH . '/Core/helpers.php';

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
