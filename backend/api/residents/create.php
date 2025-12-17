<?php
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
    $residentModel = new Resident($pdo);
    
    // Handle occupation field (check for custom occupation)
    $occupation = $_POST['occupation'] ?? 'Not Specified';
    if ($occupation === 'Others' && !empty($_POST['customOccupationResident'])) {
        $occupation = trim($_POST['customOccupationResident']);
    }

    // Get form data
    $data = [
        'firstname' => capitalizeNames(trim($_POST['firstname'] ?? '')),
        'middlename' => capitalizeNames(trim($_POST['middlename'] ?? '')),
        'lastname' => capitalizeNames(trim($_POST['lastname'] ?? '')),
        'suffix' => capitalizeNames(trim($_POST['suffix'] ?? '')),
        'sex' => $_POST['sex'] ?? '',
        'birthdate' => $_POST['birthdate'] ?? '',
        'citizenship' => capitalizeNames(trim($_POST['citizenship'] ?? 'filipino')),
        'religion' => capitalizeNames(trim($_POST['religion'] ?? '')),
        'civil_status' => $_POST['civil_status'] ?? 'Single',
        'educational_attainment' => $_POST['educational_attainment'] ?? null,
        'occupation' => $occupation,
        'business_name' => trim($_POST['business_name'] ?? ''),
        'purok_name' => trim($_POST['purok_name'] ?? ''),
        'voter_status' => $_POST['voter_status'] ?? 'No',
        'email' => trim(strtolower($_POST['email'] ?? '')),
        'mobile_number' => trim($_POST['mobile_number'] ?? ''),
        'status' => 'Active'
    ];
    
    // Handle image upload
    $imagePath = null;
    if (isset($_FILES['resident_image']) && $_FILES['resident_image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = FileUpload::uploadImage($_FILES['resident_image'], 'resident');
        if ($uploadResult['success']) {
            $imagePath = $uploadResult['path'];
        } else {
            Response::error($uploadResult['message'], 400);
            exit;
        }
    }
    
    $data['image'] = $imagePath;
    
    // Validate input with comprehensive duplicate checking
    $validation = Validator::validateResidentWithDuplicates($data, $residentModel);
    
    if (!$validation['valid']) {
        // Delete uploaded image if validation fails
        if ($imagePath) {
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
                'message' => 'A resident with similar information already exists. Please check for duplicates before adding.'
            ]);
        } else {
            Response::error('Validation failed', 400, $validation['errors']);
        }
        exit;
    }
    
    // Find similar residents for warning (even if validation passed)
    $similarResidents = Validator::findSimilarResidents($data, $residentModel);
    if (!empty($similarResidents)) {
        error_log("Warning: Similar residents found when creating new resident: " . json_encode($similarResidents));
    }
    
    // Create resident
    $residentId = $residentModel->create($data);
    
    if ($residentId) {
        $newResident = $residentModel->findById($residentId);
        Response::success('Resident added successfully', [
            'resident_id' => $residentId,
            'resident' => $newResident
        ]);
    } else {
        // Delete uploaded image if database insert fails
        if ($imagePath) {
            FileUpload::deleteFile($imagePath);
        }
        Response::error('Failed to add resident', 500);
    }
    
} catch (Exception $e) {
    error_log("Error in create resident API: " . $e->getMessage());
    Response::error('Internal server error', 500);
}
?>
