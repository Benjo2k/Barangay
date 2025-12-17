<?php
// Suppress all error output to prevent HTML contamination
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

// Start output buffering to catch any unexpected output
ob_start();

// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    ob_clean(); // Clear any output
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit;
}

// Use relative paths - we're in /backend/api/user_accounts/, need to go to /backend/
// Simple relative path: go up 2 directories
require_once '../../db.php';
require_once '../../models/UserAccount.php';

header('Content-Type: application/json');

try {
    // Get parameters
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = max(1, min(100, intval($_GET['limit'] ?? 10)));
    $search = trim($_GET['search'] ?? '');
    $status = strtolower(trim($_GET['status'] ?? ''));
    $registeredFrom = '';
    $registeredTo = '';

    if (!empty($_GET['registered_from'])) {
        $fromDate = DateTime::createFromFormat('Y-m-d', $_GET['registered_from']);
        if ($fromDate) {
            $registeredFrom = $fromDate->format('Y-m-d');
        }
    }

    if (!empty($_GET['registered_to'])) {
        $toDate = DateTime::createFromFormat('Y-m-d', $_GET['registered_to']);
        if ($toDate) {
            $registeredTo = $toDate->format('Y-m-d');
        }
    }
    $offset = ($page - 1) * $limit;

    // Connect to database
    $pdo = getDBConnection();
    $userAccountModel = new UserAccount($pdo);

    // Get users and total count
    $users = $userAccountModel->getAllAccounts($limit, $offset, $search, $status, $registeredFrom, $registeredTo);
    $totalUsers = $userAccountModel->countAccounts($search, $status, $registeredFrom, $registeredTo);
    $totalPages = ceil($totalUsers / $limit);

    // Prepare response
    $response = [
        'success' => true,
        'users' => $users,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_users' => $totalUsers,
            'users_per_page' => $limit,
            'has_next' => $page < $totalPages,
            'has_prev' => $page > 1
        ]
    ];

    // Clear any unexpected output and send JSON
    ob_clean();
    echo json_encode($response);

} catch (Exception $e) {
    error_log("User accounts list error: " . $e->getMessage());
    ob_clean(); // Clear any output
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load user accounts'
    ]);
}
