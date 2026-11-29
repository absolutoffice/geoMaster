<?php

declare(strict_types=1);

namespace GeoMaster\Repository;

use GeoMaster\Entity\Country;
use GeoMaster\GeoMasterConnection;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * Repositorio para operaciones de consulta de países en la base de datos.
 *
 * Esta clase proporciona métodos para recuperar entidades Country desde
 * la base de datos, actuando como una capa de abstracción entre la
 * lógica de negocio y el almacenamiento de datos.
 *
 * Implementa el patrón Repository para centralizar todas las consultas
 * relacionadas con la entidad Country.
 *
 * @package GeoMaster\Repository
 * @author dc
 * @date 02.04.2026
 * @version 1.0.0
 */
class CountryRepository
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
     * Retrieves all countries with pagination.
     *
     * This method fetches a paginated list of all available countries
     * from the database, ordered alphabetically by their name.
     *
     * @param int $limit Maximum number of records to retrieve.
     * @param int $offset Number of records to skip for pagination.
     *
     * @return list<Country> Countries ordered by name ascending.
     *
     * @throws PDOException If an error occurs during SQL query execution.
     *
     * @see self::map()
     */
    public function findAll(
        int $limit = 300,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = "
            SELECT *
            FROM country
            ORDER BY PaisNombre ASC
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
     * Busca un país por su código alfa-2.
     *
     * @param string $PaisCod2Alfa Código ISO 3166-1 alfa-2 del país.
     *
     * @return Country|null País encontrado o null si no existe.
     *
     * @throws PDOException Si ocurre un error durante la consulta.
     */
    public function findById(string $PaisCod2Alfa): ?Country
    {
        $sql = "
            SELECT *
            FROM country
            WHERE PaisCod2Alfa = :id
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $PaisCod2Alfa, PDO::PARAM_STR);
        $stmt->execute();

        $row = $this->fetchAssoc($stmt);

        if ($row === null) {
            return null;
        }

        return $this->map($row);
    }

    /**
     * Busca países que pertenecen a un continente específico.
     *
     * @param string $idContinente Identificador del continente.
     * @param int $limit Número máximo de registros a retornar.
     * @param int $offset Número de registros a saltar.
     *
     * @return list<Country> Países encontrados.
     *
     * @throws PDOException Si ocurre un error durante la consulta.
     */
    public function findByContinent(
        string $idContinente,
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = "
            SELECT *
            FROM country
            WHERE idContinente = :idContinente
            ORDER BY PaisNombre ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(
            ':idContinente',
            $idContinente,
            PDO::PARAM_STR
        );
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
     * Obtiene un valor booleano obligatorio de una fila.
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
     * Mapea un array de datos de base de datos a un objeto Country.
     *
     * @param array<string, mixed> $row Datos del país.
     *
     * @return Country Entidad Country poblada.
     */
    private function map(array $row): Country
    {
        $country = new Country();

        $country->PaisCod2Alfa = $this->requireString(
            $row,
            'PaisCod2Alfa'
        );

        $country->PaisCod3Num = $this->nullableString(
            $row,
            'PaisCod3Num'
        );

        $country->PaisCod3Alfa = $this->nullableString(
            $row,
            'PaisCod3Alfa'
        );

        $country->PaisNombre = $this->nullableString(
            $row,
            'PaisNombre'
        );

        $country->BelongsTo = $this->nullableString(
            $row,
            'BelongsTo'
        );

        $country->PaisCapital = $this->nullableString(
            $row,
            'PaisCapital'
        );

        $country->idContinente = $this->nullableString(
            $row,
            'idContinente'
        );

        $country->PaisIdioma = $this->nullableString(
            $row,
            'PaisIdioma'
        );

        $country->idMoneda = $this->nullableString(
            $row,
            'idMoneda'
        );

        $country->PaisIndTelefono = $this->nullableString(
            $row,
            'PaisIndTelefono'
        );

        $country->ibanSize = $this->nullableString(
            $row,
            'ibanSize'
        );

        $country->nombre_propio = $this->nullableString(
            $row,
            'nombre_propio'
        );

        $country->retirado = $this->requireBool(
            $row,
            'retirado'
        );

        return $country;
    }
}