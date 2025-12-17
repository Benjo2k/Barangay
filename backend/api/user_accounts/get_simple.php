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
    ob_clean();
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit;
}

try {
    // Use simple relative paths
    require_once '../../db.php';
    require_once '../../models/UserAccount.php';

    // Get user ID
    $userId = intval($_GET['id'] ?? 0);
    
    if ($userId <= 0) {
        ob_clean();
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid user ID'
        ]);
        exit;
    }

    // Connect to database
    $pdo = getDBConnection();

    // Simple query to get user with resident info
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
        ob_clean();
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User not found'
        ]);
        exit;
    }

    // Clear any unexpected output and send JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'user' => $user
    ]);

} catch (Exception $e) {
    error_log("Get user error: " . $e->getMessage());
    ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred'
    ]);
}
