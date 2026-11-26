<?php
declare(strict_types=1);

/**
 * EFindIt - Admin Retrieval Logs
 * View all authorized system retrieval logs.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = DEFAULT_PAGE_SIZE;
$offset = ($page - 1) * $perPage;

$logs = $retrievalLogModel->getAll($perPage, $offset);
$totalLogs = $retrievalLogModel->count();
$pagination = paginate($page, $perPage, $totalLogs);
$avgTime = $retrievalLogModel->getAverageTime();

$pageTitle = 'Retrieval Logs - ' . APP_NAME;
$bodyClass = '';

include __DIR__ . '/../includes/header.php';
?>

    <div class="page-header">
        <div class="page-header-left">
            <h1 class="page-title h3 fw-bold mb-0">Retrieval Logs</h1>
            <p class="text-muted mb-0">Track all report retrieval times across the system</p>
        </div>
        <a href="<?= e(APP_URL) ?>/admin/dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0 fw-semibold">All Retrieval Logs</h5>
        </div>
        <div class="card-body p-0">
            <?php if (!empty($logs)): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Report</th>
                            <th>Teacher</th>
                            <th>Type</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Duration</th>
                            <th>Found</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $logIndex => $log): ?>
                        <tr>
                            <td><?= $offset + $logIndex + 1 ?></td>
                            <td><?= e($log['requested_report']) ?></td>
                            <td><?= $log['teacher'] ? e($log['teacher']) : '<span class="text-muted">-</span>' ?></td>
                            <td><?= $log['report_type'] ? e($log['report_type']) : '<span class="text-muted">-</span>' ?></td>
                            <td><?= e(formatDateTime($log['start_time'])) ?></td>
                            <td><?= $log['end_time'] ? e(formatDateTime($log['end_time'])) : '<span class="text-muted">-</span>' ?></td>
                            <td>
                                <?php if ($log['retrieval_seconds'] !== null): ?>
                                    <span class="badge badge-secondary"><?= e($log['retrieval_seconds']) ?>s</span>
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
                            <td><?= e($log['notes'] ?? '') ?></td>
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
                            <a class="page-link" href="?page=<?= $pagination['page'] - 1 ?>">Previous</a>
                        </li>
                        <?php endif; ?>

                        <?php for ($i = max(1, $pagination['page'] - 2); $i <= min($pagination['total_pages'], $pagination['page'] + 2); $i++): ?>
                        <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                        </li>
                        <?php endfor; ?>

                        <?php if ($pagination['has_next']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $pagination['page'] + 1 ?>">Next</a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-clock-history empty-icon"></i>
                <p class="text-muted mt-2 mb-0">No retrieval logs found.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
