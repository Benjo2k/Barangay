<?php
require_once '../../db.php';
require_once '../../models/Disability.php';
require_once '../../utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    Response::error('Method not allowed', 405);
    exit;
}

$id = $_GET['id'] ?? null;

if (!$id) {
    Response::error('Disability ID is required.', 400);
    exit;
}

try {
    $disabilityModel = new Disability($pdo);
    $disabilityModel->delete($id);
    Response::success('Disability deleted successfully.');
} catch (Exception $e) {
    Response::error('Failed to delete disability: ' . $e->getMessage(), 500);
}
?>
