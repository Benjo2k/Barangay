<?php
require_once '../../../backend/db.php';
require_once '../../../backend/utils/Response.php';

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM resident_information");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    Response::success('Resident count retrieved successfully', ['count' => (int)$result['count']]);
} catch (Exception $e) {
    Response::error('Failed to retrieve resident count', 500);
}
?>