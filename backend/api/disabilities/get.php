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

$recordId = $_GET['id'] ?? null;

if (!$recordId) {
    Response::error('Record ID is required.', 400);
    exit;
}

try {
    $disabilityModel = new Disability($pdo);
    $record = $disabilityModel->getDisabilityRecordById($recordId);
    
    if ($record) {
        Response::success('Disability record retrieved successfully.', $record);
    } else {
        Response::error('Disability record not found.', 404);
    }
} catch (Exception $e) {
    Response::error('Failed to retrieve disability record: ' . $e->getMessage(), 500);
}
?>
