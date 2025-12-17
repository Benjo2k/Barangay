<?php
/**
 * Pusher Configuration
 * Configure your Pusher app credentials here
 */

// Pusher App Credentials
// Get these from your Pusher dashboard: https://dashboard.pusher.com/
define('PUSHER_APP_ID', 'your-app-id');
define('PUSHER_APP_KEY', 'your-app-key');
define('PUSHER_APP_SECRET', 'your-app-secret');
define('PUSHER_APP_CLUSTER', 'ap1'); // Change to your cluster (us2, eu, ap1, etc.)

// Pusher Options
define('PUSHER_ENCRYPTED', true);
define('PUSHER_FORCE_TLS', true);

// Channel Names
define('PUSHER_ANNOUNCEMENTS_CHANNEL', 'announcements');
define('PUSHER_CERTIFICATES_CHANNEL', 'certificates');
define('PUSHER_RESIDENTS_CHANNEL', 'residents');

/**
 * Check if Pusher is configured
 */
function isPusherConfigured() {
    return PUSHER_APP_ID !== 'your-app-id' && 
           PUSHER_APP_KEY !== 'your-app-key' && 
           PUSHER_APP_SECRET !== 'your-app-secret';
}

/**
 * Get Pusher configuration array
 */
function getPusherConfig() {
    return [
        'app_id' => PUSHER_APP_ID,
        'key' => PUSHER_APP_KEY,
        'secret' => PUSHER_APP_SECRET,
        'cluster' => PUSHER_APP_CLUSTER,
        'encrypted' => PUSHER_ENCRYPTED,
        'force_tls' => PUSHER_FORCE_TLS
    ];
}

/**
 * Get frontend Pusher configuration (without secret)
 */
function getFrontendPusherConfig() {
    return [
        'key' => PUSHER_APP_KEY,
        'cluster' => PUSHER_APP_CLUSTER,
        'encrypted' => PUSHER_ENCRYPTED,
        'force_tls' => PUSHER_FORCE_TLS
    ];
}
?>
