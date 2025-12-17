<?php
/**
 * Pusher Configuration API
 * Returns frontend-safe Pusher configuration
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../helpers/PusherHelper.php';

try {
    $pusherHelper = new PusherHelper();
    
    if ($pusherHelper->isReady()) {
        $config = $pusherHelper->getFrontendConfig();
        
        echo json_encode([
            'success' => true,
            'config' => $config,
            'message' => 'Pusher configuration loaded successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'config' => null,
            'message' => 'Pusher not configured. Please set up your Pusher credentials in backend/config/pusher_config.php'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Pusher config API error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'config' => null,
        'message' => 'Error loading Pusher configuration: ' . $e->getMessage()
    ]);
}
?>
