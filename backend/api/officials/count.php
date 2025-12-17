<?php
require_once '../../../backend/db.php';
require_once '../../../backend/utils/Response.php';

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM barangay_officials WHERE is_archived = 0");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    Response::success('Official count retrieved successfully', ['count' => (int)$result['count']]);
} catch (Exception $e) {
    Response::error('Failed to retrieve official count', 500);
}
?>
