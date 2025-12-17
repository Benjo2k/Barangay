<?php
// Turn off error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Prevent any output before JSON
ob_start();

require_once '../../config/database.php';
require_once '../../models/Announcement.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $announcement = new Announcement($pdo);

    // Get announcement ID from URL parameter or JSON input
    $announcement_id = $_GET['id'] ?? null;
    
    if (!$announcement_id) {
        $input = json_decode(file_get_contents('php://input'), true);
        $announcement_id = $input['id'] ?? null;
    }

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

    // Check if announcement exists
    $existing = $announcement->getAnnouncement($announcement_id);
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['error' => 'Announcement not found']);
        exit;
    }

    // Delete announcement
    $success = $announcement->deleteAnnouncement($announcement_id);

    if ($success) {
        // Clean output buffer before JSON
        ob_clean();
        echo json_encode([
            'success' => true,
            'message' => 'Announcement deleted successfully'
        ]);
    } else {
        // Clean output buffer before JSON
        ob_clean();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete announcement']);
    }

} catch (Exception $e) {
    // Clean output buffer before JSON
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
