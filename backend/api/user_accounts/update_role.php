<?php
header('Content-Type: application/json');

session_start();

// Require admin authentication
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized: admin access required'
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

require_once '../../db.php';
require_once '../../models/UserAccount.php';

try {
    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);

    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid JSON input'
        ]);
        exit;
    }

    $userId = intval($input['user_id'] ?? $input['id'] ?? 0);
    $role = strtolower(trim($input['role'] ?? ''));

    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid user ID'
        ]);
        exit;
    }

    if (!in_array($role, ['admin', 'user'], true)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid role value'
        ]);
        exit;
    }

    $pdo = getDBConnection();
    $userAccountModel = new UserAccount($pdo);

    // Ensure user exists
    $existing = $userAccountModel->getById($userId);
    if (!$existing) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User account not found'
        ]);
        exit;
    }

    $currentRole = strtolower($existing['role'] ?? 'user');

    // If role is unchanged, nothing to do
    if ($currentRole === $role) {
        echo json_encode([
            'success' => true,
            'message' => 'Role is already set to the requested value'
        ]);
        exit;
    }

    // Prevent removing the last remaining admin
    if ($currentRole === 'admin' && $role === 'user') {
        $stmt = $pdo->query("SELECT COUNT(*) FROM user_accounts WHERE role = 'admin'");
        $adminCount = (int) $stmt->fetchColumn();

        if ($adminCount <= 1) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Cannot change role: this is the last remaining admin account.'
            ]);
            exit;
        }
    }

    $success = $userAccountModel->updateRole($userId, $role);

    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'User role updated successfully',
            'new_role' => $role
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update user role'
        ]);
    }
} catch (Exception $e) {
    error_log('Update role API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
