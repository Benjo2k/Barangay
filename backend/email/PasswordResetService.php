<?php

require_once __DIR__ . '/../config/barangay_config.php';
require_once __DIR__ . '/MailTransport.php';

class PasswordResetService
{
    private PDO $pdo;
    private MailTransport $mailTransport;
    private string $fromName;
    private int $tokenTtlMinutes;

    public function __construct(PDO $pdo, array $options = [])
    {
        $this->pdo = $pdo;
        $configPath = __DIR__ . '/../config/mail.php';
        $mailConfig = file_exists($configPath) ? require $configPath : [];

        $this->fromName = $options['from_name']
            ?? ($mailConfig['from']['name'] ?? (defined('BARANGAY_FULL_NAME') ? BARANGAY_FULL_NAME : 'Barangay Information Management System'));
        $this->tokenTtlMinutes = (int)($options['token_ttl_minutes'] ?? 60);

        $mailOverrides = $options['mail'] ?? [];
        $mailOverrides = array_replace_recursive([
            'from' => [
                'address' => $mailConfig['from']['address'] ?? ($options['from_address'] ?? (defined('BARANGAY_EMAIL') && BARANGAY_EMAIL !== 'Your Barangay Email'
                    ? BARANGAY_EMAIL
                    : 'no-reply@barangay.local')),
                'name' => $this->fromName,
            ],
        ], $mailOverrides);

        $this->mailTransport = new MailTransport($mailOverrides);
    }

    public function createToken(int $userAccountId, ?string $requestIp = null): string
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = $this->hashToken($token);
        $expiresAt = (new DateTime("+{$this->tokenTtlMinutes} minutes"))->format('Y-m-d H:i:s');

        $this->deleteExistingTokens($userAccountId);

        $stmt = $this->pdo->prepare("
            INSERT INTO password_reset_tokens (user_account_id, token_hash, expires_at, request_ip)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$userAccountId, $tokenHash, $expiresAt, $requestIp]);

        return $token;
    }

    public function sendResetEmail(string $recipientEmail, string $recipientName, string $resetUrl): bool
    {
        $safeName = trim($recipientName) ?: 'Resident';
        $subject = 'Reset your password';
        $body = "
            <p>Hello {$safeName},</p>
            <p>We received a request to reset the password for your {$this->fromName} account. If you made this request, click the button below to set a new password.</p>
            <p><a href=\"{$resetUrl}\" target=\"_blank\" rel=\"noopener\" style=\"display:inline-block;padding:12px 20px;background:#2c7be5;color:#fff;border-radius:4px;text-decoration:none;\">Reset Password</a></p>
            <p>If the button above does not work, copy and paste this link into your browser:<br>{$resetUrl}</p>
            <p>This link will expire in {$this->tokenTtlMinutes} minutes. If you did not request a password reset, you can ignore this message.</p>
            <p>-- {$this->fromName}</p>
        ";

        $textBody = "Hello {$safeName},\n\n"
            . "Reset your {$this->fromName} password by visiting the link below (valid for {$this->tokenTtlMinutes} minutes):\n"
            . "{$resetUrl}\n\n"
            . "If you did not request a reset, you can ignore this email.";

        $result = $this->mailTransport->send($recipientEmail, $safeName, $subject, $body, $textBody);

        if (!$result['success']) {
            error_log("PasswordResetService: Failed to send reset email to {$recipientEmail}" . (isset($result['message']) ? ' - ' . $result['message'] : ''));
        }

        return $result['success'];
    }

    public function validateToken(string $token): array
    {
        $tokenHash = $this->hashToken($token);

        $stmt = $this->pdo->prepare("
            SELECT 
                prt.*,
                ua.email,
                ua.id AS user_id,
                ri.Firstname AS resident_firstname,
                ri.Lastname AS resident_lastname
            FROM password_reset_tokens prt
            INNER JOIN user_accounts ua ON ua.id = prt.user_account_id
            LEFT JOIN resident_information ri ON ri.Resident_ID = ua.resident_id
            WHERE prt.token_hash = ?
            LIMIT 1
        ");
        $stmt->execute([$tokenHash]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            return ['success' => false, 'message' => 'Invalid or expired password reset link.'];
        }

        if (!empty($record['used_at'])) {
            return ['success' => false, 'message' => 'This password reset link has already been used.'];
        }

        $now = new DateTimeImmutable();
        $expiresAt = new DateTimeImmutable($record['expires_at']);
        if ($now > $expiresAt) {
            return ['success' => false, 'message' => 'This password reset link has expired. Please request a new one.'];
        }

        return [
            'success' => true,
            'token' => $record,
            'user' => [
                'id' => (int)$record['user_id'],
                'email' => $record['email'],
                'firstname' => $record['resident_firstname'] ?? '',
                'lastname' => $record['resident_lastname'] ?? '',
            ],
        ];
    }

    public function markTokenUsed(int $tokenId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE password_reset_tokens
            SET used_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$tokenId]);
    }

    public function buildResetUrl(string $baseUrl, string $token): string
    {
        $separator = strpos($baseUrl, '?') === false ? '?' : '&';
        return $baseUrl . $separator . 'token=' . urlencode($token);
    }

    private function deleteExistingTokens(int $userAccountId): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM password_reset_tokens WHERE user_account_id = ?");
        $stmt->execute([$userAccountId]);
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
