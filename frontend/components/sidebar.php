<?php
/**
 * Sidebar Component
 * 
 * Usage:
 * $current_page = 'dashboard'; // or 'officials', 'residence', 'certificates', 'blotter', 'health', 'settings'
 * include 'components/sidebar.php';
 */

// Determine current page if not set
if (!isset($current_page)) {
    $current_page = '';
    $current_file = basename($_SERVER['PHP_SELF'], '.php');
    
    switch ($current_file) {
        case 'dashboard':
            $current_page = 'dashboard';
            break;
        case 'officials':
            $current_page = 'officials';
            break;
        case 'residence':
        case 'household':
        case 'organization':
        case 'businesses':
            $current_page = 'residence';
            break;
        case 'disabilities':
        case 'diseases':
            $current_page = 'health';
            break;
        case 'certificates':
        case 'certificate_management':
            $current_page = 'certificates';
            break;
        case 'blotter':
            $current_page = 'blotter';
            break;
        case 'announcement':
            $current_page = 'announcement';
            break;
        case 'user_management':
            $current_page = 'users';
            break;
        case 'settings':
            $current_page = 'settings';
            break;
        default:
            $current_page = '';
            break;
    }
}


// Determine base path for links - use absolute paths from web root
$base_path = '/Barangay system/';
$current_script = $_SERVER['PHP_SELF'];

// Add class to body to fix layout issues
echo "<script>document.body.classList.add('has-sidebar');</script>";
?>

<!-- Mobile Navigation Overlay -->
<div class="mobile-nav-overlay" id="mobileNavOverlay"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="<?php echo $base_path; ?>uploads/logo.png" alt="Barangay Logo">
        </div>
        <div class="sidebar-title">Barangay Maestrang Kikay BIMS</div>
    </div>
    
    <nav class="nav-menu">
        <div class="nav-menu-items">
            <a href="<?php echo $base_path; ?>dashboard/dashboard.php" class="nav-item <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">
                <div class="nav-icon"><i class="fas fa-chart-bar"></i></div>
                <div class="nav-text">Dashboard</div>
            </a>
            <a href="<?php echo $base_path; ?>frontend/officials.php" class="nav-item <?php echo $current_page === 'officials' ? 'active' : ''; ?>">
                <div class="nav-icon"><i class="fas fa-users"></i></div>
                <div class="nav-text">Barangay Officials</div>
            </a>
            <div class="nav-item-dropdown <?php echo $current_page === 'residence' ? 'open' : ''; ?>">
                <div class="nav-item <?php echo $current_page === 'residence' ? 'active' : ''; ?>">
                    <div class="nav-icon"><i class="fas fa-users"></i></div>
                    <div class="nav-text">Residents</div>
                    <div class="dropdown-arrow"><i class="fas fa-chevron-down"></i></div>
                </div>
                <div class="submenu">
                    <a href="<?php echo $base_path; ?>frontend/residence.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'residence.php' ? 'active' : ''; ?>">
                        <div class="nav-icon"><i class="fas fa-user"></i></div>
                        <div class="nav-text">Resident List</div>
                    </a>
                    <a href="<?php echo $base_path; ?>frontend/businesses.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'businesses.php' ? 'active' : ''; ?>">
                        <div class="nav-icon"><i class="fas fa-briefcase"></i></div>
                        <div class="nav-text">Businesses</div>
                    </a>
                    <a href="<?php echo $base_path; ?>frontend/household.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'household.php' ? 'active' : ''; ?>">
                        <div class="nav-icon"><i class="fas fa-home"></i></div>
                        <div class="nav-text">Household</div>
                    </a>
                    <a href="<?php echo $base_path; ?>frontend/organization.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'organization.php' ? 'active' : ''; ?>">
                        <div class="nav-icon"><i class="fas fa-users-cog"></i></div>
                        <div class="nav-text">Organization</div>
                    </a>
                </div>
            </div>
            <div class="nav-item-dropdown <?php echo $current_page === 'health' ? 'open' : ''; ?>">
                <div class="nav-item <?php echo $current_page === 'health' ? 'active' : ''; ?>">
                    <div class="nav-icon"><i class="fas fa-heartbeat"></i></div>
                    <div class="nav-text">Health Records</div>
                    <div class="dropdown-arrow"><i class="fas fa-chevron-down"></i></div>
                </div>
                <div class="submenu">
                    <a href="<?php echo $base_path; ?>frontend/disabilities.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'disabilities.php' ? 'active' : ''; ?>">
                        <div class="nav-icon"><i class="fas fa-wheelchair"></i></div>
                        <div class="nav-text">Disabilities</div>
                    </a>
                    <a href="<?php echo $base_path; ?>frontend/diseases.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'diseases.php' ? 'active' : ''; ?>">
                        <div class="nav-icon"><i class="fas fa-virus"></i></div>
                        <div class="nav-text">Diseases</div>
                    </a>
                </div>
            </div>
            <a href="<?php echo $base_path; ?>frontend/certificates.php" class="nav-item <?php echo $current_page === 'certificates' ? 'active' : ''; ?>">
                <div class="nav-icon"><i class="fas fa-certificate"></i></div>
                <div class="nav-text">E-Certificates</div>
            </a>
            <a href="<?php echo $base_path; ?>frontend/blotter.php" class="nav-item <?php echo $current_page === 'blotter' ? 'active' : ''; ?>">
                <div class="nav-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="nav-text">Blotter Records</div>
            </a>
            <a href="<?php echo $base_path; ?>frontend/announcement.php" class="nav-item <?php echo $current_page === 'announcement' ? 'active' : ''; ?>">
                <div class="nav-icon"><i class="fas fa-newspaper"></i></div>
                <div class="nav-text">News & Announcements</div>
            </a>
            <a href="<?php echo $base_path; ?>frontend/user_management.php" class="nav-item <?php echo $current_page === 'users' ? 'active' : ''; ?>">
                <div class="nav-icon"><i class="fas fa-id-card"></i></div>
                <div class="nav-text">User Accounts</div>
            </a>
            <a href="<?php echo $base_path; ?>frontend/settings.php" class="nav-item <?php echo $current_page === 'settings' ? 'active' : ''; ?>">
                <div class="nav-icon"><i class="fas fa-cog"></i></div>
                <div class="nav-text">Settings</div>
            </a>
        </div>
        <a href="<?php echo $base_path; ?>auth/logout.php" class="nav-item logout">
            <div class="nav-icon"><i class="fas fa-power-off"></i></div>
            <div class="nav-text">Log Out</div>
        </a>
    </nav>
</div>
