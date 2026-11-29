<?php

declare(strict_types=1);

namespace GeoMaster\Entity;

/**
 * Public representation of a GeoMaster large geographic area.
 *
 * The public identity of a large area is the pair
 * country_code + large_area_code. Internal database identifiers are
 * intentionally not exposed by this entity.
 *
 * @package GeoMaster\Entity
 */
class LargeArea
{
    /** ISO 3166-1 alpha-2 country code. */
    public string $country_code;

    /**
     * Public large-area code.
     *
     * This value is always a string because leading zeroes and
     * alphanumeric codes are significant.
     */
    public string $large_area_code;

    /** Public canonical large-area name. */
    public string $name;

    /** Large-area type defined by GeoMaster. */
    public string $area_type;
}
