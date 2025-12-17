<?php
/**
 * Certificate Generation API
 * Uses static templates instead of database templates
 */

session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['resident_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit;
}

require_once '../../db.php';
require_once '../../models/ResidentBusiness.php';
require_once '../../../public/templates/certificate_generator.php';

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
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid JSON input'
        ]);
        exit;
    }

    $certificateType = $input['certificate_type'] ?? '';
    $certificateData = $input['data'] ?? [];

    // Validate certificate type
    $availableTypes = CertificateGenerator::getAvailableTypes();
    if (!array_key_exists($certificateType, $availableTypes)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid certificate type'
        ]);
        exit;
    }

    // Add current date if not provided
    if (empty($certificateData['date'])) {
        $certificateData['date'] = date('jS \d\a\y \o\f F, Y');
    }

    // Validate required data
    CertificateGenerator::validateData($certificateType, $certificateData);

    // Generate certificate HTML
    $certificateHtml = CertificateGenerator::generate($certificateType, $certificateData);

    // Save certificate request to database
    $pdo = getDBConnection();
    $businessModel = new ResidentBusiness($pdo);

    // Get certificate ID
    $certStmt = $pdo->prepare("SELECT Certificate_ID FROM Certificate WHERE Name = ? LIMIT 1");
    $certName = $availableTypes[$certificateType] ?? 'Barangay Clearance';
    $certStmt->execute([$certName]);
    $certificateId = $certStmt->fetchColumn();

    if (!$certificateId) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Certificate type not found in database'
        ]);
        exit;
    }

    $businessId = null;
    if ($certificateType === 'permit') {
        $businessPayload = [
            'business_name' => $certificateData['business_name'] ?? null,
            'business_type' => $certificateData['business_type'] ?? null,
            'business_address' => $certificateData['business_address'] ?? null,
            'business_description' => $certificateData['business_description'] ?? null,
        ];
        $businessId = $businessModel->upsertBusinessForResident($_SESSION['resident_id'], $businessPayload);
    }

    $stmt = $pdo->prepare("
        INSERT INTO Request
        (Resident_ID, Certificate_ID, Business_ID, Date_Request, Handled_by, Purpose, Status)
        VALUES (?, ?, ?, NOW(), ?, ?, 'pending')
    ");

    $stmt->execute([
        $_SESSION['resident_id'],
        $certificateId,
        $businessId,
        $certificateData['full_name'] ?? $certificateData['owner_name'] ?? 'Unknown',
        $certificateData['purpose'] ?? 'General Purpose'
    ]);
    $requestId = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Certificate generated successfully',
        'request_id' => $requestId,
        'certificate_html' => $certificateHtml,
        'certificate_type' => $certificateType
    ]);

} catch (Exception $e) {
    error_log("Certificate generation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error generating certificate: ' . $e->getMessage()
    ]);
}
?>
