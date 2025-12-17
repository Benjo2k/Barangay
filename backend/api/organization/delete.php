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
    $ok = $org->delete($id);

    if ($ok) {
        Response::success('Organization deleted successfully');
    } else {
        Response::error('Failed to delete organization', 500);
    }
} catch (PDOException $e) {
    Response::error('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    Response::error('An unexpected error occurred: ' . $e->getMessage(), 500);
}
?>
