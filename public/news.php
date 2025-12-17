<?php
// Public Barangay Website - News & Updates Page
$page_title = "News & Updates - Barangay Maestrang Kikay";
include 'includes/header.php';
?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>News & Updates</h1>
            <p>Stay informed with the latest happenings in our barangay</p>
        </div>
    </section>


    <!-- News Grid -->
    <section class="news-grid-section">
        <div class="container">
            <div class="section-header">
                <h2>Latest Updates</h2>
                <div class="news-filters">
                    <button class="filter-btn active" data-filter="all">All</button>
                    <button class="filter-btn" data-filter="announcement">Announcements</button>
                    <button class="filter-btn" data-filter="event">Events</button>
                    <button class="filter-btn" data-filter="program">Programs</button>
                </div>
            </div>

            <!-- Loading State -->
            <div id="news-loading" class="loading-state">
                <div class="loading-spinner"></div>
                <p>Loading news and announcements...</p>
            </div>

            <!-- No Content State -->
            <div id="no-content" class="no-content-state" style="display: none;">
                <div class="no-content-icon">
                    <i class="fas fa-newspaper"></i>
                </div>
                <h3>No Programs Available</h3>
                <p>There are currently no programs posted. Please check back later for updates on upcoming barangay programs and activities.</p>
            </div>

            <div class="news-grid" id="news-grid" style="display: none;">
                <!-- Dynamic content will be loaded here -->
            </div>

        </div>
    </section>

    <!-- Announcement Detail Modal -->
    <div id="announcementDetailModal" class="news-modal" aria-hidden="true">
        <div class="news-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="announcementModalTitle">
            <button type="button" class="news-modal-close" aria-label="Close announcement details">&times;</button>
            <div class="news-modal-body" id="announcementModalBody">
                <div class="news-modal-empty">
                    <i class="fas fa-bullhorn"></i>
                    <p>Select an announcement to view the full details.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        let publicAnnouncementsData = [];
        let announcementModalElement = null;
        let announcementModalBody = null;

        // Load announcements when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadAnnouncements();
            setupFilters();
            initAnnouncementModal();
        });

        async function loadAnnouncements() {
            const loadingElement = document.getElementById('news-loading');
            const newsGrid = document.getElementById('news-grid');
            const noContentElement = document.getElementById('no-content');
            
            try {
                console.log('Loading announcements for news page...');
                console.log('API URL:', '../backend/api/announcements/public.php?limit=20');
                const response = await fetch('../backend/api/announcements/public.php?limit=20');
                console.log('News page API response status:', response.status);
                console.log('Response headers:', response.headers);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                console.log('News page API data:', data);

                // Hide loading state
                loadingElement.style.display = 'none';

                if (data.success && data.data.length > 0) {
                    publicAnnouncementsData = data.data;
                    // Create announcement cards and prepend them to the grid
                    const announcementCards = data.data.map(announcement => {
                        const card = document.createElement('article');
                        card.className = `news-card ${announcement.type || 'announcement'}`;
                        card.setAttribute('data-category', announcement.type || 'announcement');
                        
                        const typeInfo = getTypeInfo(announcement.type || 'announcement');
                        
                        // Create image section with actual image or fallback
                        let imageSection = '';
                        if (announcement.image && announcement.image.exists) {
                            imageSection = `
                                <div class="news-image">
                                    <img src="${announcement.image.url}" alt="${escapeHtml(announcement.title)}" 
                                         onerror="this.parentNode.innerHTML='<div style=\\'height: 200px; background: linear-gradient(135deg, #e91e63 0%, #c2185b 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;\\'><i class=\\'fas fa-${typeInfo.icon}\\'></i></div>'">
                                </div>`;
                        } else {
                            imageSection = `
                                <div class="news-image">
                                    <div style="height: 200px; background: linear-gradient(135deg, #e91e63 0%, #c2185b 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">
                                        <i class="fas fa-${typeInfo.icon}"></i>
                                    </div>
                                </div>`;
                        }
                        
                        card.innerHTML = imageSection + `
                                <div class="news-content">
                                    <div class="news-meta">
                                    <span class="news-date">Date Posted: ${announcement.date_posted}</span>
                                    <span class="type-badge">${typeInfo.label}</span>
                                </div>
                                <h3>${escapeHtml(announcement.title)}</h3>
                                <p>${escapeHtml(announcement.excerpt)}</p>
                                <div class="news-footer">
                                    <div class="news-author">
                                        ${escapeHtml(announcement.posted_by)}
                                        ${announcement.position ? `<br><small>${escapeHtml(announcement.position)}</small>` : ''}
                                    </div>
                                    <a href="#" class="read-more" data-announcement-id="${announcement.id}">Read More</a>
                                </div>
                            </div>
                        `;
                        
                        const readMoreLink = card.querySelector('.read-more');
                        if (readMoreLink) {
                            readMoreLink.addEventListener('click', function(event) {
                                event.preventDefault();
                                openAnnouncementDetailModal(announcement.id);
                            });
                        }

                        return card;
                    });

                    // Insert announcement cards at the beginning of the grid
                    const firstStaticCard = newsGrid.querySelector('.news-card:not(.announcement)');
                    announcementCards.forEach(card => {
                        newsGrid.insertBefore(card, firstStaticCard);
                    });
                    
                    // Show the grid
                    newsGrid.style.display = 'grid';
                    console.log(`Added ${announcementCards.length} announcement cards to the grid`);
                } else {
                    // No announcements found, show no content message
                    noContentElement.style.display = 'block';
                    console.log('No announcements found, showing no content message');
                }
                
                // Update filter counts
                updateFilterCounts();
                
            } catch (error) {
                console.error('Error loading announcements:', error);
                loadingElement.style.display = 'none';
                
                // Show no content message on error
                noContentElement.style.display = 'block';
            }
        }

        function updateFilterCounts() {
            const allCards = document.querySelectorAll('.news-card');
            const announcementCards = document.querySelectorAll('.news-card.announcement');
            
            console.log(`Total cards: ${allCards.length}, Announcement cards: ${announcementCards.length}`);
        }

        function setupFilters() {
            const filterButtons = document.querySelectorAll('.filter-btn');

            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remove active class from all buttons
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    // Add active class to clicked button
                    this.classList.add('active');

                    const filter = this.getAttribute('data-filter');
                    
                    // Get all news cards (including dynamically added ones)
                    const newsCards = document.querySelectorAll('.news-card');
                    const newsGrid = document.getElementById('news-grid');
                    const noContentElement = document.getElementById('no-content');
                    
                    let visibleCount = 0;
                    
                    // Show/hide cards based on filter
                    newsCards.forEach(card => {
                        if (filter === 'all') {
                            card.style.display = 'block';
                            visibleCount++;
                        } else {
                            const category = card.getAttribute('data-category');
                            if (category === filter) {
                                card.style.display = 'block';
                                visibleCount++;
                            } else {
                                card.style.display = 'none';
                            }
                        }
                    });
                    
                    // Show/hide no content message based on visible cards
                    if (visibleCount === 0) {
                        newsGrid.style.display = 'none';
                        noContentElement.style.display = 'block';
                        
                        // Update message based on filter
                        const noContentTitle = noContentElement.querySelector('h3');
                        const noContentText = noContentElement.querySelector('p');
                        
                        if (filter === 'program') {
                            noContentTitle.textContent = 'No Programs Available';
                            noContentText.textContent = 'There are currently no programs posted. Please check back later for updates on upcoming barangay programs and activities.';
                        } else if (filter === 'event') {
                            noContentTitle.textContent = 'No Events Available';
                            noContentText.textContent = 'There are currently no events posted. Please check back later for updates on upcoming barangay events and activities.';
                        } else if (filter === 'announcement') {
                            noContentTitle.textContent = 'No Announcements Available';
                            noContentText.textContent = 'There are currently no announcements posted. Please check back later for important barangay announcements.';
                        } else {
                            noContentTitle.textContent = 'No Content Available';
                            noContentText.textContent = 'There are currently no news or announcements to display.';
                        }
                    } else {
                        newsGrid.style.display = 'grid';
                        noContentElement.style.display = 'none';
                    }
                });
            });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function getTypeInfo(type) {
            const typeMap = {
                'announcement': {
                    label: 'Announcement',
                    icon: 'bullhorn',
                    color: '#3498db',
                    gradient: 'linear-gradient(135deg, #3498db 0%, #2980b9 100%)'
                },
                'event': {
                    label: 'Event',
                    icon: 'calendar-alt',
                    color: '#e74c3c',
                    gradient: 'linear-gradient(135deg, #e74c3c 0%, #c0392b 100%)'
                },
                'program': {
                    label: 'Program',
                    icon: 'cogs',
                    color: '#27ae60',
                    gradient: 'linear-gradient(135deg, #27ae60 0%, #229954 100%)'
                }
            };
            
            return typeMap[type] || typeMap['announcement'];
        }

        function initAnnouncementModal() {
            announcementModalElement = document.getElementById('announcementDetailModal');
            announcementModalBody = document.getElementById('announcementModalBody');

            if (!announcementModalElement) {
                return;
            }

            const closeBtn = announcementModalElement.querySelector('.news-modal-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', closeAnnouncementDetailModal);
            }

            announcementModalElement.addEventListener('click', function(event) {
                if (event.target === announcementModalElement) {
                    closeAnnouncementDetailModal();
                }
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape' && announcementModalElement.classList.contains('show')) {
                    closeAnnouncementDetailModal();
                }
            });
        }

        function openAnnouncementDetailModal(id) {
            if (!announcementModalElement || !announcementModalBody) {
                return;
            }

            const announcement = (publicAnnouncementsData || []).find(item => String(item.id) === String(id));

            if (!announcement) {
                announcementModalBody.innerHTML = `
                    <div class="news-modal-empty">
                        <i class="fas fa-exclamation-circle"></i>
                        <p>Announcement details are unavailable right now.</p>
                    </div>`;
            } else {
                const typeInfo = getTypeInfo(announcement.type || 'announcement');
                const hasImage = announcement.image && announcement.image.exists && announcement.image.url;
                const imageSection = hasImage ? `
                    <div class="news-modal-image">
                        <img src="${announcement.image.url}" alt="${escapeHtml(announcement.title)}" onerror="this.parentNode.style.display='none'">
                    </div>` : '';
                const contentHtml = formatAnnouncementContent(announcement.content);
                const positionLine = announcement.position ? `<span class="news-modal-position">${escapeHtml(announcement.position)}</span>` : '';

                announcementModalBody.innerHTML = `
                    <div class="news-modal-header">
                        <span class="news-modal-type ${typeInfo.icon}">
                            <i class="fas fa-${typeInfo.icon}"></i>
                            ${typeInfo.label}
                        </span>
                        <span class="news-modal-date">
                            <i class="fas fa-calendar-alt"></i>
                            ${announcement.date_posted}
                        </span>
                    </div>
                    <h3 id="announcementModalTitle">${escapeHtml(announcement.title)}</h3>
                    <p class="news-modal-author">
                        <i class="fas fa-user"></i>
                        ${escapeHtml(announcement.posted_by)}
                        ${positionLine}
                    </p>
                    ${imageSection}
                    <div class="news-modal-content">${contentHtml}</div>
                `;
            }

            announcementModalElement.classList.add('show');
            announcementModalElement.setAttribute('aria-hidden', 'false');
            document.body.classList.add('modal-open');
        }

        function closeAnnouncementDetailModal() {
            if (!announcementModalElement) {
                return;
            }

            announcementModalElement.classList.remove('show');
            announcementModalElement.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
        }

        function formatAnnouncementContent(content) {
            if (!content) {
                return '<p class="news-modal-content-text">No content available.</p>';
            }

            const safeContent = escapeHtml(content);
            return safeContent.replace(/(?:\r\n|\r|\n)/g, '<br>');
        }

        window.openAnnouncementDetailModal = openAnnouncementDetailModal;
    </script>

<?php 
$additional_js = ['assets/js/news.js'];
include 'includes/footer.php'; 
?>
