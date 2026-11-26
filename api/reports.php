<?php
/**
 * EFindIt - API Reports Endpoint
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $currentUser = currentUser();
    $isTeacherUser = ($currentUser['role'] ?? '') === 'teacher';
    if (!$isTeacherUser && ($currentUser['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }

    // Check if specific report requested
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $report = $reportModel->findById($id);
        
        if (!$report) {
            http_response_code(404);
            echo json_encode(['error' => 'Report not found']);
            exit;
        }

        if ($isTeacherUser && !teacherOwnsReport($report, $currentUser)) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            exit;
        }

        echo json_encode($report);
        exit;
    }
    
    // List reports with pagination and search
    $searchInput = $_GET['q'] ?? '';
    $search = is_string($searchInput) ? trim($searchInput) : '';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min((int)($_GET['per_page'] ?? DEFAULT_PAGE_SIZE), MAX_PAGE_SIZE));
    $offset = ($page - 1) * $perPage;

    if ($isTeacherUser) {
        $teacherId = (int)($currentUser['id'] ?? 0);
        $reports = $reportModel->getAllForTeacher($teacherId, $search, $perPage, $offset);
        $total = $reportModel->countForTeacher($teacherId, $search);
    } else {
        $reports = $reportModel->getAll($search, 'id DESC', $perPage, $offset);
        $total = $reportModel->count($search);
    }
    $pagination = paginate($page, $perPage, $total);
    
    echo json_encode([
        'items' => $reports,
        'total' => $total,
        'page' => $pagination['page'],
        'pages' => $pagination['total_pages'],
        'per_page' => $pagination['per_page']
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
