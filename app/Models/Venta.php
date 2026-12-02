<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use Throwable;

final class Venta extends Model
{
    /**
     * Devuelve una página de ventas y el total de coincidencias.
     *
     * @return array{datos: array<int, array<string, mixed>>, total: int}
     */
    public function paginar(string $busqueda, string $estado, int $pagina, int $porPagina): array
    {
        $condiciones = [];
        $parametros = [];

        if ($busqueda !== '') {
            $condiciones[] = '(c.nombre LIKE :busqueda_nombre
                               OR c.documento LIKE :busqueda_documento
                               OR v.id = :busqueda_id)';

            $texto = '%' . $busqueda . '%';
            $soloDigitos = preg_replace('/\D+/', '', $busqueda);
            $parametros[':busqueda_nombre'] = $texto;
            $parametros[':busqueda_documento'] = $texto;
            $parametros[':busqueda_id'] = $soloDigitos !== '' ? (int) $soloDigitos : 0;
        }

        if ($estado !== '') {
            $condiciones[] = 'v.estado = :estado';
            $parametros[':estado'] = $estado;
        }

        $where = $condiciones === [] ? '' : ' WHERE ' . implode(' AND ', $condiciones);

        $sqlConteo = 'SELECT COUNT(*)
                      FROM ventas v
                      INNER JOIN clientes c ON c.id = v.cliente_id' . $where;

        $stmt = $this->db->prepare($sqlConteo);
        $this->vincularParametros($stmt, $parametros);
        $stmt->execute();
        $total = (int) $stmt->fetchColumn();

        $desplazamiento = max(0, ($pagina - 1) * $porPagina);

        $sql = 'SELECT v.id, v.fecha, v.metodo_pago, v.estado, v.subtotal, v.descuento, v.total,
                       v.creado_en, c.nombre AS cliente_nombre, c.documento AS cliente_documento
                FROM ventas v
                INNER JOIN clientes c ON c.id = v.cliente_id' . $where . '
                ORDER BY v.fecha DESC, v.id DESC
                LIMIT :limite OFFSET :desplazamiento';

        $stmt = $this->db->prepare($sql);
        $this->vincularParametros($stmt, $parametros);
        $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
        $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'datos' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    /**
     * @return array{cantidad: int, ingresos: float, promedio: float, pendientes: int}
     */
    public function estadisticas(): array
    {
        $sql = "SELECT COUNT(*) AS cantidad,
                       COALESCE(SUM(CASE WHEN estado = 'pagada' THEN total ELSE 0 END), 0) AS ingresos,
                       COALESCE(AVG(CASE WHEN estado <> 'anulada' THEN total END), 0) AS promedio,
                       COALESCE(SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END), 0) AS pendientes
                FROM ventas";

        $fila = $this->db->query($sql)->fetch();

