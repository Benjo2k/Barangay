<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Invalid request method.';
    header('Location: ../forgot_password.php');
    exit();
}

require_once '../../backend/db.php';
require_once '../../backend/models/UserAccount.php';
require_once '../../backend/email/PasswordResetService.php';

$email = trim($_POST['email'] ?? '');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error_message'] = 'Please enter a valid email address.';
    header('Location: ../forgot_password.php');
    exit();
}

$genericMessage = 'If an account matches that email, you will receive reset instructions shortly.';
$_SESSION['success_message'] = $genericMessage;

try {
    $pdo = getDBConnection();
    $userAccountModel = new UserAccount($pdo);
    $resetService = new PasswordResetService($pdo);

    $user = $userAccountModel->getByEmail($email);
    if ($user) {
        $token = $resetService->createToken((int)$user['id'], $_SERVER['REMOTE_ADDR'] ?? null);

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        // Move from /public/auth to /public
        if (str_ends_with($scriptDir, '/auth')) {
            $scriptDir = substr($scriptDir, 0, -5);
        }
        $scriptDir = rtrim($scriptDir, '/');
        $resetPath = $scriptDir . '/reset_password.php';

        $resetUrl = $resetService->buildResetUrl("{$scheme}://{$host}{$resetPath}", $token);

        $resetService->sendResetEmail(
            $user['email'],
            trim(($user['Firstname'] ?? '') . ' ' . ($user['Lastname'] ?? '')) ?: 'Resident',
            $resetUrl
        );
    } else {
        error_log("Password reset requested for unknown email: {$email}");
    }
} catch (Throwable $e) {
    error_log('Password reset request failed: ' . $e->getMessage());
    $_SESSION['error_message'] = 'Unable to process your request right now. Please try again later.';
    unset($_SESSION['success_message']);
}

header('Location: ../forgot_password.php');
exit();
