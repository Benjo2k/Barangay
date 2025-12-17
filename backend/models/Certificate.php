<?php
require_once 'BaseModel.php';

/**
 * Certificate Model - Manages certificate types
 */
class Certificate extends BaseModel {
    protected $table = 'Certificate';
    protected $primaryKey = 'Certificate_ID';

    public function __construct($pdo) {
        parent::__construct($pdo);
    }
    
    /**
     * Get all certificate types
     */
    public function getAll() {
        $sql = "SELECT * FROM Certificate ORDER BY Name ASC";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching certificates: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get certificate by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM Certificate WHERE Certificate_ID = ?";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching certificate: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get certificate by name
     */
    public function getByName($name) {
        $sql = "SELECT * FROM Certificate WHERE Name = ?";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$name]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching certificate by name: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create new certificate type
     */
    public function create($data) {
        $sql = "INSERT INTO Certificate (Name, Description) VALUES (?, ?)";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([
                $data['name'],
                $data['description'] ?? null
            ]);
            
            return $result ? $this->pdo->lastInsertId() : false;
        } catch (PDOException $e) {
            error_log("Error creating certificate: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update certificate type
     */
    public function update($id, $data) {
        $sql = "UPDATE Certificate SET Name = ?, Description = ? WHERE Certificate_ID = ?";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['name'],
                $data['description'] ?? null,
                $id
            ]);
        } catch (PDOException $e) {
            error_log("Error updating certificate: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete certificate type (only if no requests reference it)
     */
    public function delete($id) {
        // Check if any requests use this certificate
        $checkSql = "SELECT COUNT(*) FROM Request WHERE Certificate_ID = ?";
        $stmt = $this->pdo->prepare($checkSql);
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            return ['success' => false, 'message' => 'Cannot delete certificate type that has existing requests'];
        }
        
        $sql = "DELETE FROM Certificate WHERE Certificate_ID = ?";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Error deleting certificate: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get certificate types with request counts
     */
    public function getAllWithCounts() {
        $sql = "SELECT 
                    c.*,
                    COUNT(r.Request_ID) as request_count,
                    SUM(CASE WHEN r.Status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN r.Status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                    SUM(CASE WHEN r.Status = 'completed' THEN 1 ELSE 0 END) as completed_count
                FROM Certificate c
                LEFT JOIN Request r ON c.Certificate_ID = r.Certificate_ID
                GROUP BY c.Certificate_ID
                ORDER BY c.Name ASC";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching certificates with counts: " . $e->getMessage());
            return [];
        }
    }
}
?>
