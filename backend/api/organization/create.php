<?php
require_once __DIR__ . '/../../utils/error_handler.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Organization.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

try {
    $org = new Organization($pdo);
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data || empty($data['name'])) {
        Response::error('Required fields: name', 400);
    }

    $payload = [
        'name' => trim($data['name']),
        'status' => isset($data['status']) ? trim($data['status']) : 'Active',
        'contact_info' => $data['contact_info'] ?? null,
        'resident_id' => isset($data['resident_id']) && $data['resident_id'] !== '' ? (int)$data['resident_id'] : null
    ];

    $newId = $org->create($payload);
    if ($newId) {
        Response::success('Organization created successfully', ['organization_id' => $newId]);
    } else {
        Response::error('Failed to create organization', 500);
    }
} catch (PDOException $e) {
    Response::error('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    Response::error('An unexpected error occurred: ' . $e->getMessage(), 500);
}
?>
