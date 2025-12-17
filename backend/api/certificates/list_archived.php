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

try {
    $pdo = getDBConnection();
    $certificateModel = new CertificateRequest($pdo);
    
    // Get parameters
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? min(100, max(1, intval($_GET['limit']))) : 20;
    $offset = ($page - 1) * $limit;
    
    // Build filters
    $filters = [];
    if (!empty($_GET['status'])) {
        $filters['status'] = $_GET['status'];
    }
    if (!empty($_GET['certificate_type'])) {
        $filters['certificate_type'] = $_GET['certificate_type'];
    }
    if (!empty($_GET['search'])) {
        $filters['search'] = $_GET['search'];
    }
    
    // Get archived requests
    $requests = $certificateModel->getArchivedRequests($limit, $offset, $filters);
    $totalCount = $certificateModel->getArchivedCount($filters);
    
    // Format the data to match list.php format
    $formattedRequests = array_map(function($request) {
        // Calculate age from birthdate
        if (!empty($request['Birthdate'])) {
            $birthDate = new DateTime($request['Birthdate']);
            $request['age'] = (new DateTime())->diff($birthDate)->y;
        }
        
        // Format full name
        $fullName = trim(
            ($request['Firstname'] ?? '') . ' ' . 
            (($request['Middlename'] ?? '') ? $request['Middlename'] . ' ' : '') . 
            ($request['Lastname'] ?? '')
        );
        
        return [
            'id' => $request['Request_ID'],
            'resident_id' => $request['Resident_ID'],
            'full_name' => $fullName,
            'resident_name' => $fullName, // Keep both for compatibility
            'certificate_type' => $request['certificate_name'] ? CertificateRequest::mapNameToType($request['certificate_name']) : 'unknown',
            'certificate_name' => $request['certificate_name'],
            'purpose' => $request['Purpose'],
            'status' => $request['Status'],
            'created_at' => $request['dateCreated'],
            'date_requested' => $request['Date_Request'],
            'handled_by' => $request['Handled_by'],
            'completed_at' => $request['completed_at'],
            'updated_at' => $request['updated_at'],
            'Firstname' => $request['Firstname'],
            'Lastname' => $request['Lastname'],
            'Middlename' => $request['Middlename']
        ];
    }, $requests);
    
    echo json_encode([
        'success' => true,
        'data' => $formattedRequests,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total' => $totalCount,
            'total_pages' => ceil($totalCount / $limit)
        ]
    ]);
    
} catch (Exception $e) {
    error_log("List archived certificates error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred while fetching archived certificate requests']);
}
?>
