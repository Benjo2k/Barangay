<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

if (!class_exists('\\PHPMailer\\PHPMailer\\PHPMailer')) {
    require_once __DIR__ . '/../vendor/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/../vendor/PHPMailer/SMTP.php';
    require_once __DIR__ . '/../vendor/PHPMailer/Exception.php';
}

class MailTransport
{
    private array $config;

    public function __construct(array $overrides = [])
    {
        $configPath = __DIR__ . '/../config/mail.php';
        $defaults = file_exists($configPath) ? require $configPath : [];
        $this->config = array_replace_recursive($defaults, $overrides);
    }

    public function send(string $recipientEmail, string $recipientName, string $subject, string $htmlBody, ?string $textBody = null): array
    {
        error_log("MailTransport: preparing to send email to {$recipientEmail} (subject: {$subject}) via " . ($this->config['smtp']['host'] ?? 'mail()'));

        try {
            $mailer = new PHPMailer(true);
        } catch (PHPMailerException $e) {
            if (!empty($this->config['log_failures'])) {
                error_log('MailTransport init error: ' . $e->getMessage());
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }

        try {
            $this->configureMailer($mailer);

            $fromAddress = $this->config['from']['address'] ?? 'no-reply@example.com';
            $fromName = $this->config['from']['name'] ?? 'System';

            $mailer->setFrom($fromAddress, $fromName);
            $mailer->addAddress($recipientEmail, $recipientName);
            $mailer->Subject = $subject;
            $mailer->isHTML(true);
            $mailer->Body = $htmlBody;
            $mailer->AltBody = $textBody ?? strip_tags($htmlBody);
            $mailer->send();

            error_log("MailTransport: email successfully queued for {$recipientEmail}");

            return ['success' => true];
        } catch (PHPMailerException $e) {
            if (!empty($this->config['log_failures'])) {
                error_log('MailTransport send error: ' . $e->getMessage());
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function configureMailer(PHPMailer $mailer): void
    {
        $driver = strtolower($this->config['driver'] ?? 'smtp');

        if ($driver === 'smtp') {
            $smtp = $this->config['smtp'] ?? [];

            $mailer->isSMTP();
            $mailer->Host = $smtp['host'] ?? 'localhost';
            $mailer->Port = (int)($smtp['port'] ?? 25);
            $mailer->Timeout = (int)($smtp['timeout'] ?? 30);
            $mailer->SMTPAuth = $smtp['auth'] ?? true;
            $mailer->Username = $smtp['username'] ?? '';
            $mailer->Password = $smtp['password'] ?? '';

            $encryption = strtolower((string)($smtp['encryption'] ?? ''));
            if ($encryption === 'ssl') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mailer->SMTPSecure = false;
            }
        } else {
            $mailer->isMail();
        }
    }
}
