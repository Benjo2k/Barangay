/**
 * Common Mobile Navigation JavaScript for Barangay System
 * Add this script to pages that need mobile navigation functionality
 */

// Mobile Navigation functionality
function initializeMobileNavigation() {
    const mobileToggle = document.getElementById('mobileNavToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileNavOverlay');
    
    if (mobileToggle && sidebar && overlay) {
        // Toggle mobile navigation
        mobileToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            overlay.style.display = sidebar.classList.contains('active') ? 'block' : 'none';
            
            // Update button icon
            const icon = mobileToggle.querySelector('i');
            if (sidebar.classList.contains('active')) {
                icon.className = 'fas fa-times';
            } else {
                icon.className = 'fas fa-bars';
            }
        });
        
        // Close when clicking overlay
        overlay.addEventListener('click', function() {
            closeMobileNav();
        });
        
        // Close mobile nav when clicking nav items
        const navItems = sidebar.querySelectorAll('.nav-item');
        navItems.forEach(item => {
            item.addEventListener('click', function() {
                closeMobileNav();
            });
        });
        
        // Close on window resize if screen becomes large
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768 && sidebar.classList.contains('active')) {
                closeMobileNav();
            }
        });
        
        // Handle escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && sidebar.classList.contains('active')) {
                closeMobileNav();
            }
        });
    }
    
    function closeMobileNav() {
        if (sidebar && overlay && mobileToggle) {
            sidebar.classList.remove('active');
            overlay.style.display = 'none';
            
            // Reset button icon
            const icon = mobileToggle.querySelector('i');
            icon.className = 'fas fa-bars';
        }
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    initializeMobileNavigation();
});

// Add mobile navigation HTML elements if they don't exist
function addMobileNavigationHTML() {
    // Check if elements already exist
    if (document.getElementById('mobileNavToggle')) {
        return; // Already exists
    }
    
    // Create mobile toggle button
    const toggleButton = document.createElement('button');
    toggleButton.id = 'mobileNavToggle';
    toggleButton.className = 'mobile-nav-toggle';
    toggleButton.innerHTML = '<i class="fas fa-bars"></i>';
    
    // Create overlay
    const overlay = document.createElement('div');
    overlay.id = 'mobileNavOverlay';
    overlay.className = 'mobile-nav-overlay';
    
    // Add to body
    document.body.insertBefore(toggleButton, document.body.firstChild);
    document.body.insertBefore(overlay, document.body.firstChild);
    
    // Add ID to sidebar if it doesn't have one
    const sidebar = document.querySelector('.sidebar');
    if (sidebar && !sidebar.id) {
        sidebar.id = 'sidebar';
    }
}

// Call this function if you want to automatically add the HTML elements
// addMobileNavigationHTML();
