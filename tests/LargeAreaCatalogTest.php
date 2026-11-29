<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use GeoMaster\Entity\LargeArea;
use GeoMaster\LargeArea\LargeAreaService;
use GeoMaster\Repository\LargeAreaRepository;

/** @param mixed $expected @param mixed $actual */
function assertLargeAreaSame(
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

function assertLargeAreaTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function requireLargeArea(
    ?LargeArea $largeArea,
    string $message
): LargeArea {
    if ($largeArea === null) {
        throw new RuntimeException($message);
    }

    return $largeArea;
}

/**
 * @param list<list<array<string, mixed>>> $resultSets
 */
final class LargeAreaFakePDO extends PDO
{
    /** @var list<list<array<string, mixed>>> */
    private array $resultSets;

    /** @var list<LargeAreaFakePDOStatement> */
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
        $statement = new LargeAreaFakePDOStatement($query, $rows);
        $this->preparedStatements[] = $statement;

        return $statement;
    }
}

final class LargeAreaFakePDOStatement extends PDOStatement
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

class FakeLargeAreaRepository extends LargeAreaRepository
{
    public string $lastCountryCode = '';
    public string $lastLargeAreaCode = '';

    /** @var list<LargeArea> */
    private array $countryResult;

    private ?LargeArea $findResult;

    /**
     * @param list<LargeArea> $countryResult
     */
    public function __construct(
        array $countryResult = [],
        ?LargeArea $findResult = null
    ) {
        $this->countryResult = $countryResult;
        $this->findResult = $findResult;
    }

    /** @return list<LargeArea> */
    public function findByCountry(string $countryCode): array
    {
        $this->lastCountryCode = $countryCode;
        return $this->countryResult;
    }

    public function find(
        string $countryCode,
        string $largeAreaCode
    ): ?LargeArea {
        $this->lastCountryCode = $countryCode;
        $this->lastLargeAreaCode = $largeAreaCode;
        return $this->findResult;
    }
}

/** @return array<string, mixed> */
function largeAreaRow(
    string $countryCode,
    string $largeAreaCode,
    string $name,
    string $areaType
): array {
    return [
        'country_code' => $countryCode,
        'large_area_code' => $largeAreaCode,
        'name' => $name,
        'area_type' => $areaType,
    ];
}

$spainRows = [
    largeAreaRow('ES', '01', 'Andalucía', 'Comunidad autónoma'),
    largeAreaRow('ES', '13', 'Comunidad de Madrid', 'Comunidad autónoma'),
];

$fakePdo = new LargeAreaFakePDO([
    $spainRows,
    [
        largeAreaRow(
            'ES',
            '13',
            'Comunidad de Madrid',
            'Comunidad autónoma'
        ),
    ],
    [],
]);

$repository = new LargeAreaRepository($fakePdo);

$spain = $repository->findByCountry(' es ');
assertLargeAreaSame(2, count($spain), 'Spain large-area catalog mismatch.');
assertLargeAreaSame('01', $spain[0]->large_area_code, 'Large-area code must remain a string.');
assertLargeAreaSame('Andalucía', $spain[0]->name, 'Large-area name mismatch.');
assertLargeAreaTrue(
    !property_exists($spain[0], 'id'),
    'LargeArea must not expose its internal database id.'
);

$countryStatement = $fakePdo->preparedStatements[0];
assertLargeAreaTrue(
    str_contains($countryStatement->query, 'ga.is_active = 1'),
    'Large-area catalog must return active areas only.'
);
assertLargeAreaSame(
    'ES',
    $countryStatement->bindings[':country_code']['value'],
    'Country code should be normalized to uppercase.'
);
assertLargeAreaSame(
    PDO::PARAM_STR,
    $countryStatement->bindings[':country_code']['type'],
    'Country code must be bound as string.'
);

$madrid = requireLargeArea(
    $repository->find('ES', '13'),
    'ES/13 should resolve in the test fixture.'
);
assertLargeAreaSame('ES', $madrid->country_code, 'ES/13 country mismatch.');
assertLargeAreaSame('13', $madrid->large_area_code, 'ES/13 code mismatch.');
assertLargeAreaSame(
    'Comunidad de Madrid',
    $madrid->name,
    'ES/13 name mismatch.'
);
assertLargeAreaSame(
    'Comunidad autónoma',
    $madrid->area_type,
    'ES/13 area type mismatch.'
);

$findStatement = $fakePdo->preparedStatements[1];
assertLargeAreaSame(
    '13',
    $findStatement->bindings[':large_area_code']['value'],
    'Large-area code binding must preserve string identity.'
);
assertLargeAreaSame(
    PDO::PARAM_STR,
    $findStatement->bindings[':large_area_code']['type'],
    'Large-area code must be bound as string.'
);

assertLargeAreaSame(
    null,
    $repository->find('ES', 'ZZ'),
    'Unknown large area should return null.'
);

$madridFixture = new LargeArea();
$madridFixture->country_code = 'ES';
$madridFixture->large_area_code = '13';
$madridFixture->name = 'Comunidad de Madrid';
$madridFixture->area_type = 'Comunidad autónoma';

$serviceRepository = new FakeLargeAreaRepository(
    [$madridFixture],
    $madridFixture
);
$service = new LargeAreaService($serviceRepository);

$serviceCatalog = $service->getByCountry(' es ');
assertLargeAreaSame(
    'ES',
    $serviceRepository->lastCountryCode,
    'Service should normalize country code.'
);
assertLargeAreaSame(1, count($serviceCatalog), 'Service catalog mismatch.');

$serviceMadrid = requireLargeArea(
    $service->find(' es ', ' 13 '),
    'Service should return repository result.'
);
assertLargeAreaSame(
    '13',
    $serviceRepository->lastLargeAreaCode,
    'Service should trim the large-area code.'
);
assertLargeAreaSame('13', $serviceMadrid->large_area_code, 'Service code mismatch.');

assertLargeAreaSame(
    [],
    $service->getByCountry('   '),
    'Empty country should return an empty catalog.'
);
assertLargeAreaSame(
    null,
    $service->find('ES', '   '),
    'Empty large-area code should return null.'
);

fwrite(STDOUT, "LargeAreaCatalogTest: OK\n");
