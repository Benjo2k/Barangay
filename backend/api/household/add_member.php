<?php
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Household.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

$household = new Household($pdo);

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->Household_ID) && !empty($data->Resident_ID) && !empty($data->Role)) {
    if ($household->addMember($data->Household_ID, $data->Resident_ID, $data->Role)) {
        Response::send(['message' => 'Member added successfully.'], 200);
    } else {
        Response::send(['message' => 'Failed to add member.'], 500);
    }
} else {
    Response::send(['message' => 'Incomplete data.'], 400);
}
?>
