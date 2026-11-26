<?php
/**
 * EFindIt - User Model
 */

require_once __DIR__ . '/../includes/functions.php';

class User {
    private $db;

    public function __construct() {
        $this->db = db();
    }

    /**
     * Find user by ID
     */
    public function findById($id) {
        return $this->db->fetchOne("SELECT * FROM users WHERE id = ?", [$id]);
    }

    /**
     * Find user by username
     */
    public function findByUsername($username) {
        return $this->db->fetchOne("SELECT * FROM users WHERE username = ?", [$username]);
    }

    /**
     * Get all users
     */
    public function getAll($orderBy = 'username ASC') {
        return $this->db->fetchAll("SELECT * FROM users ORDER BY $orderBy");
    }

    /**
     * Create new user
     */
    public function create($username, $password, $role = 'teacher', $employeeId = null, $fullname = null, $email = null) {
        $passwordHash = password_hash($password, PASSWORD_HASH_ALGO, ['cost' => PASSWORD_HASH_COST]);
        $data = [
            'username' => $username,
            'password_hash' => $passwordHash,
            'role' => $role
        ];
        if ($employeeId) $data['employee_id'] = $employeeId;
        if ($fullname) $data['fullname'] = $fullname;
        if ($email) $data['email'] = $email;
        return $this->db->insert('users', $data);
    }

    /**
     * Update user
     */
    public function update($id, $data) {
        return $this->db->update('users', $data, 'id = ?', [$id]);
    }

    /**
     * Deactivate a user by setting status to 'inactive'
     */
    public function deactivate($id) {
        return $this->update($id, ['status' => 'inactive']);
    }

    /**
     * Activate a user by setting status to 'active'
     */
    public function activate($id) {
        return $this->update($id, ['status' => 'active']);
    }

    /**
     * Delete user
     */
    public function delete($id) {
        return $this->db->delete('users', 'id = ?', [$id]);
    }

    /**
     * Verify password
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Check if username exists
     */
    public function usernameExists($username, $excludeId = null) {
        $sql = "SELECT id FROM users WHERE username = ?";
        $params = [$username];
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        return (bool)$this->db->fetchOne($sql, $params);
    }

    /**
     * Check if employee ID exists
     */
    public function employeeIdExists($employeeId, $excludeId = null) {
        if (!$employeeId) return false;
        $sql = "SELECT id FROM users WHERE employee_id = ?";
        $params = [$employeeId];
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        return (bool)$this->db->fetchOne($sql, $params);
    }

    /**
     * Check if email exists
     */
    public function emailExists($email, $excludeId = null) {
        if (!$email) return false;
        $sql = "SELECT id FROM users WHERE email = ?";
        $params = [$email];
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        return (bool)$this->db->fetchOne($sql, $params);
    }

    /**
     * Find user by email address.
     */
    public function findByEmail($email) {
        if (!$email) {
            return null;
        }

        $normalizedEmail = strtolower(trim((string) $email));
        return $this->db->fetchOne(
            "SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1",
            [$normalizedEmail]
        );
    }

    /**
     * Create a secure password reset request for a user email.
     */
    public function isResetRateLimited($email, $ipAddress = null) {
        $user = $this->findByEmail($email);
        if (!$user) {
            return false;
        }

        $ip = is_string($ipAddress) ? $ipAddress : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $timeWindow = date('Y-m-d H:i:s', time() - 900);

        $userCount = (int) $this->db->fetchOne(
            "SELECT COUNT(*) AS count_total FROM password_reset_tokens WHERE user_id = ? AND created_at >= ? AND used_at IS NULL",
            [$user['id'], $timeWindow]
        )['count_total'];

        $ipCount = (int) $this->db->fetchOne(
            "SELECT COUNT(*) AS count_total FROM password_reset_tokens WHERE ip_address = ? AND created_at >= ? AND used_at IS NULL",
            [$ip, $timeWindow]
        )['count_total'];

        return $userCount >= 3 || $ipCount >= 3;
    }

