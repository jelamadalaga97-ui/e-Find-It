<?php
/**
 * EFindIt - API Stats Endpoint
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = currentUser();
    if (($user['role'] ?? '') === 'teacher') {
        $stats = $reportModel->getStats('user_id = ?', [(int)($user['id'] ?? 0)]);
    } elseif (($user['role'] ?? '') === 'admin') {
        $stats = $reportModel->getStats();
    } else {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }

    echo json_encode($stats);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
