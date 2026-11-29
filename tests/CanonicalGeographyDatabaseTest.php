<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/environment.php';

use GeoMaster\GeoMasterConnection;
use GeoMaster\LargeArea\LargeAreaService;
use GeoMaster\Repository\PostalCodeRepository;
use GeoMaster\Subdivision\SubdivisionService;

/** @param mixed $expected @param mixed $actual */
function assertDatabaseSame(
    mixed $expected,
    mixed $actual,
    string $message
): void {
    if ($expected !== $actual) {
        throw new RuntimeException(
            $message
            . '\nExpected: ' . var_export($expected, true)
            . '\nActual:   ' . var_export($actual, true)
        );
    }
}

/** @return array<string, mixed> */
function fetchRequiredRow(PDO $pdo, string $sql, string $message): array
{
    $stmt = $pdo->query($sql);

    if ($stmt === false) {
        throw new RuntimeException($message);
    }

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row === false || !is_array($row)) {
        throw new RuntimeException($message);
    }

    $result = [];

    foreach ($row as $key => $value) {
        if (!is_string($key)) {
            throw new RuntimeException('Unexpected non-string PDO column name.');
        }

        $result[$key] = $value;
    }

    return $result;
}

/**
 * @param array<string, mixed> \
 */
/**
 * @param array<string, mixed> $row
 */
function requiredString(array $row, string $key): string
{
    $value = $row[$key] ?? null;

    if (!is_string($value)) {
        throw new RuntimeException("Expected string column '{$key}'.");
    }

    return $value;
}

/**
 * @param array<string, mixed> \
 */
/**
 * @param array<string, mixed> $row
 */
function nullableString(array $row, string $key): ?string
{
    if (!array_key_exists($key, $row) || $row[$key] === null) {
        return null;
    }

    if (!is_string($row[$key])) {
        throw new RuntimeException("Expected nullable string column '{$key}'.");
    }

    return $row[$key];
}

/**
 * @param array<string, mixed> \
 */
/**
 * @param array<string, mixed> $row
 */
function requiredInt(array $row, string $key): int
{
    $value = $row[$key] ?? null;

    if (is_int($value)) {
        return $value;
    }

    if (is_string($value) && ctype_digit($value)) {
        return (int) $value;
    }

    throw new RuntimeException("Expected integer column '{$key}'.");
}

$pdo = GeoMasterConnection::getConnection();

$crossCountryLargeArea = fetchRequiredRow(
    $pdo,
    "SELECT COUNT(*) AS total
     FROM subdivisiones AS s
     JOIN grandes_areas AS ga ON ga.id = s.large_area_id
     WHERE s.country_code <> ga.country_code",
    'Unable to validate subdivision to large-area country consistency.'
);
assertDatabaseSame(
    0,
    requiredInt($crossCountryLargeArea, 'total'),
    'A subdivision points to a large area from another country.'
);

$crossCountrySubdivision = fetchRequiredRow(
    $pdo,
    "SELECT COUNT(*) AS total
     FROM postal_codes AS p
     JOIN subdivisiones AS s ON s.id = p.subdivision_id
     WHERE p.country_code <> s.country_code",
    'Unable to validate postal-code to subdivision country consistency.'
);
assertDatabaseSame(
    0,
    requiredInt($crossCountrySubdivision, 'total'),
    'A postal code points to a subdivision from another country.'
);

$largeAreaRow = fetchRequiredRow(
    $pdo,
    "SELECT country_code, large_area_code, name, area_type
     FROM grandes_areas
     WHERE is_active = 1
     ORDER BY country_code, large_area_code
     LIMIT 1",
    'No active large area is available for the integration test.'
);

$largeAreaService = new LargeAreaService();
$largeArea = $largeAreaService->find(
    requiredString($largeAreaRow, 'country_code'),
    requiredString($largeAreaRow, 'large_area_code')
);

if ($largeArea === null) {
    throw new RuntimeException('LargeAreaService could not resolve an existing large area.');
}

assertDatabaseSame(
    requiredString($largeAreaRow, 'name'),
    $largeArea->name,
    'LargeArea name does not match the database.'
);
assertDatabaseSame(
    requiredString($largeAreaRow, 'area_type'),
    $largeArea->area_type,
    'LargeArea type does not match the database.'
);

