<?php

declare(strict_types=1);

namespace GeoMaster\LargeArea;

use GeoMaster\Entity\LargeArea;
use GeoMaster\Repository\LargeAreaRepository;

/**
 * Public GeoMaster service for large-area catalog queries.
 *
 * @package GeoMaster\LargeArea
 */
class LargeAreaService
{
    private LargeAreaRepository $largeAreaRepository;

    /**
     * @param LargeAreaRepository|null $largeAreaRepository Optional
     *        repository, primarily for tests.
     */
    public function __construct(
        ?LargeAreaRepository $largeAreaRepository = null
    ) {
        $this->largeAreaRepository =
            $largeAreaRepository ?? new LargeAreaRepository();
    }

    /**
     * Returns the active large-area catalog for a country.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     *
     * @return list<LargeArea>
     */
    public function getByCountry(string $countryCode): array
    {
        $countryCode = strtoupper(trim($countryCode));

        if ($countryCode === '') {
            return [];
        }

        return $this->largeAreaRepository->findByCountry($countryCode);
    }

    /**
     * Resolves one active large area by country and public code.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $largeAreaCode Public large-area code.
     */
    public function find(
        string $countryCode,
        string $largeAreaCode
    ): ?LargeArea {
        $countryCode = strtoupper(trim($countryCode));
        $largeAreaCode = trim($largeAreaCode);

        if ($countryCode === '' || $largeAreaCode === '') {
            return null;
        }

        return $this->largeAreaRepository->find(
            $countryCode,
            $largeAreaCode
        );
    }
}
