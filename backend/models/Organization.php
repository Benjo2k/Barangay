<?php
require_once 'BaseModel.php';

class Organization extends BaseModel {
    protected $table = 'organization';
    protected $primaryKey = 'Organization_ID';

    public function __construct($pdo) {
        parent::__construct($pdo);
    }

    /**
     * Create a new organization
     */
    public function create($data) {
        $sql = "INSERT INTO organization (Name, Status, Contact_Info, Resident_ID) VALUES (?, ?, ?, ?)";
        try {
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([
                $data['name'],
                $data['status'] ?? 'Active',
                $data['contact_info'] ?? null,
                !empty($data['resident_id']) ? $data['resident_id'] : null
            ]);
            
            if ($result) {
                return $this->pdo->lastInsertId();
            }
            return false;
        } catch (PDOException $e) {
            error_log('Error creating organization: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all organizations with details (joins with org and resident tables)
     */
    public function getAllWithDetails($limit = 100, $offset = 0) {
        $sql = "
            SELECT 
                o.Organization_ID, 
                o.Name AS OrganizationName, 
                o.Status, 
                o.Contact_Info, 
                o.dateCreated,
                o.Resident_ID,
                CASE 
                    WHEN r.Resident_ID IS NOT NULL 
                    THEN CONCAT(r.Firstname, ' ', COALESCE(r.Middlename, ''), ' ', r.Lastname)
                    ELSE NULL 
                END AS LeaderName,
                COUNT(om.Member_ID) as MemberCount,
                COUNT(CASE WHEN om.Status = 'Active' THEN 1 END) as ActiveMembers
            FROM organization o
            LEFT JOIN resident_information r ON o.Resident_ID = r.Resident_ID
            LEFT JOIN organization_members om ON o.Organization_ID = om.Organization_ID
            GROUP BY o.Organization_ID, o.Name, o.Status, o.Contact_Info, o.dateCreated, o.Resident_ID, r.Resident_ID
            ORDER BY o.Name
            LIMIT :limit OFFSET :offset
        ";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Error getting organizations with details: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get total count of organizations
     */
    public function getTotalCount() {
        try {
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM organization");
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Error getting organization count: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Find organization by ID with full details
     */
    public function findById($id) {
        $sql = "
            SELECT 
                o.Organization_ID, 
                o.Name, 
                o.Status, 
                o.Contact_Info, 
                o.dateCreated,
                o.Resident_ID,
                CASE 
                    WHEN r.Resident_ID IS NOT NULL 
                    THEN CONCAT(r.Firstname, ' ', COALESCE(r.Middlename, ''), ' ', r.Lastname)
                    ELSE NULL 
                END AS LeaderName,
                r.Mobile_Number as LeaderContact,
                r.Email as LeaderEmail
            FROM organization o
            LEFT JOIN resident_information r ON o.Resident_ID = r.Resident_ID
            WHERE o.Organization_ID = :id
        ";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Error finding organization by ID: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update organization
     */
    public function update($id, $data) {
        $sql = "UPDATE organization SET Name = ?, Status = ?, Contact_Info = ?, Resident_ID = ? WHERE Organization_ID = ?";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['name'],
                $data['status'] ?? 'Active',
                $data['contact_info'] ?? null,
                !empty($data['resident_id']) ? $data['resident_id'] : null,
                $id
            ]);
        } catch (PDOException $e) {
            error_log('Error updating organization: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete organization
     */
    public function delete($id) {
        $sql = "DELETE FROM organization WHERE Organization_ID = ?";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log('Error deleting organization: ' . $e->getMessage());
            return false;
        }
    }



    /**
     * Get organization statistics
     */
    public function getStatistics() {
        try {
            $sql = "
                SELECT 
                    COUNT(*) as total_organizations,
                    SUM(CASE WHEN Status = 'Active' THEN 1 ELSE 0 END) as active_organizations,
                    SUM(CASE WHEN Status = 'Inactive' THEN 1 ELSE 0 END) as inactive_organizations,
                    SUM(CASE WHEN Resident_ID IS NOT NULL THEN 1 ELSE 0 END) as organizations_with_leaders
                FROM organization
            ";
            $stmt = $this->pdo->query($sql);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Error getting organization statistics: ' . $e->getMessage());
            return [
                'total_organizations' => 0,
                'active_organizations' => 0,
                'inactive_organizations' => 0,
                'organizations_with_leaders' => 0
            ];
        }
    }

    /**
     * Search organizations
     */
    public function search($searchTerm, $limit = 50) {
        $sql = "
            SELECT 
                o.Organization_ID, 
                o.Name AS OrganizationName, 
                o.Status, 
                o.Contact_Info, 
                CASE 
                    WHEN r.Resident_ID IS NOT NULL 
                    THEN CONCAT(r.Firstname, ' ', COALESCE(r.Middlename, ''), ' ', r.Lastname)
                    ELSE NULL 
                END AS LeaderName
            FROM organization o
            LEFT JOIN resident_information r ON o.Resident_ID = r.Resident_ID
            WHERE o.Name LIKE ? OR o.Contact_Info LIKE ?
            ORDER BY o.Name
            LIMIT ?
        ";
        
        try {
            $searchPattern = '%' . $searchTerm . '%';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$searchPattern, $searchPattern, $limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Error searching organizations: ' . $e->getMessage());
            return [];
        }
    }
}
?>
