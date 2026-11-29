<?php

declare(strict_types=1);

namespace GeoMaster\Repository;

use GeoMaster\Entity\Currency;
use GeoMaster\GeoMasterConnection;
use PDO;
use PDOStatement;
use RuntimeException;

/**
 * Repositorio para operaciones de consulta de monedas en la base de datos.
 *
 * Esta clase proporciona métodos para recuperar entidades Currency desde
 * la base de datos, actuando como una capa de abstracción entre la
 * lógica de negocio y el almacenamiento de datos.
 *
 * Implementa el patrón Repository para centralizar todas las consultas
 * relacionadas con la entidad Currency, utilizando estándares ISO 4217
 * para la identificación de monedas.
 *
 * @package GeoMaster\Repository
 * @author GeoMaster Team
 * @version 1.0.0
 */
class CurrencyRepository
{
    /**
     * Conexión PDO a la base de datos.
     */
    private PDO $conn;

    /**
     * Constructor del repositorio.
     *
     * Inicializa la conexión a la base de datos utilizando el
     * singleton GeoMasterConnection.
     */
    public function __construct()
    {
        $this->conn = GeoMasterConnection::getConnection();
    }

    /**
     * Busca una moneda por su código ISO 4217.
     *
     * @param string $id Código ISO 4217 de la moneda.
     *
     * @return Currency|null Moneda encontrada o null si no existe.
     */
    public function findById(string $id): ?Currency
    {
        $sql = "
            SELECT *
            FROM monedas
            WHERE id = :id
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_STR);
        $stmt->execute();

        $row = $this->fetchAssoc($stmt);

        if ($row === null) {
            return null;
        }

        return $this->map($row);
    }

    /**
     * Obtiene todas las monedas disponibles.
     *
     * @param int $limit Número máximo de registros a retornar.
     * @param int $offset Número de registros a saltar.
     *
     * @return list<Currency> Lista de monedas encontradas.
     */
    public function findAll(
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = "
            SELECT *
            FROM monedas
            ORDER BY nombre ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $this->fetchAllAssoc($stmt);

        $result = [];

        foreach ($rows as $row) {
            $result[] = $this->map($row);
        }

        return $result;
    }

    /**
     * Obtiene una única fila asociativa desde PDO.
     *
     * @param PDOStatement $stmt Sentencia PDO ejecutada.
     *
     * @return array<string, mixed>|null
     *
     * @throws RuntimeException Si PDO devuelve una estructura inesperada.
     */
    private function fetchAssoc(PDOStatement $stmt): ?array
    {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        if (!is_array($row)) {
            throw new RuntimeException(
                'Unexpected PDO row type.'
            );
        }

        $result = [];

        foreach ($row as $key => $value) {
            if (!is_string($key)) {
                throw new RuntimeException(
                    'Unexpected non-string PDO column name.'
                );
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * Obtiene todas las filas asociativas desde PDO.
     *
     * @param PDOStatement $stmt Sentencia PDO ejecutada.
     *
     * @return list<array<string, mixed>>
     *
     * @throws RuntimeException Si PDO devuelve una estructura inesperada.
     */
    private function fetchAllAssoc(PDOStatement $stmt): array
    {
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new RuntimeException(
                    'Unexpected PDO row type.'
                );
            }

            $assocRow = [];

            foreach ($row as $key => $value) {
                if (!is_string($key)) {
                    throw new RuntimeException(
                        'Unexpected non-string PDO column name.'
                    );
                }

                $assocRow[$key] = $value;
            }

            $result[] = $assocRow;
        }

        return $result;
    }

    /**
     * Obtiene un string obligatorio de una fila.
     *
     * @param array<string, mixed> $row Fila de base de datos.
     * @param string $key Nombre de la columna.
     *
     * @return string
     *
     * @throws RuntimeException Si la columna no existe o no es string.
     */
    private function requireString(
        array $row,
        string $key
    ): string {
        if (!array_key_exists($key, $row)) {
            throw new RuntimeException(
                "Missing required database column '{$key}'."
            );
        }

        $value = $row[$key];

        if (!is_string($value)) {
            throw new RuntimeException(
                "Database column '{$key}' must be a string."
            );
        }

        return $value;
    }

    /**
     * Obtiene un string nullable de una fila.
     *
     * @param array<string, mixed> $row Fila de base de datos.
     * @param string $key Nombre de la columna.
     *
     * @return string|null
     *
     * @throws RuntimeException Si el valor no es string ni null.
     */
    private function nullableString(
        array $row,
        string $key
    ): ?string {
        if (!array_key_exists($key, $row) || $row[$key] === null) {
            return null;
        }

        $value = $row[$key];

        if (!is_string($value)) {
            throw new RuntimeException(
                "Database column '{$key}' must be a string or null."
            );
        }

        return $value;
    }

    /**
     * Obtiene un entero obligatorio de una fila.
     *
     * PDO puede devolver columnas enteras como strings numéricos.
     *
     * @param array<string, mixed> $row Fila de base de datos.
     * @param string $key Nombre de la columna.
     *
     * @return int
     *
     * @throws RuntimeException Si el valor no puede interpretarse como entero.
     */
    private function requireInt(
        array $row,
        string $key
    ): int {
        if (!array_key_exists($key, $row)) {
            throw new RuntimeException(
                "Missing required database column '{$key}'."
            );
        }

        $value = $row[$key];

        if (is_int($value)) {
            return $value;
        }

        if (
            is_string($value)
            && preg_match('/^-?\d+$/D', $value) === 1
        ) {
            return (int) $value;
        }

        throw new RuntimeException(
            "Database column '{$key}' must be an integer."
        );
    }

    /**
     * Obtiene un booleano obligatorio de una fila.
     *
     * Acepta bool nativo y los valores 0/1 devueltos habitualmente
     * por PDO para columnas booleanas.
     *
     * @param array<string, mixed> $row Fila de base de datos.
     * @param string $key Nombre de la columna.
     *
     * @return bool
     *
     * @throws RuntimeException Si el valor no puede interpretarse como booleano.
     */
    private function requireBool(
        array $row,
        string $key
    ): bool {
        if (!array_key_exists($key, $row)) {
            throw new RuntimeException(
                "Missing required database column '{$key}'."
            );
        }

        $value = $row[$key];

        if (is_bool($value)) {
            return $value;
        }

        if ($value === 1 || $value === '1') {
            return true;
        }

        if ($value === 0 || $value === '0') {
            return false;
        }

        throw new RuntimeException(
            "Database column '{$key}' must contain a boolean value."
        );
    }

    /**
     * Mapea una fila de base de datos a una entidad Currency.
     *
     * @param array<string, mixed> $row Datos de la moneda.
     *
     * @return Currency Entidad Currency poblada.
     */
    private function map(array $row): Currency
    {
        $currency = new Currency();

        $currency->id = $this->requireString(
            $row,
            'id'
        );

        $currency->numeric_code = $this->nullableString(
            $row,
            'numeric_code'
        );

        $currency->nombre = $this->requireString(
            $row,
            'nombre'
        );

        $currency->simbolo = $this->nullableString(
            $row,
            'simbolo'
        );

        $currency->decimales = $this->requireInt(
            $row,
            'decimales'
        );

        $currency->retirado = $this->requireBool(
            $row,
            'retirado'
        );

        return $currency;
    }
}