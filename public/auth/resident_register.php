<?php
session_start();
require_once '../../backend/db.php';
require_once '../../backend/models/Resident.php';
require_once '../../backend/models/UserAccount.php';
require_once '../../backend/email/EmailVerificationService.php';
require_once '../../backend/utils/name_formatter.php';

/**
 * Uploads an ID image (front/back) to the public uploads directory.
 *
 * @param array $file The $_FILES entry
 * @param string $suffix Either 'front' or 'back' used for filenames and messages
 * @param array $uploadedFiles Reference to a list of absolute paths for cleanup on failure
 * @return string Relative path that can be stored in the database
 * @throws Exception When validation or the upload fails
 */
function uploadRegistrationIdImage(array $file, string $suffix, array &$uploadedFiles): string {
    $label = $suffix === 'front' ? 'front' : 'back';
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    $allowedExtensions = ['jpg', 'jpeg', 'png'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Failed to upload ID {$label} image. Please try again.");
    }

    if ($file['size'] > $maxSize) {
        throw new Exception("ID {$label} image must be smaller than 5MB");
    }

    $detectedType = $file['type'] ?? '';
    if (!in_array($detectedType, $allowedTypes, true)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detectedType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
        if (!in_array($detectedType, $allowedTypes, true)) {
            throw new Exception("ID {$label} image must be in JPG or PNG format");
        }
    }

    $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedExtensions, true)) {
        throw new Exception("ID {$label} image must be in JPG or PNG format");
    }

    $publicDir = dirname(__DIR__);
    $uploadsDir = $publicDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'id_verification';
    if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0755, true) && !is_dir($uploadsDir)) {
        throw new Exception('Unable to create uploads directory for ID verification');
    }

    $filename = uniqid('id_', true) . "_{$suffix}." . $extension;
    $absolutePath = $uploadsDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
        throw new Exception("Failed to upload ID {$label} image. Please try again.");
    }

    $uploadedFiles[] = $absolutePath;
    return 'uploads/id_verification/' . $filename;
}

/**
 * Deletes any files that were uploaded before an error occurred.
 *
 * @param array $files Absolute file paths
 */
function cleanupUploadedFiles(array $files): void {
    foreach ($files as $filePath) {
        if ($filePath && file_exists($filePath)) {
            @unlink($filePath);
        }
    }
}

$uploadedFiles = [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Invalid request method';
    header('Location: ../register.php');
    exit();
}

