<?php
header('Content-Type: application/json');
require_once '../../db.php';
require_once '../../models/Request.php';
require_once '../../models/Certificate.php';

try {
    $pdo = getDBConnection();
    $requestModel = new Request($pdo);
    
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = min(100, max(1, intval($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    
    $filters = [];
    if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
    if (!empty($_GET['certificate_type'])) $filters['certificate_type'] = $_GET['certificate_type'];
    if (!empty($_GET['certificate_id'])) $filters['certificate_id'] = $_GET['certificate_id'];
    if (!empty($_GET['search'])) $filters['search'] = $_GET['search'];
    
    $requests = $requestModel->getAllWithDetails($limit, $offset, $filters);
    $totalCount = $requestModel->getCount($filters);
    
    // Process each request
    foreach ($requests as &$request) {
        // Calculate age from birthdate
        if ($request['Birthdate']) {
            $birthDate = new DateTime($request['Birthdate']);
            $request['age'] = (new DateTime())->diff($birthDate)->y;
        }
        
        // Format full name
        $request['full_name'] = trim(
            $request['Firstname'] . ' ' . 
            ($request['Middlename'] ? $request['Middlename'] . ' ' : '') . 
            $request['Lastname']
        );
        
        // Map to old structure for backward compatibility
        $request['id'] = $request['Request_ID'];
        $request['resident_id'] = $request['Resident_ID'];
        $request['certificate_type'] = Request::mapNameToType($request['certificate_name']);
        $request['status'] = $request['Status'];
        $request['purpose'] = $request['Purpose'];
        $request['requested_by'] = $request['Handled_by'];
        $request['created_at'] = $request['dateCreated'];
    }
    
    echo json_encode([
        'success' => true,
        'certificates' => $requests,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => ceil($totalCount / $limit),
            'total_count' => $totalCount,
            'limit' => $limit
        ]
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    error_log("Certificate list API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Internal server error: ' . $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ], JSON_PRETTY_PRINT);
}
?>