        return [
            'cantidad' => (int) ($fila['cantidad'] ?? 0),
            'ingresos' => (float) ($fila['ingresos'] ?? 0),
            'promedio' => (float) ($fila['promedio'] ?? 0),
            'pendientes' => (int) ($fila['pendientes'] ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscar(int $id): ?array
    {
        $sql = 'SELECT v.*,
                       c.nombre AS cliente_nombre,
                       c.documento AS cliente_documento,
                       c.telefono AS cliente_telefono,
                       c.correo AS cliente_correo
                FROM ventas v
                INNER JOIN clientes c ON c.id = v.cliente_id
                WHERE v.id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $venta = $stmt->fetch();

        return $venta !== false ? $venta : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function detalles(int $id): array
    {
        $sql = 'SELECT d.id, d.cantidad, d.precio_unitario, d.subtotal,
                       p.codigo AS producto_codigo, p.nombre AS producto_nombre
                FROM venta_detalles d
                INNER JOIN productos p ON p.id = d.producto_id
                WHERE d.venta_id = :id
                ORDER BY d.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetchAll();
    }

    /**
     * Registra una venta y sus líneas dentro de una transacción.
     *
     * @param array<string, mixed> $datos
     * @param array<int, int> $items producto_id => cantidad
     */
    public function crear(array $datos, array $items): int
    {
        if ($items === []) {
            throw new DomainException('Debes agregar al menos un producto a la venta.');
        }

        ksort($items);
        $ids = array_keys($items);

        try {
            $this->db->beginTransaction();

            $marcadores = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare(
                'SELECT id, nombre, precio, stock
                 FROM productos
                 WHERE activo = 1 AND id IN (' . $marcadores . ')
                 ORDER BY id
                 FOR UPDATE'
            );
            $stmt->execute($ids);

            $productos = [];
            foreach ($stmt->fetchAll() as $producto) {
                $productos[(int) $producto['id']] = $producto;
            }

            $subtotal = 0.0;
            $detalles = [];

            foreach ($items as $productoId => $cantidad) {
                if (!isset($productos[$productoId])) {
                    throw new DomainException('Uno de los productos ya no está disponible. Actualiza el formulario.');
                }

                $producto = $productos[$productoId];
                $stock = (int) $producto['stock'];

                if ($cantidad > $stock) {
                    throw new DomainException(
                        'Stock insuficiente para "' . $producto['nombre'] . '". Disponible: ' . $stock . '.'
                    );
                }

                $precio = (float) $producto['precio'];
                $linea = round($cantidad * $precio, 2);
                $subtotal += $linea;

                $detalles[] = [
                    'producto_id' => $productoId,
                    'cantidad' => $cantidad,
                    'precio' => $precio,
                    'subtotal' => $linea,
                ];
            }

            $descuento = round(max(0.0, (float) $datos['descuento']), 2);

            if ($descuento > $subtotal) {
                throw new DomainException('El descuento no puede superar el subtotal de la venta.');
            }

            $total = round($subtotal - $descuento, 2);
            $observaciones = trim((string) ($datos['observaciones'] ?? ''));

            $stmt = $this->db->prepare(
                'INSERT INTO ventas
                    (cliente_id, fecha, metodo_pago, estado, subtotal, descuento, total, observaciones)
                 VALUES
                    (:cliente_id, :fecha, :metodo_pago, :estado, :subtotal, :descuento, :total, :observaciones)'
            );
            $stmt->execute([
                ':cliente_id' => (int) $datos['cliente_id'],
                ':fecha' => $datos['fecha'],
                ':metodo_pago' => $datos['metodo_pago'],
                ':estado' => $datos['estado'],
                ':subtotal' => round($subtotal, 2),
                ':descuento' => $descuento,
                ':total' => $total,
                ':observaciones' => $observaciones !== '' ? $observaciones : null,
            ]);

            $ventaId = (int) $this->db->lastInsertId();

            $stmtDetalle = $this->db->prepare(
                'INSERT INTO venta_detalles (venta_id, producto_id, cantidad, precio_unitario, subtotal)
                 VALUES (:venta_id, :producto_id, :cantidad, :precio_unitario, :subtotal)'
            );
            $stmtStock = $this->db->prepare(
                'UPDATE productos SET stock = stock - :cantidad WHERE id = :producto_id'
            );

            foreach ($detalles as $detalle) {
                $stmtDetalle->execute([
                    ':venta_id' => $ventaId,
                    ':producto_id' => $detalle['producto_id'],
                    ':cantidad' => $detalle['cantidad'],
                    ':precio_unitario' => $detalle['precio'],
                    ':subtotal' => $detalle['subtotal'],
                ]);

                $stmtStock->execute([
                    ':cantidad' => $detalle['cantidad'],
                    ':producto_id' => $detalle['producto_id'],
                ]);
            }

            $this->db->commit();

            return $ventaId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Anula una venta y devuelve las unidades al inventario.
     */
    public function anular(int $id): bool
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare('SELECT id, estado FROM ventas WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            $venta = $stmt->fetch();

            if ($venta === false) {
                throw new DomainException('La venta solicitada no existe.');
            }

            if ($venta['estado'] === 'anulada') {
                $this->db->rollBack();

                return false;
            }

            $stmt = $this->db->prepare(
                'SELECT producto_id, cantidad FROM venta_detalles WHERE venta_id = :id'
            );
            $stmt->execute([':id' => $id]);
            $detalles = $stmt->fetchAll();

            $stmtStock = $this->db->prepare(
                'UPDATE productos SET stock = stock + :cantidad WHERE id = :producto_id'
            );

            foreach ($detalles as $detalle) {
                $stmtStock->execute([
                    ':cantidad' => (int) $detalle['cantidad'],
                    ':producto_id' => (int) $detalle['producto_id'],
                ]);
            }

            $stmt = $this->db->prepare(
                "UPDATE ventas SET estado = 'anulada', anulada_en = NOW() WHERE id = :id"
            );
            $stmt->execute([':id' => $id]);

            $this->db->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $parametros
     */
    private function vincularParametros(\PDOStatement $stmt, array $parametros): void
    {
        foreach ($parametros as $clave => $valor) {
            $tipo = is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($clave, $valor, $tipo);
        }
    }
}
