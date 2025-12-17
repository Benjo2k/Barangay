<?php
require_once '../../db.php';
require_once '../../models/Disease.php';
require_once '../../utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    Response::error('Method not allowed', 405);
    exit;
}

$id = $_GET['id'] ?? null;

if (!$id) {
    Response::error('Disease ID is required.', 400);
    exit;
}

try {
    $diseaseModel = new Disease($pdo);
    $diseaseModel->delete($id);
    Response::success('Disease deleted successfully.');
} catch (Exception $e) {
    Response::error('Failed to delete disease: ' . $e->getMessage(), 500);
}
?>
