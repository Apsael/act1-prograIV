<?php
$tituloPagina = $tituloPagina ?? APP_NOMBRE;
$mensajesFlash = tomar_flash();
$iconosFlash = [
    'exito' => 'check-circle-2',
    'error' => 'alert-circle',
    'aviso' => 'info',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <meta name="description" content="Módulo de registro y consulta de ventas de Distribuidora Lumen S.R.L.">
    <title><?= e($tituloPagina) ?> · <?= e(APP_NOMBRE) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body>
<a class="enlace-salto" href="#contenido">Saltar al contenido principal</a>

<header class="barra-superior">
    <div class="contenedor barra-superior__interior">
        <a class="marca" href="<?= url('ventas') ?>" aria-label="<?= e(APP_NOMBRE) ?>, ir al listado de ventas">
            <span class="marca__icono" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M5.5 17V12.5" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
                    <path d="M12 17V7" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
                    <path d="M18.5 17V10" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
                </svg>
            </span>
            <span class="marca__texto">
                <strong>Lumen</strong>
                <small>Ventas</small>
            </span>
        </a>

        <nav class="navegacion" aria-label="Módulos del sistema">
            <a class="navegacion__enlace navegacion__enlace--activo" href="<?= url('ventas') ?>" aria-current="page">
                <i data-lucide="receipt-text"></i>
                <span>Ventas</span>
            </a>
        </nav>

        <div class="usuario" title="Sesión de demostración">
            <span class="usuario__avatar" aria-hidden="true">MQ</span>
            <span class="usuario__datos">
                <strong>Marcela Quiroga</strong>
                <small>Administración</small>
            </span>
        </div>
    </div>
</header>

<?php if ($mensajesFlash !== []): ?>
    <div class="toasts" aria-live="polite">
        <?php foreach ($mensajesFlash as $mensaje): ?>
            <?php $tipo = in_array($mensaje['tipo'], ['exito', 'error', 'aviso'], true) ? $mensaje['tipo'] : 'aviso'; ?>
            <div class="toast toast--<?= e($tipo) ?>" role="status" data-toast>
                <span class="toast__icono">
                    <i data-lucide="<?= e($iconosFlash[$tipo]) ?>"></i>
                </span>
                <p><?= e($mensaje['mensaje']) ?></p>
                <button type="button" class="toast__cerrar" data-cerrar-toast aria-label="Cerrar notificación">
                    <i data-lucide="x"></i>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main id="contenido" class="contenedor pagina">
