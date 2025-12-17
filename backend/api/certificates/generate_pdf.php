<?php
/**
 * Generate Certificate PDF
 * Generates and displays certificate using static templates
 */

session_start();

// Check if admin is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo "Unauthorized access";
    exit;
}

require_once '../../db.php';
require_once '../../models/CertificateRequest.php';
require_once '../../../public/templates/certificate_generator.php';

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo "Certificate ID is required";
    exit;
}

try {
    $pdo = getDBConnection();
    $certificateModel = new CertificateRequest($pdo);
    
    // Get certificate request with resident data
    $request = $certificateModel->getByIdWithResident($_GET['id']);
    
    if (!$request) {
        http_response_code(404);
        echo "Certificate request not found";
        exit;
    }
    
    // Prepare certificate data based on type
    $certificateData = [];

    // Helper: get applicant name
    // Prefer stored full_name on Request, otherwise fall back to resident profile name parts
    if (!empty($request['full_name'])) {
        $fullName = trim($request['full_name']);
    } else {
        $firstName  = $request['Firstname'] ?? '';
        $middleName = $request['Middlename'] ?? '';
        $lastName   = $request['Lastname'] ?? '';
        $suffix     = $request['Suffix'] ?? '';
        $fullName = trim(
            $firstName . ' ' .
            ($middleName ? $middleName . ' ' : '') .
            $lastName . ' ' .
            $suffix
        );
    }
    
    // Map certificate name to type for backward compatibility
    $certificateType = '';
    if (isset($request['certificate_name'])) {
        switch ($request['certificate_name']) {
            case 'Barangay Clearance':
                $certificateType = 'clearance';
                break;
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
    } else {
        // Fallback: default to clearance
        $certificateType = 'clearance';
    }
    
    $controlNumber = 'CTRL-' . date('Y') . '-' . str_pad((string)$request['Request_ID'], 4, '0', STR_PAD_LEFT);

    switch ($certificateType) {
        case 'clearance':
            // Calculate age from resident birthdate
            $birthdateStr = $request['Birthdate'] ?? null;
            $age = 0;
            if ($birthdateStr) {
                $birthDate = new DateTime($birthdateStr);
                $today = new DateTime();
                $age = $today->diff($birthDate)->y;
            }

            $civilStatus = $request['Civil_Status'] ?? 'Single';
            
            $certificateData = [
                'full_name' => $fullName,
                'age' => $age,
                'civil_status' => $civilStatus,
                'purpose' => $request['Purpose'] ?? 'General Purpose',
                'date' => date('jS \d\a\y \o\f F, Y'),
                'certificate_number' => 'BC-' . date('Y') . '-' . str_pad($request['Request_ID'], 4, '0', STR_PAD_LEFT),
                'control_number' => $controlNumber
            ];
            break;
            
        case 'permit':
            $businessName    = $request['Business_Name'] ?? $request['Purpose'] ?? 'Business Permit';
            $businessType    = $request['Business_Type'] ?? 'Local Business';
            $businessAddress = $request['Business_Address'] ?? $request['Purok_Name'] ?? 'Barangay Maestrang Kikay, Taguig City';
            $businessDesc    = $request['Business_Description'] ?? null;

            $ownerName = $fullName ?: ($request['requested_by'] ?? 'Owner');

            $certificateData = [
                'business_name' => $businessName,
                'owner_name' => $ownerName,
                'business_type' => $businessType,
                'business_address' => $businessAddress,
                'business_description' => $businessDesc,
                'date' => date('jS \\d\\a\\y \\o\\f F, Y'),
                'certificate_number' => 'BP-' . date('Y') . '-' . str_pad($request['Request_ID'], 4, '0', STR_PAD_LEFT),
                'control_number' => $controlNumber
            ];
            break;
            
        case 'indigency':
            // Calculate age – prefer birthdate from form data if provided
            $birthdateStr = $formData['birthdate'] ?? $request['Birthdate'] ?? null;
            $age = 0;
            if ($birthdateStr) {
                $birthDate = new DateTime($birthdateStr);
                $today = new DateTime();
                $age = $today->diff($birthDate)->y;
            }

            $civilStatus = $formData['civil_status'] ?? $request['Civil_Status'] ?? 'Single';

            $certificateData = [
                'full_name' => $fullName,
                'age' => $age,
                'civil_status' => $civilStatus,
                'purpose' => $request['Purpose'] ?? 'General Purpose',
                'date' => date('jS \d\a\y \o\f F, Y'),
                'certificate_number' => 'CI-' . date('Y') . '-' . str_pad($request['Request_ID'], 4, '0', STR_PAD_LEFT),
                'control_number' => $controlNumber
            ];
            break;
            
        default:
            http_response_code(400);
            echo "Unknown certificate type";
            exit;
    }
    
    // Generate certificate HTML
    $certificateHtml = CertificateGenerator::generate($certificateType, $certificateData);
    
    // Update request status to completed if it was approved and not archived
    // Pass null as handler so existing Handled_by value is preserved
    if ($request['Status'] === 'approved' && ($request['archived'] == 0 || $request['archived'] === null)) {
        $certificateModel->updateStatus($request['Request_ID'], 'completed', null);
    }

    // Automatically archive once the certificate is printed
    if ($request['archived'] == 0 || $request['archived'] === null) {
        $certificateModel->archiveRequest($request['Request_ID']);
    }
    
    // Output the certificate HTML for printing
    echo "<!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Certificate - " . ucfirst($certificateType) . "</title>
        <style>
            body { margin: 0; padding: 20px; }
            @media print {
                body { margin: 0; padding: 0; }
                .no-print { display: none; }
            }
            .print-controls {
                text-align: center;
                margin-bottom: 20px;
                padding: 10px;
                background: #f8f9fa;
                border-radius: 5px;
            }
            .btn {
                padding: 10px 20px;
                margin: 0 5px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 14px;
            }
            .btn-primary {
                background: #007bff;
                color: white;
            }
            .btn-secondary {
                background: #6c757d;
                color: white;
            }
        </style>
    </head>
    <body>
        <div class='print-controls no-print'>
            <button class='btn btn-primary' onclick='window.print()'>
                <i class='fas fa-print'></i> Print Certificate
            </button>
            <button class='btn btn-secondary' onclick='window.close()'>
                <i class='fas fa-times'></i> Close
            </button>
        </div>
        " . $certificateHtml . "
        <script>
            // Auto-print when page loads (optional)
            // window.onload = function() { window.print(); }
        </script>
    </body>
    </html>";
    
} catch (Exception $e) {
    error_log("Certificate generation error: " . $e->getMessage());
    http_response_code(500);
    echo "Error generating certificate: " . $e->getMessage();
}
?>
