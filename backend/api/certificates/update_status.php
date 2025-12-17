<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

require_once '../../db.php';
require_once '../../models/Request.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['id']) || !isset($input['status'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID and status required']);
        exit;
    }
    
    if (!in_array($input['status'], ['pending', 'approved', 'declined', 'completed', 'cancelled'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }

    $notes = $input['notes'] ?? $input['reason'] ?? null;
    if ($input['status'] === 'declined') {
        $notes = trim((string)$notes);
        if ($notes === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Decline reason is required']);
            exit;
        }
    }
    
    $pdo = getDBConnection();
    $requestModel = new Request($pdo);
    
    $handledBy = $input['handled_by'] ?? $_SESSION['username'] ?? 'Admin';
    
    $success = $requestModel->updateStatus(
        $input['id'], 
        $input['status'], 
        $handledBy, 
        $notes
    );
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update status']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>
