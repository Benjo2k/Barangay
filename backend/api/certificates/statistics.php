<?php
header('Content-Type: application/json');
require_once '../../db.php';
require_once '../../models/CertificateRequest.php';

try {
    $pdo = getDBConnection();
    $certificateModel = new CertificateRequest($pdo);
    
    $statistics = $certificateModel->getStatistics();
    
    echo json_encode([
        'success' => true,
        'data' => $statistics
    ]);
    
} catch (Exception $e) {
    error_log("Certificate statistics API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}
?>
