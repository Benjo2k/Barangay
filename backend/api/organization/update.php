<?php
require_once __DIR__ . '/../../utils/error_handler.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Organization.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

try {
    $org = new Organization($pdo);
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data || empty($data['organization_id'])) {
        Response::error('Required field: organization_id', 400);
    }

    $id = (int)$data['organization_id'];

    $payload = [
        'name' => $data['name'] ?? '',
        'status' => $data['status'] ?? 'Active',
        'contact_info' => $data['contact_info'] ?? null,
        'resident_id' => isset($data['resident_id']) && $data['resident_id'] !== '' ? (int)$data['resident_id'] : null
    ];

    if (!$payload['name']) {
        Response::error('Required fields: name', 400);
    }

    $ok = $org->update($id, $payload);
    if ($ok) {
        Response::success('Organization updated successfully');
    } else {
        Response::error('Failed to update organization', 500);
    }
} catch (PDOException $e) {
    Response::error('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    Response::error('An unexpected error occurred: ' . $e->getMessage(), 500);
}
?>
