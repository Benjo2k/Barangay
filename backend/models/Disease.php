<?php
require_once 'BaseModel.php';

class Disease extends BaseModel {
    protected $table = 'Contagious_Disease';
    protected $primaryKey = 'Record_ID';

    public function __construct($pdo) {
        parent::__construct($pdo);
    }

    public function getDiseasesByResident($residentId) {
        $sql = "SELECT cd.*, r.Firstname, r.Lastname
                FROM {$this->table} cd
                LEFT JOIN resident_information r ON cd.Resident_ID = r.Resident_ID
                WHERE cd.Resident_ID = ?
                ORDER BY cd.dateCreated DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$residentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllDiseases() {
        $sql = "SELECT cd.*, r.Firstname, r.Lastname, r.Middlename
                FROM {$this->table} cd
                LEFT JOIN resident_information r ON cd.Resident_ID = r.Resident_ID
                ORDER BY cd.dateCreated DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDiseaseTypes() {
        $stmt = $this->pdo->prepare("SELECT DISTINCT Disease_Name FROM {$this->table} ORDER BY Disease_Name");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createDiseaseRecord($data) {
        $sql = "INSERT INTO {$this->table} (Resident_ID, Disease_Name, DiseaseType, Symptoms, Date_Diagnosed, Treatment_Status, Notes, Status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['resident_id'],
            $data['disease_name'],
            $data['disease_type'] ?? null,
            $data['symptoms'] ?? null,
            $data['date_diagnosed'] ?? date('Y-m-d'),
            $data['treatment_required'] === 'Yes' ? 'Under Treatment' : 'Recovered',
            $data['notes'] ?? null,
            $data['status'] ?? 'Active'
        ]);
    }

    public function updateDiseaseRecord($id, $data) {
        $sql = "UPDATE {$this->table} 
                SET Resident_ID = ?, 
                    Disease_Name = ?, 
                    DiseaseType = ?, 
                    Symptoms = ?, 
                    Date_Diagnosed = ?, 
                    Treatment_Status = ?, 
                    Notes = ?, 
                    Status = ? 
                WHERE Record_ID = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['resident_id'],
            $data['disease_name'],
            $data['disease_type'] ?? null,
            $data['symptoms'] ?? null,
            $data['date_diagnosed'] ?? date('Y-m-d'),
            $data['treatment_required'] === 'Yes' ? 'Under Treatment' : 'Recovered',
            $data['notes'] ?? null,
            $data['status'] ?? 'Active',
            $id
        ]);
    }

    public function deleteDiseaseRecord($id) {
        $sql = "DELETE FROM {$this->table} WHERE Record_ID = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id]);
    }

    public function getDiseaseRecordById($id) {
        $sql = "SELECT cd.*, r.Firstname, r.Lastname
                FROM {$this->table} cd
                LEFT JOIN resident_information r ON cd.Resident_ID = r.Resident_ID
                WHERE cd.Record_ID = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllDiseasesWithResidents() {
        $sql = "SELECT cd.*, r.Firstname, r.Lastname, r.Middlename, r.Suffix,
                       cd.Treatment_Status as Treatment_required
                FROM {$this->table} cd
                LEFT JOIN resident_information r ON cd.Resident_ID = r.Resident_ID
                ORDER BY r.Lastname, r.Firstname";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
