<?php
require_once dirname(__DIR__, 2) . '/session_check.php';
require_once dirname(__DIR__, 2) . '/db.php';
require_once dirname(__DIR__, 2) . '/models/Blotter.php';
require_once dirname(__DIR__, 2) . '/utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        Response::error('Invalid JSON body', 400);
        exit;
    }

    $id = isset($payload['id']) ? (int)$payload['id'] : 0;
    if ($id <= 0) {
        Response::error('Missing or invalid id', 400);
        exit;
    }

    $model = new Blotter($pdo);
    $deleted = $model->deleteBlotter($id);

    if ($deleted) {
        Response::success('Blotter deleted', ['id' => $id]);
    } else {
        Response::error('Delete failed', 500);
    }
} catch (Exception $e) {
    error_log('Blotter delete error: ' . $e->getMessage());
    Response::error('Internal server error', 500);
}
