<?php
session_start();

$token = $_GET['token'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['error_message']);

$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

$token_valid = false;
$token_message = '';
$user_email = '';

if ($token) {
    require_once __DIR__ . '/../backend/db.php';
    require_once __DIR__ . '/../backend/email/PasswordResetService.php';

    try {
        $pdo = getDBConnection();
        $resetService = new PasswordResetService($pdo);
        $validation = $resetService->validateToken($token);
        if ($validation['success']) {
            $token_valid = true;
            $user_email = $validation['user']['email'];
        } else {
            $token_message = $validation['message'];
        }
    } catch (Throwable $e) {
        error_log('Reset password token validation failed: ' . $e->getMessage());
        $token_message = 'Unable to validate the reset link at the moment. Please try again later.';
    }
} else {
    $token_message = 'Missing password reset token. Please use the link provided in your email.';
}
?>
<?php
$page_title = "Reset Password - Barangay Maestrang Kikay";
$additional_css = ['assets/css/auth.css'];
include 'includes/header.php';
?>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h2><i class="fas fa-key"></i> Reset Password</h2>
                <p>Choose a new password for your account.</p>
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

            <?php if ($token_message && !$token_valid): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($token_message); ?>
                </div>
            <?php elseif ($token_valid && $user_email): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    Resetting password for <?php echo htmlspecialchars($user_email); ?>
                </div>
            <?php endif; ?>

            <?php if ($token_valid): ?>
                <form class="auth-form" action="auth/reset_password.php" method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i>
                            New Password
                        </label>
                        <input type="password" id="password" name="password" autocomplete="new-password" required minlength="8">
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i>
                            Confirm Password
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required minlength="8">
                    </div>

                    <button type="submit" class="auth-btn">
                        <i class="fas fa-save"></i>
                        Update Password
                    </button>
                </form>
            <?php else: ?>
                <div class="auth-footer">
                    <p><a href="forgot_password.php">Request a new password reset link</a></p>
                </div>
            <?php endif; ?>

            <div class="auth-footer">
                <p><a href="login.php">Return to Login</a></p>
            </div>
        </div>
    </div>

    <script src="assets/js/public-script.js"></script>
    <script src="assets/js/auth.js"></script>
</body>
</html>
