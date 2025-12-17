<?php
require_once '../../../backend/db.php';
require_once '../../../backend/utils/Response.php';

try {
    $activities = [];
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
    $limit = max(1, min(20, $limit)); // Limit between 1 and 20

    // Get recent resident registrations
    try {
        $stmt = $pdo->prepare("
            SELECT 
                CONCAT(Firstname, ' ', Lastname) as name,
                created_at,
                'resident' as type
            FROM resident_information 
            WHERE Status = 'Active' 
            AND created_at IS NOT NULL
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $recentResidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($recentResidents as $resident) {
            $activities[] = [
                'action' => 'New resident registered',
                'details' => $resident['name'] . ' added to system',
                'time' => timeAgo($resident['created_at']),
                'icon' => 'fa-user-plus',
                'type' => 'success',
                'timestamp' => $resident['created_at']
            ];
        }
    } catch (Exception $e) {
        // Continue if residents table has issues
    }

    // Get recent certificate requests
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.Name as certificate_type,
                CONCAT(ri.Firstname, ' ', ri.Lastname) as resident_name,
                r.Date_Request as created_at,
                r.Status as status
            FROM request r
            LEFT JOIN resident_information ri ON r.Resident_ID = ri.Resident_ID
            LEFT JOIN certificate c ON r.Certificate_ID = c.Certificate_ID
            WHERE r.Date_Request IS NOT NULL
            ORDER BY r.Date_Request DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $recentCertificates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($recentCertificates as $cert) {
            $activities[] = [
                'action' => 'Certificate issued',
                'details' => $cert['certificate_type'] . ' for ' . ($cert['resident_name'] ?: 'Unknown'),
                'time' => timeAgo($cert['created_at']),
                'icon' => 'fa-certificate',
                'type' => 'info',
                'timestamp' => $cert['created_at']
            ];
        }
    } catch (Exception $e) {
        // Continue if certificates table doesn't exist
    }

    // Get recent blotter records
    try {
        $stmt = $pdo->prepare("
            SELECT 
                incident_type,
                complainant_name,
                created_at
            FROM blotters 
            WHERE created_at IS NOT NULL
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $recentBlotters = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($recentBlotters as $blotter) {
            $activities[] = [
                'action' => 'Blotter record created',
                'details' => ($blotter['incident_type'] ?: 'Incident') . ' report filed',
                'time' => timeAgo($blotter['created_at']),
                'icon' => 'fa-clipboard-list',
                'type' => 'danger',
                'timestamp' => $blotter['created_at']
            ];
        }
    } catch (Exception $e) {
        // Continue if blotters table doesn't exist
    }

    // Get recent official updates
    try {
        $stmt = $pdo->prepare("
            SELECT 
                fullname,
                position,
                updated_at
            FROM barangay_officials 
            WHERE updated_at IS NOT NULL
            AND updated_at != created_at
            ORDER BY updated_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $recentOfficials = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($recentOfficials as $official) {
            $activities[] = [
                'action' => 'Official profile updated',
                'details' => ($official['position'] ?: 'Official') . ' information modified',
                'time' => timeAgo($official['updated_at']),
                'icon' => 'fa-user-edit',
                'type' => 'warning',
                'timestamp' => $official['updated_at']
            ];
        }
    } catch (Exception $e) {
        // Continue if officials table has issues
    }

    // Sort all activities by timestamp (most recent first)
    usort($activities, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });

    // Limit to requested number of activities
    $activities = array_slice($activities, 0, $limit);

    // If no real activities found, provide some default ones
    if (empty($activities)) {
        $activities = [
            [
                'action' => 'System initialized',
                'details' => 'Barangay management system is ready',
                'time' => 'Recently',
                'icon' => 'fa-cog',
                'type' => 'info',
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ];
    }

    Response::success('Recent activity retrieved successfully', $activities);

} catch (Exception $e) {
    error_log("Recent activity error: " . $e->getMessage());
    Response::error('Failed to retrieve recent activity: ' . $e->getMessage(), 500);
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    return floor($time/31536000) . ' years ago';
}
?>
