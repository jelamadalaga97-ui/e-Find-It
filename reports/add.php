<?php
/**
 * EFindIt - Add Report
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$errors = [];
$currentUser = currentUser();
$isAdminUser = ($currentUser['role'] ?? '') === 'admin';
if (!$isAdminUser && ($currentUser['role'] ?? '') !== 'teacher') {
    http_response_code(403);
    exit('Access denied.');
}

$teacherDefault = trim((string)(
    $currentUser['fullname']
    ?? $currentUser['username']
    ?? ''
));

$formData = [
    'teacher' => $teacherDefault,
    'report_type' => '',
    'school_year' => '',
    'date_submitted' => '',
    'status' => 'Pending',
    'electronic_location' => '',
    'hard_copy_location' => '',
    'remarks' => ''
];
$reportId = (int)($_GET['edit'] ?? 0);
$existingReport = null;
if ($reportId > 0) {
    $existingReport = $reportModel->findById($reportId);
    if (!$existingReport) {
        http_response_code(404);
        exit('Report not found.');
    }
    if (!$isAdminUser && !teacherOwnsReport($existingReport, $currentUser)) {
        http_response_code(403);
        exit('Access denied.');
    }
    foreach ($formData as $key => $value) {
        $formData[$key] = (string)($existingReport[$key] ?? $value);
    }
}

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
$phpUploadLimit = iniSizeToBytes((string)ini_get('upload_max_filesize'));
$phpPostLimit = iniSizeToBytes((string)ini_get('post_max_size'));
$effectiveUploadLimit = min(MAX_UPLOAD_SIZE, $phpUploadLimit ?: MAX_UPLOAD_SIZE, $phpPostLimit ?: MAX_UPLOAD_SIZE);
$effectiveUploadLimitMb = max(0.1, $effectiveUploadLimit / (1024 * 1024));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($phpPostLimit > 0 && $phpPostLimit !== PHP_INT_MAX && $contentLength > $phpPostLimit) {
        $errors['file'] = 'The hosting server rejected this request because it exceeds post_max_size ('
            . trim((string)ini_get('post_max_size')) . '). Reduce the file size or check the hosting upload limit.';
    } elseif (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid CSRF token.';
    } else {

        $reportId = max(0, (int)($_POST['report_id'] ?? 0));

        if ($reportId > 0) {
            $existingReport = $reportModel->findById($reportId);

            if (!$existingReport) {
                $errors['general'] = 'Report not found.';
            } elseif (!$isAdminUser && !teacherOwnsReport($existingReport, $currentUser)) {
                http_response_code(403);
                exit('Access denied.');
            }
        }

        $formData = [
            'teacher' => is_string($_POST['teacher'] ?? null) ? trim($_POST['teacher']) : '',
            'report_type' => is_string($_POST['report_type'] ?? null) ? trim($_POST['report_type']) : '',
            'school_year' => is_string($_POST['school_year'] ?? null) ? trim($_POST['school_year']) : '',
            'date_submitted' => is_string($_POST['date_submitted'] ?? null) ? trim($_POST['date_submitted']) : '',
            'status' => is_string($_POST['status'] ?? null) ? trim($_POST['status']) : 'Pending',
            'electronic_location' => is_string($_POST['electronic_location'] ?? null) ? trim($_POST['electronic_location']) : '',
            'hard_copy_location' => is_string($_POST['hard_copy_location'] ?? null) ? trim($_POST['hard_copy_location']) : '',
            'remarks' => is_string($_POST['remarks'] ?? null) ? trim($_POST['remarks']) : ''
        ];

        if (!$isAdminUser) {
            $formData['teacher'] = $teacherDefault;
            $formData['status'] = $existingReport['status'] ?? 'Pending';
            $formData['date_submitted'] = $existingReport['date_submitted'] ?? '';
        }

        if (!$formData['teacher']) {
            $errors['teacher'] = 'Teacher is required.';
        } elseif (mb_strlen($formData['teacher']) > 120) {
            $errors['teacher'] = 'Teacher name must not exceed 120 characters.';
        }

        if (!$formData['report_type']) {
            $errors['report_type'] = 'Report type is required.';
        } elseif (mb_strlen($formData['report_type']) > 100) {
            $errors['report_type'] = 'Report type must not exceed 100 characters.';
        }

        if (!$formData['school_year']) {
            $errors['school_year'] = 'School year is required.';
        } elseif (mb_strlen($formData['school_year']) > 20) {
            $errors['school_year'] = 'School year must not exceed 20 characters.';
        }

        if (!$formData['status']) {
            $errors['status'] = 'Status is required.';
        } elseif (mb_strlen($formData['status']) > 20) {
            $errors['status'] = 'Status must not exceed 20 characters.';
        }

        if ($formData['date_submitted'] !== '') {
            $submittedDate = DateTime::createFromFormat('!Y-m-d', $formData['date_submitted']);
            if (!$submittedDate || $submittedDate->format('Y-m-d') !== $formData['date_submitted']) {
                $errors['date_submitted'] = 'Enter a valid submission date.';
            }
        }

        $fileName = $existingReport['file_name'] ?? '';
        $storedFile = $existingReport['stored_file'] ?? '';
        $newFilePath = null;

        if (
            isset($_FILES['file'])
            && is_array($_FILES['file'])
            && ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['file'];

            if (!is_array($file) || !isset($file['error'], $file['size'], $file['name'], $file['tmp_name'])) {
                $errors['file'] = 'Invalid file upload.';
            } elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
                $uploadLimit = trim((string)ini_get('upload_max_filesize'));
                $errors['file'] = 'The hosting server rejected this file size. Its PHP upload limit is '
                    . ($uploadLimit !== '' ? $uploadLimit : 'below the application limit') . '.';
            } elseif ($file['error'] !== UPLOAD_ERR_OK) {
                $errors['file'] = 'File upload failed (error ' . (int)$file['error'] . ').';
            } elseif ($file['size'] > $effectiveUploadLimit) {

                $errors['file'] = 'File exceeds the current hosting limit of '
                    . number_format($effectiveUploadLimitMb, 1) . 'MB.';

            } elseif (!isAllowedFile($file['name'])) {

                $errors['file'] = 'File type not allowed.';

            } elseif (!is_uploaded_file($file['tmp_name']) || !uploadedFileMimeMatches(
                $file['tmp_name'],
                strtolower(pathinfo($file['name'], PATHINFO_EXTENSION))
            )) {

                $errors['file'] = 'The file content does not match an allowed file type.';

            } else {

                $newFileName = basename($file['name']);
                $newStoredFile = generateSafeFilename($file['name']);
                $uploadPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $newStoredFile;

                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {

                    $fileName = $newFileName;
                    $storedFile = $newStoredFile;
                    $newFilePath = $uploadPath;

                } else {

                    $errors['file'] = 'Failed to upload file.';

                }
            }
        }

        if (empty($errors)) {

            $data = [
                'user_id' => $isAdminUser
                    ? (
                        $existingReport
                        && $formData['teacher'] === $existingReport['teacher']
                            ? ($existingReport['user_id'] ?? $reportModel->findTeacherOwnerId($formData['teacher']))
                            : $reportModel->findTeacherOwnerId($formData['teacher'])
                    )
                    : (int)$currentUser['id'],
                'teacher' => $formData['teacher'],
                'report_type' => $formData['report_type'],
                'school_year' => $formData['school_year'],
                'date_submitted' => $isAdminUser
                    ? ($formData['date_submitted'] !== '' ? $formData['date_submitted'] : null)
                    : (($existingReport['date_submitted'] ?? null) ?: date('Y-m-d')),
                'status' => $formData['status'],
                'electronic_location' => $formData['electronic_location'],
                'hard_copy_location' => $formData['hard_copy_location'],
                'file_name' => $fileName,
                'stored_file' => $storedFile,
                'remarks' => $formData['remarks']
            ];

            if ($reportId > 0) {

                // UPDATE existing report
                $saved = $reportModel->update($reportId, $data);

                $message = 'Teacher report updated successfully.';

            } else {

                // CREATE new report
                $saved = $reportModel->create($data);

                $message = 'Teacher report added successfully.';
            }

            if ($saved) {

                $redirect = $isAdminUser
                    ? APP_URL . '/admin/reports.php'
                    : APP_URL . '/teacher/reports.php';
                if (
                    is_string($_POST['redirect'] ?? null)
                    && $_POST['redirect'] === APP_URL . '/teacher/reports.php'
                    && !$isAdminUser
                ) {
                    $redirect = $_POST['redirect'];
                }

                if (
                    $existingReport
                    && $newFilePath !== null
                    && !empty($existingReport['stored_file'])
                    && basename((string)$existingReport['stored_file']) !== $storedFile
                ) {
                    $oldPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename((string)$existingReport['stored_file']);
                    if (is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }

                if ($isAjax) {
                    header('Content-Type: application/json');

                    echo json_encode([
                        'success' => true,
                        'message' => $message,
                        'redirect' => $redirect
                    ]);

                    exit;
                }

                redirectWithFlash($redirect, 'success', $message);

            } else {

                $errors['general'] = 'Unable to save report. Please try again.';

            }
        }

        if (!empty($errors) && $newFilePath !== null && is_file($newFilePath)) {
            unlink($newFilePath);
        }
    }

    if ($isAjax) {

        header('Content-Type: application/json');

        echo json_encode([
            'success' => false,
            'errors' => $errors,
            'message' => 'Please check the form and try again.'
        ]);

        exit;
    }
}

$csrfToken = generateCsrfToken();
$pageTitle = $reportId > 0 ? 'Edit Report' : 'Add Report';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title h3 fw-bold mb-0"><?= $reportId > 0 ? 'Edit Report' : 'Add Report' ?></h1>
        <p class="text-muted mb-0"><?= $reportId > 0 ? 'Update the teacher report entry' : 'Create a new teacher report entry' ?></p>
    </div>
    <a href="<?= e(APP_URL) ?>/teacher/reports.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</div>

<div class="card">
    <div class="card-body p-4">
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(APP_URL) ?>/reports/add.php" enctype="multipart/form-data" class="needs-validation" id="addReportForm">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <input type="hidden" name="report_id" id="report_id" value="<?= (int)$reportId ?>">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="teacher" class="form-label fw-medium">Teacher <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['teacher']) ? 'is-invalid' : '' ?>" id="teacher" name="teacher" value="<?= e($formData['teacher']) ?>" <?= !$isAdminUser ? 'readonly' : '' ?> required>
                    <?php if (isset($errors['teacher'])): ?>
                    <div class="invalid-feedback"><?= $errors['teacher'] ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-6">
                    <label for="report_type" class="form-label fw-medium">Report Type <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['report_type']) ? 'is-invalid' : '' ?>" id="report_type" name="report_type" value="<?= e($formData['report_type']) ?>" required placeholder="e.g., SF1 - School Register">
                    <?php if (isset($errors['report_type'])): ?>
                    <div class="invalid-feedback"><?= $errors['report_type'] ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-6">
                    <label for="school_year" class="form-label fw-medium">School Year <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['school_year']) ? 'is-invalid' : '' ?>" id="school_year" name="school_year" value="<?= e($formData['school_year']) ?>" required placeholder="e.g., 2025-2026">
                    <?php if (isset($errors['school_year'])): ?>
                    <div class="invalid-feedback"><?= $errors['school_year'] ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-6">
                    <label for="date_submitted" class="form-label fw-medium">Date Submitted</label>
                    <input type="date" class="form-control" id="date_submitted" name="date_submitted" value="<?= e($formData['date_submitted']) ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label for="status" class="form-label fw-medium">Status <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['status']) ? 'is-invalid' : '' ?>" id="status" name="status" value="<?= e($formData['status'] ?? '') ?>" <?= !$isAdminUser ? 'readonly' : '' ?> required placeholder="e.g., Pending">
                    <?php if (isset($errors['status'])): ?>
                    <div class="invalid-feedback"><?= $errors['status'] ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-6">
                    <label for="electronic_location" class="form-label fw-medium">Electronic Location</label>
                    <input type="text" class="form-control" id="electronic_location" name="electronic_location" value="<?= e($formData['electronic_location']) ?>" placeholder="e.g., Google Drive folder link, server path">
                </div>
                <div class="col-12 col-md-6">
                    <label for="hard_copy_location" class="form-label fw-medium">Hard Copy Location</label>
                    <input type="text" class="form-control" id="hard_copy_location" name="hard_copy_location" value="<?= e($formData['hard_copy_location']) ?>" placeholder="e.g., Filing cabinet A, drawer 3">
                </div>
<div class="col-12">
                        <label for="file" class="form-label fw-medium">Attach File</label>
                        <input type="file" class="form-control <?= isset($errors['file']) ? 'is-invalid' : '' ?>" id="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.txt">
                        <?php if (isset($errors['file'])): ?>
                        <div class="invalid-feedback"><?= $errors['file'] ?></div>
                        <?php endif; ?>
                        <div class="form-text">Current effective upload limit: <?= e(number_format($effectiveUploadLimitMb, 1)) ?>MB per file. Allowed: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG, GIF, WebP, TXT</div>
                    </div>
                <div class="col-12">
                    <label for="remarks" class="form-label fw-medium">Remarks</label>
                    <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Additional notes..."><?= e($formData['remarks']) ?></textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Save Report
                </button>
                <a href="<?= e(APP_URL) ?>/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>