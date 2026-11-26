<?php
declare(strict_types=1);

/**
 * EFindIt - Teacher Reports
 * View and manage submitted reports.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

requireLogin();
requireTeacher();

/*
|--------------------------------------------------------------------------
| PAGINATION AND SEARCH
|--------------------------------------------------------------------------
*/

$page = max(1, (int)($_GET['page'] ?? 1));

$perPage = max(
    1,
    min(
        (int)($_GET['per_page'] ?? DEFAULT_PAGE_SIZE),
        MAX_PAGE_SIZE
    )
);

$searchInput = $_GET['q'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';
$offset = ($page - 1) * $perPage;

$currentUser = currentUser();

$teacherDefault = trim((string)(
    $currentUser['fullname']
    ?? $_SESSION['full_name']
    ?? $_SESSION['username']
    ?? $currentUser['username']
    ?? ''
));

/*
|--------------------------------------------------------------------------
| RETRIEVE REPORTS
|--------------------------------------------------------------------------
*/

$teacherId = (int)($currentUser['id'] ?? 0);
$total = $reportModel->countForTeacher($teacherId, $search);
$reports = $reportModel->getAllForTeacher($teacherId, $search, $perPage, $offset);

$pagination = paginate($page, $perPage, $total);

$pageTitle = 'Reports - ' . APP_NAME;
$bodyClass = '';

/*
|--------------------------------------------------------------------------
| SUBMIT REPORT TO ADMIN
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'submit_report'
) {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        setFlash('error', 'Invalid CSRF token.');

    } else {

        $id = (int)($_POST['report_id'] ?? 0);

        if ($id > 0) {

            $report = $reportModel->findById($id);

            if (!$report) {

                setFlash('error', 'Report not found.');

            } elseif (!teacherOwnsReport($report, $currentUser)) {

                setFlash('error', 'You can only submit your own reports.');

            } else {

                $updateData = [
                    'status' => 'Pending'
                ];

                if (empty($report['date_submitted'])) {
                    $updateData['date_submitted'] = date('Y-m-d');
                }

                $reportModel->update($id, $updateData);

                setFlash('success', 'Report submitted successfully and sent to the admin for review.');
            }

        } else {

            setFlash('error', 'Invalid report ID.');

        }
    }

    $redirectParams = [
        'page' => max(1, (int)($_POST['page'] ?? 1)),
        'q' => trim((string)($_POST['q'] ?? ''))
    ];

    header(
        'Location: ' . APP_URL . '/teacher/reports.php?'
        . http_build_query($redirectParams)
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| MODAL CSS
|--------------------------------------------------------------------------
*/

$extraCss = <<<'CSS'
<style>

/* ==========================================
   ADD REPORT MODAL
========================================== */

#addReportModal.modal {
    position: fixed !important;
    inset: 0 !important;

    width: 100% !important;
    height: 100% !important;

    z-index: 1060 !important;

    overflow-x: hidden !important;
    overflow-y: auto !important;

    padding: 20px !important;

    background: rgba(15, 23, 42, 0.55) !important;

    backdrop-filter: blur(3px);
}

/* Hidden modal */

#addReportModal.modal:not(.show) {
    display: none !important;
}

/* Visible modal */

#addReportModal.modal.show {
    display: block !important;
}

/* Modal dialog */

#addReportModal .modal-dialog {
    display: flex !important;

    align-items: center !important;
    justify-content: center !important;

    width: 100% !important;
    max-width: 1050px !important;

    min-height: calc(100% - 1px) !important;

    margin: 0 auto !important;

    transform: none !important;
}

/* Modal content */

#addReportModal .modal-content {
    display: flex !important;
    flex-direction: column !important;

    width: 100% !important;

    max-height: calc(100vh - 40px) !important;
    max-height: calc(100dvh - 40px) !important;

    overflow: hidden !important;

    background: #ffffff !important;

    border: none !important;
    border-radius: 14px !important;

    padding: 0 !important;
    margin: 0 !important;

    box-shadow: 0 15px 45px rgba(0,0,0,.20) !important;
}

/* Modal header */

