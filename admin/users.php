<?php
declare(strict_types=1);

/**
 * EFindIt - Admin User Management
 * Manage teacher accounts.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$users = $userModel->getAll();
$csrfToken = generateCsrfToken();

$pageTitle = 'Manage Teachers - ' . APP_NAME;
$extraJs = '<script src="' . e(APP_URL) . '/assets/js/admin-users.js?v=' . APP_VERSION . '"></script>';

/*
|--------------------------------------------------------------------------
| MODAL CSS (same style as teacher/reports.php Add Report modal)
|--------------------------------------------------------------------------
*/

$extraCss = <<<'CSS'
<style>
/* ==========================================
   ADMIN USER MODALS
========================================== */
#addTeacherModal.modal,
#editTeacherModal.modal,
#resetPasswordModal.modal {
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
#addTeacherModal.modal:not(.show),
#editTeacherModal.modal:not(.show),
#resetPasswordModal.modal:not(.show) {
    display: none !important;
}

/* Visible modal */
#addTeacherModal.modal.show,
#editTeacherModal.modal.show,
#resetPasswordModal.modal.show {
    display: block !important;
}

/* Modal dialog */
#addTeacherModal .modal-dialog,
#editTeacherModal .modal-dialog,
#resetPasswordModal .modal-dialog {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 100% !important;
    max-width: 540px !important;
    min-height: calc(100% - 1px) !important;
    margin: 0 auto !important;
    transform: none !important;
}

/* Modal content */
#addTeacherModal .modal-content,
#editTeacherModal .modal-content,
#resetPasswordModal .modal-content {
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
#addTeacherModal .modal-header,
#editTeacherModal .modal-header,
#resetPasswordModal .modal-header {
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

#addTeacherModal .modal-title,
#editTeacherModal .modal-title,
#resetPasswordModal .modal-title {
    margin: 0 !important;
    color: #1e293b !important;
    font-size: 19px !important;
    font-weight: 700 !important;
}

#addTeacherModal .btn-close,
#editTeacherModal .btn-close,
#resetPasswordModal .btn-close {
    flex-shrink: 0;
}

/* Modal body */
#addTeacherModal .modal-body,
#editTeacherModal .modal-body,
#resetPasswordModal .modal-body {
    flex: 1 1 auto !important;
    min-height: 0 !important;
    width: 100% !important;
    padding: 25px !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
    background: #ffffff !important;
}

/* Form */
#addTeacherModal form,
#editTeacherModal form,
#resetPasswordModal form {
    display: flex !important;
    flex: 1 1 auto !important;
    flex-direction: column !important;
    min-height: 0 !important;
    width: 100% !important;
    margin: 0 !important;
}

/* Labels */
#addTeacherModal .form-label,
#editTeacherModal .form-label,
#resetPasswordModal .form-label {
    display: block !important;
    margin-bottom: 8px !important;
    color: #334155 !important;
    font-size: 14px !important;
    font-weight: 600 !important;
}

/* Inputs */
#addTeacherModal .form-control,
#editTeacherModal .form-control,
#resetPasswordModal .form-control,
#addTeacherModal .form-select,
#editTeacherModal .form-select,
#resetPasswordModal .form-select {
    display: block !important;
    width: 100% !important;
    min-height: 44px !important;
    height: 44px !important;
    padding: 10px 13px !important;
    color: #334155 !important;
    background-color: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 8px !important;
    box-shadow: none !important;
    box-sizing: border-box !important;
}

/* Textarea - same height as inputs */
#addTeacherModal textarea.form-control,
#editTeacherModal textarea.form-control,
#resetPasswordModal textarea.form-control {
    min-height: 44px !important;
    height: 44px !important;
    padding: 10px 13px !important;
    resize: vertical !important;
}

/* Input focus */
#addTeacherModal .form-control:focus,
#editTeacherModal .form-control:focus,
#resetPasswordModal .form-control:focus {
    border-color: #2563eb !important;
    box-shadow: 0 0 0 3px rgba(37,99,235,.12) !important;
}

