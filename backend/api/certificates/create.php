<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!headers_sent()) {
    header('Content-Type: application/json');
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Request.php';
require_once __DIR__ . '/../../models/Certificate.php';
require_once __DIR__ . '/../../models/Resident.php';
require_once __DIR__ . '/../../models/ResidentBusiness.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $rawInput = file_get_contents('php://input');
    if ($rawInput === false) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Failed to read request payload']);
        exit;
    }
    
    $input = json_decode($rawInput, true);
    if (!is_array($input)) {
        error_log('Certificate request create: invalid JSON payload. Error: ' . json_last_error_msg() . ' Raw: ' . $rawInput);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
        exit;
    }
    
    // Validate required fields
    if (!isset($input['resident_id']) || !isset($input['certificate_id']) || !isset($input['purpose'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Resident ID, Certificate ID, and Purpose are required']);
        exit;
    }
    
    $pdo = getDBConnection();
    $requestModel = new Request($pdo);
    $residentModel = new Resident($pdo);
    $certificateModel = new Certificate($pdo);
    $businessModel = new ResidentBusiness($pdo);
    
    // Validate resident exists
    $resident = $residentModel->findById($input['resident_id']);
    if (!$resident) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Resident not found']);
        exit;
    }
    
    // Validate certificate type exists
    $certificate = $certificateModel->getById($input['certificate_id']);
    if (!$certificate) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Certificate type not found']);
        exit;
    }
    
    // Prepare/attach business record if provided
    $businessPayload = [
        'business_name' => $input['business_name'] ?? $resident['Business_Name'] ?? null,
        'business_type' => $input['business_type'] ?? null,
        'business_address' => $input['business_address'] ?? null,
        'business_description' => $input['business_description'] ?? null,
    ];
    $businessId = $businessModel->upsertBusinessForResident($input['resident_id'], $businessPayload);

    // Prepare request data
    $requestData = [
        'resident_id' => $input['resident_id'],
        'certificate_id' => $input['certificate_id'],
        'purpose' => trim($input['purpose']),
        'handled_by' => !empty($input['handled_by']) ? trim($input['handled_by']) : ($_SESSION['username'] ?? 'Admin'),
        'status' => $input['status'] ?? 'pending',
        'business_id' => $businessId
    ];

    $requestId = $requestModel->create($requestData);
    
    if ($requestId) {
        // Save type-specific details (indigency only)
        $certType = Request::mapNameToType($certificate['Name'] ?? $certificate['certificate_name'] ?? '');
        // Indigency detail storage removed

        echo json_encode([
            'success' => true,
            'message' => 'Certificate request created successfully',
            'request_id' => $requestId
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create certificate request']);
    }
    
} catch (Exception $e) {
    error_log("Certificate create API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>
