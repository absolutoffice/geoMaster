<?php

declare(strict_types=1);

namespace GeoMaster\Repository;

use GeoMaster\Entity\Language;
use GeoMaster\GeoMasterConnection;
use PDO;
use PDOStatement;
use RuntimeException;

/**
 * Repositorio para operaciones de consulta de idiomas en la base de datos.
 *
 * Esta clase proporciona métodos para recuperar entidades Language desde
 * la base de datos, actuando como una capa de abstracción entre la
 * lógica de negocio y el almacenamiento de datos.
 *
 * Implementa el patrón Repository para centralizar todas las consultas
 * relacionadas con la entidad Language, utilizando estándares ISO 639
 * para la identificación de idiomas.
 *
 * @package GeoMaster\Repository
 * @author dc
 * @date 02.04.2026
 * @version 1.0.0
 */
class LanguageRepository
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
     * Busca un idioma por su código ISO 639-1.
     *
     * @param string $id Código ISO 639-1 del idioma.
     *
     * @return Language|null Idioma encontrado o null si no existe.
     */
    public function findById(string $id): ?Language
    {
        $sql = "
            SELECT *
            FROM idiomas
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
     * Obtiene todos los idiomas disponibles.
     *
     * Recupera la lista de idiomas con soporte para paginación,
     * ordenados alfabéticamente por su nombre en español.
     *
     * @param int $limit Número máximo de registros a retornar.
     * @param int $offset Número de registros a saltar.
     *
     * @return list<Language> Lista de idiomas encontrados.
     */
    public function findAll(
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = "
            SELECT *
            FROM idiomas
            ORDER BY idioma_nombreES ASC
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
     * Mapea una fila de base de datos a una entidad Language.
     *
     * @param array<string, mixed> $row Datos del idioma.
     *
     * @return Language Entidad Language poblada.
     */
    private function map(array $row): Language
    {
        $language = new Language();

        $language->id = $this->requireString(
            $row,
            'id'
        );

        $language->iso_639_2 = $this->nullableString(
            $row,
            'iso_639_2'
        );

        $language->idioma_nombreES = $this->nullableString(
            $row,
            'idioma_nombreES'
        );

        $language->idioma_nombreIdioma = $this->nullableString(
            $row,
            'idioma_nombreIdioma'
        );

        $language->pais_representativo = $this->nullableString(
            $row,
            'pais_representativo'
        );

        $language->text_direction = $this->nullableString(
            $row,
            'text_direction'
        );

        return $language;
    }
}