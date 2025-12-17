<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'officials';

// Set header variables
$page_icon = 'fa-users';
$page_title = 'Officials Management';

// Include admin header
include 'components/admin_header.php';
?>
            <!-- Single Unified Card -->
            <div class="admin-card">
                <div class="card-body">
                    <!-- Action Bar -->
                    <div class="action-bar">
                        <div class="action-buttons">
                            <button class="btn btn-pink" onclick="showCreateModal()">
                                <i class="fas fa-plus"></i> New Official
                            </button>
                        </div>
                    </div>

                    <!-- Search and Filter Section -->
                    <div class="search-filter-section">
                        <div class="search-filter-row">
                            <div class="filter-controls-left">
                                <select id="positionFilter" class="filter-select">
                                    <option value="">All Positions</option>
                                    <option value="Punong Barangay">Punong Barangay</option>
                                    <option value="Barangay Kagawad">Barangay Kagawad</option>
                                    <option value="SK Chairman">SK Chairman</option>
                                    <option value="Secretary">Secretary</option>
                                    <option value="Treasurer">Treasurer</option>
                                </select>
                                <button class="btn btn-secondary" onclick="clearFilters()">
                                    <i class="fas fa-times"></i> Clear Filters
                                </button>
                            </div>
                            <div class="search-controls-right">
                                <input type="text" id="searchInput" placeholder="Search officials..." class="search-input">
                            </div>
                        </div>
                    </div>

                    <!-- Content Section with Sections -->
                    <div class="content-section">
                        <div class="officials-summary-grid">
                            <div class="summary-card">
                                <div class="summary-title">Active Officials</div>
                                <div class="summary-value" id="summaryActiveCount">0</div>
                                <div class="summary-subtitle" id="summaryActiveSubtitle">Current roster</div>
                            </div>
                            <div class="summary-card">
                                <div class="summary-title">Archived</div>
                                <div class="summary-value" id="summaryArchivedCount">0</div>
                                <div class="summary-subtitle">Completed terms</div>
                            </div>
                            <div class="summary-card warning">
                                <div class="summary-title">Expiring Soon</div>
                                <div class="summary-value" id="summaryExpiringCount">0</div>
                                <div class="summary-subtitle">Next 30 days</div>
                            </div>
                            <div class="summary-card alert">
                                <div class="summary-title">Vacant Posts</div>
                                <div class="summary-value" id="summaryVacancyCount">0</div>
                                <div class="summary-subtitle">Needs assignment</div>
                            </div>
                        </div>

                        <div class="view-toggle">
                            <button class="view-tab active" data-view="active" onclick="switchView('active')">
                                <i class="fas fa-user-check"></i> Current Officials
                            </button>
                            <button class="view-tab" data-view="archived" onclick="switchView('archived')">
                                <i class="fas fa-archive"></i> Archived Officials
                            </button>
                        </div>

                        <div class="view-container active" id="activeView">
                            <div id="expiringSoonPanel" class="info-panel hidden"></div>
                            <div id="vacanciesPanel" class="info-panel hidden"></div>
                            <div id="activeSections">
                                <div class="loading-spinner text-center">
                                    <i class="fas fa-spinner fa-spin"></i> Loading officials...
                                </div>
                            </div>
                        </div>

                        <div class="view-container" id="archivedView">
                            <div class="info-panel info-muted">
                                Officials who have finished their term or were archived manually remain listed here for history and record-keeping.
                            </div>
                            <div class="archived-filter-bar">
                                <label for="archivedYearFilter">Term year</label>
                                <select id="archivedYearFilter" class="filter-select small">
                                    <option value="all">All years</option>
                                </select>
                            </div>
                            <div id="archivedSections">
                                <div class="loading-spinner text-center">
                                    <i class="fas fa-spinner fa-spin"></i> Loading archived officials...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div> <!-- End content-wrapper -->
    </div> <!-- End main-content -->

    <!-- Officials Modal -->
    <div id="officialModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">
                    Official Details
                </h5>
                <button type="button" class="modal-close close" onclick="closeOfficialModal()" aria-label="Close official details">
                    &times;
                </button>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- Official details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeOfficialModal()">Close</button>
            </div>
        </div>
    </div>

    <!-- Add Officials Modal -->
    <div id="addOfficialModal" class="modal compact-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    Add New Official
                </h5>
                <button type="button" class="modal-close close" onclick="closeAddModal()" aria-label="Close add/edit official form">
                    &times;
                </button>
            </div>
            <div class="modal-body">
                <form id="addOfficialForm">
                    <input type="hidden" id="removeImageFlag" name="remove_image" value="0">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstName">First Name <span class="required">*</span></label>
                            <input type="text" id="firstName" name="first_name" required>
                        </div>
                        <div class="form-group">
                            <label for="lastName">Last Name <span class="required">*</span></label>
                            <input type="text" id="lastName" name="last_name" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="position">Position <span class="required">*</span></label>
                            <select id="position" name="position" required>
                                <option value="">Select Position</option>
                                <option value="Punong Barangay">Punong Barangay</option>
                                <option value="Barangay Kagawad">Barangay Kagawad</option>
                                <option value="SK Chairman">SK Chairman</option>
                                <option value="Secretary">Secretary</option>
                                <option value="Treasurer">Treasurer</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="committee">Committee/Chairmanship</label>
                            <input type="text" id="committee" name="committee" placeholder="e.g., Committee on Health, Committee on Education">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="status">Status <span class="required">*</span></label>
                            <select id="status" name="status" required>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                                <option value="Archived">Archived</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="termStart">Term Start <span class="required">*</span></label>
                            <input type="date" id="termStart" name="term_start" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="termEnd">Term End <span class="required">*</span></label>
                            <input type="date" id="termEnd" name="term_end" required>
                        </div>
                        <div class="form-group">
                            <!-- Empty for layout balance -->
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contactNumber">Contact Number <span class="required">*</span></label>
                            <input type="tel" id="contactNumber" name="contact_number" placeholder="09XXXXXXXXX" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address <span class="required">*</span></label>
                        <textarea id="address" name="address" rows="3" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="positionDescription">Position Description</label>
                        <textarea id="positionDescription" name="position_description" rows="3" placeholder="Short description of the role (shown publicly)"></textarea>
                        <small class="form-text text-muted">Optional details about responsibilities or accomplishments.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="officialImage">Official Photo</label>
                        <input type="file" id="officialImage" name="official_image" accept="image/*" onchange="previewImage(this, 'imagePreview')">
                        <small class="form-text text-muted">Supported formats: JPG, PNG, GIF. Max size: 5MB</small>
                        <div id="imagePreview" class="image-preview" style="display: none; margin-top: 10px; padding: 10px; border: 1px solid #dee2e6; border-radius: 4px; background: #f8f9fa;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                                <span style="font-size: 13px; color: #495057; font-weight: 500;">Current Image:</span>
                                <button type="button" onclick="removeImage('imagePreview')" class="btn btn-danger btn-xs" style="padding: 2px 6px; font-size: 11px;"><i class="fas fa-trash-alt"></i> Remove</button>
                            </div>
                            <img src="" alt="Preview" style="max-width: 150px; max-height: 150px; border-radius: 4px; border: 1px solid #ced4da;">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeAddModal()">Cancel</button>
                <button type="button" class="btn btn-pink" onclick="saveOfficial()">Save Official</button>
            </div>
        </div>
    </div>

    <style>
        .position-section {
            margin-bottom: 25px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            overflow: hidden;
            background: white;
        }
        
        .position-header {
            background: #f8f9fa;
            color: #495057;
            padding: 12px 20px;
            font-weight: 600;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #dee2e6;
        }
        
        .position-count {
            background: #e9ecef;
            color: #495057;
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
        }

        
        .position-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .position-table th {
            background: #f8f9fa;
            padding: 10px 12px;
            text-align: left;
            font-weight: 500;
            font-size: 13px;
            color: #495057;
            border-bottom: 1px solid #dee2e6;
        }
        
        .position-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
            font-size: 14px;
        }
        
        .position-table tr:hover {
            background: #f8f9fa;
        }
        
        .image-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #e9ecef;
            border: 1px solid #ced4da;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 16px;
        }
        
        .official-image-container {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .official-image-container img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #ced4da;
        }

        .official-modal-header {
            display: flex;
            gap: 18px;
            align-items: center;
            margin-bottom: 16px;
        }

        .official-avatar {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            border: 2px solid #e5e7eb;
            object-fit: cover;
        }

        .official-avatar-fallback {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            border: 2px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 600;
            color: #4b5563;
            background: #f1f5f9;
        }

        .official-meta {
            flex: 1;
        }

        .official-meta h3 {
            margin: 0;
            font-size: 20px;
            color: #111827;
        }

        .official-meta span {
            display: block;
            color: #6b7280;
            font-size: 14px;
        }

        .official-meta .meta-subtitle {
            font-weight: 600;
            color: #4b5563;
            margin-top: 4px;
        }
        
        
        .empty-section,
        .empty-state {
            padding: 40px 20px;
            text-align: center;
            color: #6c757d;
        }
        
        .empty-section i,
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .required {
            color: #e91e63;
        }

        .officials-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }

        .summary-card {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 14px 16px;
            background: #fff;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04);
        }

        .summary-card.warning {
            border-color: #facc15;
            background: #fef9c3;
        }

        .summary-card.alert {
            border-color: #f87171;
            background: #fee2e2;
        }

        .summary-title {
            font-size: 13px;
            text-transform: uppercase;
            color: #6b7280;
            letter-spacing: 0.08em;
            margin-bottom: 6px;
        }

        .summary-value {
            font-size: 28px;
            font-weight: 700;
            color: #111827;
        }

        .summary-subtitle {
            font-size: 13px;
            color: #6b7280;
        }

        .view-toggle {
            display: inline-flex;
            border: 1px solid #e5e7eb;
            border-radius: 999px;
            padding: 4px;
            gap: 6px;
            margin-bottom: 20px;
            background: #fff;
        }

        .view-tab {
            border: none;
            background: transparent;
            padding: 8px 18px;
            border-radius: 999px;
            font-weight: 600;
            color: #6b7280;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .view-tab.active {
            background: #e91e63;
            color: #fff;
            box-shadow: 0 5px 15px rgba(233, 30, 99, 0.25);
        }

        .view-container {
            display: none;
        }

        .view-container.active {
            display: block;
        }

        .archived-filter-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .archived-filter-bar label {
            font-weight: 600;
            color: #374151;
            font-size: 13px;
        }

        .filter-select.small {
            width: auto;
            min-width: 150px;
        }

        .info-panel {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 14px 16px;
            background: #f9fafb;
            margin-bottom: 16px;
        }

        .info-panel.hidden {
            display: none;
        }

        .info-panel.info-muted {
            background: #f8f9fa;
            color: #4b5563;
        }

        .term-range {
            font-weight: 600;
            font-size: 13px;
            color: #111827;
        }

        .term-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 6px;
            background: #e5e7eb;
            color: #374151;
        }

        .term-badge.expiring {
            background: #fef3c7;
            color: #92400e;
        }

        .term-badge.expired {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-badge.status-archived {
            background: #ede9fe;
            color: #5b21b6;
        }

        .status-badge.status-inactive {
            background: #fee2e2;
            color: #b91c1c;
        }

        .vacancies-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
            margin-top: 10px;
        }

        .vacant-card {
            border: 1px dashed #f87171;
            border-radius: 10px;
            padding: 12px;
            background: #fff1f2;
        }

        .vacant-card .vacant-title {
            font-size: 14px;
            font-weight: 600;
            color: #b91c1c;
            margin-bottom: 6px;
        }

        .vacant-card .vacant-meta {
            font-size: 12px;
            color: #6b7280;
        }

        .panel-title {
            font-weight: 600;
            color: #111827;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .panel-title i {
            color: #e91e63;
        }

        .expiring-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
        }

        .expiring-card {
            border: 1px solid #fde68a;
            border-radius: 10px;
            background: #fffbeb;
            padding: 12px;
        }

        .expiring-name {
            font-weight: 600;
            color: #92400e;
        }

        .expiring-meta {
            font-size: 12px;
            color: #6b7280;
        }

        .view-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px 16px;
            margin: 10px 0 20px;
        }
        
        .detail-card {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }
        
        .detail-label {
            font-size: 11px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #6b7280;
        }
        
        .detail-value {
            font-size: 14px;
            font-weight: 600;
            color: #111827;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            gap: 8px;
        }

        .official-modal-header .status-pill {
            margin-left: auto;
        }
        
        .detail-block {
            margin-bottom: 16px;
        }
        
        .detail-block .detail-label {
            display: block;
            margin-bottom: 6px;
        }
        
        .detail-block .detail-value {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px;
            min-height: 48px;
            font-weight: 500;
            color: #374151;
        }

        .detail-card.status-card {
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
        }

        .detail-card.status-card .detail-value {
            display: inline-flex;
            align-items: center;
            padding: 0;
        }
        
        /* Form styling improvements */
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 5px;
            display: block;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.1);
        }
        
        .form-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 3px;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        /* Email validation styling */
        .form-group input.email-invalid {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
        }
        
        .email-error {
            color: #dc3545 !important;
            font-size: 12px;
            margin-top: 5px;
            display: block;
        }
        
        .text-danger {
            color: #dc3545 !important;
        }
        
        /* Modal backdrop cursor */
        .modal {
            cursor: pointer;
        }
        
        .modal-content {
            cursor: default;
        }
        
        /* Pink button styling */
        .btn-pink {
            background: #FF69B4 !important;
            color: white !important;
            border: none !important;
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.2s ease;
        }
        
        .btn-pink:hover {
            background: #e056a3 !important;
        }
        
        .btn-pink:active {
            background: #d1477a !important;
        }
        
        /* Update primary buttons in modals to match pink theme */
        .btn-primary {
            background: #e91e63 !important;
            border-color: #e91e63 !important;
            color: white !important;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        
        .btn-primary:hover {
            background: #c2185b !important;
            border-color: #c2185b !important;
        }
        
        .btn-primary:active {
            background: #ad1457 !important;
            border-color: #ad1457 !important;
        }

        .resigned-chip {
            display: inline-block;
            margin-top: 4px;
            padding: 3px 8px;
            border-radius: 999px;
            background: #fee2e2;
            color: #b91c1c;
            font-size: 11px;
            font-weight: 600;
        }
    </style>

    <script>
        // Image preview function
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            const img = preview.querySelector('img');

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    img.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            }

            // User selected a new image, so do NOT remove on save
            const removeFlag = document.getElementById('removeImageFlag');
            if (removeFlag) removeFlag.value = '0';
        }

        // Remove image function
        function removeImage(previewId) {
            const preview = document.getElementById(previewId);
            const img = preview.querySelector('img');
            const fileInput = document.getElementById('officialImage');

            img.src = '';
            preview.style.display = 'none';
            if (fileInput) fileInput.value = '';

            // Mark image for removal when saving
            const removeFlag = document.getElementById('removeImageFlag');
            if (removeFlag) removeFlag.value = '1';
        }
        
        // Email validation function
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
        
        function normalizeMobileNumber(value) {
            const digits = value.replace(/\D/g, '');
            return digits.substring(0, 11);
        }

        function isValidPhilippineMobile(number) {
            return /^09\d{9}$/.test(number);
        }
        
        function updateBodyModalState() {
            const hasOpenModal = document.querySelector('.modal.show');
            if (hasOpenModal) {
                document.body.classList.add('modal-open');
            } else {
                document.body.classList.remove('modal-open');
            }
        }

        function showModalElement(modal) {
            if (!modal) return;
            modal.classList.add('show');
            updateBodyModalState();
        }

        function hideModalElement(modal) {
            if (!modal) return;
            modal.classList.remove('show');
            updateBodyModalState();
        }
        
        // Basic JavaScript functions for officials management
        function showCreateModal() {
            resetForm(); // Ensure form is in create mode
            showModalElement(document.getElementById('addOfficialModal'));
        }
        
        function closeAddModal() {
            hideModalElement(document.getElementById('addOfficialModal'));
            resetForm(); // Reset form when closing
        }
        
        function closeOfficialModal() {
            hideModalElement(document.getElementById('officialModal'));
        }
        
        // Global variables
        let currentSearch = '';
        let currentFilters = {};
        let editingOfficialId = null;
        let currentView = 'active';
        let currentArchivedYear = 'all';
        let officialsState = {
            active: [],
            archived: [],
            expiring_soon: [],
            vacancies: [],
            summary: {}
        };
        
        // Determine the correct base path for images
        const getImageBasePath = () => {
            // Try to detect if we're in a subdirectory
            const currentPath = window.location.pathname;
            if (currentPath.includes('/frontend/')) {
                return '../uploads/officials/';
            } else if (currentPath.includes('/Barangay%20system/')) {
                return 'uploads/officials/';
            } else {
                return '../uploads/officials/'; // Default fallback
            }
        };
        
        const IMAGE_BASE_PATH = getImageBasePath();
        console.log('Using image base path:', IMAGE_BASE_PATH);
        const CURRENT_YEAR = new Date().getFullYear();


        // Position order for display
        const positionOrder = [
            'Punong Barangay',
            'Barangay Kagawad', 
            'SK Chairman',
            'Secretary',
            'Treasurer'
        ];

        function getArchiveYearFromOfficial(official) {
            if (!official) return null;
            return parseYearFromDate(official.term_end) || parseYearFromDate(official.term_start) || null;
        }

        function parseYearFromDate(dateString) {
            if (!dateString) return null;
            const parsed = new Date(dateString);
            if (!Number.isNaN(parsed.getTime())) {
                return parsed.getFullYear().toString();
            }
            const match = dateString.match(/\d{4}/);
            return match ? match[0] : null;
        }

        function populateArchivedYearOptions(officials = []) {
            const select = document.getElementById('archivedYearFilter');
            if (!select) return;
            const years = Array.from(new Set(
                officials
                    .map(getArchiveYearFromOfficial)
                    .filter(year => {
                        if (!year) return false;
                        const numericYear = parseInt(year, 10);
                        return !Number.isNaN(numericYear) && numericYear <= CURRENT_YEAR;
                    })
            ));
            years.sort((a, b) => parseInt(b, 10) - parseInt(a, 10));
            const previousValue = currentArchivedYear;
            let optionsHtml = '<option value="all">All years</option>';
            years.forEach(year => {
                optionsHtml += `<option value="${year}">${year}</option>`;
            });
            select.innerHTML = optionsHtml;
            select.disabled = years.length === 0;
            if (!years.includes(previousValue)) {
                currentArchivedYear = 'all';
            }
            select.value = currentArchivedYear;
        }

        const sampleTermGroups = [
            {
                startYear: 2004,
                endYear: 2010,
                officials: [
                    {
                        name: 'Ernesto Villanueva',
                        position: 'Punong Barangay',
                        chairmanship: 'Executive Committee',
                        contact: '09170000001',
                        reason: 'Completed six-year leadership term',
                        description: 'Led modernization of barangay services.'
                    },
                    {
                        name: 'Pamela De Vera',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Health',
                        contact: '09170000002',
                        reason: 'Finished health outreach drive',
                        description: 'Built maternal health partnerships.'
                    },
                    {
                        name: 'Grace Lim',
                        position: 'Secretary',
                        chairmanship: 'Administrative Affairs',
                        contact: '09170000003',
                        reason: 'Digitized barangay records',
                        description: 'Digitized archives and correspondence.'
                    },
                    {
                        name: 'David Soriano',
                        position: 'Treasurer',
                        chairmanship: 'Finance Committee',
                        contact: '09170000004',
                        reason: 'Balanced six yearly budgets',
                        description: 'Oversaw transparent disbursements.'
                    },
                    {
                        name: 'Carla Mendoza',
                        position: 'SK Chairman',
                        chairmanship: 'Youth Development',
                        contact: '09170000005',
                        reason: 'Completed youth leadership mandate',
                        description: 'Organized barangay youth camps.'
                    }
                ]
            },
            {
                startYear: 2006,
                endYear: 2012,
                officials: [
                    {
                        name: 'Rafael Malinao',
                        position: 'Punong Barangay',
                        chairmanship: 'Executive Committee',
                        contact: '09170000006',
                        reason: 'Completed 2006-2012 term',
                        description: 'Expanded disaster readiness drills.'
                    },
                    {
                        name: 'Ivy Gutierrez',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Public Safety Committee',
                        contact: '09170000007',
                        reason: 'Implemented community patrol reforms',
                        description: 'Led neighborhood watch formations.'
                    },
                    {
                        name: 'Leonardo Chua',
                        position: 'Treasurer',
                        chairmanship: 'Budget & Appropriations',
                        contact: '09170000008',
                        reason: 'Turned over clean six-year audit',
                        description: 'Automated quarterly reporting.'
                    }
                ]
            },
            {
                startYear: 2008,
                endYear: 2014,
                officials: [
                    {
                        name: 'Antonio Rivera',
                        position: 'Treasurer',
                        chairmanship: 'Finance Committee',
                        contact: '09211234567',
                        reason: 'Ensured smooth transition after six years',
                        description: 'Managed revenue collection and disbursements.'
                    },
                    {
                        name: 'Rowena Tadeo',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Livelihood',
                        contact: '09180000009',
                        reason: 'Wrapped up livelihood cooperatives',
                        description: 'Mentored micro-enterprise groups.'
                    },
                    {
                        name: 'Victor Santos',
                        position: 'Secretary',
                        chairmanship: 'Records Management',
                        contact: '09180000010',
                        reason: 'Completed 2008-2014 documentation term',
                        description: 'Introduced barcode filing system.'
                    }
                ]
            },
            {
                startYear: 2010,
                endYear: 2016,
                officials: [
                    {
                        name: 'Juan Dela Cruz',
                        position: 'Punong Barangay',
                        chairmanship: 'Executive Committee',
                        contact: '09171234567',
                        reason: 'Completed 6-year mandate',
                        description: 'Led barangay council and oversaw programs.'
                    },
                    {
                        name: 'Maria Santos',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Health',
                        contact: '09181234567',
                        reason: 'Implemented health initiatives',
                        description: 'Expanded community wellness checks.'
                    },
                    {
                        name: 'Rogelio Bautista',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Agriculture',
                        contact: '09181234568',
                        reason: 'Term completed',
                        description: 'Launched backyard farming drive.'
                    },
                    {
                        name: 'Nelia Prado',
                        position: 'Secretary',
                        chairmanship: 'Administrative Affairs',
                        contact: '09181234569',
                        reason: 'Completed correspondence reforms',
                        description: 'Implemented e-signature workflows.'
                    },
                    {
                        name: 'Arnel Vizcarra',
                        position: 'Treasurer',
                        chairmanship: 'Finance Committee',
                        contact: '09181234570',
                        reason: 'Turned over zero-audit findings',
                        description: 'Digitized barangay budgeting.'
                    },
                    {
                        name: 'Paolo Ramirez',
                        position: 'SK Chairman',
                        chairmanship: 'Youth Council',
                        contact: '09181234571',
                        reason: 'Graduated from SK leadership',
                        description: 'Hosted youth leadership summits.'
                    }
                ]
            },
            {
                startYear: 2012,
                endYear: 2018,
                officials: [
                    {
                        name: 'Melissa Reyes',
                        position: 'Punong Barangay',
                        chairmanship: 'Executive Committee',
                        contact: '09190000011',
                        reason: 'Completed six-year barangay headship',
                        description: 'Focused on senior citizen programs.'
                    },
                    {
                        name: 'Harold Uy',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Education',
                        contact: '09190000012',
                        reason: 'Finished education assistance rollout',
                        description: 'Managed tutorial grants.'
                    },
                    {
                        name: 'Clarissa Domingo',
                        position: 'Secretary',
                        chairmanship: 'Records & Documentation',
                        contact: '09190000013',
                        reason: 'Term ended after six years',
                        description: 'Maintained transparent records.'
                    },
                    {
                        name: 'Dennis Cortez',
                        position: 'Treasurer',
                        chairmanship: 'Budget & Appropriations',
                        contact: '09190000014',
                        reason: 'Completed capital outlay program',
                        description: 'Prioritized infrastructure audits.'
                    }
                ]
            },
            {
                startYear: 2014,
                endYear: 2020,
                officials: [
                    {
                        name: 'Roberto Cruz',
                        position: 'SK Chairman',
                        chairmanship: 'Youth Development',
                        contact: '09191234567',
                        reason: 'Completed youth leadership term',
                        description: 'Led youth engagement programs.'
                    },
                    {
                        name: 'Andrea Salonga',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Environment',
                        contact: '09191000015',
                        reason: 'Completed 2014-2020 term',
                        description: 'Implemented zero-waste drives.'
                    },
                    {
                        name: 'Francis Dizon',
                        position: 'Treasurer',
                        chairmanship: 'Finance Committee',
                        contact: '09191000016',
                        reason: 'Turned over clean ledgers',
                        description: 'Initiated barangay investment plans.'
                    }
                ]
            },
            {
                startYear: 2016,
                endYear: 2022,
                officials: [
                    {
                        name: 'Emilio Navarro',
                        position: 'Punong Barangay',
                        chairmanship: 'Executive Committee',
                        contact: '09232223333',
                        reason: 'Peaceful turnover after six years',
                        description: 'Championed infrastructure projects.'
                    },
                    {
                        name: 'Benedict Cruz',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Sports',
                        contact: '09232223334',
                        reason: 'Completed 2016-2022 programs',
                        description: 'Built multi-purpose court.'
                    },
                    {
                        name: 'Monica Buendia',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Social Services',
                        contact: '09232223335',
                        reason: 'Completed six-year service',
                        description: 'Strengthened welfare desk.'
                    },
                    {
                        name: 'Liza Fernandez',
                        position: 'Secretary',
                        chairmanship: 'Administrative Affairs',
                        contact: '09201234567',
                        reason: 'Completed six-year service',
                        description: 'Handled official documentation.'
                    },
                    {
                        name: 'Ramon Tejada',
                        position: 'Treasurer',
                        chairmanship: 'Finance Committee',
                        contact: '09232223336',
                        reason: 'Delivered surplus budgets',
                        description: 'Implemented strict spending controls.'
                    },
                    {
                        name: 'Nina Lorenzo',
                        position: 'SK Chairman',
                        chairmanship: 'Youth Affairs',
                        contact: '09232223337',
                        reason: 'Graduated from SK service',
                        description: 'Pioneered youth livelihood workshops.'
                    }
                ]
            },
            {
                startYear: 2018,
                endYear: 2024,
                officials: [
                    {
                        name: 'Cecilia Ramos',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Education',
                        contact: '09221234567',
                        reason: 'Resigned in 2022 due to health reasons',
                        description: 'Coordinated scholarship support programs.',
                        resigned: true
                    },
                    {
                        name: 'Oliver Bautista',
                        position: 'Punong Barangay',
                        chairmanship: 'Executive Committee',
                        contact: '09220000017',
                        reason: 'Completing 2018-2024 agenda',
                        description: 'Focused on disaster recovery housing.'
                    },
                    {
                        name: 'Jasper Ching',
                        position: 'Secretary',
                        chairmanship: 'Administrative Affairs',
                        contact: '09220000018',
                        reason: 'Maintained transparent records',
                        description: 'Implemented citizen charter updates.'
                    }
                ]
            },
            {
                startYear: 2020,
                endYear: 2026,
                officials: [
                    {
                        name: 'Daniel Santiago',
                        position: 'SK Chairman',
                        chairmanship: 'Youth Sports',
                        contact: '09250001111',
                        reason: 'Term scheduled to conclude in 2026',
                        description: 'Expanded youth sports programs.'
                    },
                    {
                        name: 'Eleanor Magno',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Health',
                        contact: '09250001112',
                        reason: 'Overseeing vaccination campaigns',
                        description: 'Implemented mobile clinic schedules.'
                    },
                    {
                        name: 'Marco Villoria',
                        position: 'Treasurer',
                        chairmanship: 'Budget & Appropriations',
                        contact: '09250001113',
                        reason: 'Managing 2020-2026 budgets',
                        description: 'Introduced digital payment portals.'
                    }
                ]
            },
            {
                startYear: 2022,
                endYear: 2028,
                officials: [
                    {
                        name: 'Victor Lao',
                        position: 'Punong Barangay',
                        chairmanship: 'Executive Committee',
                        contact: '09260002220',
                        reason: 'Leading 2022-2028 development plan',
                        description: 'Spearheading climate resilience projects.'
                    },
                    {
                        name: 'Angela Perez',
                        position: 'Barangay Kagawad',
                        chairmanship: 'Committee on Environment',
                        contact: '09260002221',
                        reason: 'Rolling zero-waste ordinance',
                        description: 'Scaling up recycling cooperatives.'
                    },
                    {
                        name: 'Rolando Pineda',
                        position: 'Secretary',
                        chairmanship: 'Administrative Affairs',
                        contact: '09260002222',
                        reason: 'Managing digital citizen services',
                        description: 'Deploying e-kiosk documentation.'
                    },
                    {
                        name: 'Helena Uy',
                        position: 'Treasurer',
                        chairmanship: 'Budget & Appropriations',
                        contact: '09260002223',
                        reason: 'Automating barangay finance',
                        description: 'Automated budgeting workflows.'
                    },
                    {
                        name: 'Kim Santos',
                        position: 'SK Chairman',
                        chairmanship: 'Youth Innovation',
                        contact: '09260002224',
                        reason: 'Incubating youth innovation labs',
                        description: 'Mentoring youth tech entrepreneurs.'
                    }
                ]
            }
        ];

        const sampleArchivedOfficials = sampleTermGroups.flatMap((group, groupIndex) => {
            const termStatus = group.endYear < CURRENT_YEAR ? 'expired' : 'expiring_soon';
            const termLabel = `${group.startYear}-${group.endYear} Term`;
            return group.officials.map((official, index) => ({
                id: -1 * (101 + (groupIndex * 10) + index),
                fullname: official.name,
                position: official.position,
                chairmanship: official.chairmanship || 'N/A',
                contact_number: official.contact || 'Not provided',
                term_start: `${group.startYear}-07-01`,
                term_end: `${group.endYear}-06-30`,
                status: 'Archived',
                term_state: { status: termStatus, label: termLabel },
                image: '',
                is_archived: true,
                archived_reason: official.reason || (official.resigned ? 'Resigned from post' : 'Completed term'),
                position_description: official.description || '',
                is_sample: true
            }));
        });

        function switchView(view) {
            if (currentView === view) return;
            currentView = view;
            document.querySelectorAll('.view-tab').forEach(tab => {
                tab.classList.toggle('active', tab.dataset.view === view);
            });
            document.querySelectorAll('.view-container').forEach(container => {
                container.classList.toggle('active', container.id === `${view}View`);
            });
        }

        function updateSummaryCards(summary = {}) {
            const activeCount = summary.active_total ?? (officialsState.active?.length || 0);
            const archivedCount = summary.archived_total ?? (officialsState.archived?.length || 0);
            const expiringCount = summary.expiring_soon_total ?? (officialsState.expiring_soon?.length || 0);
            const vacancyCount = summary.vacancies_total ?? (officialsState.vacancies?.length || 0);

            const activeEl = document.getElementById('summaryActiveCount');
            const archivedEl = document.getElementById('summaryArchivedCount');
            const expiringEl = document.getElementById('summaryExpiringCount');
            const vacancyEl = document.getElementById('summaryVacancyCount');
            const activeSubtitle = document.getElementById('summaryActiveSubtitle');

            if (activeEl) activeEl.textContent = activeCount;
            if (archivedEl) archivedEl.textContent = archivedCount;
            if (expiringEl) expiringEl.textContent = expiringCount;
            if (vacancyEl) vacancyEl.textContent = vacancyCount;
            if (activeSubtitle) {
                activeSubtitle.textContent = activeCount === 1 ? 'Current official' : 'Current roster';
            }
        }

        function renderActiveView() {
            displayOfficialsBySection(officialsState.active, 'activeSections', { showArchiveAction: true });
        }

        function renderArchivedView() {
            const archived = officialsState.archived || [];
            const filtered = currentArchivedYear === 'all'
                ? archived
                : archived.filter(official => getArchiveYearFromOfficial(official) === currentArchivedYear);
            displayOfficialsBySection(filtered, 'archivedSections', { archivedView: true });
        }

        function renderExpiringSoonPanel() {
            const panel = document.getElementById('expiringSoonPanel');
            if (!panel) return;
            const expiringSoon = officialsState.expiring_soon || [];

            if (!expiringSoon.length) {
                panel.classList.add('hidden');
                panel.innerHTML = '';
                return;
            }

            panel.classList.remove('hidden');
            panel.innerHTML = `
                <div class="panel-title">
                    <i class="fas fa-hourglass-half"></i>
                    Terms ending within 30 days
                </div>
                <div class="expiring-list">
                    ${expiringSoon.slice(0, 4).map(item => `
                        <div class="expiring-card">
                            <div class="expiring-name">${item.fullname || 'Unknown Official'}</div>
                            <div class="expiring-meta">${item.position || 'Barangay Official'}</div>
                            <div class="expiring-meta">Ends ${formatDate(item.term_end)}</div>
                            ${getTermBadge(item.term_state)}
                        </div>
                    `).join('')}
                </div>
            `;
        }

        function renderVacanciesPanel() {
            const panel = document.getElementById('vacanciesPanel');
            if (!panel) return;
            const vacancies = officialsState.vacancies || [];

            if (!vacancies.length) {
                panel.classList.add('hidden');
                panel.innerHTML = '';
                return;
            }

            panel.classList.remove('hidden');
            panel.innerHTML = `
                <div class="panel-title">
                    <i class="fas fa-exclamation-circle"></i>
                    Vacant positions need assignment
                </div>
                <div class="vacancies-grid">
                    ${vacancies.map(vac => `
                        <div class="vacant-card">
                            <div class="vacant-title">${vac.label}</div>
                            <div class="vacant-meta">Last held by ${vac.last_official || 'Unknown'}</div>
                            <div class="vacant-meta">Term ended ${formatDate(vac.term_end)}</div>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        // Save official function
        function saveOfficial() {
            const form = document.getElementById('addOfficialForm');
            
            // Validate required fields
            const firstName = document.getElementById('firstName').value.trim();
            const lastName = document.getElementById('lastName').value.trim();
            const position = document.getElementById('position').value;
            const contactNumber = document.getElementById('contactNumber').value.trim();
            const address = document.getElementById('address').value.trim();
            
            if (!firstName) {
                console.error('First name is required');
                return;
            }
            
            if (!lastName) {
                console.error('Last name is required');
                return;
            }
            
            if (!position) {
                console.error('Position is required');
                return;
            }
            
            if (!contactNumber) {
                console.error('Contact number is required');
                return;
            }
            
            const normalizedContact = normalizeMobileNumber(contactNumber);
            if (!isValidPhilippineMobile(normalizedContact)) {
                console.error('Please enter a valid mobile number (11 digits, starting with 09)');
                return;
            }
            
              if (!address) {
                  console.error('Address is required');
                  return;
              }
              
              const termStart = document.getElementById('termStart').value;
              const termEnd = document.getElementById('termEnd').value;
              
              if (!termStart || !termEnd) {
                  console.error('Both term start and term end dates are required');
                  return;
              }
              
              if (new Date(termStart) > new Date(termEnd)) {
                  console.error('Term end date must be later than the term start date');
                  return;
              }
            
            // Validate email format if provided
            const email = document.getElementById('email').value.trim();
            if (email && !isValidEmail(email)) {
                console.error('Please enter a valid email address');
                return;
            }
            
            const formData = new FormData(form);
            formData.set('contact_number', normalizedContact);
            
            // Debug: Log form data
            console.log('Form data being sent:');
            for (let [key, value] of formData.entries()) {
                if (value instanceof File) {
                    console.log(key + ':', value.name, '(' + value.size + ' bytes)');
                } else {
                    console.log(key + ':', value);
                }
            }
            
            // Show loading state
            const saveBtn = document.querySelector('#addOfficialModal .btn-pink');
            const originalText = saveBtn.innerHTML;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            saveBtn.disabled = true;
            
            // Determine if this is an edit or create operation
            const isEdit = editingOfficialId !== null;
            const url = isEdit ? '../backend/api/officials/update.php' : '../backend/api/officials/create.php';
            
            if (isEdit) {
                formData.append('id', editingOfficialId);
            }
            
            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('API Response status:', response.status);
                return response.text();
            })
            .then(text => {
                console.log('Raw API response:', text);
                try {
                    const data = JSON.parse(text);
                    console.log('Parsed API response:', data);
                    
                    if (data.success) {
                        console.log(isEdit ? 'Official updated successfully!' : 'Official added successfully!');
                        closeAddModal();
                        resetForm();
                        loadOfficials(); // This will reload the table and show the new image
                    } else {
                        console.error(data.message || `Failed to ${isEdit ? 'update' : 'add'} official`);
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    console.error('Response was:', text);
                    console.error('Invalid response from server');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                console.error('Network error. Please try again.');
            })
            .finally(() => {
                saveBtn.innerHTML = originalText;
                saveBtn.disabled = false;
            });
        }
        
        // Reset form function
        function resetForm() {
            const form = document.getElementById('addOfficialForm');
            form.reset();
            removeImage('imagePreview');
            editingOfficialId = null;
            const removeFlag = document.getElementById('removeImageFlag');
            if (removeFlag) removeFlag.value = '0';
            
            // Reset modal title and button
            document.querySelector('#addOfficialModal .modal-title').textContent = 'Add New Official';
            document.querySelector('#addOfficialModal .btn-pink').textContent = 'Save Official';
        }
        
        // Debounce function for search input
        function debounceSearch(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }

        // Search officials function
          function searchOfficials() {
              const searchTerm = document.getElementById('searchInput').value.trim();
              currentSearch = searchTerm;
              loadOfficials();
          }
        
        // Clear filters function
        function clearFilters() {
              document.getElementById('searchInput').value = '';
              document.getElementById('positionFilter').value = '';
              currentSearch = '';
              currentFilters = {};
              loadOfficials();
          }
        
        // Apply filters function
        function applyFilters() {
              const position = document.getElementById('positionFilter').value;
              currentFilters = { position: position };
              loadOfficials();
          }
        
          // Load officials from API
          function loadOfficials() {
              const activeContainer = document.getElementById('activeSections');
              const archivedContainer = document.getElementById('archivedSections');
              if (activeContainer) {
                  activeContainer.innerHTML = `
                      <div class="loading-spinner text-center">
                          <i class="fas fa-spinner fa-spin"></i> Loading officials...
                      </div>
                  `;
              }
              if (archivedContainer) {
                  archivedContainer.innerHTML = `
                      <div class="loading-spinner text-center">
                          <i class="fas fa-spinner fa-spin"></i> Loading archived officials...
                      </div>
                  `;
              }
              
              const params = new URLSearchParams();
              if (currentSearch) {
                  params.append('search', currentSearch);
              }
              if (currentFilters.position) {
                  params.append('position', currentFilters.position);
              }
              
              const apiUrl = `../backend/api/officials/list.php?${params.toString()}`;
              console.log('Calling API:', apiUrl);
              
              fetch(apiUrl)
              .then(response => {
                  if (!response.ok) {
                      throw new Error(`HTTP error! status: ${response.status}`);
                  }
                  return response.json();
              })
              .then(data => {
                  if (!data.success || !data.data) {
                      throw new Error(data.message || 'Failed to load officials');
                  }
                  const archivedFromApi = data.data.archived || [];
                  const archivedForDisplay = archivedFromApi.length ? archivedFromApi : sampleArchivedOfficials;
                  const summaryData = data.data.summary || {};
                  if (!archivedFromApi.length) {
                      summaryData.archived_total = archivedForDisplay.length;
                  }
                  officialsState = {
                      active: data.data.active || [],
                      archived: archivedForDisplay,
                      expiring_soon: data.data.expiring_soon || [],
                      vacancies: data.data.vacancies || [],
                      summary: summaryData
                  };
                  updateSummaryCards(officialsState.summary);
                  renderActiveView();
                  populateArchivedYearOptions(officialsState.archived);
                  renderArchivedView();
                  renderExpiringSoonPanel();
                  renderVacanciesPanel();
              })
              .catch(error => {
                  console.error('Error:', error);
                  showError('activeSections', error.message || 'Network error while loading officials');
                  showError('archivedSections', error.message || 'Network error while loading officials');
              });
          }
        
          // Display officials grouped by position
        function displayOfficialsBySection(officials, containerId, options = {}) {
            const sectionsContainer = document.getElementById(containerId);
            
            if (!sectionsContainer) {
                return;
            }
            
            if (!officials || officials.length === 0) {
                sectionsContainer.innerHTML = `
                    <div class="empty-state text-center">
                        <i class="fas fa-users"></i>
                        <h3>No officials found</h3>
                        <p>No records match your current filters.</p>
                    </div>
                `;
                return;
            }
            
            const groupedOfficials = {};
            officials.forEach(official => {
                const position = official.position || 'Other';
                if (!groupedOfficials[position]) {
                    groupedOfficials[position] = [];
                }
                groupedOfficials[position].push(official);
            });
            
            let sectionsHTML = '';
            positionOrder.forEach(position => {
                if (groupedOfficials[position] && groupedOfficials[position].length > 0) {
                    sectionsHTML += createPositionSection(position, groupedOfficials[position], options);
                    delete groupedOfficials[position];
                }
            });
            
            Object.keys(groupedOfficials).sort().forEach(position => {
                sectionsHTML += createPositionSection(position, groupedOfficials[position], options);
            });
            
            sectionsContainer.innerHTML = sectionsHTML;
        }
        
        // Create a position section
        function createPositionSection(position, officials, options = {}) {
            const { showArchiveAction = false, archivedView = false } = options;
            const count = officials.length;
            
            let tableHTML = `
                <div class="position-section">
                    <div class="position-header">
                        <span><i class="fas fa-users"></i> ${position}</span>
                        <span class="position-count">${count} official${count !== 1 ? 's' : ''}</span>
                    </div>
                    <table class="position-table">
                        <thead>
                            <tr>
                                <th style="width: 50px; text-align: center;">Image</th>
                                <th>Name</th>
                                <th>Committee/Chairmanship</th>
                                <th style="width: 160px;">Contact</th>
                                <th style="width: 180px;">Term</th>
                                <th style="width: 90px; text-align: center;">Status</th>
                                <th style="width: 150px; text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            officials.forEach(official => {
                const statusClass = getStatusClass(official.status);
                const hasValidImage = official.image && official.image !== 'null' && official.image.trim() !== '';
                const chairmanship = official.chairmanship || 'N/A';
                const contact = official.contact_number || 'N/A';
                const termRange = `${formatDate(official.term_start)} - ${formatDate(official.term_end)}`;
                const termBadge = getTermBadge(official.term_state);
                const statusBadge = `<span class="status-badge ${statusClass}">${official.status || 'Active'}</span>`;
                const resignedChip = archivedView && official.archived_reason && official.archived_reason.toLowerCase().includes('resign')
                    ? '<span class="resigned-chip">Resigned</span>'
                    : '';
                const actions = [];
                const viewHandler = archivedView ? `viewOfficialRecord(${official.id})` : `viewOfficial(${official.id})`;
                actions.push(`<button class="btn btn-info btn-sm" onclick="${viewHandler}" title="View Details"><i class="fas fa-eye"></i></button>`);
                if (!archivedView) {
                    actions.push(`<button class="btn btn-warning btn-sm" onclick="editOfficial(${official.id})" title="Edit Official"><i class="fas fa-edit"></i></button>`);
                    if (showArchiveAction && !official.is_archived) {
                        actions.push(`<button class="btn btn-secondary btn-sm" onclick="archiveOfficial(${official.id})" title="Archive Official"><i class="fas fa-archive"></i></button>`);
                    }
                    actions.push(`<button class="btn btn-danger btn-sm" onclick="deleteOfficial(${official.id}, '${official.fullname || 'this official'}')" title="Delete Official"><i class="fas fa-trash"></i></button>`);
                }
                
                tableHTML += `
                    <tr>
                        <td class="text-center">
                            <div class="official-image-container">
                                ${hasValidImage 
                                    ? `<img src="${IMAGE_BASE_PATH}${official.image.trim()}" alt="${official.fullname || 'Official'}">`
                                    : `<div class="image-placeholder"><i class="fas fa-user"></i></div>`}
                            </div>
                        </td>
                        <td><strong>${official.fullname || 'Unknown'}</strong></td>
                        <td>${chairmanship}</td>
                        <td>${contact}</td>
                        <td>
                            <div class="term-range">${termRange}</div>
                            ${termBadge}
                        </td>
                        <td style="text-align: center;">
                            ${statusBadge}
                            ${resignedChip}
                        </td>
                        <td style="text-align: center; display: flex; gap: 6px; justify-content: center; flex-wrap: wrap;">
                            ${actions.join('')}
                        </td>
                    </tr>
                `;
            });
            
            tableHTML += `
                        </tbody>
                    </table>
                </div>
            `;
            
            return tableHTML;
        }

        function formatDate(dateString, fallback = 'Not set') {
            if (!dateString) return fallback;
            const parts = dateString.split('-');
            if (parts.length !== 3) return fallback;
            const date = new Date(parts[0], parts[1] - 1, parts[2]);
            if (Number.isNaN(date.getTime())) return fallback;
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }

        function getTermBadge(termState = {}) {
            if (!termState || !termState.status || termState.status === 'no_term') {
                return '';
            }
            const classMap = {
                expiring_soon: 'expiring',
                expired: 'expired'
            };
            const badgeClass = classMap[termState.status] || '';
            return `<span class="term-badge ${badgeClass}">${termState.label || ''}</span>`;
        }

        function getStatusClass(status) {
            switch (status) {
                case 'Active':
                    return 'status-alive';
                case 'Archived':
                    return 'status-archived';
                case 'Inactive':
                    return 'status-inactive';
                default:
                    return 'status-deceased';
            }
        }
        
        // View official details
        function viewOfficial(id) {
            fetch(`../backend/api/officials/get.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data) {
                    showOfficialDetails(data.data);
                } else {
                    console.error('Failed to load official details');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                console.error('Network error');
            });
        }

        function viewOfficialRecord(id) {
            if (typeof id === 'number' && id < 0) {
                const sampleRecord = sampleArchivedOfficials.find(item => item.id === id);
                if (sampleRecord) {
                    showOfficialDetails(sampleRecord);
                    return;
                }
            }
            viewOfficial(id);
        }
        
        // Show official details in modal
        function showOfficialDetails(official) {
            const modalBody = document.getElementById('modalBody');
            
            const hasValidImage = official.image && 
                                official.image !== 'null' && 
                                official.image !== '' && 
                                official.image !== null &&
                                official.image.trim() !== '';
            
            const residentName = official.fullname || [official.firstname, official.middlename, official.lastname, official.suffix].filter(Boolean).join(' ') || 'Unknown';
            const chairmanship = official.chairmanship || 'N/A';
            const contact = official.contact_number || 'Not provided';
            const email = official.email || 'Not provided';
            const address = official.address || 'Not specified';
            const statusBadge = `<span class="status-badge ${getStatusClass(official.status)}">${official.status || 'Active'}</span>`;
            const initials = residentName.split(' ').filter(Boolean).map(word => word[0]).join('').substring(0, 2).toUpperCase() || '?';
            const avatarMarkup = hasValidImage
                ? `<img src="${IMAGE_BASE_PATH}${official.image.trim()}" alt="${residentName}" class="official-avatar">`
                : `<div class="official-avatar-fallback">${initials}</div>`;
            const termStart = formatDate(official.term_start);
            const termEnd = formatDate(official.term_end);
            const termBadge = getTermBadge(official.term_state) || 'Not set';
            const archiveInfo = official.is_archived
                ? `<div class="detail-block">
                        <span class="detail-label">Archive Reason</span>
                        <div class="detail-value">${official.archived_reason || 'Term ended'}</div>
                   </div>`
                : '';
            
            modalBody.innerHTML = `
                <div class="official-details">
                    <div class="official-modal-header">
                        ${avatarMarkup}
                        <div class="official-meta">
                            <h3>${residentName}</h3>
                            <span class="meta-subtitle">${official.position || 'Barangay Official'}</span>
                            <span>${official.position_description || chairmanship || ''}</span>
                        </div>
                        <div class="status-pill">
                            ${statusBadge}
                        </div>
                    </div>
                    <div class="view-grid">
                        <div class="detail-card">
                            <span class="detail-label">Contact Number</span>
                            <span class="detail-value">${contact}</span>
                        </div>
                        <div class="detail-card">
                            <span class="detail-label">Email</span>
                            <span class="detail-value">${email}</span>
                        </div>
                        <div class="detail-card">
                            <span class="detail-label">Chairmanship</span>
                            <span class="detail-value">${chairmanship}</span>
                        </div>
                        <div class="detail-card">
                            <span class="detail-label">Term Start</span>
                            <span class="detail-value">${termStart}</span>
                        </div>
                        <div class="detail-card">
                            <span class="detail-label">Term End</span>
                            <span class="detail-value">${termEnd}</span>
                        </div>
                        <div class="detail-card">
                            <span class="detail-label">Term Status</span>
                            <span class="detail-value">${termBadge}</span>
                        </div>
                    </div>
                    <div class="detail-block">
                        <span class="detail-label">Address</span>
                        <div class="detail-value">${address}</div>
                    </div>
                    ${archiveInfo}
                </div>
            `;
            showModalElement(document.getElementById('officialModal'));
        }
        
        // Edit official
        function editOfficial(id) {
            editingOfficialId = id;
            
            fetch(`../backend/api/officials/get.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data) {
                    populateEditForm(data.data);
                    showModalElement(document.getElementById('addOfficialModal'));
                } else {
                    console.error('Failed to load official details');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                console.error('Network error');
            });
        }
        
        // Populate edit form
        function populateEditForm(official) {
            let firstName = official.firstname || '';
            let lastName = official.lastname || '';

            if ((!firstName || !lastName) && official.fullname) {
                const parts = official.fullname.trim().split(' ');
                if (parts.length === 1) {
                    firstName = parts[0];
                } else if (parts.length > 1) {
                    firstName = parts[0];
                    lastName = parts.slice(1).join(' ');
                }
            }

            document.getElementById('firstName').value = firstName;
            document.getElementById('lastName').value = lastName;
            document.getElementById('position').value = official.position || '';
            document.getElementById('committee').value = official.chairmanship || '';
            document.getElementById('status').value = official.status || 'Active';
            document.getElementById('contactNumber').value = official.contact_number || '';
            document.getElementById('email').value = official.email || '';
            document.getElementById('address').value = official.address || '';
            document.getElementById('positionDescription').value = official.position_description || '';
            const termStartInput = document.getElementById('termStart');
            const termEndInput = document.getElementById('termEnd');
            if (termStartInput) {
                termStartInput.value = official.term_start || '';
            }
            if (termEndInput) {
                termEndInput.value = official.term_end || '';
            }
            const removeFlag = document.getElementById('removeImageFlag');
            if (removeFlag) removeFlag.value = '0';
            
            // Handle existing image display
            const imagePreview = document.getElementById('imagePreview');
            const img = imagePreview.querySelector('img');
            
            // Better image validation for edit form
            const hasValidImage = official.image && 
                                official.image !== 'null' && 
                                official.image !== '' && 
                                official.image !== null &&
                                official.image.trim() !== '';
            
            if (hasValidImage) {
                img.src = IMAGE_BASE_PATH + official.image.trim();
                img.onload = function() {
                    console.log('Edit form image loaded successfully:', this.src);
                    imagePreview.style.display = 'block';
                };
                img.onerror = function() {
                    console.log('Edit form image failed to load:', this.src);
                    imagePreview.style.display = 'none';
                };
                // Set src after setting event handlers
                img.src = IMAGE_BASE_PATH + official.image.trim();
            } else {
                img.src = '';
                imagePreview.style.display = 'none';
                console.log('No valid image for editing:', official.image);
            }
            
            // Update modal title and button
            document.querySelector('#addOfficialModal .modal-title').textContent = 'Edit Official';
            document.querySelector('#addOfficialModal .btn-pink').textContent = 'Update Official';
        }
        
        // Delete official
        function deleteOfficial(id, name) {
            if (confirm(`Are you sure you want to delete ${name}?\n\nThis action cannot be undone.`)) {
                fetch(`../backend/api/officials/delete.php?id=${id}`, {
                    method: 'DELETE'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Official deleted successfully!');
                        loadOfficials();
                    } else {
                        console.error(data.message || 'Failed to delete official');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    console.error('Network error');
                });
            }
        }

        function archiveOfficial(id) {
            if (!confirm('Archive this official? They will move to the Archived tab but remain in records.')) {
                return;
            }
            const reason = prompt('Archive reason (optional):', 'Term ended');
            const formData = new FormData();
            formData.append('id', id);
            if (reason) {
                formData.append('reason', reason);
            }
            fetch('../backend/api/officials/archive.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    throw new Error(data.message || 'Failed to archive official');
                }
                loadOfficials();
            })
            .catch(error => {
                console.error('Archive error:', error);
            });
        }
        
        // Removed showNotification function - using console logging instead
        
        // Show error in sections
        function showError(containerId, message) {
            const container = document.getElementById(containerId);
            if (!container) return;
            container.innerHTML = `
                <div class="error-state text-center">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Error</h3>
                    <p>${message}</p>
                </div>
            `;
        }
        
        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadOfficials();
            
            // Add event listeners with automatic search
            const debouncedSearch = debounceSearch(searchOfficials, 300);
            document.getElementById('positionFilter').addEventListener('change', applyFilters);
            document.getElementById('searchInput').addEventListener('input', debouncedSearch);
            const archivedYearSelect = document.getElementById('archivedYearFilter');
            if (archivedYearSelect) {
                archivedYearSelect.addEventListener('change', function() {
                    currentArchivedYear = this.value;
                    renderArchivedView();
                });
            }
            
            // Add email validation listener
            const emailInput = document.getElementById('email');
            if (emailInput) {
                emailInput.addEventListener('blur', function() {
                    const email = this.value.trim();
                    if (email && !isValidEmail(email)) {
                        this.style.borderColor = '#dc3545';
                        this.style.boxShadow = '0 0 0 0.2rem rgba(220, 53, 69, 0.25)';
                        
                        // Show error message
                        let errorMsg = this.parentElement.querySelector('.email-error');
                        if (!errorMsg) {
                            errorMsg = document.createElement('small');
                            errorMsg.className = 'email-error text-danger';
                            errorMsg.style.display = 'block';
                            errorMsg.style.marginTop = '5px';
                            this.parentElement.appendChild(errorMsg);
                        }
                        errorMsg.textContent = 'Please enter a valid email address (e.g., user@example.com)';
                    } else {
                        this.style.borderColor = '';
                        this.style.boxShadow = '';
                        
                        // Remove error message
                        const errorMsg = this.parentElement.querySelector('.email-error');
                        if (errorMsg) {
                            errorMsg.remove();
                        }
                    }
                });
            }
            
            const contactInput = document.getElementById('contactNumber');
            if (contactInput) {
                contactInput.addEventListener('input', function() {
                    const normalized = normalizeMobileNumber(this.value);
                    this.value = normalized;
                });
            }
            
            // Add click outside to close modal functionality
            setupModalClickOutside();
        });
        
        // Setup click outside modal functionality
        function setupModalClickOutside() {
            // Add/Edit Official Modal
            const addOfficialModal = document.getElementById('addOfficialModal');
            if (addOfficialModal) {
                addOfficialModal.addEventListener('click', function(event) {
                    // Check if click is on the modal backdrop (not the modal content)
                    if (event.target === this) {
                        closeAddModal();
                    }
                });
            }
            
            // View Official Modal
            const officialModal = document.getElementById('officialModal');
            if (officialModal) {
                officialModal.addEventListener('click', function(event) {
                    // Check if click is on the modal backdrop (not the modal content)
                    if (event.target === this) {
                        closeOfficialModal();
                    }
                });
            }
            
            // Add ESC key support for closing modals
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    // Close any open modal
                    if (addOfficialModal && addOfficialModal.classList.contains('show')) {
                        closeAddModal();
                    }
                    if (officialModal && officialModal.classList.contains('show')) {
                        closeOfficialModal();
                    }
                }
            });
        }
    </script>
    
    <!-- Pusher JavaScript Library -->
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    
    <!-- Pusher Integration Module -->
    <script src="assets/js/pusher-integration.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/pusher-pages.js?v=<?php echo time(); ?>"></script>
    
    <!-- Sidebar JavaScript for dropdown functionality -->
    <script src="components/sidebar.js?v=<?php echo time(); ?>"></script>
    
    <!-- Initialize Pusher for this page -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Pusher for officials page
            PusherPageConfigs.initializePage('officials');
        });
    </script>
    
</body>
</html>
