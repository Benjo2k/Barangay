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

	    $success = $official->delete($id);

	    if ($success) {
	        Response::success('Official deleted successfully');
	    } else {
	        Response::error('Failed to delete official');
	    }
	} catch (Exception $e) {
	    Response::error('Failed to delete official: ' . $e->getMessage());
	}
?>