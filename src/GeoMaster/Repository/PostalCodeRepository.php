<?php

declare(strict_types=1);

namespace GeoMaster\Repository;

use GeoMaster\Entity\PostalCode;
use GeoMaster\GeoMasterConnection;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * Repository for postal code queries.
 *
 * Provides read access methods for retrieving postal code records
 * stored in the postal_codes table and mapping them to
 * PostalCode entities.
 *
 * This repository centralizes query logic related to postal codes,
 * including lookup by identifier, country, postal code, neighborhood,
 * city and state.
 *
 * @package GeoMaster\Repository
 */
class PostalCodeRepository
{
    private PDO $conn;

    /**
     * Base SELECT used for PostalCode entities.
     *
     * Postal records keep the original state text while the joined columns
     * expose the canonical subdivision and its optional parent large area.
     */
    private const POSTAL_CODE_SELECT = "
        SELECT
            p.*,
            s.subdivision_code AS subdivision_code,
            s.name AS subdivision_name,
            s.level_type AS subdivision_level_type,
            ga.large_area_code AS large_area_code,
            ga.name AS large_area_name,
            ga.area_type AS large_area_type
        FROM postal_codes AS p
        LEFT JOIN subdivisiones AS s
            ON s.id = p.subdivision_id
        LEFT JOIN grandes_areas AS ga
            ON ga.id = s.large_area_id
    ";

    /**
     * Initializes the repository with a PDO connection obtained
     * from the GeoMasterConnection singleton.
     */
    public function __construct()
    {
        $this->conn = GeoMasterConnection::getConnection();
    }

    /**
     * Finds a postal code record by its unique identifier.
     *
     * @param int $id Unique record ID from the postal_codes table.
     *
     * @return PostalCode|null Returns the mapped PostalCode entity,
     *                         or null if no record is found.
     */
    public function findById(int $id): ?PostalCode
    {
        $sql = self::POSTAL_CODE_SELECT . "
            WHERE p.id = :id
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $this->fetchAssoc($stmt);

        if ($row === null) {
            return null;
        }

        return $this->map($row);
    }

