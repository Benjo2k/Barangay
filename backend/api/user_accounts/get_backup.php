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

try {
    // Get user ID
    $userId = intval($_GET['id'] ?? 0);
    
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

    // First, check if the user exists in user_accounts table
    $checkStmt = $pdo->prepare("SELECT id, resident_id FROM user_accounts WHERE id = ?");
    $checkStmt->execute([$userId]);
    $userAccount = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$userAccount) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User account not found'
        ]);
        exit;
    }

    // Now get the full user details with a simplified query
    $stmt = $pdo->prepare("
        SELECT 
            ua.id,
            ua.email,
            ua.status,
            ua.created_at,
            ua.last_login,
            ri.Firstname,
            ri.Middlename,
            ri.Lastname,
            ri.Suffix,
            ri.Sex,
            ri.Birthdate,
            ri.Civil_Status,
            ri.Purok_Name,
            ri.Mobile_Number,
            ri.Email as resident_email,
            ri.Citizenship,
            ri.Religion,
            ri.Voter_Status,
            ri.Status as resident_status
        FROM user_accounts ua
        INNER JOIN resident_information ri ON ua.resident_id = ri.Resident_ID
        WHERE ua.id = ?
    ");
    
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User details not found'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'user' => $user
    ]);

} catch (PDOException $e) {
    error_log("Get user PDO error: " . $e->getMessage());
    error_log("SQL Error Code: " . $e->getCode());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Get user error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load user details: ' . $e->getMessage()
    ]);
}
?>
