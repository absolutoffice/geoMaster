<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use GeoMaster\Entity\Subdivision;
use GeoMaster\Repository\SubdivisionRepository;
use GeoMaster\Subdivision\SubdivisionService;

/** @param mixed $expected @param mixed $actual */
function assertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            $message
            . '\nExpected: ' . var_export($expected, true)
            . '\nActual:   ' . var_export($actual, true)
        );
    }
}

function assertTrueCondition(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function requireSubdivision(
    ?Subdivision $subdivision,
    string $message
): Subdivision {
    if ($subdivision === null) {
        throw new RuntimeException($message);
    }

    return $subdivision;
}

/**
 * @param list<list<array<string, mixed>>> $resultSets
 */
final class FakePDO extends PDO
{
    /** @var list<list<array<string, mixed>>> */
    private array $resultSets;

    /** @var list<FakePDOStatement> */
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
        $statement = new FakePDOStatement($query, $rows);
        $this->preparedStatements[] = $statement;

        return $statement;
    }
}

final class FakePDOStatement extends PDOStatement
{
    public string $query;

    /** @var array<string|int, array{value: mixed, type: int}> */
    public array $bindings = [];

    /** @var list<array<string, mixed>> */
    private array $rows;

    private int $cursor = 0;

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

    public function fetch(
        int $mode = PDO::FETCH_DEFAULT,
        int $cursorOrientation = PDO::FETCH_ORI_NEXT,
        int $cursorOffset = 0
    ): mixed {
        unset($mode, $cursorOrientation, $cursorOffset);

        if (!array_key_exists($this->cursor, $this->rows)) {
            return false;
        }

        $row = $this->rows[$this->cursor];
        $this->cursor++;

        return $row;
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

class FakeSubdivisionRepository extends SubdivisionRepository
{
    public string $lastCountryCode = '';
    public string $lastSubdivisionCode = '';

    /** @var list<Subdivision> */
    private array $countryResult;

    private ?Subdivision $findResult;

    /**
     * @param list<Subdivision> $countryResult
     */
    public function __construct(
        array $countryResult = [],
        ?Subdivision $findResult = null
    ) {
        $this->countryResult = $countryResult;
        $this->findResult = $findResult;
    }

    /** @return list<Subdivision> */
    public function findByCountry(string $countryCode): array
    {
        $this->lastCountryCode = $countryCode;
        return $this->countryResult;
    }

    public function find(
        string $countryCode,
        string $subdivisionCode
    ): ?Subdivision {
        $this->lastCountryCode = $countryCode;
        $this->lastSubdivisionCode = $subdivisionCode;
        return $this->findResult;
    }
}

/** @return array<string, mixed> */
function subdivisionRow(
    string $countryCode,
    string $subdivisionCode,
    string $name,
    string $levelType,
    ?string $largeAreaCode,
    ?string $largeAreaName,
    ?string $largeAreaType
): array {
    return [
        'country_code' => $countryCode,
        'subdivision_code' => $subdivisionCode,
        'subdivision_name' => $name,
        'subdivision_level_type' => $levelType,
        'large_area_code' => $largeAreaCode,
        'large_area_name' => $largeAreaName,
        'large_area_type' => $largeAreaType,
    ];
}

$portugalRows = [
    subdivisionRow('PT', '14', 'Bragança', 'District', 'N', 'Norte', 'Região'),
    subdivisionRow('PT', '15', 'Vila Real', 'District', 'N', 'Norte', 'Região'),
    subdivisionRow('PT', '16', 'Porto', 'District', 'N', 'Norte', 'Região'),
    subdivisionRow('PT', '17', 'Braga', 'District', 'N', 'Norte', 'Região'),
    subdivisionRow('PT', '18', 'Viana do Castelo', 'District', 'N', 'Norte', 'Região'),
];

$fakePdo = new FakePDO([
    $portugalRows,
    [
        subdivisionRow(
            'PT',
            '16',
            'Porto',
            'District',
            'N',
            'Norte',
            'Região'
        ),
    ],
    [
        subdivisionRow(
            'ES',
            '28',
            'Madrid',
            'Province',
            '13',
            'Comunidad de Madrid',
            'Comunidad autónoma'
        ),
    ],
    [
        subdivisionRow(
            'AD',
            '02',
            'Canillo',
            'Parish',
            null,
            null,
            null
        ),
    ],
    [],
    [],
]);

$repository = new SubdivisionRepository($fakePdo);

$portugal = $repository->findByCountry(' pt ');
assertSameValue(5, count($portugal), 'Portugal catalog should contain test rows.');
assertSameValue('14', $portugal[0]->subdivision_code, 'Subdivision codes must remain strings.');
assertSameValue('16', $portugal[2]->subdivision_code, 'Porto subdivision code mismatch.');
assertSameValue('Porto', $portugal[2]->subdivision_name, 'Porto subdivision name mismatch.');
assertSameValue('N', $portugal[2]->large_area_code, 'Porto large area mismatch.');

$countryStatement = $fakePdo->preparedStatements[0];
assertTrueCondition(
    str_contains($countryStatement->query, 'LEFT JOIN grandes_areas'),
    'Subdivision catalog must retain subdivisions without a large area.'
);
assertTrueCondition(
    str_contains($countryStatement->query, 's.is_active = 1'),
    'Subdivision catalog must return active subdivisions only.'
);
assertSameValue(
    'PT',
    $countryStatement->bindings[':country_code']['value'],
    'Country code should be normalized to uppercase.'
);
assertSameValue(
    PDO::PARAM_STR,
    $countryStatement->bindings[':country_code']['type'],
    'Country code must be bound as string.'
);

$porto = requireSubdivision(
    $repository->find('PT', '16'),
    'PT/16 should resolve in the test fixture.'
);
assertSameValue('16', $porto->subdivision_code, 'PT/16 code mismatch.');
assertSameValue('Porto', $porto->subdivision_name, 'PT/16 name mismatch.');
assertSameValue('District', $porto->subdivision_level_type, 'PT/16 level type mismatch.');
assertSameValue('N', $porto->large_area_code, 'PT/16 large area code mismatch.');
assertSameValue('Norte', $porto->large_area_name, 'PT/16 large area name mismatch.');
assertSameValue('Região', $porto->large_area_type, 'PT/16 large area type mismatch.');

$spain = requireSubdivision(
    $repository->find('ES', '28'),
    'ES/28 should resolve in the test fixture.'
);
assertSameValue('Madrid', $spain->subdivision_name, 'ES/28 name mismatch.');
assertSameValue('Province', $spain->subdivision_level_type, 'ES/28 level type mismatch.');
assertSameValue('13', $spain->large_area_code, 'ES/28 large area code mismatch.');
assertSameValue('Comunidad de Madrid', $spain->large_area_name, 'ES/28 large area name mismatch.');
assertSameValue('Comunidad autónoma', $spain->large_area_type, 'ES/28 large area type mismatch.');

$andorra = requireSubdivision(
    $repository->find('AD', '02'),
    'AD/01 should resolve in the test fixture.'
);
assertSameValue('02', $andorra->subdivision_code, 'Leading zero must be preserved.');
assertSameValue(null, $andorra->large_area_code, 'Andorra should allow null large area code.');
assertSameValue(null, $andorra->large_area_name, 'Andorra should allow null large area name.');
assertSameValue(null, $andorra->large_area_type, 'Andorra should allow null large area type.');

$findStatement = $fakePdo->preparedStatements[3];
assertSameValue(
    '02',
    $findStatement->bindings[':subdivision_code']['value'],
    'Subdivision code binding must preserve leading zeroes.'
);
assertSameValue(
    PDO::PARAM_STR,
    $findStatement->bindings[':subdivision_code']['type'],
    'Subdivision code must be bound as string.'
);
assertTrueCondition(
    str_contains($findStatement->query, 's.is_active = 1'),
    'Subdivision lookup must reject inactive subdivisions.'
);

assertSameValue(
    null,
    $repository->find('PT', 'ZZ'),
    'Unknown subdivision should return null.'
);

assertSameValue(
    [],
    $repository->findByCountry('ZZ'),
    'Unknown country should return an empty catalog.'
);

assertSameValue(
    null,
    $repository->find('AD', '01'),
    'AD/01 must not resolve after ISO 3166-2 migration.'
);
$andorraFixture = new Subdivision();
$andorraFixture->country_code = 'AD';
$andorraFixture->subdivision_code = '02';
$andorraFixture->subdivision_name = 'Canillo';
$andorraFixture->subdivision_level_type = 'Parish';

$serviceRepository = new FakeSubdivisionRepository(
    $portugal,
    $andorraFixture
);
$service = new SubdivisionService($serviceRepository);

$serviceCatalog = $service->getByCountry(' pt ');
assertSameValue('PT', $serviceRepository->lastCountryCode, 'Service should normalize country code.');
assertSameValue(5, count($serviceCatalog), 'Service should expose repository catalog.');

$serviceAndorra = requireSubdivision(
    $service->find(' ad ', ' 02 '),
    'Service should return repository result.'
);
assertSameValue('AD', $serviceRepository->lastCountryCode, 'Service find should normalize country code.');
assertSameValue('02', $serviceRepository->lastSubdivisionCode, 'Service must preserve subdivision code as string.');
assertSameValue('02', $serviceAndorra->subdivision_code, 'Service must preserve leading zeroes.');

assertSameValue([], $service->getByCountry('   '), 'Empty country should return empty catalog.');
assertSameValue(null, $service->find('', '16'), 'Empty country should return null.');
assertSameValue(null, $service->find('PT', ''), 'Empty subdivision code should return null.');

fwrite(STDOUT, "SubdivisionCatalogTest: OK\n");
