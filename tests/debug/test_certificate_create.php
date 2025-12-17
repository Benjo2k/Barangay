<?php
/**
 * CLI helper to test certificate create endpoint logic without the browser.
 *
 * Usage (from project root):
 *   php tests/debug/test_certificate_create.php
 */

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../backend/db.php';
require_once __DIR__ . '/../../backend/models/Request.php';
require_once __DIR__ . '/../../backend/models/Certificate.php';
require_once __DIR__ . '/../../backend/models/Resident.php';

function debugLog(string $message): void {
    echo '[' . date('Y-m-d H:i:s') . "] $message" . PHP_EOL;
}

try {
    $pdo = getDBConnection();
    $requestModel = new Request($pdo);
    $residentModel = new Resident($pdo);
    $certificateModel = new Certificate($pdo);

    $resident = $residentModel->getAllResidents(1, 0)[0] ?? null;
    $certificate = $certificateModel->getAll()[0] ?? null;

    if (!$resident || !$certificate) {
        throw new RuntimeException('Missing resident or certificate seed data.');
    }

    $payload = [
        'resident_id' => (int) $resident['Resident_ID'],
        'certificate_id' => (int) $certificate['Certificate_ID'],
        'purpose' => 'CLI test request at ' . date('c'),
        'handled_by' => 'CLI Debugger',
        'status' => 'pending'
    ];

    debugLog('Attempting to create request with payload: ' . json_encode($payload));
    $newId = $requestModel->create($payload);

    if ($newId) {
        debugLog("Success! Request ID: {$newId}");
    } else {
        debugLog('Failed to create request. Check backend/api/certificates/create.php for validation rules.');
    }
} catch (Throwable $e) {
    debugLog('Error while running test: ' . $e->getMessage());
    debugLog($e->getTraceAsString());
    exit(1);
}

debugLog('Done.');
