<?php
/**
 * EFindIt - Admin Deactivate / Activate User
 * Toggles a teacher account's status between active and inactive.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($isAjax) {
    header('Content-Type: application/json');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
        exit;
    }
    header('Location: ' . APP_URL . '/admin/users.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'Invalid CSRF token');
}

$userId = (int)($_POST['user_id'] ?? 0);

if (!$userId) {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit;
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'Invalid user ID');
}

if ($userId === ($_SESSION['user_id'] ?? 0)) {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'You cannot modify your own account']);
        exit;
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'You cannot modify your own account');
}

$user = $userModel->findById($userId);

if (!$user) {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'User not found');
}

if ($user['role'] === 'admin') {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'Administrator accounts cannot be modified']);
        exit;
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'Administrator accounts cannot be modified');
}

$currentStatus = strtolower($user['status'] ?? 'active');

if ($currentStatus === 'inactive') {
    $userModel->activate($userId);
    $message = 'Teacher account activated successfully.';
    $newStatus = 'active';
} else {
    $userModel->deactivate($userId);
    $message = 'Teacher account deactivated successfully.';
    $newStatus = 'inactive';
}

if ($isAjax) {
    echo json_encode([
        'success' => true,
        'message' => $message,
        'new_status' => $newStatus
    ]);
    exit;
}

redirectWithFlash(APP_URL . '/admin/users.php', 'success', $message);
