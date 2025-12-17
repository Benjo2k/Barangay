<?php
/**
 * API Endpoint for Announcement Image Upload
 * Handles image uploads for announcements with validation and processing
 */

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
require_once '../../functions/image_upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    // Check if file was uploaded
    if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'No image file uploaded']);
        exit;
    }

    // Initialize image upload handler
    $imageHandler = new ImageUploadHandler();
    
    // Get optional prefix from request
    $prefix = $_POST['prefix'] ?? 'announcement';
    
    // Upload and process image
    $result = $imageHandler->uploadAnnouncementImage($_FILES['image'], $prefix);
    
    if ($result['success']) {
        // Clean output buffer before JSON
        ob_clean();
        // Return success response with image details
        $thumbnailUrl = $result['thumbnail']
            ? $imageHandler->getImageUrl($result['thumbnail'], true)
            : null;

        echo json_encode([
            'success' => true,
            'message' => 'Image uploaded successfully',
            'data' => [
                'filename' => $result['filename'],
                'url' => $imageHandler->getImageUrl($result['filename']),
                'thumbnail_url' => $thumbnailUrl,
                'thumbnail_created' => $result['thumbnail_created'],
                'size' => $result['size'],
                'dimensions' => $result['dimensions'],
                'warning' => $result['processing_warning'] ?? null
            ]
        ]);
    } else {
        // Clean output buffer before JSON
        ob_clean();
        // Return error response
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $result['error']
        ]);
    }

} catch (Exception $e) {
    // Clean output buffer before JSON
    ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
