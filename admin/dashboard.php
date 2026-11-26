<?php
declare(strict_types=1);

/**
 * EFindIt - Admin Dashboard
 * System overview, report statistics, analytics and activities.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

/* =========================================
   DATA QUERY
========================================= */

$whereClause = '';
$whereParams = [];

/* =========================================
   DATA RETRIEVAL
========================================= */

// Report statistics based on selected filters.
$stats = $reportModel->getStats($whereClause, $whereParams, true);
$stats = is_array($stats) ? $stats : [];

$stats['total'] = (int)($stats['total'] ?? 0);
$stats['complete'] = (int)($stats['complete'] ?? 0);
$stats['pending'] = (int)($stats['pending'] ?? 0);
$stats['revision'] = (int)($stats['revision'] ?? 0);

// User count.
$totalUsers = (int)$userModel->count();

// Additional report statistics.
$last30Days = (int)$reportModel->getCountLastDays(30, true);

// Chart data.
$monthlyReports = $reportModel->getMonthlyCounts(6, true);
$statusDist = $reportModel->getStatusDistribution(true);

// Recent retrieval activities.
$recentLogs = $retrievalLogModel->getAll(10);

$monthlyReports = is_array($monthlyReports)
    ? $monthlyReports
    : [];

$statusDist = is_array($statusDist)
    ? $statusDist
    : [];

$recentLogs = is_array($recentLogs)
    ? $recentLogs
    : [];

// Prepare chart data.
$monthlyLabels = array_column($monthlyReports, 'month');
$monthlyValues = array_map(
    'intval',
    array_column($monthlyReports, 'count')
);

$statusLabels = array_column($statusDist, 'status');
$statusValues = array_map(
    'intval',
    array_column($statusDist, 'count')
);

$statusColors = array_map(
    static function ($status) {
        $colors = [
            'Complete' => '#16A34A',
            'Pending' => '#F59E0B',
            'For Revision' => '#E52430'
        ];

        return $colors[$status] ?? '#64748B';
    },
    $statusLabels
);

// Percentage calculations.
$completePct = $stats['total'] > 0
    ? (int)round(($stats['complete'] / $stats['total']) * 100)
    : 0;

$pendingPct = $stats['total'] > 0
    ? (int)round(($stats['pending'] / $stats['total']) * 100)
    : 0;

$revisionPct = $stats['total'] > 0
    ? (int)round(($stats['revision'] / $stats['total']) * 100)
    : 0;

/* =========================================
   PAGE CONFIGURATION
========================================= */

$pageTitle = 'Admin Dashboard - ' . APP_NAME;
$bodyClass = 'dashboard-compact';

$extraCss = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>';

$extraJs = '<script>window.APP_URL = ' .
    json_encode(APP_URL) .
    ';</script>'
    . '<script src="' . e(APP_URL) . '/assets/js/dashboard.js"></script>';

include __DIR__ . '/../includes/header.php';

?>
<!-- =========================================
     SUMMARY CARDS
========================================= -->

<div class="stats-grid stats-grid-compact">

    <!-- Total Reports -->
    <div class="stat-card">
        <div class="stat-icon stat-icon-primary">
            <i class="bi bi-file-earmark-text"></i>
        </div>

        <div class="stat-body">
            <div class="stat-label">Total Reports</div>

            <div class="stat-number">
                <?= number_format($stats['total']) ?>
            </div>
        </div>

        <div class="stat-footer">
            <span class="badge badge-primary">All Time</span>

            <span>
                Last 30 days:
                <strong><?= number_format($last30Days) ?></strong>
            </span>
        </div>
    </div>

    <!-- Completed -->
    <div class="stat-card">
        <div class="stat-icon stat-icon-success">
            <i class="bi bi-check-circle"></i>
        </div>

        <div class="stat-body">
            <div class="stat-label">Completed</div>

            <div class="stat-number text-success">
                <?= number_format($stats['complete']) ?>
            </div>
        </div>

        <div class="stat-footer">
            <span class="badge badge-success">
                <?= $completePct ?>%
            </span>

            <span>Completion Rate</span>
        </div>
    </div>

    <!-- Pending -->
    <div class="stat-card">
        <div class="stat-icon stat-icon-amber">
            <i class="bi bi-hourglass-split"></i>
        </div>

        <div class="stat-body">
            <div class="stat-label">Pending Review</div>

            <div class="stat-number text-warning">
                <?= number_format($stats['pending']) ?>
            </div>
        </div>

        <div class="stat-footer">
            <span class="badge badge-warning">
                <?= $pendingPct ?>%
            </span>

            <span>Requires Action</span>
        </div>
    </div>

    <!-- For Revision -->
    <div class="stat-card">
        <div class="stat-icon stat-icon-danger">
            <i class="bi bi-arrow-repeat"></i>
        </div>

        <div class="stat-body">
            <div class="stat-label">For Revision</div>

            <div class="stat-number text-danger">
                <?= number_format($stats['revision']) ?>
            </div>
        </div>

        <div class="stat-footer">
            <span class="badge badge-danger">
                <?= $revisionPct ?>%
            </span>

            <span>Needs Attention</span>
        </div>
    </div>

    <!-- Total Users -->
    <div class="stat-card">
        <div class="stat-icon stat-icon-info">
            <i class="bi bi-people"></i>
        </div>

        <div class="stat-body">
            <div class="stat-label">Total Users</div>

            <div class="stat-number text-info">
                <?= number_format($totalUsers) ?>
            </div>
        </div>

        <div class="stat-footer">
            <span class="badge badge-info">Registered</span>
            <span>Accounts</span>
        </div>
    </div>

