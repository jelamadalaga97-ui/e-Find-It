<?php
/**
 * EFindIt - Database Configuration & Connection
 * Centralized database configuration and PDO connection wrapper.
 */

// Application settings
define('APP_NAME', 'e-FIND IT');
define('APP_VERSION', '1.0.1');

$envFile = getenv('E_FIND_IT_ENV_FILE');
if ($envFile === false || trim($envFile) === '') {
    $envFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($envFile)) {
        $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    }
}

if (is_file($envFile) && is_readable($envFile)) {
    $envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($envLines === false) {
        error_log('Unable to read the e-FIND-IT environment file.');
    } else {
        foreach ($envLines as $envLine) {
            $envLine = trim($envLine);
            if ($envLine === '' || str_starts_with($envLine, '#')) {
                continue;
            }

            if (str_starts_with($envLine, 'export ')) {
                $envLine = substr($envLine, 7);
            }

            [$envKey, $envValue] = array_pad(explode('=', $envLine, 2), 2, '');
            $envKey = trim($envKey);
            $envValue = trim($envValue);
            if ($envKey === '' || getenv($envKey) !== false) {
                continue;
            }

            if (
                strlen($envValue) >= 2
                && (($envValue[0] === '"' && substr($envValue, -1) === '"')
                    || ($envValue[0] === "'" && substr($envValue, -1) === "'"))
            ) {
                $envValue = substr($envValue, 1, -1);
            }

            putenv($envKey . '=' . $envValue);
            $_ENV[$envKey] = $envValue;
        }
    }
}

$appEnv = strtolower(trim((string)(getenv('APP_ENV') ?: 'local')));
if (!in_array($appEnv, ['local', 'development', 'production'], true)) {
    $appEnv = 'production';
}
define('APP_ENV', $appEnv);

error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'production' ? '0' : '1');
ini_set('log_errors', '1');

$envAppUrl = getenv('APP_URL');
if ($envAppUrl === false || trim((string)$envAppUrl) === '') {
    if (APP_ENV === 'production') {
        throw new RuntimeException('APP_URL must be configured for production.');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/\A[a-zA-Z0-9.-]+(?::\d{1,5})?\z/', $host)) {
        $host = 'localhost';
    }

    $docRoot = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/\\');
    $appDir = rtrim(__DIR__ . '/..', '/\\');
    $docRootNorm = str_replace('\\', '/', $docRoot);
    $appDirNorm = str_replace('\\', '/', $appDir);
    $webPath = '';
    if ($docRootNorm !== '' && strpos($appDirNorm, $docRootNorm) === 0) {
        $webPath = substr($appDirNorm, strlen($docRootNorm));
    }
    $baseUrl = rtrim($scheme . '://' . $host . $webPath, '/');
    $envAppUrl = $baseUrl !== '' ? $baseUrl : 'http://localhost/e-FIND-IT';
}
$parsedAppUrl = parse_url((string)$envAppUrl);
if (
    $parsedAppUrl === false
    || !isset($parsedAppUrl['scheme'], $parsedAppUrl['host'])
    || !in_array(strtolower($parsedAppUrl['scheme']), ['http', 'https'], true)
    || isset($parsedAppUrl['user'])
    || isset($parsedAppUrl['pass'])
    || isset($parsedAppUrl['query'])
    || isset($parsedAppUrl['fragment'])
) {
    throw new RuntimeException('APP_URL must be a valid HTTP or HTTPS base URL.');
}
define('APP_URL', rtrim((string) $envAppUrl, '/'));

define('DB_HOST', (string)(getenv('DB_HOST') ?: (APP_ENV === 'production' ? '' : 'localhost')));
define('DB_NAME', (string)(getenv('DB_NAME') ?: (APP_ENV === 'production' ? '' : 'e-find it')));
define('DB_USER', (string)(getenv('DB_USER') ?: (APP_ENV === 'production' ? '' : 'root')));
define('DB_PASS', (string)(getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : (APP_ENV === 'production' ? '' : '')));
define('DB_CHARSET', 'utf8mb4');

// Session configuration
define('SESSION_LIFETIME', 3600);
define('SESSION_NAME', 'efindit_session');

// Security
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_HASH_ALGO', PASSWORD_DEFAULT);
define('PASSWORD_HASH_COST', 10);

