/**
 * Sidebar Component JavaScript
 * Include this JS file in pages that use the sidebar component
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('Sidebar JavaScript loaded and DOM ready');
    initializeMobileNavigation();
    initializeDropdownMenus();
    initializeModalOutsideClick();
});

function initializeDropdownMenus() {
    console.log('Initializing dropdown menus...');
    const dropdowns = document.querySelectorAll('.nav-item-dropdown');
    console.log('Found dropdowns:', dropdowns.length);
    
    dropdowns.forEach((dropdown, index) => {
        console.log(`Processing dropdown ${index + 1}:`, dropdown);
        
        // Find the trigger element
        const trigger = dropdown.querySelector('.nav-item:first-child') || 
                       dropdown.querySelector('> .nav-item') || 
                       dropdown.children[0];
        
        console.log(`Trigger for dropdown ${index + 1}:`, trigger);
        
        if (trigger) {
            console.log(`Adding click listener to dropdown ${index + 1}`);
            // Add the click listener
            trigger.addEventListener('click', function(e) {
                console.log('Dropdown clicked!', dropdown);
                e.preventDefault();
                e.stopPropagation();
                
                // Close other dropdowns first
                document.querySelectorAll('.nav-item-dropdown.open').forEach(otherDropdown => {
                    if (otherDropdown !== dropdown) {
                        otherDropdown.classList.remove('open');
                        console.log('Closed other dropdown:', otherDropdown);
                    }
                });
                
                // Toggle this dropdown
                const wasOpen = dropdown.classList.contains('open');
                dropdown.classList.toggle('open');
                console.log(`Dropdown toggled. Was open: ${wasOpen}, Now open: ${dropdown.classList.contains('open')}`);
            });
        } else {
            console.log(`No trigger found for dropdown ${index + 1}`);
        }
        
        // Prevent submenu clicks from closing the dropdown
        const submenu = dropdown.querySelector('.submenu');
        if (submenu) {
            console.log(`Adding submenu click prevention for dropdown ${index + 1}`);
            submenu.addEventListener('click', function(e) {
                e.stopPropagation();
                console.log('Submenu click prevented');
            });
        }
    });
}

function initializeMobileNavigation() {
    const mobileToggle = document.getElementById('mobileNavToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileNavOverlay');
    
    if (mobileToggle && sidebar && overlay) {
        // Toggle sidebar on mobile button click
        mobileToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            overlay.style.display = sidebar.classList.contains('active') ? 'block' : 'none';
        });
        
        // Close sidebar when overlay is clicked
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            overlay.style.display = 'none';
        });
        
        // Close mobile nav when clicking nav items (but not dropdown triggers)
        const navItems = sidebar.querySelectorAll('.nav-item');
        navItems.forEach(item => {
            // Only close mobile nav for actual navigation links, not dropdown triggers
            if (!item.closest('.nav-item-dropdown') || item.closest('.submenu')) {
                item.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.style.display = 'none';
                });
            }
        });
        
        // Handle escape key to close sidebar
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                overlay.style.display = 'none';
            }
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
                overlay.style.display = 'none';
            }
        });
    }
}

function initializeModalOutsideClick() {
    document.addEventListener('click', function(event) {
        const modal = event.target.closest('.modal');
        if (!modal) return;

        const clickedInsideContent = event.target.closest('.modal-content');
        if (clickedInsideContent && modal.contains(clickedInsideContent)) {
            return; // Allow interactions inside the modal content
        }

        collapseModal(modal);
    });
}

function collapseModal(modal) {
    if (!modal) return;

    const closeTrigger = modal.querySelector('.modal-close, .close, [data-dismiss="modal"]');
    if (closeTrigger) {
        closeTrigger.click();
        return;
    }

    modal.classList.remove('show');
    modal.style.display = 'none';
}

// Export for use in other scripts if needed
window.SidebarComponent = {
    init: initializeMobileNavigation
};
