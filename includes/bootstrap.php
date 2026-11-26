<?php
/**
 * EFindIt - Bootstrap
 * Include this file at the top of every PHP page.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// Class autoloader (maps class names to files in classes/)
spl_autoload_register(function ($class) {
    $classMap = [
        'User' => __DIR__ . '/../classes/User.php',
        'Report' => __DIR__ . '/../classes/Report.php',
        'RetrievalLog' => __DIR__ . '/../classes/RetrievalLog.php',
        'EmailService' => __DIR__ . '/../classes/EmailService.php',
    ];

    if (isset($classMap[$class])) {
        require_once $classMap[$class];
    }
});

// Global model objects
$userModel = new User();
$reportModel = new Report();
$retrievalLogModel = new RetrievalLog();

// Generate CSRF token for forms
$csrfToken = generateCsrfToken();
