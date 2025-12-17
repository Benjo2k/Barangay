<?php
// Don't require db.php here - it should be provided by the calling script

/**
 * Auto-cleanup script for invalid image references
 * This can be called periodically or on page load to ensure no 404s
 * Note: Requires $pdo to be available from the calling script
 */

function cleanupInvalidImages($pdo) {
    try {
        // Get all residents with image paths
        $stmt = $pdo->query("SELECT Resident_ID as id, Firstname as first_name, Lastname as last_name, Image as image FROM resident_information WHERE Image IS NOT NULL AND Image != ''");
        $residents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $invalidIds = [];
        // Fix the base directory calculation - get the project root correctly
        // From utils folder, need to go up 3 levels: utils -> backend -> project root
        $baseDir = dirname(dirname(dirname(__FILE__)));
        
        foreach ($residents as $resident) {
            $imagePath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $resident['image']);
            
            if (!file_exists($imagePath)) {
                $invalidIds[] = $resident['id'];
            }
        }
        
        if (!empty($invalidIds)) {
            // Clean up invalid references
            $placeholders = str_repeat('?,', count($invalidIds) - 1) . '?';
            $sql = "UPDATE resident_information SET Image = NULL WHERE Resident_ID IN ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute($invalidIds);
            
            return [
                'success' => $result,
                'cleaned' => count($invalidIds),
                'ids' => $invalidIds
            ];
        }
        
        return [
            'success' => true,
            'cleaned' => 0,
            'ids' => []
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

// If called directly, run the cleanup
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    // Only run directly if we can include db.php
    if (file_exists('../db.php')) {
        require_once '../db.php';
        header('Content-Type: application/json');
        echo json_encode(cleanupInvalidImages($pdo));
    } else {
        echo json_encode(['success' => false, 'error' => 'Database connection not available']);
    }
}
?>