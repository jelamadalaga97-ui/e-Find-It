<?php
/**
 * e-FIND IT - Forgot Password Page
 * Allows users to request a password reset link.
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
$email = '';
$resetCodeSentFor = '';
$showResetCodeStep = false;
$showPasswordResetStep = false;
$showSuccessState = false;

$resetVerification = $_SESSION['password_reset_verification'] ?? [];
if (isset($_GET['reset_step']) && $_GET['reset_step'] === '1') {
    unset($_SESSION['password_reset_verification']);
    $successMessage = '';
    $resetVerification = [];
}

if (is_array($resetVerification) && !empty($resetVerification['email'])) {
    $verifiedEmail = strtolower(trim((string) $resetVerification['email']));
    $verifiedCode = (string) ($resetVerification['code'] ?? '');
    if ($verifiedEmail !== '' && $verifiedCode !== '') {
        $showResetCodeStep = false;
        $showPasswordResetStep = true;
        $email = $verifiedEmail;
        $resetCodeSentFor = $verifiedEmail;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Session expired. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? 'request';
        $emailInput = $_POST['email'] ?? '';
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';

        if ($action === 'back_to_step_1') {
            unset($_SESSION['password_reset_verification']);
            $showResetCodeStep = true;
            $showPasswordResetStep = false;
            $resetCodeSentFor = $email;
        } elseif ($action === 'verify_code') {
            $resetCode = preg_replace('/\D+/', '', (string) ($_POST['reset_code'] ?? ''));

            if ($email === '') {
                $errors[] = 'Please enter your email address.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please enter a valid email address.';
            } elseif ($resetCode === '' || strlen($resetCode) !== 6) {
                $errors[] = 'Please enter a valid 6-digit reset code.';
            } else {
                $user = $userModel->findByEmail($email);
                $resetUser = $user ? $userModel->findByResetCode($email, $resetCode) : null;

                if (!$resetUser) {
                    $attempts = (int)($_SESSION['reset_code_attempts'] ?? 0) + 1;
                    if ($user && $attempts >= 5) {
                        db()->query(
                            'UPDATE password_reset_tokens SET used = 1, used_at = NOW() WHERE user_id = ? AND used_at IS NULL',
                            [(int)$user['id']]
                        );
                        unset($_SESSION['reset_code_attempts']);
                        $errors[] = 'Too many invalid attempts. Please request a new reset code.';
                    } else {
                        $_SESSION['reset_code_attempts'] = $attempts;
                        $errors[] = 'This reset code is invalid, expired, or has already been used. Please request a new code.';
                    }
                    $showResetCodeStep = true;
                    $showPasswordResetStep = false;
                    $resetCodeSentFor = $email;
                } else {
                    $_SESSION['password_reset_verification'] = [
                        'email' => $email,
                        'code' => $resetCode,
                        'verified_at' => time(),
                    ];
                    unset($_SESSION['reset_code_attempts']);
                    $showResetCodeStep = false;
                    $showPasswordResetStep = true;
                    $resetCodeSentFor = $email;
                    $successMessage = '';
                }
            }
        } elseif ($action === 'reset_password') {
            $password = is_string($_POST['new_password'] ?? '') ? $_POST['new_password'] : '';
            $confirmPassword = is_string($_POST['confirm_password'] ?? '') ? $_POST['confirm_password'] : '';
            $verification = $_SESSION['password_reset_verification'] ?? [];

            if (!is_array($verification) || empty($verification['email']) || empty($verification['code'])) {
                $errors[] = 'Please verify the reset code before setting a new password.';
                $showResetCodeStep = true;
                $showPasswordResetStep = false;
                $resetCodeSentFor = $email;
            } else {
                $verifiedEmail = strtolower(trim((string) $verification['email']));
                $verifiedCode = (string) $verification['code'];

                if (
                    $verifiedEmail !== $email
                    || empty($verification['verified_at'])
                    || time() - (int)$verification['verified_at'] > 600
                ) {
                    $errors[] = 'Your reset session is invalid. Please request a new code.';
                    unset($_SESSION['password_reset_verification']);
                    $showResetCodeStep = true;
                    $showPasswordResetStep = false;
                    $resetCodeSentFor = $email;
                } elseif ($password === '' || $confirmPassword === '') {
                    $errors[] = 'Please enter and confirm your new password.';
                    $showResetCodeStep = false;
                    $showPasswordResetStep = true;
                    $resetCodeSentFor = $email;
                } elseif ($password !== $confirmPassword) {
                    $errors[] = 'Passwords do not match.';
                    $showResetCodeStep = false;
                    $showPasswordResetStep = true;
                    $resetCodeSentFor = $email;
                } elseif (strlen($password) < 8) {
                    $errors[] = 'Password must be at least 8 characters long.';
                    $showResetCodeStep = false;
                    $showPasswordResetStep = true;
                    $resetCodeSentFor = $email;
                } else {
                    $user = $userModel->findByEmail($verifiedEmail);
                    $resetUser = $user ? $userModel->findByResetCode($verifiedEmail, $verifiedCode) : null;

                    if (!$resetUser) {
                        $errors[] = 'This reset code is invalid, expired, or has already been used. Please request a new code.';
                        unset($_SESSION['password_reset_verification']);
                        $showResetCodeStep = true;
                        $showPasswordResetStep = false;
                        $resetCodeSentFor = $verifiedEmail;
                    } else {
                        if (!$userModel->resetPasswordWithCode($verifiedEmail, $verifiedCode, $password)) {
                            $errors[] = 'Unable to update your password right now. Please try again.';
                            $showResetCodeStep = false;
                            $showPasswordResetStep = true;
                            $resetCodeSentFor = $verifiedEmail;
                        } else {
                            $emailService = new EmailService();
                            $displayName = $user['fullname'] ?: $user['username'];
                            $emailService->sendPasswordChangedNotification($displayName, $user['email']);
                            unset($_SESSION['password_reset_verification']);
                            $successMessage = 'Your password has been reset successfully. Please log in with your new password.';
                            $showSuccessState = true;
                            $showResetCodeStep = false;
                            $showPasswordResetStep = false;
                            $email = '';
                            $resetCodeSentFor = '';
                        }
                    }
                }
            }
        } else {
            if ($email === '') {
                $errors[] = 'Please enter your email address.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please enter a valid email address.';
            } else {
                $user = $userModel->findByEmail($email);
                if ($user && !$userModel->isResetRateLimited($email, $_SERVER['REMOTE_ADDR'] ?? 'unknown')) {
                    $code = $userModel->createPasswordResetCode($email, $_SERVER['REMOTE_ADDR'] ?? 'unknown');
                    if ($code) {
                        $emailService = new EmailService();
                        $emailSent = $emailService->sendPasswordResetCodeEmail(
                            $user['fullname'] ?: $user['username'],
                            $user['email'],
                            $code,
                            10
                        );
                        if ($emailSent) {
                            $_SESSION['reset_code_attempts'] = 0;
                            $resetCodeSentFor = $email;
                            $showResetCodeStep = true;
                            $showPasswordResetStep = false;
                            $successMessage = 'A 6-digit reset code has been sent to your email address.';
                        } else {
                            db()->query(
                                'UPDATE password_reset_tokens SET used = 1, used_at = NOW() WHERE user_id = ? AND token_hash = ? AND used_at IS NULL',
                                [(int)$user['id'], hash('sha256', $code)]
                            );
                        }
                    }
                }

                if (!$showResetCodeStep && !$showPasswordResetStep) {
                    $successMessage = 'If an account exists with that email address, a password reset code has been sent.';
                    $email = '';
                    $resetCodeSentFor = '';
                }
            }
        }
    }
}

$csrfToken = generateCsrfToken();

function forgotEscape($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - e-FIND IT</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css"
        rel="stylesheet"
    >
    <link
        href="<?= forgotEscape(APP_URL) ?>/assets/css/global.css?v=<?= forgotEscape(APP_VERSION) ?>"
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
                    <?= forgotEscape(APP_NAME) ?>
                </h1>
            </header>

            <?php if ($showSuccessState): ?>
                <div class="alert alert-success text-center" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?= forgotEscape($successMessage) ?>
                </div>
                <div class="text-center mt-4">
                    <a href="<?= forgotEscape(rtrim(APP_URL, '/')) ?>/login.php" class="btn btn-login">
                        <i class="bi bi-box-arrow-in-right me-2"></i>
                        Back to Login
                    </a>
                </div>
            <?php else: ?>
                <?php if ($successMessage && !$showPasswordResetStep && !$showSuccessState): ?>
                    <div class="alert alert-success text-center" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?= forgotEscape($successMessage) ?>
                    </div>
                <?php endif; ?>

                <?php if ($showResetCodeStep): ?>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= forgotEscape($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= forgotEscape(rtrim(APP_URL, '/')) ?>/forgot_password.php">
                        <input type="hidden" name="csrf_token" value="<?= forgotEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="verify_code">
                        <input type="hidden" name="email" value="<?= forgotEscape($resetCodeSentFor ?: $email) ?>">

                        <div class="form-group">
                            <div class="input-box">
                                <input
                                    type="text"
                                    class="form-control"
                                    id="reset_code"
                                    name="reset_code"
                                    placeholder=" "
                                    inputmode="numeric"
                                    pattern="[0-9]{6}"
                                    maxlength="6"
                                    autocomplete="one-time-code"
                                    required
                                    autofocus
                                    value=""
                                >
                                <i class="bi bi-shield-lock input-icon"></i>
                                <label for="reset_code" class="floating-label">
                                    Reset Code
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-login">
                            <i class="bi bi-check-circle me-2"></i>
                            Confirm Code
                        </button>
                    </form>

                    <div class="text-center mt-3 d-flex justify-content-center gap-2 flex-wrap">
                        <a
                            href="<?= forgotEscape(rtrim(APP_URL, '/')) ?>/forgot_password.php"
                            class="switch-role"
                        >
                            <i class="bi bi-arrow-repeat"></i>
                            Resend Code
                        </a>
                        <a
                            href="<?= forgotEscape(rtrim(APP_URL, '/')) ?>/login.php"
                            class="switch-role"
                        >
                            <i class="bi bi-arrow-left"></i>
                            Back to Login
                        </a>
                    </div>
                <?php elseif ($showPasswordResetStep): ?>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= forgotEscape($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= forgotEscape(rtrim(APP_URL, '/')) ?>/forgot_password.php">
                        <input type="hidden" name="csrf_token" value="<?= forgotEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="email" value="<?= forgotEscape($resetCodeSentFor ?: $email) ?>">

                        <div class="form-group">
                            <div class="input-box">
                                <input
                                    type="password"
                                    class="form-control"
                                    id="new_password"
                                    name="new_password"
                                    placeholder=" "
                                    autocomplete="new-password"
                                    required
                                    autofocus
                                >
                                <i class="bi bi-lock input-icon"></i>
                                <label for="new_password" class="floating-label">
                                    New Password
                                </label>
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
                            href="<?= forgotEscape(rtrim(APP_URL, '/')) ?>/forgot_password.php?reset_step=1"
                            class="switch-role"
                        >
                            <i class="bi bi-arrow-left"></i>
                            Back
                        </a>
                    </div>
                <?php else: ?>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= forgotEscape($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= forgotEscape(rtrim(APP_URL, '/')) ?>/forgot_password.php">
                        <input type="hidden" name="csrf_token" value="<?= forgotEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="request">

                        <div class="form-group">
                            <div class="input-box">
                                <input
                                    type="email"
                                    class="form-control"
                                    id="email"
                                    name="email"
                                    placeholder=" "
                                    autocomplete="email"
                                    required
                                    autofocus
                                    value="<?= forgotEscape($email) ?>"
                                >
                                <i class="bi bi-envelope input-icon"></i>
                                <label for="email" class="floating-label">
                                    Email Address
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-login">
                            <i class="bi bi-send me-2"></i>
                            Send Reset Code
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <a
                            href="<?= forgotEscape(rtrim(APP_URL, '/')) ?>/login.php"
                            class="switch-role"
                        >
                            <i class="bi bi-arrow-left"></i>
                            Back to Login
                        </a>
                    </div>
                <?php endif; ?>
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
    const resetCodeInput = document.getElementById('reset_code');
    if (resetCodeInput) {
        resetCodeInput.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 6);
        });
        resetCodeInput.focus();
    }

    const newPasswordInput = document.getElementById('new_password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    if (newPasswordInput && confirmPasswordInput) {
        const validatePasswords = function () {
            confirmPasswordInput.setCustomValidity(
                confirmPasswordInput.value && newPasswordInput.value !== confirmPasswordInput.value
                    ? 'Passwords do not match.'
                    : ''
            );
        };

        newPasswordInput.addEventListener('input', validatePasswords);
        confirmPasswordInput.addEventListener('input', validatePasswords);
    }
});
</script>
</body>
</html>
