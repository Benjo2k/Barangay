<?php
require_once 'BaseModel.php';

class CertificateRequest extends BaseModel {
    protected $table = 'Request';
    protected $primaryKey = 'Request_ID';
    private $lastCreateMetadata = [
        'status' => null,
        'auto_declined' => false,
        'decline_reason' => null
    ];

    public function getLastCreateMetadata() {
        return $this->lastCreateMetadata;
    }

    public function create($data) {
        // Get certificate ID from name
        $certId = $this->getCertificateId($data['certificate_type']);
        if (!$certId) {
            error_log("Certificate type not found: " . $data['certificate_type']);
            return false;
        }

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
            $this->lastCreateMetadata = [
                'status' => $status,
                'auto_declined' => true,
                'decline_reason' => $declineReason
            ];
        } else {
            $this->lastCreateMetadata = [
                'status' => $status,
                'auto_declined' => false,
                'decline_reason' => null
            ];
        }

        $sql = "INSERT INTO Request
                (Resident_ID, Certificate_ID, Business_ID, Date_Request, Handled_by, Purpose,
                 Status, decline_reason)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['resident_id'],
                $certId,
                $data['business_id'] ?? null,
                $data['date_request'] ?? date('Y-m-d H:i:s'),
                $handledBy,
                $data['purpose'] ?? null,
                $status,
                $declineReason
            ]) ? $this->pdo->lastInsertId() : false;
        } catch (PDOException $e) {
            error_log("Error creating certificate request: " . $e->getMessage());
            return false;
        }
    }

    public function getAllWithResident($limit = 50, $offset = 0, $filters = []) {
        $whereClause = "WHERE r.archived = 0";
        $params = [];

        if (!empty($filters['status'])) {
            $whereClause .= " AND r.Status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['certificate_type'])) {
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
                INNER JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                LEFT JOIN resident_information res ON r.Resident_ID = res.Resident_ID
                LEFT JOIN resident_businesses biz ON biz.Business_ID = r.Business_ID
                $whereClause ORDER BY r.Date_Request DESC LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching certificate requests: " . $e->getMessage());
            return [];
        }
    }

    public function getCount($filters = []) {
        $whereClause = "WHERE r.archived = 0";
        $params = [];

        if (!empty($filters['status'])) {
            $whereClause .= " AND r.Status = ?";
            $params[] = $filters['status'];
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
                INNER JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                LEFT JOIN resident_information res ON r.Resident_ID = res.Resident_ID
                $whereClause";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error counting certificate requests: " . $e->getMessage());
            return 0;
        }
    }

    public function getByIdWithResident($id) {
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
            error_log("Error fetching certificate request: " . $e->getMessage());
            return false;
        }
    }

    public function updateStatus($id, $status, $adminUser = null, $notes = null) {
        // If no explicit handler passed (e.g., during PDF completion), preserve existing handler
        if ($adminUser === null || $adminUser === '') {
            try {
                $stmtExisting = $this->pdo->prepare("SELECT Handled_by FROM Request WHERE Request_ID = ?");
                $stmtExisting->execute([$id]);
                $existingHandler = $stmtExisting->fetchColumn();
                $adminUser = $existingHandler; // may remain null for old rows
            } catch (PDOException $e) {
                error_log("Error fetching existing handler (CertificateRequest): " . $e->getMessage());
                // continue with null handler rather than failing the status update
            }
        }

        $sql = "UPDATE Request SET
                Status = ?,
                Handled_by = ?,
                completed_at = ?,
                updated_at = CURRENT_TIMESTAMP
                WHERE Request_ID = ?";

        $completedAt = null;

        if ($status === 'completed') {
            $completedAt = date('Y-m-d H:i:s');
        }

        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $status,
                $adminUser,
                $completedAt,
                $id
            ]);
        } catch (PDOException $e) {
            error_log("Error updating certificate request status: " . $e->getMessage());
            return false;
        }
    }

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
            error_log("Error fetching certificate statistics: " . $e->getMessage());
            return [];
        }
    }

    public function getTodayTransactions($limit = 20) {
        $limit = max(1, (int)$limit);

        $sql = "SELECT
                    r.Request_ID,
                    r.Resident_ID,
                    r.Certificate_ID,
                    r.Business_ID,
                    r.Date_Request,
                    r.dateCreated,
                    r.Status,
                    r.Purpose,
                    CONCAT_WS(' ', res.Firstname,
                        NULLIF(res.Middlename, ''),
                        res.Lastname,
                        NULLIF(res.Suffix, '')
                    ) AS full_name,
                    r.Handled_by,
                    c.Name as certificate_name,
                    res.Firstname,
                    res.Middlename,
                    res.Lastname,
                    biz.Business_Name
                FROM Request r
                LEFT JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                LEFT JOIN resident_information res ON r.Resident_ID = res.Resident_ID
                LEFT JOIN resident_businesses biz ON biz.Business_ID = r.Business_ID
                WHERE DATE(r.Date_Request) = CURDATE()
                ORDER BY r.Date_Request DESC
                LIMIT :limit";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching today's certificate transactions: " . $e->getMessage());
            return [];
        }
    }

    public function getMonthlyCountsByType($months = 12) {
        $months = max(1, (int)$months);
        $referenceDate = new DateTime('first day of this month');
        $referenceDate->modify('-' . ($months - 1) . ' months');
        $startDate = $referenceDate->format('Y-m-01 00:00:00');

        $sql = "SELECT
                    c.Name as certificate_name,
                    YEAR(r.Date_Request) as year,
                    MONTH(r.Date_Request) as month,
                    COUNT(*) as request_count
                FROM Request r
                INNER JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                WHERE r.Date_Request >= :start_date
                GROUP BY c.Name, YEAR(r.Date_Request), MONTH(r.Date_Request)
                ORDER BY YEAR(r.Date_Request) DESC, MONTH(r.Date_Request) DESC";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['start_date' => $startDate]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching monthly certificate counts: " . $e->getMessage());
            return [];
        }
    }

    private function getCertificateId($certificateType) {
        $certName = $this->mapTypeToName($certificateType);
        $sql = "SELECT Certificate_ID FROM Certificate WHERE Name = ? LIMIT 1";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$certName]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error getting certificate ID: " . $e->getMessage());
            return false;
        }
    }

    private function mapTypeToName($type) {
        $map = [
            'clearance' => 'Barangay Clearance',
            'permit' => 'Business Permit',
            'indigency' => 'Certificate of Indigency',
            'residency' => 'Certificate of Residency'
        ];

        return $map[$type] ?? 'Barangay Clearance';
    }

    public static function mapNameToType($name) {
        $map = [
            'Barangay Clearance' => 'clearance',
            'Business Permit' => 'permit',
            'Certificate of Indigency' => 'indigency',
            'Certificate of Residency' => 'residency'
        ];

        return $map[$name] ?? strtolower(str_replace(' ', '_', $name));
    }

    public function getResidentRequests($residentId, $limit = 10, $offset = 0, $filters = []) {
        $sql = "SELECT 
                    r.*,
                    c.Name as certificate_name,
                    c.Description as certificate_description,
                    res.Firstname,
                    res.Middlename,
                    res.Lastname,
                    res.Suffix,
                    res.Birthdate,
                    res.Civil_Status,
                    res.Purok_Name,
                    biz.Business_ID,
                    biz.Business_Name,
                    biz.Business_Type,
                    biz.Business_Address,
                    biz.Business_Description
                FROM Request r
                LEFT JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                LEFT JOIN resident_information res ON r.Resident_ID = res.Resident_ID
                LEFT JOIN resident_businesses biz ON biz.Business_ID = r.Business_ID
                WHERE r.Resident_ID = :resident_id AND r.Status != 'cancelled'";

        $params = ['resident_id' => $residentId];

        if (!empty($filters['status'])) {
            $sql .= " AND r.Status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['certificate_type'])) {
            $sql .= " AND c.Name = :certificate_name";
            $params['certificate_name'] = $this->mapTypeToName($filters['certificate_type']);
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (r.Purpose LIKE :search OR COALESCE(r.Handled_by, '') LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $sql .= " ORDER BY r.Date_Request DESC LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getResidentRequestsCount($residentId, $filters = []) {
        $sql = "SELECT COUNT(*)
                FROM Request r
                LEFT JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                WHERE r.Resident_ID = :resident_id AND r.Status != 'cancelled'";

        $params = ['resident_id' => $residentId];

        if (!empty($filters['status'])) {
            $sql .= " AND r.Status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['certificate_type'])) {
            $sql .= " AND c.Name = :certificate_name";
            $params['certificate_name'] = $this->mapTypeToName($filters['certificate_type']);
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (r.Purpose LIKE :search OR COALESCE(r.Handled_by, '') LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function getResidentStatistics($residentId) {
        $sql = "SELECT 
                    COUNT(*) as total_applications,
                    SUM(CASE WHEN Status = 'pending' THEN 1 ELSE 0 END) as pending_applications,
                    SUM(CASE WHEN Status = 'approved' THEN 1 ELSE 0 END) as approved_applications,
                    SUM(CASE WHEN Status = 'declined' THEN 1 ELSE 0 END) as declined_applications,
                    SUM(CASE WHEN Status = 'completed' THEN 1 ELSE 0 END) as completed_applications
                FROM Request 
                WHERE Resident_ID = :resident_id AND Status != 'cancelled'";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['resident_id' => $residentId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function archiveRequest($id, $adminUser = null) {
        $sql = "UPDATE Request SET 
                archived = 1,
                updated_at = CURRENT_TIMESTAMP
                WHERE Request_ID = ?";

        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Error archiving certificate request: " . $e->getMessage());
            return false;
        }
    }

    public function unarchiveRequest($id, $adminUser = null) {
        $sql = "UPDATE Request SET 
                archived = 0,
                updated_at = CURRENT_TIMESTAMP
                WHERE Request_ID = ?";

        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Error unarchiving certificate request: " . $e->getMessage());
            return false;
        }
    }

    public function getArchivedRequests($limit = 50, $offset = 0, $filters = []) {
        $whereClause = "WHERE r.archived = 1";
        $params = [];

        if (!empty($filters['status'])) {
            $whereClause .= " AND r.Status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['certificate_type'])) {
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
                INNER JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                LEFT JOIN resident_information res ON r.Resident_ID = res.Resident_ID
                LEFT JOIN resident_businesses biz ON biz.Business_ID = r.Business_ID
                $whereClause ORDER BY r.Date_Request DESC LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching archived certificate requests: " . $e->getMessage());
            return [];
        }
    }

    public function getArchivedCount($filters = []) {
        $whereClause = "WHERE r.archived = 1";
        $params = [];

        if (!empty($filters['status'])) {
            $whereClause .= " AND r.Status = ?";
            $params[] = $filters['status'];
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
                INNER JOIN Certificate c ON r.Certificate_ID = c.Certificate_ID
                LEFT JOIN resident_information res ON r.Resident_ID = res.Resident_ID
                $whereClause";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error counting archived certificate requests: " . $e->getMessage());
            return 0;
        }
    }
}
