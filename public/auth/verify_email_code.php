<?php
session_start();
require_once '../../backend/db.php';
require_once '../../backend/email/EmailVerificationService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../verify_email.php');
    exit();
}

if (empty($_SESSION['verification_payload'])) {
    $_SESSION['error_message'] = 'Verification session expired. Please log in again to request a new code.';
    header('Location: ../login.php');
    exit();
}

$code = trim($_POST['code'] ?? '');
if ($code === '' || !preg_match('/^[0-9]{4,10}$/', $code)) {
    $_SESSION['error_message'] = 'Please enter a valid verification code.';
    header('Location: ../verify_email.php');
    exit();
}

try {
    $pdo = getDBConnection();
    $verificationService = new EmailVerificationService($pdo);
    $payload = $_SESSION['verification_payload'];
    $result = $verificationService->verifyCode((int)$payload['user_id'], $code);

    if (!$result['success']) {
        $_SESSION['error_message'] = $result['message'];
        header('Location: ../verify_email.php');
        exit();
    }

    $autoLogin = !empty($payload['auto_login']);

    if (!$autoLogin) {
        $_SESSION['success_message'] = 'Email verified successfully! Your registration is now pending administrator approval. You will be able to log in once your account is approved.';
        unset($_SESSION['verification_payload'], $_SESSION['verification_email'], $_SESSION['verification_name'], $_SESSION['verification_notice']);
        unset($_SESSION['pending_verification_email']);
        unset($_SESSION['last_verification_resend']);
        header('Location: ../login.php');
        exit();
    }

    $redirect = $payload['redirect'] ?? '../index.php';
    $displayName = $payload['resident']['name'] ?? $payload['admin']['full_name'] ?? 'Resident';

    if ($payload['role'] === 'admin') {
        $_SESSION['logged_in'] = true;
        $_SESSION['is_admin'] = true;
        $_SESSION['role'] = 'admin';
        $_SESSION['username'] = $payload['admin']['username'] ?? $payload['resident']['email'] ?? '';
        $_SESSION['full_name'] = $payload['admin']['full_name'] ?? 'Administrator';
        $_SESSION['user_account_id'] = $payload['user_id'];
        if (!empty($payload['admin']['resident_id'])) {
            $_SESSION['resident_id'] = $payload['admin']['resident_id'];
        }
    } else {
        $_SESSION['resident_id'] = $payload['resident']['resident_id'] ?? null;
        $_SESSION['user_account_id'] = $payload['user_id'];
        $_SESSION['resident_name'] = $payload['resident']['name'] ?? 'Resident';
        $_SESSION['resident_email'] = $payload['resident']['email'] ?? '';
        $_SESSION['resident_mobile'] = $payload['resident']['mobile'] ?? '';
        $_SESSION['resident_purok'] = $payload['resident']['purok'] ?? '';
        $_SESSION['login_time'] = time();
    }

    $_SESSION['success_message'] = 'Welcome back, ' . $displayName . '!';

    // Clean up verification session data
    unset($_SESSION['verification_payload'], $_SESSION['verification_email'], $_SESSION['verification_name'], $_SESSION['verification_notice']);
    unset($_SESSION['pending_verification_email']);
    unset($_SESSION['last_verification_resend']);
    if (isset($_SESSION['redirect_after_login'])) {
        unset($_SESSION['redirect_after_login']);
    }

    header('Location: ' . $redirect);
    exit();

} catch (PDOException $e) {
    error_log('Verification error: ' . $e->getMessage());
    $_SESSION['error_message'] = 'Database error. Please try again.';
    header('Location: ../verify_email.php');
    exit();
} catch (Exception $e) {
    error_log('Verification error: ' . $e->getMessage());
    $_SESSION['error_message'] = 'An error occurred. Please try again.';
    header('Location: ../verify_email.php');
    exit();
}
