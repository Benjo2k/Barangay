<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

require_once '../../db.php';
require_once '../../models/Resident.php';
require_once '../../models/UserAccount.php';
require_once '../../utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    error_log("=== DELETE RESIDENT API START ===");
    error_log("Request method: " . $_SERVER['REQUEST_METHOD']);
    error_log("GET parameters: " . json_encode($_GET));
    
    $pdo = getDBConnection();
    $residentModel = new Resident($pdo);
    $userAccountModel = new UserAccount($pdo);
    
    // Get resident ID from query parameter
    $residentId = $_GET['id'] ?? null;
    error_log("Resident ID to delete: " . $residentId);
    
    if (!$residentId) {
        error_log("ERROR: No resident ID provided");
        Response::error('Resident ID is required', 400);
        exit;
    }
    
    // Check if resident exists
    $existingResident = $residentModel->findById($residentId);
    if (!$existingResident) {
        Response::error('Resident not found', 404);
        exit;
    }
    
    // Start transaction to ensure both operations succeed or fail together
    $pdo->beginTransaction();
    
    try {
        // Check if resident has an associated user account
        $userAccount = $userAccountModel->getByResidentId($residentId);
        
        // NEW BEHAVIOR: Keep user account but delete resident information
        // This allows users to still log in to the public website even if their 
        // resident record is removed from the admin panel
        
        if ($userAccount) {
            // Set the resident_id to NULL in user_accounts table to break the link
            // but keep the user account active for public website access
            $stmt = $pdo->prepare("UPDATE user_accounts SET resident_id = NULL WHERE resident_id = ?");
            $unlinkSuccess = $stmt->execute([$residentId]);
            
            if (!$unlinkSuccess) {
                throw new Exception('Failed to unlink user account from resident');
            }
            error_log("Unlinked user account from resident $residentId - account preserved for public website access");
        }
        
        // Clean up related data that might prevent hard delete (excluding user_accounts)
        $cleanupSuccess = cleanupRelatedData($pdo, $residentId);
        error_log("Cleanup completed for resident $residentId, success: " . ($cleanupSuccess ? 'true' : 'false'));
        
        // Delete only the resident information, not the user account
        error_log("Attempting to delete resident information for resident $residentId");
        $residentDeleteSuccess = $residentModel->hardDelete($residentId);
        
        if ($residentDeleteSuccess) {
            $message = $userAccount ? 
                'Resident information deleted. User account preserved for public website access.' : 
                'Resident information deleted successfully.';
            $deleteType = 'resident_only';
            error_log("Successfully deleted resident information for $residentId");
        } else {
            throw new Exception("Failed to delete resident information for $residentId");
        }
        
        $userAccountDeleted = false; // User account is never deleted now
        
        // Commit transaction
        $pdo->commit();
        
        Response::success($message, [
            'resident_id' => $residentId,
            'user_account_deleted' => $userAccountDeleted,
            'delete_type' => $deleteType
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Error in delete resident API: " . $e->getMessage());
    Response::error('Failed to delete resident: ' . $e->getMessage(), 500);
}

/**
 * Clean up related data that might prevent hard delete
 */
function cleanupRelatedData($pdo, $residentId) {
    try {
        $cleanupCount = 0;
        
        // List of all possible tables that might reference Resident_ID
        // NOTE: user_accounts is excluded - we preserve user accounts for public website access
        $tablesToClean = [
            'assignments' => 'DELETE'
        ];
        
        $tablesToUpdate = [
            'organization' => 'Resident_ID',
            'blotter' => ['Complainant_ID', 'Respondent_ID']
        ];
        
        // Delete from tables that should be completely removed
        foreach ($tablesToClean as $table => $action) {
            try {
                // Check if table exists first
                $checkStmt = $pdo->prepare("SHOW TABLES LIKE ?");
                $checkStmt->execute([$table]);
                if ($checkStmt->rowCount() > 0) {
                    $stmt = $pdo->prepare("DELETE FROM $table WHERE Resident_ID = ?");
                    $stmt->execute([$residentId]);
                    $count = $stmt->rowCount();
                    $cleanupCount += $count;
                    if ($count > 0) {
                        error_log("Cleaned up $count records from $table for resident $residentId");
                    }
                } else {
                    error_log("Table $table does not exist, skipping cleanup");
                }
            } catch (PDOException $e) {
                error_log("Error cleaning $table for resident $residentId: " . $e->getMessage());
                // Continue with other tables even if one fails
            }
        }
        
        // Update tables where we want to set foreign key to NULL
        foreach ($tablesToUpdate as $table => $columns) {
            try {
                // Check if table exists first
                $checkStmt = $pdo->prepare("SHOW TABLES LIKE ?");
                $checkStmt->execute([$table]);
                if ($checkStmt->rowCount() === 0) {
                    error_log("Table $table does not exist, skipping update");
                    continue;
                }
                
                if (is_array($columns)) {
                    foreach ($columns as $column) {
                        try {
                            $stmt = $pdo->prepare("UPDATE $table SET $column = NULL WHERE $column = ?");
                            $stmt->execute([$residentId]);
                            $count = $stmt->rowCount();
                            $cleanupCount += $count;
                            if ($count > 0) {
                                error_log("Updated $count records in $table.$column for resident $residentId");
                            }
                        } catch (PDOException $e) {
                            error_log("Error updating $table.$column for resident $residentId: " . $e->getMessage());
                        }
                    }
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE $table SET $columns = NULL WHERE $columns = ?");
                        $stmt->execute([$residentId]);
                        $count = $stmt->rowCount();
                        $cleanupCount += $count;
                        if ($count > 0) {
                            error_log("Updated $count records in $table.$columns for resident $residentId");
                        }
                    } catch (PDOException $e) {
                        error_log("Error updating $table.$columns for resident $residentId: " . $e->getMessage());
                    }
                }
            } catch (PDOException $e) {
                error_log("Error checking table existence for $table: " . $e->getMessage());
            }
        }
        
        // Additional cleanup for any other tables that might exist
        $additionalTables = ['certificates', 'applications', 'requests', 'complaints'];
        foreach ($additionalTables as $table) {
            try {
                // Check if table exists first
                $checkStmt = $pdo->prepare("SHOW TABLES LIKE ?");
                $checkStmt->execute([$table]);
                if ($checkStmt->rowCount() > 0) {
                    // Try to clean up if table exists
                    $stmt = $pdo->prepare("UPDATE $table SET Resident_ID = NULL WHERE Resident_ID = ?");
                    $stmt->execute([$residentId]);
                    $count = $stmt->rowCount();
                    if ($count > 0) {
                        error_log("Updated $count records in $table for resident $residentId");
                        $cleanupCount += $count;
                    }
                }
            } catch (PDOException $e) {
                // Ignore errors for tables that might not exist or have different structure
                error_log("Skipped cleanup for $table: " . $e->getMessage());
            }
        }
        
        error_log("Total cleanup operations for resident $residentId: $cleanupCount records affected");
        return true;
    } catch (PDOException $e) {
        error_log("Error cleaning up related data for resident $residentId: " . $e->getMessage());
        error_log("SQL Error Code: " . $e->getCode());
        return false;
    }
}
?>