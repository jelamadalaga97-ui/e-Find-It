<?php
/**
 * EFindIt - Start Retrieval
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    redirectWithFlash(APP_URL . '/dashboard.php', 'danger', 'Invalid CSRF token');
}

$reportId = isset($_POST['report_id']) && $_POST['report_id'] ? (int)$_POST['report_id'] : null;
$requested = sanitize($_POST['requested_report'] ?? '');

if ($reportId !== null) {
    $report = $reportModel->findById($reportId);
    if (!$report) {
        redirectWithFlash(APP_URL . '/dashboard.php', 'danger', 'Report not found.');
    }
    $user = currentUser();
    if (($user['role'] ?? '') === 'teacher' && !teacherOwnsReport($report, $user)) {
        http_response_code(403);
        exit('Access denied.');
    }
}

if (!$requested) {
    $requested = 'Unspecified report';
}

$logId = $retrievalLogModel->create($reportId, $requested, $_SESSION['user_id'] ?? null);

header('Location: ' . APP_URL . '/retrieval/finish.php?id=' . $logId);
exit;
