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
    $types = $diseaseModel->getDiseaseTypes();
    Response::success('Disease types retrieved successfully.', $types);
} catch (Exception $e) {
    Response::error('Failed to retrieve disease types: ' . $e->getMessage(), 500);
}
?>
