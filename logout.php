<?php
/**
 * EFindIt - Logout
 * Destroys the session and returns the user to the landing page.
 */

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Invalid logout request.');
}

logoutUser();

header('Location: ' . APP_URL . '/index.php');
exit;
