<?php
require_once dirname(__DIR__, 2) . '/session_check.php';
require_once dirname(__DIR__, 2) . '/db.php';
require_once dirname(__DIR__, 2) . '/models/Blotter.php';
require_once dirname(__DIR__, 2) . '/utils/Response.php';

header('Content-Type: application/json');

try {
    $model = new Blotter($pdo);

    $filters = [
        'q' => $_GET['q'] ?? '',
        'status' => $_GET['status'] ?? '',
        'purok' => $_GET['purok'] ?? '',
        'from' => $_GET['from'] ?? '',
        'to' => $_GET['to'] ?? '',
    ];

    $rows = $model->listBlotters($filters);
    Response::success('OK', ['rows' => $rows]);
} catch (Exception $e) {
    error_log('Blotter list error: ' . $e->getMessage());
    Response::error('Internal server error', 500);
}
