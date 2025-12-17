// Public Barangay Website JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Mobile Navigation Toggle
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');

    hamburger.addEventListener('click', function() {
        hamburger.classList.toggle('active');
        navMenu.classList.toggle('active');
    });

    // Close mobile menu when clicking on a link (except user dropdown toggle)
    document.querySelectorAll('.nav-link:not(.user-dropdown-toggle)').forEach(n => n.addEventListener('click', () => {
        hamburger.classList.remove('active');
        navMenu.classList.remove('active');
    }));

    // User dropdown functionality for all devices
    const userDropdownToggle = document.querySelector('.user-dropdown-toggle');
    const userMenu = document.querySelector('.nav-user-menu');
    const userDropdown = document.querySelector('.user-dropdown');
    
    if (userDropdownToggle && userMenu && userDropdown) {
        console.log('User dropdown elements found, initializing dropdown functionality...');
        
        // Handle click events for dropdown toggle
        userDropdownToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Toggle the dropdown visibility
            const isVisible = userDropdown.classList.contains('show');
            console.log('Dropdown toggle clicked, currently visible:', isVisible);
            
            if (isVisible) {
                userDropdown.classList.remove('show');
                userMenu.classList.remove('active');
                console.log('Dropdown hidden');
            } else {
                userDropdown.classList.add('show');
                userMenu.classList.add('active');
                console.log('Dropdown shown');
            }
        });
        
        // Handle hover events for desktop
        userMenu.addEventListener('mouseenter', function() {
            if (window.innerWidth > 768) {
                userDropdown.classList.add('show');
                userMenu.classList.add('active');
            }
        });
        
        userMenu.addEventListener('mouseleave', function() {
            if (window.innerWidth > 768) {
                userDropdown.classList.remove('show');
                userMenu.classList.remove('active');
            }
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userMenu.contains(e.target)) {
                userDropdown.classList.remove('show');
                userMenu.classList.remove('active');
            }
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                // Reset mobile states on desktop
                userMenu.classList.remove('active');
            }
        });
    }

    // Hero Slider Functionality (background images only; text stays static)
    const heroSection = document.querySelector('.hero');
    const indicatorContainer = document.querySelector('.hero-indicators');
    let indicators = Array.from(document.querySelectorAll('.indicator'));
    let currentSlide = 0;

    // Pull images list from server-injected window.heroBackgrounds
    let slides = (Array.isArray(window.heroBackgrounds) && window.heroBackgrounds.length)
        ? window.heroBackgrounds.map(src => ({ image: src }))
        : [ { image: '../uploads/background.jpg' } ];

    // Rebuild indicators to match slides length if needed
    if (indicatorContainer) {
        indicatorContainer.innerHTML = '';
        slides.forEach((_, i) => {
            const span = document.createElement('span');
            span.className = 'indicator' + (i === 0 ? ' active' : '');
            indicatorContainer.appendChild(span);
        });
        indicators = Array.from(indicatorContainer.querySelectorAll('.indicator'));
    }

    function updateSlide(index) {
        if (!slides.length || !heroSection) return;
        const safeIndex = ((index % slides.length) + slides.length) % slides.length;

        // Only update background image of hero
        heroSection.style.backgroundImage = `url('${slides[safeIndex].image}')`;
        heroSection.style.backgroundSize = 'cover';
        heroSection.style.backgroundPosition = 'center';

        // Update indicators
        indicators.forEach((indicator, i) => {
            indicator.classList.toggle('active', i === safeIndex);
        });

        currentSlide = safeIndex;
    }

    // Auto-slide functionality
    function nextSlide() {
        currentSlide = (currentSlide + 1) % slides.length;
        updateSlide(currentSlide);
    }

    // Initialize hero slider only if hero section exists
    if (heroSection) {
        // Initialize first slide
        updateSlide(0);

        // Start auto-slide
        let slideInterval = setInterval(nextSlide, 5000);

        // Manual slide control
        indicators.forEach((indicator, index) => {
            indicator.addEventListener('click', () => {
                clearInterval(slideInterval);
                updateSlide(index);
                slideInterval = setInterval(nextSlide, 5000);
            });
        });
    }

    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 100) {
            navbar.style.background = 'rgba(233, 30, 99, 0.95)';
            navbar.style.backdropFilter = 'blur(10px)';
        } else {
            navbar.style.background = '#e91e63';
            navbar.style.backdropFilter = 'none';
        }
    });

    // Animate elements on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Observe elements for animation
    document.querySelectorAll('.service-card, .news-card').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });

    // Service card hover effects
    document.querySelectorAll('.service-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });

        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // News card hover effects
    document.querySelectorAll('.news-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            const img = this.querySelector('.news-image img');
            img.style.transform = 'scale(1.05)';
        });

        card.addEventListener('mouseleave', function() {
            const img = this.querySelector('.news-image img');
            img.style.transform = 'scale(1)';
        });
    });

    // Loading animation for images
    document.querySelectorAll('img').forEach(img => {
        img.addEventListener('load', function() {
            this.style.opacity = '1';
        });
        
        // Set initial opacity for loading effect
        img.style.opacity = '0';
        img.style.transition = 'opacity 0.3s ease';
        
        // If image is already loaded (cached)
        if (img.complete) {
            img.style.opacity = '1';
        }
    });

    // Form validation and submission (for future forms)
    function validateForm(form) {
        const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
        let isValid = true;

        inputs.forEach(input => {
            if (!input.value.trim()) {
                input.classList.add('error');
                isValid = false;
            } else {
                input.classList.remove('error');
            }
        });

        return isValid;
    }

    // Add form validation styles
    const style = document.createElement('style');
    style.textContent = `
        .error {
            border-color: #e74c3c !important;
            box-shadow: 0 0 5px rgba(231, 76, 60, 0.3) !important;
        }
        
        .success-message {
            background: #2ecc71;
            color: white;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
            text-align: center;
        }
        
        .error-message {
            background: #e74c3c;
            color: white;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
            text-align: center;
        }
    `;
    document.head.appendChild(style);

    // Utility function to show notifications
    window.showNotification = function(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `${type}-message`;
        notification.textContent = message;
        notification.style.position = 'fixed';
        notification.style.top = '100px';
        notification.style.right = '20px';
        notification.style.zIndex = '9999';
        notification.style.maxWidth = '300px';
        notification.style.animation = 'slideInRight 0.3s ease';

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 300);
        }, 5000);
    };

    // Add animation keyframes
    const animationStyle = document.createElement('style');
    animationStyle.textContent = `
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
        
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(animationStyle);

    console.log('Public Barangay Website loaded successfully!');
});
