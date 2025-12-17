<?php
class UserAccountNew {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Get all user accounts for admin management
     */
    public function getAllAccounts($limit = 50, $offset = 0, $search = '', $status = '', $registeredFrom = '', $registeredTo = '') {
        try {
            $conditions = [];
            $params = [];

            if (!empty($search)) {
                $conditions[] = "(firstname LIKE ? OR lastname LIKE ? OR email LIKE ?)";
                $searchTerm = "%$search%";
                $params = [$searchTerm, $searchTerm, $searchTerm];
            }

            if (!empty($status)) {
                $conditions[] = "status = ?";
                $params[] = $status;
            }

            if (!empty($registeredFrom)) {
                $conditions[] = "DATE(created_at) >= ?";
                $params[] = $registeredFrom;
            }

            if (!empty($registeredTo)) {
                $conditions[] = "DATE(created_at) <= ?";
                $params[] = $registeredTo;
            }

            $searchCondition = '';
            if (!empty($conditions)) {
                $searchCondition = "WHERE " . implode(' AND ', $conditions);
            }

            $stmt = $this->pdo->prepare("
                SELECT id, email, firstname, middlename, lastname, suffix,
                       sex, birthdate, mobile_number, purok_name,
                       citizenship, religion, civil_status, voter_status,
                       status, email_verified, profile_completed,
                       created_at, updated_at, last_login
                FROM user_accounts_new
                $searchCondition
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?
            ");
            
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("UserAccountNew::getAllAccounts error: " . $e->getMessage());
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
                $conditions[] = "(firstname LIKE ? OR lastname LIKE ? OR email LIKE ?)";
                $searchTerm = "%$search%";
                $params = [$searchTerm, $searchTerm, $searchTerm];
            }

            if (!empty($status)) {
                $conditions[] = "status = ?";
                $params[] = $status;
            }

            if (!empty($registeredFrom)) {
                $conditions[] = "DATE(created_at) >= ?";
                $params[] = $registeredFrom;
            }

            if (!empty($registeredTo)) {
                $conditions[] = "DATE(created_at) <= ?";
                $params[] = $registeredTo;
            }

            $searchCondition = '';
            if (!empty($conditions)) {
                $searchCondition = "WHERE " . implode(' AND ', $conditions);
            }

            $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM user_accounts_new $searchCondition");
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("UserAccountNew::countAccounts error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get user by email
     */
    public function getByEmail($email) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM user_accounts_new WHERE email = ?");
            $stmt->execute([$email]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("UserAccountNew::getByEmail error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update user account
     */
    public function update($id, $data) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE user_accounts_new 
                SET firstname = ?, middlename = ?, lastname = ?, suffix = ?,
                    sex = ?, birthdate = ?, mobile_number = ?, purok_name = ?,
                    citizenship = ?, religion = ?, civil_status = ?, voter_status = ?,
                    profile_completed = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            
            // Check if profile is complete
            $profileCompleted = !empty($data['middlename']) && 
                               !empty($data['civil_status']) && 
                               !empty($data['purok_name']) &&
                               !empty($data['religion']);
            
            return $stmt->execute([
                $data['firstname'],
                $data['middlename'] ?? '',
                $data['lastname'],
                $data['suffix'] ?? '',
                $data['sex'],
                $data['birthdate'],
                $data['mobile_number'],
                $data['purok_name'] ?? '',
                $data['citizenship'] ?? 'Filipino',
                $data['religion'] ?? '',
                $data['civil_status'] ?? 'Single',
                $data['voter_status'] ?? 'No',
                $profileCompleted ? 1 : 0,
                $id
            ]);
        } catch (PDOException $e) {
            error_log("UserAccountNew::update error: " . $e->getMessage());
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
                $stmt = $this->pdo->prepare("UPDATE user_accounts_new SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$user['id']]);
                return $user;
            }
            return false;
        } catch (PDOException $e) {
            error_log("UserAccountNew::authenticate error: " . $e->getMessage());
            return false;
        }
    }
}
?>