</div>

<!-- =========================================
     ANALYTICS CHARTS
========================================= -->

<div class="row g-4 mb-4">

    <!-- Monthly Submission Volume -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">

            <div class="card-header">
                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-line text-primary"></i>
                    Monthly Submission Volume
                </h6>

                <div class="btn-group btn-group-sm">
                    <button type="button"
                            class="btn btn-outline-primary active"
                            data-period="6">
                        6M
                    </button>

                    <button type="button"
                            class="btn btn-outline-primary"
                            data-period="12">
                        12M
                    </button>
                </div>
            </div>

            <div class="card-body chart-container-md">
                <canvas id="monthlyChart"></canvas>
            </div>

        </div>
    </div>

    <!-- Report Status Distribution -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">

            <div class="card-header">
                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-pie-chart text-primary"></i>
                    Report Status Distribution
                </h6>
            </div>

            <div class="card-body chart-container-md">
                <canvas id="statusChart"></canvas>
            </div>

        </div>
    </div>

</div>

<!-- =========================================
     RECENT ACTIVITY STREAM
========================================= -->

<div class="row g-4">

    <div class="col-12">
        <div class="card">

            <div class="card-header">
                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history text-primary"></i>
                    Recent Retrieval Activities
                </h6>

                <a href="<?= e(APP_URL) ?>/admin/retrieval_logs.php"
                   class="btn btn-light text-secondary">
                    View All Activity
                </a>
            </div>

            <div class="card-body p-0">

                <?php if (!empty($recentLogs)): ?>

                    <div class="activity-timeline">

                        <?php foreach ($recentLogs as $log): ?>

                            <?php
                            $found = (string)($log['found'] ?? '');

                            $activityIcon = $found === 'Yes'
                                ? 'check-circle-fill'
                                : ($found === 'No'
                                    ? 'x-circle-fill'
                                    : 'dash-circle-fill');

                            $activityBg = $found === 'Yes'
                                ? 'text-success'
                                : ($found === 'No'
                                    ? 'text-danger'
                                    : 'text-warning');
                            ?>

                            <div class="activity-item d-flex align-items-start gap-3">

                                <div class="activity-icon flex-shrink-0">
                                    <i class="bi bi-<?= e($activityIcon) ?> fs-5 <?= e($activityBg) ?>"></i>
                                </div>

                                <div class="flex-grow-1 min-w-0">

                                    <div class="fw-semibold text-dark text-truncate activity-text">
                                        <?= e($log['requested_report'] ?? 'Untitled Request') ?>
                                    </div>

                                    <div class="text-muted small activity-meta">

                                        <?php if (!empty($log['teacher'])): ?>

                                            <span class="fw-medium text-secondary">
                                                <?= e($log['teacher']) ?>
                                            </span>

                                            • <?= e($log['report_type'] ?? 'Report') ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                Unlinked Query
                                            </span>

                                        <?php endif; ?>

                                        <?php if (!empty($log['start_time'])): ?>

                                            • <i class="bi bi-clock me-1"></i>
                                            <?= e(formatDateTime($log['start_time'])) ?>

                                        <?php endif; ?>

                                    </div>
                                </div>

                                <?php if (
                                    isset($log['retrieval_seconds']) &&
                                    $log['retrieval_seconds'] !== null
                                ): ?>

                                    <span class="badge badge-secondary ms-2 flex-shrink-0">
                                        <i class="bi bi-stopwatch me-1"></i>
                                        <?= e($log['retrieval_seconds']) ?>s
                                    </span>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-state">
                        <i class="bi bi-clock-history empty-icon"></i>

                        <p class="text-muted small mt-2 mb-0">
                            No recent document retrieval activity logged.
                        </p>
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>

</div>

<!-- =========================================
     CHART DATA
