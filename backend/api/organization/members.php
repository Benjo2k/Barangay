<?php
/**
 * Organization Members API
 * Handles CRUD operations for organization members
 */

require_once __DIR__ . '/../../utils/error_handler.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

try {
    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'GET':
            handleGetMembers($pdo);
            break;
        case 'POST':
            handleAddMember($pdo);
            break;
        case 'PUT':
            handleUpdateMember($pdo);
            break;
        case 'DELETE':
            handleDeleteMember($pdo);
            break;
        default:
            Response::error('Method not allowed', 405);
    }
    
} catch (PDOException $e) {
    Response::error('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    Response::error('An unexpected error occurred: ' . $e->getMessage(), 500);
}

function handleGetMembers($pdo) {
    if (isset($_GET['organization_id'])) {
        // Get members of specific organization
        $orgId = (int)$_GET['organization_id'];
        
        $sql = "
            SELECT 
                om.Member_ID,
                om.Organization_ID,
                om.Resident_ID,
                om.Position,
                om.Date_Joined,
                om.Status,
                CONCAT(r.Firstname, ' ', COALESCE(r.Middlename, ''), ' ', r.Lastname) as ResidentName,
                r.Sex,
                r.Birthdate,
                r.Mobile_Number,
                r.Email,
                YEAR(CURDATE()) - YEAR(r.Birthdate) as Age
            FROM organization_members om
            JOIN resident_information r ON om.Resident_ID = r.Resident_ID
            WHERE om.Organization_ID = ?
            ORDER BY om.Position DESC, r.Firstname
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$orgId]);
        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        Response::success('Organization members retrieved', $members);
        
    } elseif (isset($_GET['resident_id'])) {
        // Get organizations of specific resident
        $residentId = (int)$_GET['resident_id'];
        
        $sql = "
            SELECT 
                om.Member_ID,
                om.Organization_ID,
                om.Position,
                om.Date_Joined,
                om.Status,
                o.Name as OrganizationName,
                org.OrgName as OrganizationType
            FROM organization_members om
            JOIN organization o ON om.Organization_ID = o.Organization_ID
            JOIN org ON o.Org_ID = org.Org_ID
            WHERE om.Resident_ID = ?
            ORDER BY o.Name
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$residentId]);
        $memberships = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        Response::success('Resident memberships retrieved', $memberships);
        
    } else {
        // Get all memberships with summary
        $sql = "
            SELECT 
                o.Organization_ID,
                o.Name as OrganizationName,
                org.OrgName as OrganizationType,
                COUNT(om.Member_ID) as TotalMembers,
                COUNT(CASE WHEN om.Status = 'Active' THEN 1 END) as ActiveMembers,
                GROUP_CONCAT(
                    CONCAT(r.Firstname, ' ', r.Lastname, ' (', om.Position, ')')
                    ORDER BY om.Position DESC, r.Firstname
                    SEPARATOR ', '
                ) as MembersList
            FROM organization o
            LEFT JOIN organization_members om ON o.Organization_ID = om.Organization_ID
            LEFT JOIN resident_information r ON om.Resident_ID = r.Resident_ID
            LEFT JOIN org ON o.Org_ID = org.Org_ID
            GROUP BY o.Organization_ID, o.Name, org.OrgName
            ORDER BY TotalMembers DESC, o.Name
        ";
        
        $stmt = $pdo->query($sql);
        $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        Response::success('Organization membership summary retrieved', $summary);
    }
}

function handleAddMember($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || empty($data['organization_id']) || empty($data['resident_id'])) {
        Response::error('Required fields: organization_id, resident_id', 400);
    }
    
    // Check if member already exists
    $checkSql = "SELECT Member_ID FROM organization_members WHERE Organization_ID = ? AND Resident_ID = ?";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$data['organization_id'], $data['resident_id']]);
    
    if ($checkStmt->fetchColumn()) {
        Response::error('Resident is already a member of this organization', 400);
    }
    
    $sql = "
        INSERT INTO organization_members (Organization_ID, Resident_ID, Position, Date_Joined, Status) 
        VALUES (?, ?, ?, ?, ?)
    ";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        $data['organization_id'],
        $data['resident_id'],
        $data['position'] ?? 'Member',
        $data['date_joined'] ?? date('Y-m-d'),
        $data['status'] ?? 'Active'
    ]);
    
    if ($result) {
        $memberId = $pdo->lastInsertId();
        Response::success('Member added successfully', ['member_id' => $memberId]);
    } else {
        Response::error('Failed to add member', 500);
    }
}

function handleUpdateMember($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || empty($data['member_id'])) {
        Response::error('Required field: member_id', 400);
    }
    
    $sql = "
        UPDATE organization_members 
        SET Position = ?, Date_Joined = ?, Status = ?
        WHERE Member_ID = ?
    ";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        $data['position'] ?? 'Member',
        $data['date_joined'] ?? date('Y-m-d'),
        $data['status'] ?? 'Active',
        $data['member_id']
    ]);
    
    if ($result) {
        Response::success('Member updated successfully');
    } else {
        Response::error('Failed to update member', 500);
    }
}

function handleDeleteMember($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || empty($data['member_id'])) {
        Response::error('Required field: member_id', 400);
    }
    
    $sql = "DELETE FROM organization_members WHERE Member_ID = ?";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$data['member_id']]);
    
    if ($result) {
        Response::success('Member removed successfully');
    } else {
        Response::error('Failed to remove member', 500);
    }
}
?>
