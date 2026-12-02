<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Cliente extends Model
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function todos(): array
    {
        $sql = 'SELECT id, documento, nombre, telefono, correo
                FROM clientes
                ORDER BY nombre ASC';

        return $this->db->query($sql)->fetchAll();
    }

    public function existe(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM clientes WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);

        return (bool) $stmt->fetchColumn();
    }
}