========================================= -->

<script>
window.dashboardData = {
    monthly: {
        labels: <?= json_encode(
            $monthlyLabels,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>,

        data: <?= json_encode(
            $monthlyValues,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>
    },

    status: {
        labels: <?= json_encode(
            $statusLabels,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>,

        data: <?= json_encode(
            $statusValues,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>,

        colors: <?= json_encode(
            $statusColors,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>
    }
};
</script>

<style>
    .dashboard-compact {
        --deped-blue: #082F70;
        --deped-navy: #10254D;
        --deped-gold: #FFD100;
        --deped-red: #E52430;
        --deped-soft-blue: #EAF2FF;
    }

    .dashboard-compact .page-header {
        background: linear-gradient(135deg, var(--deped-blue) 0%, #1d4ed8 35%, var(--deped-navy) 100%);
        border: none;
        box-shadow: 0 18px 36px rgba(8, 47, 112, 0.16);
        color: #fff;
    }

    .dashboard-compact .page-header .page-title,
    .dashboard-compact .page-header p,
    .dashboard-compact .page-header strong {
        color: #fff;
    }

    .dashboard-compact .page-header p {
        opacity: 0.9;
    }

    .dashboard-compact .page-actions .btn-primary {
        background: var(--deped-gold);
        border-color: var(--deped-gold);
        color: var(--deped-navy);
        font-weight: 700;
        box-shadow: none;
    }

    .dashboard-compact .page-actions .btn-primary:hover,
    .dashboard-compact .page-actions .btn-primary:focus {
        background: #f7d638;
        border-color: #f7d638;
        color: var(--deped-navy);
    }

    .dashboard-compact .page-actions .btn-light {
        background: rgba(255, 255, 255, 0.12);
        border-color: rgba(255, 255, 255, 0.28);
        color: #fff;
    }

    .dashboard-compact .page-actions .btn-light:hover,
    .dashboard-compact .page-actions .btn-light:focus {
        background: rgba(255, 255, 255, 0.18);
        border-color: rgba(255, 255, 255, 0.36);
        color: #fff;
    }

    .dashboard-compact .card,
    .dashboard-compact .stat-card {
        border-color: rgba(16, 37, 77, 0.09);
        box-shadow: 0 10px 20px rgba(15, 23, 42, 0.04);
    }

    .dashboard-compact .card-header .bi,
    .dashboard-compact .card-header .text-primary {
        color: var(--deped-blue) !important;
    }

    .dashboard-compact .btn-group .btn-outline-primary {
        border-color: var(--deped-blue);
        color: var(--deped-blue);
    }

    .dashboard-compact .btn-group .btn-outline-primary.active,
    .dashboard-compact .btn-group .btn-outline-primary:hover,
    .dashboard-compact .btn-group .btn-outline-primary:focus {
        background: var(--deped-blue);
        border-color: var(--deped-blue);
        color: #fff;
    }

    .dashboard-compact .stat-icon-primary {
        background: linear-gradient(135deg, var(--deped-blue) 0%, #1d4ed8 100%);
    }

    .dashboard-compact .stat-icon-success {
        background: linear-gradient(135deg, #159a49 0%, #22c55e 100%);
    }

    .dashboard-compact .stat-icon-amber {
        background: linear-gradient(135deg, #d89b00 0%, var(--deped-gold) 100%);
    }

    .dashboard-compact .stat-icon-danger {
        background: linear-gradient(135deg, var(--deped-red) 0%, #f75d5d 100%);
    }

    .dashboard-compact .stat-icon-info {
        background: linear-gradient(135deg, #0f8cc7 0%, #38bdf8 100%);
    }

    .dashboard-compact .badge-primary {
        background: var(--deped-blue);
        color: #fff;
    }

    .dashboard-compact .badge-warning {
        background: rgba(255, 209, 0, 0.18);
        color: #8a6500;
    }

    .dashboard-compact .badge-success {
        background: rgba(22, 163, 74, 0.12);
        color: #166534;
    }

    .dashboard-compact .badge-danger {
        background: rgba(229, 36, 48, 0.12);
        color: #b91c1c;
    }

    .dashboard-compact .badge-info {
        background: rgba(14, 165, 233, 0.12);
        color: #0c4a6e;
    }

    .dashboard-compact .activity-icon {
        background: var(--deped-soft-blue);
    }

    .dashboard-compact .activity-icon.activity-icon-success {
        background: rgba(22, 163, 74, 0.10);
    }

    .dashboard-compact .activity-icon.activity-icon-warning {
        background: rgba(255, 209, 0, 0.12);
    }

    .dashboard-compact .activity-icon.activity-icon-danger {
        background: rgba(229, 36, 48, 0.10);
    }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
