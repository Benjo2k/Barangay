<?php
session_start();
require_once '../../db.php';
require_once '../../models/CertificateRequest.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Certificate ID is required'
    ]);
    exit;
}

try {
    $pdo = getDBConnection();
    $certificateModel = new CertificateRequest($pdo);
    
    $certificate = $certificateModel->getByIdWithResident($_GET['id']);
    
    if (!$certificate) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Certificate not found'
        ]);
        exit;
    }

    // Get Barangay Captain name from barangay_officials table for signature
    $barangayCaptainName = 'PUNONG BARANGAY'; // Fallback
    try {
        $stmt = $pdo->prepare("SELECT fullname FROM barangay_officials WHERE is_archived = 0 AND (position LIKE '%Punong Barangay%' OR position LIKE '%Captain%') ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        $captain = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($captain && !empty($captain['fullname'])) {
            $barangayCaptainName = strtoupper($captain['fullname']);
        }
    } catch (Exception $e) {
        error_log("Error fetching barangay captain for certificate print: " . $e->getMessage());
        // Keep fallback
    }
    
    if ($certificate['status'] !== 'approved' && $certificate['status'] !== 'completed') {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Certificate must be approved before printing'
        ]);
        exit;
    }
    
    // Determine certificate type slug
    $certificateType = 'clearance';
    if (!empty($certificate['certificate_name'])) {
        switch ($certificate['certificate_name']) {
            case 'Business Permit':
                $certificateType = 'permit';
                break;
            case 'Certificate of Indigency':
                $certificateType = 'indigency';
                break;
            case 'Certificate of Residency':
                $certificateType = 'residency';
                break;
            default:
                $certificateType = 'clearance';
        }
    }
    
    // Get certificate template
    $templateSql = "SELECT * FROM certificate_templates WHERE certificate_type = ? AND is_active = 1";
    $templateStmt = $pdo->prepare($templateSql);
    $templateStmt->execute([$certificateType]);
    $template = $templateStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$template) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Certificate template not found'
        ]);
        exit;
    }
    
    // Calculate age from birthdate
    if ($certificate['Birthdate']) {
        $birthDate = new DateTime($certificate['Birthdate']);
        $today = new DateTime();
        $certificate['age'] = $today->diff($birthDate)->y;
    }
    
    // Format full name
    $certificate['full_name'] = trim($certificate['Firstname'] . ' ' . 
        ($certificate['Middlename'] ? $certificate['Middlename'] . ' ' : '') . 
        $certificate['Lastname']);
    
    // Generate certificate content
    $certificateHtml = generateCertificateHtml($certificate, $template, $certificateType, $pdo);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'html' => $certificateHtml,
            'certificate' => $certificate,
            'template' => $template
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Certificate print API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}

function generateCertificateHtml($certificate, $template, $certificateType, $pdo) {
    // Prepare replacement variables
    $replacements = [
        '{{full_name}}' => $certificate['full_name'],
        '{{age}}' => $certificate['age'] ?? 'N/A',
        '{{civil_status}}' => $certificate['Civil_Status'] ?? 'N/A',
        '{{address}}' => ($certificate['Purok_Name'] ?? '') . ', Barangay Maestrang Kikay, Taguig City',
        '{{date}}' => date('jS \d\a\y \o\f F, Y'),
        '{{purpose}}' => $certificate['purpose'] ?? 'General purpose'
    ];
    
    // Certificate type specific replacements
    if ($certificateType === 'permit') {
        $replacements['{{business_name}}'] = $certificate['Business_Name'] ?? $certificate['purpose'] ?? 'Business Permit';
        $replacements['{{owner_name}}'] = $certificate['full_name'];
        $replacements['{{business_type}}'] = $certificate['Business_Type'] ?? 'Local Business';
        $replacements['{{business_address}}'] = ($certificate['Business_Address'] ?? $certificate['Purok_Name'] ?? 'Barangay Maestrang Kikay, Taguig City');
    } elseif ($certificateType === 'indigency') {
        $replacements['{{monthly_income}}'] = 'Not specified';
    }
    
    // Replace placeholders in template
    $header = str_replace(array_keys($replacements), array_values($replacements), $template['header_content']);
    $content = str_replace(array_keys($replacements), array_values($replacements), $template['template_content']);
    $footer = str_replace(array_keys($replacements), array_values($replacements), $template['footer_content']);
    
    // Generate HTML
    $html = '
    <div class="certificate-document">
        <div class="certificate-header">
            ' . nl2br(htmlspecialchars($header)) . '
        </div>
        <div class="certificate-content">
            <p>' . nl2br(htmlspecialchars($content)) . '</p>
        </div>
        <div class="certificate-footer">
            <div class="signature-section">
                <div class="signature-left">
                    ' . nl2br(htmlspecialchars($footer)) . '
                </div>
                <div class="signature-right">
                    <div class="signature-line">
                        <div class="signature-space"></div>
                        <div class="signature-label">' . htmlspecialchars($barangayCaptainName) . '</div>
                        <div class="signature-title">Punong Barangay</div>
                    </div>
                </div>
            </div>
        </div>
    </div>';
    
    return $html;
}
?>
