<?php
require_once 'BaseModel.php';
require_once 'ResidentBusiness.php';

/**
 * Resident Model
 */
class Resident extends BaseModel {
    protected $table = 'resident_information';
    protected $primaryKey = 'Resident_ID';
    private $businessModel;

    public function __construct($pdo) {
        parent::__construct($pdo);
        $this->businessModel = new ResidentBusiness($pdo);
    }
    
    public function create($data) {
        $sql = "INSERT INTO resident_information (
            Firstname, Middlename, Lastname, Suffix, Sex, Birthdate, 
            Citizenship, Religion, Civil_Status, Educational_Attainment, Occupation, Purok_Name, Voter_Status, 
            Email, Mobile_Number, Status, Image
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([
                $data['firstname'],
                $data['middlename'] ?? null,
                $data['lastname'],
                $data['suffix'] ?? null,
                $data['sex'], // maps to Sex in resident_information table
                $data['birthdate'],
                $data['citizenship'] ?? 'Filipino',
                $data['religion'] ?? null,
                $data['civil_status'] ?? 'Single',
                $data['educational_attainment'] ?? null,
                $data['occupation'] ?? 'Not Specified',
                $data['purok_name'] ?? null,
                $data['voter_status'] ?? 'No', // maps to Voter_Status in resident_information table
                $data['email'] ?? null,
                $data['mobile_number'] ?? null, // maps to Mobile_Number in resident_information table
                $data['status'] ?? 'Active', // maps to Status in resident_information table
                $data['image'] ?? null // image path
            ]);
            
            if ($result) {
                $residentId = $this->pdo->lastInsertId();
                $this->syncBusinessRecord($residentId, $data);
                return $residentId;
            }
            return false;
        } catch (PDOException $e) {
            error_log("Error creating resident: " . $e->getMessage());
            return false;
        }
    }
    
    public function emailExists($email, $excludeId = null) {
        if (empty($email)) return false;
        
        $sql = "SELECT COUNT(*) FROM resident_information WHERE Email = ?";
        $params = [$email];
        
        if ($excludeId) {
            $sql .= " AND Resident_ID != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Check if mobile number already exists
     */
    public function mobileExists($mobile, $excludeId = null) {
        if (empty($mobile)) return false;
        
        $sql = "SELECT COUNT(*) FROM resident_information WHERE Mobile_Number = ?";
        $params = [$mobile];
        
        if ($excludeId) {
            $sql .= " AND Resident_ID != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Check if person with same name and birthdate already exists
     */
    public function personExists($firstname, $lastname, $birthdate, $excludeId = null) {
        if (empty($firstname) || empty($lastname) || empty($birthdate)) return false;
        
        $sql = "SELECT Resident_ID, Firstname, Lastname, Birthdate, Status FROM resident_information 
                WHERE Firstname = ? AND Lastname = ? AND Birthdate = ?";
        $params = [$firstname, $lastname, $birthdate];
        
        if ($excludeId) {
            $sql .= " AND Resident_ID != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Comprehensive duplicate check - returns detailed information about duplicates
     */
    public function checkDuplicates($data, $excludeId = null) {
        $duplicates = [];
        
        // Check email duplicate
        if (!empty($data['email']) && $this->emailExists($data['email'], $excludeId)) {
            $duplicates['email'] = [
                'field' => 'email',
                'value' => $data['email'],
                'message' => 'Email address is already registered'
            ];
        }
        
        // Check mobile number duplicate
        if (!empty($data['mobile_number']) && $this->mobileExists($data['mobile_number'], $excludeId)) {
            $duplicates['mobile_number'] = [
                'field' => 'mobile_number',
                'value' => $data['mobile_number'],
                'message' => 'Mobile number is already registered'
            ];
        }
        
        // Check person duplicate (name + birthdate)
        if (!empty($data['firstname']) && !empty($data['lastname']) && !empty($data['birthdate'])) {
            $existingPerson = $this->personExists($data['firstname'], $data['lastname'], $data['birthdate'], $excludeId);
            if ($existingPerson) {
                $duplicates['person'] = [
                    'field' => 'person',
                    'existing_id' => $existingPerson['Resident_ID'],
                    'existing_status' => $existingPerson['Status'],
                    'message' => "A resident with the same name and birthdate already exists (ID: {$existingPerson['Resident_ID']})"
                ];
            }
        }
        
        return $duplicates;
    }

    /**
     * Find potential duplicates based on similar names and birthdates
     */
    public function findSimilarResidents($firstname, $lastname, $birthdate, $excludeId = null) {
        $sql = "SELECT Resident_ID, Firstname, Lastname, Birthdate, Email, Mobile_Number, Status 
                FROM resident_information 
                WHERE (
                    (Firstname LIKE ? AND Lastname LIKE ?) OR
                    (Firstname = ? AND Lastname LIKE ?) OR
                    (Firstname LIKE ? AND Lastname = ?) OR
                    Birthdate = ?
                )";
        
        $params = [
            "%{$firstname}%", "%{$lastname}%",
            $firstname, "%{$lastname}%",
            "%{$firstname}%", $lastname,
            $birthdate
        ];
        
        if ($excludeId) {
            $sql .= " AND Resident_ID != ?";
            $params[] = $excludeId;
        }
        
        $sql .= " ORDER BY 
                    CASE 
                        WHEN Firstname = ? AND Lastname = ? AND Birthdate = ? THEN 1
                        WHEN Firstname = ? AND Lastname = ? THEN 2
                        WHEN Birthdate = ? THEN 3
                        ELSE 4
                    END,
                    Lastname, Firstname";
        
        $params = array_merge($params, [$firstname, $lastname, $birthdate, $firstname, $lastname, $birthdate]);
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAllResidents($limit = 50, $offset = 0) {
        // Show all residents (Active and Deceased) by default
        $sql = "SELECT * FROM resident_information ORDER BY Lastname, Firstname LIMIT $limit OFFSET $offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'hydrateBusinessData'], $rows);
    }
    
    public function searchResidents($searchTerm, $limit = 50) {
        $sql = "SELECT * FROM resident_information 
                WHERE (Firstname LIKE ? OR Lastname LIKE ? OR Middlename LIKE ? OR Email LIKE ? OR Mobile_Number LIKE ?)
                ORDER BY Lastname, Firstname
                LIMIT $limit";
        
        $searchPattern = "%{$searchTerm}%";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'hydrateBusinessData'], $rows);
    }
    
    public function searchResidentsWithFilters($searchTerm, $filters, $limit = 50, $offset = 0) {
        $conditions = [];
        $params = [];
        
        // Add search condition
        if (!empty($searchTerm)) {
            $conditions[] = "(Firstname LIKE ? OR Lastname LIKE ? OR Middlename LIKE ? OR Email LIKE ? OR Mobile_Number LIKE ?)";
            $searchPattern = "%{$searchTerm}%";
            $params = array_merge($params, [$searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern]);
        }
        
        // Add filter conditions
        if (!empty($filters['gender'])) {
            $conditions[] = "Sex = ?";
            $params[] = $filters['gender'];
        }
        
        if (!empty($filters['purok'])) {
            $conditions[] = "Purok_Name = ?";
            $params[] = $filters['purok'];
        }
        
        if (!empty($filters['voter_status'])) {
            $conditions[] = "Voter_Status = ?";
            $params[] = $filters['voter_status'];
        }
        
        if (!empty($filters['civil_status'])) {
            $conditions[] = "Civil_Status = ?";
            $params[] = $filters['civil_status'];
        }
        
        if (!empty($filters['status'])) {
            $conditions[] = "Status = ?";
            $params[] = $filters['status'];
        }
        
        // If no conditions, show all residents
        if (empty($conditions)) {
            $sql = "SELECT * FROM resident_information ORDER BY Lastname, Firstname LIMIT $limit OFFSET $offset";
        } else {
            $sql = "SELECT * FROM resident_information WHERE " . implode(' AND ', $conditions) . 
                   " ORDER BY Lastname, Firstname LIMIT $limit OFFSET $offset";
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'hydrateBusinessData'], $rows);
    }
    
    public function getFilteredCount($searchTerm, $filters) {
        $conditions = [];
        $params = [];
        
        // Add search condition
        if (!empty($searchTerm)) {
            $conditions[] = "(Firstname LIKE ? OR Lastname LIKE ? OR Middlename LIKE ? OR Email LIKE ? OR Mobile_Number LIKE ?)";
            $searchPattern = "%{$searchTerm}%";
            $params = array_merge($params, [$searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern]);
        }
        
        // Add filter conditions
        if (!empty($filters['gender'])) {
            $conditions[] = "Sex = ?";
            $params[] = $filters['gender'];
        }
        
        if (!empty($filters['purok'])) {
            $conditions[] = "Purok_Name = ?";
            $params[] = $filters['purok'];
        }
        
        if (!empty($filters['voter_status'])) {
            $conditions[] = "Voter_Status = ?";
            $params[] = $filters['voter_status'];
        }
        
        if (!empty($filters['civil_status'])) {
            $conditions[] = "Civil_Status = ?";
            $params[] = $filters['civil_status'];
        }
        
        if (!empty($filters['status'])) {
            $conditions[] = "Status = ?";
            $params[] = $filters['status'];
        }
        
        // If no conditions, count all residents
        if (empty($conditions)) {
            $sql = "SELECT COUNT(*) FROM resident_information";
        } else {
            $sql = "SELECT COUNT(*) FROM resident_information WHERE " . implode(' AND ', $conditions);
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
    
    public function getTotalCount() {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM resident_information");
        return $stmt->fetchColumn();
    }
    
    public function findById($id) {
        $sql = "SELECT * FROM resident_information WHERE Resident_ID = ?";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);
            $resident = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resident ? $this->hydrateBusinessData($resident) : false;
        } catch (PDOException $e) {
            error_log("Error finding resident by ID: " . $e->getMessage());
            return false;
        }
    }
    
    public function update($id, $data) {
        $sql = "UPDATE resident_information SET
                Firstname = ?, Middlename = ?, Lastname = ?, Suffix = ?,
                Sex = ?, Birthdate = ?, Citizenship = ?, Religion = ?,
                Civil_Status = ?, Educational_Attainment = ?, Occupation = ?, Purok_Name = ?, Voter_Status = ?, Email = ?, Mobile_Number = ?, Image = ?, Status = ?
                WHERE Resident_ID = ?";

        $params = [
            $data['firstname'] ?? '',
            $data['middlename'] ?? '',
            $data['lastname'] ?? '',
            $data['suffix'] ?? '',
            $data['sex'] ?? '',
            $data['birthdate'] ?? '',
            $data['citizenship'] ?? 'Filipino',
            $data['religion'] ?? '',
            $data['civil_status'] ?? 'Single',
            $data['educational_attainment'] ?? null,
            $data['occupation'] ?? 'Not Specified',
            $data['purok_name'] ?? '',
            $data['voter_status'] ?? 'No',
            $data['email'] ?? '',
            $data['mobile_number'] ?? '',
            $data['image'] ?? null,
            $data['status'] ?? 'Active',
            $id
        ];

        // Retry mechanism for lock timeouts
        $maxRetries = 3;
        $retryDelay = 100000; // 100ms in microseconds
        
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                // Use shorter transaction timeout to reduce lock wait time
                $this->pdo->exec("SET SESSION innodb_lock_wait_timeout = 5");
                
                $this->pdo->beginTransaction();
                
                $stmt = $this->pdo->prepare($sql);
                $result = $stmt->execute($params);
                
                if ($result) {
                    $this->pdo->commit();
                    $this->syncBusinessRecord($id, $data);
                    return true;
                } else {
                    $this->pdo->rollback();
                    return false;
                }
                
            } catch (PDOException $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollback();
                }
                
                // Check if it's a lock timeout or deadlock error
                if (strpos($e->getMessage(), 'Lock wait timeout exceeded') !== false || 
                    strpos($e->getMessage(), 'Deadlock found') !== false) {
                    
                    error_log("Database lock error on attempt $attempt: " . $e->getMessage());
                    
                    // If not the last attempt, wait and retry
                    if ($attempt < $maxRetries) {
                        usleep($retryDelay * $attempt); // Exponential backoff
                        continue;
                    }
                }
                
                error_log("Database error updating resident: " . $e->getMessage());
                return false;
            }
        }
        
        return false;
    }

    private function hydrateBusinessData(array $resident) {
        if (empty($resident['Resident_ID'])) {
            return $resident;
        }

        $business = $this->businessModel->getPrimaryBusinessForResident($resident['Resident_ID']);
        if ($business) {
            $resident['Business_ID'] = $business['Business_ID'];
            $resident['Business_Name'] = $business['Business_Name'];
            $resident['Business_Type'] = $business['Business_Type'];
            $resident['Business_Address'] = $business['Business_Address'];
            $resident['Business_Description'] = $business['Business_Description'];
        } else {
            $resident['Business_ID'] = null;
            $resident['Business_Name'] = null;
            $resident['Business_Type'] = null;
            $resident['Business_Address'] = null;
            $resident['Business_Description'] = null;
        }

        return $resident;
    }

    private function syncBusinessRecord($residentId, array $data) {
        $businessName = trim($data['business_name'] ?? '');
        if ($businessName === '') {
            $this->businessModel->deleteByResident($residentId);
            return;
        }

        $this->businessModel->upsertBusinessForResident($residentId, [
            'business_name' => $businessName,
            'business_type' => $data['business_type'] ?? null,
            'business_address' => $data['business_address'] ?? null,
            'business_description' => $data['business_description'] ?? null,
        ]);
    }
    
    public function softDelete($id) {
        $sql = "UPDATE resident_information SET Status = 'Deceased' WHERE Resident_ID = ?";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Error soft deleting resident: " . $e->getMessage());
            return false;
        }
    }
    
    public function hardDelete($id) {
        try {
            // First try normal delete
            $sql = "DELETE FROM resident_information WHERE Resident_ID = ?";
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([$id]);
            
            if ($result) {
                error_log("Successfully hard deleted resident ID: $id");
                return true;
            } else {
                error_log("Hard delete failed for resident ID: $id - Execute returned false");
                return false;
            }
            
        } catch (PDOException $e) {
            error_log("Error hard deleting resident ID $id: " . $e->getMessage());
            error_log("SQL State: " . $e->getCode());
            
            // Check if it's a foreign key constraint error
            if ($e->getCode() == '23000') {
                error_log("Foreign key constraint prevents deletion of resident ID: $id");
                
                // Try force delete by temporarily disabling foreign key checks
                return $this->forceHardDelete($id);
            }
            
            return false;
        }
    }
    
    /**
     * Force delete by temporarily disabling foreign key checks
     * Use with caution - this bypasses referential integrity
     */
    private function forceHardDelete($id) {
        try {
            error_log("Attempting force delete for resident ID: $id");
            
            // Start transaction
            $this->pdo->beginTransaction();
            
            // Disable foreign key checks
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            // Delete the resident
            $sql = "DELETE FROM resident_information WHERE Resident_ID = ?";
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([$id]);
            
            // Check if any rows were affected
            $rowsAffected = $stmt->rowCount();
            error_log("Force delete affected $rowsAffected rows for resident ID: $id");
            
            // Re-enable foreign key checks
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            
            if ($result && $rowsAffected > 0) {
                // Commit the transaction
                $this->pdo->commit();
                error_log("Force delete successful for resident ID: $id");
                return true;
            } else {
                // Rollback if no rows were affected
                $this->pdo->rollback();
                error_log("Force delete failed - no rows affected for resident ID: $id");
                return false;
            }
            
        } catch (PDOException $e) {
            // Make sure to rollback and re-enable foreign key checks even if there's an error
            try {
                $this->pdo->rollback();
                $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            } catch (Exception $ex) {
                error_log("Failed to rollback or re-enable foreign key checks: " . $ex->getMessage());
            }
            
            error_log("Force delete error for resident ID $id: " . $e->getMessage());
            return false;
        }
    }
}
?>
