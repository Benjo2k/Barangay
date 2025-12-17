<?php
header('Content-Type: application/json');

// Start session
session_start();

// Check if user is logged in (API-friendly)
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit;
}

// Use absolute paths based on the project root
$project_root = dirname(dirname(dirname(__FILE__)));
require_once $project_root . '/backend/db.php';
require_once $project_root . '/backend/models/UserAccount.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid JSON input'
        ]);
        exit;
    }

    $userId = intval($input['id'] ?? 0);

    // Validate input
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid user ID'
        ]);
        exit;
    }

    // Connect to database
    $pdo = getDBConnection();
    $userAccountModel = new UserAccount($pdo);

    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM user_accounts WHERE id = ?");
    $stmt->execute([$userId]);
    
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User account not found'
        ]);
        exit;
    }

    // Delete user account
    $success = $userAccountModel->delete($userId);

    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'User account deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete user account'
        ]);
    }

} catch (Exception $e) {
    error_log("Delete user error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete user account'
    ]);
}
?>
