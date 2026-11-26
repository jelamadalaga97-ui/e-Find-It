<?php
/**
 * EFindIt - Admin Check Email Availability
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$email = sanitize($_GET['email'] ?? '');
$excludeId = (int)($_GET['exclude_id'] ?? 0);

if (!$email) {
    echo json_encode(['available' => true, 'message' => '']);
    exit;
}

// Basic email format validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['available' => false, 'message' => 'Invalid email format']);
    exit;
}

$exists = $userModel->emailExists($email, $excludeId > 0 ? $excludeId : null);

echo json_encode([
    'available' => !$exists,
    'message' => $exists ? 'That email address is already registered' : 'Email is available'
]);