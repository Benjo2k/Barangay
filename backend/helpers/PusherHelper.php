<?php
/**
 * Pusher Helper Class
 * Handles Pusher real-time events for the application
 */

require_once __DIR__ . '/../config/pusher_config.php';

class PusherHelper {
    private $pusher;
    private $isConfigured;
    
    public function __construct() {
        $this->isConfigured = isPusherConfigured();
        
        if ($this->isConfigured) {
            // Only initialize if Pusher is properly configured
            try {
                // Note: You'll need to install Pusher PHP SDK via Composer
                // composer require pusher/pusher-php-server
                
                // For now, we'll use cURL to send HTTP API requests
                $this->pusher = null; // Will use HTTP API instead
            } catch (Exception $e) {
                error_log("Pusher initialization failed: " . $e->getMessage());
                $this->isConfigured = false;
            }
        }
    }
    
    /**
     * Trigger an event using Pusher HTTP API
     */
    public function trigger($channel, $event, $data) {
        if (!$this->isConfigured) {
            error_log("Pusher not configured - skipping event: {$event}");
            return false;
        }
        
        try {
            $config = getPusherConfig();
            
            // Prepare the data
            $eventData = [
                'name' => $event,
                'channel' => $channel,
                'data' => json_encode($data)
            ];
            
            // Create the signature
            $timestamp = time();
            $body = json_encode($eventData);
            $auth_string = "POST\n/apps/{$config['app_id']}/events\nauth_key={$config['key']}&auth_timestamp={$timestamp}&auth_version=1.0&body_md5=" . md5($body);
            $auth_signature = hash_hmac('sha256', $auth_string, $config['secret']);
            
            // Prepare the URL
            $url = "https://api-{$config['cluster']}.pusherapp.com/apps/{$config['app_id']}/events";
            $url .= "?auth_key={$config['key']}&auth_timestamp={$timestamp}&auth_version=1.0&body_md5=" . md5($body) . "&auth_signature={$auth_signature}";
            
            // Send the request
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($body)
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                error_log("Pusher event sent successfully: {$event} on {$channel}");
                return true;
            } else {
                error_log("Pusher event failed: HTTP {$httpCode} - {$response}");
                return false;
            }
            
        } catch (Exception $e) {
            error_log("Pusher trigger error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Trigger announcement events
     */
    public function triggerAnnouncementCreated($announcementData) {
        return $this->trigger(PUSHER_ANNOUNCEMENTS_CHANNEL, 'announcement.created', [
            'id' => $announcementData['id'] ?? null,
            'title' => $announcementData['title'] ?? '',
            'type' => $announcementData['type'] ?? '',
            'message' => 'New announcement has been created',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function triggerAnnouncementUpdated($announcementData) {
        return $this->trigger(PUSHER_ANNOUNCEMENTS_CHANNEL, 'announcement.updated', [
            'id' => $announcementData['id'] ?? null,
            'title' => $announcementData['title'] ?? '',
            'type' => $announcementData['type'] ?? '',
            'message' => 'Announcement has been updated',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function triggerAnnouncementDeleted($announcementId) {
        return $this->trigger(PUSHER_ANNOUNCEMENTS_CHANNEL, 'announcement.deleted', [
            'id' => $announcementId,
            'message' => 'Announcement has been deleted',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Check if Pusher is configured and ready
     */
    public function isReady() {
        return $this->isConfigured;
    }
    
    /**
     * Get frontend configuration (safe to expose)
     */
    public function getFrontendConfig() {
        if (!$this->isConfigured) {
            return null;
        }
        
        return getFrontendPusherConfig();
    }
}
?>
