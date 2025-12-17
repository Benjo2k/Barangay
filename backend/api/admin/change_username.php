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
    
    if (!isset($input['current_password']) || !isset($input['new_username'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Current password and new username are required'
        ]);
        exit;
    }
    
    $currentPassword = $input['current_password'];
    $newUsername = $input['new_username'];

    // Treat username as email for admin login; validate email format
    if (!filter_var($newUsername, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'success' => false,
            'message' => 'Please provide a valid email address'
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

    // Verify current password
    if (!password_verify($currentPassword, $adminUser['password_hash'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Current password is incorrect'
        ]);
        exit;
    }

    // Check if new email is already in use by another account
    $stmt = $pdo->prepare("SELECT id FROM user_accounts WHERE email = ? AND id != ? LIMIT 1");
    $stmt->execute([$newUsername, $adminId]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        echo json_encode([
            'success' => false,
            'message' => 'Email is already in use by another account'
        ]);
        exit;
    }

    // Update email in database
    $stmt = $pdo->prepare("UPDATE user_accounts SET email = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    if ($stmt->execute([$newUsername, $adminId])) {
        // Update session with new username/email
        $_SESSION['username'] = $newUsername;

        echo json_encode([
            'success' => true,
            'message' => 'Email updated successfully! Please use your new email for future logins.',
            'new_username' => $newUsername
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update email. Please try again.'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Change username API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}
?>
