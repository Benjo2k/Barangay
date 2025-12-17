<?php
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Household.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

$household = new Household($pdo);

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->Assignment_ID)) {
    if ($household->removeMember($data->Assignment_ID)) {
        Response::send(['message' => 'Member removed successfully.'], 200);
    } else {
        Response::send(['message' => 'Failed to remove member.'], 500);
    }
} else {
    Response::send(['message' => 'Assignment ID not provided.'], 400);
}
?>
