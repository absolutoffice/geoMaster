<?php

declare(strict_types=1);

namespace GeoMaster\Subdivision;

use GeoMaster\Entity\Subdivision;
use GeoMaster\Repository\SubdivisionRepository;

/**
 * Public GeoMaster service for administrative subdivision catalog queries.
 *
 * @package GeoMaster\Subdivision
 */
class SubdivisionService
{
    private SubdivisionRepository $subdivisionRepository;

    /**
     * @param SubdivisionRepository|null $subdivisionRepository Optional
     *        repository, primarily for tests.
     */
    public function __construct(
        ?SubdivisionRepository $subdivisionRepository = null
    ) {
        $this->subdivisionRepository =
            $subdivisionRepository ?? new SubdivisionRepository();
    }

    /**
     * Returns the active subdivision catalog for a country.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     *
     * @return list<Subdivision>
     */
    public function getByCountry(string $countryCode): array
    {
        $countryCode = strtoupper(trim($countryCode));

        if ($countryCode === '') {
            return [];
        }

        return $this->subdivisionRepository->findByCountry(
            $countryCode
        );
    }

    /**
     * Resolves one active subdivision by country and subdivision code.
     *
     * The subdivision code remains a string. It is never converted to an
     * integer because leading zeroes and alphanumeric values are significant.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param string $subdivisionCode Public subdivision code.
     */
    public function find(
        string $countryCode,
        string $subdivisionCode
    ): ?Subdivision {
        $countryCode = strtoupper(trim($countryCode));
        $subdivisionCode = trim($subdivisionCode);

        if (
            $countryCode === ''
            || $subdivisionCode === ''
        ) {
            return null;
        }

        return $this->subdivisionRepository->find(
            $countryCode,
            $subdivisionCode
        );
    }
}
