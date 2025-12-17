<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once '../../db.php';
require_once '../../models/ResidentBusiness.php';

try {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        parse_str(file_get_contents('php://input'), $payload);
    }

    $businessId = (int)($payload['id'] ?? 0);
    if ($businessId <= 0) {
        throw new Exception('Invalid business ID');
    }

    $pdo = getDBConnection();
    $businessModel = new ResidentBusiness($pdo);
    $existing = $businessModel->findById($businessId);
    if (!$existing) {
        throw new Exception('Business record not found');
    }

    $businessModel->deleteBusiness($businessId);

    echo json_encode([
        'success' => true,
        'message' => 'Business deleted successfully'
    ]);
} catch (Exception $e) {
    error_log('Business delete error: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
