<?php
/**
 * Base Model Class
 */
class BaseModel {
    protected $pdo;
    protected $table;
    protected $primaryKey = 'id';
    protected const BLOCKING_BLOTTER_STATUSES = ['pending', 'under investigation'];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function findById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function findAll($limit = null, $offset = 0) {
        $sql = "SELECT * FROM {$this->table} ORDER BY dateCreated DESC";
        if ($limit !== null) {
            // Ensure numeric values to prevent any possibility of SQL injection
            $limit = (int) $limit;
            $offset = (int) $offset;
            if ($limit > 0) {
                $sql .= " LIMIT $limit OFFSET $offset";
            }
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function count() {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM {$this->table}");
        return $stmt->fetchColumn();
    }
    
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Check if resident is tagged as a suspect in any blotter case.
     */
    protected function residentHasBlotterSuspectRecord($residentId) {
        if (empty($residentId)) {
            return false;
        }

        try {
            $blockingStatuses = $this->getBlockingBlotterStatuses();
            if (empty($blockingStatuses)) {
                return false;
            }

            $statusPlaceholders = [];
            $params = ['resident_id' => $residentId];
            foreach ($blockingStatuses as $index => $status) {
                $key = ':status_' . $index;
                $statusPlaceholders[] = $key;
                $params[$key] = strtolower($status);
            }

            $statusClause = implode(',', $statusPlaceholders);
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*)
                FROM blotter_reference br
                INNER JOIN blotters b ON b.Blotter_ID = br.Blotter_ID
                WHERE br.Resident_ID = :resident_id
                  AND LOWER(br.Role) = 'suspect'
                  AND LOWER(b.status) IN ($statusClause)
            ");
            $stmt->execute($params);
            return (int)$stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log('Error checking blotter suspect record: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * List of blotter statuses that should block certificate requests.
     */
    protected function getBlockingBlotterStatuses(): array {
        return array_map('strtolower', static::BLOCKING_BLOTTER_STATUSES);
    }

    /**
     * Standardized decline reason when resident is tagged as blotter suspect.
     */
    protected function getBlotterSuspectDeclineReason() {
        return 'Automatically declined - resident is tagged as a suspect in a blotter record.';
    }

    /**
     * Decline all other open certificate requests for a resident.
     * Used when we discover the resident is involved as a blotter suspect.
     */
    protected function declineOpenRequestsForResident($residentId, $handledBy = null, $reason = null, $excludeRequestId = null) {
        $residentId = (int)$residentId;
        if ($residentId <= 0) {
            return 0;
        }

        $handledBy = $handledBy ?: 'System Auto Decline';
        $reason = $reason ?: $this->getBlotterSuspectDeclineReason();

        $sql = "UPDATE Request
                SET Status = 'declined',
                    Handled_by = :handled_by,
                    decline_reason = :decline_reason,
                    updated_at = CURRENT_TIMESTAMP
                WHERE Resident_ID = :resident_id
                  AND Status IN ('pending','approved')";

        $params = [
            ':handled_by' => $handledBy,
            ':decline_reason' => $reason,
            ':resident_id' => $residentId
        ];

        if ($excludeRequestId !== null) {
            $sql .= " AND Request_ID != :exclude_id";
            $params[':exclude_id'] = (int)$excludeRequestId;
        }

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log('Error declining resident requests: ' . $e->getMessage());
            return 0;
        }
    }
}
?>
