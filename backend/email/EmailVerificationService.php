<?php

require_once __DIR__ . '/../config/barangay_config.php';
require_once __DIR__ . '/MailTransport.php';

class EmailVerificationService
{
    private PDO $pdo;
    private string $fromAddress;
    private string $fromName;
    private int $tokenTtlMinutes;
    private int $codeTtlMinutes;
    private MailTransport $mailTransport;

    public function __construct(PDO $pdo, array $options = [])
    {
        $this->pdo = $pdo;
        $configPath = __DIR__ . '/../config/mail.php';
        $mailConfig = file_exists($configPath) ? require $configPath : [];

        $this->fromAddress = $options['from_address']
            ?? ($mailConfig['from']['address'] ?? (defined('BARANGAY_EMAIL') && BARANGAY_EMAIL !== 'Your Barangay Email'
                ? BARANGAY_EMAIL
                : 'no-reply@barangay.local'));
        $this->fromName = $options['from_name']
            ?? ($mailConfig['from']['name'] ?? (defined('BARANGAY_FULL_NAME') ? BARANGAY_FULL_NAME : 'Barangay Information Management System'));
        $this->tokenTtlMinutes = (int)($options['token_ttl_minutes'] ?? (60 * 24)); // Default 24 hours for link tokens
        $this->codeTtlMinutes = (int)($options['code_ttl_minutes'] ?? 15); // Default 15 minutes for numeric codes

        $mailOverrides = $options['mail'] ?? [];
        $mailOverrides = array_replace_recursive([
            'from' => [
                'address' => $this->fromAddress,
                'name' => $this->fromName,
            ],
        ], $mailOverrides);
        $this->mailTransport = new MailTransport($mailOverrides);
    }

    /**
     * Generate a verification link token (unused in current flow but retained for flexibility).
     */
    public function createToken(int $userAccountId): string
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = $this->hashToken($token);
        $expiresAt = (new DateTime("+{$this->tokenTtlMinutes} minutes"))->format('Y-m-d H:i:s');

        $this->removeExistingTokens($userAccountId, 'link');

        $stmt = $this->pdo->prepare("
            INSERT INTO email_verification_tokens (user_account_id, token_type, token_hash, expires_at)
            VALUES (?, 'link', ?, ?)
        ");
        $stmt->execute([$userAccountId, $tokenHash, $expiresAt]);

        return $token;
    }

    public function sendVerificationEmail(string $recipientEmail, string $recipientName, string $verificationUrl): bool
    {
        $safeName = trim($recipientName) ?: 'Resident';
        $subject = 'Verify your email address';
        $body = "
            <p>Hello {$safeName},</p>
            <p>Thank you for registering with {$this->fromName}. Please verify your email address to access your account.</p>
            <p><a href=\"{$verificationUrl}\" target=\"_blank\" rel=\"noopener\">Verify my email</a></p>
            <p>Or copy and paste this link into your browser:<br>{$verificationUrl}</p>
            <p>This verification link will expire in {$this->tokenTtlMinutes} minutes.</p>
            <p>If you did not request this, please ignore this email.</p>
            <p>-- {$this->fromName}</p>
        ";

        $textBody = "Hello {$safeName},\n\n"
            . "Verify your email address for {$this->fromName} by visiting the link below (valid for {$this->tokenTtlMinutes} minutes):\n"
            . "{$verificationUrl}\n\n"
            . "If you did not request this email, you can safely ignore it.";

        $result = $this->mailTransport->send($recipientEmail, $safeName, $subject, $body, $textBody);

        if (!$result['success']) {
            error_log("EmailVerificationService: Failed to send verification email to {$recipientEmail}" . (isset($result['message']) ? ' - ' . $result['message'] : ''));
        }

        return $result['success'];
    }

