<?php
session_start();
header('Content-Type: application/json');
require_once '../../db.php';
require_once '../../models/UserAccount.php';

// Check if admin is logged in (using current session structure)
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['username']) || empty($_SESSION['is_admin'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['current_password']) || !isset($input['new_password']) || !isset($input['confirm_password'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'All password fields are required'
        ]);
        exit;
    }
    
    $currentPassword = $input['current_password'];
    $newPassword = $input['new_password'];
    $confirmPassword = $input['confirm_password'];
    
    // Validate new passwords match
    if ($newPassword !== $confirmPassword) {
        echo json_encode([
            'success' => false,
            'message' => 'New passwords do not match'
        ]);
        exit;
    }
    
    // Validate password strength
    if (strlen($newPassword) < 8) {
        echo json_encode([
            'success' => false,
            'message' => 'Password must be at least 8 characters long'
        ]);
        exit;
    }
    
    if (!preg_match('/[A-Z]/', $newPassword) || 
        !preg_match('/[a-z]/', $newPassword) || 
        !preg_match('/\d/', $newPassword)) {
        echo json_encode([
            'success' => false,
            'message' => 'Password must contain uppercase, lowercase, and number'
        ]);
        exit;
    }
    
    // Load current admin account from database
    $pdo = getDBConnection();
    $userAccountModel = new UserAccount($pdo);

    // Prefer user_account_id from session, but fall back to lookup by email for legacy sessions
    $adminId = isset($_SESSION['user_account_id']) ? (int)$_SESSION['user_account_id'] : 0;

    if ($adminId <= 0) {
        $currentEmail = $_SESSION['username'];
        $adminUser = $userAccountModel->getByEmail($currentEmail);
        if ($adminUser && ($adminUser['role'] ?? 'user') === 'admin') {
            $adminId = (int)$adminUser['id'];
        }
    }

    $adminUser = $adminId > 0 ? $userAccountModel->getById($adminId) : false;

    if (!$adminUser || ($adminUser['role'] ?? 'user') !== 'admin') {
        echo json_encode([
            'success' => false,
            'message' => 'Admin account not found'
        ]);
        exit;
    }

    // Verify current password using password hash
    if (!password_verify($currentPassword, $adminUser['password_hash'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Current password is incorrect'
        ]);
        exit;
    }

    // Update password in database
    if ($userAccountModel->updatePassword($adminId, $newPassword)) {
        echo json_encode([
            'success' => true,
            'message' => 'Password changed successfully! Please use your new password for future logins.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update password. Please try again.'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Change password API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}
?>
