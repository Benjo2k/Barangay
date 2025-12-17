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
require_once '../../models/Certificate.php';
require_once '../../models/Resident.php';
require_once '../../models/ResidentBusiness.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['id']) || !is_numeric($input['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Valid certificate request ID is required']);
        exit;
    }
    
    $pdo = getDBConnection();
    $requestModel = new Request($pdo);
    $businessModel = new ResidentBusiness($pdo);
    
    // Check if request exists
    $existingRequest = $requestModel->getByIdWithDetails($input['id']);
    if (!$existingRequest) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Certificate request not found']);
        exit;
    }
    
    // Build update query dynamically based on provided fields
    $updateFields = [];
    $params = [];
    $targetResidentId = $existingRequest['Resident_ID'];
    
    if (isset($input['resident_id'])) {
        $residentModel = new Resident($pdo);
        $resident = $residentModel->getById($input['resident_id']);
        if (!$resident) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Resident not found']);
            exit;
        }
        $updateFields[] = "Resident_ID = ?";
        $params[] = $input['resident_id'];
        $targetResidentId = $input['resident_id'];
    }
    
    if (isset($input['certificate_id'])) {
        $certificateModel = new Certificate($pdo);
        $certificate = $certificateModel->getById($input['certificate_id']);
        if (!$certificate) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Certificate type not found']);
            exit;
        }
        $updateFields[] = "Certificate_ID = ?";
        $params[] = $input['certificate_id'];
    }
    
    if (isset($input['purpose'])) {
        $updateFields[] = "Purpose = ?";
        $params[] = trim($input['purpose']);
    }

    $businessFieldsProvided = array_key_exists('business_name', $input) ||
        array_key_exists('business_type', $input) ||
        array_key_exists('business_address', $input) ||
        array_key_exists('business_description', $input);

    if ($businessFieldsProvided) {
        $businessPayload = [
            'business_name' => $input['business_name'] ?? $existingRequest['Business_Name'] ?? null,
            'business_type' => $input['business_type'] ?? $existingRequest['Business_Type'] ?? null,
            'business_address' => $input['business_address'] ?? $existingRequest['Business_Address'] ?? null,
            'business_description' => $input['business_description'] ?? $existingRequest['Business_Description'] ?? null,
        ];

        if (trim($businessPayload['business_name'] ?? '') === '') {
            $businessModel->deleteByResident($targetResidentId);
            $updateFields[] = "Business_ID = NULL";
        } else {
            $businessId = $businessModel->upsertBusinessForResident($targetResidentId, $businessPayload);
            $updateFields[] = "Business_ID = ?";
            $params[] = $businessId;
        }
    }

    if (isset($input['handled_by'])) {
        $updateFields[] = "Handled_by = ?";
        $params[] = $input['handled_by'];
    }
    
    // Always update the updated_at timestamp
    $updateFields[] = "updated_at = CURRENT_TIMESTAMP";
    
    if (empty($updateFields)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No fields to update']);
        exit;
    }
    
    // Add ID parameter for WHERE clause
    $params[] = $input['id'];
    
    $sql = "UPDATE Request SET " . implode(', ', $updateFields) . " WHERE Request_ID = ?";
    $stmt = $pdo->prepare($sql);
    $success = $stmt->execute($params);
    
    if ($success) {
        // Save type-specific details
        $certType = Request::mapNameToType($existingRequest['certificate_name'] ?? '');
        // Indigency detail storage removed

        // Get updated request
        $updatedRequest = $requestModel->getByIdWithDetails($input['id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Certificate request updated successfully',
            'request' => $updatedRequest
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update certificate request']);
    }
    
} catch (Exception $e) {
    error_log("Certificate update API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>
