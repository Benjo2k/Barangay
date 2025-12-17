<?php
// Turn off error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, PATCH');
header('Access-Control-Allow-Headers: Content-Type');

// Prevent any output before JSON
ob_start();

require_once '../../config/database.php';
require_once '../../models/Announcement.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['PUT', 'PATCH'])) {
    ob_clean();
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $announcement = new Announcement($pdo);

    // Get JSON input
    $raw_input = file_get_contents('php://input');
    error_log("Update API - Raw input: " . $raw_input);
    
    $input = json_decode($raw_input, true);
    error_log("Update API - Parsed input: " . print_r($input, true));
    
    // Get announcement ID
    $announcement_id = $input['id'] ?? $_GET['id'] ?? null;
    error_log("Update API - Announcement ID: " . $announcement_id);

    if (!$announcement_id) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'Announcement ID is required']);
        exit;
    }

    // Validate ID is numeric
    if (!is_numeric($announcement_id)) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'Invalid announcement ID']);
        exit;
    }

    // Check if announcement exists
    $existing = $announcement->getAnnouncement($announcement_id);
    if (!$existing) {
        ob_clean();
        http_response_code(404);
        echo json_encode(['error' => 'Announcement not found']);
        exit;
    }

    // Validate required fields
    $required_fields = ['title', 'content'];
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            ob_clean();
            http_response_code(400);
            echo json_encode(['error' => "Field '{$field}' is required"]);
            exit;
        }
    }

    // Validate official_id if provided
    if (!empty($input['official_id']) && !is_numeric($input['official_id'])) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'Invalid official ID']);
        exit;
    }

    // Validate datePosted format if provided
    if (!empty($input['datePosted']) && !DateTime::createFromFormat('Y-m-d H:i:s', $input['datePosted'])) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'Invalid date format. Use YYYY-MM-DD HH:MM:SS']);
        exit;
    }

    // Update announcement
    $success = $announcement->updateAnnouncement($announcement_id, $input);

    if ($success) {
        // Clean output buffer before JSON
        ob_clean();
        echo json_encode([
            'success' => true,
            'message' => 'Announcement updated successfully'
        ]);
    } else {
        // Clean output buffer before JSON
        ob_clean();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update announcement']);
    }

} catch (Exception $e) {
    // Clean output buffer before JSON
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
