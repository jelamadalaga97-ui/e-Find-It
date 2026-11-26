<?php
declare(strict_types=1);

/**
 * EFindIt - Admin Edit Teacher
 * Edit teacher account details.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($isAjax) {
    header('Content-Type: application/json');
}

$userId = (int)($_GET['id'] ?? $_POST['user_id'] ?? 0);

if (!$userId) {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'No user selected']);
        exit;
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'No user selected');
}

$user = $userModel->findById($userId);

if (!$user) {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'User not found');
}

if ($user['role'] === 'admin') {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'Administrator accounts cannot be edited']);
        exit;
    }
    redirectWithFlash(APP_URL . '/admin/users.php', 'danger', 'Administrator accounts cannot be edited');
}

/* AJAX: return user data for modal population */
if ($isAjax && $_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'success'  => true,
        'user'     => [
            'id'       => (int)$user['id'],
            'username' => $user['username'],
            'fullname' => $user['fullname'] ?? '',
            'email'    => $user['email'] ?? '',
            'role'     => ucfirst($user['role']),
        ]
    ]);
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token';
    }

    $username = trim((string)($_POST['username'] ?? ''));
    $fullname = trim((string)($_POST['fullname'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));

    if (empty($username)) {
        $errors[] = 'Username is required';
    } elseif (strlen($username) < 3 || strlen($username) > 30) {
        $errors[] = 'Username must be between 3 and 30 characters';
    } elseif (!preg_match('/^[A-Za-z0-9_]+$/', $username)) {
        $errors[] = 'Username may only contain letters, numbers, and underscores';
    } elseif ($userModel->usernameExists($username, $userId)) {
        $errors[] = 'This username is already taken';
    }

    if ($fullname === '') {
        $errors['fullname'] = 'Full Name is required.';
    } elseif (mb_strlen($fullname) > 150) {
        $errors['fullname'] = 'Full Name must not exceed 150 characters.';
    }

    if ($email !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($userModel->emailExists($email, $userId)) {
            $errors['email'] = 'This email is already taken.';
        }
    }

    if (empty($errors)) {
        $userModel->update($userId, [
            'username' => $username,
            'fullname' => $fullname,
            'email' => $email,
        ]);

        if ($isAjax) {
            echo json_encode([
                'success' => true,
                'message' => 'Teacher account updated successfully.'
            ]);
            exit;
        }

        redirectWithFlash(APP_URL . '/admin/users.php', 'success', 'Teacher account updated successfully.');
    }
}

if ($isAjax) {
    $formattedErrors = [];
    $messageParts = [];
    foreach ($errors as $key => $error) {
        if (is_int($key)) {
            $messageParts[] = $error;
            if (stripos($error, 'username') !== false) {
                $formattedErrors['username'] = $error;
            }
        } else {
            $formattedErrors[$key] = $error;
            $messageParts[] = $error;
        }
    }
    if (in_array('Invalid CSRF token', $errors, true)) {
        $formattedErrors['csrf_token'] = 'Invalid CSRF token';
    }

    echo json_encode([
        'success' => false,
        'message' => implode(' ', $messageParts),
        'errors'  => $formattedErrors
    ]);
    exit;
}

$pageTitle = 'Edit Teacher - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title h3 fw-bold mb-0">Edit Teacher</h1>
        <p class="text-muted mb-0">Update account details for <?= e($user['username']) ?></p>
    </div>
    <a href="<?= e(APP_URL) ?>/admin/users.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Teachers
    </a>
</div>

<div class="card">
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(APP_URL) ?>/admin/edit_user.php?id=<?= e($user['id']) ?>" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="mb-3">
                <label for="fullname" class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="fullname" name="fullname"
                       value="<?= e($user['fullname'] ?? '') ?>"
                       maxlength="150" required>
            </div>

            <div class="mb-3">
                <label for="username" class="form-label fw-medium">Username <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="username" name="username"
                       value="<?= e($user['username']) ?>"
                       pattern="[A-Za-z0-9_]+" minlength="3" maxlength="30" required>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label fw-medium">Email Address</label>
                <input type="email" class="form-control" id="email" name="email"
                       value="<?= e($user['email'] ?? '') ?>"
                       maxlength="255">
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= e(APP_URL) ?>/admin/users.php" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
