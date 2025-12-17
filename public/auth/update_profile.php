<?php
session_start();
require_once '../../backend/db.php';
require_once '../../backend/models/Resident.php';
require_once '../../backend/models/UserAccount.php';
require_once '../../backend/utils/name_formatter.php';

// Check if user is logged in
if (!isset($_SESSION['resident_id'])) {
    $_SESSION['error_message'] = 'Please login to update your profile';
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Invalid request method';
    header('Location: ../profile.php');
    exit();
}

try {
    $resident_id = $_SESSION['resident_id'];
    $tab = $_POST['tab'] ?? '';
    
    // Connect to database
    $pdo = getDBConnection();
    $residentModel = new Resident($pdo);
    $userAccountModel = new UserAccount($pdo);
    
    // Get current resident data
    $currentData = $residentModel->findById($resident_id);
    if (!$currentData) {
        $_SESSION['error_message'] = 'Resident data not found';
        header('Location: ../profile.php');
        exit();
    }
    
    if ($tab === 'personal') {
        // Handle occupation field (check for custom occupation)
        $occupation = $_POST['occupation'] ?? 'Not Specified';
        if ($occupation === 'Others' && !empty($_POST['customOccupationPublic'])) {
            $occupation = trim($_POST['customOccupationPublic']);
        }
        
        $businessName = trim($_POST['business_name'] ?? '');
        $businessType = trim($_POST['business_type'] ?? '');
        $businessAddress = trim($_POST['business_address'] ?? '');
        $businessDescription = trim($_POST['business_description'] ?? '');
        $requiresBusinessDetails = in_array($occupation, ['Business Owner', 'Self-Employed'], true);

        if (!$requiresBusinessDetails) {
            $businessName = '';
            $businessType = '';
            $businessAddress = '';
            $businessDescription = '';
        }

        // Personal information is now read-only, only update editable fields
        $data = [
            'firstname' => $currentData['Firstname'], // Keep current
            'middlename' => $currentData['Middlename'], // Keep current
            'lastname' => $currentData['Lastname'], // Keep current
            'suffix' => $currentData['Suffix'], // Keep current
            'sex' => $currentData['Sex'], // Keep current
            'birthdate' => $currentData['Birthdate'], // Keep current
            'citizenship' => trim($_POST['citizenship'] ?? 'Filipino'),
            'religion' => trim($_POST['religion'] ?? ''),
            'civil_status' => $_POST['civil_status'] ?? '',
            'educational_attainment' => $_POST['educational_attainment'] ?? null,
            'occupation' => $occupation,
            'business_name' => $businessName,
            'business_type' => $businessType,
            'business_address' => $businessAddress,
            'business_description' => $businessDescription,
            'purok_name' => $_POST['purok_name'] ?? '',
            'voter_status' => $_POST['voter_status'] ?? 'No',
            'email' => $currentData['Email'], // Keep current email
            'mobile_number' => $currentData['Mobile_Number'], // Keep current mobile
            'status' => $currentData['Status'] // Keep current status
        ];
        
        // Validate required fields (only editable ones)
        $required_fields = ['civil_status'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                $missing_fields[] = ucfirst(str_replace('_', ' ', $field));
            }
        }
        
        if (!empty($missing_fields)) {
            $_SESSION['error_message'] = 'Please fill in all required fields: ' . implode(', ', $missing_fields);
            header('Location: ../profile.php');
            exit();
        }
        
        // Define name pattern for validation
        $name_pattern = '/^[a-zA-Z\s\-\.\']+$/';
        
        if (!empty($data['middlename']) && !preg_match($name_pattern, $data['middlename'])) {
            $_SESSION['error_message'] = 'Middle name contains invalid characters';
            header('Location: ../profile.php');
            exit();
        }
        
    } elseif ($tab === 'contact') {
        // Validate and update contact information + ID verification
        $email = trim($_POST['email'] ?? '');
        $mobile_number = trim($_POST['mobile_number'] ?? '');
        $user_account = $userAccountModel->getByResidentId($resident_id);
        $statusLower = $user_account ? strtolower($user_account['status']) : '';
        $verificationDeclined = $statusLower === 'declined';
        $hasLockedVerification = $user_account &&
            !empty($user_account['id_image_front_path']) &&
            !empty($user_account['id_image_back_path']) &&
            !empty($user_account['id_type']) &&
            !empty($user_account['id_number']) &&
            $statusLower === 'approved';
        
        if ($hasLockedVerification) {
            // freeze contact info once an ID has been reviewed
            $email = $currentData['Email'];
            $mobile_number = $currentData['Mobile_Number'];
        } else {
            // Validate required fields
            if (empty($email) || empty($mobile_number)) {
                $_SESSION['error_message'] = 'Email and mobile number are required';
                header('Location: ../profile.php');
                exit();
            }
            
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['error_message'] = 'Invalid email format';
                header('Location: ../profile.php');
                exit();
            }
            
            // Validate mobile number format
            if (!preg_match('/^09\d{9}$/', $mobile_number)) {
                $_SESSION['error_message'] = 'Invalid mobile number format. Use 09XXXXXXXXX';
                header('Location: ../profile.php');
                exit();
            }
            
            // Check if email already exists (excluding current user)
            if ($residentModel->emailExists($email, $resident_id)) {
                $_SESSION['error_message'] = 'Email address is already registered by another resident';
                header('Location: ../profile.php');
                exit();
            }
            
            // Check if mobile number already exists (excluding current user)
            $sql = "SELECT COUNT(*) FROM resident_information WHERE Mobile_Number = ? AND Resident_ID != ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$mobile_number, $resident_id]);
            if ($stmt->fetchColumn() > 0) {
                $_SESSION['error_message'] = 'Mobile number is already registered by another resident';
                header('Location: ../profile.php');
                exit();
            }
        }
        
        // Handle ID verification upload if provided
        $id_image_front_path = null;
        $id_image_back_path = null;
        $id_type = $_POST['id_type'] ?? '';
        $id_number = trim($_POST['id_number'] ?? '');
        
        // Check if ID verification is being uploaded
        if (!$hasLockedVerification &&
            !empty($id_type) && !empty($id_number) && 
            isset($_FILES['id_image_front']) && $_FILES['id_image_front']['error'] === UPLOAD_ERR_OK &&
            isset($_FILES['id_image_back']) && $_FILES['id_image_back']['error'] === UPLOAD_ERR_OK) {
            
            // Validate ID fields
            $valid_id_types = ['passport', 'drivers_license', 'national_id', 'sss', 'gsis', 'postal_id', 'voters_id', 'tin_id', 'other'];
            if (!in_array($id_type, $valid_id_types)) {
                $_SESSION['error_message'] = 'Please select a valid ID type';
                header('Location: ../profile.php');
                exit();
            }
            
            if (strlen($id_number) < 5) {
                $_SESSION['error_message'] = 'ID number must be at least 5 characters long';
                header('Location: ../profile.php');
                exit();
            }
            
            // Validate file type and size for both images
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
            $max_size = 5 * 1024 * 1024; // 5MB

            // Validate front image
            if (!in_array($_FILES['id_image_front']['type'], $allowed_types)) {
                $_SESSION['error_message'] = 'ID front image must be JPG, JPEG, or PNG format';
                header('Location: ../profile.php');
                exit();
            }

            if ($_FILES['id_image_front']['size'] > $max_size) {
                $_SESSION['error_message'] = 'ID front image must be smaller than 5MB';
                header('Location: ../profile.php');
                exit();
            }

            // Validate back image
            if (!in_array($_FILES['id_image_back']['type'], $allowed_types)) {
                $_SESSION['error_message'] = 'ID back image must be JPG, JPEG, or PNG format';
                header('Location: ../profile.php');
                exit();
            }

            if ($_FILES['id_image_back']['size'] > $max_size) {
                $_SESSION['error_message'] = 'ID back image must be smaller than 5MB';
                header('Location: ../profile.php');
                exit();
            }

            // Create uploads directory if it doesn't exist
            $uploads_dir = '../uploads/id_verification';
            if (!is_dir($uploads_dir)) {
                mkdir($uploads_dir, 0755, true);
            }

            // Upload front image
            $front_extension = pathinfo($_FILES['id_image_front']['name'], PATHINFO_EXTENSION);
            $front_filename = uniqid() . '_front_' . time() . '.' . $front_extension;
            $front_target_path = $uploads_dir . '/' . $front_filename;

            if (move_uploaded_file($_FILES['id_image_front']['tmp_name'], $front_target_path)) {
                $id_image_front_path = 'uploads/id_verification/' . $front_filename;
            } else {
                $_SESSION['error_message'] = 'Failed to upload ID front image. Please try again.';
                header('Location: ../profile.php');
                exit();
            }

            // Upload back image
            $back_extension = pathinfo($_FILES['id_image_back']['name'], PATHINFO_EXTENSION);
            $back_filename = uniqid() . '_back_' . time() . '.' . $back_extension;
            $back_target_path = $uploads_dir . '/' . $back_filename;

            if (move_uploaded_file($_FILES['id_image_back']['tmp_name'], $back_target_path)) {
                $id_image_back_path = 'uploads/id_verification/' . $back_filename;
            } else {
                // Clean up front image if back upload fails
                if (file_exists($front_target_path)) {
                    unlink($front_target_path);
                }
                $_SESSION['error_message'] = 'Failed to upload ID back image. Please try again.';
                header('Location: ../profile.php');
                exit();
            }
            
            // Update user account with ID verification
            try {
                $user_account = $userAccountModel->getByResidentId($resident_id);
                if ($user_account) {
                    $stmt = $pdo->prepare("
                        UPDATE user_accounts 
                        SET id_image_front_path = ?, id_image_back_path = ?, id_type = ?, id_number = ?, status = 'pending'
                        WHERE resident_id = ?
                    ");
                    $stmt->execute([$id_image_front_path, $id_image_back_path, $id_type, $id_number, $resident_id]);
                }
            } catch (Exception $e) {
                error_log("Error updating user account ID verification: " . $e->getMessage());
            }
        }
        
        // Prepare data for update (keep other fields unchanged)
        $data = [
            'firstname' => $currentData['Firstname'],
            'middlename' => $currentData['Middlename'],
            'lastname' => $currentData['Lastname'],
            'suffix' => $currentData['Suffix'],
            'sex' => $currentData['Sex'],
            'birthdate' => $currentData['Birthdate'],
            'citizenship' => $currentData['Citizenship'],
            'religion' => $currentData['Religion'],
            'civil_status' => $currentData['Civil_Status'],
            'educational_attainment' => $currentData['Educational_Attainment'],
            'occupation' => $currentData['Occupation'],
            'business_name' => $currentData['Business_Name'] ?? null,
            'business_type' => $currentData['Business_Type'] ?? null,
            'business_address' => $currentData['Business_Address'] ?? null,
            'business_description' => $currentData['Business_Description'] ?? null,
            'purok_name' => $currentData['Purok_Name'],
            'voter_status' => $currentData['Voter_Status'],
            'email' => $email,
            'mobile_number' => $mobile_number,
            'status' => $currentData['Status']
        ];
        
    } else {
        $_SESSION['error_message'] = 'Invalid update request';
        header('Location: ../profile.php');
        exit();
    }
    
    // Update the resident record
    $success = $residentModel->update($resident_id, $data);
    
    if ($success) {
        // Get the updated resident data to check profile completion
        $updatedData = $residentModel->findById($resident_id);
        
        // Check if profile is now complete - include ID verification
        $required_fields = [
            'Civil_Status' => 'Civil Status',
            'Educational_Attainment' => 'Educational Attainment',
            'Purok_Name' => 'Purok/Zone',
            'Citizenship' => 'Citizenship',
            'Religion' => 'Religion'
        ];
        
        $profile_completed = true;
        foreach ($required_fields as $field => $label) {
            if (empty($updatedData[$field]) || $updatedData[$field] === '' || $updatedData[$field] === null) {
                $profile_completed = false;
                break;
            }
        }
        
        // Check ID verification status
        $user_account = $userAccountModel->getByResidentId($resident_id);
        $id_verification_complete = false;
        if ($user_account && 
            !empty($user_account['id_image_front_path']) && 
            !empty($user_account['id_image_back_path']) &&
            !empty($user_account['id_type']) && 
            !empty($user_account['id_number'])) {
            $id_verification_complete = true;
        }
        
        // Profile is complete only if both profile fields AND ID verification are complete
        $profile_completed = $profile_completed && $id_verification_complete;
        
        // Update profile completion status in user account
        $userAccountModel->updateProfileCompletion($resident_id, $profile_completed);
        
        // Update session data
        $_SESSION['resident_name'] = $data['firstname'] . ' ' . $data['lastname'];
        $_SESSION['resident_email'] = $data['email'];
        $_SESSION['resident_mobile'] = $data['mobile_number'];
        $_SESSION['resident_purok'] = $data['purok_name'];
        
        if ($tab === 'personal') {
            if ($profile_completed) {
                $_SESSION['success_message'] = 'Personal information updated successfully! Your profile is now complete and you can request e-certificates.';
            } else {
                $_SESSION['success_message'] = 'Personal information updated successfully!';
            }
        } else {
            if ($id_image_front_path && $id_image_back_path) {
                $_SESSION['success_message'] = 'Contact information and ID verification updated successfully! Your account is now pending admin approval.';
            } else {
                $_SESSION['success_message'] = 'Contact information updated successfully!';
            }
        }
    } else {
        $_SESSION['error_message'] = 'Failed to update profile. Please try again.';
    }
    
    header('Location: ../profile.php');
    exit();
    
} catch (PDOException $e) {
    error_log("Profile update error: " . $e->getMessage());
    
    // Check for duplicate entry error
    if ($e->getCode() == 23000) {
        $_SESSION['error_message'] = 'Email or mobile number is already registered';
    } else {
        $_SESSION['error_message'] = 'Database error. Please try again later.';
    }
    
    header('Location: ../profile.php');
    exit();
} catch (Exception $e) {
    error_log("Profile update error: " . $e->getMessage());
    $_SESSION['error_message'] = 'An error occurred while updating your profile. Please try again.';
    header('Location: ../profile.php');
    exit();
}
?>
