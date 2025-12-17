<?php
require_once __DIR__ . '/../../utils/error_handler.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../models/Organization.php';
require_once __DIR__ . '/../../utils/Response.php';

header('Content-Type: application/json');

try {
    // Organization types are no longer used - return empty array for compatibility
    Response::success('Organization types retrieved', []);
} catch (Exception $e) {
    Response::error('An unexpected error occurred: ' . $e->getMessage(), 500);
}
?>