/* File input */
#addTeacherModal input[type="file"],
#editTeacherModal input[type="file"],
#resetPasswordModal input[type="file"] {
    min-height: 44px !important;
    height: 44px !important;
    padding: 10px 13px !important;
}

/* Form helper */
#addTeacherModal .form-text,
#editTeacherModal .form-text,
#resetPasswordModal .form-text {
    margin-top: 7px !important;
    color: #64748b !important;
    font-size: 12px !important;
}

/* Form buttons */
#addTeacherModal .modal-footer,
#editTeacherModal .modal-footer,
#resetPasswordModal .modal-footer {
    display: flex !important;
    align-items: center !important;
    flex-wrap: wrap;
    gap: 10px !important;
    margin-top: 24px !important;
    padding-top: 18px !important;
    border-top: 1px solid #e5e7eb !important;
}

#addTeacherModal .btn,
#editTeacherModal .btn,
#resetPasswordModal .btn {
    border-radius: 7px !important;
    padding: 10px 18px !important;
}

/* Input wrapper */
#addTeacherModal .input-box,
#editTeacherModal .input-box,
#resetPasswordModal .input-box {
    position: relative !important;
    display: block !important;
    width: 100% !important;
    min-width: 0 !important;
}

/* All input fields must have equal width and height */
#addTeacherModal .input-box .form-control,
#editTeacherModal .input-box .form-control,
#resetPasswordModal .input-box .form-control {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    height: 48px !important;
    min-height: 48px !important;
    box-sizing: border-box !important;
}

/* Input icons */
#addTeacherModal .input-icon,
#editTeacherModal .input-icon,
#resetPasswordModal .input-icon {
    position: absolute !important;
    top: 50% !important;
    left: 14px !important;
    transform: translateY(-50%) !important;
    color: #64748b !important;
    font-size: 16px !important;
    z-index: 2 !important;
    pointer-events: none !important;
}

/* Space for icons */
#addTeacherModal .input-box .form-control,
#editTeacherModal .input-box .form-control,
#resetPasswordModal .input-box .form-control {
    padding-left: 42px !important;
}

/* Password toggle */
#addTeacherModal .password-toggle,
#editTeacherModal .password-toggle,
#resetPasswordModal .password-toggle {
    position: absolute !important;
    top: 50% !important;
    right: 14px !important;
    transform: translateY(-50%) !important;
    z-index: 3 !important;
    background: transparent !important;
    border: none !important;
    padding: 5px !important;
    cursor: pointer !important;
    color: #64748b !important;
    line-height: 1 !important;
}

#addTeacherModal .password-toggle i,
#editTeacherModal .password-toggle i,
#resetPasswordModal .password-toggle i {
    font-size: 16px !important;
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
   RESPONSIVE MODALS
========================================== */
@media (max-width: 767px) {
    #addTeacherModal.modal,
    #editTeacherModal.modal,
    #resetPasswordModal.modal {
        padding: 10px !important;
    }

    #addTeacherModal .modal-dialog,
    #editTeacherModal .modal-dialog,
    #resetPasswordModal .modal-dialog {
        max-width: 100% !important;
        min-height: 100% !important;
    }

    #addTeacherModal .modal-content,
    #editTeacherModal .modal-content,
    #resetPasswordModal .modal-content {
        max-height: calc(100vh - 20px) !important;
        max-height: calc(100dvh - 20px) !important;
    }

    #addTeacherModal .modal-header,
    #editTeacherModal .modal-header,
    #resetPasswordModal .modal-header {
        padding: 16px !important;
    }

    #addTeacherModal .modal-body,
    #editTeacherModal .modal-body,
    #resetPasswordModal .modal-body {
        padding: 16px !important;
    }

    #addTeacherModal .modal-footer,
    #editTeacherModal .modal-footer,
    #resetPasswordModal .modal-footer {
        flex-direction: column;
        align-items: stretch !important;
    }

    #addTeacherModal .modal-footer .btn,
    #editTeacherModal .modal-footer .btn,
    #resetPasswordModal .modal-footer .btn {
        width: 100%;
    }
}
</style>
CSS;

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title h3 fw-bold mb-0">Manage Teachers</h1>
        <p class="text-muted mb-0">
            <span class="fw-semibold text-primary"><?= number_format(count($users)) ?></span>
            teacher account(s) registered
        </p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
        <i class="bi bi-plus-lg me-1"></i> Add Teacher
    </button>
