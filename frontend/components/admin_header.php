<?php
/**
 * Admin Header Include
 * 
 * This include provides the complete HTML head section and top header
 * for all admin pages in the Barangay Management System.
 * 
 * Usage:
 * $page_title = 'Page Title';
 * $page_icon = 'fa-icon-name'; // Optional, defaults to fa-home
 * $additional_css = ['path/to/custom.css']; // Optional
 * include 'components/admin_header.php';
 */

// Default values if not set
if (!isset($page_title)) {
    $page_title = 'Barangay Maestrang Kikay BIMS';
}
if (!isset($page_icon)) {
    $page_icon = 'fa-home';
}
if (!isset($additional_css)) {
    $additional_css = [];
}

// Determine if we're in dashboard folder or frontend folder
$is_dashboard = (basename(dirname($_SERVER['SCRIPT_NAME'])) === 'dashboard');
$base_path = $is_dashboard ? '../frontend/' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Barangay Management System</title>
    <link rel="icon" type="image/png" href="../uploads/logo.png">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Core Admin Styles -->
    <link rel="stylesheet" href="<?php echo $base_path; ?>components/sidebar.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/modal.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/admin-compact.css?v=<?php echo time(); ?>">
    
    <!-- Additional CSS files -->
    <?php foreach ($additional_css as $css_file): ?>
    <link rel="stylesheet" href="<?php echo $base_path . htmlspecialchars($css_file); ?>?v=<?php echo time(); ?>">
    <?php endforeach; ?>
</head>
<body>
    <?php include $base_path . 'components/sidebar.php'; ?>
    
    <div class="main-content">
        <!-- Top Header -->
        <div class="top-header">
            <span class="header-title"><?php echo htmlspecialchars($page_title); ?></span>
            <button class="mobile-nav-toggle" id="mobileNavToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <div class="content-wrapper">
