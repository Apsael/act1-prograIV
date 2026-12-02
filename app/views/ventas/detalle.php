<?php
$anulada = $venta['estado'] === 'anulada';
$iva = iva_incluido((float) $venta['total']);
$unidades = 0;

foreach ($detalles as $detalle) {
    $unidades += (int) $detalle['cantidad'];
}

$lineas = count($detalles);
$codigo = codigo_venta((int) $venta['id']);
?>
<section class="detalle-encabezado revelar">
    <div class="detalle-encabezado__texto">
        <a class="enlace-volver" href="<?= url('ventas') ?>">
            <i data-lucide="arrow-left"></i>
            Volver al listado
        </a>
        <div class="detalle-titulo">
            <h1><?= e($codigo) ?></h1>
            <span class="insignia insignia--<?= e($venta['estado']) ?>">
                <span class="insignia__punto" aria-hidden="true"></span>
                <?= e(estado_etiqueta((string) $venta['estado'])) ?>
            </span>
        </div>
        <p class="subtitulo">
            Registrada el <?= e(fecha_hora($venta['creado_en'])) ?>
            · <?= $lineas ?> <?= $lineas === 1 ? 'producto' : 'productos' ?>
            · <?= $unidades ?> <?= $unidades === 1 ? 'unidad' : 'unidades' ?>
        </p>
    </div>

    <div class="acciones-detalle">
        <button type="button" class="boton boton--secundario" data-imprimir>
            <i data-lucide="printer"></i>
            Imprimir
        </button>
        <?php if (!$anulada): ?>
            <button type="button" class="boton boton--peligro" data-abrir-modal="modal-anular">
                <i data-lucide="ban"></i>
                Anular venta
            </button>
        <?php endif; ?>
    </div>
</section>

<div class="solo-impresion">
    <strong>Lumen Ventas</strong>
    <span>Distribuidora Lumen S.R.L.</span>
    <span>Comprobante interno · <?= e($codigo) ?></span>
</div>

<?php if ($anulada): ?>
    <div class="alerta alerta--advertencia revelar" role="status">
        <i data-lucide="info"></i>
        <div>
            <strong>Venta anulada</strong>
            <p>
                Esta operación fue anulada el <?= e(fecha_hora($venta['anulada_en'])) ?>.
                Las unidades de los productos fueron devueltas al inventario.
            </p>
        </div>
    </div>
<?php endif; ?>

