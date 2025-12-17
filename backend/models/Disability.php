<?php
require_once 'BaseModel.php';

class Disability extends BaseModel {
    protected $table = 'Disability';
    protected $primaryKey = 'Record_ID';

    public function __construct($pdo) {
        parent::__construct($pdo);
    }

    public function getDisabilitiesByResident($residentId) {
        $sql = "SELECT d.*, r.Firstname, r.Lastname
                FROM {$this->table} d
                LEFT JOIN resident_information r ON d.Resident_ID = r.Resident_ID
                WHERE d.Resident_ID = ?
                ORDER BY d.dateCreated DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$residentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllDisabilities() {
        $sql = "SELECT d.*, r.Firstname, r.Lastname, r.Middlename
                FROM {$this->table} d
                LEFT JOIN resident_information r ON d.Resident_ID = r.Resident_ID
                ORDER BY d.dateCreated DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDisabilityTypes() {
        $stmt = $this->pdo->prepare("SELECT DISTINCT Disability_name as Disability_Name FROM {$this->table} ORDER BY Disability_name");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createDisabilityRecord($data) {
        $sql = "INSERT INTO {$this->table} (Resident_ID, Disability_name, Date_Identified, Level, Description, Status) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['resident_id'],
            $data['disability_name'],
            $data['date_identified'] ?? null,
            $data['level'] ?? 'Mild',
            $data['description'] ?? null,
            $data['status'] ?? 'Active'
        ]);
    }

    public function updateDisabilityRecord($id, $data) {
        $sql = "UPDATE {$this->table} 
                SET Resident_ID = ?, 
                    Disability_name = ?, 
                    Date_Identified = ?, 
                    Level = ?, 
                    Description = ?, 
                    Status = ? 
                WHERE Record_ID = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['resident_id'],
            $data['disability_name'] ?? '',
            $data['date_identified'] ?? null,
            $data['severity'] ?? $data['level'] ?? 'Mild', // Handle both field names
            $data['description'] ?? '',
            $data['status'] ?? 'Active',
            $id
        ]);
    }

    public function deleteDisabilityRecord($id) {
        $sql = "DELETE FROM {$this->table} WHERE Record_ID = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id]);
    }

    public function getDisabilityRecordById($id) {
        $sql = "SELECT d.*, r.Firstname, r.Lastname
                FROM {$this->table} d
                LEFT JOIN resident_information r ON d.Resident_ID = r.Resident_ID
                WHERE d.Record_ID = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllDisabilitiesWithResidents() {
        $sql = "SELECT d.*, r.Firstname, r.Lastname, r.Middlename, r.Suffix
                FROM {$this->table} d
                LEFT JOIN resident_information r ON d.Resident_ID = r.Resident_ID
                ORDER BY r.Lastname, r.Firstname, d.Date_Identified DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
