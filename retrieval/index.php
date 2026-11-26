<?php
/**
 * EFindIt - Retrieval Log Index
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = DEFAULT_PAGE_SIZE;
$offset = ($page - 1) * $perPage;

$currentUser = currentUser();
if (($currentUser['role'] ?? '') === 'teacher') {
    $userId = (int)$currentUser['id'];
    $logs = $retrievalLogModel->getAllByUserId($userId, $perPage, $offset);
    $totalLogs = $retrievalLogModel->countByUserId($userId);
    $avgTime = $retrievalLogModel->getAverageTimeByUserId($userId);
} else {
    requireAdmin();
    $logs = $retrievalLogModel->getAll($perPage, $offset);
    $totalLogs = $retrievalLogModel->count();
    $avgTime = $retrievalLogModel->getAverageTime();
}
$pagination = paginate($page, $perPage, $totalLogs);

$pageTitle = 'Retrieval Log';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title h3 fw-bold mb-0">Retrieval Log</h1>
        <p class="text-muted mb-0">Track report retrieval times</p>
    </div>
    <a href="<?= e(APP_URL) ?>/dashboard.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</div>

<?php if ($avgTime): ?>
<div class="row mb-4">
    <div class="col-12 col-md-4">
        <div class="card stat-card">
            <div class="card-body">
                <p class="text-muted mb-1 small">Average Retrieval Time</p>
                <h2 class="fw-bold mb-0"><?= e((string)$avgTime) ?> seconds</h2>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0 fw-semibold">Retrieval History</h5>
    </div>
    <div class="card-body p-0">
        <?php if (!empty($logs)): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Report</th>
                        <th>Teacher</th>
                        <th>Type</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Duration</th>
                        <th>Found</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= e($log['requested_report']) ?></td>
                        <td><?= $log['teacher'] ? e($log['teacher']) : '<span class="text-muted">-</span>' ?></td>
                        <td><?= $log['report_type'] ? e($log['report_type']) : '<span class="text-muted">-</span>' ?></td>
                        <td><?= e(formatDateTime($log['start_time'])) ?></td>
                        <td><?= $log['end_time'] ? e(formatDateTime($log['end_time'])) : '<span class="text-muted">-</span>' ?></td>
                        <td>
                            <?php if ($log['retrieval_seconds'] !== null): ?>
                                <span class="badge badge-secondary"><?= e((string)$log['retrieval_seconds']) ?>s</span>
                            <?php else: ?>
                                <span class="text-muted small">In progress</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($log['found'] === 'Yes'): ?>
                                <span class="badge badge-success">Yes</span>
                            <?php elseif ($log['found'] === 'No'): ?>
                                <span class="badge badge-danger">No</span>
                            <?php else: ?>
                                <span class="badge badge-warning">In Progress</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($log['found'] === 'In Progress'): ?>
                                <a href="<?= e(APP_URL) ?>/retrieval/finish.php?id=<?= e($log['id']) ?>" class="btn btn-sm btn-primary">
                                    <i class="bi bi-check-lg me-1"></i> Finish
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">Completed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pagination['total_pages'] > 1): ?>
        <div class="card-footer">
            <nav aria-label="Retrieval logs pagination">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <?php if ($pagination['has_prev']): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= e($pagination['page'] - 1) ?>">Previous</a>
                    </li>
                    <?php endif; ?>

                    <?php for ($i = max(1, $pagination['page'] - 2); $i <= min($pagination['total_pages'], $pagination['page'] + 2); $i++): ?>
                    <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= e($i) ?>"><?= e($i) ?></a>
                    </li>
                    <?php endfor; ?>

                    <?php if ($pagination['has_next']): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= e($pagination['page'] + 1) ?>">Next</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-clock-history empty-icon"></i>
            <p class="text-muted mt-2 mb-0">No retrieval logs found yet.</p>
            <p class="text-muted small">
                Start a retrieval from the <a href="<?= e(APP_URL) ?>/dashboard.php">Dashboard</a>.
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
