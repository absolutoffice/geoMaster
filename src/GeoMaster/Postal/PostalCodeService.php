<?php

declare(strict_types=1);

namespace GeoMaster\Postal;

use GeoMaster\Entity\PostalCode;
use GeoMaster\Entity\PostalCodeRule;
use GeoMaster\Repository\PostalCodeRepository;
use GeoMaster\Repository\PostalCodeRuleRepository;
use RuntimeException;

/**
 * Provides postal code search operations using country-specific rules.
 *
 * Postal code validation and search behavior are defined in the
 * postal_code_rules table.
 *
 * The service is responsible for deciding whether an input represents
 * an exact postal code or an allowed abbreviated search.
 *
 * Country-specific rules must not be hardcoded in endpoints or
 * repositories.
 *
 * @package GeoMaster\Postal
 */
class PostalCodeService
{
    private PostalCodeRepository $postalCodeRepository;

    private PostalCodeRuleRepository $postalCodeRuleRepository;

    /**
     * Creates the postal code service.
     */
    public function __construct()
    {
        $this->postalCodeRepository =
            new PostalCodeRepository();

        $this->postalCodeRuleRepository =
            new PostalCodeRuleRepository();
    }

    /**
     * Searches postal code records using the rules defined
     * for the requested country.
     *
     * Exact postal code patterns have priority over abbreviated
     * search patterns.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $postalCode Postal code provided by the caller.
     * @param int $limit Maximum number of records to return.
     * @param int $offset Number of records to skip.
     *
     * @return list<PostalCode> Matching postal code entities.
     *
     * @throws RuntimeException If no postal rule exists for the country
     *                          or a stored regular expression is invalid.
     */
    public function search(
        string $countryCode,
        string $postalCode,
        int $limit = 100,
        int $offset = 0
    ): array {
        $countryCode = strtoupper(
            trim($countryCode)
        );

        $postalCode = trim(
            $postalCode
        );

        if (
            $countryCode === ''
            || $postalCode === ''
        ) {
            return [];
        }

        $rule = $this->postalCodeRuleRepository
            ->findByCountryCode(
                $countryCode
            );

        if ($rule === null) {
            throw new RuntimeException(
                "No postal code rule defined for country '{$countryCode}'."
            );
        }

        $postalCode = $this->normalizeInput(
            $postalCode,
            $rule
        );

        /*
         * Exact format has priority.
         */
        if (
            $this->matchesPattern(
                $rule->exact_pattern,
                $postalCode
            )
        ) {
            return $this->postalCodeRepository
                ->findByCp(
                    $countryCode,
                    $postalCode,
                    $limit,
                    $offset
                );
        }

        /*
         * Abbreviated search is only allowed when the country
         * explicitly defines a search_pattern.
         */
        if (
            $rule->search_pattern !== null
            && $this->matchesPattern(
                $rule->search_pattern,
                $postalCode
            )
        ) {
            return $this->postalCodeRepository
                ->findByCpPrefix(
                    $countryCode,
                    $postalCode,
                    $limit,
                    $offset
                );
        }

        return [];
    }

    /**
     * Searches distinct city/state combinations using the postal
     * rules defined for the requested country.
     *
     * This method is optimized for forms where only the possible
     * locations are required.
     *
     * For abbreviated searches, the database retrieves distinct
     * city/state combinations directly.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $postalCode Postal code provided by the caller.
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
     * @throws RuntimeException If no postal rule exists for the country
     *                          or a stored regular expression is invalid.
     */
    public function searchLocations(
        string $countryCode,
        string $postalCode,
        int $limit = 100
    ): array {
        $countryCode = strtoupper(
            trim($countryCode)
        );

        $postalCode = trim(
            $postalCode
        );

        if (
            $countryCode === ''
            || $postalCode === ''
        ) {
            return [];
        }

        $rule = $this->postalCodeRuleRepository
            ->findByCountryCode(
                $countryCode
            );

        if ($rule === null) {
            throw new RuntimeException(
                "No postal code rule defined for country '{$countryCode}'."
            );
        }

        $postalCode = $this->normalizeInput(
            $postalCode,
            $rule
        );

        /*
         * Exact postal code.
         */
        if (
            $this->matchesPattern(
                $rule->exact_pattern,
                $postalCode
            )
        ) {
            $matches = $this->postalCodeRepository
                ->findByCp(
                    $countryCode,
                    $postalCode,
                    $limit,
                    0
                );

            $result = [];

            /** @var array<string, true> $seen */
            $seen = [];

            foreach ($matches as $match) {
                $city = $match->city;
                $state = $match->state;

                $key =
                    ($city ?? '')
                    . "\0"
                    . ($state ?? '')
                    . "\0"
                    . ($match->subdivision_code ?? '')
                    . "\0"
                    . ($match->large_area_code ?? '');

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                $result[] = [
                    'city' => $city,
                    'state' => $state,
                    'subdivision_code' => $match->subdivision_code,
                    'subdivision_name' => $match->subdivision_name,
                    'subdivision_level_type' => $match->subdivision_level_type,
                    'large_area_code' => $match->large_area_code,
                    'large_area_name' => $match->large_area_name,
                    'large_area_type' => $match->large_area_type,
                ];
            }

            return $result;
        }

        /*
         * Abbreviated postal search.
         */
        if (
            $rule->search_pattern !== null
            && $this->matchesPattern(
                $rule->search_pattern,
                $postalCode
            )
        ) {
            return $this->postalCodeRepository
                ->findDistinctLocationsByCpPrefix(
                    $countryCode,
                    $postalCode,
                    $limit
                );
        }

        return [];
    }

