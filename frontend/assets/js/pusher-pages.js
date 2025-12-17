/**
 * Page-specific Pusher configurations
 * Defines real-time events for each admin page
 */

class PusherPageConfigs {
    
    /**
     * Announcements page configuration
     */
    static announcements() {
        return {
            channel: 'announcements',
            events: {
                'announcement.created': (data) => {
                    window.pusherManager.showNotification('New announcement added!', 'success');
                    setTimeout(() => {
                        if (typeof loadAnnouncements === 'function') {
                            loadAnnouncements();
                        }
                    }, 1000);
                },
                'announcement.updated': (data) => {
                    window.pusherManager.showNotification('Announcement updated!', 'success');
                    setTimeout(() => {
                        if (typeof loadAnnouncements === 'function') {
                            loadAnnouncements();
                        }
                    }, 1000);
                },
                'announcement.deleted': (data) => {
                    window.pusherManager.showNotification('Announcement deleted!', 'success');
                    setTimeout(() => {
                        if (typeof loadAnnouncements === 'function') {
                            loadAnnouncements();
                        }
                    }, 1000);
                }
            },
            refreshCallback: () => {
                if (typeof loadAnnouncements === 'function') {
                    loadAnnouncements();
                }
            }
        };
    }
    
    /**
     * Certificates page configuration
     */
    static certificates() {
        return {
            channel: 'certificates',
            events: {
                'certificate.created': (data) => {
                    window.pusherManager.showNotification('New certificate request!', 'success');
                    setTimeout(() => {
                        if (typeof loadCertificates === 'function') {
                            loadCertificates();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                },
                'certificate.updated': (data) => {
                    window.pusherManager.showNotification('Certificate status updated!', 'success');
                    setTimeout(() => {
                        if (typeof loadCertificates === 'function') {
                            loadCertificates();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                },
                'certificate.approved': (data) => {
                    window.pusherManager.showNotification('Certificate approved!', 'success');
                    setTimeout(() => {
                        if (typeof loadCertificates === 'function') {
                            loadCertificates();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                },
                'certificate.declined': (data) => {
                    window.pusherManager.showNotification('Certificate declined!', 'info');
                    setTimeout(() => {
                        if (typeof loadCertificates === 'function') {
                            loadCertificates();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                }
            },
            refreshCallback: () => {
                if (typeof loadCertificates === 'function') {
                    loadCertificates();
                }
                if (typeof loadStatistics === 'function') {
                    loadStatistics();
                }
            }
        };
    }
    
    /**
     * Residents page configuration
     */
    static residents() {
        return {
            channel: 'residents',
            events: {
                'resident.created': (data) => {
                    window.pusherManager.showNotification('New resident registered!', 'success');
                    setTimeout(() => {
                        if (typeof loadResidents === 'function') {
                            loadResidents();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                },
                'resident.updated': (data) => {
                    window.pusherManager.showNotification('Resident information updated!', 'success');
                    setTimeout(() => {
                        if (typeof loadResidents === 'function') {
                            loadResidents();
                        }
                    }, 1000);
                },
                'resident.deleted': (data) => {
                    window.pusherManager.showNotification('Resident removed!', 'info');
                    setTimeout(() => {
                        if (typeof loadResidents === 'function') {
                            loadResidents();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                }
            },
            refreshCallback: () => {
                if (typeof loadResidents === 'function') {
                    loadResidents();
                }
                if (typeof loadStatistics === 'function') {
                    loadStatistics();
                }
            }
        };
    }
    
    /**
     * Officials page configuration
     */
    static officials() {
        return {
            channel: 'officials',
            events: {
                'official.created': (data) => {
                    window.pusherManager.showNotification('New official added!', 'success');
                    setTimeout(() => {
                        if (typeof loadOfficials === 'function') {
                            loadOfficials();
                        }
                    }, 1000);
                },
                'official.updated': (data) => {
                    window.pusherManager.showNotification('Official information updated!', 'success');
                    setTimeout(() => {
                        if (typeof loadOfficials === 'function') {
                            loadOfficials();
                        }
                    }, 1000);
                },
                'official.deleted': (data) => {
                    window.pusherManager.showNotification('Official removed!', 'info');
                    setTimeout(() => {
                        if (typeof loadOfficials === 'function') {
                            loadOfficials();
                        }
                    }, 1000);
                }
            },
            refreshCallback: () => {
                if (typeof loadOfficials === 'function') {
                    loadOfficials();
                }
            }
        };
    }
    
    /**
     * Blotter page configuration
     */
    static blotter() {
        return {
            channel: 'blotter',
            events: {
                'blotter.created': (data) => {
                    window.pusherManager.showNotification('New blotter record added!', 'success');
                    setTimeout(() => {
                        if (typeof loadBlotterRecords === 'function') {
                            loadBlotterRecords();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                },
                'blotter.updated': (data) => {
                    window.pusherManager.showNotification('Blotter record updated!', 'success');
                    setTimeout(() => {
                        if (typeof loadBlotterRecords === 'function') {
                            loadBlotterRecords();
                        }
                    }, 1000);
                },
                'blotter.deleted': (data) => {
                    window.pusherManager.showNotification('Blotter record removed!', 'info');
                    setTimeout(() => {
                        if (typeof loadBlotterRecords === 'function') {
                            loadBlotterRecords();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                }
            },
            refreshCallback: () => {
                if (typeof loadBlotterRecords === 'function') {
                    loadBlotterRecords();
                }
                if (typeof loadStatistics === 'function') {
                    loadStatistics();
                }
            }
        };
    }
    
    /**
     * User Management page configuration
     */
    static users() {
        return {
            channel: 'users',
            events: {
                'user.created': (data) => {
                    window.pusherManager.showNotification('New user account created!', 'success');
                    setTimeout(() => {
                        if (typeof loadUsers === 'function') {
                            loadUsers();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                },
                'user.updated': (data) => {
                    window.pusherManager.showNotification('User account updated!', 'success');
                    setTimeout(() => {
                        if (typeof loadUsers === 'function') {
                            loadUsers();
                        }
                    }, 1000);
                },
                'user.deleted': (data) => {
                    window.pusherManager.showNotification('User account removed!', 'info');
                    setTimeout(() => {
                        if (typeof loadUsers === 'function') {
                            loadUsers();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                }
            },
            refreshCallback: () => {
                if (typeof loadUsers === 'function') {
                    loadUsers();
                }
                if (typeof loadStatistics === 'function') {
                    loadStatistics();
                }
            }
        };
    }
    
    /**
     * Dashboard page configuration
     */
    static dashboard() {
        return {
            channel: 'dashboard',
            events: {
                'data.updated': (data) => {
                    window.pusherManager.showNotification('Dashboard data updated!', 'info');
                    setTimeout(() => {
                        if (typeof loadDashboardData === 'function') {
                            loadDashboardData();
                        }
                        if (typeof loadStatistics === 'function') {
                            loadStatistics();
                        }
                    }, 1000);
                }
            },
            refreshCallback: () => {
                if (typeof loadDashboardData === 'function') {
                    loadDashboardData();
                }
                if (typeof loadStatistics === 'function') {
                    loadStatistics();
                }
            }
        };
    }
    
    /**
     * Initialize Pusher for a specific page
     */
    static initializePage(pageName) {
        if (!window.pusherManager) {
            console.error('❌ PusherManager not initialized');
            return;
        }
        
        const config = this[pageName];
        if (!config) {
            console.warn(`⚠️ No Pusher configuration found for page: ${pageName}`);
            return;
        }
        
        const pageConfig = config();
        
        // Subscribe to channel with events
        window.pusherManager.subscribe(pageConfig.channel, pageConfig.events);
        
        // Listen for custom refresh events (for fallback auto-refresh)
        window.addEventListener('pusher-refresh', () => {
            if (pageConfig.refreshCallback) {
                pageConfig.refreshCallback();
            }
        });
        
        console.log(`🚀 Pusher initialized for ${pageName} page`);
    }
}

// Make it globally available
window.PusherPageConfigs = PusherPageConfigs;
