<?php
header('Content-Type: application/json');
require_once '../../db.php';
require_once '../../models/Request.php';
require_once '../../models/Certificate.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid certificate ID'
    ]);
    exit;
}

try {
    $pdo = getDBConnection();
    $requestModel = new Request($pdo);
    
    $certificate = $requestModel->getByIdWithDetails($_GET['id']);
    
    if (!$certificate) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Certificate request not found'
        ]);
        exit;
    }
    
    // Calculate age
    if (!empty($certificate['Birthdate'])) {
        $birthDate = new DateTime($certificate['Birthdate']);
        $today = new DateTime();
        $certificate['age'] = $today->diff($birthDate)->y;
    }
    
    // Format full name
    $certificate['full_name'] = trim(
        ($certificate['Firstname'] ?? '') . ' ' . 
        (($certificate['Middlename'] ?? '') ? $certificate['Middlename'] . ' ' : '') . 
        ($certificate['Lastname'] ?? '')
    );
    
    // Map to old structure for backward compatibility
    $certificate['id'] = $certificate['Request_ID'];
    $certificate['resident_id'] = $certificate['Resident_ID'];
    $certificate['certificate_type'] = Request::mapNameToType($certificate['certificate_name']);
    $certificate['status'] = $certificate['Status'];
    $certificate['purpose'] = $certificate['Purpose'];
    $certificate['requested_by'] = $certificate['Handled_by'];
    $certificate['created_at'] = $certificate['dateCreated'];
    
    echo json_encode([
        'success' => true,
        'certificate' => $certificate
    ]);
    
} catch (Exception $e) {
    error_log("Certificate get API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}
?>
