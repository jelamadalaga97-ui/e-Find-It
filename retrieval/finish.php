<?php
/**
 * EFindIt - Finish Retrieval
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    redirectWithFlash(APP_URL . '/retrieval/index.php', 'danger', 'Invalid retrieval log ID');
}

$log = $retrievalLogModel->findById($id);

if (!$log) {
    redirectWithFlash(APP_URL . '/retrieval/index.php', 'danger', 'Retrieval log not found');
}

$user = currentUser();
if (
    ($user['role'] ?? '') === 'teacher'
    && (int)($log['user_id'] ?? 0) !== (int)$user['id']
) {
    http_response_code(403);
    exit('Access denied.');
}
if (($user['role'] ?? '') !== 'teacher' && ($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token';
    } else {
        $found = sanitize($_POST['found'] ?? 'Yes');
        $notes = sanitize($_POST['notes'] ?? '');

        if (!in_array($found, ['Yes', 'No'])) {
            $errors[] = 'Invalid found value';
        }

        if (empty($errors)) {
            $retrievalLogModel->finish($id, $found, $notes);
            redirectWithFlash(APP_URL . '/retrieval/index.php', 'success', 'Retrieval log completed.');
        }
    }
}

$csrfToken = generateCsrfToken();
$pageTitle = 'Finish Retrieval';
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-6">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 fw-bold mb-0">Finish Retrieval</h1>
                <p class="text-muted mb-0">Complete the retrieval log entry</p>
            </div>
            <a href="<?= APP_URL ?>/retrieval/index.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>

        <div class="card">
            <div class="card-body p-4">
                <div class="mb-4 p-3 bg-light rounded">
                    <p class="mb-1"><strong>Report:</strong> <?= sanitize($log['requested_report']) ?></p>
                    <p class="mb-1"><strong>Teacher:</strong> <?= $log['teacher'] ? sanitize($log['teacher']) : 'N/A' ?></p>
                    <p class="mb-1"><strong>Started:</strong> <?= formatDateTime($log['start_time']) ?></p>
                </div>

                <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= $error ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Was the report found? <span class="text-danger">*</span></label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="found" id="found_yes" value="Yes" checked required>
                                <label class="form-check-label" for="found_yes">Yes</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="found" id="found_no" value="No" required>
                                <label class="form-check-label" for="found_no">No</label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="notes" class="form-label fw-medium">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Any additional notes..."></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Complete Retrieval
                        </button>
                        <a href="<?= APP_URL ?>/retrieval/index.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
