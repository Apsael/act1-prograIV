<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /**
     * @var array<int, array{metodo: string, ruta: string, accion: array{class-string, string}}>
     */
    private array $rutas = [];

    /**
     * @param array{class-string, string} $accion
     */
    public function get(string $ruta, array $accion): void
    {
        $this->agregar('GET', $ruta, $accion);
    }

    /**
     * @param array{class-string, string} $accion
     */
    public function post(string $ruta, array $accion): void
    {
        $this->agregar('POST', $ruta, $accion);
    }

    /**
     * @param array{class-string, string} $accion
     */
    private function agregar(string $metodo, string $ruta, array $accion): void
    {
        $this->rutas[] = [
            'metodo' => $metodo,
            'ruta' => '/' . trim($ruta, '/'),
            'accion' => $accion,
        ];
    }

    public function despachar(string $metodo, string $uri): void
    {
        $ruta = $this->normalizar($uri);

        foreach ($this->rutas as $definicion) {
            if ($definicion['metodo'] !== strtoupper($metodo)) {
                continue;
            }

            $patron = preg_replace('#\{[a-z]+\}#', '([0-9]+)', $definicion['ruta']);

            if ($patron !== null && preg_match('#^' . $patron . '$#', $ruta, $coincidencias) === 1) {
                array_shift($coincidencias);

                [$clase, $accion] = $definicion['accion'];
                $controlador = new $clase();
                $controlador->{$accion}(...array_map('intval', $coincidencias));

                return;
            }
        }

        $this->noEncontrado();
    }

    private function normalizar(string $uri): string
    {
        $ruta = parse_url($uri, PHP_URL_PATH);
        $ruta = is_string($ruta) ? $ruta : '/';
        $ruta = str_replace('\\', '/', $ruta);

        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $base = preg_replace('#/index\.php$#', '', $script) ?? '';
        $base = rtrim($base, '/');

        if ($base !== '' && str_starts_with($ruta, $base)) {
            $ruta = substr($ruta, strlen($base));
        }

        $ruta = preg_replace('#^/index\.php#', '', $ruta) ?? $ruta;
        $ruta = '/' . trim($ruta, '/');

        if ($ruta === '/' && isset($_GET['ruta']) && is_string($_GET['ruta'])) {
            $ruta = '/' . trim($_GET['ruta'], '/');
        }

        return $ruta;
    }

    private function noEncontrado(): void
    {
        abortar(
            404,
            'Página no encontrada',
            'La dirección que solicitaste no existe o fue movida. Vuelve al listado para continuar.'
        );
    }
}
