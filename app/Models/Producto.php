<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Producto extends Model
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function activos(): array
    {
        $sql = 'SELECT id, codigo, nombre, precio, stock
                FROM productos
                WHERE activo = 1
                ORDER BY nombre ASC';

        return $this->db->query($sql)->fetchAll();
    }
}
