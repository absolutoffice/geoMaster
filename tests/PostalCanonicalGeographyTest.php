<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use GeoMaster\Repository\PostalCodeRepository;

/** @param mixed $expected @param mixed $actual */
function assertPostalSame(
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

function assertPostalTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/**
 * @param list<list<array<string, mixed>>> $resultSets
 */
final class PostalFakePDO extends PDO
{
    /** @var list<list<array<string, mixed>>> */
    private array $resultSets;

    /** @var list<PostalFakePDOStatement> */
    public array $preparedStatements = [];

    /**
     * @param list<list<array<string, mixed>>> $resultSets
     */
    public function __construct(array $resultSets)
    {
        $this->resultSets = $resultSets;
    }

    /** @param array<array-key, mixed> $options */
    public function prepare(
        string $query,
        array $options = []
    ): PDOStatement {
        unset($options);

        $rows = array_shift($this->resultSets) ?? [];
        $statement = new PostalFakePDOStatement($query, $rows);
        $this->preparedStatements[] = $statement;

        return $statement;
    }
}

final class PostalFakePDOStatement extends PDOStatement
{
    public string $query;

    /** @var array<string|int, array{value: mixed, type: int}> */
    public array $bindings = [];

    /** @var list<array<string, mixed>> */
    private array $rows;

    /**
     * @param list<array<string, mixed>> $rows
     */
    public function __construct(string $query, array $rows)
    {
        $this->query = $query;
        $this->rows = $rows;
    }

    public function bindValue(
        string|int $param,
        mixed $value,
        int $type = PDO::PARAM_STR
    ): bool {
        $this->bindings[$param] = [
            'value' => $value,
            'type' => $type,
        ];

        return true;
    }

    /** @param array<string, mixed>|null $params */
    public function execute(?array $params = null): bool
    {
        unset($params);
        return true;
    }

    /** @return list<array<string, mixed>> */
    public function fetchAll(
        int $mode = PDO::FETCH_DEFAULT,
        mixed ...$args
    ): array {
        unset($mode, $args);
        return $this->rows;
    }
}

/** @return array<string, mixed> */
function postalRow(
    int $id,
    string $countryCode,
    string $cp,
    string $neighborhood,
    ?string $city,
    ?string $state,
    ?int $subdivisionId,
    ?string $subdivisionCode,
    ?string $subdivisionName,
    ?string $subdivisionLevelType,
    ?string $largeAreaCode,
    ?string $largeAreaName,
    ?string $largeAreaType
): array {
    return [
        'id' => $id,
        'country_code' => $countryCode,
        'cp' => $cp,
        'neighborhood' => $neighborhood,
        'city' => $city,
        'state' => $state,
        'subdivision_id' => $subdivisionId,
        'normalized_locality' => null,
        'is_active' => '1',
        'created_at' => '2026-10-05 00:00:00',
        'updated_at' => '2026-10-05 00:00:00',
        'subdivision_code' => $subdivisionCode,
        'subdivision_name' => $subdivisionName,
        'subdivision_level_type' => $subdivisionLevelType,
        'large_area_code' => $largeAreaCode,
        'large_area_name' => $largeAreaName,
        'large_area_type' => $largeAreaType,
    ];
}

$fakePdo = new PostalFakePDO([
    [
        postalRow(
            1001,
            'ES',
            '28001',
            'Recoletos',
            'Madrid',
            'Madrid',
            28,
            '28',
            'Madrid',
            'Provincia',
            '13',
            'Comunidad de Madrid',
            'Comunidad autónoma'
        ),
    ],
    [
        postalRow(
            1002,
            'AD',
            'AD100',
            'Canillo',
            'Canillo',
            'Canillo',
            101,
            '01',
            'Canillo',
            'Parròquia',
            null,
            null,
            null
        ),
    ],
]);

/**
 * Builds a PostalCodeRepository with a test PDO without invoking the
 * production constructor, which intentionally obtains the GeoMaster
 * connection from GeoMasterConnection.
 */
function postalRepositoryForTest(PDO $connection): PostalCodeRepository
{
    $reflection = new ReflectionClass(PostalCodeRepository::class);
    $repository = $reflection->newInstanceWithoutConstructor();

    $connProperty = $reflection->getProperty('conn');
    $connProperty->setValue($repository, $connection);

    return $repository;
}

$repository = postalRepositoryForTest($fakePdo);

$spain = $repository->findByCp('ES', '28001');
assertPostalSame(1, count($spain), 'ES/28001 fixture should return one row.');

$madrid = $spain[0];

// Source postal data must remain untouched.
assertPostalSame('Madrid', $madrid->state, 'Postal state must be preserved from the source.');
assertPostalSame('Madrid', $madrid->city, 'Postal city must be preserved from the source.');
assertPostalSame('Recoletos', $madrid->neighborhood, 'Postal neighborhood must be preserved from the source.');

// Canonical geography is added in parallel to the source data.
assertPostalSame(28, $madrid->subdivision_id, 'Canonical subdivision relation must be retained.');
assertPostalSame('28', $madrid->subdivision_code, 'Canonical subdivision code mismatch.');
assertPostalSame('Madrid', $madrid->subdivision_name, 'Canonical subdivision name mismatch.');
assertPostalSame('Provincia', $madrid->subdivision_level_type, 'Canonical subdivision type mismatch.');
assertPostalSame('13', $madrid->large_area_code, 'Canonical large-area code mismatch.');
assertPostalSame('Comunidad de Madrid', $madrid->large_area_name, 'Canonical large-area name mismatch.');
assertPostalSame('Comunidad autónoma', $madrid->large_area_type, 'Canonical large-area type mismatch.');

$spainStatement = $fakePdo->preparedStatements[0];
assertPostalTrue(
    str_contains($spainStatement->query, 'ON s.id = p.subdivision_id'),
    'Postal lookup must resolve the canonical subdivision through subdivision_id.'
);
assertPostalTrue(
    str_contains($spainStatement->query, 'ON ga.id = s.large_area_id'),
    'Postal lookup must resolve the parent large area through large_area_id.'
);
assertPostalTrue(
    str_contains($spainStatement->query, 'p.*'),
    'Postal lookup must keep the original postal row, including state.'
);

$andorra = $repository->findByCp('AD', 'AD100');
assertPostalSame(1, count($andorra), 'AD/AD100 fixture should return one row.');
assertPostalSame('01', $andorra[0]->subdivision_code, 'Leading zero in subdivision code must be preserved.');
assertPostalSame(null, $andorra[0]->large_area_code, 'A subdivision may legitimately have no parent large area.');
assertPostalSame(null, $andorra[0]->large_area_name, 'Missing parent large-area name must remain null.');
assertPostalSame(null, $andorra[0]->large_area_type, 'Missing parent large-area type must remain null.');

fwrite(STDOUT, "PostalCanonicalGeographyTest: OK\n");
