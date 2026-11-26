
<?php
/**
 * e-FIND IT - Header Partial
 * Role-aware navigation sidebar.
 */

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$user = currentUser();

$displayName = $user['fullname']
    ?? $_SESSION['full_name']
    ?? $user['username']
    ?? $_SESSION['username']
    ?? 'User';

$userRole = ucfirst(
    $_SESSION['role']
    ?? $user['role']
    ?? 'User'
);

$userInitial = strtoupper(
    mb_substr(trim($displayName), 0, 1, 'UTF-8')
);

$headerProfilePic = $_SESSION['profile_pic'] ?? ($user['profile_pic'] ?? '');
$headerProfilePic = basename((string) $headerProfilePic);
$headerProfilePicUrl = '';

if ($headerProfilePic !== '') {
    $headerProfilePicUrl = APP_URL . '/uploads/profile_pics/' . rawurlencode($headerProfilePic);
    $headerFilePath = UPLOAD_DIR . DIRECTORY_SEPARATOR . 'profile_pics' . DIRECTORY_SEPARATOR . $headerProfilePic;
    if (!is_file($headerFilePath)) {
        $headerProfilePicUrl = '';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' : '' ?>
        <?= APP_NAME ?>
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
        href="<?= APP_URL ?>/assets/css/global.css?v=<?= APP_VERSION ?>"
        rel="stylesheet"
    >
    <link
        href="<?= APP_URL ?>/assets/css/header.css?v=<?= APP_VERSION ?>"
        rel="stylesheet"
    >
    <link
        href="<?= APP_URL ?>/assets/css/sidebar.css?v=<?= APP_VERSION ?>"
        rel="stylesheet"
    >
    <link
        href="<?= APP_URL ?>/assets/css/rhu-shell-overrides.css?v=<?= APP_VERSION ?>"
        rel="stylesheet"
    >

    <?= isset($extraCss) ? $extraCss : '' ?>
</head>

<body class="<?= isset($bodyClass) ? sanitize($bodyClass) : '' ?> <?= isAdmin() ? 'admin-sa' : '' ?> <?= isTeacher() ? 'teacher' : '' ?>">

<div class="page-wrapper">

    <!-- TOP HEADER: matched to RHU system shell -->
    <header class="top-header">

        <button
            type="button"
            class="menu-toggle"
            id="menuToggle"
            data-bs-toggle="sidebar"
            aria-controls="mainSidebar"
            aria-label="Toggle navigation"
            aria-expanded="false"
        >
            <i class="bi bi-list" id="menuToggleIcon"></i>
        </button>

        <div class="header-left">
            <?php if ($headerProfilePicUrl !== ''): ?>
                <img class="header-avatar-image" src="<?= e($headerProfilePicUrl) ?>" alt="Profile Picture" aria-label="Profile Picture">
            <?php else: ?>
                <span class="avatar-text" aria-hidden="true">
                    <?= e($userInitial) ?>
                </span>
            <?php endif; ?>

            <div class="user-info">
                <span class="user-name"><?= e($displayName) ?></span>
                <span class="user-role"><?= e($userRole) ?></span>
            </div>
        </div>

        <div class="header-center">
            <?= e(mb_strtoupper(APP_NAME, 'UTF-8')) ?>
        </div>

        <div class="header-right">
            <div class="dropdown-wrapper header-profile-wrapper">
                <button
                    type="button"
                    class="profile-toggle"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    aria-label="Open user profile menu"
                >
                    <?php if ($headerProfilePicUrl !== ''): ?>
                        <img class="header-avatar-image header-avatar-image-sm" src="<?= e($headerProfilePicUrl) ?>" alt="Profile Picture" aria-label="Profile Picture">
                    <?php else: ?>
                        <span class="avatar-text avatar-sm" aria-hidden="true">
                            <?= e($userInitial) ?>
                        </span>
                    <?php endif; ?>
                    <i class="bi bi-caret-down-fill"></i>
                </button>

                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="<?= e(APP_URL) ?>/my_profile.php">
                            <i class="bi bi-person me-2"></i>My Profile
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="<?= e(APP_URL) ?>/logout.php">
                            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
                            <button class="dropdown-item text-danger" type="submit">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>

    </header>

    <!-- SIDEBAR -->
    <?php include_once __DIR__ . '/sidebar.php'; ?>

    <div class="sidebar-overlay" data-bs-toggle="sidebar"></div>

    <!-- MAIN CONTENT -->
    <main class="main-content flex-grow-1">

        <?php
        $flash = getFlash();

        if ($flash):
        ?>
            <div class="mb-4">
                <div
                    class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show"
                    role="alert"
                >
                    <?= sanitize($flash['message']) ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                    ></button>
                </div>
            </div>
        <?php endif; ?>
