<?php
/**
 * Certificate of Indigency Template
 */

function getIndigencyTemplate($data) {
    // Include barangay configuration
    require_once __DIR__ . '/../../backend/config/barangay_config.php';
    
    // Get logo as base64 to avoid path issues
    $logoBase64 = '';
    $logoPath = __DIR__ . '/../../uploads/logo.png';
    
    if (file_exists($logoPath)) {
        $imageData = file_get_contents($logoPath);
        $logoBase64 = 'data:image/png;base64,' . base64_encode($imageData);
    }
    
    // Get Barangay Captain name from database (fallback to generic text)
    $barangayCaptainName = 'PUNONG BARANGAY';
    try {
        require_once __DIR__ . '/../../backend/config/database.php';
        $database = new Database();
        $pdo = $database->getConnection();
        
        $stmt = $pdo->prepare("SELECT fullname FROM barangay_officials WHERE is_archived = 0 AND (position LIKE '%Punong Barangay%' OR position LIKE '%Captain%') ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        $captain = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($captain && !empty($captain['fullname'])) {
            $barangayCaptainName = strtoupper($captain['fullname']);
        }
    } catch (Exception $e) {
        error_log('Error fetching barangay captain for indigency certificate: ' . $e->getMessage());
        // Keep fallback text
    }
    
    $certificateNumber = htmlspecialchars($data['certificate_number'] ?? 'CI-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT));
    $controlNumber = htmlspecialchars($data['control_number'] ?? 'CTRL-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT));

    return '
    <div class="certificate-container">
        <div class="certificate-header">
            <div class="logo-section">
                <img src="' . htmlspecialchars($logoBase64) . '" alt="Barangay Maestrang Kikay Logo" class="barangay-logo" onerror="this.style.display=\'none\'">
            </div>
            <div class="header-text">
                <h1>REPUBLIC OF THE PHILIPPINES</h1>
                <h2>PROVINCE OF ' . strtoupper(PROVINCE_NAME) . '</h2>
                <h3>MUNICIPALITY OF ' . strtoupper(MUNICIPALITY_NAME) . '</h3>
                <h3>' . BARANGAY_FULL_NAME . '</h3>
                <div class="certificate-title">
                    <h2>CERTIFICATE OF INDIGENCY</h2>
                </div>
            </div>
        </div>
        
        <div class="certificate-body">
            <div class="to-whom">
                <p><strong>TO WHOM IT MAY CONCERN:</strong></p>
            </div>
            
            <div class="content">
                <p>This is to certify that <strong>' . htmlspecialchars($data['full_name']) . '</strong>, 
                ' . htmlspecialchars($data['age']) . ' years old, ' . htmlspecialchars($data['civil_status']) . ', 
                is a bonafide resident of ' . BARANGAY_FULL_NAME . ', ' . MUNICIPALITY_NAME . ', ' . PROVINCE_NAME . ' and belongs to the 
                indigent family in this barangay.</p>
                
                <p>This certification is issued for <strong>' . htmlspecialchars($data['purpose']) . '</strong>.</p>
                
                <div class="indigency-note">
                    <p><strong>NOTE:</strong> This certificate is issued free of charge as provided by law.</p>
                </div>
            </div>
        </div>
        
        <div class="certificate-footer">
            <div class="date-issued">
                <p>Issued this <strong>' . htmlspecialchars($data['date']) . '</strong> at ' . BARANGAY_FULL_NAME . ', ' . MUNICIPALITY_NAME . ', ' . PROVINCE_NAME . '.</p>
            </div>
            
            <div class="signatures">
                <div class="signature-section">
                    <div class="signature-line"></div>
                    <p class="signature-name"><strong>' . htmlspecialchars($barangayCaptainName) . '</strong></p>
                    <p class="signature-title">Punong Barangay</p>
                </div>
            </div>
            
            <div class="certificate-number">
                <p>Certificate No: <strong>' . $certificateNumber . '</strong></p>
                <p>Control No: <strong>' . $controlNumber . '</strong></p>
            </div>
        </div>
    </div>';
}

function getIndigencyStyles() {
    return '
    <style>
        .certificate-container {
            width: 8.5in;
            min-height: 11in;
            margin: 0 auto;
            padding: 1in;
            background: white;
            font-family: "Times New Roman", serif;
            line-height: 1.6;
            color: #000;
            border: 3px solid #000;
        }
        
        .certificate-header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 2px solid #000;
            padding-bottom: 20px;
        }
        
        .logo-section {
            margin-bottom: 20px;
        }
        
        .barangay-logo {
            width: 100px;
            height: 100px;
            object-fit: contain;
            border-radius: 50%;
            border: 2px solid #000;
            background: white;
            padding: 5px;
        }
        
        .header-text h1 {
            font-size: 18px;
            font-weight: bold;
            margin: 5px 0;
        }
        
        .header-text h2 {
            font-size: 16px;
            font-weight: bold;
            margin: 5px 0;
        }
        
        .header-text h3 {
            font-size: 14px;
            font-weight: bold;
            margin: 5px 0;
        }
        
        .certificate-title {
            margin-top: 20px;
            padding: 10px;
            border: 2px solid #000;
        }
        
        .certificate-title h2 {
            font-size: 20px;
            font-weight: bold;
            margin: 0;
        }
        
        .certificate-body {
            margin: 40px 0;
        }
        
        .to-whom {
            margin-bottom: 30px;
        }
        
        .content p {
            font-size: 14px;
            margin: 20px 0;
            text-align: justify;
            text-indent: 50px;
        }
        
        .indigency-note {
            margin: 30px 0;
            padding: 15px;
            border: 2px solid #000;
            background-color: #f9f9f9;
        }
        
        .indigency-note p {
            margin: 0;
            text-indent: 0;
            text-align: center;
            font-weight: bold;
        }
        
        .certificate-footer {
            margin-top: 60px;
        }
        
        .date-issued {
            margin-bottom: 40px;
        }
        
        .signatures {
            display: flex;
            justify-content: flex-end;
            margin: 40px 0;
        }
        
        .signature-section {
            text-align: center;
            width: 250px;
        }
        
        .signature-line {
            border-bottom: 2px solid #000;
            margin-bottom: 10px;
            height: 40px;
        }
        
        .signature-name {
            font-weight: bold;
            margin: 5px 0;
        }
        
        .signature-title {
            font-style: italic;
            margin: 5px 0;
        }
        
        .certificate-number {
            text-align: right;
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        
        @media print {
            .certificate-container {
                border: none;
                margin: 0;
                padding: 0.5in;
            }
            
            .indigency-note {
                background-color: transparent !important;
            }
        }
    </style>';
}
?>
