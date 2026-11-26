<?php
/**
 * e-FIND IT - Database Setup Script
 * Run this via CLI: php setup.php
 */

require_once __DIR__ . '/config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

echo "e-FIND IT Database Setup\n";
echo "========================\n\n";

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "Connected to MySQL server\n";

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database '" . DB_NAME . "' created/verified\n";

    $pdo->exec("USE `" . DB_NAME . "`");

    // Read and execute schema
    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    $statements = array_filter(array_map('trim', explode(';', $schema)));

    foreach ($statements as $stmt) {
        if ($stmt) {
            $pdo->exec($stmt);
        }
    }

    echo "Tables created/verified\n";

    // Ensure columns exist (for pre-existing tables created from older schema)
    $columns = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'")->fetchAll();
    if (empty($columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active' AFTER role");
        $pdo->exec("CREATE INDEX idx_status ON users (status)");
        echo "Backfill: added 'status' column to users table\n";
    }

    $emailColumns = $pdo->query("SHOW COLUMNS FROM users LIKE 'email'")->fetchAll();
    if (empty($emailColumns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) NULL AFTER status");
        $pdo->exec("CREATE UNIQUE INDEX idx_users_email ON users (email)");
        echo "Backfill: added 'email' column to users table\n";
    }

    $resetColumns = $pdo->query("SHOW COLUMNS FROM password_reset_tokens LIKE 'token_hash'")->fetchAll();
    if (empty($resetColumns)) {
        $pdo->exec("ALTER TABLE password_reset_tokens ADD COLUMN token_hash CHAR(64) NULL AFTER user_id");
        $pdo->exec("ALTER TABLE password_reset_tokens ADD COLUMN ip_address VARCHAR(45) NULL AFTER user_id");
        $pdo->exec("ALTER TABLE password_reset_tokens ADD COLUMN used_at TIMESTAMP NULL DEFAULT NULL AFTER used");
        $pdo->exec("CREATE INDEX idx_password_reset_tokens_token_hash ON password_reset_tokens (token_hash)");
        $legacyTokens = $pdo->query("SELECT id, token FROM password_reset_tokens WHERE token IS NOT NULL AND token != '' AND token_hash IS NULL")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($legacyTokens as $legacyToken) {
            $hash = hash('sha256', $legacyToken['token']);
            $pdo->prepare("UPDATE password_reset_tokens SET token_hash = ? WHERE id = ?")->execute([$hash, $legacyToken['id']]);
        }
        echo "Backfill: added secure reset token hashing columns\n";
    } else {
        $ipColumns = $pdo->query("SHOW COLUMNS FROM password_reset_tokens LIKE 'ip_address'")->fetchAll();
        if (empty($ipColumns)) {
            $pdo->exec("ALTER TABLE password_reset_tokens ADD COLUMN ip_address VARCHAR(45) NULL AFTER user_id");
            echo "Backfill: added password reset IP tracking column\n";
        }
    }
    echo "Setup completed successfully!\n";
    echo "You can now access the application.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
