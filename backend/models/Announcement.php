<?php
require_once 'BaseModel.php';

class Announcement extends BaseModel {
    protected $table = 'announcements';
    protected $primaryKey = 'Announcement_ID';

    public function __construct($pdo) {
        parent::__construct($pdo);
    }

    public function createAnnouncement($data) {
        $sql = "INSERT INTO announcements (Title, Content, image, Type, datePosted, Official_ID) 
                VALUES (:title, :content, :image, :type, :datePosted, :official_id)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':title' => $data['title'],
            ':content' => $data['content'],
            ':image' => $data['image'] ?? null,
            ':type' => $data['type'] ?? 'announcement',
            ':datePosted' => $data['datePosted'] ?? date('Y-m-d H:i:s'),
            ':official_id' => $data['official_id']
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function listAnnouncements($filters = []) {
        $conditions = [];
        $params = [];
        
        if (!empty($filters['q'])) {
            $conditions[] = '(a.Title LIKE :q OR a.Content LIKE :q)';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        
        if (!empty($filters['official_id'])) {
            $conditions[] = 'a.Official_ID = :official_id';
            $params[':official_id'] = $filters['official_id'];
        }
        
        if (!empty($filters['type'])) {
            $conditions[] = 'a.Type = :type';
            $params[':type'] = $filters['type'];
        }
        
        if (!empty($filters['from'])) {
            $conditions[] = 'DATE(a.datePosted) >= :from';
            $params[':from'] = $filters['from'];
        }
        
        if (!empty($filters['to'])) {
            $conditions[] = 'DATE(a.datePosted) <= :to';
            $params[':to'] = $filters['to'];
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $orderBy = 'ORDER BY a.datePosted DESC';
        
        $limit = '';
        if (!empty($filters['limit'])) {
            $limit = 'LIMIT ' . (int)$filters['limit'];
            if (!empty($filters['offset'])) {
                $limit .= ' OFFSET ' . (int)$filters['offset'];
            }
        }

        $sql = "SELECT a.*, 
                COALESCE(o.fullname, 'Unknown Official') as officialFullName,
                COALESCE(o.position, 'Barangay Official') as officialPosition
                FROM announcements a 
                LEFT JOIN barangay_officials o ON a.Official_ID = o.id 
                {$whereClause} {$orderBy} {$limit}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAnnouncement($id) {
        $sql = "SELECT a.*, 
                COALESCE(o.fullname, 'Unknown Official') as officialFullName,
                COALESCE(o.position, 'Barangay Official') as officialPosition
                FROM announcements a 
                LEFT JOIN barangay_officials o ON a.Official_ID = o.id 
                WHERE a.Announcement_ID = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateAnnouncement($id, $data) {
        // Check if image is being updated
        if (isset($data['image'])) {
            $sql = "UPDATE announcements 
                    SET Title = :title, Content = :content, image = :image, Type = :type, Official_ID = :official_id 
                    WHERE Announcement_ID = :id";
            
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                ':id' => $id,
                ':title' => $data['title'],
                ':content' => $data['content'],
                ':image' => $data['image'],
                ':type' => $data['type'] ?? 'announcement',
                ':official_id' => $data['official_id']
            ]);
        } else {
            $sql = "UPDATE announcements 
                    SET Title = :title, Content = :content, Type = :type, Official_ID = :official_id 
                    WHERE Announcement_ID = :id";
            
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                ':id' => $id,
                ':title' => $data['title'],
                ':content' => $data['content'],
                ':type' => $data['type'] ?? 'announcement',
                ':official_id' => $data['official_id']
            ]);
        }
    }

    public function deleteAnnouncement($id) {
        // Get announcement data to delete associated image
        $announcement = $this->getAnnouncement($id);
        
        $sql = "DELETE FROM announcements WHERE Announcement_ID = :id";
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute([':id' => $id]);
        
        // Delete associated image if announcement was deleted successfully
        if ($result && $announcement && !empty($announcement['image'])) {
            require_once dirname(__DIR__) . '/functions/image_upload.php';
            $imageHandler = new ImageUploadHandler();
            $imageHandler->deleteAnnouncementImage($announcement['image']);
        }
        
        return $result;
    }

    public function getPublicAnnouncements($limit = 10) {
        try {
            // First check if Type column exists
            $checkTypeColumn = $this->pdo->query("SHOW COLUMNS FROM announcements LIKE 'Type'");
            $hasTypeColumn = $checkTypeColumn->rowCount() > 0;
            
            // Check if barangay_officials table exists and get its structure
            $hasOfficialsTable = false;
            $officialFields = [];
            try {
                $stmt = $this->pdo->query("SHOW TABLES LIKE 'barangay_officials'");
                if ($stmt->rowCount() > 0) {
                    $hasOfficialsTable = true;
                    // Get column names
                    $stmt = $this->pdo->query("DESCRIBE barangay_officials");
                    $officialFields = $stmt->fetchAll(PDO::FETCH_COLUMN);
                }
            } catch (PDOException $e) {
                error_log("Error checking barangay_officials table: " . $e->getMessage());
            }
            
            if ($hasTypeColumn && $hasOfficialsTable) {
                $sql = "SELECT a.*, 
                        COALESCE(o.fullname, 'Unknown Official') as officialFullName,
                        COALESCE(o.position, 'Barangay Official') as officialPosition
                        FROM announcements a 
                        LEFT JOIN barangay_officials o ON a.Official_ID = o.id 
                        ORDER BY a.datePosted DESC 
                        LIMIT :limit";
            } else if ($hasTypeColumn && !$hasOfficialsTable) {
                $sql = "SELECT a.*,
                        'Unknown Official' as officialFullName,
                        'Barangay Official' as officialPosition
                        FROM announcements a 
                        ORDER BY a.datePosted DESC 
                        LIMIT :limit";
            } else if (!$hasTypeColumn && $hasOfficialsTable) {
                // Fallback query without Type column but with officials
                $sql = "SELECT a.Announcement_ID, a.Title, a.Content, a.datePosted, a.Official_ID,
                        'announcement' as Type,
                        COALESCE(o.fullname, 'Unknown Official') as officialFullName,
                        COALESCE(o.position, 'Barangay Official') as officialPosition
                        FROM announcements a 
                        LEFT JOIN barangay_officials o ON a.Official_ID = o.id 
                        ORDER BY a.datePosted DESC 
                        LIMIT :limit";
            } else {
                // Fallback query without Type column and without officials table
                $sql = "SELECT a.Announcement_ID, a.Title, a.Content, a.datePosted, a.Official_ID,
                        'announcement' as Type,
                        'Unknown Official' as officialFullName,
                        'Barangay Official' as officialPosition
                        FROM announcements a 
                        ORDER BY a.datePosted DESC 
                        LIMIT :limit";
            }
            
            error_log("Executing query: " . $sql . " with limit: " . $limit);
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("Query returned " . count($result) . " rows");
            return $result;
        } catch (PDOException $e) {
            error_log("Database error in getPublicAnnouncements: " . $e->getMessage());
            return [];
        }
    }

    public function getRecentAnnouncements($limit = 5) {
        $sql = "SELECT a.*, 
                COALESCE(o.fullname, 'Unknown Official') as officialFullName,
                COALESCE(o.position, 'Barangay Official') as officialPosition
                FROM announcements a 
                LEFT JOIN barangay_officials o ON a.Official_ID = o.id 
                ORDER BY a.datePosted DESC 
                LIMIT :limit";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAnnouncementStats() {
        $sql = "SELECT 
                    COUNT(*) as total,
                    COUNT(CASE WHEN DATE(datePosted) = CURDATE() THEN 1 END) as today,
                    COUNT(CASE WHEN DATE(datePosted) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as this_week,
                    COUNT(CASE WHEN DATE(datePosted) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) as this_month
                FROM announcements";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getOfficialsList() {
        $sql = "SELECT id as Official_ID, fullname as fullName, position as officialPosition 
                FROM barangay_officials 
                WHERE status = 'Active'
                ORDER BY position, fullname";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
