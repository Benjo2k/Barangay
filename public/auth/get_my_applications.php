<?php
session_start();
header('Content-Type: application/json');

// Enable error logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../error.log');

if (!isset($_SESSION['resident_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to view your applications']);
    exit;
}

require_once '../../backend/db.php';
require_once '../../backend/models/CertificateRequest.php';

try {
    $pdo = getDBConnection();
    $certificateModel = new CertificateRequest($pdo);
    
    $residentId = (int)$_SESSION['resident_id'];
    
    // Get pagination parameters
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? max(1, min(50, (int)$_GET['limit'])) : 10;
    $offset = ($page - 1) * $limit;
    
    // Get filter parameters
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
    
    $applications = $certificateModel->getResidentRequests($residentId, $limit, $offset, $filters);
    $totalRecords = $certificateModel->getResidentRequestsCount($residentId, $filters);
    $stats = $certificateModel->getResidentStatistics($residentId);
    
    // Process applications for presentation
    foreach ($applications as &$app) {
        // Format dates
        if (!empty($app['Date_Request'])) {
            $app['formatted_date'] = date('M j, Y g:i A', strtotime($app['Date_Request']));
        }
        if (!empty($app['completed_at'])) {
            $app['formatted_completed'] = date('M j, Y g:i A', strtotime($app['completed_at']));
        }
        if (!empty($app['updated_at'])) {
            $app['formatted_updated'] = date('M j, Y g:i A', strtotime($app['updated_at']));
        }
        
        $typeMap = [
            'Barangay Clearance' => 'clearance',
            'Business Permit' => 'permit',
            'Certificate of Indigency' => 'indigency',
            'Certificate of Residency' => 'residency'
        ];
        $app['certificate_type'] = $typeMap[$app['certificate_name']] ?? 'clearance';

        // Build parsed_data used by the My Applications modal
        $parsed = [];

        // For clearance and indigency, use resident name as applicant name
        if (in_array($app['certificate_type'], ['clearance', 'indigency'], true)) {
            $parsed['first_name'] = $app['Firstname'] ?? '';
            $parsed['middle_name'] = $app['Middlename'] ?? '';
            $parsed['last_name'] = $app['Lastname'] ?? '';
        }

        // For business permits, include business-related parsed data
        if ($app['certificate_type'] === 'permit') {
            $parsed['business_name'] = $app['Business_Name'] ?? '';
            $parsed['business_type'] = $app['Business_Type'] ?? '';
            $parsed['business_address'] = $app['Business_Address'] ?? '';
            $parsed['owner_name'] = trim(($app['Firstname'] ?? '') . ' ' . ($app['Lastname'] ?? ''));
            $parsed['business_description'] = $app['Business_Description'] ?? '';
        }

        if (!empty($parsed)) {
            $app['parsed_data'] = $parsed;
        }
    }
    
    echo json_encode([
        'success' => true,
        'applications' => $applications,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => ceil($totalRecords / $limit),
            'total_records' => $totalRecords,
            'per_page' => $limit
        ],
        'statistics' => $stats ?: [
            'total_applications' => 0,
            'pending_applications' => 0,
            'approved_applications' => 0,
            'declined_applications' => 0,
            'completed_applications' => 0
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Get applications error: " . $e->getMessage());
    error_log("SQL Query: " . ($sql ?? 'No SQL'));
    error_log("Parameters: " . print_r($params ?? [], true));
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage(),
        'debug' => [
            'sql' => $sql ?? 'No SQL',
            'params' => $params ?? [],
            'resident_id' => $_SESSION['resident_id'] ?? 'Not set'
        ],
        'applications' => [],
        'statistics' => [
            'total_applications' => 0,
            'pending_applications' => 0,
            'approved_applications' => 0,
            'declined_applications' => 0,
            'completed_applications' => 0
        ]
    ]);
}
?>
