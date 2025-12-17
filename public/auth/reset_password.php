<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Invalid request method.';
    header('Location: ../login.php');
    exit();
}

require_once '../../backend/db.php';
require_once '../../backend/models/UserAccount.php';
require_once '../../backend/email/PasswordResetService.php';

$token = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (empty($token)) {
    $_SESSION['error_message'] = 'Missing reset token.';
    header('Location: ../forgot_password.php');
    exit();
}

if (strlen($password) < 8) {
    $_SESSION['error_message'] = 'Password must be at least 8 characters long.';
    header('Location: ../reset_password.php?token=' . urlencode($token));
    exit();
}

if ($password !== $confirmPassword) {
    $_SESSION['error_message'] = 'Password confirmation does not match.';
    header('Location: ../reset_password.php?token=' . urlencode($token));
    exit();
}

try {
    $pdo = getDBConnection();
    $userAccountModel = new UserAccount($pdo);
    $resetService = new PasswordResetService($pdo);

    $validation = $resetService->validateToken($token);
    if (!$validation['success']) {
        $_SESSION['error_message'] = $validation['message'];
        header('Location: ../forgot_password.php');
        exit();
    }

    $userId = (int)$validation['user']['id'];
    $tokenId = (int)$validation['token']['id'];

    if (!$userAccountModel->updatePassword($userId, $password)) {
        throw new RuntimeException('Failed to update password.');
    }

    $resetService->markTokenUsed($tokenId);

    $_SESSION['success_message'] = 'Password updated successfully. Please log in with your new password.';
    header('Location: ../login.php');
    exit();
} catch (Throwable $e) {
    error_log('Password reset failed: ' . $e->getMessage());
    $_SESSION['error_message'] = 'Unable to reset your password right now. Please try again.';
    header('Location: ../reset_password.php?token=' . urlencode($token));
    exit();
}
