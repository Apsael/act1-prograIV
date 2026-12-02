<?php
$filas = $old['items'] ?? [];

if (!is_array($filas) || $filas === []) {
    $filas = [['producto_id' => 0, 'cantidad' => 1]];
}

$filas = array_values($filas);

$productosPorId = [];
foreach ($productos as $producto) {
    $productosPorId[(int) $producto['id']] = $producto;
}

$clienteSeleccionado = (int) old_valor($old, 'cliente_id', 0);
$fechaValor = (string) old_valor($old, 'fecha', $hoy);
$fechaValor = $fechaValor !== '' ? $fechaValor : $hoy;
$metodoValor = (string) old_valor($old, 'metodo_pago', 'efectivo');
$estadoValor = (string) old_valor($old, 'estado', 'pagada');
$descuentoValor = (string) old_valor($old, 'descuento', '0');
$observacionesValor = (string) old_valor($old, 'observaciones', '');

$subtotalInicial = 0.0;
foreach ($filas as $fila) {
    $productoIdFila = (int) ($fila['producto_id'] ?? 0);
    $cantidadFila = max(1, (int) ($fila['cantidad'] ?? 1));

    if (isset($productosPorId[$productoIdFila])) {
        $subtotalInicial += (float) $productosPorId[$productoIdFila]['precio'] * $cantidadFila;
    }
}

$descuentoInicial = max(0.0, (float) $descuentoValor);
$totalInicial = max(0.0, $subtotalInicial - $descuentoInicial);
$ivaInicial = iva_incluido($totalInicial);
$caracteresObservaciones = function_exists('mb_strlen')
    ? mb_strlen($observacionesValor)
    : strlen($observacionesValor);
?>
<section class="encabezado-pagina encabezado-pagina--compacto revelar">
    <div class="encabezado-pagina__texto">
        <a class="enlace-volver" href="<?= url('ventas') ?>">
            <i data-lucide="arrow-left"></i>
            Volver al listado
        </a>
        <h1>Registrar venta</h1>
        <p class="subtitulo">Completa los datos de la operación y verifica el resumen antes de guardar.</p>
    </div>
    <span class="etiqueta-suave">
        <i data-lucide="file-plus-2"></i>
        Nueva operación
    </span>
</section>

<?php if ($errores !== []): ?>
    <div class="alerta alerta--error revelar" role="alert">
        <i data-lucide="alert-circle"></i>
        <div>
            <strong>Revisa la información de la venta</strong>
            <p><?= e($errores['general'] ?? 'Corrige los campos señalados para poder registrar la operación.') ?></p>
        </div>
    </div>
<?php endif; ?>