#addReportModal .modal-header {
    display: flex !important;

    align-items: center !important;
    justify-content: space-between !important;

    flex-shrink: 0 !important;

    width: 100% !important;

    padding: 20px 25px !important;

    margin: 0 !important;

    background: #ffffff !important;

    border-bottom: 1px solid #e5e7eb !important;
}

#addReportModal .modal-title {
    margin: 0 !important;

    color: #1e293b !important;

    font-size: 19px !important;
    font-weight: 700 !important;
}

#addReportModal .btn-close {
    flex-shrink: 0;
}

/* Modal body */

#addReportModal .modal-body {
    flex: 1 1 auto !important;

    min-height: 0 !important;

    width: 100% !important;

    padding: 25px !important;

    overflow-y: auto !important;
    overflow-x: hidden !important;

    background: #ffffff !important;
}

/* Form */

#addReportModal form {
    width: 100% !important;
    margin: 0 !important;
}

#addReportModal .row {
    margin-top: 0 !important;
}

/* Labels */

#addReportModal .form-label {
    display: block !important;

    margin-bottom: 8px !important;

    color: #334155 !important;

    font-size: 14px !important;
    font-weight: 600 !important;
}

/* Inputs */

#addReportModal .form-control,
#addReportModal .form-select {
    display: block !important;

    width: 100% !important;
    min-height: 44px !important;

    padding: 10px 13px !important;

    color: #334155 !important;

    background-color: #ffffff !important;

    border: 1px solid #cbd5e1 !important;
    border-radius: 8px !important;

    box-shadow: none !important;
}

#addReportModal textarea.form-control {
    min-height: 100px !important;
    resize: vertical;
}

/* Input focus */

#addReportModal .form-control:focus,
#addReportModal .form-select:focus {
    border-color: #2563eb !important;

    box-shadow: 0 0 0 3px rgba(37,99,235,.12) !important;
}

/* File input */

#addReportModal input[type="file"] {
    padding: 8px 12px !important;
}

/* Form helper */

#addReportModal .form-text {
    margin-top: 7px !important;

    color: #64748b !important;
    font-size: 12px !important;
}

/* Form buttons */

#addReportModal .modal-body form > .d-flex {
    display: flex !important;

    align-items: center !important;
    flex-wrap: wrap;

    gap: 10px !important;

    margin-top: 24px !important;
    padding-top: 18px !important;

    border-top: 1px solid #e5e7eb;
}

#addReportModal .btn {
    border-radius: 7px !important;
    padding: 10px 18px !important;
}

/* Backdrop */

.modal-backdrop {
    z-index: 1055 !important;
}

/* Prevent background scrolling */

body.modal-open {
    overflow: hidden !important;
}

/* ==========================================
   RESPONSIVE MODAL
========================================== */

@media (max-width: 767px) {

    #addReportModal.modal {
        padding: 10px !important;
    }

    #addReportModal .modal-dialog {
        max-width: 100% !important;
        min-height: 100% !important;
    }

    #addReportModal .modal-content {
        max-height: calc(100vh - 20px) !important;
        max-height: calc(100dvh - 20px) !important;
    }

    #addReportModal .modal-header {
        padding: 16px !important;
    }

    #addReportModal .modal-body {
        padding: 16px !important;
    }

    #addReportModal .modal-body form > .d-flex {
        flex-direction: column;
        align-items: stretch !important;
    }

    #addReportModal .modal-body form > .d-flex .btn {
        width: 100%;
    }
}

</style>
CSS;

/*
|--------------------------------------------------------------------------
| MODAL JAVASCRIPT
|--------------------------------------------------------------------------
*/

