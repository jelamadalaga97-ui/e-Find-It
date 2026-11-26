<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function addTeacherResponse(bool $success, string $message, array $errors = [], int $status = 200): void {
    global $isAjax;

    if (!$isAjax) {
        $type = $success ? 'success' : 'danger';
        redirectWithFlash(APP_URL . '/admin/users.php', $type, $message);
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => $success, 'message' => $message, 'errors' => $errors]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    addTeacherResponse(false, 'Invalid request method.', [], 405);
}

if (($_POST['action'] ?? '') !== 'add_teacher') {
    addTeacherResponse(false, 'Invalid action.', [], 400);
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    addTeacherResponse(false, 'Your session has expired. Please refresh the page and try again.', [], 403);
}

$fullname = trim((string)($_POST['fullname'] ?? ''));
$username = trim((string)($_POST['username'] ?? ''));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');
$confirmPassword = (string)($_POST['confirm_password'] ?? '');
$role = trim((string)($_POST['role'] ?? 'teacher'));

$errors = [];

if ($fullname === '') {
    $errors['fullname'] = 'Full Name is required.';
} elseif (mb_strlen($fullname) > 150) {
    $errors['fullname'] = 'Full Name must not exceed 150 characters.';
}

if ($username === '') {
    $errors['username'] = 'Username is required.';
} elseif (strlen($username) < 3 || strlen($username) > 30) {
    $errors['username'] = 'Username must be between 3 and 30 characters.';
} elseif (!preg_match('/^[A-Za-z0-9_]+$/', $username)) {
    $errors['username'] = 'Username may only contain letters, numbers, and underscores.';
}

if ($password === '') {
    $errors['password'] = 'Password is required.';
} elseif (strlen($password) < 8) {
    $errors['password'] = 'Password must contain at least 8 characters.';
}

if ($confirmPassword === '') {
    $errors['confirm_password'] = 'Please confirm your password.';
} elseif ($password !== $confirmPassword) {
    $errors['confirm_password'] = 'Passwords do not match.';
}

if ($role !== 'teacher') {
    $role = 'teacher';
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}

if (!empty($errors)) {
    addTeacherResponse(false, 'Please correct the highlighted fields.', $errors, 422);
}

try {
    $pdo = Database::getInstance()->getPDO();

    $check = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $check->execute([$username]);

    if ($check->fetch(PDO::FETCH_ASSOC)) {
        addTeacherResponse(false, 'Please correct the highlighted fields.', ['username' => 'This username is already taken.'], 422);
    }

    if ($email !== '') {
        $emailCheck = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $emailCheck->execute([$email]);
        if ($emailCheck->fetch(PDO::FETCH_ASSOC)) {
            addTeacherResponse(false, 'Please correct the highlighted fields.', ['email' => 'This email address is already registered.'], 422);
        }
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $insert = $pdo->prepare("
        INSERT INTO users (fullname, username, email, password_hash, role, status, created_at)
        VALUES (?, ?, ?, ?, ?, 'active', NOW())
    ");

    $insert->execute([$fullname, $username, $email !== '' ? $email : null, $passwordHash, $role]);

    $roleLabel = 'Teacher';

    addTeacherResponse(true, "$roleLabel account created successfully.");

} catch (PDOException $e) {
    error_log('E-FIND-IT Add Teacher Error: ' . $e->getMessage());

    if ($e->getCode() === '23000') {
        addTeacherResponse(false, 'Please correct the highlighted fields.', ['username' => 'This username is already taken.'], 422);
    }

    addTeacherResponse(false, 'Unable to create the teacher account. Please try again.', [], 500);

} catch (Throwable $e) {
    error_log('E-FIND-IT Add Teacher Error: ' . $e->getMessage());
    addTeacherResponse(false, 'An unexpected error occurred. Please try again.', [], 500);
}