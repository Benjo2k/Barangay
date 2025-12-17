<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../db.php';
require_once '../../models/CertificateRequest.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Certificate request ID is required']);
        exit;
    }
    
    $pdo = getDBConnection();
    $certificateModel = new CertificateRequest($pdo);
    
    $requestId = $input['id'];
    $adminUser = $_SESSION['admin_username'] ?? 'Admin';
    
    // Check if request exists and is not already archived
    $request = $certificateModel->getByIdWithResident($requestId);
    if (!$request) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Certificate request not found']);
        exit;
    }
    
    $success = $certificateModel->archiveRequest($requestId, $adminUser);
    
    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'Certificate request archived successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to archive certificate request']);
    }
    
} catch (Exception $e) {
    error_log("Archive certificate error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred while archiving the certificate request']);
}
?>
