<?php
session_start();
header('Content-Type: application/json');
require_once '../../db.php';

// Check if admin is logged in (using current session structure)
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

try {
    // Load credentials from file
    function loadCredentials() {
        $credentialsFile = '../../auth/credentials.json';
        if (file_exists($credentialsFile)) {
            return json_decode(file_get_contents($credentialsFile), true);
        }
        return [
            'username' => 'secretary',
            'password' => 'secretary123',
            'full_name' => 'Barangay Secretary',
            'role' => 'System Administrator'
        ];
    }
    
    $credentials = loadCredentials();
    $username = $_SESSION['username'];
    
    echo json_encode([
        'success' => true,
        'username' => $credentials['username'],
        'full_name' => $credentials['full_name'],
        'role' => $credentials['role'],
        'status' => 'active',
        'last_login' => null,
        'last_updated' => $credentials['last_updated'] ?? null
    ]);
    
} catch (Exception $e) {
    error_log("Get admin info API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}
?>
