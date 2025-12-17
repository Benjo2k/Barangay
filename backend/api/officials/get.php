<?php
	require_once dirname(__DIR__, 2) . '/db.php';
	require_once dirname(__DIR__, 2) . '/models/Official.php';
	require_once dirname(__DIR__, 2) . '/utils/Response.php';

	header('Content-Type: application/json');

	try {
	    $official = new Official($pdo);

	    $id = $_GET['id'] ?? null;

	    if (!$id) {
	        Response::error('Official ID is required', [], 400);
	        exit;
	    }

	    $officialData = $official->getOfficialById($id);

	    if ($officialData) {
	        Response::success('Official retrieved successfully', $officialData);
	    } else {
	        Response::error('Official not found', [], 404);
	    }
	} catch (Exception $e) {
	    Response::error('Failed to retrieve official: ' . $e->getMessage());
	}
?>