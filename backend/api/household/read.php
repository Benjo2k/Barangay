<?php
require_once __DIR__ . '/../../utils/error_handler.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Household.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

$household = new Household($pdo);

try {
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
        $data = $household->getHouseholdById($id);
        if ($data) {
            Response::success('Household found', $data);
        } else {
            Response::error('Household not found', 404);
        }
    } else {
        // Optional filters
        $hasFilters = isset($_GET['search']) || isset($_GET['minMembers']) || isset($_GET['maxMembers']) || isset($_GET['sort']) || isset($_GET['order']);

        if ($hasFilters) {
            $search = isset($_GET['search']) ? trim($_GET['search']) : null;
            $minMembers = isset($_GET['minMembers']) && $_GET['minMembers'] !== '' ? (int)$_GET['minMembers'] : null;
            $maxMembers = isset($_GET['maxMembers']) && $_GET['maxMembers'] !== '' ? (int)$_GET['maxMembers'] : null;
            $sort = isset($_GET['sort']) ? $_GET['sort'] : 'head';
            $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';

            $data = $household->searchHouseholds($search, $minMembers, $maxMembers, $sort, $order);
            Response::success('Filtered households retrieved', $data);
        } else {
            $data = $household->getAllHouseholds();
            Response::success('Households retrieved', $data);
        }
    }
} catch (PDOException $e) {
    Response::error('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    Response::error('An unexpected error occurred: ' . $e->getMessage(), 500);
}
?>
