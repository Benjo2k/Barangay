<?php
require_once dirname(__DIR__, 2) . '/session_check.php';
require_once dirname(__DIR__, 2) . '/db.php';
require_once dirname(__DIR__, 2) . '/models/Blotter.php';
require_once dirname(__DIR__, 2) . '/utils/Response.php';

header('Content-Type: application/json');

try {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        Response::error('Missing or invalid id', 400);
        exit;
    }
    $model = new Blotter($pdo);
    $row = $model->findById($id);
    if (!$row) {
        Response::error('Not found', 404);
        exit;
    }
    // Gracefully handle if participants tables are not present yet
    try {
        $participants = $model->getParticipants($id);
    } catch (Throwable $t) {
        error_log('getParticipants failed: ' . $t->getMessage());
        $participants = [];
    }
    Response::success('OK', ['blotter' => $row, 'participants' => $participants]);
} catch (Exception $e) {
    error_log('Blotter get error: ' . $e->getMessage());
    Response::error('Internal server error', 500);
}
