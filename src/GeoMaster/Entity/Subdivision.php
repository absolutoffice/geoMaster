<?php

declare(strict_types=1);

namespace GeoMaster\Entity;

/**
 * Public representation of an administrative subdivision in GeoMaster.
 *
 * The public identity of a subdivision is the pair
 * country_code + subdivision_code. Internal database identifiers are
 * intentionally not exposed by this entity.
 *
 * @package GeoMaster\Entity
 */
class Subdivision
{
    /** ISO 3166-1 alpha-2 country code. */
    public string $country_code;

    /**
     * Public subdivision code.
     *
     * This value is always a string because leading zeroes and
     * alphanumeric codes are significant (for example: "01", "28", "AB").
     */
    public string $subdivision_code;

    /** Public canonical subdivision name. */
    public string $subdivision_name;

    /** Administrative subdivision type (for example Province or District). */
    public string $subdivision_level_type;

    /** Public code of the parent large area, when one exists. */
    public ?string $large_area_code = null;

    /** Public name of the parent large area, when one exists. */
    public ?string $large_area_name = null;

    /** Type of the parent large area, when one exists. */
    public ?string $large_area_type = null;
}