$extraJs = <<<'JS'
<script>
document.addEventListener("DOMContentLoaded", function () {

    /*
    |--------------------------------------------------------------------------
    | ADD REPORT MODAL
    |--------------------------------------------------------------------------
    */

    const modalElement = document.getElementById("addReportModal");

    if (modalElement) {

        // Move modal directly inside body
        // to prevent sidebar and parent container conflicts.
        if (modalElement.parentElement !== document.body) {
            document.body.appendChild(modalElement);
        }

        // Initialize Bootstrap modal
        if (typeof bootstrap !== "undefined") {

            const modalInstance = bootstrap.Modal.getOrCreateInstance(
                modalElement,
                {
                    backdrop: true,
                    keyboard: true,
                    focus: true
                }
            );

            // Open modal
            document.querySelectorAll(
                '[data-bs-target="#addReportModal"]'
            ).forEach(function (button) {

                button.addEventListener("click", function (event) {
                    event.preventDefault();
                    modalInstance.show();
                });

            });

        } else {

            console.error("Bootstrap JavaScript is not loaded.");

        }

        // Existing AJAX form handler
        if (typeof setupModalForm === "function") {

            setupModalForm(
                "addReportModal",
                "addReportForm",
                function (data) {

                    if (data.redirect) {
                        window.location.href = data.redirect;
                    }

                }
            );

        }
    }

});
</script>
JS;

/*
|--------------------------------------------------------------------------
| PAGE HEADER
|--------------------------------------------------------------------------
*/

include __DIR__ . '/../includes/header.php';

?>

<!-- ==========================================
     PAGE HEADER
========================================== -->

<div class="page-header">

    <div class="page-header-left">

        <h1 class="page-title h3 fw-bold mb-0">
            Reports
        </h1>

        <p class="text-muted mb-0">

            <span class="fw-semibold text-primary">
                <?= number_format($total) ?>
            </span>

            report(s) available

        </p>

    </div>

    <div class="d-flex gap-2 flex-wrap">

        <button
            type="button"
            class="btn btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#addReportModal"
        >

            <i class="bi bi-plus-lg me-1"></i>
            Add Report

        </button>

    </div>

</div>


<!-- ==========================================
     ADD REPORT MODAL
========================================== -->

<div
    class="modal fade"
    id="addReportModal"
    tabindex="-1"
    aria-labelledby="addReportModalLabel"
    aria-hidden="true"
>

    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content">

            <!-- Modal Header -->

            <div class="modal-header">

                <h5 class="modal-title" id="addReportModalLabel">

                    <i class="bi bi-plus-lg me-1"></i>
                    Add Report

                </h5>

            </div>


            <!-- Modal Body -->

            <div class="modal-body">

                <form
                    method="POST"
                    action="<?= e(APP_URL) ?>/reports/add.php"
                    enctype="multipart/form-data"
                    class="needs-validation"
                    id="addReportForm"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(generateCsrfToken()) ?>"
                    >

                    <input
                        type="hidden"
                        name="redirect"
                        value="<?= e(APP_URL) ?>/teacher/reports.php"
                    >


                    <div class="row g-3">

                        <!-- Teacher -->

                        <div class="col-12 col-md-6">

                            <label for="teacher" class="form-label">
                                Teacher <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="teacher"
                                name="teacher"
                                value="<?= e($teacherDefault) ?>"
                                required
                            >

                        </div>


                        <!-- Report Type -->

                        <div class="col-12 col-md-6">

                            <label for="report_type" class="form-label">
                                Report Type <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="report_type"
                                name="report_type"
                                required
                                placeholder="e.g., SF1 - School Register"
                            >

                        </div>


                        <!-- School Year -->

                        <div class="col-12 col-md-6">

                            <label for="school_year" class="form-label">
                                School Year <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="school_year"
                                name="school_year"
                                required
                                placeholder="e.g., 2025-2026"
                            >

                        </div>


                        <!-- Date Submitted -->

                        <div class="col-12 col-md-6">

                            <label for="date_submitted" class="form-label">
                                Date Submitted
                            </label>

                            <input
                                type="date"
                                class="form-control"
                                id="date_submitted"
                                name="date_submitted"
                            >

                        </div>


                        <!-- Status -->

                        <div class="col-12 col-md-6">

                            <label for="status" class="form-label">
                                Status <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="status"
                                name="status"
                                required
                                placeholder="e.g., Pending"
                            >

                        </div>


                        <!-- Electronic Location -->

                        <div class="col-12 col-md-6">

                            <label for="electronic_location" class="form-label">
                                Electronic Location
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="electronic_location"
                                name="electronic_location"
                                placeholder="e.g., Google Drive folder link, server path"
                            >

                        </div>


                        <!-- Hard Copy Location -->

                        <div class="col-12 col-md-6">

                            <label for="hard_copy_location" class="form-label">
                                Hard Copy Location
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="hard_copy_location"
                                name="hard_copy_location"
                                placeholder="e.g., Filing cabinet A, drawer 3"
                            >

                        </div>


                        <!-- File Upload -->

                        <div class="col-12">

                            <label for="file" class="form-label">
                                Attach File
                            </label>

                            <input
                                type="file"
                                class="form-control"
                                id="file"
                                name="file"
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.txt"
                            >

                            <div class="form-text">
                                Max file size: 25MB. Allowed:
                                PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX,
                                JPG, PNG, GIF, WebP, TXT
                            </div>

                        </div>


                        <!-- Remarks -->

                        <div class="col-12">

                            <label for="remarks" class="form-label">
                                Remarks
                            </label>

                            <textarea
                                class="form-control"
                                id="remarks"
                                name="remarks"
                                rows="3"
                                placeholder="Additional notes..."
                            ></textarea>

                        </div>

                    </div>


                    <!-- Form Buttons -->

                    <div class="d-flex gap-2 mt-4">

                        <button type="submit" class="btn btn-primary">

                            <i class="bi bi-save me-1"></i>
                            Save Report

                        </button>

                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal"
                        >

                            Cancel

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>


