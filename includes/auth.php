<?php
/**
 * EFindIt - Authentication
 * Server-side authentication and role-based access control functions.
 */

require_once __DIR__ . '/functions.php';

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user record
 * Cached once per request; user data does not change mid-request.
 */
function currentUser() {
    static $cachedUser = null;
    static $cached = false;

    if ($cached) {
        return $cachedUser;
    }

    $cached = true;
    if (!isLoggedIn()) {
        $cachedUser = null;
        return null;
    }
    $cachedUser = db()->fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
    return $cachedUser;
}

/**
 * Check if current user is admin
 */
function isAdmin() {
    $user = currentUser();
    return $user && $user['role'] === 'admin';
}

/**
 * Check if current user is a teacher
 */
function isTeacher() {
    $user = currentUser();
    return $user && $user['role'] === 'teacher';
}

/**
 * Get the current user's role
 */
function currentUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Check whether a report belongs to the current teacher account.
 */
function teacherOwnsReport(array $report, ?array $user = null): bool {
    $currentUser = is_array($user) ? $user : currentUser();
    $role = $currentUser['role'] ?? null;
    if ($role === 'admin') {
        return true;
    }
    if ($role !== 'teacher') {
        return false;
    }

    return isset($currentUser['id'], $report['user_id'])
        && (int)$report['user_id'] === (int)$currentUser['id'];
}

/**
 * Destroy the current session and clear the session cookie.
 * A fresh session is started so a logout confirmation flash
 * message can still be shown on the landing page.
 */
function logoutUser() {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
        session_regenerate_id(true);
    }

    setFlash('success', 'You have been logged out successfully.');
}

/**
 * Require login — redirect to login page if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }

    $user = currentUser();
    if (!$user || strtolower((string)($user['status'] ?? 'active')) !== 'active') {
        logoutUser();
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

/**
 * Require admin — redirect to login if not authenticated,
 * redirect to unauthorized page if authenticated but not admin.
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        redirectWithFlash(APP_URL . '/unauthorized.php', 'danger', 'Administrator access is required.');
    }
}

/**
 * Require teacher — redirect to login if not authenticated,
 * redirect to unauthorized page if authenticated but not a teacher.
 */
function requireTeacher() {
    requireLogin();
    if (!isTeacher()) {
        redirectWithFlash(APP_URL . '/unauthorized.php', 'danger', 'Teacher access is required.');
    }
}
