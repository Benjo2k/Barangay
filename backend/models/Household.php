<?php
require_once 'BaseModel.php';

class Household extends BaseModel {
    protected $table = 'households';
    protected $primaryKey = 'Household_ID';

    public function __construct($pdo) {
        parent::__construct($pdo);
    }

    public function create($data) {
        $sql = "INSERT INTO households (Head_Name) VALUES (?)";
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $data['Head_Name'],
            ]);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            // Handle exception
            return false;
        }
    }

    public function getAllHouseholds() {
        $sql = "SELECT h.Household_ID, h.Head_Name, h.dateCreated, COUNT(a.Resident_ID) as Member_Count 
                FROM households h
                LEFT JOIN assignments a ON h.Household_ID = a.Household_ID
                GROUP BY h.Household_ID, h.Head_Name, h.dateCreated
                ORDER BY h.Household_ID DESC";
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Log the error and re-throw it to be caught by the API controller
            error_log('SQL Error in getAllHouseholds: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Search and filter households with optional parameters.
     *
     * @param string|null $search       Partial match on Head_Name
     * @param int|null    $minMembers   Minimum number of members (inclusive)
     * @param int|null    $maxMembers   Maximum number of members (inclusive)
     * @param string      $sort         One of: 'created', 'members', 'head', 'id'
     * @param string      $order        'ASC' or 'DESC'
     * @return array
     */
    public function searchHouseholds($search = null, $minMembers = null, $maxMembers = null, $sort = 'head', $order = 'DESC') {
        $allowedSort = [
            'created' => 'h.dateCreated',
            'members' => 'Member_Count',
            'head'    => 'h.Head_Name',
            'id'      => 'h.Household_ID'
        ];
        $sortColumn = $allowedSort[$sort] ?? $allowedSort['head'];
        $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

        $where = [];
        $having = [];
        $params = [];

        if ($search !== null && $search !== '') {
            $where[] = 'h.Head_Name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        if ($minMembers !== null && $minMembers !== '') {
            $having[] = 'Member_Count >= ?';
            $params[] = (int)$minMembers;
        }
        if ($maxMembers !== null && $maxMembers !== '') {
            $having[] = 'Member_Count <= ?';
            $params[] = (int)$maxMembers;
        }

        $sql = "SELECT h.Household_ID, h.Head_Name, h.dateCreated, COUNT(a.Resident_ID) as Member_Count
                FROM households h
                LEFT JOIN assignments a ON h.Household_ID = a.Household_ID";

        if (!empty($where)) {
            $sql .= "\n                WHERE " . implode(' AND ', $where);
        }

        $sql .= "\n                GROUP BY h.Household_ID, h.Head_Name, h.dateCreated";

        if (!empty($having)) {
            $sql .= "\n                HAVING " . implode(' AND ', $having);
        }

        $sql .= "\n                ORDER BY $sortColumn $order";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('SQL Error in searchHouseholds: ' . $e->getMessage());
            throw $e;
        }
    }

    public function getHouseholdById($id) {
        $sql = "SELECT * FROM households WHERE Household_ID = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $household = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($household) {
            $sql_members = "SELECT r.Resident_ID, r.Firstname, r.Lastname, a.Role 
                            FROM assignments a
                            JOIN resident_information r ON a.Resident_ID = r.Resident_ID
                            WHERE a.Household_ID = ?";
            $stmt_members = $this->pdo->prepare($sql_members);
            $stmt_members->execute([$id]);
            $household['members'] = $stmt_members->fetchAll(PDO::FETCH_ASSOC);
        }

        return $household;
    }

    public function update($id, $data) {
        $sql = "UPDATE households SET Head_Name = ? WHERE Household_ID = ?";
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$data['Head_Name'], $id]);
        } catch (PDOException $e) {
            // Handle exception
            return false;
        }
    }

    public function addMember($household_id, $resident_id, $role) {
        $sql = "INSERT INTO assignments (Household_ID, Resident_ID, Role, DateAssigned) VALUES (?, ?, ?, CURDATE())";
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$household_id, $resident_id, $role]);
        } catch (PDOException $e) {
            // Handle exception
            return false;
        }
    }

    public function removeMember($assignment_id) {
        $sql = "DELETE FROM assignments WHERE Assignment_ID = ?";
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$assignment_id]);
        } catch (PDOException $e) {
            // Handle exception
            return false;
        }
    }

    public function updateMemberRole($household_id, $resident_id, $new_role) {
        $sql = "UPDATE assignments SET Role = ? WHERE Household_ID = ? AND Resident_ID = ?";
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$new_role, $household_id, $resident_id]);
        } catch (PDOException $e) {
            // Handle exception
            return false;
        }
    }

    public function removeAllMembers($household_id) {
        $sql = "DELETE FROM assignments WHERE Household_ID = ?";
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$household_id]);
        } catch (PDOException $e) {
            // Handle exception
            return false;
        }
    }
}
?>
