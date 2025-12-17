<?php
	require_once dirname(__DIR__, 2) . '/db.php';
	require_once dirname(__DIR__, 2) . '/models/Official.php';
	require_once dirname(__DIR__, 2) . '/utils/Response.php';
	require_once dirname(__DIR__, 2) . '/utils/Validator.php';
	require_once dirname(__DIR__, 2) . '/utils/FileUpload.php';

	header('Content-Type: application/json');

	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	    Response::error('Method not allowed', 405);
	    exit;
	}

	try {
	    $official = new Official($pdo);

	    // Get form data
	    $termStart = trim($_POST['term_start'] ?? '');
	    $termEnd = trim($_POST['term_end'] ?? '');
	    $fullName = trim($_POST['fullname'] ?? '');
	    if (empty($fullName)) {
	        $first = trim($_POST['first_name'] ?? '');
	        $middle = trim($_POST['middle_name'] ?? '');
	        $last = trim($_POST['last_name'] ?? '');
	        $suffix = trim($_POST['suffix'] ?? '');
	        $fullName = trim(implode(' ', array_filter([$first, $middle, $last, $suffix])));
	    }

	    $data = [
	        'fullname' => $fullName,
	        'position' => trim($_POST['position'] ?? ''),
	        'chairmanship' => trim($_POST['committee'] ?? ''),
	        'contact_number' => trim($_POST['contact_number'] ?? ''),
	        'email' => trim($_POST['email'] ?? ''),
	        'address' => trim($_POST['address'] ?? ''),
	        'status' => 'Active',
	        'term' => trim($_POST['term'] ?? ''),
	        'term_start' => $termStart,
	        'term_end' => $termEnd,
	        'position_description' => trim($_POST['position_description'] ?? '')
	    ];

	    // Handle image upload
	    $imagePath = null;
	    $imageFilename = null;
	    if (isset($_FILES['official_image']) && $_FILES['official_image']['error'] === UPLOAD_ERR_OK) {
	        $uploadResult = FileUpload::uploadImage($_FILES['official_image'], 'officials');
	        if ($uploadResult['success']) {
	            $imagePath = $uploadResult['path']; // Full path for cleanup if needed
	            $imageFilename = $uploadResult['filename']; // Just filename for database
	        } else {
	            Response::error($uploadResult['message'], 400);
	            exit;
	        }
	    }

	    $data['image'] = $imageFilename; // Store only filename in database

	    // Validate required fields
	    $required = ['fullname', 'position', 'contact_number', 'address', 'term_start', 'term_end'];
	    $validation = Validator::validateRequired($data, $required);

	    $dateErrors = [];
	    if ($error = Validator::validateDate($termStart, 'Term start date')) {
	        $dateErrors['term_start'] = $error;
	    }
	    if ($error = Validator::validateDate($termEnd, 'Term end date')) {
	        $dateErrors['term_end'] = $error;
	    }

	    if (!$dateErrors && $termStart && $termEnd && strtotime($termStart) > strtotime($termEnd)) {
	        $dateErrors['term_end'] = 'Term end date must be later than term start date';
	    }

	    if (!$validation['valid'] || !empty($dateErrors)) {
	        // Delete uploaded image if validation fails
	        if ($imagePath) {
	            FileUpload::deleteFile($imagePath);
	        }
	        $errors = array_merge($validation['errors'], $dateErrors);
	        Response::error('Validation failed', 400, $errors);
	        exit;
	    }

	    $data['term_start'] = $termStart ?: null;
	    $data['term_end'] = $termEnd ?: null;

	    $id = $official->create($data);

	    if ($id) {
	        Response::success('Official created successfully', ['id' => $id], 201);
	    } else {
	        // Delete uploaded image if database insert fails
	        if ($imagePath) {
	            FileUpload::deleteFile($imagePath);
	        }
	        Response::error('Failed to create official', 500);
	    }
	} catch (Exception $e) {
	    error_log("Error in create official API: " . $e->getMessage());
	    Response::error('Internal server error', 500);
	}
?>