    /**
     * Generate a numeric verification code that expires soon.
     */
    public function createVerificationCode(int $userAccountId, int $length = 6): string
    {
        $length = max(4, min($length, 10));
        $code = str_pad((string)random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        $this->removeExistingTokens($userAccountId, 'code');

        $stmt = $this->pdo->prepare("
            INSERT INTO email_verification_tokens (user_account_id, token_type, token_hash, expires_at)
            VALUES (?, 'code', ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))
        ");
        $stmt->execute([$userAccountId, $this->hashToken($code), $this->codeTtlMinutes]);

        return $code;
    }

    public function sendVerificationCodeEmail(string $recipientEmail, string $recipientName, string $code): bool
    {
        $safeName = trim($recipientName) ?: 'Resident';
        $subject = 'Your verification code';
        $body = "
            <p>Hello {$safeName},</p>
            <p>Use the verification code below to continue logging in to {$this->fromName}:</p>
            <p style=\"font-size: 24px; font-weight: bold; letter-spacing: 4px;\">{$code}</p>
            <p>This code will expire in {$this->codeTtlMinutes} minutes.</p>
            <p>If you did not attempt to log in, you can safely ignore this message.</p>
            <p>-- {$this->fromName}</p>
        ";

        $textBody = "Hello {$safeName},\n\n"
            . "Your verification code for {$this->fromName} is: {$code}\n"
            . "The code expires in {$this->codeTtlMinutes} minutes.\n\n"
            . "If you did not attempt to log in, you can ignore this email.";

        $result = $this->mailTransport->send($recipientEmail, $safeName, $subject, $body, $textBody);

        if (!$result['success']) {
            error_log("EmailVerificationService: Failed to send verification code to {$recipientEmail}" . (isset($result['message']) ? ' - ' . $result['message'] : ''));
        }

        return $result['success'];
    }

    /**
     * Verify a token-based link.
     */
    public function verifyToken(string $token): array
    {
        $tokenHash = $this->hashToken($token);

        $stmt = $this->pdo->prepare("
            SELECT evt.*, ua.email_verified
            FROM email_verification_tokens evt
            INNER JOIN user_accounts ua ON ua.id = evt.user_account_id
            WHERE evt.token_hash = ?
              AND evt.token_type = 'link'
            LIMIT 1
        ");
        $stmt->execute([$tokenHash]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            return ['success' => false, 'message' => 'Invalid or already used verification link.'];
        }

        if (!empty($record['used_at'])) {
            return ['success' => false, 'message' => 'This verification link has already been used.'];
        }

        $now = new DateTime();
        $expiresAt = new DateTime($record['expires_at']);
        if ($now > $expiresAt) {
            return ['success' => false, 'message' => 'Verification link has expired. Please request a new one.'];
        }

        $this->markEmailVerified((int)$record['user_account_id']);

        $update = $this->pdo->prepare("
            UPDATE email_verification_tokens
            SET used_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $update->execute([$record['id']]);

        return ['success' => true, 'message' => 'Email verified successfully! You can now log in.'];
    }

    /**
     * Verify a numeric code for a user account.
     */
    public function verifyCode(int $userAccountId, string $code): array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM email_verification_tokens
            WHERE user_account_id = ?
              AND token_type = 'code'
              AND used_at IS NULL
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$userAccountId]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            return ['success' => false, 'message' => 'No verification code found. Please request a new code.'];
        }

        $now = new DateTime();
        $expiresAt = new DateTime($record['expires_at']);
        if ($now > $expiresAt) {
            return ['success' => false, 'message' => 'Verification code has expired. Please request a new code.'];
        }

        if (!hash_equals($record['token_hash'], $this->hashToken($code))) {
            return ['success' => false, 'message' => 'Invalid verification code. Please try again.'];
        }

        $this->markEmailVerified((int)$record['user_account_id']);

        $update = $this->pdo->prepare("
            UPDATE email_verification_tokens
            SET used_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $update->execute([$record['id']]);

        return ['success' => true, 'message' => 'Email verified successfully!'];
    }

    public function markEmailVerified(int $userAccountId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE user_accounts
            SET email_verified = 1,
                email_verified_at = COALESCE(email_verified_at, CURRENT_TIMESTAMP),
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$userAccountId]);

        $cleanup = $this->pdo->prepare("DELETE FROM email_verification_tokens WHERE user_account_id = ? AND token_type = 'code'");
        $cleanup->execute([$userAccountId]);
    }

    public function buildVerificationUrl(string $baseUrl, string $token): string
    {
        $separator = strpos($baseUrl, '?') === false ? '?' : '&';
        return $baseUrl . $separator . 'token=' . urlencode($token);
    }

    private function removeExistingTokens(int $userAccountId, string $type): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM email_verification_tokens WHERE user_account_id = ? AND token_type = ?");
        $stmt->execute([$userAccountId, $type]);
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