    /**
     * Finds postal code records for a given country.
     *
     * Returns a paginated list of records belonging to the specified country,
     * ordered by postal code and neighborhood.
     *
     * @param string $country_code ISO country code (for example: 'AD', 'ES', 'FR').
     * @param int $limit Maximum number of records to return. Minimum value: 1.
     * @param int $offset Number of records to skip. Minimum value: 0.
     *
     * @return list<PostalCode> List of matching PostalCode entities.
     */
    public function findByCountryCode(
        string $country_code,
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = self::POSTAL_CODE_SELECT . "
            WHERE p.country_code = :country_code
            ORDER BY p.cp ASC, p.neighborhood ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country_code', $country_code, PDO::PARAM_STR);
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
     * Finds postal code records by country code and exact postal code.
     *
     * Returns a paginated list of records matching the exact country code
     * and the exact postal code value, ordered by neighborhood.
     *
     * @param string $country_code ISO country code (for example: 'AD', 'ES', 'FR').
     * @param string $cp Exact postal code to search for (for example: 'AD100', '08001').
     * @param int $limit Maximum number of records to return. Minimum value: 1.
     * @param int $offset Number of records to skip. Minimum value: 0.
     *
     * @return list<PostalCode> List of matching PostalCode entities.
     */
    public function findByCp(
        string $country_code,
        string $cp,
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = self::POSTAL_CODE_SELECT . "
            WHERE p.country_code = :country_code
              AND p.cp = :cp
            ORDER BY p.neighborhood ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country_code', $country_code, PDO::PARAM_STR);
        $stmt->bindValue(':cp', $cp, PDO::PARAM_STR);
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
     * Finds distinct city/state combinations for a postal code prefix.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $cpPrefix Postal code prefix.
     * @param int $limit Maximum number of distinct locations.
     *
     * @return list<array{
     *     city: string|null,
     *     state: string|null,
     *     subdivision_code: string|null,
     *     subdivision_name: string|null,
     *     subdivision_level_type: string|null,
     *     large_area_code: string|null,
     *     large_area_name: string|null,
     *     large_area_type: string|null
     * }>
     *
     * @throws RuntimeException If a database error occurs.
     */
    public function findDistinctLocationsByCpPrefix(
        string $countryCode,
        string $cpPrefix,
        int $limit = 100
    ): array {
        $limit = max(1, $limit);

        $sql = "
            SELECT DISTINCT
                p.city,
                p.state,
                s.subdivision_code,
                s.name AS subdivision_name,
                s.level_type AS subdivision_level_type,
                ga.large_area_code,
                ga.name AS large_area_name,
                ga.area_type AS large_area_type
            FROM postal_codes AS p
            LEFT JOIN subdivisiones AS s
                ON s.id = p.subdivision_id
            LEFT JOIN grandes_areas AS ga
                ON ga.id = s.large_area_id
            WHERE p.country_code = :country_code
              AND p.cp LIKE :cp_prefix
            ORDER BY p.state ASC, p.city ASC
            LIMIT :limit
        ";

        try {
            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(
                ':country_code',
                strtoupper(trim($countryCode)),
                PDO::PARAM_STR
            );

            $stmt->bindValue(
                ':cp_prefix',
                $cpPrefix . '%',
                PDO::PARAM_STR
            );

            $stmt->bindValue(
                ':limit',
                $limit,
                PDO::PARAM_INT
            );

            $stmt->execute();

            $rows = $this->fetchAllAssoc($stmt);

            $result = [];

            foreach ($rows as $row) {
                $result[] = [
                    'city' => $this->nullableString($row, 'city'),
                    'state' => $this->nullableString($row, 'state'),
                    'subdivision_code' => $this->nullableString($row, 'subdivision_code'),
                    'subdivision_name' => $this->nullableString($row, 'subdivision_name'),
                    'subdivision_level_type' => $this->nullableString($row, 'subdivision_level_type'),
                    'large_area_code' => $this->nullableString($row, 'large_area_code'),
                    'large_area_name' => $this->nullableString($row, 'large_area_name'),
                    'large_area_type' => $this->nullableString($row, 'large_area_type'),
                ];
            }

            return $result;
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Error retrieving distinct postal locations for country '{$countryCode}'.",
                0,
                $e
            );
        }
    }
    
    /**
     * Finds postal code records by country code and postal code prefix.
     *
     * This method is intended for abbreviated searches explicitly allowed
     * by the corresponding postal code rule.
     *
     * The repository does not decide whether a prefix search is valid for
     * a given country. That decision belongs to the service layer.
     *
     * @param string $country_code ISO 3166-1 alpha-2 country code.
     * @param string $cpPrefix Postal code prefix to search for.
     * @param int $limit Maximum number of records to return.
     * @param int $offset Number of records to skip.
     *
     * @return list<PostalCode> Matching postal code entities.
     *
     * @throws RuntimeException If a database error occurs.
     */
    public function findByCpPrefix(
        string $country_code,
        string $cpPrefix,
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = self::POSTAL_CODE_SELECT . "
            WHERE p.country_code = :country_code
              AND p.cp LIKE :cp_prefix
            ORDER BY p.cp ASC, p.neighborhood ASC
            LIMIT :limit OFFSET :offset
        ";

        try {
            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(
                ':country_code',
                strtoupper(trim($country_code)),
                PDO::PARAM_STR
            );

            $stmt->bindValue(
                ':cp_prefix',
                $cpPrefix . '%',
                PDO::PARAM_STR
            );

            $stmt->bindValue(
                ':limit',
                $limit,
                PDO::PARAM_INT
            );

            $stmt->bindValue(
                ':offset',
                $offset,
                PDO::PARAM_INT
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
                "Error retrieving postal codes by prefix for country '{$country_code}'.",
                0,
                $e
            );
        }
    }

    /**
     * Finds postal code records by country code and neighborhood.
     *
     * @param string $country_code ISO country code.
     * @param string $neighborhood Exact neighborhood name.
     * @param int $limit Maximum number of records to return. Minimum value: 1.
     * @param int $offset Number of records to skip. Minimum value: 0.
     *
     * @return list<PostalCode> List of matching PostalCode entities.
     */
    public function findByNeighborhood(
        string $country_code,
        string $neighborhood,
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = self::POSTAL_CODE_SELECT . "
            WHERE p.country_code = :country_code
              AND p.neighborhood = :neighborhood
            ORDER BY p.cp ASC, p.neighborhood ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country_code', $country_code, PDO::PARAM_STR);
        $stmt->bindValue(':neighborhood', $neighborhood, PDO::PARAM_STR);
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
     * Finds postal code records by country code and city.
     *
     * @param string $country_code ISO country code.
     * @param string $city Exact city name.
     * @param int $limit Maximum number of records to return. Minimum value: 1.
     * @param int $offset Number of records to skip. Minimum value: 0.
     *
     * @return list<PostalCode> List of matching PostalCode entities.
     */
    public function findByCity(
        string $country_code,
        string $city,
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = self::POSTAL_CODE_SELECT . "
            WHERE p.country_code = :country_code
              AND p.city = :city
            ORDER BY p.cp ASC, p.neighborhood ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country_code', $country_code, PDO::PARAM_STR);
        $stmt->bindValue(':city', $city, PDO::PARAM_STR);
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
     * Finds postal code records by country code and state.
     *
     * @param string $country_code ISO country code.
     * @param string $state Exact state name.
     * @param int $limit Maximum number of records to return. Minimum value: 1.
     * @param int $offset Number of records to skip. Minimum value: 0.
     *
     * @return list<PostalCode> List of matching PostalCode entities.
     */
    public function findByState(
        string $country_code,
        string $state,
        int $limit = 100,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        $sql = self::POSTAL_CODE_SELECT . "
            WHERE p.country_code = :country_code
              AND p.state = :state
            ORDER BY p.cp ASC, p.neighborhood ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':country_code', $country_code, PDO::PARAM_STR);
        $stmt->bindValue(':state', $state, PDO::PARAM_STR);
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
     * Fetches a single associative row from a PDO statement.
     *
     * @param PDOStatement $stmt Executed PDO statement.
     *
     * @return array<string, mixed>|null
     *
     * @throws RuntimeException If PDO returns an unexpected row structure.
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
     * Fetches all rows from a PDO statement as associative arrays.
     *
     * @param PDOStatement $stmt Executed PDO statement.
     *
     * @return list<array<string, mixed>>
     *
     * @throws RuntimeException If PDO returns an unexpected row structure.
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
     * Reads a required string value from a database row.
     *
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     *
     * @return string
     *
     * @throws RuntimeException If the column is missing or is not a string.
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
     * Reads an optional string value from a database row.
     *
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     *
     * @return string|null
     *
     * @throws RuntimeException If the value is neither string nor null.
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
     * Reads a required integer value from a database row.
     *
     * PDO drivers may return integer database columns as numeric strings.
     *
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     *
     * @return int
     *
     * @throws RuntimeException If the column is missing or cannot
     *                          be interpreted as an integer.
     */
    private function requireInt(array $row, string $key): int
    {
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
     * Reads an optional integer value from a database row.
     *
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     *
     * @return int|null
     */
    private function nullableInt(array $row, string $key): ?int
    {
        if (!array_key_exists($key, $row) || $row[$key] === null) {
            return null;
        }

        $value = $row[$key];

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^-?\d+$/D', $value) === 1) {
            return (int) $value;
        }

        throw new RuntimeException(
            "Database column '{$key}' must be an integer or null."
        );
    }

    /**
     * Reads a required boolean value from a database row.
     *
     * Supports native booleans and the integer/string values 0 and 1
     * commonly returned by PDO for boolean-like database columns.
     *
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     *
     * @return bool
     *
     * @throws RuntimeException If the column is missing or cannot
     *                          be interpreted as a boolean.
     */
    private function requireBool(array $row, string $key): bool
    {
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
     * Maps a database row to a PostalCode entity.
     *
     * Converts an associative database row into a fully populated
     * PostalCode entity after validating the expected scalar types.
     *
     * Expected row keys:
     * - id
     * - country_code
     * - cp
     * - neighborhood
     * - city
     * - state
     * - normalized_locality
     * - is_active
     * - created_at
     * - updated_at
     *
     * @param array<string, mixed> $row Database row from postal_codes table.
     *
     * @return PostalCode Mapped PostalCode entity.
     */
    private function map(array $row): PostalCode
    {
        $postalCode = new PostalCode();

        $postalCode->id = $this->requireInt($row, 'id');

        $postalCode->country_code = $this->requireString(
            $row,
            'country_code'
        );

        $postalCode->cp = $this->requireString(
            $row,
            'cp'
        );

        $postalCode->neighborhood = $this->requireString(
            $row,
            'neighborhood'
        );

        $postalCode->city = $this->nullableString(
            $row,
            'city'
        );

        $postalCode->state = $this->nullableString(
            $row,
            'state'
        );

        $postalCode->subdivision_id = $this->nullableInt(
            $row,
            'subdivision_id'
        );

        $postalCode->subdivision_code = $this->nullableString(
            $row,
            'subdivision_code'
        );

        $postalCode->subdivision_name = $this->nullableString(
            $row,
            'subdivision_name'
        );

        $postalCode->subdivision_level_type = $this->nullableString(
            $row,
            'subdivision_level_type'
        );

        $postalCode->large_area_code = $this->nullableString(
            $row,
            'large_area_code'
        );

        $postalCode->large_area_name = $this->nullableString(
            $row,
            'large_area_name'
        );

        $postalCode->large_area_type = $this->nullableString(
            $row,
            'large_area_type'
        );

        $postalCode->normalized_locality = $this->nullableString(
            $row,
            'normalized_locality'
        );

        $postalCode->is_active = $this->requireBool(
            $row,
            'is_active'
        );

        $postalCode->created_at = $this->nullableString(
            $row,
            'created_at'
        );

        $postalCode->updated_at = $this->nullableString(
            $row,
            'updated_at'
        );

        return $postalCode;
    }
    
    /**
     * Checks whether postal code data exists for a country.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     *
     * @return bool True if at least one postal code record exists.
     *
     * @throws RuntimeException If a database error occurs.
     */
    public function hasCountryData(string $countryCode): bool
    {
        $sql = "
            SELECT 1
            FROM postal_codes
            WHERE country_code = :country_code
            LIMIT 1
        ";

        try {
            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(
                ':country_code',
                strtoupper(trim($countryCode)),
                PDO::PARAM_STR
            );

            $stmt->execute();

            return $stmt->fetchColumn() !== false;
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Error checking postal code availability for country '{$countryCode}'.",
                0,
                $e
            );
        }
    }
    
    /**
     * Finds distinct neighborhood/city/state combinations
     * for a postal code prefix.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $cpPrefix Postal code prefix.
     * @param int $limit Maximum number of distinct areas.
     *
     * @return list<array{
     *     neighborhood: string,
     *     city: string|null,
     *     state: string|null,
     *     subdivision_code: string|null,
     *     subdivision_name: string|null,
     *     subdivision_level_type: string|null,
     *     large_area_code: string|null,
     *     large_area_name: string|null,
     *     large_area_type: string|null
     * }>
     *
     * @throws RuntimeException If a database error occurs.
     */
    public function findDistinctAreasByCpPrefix(
        string $countryCode,
        string $cpPrefix,
        int $limit = 100
    ): array {
        $limit = max(1, $limit);

        $sql = "
            SELECT DISTINCT
                p.neighborhood,
                p.city,
                p.state,
                s.subdivision_code,
                s.name AS subdivision_name,
                s.level_type AS subdivision_level_type,
                ga.large_area_code,
                ga.name AS large_area_name,
                ga.area_type AS large_area_type
            FROM postal_codes AS p
            LEFT JOIN subdivisiones AS s
                ON s.id = p.subdivision_id
            LEFT JOIN grandes_areas AS ga
                ON ga.id = s.large_area_id
            WHERE p.country_code = :country_code
              AND p.cp LIKE :cp_prefix
            ORDER BY p.state ASC, p.city ASC, p.neighborhood ASC
            LIMIT :limit
        ";

        try {
            $stmt = $this->conn->prepare($sql);

            $stmt->bindValue(
                ':country_code',
                strtoupper(trim($countryCode)),
                PDO::PARAM_STR
            );

            $stmt->bindValue(
                ':cp_prefix',
                $cpPrefix . '%',
                PDO::PARAM_STR
            );

            $stmt->bindValue(
                ':limit',
                $limit,
                PDO::PARAM_INT
            );

            $stmt->execute();

            $rows = $this->fetchAllAssoc($stmt);

            $result = [];

            foreach ($rows as $row) {
                $result[] = [
                    'neighborhood' => $this->requireString(
                        $row,
                        'neighborhood'
                    ),
                    'city' => $this->nullableString(
                        $row,
                        'city'
                    ),
                    'state' => $this->nullableString(
                        $row,
                        'state'
                    ),
                    'subdivision_code' => $this->nullableString($row, 'subdivision_code'),
                    'subdivision_name' => $this->nullableString($row, 'subdivision_name'),
                    'subdivision_level_type' => $this->nullableString($row, 'subdivision_level_type'),
                    'large_area_code' => $this->nullableString($row, 'large_area_code'),
                    'large_area_name' => $this->nullableString($row, 'large_area_name'),
                    'large_area_type' => $this->nullableString($row, 'large_area_type'),
                ];
            }

            return $result;
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Error retrieving distinct postal areas for country '{$countryCode}'.",
                0,
                $e
            );
        }
    }
}