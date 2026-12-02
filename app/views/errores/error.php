<section class="estado-vacio estado-vacio--pagina revelar">
    <span class="estado-vacio__codigo"><?= e((string) $codigoError) ?></span>
    <span class="estado-vacio__icono">
        <i data-lucide="<?= $codigoError === 404 ? 'map-pin-off' : 'shield-alert' ?>"></i>
    </span>
    <h1><?= e($tituloError) ?></h1>
    <p><?= e($mensajeError) ?></p>
    <a class="boton boton--primario" href="<?= url('ventas') ?>">
        <i data-lucide="arrow-left"></i>
        Volver al listado de ventas
    </a>
</section>