    public function createPasswordResetRequest($email, $ipAddress = null) {
        $user = $this->findByEmail($email);
        if (!$user) {
            return null;
        }

        $ip = is_string($ipAddress) ? $ipAddress : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $timeWindow = date('Y-m-d H:i:s', time() - 900);

        $userCount = (int) $this->db->fetchOne(
            "SELECT COUNT(*) AS count_total FROM password_reset_tokens WHERE user_id = ? AND created_at >= ? AND used_at IS NULL",
            [$user['id'], $timeWindow]
        )['count_total'];

        $ipCount = (int) $this->db->fetchOne(
            "SELECT COUNT(*) AS count_total FROM password_reset_tokens WHERE ip_address = ? AND created_at >= ? AND used_at IS NULL",
            [$ip, $timeWindow]
        )['count_total'];

        if ($userCount >= 3 || $ipCount >= 3) {
            return null;
        }

        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + 1800);

        try {
            $this->db->beginTransaction();

            $this->db->query(
                "UPDATE password_reset_tokens SET used_at = NOW(), used = 1 WHERE user_id = ? AND used_at IS NULL",
                [$user['id']]
            );

            $this->db->query(
                "INSERT INTO password_reset_tokens (user_id, ip_address, token_hash, expires_at, used, used_at, created_at) VALUES (?, ?, ?, ?, 0, NULL, NOW())",
                [$user['id'], $ip, $tokenHash, $expiresAt]
            );

            $this->db->commit();
            return $token;
        } catch (Throwable $e) {
            $this->db->rollBack();
            error_log('E-FIND-IT reset token creation failed: ' . $e->getMessage());
            return null;
        }
    }

    public function createPasswordResetCode($email, $ipAddress = null, $codeLength = 6) {
        $user = $this->findByEmail($email);
        if (!$user) {
            return null;
        }

        $ip = is_string($ipAddress) ? $ipAddress : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $timeWindow = date('Y-m-d H:i:s', time() - 900);

        $userCount = (int) $this->db->fetchOne(
            "SELECT COUNT(*) AS count_total FROM password_reset_tokens WHERE user_id = ? AND created_at >= ? AND used_at IS NULL",
            [$user['id'], $timeWindow]
        )['count_total'];

        $ipCount = (int) $this->db->fetchOne(
            "SELECT COUNT(*) AS count_total FROM password_reset_tokens WHERE ip_address = ? AND created_at >= ? AND used_at IS NULL",
            [$ip, $timeWindow]
        )['count_total'];

        if ($userCount >= 3 || $ipCount >= 3) {
            return null;
        }

        $code = '';
        for ($i = 0; $i < max(4, (int) $codeLength); $i++) {
            $code .= (string) random_int(0, 9);
        }

        $codeHash = hash('sha256', $code);
        $expiresAt = date('Y-m-d H:i:s', time() + 600);

        try {
            $this->db->beginTransaction();

            $this->db->query(
                "UPDATE password_reset_tokens SET used_at = NOW(), used = 1 WHERE user_id = ? AND used_at IS NULL",
                [$user['id']]
            );

            $this->db->query(
                "INSERT INTO password_reset_tokens (user_id, ip_address, token_hash, expires_at, used, used_at, created_at) VALUES (?, ?, ?, ?, 0, NULL, NOW())",
                [$user['id'], $ip, $codeHash, $expiresAt]
            );

            $this->db->commit();
            return $code;
        } catch (Throwable $e) {
            $this->db->rollBack();
            error_log('E-FIND-IT reset code creation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Find a valid (unexpired, unused) reset token and return the user.
     */
    public function findByResetToken($token) {
        if (!is_string($token) || trim($token) === '') {
            return null;
        }

        $tokenHash = hash('sha256', trim($token));

        $sql = "SELECT u.*, p.id AS reset_id, p.expires_at, p.used_at
                FROM password_reset_tokens p
                JOIN users u ON p.user_id = u.id
                WHERE p.token_hash = ? AND p.used_at IS NULL AND p.expires_at > NOW()
                LIMIT 1";

        return $this->db->fetchOne($sql, [$tokenHash]);
    }

    /**
     * Consume/reset a token after a successful password change.
     */
    public function markResetTokenUsed($token, $userId = null) {
        if (!is_string($token) || trim($token) === '') {
            return false;
        }

        $tokenHash = hash('sha256', trim($token));

        if ($userId !== null) {
            $this->db->query(
                "UPDATE password_reset_tokens SET used = 1, used_at = NOW() WHERE token_hash = ? AND user_id = ? AND used_at IS NULL LIMIT 1",
                [$tokenHash, $userId]
            );
            return true;
        }

        $this->db->query(
            "UPDATE password_reset_tokens SET used = 1, used_at = NOW() WHERE token_hash = ? AND used_at IS NULL LIMIT 1",
            [$tokenHash]
        );
        return true;
    }

    public function findByResetCode($email, $code) {
        $user = $this->findByEmail($email);
        if (!$user || !is_string($code)) {
            return null;
        }

        $normalizedCode = preg_replace('/\D+/', '', trim($code));
        if ($normalizedCode === '') {
            return null;
        }

        $codeHash = hash('sha256', $normalizedCode);

        $sql = "SELECT u.*, p.id AS reset_id, p.expires_at, p.used_at
                FROM password_reset_tokens p
                JOIN users u ON p.user_id = u.id
                WHERE p.user_id = ? AND p.token_hash = ? AND p.used_at IS NULL AND p.expires_at > NOW()
                LIMIT 1";

        return $this->db->fetchOne($sql, [$user['id'], $codeHash]);
    }

    public function resetPasswordWithCode($email, $code, $newPassword) {
        $user = $this->findByEmail($email);
        if (!$user || !is_string($code)) {
            return false;
        }

        $password = is_string($newPassword) ? $newPassword : '';
        if (strlen($password) < 8) {
            return false;
        }

        $normalizedCode = preg_replace('/\D+/', '', trim($code));
        if (strlen($normalizedCode) !== 6) {
            return false;
        }
        $codeHash = hash('sha256', $normalizedCode);

        try {
            $this->db->beginTransaction();

            $consumed = $this->db->query(
                "UPDATE password_reset_tokens
                 SET used = 1, used_at = NOW()
                 WHERE user_id = ? AND token_hash = ? AND used_at IS NULL AND expires_at > NOW()
                 LIMIT 1",
                [(int) $user['id'], $codeHash]
            );
            if ($consumed->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->updatePassword((int) $user['id'], $password);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->getPDO()->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('E-FIND-IT password reset code failed: ' . $e->getMessage());
            return false;
        }
    }

    public function markResetCodeUsed($email, $code) {
        $user = $this->findByEmail($email);
        if (!$user || !is_string($code)) {
            return false;
        }

        $normalizedCode = preg_replace('/\D+/', '', trim($code));
        if ($normalizedCode === '') {
            return false;
        }

        $codeHash = hash('sha256', $normalizedCode);
        $this->db->query(
            "UPDATE password_reset_tokens SET used = 1, used_at = NOW() WHERE user_id = ? AND token_hash = ? AND used_at IS NULL LIMIT 1",
            [$user['id'], $codeHash]
        );
        return true;
    }

    /**
     * Invalidate (mark as used) a reset token.
     */
    public function invalidateResetToken($token) {
        $this->markResetTokenUsed($token);
    }

    /**
     * Reset password after validating a token in a boxed transaction.
     */
    public function resetPasswordWithToken($token, $newPassword) {
        if (!is_string($token) || trim($token) === '') {
            return false;
        }

        $password = is_string($newPassword) ? $newPassword : '';
        if (strlen($password) < 8) {
            return false;
        }

        try {
            $this->db->beginTransaction();
            $user = $this->findByResetToken($token);

            if (!$user) {
                $this->db->rollBack();
                return false;
            }

            $tokenHash = hash('sha256', trim($token));
            $consumed = $this->db->query(
                "UPDATE password_reset_tokens
                 SET used = 1, used_at = NOW()
                 WHERE id = ? AND user_id = ? AND token_hash = ? AND used_at IS NULL AND expires_at > NOW()
                 LIMIT 1",
                [(int) $user['reset_id'], (int) $user['id'], $tokenHash]
            );
            if ($consumed->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->updatePassword((int) $user['id'], $password);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->getPDO()->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('E-FIND-IT password reset failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update a user's password hash.
     */
    public function updatePassword($userId, $newPassword) {
        $passwordHash = password_hash($newPassword, PASSWORD_HASH_ALGO, ['cost' => PASSWORD_HASH_COST]);
        return $this->update($userId, ['password_hash' => $passwordHash]);
    }

    /**
     * Get user count
     */
    public function count() {
        return $this->db->count('users');
    }
}