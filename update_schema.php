<?php
/**
 * EFindIt - Schema Update Script
 *
 * Run this via CLI only: php update_schema.php
 *
 * Adds missing columns/tables to existing databases without
 * requiring a full re-setup.
 */

require_once __DIR__ . '/config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

echo "e-FIND IT Schema Update\n";
echo "=======================\n\n";

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "Connected to MySQL server\n";

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database '" . DB_NAME . "' created/verified\n";

    $pdo->exec("USE `" . DB_NAME . "`");

    // Check if 'status' column exists in users table
    $columns = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'")->fetchAll();

    if (empty($columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active' AFTER role");
        $pdo->exec("CREATE INDEX idx_status ON users (status)");
        echo "Added 'status' column to users table (default: 'active')\n";
    } else {
        echo "Column 'status' already exists in users table — skipping\n";
    }

    $emailColumns = $pdo->query("SHOW COLUMNS FROM users LIKE 'email'")->fetchAll();
    if (empty($emailColumns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) NULL AFTER status");
        $pdo->exec("CREATE UNIQUE INDEX idx_users_email ON users (email)");
        echo "Added 'email' column to users table\n";
    } else {
        echo "Column 'email' already exists in users table — skipping\n";
    }

    $profilePicColumns = $pdo->query("SHOW COLUMNS FROM users LIKE 'profile_pic'")->fetchAll();
    if (empty($profilePicColumns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN profile_pic VARCHAR(255) NULL AFTER email");
        echo "Added 'profile_pic' column to users table\n";
    } else {
        echo "Column 'profile_pic' already exists in users table — skipping\n";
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
        echo "Added password reset token hash and usage tracking columns\n";
    } else {
        $ipColumn = $pdo->query("SHOW COLUMNS FROM password_reset_tokens LIKE 'ip_address'")->fetchAll();
        if (empty($ipColumn)) {
            $pdo->exec("ALTER TABLE password_reset_tokens ADD COLUMN ip_address VARCHAR(45) NULL AFTER user_id");
            echo "Added password reset request IP column\n";
        }
        echo "Password reset token hash columns already exist — skipping\n";
    }

    $indexCheck = $pdo->query("SHOW INDEX FROM password_reset_tokens WHERE Key_name = 'idx_token_hash'")->fetchAll();
    if (empty($indexCheck)) {
        $pdo->exec("CREATE INDEX idx_token_hash ON password_reset_tokens (token_hash)");
    }

    $indexCheck = $pdo->query("SHOW INDEX FROM password_reset_tokens WHERE Key_name = 'idx_expires_at'")->fetchAll();
    if (empty($indexCheck)) {
        $pdo->exec("CREATE INDEX idx_expires_at ON password_reset_tokens (expires_at)");
    }

    $uniqueCheck = $pdo->query("SHOW INDEX FROM password_reset_tokens WHERE Key_name = 'uq_user_token_hash'")->fetchAll();
    if (empty($uniqueCheck)) {
        $pdo->exec("CREATE UNIQUE INDEX uq_user_token_hash ON password_reset_tokens (user_id, token_hash)");
    }

    $reportOwnerColumn = $pdo->query("SHOW COLUMNS FROM reports LIKE 'user_id'")->fetchAll();
    if (empty($reportOwnerColumn)) {
        $pdo->exec("ALTER TABLE reports ADD COLUMN user_id INT NULL AFTER id");
        echo "Added nullable report owner column\n";
    }

    $reportOwnerIndex = $pdo->query("SHOW INDEX FROM reports WHERE Key_name = 'idx_reports_user_id'")->fetchAll();
    if (empty($reportOwnerIndex)) {
        $pdo->exec("CREATE INDEX idx_reports_user_id ON reports (user_id)");
    }

    $reportOwnerConstraint = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = DATABASE()
           AND TABLE_NAME = 'reports'
           AND CONSTRAINT_NAME = 'fk_reports_user_id'
           AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
    );
    $reportOwnerConstraint->execute();
    if ((int)$reportOwnerConstraint->fetchColumn() === 0) {
        $pdo->exec(
            "ALTER TABLE reports ADD CONSTRAINT fk_reports_user_id
             FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL"
        );
    }

    $pdo->exec(
        "UPDATE reports AS r
         JOIN users AS u
           ON u.role = 'teacher'
          AND u.status = 'active'
          AND (
              LOWER(TRIM(u.fullname)) = LOWER(TRIM(r.teacher))
              OR LOWER(TRIM(u.username)) = LOWER(TRIM(r.teacher))
          )
         SET r.user_id = u.id
         WHERE (
             SELECT COUNT(DISTINCT candidate.id)
             FROM users AS candidate
             WHERE candidate.role = 'teacher'
               AND candidate.status = 'active'
               AND (
                   LOWER(TRIM(candidate.fullname)) = LOWER(TRIM(r.teacher))
                   OR LOWER(TRIM(candidate.username)) = LOWER(TRIM(r.teacher))
               )
         ) = 1"
    );

    echo "\nSchema update completed.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