<!-- ==========================================
     REPORTS TABLE
========================================== -->

<div class="card">

    <div class="card-body p-0">

        <?php if (!empty($reports)): ?>

            <div class="table-responsive">

                <table
                    class="table table-hover mb-0 align-middle queue-table"
                    style="font-size: 12px;"
                >

                    <thead>

                        <!-- Search -->

                        <tr class="table-search-row">

                            <td colspan="9">

                                <form
                                    method="GET"
                                    class="d-flex justify-content-end gap-2 mb-0"
                                >

                                    <div
                                        class="search-box"
                                        style="max-width: 300px;"
                                    >

                                        <i class="bi bi-search search-icon"></i>

                                        <input
                                            type="text"
                                            class="form-control"
                                            name="q"
                                            value="<?= e($search) ?>"
                                            placeholder="Search by teacher, type, year, status..."
                                        >

                                    </div>

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-primary"
                                    >

                                        <i class="bi bi-search me-1"></i>
                                        Search

                                    </button>

                                    <?php if ($search !== ''): ?>

                                        <a
                                            href="<?= e(APP_URL) ?>/teacher/reports.php"
                                            class="btn btn-sm btn-outline-secondary"
                                        >

                                            <i class="bi bi-x me-1"></i>
                                            Clear

                                        </a>

                                    <?php endif; ?>

                                </form>

                            </td>

                        </tr>


                        <!-- Table Headers -->

                        <tr>

                            <th style="width: 12%;">Teacher</th>
                            <th style="width: 15%;">Report</th>
                            <th style="width: 10%;">School Year</th>
                            <th style="width: 12%;">Date Submitted</th>
                            <th style="width: 10%;">Status</th>
                            <th style="width: 15%;">Electronic Location</th>
                            <th style="width: 15%;">Hard Copy Location</th>
                            <th style="width: 8%;">File</th>
                            <th style="width: 13%;">Actions</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($reports as $report): ?>

                            <tr>

                                <!-- Teacher -->

                                <td>
                                    <?= e($report['teacher'] ?? '-') ?>
                                </td>


                                <!-- Report -->

                                <td>
                                    <?= e($report['report_type'] ?? '-') ?>
                                </td>


                                <!-- School Year -->

                                <td>
                                    <?= e($report['school_year'] ?? '-') ?>
                                </td>


                                <!-- Date Submitted -->

                                <td>

                                    <?php if (!empty($report['date_submitted'])): ?>

                                        <?= e(formatDate($report['date_submitted'])) ?>

                                    <?php else: ?>

                                        -

                                    <?php endif; ?>

                                </td>


                                <!-- Status -->

                                <td>

                                    <span class="badge <?= e('badge-' . getStatusBadgeClass($report['status'] ?? '')) ?>">

                                        <?= e($report['status'] ?? '-') ?>

                                    </span>

                                </td>


                                <!-- Electronic Location -->

                                <td>
                                    <?= e($report['electronic_location'] ?? '-') ?>
                                </td>


                                <!-- Hard Copy Location -->

                                <td>
                                    <?= e($report['hard_copy_location'] ?? '-') ?>
                                </td>


                                <!-- File -->

                                <td>

                                    <?php if (!empty($report['stored_file'])): ?>

                                        <a
                                            href="<?= e(APP_URL) ?>/teacher/open_file.php?id=<?= (int)$report['id'] ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-decoration-none"
                                        >

                                            <i class="bi bi-file-earmark me-1"></i>
                                            Open File

                                        </a>

                                    <?php else: ?>

                                        <span class="text-muted small">
                                            No file
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- Actions -->

                                <td class="text-nowrap">

                                    <div class="btn-action-group table-actions">

                                        <!-- Edit -->

                                        <a
                                            href="<?= e(APP_URL) ?>/reports/add.php?edit=<?= (int)$report['id'] ?>"
                                            class="btn-action btn-action-edit"
                                        >

                                            <i class="bi bi-pencil"></i>
                                            <span>Edit</span>

                                        </a>


                                        <!-- Submit -->

                                        <?php if (empty($report['date_submitted'])): ?>
                                        <form
                                            method="POST"
                                            action="<?= e(APP_URL) ?>/teacher/reports.php"
                                            class="d-inline"
                                        >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="submit_report"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(generateCsrfToken()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="report_id"
                                                value="<?= (int)$report['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="page"
                                                value="<?= $page ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="q"
                                                value="<?= e($search) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn-action btn-action-edit"
                                            >

                                                <i class="bi bi-send"></i>
                                                <span>Submit</span>

                                            </button>

                                        </form>
                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


            <!-- ==========================================
                 PAGINATION
            ========================================== -->

            <?php if ($pagination['total_pages'] > 1): ?>

                <div class="card-footer">

                    <nav aria-label="Report pagination">

                        <ul class="pagination pagination-sm justify-content-center mb-0">

                            <?php if ($pagination['has_prev']): ?>

                                <li class="page-item">

                                    <a
                                        class="page-link"
                                        href="?<?= http_build_query([
                                            'page' => $pagination['page'] - 1,
                                            'q' => $search,
                                            'per_page' => $perPage
                                        ]) ?>"
                                    >

                                        Previous

                                    </a>

                                </li>

                            <?php endif; ?>


                            <?php

                            for (
                                $i = max(1, $pagination['page'] - 2);
                                $i <= min(
                                    $pagination['total_pages'],
                                    $pagination['page'] + 2
                                );
                                $i++
                            ):

                            ?>

                                <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>">

                                    <a
                                        class="page-link"
                                        href="?<?= http_build_query([
                                            'page' => $i,
                                            'q' => $search,
                                            'per_page' => $perPage
                                        ]) ?>"
                                    >

                                        <?= $i ?>

                                    </a>

                                </li>

                            <?php endfor; ?>


                            <?php if ($pagination['has_next']): ?>

                                <li class="page-item">

                                    <a
                                        class="page-link"
                                        href="?<?= http_build_query([
                                            'page' => $pagination['page'] + 1,
                                            'q' => $search,
                                            'per_page' => $perPage
                                        ]) ?>"
                                    >

                                        Next

                                    </a>

                                </li>

                            <?php endif; ?>

                        </ul>

                    </nav>

                </div>

            <?php endif; ?>


        <?php else: ?>


            <!-- Empty State -->

            <div class="empty-state">

                <i class="bi bi-file-earmark-text empty-icon"></i>

                <p class="text-muted mt-2 mb-0">
                    No reports found matching your criteria.
                </p>

            </div>


        <?php endif; ?>

    </div>

</div>


<?php include __DIR__ . '/../includes/footer.php'; ?>
