<?php
require_once '../../db.php';
require_once '../../utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    $term = trim($_GET['search'] ?? '');
    $limit = (int)($_GET['limit'] ?? 10);
    if ($limit < 1 || $limit > 50) { $limit = 10; }

    if ($term === '' || strlen($term) < 2) {
        Response::success('OK', ['residents' => []]);
        exit;
    }

    // Search minimal fields directly for performance and simplicity
    $sql = "SELECT Resident_ID, Firstname, Middlename, Lastname, Email, Mobile_Number, Purok_Name
            FROM resident_information
            WHERE Status = 'Active' AND (
                Firstname LIKE :q OR Middlename LIKE :q OR Lastname LIKE :q OR Email LIKE :q OR Mobile_Number LIKE :q
            )
            ORDER BY Lastname, Firstname
            LIMIT $limit";
    $stmt = $pdo->prepare($sql);
    $like = "%$term%";
    $stmt->execute([':q' => $like]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    Response::success('OK', ['residents' => $rows]);
} catch (Exception $e) {
    error_log('quick_search residents error: ' . $e->getMessage());
    Response::error('Internal server error', 500);
}
