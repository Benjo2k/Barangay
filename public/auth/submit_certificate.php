<?php
session_start();
header('Content-Type: application/json');

// Enable error logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../error.log');

// Ensure all errors are caught and returned as JSON
set_error_handler(function($severity, $message, $file, $line) {
    error_log("PHP Error: $message in $file on line $line");
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Catch any fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && $error['type'] === E_ERROR) {
        error_log("Fatal Error: " . print_r($error, true));
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again.']);
    }
});

if (!isset($_SESSION['resident_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to submit certificate request']);
    exit;
}

require_once '../../backend/db.php';
require_once '../../backend/models/CertificateRequest.php';
require_once '../../backend/models/ResidentBusiness.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        error_log("JSON decode failed for certificate submission");
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON data received']);
        exit;
    }
    
    if (!isset($input['certificate_type']) || !isset($input['purpose'])) {
        error_log("Missing required fields in certificate submission");
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Certificate type and purpose are required']);
        exit;
    }
    
    $allowedTypes = ['clearance', 'permit', 'indigency'];
    if (!in_array($input['certificate_type'], $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid certificate type']);
        exit;
    }
    
    if (empty(trim($input['purpose']))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Purpose is required']);
        exit;
    }
    
    $pdo = getDBConnection();
    $certificateModel = new CertificateRequest($pdo);
    $businessModel = new ResidentBusiness($pdo);
    
    // Get resident information
    $residentStmt = $pdo->prepare("SELECT Firstname, Lastname, Middlename FROM resident_information WHERE Resident_ID = ?");
    $residentStmt->execute([$_SESSION['resident_id']]);
    $resident = $residentStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$resident) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Resident information not found']);
        exit;
    }
    
    // Create certificate request
    $data = [
        'resident_id' => $_SESSION['resident_id'],
        'certificate_type' => $input['certificate_type'],
        'requested_by' => trim($resident['Firstname'] . ' ' . $resident['Lastname']),
        'purpose' => trim($input['purpose']),
    ];

    // Attach business permit fields when applicable
    if ($input['certificate_type'] === 'permit') {
        $businessPayload = [
            'business_name' => isset($input['business_name']) ? trim($input['business_name']) : null,
            'business_type' => isset($input['business_type']) ? trim($input['business_type']) : null,
            'business_address' => isset($input['business_address']) ? trim($input['business_address']) : null,
            'business_description' => isset($input['business_description']) ? trim($input['business_description']) : null,
        ];

        $data['business_id'] = $businessModel->upsertBusinessForResident($_SESSION['resident_id'], $businessPayload);
    }
    
    $requestId = $certificateModel->create($data);
    
    if ($requestId) {
        $meta = method_exists($certificateModel, 'getLastCreateMetadata') ? $certificateModel->getLastCreateMetadata() : [];
        $status = $meta['status'] ?? 'pending';
        $autoDeclined = $meta['auto_declined'] ?? false;
        $declineReason = $meta['decline_reason'] ?? null;

        $response = [
            'success' => true,
            'message' => $autoDeclined
                ? 'Your request was automatically declined.'
                : 'Certificate request submitted successfully!',
            'request_id' => $requestId,
            'certificate_type' => $input['certificate_type'],
            'status' => $status,
            'auto_declined' => $autoDeclined
        ];

        if ($declineReason) {
            $response['decline_reason'] = $declineReason;
        }

        echo json_encode($response);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to submit certificate request']);
    }
    
} catch (Exception $e) {
    error_log("Certificate submit error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred while submitting your request']);
}
?>
