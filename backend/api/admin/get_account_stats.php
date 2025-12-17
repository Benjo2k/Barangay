<?php
// Suppress all error output to prevent HTML contamination
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();
header('Content-Type: application/json');

// Start output buffering to catch any unexpected output
ob_start();

require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/backend/db.php';

// Check if admin is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['username'])) {
    ob_clean(); // Clear any output
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

try {
    $pdo = getDBConnection();

    // Get account statistics
    $stmt = $pdo->query("
        SELECT status, COUNT(*) as count
        FROM user_accounts
        GROUP BY status
    ");

    $stats = [
        'pending' => 0,
        'approved' => 0,
        'declined' => 0,
        'active' => 0,
        'inactive' => 0,
        'suspended' => 0
    ];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $statusKey = strtolower($row['status']);
        if ($statusKey === 'approved') {
            $stats['active'] += (int)$row['count'];
            continue;
        }

        if (isset($stats[$statusKey])) {
            $stats[$statusKey] = (int)$row['count'];
        }
    }

    // Clear any unexpected output and send JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);

} catch (Exception $e) {
    error_log("Get account stats API error: " . $e->getMessage());
    ob_clean(); // Clear any output
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}
?>
