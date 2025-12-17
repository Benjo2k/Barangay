<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Invalid request method.';
    header('Location: ../profile.php');
    exit();
}

if (!isset($_SESSION['resident_id'], $_SESSION['user_account_id'])) {
    $_SESSION['error_message'] = 'You must be logged in to change your password.';
    header('Location: ../login.php');
    exit();
}

require_once '../../backend/db.php';
require_once '../../backend/models/UserAccount.php';

$currentPassword = $_POST['current_password'] ?? '';
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if ($newPassword !== $confirmPassword) {
    $_SESSION['error_message'] = 'New password and confirmation do not match.';
    header('Location: ../profile.php#settings');
    exit();
}

if (strlen($newPassword) < 8) {
    $_SESSION['error_message'] = 'New password must be at least 8 characters long.';
    header('Location: ../profile.php#settings');
    exit();
}

try {
    $pdo = getDBConnection();
    $userAccountModel = new UserAccount($pdo);

    $userAccount = $userAccountModel->getById((int)$_SESSION['user_account_id']);
    if (!$userAccount) {
        $_SESSION['error_message'] = 'Account not found.';
        header('Location: ../profile.php#settings');
        exit();
    }

    if (!password_verify($currentPassword, $userAccount['password_hash'])) {
        $_SESSION['error_message'] = 'Current password is incorrect.';
        header('Location: ../profile.php#settings');
        exit();
    }

    if ($userAccountModel->updatePassword((int)$userAccount['id'], $newPassword)) {
        $_SESSION['success_message'] = 'Password updated successfully.';
    } else {
        $_SESSION['error_message'] = 'Failed to update password. Please try again.';
    }
} catch (Throwable $e) {
    error_log('Resident change password failed: ' . $e->getMessage());
    $_SESSION['error_message'] = 'An unexpected error occurred.';
}

header('Location: ../profile.php#settings');
exit();
