<?php
require_once __DIR__ . '/../../utils/error_handler.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Organization.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

try {
    $org = new Organization($pdo);

    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $data = $org->findById($id);
        if ($data) {
            Response::success('Organization found', $data);
        } else {
            Response::error('Organization not found', 404);
        }
    } else {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        $data = $org->getAllWithDetails($limit, $offset);
        Response::success('Organizations retrieved', $data);
    }
} catch (PDOException $e) {
    Response::error('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    Response::error('An unexpected error occurred: ' . $e->getMessage(), 500);
}
?>