</div>

<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-semibold">Teacher Accounts</h5>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (!empty($users)): ?>
        <div class="table-responsive">
<table class="table table-hover mb-0" id="usersTable">
                 <thead>
                      <tr>
                          <th>#</th>
                          <th>Full Name</th>
                          <th>Username</th>
                          <th>Role</th>
                          <th>Status</th>
                          <th>Created</th>
                          <th class="text-end">Actions</th>
                      </tr>
                 </thead>
                 <tbody>
                     <?php foreach ($users as $index => $user): ?>
                     <?php
                         $isInactive = strtolower($user['status'] ?? 'active') === 'inactive';
                         $isCurrentUser = ($user['id'] ?? 0) === ($_SESSION['user_id'] ?? 0);
                         $isAdmin = $user['role'] === 'admin';
                     ?>
                    <tr class="<?= $isInactive ? 'table-row-inactive' : '' ?>">
                        <td><?= $index + 1 ?></td>
                        <td>
                            <span class="fw-medium <?= $isInactive ? 'text-muted' : 'text-dark' ?>">
                                <?= e($user['fullname'] ?? '—') ?>
                            </span>
                        </td>
                        <td>
                            <span class="fw-medium <?= $isInactive ? 'text-muted' : 'text-dark' ?>">
                                <?= e($user['username']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $user['role'] === 'admin' ? 'badge-warning' : 'badge-primary' ?>">
                                <?= e(ucfirst($user['role'])) ?>
                            </span>
                        </td>
                         <td>
                             <?php if ($isInactive): ?>
                                 <span class="badge bg-danger">Inactive</span>
                             <?php else: ?>
                                 <span class="badge bg-success">Active</span>
                             <?php endif; ?>
                         </td>
                         <td><?= e(formatDateTime($user['created_at'] ?? '')) ?></td>
                          <td class="text-end">
                              <?php if (!$isAdmin && !$isCurrentUser): ?>
                                  <div class="d-flex justify-content-end gap-2">
                                     <button type="button" class="btn btn-sm btn-outline-secondary edit-user-btn"
                                         data-user-id="<?= e($user['id']) ?>"
                                         data-bs-toggle="modal"
                                         data-bs-target="#editTeacherModal">
                                         <i class="bi bi-pencil"></i> Edit
                                     </button>
                                     <button type="button" class="btn btn-sm btn-outline-warning reset-password-btn"
                                         data-user-id="<?= e($user['id']) ?>"
                                         data-username="<?= e($user['username']) ?>"
                                         data-bs-toggle="modal"
                                         data-bs-target="#resetPasswordModal"
                                         title="Reset password for <?= e($user['username']) ?>">
                                         <i class="bi bi-key"></i> Reset
                                     </button>
                                     <?php if ($isInactive): ?>
                                         <form method="POST" action="<?= e(APP_URL) ?>/admin/deactivate_user.php"
                                               class="d-inline toggle-status-form"
                                               data-confirm="Are you sure you want to activate this teacher account? The account will be able to log in."
                                               data-user-id="<?= e($user['id']) ?>">
                                             <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                             <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                             <button type="submit" class="btn btn-sm btn-outline-success toggle-status-btn"
                                                 data-user-id="<?= e($user['id']) ?>">
                                                 <i class="bi bi-person-check"></i> Activate
                                             </button>
                                         </form>
                                     <?php else: ?>
                                         <form method="POST" action="<?= e(APP_URL) ?>/admin/deactivate_user.php"
                                               class="d-inline toggle-status-form"
                                               data-confirm="Are you sure you want to deactivate this teacher account? The account will be unable to log in until reactivated."
                                               data-user-id="<?= e($user['id']) ?>">
                                             <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                             <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                             <button type="submit" class="btn btn-sm btn-outline-danger toggle-status-btn"
                                                 data-user-id="<?= e($user['id']) ?>">
                                                 <i class="bi bi-person-x"></i> Deactivate
                                             </button>
                                         </form>
                                     <?php endif; ?>
                                 </div>
                             <?php else: ?>
                                 <span class="text-muted small">Protected</span>
                             <?php endif; ?>
                         </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-people empty-icon"></i>
            <p class="text-muted mt-2 mb-0">No teacher accounts found.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Teacher Modal -->
<div class="modal fade" id="addTeacherModal" tabindex="-1" aria-labelledby="addTeacherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="addTeacherForm" method="POST" action="<?= e(APP_URL) ?>/admin/add_user.php" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="addTeacherModalLabel">
                        <i class="bi bi-person-plus me-2"></i> Add New Teacher
                    </h5>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="add_teacher">

                    <div class="mb-3">
                        <label for="addFullname" class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                        <div class="input-box">
                            <i class="bi bi-person input-icon"></i>
                            <input type="text" class="form-control" id="addFullname" name="fullname"
                                   placeholder="Enter full name" autocomplete="name"
                                   maxlength="150" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="addUsername" class="form-label fw-medium">Username <span class="text-danger">*</span></label>

                        <div class="input-box">
                            <i class="bi bi-person-badge input-icon"></i>
                            <input type="text" class="form-control" id="addUsername" name="username"
                                   data-check-url="<?= e(APP_URL) ?>/admin/check_username.php"
                                   placeholder="Enter username" autocomplete="off"
                                   pattern="[A-Za-z0-9_]+" minlength="3" maxlength="30" required>
                        </div>

                        <div class="invalid-feedback d-block mt-1"></div>

                        <div id="usernameStatus" class="mt-1" style="display: none;">
                            <i class="bi bi-check-lg text-success me-1"></i>
                            <span id="usernameAvailability"></span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="addEmail" class="form-label fw-medium">Email Address</label>
                        <div class="input-box">
                            <i class="bi bi-envelope input-icon"></i>
                            <input type="email" class="form-control" id="addEmail" name="email"
                                   placeholder="name@example.com" autocomplete="email" maxlength="255">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="addPassword" class="form-label fw-medium">Password <span class="text-danger">*</span></label>
                        <div class="input-box">
                            <i class="bi bi-lock input-icon"></i>
                            <input type="password" class="form-control" id="addPassword" name="password"
                                   placeholder="Min 8 characters" minlength="8" required>
                            <button type="button" class="password-toggle" id="passwordToggle" aria-label="Show password" aria-pressed="false">
                                <i class="bi bi-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="addConfirmPassword" class="form-label fw-medium">Confirm Password <span class="text-danger">*</span></label>

                        <div class="input-box">
                            <i class="bi bi-lock-fill input-icon"></i>
                            <input type="password" class="form-control" id="addConfirmPassword" name="confirm_password"
                                   placeholder="Re-enter password" minlength="8" required>
                        </div>

                        <div class="invalid-feedback d-block mt-1"></div>

                        <div id="confirmStatus" class="mt-1" style="display: none;">
                            <i class="bi bi-x-lg text-danger me-1"></i>
                            <span class="text-danger">Passwords do not match</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" id="addTeacherBtn" data-original-text='<i class="bi bi-save me-1"></i> Create Teacher'>
                        <i class="bi bi-save me-1"></i> Create Teacher
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

 <!-- Edit Teacher Modal -->
 <div class="modal fade" id="editTeacherModal" tabindex="-1" aria-labelledby="editTeacherModalLabel" aria-hidden="true">
     <div class="modal-dialog">
         <div class="modal-content">
             <form id="editTeacherForm" method="POST" action="<?= e(APP_URL) ?>/admin/edit_user.php" autocomplete="off">
                 <div class="modal-header">
                     <h5 class="modal-title fw-bold" id="editTeacherModalLabel">
                         <i class="bi bi-pencil me-2"></i> Edit Teacher
                     </h5>
                 </div>
                 <div class="modal-body">
                     <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                     <input type="hidden" name="user_id" id="editUserId" value="">
                     <input type="hidden" id="editUserRole" value="">

                     <div class="mb-3">
                          <label for="editUsername" class="form-label fw-medium">Username <span class="text-danger">*</span></label>

                          <div class="input-box">
                              <i class="bi bi-person-badge input-icon"></i>
                              <input type="text" class="form-control" id="editUsername" name="username"
                                     data-check-url="<?= e(APP_URL) ?>/admin/check_username.php"
                                     placeholder="Enter username" autocomplete="off"
                                     pattern="[A-Za-z0-9_]+" minlength="3" maxlength="30" required>
                          </div>

                          <div class="invalid-feedback d-block mt-1"></div>

                          <div id="editUsernameStatus" class="mt-1" style="display: none;">
                              <span id="editUsernameAvailability"></span>
                          </div>
                      </div>
                      <div class="mb-3">
                           <label for="editFullname" class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                           <div class="input-box">
                               <i class="bi bi-person input-icon"></i>
                               <input type="text" class="form-control" id="editFullname" name="fullname"
                                      placeholder="Enter full name" autocomplete="name" maxlength="150" required>
                           </div>
                       </div>

                       <div class="mb-3">
                           <label for="editEmail" class="form-label fw-medium">Email Address</label>
                           <div class="input-box">
                               <i class="bi bi-envelope input-icon"></i>
                               <input type="email" class="form-control" id="editEmail" name="email"
                                      placeholder="name@example.com" autocomplete="email" maxlength="255">
                           </div>
                       </div>

                  </div>
                 <div class="modal-footer">
                     <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                         <i class="bi bi-x me-1"></i> Cancel
                     </button>
                     <button type="submit" class="btn btn-primary" id="editTeacherBtn" data-original-text='<i class="bi bi-save me-1"></i> Save Changes'>
                         <i class="bi bi-save me-1"></i> Save Changes
                     </button>
                 </div>
             </form>
         </div>
     </div>
 </div>
 
  <!-- Reset User Password Modal -->
  <div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
              <form id="resetPasswordForm" method="POST" action="<?= e(APP_URL) ?>/admin/reset-password.php" autocomplete="off">
                  <div class="modal-header">
                      <h5 class="modal-title fw-bold" id="resetPasswordModalLabel">
                          <i class="bi bi-key me-2"></i> Reset User Password
                      </h5>
                  </div>
                  <div class="modal-body">
                      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                      <input type="hidden" name="user_id" id="resetUserId" value="">

                      <div class="mb-3">
                          <label class="form-label fw-medium text-secondary">Resetting password for</label>
                          <div class="fw-bold text-dark" id="resetUserName"></div>
                      </div>

                      <div class="mb-3">
                          <label for="resetPassword" class="form-label fw-medium">New Temporary Password</label>
                          <div class="input-box">
                              <i class="bi bi-lock input-icon"></i>
                              <input type="password" class="form-control" id="resetPassword" name="new_password"
                                     placeholder="Leave empty to auto-generate" maxlength="100"
                                     autocomplete="new-password">
                              <button type="button" class="password-toggle" id="resetPasswordToggle" aria-label="Show password" aria-pressed="false">
                                  <i class="bi bi-eye" id="resetToggleIcon"></i>
                              </button>
                          </div>
                          <div class="form-text mt-1">
                              <i class="bi bi-info-circle me-1"></i> Leave blank to generate a secure temporary password automatically.
                          </div>
                      </div>
                  </div>
                  <div class="modal-footer">
                      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                          <i class="bi bi-x me-1"></i> Cancel
                      </button>
                      <button type="submit" class="btn btn-warning text-dark fw-bold" id="confirmResetBtn">
                          <i class="bi bi-check-circle-fill me-1"></i> Confirm Reset
                      </button>
                  </div>
              </form>
          </div>
    </div>
 </div>

 <?php include __DIR__ . '/../includes/footer.php'; ?>
