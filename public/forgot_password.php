<?php
session_start();

if (isset($_SESSION['resident_id'])) {
    header('Location: index.php');
    exit();
}

$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['error_message']);

$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

$info_message = $_SESSION['info_message'] ?? '';
unset($_SESSION['info_message']);
?>
<?php
$page_title = "Forgot Password - Barangay Maestrang Kikay";
$additional_css = ['assets/css/auth.css'];
include 'includes/header.php';
?>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h2><i class="fas fa-unlock-alt"></i> Forgot Password</h2>
                <p>Enter your email to receive password reset instructions.</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($info_message): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <?php echo htmlspecialchars($info_message); ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" action="auth/request_password_reset.php" method="POST">
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i>
                        Email
                    </label>
                    <input type="email" id="email" name="email" autocomplete="email" required>
                </div>

                <button type="submit" class="auth-btn">
                    <i class="fas fa-paper-plane"></i>
                    Send Reset Link
                </button>
            </form>

            <div class="auth-footer">
                <p><a href="login.php">Back to Login</a></p>
                <p>Need an account? <a href="register.php">Register here</a></p>
            </div>
        </div>
    </div>

    <script src="assets/js/public-script.js"></script>
    <script src="assets/js/auth.js"></script>
</body>
</html>
