<?php

declare(strict_types=1);

namespace GeoMaster;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Gestor de conexión singleton para la base de datos GeoMaster.
 *
 * Esta clase implementa el patrón Singleton para mantener una única
 * instancia de conexión PDO a la base de datos MySQL de GeoMaster.
 * Proporciona un punto de acceso global a la conexión de base de datos.
 *
 * @package GeoMaster
 * @author dc
 * @date 02.04.2026
 * @version 1.0.0
 */
class GeoMasterConnection
{
    private static ?PDO $connection = null;

    private function __construct()
    {
    }

    /**
     * Obtiene una variable de entorno como string.
     *
     * @param string $key     Nombre de la variable.
     * @param string $default Valor por defecto.
     *
     * @return string
     *
     * @throws RuntimeException Si la variable existe pero no es string.
     */
    private static function envString(string $key, string $default = ''): string
    {
        $value = $_ENV[$key] ?? $default;

        if (!is_string($value)) {
            throw new RuntimeException(
                "Environment variable '{$key}' must be a string."
            );
        }

        return $value;
    }

    /**
     * Obtiene una variable de entorno opcional como string.
     *
     * @param string $key Nombre de la variable.
     *
     * @return string|null
     *
     * @throws RuntimeException Si la variable existe pero no es string.
     */
    private static function envStringOrNull(string $key): ?string
    {
        if (!isset($_ENV[$key])) {
            return null;
        }

        $value = $_ENV[$key];

        if (!is_string($value)) {
            throw new RuntimeException(
                "Environment variable '{$key}' must be a string."
            );
        }

        return $value;
    }

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {

            $host     = self::envString('GEOMASTER_DB_HOST', '127.0.0.1');
            $dbname   = self::envString('GEOMASTER_DB_NAME');
            $user     = self::envString('GEOMASTER_DB_USER');
            $password = self::envString('GEOMASTER_DB_PASS');
            $port     = self::envString('GEOMASTER_DB_PORT', '3306');
            $charset  = self::envString('GEOMASTER_DB_PDO_CHARSET', 'utf8mb4');
            $driver   = self::envString('GEOMASTER_DB_PDO_DSN_PREFIX', 'mysql');

            $dsn = "{$driver}:host={$host};port={$port};dbname={$dbname};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            // Opcionales desde .env
            $persistent = self::envStringOrNull('GEOMASTER_DB_PERSISTENT');

            if ($persistent !== null) {
                $options[PDO::ATTR_PERSISTENT] = filter_var(
                    $persistent,
                    FILTER_VALIDATE_BOOLEAN
                );
            }

            $timeout = self::envStringOrNull('GEOMASTER_DB_TIMEOUT');

            if ($timeout !== null) {
                $options[PDO::ATTR_TIMEOUT] = (int) $timeout;
            }

            try {
                self::$connection = new PDO(
                    $dsn,
                    $user,
                    $password,
                    $options
                );

                // Timezone (si está definida)
                $timezone = self::envStringOrNull('GEOMASTER_DB_TIMEZONE');

                if ($timezone !== null && $timezone !== '') {
                    self::$connection->exec(
                        "SET time_zone = " . self::$connection->quote($timezone)
                    );
                }

            } catch (PDOException $e) {
                throw new RuntimeException(
                    'Error conectando con GeoMaster DB: ' . $e->getMessage(),
                    (int) $e->getCode(),
                    $e
                );
            }
        }

        return self::$connection;
    }
}