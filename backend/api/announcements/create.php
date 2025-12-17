<?php
// Turn off error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Prevent any output before JSON
ob_start();

require_once '../../config/database.php';
require_once '../../models/Announcement.php';
require_once '../../functions/image_upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $announcement = new Announcement($pdo);

    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $required_fields = ['title', 'content'];
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Field '{$field}' is required"]);
            exit;
        }
    }
    
    // Validate type field
    if (!empty($input['type']) && !in_array($input['type'], ['announcement', 'event', 'program'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid type. Must be announcement, event, or program']);
        exit;
    }

    // Validate official_id if provided
    if (!empty($input['official_id']) && !is_numeric($input['official_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid official ID']);
        exit;
    }

    // Validate datePosted format if provided
    if (!empty($input['datePosted']) && !DateTime::createFromFormat('Y-m-d H:i:s', $input['datePosted'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid date format. Use YYYY-MM-DD HH:MM:SS']);
        exit;
    }

    // Create announcement
    $announcement_id = $announcement->createAnnouncement($input);

    if ($announcement_id) {
        // Clean output buffer before JSON
        ob_clean();
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Announcement created successfully',
            'announcement_id' => $announcement_id
        ]);
    } else {
        // Clean output buffer before JSON
        ob_clean();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create announcement']);
    }

} catch (Exception $e) {
    // Clean output buffer before JSON
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
