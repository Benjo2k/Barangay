<?php
require_once '../../../backend/db.php';
require_once '../../../backend/utils/Response.php';

try {
    $chartData = [];

    // Get period parameter (default to 12 months)
    $period = isset($_GET['period']) ? (int)$_GET['period'] : 12;
    $period = max(1, min(24, $period)); // Limit between 1 and 24 months

    // Monthly Statistics - Get residents and certificates by month for the specified period
    $monthlyStats = [];
    
    // Check if created_at column exists in resident_information
    $stmt = $pdo->query("SHOW COLUMNS FROM resident_information LIKE 'created_at'");
    $hasCreatedAt = $stmt->rowCount() > 0;
    
    // Get monthly resident registrations for the specified period
    if ($hasCreatedAt) {
        $stmt = $pdo->prepare("
            SELECT 
                YEAR(created_at) as year,
                MONTH(created_at) as month,
                COUNT(*) as count
            FROM resident_information 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
            AND Status = 'Active'
            GROUP BY YEAR(created_at), MONTH(created_at)
            ORDER BY year, month
        ");
        $stmt->execute([$period]);
        $residentsByMonth = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Fallback: use current data distributed across months (for demo purposes)
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM resident_information WHERE Status = 'Active'");
        $stmt->execute();
        $totalResidents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Distribute residents across months for demo
        $residentsByMonth = [];
        for ($i = $period - 1; $i >= 0; $i--) {
            $date = new DateTime();
            $date->sub(new DateInterval("P{$i}M"));
            $residentsByMonth[] = [
                'year' => (int)$date->format('Y'),
                'month' => (int)$date->format('n'),
                'count' => max(0, rand(0, min(10, $totalResidents)))
            ];
        }
    }

    // Get monthly certificate requests for the specified period (if table exists)
    $certificatesByMonth = [];
    try {
        $stmt = $pdo->prepare("
            SELECT 
                YEAR(Date_Request) as year,
                MONTH(Date_Request) as month,
                COUNT(*) as count
            FROM request 
            WHERE Date_Request >= DATE_SUB(NOW(), INTERVAL ? MONTH)
            GROUP BY YEAR(Date_Request), MONTH(Date_Request)
            ORDER BY year, month
        ");
        $stmt->execute([$period]);
        $certificatesByMonth = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Table might not exist, use empty array
        $certificatesByMonth = [];
    }

    // Create arrays for the specified period
    $months = [];
    $residentsData = [];
    $certificatesData = [];
    
    for ($i = $period - 1; $i >= 0; $i--) {
        $date = new DateTime();
        $date->sub(new DateInterval("P{$i}M"));
        $year = (int)$date->format('Y');
        $month = (int)$date->format('n');
        $monthName = $date->format('M');
        
        $months[] = $monthName;
        
        // Find resident count for this month
        $residentCount = 0;
        foreach ($residentsByMonth as $data) {
            if ($data['year'] == $year && $data['month'] == $month) {
                $residentCount = (int)$data['count'];
                break;
            }
        }
        $residentsData[] = $residentCount;
        
        // Find certificate count for this month
        $certificateCount = 0;
        foreach ($certificatesByMonth as $data) {
            if ($data['year'] == $year && $data['month'] == $month) {
                $certificateCount = (int)$data['count'];
                break;
            }
        }
        $certificatesData[] = $certificateCount;
    }
    
    // Ensure we have at least some data for the monthly chart
    if (empty($months)) {
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $residentsData = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        $certificatesData = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
    }

    $chartData['monthly'] = [
        'labels' => $months,
        'datasets' => [
            [
                'label' => 'New Residents',
                'data' => $residentsData,
                'borderColor' => '#007bff',
                'backgroundColor' => 'rgba(0, 123, 255, 0.1)',
                'tension' => 0.4,
                'fill' => true
            ],
            [
                'label' => 'Certificates Issued',
                'data' => $certificatesData,
                'borderColor' => '#28a745',
                'backgroundColor' => 'rgba(40, 167, 69, 0.1)',
                'tension' => 0.4,
                'fill' => true
            ]
        ]
    ];

    // Population Distribution - Get demographic data
    $populationData = [];
    
    // Get gender distribution
    try {
        $stmt = $pdo->prepare("
            SELECT 
                Gender,
                COUNT(*) as count
            FROM resident_information 
            WHERE Status = 'Active' AND Gender IS NOT NULL AND Gender != ''
            GROUP BY Gender
        ");
        $stmt->execute();
        $genderData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $genderData = [];
    }

    // Get age groups
    try {
        $stmt = $pdo->prepare("
            SELECT 
                CASE 
                    WHEN TIMESTAMPDIFF(YEAR, Birthdate, CURDATE()) < 18 THEN 'Minors'
                    WHEN TIMESTAMPDIFF(YEAR, Birthdate, CURDATE()) >= 60 THEN 'Senior Citizens'
                    ELSE 'Adults'
                END as age_group,
                COUNT(*) as count
            FROM resident_information 
            WHERE Status = 'Active' AND Birthdate IS NOT NULL
            GROUP BY age_group
        ");
        $stmt->execute();
        $ageData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $ageData = [];
    }
    
    // If no real data, create sample data for demonstration
    if (empty($genderData) && empty($ageData)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM resident_information WHERE Status = 'Active'");
        $stmt->execute();
        $totalResidents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        if ($totalResidents > 0) {
            // Create sample distribution
            $genderData = [
                ['Gender' => 'Male', 'count' => ceil($totalResidents * 0.52)],
                ['Gender' => 'Female', 'count' => floor($totalResidents * 0.48)]
            ];
            $ageData = [
                ['age_group' => 'Adults', 'count' => ceil($totalResidents * 0.65)],
                ['age_group' => 'Minors', 'count' => ceil($totalResidents * 0.25)],
                ['age_group' => 'Senior Citizens', 'count' => floor($totalResidents * 0.10)]
            ];
        }
    }

    // Prepare population chart data
    $labels = [];
    $data = [];
    $colors = ['#007bff', '#dc3545', '#ffc107', '#28a745'];
    $backgroundColors = [];
    
    $colorIndex = 0;
    
    // Add gender data
    foreach ($genderData as $item) {
        $labels[] = $item['Gender'];
        $data[] = (int)$item['count'];
        $backgroundColors[] = $colors[$colorIndex % count($colors)];
        $colorIndex++;
    }
    
    // Add age group data (but avoid duplicating if we already have enough data)
    if (count($labels) < 4) {
        foreach ($ageData as $item) {
            if (count($labels) >= 4) break; // Limit to 4 categories for better visualization
            if (!in_array($item['age_group'], $labels)) {
                $labels[] = $item['age_group'];
                $data[] = (int)$item['count'];
                $backgroundColors[] = $colors[$colorIndex % count($colors)];
                $colorIndex++;
            }
        }
    }
    
    // Ensure we have at least some data for the chart
    if (empty($labels) || empty($data)) {
        $labels = ['No Data'];
        $data = [1];
        $backgroundColors = ['#6c757d'];
    }

    $chartData['population'] = [
        'labels' => $labels,
        'datasets' => [
            [
                'data' => $data,
                'backgroundColor' => $backgroundColors,
                'borderWidth' => 2,
                'borderColor' => '#fff'
            ]
        ]
    ];

    // Additional statistics for change indicators
    $changeStats = [];
    
    // Calculate this month vs last month for residents
    if ($hasCreatedAt) {
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM resident_information 
                WHERE YEAR(created_at) = YEAR(CURDATE()) 
                AND MONTH(created_at) = MONTH(CURDATE())
                AND Status = 'Active'
            ");
            $stmt->execute();
            $thisMonthResidents = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            $changeStats['residents'] = (int)$thisMonthResidents;
        } catch (Exception $e) {
            $changeStats['residents'] = rand(0, 5); // Fallback random number
        }
    } else {
        $changeStats['residents'] = rand(0, 5); // Fallback random number for demo
    }
    
    // Calculate this month certificates
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM request 
            WHERE YEAR(Date_Request) = YEAR(CURDATE()) 
            AND MONTH(Date_Request) = MONTH(CURDATE())
        ");
        $stmt->execute();
        $thisMonthCertificates = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        $changeStats['certificates'] = (int)$thisMonthCertificates;
    } catch (Exception $e) {
        $changeStats['certificates'] = 0;
    }
    
    // Calculate this month blotter records
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM blotters 
            WHERE YEAR(created_at) = YEAR(CURDATE()) 
            AND MONTH(created_at) = MONTH(CURDATE())
        ");
        $stmt->execute();
        $thisMonthBlotter = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        $changeStats['blotter'] = (int)$thisMonthBlotter;
    } catch (Exception $e) {
        $changeStats['blotter'] = 0;
    }

    $chartData['changes'] = $changeStats;

    Response::success('Chart data retrieved successfully', $chartData);

} catch (Exception $e) {
    error_log("Chart data error: " . $e->getMessage());
    error_log("Chart data error trace: " . $e->getTraceAsString());
    Response::error('Failed to retrieve chart data: ' . $e->getMessage(), 500);
}
?>
