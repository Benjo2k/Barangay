<?php
// Turn off error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Prevent any output before JSON
ob_start();

require_once '../../config/database.php';
require_once '../../models/Announcement.php';
require_once '../../functions/image_upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    error_log("Public announcements API called");
    
    // Check if database config exists
    if (!file_exists('../../config/database.php')) {
        throw new Exception("Database configuration file not found");
    }
    
    $database = new Database();
    $pdo = $database->getConnection();
    error_log("Database connection established");
    
    // Check if announcements table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'announcements'");
    if ($stmt->rowCount() === 0) {
        throw new Exception("Announcements table does not exist");
    }
    
    $announcement = new Announcement($pdo);

    // Get query parameters
    $limit = $_GET['limit'] ?? 10;
    $type = $_GET['type'] ?? 'all'; // all, recent, latest

    // Validate limit
    if (!is_numeric($limit) || $limit < 1 || $limit > 50) {
        $limit = 10;
    }

    $announcements = [];

    switch ($type) {
        case 'recent':
            $announcements = $announcement->getRecentAnnouncements($limit);
            break;
        case 'latest':
            $announcements = $announcement->getPublicAnnouncements(1);
            break;
        default:
            $announcements = $announcement->getPublicAnnouncements($limit);
            break;
    }
    
    error_log("Retrieved " . count($announcements) . " announcements from database");

    // Initialize image handler for URL generation
    $imageHandler = new ImageUploadHandler();
    
    // Format announcements for public display
    $formatted_announcements = array_map(function($ann) use ($imageHandler) {
        $imageData = null;
        if (!empty($ann['image'])) {
            $imageData = [
                'filename' => $ann['image'],
                'url' => $imageHandler->getImageUrl($ann['image']),
                'thumbnail_url' => $imageHandler->getImageUrl($ann['image'], true),
                'exists' => $imageHandler->imageExists($ann['image'])
            ];
        }
        
        return [
            'id' => $ann['Announcement_ID'],
            'title' => $ann['Title'],
            'content' => $ann['Content'],
            'image' => $imageData,
            'type' => $ann['Type'] ?? 'announcement',
            'date_posted' => date('F j, Y g:i A', strtotime($ann['datePosted'])),
            'date_posted_raw' => $ann['datePosted'],
            'posted_by' => $ann['officialFullName'] ?? 'Unknown Official',
            'position' => $ann['officialPosition'] ?? 'Barangay Official',
            'excerpt' => strlen($ann['Content']) > 150 ? substr($ann['Content'], 0, 150) . '...' : $ann['Content']
        ];
    }, $announcements);

    // Clean output buffer before JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'data' => $formatted_announcements,
        'count' => count($formatted_announcements)
    ]);

} catch (Exception $e) {
    // Clean output buffer before JSON
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
