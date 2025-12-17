<?php
session_start();
require_once '../../backend/db.php';
require_once '../../backend/email/EmailVerificationService.php';

if (empty($_SESSION['verification_payload'])) {
    $_SESSION['error_message'] = 'No pending verification found. Please log in again.';
    header('Location: ../login.php');
    exit();
}

$now = time();
if (isset($_SESSION['last_verification_resend']) && ($now - $_SESSION['last_verification_resend']) < 60) {
    $_SESSION['error_message'] = 'Please wait a minute before requesting another code.';
    header('Location: ../verify_email.php');
    exit();
}

try {
    $pdo = getDBConnection();
    $verificationService = new EmailVerificationService($pdo);
    $payload = $_SESSION['verification_payload'];
    $code = $verificationService->createVerificationCode((int)$payload['user_id']);

    $email = $_SESSION['verification_email'] ?? ($payload['resident']['email'] ?? '');
    $name = $_SESSION['verification_name'] ?? ($payload['resident']['name'] ?? 'Resident');

    $verificationService->sendVerificationCodeEmail($email, $name, $code);

    $_SESSION['success_message'] = 'A new verification code has been sent to ' . $email . '.';
    $_SESSION['verification_notice'] = 'Enter the latest verification code sent to your email.';
    $_SESSION['last_verification_resend'] = $now;

    header('Location: ../verify_email.php');
    exit();
} catch (PDOException $e) {
    error_log('Resend verification error: ' . $e->getMessage());
    $_SESSION['error_message'] = 'Database error while resending the code. Please try again.';
    header('Location: ../verify_email.php');
    exit();
} catch (Exception $e) {
    error_log('Resend verification error: ' . $e->getMessage());
    $_SESSION['error_message'] = 'Unable to resend the verification code. Please try again.';
    header('Location: ../verify_email.php');
    exit();
}
