<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../db.php';
require_once '../../models/Resident.php';
require_once '../../utils/Validator.php';
require_once '../../utils/Response.php';
require_once '../../utils/FileUpload.php';
require_once '../../utils/name_formatter.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
    exit;
}

try {
    error_log("=== UPDATE DEBUG START ===");
    error_log("POST data: " . json_encode($_POST));

    $residentModel = new Resident($pdo);
    error_log("Resident model created successfully");

    // Get resident ID
    $residentId = $_POST['id'] ?? null;
    error_log("Resident ID: $residentId");

    if (!$residentId) {
        Response::error('Resident ID is required', 400);
        exit;
    }

    // Check if resident exists
    error_log("Checking if resident exists...");
    $existingResident = $residentModel->findById($residentId);
    error_log("Existing resident: " . json_encode($existingResident));

    if (!$existingResident) {
        Response::error('Resident not found', 404);
        exit;
    }

    // Handle image upload and removal
    $imagePath = $existingResident['Image']; // Keep existing image by default
    $oldImagePath = $existingResident['Image'];

    // Check if user wants to remove the existing image
    if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
        $imagePath = null;
    }

    // Handle new image upload
    if (isset($_FILES['resident_image']) && $_FILES['resident_image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = FileUpload::uploadImage($_FILES['resident_image'], 'resident');
        if ($uploadResult['success']) {
            $imagePath = $uploadResult['path'];
        } else {
            Response::error('Image upload failed: ' . $uploadResult['message'], 400);
            exit;
        }
    }

    // Handle occupation field (check for custom occupation)
    $occupation = $_POST['occupation'] ?? 'Not Specified';
    if ($occupation === 'Others' && !empty($_POST['customOccupationResident'])) {
        $occupation = trim($_POST['customOccupationResident']);
    }

    // Prepare data for update
    $data = [
        'firstname' => capitalizeNames(trim($_POST['firstname'] ?? '')),
        'middlename' => capitalizeNames(trim($_POST['middlename'] ?? '')),
        'lastname' => capitalizeNames(trim($_POST['lastname'] ?? '')),
        'suffix' => capitalizeNames(trim($_POST['suffix'] ?? '')),
        'sex' => $_POST['sex'] ?? '',
        'birthdate' => $_POST['birthdate'] ?? '',
        'citizenship' => capitalizeNames(trim($_POST['citizenship'] ?? 'Filipino')),
        'religion' => capitalizeNames(trim($_POST['religion'] ?? '')),
        'civil_status' => $_POST['civil_status'] ?? 'Single',
        'educational_attainment' => $_POST['educational_attainment'] ?? null,
        'occupation' => $occupation,
        'business_name' => trim($_POST['business_name'] ?? ''),
        'purok_name' => trim($_POST['purok_name'] ?? ''),
        'voter_status' => $_POST['voter_status'] ?? 'No',
        'email' => trim($_POST['email'] ?? ''),
        'mobile_number' => trim($_POST['mobile_number'] ?? ''),
        'status' => $_POST['status'] ?? 'Active',
        'image' => $imagePath
    ];
    
    error_log("Status field received: " . ($_POST['status'] ?? 'NOT SET'));

    error_log("Data to update: " . json_encode($data));

    // Validate input with comprehensive duplicate checking (excluding current resident)
    $validation = Validator::validateResidentWithDuplicates($data, $residentModel, $residentId);
    
    if (!$validation['valid']) {
        // Delete newly uploaded image if validation fails
        if ($imagePath !== $oldImagePath && $imagePath) {
            FileUpload::deleteFile($imagePath);
        }
        
        // Check if there are duplicates for more detailed error response
        if (!empty($validation['duplicates'])) {
            $duplicateInfo = [];
            foreach ($validation['duplicates'] as $field => $duplicate) {
                $duplicateInfo[$field] = $duplicate;
            }
            
            Response::error('Duplicate resident detected', 409, [
                'validation_errors' => $validation['errors'],
                'duplicates' => $duplicateInfo,
                'message' => 'Another resident with similar information already exists. Please check for duplicates before updating.'
            ]);
        } else {
            Response::error('Validation failed', 400, $validation['errors']);
        }
        exit;
    }

    // Update resident
    error_log("Executing update query...");
    $success = $residentModel->update($residentId, $data);
    error_log("Update result: " . ($success ? 'true' : 'false'));

    if ($success) {
        // Delete old image if update was successful and we have a new image or removed the image
        if ($imagePath !== $oldImagePath && $oldImagePath) {
            FileUpload::deleteFile($oldImagePath);
        }

        error_log("Update successful");
        Response::success('Resident updated successfully', ['resident_id' => $residentId]);
    } else {
        // Delete newly uploaded image if database update fails
        if ($imagePath !== $oldImagePath && $imagePath) {
            FileUpload::deleteFile($imagePath);
        }
        
        error_log("Update failed - checking PDO error");
        $errorInfo = $pdo->errorInfo();
        error_log("PDO Error Info: " . json_encode($errorInfo));
        
        // Check for specific error types to provide better user feedback
        $errorMessage = 'Failed to update resident in database';
        if (!empty($errorInfo[2])) {
            if (strpos($errorInfo[2], 'Lock wait timeout exceeded') !== false) {
                $errorMessage = 'The system is busy processing updates for this resident. Please wait a moment and try again.';
            } elseif (strpos($errorInfo[2], 'Deadlock found') !== false) {
                $errorMessage = 'Multiple users are updating records simultaneously. Please try again in a few seconds.';
            } elseif (strpos($errorInfo[2], 'Duplicate entry') !== false) {
                $errorMessage = 'A resident with this information already exists.';
            } elseif (strpos($errorInfo[2], 'MySQL server has gone away') !== false) {
                $errorMessage = 'Database connection lost. Please refresh the page and try again.';
            } else {
                $errorMessage .= ' - ' . $errorInfo[2];
            }
        } else {
            // If no PDO error but update failed, it might be a retry exhaustion
            $errorMessage = 'The system is currently busy. Please wait a moment and try again.';
        }
        
        Response::error($errorMessage, 500);
    }

} catch (Exception $e) {
    error_log("Exception in update API: " . $e->getMessage());
    error_log("Exception trace: " . $e->getTraceAsString());
    Response::error('Internal server error: ' . $e->getMessage(), 500);
}
?>
