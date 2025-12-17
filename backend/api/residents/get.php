<?php
require_once '../../db.php';
require_once '../../models/Resident.php';
require_once '../../models/Disability.php';
require_once '../../models/Disease.php';
require_once '../../utils/Response.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    $residentModel = new Resident($pdo);
    $disabilityModel = new Disability($pdo);
    $diseaseModel = new Disease($pdo);
    
    $residentId = $_GET['id'] ?? null;
    if (!$residentId) {
        Response::error('Resident ID is required', 400);
        exit;
    }
    
    $resident = $residentModel->findById($residentId);
    
    if ($resident) {
        // Fetch blotter records where resident is tagged as suspect
        $suspectCases = [];
        try {
            $stmt = $pdo->prepare("
                SELECT b.Blotter_ID, b.blotterCode, b.blotterDescription, b.blotterPurok,
                       b.status, b.blotterTime, b.blotterFileDate, br.Handled_by
                FROM blotter_reference br
                INNER JOIN blotters b ON b.Blotter_ID = br.Blotter_ID
                WHERE br.Resident_ID = :residentId AND LOWER(br.Role) = 'suspect'
                ORDER BY b.blotterTime DESC
            ");
            $stmt->execute([':residentId' => $residentId]);
            $suspectCases = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error fetching resident blotter involvement: " . $e->getMessage());
        }

        $disabilities = [];
        $diseases = [];

        try {
            $disabilities = $disabilityModel->getDisabilitiesByResident($residentId);
        } catch (PDOException $e) {
            error_log("Error fetching resident disabilities: " . $e->getMessage());
        }

        try {
            $diseases = $diseaseModel->getDiseasesByResident($residentId);
        } catch (PDOException $e) {
            error_log("Error fetching resident diseases: " . $e->getMessage());
        }

        Response::success('Resident retrieved successfully', [
            'resident' => $resident,
            'suspect_cases' => $suspectCases,
            'disabilities' => $disabilities,
            'diseases' => $diseases
        ]);
    } else {
        Response::error('Resident not found', 404);
    }
    
} catch (Exception $e) {
    error_log("Error fetching resident: " . $e->getMessage());
    Response::error('Internal server error', 500);
}
?>
