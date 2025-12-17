<?php
// Suppress error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

// Start output buffering to catch any unexpected output
ob_start();

require_once '../../db.php';
require_once '../../models/Disease.php';
require_once '../../utils/Response.php';

// Clean any output that might have been generated
ob_clean();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['record_id'])) {
    Response::error('Record ID is required.', 400);
    exit;
}

try {
    $diseaseModel = new Disease($pdo);
    $result = $diseaseModel->updateDiseaseRecord($data['record_id'], $data);
    
    if ($result) {
        Response::success('Disease record updated successfully.');
    } else {
        Response::error('Failed to update disease record.', 500);
    }
} catch (Exception $e) {
    Response::error('Failed to update disease: ' . $e->getMessage(), 500);
}
?>
