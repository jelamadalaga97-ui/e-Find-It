<?php
/**
 * EFindIt - Dashboard Router
 * Redirect authenticated users to the correct dashboard based on their role.
 */

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

$user = currentUser();

if ($user && $user['role'] === 'admin') {
    header('Location: ' . APP_URL . '/admin/dashboard.php');
    exit;
}

if ($user && $user['role'] === 'teacher') {
    header('Location: ' . APP_URL . '/teacher/dashboard.php');
    exit;
}

// Fallback for any other role
header('Location: ' . APP_URL . '/unauthorized.php');
exit;
