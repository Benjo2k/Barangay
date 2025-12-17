<?php
// Suppress error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

// Start output buffering to catch any unexpected output
ob_start();

require_once '../../db.php';
require_once '../../models/Disability.php';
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
    $disabilityModel = new Disability($pdo);
    $result = $disabilityModel->updateDisabilityRecord($data['record_id'], $data);
    
    if ($result) {
        Response::success('Disability record updated successfully.');
    } else {
        Response::error('Failed to update disability record.', 500);
    }
} catch (Exception $e) {
    Response::error('Failed to update disability record: ' . $e->getMessage(), 500);
}
?>
