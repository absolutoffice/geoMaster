<?php

declare(strict_types=1);

namespace GeoMaster\Repository;

use GeoMaster\Entity\PostalCodeRule;
use GeoMaster\GeoMasterConnection;
use PDO;
use PDOStatement;
use RuntimeException;

/**
 * Repository for postal code rule queries.
 *
 * Provides access to country-specific postal code validation and search rules
 * stored in the postal_code_rules table.
 *
 * @package GeoMaster\Repository
 * @author dc
 * @version 1.0.0
 */
class PostalCodeRuleRepository
{
    /**
     * PDO database connection.
     */
    private PDO $conn;

    /**
     * Initializes the repository using the GeoMaster database connection.
     */
    public function __construct()
    {
        $this->conn = GeoMasterConnection::getConnection();
    }

    /**
     * Finds the postal code rule for a country.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     *
     * @return PostalCodeRule|null Postal rule or null if no rule is defined.
     */
    public function findByCountryCode(string $countryCode): ?PostalCodeRule
    {
        $sql = "
            SELECT
                country_code,
                canonical_format,
                search_pattern,
                exact_pattern,
                uppercase,
                example,
                notes,
                pattern_precision,
                source_url
            FROM postal_code_rules
            WHERE country_code = :country_code
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(
            ':country_code',
            strtoupper(trim($countryCode)),
            PDO::PARAM_STR
        );

        $stmt->execute();

        $row = $this->fetchAssoc($stmt);

        if ($row === null) {
            return null;
        }

        return $this->map($row);
    }

    /**
     * Fetches one associative row from an executed PDO statement.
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
     * Reads a required string value from a database row.
     *
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     *
     * @return string
     *
     * @throws RuntimeException If the column is missing or is not a string.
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
     * Reads an optional string value from a database row.
     *
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     *
     * @return string|null
     *
     * @throws RuntimeException If the value is neither string nor null.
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
     * Reads a required boolean value from a database row.
     *
     * Supports native booleans and the integer/string values 0 and 1
     * typically returned by PDO for TINYINT(1) columns.
     *
     * @param array<string, mixed> $row Database row.
     * @param string $key Column name.
     *
     * @return bool
     *
     * @throws RuntimeException If the value cannot be interpreted as boolean.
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
     * Maps a database row to a PostalCodeRule entity.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return PostalCodeRule
     */
    private function map(array $row): PostalCodeRule
    {
        $rule = new PostalCodeRule();

        $rule->country_code = $this->requireString(
            $row,
            'country_code'
        );

        $rule->canonical_format = $this->requireString(
            $row,
            'canonical_format'
        );

        $rule->search_pattern = $this->nullableString(
            $row,
            'search_pattern'
        );

        $rule->exact_pattern = $this->requireString(
            $row,
            'exact_pattern'
        );

        $rule->uppercase = $this->requireBool(
            $row,
            'uppercase'
        );

        $rule->example = $this->nullableString(
            $row,
            'example'
        );

        $rule->notes = $this->nullableString(
            $row,
            'notes'
        );

        $rule->pattern_precision = $this->nullableString(
            $row,
            'pattern_precision'
        );

        $rule->source_url = $this->nullableString(
            $row,
            'source_url'
        );

        return $rule;
    }
}