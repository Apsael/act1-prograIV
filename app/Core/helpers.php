<?php

declare(strict_types=1);

/**
 * Escapa texto para contextos HTML.
 */
function e(?string $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * URL base del proyecto, calculada a partir del script en ejecución.
 * Funciona tanto en la raíz del dominio como en un subdirectorio.
 */
function base_url(): string
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $base = preg_replace('#/index\.php$#', '', $script) ?? '';
    $base = rtrim($base, '/');

    if ($base === '/') {
        $base = '';
    }

    return $base;
}

function url(string $ruta = '', array $parametros = []): string
{
    $base = base_url();
    $ruta = trim($ruta, '/');

    if (defined('URLS_AMIGABLES') && URLS_AMIGABLES) {
        $destino = $base . ($ruta !== '' ? '/' . $ruta : '');
        $destino = $destino !== '' ? $destino : '/';
    } else {
        $destino = $base . '/index.php';

        if ($ruta !== '') {
            $destino .= '?ruta=' . rawurlencode($ruta);
        }
    }

    if ($parametros !== []) {
        $destino .= (str_contains($destino, '?') ? '&' : '?') . http_build_query($parametros);
    }

    return $destino;
}

function asset(string $ruta): string
{
    return base_url() . '/' . ltrim($ruta, '/');
}

function redirigir(string $ruta, array $parametros = []): void
{
    header('Location: ' . url($ruta, $parametros));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verificar_csrf(): void
{
    $enviado = $_POST['_csrf'] ?? '';

    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        abortar(
            419,
            'Solicitud inválida',
            'La sesión expiró o el formulario no es válido. Recarga la página e intenta nuevamente.'
        );
    }
}

/**
 * Guarda un mensaje de retroalimentación para la siguiente petición.
 *
 * @param string $tipo exito|error|aviso
 */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['_flash'][] = [
        'tipo' => $tipo,
        'mensaje' => $mensaje,
    ];
}

/**
 * @return array<int, array{tipo: string, mensaje: string}>
 */
function tomar_flash(): array
{
    $mensajes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return is_array($mensajes) ? $mensajes : [];
}

/**
 * @param array<string, string> $errores
 * @param array<string, mixed> $old
 */
function guardar_errores(array $errores, array $old): void
{
    $_SESSION['_errores'] = $errores;
    $_SESSION['_old'] = $old;
}

/**
 * @return array<string, string>
 */
function tomar_errores(): array
{
    $errores = $_SESSION['_errores'] ?? [];
    unset($_SESSION['_errores']);

    return is_array($errores) ? $errores : [];
}

/**
 * @return array<string, mixed>
 */
function tomar_old(): array
{
    $old = $_SESSION['_old'] ?? [];
    unset($_SESSION['_old']);

    return is_array($old) ? $old : [];
}

function abortar(int $codigo, string $titulo, string $mensaje): void
{
    http_response_code($codigo);

    $tituloPagina = $titulo;
    $codigoError = $codigo;
    $tituloError = $titulo;
    $mensajeError = $mensaje;

    require APP_PATH . '/views/layouts/header.php';
    require APP_PATH . '/views/errores/error.php';
    require APP_PATH . '/views/layouts/footer.php';
    exit;
}

function dinero(float|int|string $monto): string
{
    return 'Bs ' . number_format((float) $monto, 2, ',', '.');
}

function numero(float|int|string $cantidad): string
{
    return number_format((float) $cantidad, 0, ',', '.');
}

function fecha(?string $valor, string $formato = 'd/m/Y'): string
{
    if ($valor === null || $valor === '') {
        return '—';
    }

    $marca = strtotime($valor);

    return $marca !== false ? date($formato, $marca) : '—';
}

function fecha_hora(?string $valor): string
{
    return fecha($valor, 'd/m/Y \a \l\a\s H:i');
}

function codigo_venta(int $id): string
{
    return 'V-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
}

function inicial(string $nombre): string
{
    $nombre = trim($nombre);

    if ($nombre === '') {
        return '?';
    }

    $primera = function_exists('mb_substr') ? mb_substr($nombre, 0, 1) : substr($nombre, 0, 1);

    return function_exists('mb_strtoupper') ? mb_strtoupper($primera) : strtoupper($primera);
}

function metodo_etiqueta(string $metodo): string
{
    return match ($metodo) {
        'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia',
        'qr' => 'QR',
        default => 'Sin especificar',
    };
}

function estado_etiqueta(string $estado): string
{
    return match ($estado) {
        'pagada' => 'Pagada',
        'pendiente' => 'Pendiente',
        'anulada' => 'Anulada',
        default => 'Sin estado',
    };
}

function iva_incluido(float|int|string $total): float
{
    $total = (float) $total;

    if ($total <= 0) {
        return 0.0;
    }

    return round($total - ($total / (1 + TASA_IVA)), 2);
}

function seleccionado(mixed $valor, mixed $esperado): string
{
    return (string) $valor === (string) $esperado ? 'selected' : '';
}

/**
 * @param array<string, mixed> $old
 */
function old_valor(array $old, string $clave, mixed $defecto = ''): mixed
{
    return $old[$clave] ?? $defecto;
}

/**
 * @param array<string, string> $errores
 */
function campo_error(array $errores, string $clave): string
{
    return isset($errores[$clave]) ? ' campo--error' : '';
}

/**
 * @param array<string, string> $errores
 */
function mensaje_error(array $errores, string $clave): string
{
    return isset($errores[$clave]) ? (string) $errores[$clave] : '';
}
