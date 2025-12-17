<?php
session_start();
require_once '../../backend/db.php';
require_once '../../backend/models/UserAccount.php';
require_once '../../backend/email/EmailVerificationService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Invalid request method';
    header('Location: ../login.php');
    exit();
}

try {
    // Get form data
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate required fields
    if (empty($email) || empty($password)) {
        $_SESSION['error_message'] = 'Email and password are required';
        header('Location: ../login.php');
        exit();
    }

    // Validate email format for all accounts
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = 'Invalid email format';
        header('Location: ../login.php');
        exit();
    }

    // Connect to database
    $pdo = getDBConnection();
    $userAccountModel = new UserAccount($pdo);

    // Check if user exists first
    $user = $userAccountModel->getByEmail($email);
    if (!$user) {
        error_log("Login failed: User not found with email: $email");
        $_SESSION['error_message'] = 'No account found with this email address. Please register first.';
        header('Location: ../login.php');
        exit();
    }

    // Test password verification
    if (!password_verify($password, $user['password_hash'])) {
        error_log("Login failed: Invalid password for email: $email");
        $_SESSION['error_message'] = 'Invalid password. Please check your password and try again.';
        header('Location: ../login.php');
        exit();
    }

    // Authenticate user (this should now succeed)
    $user = $userAccountModel->authenticate($email, $password);

    if (!$user) {
        error_log("Login failed: Authentication method failed for email: $email");
        $_SESSION['error_message'] = 'Authentication failed. Please try again.';
        header('Location: ../login.php');
        exit();
    }

    // Check if account is active or approved
    if (!in_array($user['status'], ['active', 'approved'])) {
        $statusMessage = '';
        switch ($user['status']) {
            case 'pending':
                $statusMessage = 'Your account is pending approval. Please wait for administrator approval.';
                break;
            case 'declined':
                $statusMessage = 'Your account has been declined. Please contact the administrator.';
                break;
            case 'suspended':
                $statusMessage = 'Your account has been suspended. Please contact the administrator.';
                break;
            case 'inactive':
                $statusMessage = 'Your account is inactive. Please contact the administrator.';
                break;
            default:
                $statusMessage = 'Your account is not active. Please contact the administrator.';
        }
        $_SESSION['error_message'] = $statusMessage;
        header('Location: ../login.php');
        exit();
    }

    // Determine redirect target upfront
    $role = $user['role'] ?? 'user';
    $redirect_url = '../index.php';
    if ($role === 'admin') {
        $redirect_url = '../../dashboard/dashboard.php';
    } else {
        if (isset($_GET['redirect'])) {
            $redirect_url = $_GET['redirect'];
            $_SESSION['redirect_after_login'] = $redirect_url;
        } elseif (isset($_SESSION['redirect_after_login'])) {
            $redirect_url = $_SESSION['redirect_after_login'];
            unset($_SESSION['redirect_after_login']);
        }
    }

    if (empty($user['email_verified'])) {
        $verificationService = new EmailVerificationService($pdo);
        $code = $verificationService->createVerificationCode((int)$user['id']);
        $verificationService->sendVerificationCodeEmail(
            $user['email'],
            trim(($user['Firstname'] ?? '') . ' ' . ($user['Lastname'] ?? '')) ?: 'Resident',
            $code
        );

        $_SESSION['verification_payload'] = [
            'user_id' => (int)$user['id'],
            'role' => $role,
            'redirect' => $redirect_url,
            'auto_login' => true,
            'resident' => [
                'resident_id' => $user['resident_id'],
                'name' => trim(($user['Firstname'] ?? '') . ' ' . ($user['Lastname'] ?? '')),
                'email' => $user['email'],
                'mobile' => $user['Mobile_Number'],
                'purok' => $user['Purok_Name']
            ],
            'admin' => [
                'full_name' => trim(($user['Firstname'] ?? '') . ' ' . ($user['Lastname'] ?? '')) ?: 'Administrator',
                'username' => $user['email'],
                'resident_id' => $user['resident_id']
            ]
        ];
        $_SESSION['verification_email'] = $user['email'];
        $_SESSION['verification_name'] = trim(($user['Firstname'] ?? '') . ' ' . ($user['Lastname'] ?? '')) ?: 'Resident';
        $_SESSION['verification_notice'] = 'A verification code was sent to ' . $user['email'] . '. Enter the code to continue.';
        $_SESSION['success_message'] = 'Verification code sent to ' . $user['email'] . '.';
        $_SESSION['pending_verification_email'] = $user['email'];

        header('Location: ../verify_email.php');
        exit();
    }

    // Role-based login handling

    if ($role === 'admin') {
        // Admin login (database-based)
        $_SESSION['logged_in'] = true;
        $_SESSION['is_admin'] = true;
        $_SESSION['role'] = 'admin';
        $_SESSION['username'] = $user['email'];
        $_SESSION['full_name'] = trim(($user['Firstname'] ?? '') . ' ' . ($user['Lastname'] ?? '')) ?: 'Administrator';
        // Store user account linkage for settings (change email/password)
        $_SESSION['user_account_id'] = $user['id'];
        $_SESSION['resident_id'] = $user['resident_id'];

        header('Location: ' . $redirect_url);
        exit();
    }

    // Resident / normal user login
    $_SESSION['resident_id'] = $user['resident_id'];
    $_SESSION['user_account_id'] = $user['id'];
    $_SESSION['resident_name'] = $user['Firstname'] . ' ' . $user['Lastname'];
    $_SESSION['resident_email'] = $user['email'];
    $_SESSION['resident_mobile'] = $user['Mobile_Number'];
    $_SESSION['resident_purok'] = $user['Purok_Name'];
    $_SESSION['login_time'] = time();

    $_SESSION['success_message'] = 'Welcome back, ' . $user['Firstname'] . '!';
    header('Location: ' . $redirect_url);
    exit();

} catch (PDOException $e) {
    error_log("Login error: " . $e->getMessage());
    $_SESSION['error_message'] = 'Database error. Please try again later.';
    header('Location: ../login.php');
    exit();
} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    $_SESSION['error_message'] = 'An error occurred. Please try again.';
    header('Location: ../login.php');
    exit();
}
?>
