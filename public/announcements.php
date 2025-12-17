<?php
// Public Barangay Website - News and Announcements Page
$page_title = "News and Announcements - Barangay Maestrang Kikay";
include 'includes/header.php';
?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <div class="page-header-content">
                <h1><i class="fas fa-newspaper"></i> News and Announcements</h1>
                <p>Stay updated with the latest news and announcements from Barangay Maestrang Kikay</p>
            </div>
        </div>
    </section>

    <!-- News and Announcements Content -->
    <section class="announcements-section">
        <div class="container">
            <div class="announcements-container">
                <!-- Loading State -->
                <div id="loading" class="loading-state">
                    <div class="loading-spinner"></div>
                    <p>Loading news and announcements...</p>
                </div>

                <!-- News and Announcements List -->
                <div id="announcements-list" class="announcements-list" style="display: none;">
                    <!-- Content will be loaded here -->
                </div>

                <!-- No Content State -->
                <div id="no-announcements" class="no-announcements" style="display: none;">
                    <div class="no-announcements-content">
                        <i class="fas fa-newspaper"></i>
                        <h3>No News or Announcements Available</h3>
                        <p>There are currently no news or announcements to display. Please check back later.</p>
                    </div>
                </div>

                <!-- Error State -->
                <div id="error-state" class="error-state" style="display: none;">
                    <div class="error-content">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h3>Unable to Load Content</h3>
                        <p>There was an error loading the news and announcements. Please try again later.</p>
                        <button onclick="loadAnnouncements()" class="btn-retry">Try Again</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <style>
        .page-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 80px 0 60px;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.1);
        }

        .page-header-content {
            position: relative;
            z-index: 2;
            text-align: center;
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .page-header h1 i {
            margin-right: 15px;
            color: #e74c3c;
        }

        .page-header p {
            font-size: 1.1rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        .announcements-section {
            padding: 60px 0;
            background: #f8f9fa;
            min-height: 500px;
        }

        .announcements-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .loading-state {
            text-align: center;
            padding: 60px 20px;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #e3e3e3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .announcements-list {
            display: grid;
            gap: 25px;
        }

        .announcement-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 5px solid #3498db;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .announcement-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .announcement-header {
            display: flex;
            justify-content: between;
            align-items: flex-start;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .announcement-title {
            flex: 1;
            min-width: 250px;
        }

        .announcement-title h3 {
            font-size: 1.4rem;
            color: #2c3e50;
            margin: 0 0 8px 0;
            font-weight: 600;
            line-height: 1.3;
        }

        .announcement-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            text-align: right;
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .announcement-date {
            font-weight: 500;
            color: #3498db;
            margin-bottom: 4px;
        }

        .announcement-author {
            font-style: italic;
        }

        .announcement-content {
            color: #34495e;
            line-height: 1.6;
            font-size: 1rem;
        }

        .announcement-content p {
            margin-bottom: 15px;
        }

        .announcement-content p:last-child {
            margin-bottom: 0;
        }

        .no-announcements, .error-state {
            text-align: center;
            padding: 80px 20px;
        }

        .no-announcements-content, .error-content {
            max-width: 400px;
            margin: 0 auto;
        }

        .no-announcements i, .error-content i {
            font-size: 4rem;
            color: #bdc3c7;
            margin-bottom: 20px;
        }

        .error-content i {
            color: #e74c3c;
        }

        .no-announcements h3, .error-content h3 {
            font-size: 1.5rem;
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .no-announcements p, .error-content p {
            color: #7f8c8d;
            margin-bottom: 20px;
        }

        .btn-retry {
            background: #3498db;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .btn-retry:hover {
            background: #2980b9;
        }

        @media (max-width: 768px) {
            .page-header {
                padding: 60px 0 40px;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .announcements-section {
                padding: 40px 0;
            }

            .announcement-card {
                padding: 20px;
            }

            .announcement-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .announcement-meta {
                align-items: flex-start;
                text-align: left;
            }

            .announcement-title h3 {
                font-size: 1.2rem;
            }
        }
    </style>

    <script>
        // Load announcements when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadAnnouncements();
        });

        async function loadAnnouncements() {
            const loading = document.getElementById('loading');
            const announcementsList = document.getElementById('announcements-list');
            const noAnnouncements = document.getElementById('no-announcements');
            const errorState = document.getElementById('error-state');

            // Show loading state
            loading.style.display = 'block';
            announcementsList.style.display = 'none';
            noAnnouncements.style.display = 'none';
            errorState.style.display = 'none';

            try {
                const response = await fetch('../backend/api/announcements/public.php?limit=20');
                const data = await response.json();

                loading.style.display = 'none';

                if (data.success && data.data.length > 0) {
                    displayAnnouncements(data.data);
                    announcementsList.style.display = 'block';
                } else {
                    noAnnouncements.style.display = 'block';
                }
            } catch (error) {
                console.error('Error loading announcements:', error);
                loading.style.display = 'none';
                errorState.style.display = 'block';
            }
        }

        function displayAnnouncements(announcements) {
            const container = document.getElementById('announcements-list');
            
            container.innerHTML = announcements.map(announcement => `
                <div class="announcement-card">
                    <div class="announcement-header">
                        <div class="announcement-title">
                            <h3>${escapeHtml(announcement.title)}</h3>
                        </div>
                        <div class="announcement-meta">
                            <div class="announcement-date">
                                <i class="fas fa-calendar-alt"></i> ${announcement.date_posted}
                            </div>
                            <div class="announcement-author">
                                <i class="fas fa-user"></i> ${escapeHtml(announcement.posted_by)}
                                ${announcement.position ? `<br><small>${escapeHtml(announcement.position)}</small>` : ''}
                            </div>
                        </div>
                    </div>
                    <div class="announcement-content">
                        ${formatContent(announcement.content)}
                    </div>
                </div>
            `).join('');
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatContent(content) {
            // Convert line breaks to paragraphs
            const paragraphs = content.split('\n').filter(p => p.trim().length > 0);
            return paragraphs.map(p => `<p>${escapeHtml(p.trim())}</p>`).join('');
        }
    </script>

<?php include 'includes/footer.php'; ?>
