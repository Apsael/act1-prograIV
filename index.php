<?php

declare(strict_types=1);

use App\Controllers\VentaController;
use App\Core\Router;

require __DIR__ . '/app/bootstrap.php';

$router = new Router();

$router->get('/', [VentaController::class, 'listado']);
$router->get('/ventas', [VentaController::class, 'listado']);
$router->get('/ventas/crear', [VentaController::class, 'crear']);
$router->post('/ventas', [VentaController::class, 'guardar']);
$router->get('/ventas/{id}', [VentaController::class, 'mostrar']);
$router->post('/ventas/{id}/anular', [VentaController::class, 'anular']);

$router->despachar(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
