<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $pdo = getDBConnection();

    $search = trim($_GET['search'] ?? '');
    $typeFilter = trim($_GET['type'] ?? '');
    $purokFilter = trim($_GET['purok'] ?? '');
    $limit = (int)($_GET['limit'] ?? 15);
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(5, min(50, $limit));
    $offset = ($page - 1) * $limit;

    $where = [];
    $params = [];

    if ($search !== '') {
        $where[] = "(rb.Business_Name LIKE :search OR rb.Business_Type LIKE :search OR rb.Business_Address LIKE :search OR CONCAT_WS(' ', ri.Firstname, ri.Lastname) LIKE :search)";
        $params['search'] = '%' . $search . '%';
    }

    if ($typeFilter !== '') {
        $where[] = "rb.Business_Type = :type";
        $params['type'] = $typeFilter;
    }

    if ($purokFilter !== '') {
        $where[] = "ri.Purok_Name = :purok";
        $params['purok'] = $purokFilter;
    }

    $whereSql = '';
    if (!empty($where)) {
        $whereSql = 'WHERE ' . implode(' AND ', $where);
    }

    $baseQuery = "
        FROM resident_businesses rb
        INNER JOIN resident_information ri ON ri.Resident_ID = rb.Resident_ID
        $whereSql
    ";

    $countStmt = $pdo->prepare("SELECT COUNT(*) " . $baseQuery);
    foreach ($params as $key => $value) {
        $countStmt->bindValue(':' . $key, $value);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();

    $sql = "
        SELECT
            rb.Business_ID,
            rb.Business_Name,
            rb.Business_Type,
            rb.Business_Address,
            rb.Business_Description,
            rb.dateCreated,
            ri.Resident_ID,
            ri.Firstname,
            ri.Middlename,
            ri.Lastname,
            ri.Suffix,
            ri.Mobile_Number,
            ri.Email,
            ri.Purok_Name
        $baseQuery
        ORDER BY rb.dateCreated DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $businesses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'message' => 'Businesses retrieved successfully',
        'data' => [
            'businesses' => $businesses,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => max(1, ceil($total / $limit)),
                'total_records' => $total,
                'limit' => $limit
            ]
        ]
    ]);
} catch (Exception $e) {
    error_log('Business list API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
