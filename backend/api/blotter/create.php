<?php
require_once dirname(__DIR__, 2) . '/session_check.php';
require_once dirname(__DIR__, 2) . '/db.php';
require_once dirname(__DIR__, 2) . '/models/Blotter.php';
require_once dirname(__DIR__, 2) . '/models/Request.php';
require_once dirname(__DIR__, 2) . '/utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    // Accept JSON body
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        Response::error('Invalid JSON body', 400);
        exit;
    }

    // Minimal validation
    $required = ['blotterCode','blotterTime','blotterDescription','blotterPurok','status','blotterFileDate'];
    foreach ($required as $r) {
        if (empty($payload[$r])) {
            Response::error("Missing field: $r", 400);
            exit;
        }
    }

    $model = new Blotter($pdo);
    $requestModel = new Request($pdo);

    // Create main blotter
    $id = $model->createBlotter([
        'blotterCode' => $payload['blotterCode'],
        'blotterTime' => $payload['blotterTime'],
        'blotterDescription' => $payload['blotterDescription'],
        'blotterPurok' => $payload['blotterPurok'],
        'status' => $payload['status'],
        'blotterFileDate' => $payload['blotterFileDate'],
    ]);

    // Add participants if any
    if (!empty($payload['participants'])) {
        $model->addParticipants($id, $payload['blotterCode'], $payload['participants']);
    }

    $suspects = $model->getSuspectResidentIds($id);
    if (!empty($suspects) && Blotter::statusBlocksCertificates($payload['status'] ?? null)) {
        $requestModel->autoDeclineResidents($suspects);
    }

    Response::success('Blotter created', ['id' => $id], 201);
} catch (PDOException $e) {
    if ((int)$e->getCode() === 23000) {
        Response::error('Duplicate blotterCode', 409);
    } else {
        error_log('Blotter create DB error: ' . $e->getMessage());
        Response::error('Database error', 500);
    }
} catch (Exception $e) {
    error_log('Blotter create error: ' . $e->getMessage());
    Response::error('Internal server error', 500);
}
