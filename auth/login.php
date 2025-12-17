<?php
session_start();

// Admin login now handled via public login page
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: ../dashboard/dashboard.php");
    exit();
}

header("Location: ../public/login.php");
exit();