<form class="formulario-venta" method="post" action="<?= url('ventas') ?>" id="formulario-venta">
    <?= csrf_field() ?>

    <div class="rejilla-formulario">
        <div class="columna-principal">
            <section class="tarjeta seccion-formulario revelar" style="--retraso: .04s">
                <header class="seccion-formulario__cabecera">
                    <span class="paso" aria-hidden="true">01</span>
                    <div>
                        <h2>Datos de la venta</h2>
                        <p>Identifica al cliente y define las condiciones del registro.</p>
                    </div>
                </header>

                <div class="rejilla-campos">
                    <div class="campo campo--ancho<?= campo_error($errores, 'cliente_id') ?>">
                        <label for="cliente_id">Cliente <span class="requerido">*</span></label>
                        <div class="campo__control">
                            <select
                                id="cliente_id"
                                name="cliente_id"
                                required
                                <?= isset($errores['cliente_id']) ? 'aria-invalid="true" aria-describedby="error-cliente"' : '' ?>
                            >
                                <option value="">Selecciona un cliente</option>
                                <?php foreach ($clientes as $cliente): ?>
                                    <option
                                        value="<?= (int) $cliente['id'] ?>"
                                        <?= seleccionado($clienteSeleccionado, $cliente['id']) ?>
                                    ><?= e($cliente['nombre'] . ' · CI ' . $cliente['documento']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <i data-lucide="chevron-down" aria-hidden="true"></i>
                        </div>
                        <?php if (isset($errores['cliente_id'])): ?>
                            <p class="campo__mensaje" id="error-cliente"><?= e($errores['cliente_id']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="campo<?= campo_error($errores, 'fecha') ?>">
                        <label for="fecha">Fecha de la venta <span class="requerido">*</span></label>
                        <div class="campo__control">
                            <input
                                type="date"
                                id="fecha"
                                name="fecha"
                                value="<?= e($fechaValor) ?>"
                                max="<?= e($hoy) ?>"
                                required
                                <?= isset($errores['fecha']) ? 'aria-invalid="true" aria-describedby="error-fecha"' : '' ?>
                            >
                        </div>
                        <?php if (isset($errores['fecha'])): ?>
                            <p class="campo__mensaje" id="error-fecha"><?= e($errores['fecha']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="campo<?= campo_error($errores, 'metodo_pago') ?>">
                        <label for="metodo_pago">Método de pago <span class="requerido">*</span></label>
                        <div class="campo__control">
                            <select
                                id="metodo_pago"
                                name="metodo_pago"
                                required
                                <?= isset($errores['metodo_pago']) ? 'aria-invalid="true" aria-describedby="error-metodo"' : '' ?>
                            >
                                <option value="efectivo" <?= seleccionado($metodoValor, 'efectivo') ?>>Efectivo</option>
                                <option value="tarjeta" <?= seleccionado($metodoValor, 'tarjeta') ?>>Tarjeta</option>
                                <option value="transferencia" <?= seleccionado($metodoValor, 'transferencia') ?>>Transferencia</option>
                                <option value="qr" <?= seleccionado($metodoValor, 'qr') ?>>Pago QR</option>
                            </select>
                            <i data-lucide="chevron-down" aria-hidden="true"></i>
                        </div>
                        <?php if (isset($errores['metodo_pago'])): ?>
                            <p class="campo__mensaje" id="error-metodo"><?= e($errores['metodo_pago']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="campo<?= campo_error($errores, 'estado') ?>">
                        <label for="estado">Estado del pago <span class="requerido">*</span></label>
                        <div class="campo__control">
                            <select
                                id="estado"
                                name="estado"
                                required
                                <?= isset($errores['estado']) ? 'aria-invalid="true" aria-describedby="error-estado"' : '' ?>
                            >
                                <option value="pagada" <?= seleccionado($estadoValor, 'pagada') ?>>Pagada</option>
                                <option value="pendiente" <?= seleccionado($estadoValor, 'pendiente') ?>>Pendiente</option>
                            </select>
                            <i data-lucide="chevron-down" aria-hidden="true"></i>
                        </div>
                        <?php if (isset($errores['estado'])): ?>
                            <p class="campo__mensaje" id="error-estado"><?= e($errores['estado']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="tarjeta seccion-formulario revelar" style="--retraso: .08s">
                <header class="seccion-formulario__cabecera">
                    <span class="paso" aria-hidden="true">02</span>
                    <div>
                        <h2>Productos de la venta</h2>
                        <p>Selecciona los artículos, ajusta las cantidades y controla el stock.</p>
                    </div>
                </header>

                <?php if (isset($errores['items'])): ?>
                    <p class="campo__mensaje campo__mensaje--bloque" role="alert"><?= e($errores['items']) ?></p>
                <?php endif; ?>

                <div class="tabla-items">
                    <div class="tabla-items__cabecera" aria-hidden="true">
                        <span>Producto</span>
                        <span>Precio</span>
                        <span>Cantidad</span>
                        <span>Subtotal</span>
                        <span></span>
                    </div>

                    <div class="tabla-items__cuerpo" data-items>
                        <?php foreach ($filas as $indice => $fila): ?>
                            <?php
                            $productoIdFila = (int) ($fila['producto_id'] ?? 0);
                            $cantidadFila = max(1, (int) ($fila['cantidad'] ?? 1));
                            $productoFila = $productosPorId[$productoIdFila] ?? null;
                            $precioFila = $productoFila !== null ? (float) $productoFila['precio'] : 0.0;
                            $stockFila = $productoFila !== null ? (int) $productoFila['stock'] : 0;
                            $subtotalFila = $precioFila * $cantidadFila;
                            ?>
                            <div class="item" data-item>
                                <div class="item__producto">
                                    <label class="sr-only" for="item-<?= $indice ?>-producto">Producto de la línea <?= $indice + 1 ?></label>
                                    <select
                                        id="item-<?= $indice ?>-producto"
                                        name="items[<?= $indice ?>][producto_id]"
                                        data-producto
                                        aria-label="Producto de la línea <?= $indice + 1 ?>"
                                    >
                                        <option value="">Selecciona un producto</option>
                                        <?php foreach ($productos as $producto): ?>
                                            <?php $stockProducto = (int) $producto['stock']; ?>
                                            <option
                                                value="<?= (int) $producto['id'] ?>"
                                                data-precio="<?= e((string) $producto['precio']) ?>"
                                                data-stock="<?= $stockProducto ?>"
                                                <?= seleccionado($productoIdFila, $producto['id']) ?>
                                                <?= $stockProducto <= 0 ? 'disabled' : '' ?>
                                            ><?= e($producto['codigo'] . ' · ' . $producto['nombre']) ?><?= $stockProducto <= 0 ? ' (sin stock)' : '' ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="item__stock" data-stock-texto>
                                        <?= $productoFila !== null ? 'Stock disponible: ' . $stockFila : 'Stock disponible: —' ?>
                                    </small>
                                </div>

                                <div class="item__precio">
                                    <span class="etiqueta-movil">Precio</span>
                                    <strong data-precio-texto><?= dinero($precioFila) ?></strong>
                                </div>

                                <div class="item__cantidad">
                                    <label class="sr-only" for="item-<?= $indice ?>-cantidad">Cantidad de la línea <?= $indice + 1 ?></label>
                                    <input
                                        type="number"
                                        id="item-<?= $indice ?>-cantidad"
                                        name="items[<?= $indice ?>][cantidad]"
                                        value="<?= $cantidadFila ?>"
                                        min="1"
                                        step="1"
                                        inputmode="numeric"
                                        required
                                        data-cantidad
                                        aria-label="Cantidad de la línea <?= $indice + 1 ?>"
                                        <?= $productoFila !== null ? 'max="' . $stockFila . '"' : '' ?>
                                    >
                                </div>

                                <div class="item__subtotal">
                                    <span class="etiqueta-movil">Subtotal</span>
                                    <strong data-subtotal-texto><?= dinero($subtotalFila) ?></strong>
                                </div>

                                <button
                                    type="button"
                                    class="boton-icono boton-icono--peligro"
                                    data-eliminar-item
                                    aria-label="Eliminar producto de la línea <?= $indice + 1 ?>"
                                    title="Eliminar línea"
                                    <?= count($filas) === 1 ? 'hidden' : '' ?>
                                >
                                    <i data-lucide="trash-2"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="tabla-items__acciones">
                    <button type="button" class="boton boton--fantasma" data-agregar-item>
                        <i data-lucide="plus"></i>
                        Agregar producto
                    </button>
                    <p class="ayuda">Cada línea descuenta stock del inventario al guardar la venta.</p>
                </div>
            </section>

            <section class="tarjeta seccion-formulario revelar" style="--retraso: .12s">
                <header class="seccion-formulario__cabecera">
                    <span class="paso" aria-hidden="true">03</span>
                    <div>
                        <h2>Observaciones</h2>
                        <p>Agrega una nota opcional para dar contexto a la operación.</p>
                    </div>
                </header>

                <div class="campo<?= campo_error($errores, 'observaciones') ?>">
                    <label for="observaciones">Nota de la venta <span class="opcional">(opcional)</span></label>
                    <textarea
                        id="observaciones"
                        name="observaciones"
                        rows="3"
                        maxlength="255"
                        placeholder="Ejemplo: entrega en tienda, factura a nombre de la empresa o instalación incluida."
                        data-observaciones
                        <?= isset($errores['observaciones']) ? 'aria-invalid="true" aria-describedby="error-observaciones"' : '' ?>
                    ><?= e($observacionesValor) ?></textarea>
                    <div class="campo__pie">
                        <?php if (isset($errores['observaciones'])): ?>
                            <p class="campo__mensaje" id="error-observaciones"><?= e($errores['observaciones']) ?></p>
                        <?php else: ?>
                            <span class="ayuda">Máximo 255 caracteres.</span>
                        <?php endif; ?>
                        <span class="contador"><span data-contador-observaciones><?= $caracteresObservaciones ?></span>/255</span>
                    </div>
                </div>
            </section>
        </div>

        <aside class="columna-resumen">
            <section class="tarjeta resumen revelar" style="--retraso: .16s">
                <header class="resumen__cabecera">
                    <h2>Resumen de la venta</h2>
                    <span class="resumen__estado">Borrador</span>
                </header>

                <dl class="resumen__lista">
                    <div class="resumen__linea">
                        <dt>Subtotal</dt>
                        <dd data-subtotal-resumen><?= dinero($subtotalInicial) ?></dd>
                    </div>

                    <div class="resumen__linea resumen__linea--descuento<?= campo_error($errores, 'descuento') ?>">
                        <dt><label for="descuento">Descuento</label></dt>
                        <dd>
                            <span class="entrada-monto">
                                <span>Bs</span>
                                <input
                                    type="number"
                                    id="descuento"
                                    name="descuento"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    value="<?= e($descuentoValor) ?>"
                                    data-descuento
                                    <?= isset($errores['descuento']) ? 'aria-invalid="true" aria-describedby="error-descuento"' : '' ?>
                                >
                            </span>
                        </dd>
                    </div>

                    <div class="resumen__linea resumen__linea--iva">
                        <dt>IVA incluido (13 %)</dt>
                        <dd data-iva><?= dinero($ivaInicial) ?></dd>
                    </div>

                    <div class="resumen__linea resumen__linea--total">
                        <dt>Total a registrar</dt>
                        <dd data-total><?= dinero($totalInicial) ?></dd>
                    </div>
                </dl>

                <?php if (isset($errores['descuento'])): ?>
                    <p class="campo__mensaje" id="error-descuento"><?= e($errores['descuento']) ?></p>
                <?php endif; ?>
                <p class="campo__mensaje" data-error-descuento hidden>El descuento no puede superar el subtotal.</p>

                <p class="resumen__nota">
                    <i data-lucide="info"></i>
                    Los precios incluyen IVA. El stock se actualiza al confirmar la venta.
                </p>

                <button class="boton boton--primario boton--bloque" type="submit" data-boton-guardar>
                    <i data-lucide="check"></i>
                    Registrar venta
                </button>
                <a class="boton boton--fantasma boton--bloque" href="<?= url('ventas') ?>">Cancelar</a>
            </section>
        </aside>
    </div>
</form>
