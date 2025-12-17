// News Page JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // News filtering functionality
    const filterBtns = document.querySelectorAll('.filter-btn');
    const newsCards = document.querySelectorAll('.news-card');
    const loadMoreBtn = document.querySelector('.btn-load-more');

    // Filter news articles
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const filter = this.getAttribute('data-filter');
            
            // Update active filter button
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Filter news cards
            newsCards.forEach(card => {
                const category = card.getAttribute('data-category');
                
                if (filter === 'all' || category === filter) {
                    card.style.display = 'block';
                    card.style.animation = 'fadeInUp 0.5s ease';
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Update load more button visibility
            updateLoadMoreButton();
        });
    });

    // Load more functionality
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function() {
            // Show loading state
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
            this.disabled = true;
            
            // Simulate loading more articles
            setTimeout(() => {
                loadMoreArticles();
                this.innerHTML = '<i class="fas fa-plus"></i> Load More Articles';
                this.disabled = false;
            }, 1500);
        });
    }

    // Newsletter subscription
    const newsletterForm = document.querySelector('.newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = this.querySelector('input[type="email"]').value;
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Subscribing...';
            submitBtn.disabled = true;
            
            // Simulate API call
            setTimeout(() => {
                // Reset form
                this.reset();
                
                // Show success message
                showNotification('Successfully subscribed to newsletter!', 'success');
                
                // Reset button
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 2000);
        });
    }

    // Contact form submission (for about page)
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('.btn-submit');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            submitBtn.disabled = true;
            
            // Simulate API call
            setTimeout(() => {
                // Reset form
                this.reset();
                
                // Show success message
                showNotification('Message sent successfully! We will get back to you soon.', 'success');
                
                // Reset button
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 2000);
        });
    }

    // Load more articles function
    function loadMoreArticles() {
        const newsGrid = document.querySelector('.news-grid');
        const moreArticles = [
            {
                category: 'announcements',
                date: 'September 20, 2024',
                title: 'New Waste Segregation Guidelines',
                content: 'Updated guidelines for proper waste segregation to improve our environmental sustainability efforts.',
                tags: ['Environment', 'Guidelines'],
                image: '../uploads/background.jpg'
            },
            {
                category: 'programs',
                date: 'September 18, 2024',
                title: 'Senior Citizen Wellness Program',
                content: 'Monthly wellness check-ups and activities for our senior citizen residents.',
                tags: ['Health', 'Seniors'],
                image: '../uploads/background.jpg'
            },
            {
                category: 'events',
                date: 'September 15, 2024',
                title: 'Community Clean-up Drive',
                content: 'Join us for our quarterly community clean-up drive to keep our barangay beautiful.',
                tags: ['Community', 'Environment'],
                image: '../uploads/background.jpg'
            }
        ];

        moreArticles.forEach(article => {
            const articleHTML = `
                <article class="news-card" data-category="${article.category}">
                    <div class="news-image">
                        <img src="${article.image}" alt="${article.title}">
                        <div class="news-overlay">
                            <span class="news-category">${capitalizeFirst(article.category)}</span>
                        </div>
                    </div>
                    <div class="news-content">
                        <span class="news-date">${article.date}</span>
                        <h3>${article.title}</h3>
                        <p>${article.content}</p>
                        <div class="news-footer">
                            <div class="news-tags">
                                ${article.tags.map(tag => `<span class="tag">${tag}</span>`).join('')}
                            </div>
                            <a href="#" class="read-more">Read More</a>
                        </div>
                    </div>
                </article>
            `;
            
            newsGrid.insertAdjacentHTML('beforeend', articleHTML);
        });

        // Apply current filter to new articles
        const activeFilter = document.querySelector('.filter-btn.active').getAttribute('data-filter');
        const newCards = newsGrid.querySelectorAll('.news-card:nth-last-child(-n+3)');
        
        newCards.forEach(card => {
            const category = card.getAttribute('data-category');
            if (activeFilter !== 'all' && category !== activeFilter) {
                card.style.display = 'none';
            }
        });

        // Update load more button
        updateLoadMoreButton();
    }

    // Update load more button visibility
    function updateLoadMoreButton() {
        const visibleCards = Array.from(newsCards).filter(card => 
            card.style.display !== 'none'
        );
        
        if (loadMoreBtn) {
            if (visibleCards.length >= 12) {
                loadMoreBtn.style.display = 'none';
            } else {
                loadMoreBtn.style.display = 'block';
            }
        }
    }

    // Utility function to capitalize first letter
    function capitalizeFirst(str) {
        return str.charAt(0).toUpperCase() + str.slice(1);
    }

    // Search functionality (if search input exists)
    const searchInput = document.querySelector('.news-search');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            
            newsCards.forEach(card => {
                const title = card.querySelector('h3').textContent.toLowerCase();
                const content = card.querySelector('p').textContent.toLowerCase();
                
                if (title.includes(searchTerm) || content.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }

    // Smooth scroll to article sections
    document.querySelectorAll('.read-more').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            // In a real implementation, this would navigate to the full article
            showNotification('Full article feature coming soon!', 'info');
        });
    });

    // Featured article read more
    const featuredReadMore = document.querySelector('.btn-read-more');
    if (featuredReadMore) {
        featuredReadMore.addEventListener('click', function(e) {
            e.preventDefault();
            showNotification('Full article feature coming soon!', 'info');
        });
    }

    // Social sharing functionality
    function shareArticle(title, url) {
        if (navigator.share) {
            navigator.share({
                title: title,
                url: url
            });
        } else {
            // Fallback for browsers that don't support Web Share API
            const shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`;
            window.open(shareUrl, '_blank', 'width=600,height=400');
        }
    }

    // Add share buttons to articles (if needed)
    newsCards.forEach(card => {
        const shareBtn = document.createElement('button');
        shareBtn.className = 'share-btn';
        shareBtn.innerHTML = '<i class="fas fa-share-alt"></i>';
        shareBtn.style.display = 'none'; // Hidden by default
        
        shareBtn.addEventListener('click', function() {
            const title = card.querySelector('h3').textContent;
            const url = window.location.href;
            shareArticle(title, url);
        });
        
        card.querySelector('.news-footer').appendChild(shareBtn);
    });

    // Initialize page
    updateLoadMoreButton();
    
    console.log('News page loaded successfully!');
});
