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

    // Get announcement statistics
    $stats = $announcement->getAnnouncementStats();

    // Get recent active announcements
    $recent_announcements = $announcement->getActiveAnnouncements(5);

    echo json_encode([
        'success' => true,
        'data' => [
            'stats' => $stats,
            'recent_announcements' => $recent_announcements
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
