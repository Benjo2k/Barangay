/**
 * Auto-Refresh Component for Admin Pages
 * Provides automatic data refresh functionality with user controls
 */

class AutoRefresh {
    constructor(options = {}) {
        this.refreshCallback = options.refreshCallback || (() => {});
        this.interval = options.interval || 30000; // Default 30 seconds
        this.enabled = options.enabled !== false; // Default enabled
        this.intervalId = null;
        this.lastRefresh = Date.now();
        this.isVisible = true;
        
        this.init();
    }
    
    init() {
        this.createControls();
        this.bindEvents();
        if (this.enabled) {
            this.start();
        }
    }
    
    createControls() {
        // Create auto-refresh controls HTML
        const controlsHtml = `
            <div class="auto-refresh-controls" id="autoRefreshControls">
                <div class="refresh-status">
                    <span class="refresh-indicator" id="refreshIndicator">
                        <i class="fas fa-circle" id="refreshDot"></i>
                        <span id="refreshText">Auto-refresh: ON</span>
                    </span>
                    <span class="last-updated" id="lastUpdated">
                        Last updated: Just now
                    </span>
                </div>
                <div class="refresh-controls">
                    <button class="btn btn-sm btn-outline-secondary" id="manualRefreshBtn" title="Refresh now">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" id="toggleAutoRefreshBtn" title="Toggle auto-refresh">
                        <i class="fas fa-pause" id="toggleIcon"></i>
                    </button>
                    <select class="form-select form-select-sm" id="refreshIntervalSelect" title="Refresh interval">
                        <option value="15000">15s</option>
                        <option value="30000" selected>30s</option>
                        <option value="60000">1m</option>
                        <option value="120000">2m</option>
                        <option value="300000">5m</option>
                    </select>
                </div>
            </div>
        `;
        
        // Find a suitable place to insert the controls
        const targetContainer = document.querySelector('.admin-card .card-body') || 
                               document.querySelector('.applications-container') ||
                               document.querySelector('.main-content');
        
        if (targetContainer) {
            const controlsDiv = document.createElement('div');
            controlsDiv.innerHTML = controlsHtml;
            targetContainer.insertBefore(controlsDiv.firstElementChild, targetContainer.firstElementChild);
        }
    }
    
    bindEvents() {
        // Manual refresh button
        const manualRefreshBtn = document.getElementById('manualRefreshBtn');
        if (manualRefreshBtn) {
            manualRefreshBtn.addEventListener('click', () => {
                this.refresh(true);
            });
        }
        
        // Toggle auto-refresh button
        const toggleBtn = document.getElementById('toggleAutoRefreshBtn');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                this.toggle();
            });
        }
        
        // Interval selector
        const intervalSelect = document.getElementById('refreshIntervalSelect');
        if (intervalSelect) {
            intervalSelect.addEventListener('change', (e) => {
                this.setInterval(parseInt(e.target.value));
            });
        }
        
        // Page visibility change
        document.addEventListener('visibilitychange', () => {
            this.isVisible = !document.hidden;
            if (this.isVisible && this.enabled) {
                // Refresh immediately when page becomes visible
                this.refresh();
            }
        });
        
        // Window focus/blur
        window.addEventListener('focus', () => {
            this.isVisible = true;
            if (this.enabled) {
                this.refresh();
            }
        });
        
        window.addEventListener('blur', () => {
            this.isVisible = false;
        });
    }
    
    start() {
        if (this.intervalId) {
            clearInterval(this.intervalId);
        }
        
        this.enabled = true;
        this.intervalId = setInterval(() => {
            if (this.isVisible) {
                this.refresh();
            }
        }, this.interval);
        
        this.updateUI();
    }
    
    stop() {
        if (this.intervalId) {
            clearInterval(this.intervalId);
            this.intervalId = null;
        }
        
        this.enabled = false;
        this.updateUI();
    }
    
    toggle() {
        if (this.enabled) {
            this.stop();
        } else {
            this.start();
        }
    }
    
    setInterval(newInterval) {
        this.interval = newInterval;
        if (this.enabled) {
            this.start(); // Restart with new interval
        }
    }
    
    refresh(manual = false) {
        const refreshDot = document.getElementById('refreshDot');
        const manualRefreshBtn = document.getElementById('manualRefreshBtn');
        
        // Show loading state
        if (refreshDot) {
            refreshDot.className = 'fas fa-spinner fa-spin';
        }
        if (manualRefreshBtn && manual) {
            const icon = manualRefreshBtn.querySelector('i');
            if (icon) {
                icon.className = 'fas fa-spinner fa-spin';
            }
        }
        
        // Call the refresh callback
        Promise.resolve(this.refreshCallback()).then(() => {
            this.lastRefresh = Date.now();
            this.updateLastUpdated();
            
            // Reset loading state
            if (refreshDot) {
                refreshDot.className = 'fas fa-circle';
            }
            if (manualRefreshBtn && manual) {
                const icon = manualRefreshBtn.querySelector('i');
                if (icon) {
                    icon.className = 'fas fa-sync-alt';
                }
            }
        }).catch((error) => {
            console.error('Auto-refresh error:', error);
            
            // Reset loading state on error
            if (refreshDot) {
                refreshDot.className = 'fas fa-exclamation-circle';
                refreshDot.style.color = '#dc3545';
            }
            if (manualRefreshBtn && manual) {
                const icon = manualRefreshBtn.querySelector('i');
                if (icon) {
                    icon.className = 'fas fa-sync-alt';
                }
            }
        });
    }
    
    updateUI() {
        const refreshText = document.getElementById('refreshText');
        const toggleIcon = document.getElementById('toggleIcon');
        const refreshDot = document.getElementById('refreshDot');
        
        if (refreshText) {
            refreshText.textContent = `Auto-refresh: ${this.enabled ? 'ON' : 'OFF'}`;
        }
        
        if (toggleIcon) {
            toggleIcon.className = this.enabled ? 'fas fa-pause' : 'fas fa-play';
        }
        
        if (refreshDot) {
            refreshDot.style.color = this.enabled ? '#28a745' : '#6c757d';
        }
    }
    
    updateLastUpdated() {
        const lastUpdated = document.getElementById('lastUpdated');
        if (lastUpdated) {
            const now = new Date(this.lastRefresh);
            const timeString = now.toLocaleTimeString();
            lastUpdated.textContent = `Last updated: ${timeString}`;
        }
    }
    
    destroy() {
        this.stop();
        const controls = document.getElementById('autoRefreshControls');
        if (controls) {
            controls.remove();
        }
    }
}

// Export for use in other scripts
window.AutoRefresh = AutoRefresh;
