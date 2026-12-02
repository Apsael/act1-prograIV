<?php
$hayFiltros = $busqueda !== '' || $estado !== '';
$limpiarBusqueda = url('ventas', $estado !== '' ? ['estado' => $estado] : []);
$enlacePagina = static function (int $numero) use ($busqueda, $estado): string {
    $parametros = [];

    if ($busqueda !== '') {
        $parametros['q'] = $busqueda;
    }

    if ($estado !== '') {
        $parametros['estado'] = $estado;
    }

    $parametros['pagina'] = $numero;

    return url('ventas', $parametros);
};
?>
<section class="encabezado-pagina revelar">
    <div class="encabezado-pagina__texto">
        <p class="sobrelinea"><span class="sobrelinea__linea"></span>Módulo de ventas</p>
        <h1>Ventas</h1>
        <p class="subtitulo">Registra, consulta y da seguimiento a cada operación de la distribuidora.</p>
    </div>
    <div class="encabezado-pagina__acciones">
        <a class="boton boton--primario" href="<?= url('ventas/crear') ?>">
            <i data-lucide="plus"></i>
            Nueva venta
        </a>
    </div>
</section>

<div class="rejilla-metricas">
    <article class="metrica revelar" style="--retraso: .04s">
        <span class="metrica__icono metrica__icono--indigo">
            <i data-lucide="receipt-text"></i>
        </span>
        <div class="metrica__cuerpo">
            <p class="metrica__etiqueta">Ventas registradas</p>
            <p class="metrica__valor"><?= numero($estadisticas['cantidad']) ?></p>
            <p class="metrica__nota">Historial del módulo</p>
        </div>
    </article>

    <article class="metrica revelar" style="--retraso: .08s">
        <span class="metrica__icono metrica__icono--verde">
            <i data-lucide="banknote"></i>
        </span>
        <div class="metrica__cuerpo">
            <p class="metrica__etiqueta">Ingresos cobrados</p>
            <p class="metrica__valor metrica__valor--monto"><?= dinero($estadisticas['ingresos']) ?></p>
            <p class="metrica__nota">Solo ventas pagadas</p>
        </div>
    </article>

    <article class="metrica revelar" style="--retraso: .12s">
        <span class="metrica__icono metrica__icono--azul">
            <i data-lucide="trending-up"></i>
        </span>
        <div class="metrica__cuerpo">
            <p class="metrica__etiqueta">Ticket promedio</p>
            <p class="metrica__valor metrica__valor--monto"><?= dinero($estadisticas['promedio']) ?></p>
            <p class="metrica__nota">Ventas no anuladas</p>
        </div>
    </article>

    <article class="metrica revelar" style="--retraso: .16s">
        <span class="metrica__icono metrica__icono--ambar">
            <i data-lucide="clock"></i>
        </span>
        <div class="metrica__cuerpo">
            <p class="metrica__etiqueta">Pagos pendientes</p>
            <p class="metrica__valor"><?= numero($estadisticas['pendientes']) ?></p>
            <p class="metrica__nota">Requieren seguimiento</p>
        </div>
    </article>
</div>

<form class="barra-filtros revelar" method="get" action="<?= url('ventas') ?>" role="search" style="--retraso: .2s">
    <div class="campo-busqueda">
        <i data-lucide="search" aria-hidden="true"></i>
        <label class="sr-only" for="busqueda">Buscar ventas</label>
        <input
            type="search"
            id="busqueda"
            name="q"
            value="<?= e($busqueda) ?>"
            placeholder="Buscar por cliente, documento o N.° de venta"
            autocomplete="off"
        >
        <?php if ($busqueda !== ''): ?>
            <a class="campo-busqueda__limpiar" href="<?= e($limpiarBusqueda) ?>" aria-label="Limpiar búsqueda">
                <i data-lucide="x"></i>
            </a>
        <?php endif; ?>
    </div>

    <div class="selector">
        <label class="sr-only" for="filtro-estado">Filtrar por estado</label>
        <select id="filtro-estado" name="estado" data-autofiltrar>
            <option value="">Todos los estados</option>
            <option value="pagada" <?= seleccionado($estado, 'pagada') ?>>Pagadas</option>
            <option value="pendiente" <?= seleccionado($estado, 'pendiente') ?>>Pendientes</option>
            <option value="anulada" <?= seleccionado($estado, 'anulada') ?>>Anuladas</option>
        </select>
        <i data-lucide="chevron-down" aria-hidden="true"></i>
    </div>

    <button class="boton boton--secundario" type="submit">
        <i data-lucide="sliders-horizontal"></i>
        Filtrar
    </button>
</form>

<div class="resultados">
    <p class="resultados__texto">
        <?php if ($total === 0): ?>
            Sin resultados
        <?php else: ?>
            Mostrando <?= numero(count($ventas)) ?> de <?= numero($total) ?> ventas
        <?php endif; ?>
        <?php if ($busqueda !== ''): ?>
            para <strong>«<?= e($busqueda) ?>»</strong>
        <?php endif; ?>
    </p>
    <?php if ($hayFiltros): ?>
        <a class="resultados__limpiar" href="<?= url('ventas') ?>">
            <i data-lucide="x"></i>
            Limpiar filtros
        </a>
    <?php endif; ?>
</div>

