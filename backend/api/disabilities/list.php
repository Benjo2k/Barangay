<?php
// Suppress error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

require_once '../../db.php';
require_once '../../models/Disability.php';
require_once '../../utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    $disabilityModel = new Disability($pdo);
    
    // Get optional resident filter
    $residentId = $_GET['resident_id'] ?? null;
    
    if ($residentId) {
        // Get disabilities for specific resident
        $disabilities = $disabilityModel->getDisabilitiesByResident($residentId);
    } else {
        // Get all disabilities with resident information
        $disabilities = $disabilityModel->getAllDisabilitiesWithResidents();
    }
    
    Response::success('Disabilities retrieved successfully.', $disabilities);
} catch (Exception $e) {
    Response::error('Failed to retrieve disabilities: ' . $e->getMessage(), 500);
}
?>
