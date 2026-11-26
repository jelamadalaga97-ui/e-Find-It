<?php
/**
 * EFindIt - Email Service
 * Reusable SMTP mail sending for password reset workflows.
 */

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

class EmailService {
    private array $config;

    public function __construct() {
        $this->config = $this->resolveConfig();
    }

    public function isConfigured(): bool {
        return !empty($this->config['host'])
            && !empty($this->config['username'])
            && !empty($this->config['password'])
            && !empty($this->config['from_email'])
            && filter_var($this->config['from_email'], FILTER_VALIDATE_EMAIL) !== false
            && (int)($this->config['port'] ?? 0) > 0
            && in_array($this->config['encryption'] ?? '', ['tls', 'ssl'], true);
    }

    public function sendPasswordResetEmail(string $userName, string $toEmail, string $resetUrl, int $expiresMinutes = 30): bool {
        if (!$this->isConfigured()) {
            $this->logError('Password reset email skipped: SMTP is not configured.');
            return false;
        }

        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            $this->logError('Password reset email skipped: PHPMailer is not installed.');
            return false;
        }

        $recipientEmail = trim($toEmail);
        if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            $this->logError('Password reset email skipped: invalid or empty recipient email.');
            return false;
        }

        $displayName = trim($userName) !== '' ? $userName : 'User';

        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->SMTPSecure = $this->config['encryption'] ?? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) ($this->config['port'] ?? 587);
            $mail->CharSet = 'UTF-8';
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ],
            ];

            $mail->setFrom($this->config['from_email'], $this->config['from_name'] ?? APP_NAME);
            $mail->addAddress($recipientEmail, $displayName);
            $mail->Subject = 'e-FIND-IT Password Reset Request';
            $mail->isHTML(true);
            $mail->Body = $this->buildResetEmailHtml($displayName, $resetUrl, $expiresMinutes);
            $mail->AltBody = $this->buildResetEmailText($displayName, $resetUrl, $expiresMinutes);

            $mail->send();
            return true;
        } catch (PHPMailer\PHPMailer\Exception $e) {
            $this->logError('Failed to send password reset email: ' . $e->getMessage());
            return false;
        }
    }

    public function sendPasswordChangedNotification(string $userName, string $toEmail): bool {
        if (!$this->isConfigured()) {
            $this->logError('Password changed notification skipped: SMTP is not configured.');
            return false;
        }

        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            $this->logError('Password changed notification skipped: PHPMailer is not installed.');
            return false;
        }

        $recipientEmail = trim($toEmail);
        if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            $this->logError('Password changed notification skipped: invalid or empty recipient email.');
            return false;
        }

        $displayName = trim($userName) !== '' ? $userName : 'User';

        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->SMTPSecure = $this->config['encryption'] ?? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) ($this->config['port'] ?? 587);
            $mail->CharSet = 'UTF-8';
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ],
            ];

            $mail->setFrom($this->config['from_email'], $this->config['from_name'] ?? APP_NAME);
            $mail->addAddress($recipientEmail, $displayName);
            $mail->Subject = 'e-FIND-IT Password Changed Successfully';
            $mail->isHTML(true);
            $mail->Body = $this->buildPasswordChangedEmailHtml($displayName);
            $mail->AltBody = $this->buildPasswordChangedEmailText($displayName);

            $mail->send();
            return true;
        } catch (PHPMailer\PHPMailer\Exception $e) {
            $this->logError('Failed to send password change notification: ' . $e->getMessage());
            return false;
        }
    }

    public function sendPasswordResetCodeEmail(string $userName, string $toEmail, string $code, int $expiresMinutes = 10): bool {
        if (!$this->isConfigured()) {
            $this->logError('Password reset code skipped: SMTP is not configured.');
            return false;
        }

        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            $this->logError('Password reset code skipped: PHPMailer is not installed.');
            return false;
        }

        $recipientEmail = trim($toEmail);
        if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            $this->logError('Password reset code skipped: invalid or empty recipient email.');
            return false;
        }

        $displayName = trim($userName) !== '' ? $userName : 'User';
        $safeCode = preg_replace('/\D+/', '', (string) $code);
        if ($safeCode === '') {
            $this->logError('Password reset code skipped: empty reset code.');
            return false;
        }

        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->SMTPSecure = $this->config['encryption'] ?? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) ($this->config['port'] ?? 587);
            $mail->CharSet = 'UTF-8';
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ],
            ];

            $mail->setFrom($this->config['from_email'], $this->config['from_name'] ?? APP_NAME);
            $mail->addAddress($recipientEmail, $displayName);
            $mail->Subject = 'e-FIND-IT Password Reset Code';
            $mail->isHTML(true);
            $mail->Body = $this->buildResetCodeEmailHtml($displayName, $safeCode, $expiresMinutes);
            $mail->AltBody = $this->buildResetCodeEmailText($displayName, $safeCode, $expiresMinutes);

            $mail->send();
            return true;
        } catch (PHPMailer\PHPMailer\Exception $e) {
            $this->logError('Failed to send password reset code: ' . $e->getMessage());
            return false;
        }
    }

    private function buildResetEmailHtml(string $userName, string $resetUrl, int $expiresMinutes): string {
        $safeName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>e-FIND-IT Password Reset Request</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f7fb; font-family:Arial,sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7fb; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:12px; border:1px solid #dfe7f1; overflow:hidden;">
                    <tr style="background:#0f4c81;">
                        <td style="padding:24px 32px; color:#ffffff; font-size:28px; font-weight:bold; text-align:center;">
                            e-FIND-IT
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 32px 16px;">
                            <p style="margin:0 0 16px; font-size:16px; line-height:1.6;">Hello {$safeName},</p>
                            <p style="margin:0 0 20px; font-size:16px; line-height:1.6;">
                                We received a request to reset your e-FIND-IT account password.
                            </p>
                            <p style="margin:0 0 24px; font-size:16px; line-height:1.6;">
                                Click the button below to create a new password.
                            </p>
                            <div style="text-align:center; margin:28px 0;">
                                <a href="{$safeUrl}" style="display:inline-block; background:#0f4c81; color:#ffffff; text-decoration:none; font-weight:bold; padding:14px 24px; border-radius:8px;">
                                    Reset My Password
                                </a>
                            </div>
                            <p style="margin:0; font-size:14px; line-height:1.6; color:#475569;">
                                This link will expire after {$expiresMinutes} minutes.
                            </p>
                            <p style="margin:24px 0 0; font-size:14px; line-height:1.6; color:#475569;">
                                If you did not request this change, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 32px 30px; font-size:14px; color:#64748b; text-align:center;">
                            e-FIND-IT System
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    private function buildResetEmailText(string $userName, string $resetUrl, int $expiresMinutes): string {
        return "Hello {$userName},\n\n" .
            "We received a request to reset your e-FIND-IT account password.\n\n" .
            "Use the following password reset link to create a new password:\n{$resetUrl}\n\n" .
            "This link will expire after {$expiresMinutes} minutes.\n\n" .
            "If you did not request this change, you can safely ignore this email.\n\n" .
            "e-FIND-IT System";
    }

    private function buildResetCodeEmailHtml(string $userName, string $code, int $expiresMinutes): string {
        $safeName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
        $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>e-FIND-IT Password Reset Code</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f7fb; font-family:Arial,sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7fb; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:12px; border:1px solid #dfe7f1; overflow:hidden;">
                    <tr style="background:#0f4c81;">
                        <td style="padding:24px 32px; color:#ffffff; font-size:28px; font-weight:bold; text-align:center;">
                            e-FIND-IT
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 32px 16px;">
                            <p style="margin:0 0 16px; font-size:16px; line-height:1.6;">Hello {$safeName},</p>
                            <p style="margin:0 0 20px; font-size:16px; line-height:1.6;">
                                We received a request to reset your e-FIND-IT account password.
                            </p>
                            <p style="margin:0 0 8px; font-size:14px; line-height:1.6; color:#475569;">
                                Your reset code is:
                            </p>
                            <div style="text-align:center; margin:18px 0 24px;">
                                <span style="display:inline-block; background:#eef5ff; color:#0f4c81; border:1px solid #cfe1ff; border-radius:10px; font-size:32px; font-weight:bold; letter-spacing:8px; padding:16px 24px;">
                                    {$safeCode}
                                </span>
                            </div>
                            <p style="margin:0; font-size:14px; line-height:1.6; color:#475569;">
                                Enter this code on the password reset page to continue. It expires in {$expiresMinutes} minutes.
                            </p>
                            <p style="margin:24px 0 0; font-size:14px; line-height:1.6; color:#475569;">
                                If you did not request this change, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 32px 30px; font-size:14px; color:#64748b; text-align:center;">
                            e-FIND-IT System
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    private function buildResetCodeEmailText(string $userName, string $code, int $expiresMinutes): string {
        return "Hello {$userName},\n\n" .
            "We received a request to reset your e-FIND-IT account password.\n\n" .
            "Your reset code is: {$code}\n\n" .
            "Enter this code on the password reset page to continue. It expires in {$expiresMinutes} minutes.\n\n" .
            "If you did not request this change, you can safely ignore this email.\n\n" .
            "e-FIND-IT System";
    }

    private function buildPasswordChangedEmailHtml(string $userName): string {
        $safeName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Changed</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f7fb; font-family:Arial,sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7fb; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:12px; border:1px solid #dfe7f1; overflow:hidden;">
                    <tr style="background:#06825d;">
                        <td style="padding:24px 32px; color:#ffffff; font-size:28px; font-weight:bold; text-align:center;">
                            Password Updated
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px; font-size:16px; line-height:1.6;">
                            <p style="margin:0 0 16px;">Hello {$safeName},</p>
                            <p style="margin:0;">
                                Your e-FIND-IT password was changed successfully. If you did not make this change, please contact the system administrator immediately.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    private function buildPasswordChangedEmailText(string $userName): string {
        return "Hello {$userName},\n\nYour e-FIND-IT password was changed successfully. If you did not make this change, please contact the system administrator immediately.\n\n e-FIND-IT System";
    }

    private function resolveConfig(): array {
        $encryption = strtolower(trim((string)(getenv('SMTP_ENCRYPTION') ?: 'tls')));
        $fromEmail = trim((string)(getenv('SMTP_FROM_EMAIL') ?: ''));
        if ($fromEmail === '') {
            $fromEmail = trim((string)(getenv('SMTP_USERNAME') ?: ''));
        }
        $smtpUsername = trim((string)(getenv('SMTP_USERNAME') ?: ''));
        if (str_starts_with(strtolower($smtpUsername), 'email:')) {
            $smtpUsername = trim(substr($smtpUsername, 6));
        }

        return [
            'host' => trim((string)(getenv('SMTP_HOST') ?: '')),
            'port' => (int)(getenv('SMTP_PORT') ?: 587),
            'encryption' => $encryption,
            'username' => $smtpUsername,
            'password' => preg_replace('/\s+/', '', trim((string)(getenv('SMTP_PASSWORD') ?: ''))),
            'from_email' => $fromEmail,
            'from_name' => trim((string)(getenv('SMTP_FROM_NAME') ?: APP_NAME))
        ];
    }

    private function logError(string $message): void {
        error_log('[EmailService] ' . $message);
    }
}
