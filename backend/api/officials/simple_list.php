<?php
// Turn off error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Prevent any output before JSON
ob_start();

try {
    require_once '../../config/database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        throw new Exception('Database connection failed');
    }
    
    // Simple query to get officials
    $sql = "SELECT id, fullname, position, chairmanship, term, term_start, term_end, status, image, contact_number, email, address 
            FROM barangay_officials 
            WHERE is_archived = 0
            ORDER BY position, fullname";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $officials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Clean output buffer
    ob_clean();
    
    // Return JSON response
    echo json_encode([
        'success' => true,
        'data' => [
            'officials' => $officials
        ],
        'pagination' => [
            'current_page' => 1,
            'per_page' => count($officials),
            'total' => count($officials),
            'total_pages' => 1,
            'has_next' => false,
            'has_prev' => false
        ]
    ]);
    
} catch (Exception $e) {
    // Clean output buffer
    ob_clean();
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
