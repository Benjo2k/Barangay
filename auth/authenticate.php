<?php
// authenticate.php - Handle login authentication
session_start();

// Load credentials from file
function loadCredentials() {
    // Try multiple locations for credentials file
    $docRoot = $_SERVER['DOCUMENT_ROOT'];
    $locations = [
        $docRoot . '/Barangay system/auth/credentials.json',
        $docRoot . '/Barangay system/credentials.json',
        __DIR__ . '/credentials.json',
        __DIR__ . '/../credentials.json'
    ];

    foreach ($locations as $credentialsFile) {
        if (file_exists($credentialsFile)) {
            $content = @file_get_contents($credentialsFile);
            if ($content !== false) {
                $decoded = @json_decode($content, true);
                if ($decoded !== null) {
                    return $decoded;
                }
            }
        }
    }

    // Fallback to default credentials if file doesn't exist
    return [
        'username' => 'secretary',
        'password' => 'secretary123',
        'full_name' => 'Barangay Secretary',
        'role' => 'System Administrator'
    ];
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    // Check if fields are empty
    if (empty($username) || empty($password)) {
        header("Location: login.php?error=empty_fields");
        exit();
    }
    
    // Load current credentials
    $credentials = loadCredentials();
    
    // Check admin credentials
    if ($credentials['username'] === $username && $credentials['password'] === $password) {
        // Admin login successful
        $_SESSION['logged_in'] = true;
        $_SESSION['username'] = $username;
        $_SESSION['full_name'] = $credentials['full_name'];
        $_SESSION['role'] = $credentials['role'];
        $_SESSION['is_admin'] = true;
        
        // Redirect to admin dashboard
        header("Location: ../dashboard/dashboard.php");
        exit();
    } else {
        // Invalid credentials
        header("Location: login.php?error=invalid_credentials");
        exit();
    }
} else {
    // If not POST request, redirect to login
    header("Location: login.php");
    exit();
}
?>
