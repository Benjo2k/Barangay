<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['resident_id'])) {
    header('Location: index.php');
    exit();
}
if (isset($_SESSION['logged_in']) && !empty($_SESSION['is_admin'])) {
    header('Location: ../dashboard/dashboard.php');
    exit();
}

if (empty($_SESSION['verification_payload'])) {
    $_SESSION['error_message'] = 'Please log in first to request a verification code.';
    header('Location: login.php');
    exit();
}

$error_message = '';
if (!empty($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

$success_message = '';
if (!empty($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

$info_message = '';
if (!empty($_SESSION['verification_notice'])) {
    $info_message = $_SESSION['verification_notice'];
}

$verificationEmail = $_SESSION['verification_email'] ?? ($_SESSION['pending_verification_email'] ?? '');
?>
<?php
$page_title = "Verify Email - Barangay Maestrang Kikay";
$additional_css = ['assets/css/auth.css'];
include 'includes/header.php';
?>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h2><i class="fas fa-shield-alt"></i> Email Verification</h2>
                <p>Enter the verification code we sent to your email address to continue logging in.</p>
            </div>

            <?php if ($info_message): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <?php echo htmlspecialchars($info_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" action="auth/verify_email_code.php" method="POST" id="verifyCodeForm">
                <div class="form-group">
                    <label for="code">
                        <i class="fas fa-key"></i>
                        Verification Code
                    </label>
                    <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{4,10}" maxlength="10" required placeholder="Enter 6-digit code">
                    <span class="error-message" id="codeError"></span>
                </div>
                <button type="submit" class="auth-btn">
                    <i class="fas fa-unlock"></i>
                    Verify & Continue
                </button>
            </form>

            <div class="auth-footer">
                <p>Didn't receive the code? <a href="auth/resend_verification_code.php">Resend code</a></p>
                <p>Wrong account? <a href="login.php">Back to login</a></p>
                <?php if ($verificationEmail): ?>
                    <small>Code sent to: <strong><?php echo htmlspecialchars($verificationEmail); ?></strong></small>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="assets/js/public-script.js"></script>
</body>
</html>
