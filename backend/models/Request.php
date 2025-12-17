<?php
require_once 'BaseModel.php';

/**
 * Request Model - Manages certificate requests
 */
class Request extends BaseModel {
    protected $table = 'Request';
    protected $primaryKey = 'Request_ID';

    public function __construct($pdo) {
        parent::__construct($pdo);
    }
    
    /**
     * Create new certificate request
     */
    public function create($data) {
        $status = $data['status'] ?? 'pending';
        $handledBy = $data['handled_by'] ?? null;
        $declineReason = $data['decline_reason'] ?? null;

        if ($this->residentHasBlotterSuspectRecord($data['resident_id'] ?? null)) {
            $status = 'declined';
            $declineReason = $declineReason ?: $this->getBlotterSuspectDeclineReason();
            if (empty($handledBy)) {
                $handledBy = 'System Auto Decline';
            }
            $this->declineOpenRequestsForResident($data['resident_id'] ?? null, $handledBy, $declineReason);
        }

        $sql = "INSERT INTO Request 
                (Resident_ID, Certificate_ID, Business_ID, Date_Request, Handled_by, Purpose, Status, decline_reason) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([
                $data['resident_id'],
                $data['certificate_id'],
                $data['business_id'] ?? null,
                $data['date_request'] ?? date('Y-m-d H:i:s'),
                $handledBy,
                $data['purpose'] ?? null,
                $status,
                $declineReason
            ]);
            
            return $result ? $this->pdo->lastInsertId() : false;
        } catch (PDOException $e) {
            error_log("Error creating request: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all requests with resident and certificate info
     */
    public function getAllWithDetails($limit = 50, $offset = 0, $filters = []) {
        $whereClause = "WHERE (r.archived IS NULL OR r.archived = 0)";
        $params = [];
        
        if (!empty($filters['status'])) {
            $whereClause .= " AND r.Status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['certificate_id'])) {
            $whereClause .= " AND r.Certificate_ID = ?";
            $params[] = $filters['certificate_id'];
        }
        
        if (!empty($filters['certificate_type'])) {
            // Map old type names to certificate names
            $certName = $this->mapTypeToName($filters['certificate_type']);
            $whereClause .= " AND c.Name = ?";
            $params[] = $certName;
        }
        
        if (!empty($filters['search'])) {
            $whereClause .= " AND (res.Firstname LIKE ? OR res.Lastname LIKE ? OR r.Handled_by LIKE ? OR r.Purpose LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $sql = "SELECT 
                    r.*,
                    c.Name as certificate_name,
                    c.Description as certificate_description,
                    res.Firstname,
                    res.Lastname,
                    res.Middlename,
                    res.Email,
                    res.Mobile_Number,
                    res.Civil_Status,
                    res.Birthdate,
                    res.Purok_Name,
                    res.Citizenship,
                    res.Sex,
                    CONCAT_WS(' ', res.Firstname,
                        NULLIF(res.Middlename, ''),
                        res.Lastname,
                        NULLIF(res.Suffix, '')
                    ) AS full_name,
                    biz.Business_ID,
                    biz.Business_Name,
                    biz.Business_Type,
                    biz.Business_Address,
                    biz.Business_Description
                FROM Request r
                LEFT JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                LEFT JOIN resident_information res ON r.Resident_ID = res.Resident_ID
                LEFT JOIN resident_businesses biz ON biz.Business_ID = r.Business_ID
                $whereClause 
                ORDER BY r.Date_Request DESC 
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching requests: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get request count with filters
     */
    public function getCount($filters = []) {
        $whereClause = "WHERE (r.archived IS NULL OR r.archived = 0)";
        $params = [];
        
        if (!empty($filters['status'])) {
            $whereClause .= " AND r.Status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['certificate_id'])) {
            $whereClause .= " AND r.Certificate_ID = ?";
            $params[] = $filters['certificate_id'];
        }
        
        if (!empty($filters['certificate_type'])) {
            $certName = $this->mapTypeToName($filters['certificate_type']);
            $whereClause .= " AND c.Name = ?";
            $params[] = $certName;
        }
        
        if (!empty($filters['search'])) {
            $whereClause .= " AND (res.Firstname LIKE ? OR res.Lastname LIKE ? OR r.Handled_by LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $sql = "SELECT COUNT(*) 
                FROM Request r 
                LEFT JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                LEFT JOIN resident_information res ON r.Resident_ID = res.Resident_ID 
                $whereClause";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error counting requests: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get request by ID with details
     */
    public function getByIdWithDetails($id) {
        $sql = "SELECT 
                    r.*,
                    c.Name as certificate_name,
                    c.Description as certificate_description,
                    res.Firstname,
                    res.Lastname,
                    res.Middlename,
                    res.Email,
                    res.Mobile_Number,
                    res.Civil_Status,
                    res.Birthdate,
                    res.Purok_Name,
                    res.Citizenship,
                    res.Sex,
                    CONCAT_WS(' ', res.Firstname,
                        NULLIF(res.Middlename, ''),
                        res.Lastname,
                        NULLIF(res.Suffix, '')
                    ) AS full_name,
                    biz.Business_ID,
                    biz.Business_Name,
                    biz.Business_Type,
                    biz.Business_Address,
                    biz.Business_Description
                FROM Request r
                LEFT JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                LEFT JOIN resident_information res ON r.Resident_ID = res.Resident_ID
                LEFT JOIN resident_businesses biz ON biz.Business_ID = r.Business_ID
                WHERE r.Request_ID = ?";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching request: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update request status
     */
    public function updateStatus($id, $status, $handledBy = null, $notes = null) {
        // If no handler provided, preserve existing Handled_by value
        if ($handledBy === null || $handledBy === '') {
            try {
                $stmtExisting = $this->pdo->prepare("SELECT Handled_by FROM Request WHERE Request_ID = ?");
                $stmtExisting->execute([$id]);
                $existingHandler = $stmtExisting->fetchColumn();
                $handledBy = $existingHandler; // may still be null for legacy rows
            } catch (PDOException $e) {
                error_log("Error fetching existing handler: " . $e->getMessage());
                // fall through with null handler rather than breaking the status update
            }
        }

        $sql = "UPDATE Request SET 
                Status = ?, 
                Handled_by = ?,
                completed_at = ?,
                decline_reason = ?,
                updated_at = CURRENT_TIMESTAMP 
                WHERE Request_ID = ?";
        
        $completedAt = null;
        
        if ($status === 'completed') {
            $completedAt = date('Y-m-d H:i:s');
        }
        $declineReason = null;
        if ($status === 'declined') {
            $declineReason = $notes ?? 'No reason provided';
        }
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $status,
                $handledBy,
                $completedAt,
                $declineReason,
                $id
            ]);
        } catch (PDOException $e) {
            error_log("Error updating request status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get statistics
     */
    public function getStatistics() {
        $sql = "SELECT 
                    COUNT(*) as total_requests,
                    SUM(CASE WHEN Status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
                    SUM(CASE WHEN Status = 'approved' THEN 1 ELSE 0 END) as approved_requests,
                    SUM(CASE WHEN Status = 'declined' THEN 1 ELSE 0 END) as declined_requests,
                    SUM(CASE WHEN Status = 'completed' THEN 1 ELSE 0 END) as completed_requests
                FROM Request";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching statistics: " . $e->getMessage());
            return [];
        }
    }

    public function autoDeclineResidents(array $residentIds, $handledBy = 'System Auto Decline', $reason = null) {
        $residentIds = array_values(array_filter(array_map('intval', $residentIds), fn($id) => $id > 0));
        if (empty($residentIds)) {
            return 0;
        }

        $reason = $reason ?: $this->getBlotterSuspectDeclineReason();
        $placeholders = implode(',', array_fill(0, count($residentIds), '?'));

        $sql = "UPDATE Request
                SET Status = 'declined',
                    decline_reason = ?,
                    Handled_by = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE Resident_ID IN ($placeholders)
                  AND Status IN ('pending','approved')";

        try {
            $stmt = $this->pdo->prepare($sql);
            $params = array_merge([$reason, $handledBy], $residentIds);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log('Error auto-declining requests for suspects: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Map old certificate type to new certificate name
     */
    private function mapTypeToName($type) {
        $map = [
            'clearance' => 'Barangay Clearance',
            'permit' => 'Business Permit',
            'indigency' => 'Certificate of Indigency',
            'residency' => 'Certificate of Residency'
        ];
        
        return $map[$type] ?? 'Barangay Clearance';
    }
    
    /**
     * Map certificate name to old type (for backward compatibility)
     */
    public static function mapNameToType($name) {
        $map = [
            'Barangay Clearance' => 'clearance',
            'Business Permit' => 'permit',
            'Certificate of Indigency' => 'indigency',
            'Certificate of Residency' => 'residency'
        ];
        
        return $map[$name] ?? strtolower(str_replace(' ', '_', $name));
    }
}
?>
