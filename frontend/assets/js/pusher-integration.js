/**
 * Pusher Integration Module
 * Reusable real-time functionality for all admin pages
 */

class PusherManager {
    constructor() {
        this.pusher = null;
        this.channels = {};
        this.config = null;
        this.isInitialized = false;
        this.fallbackInterval = null;
        
        // Initialize automatically
        this.initialize();
    }
    
    /**
     * Initialize Pusher connection
     */
    async initialize() {
        try {
            // Fetch Pusher configuration
            const response = await fetch('../backend/api/pusher/config.php');
            const data = await response.json();
            
            if (data.success && data.config) {
                this.config = data.config;
                await this.initializePusher();
            } else {
                console.log('⚠️ Pusher not configured - Using fallback auto-refresh');
                this.initializeFallback();
            }
        } catch (error) {
            console.error('❌ Failed to load Pusher config:', error);
            console.log('⚠️ Using fallback auto-refresh');
            this.initializeFallback();
        }
    }
    
    /**
     * Initialize Pusher with configuration
     */
    async initializePusher() {
        if (!this.config || !this.config.key) {
            console.log('⚠️ Invalid Pusher configuration');
            this.initializeFallback();
            return;
        }
        
        try {
            this.pusher = new Pusher(this.config.key, {
                cluster: this.config.cluster,
                encrypted: this.config.encrypted,
                forceTLS: this.config.force_tls
            });
            
            // Connection event handlers
            this.pusher.connection.bind('connected', () => {
                console.log('✅ Pusher connected - Real-time updates enabled');
                this.showConnectionStatus('connected');
                this.isInitialized = true;
            });
            
            this.pusher.connection.bind('disconnected', () => {
                console.log('❌ Pusher disconnected - Real-time updates disabled');
                this.showConnectionStatus('disconnected');
            });
            
            this.pusher.connection.bind('error', (err) => {
                console.error('❌ Pusher connection error:', err);
                this.showConnectionStatus('error');
            });
            
            console.log('🚀 Pusher initialized successfully');
            
        } catch (error) {
            console.error('❌ Failed to initialize Pusher:', error);
            this.initializeFallback();
        }
    }
    
    /**
     * Initialize fallback auto-refresh
     */
    initializeFallback() {
        console.log('🔄 Initializing fallback auto-refresh (30 seconds)');
        
        // Clear existing interval if any
        if (this.fallbackInterval) {
            clearInterval(this.fallbackInterval);
        }
        
        this.fallbackInterval = setInterval(() => {
            console.log('🔄 Auto-refreshing data (fallback)');
            this.triggerRefresh();
        }, 30000); // 30 seconds
    }
    
    /**
     * Subscribe to a channel and bind events
     */
    subscribe(channelName, events = {}) {
        if (!this.pusher) {
            console.log(`⚠️ Cannot subscribe to ${channelName} - Pusher not initialized`);
            return null;
        }
        
        try {
            const channel = this.pusher.subscribe(channelName);
            this.channels[channelName] = channel;
            
            // Bind events
            Object.keys(events).forEach(eventName => {
                const callback = events[eventName];
                channel.bind(eventName, (data) => {
                    console.log(`📡 Received event: ${eventName} on ${channelName}`, data);
                    callback(data);
                });
            });
            
            console.log(`📡 Subscribed to channel: ${channelName}`);
            return channel;
            
        } catch (error) {
            console.error(`❌ Failed to subscribe to ${channelName}:`, error);
            return null;
        }
    }
    
    /**
     * Unsubscribe from a channel
     */
    unsubscribe(channelName) {
        if (this.channels[channelName]) {
            this.pusher.unsubscribe(channelName);
            delete this.channels[channelName];
            console.log(`📡 Unsubscribed from channel: ${channelName}`);
        }
    }
    
    /**
     * Show notification
     */
    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `pusher-notification alert alert-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'}`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            min-width: 300px;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideInRight 0.3s ease-out;
        `;
        
        notification.innerHTML = `
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; font-size: 18px; cursor: pointer; margin-left: auto;">&times;</button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }
    
    /**
     * Show connection status indicator
     */
    showConnectionStatus(status) {
        let existingIndicator = document.getElementById('pusher-status');
        if (existingIndicator) {
            existingIndicator.remove();
        }
        
        const indicator = document.createElement('div');
        indicator.id = 'pusher-status';
        indicator.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            color: white;
            display: flex;
            align-items: center;
            gap: 5px;
        `;
        
        switch (status) {
            case 'connected':
                indicator.style.backgroundColor = '#28a745';
                indicator.innerHTML = '<i class="fas fa-wifi"></i> Real-time ON';
                break;
            case 'disconnected':
                indicator.style.backgroundColor = '#ffc107';
                indicator.innerHTML = '<i class="fas fa-wifi"></i> Reconnecting...';
                break;
            case 'error':
                indicator.style.backgroundColor = '#dc3545';
                indicator.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Connection Error';
                break;
        }
        
        document.body.appendChild(indicator);
        
        // Auto-hide connected status after 3 seconds
        if (status === 'connected') {
            setTimeout(() => {
                if (indicator.parentElement) {
                    indicator.remove();
                }
            }, 3000);
        }
    }
    
    /**
     * Trigger manual refresh (to be overridden by pages)
     */
    triggerRefresh() {
        // Dispatch custom event that pages can listen to
        window.dispatchEvent(new CustomEvent('pusher-refresh', {
            detail: { source: 'pusher-manager' }
        }));
    }
    
    /**
     * Add manual refresh button to action bar (DISABLED - not needed with real-time updates)
     */
    addRefreshButton(callback) {
        // Refresh button removed - real-time updates and auto-refresh make it unnecessary
        console.log('ℹ️ Manual refresh button disabled - using real-time updates and auto-refresh');
    }
    
    /**
     * Cleanup resources
     */
    cleanup() {
        if (this.pusher) {
            Object.keys(this.channels).forEach(channelName => {
                this.unsubscribe(channelName);
            });
            this.pusher.disconnect();
        }
        
        if (this.fallbackInterval) {
            clearInterval(this.fallbackInterval);
        }
    }
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .pusher-notification {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }
`;
document.head.appendChild(style);

// Global Pusher Manager instance
window.PusherManager = PusherManager;

// Auto-initialize if not already done
if (!window.pusherManager) {
    window.pusherManager = new PusherManager();
}
