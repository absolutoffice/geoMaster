<?php

declare(strict_types=1);

/**
 * API endpoint for complete postal code searches.
 *
 * Returns complete postal records for a country and postal code.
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

use GeoMaster\Entity\PostalCode;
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
     * getSearchInfo() already determines whether the request is:
     *
     * - invalid_format
     * - country_not_available
     * - not_found
     * - found
     *
     * If no result exists, there is no reason to execute the full
     * postal search again.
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
     * @var list<PostalCode> $matches
     */
    $matches = $postalCodeService->search(
        $countryCode,
        $cp,
        1000,
        0
    );

    /**
     * @var list<array{
     *     neighborhood: string,
     *     city: string|null,
     *     state: string|null,
     *     subdivision_code: string|null,
     *     subdivision_name: string|null,
     *     subdivision_level_type: string|null,
     *     large_area_code: string|null,
     *     large_area_name: string|null,
     *     large_area_type: string|null
     * }> $result
     */
    $result = [];

    foreach ($matches as $match) {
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

    echo json_encode([
        'ok' => true,
        'status' => $info['status'],
        'canonical_format' => $info['canonical_format'],
        'example' => $info['example'],
        'count' => count($result),
        'matches' => $result,
    ]);
} catch (\Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ]);
}