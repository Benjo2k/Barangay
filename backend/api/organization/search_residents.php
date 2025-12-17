<?php
/**
 * Search Residents API for Organization Membership
 * Search residents who can be added to organizations
 */

require_once __DIR__ . '/../../utils/error_handler.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        Response::error('Method not allowed', 405);
    }
    
    $search = $_GET['search'] ?? '';
    $organizationId = $_GET['organization_id'] ?? null;
    $limit = min((int)($_GET['limit'] ?? 20), 50); // Max 50 results
    
    if (empty($search) || strlen($search) < 2) {
        Response::error('Search term must be at least 2 characters', 400);
    }
    
    // Base query to search residents
    $sql = "
        SELECT 
            r.Resident_ID,
            CONCAT(r.Firstname, ' ', COALESCE(r.Middlename, ''), ' ', r.Lastname) as FullName,
            r.Firstname,
            r.Middlename,
            r.Lastname,
            r.Sex,
            r.Birthdate,
            YEAR(CURDATE()) - YEAR(r.Birthdate) as Age,
            r.Civil_Status,
            r.Mobile_Number,
            r.Email,
            r.Purok_Name
        FROM resident_information r
        WHERE (
            r.Firstname LIKE ? OR 
            r.Lastname LIKE ? OR 
            CONCAT(r.Firstname, ' ', r.Lastname) LIKE ? OR
            CONCAT(r.Firstname, ' ', COALESCE(r.Middlename, ''), ' ', r.Lastname) LIKE ?
        )
    ";
    
    $params = [
        '%' . $search . '%',
        '%' . $search . '%',
        '%' . $search . '%',
        '%' . $search . '%'
    ];
    
    // If organization_id is provided, exclude residents who are already members
    if ($organizationId) {
        $sql .= " AND r.Resident_ID NOT IN (
            SELECT om.Resident_ID 
            FROM organization_members om 
            WHERE om.Organization_ID = ?
        )";
        $params[] = $organizationId;
    }
    
    $sql .= " ORDER BY r.Lastname, r.Firstname LIMIT " . (int)$limit;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $residents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the results
    $formattedResults = array_map(function($resident) {
        return [
            'resident_id' => $resident['Resident_ID'],
            'full_name' => $resident['FullName'],
            'firstname' => $resident['Firstname'],
            'middlename' => $resident['Middlename'],
            'lastname' => $resident['Lastname'],
            'sex' => $resident['Sex'],
            'age' => $resident['Age'],
            'civil_status' => $resident['Civil_Status'],
            'mobile_number' => $resident['Mobile_Number'],
            'email' => $resident['Email'],
            'purok' => $resident['Purok_Name'],
            'display_text' => $resident['FullName'] . ' (' . $resident['Age'] . ' years old, ' . $resident['Purok_Name'] . ')'
        ];
    }, $residents);
    
    Response::success('Residents found', $formattedResults);
    
} catch (PDOException $e) {
    Response::error('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    Response::error('An unexpected error occurred: ' . $e->getMessage(), 500);
}
?>
