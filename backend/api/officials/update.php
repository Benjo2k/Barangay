<?php
/**
 * Officials Update API
 * Handles updating barangay officials with proper validation and error handling
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../db.php';
require_once '../../models/Official.php';
require_once '../../utils/FileUpload.php';
require_once '../../utils/Validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $official = new Official($pdo);

    // Get official ID
    $id = $_POST['id'] ?? null;
    if (!$id || !is_numeric($id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Valid official ID is required']);
        exit;
    }

    // Check if official exists
    $existingOfficial = $official->getOfficialById($id);
    if (!$existingOfficial) {
        http_response_code(404);
        echo json_encode(['error' => 'Official not found']);
        exit;
    }

    // Get and validate form data - handle both old and new field names
    $firstName = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $suffix = trim($_POST['suffix'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');

    if (empty($fullname)) {
        $fullname = trim(implode(' ', array_filter([$firstName, $middleName, $lastName, $suffix])));
    }
    
    $position = trim($_POST['position'] ?? '');
    $chairmanship = trim($_POST['chairmanship'] ?? $_POST['committee'] ?? ''); // Handle both field names
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $status = trim($_POST['status'] ?? $existingOfficial['status'] ?? 'Active');
    $term = trim($_POST['term'] ?? '');
    $position_description = trim($_POST['position_description'] ?? '');
    $term_start = trim($_POST['term_start'] ?? ($existingOfficial['term_start'] ?? ''));
    $term_end = trim($_POST['term_end'] ?? ($existingOfficial['term_end'] ?? ''));
    $archived_reason = trim($_POST['archived_reason'] ?? ($existingOfficial['archived_reason'] ?? ''));

    // Validate required fields
    $errors = [];
    if (empty($fullname)) {
        $errors[] = 'Full name is required';
    }
    if (empty($position)) {
        $errors[] = 'Position is required';
    }
    if (empty($contact_number)) {
        $errors[] = 'Contact number is required';
    }
    if (empty($address)) {
        $errors[] = 'Address is required';
    }
    if (empty($term_start)) {
        $errors[] = 'Term start date is required';
    }
    if (empty($term_end)) {
        $errors[] = 'Term end date is required';
    }

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }

    $statusOptions = ['Active', 'Inactive', 'Archived'];
    if (!in_array($status, $statusOptions, true)) {
        $status = $existingOfficial['status'] ?? 'Active';
    }

    if ($error = Validator::validateDate($term_start, 'Term start date')) {
        $errors[] = $error;
    }
    if ($error = Validator::validateDate($term_end, 'Term end date')) {
        $errors[] = $error;
    }
    if ($term_start && $term_end && strtotime($term_start) > strtotime($term_end)) {
        $errors[] = 'Term end date must be later than term start date';
    }

    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['error' => 'Validation failed', 'details' => $errors]);
        exit;
    }

    $isArchived = (int)($existingOfficial['is_archived'] ?? 0);
    if (isset($_POST['is_archived'])) {
        $isArchived = (int)$_POST['is_archived'] === 1 ? 1 : 0;
    } elseif ($status === 'Archived') {
        $isArchived = 1;
    }

    // Handle image upload
    $imagePath = $existingOfficial['image']; // Keep existing image by default
    $oldImagePath = $existingOfficial['image'];

    // Check if user wants to remove the existing image
    if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
        $imagePath = null;
    }

    // Handle new image upload - check both field names
    $imageFile = $_FILES['image'] ?? $_FILES['official_image'] ?? null;
    if ($imageFile && $imageFile['error'] === UPLOAD_ERR_OK) {
        $uploadResult = FileUpload::uploadImage($imageFile, 'officials');
        if ($uploadResult['success']) {
            $imagePath = $uploadResult['filename']; // Store only filename
        } else {
            http_response_code(400);
            echo json_encode(['error' => $uploadResult['message']]);
            exit;
        }
    }

    // Prepare data for update
    $data = [
        'fullname' => $fullname,
        'firstname' => $firstName,
        'lastname' => $lastName,
        'position' => $position,
        'chairmanship' => $chairmanship,
        'contact_number' => $contact_number,
        'email' => $email,
        'address' => $address,
        'status' => $status,
        'term' => $term,
        'term_start' => $term_start,
        'term_end' => $term_end,
        'position_description' => $position_description,
        'image' => $imagePath,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'is_archived' => $isArchived,
        'archived_reason' => $archived_reason
    ];

    // Update official
    $success = $official->update($id, $data);

    if ($success) {
        // Delete old image if update was successful and we have a new image
        if ($imagePath !== $oldImagePath && $oldImagePath) {
            FileUpload::deleteFile('uploads/officials/' . $oldImagePath);
        }

        // Get updated official data
        $updatedOfficial = $official->getOfficialById($id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Official updated successfully',
            'data' => [
                'official_id' => $id,
                'official' => $updatedOfficial
            ]
        ]);
    } else {
        // Delete newly uploaded image if database update fails
        if ($imagePath !== $oldImagePath && $imagePath) {
            FileUpload::deleteFile('uploads/officials/' . $imagePath);
        }
        
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update official in database']);
    }

} catch (Exception $e) {
    error_log("Error in update official API: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error: ' . $e->getMessage()]);
}
?>
