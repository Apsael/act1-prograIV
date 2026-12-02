<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use DateTimeImmutable;
use DomainException;
use Throwable;

final class VentaController extends Controller
{
    private Venta $ventas;
    private Cliente $clientes;
    private Producto $productos;

    public function __construct()
    {
        $this->ventas = new Venta();
        $this->clientes = new Cliente();
        $this->productos = new Producto();
    }

    public function listado(): void
    {
        $busqueda = trim((string) ($_GET['q'] ?? ''));
        $estado = (string) ($_GET['estado'] ?? '');
        $estadosValidos = ['pagada', 'pendiente', 'anulada'];

        if (!in_array($estado, $estadosValidos, true)) {
            $estado = '';
        }

        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $porPagina = 8;
        $resultado = $this->ventas->paginar($busqueda, $estado, $pagina, $porPagina);
        $totalPaginas = max(1, (int) ceil($resultado['total'] / $porPagina));

        if ($pagina > $totalPaginas) {
            $parametros = [];

            if ($busqueda !== '') {
                $parametros['q'] = $busqueda;
            }

            if ($estado !== '') {
                $parametros['estado'] = $estado;
            }

            $parametros['pagina'] = $totalPaginas;
            $this->redirigir('ventas', $parametros);
        }

        $this->vista('ventas/listado', [
            'tituloPagina' => 'Ventas',
            'ventas' => $resultado['datos'],
            'total' => $resultado['total'],
            'pagina' => $pagina,
            'totalPaginas' => $totalPaginas,
            'busqueda' => $busqueda,
            'estado' => $estado,
            'estadisticas' => $this->ventas->estadisticas(),
        ]);
    }

    public function crear(): void
    {
        $this->vista('ventas/formulario', [
            'tituloPagina' => 'Registrar venta',
            'clientes' => $this->clientes->todos(),
            'productos' => $this->productos->activos(),
            'errores' => tomar_errores(),
            'old' => tomar_old(),
            'hoy' => date('Y-m-d'),
        ]);
    }

    public function guardar(): void
    {
        verificar_csrf();

        $itemsCrudos = $_POST['items'] ?? [];
        $itemsCrudos = is_array($itemsCrudos) ? $itemsCrudos : [];

        $descuentoCrudo = trim((string) ($_POST['descuento'] ?? '0'));
        $descuentoNormalizado = str_replace(',', '.', $descuentoCrudo);

        if ($descuentoNormalizado === '') {
            $descuentoNormalizado = '0';
        }

        $descuento = is_numeric($descuentoNormalizado) ? (float) $descuentoNormalizado : -1.0;

        $datos = [
            'cliente_id' => (int) ($_POST['cliente_id'] ?? 0),
            'fecha' => trim((string) ($_POST['fecha'] ?? '')),
            'metodo_pago' => (string) ($_POST['metodo_pago'] ?? ''),
            'estado' => (string) ($_POST['estado'] ?? ''),
            'descuento' => $descuento,
            'observaciones' => trim((string) ($_POST['observaciones'] ?? '')),
        ];

        $oldItems = [];

        foreach ($itemsCrudos as $fila) {
            if (!is_array($fila)) {
                continue;
            }

            $oldItems[] = [
                'producto_id' => (int) ($fila['producto_id'] ?? 0),
                'cantidad' => (int) ($fila['cantidad'] ?? 1),
            ];
        }

        $old = [
            'cliente_id' => $datos['cliente_id'],
            'fecha' => $datos['fecha'],
            'metodo_pago' => $datos['metodo_pago'],
            'estado' => $datos['estado'],
            'descuento' => $datos['descuento'] > 0
                ? number_format($datos['descuento'], 2, '.', '')
                : '0',
            'observaciones' => $datos['observaciones'],
            'items' => $oldItems,
        ];

        [$errores, $items] = $this->validar($datos, $itemsCrudos);

        if ($errores !== []) {
            guardar_errores($errores, $old);
            $this->redirigir('ventas/crear');
        }

        try {
            $ventaId = $this->ventas->crear($datos, $items);
            flash('exito', 'La venta ' . codigo_venta($ventaId) . ' se registró correctamente.');
            $this->redirigir('ventas/' . $ventaId);
        } catch (DomainException $e) {
            guardar_errores(['general' => $e->getMessage()], $old);
            $this->redirigir('ventas/crear');
        } catch (Throwable $e) {
            error_log('[Lumen Ventas] ' . $e->getMessage());
            guardar_errores(
                ['general' => 'No se pudo registrar la venta. Intenta nuevamente en unos instantes.'],
                $old
            );
            $this->redirigir('ventas/crear');
        }
    }

