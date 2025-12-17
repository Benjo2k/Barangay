<?php
/**
 * Barangay Clearance Certificate Template
 */

function getClearanceTemplate($data) {
    require_once __DIR__ . '/../../backend/config/barangay_config.php';

    $logoBase64 = '';
    $logoPath = __DIR__ . '/../../uploads/logo.png';
    if (file_exists($logoPath)) {
        $imageData = file_get_contents($logoPath);
        $logoBase64 = 'data:image/png;base64,' . base64_encode($imageData);
    }

    $barangayFull = htmlspecialchars(strtoupper(BARANGAY_FULL_NAME));
    $municipality = htmlspecialchars(strtoupper(MUNICIPALITY_NAME));
    $province = htmlspecialchars(strtoupper(PROVINCE_NAME));
    $barangayProper = htmlspecialchars(BARANGAY_FULL_NAME);
    $municipalityProper = htmlspecialchars(MUNICIPALITY_NAME);
    $provinceProper = htmlspecialchars(PROVINCE_NAME);

    $fullName = htmlspecialchars($data['full_name'] ?? '____________________________');
    $age = isset($data['age']) && $data['age'] !== '' ? intval($data['age']) . ' years old' : 'of legal age';
    $ageText = htmlspecialchars($age);
    $civilStatus = htmlspecialchars($data['civil_status'] ?? '');
    $civilStatusText = $civilStatus !== '' ? ', ' . $civilStatus : '';
    $addressValue = trim($data['address'] ?? '');
    if ($addressValue === '') {
        // Default to barangay-level address only when none is provided
        $addressValue = BARANGAY_FULL_NAME;
    }
    $address = htmlspecialchars($addressValue);
    $purpose = htmlspecialchars($data['purpose'] ?? '____________________________');
    $resCertNo = htmlspecialchars($data['res_cert_no'] ?? $data['residence_cert_no'] ?? '');
    $issuedAt = htmlspecialchars($data['res_cert_issued_at'] ?? $data['issued_at'] ?? '');
    $issuedOn = htmlspecialchars($data['res_cert_issued_on'] ?? $data['issued_on'] ?? '');

    $certificateNumber = htmlspecialchars($data['certificate_number'] ?? 'BC-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT));
    $controlNumber = htmlspecialchars($data['control_number'] ?? 'CTRL-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT));

    $dayParts = formatClearanceDateParts($data['date'] ?? '');
    $dayText = htmlspecialchars($dayParts['day_text']);
    $monthYear = htmlspecialchars($dayParts['month_year']);

    // Get Barangay Captain name from officials table (fallback to config/default)
    $captainNameRaw = $data['captain_name'] ?? null;
    if (!$captainNameRaw) {
        try {
            require_once __DIR__ . '/../../backend/config/database.php';
            $database = new Database();
            $pdo = $database->getConnection();

            $stmt = $pdo->prepare("SELECT fullname FROM barangay_officials WHERE is_archived = 0 AND (position LIKE '%Punong Barangay%' OR position LIKE '%Captain%') ORDER BY id DESC LIMIT 1");
            $stmt->execute();
            $captain = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($captain && !empty($captain['fullname'])) {
                $captainNameRaw = strtoupper($captain['fullname']);
            }
        } catch (Exception $e) {
            error_log('Error fetching barangay captain for clearance certificate: ' . $e->getMessage());
        }
    }

    if (!$captainNameRaw) {
        $captainNameRaw = BARANGAY_CAPTAIN_NAME ?: 'PUNONG BARANGAY';
    }

    $captainName = htmlspecialchars($captainNameRaw);
    $captainTitle = 'Punong Barangay';

    $thumbmarkHtml = '<div class="placeholder-img"><span>Thumbmark/Photo</span></div>';
    $imageFields = ['thumbmark_image', 'thumbmark', 'photo', 'profile_photo', 'resident_photo'];
    foreach ($imageFields as $field) {
        if (!empty($data[$field])) {
            $imageSrc = htmlspecialchars($data[$field]);
            $thumbmarkHtml = '<div class="placeholder-img"><img src="' . $imageSrc . '" alt="Resident thumbmark" onerror="this.style.display=\'none\'"></div>';
            break;
        }
    }

    $logoMarkup = '';
    if (!empty($logoBase64)) {
        $logoMarkup = '<div class="logo-wrapper">
            <img src="' . htmlspecialchars($logoBase64) . '" alt="Barangay Logo" class="barangay-logo" onerror="this.style.display=\'none\'">
        </div>';
    }

    return <<<HTML
    <div class="clearance-container">
        <div class="header">
            {$logoMarkup}
            <div class="header-text">
                <div>REPUBLIC OF THE PHILIPPINES</div>
                <div>{$barangayFull}</div>
                <div>MUNICIPALITY OF {$municipality}</div>
                <div>PROVINCE OF {$province}</div>
                <div class="subtitle">C L E A R A N C E</div>
            </div>
        </div>

        <div class="content">
            <div class="reference-numbers">
                <div class="reference-entry">
                    <span class="reference-label">Certificate No:</span>
                    <span class="reference-value">{$certificateNumber}</span>
                </div>
                <div class="reference-entry">
                    <span class="reference-label">Control No:</span>
                    <span class="reference-value">{$controlNumber}</span>
                </div>
            </div>

            <p><strong>To Whom it May Concern:</strong></p>

            <p>
                This is to certify that <span class="fill-in">{$fullName}</span>,
                <span class="fill-in">{$ageText}</span>{$civilStatusText},
                is a bona fide resident of <span class="fill-in">{$address}</span>,
                {$municipalityProper}, {$provinceProper}.
            </p>

            <p>
                Mr./Mrs./Ms. <span class="fill-in">{$fullName}</span> whose signature,
                thumbmark, and residence certificate number appear hereunder,
                has no derogatory records in the barangay.
            </p>

            <p>
                This Barangay Clearance is issued upon the request of the subject for
                <span class="fill-in">{$purpose}</span>.
            </p>

            <p>
                This clearance is valid for <span class="fill-in">six (6) months</span> from the date of issuance,
                unless sooner revoked for cause.
            </p>

            <p>
                Given this <span class="fill-in">{$dayText}</span> day of
                <span class="fill-in">{$monthYear}</span> here at {$barangayProper},
                {$municipalityProper}, {$provinceProper}.
            </p>
        </div>

        <div class="signature-section">
            <div class="signature-line"></div>
            <div class="official-name">{$captainName}</div>
            <div>{$captainTitle}</div>
            {$thumbmarkHtml}
            <div style="height: 40px;"></div>
        </div>

        <div class="footer">
            <center>TAPAT NA SERBISYO, MABILIS NA PROYEKTO - Kay "OLDAK" NAKASIGURADO!</center>
        </div>
    </div>
HTML;
}

function getClearanceStyles() {
    return '
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 20px;
        }

        .clearance-container {
            width: 800px;
            margin: auto;
            background: #fff;
            padding: 30px 40px;
            border: 2px solid #000;
            color: #000;
            line-height: 1.7;
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
            position: relative;
            min-height: 90px;
        }

        .logo-wrapper {
            position: absolute;
            left: 0;
            top: 0;
        }

        .header-text {
            display: inline-block;
        }

        .barangay-logo {
            width: 80px;
            height: 80px;
            border: 1px solid #0047b3;
            border-radius: 50%;
            padding: 5px;
            background: #fff;
        }

        .header-text div {
            font-weight: bold;
        }

        .header-text .subtitle {
            font-size: 20px;
            letter-spacing: 6px;
            margin-top: 10px;
        }

        .reference-numbers {
            display: flex;
            justify-content: space-between;
            margin: 10px 0 25px;
            font-size: 15px;
        }

        .reference-entry {
            display: flex;
            gap: 6px;
        }

        .reference-label {
            font-weight: bold;
        }

        .reference-value {
            border-bottom: 1px solid #000;
            padding: 0 8px;
            min-width: 120px;
            text-align: center;
        }

        .content {
            font-size: 16px;
            text-align: justify;
        }

        .content p {
            margin-bottom: 18px;
        }

        .fill-in {
            display: inline-block;
            min-width: 140px;
            border-bottom: 1px solid #000;
            padding: 0 6px;
        }

        .fill-small {
            min-width: 100px;
        }

        .signature-section {
            margin-top: 40px;
            text-align: center;
        }

        .signature-line {
            width: 250px;
            border-top: 1px solid #000;
            margin: 40px auto 10px;
        }

        .official-name {
            font-weight: bold;
            margin-top: 5px;
        }

        .placeholder-img {
            width: 120px;
            height: 140px;
            border: 1px solid #000;
            margin: 20px auto;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ccc;
        }

        .placeholder-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .details-box {
            margin: 20px auto 0;
            border: 1px solid #000;
            padding: 15px;
            width: 280px;
            text-align: left;
        }

        .details-box p {
            margin: 8px 0;
        }

        .footer {
            margin-top: 40px;
            font-size: 14px;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .clearance-container {
                width: 100%;
                border: none;
                padding: 10mm 15mm;
                margin: 0;
            }

            .fill-in {
                border-bottom: 1px solid #000;
            }
        }
    </style>';
}

function formatClearanceDateParts($dateString) {
    $defaultDay = date('jS');
    $defaultMonthYear = date('F Y');

    if (empty($dateString)) {
        return [
            'day_text' => $defaultDay,
            'month_year' => $defaultMonthYear
        ];
    }

    $parsed = DateTime::createFromFormat('jS \d\a\y \o\f F, Y', $dateString);
    if (!$parsed) {
        $timestamp = strtotime($dateString);
        if ($timestamp) {
            $parsed = new DateTime('@' . $timestamp);
            $parsed->setTimezone(new DateTimeZone(date_default_timezone_get()));
        }
    }

    if (!$parsed) {
        return [
            'day_text' => $defaultDay,
            'month_year' => $defaultMonthYear
        ];
    }

    return [
        'day_text' => $parsed->format('jS'),
        'month_year' => $parsed->format('F Y')
    ];
}
?>
