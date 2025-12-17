<?php
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['is_admin'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../db.php';
require_once '../../models/Blotter.php';

try {
    $pdo = getDBConnection();
    $blotterModel = new Blotter($pdo);

    $todayRows = $blotterModel->getTodayCases(25);
    $todaySummary = ['total' => 0];
    $todayCases = [];

    foreach ($todayRows as $row) {
        $statusRaw = $row['status'] ?? 'Unknown';
        $statusKey = strtolower(trim($statusRaw)) ?: 'unknown';

        $todaySummary['total']++;
        if (!isset($todaySummary[$statusKey])) {
            $todaySummary[$statusKey] = 0;
        }
        $todaySummary[$statusKey]++;

        $todayCases[] = [
            'id' => (int)$row['Blotter_ID'],
            'blotter_code' => $row['blotterCode'] ?? '',
            'status' => $statusRaw,
            'purok' => $row['blotterPurok'] ?? '',
            'filed_at' => $row['blotterFileDate'] ?? null,
            'incident_time' => $row['blotterTime'] ?? null,
            'description' => $row['blotterDescription'] ?? '',
        ];
    }

    $monthlyCounts = $blotterModel->getMonthlyTotals(18);
    $monthlyReports = [];

    foreach ($monthlyCounts as $row) {
        $year = (int)($row['year'] ?? 0);
        $month = (int)($row['month'] ?? 0);
        $count = (int)($row['case_count'] ?? 0);

        if ($year <= 0 || $month <= 0) {
            continue;
        }

        $monthName = DateTime::createFromFormat('!m', (string)$month);
        $monthLabel = $monthName ? $monthName->format('F') . ' ' . $year : sprintf('%04d-%02d', $year, $month);

        $monthlyReports[] = [
            'year' => $year,
            'month' => $month,
            'month_label' => $monthLabel,
            'case_count' => $count,
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'today_cases' => $todayCases,
            'today_summary' => $todaySummary,
            'monthly_reports' => $monthlyReports,
        ],
    ]);
} catch (Exception $e) {
    error_log('Blotter reporting API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
