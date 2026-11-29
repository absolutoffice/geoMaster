<?php

declare(strict_types=1);

namespace GeoMaster\Repository;

use GeoMaster\Entity\Subdivision;
use GeoMaster\GeoMasterConnection;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * Repository for GeoMaster administrative subdivisions.
 *
 * Database table names and internal identifiers remain encapsulated here.
 * Callers should use country_code + subdivision_code as the public identity.
 *
 * @package GeoMaster\Repository
 */
class SubdivisionRepository
{
    private PDO $conn;

    /**
     * Base SELECT for the public subdivision projection.
     *
     * A LEFT JOIN is required because some countries, such as Andorra,
     * have subdivisions without a parent large area.
     */
    private const SUBDIVISION_SELECT = "
        SELECT
            s.country_code,
            s.subdivision_code,
            s.name AS subdivision_name,
            s.level_type AS subdivision_level_type,
            ga.large_area_code,
            ga.name AS large_area_name,
            ga.area_type AS large_area_type
        FROM subdivisiones AS s
        LEFT JOIN grandes_areas AS ga
            ON ga.id = s.large_area_id
    ";

    /**
     * @param PDO|null $connection Optional connection, primarily for tests.
     */
    public function __construct(?PDO $connection = null)
    {
        $this->conn = $connection ?? GeoMasterConnection::getConnection();
    }

    /**
     * Returns all active subdivisions for a country.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     *
     * @return list<Subdivision>
     *
     * @throws RuntimeException If a database error occurs.
     */
    public function findByCountry(string $countryCode): array
    {
        $sql = self::SUBDIVISION_SELECT . "
            WHERE s.country_code = :country_code
              AND s.is_active = 1
            ORDER BY
                CASE WHEN ga.id IS NULL THEN 1 ELSE 0 END ASC,
                ga.name ASC,
                s.name ASC
        ";

        try {
            $stmt = $this->conn->prepare($sql);

            if ($stmt === false) {
                throw new RuntimeException(
                    'Unable to prepare subdivision country query.'
                );
            }

            $stmt->bindValue(
                ':country_code',
                strtoupper(trim($countryCode)),
                PDO::PARAM_STR
            );

            $stmt->execute();

            $rows = $this->fetchAllAssoc($stmt);
            $result = [];

            foreach ($rows as $row) {
                $result[] = $this->map($row);
            }

            return $result;
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Error retrieving subdivisions for country '{$countryCode}'.",
                0,
                $e
            );
        }
    }

    /**
     * Finds one active subdivision by its public identity.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $subdivisionCode Public subdivision code.
     *
     * @return Subdivision|null The subdivision, or null when it does not exist
     *                          or is inactive.
     *
     * @throws RuntimeException If a database error occurs.
     */
    public function find(
        string $countryCode,
        string $subdivisionCode
    ): ?Subdivision {
        $sql = self::SUBDIVISION_SELECT . "
            WHERE s.country_code = :country_code
              AND s.subdivision_code = :subdivision_code
              AND s.is_active = 1
            LIMIT 1
        ";

        try {
            $stmt = $this->conn->prepare($sql);

            if ($stmt === false) {
                throw new RuntimeException(
                    'Unable to prepare subdivision lookup query.'
                );
            }

            $stmt->bindValue(
                ':country_code',
                strtoupper(trim($countryCode)),
                PDO::PARAM_STR
            );

            $stmt->bindValue(
                ':subdivision_code',
                trim($subdivisionCode),
                PDO::PARAM_STR
            );

            $stmt->execute();

            $row = $this->fetchAssoc($stmt);

            if ($row === null) {
                return null;
            }

            return $this->map($row);
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Error retrieving subdivision '{$countryCode}/{$subdivisionCode}'.",
                0,
                $e
            );
        }
    }

    /**
     * @param PDOStatement $stmt Executed PDO statement.
     *
     * @return array<string, mixed>|null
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
     * @param PDOStatement $stmt Executed PDO statement.
     *
     * @return list<array<string, mixed>>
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
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     */
    private function requireString(array $row, string $key): string
    {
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
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     */
    private function nullableString(array $row, string $key): ?string
    {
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
     * Maps the public subdivision projection to an entity.
     *
     * @param array<string, mixed> $row Database row.
     */
    private function map(array $row): Subdivision
    {
        $subdivision = new Subdivision();

        $subdivision->country_code = $this->requireString(
            $row,
            'country_code'
        );

        $subdivision->subdivision_code = $this->requireString(
            $row,
            'subdivision_code'
        );

        $subdivision->subdivision_name = $this->requireString(
            $row,
            'subdivision_name'
        );

        $subdivision->subdivision_level_type = $this->requireString(
            $row,
            'subdivision_level_type'
        );

        $subdivision->large_area_code = $this->nullableString(
            $row,
            'large_area_code'
        );

        $subdivision->large_area_name = $this->nullableString(
            $row,
            'large_area_name'
        );

        $subdivision->large_area_type = $this->nullableString(
            $row,
            'large_area_type'
        );

        return $subdivision;
    }
}
