<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../db.php';
require_once '../../models/CertificateRequest.php';

try {
    $pdo = getDBConnection();
    $certificateModel = new CertificateRequest($pdo);

    $todayRows = $certificateModel->getTodayTransactions(25);
    $todayTransactions = [];
    $todaySummary = [
        'total' => 0,
        'pending' => 0,
        'approved' => 0,
        'declined' => 0,
        'completed' => 0
    ];

    foreach ($todayRows as $row) {
        $status = strtolower($row['Status'] ?? 'unknown');
        if (isset($todaySummary[$status])) {
            $todaySummary[$status]++;
        }
        $todaySummary['total']++;

        $fullName = trim($row['full_name'] ?? '');
        if ($fullName === '') {
            $fullName = trim(
                ($row['Firstname'] ?? '') . ' ' .
                (($row['Middlename'] ?? '') ? $row['Middlename'] . ' ' : '') .
                ($row['Lastname'] ?? '')
            );
        }
        if ($fullName === '') {
            $fullName = 'Unknown Resident';
        }

        $certificateType = CertificateRequest::mapNameToType($row['certificate_name'] ?? '');

        $todayTransactions[] = [
            'id' => (int)$row['Request_ID'],
            'certificate_name' => $row['certificate_name'] ?? 'Unknown Certificate',
            'certificate_type' => $certificateType,
            'resident_name' => $fullName,
            'purpose' => $row['Purpose'] ?? '',
            'status' => $status,
            'requested_at' => $row['Date_Request'] ?? $row['dateCreated'] ?? null
        ];
    }

    $monthlyCounts = $certificateModel->getMonthlyCountsByType(18);
    $monthlyHighlightsMap = [];

    foreach ($monthlyCounts as $row) {
        $type = CertificateRequest::mapNameToType($row['certificate_name'] ?? '');
        $year = (int)($row['year'] ?? 0);
        $month = (int)($row['month'] ?? 0);
        $count = (int)($row['request_count'] ?? 0);

        if ($year <= 0 || $month <= 0) {
            continue;
        }

        $monthDate = DateTime::createFromFormat('!m', (string)$month);
        $monthLabel = $monthDate ? $monthDate->format('F') . ' ' . $year : sprintf('%04d-%02d', $year, $month);

        if (!isset($monthlyHighlightsMap[$type]) || $count > $monthlyHighlightsMap[$type]['request_count']) {
            $monthlyHighlightsMap[$type] = [
                'certificate_name' => $row['certificate_name'] ?? ucfirst($type),
                'certificate_type' => $type,
                'year' => $year,
                'month' => $month,
                'month_label' => $monthLabel,
                'request_count' => $count
            ];
        }
    }

    $monthlyHighlights = array_values($monthlyHighlightsMap);
    usort($monthlyHighlights, function ($a, $b) {
        return $b['request_count'] <=> $a['request_count'];
    });

    echo json_encode([
        'success' => true,
        'data' => [
            'today_transactions' => $todayTransactions,
            'today_summary' => $todaySummary,
            'monthly_highlights' => $monthlyHighlights
        ]
    ]);
} catch (Exception $e) {
    error_log("Certificate reporting API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}
?>
