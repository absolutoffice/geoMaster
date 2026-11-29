<?php

declare(strict_types=1);

/**
 * GeoMaster filesystem path configuration.
 *
 * Defines configurable search patterns used to locate external
 * directories required by examples and development tools.
 *
 * @package GeoMaster\Config
 */

/**
 * Directory pattern used to locate the private environment folder.
 *
 * The directory is searched upwards from the caller's starting
 * location using geoMasterFindUpwards().
 */
const GEOMASTER_ENV_PATH = '.private/geoMaster';