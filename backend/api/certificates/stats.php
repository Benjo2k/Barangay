<?php
header('Content-Type: application/json');
require_once '../../db.php';
require_once '../../models/Request.php';

try {
    $pdo = getDBConnection();
    $requestModel = new Request($pdo);
    $statistics = $requestModel->getStatistics();
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total' => (int)$statistics['total_requests'],
            'pending' => (int)$statistics['pending_requests'],
            'approved' => (int)$statistics['approved_requests'],
            'declined' => (int)$statistics['declined_requests']
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>