<?php

declare(strict_types=1);

/**
 * API endpoint for optimized postal location searches.
 *
 * Returns only distinct city/state combinations for a country
 * and postal code.
 *
 * Validation, normalization, country availability and the decision
 * between exact or abbreviated searches are delegated to
 * PostalCodeService.
 *
 * @package GeoMaster\API
 * @version 1.0.0
 *
 * @author GeoMaster Team
 * @copyright 2024 GeoMaster
 * @license MIT
 */

require_once __DIR__ . '/../config/environment.php';

use GeoMaster\Postal\PostalCodeService;

header('Content-Type: application/json; charset=UTF-8');

$countryCodeParam = $_GET['country_code'] ?? null;
$cpParam = $_GET['cp'] ?? null;

$countryCode = is_string($countryCodeParam)
    ? trim($countryCodeParam)
    : '';

$cp = is_string($cpParam)
    ? trim($cpParam)
    : '';

if ($countryCode === '' || $cp === '') {
    echo json_encode([
        'ok' => true,
        'status' => 'not_found',
        'canonical_format' => null,
        'example' => null,
        'count' => 0,
        'matches' => [],
    ]);

    exit;
}

try {
    $postalCodeService = new PostalCodeService();

    /**
     * @var array{
     *     status: string,
     *     canonical_format: string|null,
     *     example: string|null
     * } $info
     */
    $info = $postalCodeService->getSearchInfo(
        $countryCode,
        $cp
    );

    /*
     * If getSearchInfo() already determined that there are no
     * matching postal records, avoid running the location search.
     */
    if ($info['status'] !== 'found') {
        echo json_encode([
            'ok' => true,
            'status' => $info['status'],
            'canonical_format' => $info['canonical_format'],
            'example' => $info['example'],
            'count' => 0,
            'matches' => [],
        ]);

        exit;
    }

    /**
     * @var list<array{
     *     city: string|null,
     *     state: string|null,
     *     subdivision_code: string|null,
     *     subdivision_name: string|null,
     *     subdivision_level_type: string|null,
     *     large_area_code: string|null,
     *     large_area_name: string|null,
     *     large_area_type: string|null
     * }> $matches
     */
    $matches = $postalCodeService->searchLocations(
        $countryCode,
        $cp,
        100
    );

    echo json_encode([
        'ok' => true,
        'status' => $info['status'],
        'canonical_format' => $info['canonical_format'],
        'example' => $info['example'],
        'count' => count($matches),
        'matches' => $matches,
    ]);
} catch (\Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ]);
}