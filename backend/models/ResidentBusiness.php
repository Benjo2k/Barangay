<?php
require_once 'BaseModel.php';

/**
 * ResidentBusiness Model - manages normalized resident business records.
 */
class ResidentBusiness extends BaseModel {
    protected $table = 'resident_businesses';
    protected $primaryKey = 'Business_ID';

    /**
     * Fetch the most recent business record for a resident.
     */
    public function getPrimaryBusinessForResident($residentId) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE Resident_ID = ?
                ORDER BY dateCreated DESC, Business_ID DESC
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$residentId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Upsert a business record for a resident using provided data.
     * Returns the Business_ID or null when no business name was supplied.
     */
    public function upsertBusinessForResident($residentId, array $data) {
        $businessName = trim($data['business_name'] ?? '');
        if ($businessName === '' || empty($residentId)) {
            return null;
        }

        $sql = "INSERT INTO {$this->table}
                (Resident_ID, Business_Name, Business_Type, Business_Address, Business_Description)
                VALUES (:resident_id, :name, :type, :address, :description)
                ON DUPLICATE KEY UPDATE
                    Business_Type = VALUES(Business_Type),
                    Business_Address = VALUES(Business_Address),
                    Business_Description = VALUES(Business_Description)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':resident_id' => $residentId,
            ':name' => $businessName,
            ':type' => trim($data['business_type'] ?? '') ?: null,
            ':address' => trim($data['business_address'] ?? '') ?: null,
            ':description' => trim($data['business_description'] ?? '') ?: null,
        ]);

        $lastInsertId = $this->pdo->lastInsertId();
        if ($lastInsertId) {
            return (int)$lastInsertId;
        }

        // Duplicate key path - fetch the existing record id.
        $existing = $this->findByResidentAndName($residentId, $businessName);
        return $existing ? (int)$existing['Business_ID'] : null;
    }

    /**
     * Find an existing business by resident and name.
     */
    public function findByResidentAndName($residentId, $businessName) {
        $sql = "SELECT * FROM {$this->table}
                WHERE Resident_ID = ? AND Business_Name = ?
                ORDER BY dateCreated DESC, Business_ID DESC
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$residentId, $businessName]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Remove all business records for a resident (used when clearing data).
     */
    public function deleteByResident($residentId) {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE Resident_ID = ?");
        return $stmt->execute([$residentId]);
    }

    public function createBusiness($residentId, array $data) {
        $sql = "INSERT INTO {$this->table}
                (Resident_ID, Business_Name, Business_Type, Business_Address, Business_Description)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $residentId,
            trim($data['business_name']),
            trim($data['business_type'] ?? '') ?: null,
            trim($data['business_address'] ?? '') ?: null,
            trim($data['business_description'] ?? '') ?: null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateBusiness($businessId, array $data) {
        $sql = "UPDATE {$this->table}
                SET Business_Name = ?, Business_Type = ?, Business_Address = ?, Business_Description = ?
                WHERE Business_ID = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            trim($data['business_name']),
            trim($data['business_type'] ?? '') ?: null,
            trim($data['business_address'] ?? '') ?: null,
            trim($data['business_description'] ?? '') ?: null,
            $businessId
        ]);
    }

    public function deleteBusiness($businessId) {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE Business_ID = ?");
        return $stmt->execute([$businessId]);
    }
}
?>
