<?php
/**
 * e-FIND IT — Landing Page
 */

require_once __DIR__ . '/includes/bootstrap.php';

/*
|--------------------------------------------------------------------------
| Redirect if already logged in
|--------------------------------------------------------------------------
*/
if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
}

$flash = getFlash();

/*
|--------------------------------------------------------------------------
| Escape helper
|--------------------------------------------------------------------------
*/
function indexEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta
        name="description"
        content="Teacher Report Management System - Streamline report tracking and teacher management."
    >

    <title>
        <?= indexEscape(APP_NAME) ?> - Teacher Report Management System
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        href="<?= indexEscape(APP_URL) ?>/assets/css/global.css?v=<?= indexEscape(APP_VERSION) ?>"
        rel="stylesheet"
    >
</head>

    <body class="gradient-bg" style="background-image: url('<?= indexEscape(APP_URL) ?>/assets/images/Aninang.png'); background-size: cover; background-position: center; background-attachment: fixed; background-repeat: no-repeat;">

    <!-- ===== Navbar ===== -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top" role="navigation" aria-label="Main navigation">
        <div class="container">

            <a
                class="navbar-brand fw-bold d-flex align-items-center"
                href="<?= indexEscape(APP_URL) ?>"
                aria-label="<?= indexEscape(APP_NAME) ?> - Home"
            >
                <img src="<?= indexEscape(APP_URL) ?>/assets/images/Jose.png" alt="Logo" class="navbar-logo" style="width:44px;height:44px;object-fit:cover;border-radius:50%;">
                <?= indexEscape(APP_NAME) ?>
            </a>

            <div class="ms-auto d-flex align-items-center gap-2">
                <a
                    href="<?= indexEscape(APP_URL) ?>/login.php?role=admin"
                    class="btn btn-primary btn-navbar"
                    aria-label="Admin login"
                >
                    Admin
                </a>
            </div>

        </div>
    </nav>

    <!-- ===== Hero ===== -->
    <section class="landing-hero" aria-labelledby="hero-title">

        <div class="hero-container">
            <div class="hero-content">

                <?php if ($flash): ?>
                    <div
                        class="alert alert-<?= indexEscape($flash['type']) ?> d-flex align-items-center justify-content-center gap-2 w-100 mb-4"
                        role="status"
                    >
                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                        <span><?= indexEscape($flash['message']) ?></span>
                    </div>
                <?php endif; ?>

                <div class="hero-badge" role="status" aria-label="DepEd Compliant & Secure">
                    <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                    DepEd Compliant &amp; Secure
                </div>

                <h1 class="hero-title" id="hero-title">
                    Find Teacher Reports
                    <span class="highlight">Instantly</span>
                </h1>

                <p class="hero-subtitle">
                    <?= indexEscape(APP_NAME) ?> streamlines report tracking,
                    retrieval logging, and teacher account management — all in
                    one secure platform.
                </p>

                <div class="login-buttons">
                    <a
                        href="<?= indexEscape(APP_URL) ?>/login.php?role=admin"
                        class="btn btn-admin"
                        aria-label="Administrator Login - Admin access to teacher reports"
                    >
                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                        Administrator Login
                    </a>

                    <a
                        href="<?= indexEscape(APP_URL) ?>/login.php?role=teacher"
                        class="btn btn-teacher"
                        aria-label="Teacher Login - Access your teacher dashboard"
                    >
                        <i class="bi bi-person" aria-hidden="true"></i>
                        Teacher Login
                    </a>
                </div>

            </div>
        </div>

    </section>

    <!-- ===== Footer ===== -->
    <footer class="footer">
        <div class="footer-container">

            <div class="footer-top">
                <div class="footer-logo">
                    <img src="<?= indexEscape(APP_URL) ?>/assets/images/Jose.png" alt="Logo" class="footer-logo" style="width:44px;height:44px;object-fit:cover;border-radius:50%;">
                    <span><?= indexEscape(APP_NAME) ?></span>
                </div>

                <div class="footer-links">
                    <a href="#" aria-label="Privacy Policy">Privacy Policy</a>
                    <a href="#" aria-label="Terms of Service">Terms of Service</a>
                    <a href="#" aria-label="Support page">Support</a>
                </div>
            </div>

            <div class="footer-bottom">
                <p class="mb-0">
                    <i class="bi bi-currency-exchange me-1" aria-hidden="true"></i>
                    &copy; <?= date('Y') ?>
                    <?= indexEscape(APP_NAME) ?>.
                    All rights reserved. | Teacher Report Management System.
                </p>
            </div>

        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
