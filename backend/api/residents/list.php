<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../db.php';
require_once '../../models/Resident.php';
require_once '../../utils/Response.php';
require_once '../../utils/auto_cleanup.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    // Auto-cleanup invalid image references
    cleanupInvalidImages($pdo);
    
    $residentModel = new Resident($pdo);
    $searchTerm = $_GET['search'] ?? '';
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 20);
    $offset = ($page - 1) * $limit;
    
    // Get filter parameters
    $filters = [
        'gender' => $_GET['gender'] ?? '',
        'purok' => $_GET['purok'] ?? '',
        'voter_status' => $_GET['voter_status'] ?? '',
        'civil_status' => $_GET['civil_status'] ?? '',
        'status' => $_GET['status'] ?? ''
    ];
    
    // Debug logging
    error_log("Filters received: " . json_encode($filters));
    
    if (!empty($searchTerm) || !empty(array_filter($filters))) {
        $residents = $residentModel->searchResidentsWithFilters($searchTerm, $filters, $limit, $offset);
        $totalCount = $residentModel->getFilteredCount($searchTerm, $filters);
    } else {
        $residents = $residentModel->getAllResidents($limit, $offset);
        $totalCount = $residentModel->getTotalCount();
    }
    
    $totalPages = ceil($totalCount / $limit);
    
    Response::success('Residents retrieved successfully', [
        'residents' => $residents,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_count' => $totalCount,
            'limit' => $limit
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching residents: " . $e->getMessage());
    Response::error('Internal server error', 500);
}
?>