<?php
/**
 * EFindIt - API Search Endpoint
 * Search reports by various criteria.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$searchInput = $_GET['q'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(1, min((int)($_GET['per_page'] ?? DEFAULT_PAGE_SIZE), MAX_PAGE_SIZE));
$offset = ($page - 1) * $perPage;

$user = currentUser();
if (($user['role'] ?? '') === 'teacher') {
    $teacherId = (int)($user['id'] ?? 0);
    $reports = $reportModel->getAllForTeacher($teacherId, $search, $perPage, $offset);
    $total = $reportModel->countForTeacher($teacherId, $search);
} elseif (($user['role'] ?? '') === 'admin') {
    $reports = $reportModel->getAll($search, 'id DESC', $perPage, $offset);
    $total = $reportModel->count($search);
} else {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}
$pagination = paginate($page, $perPage, $total);

echo json_encode([
    'items' => $reports,
    'total' => $total,
    'page' => $pagination['page'],
    'pages' => $pagination['total_pages'],
    'per_page' => $pagination['per_page'],
    'query' => $search
]);
