<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Suppress error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

require_once '../../config/database.php';
require_once '../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Get search term
    $searchTerm = $_GET['search'] ?? '';
    $limit = (int)($_GET['limit'] ?? 50);
    
    if (!empty($searchTerm)) {
        // Search residents by name
        $sql = "SELECT Resident_ID, Firstname, Middlename, Lastname, Suffix 
                FROM resident_information 
                WHERE Status = 'Active' 
                AND (Firstname LIKE ? OR Lastname LIKE ? OR CONCAT(Firstname, ' ', Lastname) LIKE ?)
                ORDER BY Lastname, Firstname 
                LIMIT " . (int)$limit;
        
        $searchPattern = '%' . $searchTerm . '%';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$searchPattern, $searchPattern, $searchPattern]);
    } else {
        // Get all active residents
        $sql = "SELECT Resident_ID, Firstname, Middlename, Lastname, Suffix 
                FROM resident_information 
                WHERE Status = 'Active' 
                ORDER BY Lastname, Firstname 
                LIMIT " . (int)$limit;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    }
    
    $residents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    Response::success('Residents retrieved successfully', $residents);
    
} catch (Exception $e) {
    error_log("Error searching residents: " . $e->getMessage());
    Response::error('Failed to search residents: ' . $e->getMessage(), 500);
}
?>
