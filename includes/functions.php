<?php
/**
 * EFindIt - Functions
 * Utility and helper functions.
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Get database instance
 */
function db() {
    return Database::getInstance();
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken($token) {
    return is_string($token)
        && isset($_SESSION[CSRF_TOKEN_NAME])
        && is_string($_SESSION[CSRF_TOKEN_NAME])
        && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Sanitize input
 */
function sanitize($input) {
    if (!is_scalar($input) && $input !== null) {
        return '';
    }

    return htmlspecialchars(trim((string)$input), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 */
function getFlash() {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Format date
 */
function formatDate($date, $format = 'Y-m-d') {
    if (!$date) return '-';
    return date($format, strtotime($date));
}

/**
 * Format datetime
 */
function formatDateTime($datetime) {
    if (!$datetime) return '-';
    return date('Y-m-d H:i', strtotime($datetime));
}

/**
 * Get status badge class
 */
function getStatusBadgeClass($status) {
    return match($status) {
        'Complete' => 'success',
        'Pending' => 'warning',
        'For Revision' => 'danger',
        default => 'secondary'
    };
}

/**
 * Check if file extension is allowed
 */
function isAllowedFile($filename) {
    if (!is_string($filename) || $filename === '') {
        return false;
    }

    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ALLOWED_EXTENSIONS);
}

function uploadedFileMimeMatches(string $path, string $extension): bool {
    if (!is_file($path) || !class_exists('finfo')) {
        return false;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!is_string($mime)) {
        return false;
    }

    $allowedMimes = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'txt' => ['text/plain']
    ];

    return in_array($mime, $allowedMimes[$extension] ?? [], true);
}

function iniSizeToBytes(string $value): int {
    $value = trim($value);
    if ($value === '-1') {
        return PHP_INT_MAX;
    }

    if (!preg_match('/\A(\d+(?:\.\d+)?)\s*([KMG]?)B?\z/i', $value, $matches)) {
        return 0;
    }

    $size = (float)$matches[1];
    $unit = strtoupper($matches[2]);
    $multiplier = $unit === 'G' ? 1073741824 : ($unit === 'M' ? 1048576 : ($unit === 'K' ? 1024 : 1));

    return (int)min(PHP_INT_MAX, $size * $multiplier);
}

/**
 * Generate safe filename
 */
function generateSafeFilename($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $name = pathinfo($filename, PATHINFO_FILENAME);
    $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '', $name);
    $timestamp = date('YmdHis') . '_' . bin2hex(random_bytes(4));
    return $timestamp . '_' . $safeName . '.' . $ext;
}

/**
 * JSON response
 */
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Redirect with flash
 */
function redirectWithFlash($url, $type, $message) {
    setFlash($type, $message);
    header('Location: ' . $url);
    exit;
}

/**
 * Pagination helper
 */
function paginate($page, $perPage, $total) {
    $totalPages = ceil($total / $perPage);
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    return [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $page > 1,
        'has_next' => $page < $totalPages
    ];
}

/**
 * Build pagination URLs
 */
function buildPaginationUrls($baseUrl, $pagination, $params = []) {
    $urls = [];
    if ($pagination['has_prev']) {
        $params['page'] = $pagination['page'] - 1;
        $urls['prev'] = $baseUrl . '?' . http_build_query($params);
    }
    if ($pagination['has_next']) {
        $params['page'] = $pagination['page'] + 1;
        $urls['next'] = $baseUrl . '?' . http_build_query($params);
    }
    return $urls;
}

/**
 * Safely escape output for HTML
 */
function e($value): string {
    if (is_array($value)) {
        $value = array_map(static function ($item) {
            if (is_array($item)) {
                return json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]';
            }

            if (is_object($item) && method_exists($item, '__toString')) {
                return (string)$item;
            }

            if (is_scalar($item) || $item === null) {
                return (string)$item;
            }

            return json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[object]';
        }, $value);

        $value = implode(', ', $value);
    } elseif (is_object($value) && method_exists($value, '__toString')) {
        $value = (string)$value;
    } elseif (is_object($value)) {
        $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[object]';
    } elseif (is_resource($value)) {
        $value = (string)$value;
    }

    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
