<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';
require_once '../../models/Announcement.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $announcement = new Announcement($pdo);

    // Get announcement ID from URL parameter
    $announcement_id = $_GET['id'] ?? null;

    if (!$announcement_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Announcement ID is required']);
        exit;
    }

    // Validate ID is numeric
    if (!is_numeric($announcement_id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid announcement ID']);
        exit;
    }

    // Get announcement
    $announcement_data = $announcement->getAnnouncement($announcement_id);

    if ($announcement_data) {
        echo json_encode([
            'success' => true,
            'data' => $announcement_data
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Announcement not found']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
