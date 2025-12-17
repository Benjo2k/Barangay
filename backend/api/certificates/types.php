<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../db.php';
require_once '../../models/Certificate.php';

try {
    $pdo = getDBConnection();
    $certificateModel = new Certificate($pdo);
    
    $types = $certificateModel->getAll();
    
    echo json_encode([
        'success' => true,
        'types' => $types
    ]);
    
} catch (Exception $e) {
    error_log("Certificate types API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}
?>
