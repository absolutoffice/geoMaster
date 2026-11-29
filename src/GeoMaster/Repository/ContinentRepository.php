<?php

declare(strict_types=1);

namespace GeoMaster\Repository;

use GeoMaster\Entity\Continent;
use GeoMaster\GeoMasterConnection;
use PDO;
use PDOStatement;
use RuntimeException;

/**
 * Repositorio para operaciones de consulta de continentes en la base de datos.
 *
 * Esta clase proporciona métodos para recuperar entidades Continent desde
 * la base de datos, actuando como una capa de abstracción entre la
 * lógica de negocio y el almacenamiento de datos.
 *
 * Implementa el patrón Repository para centralizar todas las consultas
 * relacionadas con la entidad Continent, que representa las divisiones
 * geográficas principales del planeta.
 *
 * @package GeoMaster\Repository
 * @author GeoMaster Team
 * @version 1.0.0
 */
class ContinentRepository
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
     * Busca un continente por su identificador.
     *
     * @param string $id Identificador del continente.
     *
     * @return Continent|null Continente encontrado o null si no existe.
     */
    public function findById(string $id): ?Continent
    {
        $sql = "
            SELECT *
            FROM continentes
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
     * Obtiene todos los continentes disponibles.
     *
     * Recupera la lista de continentes con soporte para paginación,
     * ordenados alfabéticamente por su identificador.
     *
     * @param int $limit Número máximo de registros a retornar.
     * @param int $offset Número de registros a saltar.
     *
     * @return list<Continent> Lista de continentes encontrados.
     */
    public function findAll(
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = "
            SELECT *
            FROM continentes
            ORDER BY id ASC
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
     * Mapea una fila de base de datos a una entidad Continent.
     *
     * @param array<string, mixed> $row Datos del continente.
     *
     * @return Continent Entidad Continent poblada.
     */
    private function map(array $row): Continent
    {
        $continent = new Continent();

        $continent->id = $this->requireString(
            $row,
            'id'
        );

        $continent->description = $this->nullableString(
            $row,
            'description'
        );

        return $continent;
    }
}