<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once '../../db.php';

try {
    $businessId = (int)($_GET['id'] ?? 0);
    if ($businessId <= 0) {
        throw new Exception('Invalid business ID');
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT rb.*, ri.Firstname, ri.Middlename, ri.Lastname, ri.Suffix, ri.Mobile_Number, ri.Email, ri.Purok_Name
        FROM resident_businesses rb
        INNER JOIN resident_information ri ON ri.Resident_ID = rb.Resident_ID
        WHERE rb.Business_ID = ?
        LIMIT 1
    ");
    $stmt->execute([$businessId]);
    $business = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$business) {
        throw new Exception('Business record not found');
    }

    echo json_encode([
        'success' => true,
        'data' => $business
    ]);
} catch (Exception $e) {
    error_log('Business get error: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
