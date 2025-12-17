<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'certificates';

// Set header variables
$page_icon = 'fa-certificate';
$page_title = 'E-Certificates Management';

// Include admin header
include 'components/admin_header.php';
?>
            <!-- Single Unified Card -->
            <div class="admin-card">
                <div class="card-body">
                    <!-- Statistics Section -->
                    <div class="stats-section">
                        <div class="stats-grid">
                            <div class="stat-item pending">
                                <div class="stat-number" id="pendingCount">0</div>
                                <div class="stat-label">Pending Requests</div>
                            </div>
                            <div class="stat-item approved">
                                <div class="stat-number" id="approvedCount">0</div>
                                <div class="stat-label">Approved Requests</div>
                            </div>
                            <div class="stat-item declined">
                                <div class="stat-number" id="declinedCount">0</div>
                                <div class="stat-label">Declined Requests</div>
                            </div>
                            <div class="stat-item total">
                                <div class="stat-number" id="totalCount">0</div>
                                <div class="stat-label">Total Requests</div>
                            </div>
                        </div>
                    </div>

                    <!-- Reporting Section -->
                    <div class="reporting-section">
                        <div class="report-card">
                            <div class="report-card-header">
                                <div>
                                    <h4>Today's Transactions</h4>
                                    <p class="report-subtitle">Certificate requests submitted today</p>
                                </div>
                                <span class="report-summary" id="todayTransactionsSummary">Loading...</span>
                            </div>
                            <ul class="report-transaction-list" id="todayTransactionsList">
                                <li class="report-empty">
                                    <i class="fas fa-spinner fa-spin"></i> Loading today's transactions...
                                </li>
                            </ul>
                        </div>
                        <div class="report-card">
                            <div class="report-card-header">
                                <div>
                                    <h4>Monthly Highlights</h4>
                                    <p class="report-subtitle">Months with the most requests per certificate type</p>
                                </div>
                            </div>
                            <div class="highlight-list" id="monthlyHighlightsContainer">
                                <div class="report-empty">
                                    <i class="fas fa-spinner fa-spin"></i> Loading monthly highlights...
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Bar -->
                    <div class="action-bar">
                        <div class="action-buttons">
                            <button class="btn btn-pink" onclick="showCreateModal()">
                                <i class="fas fa-plus"></i> New Request
                            </button>
                        </div>
                    </div>
                    
                    <!-- Search and Filter Section -->
                    <div class="search-filter-section">
                        <div class="search-filter-row">
                            <div class="filter-controls-left">
                                <select id="statusFilter" class="filter-select">
                                    <option value="">All Statuses</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="declined">Declined</option>
                                </select>
                                <select id="typeFilter" class="filter-select">
                                    <option value="">All Types</option>
                                    <option value="clearance">Barangay Clearance</option>
                                    <option value="permit">Business Permit</option>
                                    <option value="indigency">Certificate of Indigency</option>
                                </select>
                                <div class="view-toggle">
                                    <button id="activeViewBtn" class="btn btn-primary active" onclick="switchView('active')">
                                        <i class="fas fa-list"></i> Active
                                    </button>
                                    <button id="archivedViewBtn" class="btn btn-secondary" onclick="switchView('archived')">
                                        <i class="fas fa-archive"></i> Archived
                                    </button>
                                </div>
                                <button class="btn btn-secondary" onclick="clearFilters()">
                                    <i class="fas fa-times"></i> Clear
                                </button>
                            </div>
                            <div class="search-controls-right">
                                <input type="text" id="searchInput" class="search-input" placeholder="Search by resident name...">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Content Section -->
                    <div class="content-section">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Resident</th>
                                        <th>Certificate Type</th>
                                        <th>Purpose</th>
                                        <th>Status</th>
                                        <th>Requested Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="certificatesTableBody">
                                    <tr>
                                        <td colspan="6" class="text-center">
                                            <div class="loading-spinner">
                                                <i class="fas fa-spinner fa-spin"></i> Loading...
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="pagination-wrapper">
                            <div class="pagination-info" id="paginationInfo">
                                Showing 0-0 of 0 entries
                            </div>
                            <div class="pagination" id="paginationControls">
                                <!-- Pagination buttons will be inserted here -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Create Certificate Request Modal -->
    <div id="certificateModal" class="modal compact-modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Create Certificate Request</h5>
                <button class="modal-close" onclick="closeCertificateModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="certificateForm">
                    <input type="hidden" id="requestId" name="id">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="residentSearchInput">Resident <span class="required">*</span></label>
                            <div class="resident-search-wrapper">
                                <input type="hidden" id="residentIdInput" name="resident_id">
                                <input type="text" id="residentSearchInput" class="resident-search-input" placeholder="Loading residents..." autocomplete="off" disabled>
                                <div class="resident-search-results" id="residentSearchResults"></div>
                                <small class="help-text" id="residentSearchHelp">Preparing resident list...</small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="certificateSelect">Certificate Type <span class="required">*</span></label>
                            <div class="select-wrapper">
                                <select id="certificateSelect" name="certificate_id" required>
                                    <option value="">Select Certificate Type</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Dynamic Fields Container -->
                    <div id="dynamicFieldsContainer">
                        <!-- Fields will be populated based on certificate type -->
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="purposeInput">Purpose</label>
                            <textarea id="purposeInput" name="purpose" placeholder="Purpose of the certificate request" rows="2"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="handledByInput">Handled By <span class="required">*</span></label>
                            <input type="text" id="handledByInput" name="handled_by" placeholder="Enter name of person handling this request" required>
                            <small class="help-text">This will appear on the certificate as the handler</small>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeCertificateModal()">Cancel</button>
                <button type="button" class="btn btn-pink" onclick="saveCertificateRequest()" id="saveBtn">
                    <i class="fas fa-save"></i> Create Request
                </button>
            </div>
        </div>
    </div>
    
    <!-- Additional Modal Styles -->
    <style>
    .select-wrapper {
        position: relative;
    }
    
    .select-wrapper select {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background: white;
        background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 4 5"><path fill="%23666" d="M2 0L0 2h4zm0 5L0 3h4z"/></svg>');
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 12px;
        padding-right: 40px;
    }
    
    .resident-search-wrapper {
        margin-bottom: 0.5rem;
        position: relative;
    }

    .resident-search-input {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 14px;
        margin-bottom: 8px;
        box-sizing: border-box;
        transition: all 0.2s ease;
        background: #fff;
    }

    .resident-search-results {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        max-height: 220px;
        overflow-y: auto;
        z-index: 20;
        display: none;
    }

    .resident-search-results.visible {
        display: block;
    }

    .resident-result-item {
        width: 100%;
        text-align: left;
        padding: 10px 14px;
        border: none;
        background: transparent;
        font-size: 0.95rem;
        cursor: pointer;
        transition: background 0.2s ease;
    }

    .resident-result-item:hover,
    .resident-result-item:focus {
        background: #f8f9fa;
        outline: none;
    }

    .resident-result-empty {
        padding: 12px 14px;
        color: #6c757d;
        font-size: 0.9rem;
    }
    
    .resident-search-input:focus {
        outline: none;
        border-color: #007bff;
    }
    
    .help-text {
        font-size: 0.8rem;
        color: #6c757d;
        margin-top: 0.25rem;
        display: block;
    }
    
    .form-group textarea {
        resize: vertical;
        min-height: 60px;
    }
    
    .required {
        color: #dc3545;
    }
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    }
    
    .form-group select:focus {
        outline: none;
        border-color: #007bff;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    }
    
    .form-group select option {
        padding: 8px 12px;
        background: white;
        color: #333;
    }
    
    .form-group select option:disabled {
        color: #999;
        background: #f5f5f5;
    }

    .view-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
    }
    .detail-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #6b7280;
    }
    .detail-value {
        font-size: 14px;
        font-weight: 600;
        color: #1f2937;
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
    
    /* Loading state */
    .form-group select.loading {
        background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="20" fill="none" stroke="%23007bff" stroke-width="4" stroke-dasharray="31.416" stroke-dashoffset="31.416"><animate attributeName="stroke-dasharray" dur="2s" values="0 31.416;15.708 15.708;0 31.416" repeatCount="indefinite"/><animate attributeName="stroke-dashoffset" dur="2s" values="0;-15.708;-31.416" repeatCount="indefinite"/></circle></svg>');
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 16px;
    }

    .reporting-section {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 25px;
    }

    .report-card {
        border: 1px solid #f0f0f0;
        border-radius: 12px;
        padding: 18px;
        background: #fdfcfe;
        box-shadow: 0 5px 18px rgba(149, 157, 165, 0.15);
    }

    .report-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 16px;
        gap: 10px;
    }

    .report-card-header h4 {
        margin: 0;
        font-size: 18px;
    }

    .report-subtitle {
        margin: 4px 0 0;
        font-size: 13px;
        color: #6b7280;
    }

    .report-summary {
        font-weight: 600;
        color: #7c3aed;
        font-size: 14px;
    }

    .report-print-btn {
        border: 1px solid #d1d5db;
        background: #fff;
        color: #374151;
        border-radius: 8px;
        padding: 6px 14px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }

    .report-print-btn i {
        font-size: 14px;
    }

    .report-print-btn:hover {
        background: #f3f4f6;
        color: #111827;
    }

    .report-transaction-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .report-transaction {
        padding: 12px;
        border-radius: 10px;
        background: #fff;
        border: 1px solid #f1f1f1;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .report-transaction-main {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .report-resident {
        font-weight: 600;
        font-size: 15px;
    }

    .report-certificate {
        font-size: 13px;
        color: #6b7280;
    }

    .report-purpose {
        margin: 0;
        font-size: 13px;
        color: #4b5563;
    }

    .report-meta {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .report-time {
        font-size: 12px;
        color: #6b7280;
    }

    .report-empty {
        text-align: center;
        padding: 20px;
        font-size: 14px;
        color: #6b7280;
        background: #fff;
        border-radius: 10px;
        border: 1px dashed #d1d5db;
    }

    .highlight-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .highlight-item {
        padding: 14px;
        border-radius: 10px;
        background: #fff;
        border: 1px solid #f1f1f1;
    }

    .highlight-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 6px;
    }

    .highlight-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .highlight-type {
        font-weight: 600;
        font-size: 15px;
    }

    .highlight-count {
        font-size: 24px;
        font-weight: 700;
        color: #2563eb;
    }

    .highlight-meta {
        font-size: 13px;
        color: #4b5563;
    }

    @media (max-width: 768px) {
        .reporting-section {
            grid-template-columns: 1fr;
        }
    }
    
    /* Statistics styles now handled by statistics.css */
    </style>
    
    <!-- Include unified statistics CSS -->
    <link rel="stylesheet" href="assets/css/statistics.css">
    
    <!-- Pusher JavaScript Library -->
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    
    <!-- Pusher Integration Module -->
    <script src="assets/js/pusher-integration.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/pusher-pages.js?v=<?php echo time(); ?>"></script>
    
    <!-- JavaScript files -->
    <script src="components/sidebar.js?v=<?php echo time(); ?>"></script>
    <!-- Removed admin-modals.js - no longer using custom modals -->
    <script src="assets/js/certificate-management.js?v=<?php echo time(); ?>"></script>
    
    <!-- Force correct sidebar highlighting -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Wait for sidebar.js to initialize first
            setTimeout(() => {
                // Remove active class from all nav items
                const navItems = document.querySelectorAll('.sidebar .nav-item');
                navItems.forEach(item => item.classList.remove('active'));
                
                // Add active class to certificates nav item
                const certificatesNav = document.querySelector('a[href*="certificates.php"]');
                if (certificatesNav) {
                    certificatesNav.classList.add('active');
                }
                
                console.log('Certificates page: Sidebar highlighting updated');
            }, 100);
            
            // Initialize Pusher for certificates page
            PusherPageConfigs.initializePage('certificates');
        });
        
    </script>
</body>
</html>
