<?php
// Suppress all error output to prevent HTML contamination
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

// Start output buffering to catch any unexpected output
ob_start();

// Start session
session_start();

// Check if user is logged in (API-friendly)
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    ob_clean(); // Clear any output
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit;
}

try {
    // Include database connection
    require_once dirname(dirname(dirname(__FILE__))) . '/db.php';

    // Get user ID
    $userId = intval($_GET['user_id'] ?? $_GET['id'] ?? 0);
    
    if ($userId <= 0) {
        ob_clean(); // Clear any output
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
        ob_clean(); // Clear any output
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
            ua.role,
            ua.id_image_front_path,
            ua.id_image_back_path,
            ua.id_type,
            ua.id_number,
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
        ob_clean(); // Clear any output
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User details not found'
        ]);
        exit;
    }

    if (isset($user['status']) && strtolower($user['status']) === 'approved') {
        $user['status'] = 'active';
    }

    // Clear any unexpected output and send JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'user' => $user
    ]);

} catch (PDOException $e) {
    error_log("Get user PDO error: " . $e->getMessage());
    error_log("SQL Error Code: " . $e->getCode());
    error_log("Stack trace: " . $e->getTraceAsString());
    ob_clean(); // Clear any output
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
} catch (Exception $e) {
    error_log("Get user error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    ob_clean(); // Clear any output
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while loading user details'
    ]);
}
