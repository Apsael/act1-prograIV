<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /**
     * Renderiza una vista dentro del layout principal.
     *
     * @param array<string, mixed> $datos
     */
    protected function vista(string $vista, array $datos = [], int $codigoHttp = 200): void
    {
        extract($datos, EXTR_SKIP);

        http_response_code($codigoHttp);

        require APP_PATH . '/views/layouts/header.php';
        require APP_PATH . '/views/' . $vista . '.php';
        require APP_PATH . '/views/layouts/footer.php';
    }

    protected function redirigir(string $ruta, array $parametros = []): void
    {
        redirigir($ruta, $parametros);
    }
}
