<?php
require_once dirname(__DIR__, 2) . '/db.php';
require_once dirname(__DIR__, 2) . '/models/Official.php';
require_once dirname(__DIR__, 2) . '/utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    $officialModel = new Official($pdo);
    $id = (int)($_POST['id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    if ($id <= 0) {
        Response::error('Valid official ID is required', 400);
        exit;
    }

    $official = $officialModel->getOfficialById($id);
    if (!$official) {
        Response::error('Official not found', 404);
        exit;
    }

    if (!empty($official['is_archived'])) {
        Response::success('Official already archived', ['official' => $official]);
        exit;
    }

    $archiveReason = $reason ?: 'Manually archived by admin';
    $success = $officialModel->archiveOfficial($id, $archiveReason);

    if ($success) {
        $updated = $officialModel->getOfficialById($id);
        Response::success('Official archived successfully', ['official' => $updated]);
        exit;
    }

    Response::error('Failed to archive official', 500);
} catch (Exception $e) {
    error_log('Archive official error: ' . $e->getMessage());
    Response::error('Internal server error', 500);
}
