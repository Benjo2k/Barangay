<?php
// Suppress error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

require_once '../../db.php';
require_once '../../models/Disease.php';
require_once '../../utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    $diseaseModel = new Disease($pdo);
    
    // Get optional resident filter
    $residentId = $_GET['resident_id'] ?? null;
    
    if ($residentId) {
        // Get diseases for specific resident
        $diseases = $diseaseModel->getDiseasesByResident($residentId);
    } else {
        // Get all diseases with resident information
        $diseases = $diseaseModel->getAllDiseasesWithResidents();
    }
    
    Response::success('Diseases retrieved successfully.', $diseases);
} catch (Exception $e) {
    Response::error('Failed to retrieve diseases: ' . $e->getMessage(), 500);
}
?>
