<?php
/**
 * e-FIND IT - Login Page
 * Compatible with local and production hosting.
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

$validRoles = ['admin', 'teacher'];
$selectedRole = $_GET['role'] ?? 'admin';

if (
    !is_string($selectedRole) ||
    !in_array($selectedRole, $validRoles, true)
) {
    $selectedRole = 'admin';
}

$errors = [];
$username = '';

function loginEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$loginUrl = rtrim(APP_URL, '/') . '/login.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedRole = $_POST['role'] ?? '';

    if (
        !is_string($postedRole) ||
        !in_array($postedRole, $validRoles, true)
    ) {
        $postedRole = '';
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Session expired. Please refresh and try again.';
    } elseif (
        $selectedRole === '' ||
        $postedRole !== $selectedRole
    ) {
        $errors[] = 'Invalid login role. Please select your role again.';
    } else {
        $usernameInput = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        $username = is_string($usernameInput)
            ? trim($usernameInput)
            : '';

        $password = is_string($password)
            ? $password
            : '';

        if ($username === '' || $password === '') {
            $errors[] = 'Please enter your username and password.';
        } else {
            $user = $userModel->findByUsername($username);

            if (
                $user &&
                isset($user['password_hash']) &&
                $userModel->verifyPassword(
                    $password,
                    $user['password_hash']
                )
            ) {
                if (strtolower((string)($user['status'] ?? 'active')) !== 'active') {
                    $errors[] = 'This account is inactive. Please contact the administrator.';
                } elseif (
                    !isset($user['role']) ||
                    $user['role'] !== $selectedRole
                ) {
                    $roleName = $selectedRole === 'admin'
                        ? 'Administrator'
                        : 'Teacher';

                    $errors[] = "This account is not authorized for {$roleName} login.";
                } else {
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        session_regenerate_id(true);
                    }

                    unset($_SESSION[CSRF_TOKEN_NAME]);
                    $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['fullname'] ?? $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['profile_pic'] = $user['profile_pic'] ?? '';

                    if ($user['role'] === 'admin') {
                        header('Location: ' . APP_URL . '/admin/dashboard.php');
                    } else {
                        header('Location: ' . APP_URL . '/teacher/dashboard.php');
                    }
                    exit;
                }
            } else {
                $errors[] = 'Incorrect username or password.';
            }
        }
    }
}

$csrfToken = generateCsrfToken();

$roleLabel = '';
$roleIcon = '';
$roleBadgeClass = '';

if ($selectedRole === 'admin') {
    $roleLabel = 'Administrator';
    $roleIcon = 'bi-person-badge';
    $roleBadgeClass = 'admin-badge';
} elseif ($selectedRole === 'teacher') {
    $roleLabel = 'Teacher';
    $roleIcon = 'bi-person';
    $roleBadgeClass = 'teacher-badge';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - e-FIND IT</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <link
        href="<?= loginEscape(APP_URL) ?>/assets/css/global.css?v=<?= loginEscape(APP_VERSION) ?>"
        rel="stylesheet"
    >
</head>

<body style="background-image: url('<?= loginEscape(APP_URL) ?>/assets/images/Aninang.png'); background-size: cover; background-position: center; background-attachment: fixed; background-repeat: no-repeat;">
<div class="login-container">
    <main class="card login-card">
        <div class="card-body">

            <header class="login-header">
                <img src="<?= loginEscape(APP_URL) ?>/assets/images/Jose.png" alt="Jose" class="deped-logo deped-logo--lg img-fluid">

                <h1 class="login-title">
                    <?= loginEscape(APP_NAME) ?>
                </h1>

                <?php if ($selectedRole !== ''): ?>
                    <span class="role-badge <?= loginEscape($roleBadgeClass) ?>">
                        <i class="bi <?= loginEscape($roleIcon) ?>"></i>
                        <?= loginEscape($roleLabel) ?> Login
                    </span>

                    <a
                        href="<?= loginEscape(rtrim(APP_URL, '/')) ?>/index.php"
                        class="back-to-role"
                        aria-label="Back to Role Selection"
                    >
                        <i class="bi bi-arrow-left"></i>
                    </a>
                <?php endif; ?>
            </header>

            <?php if ($errors): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= loginEscape($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form
                method="POST"
                action="<?= loginEscape($loginUrl) ?>?role=<?= loginEscape($selectedRole) ?>"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= loginEscape($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="role"
                    value="<?= loginEscape($selectedRole) ?>"
                >

                <div class="form-group">
                    <div class="input-box">
                        <input
                             type="text"
                             class="form-control"
                             id="username"
                             name="username"
                             placeholder=" "
                             autocomplete="off"
                             spellcheck="false"
                             required
                             autofocus
                             value="<?= loginEscape($username) ?>"
                         >

                        <i class="bi bi-person-badge input-icon"></i>

                        <label for="username" class="floating-label">
                            Username
                        </label>
                    </div>
                </div>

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
                        >

                        <i class="bi bi-lock input-icon"></i>

                        <label for="password" class="floating-label">
                            Password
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

                <button type="submit" class="btn btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i>
                    Sign In as <?= loginEscape($roleLabel) ?>
                </button>
            </form>

            <div class="text-center">
                <a
                    href="<?= loginEscape(rtrim(APP_URL, '/')) ?>/forgot_password.php"
                    class="switch-role"
                >
                    <i class="bi bi-question-circle"></i>
                    Forgot Password?
                </a>
            </div>

            <footer class="login-footer">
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

            passwordToggle.setAttribute(
                'aria-label',
                showPassword ? 'Hide password' : 'Show password'
            );

            passwordToggle.setAttribute(
                'aria-pressed',
                showPassword ? 'true' : 'false'
            );
        });
    }
});
</script>
</body>
</html>