<?php if ($ventas === []): ?>
    <section class="estado-vacio revelar">
        <span class="estado-vacio__icono">
            <i data-lucide="<?= $hayFiltros ? 'search-x' : 'receipt-text' ?>"></i>
        </span>
        <h2><?= $hayFiltros ? 'No encontramos ventas con esos criterios' : 'Aún no hay ventas registradas' ?></h2>
        <p>
            <?= $hayFiltros
                ? 'Prueba con otro nombre, documento o estado para ampliar los resultados.'
                : 'Registra la primera venta para comenzar a construir el historial del módulo.' ?>
        </p>
        <a class="boton boton--primario" href="<?= url('ventas/crear') ?>">
            <i data-lucide="plus"></i>
            Registrar primera venta
        </a>
    </section>
<?php else: ?>
    <div class="tabla-contenedor revelar" style="--retraso: .24s">
        <table class="tabla">
            <caption class="sr-only">Listado de ventas registradas</caption>
            <thead>
                <tr>
                    <th scope="col">N.° de venta</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Método</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="alinear-derecha">Total</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ventas as $indice => $venta): ?>
                    <tr class="revelar-fila" style="--retraso: <?= min($indice, 8) * 0.03 ?>s">
                        <td>
                            <span class="codigo"><?= e(codigo_venta((int) $venta['id'])) ?></span>
                        </td>
                        <td>
                            <div class="cliente-celda">
                                <span class="avatar-inicial" aria-hidden="true"><?= e(inicial((string) $venta['cliente_nombre'])) ?></span>
                                <div class="cliente-celda__datos">
                                    <strong><?= e($venta['cliente_nombre']) ?></strong>
                                    <small>CI <?= e($venta['cliente_documento']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="dato-secundario"><?= e(fecha($venta['fecha'])) ?></span>
                        </td>
                        <td>
                            <span class="dato-secundario"><?= e(metodo_etiqueta((string) $venta['metodo_pago'])) ?></span>
                        </td>
                        <td>
                            <span class="insignia insignia--<?= e($venta['estado']) ?>">
                                <span class="insignia__punto" aria-hidden="true"></span>
                                <?= e(estado_etiqueta((string) $venta['estado'])) ?>
                            </span>
                        </td>
                        <td class="alinear-derecha">
                            <span class="monto"><?= dinero($venta['total']) ?></span>
                        </td>
                        <td class="alinear-derecha">
                            <a
                                class="boton-icono"
                                href="<?= url('ventas/' . $venta['id']) ?>"
                                aria-label="Ver detalle de la venta <?= e(codigo_venta((int) $venta['id'])) ?>"
                                title="Ver detalle"
                            >
                                <i data-lucide="arrow-up-right"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="lista-ventas">
        <?php foreach ($ventas as $indice => $venta): ?>
            <a
                class="venta-tarjeta revelar-fila"
                href="<?= url('ventas/' . $venta['id']) ?>"
                style="--retraso: <?= min($indice, 8) * 0.03 ?>s"
            >
                <div class="venta-tarjeta__fila">
                    <span class="codigo"><?= e(codigo_venta((int) $venta['id'])) ?></span>
                    <span class="insignia insignia--<?= e($venta['estado']) ?>">
                        <span class="insignia__punto" aria-hidden="true"></span>
                        <?= e(estado_etiqueta((string) $venta['estado'])) ?>
                    </span>
                </div>
                <div class="venta-tarjeta__cliente">
                    <span class="avatar-inicial" aria-hidden="true"><?= e(inicial((string) $venta['cliente_nombre'])) ?></span>
                    <div>
                        <strong><?= e($venta['cliente_nombre']) ?></strong>
                        <small>CI <?= e($venta['cliente_documento']) ?></small>
                    </div>
                </div>
                <div class="venta-tarjeta__meta">
                    <span><i data-lucide="calendar"></i><?= e(fecha($venta['fecha'])) ?></span>
                    <span><i data-lucide="wallet"></i><?= e(metodo_etiqueta((string) $venta['metodo_pago'])) ?></span>
                </div>
                <div class="venta-tarjeta__pie">
                    <span>Total</span>
                    <strong><?= dinero($venta['total']) ?></strong>
                    <i data-lucide="chevron-right"></i>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPaginas > 1): ?>
        <nav class="paginacion" aria-label="Paginación del listado de ventas">
            <?php if ($pagina > 1): ?>
                <a class="paginacion__enlace" href="<?= e($enlacePagina($pagina - 1)) ?>">
                    <i data-lucide="chevron-left"></i>
                    Anterior
                </a>
            <?php else: ?>
                <span class="paginacion__enlace paginacion__enlace--inactivo">
                    <i data-lucide="chevron-left"></i>
                    Anterior
                </span>
            <?php endif; ?>

            <div class="paginacion__paginas">
                <?php for ($numeroPagina = 1; $numeroPagina <= $totalPaginas; $numeroPagina++): ?>
                    <a
                        class="paginacion__numero <?= $numeroPagina === $pagina ? 'paginacion__numero--activo' : '' ?>"
                        href="<?= e($enlacePagina($numeroPagina)) ?>"
                        <?= $numeroPagina === $pagina ? 'aria-current="page"' : '' ?>
                    ><?= $numeroPagina ?></a>
                <?php endfor; ?>
            </div>

            <?php if ($pagina < $totalPaginas): ?>
                <a class="paginacion__enlace" href="<?= e($enlacePagina($pagina + 1)) ?>">
                    Siguiente
                    <i data-lucide="chevron-right"></i>
                </a>
            <?php else: ?>
                <span class="paginacion__enlace paginacion__enlace--inactivo">
                    Siguiente
                    <i data-lucide="chevron-right"></i>
                </span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
