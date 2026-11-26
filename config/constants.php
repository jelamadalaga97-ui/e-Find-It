<?php
/**
 * EFindIt - Application Constants
 * Defines BASE_URL and other shared constants used across the system.
 */

// Ensure database.php (which defines APP_URL, APP_NAME, etc.) is loaded.
if (!defined('APP_URL')) {
    require_once __DIR__ . '/database.php';
}

/**
 * BASE_URL - Application base URL (with trailing slash).
 * Used by the global sidebar for building asset URLs and module links.
 *
 * Example: https://example.com/
 */
if (!defined('BASE_URL')) {
    define('BASE_URL', rtrim(APP_URL, '/') . '/');
}
