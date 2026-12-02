-- ============================================================================
-- Lumen Ventas · Módulo de registro de ventas
-- Distribuidora Lumen S.R.L.
-- Motor: MySQL 8 / MariaDB (XAMPP)
-- Base de datos: ventas_db
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS ventas_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ventas_db;

DROP TABLE IF EXISTS venta_detalles;
DROP TABLE IF EXISTS ventas;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS clientes;

-- ----------------------------------------------------------------------------
-- Clientes
-- ----------------------------------------------------------------------------
CREATE TABLE clientes (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    documento   VARCHAR(20) NOT NULL,
    nombre      VARCHAR(120) NOT NULL,
    telefono    VARCHAR(20) NULL,
    correo      VARCHAR(120) NULL,
    creado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_clientes_documento (documento),
    KEY idx_clientes_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Productos
-- ----------------------------------------------------------------------------
CREATE TABLE productos (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo      VARCHAR(20) NOT NULL,
    nombre      VARCHAR(120) NOT NULL,
    precio      DECIMAL(10, 2) NOT NULL,
    stock       INT NOT NULL DEFAULT 0,
    activo      TINYINT(1) NOT NULL DEFAULT 1,
    creado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_productos_codigo (codigo),
    KEY idx_productos_activo (activo),
    CONSTRAINT chk_productos_precio CHECK (precio >= 0),
    CONSTRAINT chk_productos_stock CHECK (stock >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Ventas (cabecera)
-- ----------------------------------------------------------------------------
CREATE TABLE ventas (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_id      INT UNSIGNED NOT NULL,
    fecha           DATE NOT NULL,
    metodo_pago     ENUM('efectivo', 'tarjeta', 'transferencia', 'qr') NOT NULL,
    estado          ENUM('pagada', 'pendiente', 'anulada') NOT NULL DEFAULT 'pagada',
    subtotal        DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    descuento       DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    total           DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    observaciones   VARCHAR(255) NULL,
    anulada_en      DATETIME NULL,
    creado_en       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ventas_cliente (cliente_id),
    KEY idx_ventas_fecha (fecha),
    KEY idx_ventas_estado (estado),
    CONSTRAINT fk_ventas_cliente
        FOREIGN KEY (cliente_id) REFERENCES clientes (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_ventas_montos CHECK (subtotal >= 0 AND descuento >= 0 AND total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Detalle de ventas
-- ----------------------------------------------------------------------------
CREATE TABLE venta_detalles (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    venta_id          INT UNSIGNED NOT NULL,
    producto_id       INT UNSIGNED NOT NULL,
    cantidad          INT UNSIGNED NOT NULL,
    precio_unitario   DECIMAL(10, 2) NOT NULL,
    subtotal          DECIMAL(12, 2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_detalles_venta (venta_id),
    KEY idx_detalles_producto (producto_id),
    CONSTRAINT fk_detalles_venta
        FOREIGN KEY (venta_id) REFERENCES ventas (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detalles_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_detalles_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_detalles_montos CHECK (precio_unitario >= 0 AND subtotal >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Datos de demostración
-- ============================================================================

INSERT INTO clientes (id, documento, nombre, telefono, correo) VALUES
(1, '7123456', 'María Fernanda Rojas', '71234567', 'maria.rojas@example.com'),
(2, '8234567', 'Carlos Andrés Méndez', '72345678', 'carlos.mendez@example.com'),
(3, '9345678', 'Lucía Gutiérrez', '73456789', 'lucia.gutierrez@example.com'),
(4, '6456789', 'Jorge Luis Aramayo', '74567890', 'jorge.aramayo@example.com'),
(5, '7567890', 'Andrea Salazar', '75678901', 'andrea.salazar@example.com'),
(6, '8678901', 'Ricardo Villarroel', '76789012', 'ricardo.villarroel@example.com'),
(7, '9789012', 'Paola Céspedes', '77890123', 'paola.cespedes@example.com'),
(8, '6890123', 'Diego Fernández', '78901234', 'diego.fernandez@example.com'),
(9, '7901234', 'Valeria Ortiz', '79012345', 'valeria.ortiz@example.com'),
(10, '8012345', 'Sergio Molina', '70123456', 'sergio.molina@example.com'),
(11, '9123456', 'Camila Suárez', '71239876', 'camila.suarez@example.com'),
(12, '6234567', 'Fernando Aguirre', '72348765', 'fernando.aguirre@example.com'),
(13, '7345678', 'Daniela Vargas', '73457654', 'daniela.vargas@example.com'),
(14, '8456789', 'Marcelo Ríos', '74566543', 'marcelo.rios@example.com'),
(15, '9567890', 'Gabriela Paredes', '75675432', 'gabriela.paredes@example.com');

INSERT INTO productos (id, codigo, nombre, precio, stock, activo) VALUES
(1, 'P-001', 'Teclado mecánico RGB', 285.00, 24, 1),
(2, 'P-002', 'Mouse inalámbrico ergonómico', 145.00, 40, 1),
(3, 'P-003', 'Monitor LED 24 pulgadas Full HD', 1250.00, 12, 1),
(4, 'P-004', 'Impresora multifuncional', 1890.00, 6, 1),
(5, 'P-005', 'Resma de papel bond A4', 38.50, 120, 1),
(6, 'P-006', 'Tóner para impresora', 480.00, 15, 1),
(7, 'P-007', 'Disco SSD 480 GB', 420.00, 18, 1),
(8, 'P-008', 'Memoria USB 64 GB', 65.00, 50, 1),
(9, 'P-009', 'Audífonos con cancelación de ruido', 560.00, 14, 1),
(10, 'P-010', 'Cámara web Full HD', 310.00, 20, 1),
(11, 'P-011', 'Silla ergonómica de oficina', 980.00, 8, 1),
(12, 'P-012', 'Regulador de voltaje de 8 tomas', 175.00, 22, 1);

INSERT INTO ventas
    (id, cliente_id, fecha, metodo_pago, estado, subtotal, descuento, total, observaciones, anulada_en, creado_en)
VALUES
(1, 1, '2026-11-16', 'efectivo', 'pagada', 0, 0, 0, 'Entrega en tienda.', NULL, '2026-11-16 10:15:00'),
(2, 3, '2026-11-17', 'tarjeta', 'pagada', 0, 20.00, 0, NULL, NULL, '2026-11-17 11:40:00'),
(3, 2, '2026-11-18', 'transferencia', 'pagada', 0, 0, 0, 'Factura a nombre de la empresa.', NULL, '2026-11-18 09:25:00'),
(4, 5, '2026-11-20', 'qr', 'pagada', 0, 0, 0, NULL, NULL, '2026-11-20 15:10:00'),
(5, 4, '2026-11-21', 'efectivo', 'pagada', 0, 30.00, 0, 'Cliente frecuente.', NULL, '2026-11-21 12:05:00'),
(6, 7, '2026-11-23', 'tarjeta', 'pendiente', 0, 0, 0, 'Pago diferido a 15 días.', NULL, '2026-11-23 16:30:00'),
(7, 6, '2026-11-24', 'efectivo', 'pagada', 0, 0, 0, NULL, NULL, '2026-11-24 10:50:00'),
(8, 9, '2026-11-25', 'transferencia', 'pagada', 0, 50.00, 0, 'Descuento por volumen.', NULL, '2026-11-25 14:20:00'),
(9, 8, '2026-11-26', 'qr', 'pagada', 0, 0, 0, NULL, NULL, '2026-11-26 17:05:00'),
(10, 10, '2026-11-27', 'tarjeta', 'pagada', 0, 0, 0, NULL, NULL, '2026-11-27 11:15:00'),
(11, 12, '2026-11-28', 'efectivo', 'anulada', 0, 0, 0, 'Anulada por error en el pedido.', '2026-11-28 16:40:00', '2026-11-28 16:10:00'),
(12, 11, '2026-11-29', 'transferencia', 'pendiente', 0, 0, 0, 'Esperando confirmación bancaria.', NULL, '2026-11-29 09:45:00'),
(13, 13, '2026-11-30', 'efectivo', 'pagada', 0, 15.00, 0, NULL, NULL, '2026-11-30 13:30:00'),
(14, 15, '2026-12-01', 'tarjeta', 'pagada', 0, 0, 0, 'Incluye instalación.', NULL, '2026-12-01 10:20:00'),
(15, 14, '2026-12-01', 'qr', 'pagada', 0, 25.00, 0, NULL, NULL, '2026-12-01 15:55:00'),
(16, 1, '2026-12-02', 'transferencia', 'pagada', 0, 0, 0, 'Reposición de equipos.', NULL, '2026-12-02 09:10:00');

INSERT INTO venta_detalles (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES
(1, 1, 1, 285.00, 285.00),
(1, 2, 2, 145.00, 290.00),
(2, 3, 1, 1250.00, 1250.00),
(2, 8, 2, 65.00, 130.00),
(3, 4, 1, 1890.00, 1890.00),
(3, 5, 3, 38.50, 115.50),
(3, 6, 1, 480.00, 480.00),
(4, 7, 1, 420.00, 420.00),
(4, 9, 1, 560.00, 560.00),
(5, 2, 1, 145.00, 145.00),
(5, 10, 1, 310.00, 310.00),
(5, 12, 1, 175.00, 175.00),
(6, 11, 1, 980.00, 980.00),
(6, 5, 2, 38.50, 77.00),
(7, 1, 1, 285.00, 285.00),
(7, 8, 1, 65.00, 65.00),
(7, 2, 1, 145.00, 145.00),
(8, 3, 2, 1250.00, 2500.00),
(8, 7, 1, 420.00, 420.00),
(9, 6, 1, 480.00, 480.00),
(9, 5, 1, 38.50, 38.50),
(10, 4, 1, 1890.00, 1890.00),
(10, 7, 1, 420.00, 420.00),
(10, 8, 2, 65.00, 130.00),
(11, 9, 2, 560.00, 1120.00),
(11, 10, 1, 310.00, 310.00),
(12, 11, 2, 980.00, 1960.00),
(12, 12, 1, 175.00, 175.00),
(13, 1, 1, 285.00, 285.00),
(13, 2, 1, 145.00, 145.00),
(13, 8, 1, 65.00, 65.00),
(14, 4, 1, 1890.00, 1890.00),
(14, 6, 1, 480.00, 480.00),
(14, 5, 2, 38.50, 77.00),
(15, 7, 1, 420.00, 420.00),
(15, 8, 1, 65.00, 65.00),
(15, 2, 1, 145.00, 145.00),
(16, 3, 1, 1250.00, 1250.00),
(16, 10, 1, 310.00, 310.00),
(16, 1, 1, 285.00, 285.00);

-- Sincroniza los totales de la cabecera con las líneas del detalle.
UPDATE ventas v
INNER JOIN (
    SELECT venta_id, SUM(subtotal) AS subtotal
    FROM venta_detalles
    GROUP BY venta_id
) d ON d.venta_id = v.id
SET v.subtotal = d.subtotal,
    v.total = d.subtotal - v.descuento;

-- Ajusta el stock inicial según las unidades vendidas en las ventas vigentes.
UPDATE productos p
LEFT JOIN (
    SELECT d.producto_id, SUM(d.cantidad) AS unidades
    FROM venta_detalles d
    INNER JOIN ventas v ON v.id = d.venta_id
    WHERE v.estado <> 'anulada'
    GROUP BY d.producto_id
) vendidos ON vendidos.producto_id = p.id
SET p.stock = GREATEST(p.stock - COALESCE(vendidos.unidades, 0), 0);

SET FOREIGN_KEY_CHECKS = 1;
