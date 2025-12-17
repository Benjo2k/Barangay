<?php
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Household.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

try {
    $household = new Household($pdo);

    if (!isset($_GET['id']) || empty($_GET['id'])) {
        Response::error('Household ID not provided.', 400);
    }

    $id = $_GET['id'];
    
    // Check if household exists
    $existingHousehold = $household->findById($id);
    if (!$existingHousehold) {
        Response::error('Household not found.', 404);
    }
    
    // Start transaction to ensure data consistency
    $pdo->beginTransaction();
    
    try {
        // First, delete all assignments (members) for this household
        $deleteAssignmentsQuery = "DELETE FROM assignments WHERE Household_ID = ?";
        $stmt = $pdo->prepare($deleteAssignmentsQuery);
        $stmt->execute([$id]);
        
        // Then delete the household
        if ($household->delete($id)) {
            $pdo->commit();
            Response::success('Household deleted successfully.');
        } else {
            $pdo->rollback();
            Response::error('Failed to delete household.', 500);
        }
        
    } catch (PDOException $e) {
        $pdo->rollback();
        error_log('Database error during household deletion: ' . $e->getMessage());
        Response::error('Database error occurred during deletion.', 500);
    }
    
} catch (PDOException $e) {
    error_log('Database error in household delete: ' . $e->getMessage());
    Response::error('Database error occurred.', 500);
} catch (Exception $e) {
    error_log('Error in household delete: ' . $e->getMessage());
    Response::error('An unexpected error occurred.', 500);
}
?>
