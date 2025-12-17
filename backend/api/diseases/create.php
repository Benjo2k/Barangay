<?php
require_once '../../db.php';
require_once '../../models/Disease.php';
require_once '../../utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['resident_id']) || empty($data['disease_name'])) {
    Response::error('Resident ID and Disease Name are required.', 400);
    exit;
}

try {
    $diseaseModel = new Disease($pdo);
    $result = $diseaseModel->createDiseaseRecord($data);
    
    if ($result) {
        Response::success('Disease record created successfully.');
    } else {
        Response::error('Failed to create disease record.', 500);
    }
} catch (Exception $e) {
    Response::error('Failed to create disease: ' . $e->getMessage(), 500);
}
?>
