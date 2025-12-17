<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['resident_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to create user account'
    ]);
    exit;
}

require_once '../../backend/db.php';
require_once '../../backend/models/Resident.php';
require_once '../../backend/models/UserAccount.php';

try {
    $resident_id = $_SESSION['resident_id'];
    
    // Connect to database
    $pdo = getDBConnection();
    $residentModel = new Resident($pdo);
    $userAccountModel = new UserAccount($pdo);
    
    // Get resident data
    $resident_data = $residentModel->findById($resident_id);
    
    if (!$resident_data) {
        echo json_encode([
            'success' => false,
            'message' => 'Resident data not found'
        ]);
        exit;
    }
    
    // Check if user account already exists
    $existing_account = $userAccountModel->getByResidentId($resident_id);
    
    if ($existing_account) {
        echo json_encode([
            'success' => false,
            'message' => 'User account already exists for this resident'
        ]);
        exit;
    }
    
    // Generate a temporary password (user should change this later)
    $temp_password = 'temp' . rand(1000, 9999);
    
    // Create user account
    $user_data = [
        'resident_id' => $resident_id,
        'email' => $resident_data['Email'],
        'password' => $temp_password, // This will be hashed by the model
        'status' => 'active'
    ];
    
    $user_account_id = $userAccountModel->create($user_data);
    
    if ($user_account_id) {
        // Store user account ID in session
        $_SESSION['user_account_id'] = $user_account_id;
        
        echo json_encode([
            'success' => true,
            'message' => 'User account created successfully!',
            'user_account_id' => $user_account_id,
            'temp_password' => $temp_password,
            'note' => 'Please change your password after login'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create user account'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Create user account error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while creating user account: ' . $e->getMessage()
    ]);
}
?>
