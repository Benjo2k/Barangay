<?php
// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get current page for active navigation highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Barangay Maestrang Kikay - Official Website'; ?></title>
    <link rel="icon" type="image/png" href="../uploads/logo.png">
    <link rel="stylesheet" href="assets/css/public-style.css">
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <?php
    // Hero images for homepage
    if ($current_page === 'index.php') {
        // Collect hero background images from uploads directory
        $uploadDir = realpath(__DIR__ . '/../../uploads');
        $heroImages = [];
        if ($uploadDir && is_dir($uploadDir)) {
            $entries = scandir($uploadDir);
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') continue;
                $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png','webp'])) continue;
                // Prefer filenames that indicate background use
                if (preg_match('/(background|bg|hero)/i', $entry)) {
                    $heroImages[] = "../uploads/" . $entry;
                }
            }
            // If no explicit background-like files found, fall back to any images (limit 10)
            if (empty($heroImages)) {
                foreach ($entries as $entry) {
                    if ($entry === '.' || $entry === '..') continue;
                    $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg','jpeg','png','webp'])) continue;
                    $heroImages[] = "../uploads/" . $entry;
                    if (count($heroImages) >= 10) break;
                }
            }
        }
        ?>
        <script>
            window.heroBackgrounds = <?php echo json_encode(array_values($heroImages)); ?>;
        </script>
        <?php
    }
    ?>
    <?php if (isset($additional_head_content)): ?>
        <?php echo $additional_head_content; ?>
    <?php endif; ?>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <a href="index.php" class="logo-link">
                    <img src="../uploads/logo.png" alt="Barangay Logo" class="logo-img">
                    <span class="logo-text">Barangay Maestrang Kikay</span>
                </a>
            </div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="index.php" class="nav-link <?php echo ($current_page === 'index.php') ? 'active' : ''; ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a href="e-certificates.php" class="nav-link <?php echo ($current_page === 'e-certificates.php') ? 'active' : ''; ?>">E-Certificates</a>
                </li>
                <li class="nav-item">
                    <a href="news.php" class="nav-link <?php echo ($current_page === 'news.php') ? 'active' : ''; ?>">News & Updates</a>
                </li>
                <li class="nav-item">
                    <a href="about.php" class="nav-link <?php echo ($current_page === 'about.php') ? 'active' : ''; ?>">About Us</a>
                </li>
                <?php if (isset($_SESSION['resident_id'])): ?>
                <li class="nav-item nav-user-menu">
                    <a href="#" class="nav-link user-dropdown-toggle">
                        <i class="fas fa-user-circle"></i>
                        <?php echo htmlspecialchars($_SESSION['resident_name']); ?>
                        <i class="fas fa-chevron-down"></i>
                    </a>
                    <div class="user-dropdown">
                        <div class="user-info">
                            <strong><?php echo htmlspecialchars($_SESSION['resident_name']); ?></strong>
                            <small><?php echo htmlspecialchars($_SESSION['resident_email']); ?></small>
                        </div>
                        <hr>
                        <a href="profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="my-applications.php" class="dropdown-item">
                            <i class="fas fa-file-alt"></i> My Applications
                        </a>
                        <hr>
                        <a href="auth/resident_logout.php" class="dropdown-item logout">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </li>
                <?php else: ?>
                <li class="nav-item">
                    <a href="login.php" class="nav-link login-btn">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            <div class="hamburger">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </div>
        </div>
    </nav>
