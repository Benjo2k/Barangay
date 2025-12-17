<?php
require_once __DIR__ . '/../../utils/error_handler.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Household.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

try {
    $household = new Household($pdo);
    $data = json_decode(file_get_contents("php://input"));

    if (!empty($data->Head_Name)) {
        $household_id = $household->create(['Head_Name' => $data->Head_Name]);

        if ($household_id) {
            if (!empty($data->members) && is_array($data->members)) {
                foreach ($data->members as $member) {
                    $household->addMember($household_id, $member->resident_id, $member->role);
                }
            }
            Response::success('Household created successfully', ['household_id' => $household_id]);
        } else {
            Response::error('Failed to create household', 500);
        }
    } else {
        Response::error('Head of household name is required', 400);
    }
} catch (PDOException $e) {
    Response::error('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    Response::error('An unexpected error occurred: ' . $e->getMessage(), 500);
}
?>
