<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once '../../db.php';
require_once '../../models/ResidentBusiness.php';
require_once '../../models/Resident.php';

try {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        throw new Exception('Invalid JSON payload');
    }

    $businessId = (int)($payload['id'] ?? 0);
    $residentId = (int)($payload['resident_id'] ?? 0);
    $businessName = trim($payload['business_name'] ?? '');

    if ($businessId <= 0 || $residentId <= 0 || $businessName === '') {
        throw new Exception('Business ID, resident, and business name are required');
    }

    $pdo = getDBConnection();
    $businessModel = new ResidentBusiness($pdo);
    $residentModel = new Resident($pdo);

    $existing = $businessModel->findById($businessId);
    if (!$existing) {
        throw new Exception('Business record not found');
    }

    $resident = $residentModel->findById($residentId);
    if (!$resident) {
        throw new Exception('Resident not found');
    }

    if ((int)$existing['Resident_ID'] !== $residentId) {
        // Reassign business to another resident if necessary
        $businessModel->updateBusiness($businessId, $payload);
        $pdo->prepare("UPDATE resident_businesses SET Resident_ID = ? WHERE Business_ID = ?")->execute([$residentId, $businessId]);
    } else {
        $businessModel->updateBusiness($businessId, $payload);
    }

    $stmt = $pdo->prepare("
        SELECT rb.*, ri.Firstname, ri.Middlename, ri.Lastname, ri.Suffix, ri.Mobile_Number, ri.Email, ri.Purok_Name
        FROM resident_businesses rb
        INNER JOIN resident_information ri ON ri.Resident_ID = rb.Resident_ID
        WHERE rb.Business_ID = ?
        LIMIT 1
    ");
    $stmt->execute([$businessId]);
    $business = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'message' => 'Business updated successfully',
        'data' => $business
    ]);
} catch (Exception $e) {
    error_log('Business update error: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
