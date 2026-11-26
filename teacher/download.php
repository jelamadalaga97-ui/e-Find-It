<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();
requireTeacher();

$reportId = (int)($_GET['id'] ?? 0);
if ($reportId <= 0) {
    http_response_code(400);
    exit('Invalid report ID');
}

$report = $reportModel->findById($reportId);
if (!$report) {
    http_response_code(404);
    exit('Report not found');
}

$user = currentUser();

if (($user['role'] ?? '') === 'teacher' && !teacherOwnsReport($report, $user)) {
    http_response_code(403);
    exit('Access denied');
}

if (($user['role'] ?? '') !== 'admin' && ($user['role'] ?? '') !== 'teacher') {
    http_response_code(403);
    exit('Access denied');
}

$storedFile = basename((string)($report['stored_file'] ?? ''));
$originalName = $report['file_name'] ?? $storedFile;

if (empty($storedFile)) {
    http_response_code(404);
    exit('No file attached to this report');
}

$uploadRoot = realpath(UPLOAD_DIR);
$filePath = $uploadRoot !== false
    ? realpath($uploadRoot . DIRECTORY_SEPARATOR . $storedFile)
    : false;
if (
    $filePath === false
    || !is_file($filePath)
    || !is_readable($filePath)
    || strpos($filePath, $uploadRoot . DIRECTORY_SEPARATOR) !== 0
) {
    http_response_code(404);
    exit('File not found on server');
}

$mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($filePath);
$fileSize = filesize($filePath);

header('Content-Type: ' . (is_string($mimeType) ? $mimeType : 'application/octet-stream'));
header('Content-Length: ' . $fileSize);
header(
    "Content-Disposition: attachment; filename=\"file\"; filename*=UTF-8''"
    . rawurlencode(basename((string)$originalName))
);
header('Cache-Control: private, must-revalidate');
header('Pragma: public');
header('Expires: 0');

readfile($filePath);
exit;