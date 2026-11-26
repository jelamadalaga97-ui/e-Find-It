<?php
declare(strict_types=1);

/**
 * EFindIt - Teacher Dashboard
 * Teacher-specific dashboard with relevant statistics.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();
requireTeacher();

$search = trim((string)($_GET['q'] ?? ''));
$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo = trim((string)($_GET['date_to'] ?? ''));

$currentUser = currentUser();
$teacherWhere = 'user_id = ?';
$teacherParams = [(int)($currentUser['id'] ?? 0)];

$stats = $reportModel->getStats($teacherWhere, $teacherParams);

$completePct = $stats['total'] > 0
    ? min(100, (int)round(($stats['complete'] / $stats['total']) * 100))
    : 0;

$pendingPct = $stats['total'] > 0
    ? min(100, (int)round(($stats['pending'] / $stats['total']) * 100))
    : 0;

$revisionPct = $stats['total'] > 0
    ? min(100, (int)round(($stats['revision'] / $stats['total']) * 100))
    : 0;

// Teacher's own retrieval history
$teacherLogs = $retrievalLogModel->getAllByUserId($_SESSION['user_id'] ?? 0, 10);
$avgRetrieval = $retrievalLogModel->getAverageTimeByUserId($_SESSION['user_id'] ?? 0);

$recentLogs = $teacherLogs;

$monthlyReports = $reportModel->getMonthlyCounts(6, false, $teacherWhere, $teacherParams);
$statusDist = $reportModel->getStatusDistribution(false, $teacherWhere, $teacherParams);

if (!is_array($monthlyReports) || empty($monthlyReports)) {
    $monthlyReports = [['month' => 'No Data', 'count' => 0]];
}
if (!is_array($statusDist) || empty($statusDist)) {
    $statusDist = [['status' => 'No Data', 'count' => 1]];
}

$completionRate = $stats['total'] > 0
    ? (int)round(($stats['complete'] / $stats['total']) * 100)
    : 0;

$pageTitle = 'Teacher Dashboard';
$bodyClass = '';

$extraJs = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>'
    . '<script src="' . e(APP_URL) . '/assets/js/dashboard.js?v=' . APP_VERSION . '"></script>';

include __DIR__ . '/../includes/header.php';
?>

<!-- Statistics -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon stat-icon-primary"><i class="bi bi-file-earmark-text"></i></div>
        <div class="stat-body">
            <div class="stat-label">Total Reports</div>
            <div class="stat-number"><?= number_format($stats['total']) ?></div>
        </div>
        <div class="stat-footer">
            <span class="badge badge-primary">All Time</span>
            <span>Completion: <strong><?= $completionRate ?>%</strong></span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-success"><i class="bi bi-check-circle"></i></div>
        <div class="stat-body">
            <div class="stat-label">Completed</div>
            <div class="stat-number text-success"><?= number_format($stats['complete']) ?></div>
        </div>
        <div class="stat-footer">
            <span class="badge badge-success"><?= $completePct ?>%</span>
            <span>Rate</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-amber"><i class="bi bi-hourglass-split"></i></div>
        <div class="stat-body">
            <div class="stat-label">Pending</div>
            <div class="stat-number text-warning"><?= number_format($stats['pending']) ?></div>
        </div>
        <div class="stat-footer">
            <span class="badge badge-warning"><?= $pendingPct ?>%</span>
            <span>Requires action</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-danger"><i class="bi bi-arrow-repeat"></i></div>
        <div class="stat-body">
            <div class="stat-label">For Revision</div>
            <div class="stat-number text-danger"><?= number_format($stats['revision']) ?></div>
        </div>
        <div class="stat-footer">
            <span class="badge badge-danger"><?= $revisionPct ?>%</span>
            <span>Needs review</span>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart text-primary"></i>
                    <span>Monthly Reports (Last 6 Months)</span>
                </h6>
            </div>
            <div class="card-body chart-container-sm">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-pie-chart text-primary"></i>
                    <span>Report Status Distribution</span>
                </h6>
            </div>
            <div class="card-body chart-container-sm">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="row g-4">
    <div class="col-12">
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history text-primary"></i>
                    <span>My Recent Retrieval Activity</span>
                </h6>
                <a href="<?= e(APP_URL) ?>/teacher/retrieval_history.php" class="btn btn-outline-primary btn-sm">
                    View All
                </a>
            </div>

            <div class="card-body p-0">
                <?php if (!empty($recentLogs)): ?>
                    <div class="p-3">
                        <?php foreach ($recentLogs as $log): ?>
                            <?php
                            $found = (string)($log['found'] ?? '');
                            $activityIcon = $found === 'Yes'
                                ? 'check-circle-fill'
                                : ($found === 'No' ? 'x-circle-fill' : 'dash-circle-fill');
                            $activityColor = $found === 'Yes'
                                ? 'success'
                                : ($found === 'No' ? 'danger' : 'warning');
                            ?>
                            <div class="activity-item d-flex align-items-start gap-3">
                                <div class="activity-icon activity-icon-<?= e($activityColor) ?>">
                                    <i class="bi bi-<?= e($activityIcon) ?>"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-medium text-truncate activity-text">
                                        <?= e($log['requested_report'] ?? '') ?>
                                    </div>
                                    <div class="text-muted small activity-meta">
                                        <?php if (!empty($log['teacher'])): ?>
                                            <?= e($log['teacher']) ?> • <?= e($log['report_type'] ?? '') ?>
                                        <?php else: ?>
                                            No linked report
                                        <?php endif; ?>
                                        <?php if (!empty($log['start_time'])): ?>
                                            • <?= e(formatDateTime($log['start_time'])) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if (isset($log['retrieval_seconds']) && $log['retrieval_seconds'] !== null): ?>
                                    <span class="badge badge-secondary">
                                        <?= e($log['retrieval_seconds']) ?>s
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-clock-history empty-icon"></i>
                        <p class="text-muted mt-2 mb-0">No recent retrieval activity</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart Data -->
<script>
window.dashboardData = {
    monthly: {
        labels: <?= json_encode(
            array_column($monthlyReports, 'month'),
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>,
        data: <?= json_encode(
            array_map('intval', array_column($monthlyReports, 'count')),
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>
    },
    status: {
        labels: <?= json_encode(
            array_column($statusDist, 'status'),
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>,
        data: <?= json_encode(
            array_map('intval', array_column($statusDist, 'count')),
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>,
        colors: <?= json_encode(
            array_map(function($s) {
                $map = ['Complete' => '#16A34A', 'Pending' => '#F59E0B', 'For Revision' => '#E52430'];
                return $map[$s] ?? '#64748B';
            }, array_column($statusDist, 'status')),
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>
    }
};
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>