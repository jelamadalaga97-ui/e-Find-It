<?php
/**
 * EFindIt - Admin Check Username Availability
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

 $username = sanitize($_GET['username'] ?? '');
 $excludeId = (int)($_GET['exclude_id'] ?? 0);
 
 if (!$username || strlen($username) < 3) {
     echo json_encode(['available' => false, 'message' => 'Username too short']);
     exit;
 }
 
 if (!preg_match('/^[A-Za-z0-9_]+$/', $username)) {
     echo json_encode(['available' => false, 'message' => 'Invalid username format']);
     exit;
 }
 
 $exists = $userModel->usernameExists($username, $excludeId > 0 ? $excludeId : null);
 
echo json_encode([
    'available' => !$exists,
    'message' => $exists ? 'That username already exists' : 'Username is available'
]);
