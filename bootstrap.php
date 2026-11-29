<?php
declare(strict_types=1);

/**
 * Bootstrap utilities for GeoMaster static analysis and tooling.
 *
 * This file contains helper functions used during development and static
 * analysis. It must remain independent from runtime configuration, database
 * connections, environment variables and other application side effects.
 *
 * @package GeoMaster
 * @author  dc
 * @version 1.0.0
 * @created 2026.08.05
 * @since   1.0.0
 * @modified
 */

/**
 * Searches upwards through the directory tree for a given relative path.
 *
 * Starting from the specified directory, the function checks the current
 * directory and then each parent directory until the requested path is found
 * or the filesystem root is reached.
 *
 * The returned path is resolved using realpath(), so the result is always
 * an absolute canonical path.
 *
 * @param string $startDir   Directory from which the upward search starts.
 * @param string $pathToFind Relative file or directory path to locate.
 *
 * @return string Absolute canonical path to the located file or directory.
 *
 * @throws RuntimeException If the start directory cannot be resolved.
 * @throws RuntimeException If the requested path cannot be found.
 */
function geoMasterFindUpwards(string $startDir, string $pathToFind): string
{
    $dir = realpath($startDir);

    if ($dir === false) {
        throw new RuntimeException("Invalid start directory: {$startDir}");
    }

    while (true) {
        $candidate = $dir . DIRECTORY_SEPARATOR . $pathToFind;

        if (file_exists($candidate)) {
            $resolved = realpath($candidate);

            if ($resolved !== false) {
                return $resolved;
            }
        }

        $parent = dirname($dir);

        if ($parent === $dir) {
            break;
        }

        $dir = $parent;
    }

    throw new RuntimeException(
        "Path '{$pathToFind}' not found starting from '{$startDir}'"
    );
}