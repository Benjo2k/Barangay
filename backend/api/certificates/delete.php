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

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get ID from URL parameter or JSON body
    $id = null;
    
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
    } else {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? null;
    }
    
    if (!$id || !is_numeric($id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Valid certificate request ID is required']);
        exit;
    }
    
    $pdo = getDBConnection();
    $requestModel = new Request($pdo);
    
    // Check if request exists
    $request = $requestModel->getByIdWithDetails($id);
    if (!$request) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Certificate request not found']);
        exit;
    }
    
    // Only allow deletion of pending requests
    if ($request['Status'] !== 'pending') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Only pending requests can be deleted']);
        exit;
    }
    
    // Delete the request
    $sql = "DELETE FROM Request WHERE Request_ID = ?";
    $stmt = $pdo->prepare($sql);
    $success = $stmt->execute([$id]);
    
    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'Certificate request deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to delete certificate request']);
    }
    
} catch (Exception $e) {
    error_log("Certificate delete API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>
