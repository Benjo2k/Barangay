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
    $disabilities = $disabilityModel->getAllDisabilities();
    Response::success('Disabilities retrieved successfully.', $disabilities);
} catch (Exception $e) {
    Response::error('Failed to retrieve disabilities: ' . $e->getMessage(), 500);
}
?>