// File uploads
define('UPLOAD_DIR', __DIR__ . '/../uploads');
define('MAX_FILE_SIZE', 25 * 1024 * 1024); // 25MB
$configuredUploadLimit = getenv('HOST_UPLOAD_LIMIT');
$defaultUploadLimit = APP_ENV === 'production' ? 10 * 1024 * 1024 : MAX_FILE_SIZE;
$hostUploadLimit = $configuredUploadLimit !== false && ctype_digit((string)$configuredUploadLimit)
    ? (int)$configuredUploadLimit
    : $defaultUploadLimit;
define('MAX_UPLOAD_SIZE', max(1, min(MAX_FILE_SIZE, $hostUploadLimit)));
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt']);

// Pagination
define('DEFAULT_PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);

// Timezone
date_default_timezone_set('Asia/Manila');

/**
 * Detect whether the current request is served over HTTPS.
 * InfinityFree terminates HTTPS at its proxy, so also honor
 * the X-Forwarded-Proto header when the server vars are silent.
 */
function isHttps(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
    if (is_string($forwardedProto) && strtolower($forwardedProto) === 'https') {
        return true;
    }
    return false;
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'domain' => '',
        'secure' => isHttps(),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_name(SESSION_NAME);
    session_start();

    if (
        isset($_SESSION['last_activity'])
        && time() - (int)$_SESSION['last_activity'] > SESSION_LIFETIME
    ) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'] = [
            'type' => 'warning',
            'message' => 'Your session expired. Please sign in again.'
        ];
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }

    $_SESSION['last_activity'] = time();
}

/**
 * Database Connection Class (Singleton PDO wrapper)
 */
class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        try {
            $missing = [];
            foreach (['DB_HOST' => DB_HOST, 'DB_NAME' => DB_NAME, 'DB_USER' => DB_USER] as $name => $value) {
                if ($value === '') {
                    $missing[] = $name;
                }
            }
            if ($missing !== []) {
                error_log('Database configuration is incomplete: missing ' . implode(', ', $missing));
                throw new RuntimeException('Database is not configured. Contact the administrator.');
            }

            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false,
                PDO::ATTR_TIMEOUT => 5,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
            ];
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Database connection failed.');
            throw new RuntimeException('Database connection failed.');
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getPDO() {
        return $this->pdo;
    }

    public function query($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetchOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }

    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    public function insert($table, $data) {
        if ($data === []) {
            throw new InvalidArgumentException('Insert data cannot be empty.');
        }

        $columns = array_map([$this, 'quoteIdentifier'], array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = 'INSERT INTO ' . $this->quoteIdentifier($table)
            . ' (' . implode(', ', $columns) . ') VALUES (' . $placeholders . ')';
        $this->query($sql, $data);
        return $this->pdo->lastInsertId();
    }

    public function update($table, $data, $where, $whereParams = []) {
        if ($data === []) {
            throw new InvalidArgumentException('Update data cannot be empty.');
        }

        $set = [];
        foreach (array_keys($data) as $col) {
            $set[] = $this->quoteIdentifier($col) . ' = ?';
        }
        $sql = 'UPDATE ' . $this->quoteIdentifier($table)
            . ' SET ' . implode(', ', $set) . ' WHERE ' . $where;
        $params = array_merge(array_values($data), array_values($whereParams));
        $stmt = $this->query($sql, $params);

        return $stmt instanceof PDOStatement;
    }

    public function delete($table, $where, $params = []) {
        $sql = 'DELETE FROM ' . $this->quoteIdentifier($table) . ' WHERE ' . $where;
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount() > 0;
    }

    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    public function commit() {
        return $this->pdo->commit();
    }

    public function rollBack() {
        return $this->pdo->rollBack();
    }

    public function count($table, $where = '1=1', $params = []) {
        $sql = 'SELECT COUNT(*) AS total FROM ' . $this->quoteIdentifier($table) . ' WHERE ' . $where;
        return (int)$this->fetchOne($sql, $params)['total'];
    }

    private function quoteIdentifier($identifier) {
        if (!is_string($identifier) || !preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $identifier)) {
            throw new InvalidArgumentException('Invalid database identifier.');
        }

        return '`' . $identifier . '`';
    }

    private function __clone() {}
    public function __wakeup() {}
}
