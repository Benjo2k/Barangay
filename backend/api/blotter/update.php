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

    $required = ['blotterCode','blotterTime','blotterDescription','blotterPurok','status','blotterFileDate'];
    foreach ($required as $r) {
        if (!isset($payload[$r]) || $payload[$r] === '') {
            Response::error("Missing field: $r", 400);
            exit;
        }
    }

    // Normalize blotterTime to 'Y-m-d H:i:s' if sent as 'Y-m-dTH:i' or 'Y-m-d H:i'
    $blotterTime = $payload['blotterTime'];
    if (strpos($blotterTime, 'T') !== false) {
        $blotterTime = str_replace('T', ' ', $blotterTime);
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $blotterTime)) {
        $blotterTime .= ':00';
    }
    // Basic validation
    if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $blotterTime)) {
        Response::error('Invalid blotterTime format', 400);
        exit;
    }
    $payload['blotterTime'] = $blotterTime;

    // Validate blotterFileDate (Y-m-d)
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $payload['blotterFileDate'])) {
        Response::error('Invalid blotterFileDate format', 400);
        exit;
    }

    $model = new Blotter($pdo);
    $requestModel = new Request($pdo);

    // Use transaction for consistency
    $pdo->beginTransaction();
    $ok = $model->updateBlotter($id, [
        'blotterCode' => $payload['blotterCode'],
        'blotterTime' => $payload['blotterTime'],
        'blotterDescription' => $payload['blotterDescription'],
        'blotterPurok' => $payload['blotterPurok'],
        'status' => $payload['status'],
        'blotterFileDate' => $payload['blotterFileDate'],
    ]);

    if (!$ok) {
        $pdo->rollBack();
        Response::error('Update failed', 500);
        exit;
    }

    // Replace participants: clear, then add
    $model->clearParticipants($id);
    if (!empty($payload['participants'])) {
        $model->addParticipants($id, $payload['blotterCode'], $payload['participants']);
    }

    $pdo->commit();

    $suspects = $model->getSuspectResidentIds($id);
    if (!empty($suspects) && Blotter::statusBlocksCertificates($payload['status'] ?? null)) {
        $requestModel->autoDeclineResidents($suspects);
    }

    Response::success('Blotter updated', ['id' => $id]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    $code = (int)$e->getCode();
    $msg = $e->getMessage();
    error_log('Blotter update DB error: ' . $msg);
    // Return the DB error message to help local debugging
    Response::error('Database error: ' . $msg, 500);
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('Blotter update error: ' . $e->getMessage());
    Response::error('Internal server error', 500);
}
