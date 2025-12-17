<?php
class UserAccount {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Get all user accounts for admin management (with resident information)
     */
    public function getAllAccounts($limit = 50, $offset = 0, $search = '', $status = '', $registeredFrom = '', $registeredTo = '') {
        try {
            $conditions = [];
            $params = [];

            if (!empty($search)) {
                $conditions[] = "(r.Firstname LIKE ? OR r.Lastname LIKE ? OR u.email LIKE ? OR r.Mobile_Number LIKE ?)";
                $searchTerm = "%$search%";
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
            }

            if (!empty($status)) {
                $normalizedStatus = strtolower($status);
                $conditions[] = "u.status = ?";
                $params[] = $normalizedStatus;
            }

            if (!empty($registeredFrom)) {
                $conditions[] = "DATE(u.created_at) >= ?";
                $params[] = $registeredFrom;
            }

            if (!empty($registeredTo)) {
                $conditions[] = "DATE(u.created_at) <= ?";
                $params[] = $registeredTo;
            }

            $searchCondition = '';
            if (!empty($conditions)) {
                $searchCondition = "WHERE " . implode(" AND ", $conditions);
            }

            // Check if purok table exists
            $purokExists = false;
            try {
                $checkPurok = $this->pdo->query("SHOW TABLES LIKE 'purok'");
                $purokExists = $checkPurok->rowCount() > 0;
            } catch (PDOException $e) {
                // Ignore error, assume table doesn't exist
            }

            if ($purokExists) {
                $sql = "
                    SELECT u.id, u.email, u.status, u.role,
                           u.id_image_front_path, u.id_image_back_path,
                           u.id_type, u.id_number,
                           u.created_at, u.last_login,
                           r.Firstname, r.Middlename, r.Lastname, r.Suffix, r.Sex, 
                           r.Birthdate, r.Civil_Status, r.Mobile_Number, r.Status as resident_status,
                           p.Purok_Name
                    FROM user_accounts u
                    INNER JOIN resident_information r ON u.resident_id = r.Resident_ID
                    LEFT JOIN purok p ON r.Purok_ID = p.Purok_ID
                    $searchCondition
                    ORDER BY u.created_at DESC
                    LIMIT $limit OFFSET $offset
                ";
            } else {
                $sql = "
                    SELECT u.id, u.email, u.status, u.role,
                           u.id_image_front_path, u.id_image_back_path,
                           u.id_type, u.id_number,
                           u.created_at, u.last_login,
                           r.Firstname, r.Middlename, r.Lastname, r.Suffix, r.Sex, 
                           r.Birthdate, r.Civil_Status, r.Mobile_Number, r.Status as resident_status,
                           r.Purok_Name
                    FROM user_accounts u
                    INNER JOIN resident_information r ON u.resident_id = r.Resident_ID
                    $searchCondition
                    ORDER BY u.created_at DESC
                    LIMIT $limit OFFSET $offset
                ";
            }
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $results;
        } catch (PDOException $e) {
            error_log("UserAccount::getAllAccounts error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Count total user accounts
     */
    public function countAccounts($search = '', $status = '', $registeredFrom = '', $registeredTo = '') {
        try {
            $conditions = [];
            $params = [];

            if (!empty($search)) {
                $conditions[] = "(r.Firstname LIKE ? OR r.Lastname LIKE ? OR u.email LIKE ? OR r.Mobile_Number LIKE ?)";
                $searchTerm = "%$search%";
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
            }

            if (!empty($status)) {
                $normalizedStatus = strtolower($status);
                $conditions[] = "u.status = ?";
                $params[] = $normalizedStatus;
            }

            if (!empty($registeredFrom)) {
                $conditions[] = "DATE(u.created_at) >= ?";
                $params[] = $registeredFrom;
            }

            if (!empty($registeredTo)) {
                $conditions[] = "DATE(u.created_at) <= ?";
                $params[] = $registeredTo;
            }

            $searchCondition = '';
            if (!empty($conditions)) {
                $searchCondition = "WHERE " . implode(" AND ", $conditions);
            }

            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as total 
                FROM user_accounts u
                INNER JOIN resident_information r ON u.resident_id = r.Resident_ID
                $searchCondition
            ");
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("UserAccount::countAccounts error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get user by email with resident information
     */
    public function getByEmail($email) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT u.*, r.Firstname, r.Lastname, r.Middlename, r.Mobile_Number, r.Purok_Name, r.Civil_Status, r.Citizenship, r.Religion
                FROM user_accounts u
                INNER JOIN resident_information r ON u.resident_id = r.Resident_ID
                WHERE u.email = ?
            ");
            $stmt->execute([$email]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("UserAccount::getByEmail error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user by ID
     */
    public function getById($id) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM user_accounts WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("UserAccount::getById error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get user by resident ID
     */
    public function getByResidentId($resident_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM user_accounts WHERE resident_id = ?");
            $stmt->execute([$resident_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("UserAccount::getByResidentId error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create user account
     */
    public function create($resident_id, $email, $password) {
        try {
            if ($this->emailExists($email)) {
                throw new Exception("Email already registered");
            }

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Get resident information to populate additional fields
            $residentStmt = $this->pdo->prepare("
                SELECT Firstname, Lastname, Mobile_Number, dateCreated 
                FROM resident_information 
                WHERE Resident_ID = ?
            ");
            $residentStmt->execute([$resident_id]);
            $resident = $residentStmt->fetch(PDO::FETCH_ASSOC);

            $firstname = $resident ? $resident['Firstname'] : '';
            $lastname = $resident ? $resident['Lastname'] : '';
            $mobile_number = $resident ? $resident['Mobile_Number'] : '';
            $registration_date = $resident ? date('Y-m-d', strtotime($resident['dateCreated'])) : date('Y-m-d');

            $stmt = $this->pdo->prepare("
                INSERT INTO user_accounts (resident_id, email, password_hash, status, registration_date) 
                VALUES (?, ?, ?, 'pending', ?)
            ");
            
            $success = $stmt->execute([$resident_id, $email, $password_hash, $registration_date]);
            
            if ($success) {
                return $this->pdo->lastInsertId();
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("UserAccount::create error: " . $e->getMessage());
            throw new Exception("Failed to create user account: " . $e->getMessage());
        }
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email) {
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM user_accounts WHERE email = ?");
            $stmt->execute([$email]);
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log("UserAccount::emailExists error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update user status
     */
    public function updateStatus($user_id, $status) {
        try {
            $stmt = $this->pdo->prepare("UPDATE user_accounts SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            return $stmt->execute([$status, $user_id]);
        } catch (PDOException $e) {
            error_log("UserAccount::updateStatus error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update user role (admin/user)
     */
    public function updateRole($user_id, $role) {
        try {
            $normalizedRole = strtolower(trim($role));
            if (!in_array($normalizedRole, ['admin', 'user'], true)) {
                throw new InvalidArgumentException('Invalid role value');
            }

            $stmt = $this->pdo->prepare("UPDATE user_accounts SET role = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            return $stmt->execute([$normalizedRole, $user_id]);
        } catch (PDOException $e) {
            error_log("UserAccount::updateRole error: " . $e->getMessage());
            return false;
        } catch (InvalidArgumentException $e) {
            error_log("UserAccount::updateRole invalid argument: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete user account
     */
    public function delete($user_id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM user_accounts WHERE id = ?");
            $stmt->execute([$user_id]);
            return true;
        } catch (PDOException $e) {
            error_log("UserAccount::delete error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update profile completion status
     */
    public function updateProfileCompletion($resident_id, $is_completed) {
        try {
            // Note: This method is for future use if we add profile_completed field to user_accounts table
            // For now, we'll just return true as profile completion is tracked in the profile page logic
            return true;
        } catch (PDOException $e) {
            error_log("UserAccount::updateProfileCompletion error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update user password
     */
    public function updatePassword($user_id, $new_password) {
        try {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE user_accounts SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            return $stmt->execute([$password_hash, $user_id]);
        } catch (PDOException $e) {
            error_log("UserAccount::updatePassword error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Authenticate user
     */
    public function authenticate($email, $password) {
        try {
            $user = $this->getByEmail($email);
            if ($user && password_verify($password, $user['password_hash'])) {
                // Update last login
                $stmt = $this->pdo->prepare("UPDATE user_accounts SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$user['id']]);
                return $user;
            }
            return false;
        } catch (PDOException $e) {
            error_log("UserAccount::authenticate error: " . $e->getMessage());
            return false;
        }
    }
}
?>
