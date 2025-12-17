<?php
/**
 * Reusable Header Component
 * 
 * Usage: 
 * $page_icon = 'fa-users'; // Font Awesome icon class
 * $page_title = 'Page Title';
 * include 'components/header.php';
 */

// Default values if not set
if (!isset($page_icon)) {
    $page_icon = 'fa-home';
}
if (!isset($page_title)) {
    $page_title = 'Barangay Maestrang Kikay BIMS';
}
?>

<div class="top-header">
    <i class="fas <?php echo htmlspecialchars($page_icon); ?> me-2"></i><?php echo htmlspecialchars($page_title); ?>
</div>
