<?php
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
    $types = $disabilityModel->getDisabilityTypes();
    Response::success('Disability types retrieved successfully.', $types);
} catch (Exception $e) {
    Response::error('Failed to retrieve disability types: ' . $e->getMessage(), 500);
}
?>
