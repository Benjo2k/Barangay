<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'announcement';

// Set header variables
$page_icon = 'fa-newspaper';
$page_title = 'News & Announcements';

// Include admin header
include 'components/admin_header.php';
?>
            <!-- Single Unified Card -->
            <div class="admin-card">
                <div class="card-body">
                    <!-- Action Bar -->
                    <div class="action-bar">
                        <div class="action-buttons">
                            <button class="btn btn-pink" onclick="openAnnouncementModal()">
                                <i class="fas fa-plus"></i> New Announcement
                            </button>
                        </div>
                    </div>

                    <!-- Search and Filter Section -->
                    <div class="search-filter-section">
                        <div class="search-filter-row">
                            <div class="filter-controls-left">
                                <select id="filterType" class="filter-select">
                                    <option value="">All Types</option>
                                    <option value="announcement">Announcement</option>
                                    <option value="event">Event</option>
                                    <option value="program">Program</option>
                                </select>
                                <button class="btn btn-secondary" onclick="clearFilters()">
                                    <i class="fas fa-times"></i> Clear Filters
                                </button>
                            </div>
                            <div class="search-controls-right">
                                <input type="text" id="searchAnnouncements" placeholder="Search announcements..." class="search-input">
                            </div>
                        </div>
                    </div>

                    <!-- Content Section -->
                    <div class="content-section">
                        <div class="table-responsive">
                            <table class="data-table" id="announcementsTable">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Posted By</th>
                                        <th>Date Posted</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="announcementsTableBody">
                                    <tr>
                                        <td colspan="5" class="text-center">
                                            <div class="loading-spinner">
                                                <i class="fas fa-spinner fa-spin"></i> Loading announcements...
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="pagination-wrapper">
                            <div class="pagination-info" id="paginationInfo">Showing 0-0 of 0 entries</div>
                            <div class="pagination" id="pagination"></div>
                        </div>
                    </div>
                </div>
            </div>

        </div> <!-- End content-wrapper -->
    </div> <!-- End main-content -->

    <!-- Announcement CRUD Modal -->
    <div id="announcementModal" class="modal compact-modal">
        <div class="modal-content large-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Create New Announcement</h5>
                <button type="button" class="modal-close close" onclick="closeAnnouncementModal()" aria-label="Close announcement form">
                    &times;
                </button>
            </div>
            <div class="modal-body">
                <div id="announcementAlertContainer"></div>
                
                <form id="announcementForm">
                    <input type="hidden" id="announcementId" name="id">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="announcementTitle">Title *</label>
                            <input type="text" id="announcementTitle" name="title" required class="form-control" placeholder="Enter announcement title">
                        </div>
                        
                        <div class="form-group">
                            <label for="announcementType">Type *</label>
                            <select id="announcementType" name="type" required class="form-control">
                                <option value="announcement">Announcement</option>
                                <option value="event">Event</option>
                                <option value="program">Program</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="announcementContent">Content *</label>
                        <textarea id="announcementContent" name="content" required class="form-control" rows="5" placeholder="Enter announcement content"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="announcementImage">Image (Optional)</label>
                            <input type="file" id="announcementImage" name="image" class="form-control" accept="image/*" onchange="previewAnnouncementImage(this)">
                            <small class="form-text text-muted">Supported formats: JPG, PNG, GIF, WebP. Max size: 5MB</small>
                            
                            <div id="imagePreviewContainer" class="image-preview-container" style="display: none;">
                                <div class="image-preview-header">
                                    <span>Image Preview:</span>
                                    <button type="button" class="btn-remove-image" onclick="removeAnnouncementImage()" title="Remove Image">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <img id="imagePreview" src="" alt="Preview" class="image-preview">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="announcementOfficial">Posted By *</label>
                            <select id="announcementOfficial" name="official_id" required class="form-control">
                                <option value="">Select Official</option>
                                <!-- Options will be loaded dynamically -->
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-pink" id="saveAnnouncementBtn">
                            <i class="fas fa-save"></i> Save Announcement
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="closeAnnouncementModal()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Announcement Modal -->
    <div id="viewAnnouncementModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Announcement Details</h5>
                <button type="button" class="modal-close close" onclick="closeViewModal()" aria-label="Close details modal">
                    &times;
                </button>
            </div>
            <div class="modal-body" id="viewAnnouncementContent">
                <!-- Content will be populated dynamically -->
            </div>
        </div>
    </div>

    <!-- Removed custom delete confirmation modal - using simple confirm() alerts instead -->

    <style>
        /* Custom styles for announcement-specific elements */
        .announcement-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 4px;
        }

        .announcement-preview {
            font-size: 12px;
            color: #6c757d;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .type-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .type-badge.announcement { background: #e3f2fd; color: #1976d2; }
        .type-badge.event { background: #f3e5f5; color: #7b1fa2; }
        .type-badge.program { background: #e8f5e8; color: #388e3c; }

        /* Image Upload Styles */
        .image-preview-container {
            margin-top: 15px;
            border: 2px dashed #e9ecef;
            border-radius: 8px;
            padding: 15px;
            background: #f8f9fa;
        }

        .image-preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            font-weight: 500;
            color: #495057;
        }

        .btn-remove-image {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 12px;
            transition: background-color 0.2s ease;
        }

        .btn-remove-image:hover {
            background: #c82333;
        }

        .image-preview {
            max-width: 100%;
            max-height: 200px;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: block;
            margin: 0 auto;
        }

        .form-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 5px;
        }

        .date-label {
            display: inline-block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #9ca3af;
            margin-right: 4px;
        }

        /* Modal refinements specific to this page */
        body.modal-open {
            overflow: hidden;
        }

        #announcementModal,
        #viewAnnouncementModal {
            background: rgba(15, 23, 42, 0.65);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
        }

        #announcementModal .modal-content,
        #viewAnnouncementModal .modal-content {
            width: min(900px, 95vw);
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(15, 23, 42, 0.35);
        }

        #announcementModal .modal-body,
        #viewAnnouncementModal .modal-body {
            flex: 1;
            overflow-y: auto;
            background: #ffffff;
        }

        #announcementModal .modal-header,
        #viewAnnouncementModal .modal-header {
            background: linear-gradient(135deg, #fe4d8c, #ff6fb4);
            color: #fff;
            padding: 18px 24px;
            border-bottom: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        #announcementModal .modal-title,
        #viewAnnouncementModal .modal-title {
            font-size: 1.15rem;
            font-weight: 600;
        }

        #announcementModal .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 20px;
        }

        #announcementModal .form-group textarea {
            min-height: 140px;
        }

        @media (max-width: 768px) {
            #announcementModal,
            #viewAnnouncementModal {
                padding: 15px;
            }

            #announcementModal .modal-content,
            #viewAnnouncementModal .modal-content {
                width: 100%;
                max-height: 95vh;
            }

            #announcementModal .form-row {
                flex-direction: column;
            }

            #announcementModal .form-actions {
                flex-direction: column-reverse;
            }

            #announcementModal .form-actions .btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* Simplified view announcement styling */
        #viewAnnouncementModal .modal-content {
            background: #ffffff;
            width: min(620px, 90vw);
            max-height: none;
        }

        #viewAnnouncementModal .modal-body {
            background: #fff;
            padding: 16px 20px;
            overflow: visible;
        }

        #viewAnnouncementModal .modal-header {
            background: linear-gradient(135deg, #fe4d8c, #ff6fb4);
            color: #fff;
            border-bottom: none;
        }

        #viewAnnouncementModal .modal-title {
            color: #fff;
            font-size: 1.05rem;
        }

        .view-announcement-wrapper {
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .view-announcement-card {
            width: 100%;
            max-width: 600px;
            background: #ffffff;
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.2);
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .view-announcement-header {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .view-type-pill {
            border-radius: 999px;
            font-size: 0.7rem;
            letter-spacing: 0.08em;
            padding: 4px 14px;
        }

        .view-announcement-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #111827;
            margin: 0;
        }

        .view-date-text {
            color: #6b7280;
            font-size: 0.85rem;
            margin: 0;
        }

        .view-meta-grid {
            display: none;
        }

        .view-meta-line {
            font-size: 0.9rem;
            color: #374151;
            margin: 0;
        }


        .meta-label {
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.1em;
            color: #9ca3af;
        }

        .meta-position {
            display: block;
            font-size: 0.75rem;
            color: #6b7280;
        }

        .view-announcement-image {
            border-radius: 10px;
            overflow: hidden;
            background: #ffe4ed;
        }

        .view-announcement-image img {
            width: 100%;
            max-height: 200px;
            object-fit: cover;
            display: block;
        }

        .view-content {
            color: #374151;
            line-height: 1.6;
            font-size: 0.9rem;
            white-space: pre-line;
        }

        @media (max-width: 576px) {
            #viewAnnouncementModal .modal-body {
                padding: 14px;
            }

            .view-announcement-card {
                padding: 14px;
            }
        }
    </style>

    <script>
        console.log('ðŸ”¥ SCRIPT STARTED - announcement.php main script is executing');
        const ANNOUNCEMENT_IMAGE_BASE_PATH = '../uploads/announcements/';
        
        // Load officials and initialize form
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded - initializing announcement page');
            console.log('Current page URL:', window.location.href);
            console.log('Document ready state:', document.readyState);
            
            // Add error boundary
            window.addEventListener('error', function(e) {
                console.error('Global JavaScript error:', e.error);
                console.error('Error details:', e.message, 'at', e.filename + ':' + e.lineno);
            });
            
            // Test if required elements exist
            const tableBody = document.getElementById('announcementsTableBody');
            const officialsSelect = document.getElementById('announcementOfficial');
            
            if (!tableBody) {
                console.error('CRITICAL: announcementsTableBody element not found!');
                return;
            }
            
            if (!officialsSelect) {
                console.error('WARNING: announcementOfficial element not found!');
            }
            
            console.log('Required elements found, proceeding with initialization');
            
            // Test if functions exist
            console.log('loadOfficials function exists:', typeof loadOfficials);
            console.log('loadAnnouncements function exists:', typeof loadAnnouncements);
            
            try {
                console.log('About to call loadOfficials()...');
                loadOfficials().then(() => {
                    console.log('loadOfficials() completed successfully');
                    
                    console.log('About to call loadAnnouncements()...');
                    return loadAnnouncements();
                }).then(() => {
                    console.log('loadAnnouncements() completed successfully');
                }).catch(initError => {
                    console.error('Initialization error:', initError);
                    console.error('Error stack:', initError.stack);
                });
            } catch (initError) {
                console.error('Initialization error:', initError);
                console.error('Error stack:', initError.stack);
            }
        });

        // Load officials for dropdown
        async function loadOfficials() {
            try {
                const response = await fetch('../backend/api/officials/simple_list.php');
                
                // Check if response is ok
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                // Get response text first to debug JSON issues
                const responseText = await response.text();
                console.log('Officials API Response:', responseText);
                
                // Try to parse JSON
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (jsonError) {
                    console.error('JSON Parse Error:', jsonError);
                    console.error('Response was:', responseText);
                    throw new Error('Invalid JSON response from officials API');
                }
                
                const officialsSelect = document.getElementById('announcementOfficial');
                officialsSelect.innerHTML = '<option value="">Select Official</option>';
                
                if (data.success && data.data && data.data.officials) {
                    data.data.officials.forEach(official => {
                        // Use the correct field names from the barangay_officials table
                        const fullName = official.fullname || `${official.first_name || ''} ${official.last_name || ''}`.trim();
                        const displayName = fullName || 'Unknown Official';
                        const position = official.position || 'Official';
                        officialsSelect.innerHTML += `<option value="${official.id}">${displayName} - ${position}</option>`;
                    });
                } else {
                    // Fallback option
                    officialsSelect.innerHTML += '<option value="1">Admin - Barangay Official</option>';
                }
                
            } catch (error) {
                console.error('Error loading officials:', error);
                console.error('Failed to load officials list');
                // Fallback option
                const officialsSelect = document.getElementById('announcementOfficial');
                officialsSelect.innerHTML = '<option value="">Select Official</option><option value="1">Admin - Barangay Official</option>';
            }
        }

        // Load announcements from database
        async function loadAnnouncements() {
            console.log('Starting to load announcements...');
            
            try {
                // Add timeout to prevent infinite loading
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 10000); // 10 second timeout
                
                // Try different path formats to find the working one
                const possibleUrls = [
                    '../backend/api/announcements/list.php', // This one works!
                    '../backend/api/announcements/list.php',
                    './backend/api/announcements/list.php',
                    'backend/api/announcements/list.php'
                ];
                
                let response = null;
                let workingUrl = null;
                
                // Try each URL until one works
                for (let i = 0; i < possibleUrls.length; i++) {
                    const url = possibleUrls[i];
                    console.log(`Trying API URL ${i + 1}/${possibleUrls.length}:`, url);
                    
                    try {
                        const testResponse = await fetch(url, {
                            signal: controller.signal
                        });
                        
                        if (testResponse.ok) {
                            response = testResponse;
                            workingUrl = url;
                            console.log('âœ… Found working URL:', url);
                            break;
                        } else {
                            console.log(`âŒ URL failed with status ${testResponse.status}:`, url);
                        }
                    } catch (urlError) {
                        console.log(`âŒ URL error:`, url, urlError.message);
                    }
                }
                
                clearTimeout(timeoutId);
                
                if (!response) {
                    throw new Error('All API URLs failed. Tried: ' + possibleUrls.join(', '));
                }
                
                console.log('Response received from:', workingUrl, response);
                
                // Get response text first to debug JSON issues
                const responseText = await response.text();
                console.log('Raw response text:', responseText);
                
                // Try to parse JSON
                let data;
                try {
                    data = JSON.parse(responseText);
                    console.log('Parsed JSON data:', data);
                } catch (jsonError) {
                    console.error('JSON Parse Error:', jsonError);
                    console.error('Response was:', responseText);
                    throw new Error('Invalid JSON response from announcements API');
                }
                
                const tableBody = document.getElementById('announcementsTableBody');
                console.log('Table body element:', tableBody);
                
                if (data.success && data.data && Array.isArray(data.data) && data.data.length > 0) {
                    console.log('Found', data.data.length, 'announcements');
                    tableBody.innerHTML = '';
                    
                    data.data.forEach((announcement, index) => {
                        console.log('Processing announcement', index, ':', announcement);
                        try {
                            const row = createAnnouncementRow(announcement);
                            tableBody.appendChild(row);
                        } catch (rowError) {
                            console.error('Error creating row for announcement', index, ':', rowError);
                        }
                    });
                    
                    updateAnnouncementPaginationInfo(data.data.length, data.pagination);
                } else if (data.success && (!data.data || data.data.length === 0)) {
                    console.log('API returned success but no data');
                    tableBody.innerHTML = '<tr><td colspan="5" class="text-center">No announcements found</td></tr>';
                    updateAnnouncementPaginationInfo(0, data.pagination);
                } else {
                    console.log('API returned error or unexpected structure:', data);
                    tableBody.innerHTML = '<tr><td colspan="5" class="text-center text-warning">API returned unexpected data structure</td></tr>';
                    updateAnnouncementPaginationInfo(0, data.pagination);
                }
                
                console.log('Announcements loading completed successfully');
                
            } catch (error) {
                console.error('Error loading announcements:', error);
                console.error('Error details:', error.message, error.stack);
                
                const tableBody = document.getElementById('announcementsTableBody');
                if (tableBody) {
                    if (error.name === 'AbortError') {
                        tableBody.innerHTML = '<tr><td colspan="5" class="text-center text-warning">Request timed out after 10 seconds. Please check your connection or try again.</td></tr>';
                    } else {
                        tableBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Error loading announcements: ' + error.message + '</td></tr>';
                    }
                }

                updateAnnouncementPaginationInfo(0, null);
            }
        }

        // Update pagination text helper
        function updateAnnouncementPaginationInfo(rowCount, pagination = null) {
            const infoEl = document.getElementById('paginationInfo');
            if (!infoEl) {
                return;
            }

            if (!rowCount || rowCount <= 0) {
                infoEl.textContent = 'Showing 0-0 of 0 entries';
                return;
            }

            const offset = pagination && typeof pagination.offset === 'number' ? pagination.offset : 0;
            const total = pagination && typeof pagination.total === 'number'
                ? pagination.total
                : rowCount;

            const start = offset + 1;
            const end = Math.min(offset + rowCount, total);

            infoEl.textContent = `Showing ${start}-${end} of ${total} entries`;
        }

        // Create announcement row
        function createAnnouncementRow(announcement) {
            try {
                console.log('Creating row for announcement:', announcement);
                const row = document.createElement('tr');
                
                // Safely format posted date
                let formattedDate = 'No date';
                try {
                    if (announcement.datePosted) {
                        const date = new Date(announcement.datePosted);
                        formattedDate = date.toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                    }
                } catch (dateError) {
                    console.error('Date formatting error:', dateError);
                    formattedDate = 'Invalid date';
                }

                
                // Format official name safely
                const officialName = announcement.officialFullName || 'Unknown Official';
                const officialPosition = announcement.officialPosition || 'Barangay Official';
                
                // Create preview text safely
                const preview = announcement.Content ? 
                    announcement.Content.substring(0, 50) + (announcement.Content.length > 50 ? '...' : '') 
                    : 'No content';
                
                // Ensure we have an ID
                const announcementId = announcement.Announcement_ID || announcement.id || 0;
                
                row.innerHTML = `
                    <td>
                        <div class="announcement-title">${announcement.Title || 'Untitled'}</div>
                        <div class="announcement-preview">${preview}</div>
                    </td>
                    <td>
                        <span class="type-badge ${(announcement.Type || 'announcement').toLowerCase()}">${announcement.Type || 'Announcement'}</span>
                    </td>
                    <td>${officialName}<br><small>${officialPosition}</small></td>
                    <td><span class="date-label">Date Posted:</span>${formattedDate}</td>
                    <td>
                        <div class="table-actions">
                            <button class="btn btn-info btn-sm" onclick="viewAnnouncement(${announcementId})" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-warning btn-sm" onclick="editAnnouncement(${announcementId})" title="Edit Announcement">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="deleteAnnouncement(${announcementId})" title="Delete Announcement">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </td>
                `;
                
                console.log('Row created successfully');
                return row;
                
            } catch (error) {
                console.error('Error creating announcement row:', error);
                const errorRow = document.createElement('tr');
                errorRow.innerHTML = '<td colspan="5" class="text-center text-danger">Error creating row: ' + error.message + '</td>';
                return errorRow;
            }
        }

        // Modal Functions - Consistent with modal.css
        function openAnnouncementModal(mode = 'create', announcementData = null) {
            const modal = document.getElementById('announcementModal');
            const modalTitle = document.getElementById('modalTitle');
            const form = document.getElementById('announcementForm');
            const alertContainer = document.getElementById('announcementAlertContainer');
            
            // Clear previous alerts and form
            alertContainer.innerHTML = '';
            form.reset();
            removeAnnouncementImage();
            
            if (mode === 'create') {
                modalTitle.textContent = 'Create New Announcement';
                document.getElementById('announcementId').value = '';
                document.getElementById('saveAnnouncementBtn').innerHTML = '<i class="fas fa-save"></i> Save Announcement';
            } else if (mode === 'edit' && announcementData) {
                modalTitle.textContent = 'Edit Announcement';
                document.getElementById('announcementId').value = announcementData.id;
                document.getElementById('announcementTitle').value = announcementData.title;
                document.getElementById('announcementContent').value = announcementData.content;
                document.getElementById('announcementType').value = announcementData.type;
                document.getElementById('announcementOfficial').value = announcementData.official_id;
                document.getElementById('saveAnnouncementBtn').innerHTML = '<i class="fas fa-save"></i> Update Announcement';
            }
            
            modal.classList.add('show');
            modal.style.display = 'flex';
            updateBodyModalState();
            document.getElementById('announcementTitle').focus();
        }

        function closeAnnouncementModal() {
            const modal = document.getElementById('announcementModal');
            modal.classList.remove('show');
            modal.style.display = 'none';
            document.getElementById('announcementForm').reset();
            document.getElementById('announcementAlertContainer').innerHTML = '';
            removeAnnouncementImage();
            updateBodyModalState();
        }

        function closeViewModal() {
            const modal = document.getElementById('viewAnnouncementModal');
            modal.classList.remove('show');
            modal.style.display = 'none';
            updateBodyModalState();
        }

        function updateBodyModalState() {
            const anyOpenModal = document.querySelector('.modal.show');
            if (anyOpenModal) {
                document.body.classList.add('modal-open');
            } else {
                document.body.classList.remove('modal-open');
            }
        }

        // Removed custom delete modal functions - using simple confirm() alerts instead

        // Close modals when clicking outside
        window.onclick = function(event) {
            const announcementModal = document.getElementById('announcementModal');
            const viewModal = document.getElementById('viewAnnouncementModal');
            
            if (event.target === announcementModal) {
                closeAnnouncementModal();
            } else if (event.target === viewModal) {
                closeViewModal();
            }
        };

        // Preview announcement image
        function previewAnnouncementImage(input) {
            const previewContainer = document.getElementById('imagePreviewContainer');
            const previewImg = document.getElementById('imagePreview');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Validate file size (5MB limit)
                if (file.size > 5 * 1024 * 1024) {
                    console.error('Image file size must be less than 5MB.');
                    input.value = '';
                    return;
                }
                
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    console.error('Please select a valid image file (JPG, PNG, GIF, WebP).');
                    input.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewContainer.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                previewContainer.style.display = 'none';
            }
        }

        // Remove announcement image
        function removeAnnouncementImage() {
            document.getElementById('announcementImage').value = '';
            document.getElementById('imagePreviewContainer').style.display = 'none';
            document.getElementById('imagePreview').src = '';
        }

        // Handle announcement form submission
        document.getElementById('announcementForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = document.getElementById('saveAnnouncementBtn');
            const alertContainer = document.getElementById('announcementAlertContainer');
            
            // Clear previous alerts
            alertContainer.innerHTML = '';
            
            // Validate form
            if (!formData.get('title') || !formData.get('content') || !formData.get('type') || !formData.get('official_id')) {
                console.error('Please fill in all required fields.');
                return;
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            
            try {
                let imageName = null;
                const announcementId = formData.get('id');
                
                // Handle image upload for both create and edit
                const imageFile = formData.get('image');
                if (imageFile && imageFile.size > 0) {
                    const actionText = announcementId ? 'Updating' : 'Uploading';
                    console.log(`${actionText} image...`);
                    
                    const imageFormData = new FormData();
                    imageFormData.append('image', imageFile);
                    imageFormData.append('prefix', 'announcement');
                    
                    const imageResponse = await fetch('../backend/api/announcements/upload_image.php', {
                        method: 'POST',
                        body: imageFormData
                    });
                    
                    console.log('Image upload response status:', imageResponse.status);
                    
                    // Get response text first to debug JSON issues
                    const imageResponseText = await imageResponse.text();
                    console.log('Image upload raw response:', imageResponseText);
                    
                    // Try to parse JSON
                    let imageResult;
                    try {
                        imageResult = JSON.parse(imageResponseText);
                    } catch (jsonError) {
                        console.error('Image upload JSON Parse Error:', jsonError);
                        console.error('Response was:', imageResponseText);
                        throw new Error('Invalid JSON response from image upload: ' + imageResponseText.substring(0, 100));
                    }
                    
                    if (imageResult.success) {
                        imageName = imageResult.data.filename;
                        const successText = announcementId ? 'Image updated successfully!' : 'Image uploaded successfully!';
                        console.log(`${successText} Saving announcement...`);
                    } else {
                        throw new Error('Image upload failed: ' + imageResult.error);
                    }
                } else if (announcementId) {
                    // For edit operations without new image, preserve existing image
                    // We'll handle this in the API call by not including the image field
                    imageName = undefined; // Don't include image field in update
                }
                
                // Prepare data for API
                const announcementData = {
                    title: formData.get('title'),
                    content: formData.get('content'),
                    type: formData.get('type'),
                    official_id: formData.get('official_id')
                };
                
                // Only include image field if we have a new image
                if (imageName !== undefined) {
                    announcementData.image = imageName;
                }
                const apiUrl = announcementId ? 
                    '../backend/api/announcements/update.php' : 
                    '../backend/api/announcements/create.php';
                
                if (announcementId) {
                    announcementData.id = announcementId;
                }
                
                const method = announcementId ? 'PUT' : 'POST';
                console.log('Sending request:', {
                    url: apiUrl,
                    method: method,
                    data: announcementData
                });
                
                const response = await fetch(apiUrl, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(announcementData)
                });
                
                console.log('Response status:', response.status, response.statusText);
                
                // Get response text first to debug JSON issues
                const responseText = await response.text();
                console.log('Raw response:', responseText);
                
                // Try to parse JSON
                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (jsonError) {
                    console.error('JSON Parse Error:', jsonError);
                    console.error('Response was:', responseText);
                    throw new Error('Invalid JSON response: ' + responseText.substring(0, 100));
                }
                
                if (result.success) {
                    const message = announcementId ? 
                        (imageName ? 'Announcement with image updated successfully!' : 'Announcement updated successfully!') :
                        (imageName ? 'Announcement with image created successfully!' : 'Announcement created successfully!');
                    
                    console.log(message);
                    this.reset();
                    removeAnnouncementImage();
                    closeAnnouncementModal();
                    loadAnnouncements();
                } else {
                    const errorMsg = result.error || 'Failed to save announcement.';
                    console.error(errorMsg);
                }
            } catch (error) {
                console.error('Error saving announcement:', error);
                const errorMsg = 'An error occurred: ' + error.message;
                console.error(errorMsg);
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Save Announcement';
            }
        });

        // View announcement
        async function viewAnnouncement(id) {
            const modal = document.getElementById('viewAnnouncementModal');
            const content = document.getElementById('viewAnnouncementContent');
            
            try {
                const response = await fetch(`../backend/api/announcements/list.php`);
                const data = await response.json();
                
                if (data.success && data.data) {
                    const announcement = data.data.find(a => a.Announcement_ID == id);
                    
                    if (announcement) {
                        const date = new Date(announcement.datePosted);
                        const formattedDate = date.toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                        
                        const officialName = announcement.officialFullName || 'Unknown Official';
                        const officialPosition = announcement.officialPosition || 'Barangay Official';
                        const typeLabel = (announcement.Type || 'Announcement');
                        const typeClass = (announcement.Type || 'announcement').toLowerCase();
                        const hasValidImage = announcement.image && 
                            announcement.image !== 'null' &&
                            announcement.image.toString().trim() !== '';
                        const imageUrl = hasValidImage ? `${ANNOUNCEMENT_IMAGE_BASE_PATH}${announcement.image.toString().trim()}` : null;
                        const contentText = (announcement.Content || 'No content available')
                            .replace(/(?:\r\n|\r|\n)/g, '<br>');

                        const imageSection = hasValidImage ? `
                            <div class="view-announcement-image">
                                <img src="${imageUrl}" alt="${announcement.Title || 'Announcement'}" onerror="this.parentNode.style.display='none'">
                            </div>` : '';
                        
                        content.innerHTML = `
                            <div class="view-announcement-wrapper">
                                <div class="view-announcement-card">
                                    <div class="view-announcement-header">
                                        <span class="type-badge view-type-pill ${typeClass}">${typeLabel}</span>
                                        <span class="view-date-text">${formattedDate}</span>
                                    </div>
                                    <h3 class="view-announcement-title">${announcement.Title || 'Untitled Announcement'}</h3>
                                    <p class="view-meta-line">
                                        <strong>Posted by:</strong> ${officialName}
                                        <span class="meta-position">${officialPosition}</span>
                                    </p>
                                    <p class="view-meta-line"><strong>Date Posted:</strong> ${formattedDate}</p>
                                    ${imageSection}
                                    <div class="view-content">${contentText}</div>
                                </div>
                            </div>
                        `;
                        modal.classList.add('show');
                        modal.style.display = 'flex';
                        updateBodyModalState();
                    } else {
                        console.error('Announcement not found');
                    }
                } else {
                    console.error('Error loading announcement details');
                }
            } catch (error) {
                console.error('Error viewing announcement:', error);
                console.error('Error loading announcement details');
            }
        }

        // Edit announcement
        async function editAnnouncement(id) {
            try {
                const response = await fetch(`../backend/api/announcements/list.php`);
                const data = await response.json();
                
                if (data.success && data.data) {
                    const announcement = data.data.find(a => a.Announcement_ID == id);
                    
                    if (announcement) {
                        const announcementData = {
                            id: announcement.Announcement_ID,
                            title: announcement.Title,
                            content: announcement.Content,
                            type: announcement.Type || 'announcement',
                            official_id: announcement.Official_ID
                        };
                        openAnnouncementModal('edit', announcementData);
                    } else {
                        console.error('Announcement not found');
                    }
                } else {
                    console.error('Error loading announcement data');
                }
            } catch (error) {
                console.error('Error loading announcement for edit:', error);
                console.error('Error loading announcement data');
            }
        }

        // Delete announcement
        function deleteAnnouncement(id) {
            if (confirm('Are you sure you want to delete this announcement?\n\nThis action cannot be undone.')) {
                deleteAnnouncementById(id);
            }
        }

        // Delete announcement by ID
        async function deleteAnnouncementById(id) {
            try {
                const response = await fetch(`../backend/api/announcements/delete.php?id=${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    loadAnnouncements(); // Reload the table
                    console.log('Announcement deleted successfully!');
                } else {
                    throw new Error(result.error || 'Failed to delete announcement');
                }
                
            } catch (error) {
                console.error('Error deleting announcement:', error);
                console.error('Error deleting announcement:', error.message);
            }
        }

        // Clear filters function
        function clearFilters() {
            document.getElementById('searchAnnouncements').value = '';
            document.getElementById('filterType').value = '';
            filterAnnouncements();
        }

        // Search and filter functionality
        document.getElementById('searchAnnouncements').addEventListener('input', filterAnnouncements);
        document.getElementById('filterType').addEventListener('change', filterAnnouncements);

        function filterAnnouncements() {
            const searchTerm = document.getElementById('searchAnnouncements').value.toLowerCase();
            const typeFilter = document.getElementById('filterType').value;
            
            const rows = document.querySelectorAll('#announcementsTableBody tr');
            
            rows.forEach(row => {
                // Skip if this is the loading or no data row
                const titleElement = row.querySelector('.announcement-title');
                if (!titleElement) {
                    return;
                }
                
                const title = titleElement.textContent.toLowerCase();
                const typeElement = row.querySelector('.type-badge');
                const type = typeElement ? typeElement.textContent.toLowerCase() : '';
                
                const matchesSearch = title.includes(searchTerm);
                const matchesType = !typeFilter || type === typeFilter.toLowerCase();
                
                if (matchesSearch && matchesType) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Removed showAlert functions - using console logging instead

        // Removed showNotification function - using console logging instead
    </script>
    
    
    <!-- Pusher JavaScript Library -->
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    
    <!-- Pusher Integration Module -->
    <script src="assets/js/pusher-integration.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/pusher-pages.js?v=<?php echo time(); ?>"></script>
    
    <!-- Initialize Pusher for this page -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Pusher for announcements page
            PusherPageConfigs.initializePage('announcements');
        });
    </script>
    
    <!-- Sidebar JavaScript for dropdown functionality -->
    <script src="components/sidebar.js?v=<?php echo time(); ?>"></script>
    
    <!-- Test dropdown functionality -->
    <script>
        // Additional test to ensure dropdown works
        setTimeout(function() {
            console.log('Testing dropdown functionality...');
            const dropdown = document.querySelector('.nav-item-dropdown');
            if (dropdown) {
                console.log('Dropdown element found:', dropdown);
                const trigger = dropdown.querySelector('.nav-item');
                if (trigger) {
                    console.log('Trigger element found:', trigger);
                    // Test manual click
                    console.log('You can now click on the Residents dropdown to test it');
                } else {
                    console.log('ERROR: No trigger element found in dropdown');
                }
            } else {
                console.log('ERROR: No dropdown element found');
            }
        }, 1000);
    </script>
</body>
</html>