$subdivisionRow = fetchRequiredRow(
    $pdo,
    "SELECT
        s.country_code,
        s.subdivision_code,
        s.name AS subdivision_name,
        s.level_type AS subdivision_level_type,
        ga.large_area_code,
        ga.name AS large_area_name,
        ga.area_type AS large_area_type
     FROM subdivisiones AS s
     LEFT JOIN grandes_areas AS ga ON ga.id = s.large_area_id
     WHERE s.is_active = 1
     ORDER BY s.country_code, s.subdivision_code
     LIMIT 1",
    'No active subdivision is available for the integration test.'
);

$subdivisionService = new SubdivisionService();
$subdivision = $subdivisionService->find(
    requiredString($subdivisionRow, 'country_code'),
    requiredString($subdivisionRow, 'subdivision_code')
);

if ($subdivision === null) {
    throw new RuntimeException('SubdivisionService could not resolve an existing subdivision.');
}

assertDatabaseSame(
    requiredString($subdivisionRow, 'subdivision_name'),
    $subdivision->subdivision_name,
    'Subdivision name does not match the database.'
);
assertDatabaseSame(
    requiredString($subdivisionRow, 'subdivision_level_type'),
    $subdivision->subdivision_level_type,
    'Subdivision type does not match the database.'
);
assertDatabaseSame(
    nullableString($subdivisionRow, 'large_area_code'),
    $subdivision->large_area_code,
    'Subdivision large-area code does not match the database.'
);
assertDatabaseSame(
    nullableString($subdivisionRow, 'large_area_name'),
    $subdivision->large_area_name,
    'Subdivision large-area name does not match the database.'
);
assertDatabaseSame(
    nullableString($subdivisionRow, 'large_area_type'),
    $subdivision->large_area_type,
    'Subdivision large-area type does not match the database.'
);

$postalRow = fetchRequiredRow(
    $pdo,
    "SELECT
        p.id,
        p.state,
        p.city,
        p.neighborhood,
        s.subdivision_code,
        s.name AS subdivision_name,
        s.level_type AS subdivision_level_type,
        ga.large_area_code,
        ga.name AS large_area_name,
        ga.area_type AS large_area_type
     FROM postal_codes AS p
     JOIN subdivisiones AS s ON s.id = p.subdivision_id
     LEFT JOIN grandes_areas AS ga ON ga.id = s.large_area_id
     WHERE p.is_active = 1
     ORDER BY p.id
     LIMIT 1",
    'No active postal code with canonical subdivision is available for the integration test.'
);

$postalRepository = new PostalCodeRepository();
$postalCode = $postalRepository->findById(requiredInt($postalRow, 'id'));

if ($postalCode === null) {
    throw new RuntimeException('PostalCodeRepository could not resolve an existing postal code.');
}

assertDatabaseSame(
    nullableString($postalRow, 'state'),
    $postalCode->state,
    'Postal source state was altered by the canonical join.'
);
assertDatabaseSame(
    nullableString($postalRow, 'city'),
    $postalCode->city,
    'Postal source city was altered by the canonical join.'
);
assertDatabaseSame(
    requiredString($postalRow, 'neighborhood'),
    $postalCode->neighborhood,
    'Postal source neighborhood was altered by the canonical join.'
);
assertDatabaseSame(
    requiredString($postalRow, 'subdivision_code'),
    $postalCode->subdivision_code,
    'Postal canonical subdivision code does not match the database.'
);
assertDatabaseSame(
    requiredString($postalRow, 'subdivision_name'),
    $postalCode->subdivision_name,
    'Postal canonical subdivision name does not match the database.'
);
assertDatabaseSame(
    requiredString($postalRow, 'subdivision_level_type'),
    $postalCode->subdivision_level_type,
    'Postal canonical subdivision type does not match the database.'
);
assertDatabaseSame(
    nullableString($postalRow, 'large_area_code'),
    $postalCode->large_area_code,
    'Postal canonical large-area code does not match the database.'
);
assertDatabaseSame(
    nullableString($postalRow, 'large_area_name'),
    $postalCode->large_area_name,
    'Postal canonical large-area name does not match the database.'
);
assertDatabaseSame(
    nullableString($postalRow, 'large_area_type'),
    $postalCode->large_area_type,
    'Postal canonical large-area type does not match the database.'
);

fwrite(STDOUT, "CanonicalGeographyDatabaseTest: OK\n");