try {
    // Get and validate form data
    $data = [
        'firstname' => capitalizeNames(trim($_POST['firstname'] ?? '')),
        'middlename' => '', // Will be filled in profile
        'lastname' => capitalizeNames(trim($_POST['lastname'] ?? '')),
        'suffix' => '', // Will be filled in profile
        'sex' => $_POST['sex'] ?? '',
        'birthdate' => $_POST['birthdate'] ?? '',
        'citizenship' => 'Filipino', // Default value
        'religion' => '', // Will be filled in profile
        'civil_status' => 'Single', // Default value - will be updated in profile
        'educational_attainment' => null, // Will be filled in profile
        'purok_name' => '', // Will be filled in profile
        'voter_status' => 'No', // Default value
        'email' => trim($_POST['email'] ?? ''),
        'mobile_number' => trim($_POST['mobile_number'] ?? ''),
        'status' => 'Active',
        'profile_completed' => false, // Track if profile is complete
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? ''
    ];

    // Validate required fields (simplified for basic registration)
    $required_fields = ['firstname', 'lastname', 'sex', 'birthdate', 'email', 'mobile_number', 'password', 'confirm_password'];
    $missing_fields = [];

    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            $missing_fields[] = ucfirst(str_replace('_', ' ', $field));
        }
    }

    if (!empty($missing_fields)) {
        $_SESSION['error_message'] = 'Please fill in all required fields: ' . implode(', ', $missing_fields);
        header('Location: ../register.php');
        exit();
    }

    // Validate email format
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = 'Invalid email format';
        header('Location: ../register.php');
        exit();
    }

    // Validate mobile number format (Philippine format)
    if (!preg_match('/^09\d{9}$/', $data['mobile_number'])) {
        $_SESSION['error_message'] = 'Invalid mobile number format. Use 09XXXXXXXXX';
        header('Location: ../register.php');
        exit();
    }

    // Validate password
    if (strlen($data['password']) < 8) {
        $_SESSION['error_message'] = 'Password must be at least 8 characters long';
        header('Location: ../register.php');
        exit();
    }

    // Validate password confirmation
    if ($data['password'] !== $data['confirm_password']) {
        $_SESSION['error_message'] = 'Passwords do not match';
        header('Location: ../register.php');
        exit();
    }

    // Validate birthdate
    $birthdate = new DateTime($data['birthdate']);
    $today = new DateTime();
    $age = $today->diff($birthdate)->y;

    if ($birthdate > $today) {
        $_SESSION['error_message'] = 'Birthdate cannot be in the future';
        header('Location: ../register.php');
        exit();
    }

    if ($age > 120) {
        $_SESSION['error_message'] = 'Please enter a valid birthdate';
        header('Location: ../register.php');
        exit();
    }

    // Validate name fields (only letters, spaces, hyphens, apostrophes)
    $name_pattern = '/^[a-zA-Z\s\-\'\.]+$/';
    if (!preg_match($name_pattern, $data['firstname'])) {
        $_SESSION['error_message'] = 'First name contains invalid characters';
        header('Location: ../register.php');
        exit();
    }

    if (!preg_match($name_pattern, $data['lastname'])) {
        $_SESSION['error_message'] = 'Last name contains invalid characters';
        header('Location: ../register.php');
        exit();
    }

    if (!empty($data['middlename']) && !preg_match($name_pattern, $data['middlename'])) {
        $_SESSION['error_message'] = 'Middle name contains invalid characters';
        header('Location: ../register.php');
        exit();
    }

    // Check terms and data consent
    if (!isset($_POST['terms']) || !isset($_POST['data_consent'])) {
        $_SESSION['error_message'] = 'You must agree to the terms and conditions and data consent';
        header('Location: ../register.php');
        exit();
    }

    // Validate ID verification fields
    $id_type = $_POST['id_type'] ?? '';
    $id_number = trim($_POST['id_number'] ?? '');
    $valid_id_types = ['passport', 'drivers_license', 'national_id', 'sss', 'gsis', 'postal_id', 'voters_id', 'tin_id', 'other'];

    if (!in_array($id_type, $valid_id_types, true)) {
        $_SESSION['error_message'] = 'Please select a valid ID type';
        header('Location: ../register.php');
        exit();
    }

    if (strlen($id_number) < 5) {
        $_SESSION['error_message'] = 'ID number must be at least 5 characters long';
        header('Location: ../register.php');
        exit();
    }

    if (!isset($_FILES['id_image_front']) || !isset($_FILES['id_image_back'])) {
        $_SESSION['error_message'] = 'Please upload the front and back images of your ID';
        header('Location: ../register.php');
        exit();
    }

    if ($_FILES['id_image_front']['error'] !== UPLOAD_ERR_OK || $_FILES['id_image_back']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error_message'] = 'Please upload the front and back images of your ID';
        header('Location: ../register.php');
        exit();
    }

    $id_image_front_path = uploadRegistrationIdImage($_FILES['id_image_front'], 'front', $uploadedFiles);
    $id_image_back_path = uploadRegistrationIdImage($_FILES['id_image_back'], 'back', $uploadedFiles);

    // Connect to database
    $pdo = getDBConnection();
    $residentModel = new Resident($pdo);
    $userAccountModel = new UserAccount($pdo);

    // Check if email already exists in user accounts
    if ($userAccountModel->emailExists($data['email'])) {
        $_SESSION['error_message'] = 'Email address is already registered';
        header('Location: ../register.php');
        exit();
    }

    // Check if email already exists in resident information (legacy check)
    if ($residentModel->emailExists($data['email'])) {
        $_SESSION['error_message'] = 'Email address is already registered';
        header('Location: ../register.php');
        exit();
    }

    // Check if mobile number already exists
    $sql = "SELECT COUNT(*) FROM resident_information WHERE Mobile_Number = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$data['mobile_number']]);
    if ($stmt->fetchColumn() > 0) {
        $_SESSION['error_message'] = 'Mobile number is already registered';
        header('Location: ../register.php');
        exit();
    }

    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Create the resident record
        $resident_id = $residentModel->create($data);

        if (!$resident_id) {
            throw new Exception('Failed to create resident record');
        }

        // Create user account and attach the uploaded ID so admins can verify before approval
        $user_account_id = $userAccountModel->create($resident_id, $data['email'], $data['password']);

        if (!$user_account_id) {
            throw new Exception('Failed to create user account');
        }

        $idUpdateStmt = $pdo->prepare("
            UPDATE user_accounts 
            SET id_image_front_path = ?, id_image_back_path = ?, id_type = ?, id_number = ?, submitted_at = CURRENT_TIMESTAMP, status = 'pending'
            WHERE id = ?
        ");
        $idUpdateResult = $idUpdateStmt->execute([
            $id_image_front_path,
            $id_image_back_path,
            $id_type,
            $id_number,
            $user_account_id
        ]);

        if (!$idUpdateResult) {
            throw new Exception('Failed to attach ID verification to the account');
        }

        // Commit transaction
        $pdo->commit();

        // Generate verification code and send email
        $verificationService = new EmailVerificationService($pdo);
        $code = $verificationService->createVerificationCode((int)$user_account_id);

        $emailSent = $verificationService->sendVerificationCodeEmail(
            $data['email'],
            $data['firstname'] . ' ' . $data['lastname'],
            $code
        );

        $_SESSION['verification_payload'] = [
            'user_id' => (int)$user_account_id,
            'role' => 'user',
            'redirect' => '../profile.php',
            'auto_login' => false,
            'resident' => [
                'resident_id' => $resident_id,
                'name' => $data['firstname'] . ' ' . $data['lastname'],
                'email' => $data['email'],
                'mobile' => $data['mobile_number'],
                'purok' => $data['purok_name'],
            ],
            'admin' => [
                'full_name' => $data['firstname'] . ' ' . $data['lastname'],
                'username' => $data['email'],
                'resident_id' => $resident_id,
            ],
        ];

        $_SESSION['verification_email'] = $data['email'];
        $_SESSION['verification_name'] = $data['firstname'] . ' ' . $data['lastname'];
        $_SESSION['verification_notice'] = $emailSent
            ? 'We sent a verification code to ' . $data['email'] . '. Enter the code below to verify your email. After verification, an administrator must approve your account before you can log in.'
            : 'We could not send the verification email automatically. Click "Resend code" after verifying your email address.';
        $_SESSION['pending_verification_email'] = $data['email'];
        $_SESSION['success_message'] = $emailSent
            ? 'Registration successful! Please verify your email and wait for administrator approval.'
            : 'Registration successful! You can request a verification code on the next screen after verifying your email address.';

        // Redirect to verification page before login
        // Upload succeeded and account created; prevent cleanup on success
        $uploadedFiles = [];
        header('Location: ../verify_email.php');
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction
        $pdo->rollback();
        throw $e;
    }

} catch (PDOException $e) {
    cleanupUploadedFiles($uploadedFiles);
    error_log("Registration error: " . $e->getMessage());
    
    // Check for duplicate entry error
    if ($e->getCode() == 23000) {
        $_SESSION['error_message'] = 'Email or mobile number is already registered';
    } else {
        $_SESSION['error_message'] = 'Database error. Please try again later.';
    }
    
    header('Location: ../register.php');
    exit();
} catch (Exception $e) {
    cleanupUploadedFiles($uploadedFiles);
    error_log("Registration error: " . $e->getMessage());
    $_SESSION['error_message'] = $e->getMessage();
    header('Location: ../register.php');
    exit();
}
?>
