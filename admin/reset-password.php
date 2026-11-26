<?php
declare(strict_types=1);

/**
 * EFindIt - Admin Reset Password
 * Securely reset a teacher's password via AJAX with CSRF protection.
 * Accepts a custom temporary password or auto-generates one if left empty.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($isAjax) {
    header('Content-Type: application/json');
}

/**
 * Generate a cryptographically secure random password.
 */
function generateSecurePassword(int $length = 12): string {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $password;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
    }
    header('Location: ' . APP_URL . '/admin/users.php');
    exit;
}

// CSRF protection
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    if ($isAjax) {
        jsonResponse(['success' => false, 'message' => 'Invalid CSRF token.'], 403);
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'Invalid CSRF token.');
}

$userId = (int)($_POST['user_id'] ?? 0);

if (!$userId) {
    if ($isAjax) {
        jsonResponse(['success' => false, 'message' => 'Invalid user ID.'], 400);
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'Invalid user ID.');
}

// Prevent self-reset
if ($userId === (int)($_SESSION['user_id'] ?? 0)) {
    if ($isAjax) {
        jsonResponse(['success' => false, 'message' => 'You cannot reset your own account password.'], 403);
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'You cannot reset your own account password.');
}

$user = $userModel->findById($userId);

if (!$user) {
    if ($isAjax) {
        jsonResponse(['success' => false, 'message' => 'User not found.'], 404);
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'User not found.');
}

if ($user['role'] === 'admin') {
    if ($isAjax) {
        jsonResponse(['success' => false, 'message' => 'Administrator accounts cannot have passwords reset.']);
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'Administrator accounts cannot have passwords reset.');
}

$newPassword = trim($_POST['new_password'] ?? '');
$wasGenerated = false;

// Auto-generate a secure temporary password if none was provided
if ($newPassword === '') {
    $newPassword = generateSecurePassword(12);
    $wasGenerated = true;
}

if (strlen($newPassword) < 8) {
    if ($isAjax) {
        jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters.']);
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'Password must be at least 8 characters.');
}

$userModel->updatePassword($userId, $newPassword);

if ($isAjax) {
    jsonResponse([
        'success' => true,
        'message' => 'Password reset successfully.',
        'generated_password' => $wasGenerated ? $newPassword : null
    ]);
}

redirectWithFlash(APP_URL . '/admin/users.php', 'success', 'Password reset successfully.');
