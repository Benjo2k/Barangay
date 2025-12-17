<?php
// Public Barangay Website - Homepage
require_once '../backend/config/barangay_config.php';

$page_title = BARANGAY_FULL_NAME . " - Official Website";

// Use centralized officials data and image handling
// This ensures consistency between homepage and about page
require_once 'includes/officials_data.php';

include 'includes/header.php';
?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <div class="hero-text">
                <h1>Barangay<br><?php echo htmlspecialchars(BARANGAY_NAME); ?></h1>
                <p>The most exciting district of <?php echo htmlspecialchars(MUNICIPALITY_NAME); ?>,<br><?php echo htmlspecialchars(PROVINCE_NAME); ?>, get your opportunity to move<br>forward together.</p>
                <a href="about.php" class="btn btn-primary" style="margin-top: 1rem;">
                    Learn More
                </a>
            </div>
            <div class="hero-image">
                <?php if (!empty($organizedOfficials['captain'])): ?>
                    <?php $captain = $organizedOfficials['captain'][0]; ?>
                    <img src="<?php echo htmlspecialchars(getOfficialImage($captain)); ?>" 
                         alt="<?php echo htmlspecialchars($captain['fullname']); ?>" 
                         class="captain-img"
                         onerror="this.src='../uploads/default-avatar.svg'">
                    <div class="captain-info">
                        <h3><?php echo htmlspecialchars(strtoupper($captain['fullname'])); ?></h3>
                        <p><?php echo htmlspecialchars($captain['position']); ?></p>
                    </div>
                <?php else: ?>
                    <!-- Fallback for when no captain data is available -->
                    <img src="../uploads/default-avatar.svg" alt="Barangay Captain" class="captain-img">
                    <div class="captain-info">
                        <h3>BARANGAY CAPTAIN</h3>
                        <p>Punong Barangay</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-indicators">
            <span class="indicator active"></span>
            <span class="indicator"></span>
            <span class="indicator"></span>
        </div>
    </section>

    <!-- E-Certificates Section -->
    <section class="e-certificates">
        <div class="container">
            <div class="section-header">
                <h2>Barangay E-Certificates</h2>
                <p>Apply for official barangay documents online</p>
            </div>
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <h3>Barangay Clearance</h3>
                    <p>Official clearance certificate for various purposes</p>
                    <a href="e-certificates.php?type=clearance" class="btn btn-primary">Apply Now</a>
                </div>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-file-contract"></i>
                    </div>
                    <h3>Business Permit</h3>
                    <p>Certificate for business registration and operations</p>
                    <a href="e-certificates.php?type=permit" class="btn btn-primary">Apply Now</a>
                </div>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-hands-helping"></i>
                    </div>
                    <h3>Barangay Indigency</h3>
                    <p>Certificate of indigency for financial assistance</p>
                    <a href="e-certificates.php?type=indigency" class="btn btn-primary">Apply Now</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Barangay Officials Section -->
    <section class="officials-section">
        <div class="container">
            <h2>Barangay Officials</h2>
            <p class="section-subtitle">Meet our dedicated leaders working for the community</p>
            
            <div class="officials-grid">
                <!-- Barangay Captain -->
                <?php if (!empty($organizedOfficials['captain'])): ?>
                    <?php foreach ($organizedOfficials['captain'] as $captain): ?>
                        <div class="official-card captain-card">
                            <div class="official-image">
                                <img src="<?php echo htmlspecialchars(getOfficialImage($captain)); ?>" 
                                     alt="<?php echo htmlspecialchars($captain['fullname']); ?>"
                                     onerror="this.src='../uploads/default-avatar.svg'">
                            </div>
                            <div class="official-info">
                                <h3><?php echo htmlspecialchars(strtoupper($captain['fullname'])); ?></h3>
                                <p class="position"><?php echo htmlspecialchars($captain['position']); ?></p>
                                <?php if (!empty($captain['position_description'])): ?>
                                    <p class="description"><?php echo htmlspecialchars($captain['position_description']); ?></p>
                                <?php else: ?>
                                    <p class="description">Leading our barangay with dedication, transparency, and a vision for progress.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Default Captain Template -->
                    <div class="official-card captain-card">
                        <div class="official-image">
                            <img src="../uploads/default-avatar.svg" alt="Barangay Captain">
                        </div>
                        <div class="official-info">
                            <h3>BARANGAY CAPTAIN</h3>
                            <p class="position">Punong Barangay</p>
                            <p class="description">Leading our barangay with dedication, transparency, and a vision for progress.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Barangay Kagawads -->
                <?php 
                $kagawadCount = count($organizedOfficials['kagawad']);
                $gridClass = 'kagawads-grid';
                
                // Apply specific layout classes based on number of kagawads
                if ($kagawadCount == 7) {
                    $gridClass = 'kagawads-4-3-layout'; // Use dedicated 4-3 layout class
                } elseif ($kagawadCount % 2 == 1 && $kagawadCount > 3) {
                    $gridClass .= ' centered-layout';
                }
                ?>
                <div class="<?php echo $gridClass; ?>" <?php if ($kagawadCount >= 4 || empty($organizedOfficials['kagawad'])): ?>style="display: flex !important; flex-direction: column; gap: 0.8rem; max-width: 1000px; margin: 0 auto;"<?php endif; ?>>
                    <?php if (!empty($organizedOfficials['kagawad'])): ?>
                        <?php if ($kagawadCount >= 4 && strpos($gridClass, '4-3-layout') !== false): ?>
                            <!-- Homepage: Show only 4 kagawads in single row -->
                            <div class="kagawads-row top-row" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.8rem;">
                                <?php for ($i = 0; $i < 4; $i++): ?>
                                    <?php if (isset($organizedOfficials['kagawad'][$i])): ?>
                                        <?php $kagawad = $organizedOfficials['kagawad'][$i]; ?>
                                        <div class="official-card">
                                            <div class="official-image">
                                                <img src="<?php echo htmlspecialchars(getOfficialImage($kagawad)); ?>" 
                                                     alt="<?php echo htmlspecialchars($kagawad['fullname']); ?>"
                                                     onerror="this.src='../uploads/default-avatar.svg'">
                                            </div>
                                            <div class="official-info">
                                                <h4><?php echo htmlspecialchars($kagawad['fullname']); ?></h4>
                                                <p class="position"><?php echo htmlspecialchars($kagawad['position']); ?></p>
                                                <?php if (!empty($kagawad['chairmanship'])): ?>
                                                    <p class="committee"><?php echo htmlspecialchars($kagawad['chairmanship']); ?></p>
                                                <?php else: ?>
                                                    <p class="committee">Committee Position</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        <?php else: ?>
                            <!-- Regular layout for other numbers -->
                            <?php foreach ($organizedOfficials['kagawad'] as $kagawad): ?>
                                <div class="official-card">
                                    <div class="official-image">
                                        <img src="<?php echo htmlspecialchars(getOfficialImage($kagawad)); ?>" 
                                             alt="<?php echo htmlspecialchars($kagawad['fullname']); ?>"
                                             onerror="this.src='../uploads/default-avatar.svg'">
                                    </div>
                                    <div class="official-info">
                                        <h4><?php echo htmlspecialchars($kagawad['fullname']); ?></h4>
                                        <p class="position"><?php echo htmlspecialchars($kagawad['position']); ?></p>
                                        <?php if (!empty($kagawad['chairmanship'])): ?>
                                            <p class="committee"><?php echo htmlspecialchars($kagawad['chairmanship']); ?></p>
                                        <?php else: ?>
                                            <p class="committee">Committee Position</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Homepage: Default 4 Kagawad Templates -->
                        <div class="kagawads-row top-row" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.8rem;">
                            <?php for ($i = 1; $i <= 4; $i++): ?>
                                <div class="official-card">
                                    <div class="official-image">
                                        <img src="../uploads/default-avatar.svg" alt="Barangay Kagawad">
                                    </div>
                                    <div class="official-info">
                                        <h4>Barangay Kagawad</h4>
                                        <p class="position">Barangay Kagawad</p>
                                        <p class="committee">Committee Position</p>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- View All Officials Link -->
                <div style="text-align: center; margin-top: 2rem;">
                    <a href="about.php" class="btn btn-primary">
                        View All Officials
                    </a>
                </div>
            </div>
        </div>
    </section>


    <!-- News & Updates Section (Combined with Announcements) -->
    <section class="news-section">
        <div class="container">
            <div class="section-header">
                <h2><i class="fas fa-newspaper"></i> Latest News & Announcements</h2>
                <a href="news.php" class="btn btn-primary">View All News & Announcements</a>
            </div>
            
            <!-- Loading State -->
            <div id="news-loading" class="loading-announcements">
                <div class="loading-spinner"></div>
                <p>Loading news and announcements...</p>
            </div>

            <!-- Combined News Grid -->
            <div id="combined-news-grid" class="news-grid" style="display: none;">
                <!-- Content will be loaded dynamically -->
            </div>

            <!-- No Content State -->
            <div id="no-news-content" class="no-announcements-home" style="display: none;">
                <i class="fas fa-newspaper"></i>
                <p>No news or announcements available at the moment.</p>
            </div>
        </div>
    </section>

    <script>
        // Load combined news and announcements for homepage
        document.addEventListener('DOMContentLoaded', function() {
            loadCombinedNewsAndAnnouncements();
        });

        async function loadCombinedNewsAndAnnouncements() {
            const loadingElement = document.getElementById('news-loading');
            const gridElement = document.getElementById('combined-news-grid');
            const noContentElement = document.getElementById('no-news-content');
            
            try {
                // Load announcements from API
                console.log('Fetching announcements from API...');
                const response = await fetch('../backend/api/announcements/public.php?limit=6');
                console.log('API Response status:', response.status);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                console.log('API Response data:', data);

                // Hide loading
                loadingElement.style.display = 'none';

                // Build content purely from real announcements (no static/sample items)
                const combinedContent = [];
                
                if (data.success && Array.isArray(data.data) && data.data.length > 0) {
                    data.data.forEach(announcement => {
                        combinedContent.push({
                            type: 'announcement',
                            title: announcement.title,
                            content: announcement.excerpt,
                            date: announcement.date_posted,
                            author: announcement.posted_by,
                            image: announcement.image, // Include image data from API
                            link: 'news.php'
                        });
                    });
                }

                // Sort by date (newest first) and limit to 3 items
                combinedContent.sort((a, b) => new Date(b.date) - new Date(a.date));
                const limitedContent = combinedContent.slice(0, 3);

                if (limitedContent.length > 0) {
                    gridElement.innerHTML = limitedContent.map(item => {
                        // Create image section with proper gradient backgrounds
                        let imageSection = '';
                        if (item.image && item.image.exists) {
                            imageSection = `
                                <div class="news-image">
                                    <img src="${item.image.url}" alt="${escapeHtml(item.title)}" 
                                         style="width: 100%; height: 200px; object-fit: cover;"
                                         onerror="this.parentNode.innerHTML='<div style=\\'height: 200px; background: ${getTypeGradient(item.type)}; display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;\\'><i class=\\'fas fa-${getTypeIcon(item.type)}\\'></i></div>'">
                                </div>`;
                        } else {
                            imageSection = `
                                <div class="news-image" style="height: 200px; background: ${getTypeGradient(item.type)}; display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">
                                    <i class="fas fa-${getTypeIcon(item.type)}"></i>
                                </div>`;
                        }
                        
                        return `
                            <div class="news-card ${item.type}">
                                ${imageSection}
                                <div class="news-content">
                                    <div class="news-meta">
                                        <span class="news-date">${item.date}</span>
                                        <span class="type-badge">${item.type === 'announcement' ? 'Announcement' : 'News'}</span>
                                    </div>
                                    <h3>${escapeHtml(item.title)}</h3>
                                    <p>${escapeHtml(item.content)}</p>
                                    <div class="news-footer">
                                        <div class="news-author">
                                            ${escapeHtml(item.author)}
                                        </div>
                                        <a href="${item.link}" class="read-more">Read More</a>
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('');
                    gridElement.style.display = 'grid';
                } else {
                    noContentElement.style.display = 'block';
                }
            } catch (error) {
                console.error('Error loading news and announcements:', error);
                loadingElement.style.display = 'none';
                
                // On error, just show the "no content" message so only real data is ever displayed
                gridElement.style.display = 'none';
                noContentElement.style.display = 'block';
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function getTypeGradient(type) {
            const gradients = {
                'announcement': 'linear-gradient(135deg, #e91e63 0%, #c2185b 100%)',
                'event': 'linear-gradient(135deg, #e91e63 0%, #c2185b 100%)', 
                'program': 'linear-gradient(135deg, #e91e63 0%, #c2185b 100%)',
                'news': 'linear-gradient(135deg, #e91e63 0%, #c2185b 100%)'
            };
            return gradients[type] || gradients['announcement'];
        }

        function getTypeIcon(type) {
            const icons = {
                'announcement': 'bullhorn',
                'event': 'calendar-alt',
                'program': 'cogs',
                'news': 'newspaper'
            };
            return icons[type] || icons['announcement'];
        }

        // Hero Slideshow - Smooth transitions
        document.addEventListener('DOMContentLoaded', function() {
            const heroText = document.querySelector('.hero-text');
            const heroContent = document.querySelector('.hero-content');
            const indicators = document.querySelectorAll('.hero-indicators .indicator');
            const heroSection = document.querySelector('.hero');
            
            if (!heroText || !heroContent) {
                return;
            }
            
            let currentSlide = 0;
            let slideInterval;
            let isAnimating = false;
            
            const slides = [
                {
                    title: 'Barangay<br>MAESTRANG KIKAY',
                    subtitle: 'The most exciting district of Talavera,<br>Nueva Ecija, get your opportunity to move<br>forward together.',
                    buttonText: 'Learn More',
                    buttonLink: 'about.php'
                },
                {
                    title: 'E-Certificates<br>ONLINE SERVICES',
                    subtitle: 'Apply for barangay clearance, business permits,<br>and certificates online. Fast, convenient,<br>and secure processing.',
                    buttonText: 'Apply Now',
                    buttonLink: 'e-certificates.php'
                },
                {
                    title: 'Community<br>UPDATES',
                    subtitle: 'Latest programs, projects, and activities<br>happening in Barangay Maestrang Kikay.',
                    buttonText: 'View News & Updates',
                    buttonLink: 'news.php'
                }
            ];
            
            const setSlideContent = (slide) => {
                heroText.querySelector('h1').innerHTML = slide.title;
                heroText.querySelector('p').innerHTML = slide.subtitle;
                const button = heroText.querySelector('a');
                button.textContent = slide.buttonText;
                button.href = slide.buttonLink;
            };
            
            const updateIndicators = (activeIndex) => {
                indicators.forEach((indicator, index) => {
                    indicator.classList.toggle('active', index === activeIndex);
                });
            };
            
            function updateSlide(slideIndex, immediate = false) {
                const slide = slides[slideIndex];
                updateIndicators(slideIndex);
                
                if (immediate) {
                    setSlideContent(slide);
                    heroContent.classList.remove('is-transitioning');
                    isAnimating = false;
                    return;
                }
                
                if (isAnimating) {
                    return;
                }
                
                isAnimating = true;
                
                const handleFadeOut = (event) => {
                    if (event.target !== heroText || event.propertyName !== 'opacity') {
                        return;
                    }
                    
                    heroText.removeEventListener('transitionend', handleFadeOut);
                    setSlideContent(slide);
                    
                    const handleFadeIn = (fadeInEvent) => {
                        if (fadeInEvent.target !== heroText || fadeInEvent.propertyName !== 'opacity') {
                            return;
                        }
                        heroText.removeEventListener('transitionend', handleFadeIn);
                        isAnimating = false;
                    };
                    
                    heroText.addEventListener('transitionend', handleFadeIn, { once: true });
                    
                    requestAnimationFrame(() => {
                        heroContent.classList.remove('is-transitioning');
                    });
                };
                
                heroText.addEventListener('transitionend', handleFadeOut, { once: true });
                heroContent.classList.add('is-transitioning');
            }
            
            function nextSlide() {
                currentSlide = (currentSlide + 1) % slides.length;
                updateSlide(currentSlide);
            }
            
            function goToSlide(slideIndex) {
                currentSlide = slideIndex;
                updateSlide(currentSlide);
                resetInterval();
            }
            
            function startSlideshow() {
                slideInterval = setInterval(nextSlide, 5000);
            }
            
            function resetInterval() {
                clearInterval(slideInterval);
                startSlideshow();
            }
            
            updateSlide(0, true);
            startSlideshow();
            
            indicators.forEach((indicator, index) => {
                indicator.addEventListener('click', () => goToSlide(index));
            });
            
            if (heroSection) {
                heroSection.addEventListener('mouseenter', () => clearInterval(slideInterval));
                heroSection.addEventListener('mouseleave', startSlideshow);
            }
        });
    </script>

<?php include 'includes/footer.php'; ?>
