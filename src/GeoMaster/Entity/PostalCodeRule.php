<?php

declare(strict_types=1);

namespace GeoMaster\Entity;

/**
 * Represents the postal code validation and search rules for a country.
 *
 * This entity maps the configuration stored in the postal_code_rules table.
 * It defines the canonical postal format used for documentation and user
 * guidance, as well as the regular expressions used for exact and abbreviated
 * postal code searches.
 *
 * The canonical_format field is descriptive only and must not be used as
 * validation logic. Validation is performed using exact_pattern and,
 * optionally, search_pattern.
 *
 * @package GeoMaster\Entity
 * @author dc
 * @version 1.0.0
 */
class PostalCodeRule
{
    /**
     * ISO 3166-1 alpha-2 country code.
     */
    public string $country_code;

    /**
     * Human-readable canonical postal code format.
     *
     * Convention:
     * - n = variable digit
     * - a = variable letter
     * - x = variable alphanumeric character
     * - uppercase letters = mandatory literal characters
     * - separators are represented literally
     * - | separates alternative canonical formats
     *
     * Examples:
     * - ADnnn
     * - nnnnn
     * - nnnn-nnn
     * - ana nan
     */
    public string $canonical_format;

    /**
     * Regular expression for abbreviated postal code searches.
     *
     * A null value means that abbreviated searches are not supported
     * for this country and only exact_pattern may be used.
     */
    public ?string $search_pattern;

    /**
     * Regular expression for validating complete postal codes.
     */
    public string $exact_pattern;

    /**
     * Indicates whether input should be converted to uppercase
     * before applying validation and search rules.
     */
    public bool $uppercase;

    /**
     * Example of a valid complete postal code.
     */
    public ?string $example;

    /**
     * Internal notes about the postal rule or search behavior.
     */
    public ?string $notes;

    /**
     * Precision level of the stored rule.
     *
     * Expected values currently include:
     * - national-rule
     * - shape-only
     */
    public ?string $pattern_precision;

    /**
     * Source used to verify or derive the postal rule.
     */
    public ?string $source_url;
}

