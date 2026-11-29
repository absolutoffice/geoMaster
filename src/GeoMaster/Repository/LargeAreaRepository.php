<?php

declare(strict_types=1);

namespace GeoMaster\Repository;

use GeoMaster\Entity\LargeArea;
use GeoMaster\GeoMasterConnection;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * Repository for GeoMaster large geographic areas.
 *
 * Database table names and internal identifiers remain encapsulated here.
 * Callers should use country_code + large_area_code as the public identity.
 *
 * @package GeoMaster\Repository
 */
class LargeAreaRepository
{
    private PDO $conn;

    /** Base SELECT for the public large-area projection. */
    private const LARGE_AREA_SELECT = "
        SELECT
            ga.country_code,
            ga.large_area_code,
            ga.name,
            ga.area_type
        FROM grandes_areas AS ga
    ";

    /**
     * @param PDO|null $connection Optional connection, primarily for tests.
     */
    public function __construct(?PDO $connection = null)
    {
        $this->conn = $connection ?? GeoMasterConnection::getConnection();
    }

    /**
     * Returns all active large areas for a country.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     *
     * @return list<LargeArea>
     *
     * @throws RuntimeException If a database error occurs.
     */
    public function findByCountry(string $countryCode): array
    {
        $sql = self::LARGE_AREA_SELECT . "
            WHERE ga.country_code = :country_code
              AND ga.is_active = 1
            ORDER BY ga.name ASC
        ";

        try {
            $stmt = $this->conn->prepare($sql);

            if ($stmt === false) {
                throw new RuntimeException(
                    'Unable to prepare large-area country query.'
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
                "Error retrieving large areas for country '{$countryCode}'.",
                0,
                $e
            );
        }
    }

    /**
     * Finds one active large area by its public identity.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $largeAreaCode Public large-area code.
     *
     * @return LargeArea|null The large area, or null when it does not exist
     *                        or is inactive.
     *
     * @throws RuntimeException If a database error occurs.
     */
    public function find(
        string $countryCode,
        string $largeAreaCode
    ): ?LargeArea {
        $sql = self::LARGE_AREA_SELECT . "
            WHERE ga.country_code = :country_code
              AND ga.large_area_code = :large_area_code
              AND ga.is_active = 1
            LIMIT 1
        ";

        try {
            $stmt = $this->conn->prepare($sql);

            if ($stmt === false) {
                throw new RuntimeException(
                    'Unable to prepare large-area lookup query.'
                );
            }

            $stmt->bindValue(
                ':country_code',
                strtoupper(trim($countryCode)),
                PDO::PARAM_STR
            );

            $stmt->bindValue(
                ':large_area_code',
                trim($largeAreaCode),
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
                "Error retrieving large area '{$countryCode}/{$largeAreaCode}'.",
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
            throw new RuntimeException('Unexpected PDO row type.');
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
                throw new RuntimeException('Unexpected PDO row type.');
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
     * Maps the public large-area projection to an entity.
     *
     * @param array<string, mixed> $row Database row.
     */
    private function map(array $row): LargeArea
    {
        $largeArea = new LargeArea();

        $largeArea->country_code = $this->requireString(
            $row,
            'country_code'
        );

        $largeArea->large_area_code = $this->requireString(
            $row,
            'large_area_code'
        );

        $largeArea->name = $this->requireString(
            $row,
            'name'
        );

        $largeArea->area_type = $this->requireString(
            $row,
            'area_type'
        );

        return $largeArea;
    }
}
