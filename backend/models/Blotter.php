<?php
require_once 'BaseModel.php';

class Blotter extends BaseModel {
    protected $table = 'blotters';
    protected $primaryKey = 'Blotter_ID';

    public function __construct($pdo) {
        parent::__construct($pdo);
    }

    public static function statusBlocksCertificates(?string $status): bool {
        if ($status === null || $status === '') {
            return false;
        }

        $status = strtolower(trim($status));
        foreach (static::BLOCKING_BLOTTER_STATUSES as $blockingStatus) {
            if ($status === strtolower($blockingStatus)) {
                return true;
            }
        }

        return false;
    }

    public function createBlotter($data) {
        $sql = "INSERT INTO blotters (blotterCode, blotterTime, blotterDescription, blotterPurok, status, blotterFileDate)
                VALUES (:code, :time, :desc, :purok, :status, :filedate)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':code' => $data['blotterCode'],
            ':time' => $data['blotterTime'],
            ':desc' => $data['blotterDescription'],
            ':purok' => $data['blotterPurok'],
            ':status' => $data['status'],
            ':filedate' => $data['blotterFileDate'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function listBlotters($filters) {
        $conditions = [];
        $params = [];
        if (!empty($filters['q'])) {
            $conditions[] = '(
                blotterCode LIKE :q OR 
                blotterDescription LIKE :q OR 
                blotterPurok LIKE :q OR
                EXISTS (
                    SELECT 1 FROM blotter_reference br
                    LEFT JOIN resident_information r ON r.Resident_ID = br.Resident_ID
                    LEFT JOIN non_resident nr ON nr.NonResident_ID = br.Non_Resident_ID
                    WHERE br.Blotter_ID = blotters.Blotter_ID AND (
                        CONCAT_WS(" ", r.Firstname, r.Middlename, r.Lastname) LIKE :q OR
                        CONCAT_WS(" ", nr.First_name, nr.Middle_name, nr.Last_name) LIKE :q
                    )
                )
            )';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['purok'])) {
            $conditions[] = 'blotterPurok = :purok';
            $params[':purok'] = $filters['purok'];
        }
        if (!empty($filters['from'])) {
            $conditions[] = 'DATE(blotterFileDate) >= :from';
            $params[':from'] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $conditions[] = 'DATE(blotterFileDate) <= :to';
            $params[':to'] = $filters['to'];
        }

        $sql = 'SELECT * FROM blotters';
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY blotterTime DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addParticipants($blotterId, $blotterCode, $participants) {
        if (!$participants || !is_array($participants)) return;
        foreach ($participants as $p) {
            $isResident = !empty($p['isResident']) ? 1 : 0;
            $handled = $p['Handled_by'] ?? null;
            $role = $p['Role'] ?? 'Witness';
            $residentId = null;
            $nonResidentId = null;

            if ($isResident) {
                $residentId = !empty($p['Resident_ID']) ? (int)$p['Resident_ID'] : null;
            } else if (!empty($p['Non_Resident']) && is_array($p['Non_Resident'])) {
                $nr = $p['Non_Resident'];
                $stmt = $this->pdo->prepare("INSERT INTO non_resident (First_name, Middle_name, Last_name, Address, Sex)
                                             VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $nr['First_name'] ?? '',
                    $nr['Middle_name'] ?? null,
                    $nr['Last_name'] ?? '',
                    $nr['Address'] ?? null,
                    $nr['Sex'] ?? null,
                ]);
                $nonResidentId = (int)$this->pdo->lastInsertId();
            }

            $stmt = $this->pdo->prepare("INSERT INTO blotter_reference
                (blotterCode, Non_Resident_ID, Resident_ID, Blotter_ID, isResident, Handled_by, Role)
                VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $blotterCode,
                $nonResidentId,
                $residentId,
                $blotterId,
                $isResident,
                $handled,
                $role
            ]);
        }
    }

    public function getParticipants($blotterId) {
        $sql = "SELECT br.*, 
                       nr.First_name, nr.Middle_name, nr.Last_name, nr.Address, nr.Sex,
                       r.Firstname, r.Middlename, r.Lastname, r.Email, r.Mobile_Number
                FROM blotter_reference br
                LEFT JOIN non_resident nr ON nr.NonResident_ID = br.Non_Resident_ID
                LEFT JOIN resident_information r ON r.Resident_ID = br.Resident_ID
                WHERE br.Blotter_ID = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$blotterId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function clearParticipants($blotterId) {
        // Delete blotter_reference rows. non_resident cleanup is optional; we keep them to preserve references history.
        $stmt = $this->pdo->prepare("DELETE FROM blotter_reference WHERE Blotter_ID = ?");
        $stmt->execute([$blotterId]);
    }

    public function updateBlotter($id, $data) {
        $sql = "UPDATE blotters SET
                    blotterCode = :code,
                    blotterTime = :time,
                    blotterDescription = :desc,
                    blotterPurok = :purok,
                    status = :status,
                    blotterFileDate = :filedate
                WHERE Blotter_ID = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':code' => $data['blotterCode'],
            ':time' => $data['blotterTime'],
            ':desc' => $data['blotterDescription'],
            ':purok' => $data['blotterPurok'],
            ':status' => $data['status'],
            ':filedate' => $data['blotterFileDate'],
            ':id' => $id,
        ]);
    }

    public function deleteBlotter($id) {
        // FK cascade from blotter_reference -> blotters will clean participants
        $stmt = $this->pdo->prepare("DELETE FROM blotters WHERE Blotter_ID = ?");
        return $stmt->execute([$id]);
    }

    public function getSuspectResidentIds($blotterId) {
        if (empty($blotterId)) {
            return [];
        }

        $stmt = $this->pdo->prepare("
            SELECT DISTINCT Resident_ID
            FROM blotter_reference
            WHERE Blotter_ID = :blotter
              AND Resident_ID IS NOT NULL
              AND LOWER(Role) = 'suspect'
        ");
        $stmt->execute([':blotter' => $blotterId]);
        return array_values(array_filter(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)), fn($id) => $id > 0));
    }

    public function getTodayCases(int $limit = 25): array {
        $limit = max(1, $limit);
        $sql = "SELECT * FROM blotters WHERE blotterFileDate = CURDATE() ORDER BY blotterTime DESC LIMIT :limit";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getMonthlyTotals(int $months = 18): array {
        $months = max(1, $months);
        $startDate = (new DateTime('first day of this month'))
            ->modify("-{$months} months")
            ->format('Y-m-01');

        $sql = "SELECT YEAR(blotterFileDate) AS year, MONTH(blotterFileDate) AS month, COUNT(*) AS case_count
                FROM blotters
                WHERE blotterFileDate >= :start_date
                GROUP BY YEAR(blotterFileDate), MONTH(blotterFileDate)
                ORDER BY YEAR(blotterFileDate) DESC, MONTH(blotterFileDate) DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':start_date' => $startDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
