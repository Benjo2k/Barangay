<?php
require_once __DIR__ . '/../../utils/error_handler.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Household.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

try {
    $household = new Household($pdo);
    $data = json_decode(file_get_contents("php://input"));

    if (!empty($data->Household_ID) && !empty($data->Head_Name)) {
        // Start transaction for data consistency
        $pdo->beginTransaction();
        
        try {
            // Update household head name
            if (!$household->update($data->Household_ID, ['Head_Name' => $data->Head_Name])) {
                throw new Exception('Failed to update household head name');
            }

            // Handle member updates if provided
            if (!empty($data->members) && is_array($data->members)) {
                // Remove all existing members first
                $household->removeAllMembers($data->Household_ID);
                
                // Add updated members with their roles
                foreach ($data->members as $member) {
                    if (!empty($member->resident_id) && !empty($member->role)) {
                        if (!$household->addMember($data->Household_ID, $member->resident_id, $member->role)) {
                            throw new Exception('Failed to add member: ' . $member->resident_name);
                        }
                    }
                }
            }
            
            $pdo->commit();
            Response::success('Household updated successfully');
            
        } catch (Exception $e) {
            $pdo->rollback();
            throw $e;
        }
        
    } else {
        Response::error('Household ID and Head Name are required', 400);
    }
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollback();
    }
    Response::error('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollback();
    }
    Response::error('An error occurred: ' . $e->getMessage(), 500);
}
?>
