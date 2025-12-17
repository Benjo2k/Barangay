<?php
header('Content-Type: application/json');

// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit;
}

// Include required files
require_once '../../db.php';
require_once '../../config/barangay_config.php';
require_once '../../email/MailTransport.php';
require_once '../../models/UserAccount.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

try {
    // Get JSON input
    $raw_input = file_get_contents('php://input');
    $input = json_decode($raw_input, true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid JSON input'
        ]);
        exit;
    }

    $userId = intval($input['user_id'] ?? $input['id'] ?? 0);
    $status = strtolower(trim($input['status'] ?? ''));

    // Validate input
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid user ID'
        ]);
        exit;
    }

    $valid_statuses = ['pending', 'declined', 'approved', 'active', 'inactive', 'suspended'];
    if (!in_array($status, $valid_statuses)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid status value'
        ]);
        exit;
    }

    // Connect to database
    $pdo = getDBConnection();
    $userAccountModel = new UserAccount($pdo);

    // Fetch current user data
    $userAccount = $userAccountModel->getById($userId);
    if (!$userAccount) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User account not found'
        ]);
        exit;
    }

    $currentStatus = strtolower($userAccount['status'] ?? '');
    $shouldSendApprovalEmail = ($status === 'approved' && $currentStatus !== 'approved');

    // Update user status
    $success = $userAccountModel->updateStatus($userId, $status);

    if ($success) {
        $emailResult = null;
        if ($shouldSendApprovalEmail && !empty($userAccount['email'])) {
            try {
                $mailTransport = new MailTransport();
                $recipientName = trim(($userAccount['firstname'] ?? '') . ' ' . ($userAccount['lastname'] ?? ''));
                $recipientName = $recipientName !== '' ? $recipientName : ($userAccount['email'] ?? 'Resident');
                $barangayName = defined('BARANGAY_FULL_NAME') ? BARANGAY_FULL_NAME : 'Barangay Information Management System';
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? '';
                $loginUrl = $host !== '' ? $scheme . '://' . $host . '/public/login.php' : '';

                $subject = "Your {$barangayName} account has been approved";
                $loginActionHtml = $loginUrl !== ''
                    ? "<p><a href=\"{$loginUrl}\" target=\"_blank\" rel=\"noopener\">Log in to your account</a></p>"
                    : '';
                $loginActionText = $loginUrl !== ''
                    ? "\nLog in here: {$loginUrl}\n"
                    : '';

                $htmlBody = "
                    <p>Hello {$recipientName},</p>
                    <p>Your account for {$barangayName} has been approved. You can now access the online services and submit requests.</p>
                    {$loginActionHtml}
                    <p>If you have any questions, please contact the barangay office.</p>
                    <p>-- {$barangayName}</p>
                ";

                $textBody = "Hello {$recipientName},\n\n"
                    . "Your account for {$barangayName} has been approved. You can now access the online services and submit requests."
                    . $loginActionText
                    . "\nIf you have any questions, please contact the barangay office.\n\n"
                    . "-- {$barangayName}";

                $emailResult = $mailTransport->send($userAccount['email'], $recipientName, $subject, $htmlBody, $textBody);

                if (!$emailResult['success']) {
                    error_log("UserAccount update: failed to send approval email to {$userAccount['email']}" . (isset($emailResult['message']) ? ' - ' . $emailResult['message'] : ''));
                }
            } catch (Exception $mailException) {
                error_log('UserAccount update: approval email error - ' . $mailException->getMessage());
            }
        }

        echo json_encode([
            'success' => true,
            'message' => 'User status updated successfully',
            'approval_email_sent' => $emailResult['success'] ?? false
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update user status'
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
