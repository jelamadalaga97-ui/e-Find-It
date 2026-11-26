<?php
declare(strict_types=1);

/**
 * EFindIt - Admin Entry Point
 * Redirects /admin/ to the admin dashboard.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

header('Location: ' . APP_URL . '/admin/dashboard.php');
exit;
