<?php
session_start();
header('Content-Type: application/json');
require_once '../../db.php';
require_once '../../models/CertificateRequest.php';

// Check if user is logged in
if (!isset($_SESSION['resident_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Please login to submit certificate request'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['certificate_type'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Certificate type is required'
        ]);
        exit;
    }
    
    $allowedTypes = ['clearance', 'permit', 'indigency'];
    if (!in_array($input['certificate_type'], $allowedTypes)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid certificate type'
        ]);
        exit;
    }
    
    // Set processing fees based on certificate type
    $processingFees = [
        'clearance' => 50.00,
        'permit' => 100.00,
        'indigency' => 0.00
    ];
    
    $pdo = getDBConnection();
    $certificateModel = new CertificateRequest($pdo);
    
    // Prepare data for insertion
    $data = [
        'resident_id' => $_SESSION['resident_id'],
        'certificate_type' => $input['certificate_type'],
        'requested_by' => $_SESSION['resident_name'] ?? 'Unknown',
        'purpose' => $input['purpose'] ?? null,
        'processing_fee' => $processingFees[$input['certificate_type']],
        'payment_status' => 'unpaid'
    ];
    
    $requestId = $certificateModel->create($data);
    
    if ($requestId) {
        $meta = method_exists($certificateModel, 'getLastCreateMetadata') ? $certificateModel->getLastCreateMetadata() : [];
        $status = $meta['status'] ?? 'pending';
        $autoDeclined = $meta['auto_declined'] ?? false;
        $declineReason = $meta['decline_reason'] ?? null;

        $response = [
            'success' => true,
            'message' => $autoDeclined
                ? 'Request automatically declined.'
                : 'Certificate request submitted successfully',
            'request_id' => $requestId,
            'status' => $status,
            'auto_declined' => $autoDeclined
        ];

        if ($declineReason) {
            $response['decline_reason'] = $declineReason;
        }

        echo json_encode($response);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to submit certificate request'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Certificate submit API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}
?>
