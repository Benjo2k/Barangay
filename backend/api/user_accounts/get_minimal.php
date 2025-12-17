<?php
// Minimal API test - no external dependencies
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
ob_start();

session_start();

// Check session
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get user ID
$userId = intval($_GET['id'] ?? 0);

if ($userId <= 0) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

try {
    // Direct database connection
    $pdo = new PDO("mysql:host=localhost;dbname=barangay_system;charset=utf8", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 30
    ]);
    
    // Simple query
    $stmt = $pdo->prepare("SELECT id, email, status FROM user_accounts WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    ob_clean();
    echo json_encode(['success' => true, 'user' => $user]);
    
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
