<?php
declare(strict_types=1);

/**
 * EFindIt - Teacher Retrieval History
 * Displays only the logged-in teacher's retrieval records.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireTeacher();

$userId = (int)($_SESSION['user_id'] ?? 0);

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = DEFAULT_PAGE_SIZE;
$offset = ($page - 1) * $perPage;

// Retrieve only the current teacher's records
$logs = $retrievalLogModel->getAllByUserId(
    $userId,
    $perPage,
    $offset
);

$totalLogs = $retrievalLogModel->countByUserId($userId);

$pagination = paginate($page, $perPage, $totalLogs);

$pageTitle = 'Retrieval History';
$bodyClass = '';

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title h3 fw-bold mb-1">
            My Retrieval History
        </h1>

        <p class="text-muted mb-0">
            View your previously retrieved reports and their details.
        </p>
    </div>

    <a href="<?= e(APP_URL) ?>/teacher/dashboard.php"
       class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>
        Back to Dashboard
    </a>
</div>

<!-- Retrieval History Table -->
<div class="card">

    <div class="card-header d-flex align-items-center justify-content-between">
        <div>
            <h5 class="mb-0 fw-semibold">
                <i class="bi bi-journal-text me-2"></i>
                Retrieval History
            </h5>

            <small class="text-muted">
                Records of your report retrieval activities
            </small>
        </div>

        <span class="badge bg-primary">
            <?= number_format($totalLogs) ?> Records
        </span>
    </div>

    <div class="card-body p-0">

        <?php if (!empty($logs)): ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Requested Report</th>
                            <th>Report Type</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Duration</th>
                            <th>Result</th>
                            <th>Notes</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($logs as $logIndex => $log): ?>

                            <?php
                                $found = $log['found'] ?? 'In Progress';

                                $statusClass = 'bg-warning text-dark';
                                $statusLabel = 'In Progress';

                                if ($found === 'Yes') {
                                    $statusClass = 'bg-success';
                                    $statusLabel = 'Found';
                                } elseif ($found === 'No') {
                                    $statusClass = 'bg-danger';
                                    $statusLabel = 'Not Found';
                                }

                                $duration = $log['retrieval_seconds'] ?? null;
                            ?>

                            <tr>

                                <td>
                                    <?= $offset + $logIndex + 1 ?>
                                </td>

                                <td>
                                    <span class="fw-semibold">
                                        <?= e($log['requested_report'] ?? 'Untitled Report') ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if (!empty($log['report_type'])): ?>
                                        <span class="badge bg-light text-dark border">
                                            <?= e($log['report_type']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="text-nowrap">
                                        <?= !empty($log['start_time'])
                                            ? e(formatDateTime($log['start_time']))
                                            : '-' ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="text-nowrap">
                                        <?= !empty($log['end_time'])
                                            ? e(formatDateTime($log['end_time']))
                                            : '<span class="text-muted">-</span>' ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($duration !== null): ?>

                                        <span class="badge bg-secondary">
                                            <?= e((string)$duration) ?> seconds
                                        </span>

                                    <?php else: ?>

                                        <span class="text-muted small">
                                            Not completed
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="badge <?= $statusClass ?>">
                                        <?= e($statusLabel) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if (!empty($log['notes'])): ?>
                                        <span title="<?= e($log['notes']) ?>">
                                            <?= e($log['notes']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>

                <div class="card-footer">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">

                        <small class="text-muted">
                            Showing
                            <?= $offset + 1 ?>
                            to
                            <?= min($offset + count($logs), $totalLogs) ?>
                            of
                            <?= number_format($totalLogs) ?>
                            records
                        </small>

                        <nav aria-label="Retrieval history pagination">

                            <ul class="pagination pagination-sm mb-0">

                                <?php if ($pagination['has_prev']): ?>
                                    <li class="page-item">
                                        <a class="page-link"
                                           href="?page=<?= $pagination['page'] - 1 ?>">
                                            Previous
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <?php
                                    $startPage = max(1, $pagination['page'] - 2);
                                    $endPage = min(
                                        $pagination['total_pages'],
                                        $pagination['page'] + 2
                                    );
                                ?>

                                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                                    <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>

                                <?php endfor; ?>

                                <?php if ($pagination['has_next']): ?>
                                    <li class="page-item">
                                        <a class="page-link"
                                           href="?page=<?= $pagination['page'] + 1 ?>">
                                            Next
                                        </a>
                                    </li>
                                <?php endif; ?>

                            </ul>

                        </nav>

                    </div>
                </div>

            <?php endif; ?>

        <?php else: ?>

            <!-- Empty State -->
            <div class="empty-state py-5 text-center">

                <i class="bi bi-clock-history empty-icon"></i>

                <h5 class="mt-3 fw-semibold">
                    No Retrieval History Yet
                </h5>

                <p class="text-muted mb-3">
                    You have not retrieved any reports yet.
                    Your retrieval activities will appear here.
                </p>

                <a href="<?= e(APP_URL) ?>/teacher/dashboard.php"
                   class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>
                    Go to Dashboard
                </a>

            </div>

        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>