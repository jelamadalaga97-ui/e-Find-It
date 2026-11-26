<?php
/**
 * EFindIt - Delete Report
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (isLoggedIn() && isAdmin()) {
        header('Location: ' . APP_URL . '/admin/dashboard.php');
    } else {
        header('Location: ' . APP_URL . '/dashboard.php');
    }
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    redirectWithFlash(APP_URL . '/admin/dashboard.php', 'danger', 'Invalid CSRF token');
}

$reportId = (int)($_POST['report_id'] ?? 0);

if (!$reportId) {
    redirectWithFlash(APP_URL . '/admin/dashboard.php', 'danger', 'Invalid report ID');
}

// Check if admin
if (!isAdmin()) {
    redirectWithFlash(APP_URL . '/unauthorized.php', 'danger', 'Administrator access required');
}

$report = $reportModel->findById($reportId);

if (!$report) {
    redirectWithFlash(APP_URL . '/admin/dashboard.php', 'danger', 'Report not found');
}

// Delete file if exists
if ($report['stored_file']) {
    $uploadRoot = realpath(UPLOAD_DIR);
    $storedFile = basename((string)$report['stored_file']);
    $filePath = $uploadRoot !== false
        ? realpath($uploadRoot . DIRECTORY_SEPARATOR . $storedFile)
        : false;
    if ($filePath !== false && strpos($filePath, $uploadRoot . DIRECTORY_SEPARATOR) === 0 && is_file($filePath)) {
        unlink($filePath);
    }
}

// Delete report
$reportModel->delete($reportId);

redirectWithFlash(APP_URL . '/admin/dashboard.php', 'success', 'Report deleted successfully.');