    public function mostrar(int $id): void
    {
        if ($id <= 0) {
            abortar(404, 'Venta no encontrada', 'La venta solicitada no existe o fue eliminada.');
        }

        $venta = $this->ventas->buscar($id);

        if ($venta === null) {
            abortar(404, 'Venta no encontrada', 'La venta solicitada no existe o fue eliminada.');
        }

        $this->vista('ventas/detalle', [
            'tituloPagina' => codigo_venta($id),
            'venta' => $venta,
            'detalles' => $this->ventas->detalles($id),
        ]);
    }

    public function anular(int $id): void
    {
        verificar_csrf();

        if ($id <= 0 || $this->ventas->buscar($id) === null) {
            abortar(404, 'Venta no encontrada', 'La venta solicitada no existe o fue eliminada.');
        }

        try {
            $anulada = $this->ventas->anular($id);

            if ($anulada) {
                flash('exito', 'La venta ' . codigo_venta($id) . ' fue anulada y el stock fue restaurado.');
            } else {
                flash('aviso', 'La venta ' . codigo_venta($id) . ' ya se encontraba anulada.');
            }
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('[Lumen Ventas] ' . $e->getMessage());
            flash('error', 'No se pudo anular la venta. Intenta nuevamente.');
        }

        $this->redirigir('ventas/' . $id);
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<int, mixed> $itemsCrudos
     * @return array{0: array<string, string>, 1: array<int, int>}
     */
    private function validar(array $datos, array $itemsCrudos): array
    {
        $errores = [];

        if ($datos['cliente_id'] <= 0) {
            $errores['cliente_id'] = 'Selecciona el cliente que realiza la compra.';
        } elseif (!$this->clientes->existe((int) $datos['cliente_id'])) {
            $errores['cliente_id'] = 'El cliente seleccionado ya no está disponible.';
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $datos['fecha']);
        $hoy = new DateTimeImmutable('today');

        if ($fecha === false || $fecha->format('Y-m-d') !== $datos['fecha']) {
            $errores['fecha'] = 'Ingresa una fecha válida.';
        } elseif ($fecha > $hoy) {
            $errores['fecha'] = 'La fecha de la venta no puede ser futura.';
        }

        if (!in_array($datos['metodo_pago'], ['efectivo', 'tarjeta', 'transferencia', 'qr'], true)) {
            $errores['metodo_pago'] = 'Selecciona un método de pago válido.';
        }

        if (!in_array($datos['estado'], ['pagada', 'pendiente'], true)) {
            $errores['estado'] = 'Selecciona el estado del pago.';
        }

        if ($datos['descuento'] < 0) {
            $errores['descuento'] = 'Ingresa un descuento válido igual o mayor a cero.';
        }

        $longitudObservaciones = function_exists('mb_strlen')
            ? mb_strlen((string) $datos['observaciones'])
            : strlen((string) $datos['observaciones']);

        if ($longitudObservaciones > 255) {
            $errores['observaciones'] = 'Las observaciones no pueden superar los 255 caracteres.';
        }

        $items = [];
        $cantidadInvalida = false;

        foreach ($itemsCrudos as $fila) {
            if (!is_array($fila)) {
                continue;
            }

            $productoId = (int) ($fila['producto_id'] ?? 0);
            $cantidad = (int) ($fila['cantidad'] ?? 0);

            if ($productoId <= 0) {
                continue;
            }

            if ($cantidad < 1) {
                $cantidadInvalida = true;
                continue;
            }

            $items[$productoId] = ($items[$productoId] ?? 0) + $cantidad;
        }

        if ($cantidadInvalida) {
            $errores['items'] = 'Cada producto debe tener una cantidad mayor o igual a 1.';
        } elseif ($items === []) {
            $errores['items'] = 'Agrega al menos un producto a la venta.';
        }

        return [$errores, $items];
    }
}
