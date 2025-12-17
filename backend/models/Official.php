<?php
require_once 'BaseModel.php';

/**
 * Official Model
 */
class Official extends BaseModel {
    protected $table = 'barangay_officials';
    protected $primaryKey = 'id';

    public function __construct($pdo) {
        parent::__construct($pdo);
    }

    public function create($data) {
        $sql = "INSERT INTO barangay_officials (
            fullname, chairmanship, position, term, term_start, term_end,
            position_description, image, contact_number, email, address,
            status, is_archived, archived_reason
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        try {
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([
                $data['fullname'],
                $data['chairmanship'] ?? null,
                $data['position'],
                $data['term'] ?? null,
                $data['term_start'] ?? null,
                $data['term_end'] ?? null,
                $data['position_description'] ?? null,
                $data['image'] ?? null,
                $data['contact_number'] ?? null,
                $data['email'] ?? null,
                $data['address'] ?? null,
                $data['status'] ?? 'Active',
                $data['is_archived'] ?? 0,
                $data['archived_reason'] ?? null
            ]);

            return $result ? $this->pdo->lastInsertId() : false;
        } catch (PDOException $e) {
            error_log("Error creating official: " . $e->getMessage());
            return false;
        }
    }

    public function getAllOfficials() {
        $this->autoArchiveExpiredOfficials();
        $sql = "SELECT * FROM barangay_officials ORDER BY position, fullname";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'formatOfficialRow'], $rows);
    }

    public function getOfficialById($id) {
        $this->autoArchiveExpiredOfficials();
        $sql = "SELECT * FROM barangay_officials WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->formatOfficialRow($row) : null;
    }

    public function update($id, $data) {
        $sql = "UPDATE barangay_officials SET
                fullname = ?, chairmanship = ?, position = ?, term = ?, term_start = ?, term_end = ?,
                position_description = ?, image = ?, contact_number = ?, email = ?, address = ?,
                status = ?, is_archived = ?, archived_reason = ?
                WHERE id = ?";

        try {
            $stmt = $this->pdo->prepare($sql);
            $updated = $stmt->execute([
                $data['fullname'],
                $data['chairmanship'] ?? null,
                $data['position'],
                $data['term'] ?? null,
                $data['term_start'] ?? null,
                $data['term_end'] ?? null,
                $data['position_description'] ?? null,
                $data['image'] ?? null,
                $data['contact_number'] ?? null,
                $data['email'] ?? null,
                $data['address'] ?? null,
                $data['status'] ?? 'Active',
                $data['is_archived'] ?? 0,
                $data['archived_reason'] ?? null,
                $id
            ]);

            return $updated;
        } catch (PDOException $e) {
            error_log("Error updating official: " . $e->getMessage());
            return false;
        }
    }

    public function archiveOfficial($id, $reason = null) {
        $sql = "UPDATE barangay_officials SET
                status = 'Archived',
                is_archived = 1,
                archived_at = NOW(),
                archived_reason = COALESCE(?, archived_reason)
                WHERE id = ?";

        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$reason, $id]);
        } catch (PDOException $e) {
            error_log("Error archiving official: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        $sql = "DELETE FROM barangay_officials WHERE id = ?";

        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Error deleting official: " . $e->getMessage());
            return false;
        }
    }

    public function searchOfficials($searchTerm) {
        $this->autoArchiveExpiredOfficials();
        $sql = "SELECT * FROM barangay_officials
                WHERE fullname LIKE ? OR position LIKE ? OR chairmanship LIKE ?
                ORDER BY position, fullname";

        $searchPattern = "%{$searchTerm}%";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$searchPattern, $searchPattern, $searchPattern]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'formatOfficialRow'], $rows);
    }

    public function getSeparatedOfficials($filters = []) {
        $this->autoArchiveExpiredOfficials();
        $params = [];
        $conditions = [];

        if (!empty($filters['position'])) {
            $conditions[] = 'position = :position';
            $params[':position'] = $filters['position'];
        }

        if (!empty($filters['search'])) {
            $conditions[] = '(fullname LIKE :search OR position LIKE :search OR chairmanship LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM barangay_officials {$where} ORDER BY position, fullname";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = array_map([$this, 'formatOfficialRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));

        $active = [];
        $archived = [];

        foreach ($rows as $row) {
            if (!empty($row['is_archived'])) {
                $archived[] = $row;
            } else {
                $active[] = $row;
            }
        }

        return [
            'active' => $active,
            'archived' => $archived
        ];
    }

    public function getExpiringSoon($days = 30) {
        $this->autoArchiveExpiredOfficials();
        $safeDays = max(1, (int)$days);
        $sql = "SELECT * FROM barangay_officials
                WHERE is_archived = 0
                AND term_end IS NOT NULL
                AND term_end >= CURDATE()
                AND term_end <= DATE_ADD(CURDATE(), INTERVAL {$safeDays} DAY)
                ORDER BY term_end ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'formatOfficialRow'], $rows);
    }

    private function autoArchiveExpiredOfficials() {
        try {
            $sql = "UPDATE barangay_officials
                    SET status = 'Archived',
                        is_archived = 1,
                        archived_at = COALESCE(archived_at, NOW()),
                        archived_reason = COALESCE(archived_reason, 'Term expired automatically')
                    WHERE term_end IS NOT NULL
                    AND term_end < CURDATE()
                    AND is_archived = 0";
            $this->pdo->exec($sql);
        } catch (PDOException $e) {
            error_log('Auto-archive officials failed: ' . $e->getMessage());
        }
    }

    private function formatOfficialRow(array $row) {
        $row['status'] = $row['is_archived'] ? 'Archived' : ($row['status'] ?? 'Active');
        $row['term_start'] = $row['term_start'] ?? null;
        $row['term_end'] = $row['term_end'] ?? null;
        $row['image'] = isset($row['image']) ? basename($row['image']) : null;
        $row['contact_number'] = $row['contact_number'] ?? null;
        $row['email'] = $row['email'] ?? null;
        $row['address'] = $row['address'] ?? null;
        $row['chairmanship'] = $row['chairmanship'] ?? null;
        $row['position_description'] = $row['position_description'] ?? null;

        $termState = [
            'status' => 'no_term',
            'label' => 'No term set',
            'days_remaining' => null
        ];

        if (!empty($row['term_end'])) {
            try {
                $today = new DateTimeImmutable('today');
                $termEnd = new DateTimeImmutable($row['term_end']);
                $diff = (int)$today->diff($termEnd)->format('%r%a');

                if ($diff < 0) {
                    $termState = [
                        'status' => 'expired',
                        'label' => 'Expired',
                        'days_remaining' => $diff
                    ];
                } elseif ($diff <= 30) {
                    $termState = [
                        'status' => 'expiring_soon',
                        'label' => "Expires in {$diff} day" . ($diff === 1 ? '' : 's'),
                        'days_remaining' => $diff
                    ];
                } else {
                    $termState = [
                        'status' => 'active',
                        'label' => "Expires in {$diff} days",
                        'days_remaining' => $diff
                    ];
                }
            } catch (Exception $e) {
                $termState = [
                    'status' => 'invalid',
                    'label' => 'Invalid term date',
                    'days_remaining' => null
                ];
            }
        }

        $row['term_state'] = $termState;
        return $row;
    }
}
?>
