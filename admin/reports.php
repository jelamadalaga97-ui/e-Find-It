<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(1, min((int)($_GET['per_page'] ?? DEFAULT_PAGE_SIZE), MAX_PAGE_SIZE));
$search = trim((string)($_GET['q'] ?? ''));
$offset = ($page - 1) * $perPage;

$reports = $reportModel->getAll($search, 'id DESC', $perPage, $offset, true);
$total = $reportModel->count($search, true);
$pagination = paginate($page, $perPage, $total);

$pageTitle = 'Submitted Reports - ' . APP_NAME;
$bodyClass = '';

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">Submitted Reports</h1>
        <p>
            Review all teacher-submitted reports and open their uploaded documents.
        </p>
    </div>

    <div class="page-actions">
        <a href="<?= e(APP_URL) ?>/admin/dashboard.php" class="btn btn-light text-secondary">
            <i class="bi bi-speedometer2 me-1"></i>
            Back to Dashboard
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (!empty($reports)): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle" style="font-size: 13px;">
                    <thead>
                        <tr class="table-search-row">
                            <td colspan="7">
                                <form method="GET" class="d-flex justify-content-end gap-2 mb-0">
                                    <div class="search-box">
                                        <i class="bi bi-search search-icon"></i>
                                        <input
                                            type="text"
                                            class="form-control"
                                            name="q"
                                            value="<?= e($search) ?>"
                                            placeholder="Search teacher, type, school year, or filename"
                                        >
                                    </div>

                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="bi bi-search me-1"></i>
                                        Search
                                    </button>

                                    <?php if ($search !== ''): ?>
                                        <a href="<?= e(APP_URL) ?>/admin/reports.php" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-x me-1"></i>
                                            Clear
                                        </a>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>

                        <tr>
                            <th style="width: 15%;">Teacher Name</th>
                            <th style="width: 15%;">Report Type</th>
                            <th style="width: 12%;">School Year</th>
                            <th style="width: 14%;">Date Submitted</th>
                            <th style="width: 12%;">Status</th>
                            <th style="width: 20%;">File</th>
                            <th style="width: 12%;">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($reports as $report): ?>
                            <?php
                            $storedFile = basename((string)($report['stored_file'] ?? ''));
                            $fileName = trim((string)($report['file_name'] ?? ''));
                            $fileExists = $storedFile !== ''
                                && is_file(UPLOAD_DIR . DIRECTORY_SEPARATOR . $storedFile)
                                && is_readable(UPLOAD_DIR . DIRECTORY_SEPARATOR . $storedFile);
                            ?>
                            <tr>
                                <td><?= e($report['teacher'] ?? '-') ?></td>
                                <td><?= e($report['report_type'] ?? '-') ?></td>
                                <td><?= e($report['school_year'] ?? '-') ?></td>
                                <td>
                                    <?php if (!empty($report['date_submitted'])): ?>
                                        <?= e(formatDate($report['date_submitted'])) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= e('badge-' . getStatusBadgeClass($report['status'] ?? '')) ?>">
                                        <?= e($report['status'] ?? '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($fileName !== ''): ?>
                                        <span class="fw-medium text-dark"><?= e($fileName) ?></span>
                                    <?php elseif ($storedFile !== ''): ?>
                                        <span class="text-muted"><?= e($storedFile) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">No file uploaded</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($fileExists): ?>
                                        <a
                                            href="<?= e(APP_URL) ?>/teacher/open_file.php?id=<?= (int)$report['id'] ?>"
                                            class="btn btn-sm btn-primary"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <i class="bi bi-file-earmark-arrow-up me-1"></i>
                                            Open File
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">File unavailable</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pagination['total_pages'] > 1): ?>
                <div class="card-footer">
                    <nav aria-label="Submitted reports pagination">
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <?php if ($pagination['has_prev']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?= http_build_query(['page' => $pagination['page'] - 1, 'q' => $search, 'per_page' => $perPage]) ?>">Previous</a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = max(1, $pagination['page'] - 2); $i <= min($pagination['total_pages'], $pagination['page'] + 2); $i++): ?>
                                <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(['page' => $i, 'q' => $search, 'per_page' => $perPage]) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($pagination['has_next']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?= http_build_query(['page' => $pagination['page'] + 1, 'q' => $search, 'per_page' => $perPage]) ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-file-earmark-text empty-icon"></i>
                <p class="text-muted mt-2 mb-0">
                    No submitted reports found.
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>