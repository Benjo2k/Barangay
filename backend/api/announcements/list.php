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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $announcement = new Announcement($pdo);

    // Get query parameters
    $filters = [
        'q' => $_GET['q'] ?? '',
        'official_id' => $_GET['official_id'] ?? '',
        'from' => $_GET['from'] ?? '',
        'to' => $_GET['to'] ?? '',
        'limit' => $_GET['limit'] ?? 50,
        'offset' => $_GET['offset'] ?? 0
    ];

    // Get announcements
    $announcements = $announcement->listAnnouncements($filters);

    // Get total count for pagination
    $total_sql = "SELECT COUNT(*) as total FROM announcements";
    $conditions = [];
    $params = [];

    if (!empty($filters['q'])) {
        $conditions[] = '(Title LIKE :q OR Content LIKE :q)';
        $params[':q'] = '%' . $filters['q'] . '%';
    }
    
    if (!empty($filters['official_id'])) {
        $conditions[] = 'Official_ID = :official_id';
        $params[':official_id'] = $filters['official_id'];
    }

    if (!empty($conditions)) {
        $total_sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $total_stmt = $pdo->prepare($total_sql);
    $total_stmt->execute($params);
    $total_count = $total_stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Clean output buffer before JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'data' => $announcements,
        'pagination' => [
            'total' => (int)$total_count,
            'limit' => (int)$filters['limit'],
            'offset' => (int)$filters['offset'],
            'has_more' => ((int)$filters['offset'] + (int)$filters['limit']) < (int)$total_count
        ]
    ]);

} catch (Exception $e) {
    // Clean output buffer before JSON
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
