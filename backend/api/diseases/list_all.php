<?php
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
    $diseases = $diseaseModel->getAllDiseases();
    Response::success('Diseases retrieved successfully.', $diseases);
} catch (Exception $e) {
    Response::error('Failed to retrieve diseases: ' . $e->getMessage(), 500);
}
?>
