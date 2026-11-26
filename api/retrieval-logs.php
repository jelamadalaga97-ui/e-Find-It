<?php
/**
 * EFindIt - API Retrieval Logs Endpoint
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min((int)($_GET['per_page'] ?? DEFAULT_PAGE_SIZE), MAX_PAGE_SIZE));
    $offset = ($page - 1) * $perPage;

    $user = currentUser();
    if (($user['role'] ?? '') === 'teacher') {
        $userId = (int)$user['id'];
        $logs = $retrievalLogModel->getAllByUserId($userId, $perPage, $offset);
        $total = $retrievalLogModel->countByUserId($userId);
    } elseif (($user['role'] ?? '') === 'admin') {
        $logs = $retrievalLogModel->getAll($perPage, $offset);
        $total = $retrievalLogModel->count();
    } else {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }
    $pagination = paginate($page, $perPage, $total);
    
    echo json_encode([
        'items' => $logs,
        'total' => $total,
        'page' => $pagination['page'],
        'pages' => $pagination['total_pages'],
        'per_page' => $pagination['per_page']
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
