<?php
/**
 * e-FIND IT - Reset Password Page
 * Allows users to set a new password using a valid reset token.
 */

require_once __DIR__ . '/includes/bootstrap.php';

if (isLoggedIn()) {
    $user = currentUser();
    if ($user && $user['role'] === 'admin') {
        header('Location: ' . APP_URL . '/admin/dashboard.php');
    } elseif ($user && $user['role'] === 'teacher') {
        header('Location: ' . APP_URL . '/teacher/dashboard.php');
    } else {
        header('Location: ' . APP_URL . '/dashboard.php');
    }
    exit;
}

$errors = [];
$successMessage = '';

$token = $_GET['token'] ?? '';
$token = is_string($token) ? trim(rawurldecode($token)) : '';

if ($token === '') {
    redirectWithFlash(APP_URL . '/forgot_password.php', 'danger', 'This password reset link is invalid or expired. Please request a new one.');
}

$resetUser = $userModel->findByResetToken($token);
if (!$resetUser) {
    redirectWithFlash(APP_URL . '/forgot_password.php', 'danger', 'This password reset link is invalid or expired. Please request a new one.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Session expired. Please refresh and try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $password = is_string($password) ? $password : '';
        $confirmPassword = is_string($confirmPassword) ? $confirmPassword : '';

        if ($password === '' || $confirmPassword === '') {
            $errors[] = 'Please enter your new password.';
        } elseif ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        } else {
            $updated = $userModel->resetPasswordWithToken($token, $password);

            if (!$updated) {
                $errors[] = 'This reset link is invalid or has already been used. Please request a new one.';
            } else {
                $emailService = new EmailService();
                $displayName = $resetUser['fullname'] ?: $resetUser['username'];
                $emailService->sendPasswordChangedNotification($displayName, $resetUser['email']);
                $successMessage = 'Your password has been reset successfully. Please log in with your new password.';
            }
        }
    }
}

$csrfToken = generateCsrfToken();

function resetEscape($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - e-FIND IT</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css"
        rel="stylesheet"
    >
    <link
        href="<?= resetEscape(APP_URL) ?>/assets/css/global.css?v=<?= resetEscape(APP_VERSION) ?>"
        rel="stylesheet"
    >
</head>

<body>
<div class="login-container">
    <main class="card login-card">
        <div class="card-body">

            <header class="login-header">
                <div class="deped-logo deped-logo--lg">eF</div>
                <h1 class="login-title">
                    <?= resetEscape(APP_NAME) ?>
                </h1>
            </header>

            <?php if ($successMessage): ?>
                <div class="alert alert-success text-center" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?= resetEscape($successMessage) ?>
                </div>

                <div class="text-center mt-4">
                    <a
                        href="<?= resetEscape(rtrim(APP_URL, '/')) ?>/login.php"
                        class="btn btn-login"
                    >
                        <i class="bi bi-box-arrow-in-right me-2"></i>
                        Back to Login
                    </a>
                </div>
            <?php else: ?>

                <?php if ($errors): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= resetEscape($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= resetEscape(rtrim(APP_URL, '/')) ?>/reset_password.php?token=<?= resetEscape(rawurlencode($token)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= resetEscape($csrfToken) ?>">

                    <div class="form-group">
                        <div class="input-box">
                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                placeholder=" "
                                autocomplete="new-password"
                                required
                                autofocus
                            >
                            <i class="bi bi-lock input-icon"></i>
                            <label for="password" class="floating-label">
                                New Password
                            </label>
                            <button
                                type="button"
                                class="password-toggle"
                                id="passwordToggle"
                                aria-label="Show password"
                                aria-pressed="false"
                            >
                                <i class="bi bi-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="input-box">
                            <input
                                type="password"
                                class="form-control"
                                id="confirm_password"
                                name="confirm_password"
                                placeholder=" "
                                autocomplete="new-password"
                                required
                            >
                            <i class="bi bi-lock-fill input-icon"></i>
                            <label for="confirm_password" class="floating-label">
                                Confirm New Password
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-login">
                        <i class="bi bi-key me-2"></i>
                        Reset Password
                    </button>
                </form>

                <div class="text-center mt-3">
                    <a
                        href="<?= resetEscape(rtrim(APP_URL, '/')) ?>/forgot_password.php"
                        class="switch-role"
                    >
                        <i class="bi bi-arrow-left"></i>
                        Request New Link
                    </a>
                </div>

            <?php endif; ?>

            <footer class="login-footer">
                <p class="government">Republic of the Philippines</p>
                <p class="department">Department of Education</p>
            </footer>

        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('passwordToggle');
    const toggleIcon = document.getElementById('toggleIcon');

    if (passwordInput && passwordToggle && toggleIcon) {
        passwordToggle.addEventListener('click', function () {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            toggleIcon.classList.toggle('bi-eye', !showPassword);
            toggleIcon.classList.toggle('bi-eye-slash', showPassword);
            passwordToggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            passwordToggle.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
        });
    }
});
</script>
</body>
</html>