    /**
     * Searches distinct neighborhood/city/state combinations using
     * the postal rules defined for the requested country.
     *
     * This method is intended for address forms where neighborhood,
     * city and state information may be required.
     *
     * For abbreviated searches, distinct combinations are retrieved
     * directly from the database.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $postalCode Postal code provided by the caller.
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
     * @throws RuntimeException If no postal rule exists for the country
     *                          or a stored regular expression is invalid.
     */
    public function searchAreas(
        string $countryCode,
        string $postalCode,
        int $limit = 100
    ): array {
        $countryCode = strtoupper(
            trim($countryCode)
        );

        $postalCode = trim(
            $postalCode
        );

        if (
            $countryCode === ''
            || $postalCode === ''
        ) {
            return [];
        }

        $rule = $this->postalCodeRuleRepository
            ->findByCountryCode(
                $countryCode
            );

        if ($rule === null) {
            throw new RuntimeException(
                "No postal code rule defined for country '{$countryCode}'."
            );
        }

        $postalCode = $this->normalizeInput(
            $postalCode,
            $rule
        );

        /*
         * Exact postal code.
         */
        if (
            $this->matchesPattern(
                $rule->exact_pattern,
                $postalCode
            )
        ) {
            $matches = $this->postalCodeRepository
                ->findByCp(
                    $countryCode,
                    $postalCode,
                    $limit,
                    0
                );

            $result = [];

            /** @var array<string, true> $seen */
            $seen = [];

            foreach ($matches as $match) {
                $key =
                    $match->neighborhood
                    . "\0"
                    . ($match->city ?? '')
                    . "\0"
                    . ($match->state ?? '')
                    . "\0"
                    . ($match->subdivision_code ?? '')
                    . "\0"
                    . ($match->large_area_code ?? '');

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                $result[] = [
                    'neighborhood' => $match->neighborhood,
                    'city' => $match->city,
                    'state' => $match->state,
                    'subdivision_code' => $match->subdivision_code,
                    'subdivision_name' => $match->subdivision_name,
                    'subdivision_level_type' => $match->subdivision_level_type,
                    'large_area_code' => $match->large_area_code,
                    'large_area_name' => $match->large_area_name,
                    'large_area_type' => $match->large_area_type,
                ];
            }

            return $result;
        }

        /*
         * Abbreviated postal search.
         */
        if (
            $rule->search_pattern !== null
            && $this->matchesPattern(
                $rule->search_pattern,
                $postalCode
            )
        ) {
            return $this->postalCodeRepository
                ->findDistinctAreasByCpPrefix(
                    $countryCode,
                    $postalCode,
                    $limit
                );
        }

        return [];
    }
    
    /**
     * Determines the status of a postal code search request.
     *
     * The validation order is:
     *
     * 1. Check whether a postal rule exists for the country.
     * 2. Validate the postal code format using the available rule.
     * 3. Check whether GeoMaster contains postal data for the country.
     * 4. Search for the postal code.
     *
     * This allows GeoMaster to report an invalid postal format even
     * when postal code records for that country have not yet been
     * loaded into the database.
     *
     * Possible return values:
     *
     * - found
     * - not_found
     * - country_not_available
     * - invalid_format
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $postalCode Postal code provided by the caller.
     *
     * @return string Search status.
     *
     * @throws RuntimeException If a stored regular expression is invalid.
     */
    public function getSearchStatus(
        string $countryCode,
        string $postalCode
    ): string {
        $countryCode = strtoupper(
            trim($countryCode)
        );

        $postalCode = trim(
            $postalCode
        );

        if (
            $countryCode === ''
            || $postalCode === ''
        ) {
            return 'not_found';
        }

        /*
         * First determine whether we know the postal rules
         * for this country.
         */
        $rule = $this->postalCodeRuleRepository
            ->findByCountryCode(
                $countryCode
            );

        if ($rule === null) {
            return 'country_not_available';
        }

        /*
         * Normalize only according to the country's rule.
         *
         * Separators are not removed globally.
         */
        $postalCode = $this->normalizeInput(
            $postalCode,
            $rule
        );

        /*
         * Validate format before checking whether postal records
         * for the country are currently available.
         */
        $isExact = $this->matchesPattern(
            $rule->exact_pattern,
            $postalCode
        );

        $isSearch = (
            $rule->search_pattern !== null
            && $this->matchesPattern(
                $rule->search_pattern,
                $postalCode
            )
        );

        if (
            !$isExact
            && !$isSearch
        ) {
            return 'invalid_format';
        }

        /*
         * The format is valid, but GeoMaster may still not contain
         * postal code records for this country.
         */
        if (
            !$this->postalCodeRepository
                ->hasCountryData(
                    $countryCode
                )
        ) {
            return 'country_not_available';
        }

        /*
         * Exact search.
         */
        if ($isExact) {
            $matches = $this->postalCodeRepository
                ->findByCp(
                    $countryCode,
                    $postalCode,
                    1,
                    0
                );

            return $matches === []
                ? 'not_found'
                : 'found';
        }

        /*
         * Abbreviated search.
         */
        $matches = $this->postalCodeRepository
            ->findDistinctLocationsByCpPrefix(
                $countryCode,
                $postalCode,
                1
            );

        return $matches === []
            ? 'not_found'
            : 'found';
    }

