<?php
require_once '../../db.php';
require_once '../../models/Disability.php';
require_once '../../utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['resident_id']) || !isset($data['disability_name'])) {
    Response::error('Resident ID and Disability Name are required.', 400);
    exit;
}

try {
    $disabilityModel = new Disability($pdo);
    $result = $disabilityModel->createDisabilityRecord($data);
    
    if ($result) {
        Response::success('Disability record created successfully.');
    } else {
        Response::error('Failed to create disability record.', 500);
    }
} catch (Exception $e) {
    Response::error('Failed to create disability record: ' . $e->getMessage(), 500);
}
?>