<div class="detalle-grid">
    <div class="detalle-principal">
        <section class="tarjeta revelar" style="--retraso: .04s">
            <header class="tarjeta__cabecera">
                <div>
                    <h2>Productos de la venta</h2>
                    <p><?= $lineas ?> <?= $lineas === 1 ? 'línea registrada' : 'líneas registradas' ?> · <?= $unidades ?> <?= $unidades === 1 ? 'unidad' : 'unidades' ?></p>
                </div>
                <span class="etiqueta-suave">
                    <i data-lucide="package"></i>
                    Inventario
                </span>
            </header>

            <div class="tabla-contenedor tabla-contenedor--detalle">
                <table class="tabla tabla--detalle">
                    <caption class="sr-only">Productos incluidos en la venta <?= e($codigo) ?></caption>
                    <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Producto</th>
                            <th scope="col" class="alinear-derecha">Cantidad</th>
                            <th scope="col" class="alinear-derecha">Precio unitario</th>
                            <th scope="col" class="alinear-derecha">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detalles as $detalle): ?>
                            <tr>
                                <td><span class="codigo codigo--producto"><?= e($detalle['producto_codigo']) ?></span></td>
                                <td><strong class="producto-nombre"><?= e($detalle['producto_nombre']) ?></strong></td>
                                <td class="alinear-derecha"><span class="cantidad-pildora"><?= (int) $detalle['cantidad'] ?></span></td>
                                <td class="alinear-derecha"><span class="dato-secundario"><?= dinero($detalle['precio_unitario']) ?></span></td>
                                <td class="alinear-derecha"><span class="monto"><?= dinero($detalle['subtotal']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if (!empty($venta['observaciones'])): ?>
            <section class="tarjeta revelar" style="--retraso: .08s">
                <header class="tarjeta__cabecera">
                    <div>
                        <h2>Observaciones</h2>
                        <p>Nota registrada por el usuario que creó la venta.</p>
                    </div>
                    <span class="etiqueta-suave">
                        <i data-lucide="message-square-text"></i>
                        Nota
                    </span>
                </header>
                <div class="nota-venta">
                    <?= nl2br(e($venta['observaciones'])) ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <aside class="detalle-lateral">
        <section class="tarjeta ficha revelar" style="--retraso: .05s">
            <header class="ficha__cabecera">
                <h2>Cliente</h2>
                <span class="etiqueta-suave">Comprador</span>
            </header>

            <div class="cliente-ficha">
                <span class="avatar avatar--grande" aria-hidden="true"><?= e(inicial((string) $venta['cliente_nombre'])) ?></span>
                <div>
                    <strong><?= e($venta['cliente_nombre']) ?></strong>
                    <span>CI <?= e($venta['cliente_documento']) ?></span>
                </div>
            </div>

            <ul class="lista-datos">
                <li>
                    <i data-lucide="phone"></i>
                    <div>
                        <span>Teléfono</span>
                        <?php if (!empty($venta['cliente_telefono'])): ?>
                            <a href="tel:<?= e($venta['cliente_telefono']) ?>"><?= e($venta['cliente_telefono']) ?></a>
                        <?php else: ?>
                            <strong class="dato-vacio">No registrado</strong>
                        <?php endif; ?>
                    </div>
                </li>
                <li>
                    <i data-lucide="mail"></i>
                    <div>
                        <span>Correo electrónico</span>
                        <?php if (!empty($venta['cliente_correo'])): ?>
                            <a href="mailto:<?= e($venta['cliente_correo']) ?>"><?= e($venta['cliente_correo']) ?></a>
                        <?php else: ?>
                            <strong class="dato-vacio">No registrado</strong>
                        <?php endif; ?>
                    </div>
                </li>
            </ul>
        </section>

        <section class="tarjeta resumen resumen--detalle revelar" style="--retraso: .1s">
            <header class="resumen__cabecera">
                <h2>Resumen</h2>
                <span class="insignia insignia--<?= e($venta['estado']) ?>">
                    <span class="insignia__punto" aria-hidden="true"></span>
                    <?= e(estado_etiqueta((string) $venta['estado'])) ?>
                </span>
            </header>

            <dl class="resumen__lista">
                <div class="resumen__linea">
                    <dt>Subtotal</dt>
                    <dd><?= dinero($venta['subtotal']) ?></dd>
                </div>
                <div class="resumen__linea">
                    <dt>Descuento</dt>
                    <dd><?= (float) $venta['descuento'] > 0 ? '− ' . dinero($venta['descuento']) : dinero(0) ?></dd>
                </div>
                <div class="resumen__linea resumen__linea--iva">
                    <dt>IVA incluido (13 %)</dt>
                    <dd><?= dinero($iva) ?></dd>
                </div>
                <div class="resumen__linea resumen__linea--total">
                    <dt>Total</dt>
                    <dd><?= dinero($venta['total']) ?></dd>
                </div>
            </dl>

            <div class="resumen__meta">
                <div>
                    <span>Método de pago</span>
                    <strong><?= e(metodo_etiqueta((string) $venta['metodo_pago'])) ?></strong>
                </div>
                <div>
                    <span>Fecha de la venta</span>
                    <strong><?= e(fecha($venta['fecha'])) ?></strong>
                </div>
                <div>
                    <span>Código interno</span>
                    <strong><?= e($codigo) ?></strong>
                </div>
            </div>
        </section>
    </aside>
</div>

<?php if (!$anulada): ?>
    <dialog class="modal" id="modal-anular" aria-labelledby="titulo-modal-anular">
        <div class="modal__contenido">
            <header class="modal__cabecera">
                <span class="modal__icono" aria-hidden="true">
                    <i data-lucide="alert-triangle"></i>
                </span>
                <div>
                    <h2 id="titulo-modal-anular">Anular esta venta</h2>
                    <p>La operación no se puede deshacer.</p>
                </div>
                <button type="button" class="boton-icono" data-cerrar-modal aria-label="Cerrar ventana">
                    <i data-lucide="x"></i>
                </button>
            </header>

            <div class="modal__cuerpo">
                <p>
                    Se anulará la venta <strong><?= e($codigo) ?></strong> por
                    <strong><?= dinero($venta['total']) ?></strong>. El comprobante quedará
                    como registro histórico, pero dejará de sumar a los ingresos.
                </p>
                <p class="modal__nota">
                    <i data-lucide="package"></i>
                    Las <?= $unidades ?> <?= $unidades === 1 ? 'unidad volverá' : 'unidades volverán' ?> al inventario.
                </p>
            </div>

            <footer class="modal__acciones">
                <button type="button" class="boton boton--secundario" data-cerrar-modal>
                    Conservar venta
                </button>
                <form method="post" action="<?= url('ventas/' . $venta['id'] . '/anular') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="boton boton--peligro">
                        <i data-lucide="ban"></i>
                        Sí, anular venta
                    </button>
                </form>
            </footer>
        </div>
    </dialog>
<?php endif; ?>
