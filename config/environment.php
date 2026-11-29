<?php

declare(strict_types=1);

/**
 * GeoMaster environment loader.
 *
 * Loads Composer, filesystem helpers and the environment configuration.
 *
 * @package GeoMaster\Config
 */

use Dotenv\Dotenv;

require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/paths.php';

$autoloadPath = geoMasterFindUpwards(
    dirname(__DIR__),
    'vendor/autoload.php'
);

require_once $autoloadPath;

$envPath = geoMasterFindUpwards(
    dirname(__DIR__),
    GEOMASTER_ENV_PATH
);

$dotenv = Dotenv::createImmutable($envPath);
$dotenv->load();