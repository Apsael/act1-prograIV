<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $conexion = null;

    private function __construct()
    {
    }

    public static function conexion(): PDO
    {
        if (self::$conexion instanceof PDO) {
            return self::$conexion;
        }

        $config = require APP_PATH . '/config/config.php';
        $db = $config['db'];

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $db['host'],
            $db['puerto'],
            $db['nombre'],
            $db['charset']
        );

        try {
            self::$conexion = new PDO($dsn, $db['usuario'], $db['clave'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(
                'No se pudo conectar con la base de datos. Verifica que MySQL esté activo, '
                . 'que hayas importado sql/script.sql y que las credenciales de app/config/config.php sean correctas.',
                0,
                $e
            );
        }

        return self::$conexion;
    }
}
