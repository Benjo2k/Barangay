<?php
/**
 * Business Permit Certificate Template
 */

function getPermitTemplate($data) {
    // Include barangay configuration
    require_once __DIR__ . '/../../backend/config/barangay_config.php';
    
    // Get logo as base64 to avoid path issues
    $logoBase64 = '';
    $logoPath = __DIR__ . '/../../uploads/logo.png';
    
    if (file_exists($logoPath)) {
        $imageData = file_get_contents($logoPath);
        $logoBase64 = 'data:image/png;base64,' . base64_encode($imageData);
    }
    
    // Get Barangay Captain name from database
    $barangayCaptainName = 'PUNONG BARANGAY'; // Default fallback
    try {
        require_once __DIR__ . '/../../backend/config/database.php';
        $database = new Database();
        $pdo = $database->getConnection();
        
        // Get the barangay captain (position = "Punong Barangay" or "Barangay Captain")
        $stmt = $pdo->prepare("SELECT fullname FROM barangay_officials WHERE is_archived = 0 AND (position LIKE '%Punong Barangay%' OR position LIKE '%Captain%') ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        $captain = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($captain && !empty($captain['fullname'])) {
            $barangayCaptainName = strtoupper($captain['fullname']);
        }
    } catch (Exception $e) {
        error_log("Error fetching barangay captain: " . $e->getMessage());
        // Keep default fallback
    }
    
    // Normalize date value (default to today if missing/invalid)
    $issueDate = !empty($data['date']) ? strtotime($data['date']) : time();
    if ($issueDate === false) {
        $issueDate = time();
    }

    // Validity: until December 31 of the same year as issue date
    $validUntil = mktime(0, 0, 0, 12, 31, (int)date('Y', $issueDate));

    $certificateNumber = htmlspecialchars($data['certificate_number'] ?? 'BP-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT));
    $controlNumber = htmlspecialchars($data['control_number'] ?? 'CTRL-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT));

    return '
    <div class="certificate-container">
        <div class="certificate-header">
            <div class="header-logos">
                <div class="left-logo">
                    <img src="' . htmlspecialchars($logoBase64) . '" alt="Barangay Logo" class="barangay-logo" onerror="this.style.display=\'none\'">
                </div>
                <div class="header-text">
                    <h1>REPUBLIC OF THE PHILIPPINES</h1>
                    <h2>PROVINCE OF ' . strtoupper(PROVINCE_NAME) . '</h2>
                    <h3>MUNICIPALITY OF ' . strtoupper(MUNICIPALITY_NAME) . '</h3>
                    <h4>' . BARANGAY_FULL_NAME . '</h4>
                </div>
                <div class="right-logo">
                    <img src="' . htmlspecialchars($logoBase64) . '" alt="Municipality Logo" class="municipality-logo" onerror="this.style.display=\'none\'">
                </div>
            </div>
        </div>
        
        <div class="office-title">
            <h2>OFFICE OF THE PUNONG BARANGAY</h2>
        </div>
        
        <div class="permit-title">
            <h1>BARANGAY BUSINESS PERMIT</h1>
        </div>

        <div class="permit-meta">
            <div class="meta-entry">
                <span class="meta-label">Certificate No:</span>
                <span class="meta-value">' . $certificateNumber . '</span>
            </div>
            <div class="meta-entry">
                <span class="meta-label">Control No:</span>
                <span class="meta-value">' . $controlNumber . '</span>
            </div>
        </div>
        
        <div class="permit-body">
            <div class="permit-details">
                <table class="permit-table">
                    <tr>
                        <td class="label">Name of Business:</td>
                        <td class="value">' . strtoupper(htmlspecialchars($data['business_name'])) . '</td>
                        <td class="right-section" rowspan="4">
                            <div class="validity-section">
                                <p>Valid until: <strong>' . date('F j, Y', $validUntil) . '</strong></p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Proprietor:</td>
                        <td class="value">' . strtoupper(htmlspecialchars($data['owner_name'])) . '</td>
                    </tr>
                    <tr>
                        <td class="label">Address:</td>
                        <td class="value">' . htmlspecialchars($data['business_address']) . '</td>
                    </tr>
                    <tr>
                        <td class="label">Business Type:</td>
                        <td class="value">' . strtoupper(htmlspecialchars($data['business_type'])) . '</td>
                    </tr>
                </table>
            </div>
            
            <div class="permit-conditions">
                <p>This Permit is being issued subject to existing rules and regulations, provided however, that the necessary fees are paid to the Treasurer of the Barangay as assessed.</p>
                
                <p>This is non-transferable and shall be deemed null and void upon failure by the owner to follow the said rules and regulations set forth by the Local Government Unit of ' . MUNICIPALITY_NAME . ', ' . PROVINCE_NAME . '.</p>
            </div>
            
            <div class="issue-date">
                <p>GIVEN this <strong>' . date('jS', $issueDate) . '</strong> day of <strong>' . date('F, Y', $issueDate) . '</strong> at ' . BARANGAY_FULL_NAME . ', ' . MUNICIPALITY_NAME . '.</p>
            </div>
        </div>
        
        <div class="signature-section">
            <div class="signature-area">
                <div class="signature-line"></div>
                <p class="signature-name"><strong>' . htmlspecialchars($barangayCaptainName) . '</strong></p>
                <p class="signature-title">Punong Barangay</p>
            </div>
        </div>
        
        <div class="footer-note">
            <p><em>(This License, while in force, shall be posted in a conspicuous place in the business premises.)</em></p>
        </div>
    </div>';
}

function getPermitStyles() {
    return '
    <style>
        .certificate-container {
            width: 8.5in;
            min-height: 11in;
            margin: 0 auto;
            padding: 0.75in;
            background: white;
            font-family: "Times New Roman", serif;
            line-height: 1.4;
            color: #000;
            border: 3px solid #000;
            position: relative;
        }
        
        .certificate-header {
            margin-bottom: 30px;
        }
        
        .header-logos {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .left-logo, .right-logo {
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .barangay-logo, .municipality-logo {
            width: 70px;
            height: 70px;
            object-fit: contain;
        }
        
        .header-text {
            text-align: center;
            flex: 1;
            margin: 0 20px;
        }
        
        .header-text h1 {
            font-size: 16px;
            font-weight: bold;
            margin: 2px 0;
        }
        
        .header-text h2 {
            font-size: 14px;
            font-weight: bold;
            margin: 2px 0;
        }
        
        .header-text h3 {
            font-size: 13px;
            font-weight: bold;
            margin: 2px 0;
        }
        
        .header-text h4 {
            font-size: 13px;
            font-weight: bold;
            margin: 2px 0;
        }
        
        .office-title {
            text-align: center;
            margin: 20px 0;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        
        .office-title h2 {
            font-size: 16px;
            font-weight: bold;
            margin: 0;
            letter-spacing: 1px;
        }
        
        .permit-title {
            text-align: center;
            margin: 30px 0;
        }
        
        .permit-title h1 {
            font-size: 20px;
            font-weight: bold;
            margin: 0;
            letter-spacing: 2px;
        }
        
        .permit-body {
            margin: 30px 0;
        }

        .permit-meta {
            display: flex;
            justify-content: space-between;
            border: 1px solid #000;
            padding: 10px 15px;
            margin: 15px 0 25px;
            font-size: 13px;
        }

        .meta-entry {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .meta-label {
            font-weight: bold;
            text-transform: uppercase;
        }

        .meta-value {
            border-bottom: 1px solid #000;
            padding: 0 8px;
            min-width: 140px;
            text-align: center;
            font-weight: bold;
        }
        
        .permit-details {
            margin-bottom: 25px;
        }
        
        .permit-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        
        .permit-table td {
            padding: 8px 5px;
            vertical-align: top;
        }
        
        .permit-table .label {
            width: 25%;
            font-weight: normal;
        }
        
        .permit-table .value {
            width: 45%;
            font-weight: bold;
            border-bottom: 1px solid #000;
        }
        
        .permit-table .right-section {
            width: 30%;
            text-align: center;
            vertical-align: middle;
            padding-left: 20px;
        }
        
        .validity-section {
            border: 1px solid #000;
            padding: 15px;
            background-color: #f9f9f9;
        }
        
        .validity-section p {
            margin: 5px 0;
            font-size: 11px;
        }
        
        .permit-conditions {
            margin: 25px 0;
            text-align: justify;
        }
        
        .permit-conditions p {
            font-size: 11px;
            margin: 10px 0;
            line-height: 1.3;
        }
        
        .issue-date {
            margin: 25px 0;
            text-align: center;
        }
        
        .issue-date p {
            font-size: 12px;
            margin: 0;
        }
        
        .signature-section {
            margin-top: 40px;
            display: flex;
            justify-content: flex-end;
        }
        
        .signature-area {
            text-align: center;
            width: 250px;
        }
        
        .signature-line {
            border-bottom: 2px solid #000;
            margin-bottom: 5px;
            height: 40px;
        }
        
        .signature-name {
            font-weight: bold;
            margin: 5px 0;
            font-size: 12px;
        }
        
        .signature-title {
            margin: 5px 0;
            font-size: 11px;
        }
        
        .footer-note {
            position: absolute;
            bottom: 0.5in;
            left: 0.75in;
            right: 0.75in;
            text-align: center;
        }
        
        .footer-note p {
            font-size: 10px;
            margin: 0;
        }
        
        @media print {
            .certificate-container {
                border: 2px solid #000;
                margin: 0;
                padding: 0.5in;
            }
            
            .validity-section {
                background-color: #f0f0f0 !important;
            }
        }
    </style>';
}
?>
