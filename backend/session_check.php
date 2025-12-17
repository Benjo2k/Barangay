<?php
// session_check.php - Check if user is logged in
session_start();

// Check if user is not logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Redirect to login page
    header("Location: ../auth/login.php?error=session_expired");
    exit();
}

// Optional: Check user role if needed
$user_role = $_SESSION['role'] ?? 'unknown';
?>
