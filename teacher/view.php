<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireTeacher();

/*
|--------------------------------------------------------------------------
| Validate Report
|--------------------------------------------------------------------------
*/

$reportId = (int)($_GET['id'] ?? 0);

if ($reportId <= 0) {
    http_response_code(400);
    exit('Invalid report ID.');
}

$report = $reportModel->findById($reportId);

if (!$report) {
    http_response_code(404);
    exit('Report not found.');
}

$user = currentUser();
$userId = (int)($_SESSION['user_id'] ?? 0);
$reportTitle = trim((string)($report['file_name'] ?? $report['report_type'] ?? 'Untitled Report'));

if (($user['role'] ?? '') === 'teacher' && !teacherOwnsReport($report, $user)) {
    http_response_code(403);
    logReportAccess($reportId, $reportTitle, $userId, 'No', 'Access denied: teacher does not own this report.');
    exit('Access denied.');
}

if (($user['role'] ?? '') !== 'admin' && ($user['role'] ?? '') !== 'teacher') {
    http_response_code(403);
    logReportAccess($reportId, $reportTitle, $userId, 'No', 'Access denied: invalid role.');
    exit('Access denied.');
}

/*
|--------------------------------------------------------------------------
| Validate Uploaded File
|--------------------------------------------------------------------------
*/

function logReportAccess(int $reportId, string $title, int $userId, string $status, string $notes): void {
    global $retrievalLogModel;

    $logId = $retrievalLogModel->create($reportId, $title, $userId);
    if ($logId) {
        $retrievalLogModel->finish((int) $logId, $status, $notes);
    }
}

$storedFile = basename((string)($report['stored_file'] ?? ''));
$originalName = basename((string)($report['file_name'] ?? $storedFile));

if ($storedFile === '') {
    http_response_code(404);
    logReportAccess($reportId, $reportTitle, $userId, 'No', 'Missing uploaded file.');
    exit('No file attached to this report.');
}

$filePath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $storedFile;

if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    logReportAccess($reportId, $reportTitle, $userId, 'No', 'File missing or inaccessible.');
    exit('File not found on server.');
}

$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

/*
|--------------------------------------------------------------------------
| MIME Types
|--------------------------------------------------------------------------
*/

$mimeTypes = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'gif'  => 'image/gif',
    'webp' => 'image/webp',
    'txt'  => 'text/plain',
    'md'   => 'text/plain',
    'csv'  => 'text/csv',
];

$officeExtensions = [
    'doc', 'docx',
    'xls', 'xlsx',
    'ppt', 'pptx'
];

/*
|--------------------------------------------------------------------------
| Stream File in Browser
|--------------------------------------------------------------------------
*/

function openFileInline(
    string $path,
    string $filename,
    string $mimeType
): void {

    $size = filesize($path);

    if ($size === false) {
        http_response_code(500);
        exit('Unable to read file.');
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . $size);

    header(
        "Content-Disposition: inline; filename=\"file\"; filename*=UTF-8''"
        . rawurlencode($filename)
    );

    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');

    readfile($path);
    exit;
}

/*
|--------------------------------------------------------------------------
| Direct Browser Preview: PDF, Images and Text
|--------------------------------------------------------------------------
*/

if (isset($mimeTypes[$extension])) {
    logReportAccess($reportId, $reportTitle, $userId, 'Yes', 'Opened successfully.');
    openFileInline(
        $filePath,
        $originalName,
        $mimeTypes[$extension]
    );
}

/*
|--------------------------------------------------------------------------
| Convert Office Documents to PDF
|--------------------------------------------------------------------------
*/

function findLibreOffice(): ?string
{
    $candidates = [];

    if (PHP_OS_FAMILY === 'Windows') {

        $candidates = [
            'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
            'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe',
        ];

    } else {

        $candidates = [
            '/usr/bin/libreoffice',
            '/usr/bin/soffice',
            '/usr/local/bin/libreoffice',
            '/usr/local/bin/soffice',
        ];
    }

    foreach ($candidates as $candidate) {

        if (is_file($candidate) && is_executable($candidate)) {
            return $candidate;
        }
    }

    // Check PATH
    if (function_exists('exec')) {

        $command = PHP_OS_FAMILY === 'Windows'
            ? 'where soffice 2>NUL'
            : 'which soffice 2>/dev/null';

        $output = [];
        $returnCode = 1;

        @exec($command, $output, $returnCode);

        if ($returnCode === 0 && !empty($output[0])) {

            $path = trim($output[0]);

            if (is_file($path)) {
                return $path;
            }
        }
    }

    return null;
}

function convertOfficeToPdf(
    string $sourcePath,
    string $outputDirectory
): ?string {

    if (!function_exists('exec')) {
        return null;
    }

    $soffice = findLibreOffice();

    if ($soffice === null) {
        return null;
    }

    if (!is_dir($outputDirectory)) {

        if (!mkdir($outputDirectory, 0700, true)) {
            return null;
        }
    }

    $expectedPdf = $outputDirectory . DIRECTORY_SEPARATOR
        . pathinfo($sourcePath, PATHINFO_FILENAME) . '.pdf';

    $command = escapeshellarg($soffice)
        . ' --headless --convert-to pdf --outdir '
        . escapeshellarg($outputDirectory)
        . ' '
        . escapeshellarg($sourcePath)
        . ' 2>&1';

    $output = [];
    $returnCode = 1;

    exec($command, $output, $returnCode);

    clearstatcache(true, $expectedPdf);

    if (
        $returnCode !== 0 ||
        !is_file($expectedPdf) ||
        !is_readable($expectedPdf) ||
        filesize($expectedPdf) <= 0
    ) {
        error_log(
            'E-FIND-IT document conversion failed: '
            . implode("\n", $output)
        );

        return null;
    }

    return $expectedPdf;
}

/*
 |--------------------------------------------------------------------------
 | Office File Preview
 |--------------------------------------------------------------------------
 */

if (in_array($extension, $officeExtensions, true)) {

    // Separate temporary directory for each report preview
    $previewDirectory = sys_get_temp_dir()
        . DIRECTORY_SEPARATOR
        . 'efindit_preview'
        . DIRECTORY_SEPARATOR
        . hash('sha256', session_id() . '_' . $reportId);

    $pdfPath = convertOfficeToPdf(
        $filePath,
        $previewDirectory
    );

    if ($pdfPath !== null) {
        logReportAccess($reportId, $reportTitle, $userId, 'Yes', 'Office document converted for preview.');
        openFileInline(
            $pdfPath,
            pathinfo($originalName, PATHINFO_FILENAME) . '.pdf',
            'application/pdf'
        );
    }

    // Fallback: serve original file as download when conversion fails
    logReportAccess($reportId, $reportTitle, $userId, 'Yes', 'Browser preview unavailable; original file downloaded.');
    downloadOriginalFile($filePath, $originalName);
}

/**
 * Serve original file as download
 */
function downloadOriginalFile(string $path, string $filename): void
{
    $size = filesize($path);

    if ($size === false) {
        http_response_code(500);
        exit('Unable to read file.');
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/octet-stream');
    header('Content-Length: ' . $size);
    header(
        "Content-Disposition: attachment; filename=\"file\"; filename*=UTF-8''"
        . rawurlencode($filename)
    );
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');

    readfile($path);
    exit;
}

/*
|--------------------------------------------------------------------------
| Unsupported File Type
|--------------------------------------------------------------------------
*/

logReportAccess($reportId, $reportTitle, $userId, 'No', 'Unsupported file format for browser preview.');
http_response_code(415);
exit('This file format is not supported for browser preview.');