    /**
     * Normalizes postal code input according to the country rule.
     *
     * Only generic trimming and optional uppercasing are applied.
     * Postal separators such as spaces or hyphens are preserved.
     *
     * @param string $postalCode Postal code input.
     * @param PostalCodeRule $rule Postal rule for the country.
     *
     * @return string Normalized postal code.
     */
    private function normalizeInput(
        string $postalCode,
        PostalCodeRule $rule
    ): string {
        $postalCode = trim(
            $postalCode
        );

        if ($rule->uppercase) {
            $postalCode = strtoupper(
                $postalCode
            );
        }

        return $postalCode;
    }

    /**
     * Checks whether a value matches a stored postal code pattern.
     *
     * @param string $pattern Regular expression stored without
     *                        delimiters.
     * @param string $value Value to validate.
     *
     * @return bool True when the value matches the pattern.
     *
     * @throws RuntimeException If the regular expression is invalid.
     */
    private function matchesPattern(
        string $pattern,
        string $value
    ): bool {
        $regex =
            '~'
            . str_replace(
                '~',
                '\~',
                $pattern
            )
            . '~';

        $result = preg_match(
            $regex,
            $value
        );

        if ($result === false) {
            throw new RuntimeException(
                "Invalid postal code regular expression: '{$pattern}'."
            );
        }

        return $result === 1;
    }
    
    /**
     * Returns diagnostic information for a postal code search.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $postalCode Postal code provided by the caller.
     *
     * @return array{
     *     status: string,
     *     canonical_format: string|null,
     *     example: string|null
     * }
     *
     * @throws RuntimeException If a stored regular expression is invalid.
     */
    public function getSearchInfo(
        string $countryCode,
        string $postalCode
    ): array {
        $countryCode = strtoupper(
            trim($countryCode)
        );

        $postalCode = trim(
            $postalCode
        );

        if (
            $countryCode === ''
            || $postalCode === ''
        ) {
            return [
                'status' => 'not_found',
                'canonical_format' => null,
                'example' => null,
            ];
        }

        $rule = $this->postalCodeRuleRepository
            ->findByCountryCode(
                $countryCode
            );

        if ($rule === null) {
            return [
                'status' => 'country_not_available',
                'canonical_format' => null,
                'example' => null,
            ];
        }

        $canonicalFormat =
            $rule->canonical_format;

        $example =
            $rule->example;

        $postalCode = $this->normalizeInput(
            $postalCode,
            $rule
        );

        $isExact = $this->matchesPattern(
            $rule->exact_pattern,
            $postalCode
        );

        $isSearch = (
            $rule->search_pattern !== null
            && $this->matchesPattern(
                $rule->search_pattern,
                $postalCode
            )
        );

        if (
            !$isExact
            && !$isSearch
        ) {
            return [
                'status' => 'invalid_format',
                'canonical_format' => $canonicalFormat,
                'example' => $example,
            ];
        }

        if (
            !$this->postalCodeRepository
                ->hasCountryData(
                    $countryCode
                )
        ) {
            return [
                'status' => 'country_not_available',
                'canonical_format' => $canonicalFormat,
                'example' => $example,
            ];
        }

        if ($isExact) {
            $matches = $this->postalCodeRepository
                ->findByCp(
                    $countryCode,
                    $postalCode,
                    1,
                    0
                );

            return [
                'status' => $matches === []
                    ? 'not_found'
                    : 'found',
                'canonical_format' => $canonicalFormat,
                'example' => $example,
            ];
        }

        $matches = $this->postalCodeRepository
            ->findDistinctLocationsByCpPrefix(
                $countryCode,
                $postalCode,
                1
            );

        return [
            'status' => $matches === []
                ? 'not_found'
                : 'found',
            'canonical_format' => $canonicalFormat,
            'example' => $example,
        ];
    }
}