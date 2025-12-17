<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'blotter';

// Set header variables
$page_icon = 'fa-exclamation-triangle';
$page_title = 'Blotter Management';

// Include admin header
include 'components/admin_header.php';

$ph_locations_json = @file_get_contents(__DIR__ . '/assets/data/philippines-locations.json');
?>
            <!-- Single Unified Card -->
            <div class="admin-card">
                <div class="card-body">
                    <!-- Reporting Section -->
                    <div class="reporting-section">
                        <div class="report-card">
                            <div class="report-card-header">
                                <div>
                                    <h4>Today's Reports</h4>
                                    <p class="report-subtitle">Incidents filed within the last 24 hours</p>
                                </div>
                                <span class="report-summary" id="todayBlotterSummary">Loading...</span>
                            </div>
                            <ul class="report-transaction-list" id="todayBlotterList">
                                <li class="report-empty">
                                    <i class="fas fa-spinner fa-spin"></i> Loading today's blotter cases...
                                </li>
                            </ul>
                        </div>
                        <div class="report-card">
                            <div class="report-card-header">
                                <div>
                                    <h4>Monthly Report Totals</h4>
                                    <p class="report-subtitle">Total blotter reports filed each month</p>
                                </div>
                                <button type="button" class="report-print-btn" id="printBlotterHighlightsBtn">
                                    <i class="fas fa-print"></i> Print
                                </button>
                            </div>
                            <div class="highlight-list" id="blotterHighlightsContainer">
                                <div class="report-empty">
                                    <i class="fas fa-spinner fa-spin"></i> Loading monthly highlights...
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Bar -->
                    <div class="action-bar">
                        <div class="action-buttons">
                            <button class="btn btn-pink" id="btnOpenCreate" onclick="showCreateModal()">
                                <i class="fas fa-plus"></i> New Blotter Record
                            </button>
                        </div>
                    </div>

                    <!-- Search and Filter Section -->
                    <div class="search-filter-section">
                        <div class="search-filter-row">
                            <div class="filter-controls-left">
                                <select id="statusFilter" class="filter-select">
                                    <option value="">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="ongoing">Ongoing</option>
                                    <option value="resolved">Resolved</option>
                                </select>
                                <select id="purokFilter" class="filter-select">
                                    <option value="">All Puroks</option>
                                    <option value="1">1</option>
                                    <option value="2">2</option>
                                    <option value="3">3</option>
                                    <option value="4">4</option>
                                    <option value="5">5</option>
                                    <option value="6">6</option>
                                    <option value="7">7</option>
                                </select>
                                <div class="date-filter-group">
                                    <label>From Date</label>
                                    <input type="date" id="fromDate" class="filter-input">
                                </div>
                                <div class="date-filter-group">
                                    <label>To Date</label>
                                    <input type="date" id="toDate" class="filter-input">
                                </div>
                                <button class="btn btn-secondary" id="btnClearFilters">
                                    <i class="fas fa-times"></i> Clear Filters
                                </button>
                            </div>
                            <div class="search-controls-right">
                                <input type="text" id="searchInput" placeholder="Search by code, description, or purok..." class="search-input">
                            </div>
                        </div>
                    </div>

                    <!-- Content Section -->
                    <div class="content-section">
                        <div class="table-responsive">
                            <table class="data-table" id="blotterTable">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Time of Incident</th>
                                        <th>Description</th>
                                        <th>Purok</th>
                                        <th>Status</th>
                                        <th>Filed Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="7" class="text-center">
                                            <div class="loading-spinner">
                                                <i class="fas fa-spinner fa-spin"></i> Loading blotter records...
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="pagination-wrapper">
                            <div class="pagination-info" id="resultsInfo">Showing 0-0 of 0 entries</div>
                            <div class="pagination" id="pagination"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div> <!-- End content-wrapper -->
    </div> <!-- End main-content -->

    <style>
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

        /* New search-filter row layout */
        .search-filter-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .filter-controls-left {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .search-controls-right {
            display: flex;
            align-items: center;
            min-width: 300px;
        }

        .search-controls-right .search-input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
        }

        .filter-select {
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
            min-width: 120px;
        }

        .date-filter-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 140px;
        }

        .date-filter-group label {
            font-size: 12px;
            font-weight: 600;
            color: #495057;
            margin: 0;
        }

        .date-filter-group input[type="date"] {
            padding: 8px 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 13px;
            background: #fff;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .date-filter-group input[type="date"]:focus {
            border-color: #007bff;
            outline: 0;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .search-filter-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-controls-left {
                justify-content: center;
            }
            
            .search-controls-right {
                min-width: auto;
            }
        }

        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-weight: 600; color: #555; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
        .form-group input, .form-group select, .form-group textarea { padding: 10px 12px; border: 1px solid #ced4da; border-radius: 6px; }
        .form-group textarea { min-height: 100px; resize: vertical; }

        .participants-list { margin-top: 8px; }
        .participant-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 12px;
            background: #fafafa;
        }
        .participant-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .participant-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 8px; }
        .inline { display: flex; align-items: center; gap: 8px; }
        .muted { color: #666; font-size: 13px; }
        .resident-selected { display: none; }

        .nr-address-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 8px;
            margin-bottom: 8px;
        }

        .nr-address-select {
            width: 100%;
            padding: 9px 10px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            background: #fff;
        }

        .nr-address-select:disabled {
            background: #f5f5f5;
            cursor: not-allowed;
        }

        .nr-address-details {
            width: 100%;
            padding: 9px 10px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            margin-bottom: 4px;
        }

        .nr-address-summary {
            font-size: 12px;
            color: #555;
            font-style: italic;
            min-height: 1rem;
        }

        .suggest-wrap { position: relative; width: 100%; }
        .suggest-wrap .resident-search { width: 100%; }
        .suggest-box {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #fff;
            border: 1px solid #e9ecef;
            border-top: none;
            z-index: 1100;
            max-height: 220px;
            overflow-y: auto;
            border-bottom-left-radius: 6px;
            border-bottom-right-radius: 6px;
            box-shadow: 0 6px 16px rgba(0,0,0,0.08);
        }
        .suggest-item { padding: 8px 10px; cursor: pointer; display: flex; justify-content: space-between; gap: 10px; }
        .suggest-item:hover { background: #f8f9fa; }

        /* Fix for excessive page height */
        body {
            overflow-x: hidden;
        }
        
        .main-content {
            min-height: auto !important;
        }
        
        .modal {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            height: 100% !important;
        }

        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .participant-grid { grid-template-columns: 1fr; }
        }

        /* Blotter view modal styles */
        .blotter-view-modal {
            width: min(620px, 92vw);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(15, 23, 42, 0.35);
        }

        .blotter-view-modal .modal-header {
            background: linear-gradient(135deg, #fe4d8c, #ff6fb4);
            color: #fff;
            border-bottom: none;
        }

        .blotter-view-body {
            background: #fff;
            padding: 0;
        }

        .blotter-view-card {
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .blotter-view-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .summary-label {
            margin: 0;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #9ca3af;
        }

        .blotter-view-summary h3 {
            margin: 4px 0 0;
            font-size: 1.35rem;
            color: #111827;
        }

        .status-chip {
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.3);
            color: #fff;
            text-transform: capitalize;
        }

        .status-chip.status-resolved { background: rgba(16, 185, 129, 0.25); color: #059669; }
        .status-chip.status-ongoing,
        .status-chip.status-under { background: rgba(59, 130, 246, 0.2); color: #2563eb; }
        .status-chip.status-pending { background: rgba(249, 115, 22, 0.2); color: #c2410c; }
        .status-chip.status-closed { background: rgba(107, 114, 128, 0.2); color: #374151; }

        .blotter-info-lines {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 14px;
            border-radius: 12px;
            background: #fff4f8;
        }

        .info-line {
            display: flex;
            justify-content: space-between;
            font-size: 0.92rem;
            color: #374151;
            gap: 12px;
        }

        .info-line span:first-child {
            color: #9ca3af;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.08em;
        }

        .blotter-description {
            border-radius: 12px;
            background: #fdf2f8;
            padding: 14px;
        }

        .section-label {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #9ca3af;
            margin-bottom: 6px;
        }

        .blotter-description p {
            margin: 0;
            color: #374151;
            line-height: 1.6;
            font-size: 0.95rem;
            white-space: pre-line;
        }

        .participants-compact {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .participants-compact .participant-item {
            border: 1px solid #ffe3ee;
            border-radius: 10px;
            padding: 10px 12px;
            background: #fff;
        }

        .participants-compact .participant-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .participants-compact .participant-name {
            font-weight: 600;
            color: #111827;
        }

        .participants-compact .participant-role {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 4px 10px;
            border-radius: 999px;
            background: #ffe4ed;
            color: #c0265d;
        }

        .participants-compact .participant-contact,
        .participants-compact .participant-handled {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 4px;
        }

        .participants-compact .no-participants {
            text-align: center;
            padding: 14px;
            border: 1px dashed #fbcfe8;
            border-radius: 10px;
            color: #9ca3af;
            background: #fff;
        }

        .simple-footer {
            justify-content: flex-end;
        }

        @media (max-width: 576px) {
            .blotter-view-card {
                padding: 18px 16px;
            }
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">

    <!-- Blotter Modal -->
    <div class="modal compact-modal" id="blotterModal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">New Blotter</h5>
                <button type="button" class="modal-close close" onclick="closeModal()" aria-label="Close blotter form">
                    &times;
                </button>
            </div>
            <div class="modal-body">
                <form id="blotterForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="blotterCode">Code</label>
                            <input type="text" id="blotterCode" name="blotterCode" placeholder="e.g., B-2025-001" readonly title="Auto-generated">
                        </div>
                        <div class="form-group">
                            <label for="blotterTime">Time of Incident</label>
                            <input type="datetime-local" id="blotterTime" name="blotterTime" required>
                        </div>
                        <div class="form-group">
                            <label for="blotterPurok">Purok</label>
                            <select id="blotterPurok" name="blotterPurok" required>
                                <option value="">Select Purok</option>
                                <option value="1">Purok 1</option>
                                <option value="2">Purok 2</option>
                                <option value="3">Purok 3</option>
                                <option value="4">Purok 4</option>
                                <option value="5">Purok 5</option>
                                <option value="6">Purok 6</option>
                                <option value="7">Purok 7</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" required>
                                <option value="Pending">Pending</option>
                                <option value="Under Investigation">Under Investigation</option>
                                <option value="Resolved">Resolved</option>
                                <option value="Closed">Closed</option>
                            </select>
                        </div>
                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label for="blotterDescription">Description</label>
                            <textarea id="blotterDescription" name="blotterDescription" placeholder="Describe the incident..." required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="blotterFileDate">Filed Date</label>
                            <input type="date" id="blotterFileDate" name="blotterFileDate" required>
                        </div>
                    </div>

                    <!-- Participants (Blotter Reference) -->
                    <div class="form-section" style="margin-top:20px;">
                        <h3 style="margin:0 0 10px; font-size:16px; color:#333; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-users"></i> Participants
                        </h3>
                        <p style="color:#666; font-size:13px; margin:0 0 10px;">Add complainants, suspects, or witnesses. You can add residents or non-residents.</p>
                        <div id="participantsList" class="participants-list" style="display:flex; flex-direction:column; gap:12px;"></div>
                        <button type="button" class="btn btn-secondary" id="btnAddParticipant"><i class="fas fa-user-plus"></i> Add Participant</button>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button class="btn btn-pink" id="btnSave">
                    <i class="fas fa-save"></i> <span id="saveButtonText">Save</span>
                </button>
            </div>
        </div>
    </div>

    <script src="components/sidebar.js"></script>
    <script src="assets/js/mobile-nav.js"></script>
    <script>
        window.PH_ADDRESS_DATA = <?php echo $ph_locations_json ? $ph_locations_json : 'null'; ?>;
        // State and API base
        const state = { rows: [] };
        const API_LIST = '../backend/api/blotter/list.php';
        const API_CREATE = '../backend/api/blotter/create.php';
        const API_GET = '../backend/api/blotter/get.php';
        const API_UPDATE = '../backend/api/blotter/update.php';
        const API_DELETE = '../backend/api/blotter/delete.php';
        const API_REPORT = '../backend/api/blotter/report.php';
        const API_PRINT = '../backend/api/blotter/print.php';
        state.editId = null;
        let blotterMonthlyReports = [];

        function escapeHtml(str) {
            if (typeof str !== 'string') {
                return '';
            }
            return str.replace(/[&<>"']/g, (char) => {
                switch (char) {
                    case '&': return '&amp;';
                    case '<': return '&lt;';
                    case '>': return '&gt;';
                    case '"': return '&quot;';
                    case '\'': return '&#039;';
                    default: return char;
                }
            });
        }

        function titleCase(value) {
            if (typeof value !== 'string') return '';
            return value.toLowerCase().replace(/\b\w/g, char => char.toUpperCase());
        }

        function normalizeDateValue(value) {
            if (!value) return null;
            if (value instanceof Date) {
                return isNaN(value) ? null : value;
            }
            if (typeof value !== 'string') {
                return null;
            }
            const normalized = value.includes('T') ? value : value.replace(' ', 'T');
            const date = new Date(normalized);
            if (!isNaN(date)) return date;
            const fallback = new Date(value);
            return isNaN(fallback) ? null : fallback;
        }

        function formatDateTimeValue(value) {
            const date = normalizeDateValue(value);
            if (!date) return 'N/A';
            return date.toLocaleString('en-US', {
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        function formatDateValue(value, options) {
            const date = normalizeDateValue(value);
            if (!date) return 'N/A';
            return date.toLocaleDateString('en-US', options || {
                month: 'long',
                day: 'numeric',
                year: 'numeric'
            });
        }

        function getStatusBadge(status) {
            const statusText = status || 'Unknown';
            const slug = statusText.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-');
            return `<span class="status-badge status-${slug}">${escapeHtml(titleCase(statusText))}</span>`;
        }

        function renderTable() {
            const tbody = document.querySelector('#blotterTable tbody');
            if (!tbody) {
                console.error('Table tbody not found!');
                return;
            }
            
            tbody.innerHTML = '';
            
            if (!state.rows.length) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 7;
                td.style.textAlign = 'center';
                td.style.padding = '20px';
                td.innerHTML = '<i class="fas fa-info-circle"></i> No blotter records found.';
                tr.appendChild(td);
                tbody.appendChild(tr);
                return;
            }
            
            state.rows.forEach((row, index) => {
                const tr = document.createElement('tr');
                tr.dataset.id = row.Blotter_ID || row.blotter_id || '';
                
                // Format date and time
                const formatDateTime = (dateTimeStr) => {
                    if (!dateTimeStr) return '';
                    try {
                        const date = new Date(dateTimeStr);
                        return date.toLocaleString();
                    } catch (e) {
                        return dateTimeStr;
                    }
                };
                
                const formatDate = (dateStr) => {
                    if (!dateStr) return '';
                    try {
                        const date = new Date(dateStr);
                        return date.toLocaleDateString();
                    } catch (e) {
                        return dateStr;
                    }
                };
                
                tr.innerHTML = `
                    <td><strong>${row.blotterCode || 'N/A'}</strong></td>
                    <td>${formatDateTime(row.blotterTime)}</td>
                    <td>${(row.blotterDescription || '').substring(0, 100)}${(row.blotterDescription || '').length > 100 ? '...' : ''}</td>
                    <td>Purok ${row.blotterPurok || 'N/A'}</td>
                    <td><span class="status-badge status-${(row.status || '').toLowerCase().replace(/\s+/g, '-')}">${row.status || 'Pending'}</span></td>
                    <td>${formatDate(row.blotterFileDate)}</td>
                    <td>
                        <div class="table-actions">
                            <button class="btn btn-sm btn-primary" data-action="print" title="Print Case"><i class="fas fa-print"></i></button>
                            <button class="btn btn-sm btn-info" data-action="view" title="View Details"><i class="fas fa-eye"></i></button>
                            <button class="btn btn-sm btn-warning" data-action="edit" title="Edit Record"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-sm btn-danger" data-action="delete" title="Delete Record"><i class="fas fa-trash-alt"></i></button>
                        </div>
                    </td>`;
                tbody.appendChild(tr);
            });
            
            // Update results info
            const resultsInfo = document.getElementById('resultsInfo');
            if (resultsInfo) {
                resultsInfo.textContent = `Showing ${state.rows.length} entries`;
            }
        }

        async function loadBlotterReports() {
            const list = document.getElementById('todayBlotterList');
            const highlights = document.getElementById('blotterHighlightsContainer');
            const summary = document.getElementById('todayBlotterSummary');

            if (list) {
                list.innerHTML = `
                    <li class="report-empty">
                        <i class="fas fa-spinner fa-spin"></i> Loading today's blotter cases...
                    </li>
                `;
            }

            if (highlights) {
                highlights.innerHTML = `
                    <div class="report-empty">
                        <i class="fas fa-spinner fa-spin"></i> Loading monthly highlights...
                    </div>
                `;
            }

            if (summary) {
                summary.textContent = 'Loading...';
            }

            try {
                const res = await fetch(API_REPORT);
                const data = await res.json();
                if (!data?.success) {
                    throw new Error(data?.message || 'Failed to load blotter reports');
                }

                const todayCases = data.data?.today_cases || [];
                const todaySummary = data.data?.today_summary || {};
                const highlightsData = data.data?.monthly_reports || [];

                blotterMonthlyReports = highlightsData;

                renderTodayBlotterCases(todayCases, todaySummary);
                renderBlotterMonthlyHighlights(highlightsData);
            } catch (error) {
                console.error('Failed to load blotter reports', error);
                blotterMonthlyReports = [];
                if (list) {
                    list.innerHTML = `
                        <li class="report-empty">
                            <i class="fas fa-exclamation-circle"></i>
                            ${escapeHtml(error.message || 'Unable to load today\'s cases.')}
                        </li>
                    `;
                }
                if (highlights) {
                    highlights.innerHTML = `
                        <div class="report-empty">
                            <i class="fas fa-exclamation-circle"></i>
                            ${escapeHtml(error.message || 'Unable to load highlights.')}
                        </div>
                    `;
                }
                if (summary) {
                    summary.textContent = 'Unavailable';
                }
            }
        }

        function renderTodayBlotterCases(cases, summary = {}) {
            const list = document.getElementById('todayBlotterList');
            const summaryElement = document.getElementById('todayBlotterSummary');
            if (!list) return;

            const total = summary.total ?? cases.length;
            if (summaryElement) {
                summaryElement.textContent = total === 1 ? '1 case today' : `${total} cases today`;
            }

            if (!cases.length) {
                list.innerHTML = `
                    <li class="report-empty">
                        <i class="fas fa-info-circle"></i>
                        No blotter reports have been filed today.
                    </li>
                `;
                return;
            }

            list.innerHTML = cases.map((item) => {
                const purokLabel = item.purok ? `Purok ${escapeHtml(item.purok)}` : 'Purok N/A';
                const description = item.description ? escapeHtml(item.description) : 'No description provided.';
                const timeline = formatDateTimeValue(item.incident_time || item.filed_at);
                const statusBadge = getStatusBadge(item.status);

                return `
                    <li class="report-transaction">
                        <div class="report-transaction-main">
                            <div>
                                <div class="report-resident">${escapeHtml(item.blotter_code || 'Uncoded case')}</div>
                                <div class="report-certificate">${purokLabel}</div>
                            </div>
                            <div class="report-meta">
                                <span class="report-time"><i class="far fa-clock"></i> ${timeline}</span>
                                ${statusBadge}
                            </div>
                        </div>
                        <div class="report-purpose">
                            <i class="fas fa-quote-left"></i> ${description}
                        </div>
                    </li>
                `;
            }).join('');
        }

        function renderBlotterMonthlyHighlights(highlights) {
            const container = document.getElementById('blotterHighlightsContainer');
            if (!container) return;
            blotterMonthlyReports = highlights || [];

            if (!highlights.length) {
                container.innerHTML = `
                    <div class="report-empty">
                        <i class="fas fa-info-circle"></i>
                        Not enough data to build monthly highlights yet.
                    </div>
                `;
                return;
            }

            container.innerHTML = highlights.map((item, index) => {
                const monthLabel = escapeHtml(item.month_label || '—');
                const count = item.case_count ?? 0;

                return `
                    <div class="highlight-item">
                        <div class="highlight-header">
                            <div>
                                <div class="highlight-type">${monthLabel}</div>
                                <div class="highlight-meta">
                                    Total blotter reports filed
                                </div>
                            </div>
                            <div class="highlight-header-actions">
                                <div class="highlight-count">${count}</div>
                                <button type="button" class="report-print-btn highlight-print-btn" data-highlight="${index}">
                                    <i class="fas fa-print"></i> Print
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            container.querySelectorAll('.highlight-print-btn').forEach(button => {
                button.addEventListener('click', () => {
                    const idx = parseInt(button.dataset.highlight, 10);
                    printBlotterMonthlyHighlights(idx);
                });
            });
        }

        function printBlotterMonthlyHighlights(index) {
            if (!blotterMonthlyReports.length) {
                alert('There are no monthly blotter report entries to print yet.');
                return;
            }

            const highlight = blotterMonthlyReports[index];
            if (!highlight) {
                alert('Unable to find the selected monthly report.');
                return;
            }

            const printWindow = window.open('', '_blank', 'width=900,height=700');
            if (!printWindow) {
                alert('Please allow pop-ups to print the monthly report.');
                return;
            }

            const generatedAt = new Date().toLocaleString();
            const monthLabel = escapeHtml(highlight.month_label || '—');
            const count = highlight.case_count ?? 0;

            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="utf-8">
                    <title>Blotter Monthly Report</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; color: #111827; }
                        h1 { margin-bottom: 4px; }
                        .meta { color: #6b7280; font-size: 13px; margin-bottom: 20px; }
                        table { width: 100%; border-collapse: collapse; }
                        th, td { border: 1px solid #d1d5db; padding: 10px; text-align: left; font-size: 14px; }
                        th { background: #f3f4f6; text-transform: uppercase; font-size: 12px; letter-spacing: 0.08em; }
                        tr:nth-child(even) td { background: #fafafa; }
                    </style>
                </head>
                <body>
                    <h1>${monthLabel} Blotter Report</h1>
                    <div class="meta">Generated on ${generatedAt}</div>
                    <table>
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Total Reports</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>${monthLabel}</td>
                                <td>${count}</td>
                            </tr>
                        </tbody>
                    </table>
                </body>
                </html>
            `);

            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
        }

        // ===== Resident search (suggest) =====
        const API_RESIDENTS = '../backend/api/residents/quick_search.php';
        function debounce(fn, ms){ let t; return function(...args){ clearTimeout(t); t=setTimeout(()=>fn.apply(this,args), ms); } }
        async function queryResidents(term){
            const url = `${API_RESIDENTS}?search=${encodeURIComponent(term)}&limit=8`;
            const res = await fetch(url);
            const json = await res.json();
            if (json && json.success && json.data && Array.isArray(json.data.residents)) return json.data.residents;
            return [];
        }
        function attachResidentSearch(card){
            const input = card.querySelector('.resident-search');
            const box = card.querySelector('.suggest-box');
            const hiddenId = card.querySelector('.participant-resident-id');
            const selectedText = card.querySelector('.resident-selected');
            if (!input || !box || !hiddenId) return;
            const render = (rows)=>{
                if (!rows.length){
                    box.innerHTML = '<div class="suggest-item"><span class="muted">No residents found</span></div>';
                    box.style.display='block';
                    return;
                }
                box.innerHTML = rows.map(r=>{
                    const name = [capitalizeNames(r.Firstname), capitalizeNames(r.Middlename), capitalizeNames(r.Lastname)].filter(Boolean).join(' ');
                    const purok = r.Purok_Name ? ` • Purok ${r.Purok_Name}` : '';
                    const meta = r.Email ? r.Email : (r.Mobile_Number||'');
                    return `<div class="suggest-item" data-id="${r.Resident_ID||r.id||''}" data-name="${name}"><span>${name}</span><span class="muted">${meta}${purok}</span></div>`;
                }).join('');
                box.style.display='block';
                box.querySelectorAll('.suggest-item').forEach(item=>{
                    item.addEventListener('click', ()=>{
                        hiddenId.value = item.getAttribute('data-id') || '';
                        input.value = item.getAttribute('data-name') || '';
                        // Do not show any 'Selected' text
                        if (selectedText) selectedText.textContent = '';
                        box.style.display='none';
                        box.innerHTML='';
                    });
                });
            };
            const onInput = debounce(async ()=>{
                const term = input.value.trim();
                if (term.length < 2){
                    // Hide suggest and clear selection if user cleared input
                    box.style.display='none';
                    box.innerHTML='';
                    if (hiddenId) hiddenId.value = '';
                    if (selectedText) selectedText.textContent = '';
                    return;
                }
                try{
                    const rows = await queryResidents(term);
                    render(rows);
                }catch(e){
                    console.error('Resident search failed', e);
                    box.style.display='none';
                }
            }, 250);
            input.addEventListener('input', onInput);
            input.addEventListener('focus', ()=>{
                // If nothing selected but the input has a browser-autofilled value, clear it
                if (!hiddenId.value && input.value) {
                    input.value = '';
                    if (selectedText) selectedText.textContent = '';
                }
                if (input.value.trim().length>=2) onInput();
            });
            document.addEventListener('click', (ev)=>{ if (!card.contains(ev.target)) { box.style.display='none'; }});
        }


        function generateBlotterCode() {
            const now = new Date();
            const year = now.getFullYear();
            const storageKey = `blotterSeq-${year}`;
            let seq = parseInt(localStorage.getItem(storageKey) || '0', 10);

            // Optional: derive initial seq from current table if higher exists
            try {
                const codes = Array.from(document.querySelectorAll('#blotterTable tbody tr td:first-child'))
                    .map(td => td.textContent || '')
                    .filter(code => code.startsWith(`B-${year}-`));
                const maxFromTable = codes.reduce((max, code) => {
                    const part = code.split('-')[2];
                    const num = parseInt(part, 10);
                    return isNaN(num) ? max : Math.max(max, num);
                }, 0);
                if (maxFromTable > seq) seq = maxFromTable;
            } catch (e) { /* ignore */ }

            seq += 1;
            localStorage.setItem(storageKey, String(seq));
            const padded = String(seq).padStart(3, '0');
            return `B-${year}-${padded}`;
        }

        const modal = document.getElementById('blotterModal');

        function updateBodyModalState() {
            const anyOpenModal = document.querySelector('.modal.show');
            if (anyOpenModal) {
                document.body.classList.add('modal-open');
            } else {
                document.body.classList.remove('modal-open');
            }
        }
        
        function showCreateModal() {
            document.getElementById('modalTitle').innerHTML = 'New Blotter';
            document.getElementById('btnSave').innerHTML = '<i class="fas fa-save"></i> Save Blotter';
            document.getElementById('btnSave').className = 'btn btn-pink';
            document.getElementById('blotterForm').reset();
            const codeInput = document.getElementById('blotterCode');
            if (codeInput) codeInput.value = generateBlotterCode();
            participantsList().innerHTML = '';
            state.editId = null;
            modal.classList.add('show');
            updateBodyModalState();
        }
        
        function openCreate() {
            showCreateModal();
        }
        function closeModal() { 
            modal.classList.remove('show'); 
            updateBodyModalState();
        }

        document.getElementById('btnOpenCreate')?.addEventListener('click', openCreate);
        // Participants logic
        const participantsList = () => document.querySelector('#participantsList');

        function normalizeLocationCollection(collection) {
            if (!collection) return [];
            if (Array.isArray(collection)) return collection;
            if (Array.isArray(collection.value)) return collection.value;
            if (typeof collection === 'object') return Object.values(collection);
            return [];
        }

        function normalizePhAddressData(raw) {
            if (!raw) return null;
            return {
                regions: normalizeLocationCollection(raw.regions),
                provinces: normalizeLocationCollection(raw.provinces),
                localities: normalizeLocationCollection(raw.localities)
            };
        }

        let phAddressDataCache = normalizePhAddressData(window.PH_ADDRESS_DATA) || null;

        async function getPhAddressData() {
            if (phAddressDataCache) return phAddressDataCache;
            try {
                // Fallback to fetching the static JSON file when PHP embedding fails
                const res = await fetch('assets/data/philippines-locations.json', { cache: 'no-store' });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const json = await res.json();
                phAddressDataCache = normalizePhAddressData(json);
                return phAddressDataCache;
            } catch (err) {
                console.error('Philippine location data is not available.', err);
                return null;
            }
        }

        function fillAddressRegions(select, regions = [], selectedCode = '') {
            if (!select) return;
            const previous = select.value;
            select.innerHTML = `<option value="">Select Region</option>`;
            regions.slice().sort((a, b) => a.regionName.localeCompare(b.regionName)).forEach(region => {
                const opt = document.createElement('option');
                opt.value = region.code;
                opt.textContent = `${region.regionName} - ${region.name}`;
                if ((selectedCode && selectedCode === region.code) || (!selectedCode && previous === region.code)) {
                    opt.selected = true;
                }
                select.appendChild(opt);
            });
            select.disabled = false;
        }

        function fillAddressProvinces(select, data, regionCode, selectedCode = '') {
            if (!select) return;
            select.innerHTML = `<option value="">Select Province</option>`;
            if (!regionCode) {
                select.disabled = true;
                return;
            }
            const provinces = (data?.provinces || []).filter(p => p.regionCode === regionCode);
            provinces.slice().sort((a, b) => a.name.localeCompare(b.name)).forEach(province => {
                const opt = document.createElement('option');
                opt.value = province.code;
                opt.textContent = province.name;
                if (selectedCode && selectedCode === province.code) opt.selected = true;
                select.appendChild(opt);
            });
            select.disabled = false;
        }

        function fillAddressLocalities(select, data, provinceCode, selectedCode = '') {
            if (!select) return;
            select.innerHTML = `<option value="">Select City / Municipality</option>`;
            if (!provinceCode) {
                select.disabled = true;
                return;
            }
            const localities = (data?.localities || []).filter(loc => loc.provinceCode === provinceCode);
            localities.slice().sort((a, b) => a.name.localeCompare(b.name)).forEach(locality => {
                const opt = document.createElement('option');
                opt.value = locality.code;
                opt.textContent = locality.name;
                if (selectedCode && selectedCode === locality.code) opt.selected = true;
                select.appendChild(opt);
            });
            select.disabled = false;
        }

        function escapeRegExp(str = '') {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        function buildAddressRemainder(address = '', names = []) {
            let remainder = address;
            names.filter(Boolean).forEach(name => {
                const pattern = new RegExp(escapeRegExp(name), 'ig');
                remainder = remainder.replace(pattern, ' ');
            });
            return remainder.replace(/\s+,/g, ',').replace(/,+/g, ',').replace(/\s{2,}/g, ' ').replace(/^\s*,\s*|\s*,\s*$/g, '').trim();
        }

        function updateNonResidentAddressSummary(card) {
            const details = card.querySelector('.nr-address-details')?.value.trim();
            const regionSelect = card.querySelector('.nr-address-region');
            const provinceSelect = card.querySelector('.nr-address-province');
            const localitySelect = card.querySelector('.nr-address-locality');
            const hiddenInput = card.querySelector('.nr-address');
            const summary = card.querySelector('.nr-address-summary');
            const parts = [];
            if (details) parts.push(details);
            if (localitySelect && localitySelect.value) parts.push(localitySelect.selectedOptions[0].text);
            if (provinceSelect && provinceSelect.value) parts.push(provinceSelect.selectedOptions[0].text);
            if (regionSelect && regionSelect.value) parts.push(regionSelect.selectedOptions[0].text);
            const composed = parts.join(', ').replace(/\s+,/g, ',').replace(/,+/g, ',').replace(/,\s*,/g, ', ').trim().replace(/^,|,$/g, '').trim();
            if (hiddenInput) hiddenInput.value = composed;
            if (summary) summary.textContent = composed ? `Selected: ${composed}` : '';
        }

        function setNonResidentAddressValue(card, address) {
            const hiddenInput = card.querySelector('.nr-address');
            const summary = card.querySelector('.nr-address-summary');
            if (hiddenInput) hiddenInput.value = address || '';
            if (summary) summary.textContent = address ? `Selected: ${address}` : '';
            if (address) {
                card.setAttribute('data-pending-address', address);
                if (phAddressDataCache) {
                    applyAddressStringToSelectors(card, address, phAddressDataCache);
                }
            }
        }

        async function applyAddressStringToSelectors(card, address, dataOverride = null) {
            const data = dataOverride || await getPhAddressData();
            if (!data || !address) return;
            const regionSelect = card.querySelector('.nr-address-region');
            const provinceSelect = card.querySelector('.nr-address-province');
            const localitySelect = card.querySelector('.nr-address-locality');
            const detailInput = card.querySelector('.nr-address-details');
            if (!regionSelect || !provinceSelect || !localitySelect) return;

            const normalized = address.toLowerCase();
            const matchedLocality = data.localities.find(loc => normalized.includes(loc.name.toLowerCase()));
            const matchedProvince = matchedLocality
                ? data.provinces.find(p => p.code === matchedLocality.provinceCode)
                : data.provinces.find(p => normalized.includes(p.name.toLowerCase()));
            const matchedRegion = matchedProvince
                ? data.regions.find(r => r.code === matchedProvince.regionCode)
                : null;

            fillAddressRegions(regionSelect, data.regions || [], matchedRegion ? matchedRegion.code : '');
            if (matchedRegion) {
                fillAddressProvinces(provinceSelect, data, matchedRegion.code, matchedProvince ? matchedProvince.code : '');
            } else {
                provinceSelect.innerHTML = `<option value="">Select Province</option>`;
                provinceSelect.disabled = true;
            }

            if (matchedProvince) {
                fillAddressLocalities(localitySelect, data, matchedProvince.code, matchedLocality ? matchedLocality.code : '');
            } else {
                localitySelect.innerHTML = `<option value="">Select City / Municipality</option>`;
                localitySelect.disabled = true;
            }

            if (detailInput) {
                const remainder = buildAddressRemainder(address, [
                    matchedLocality?.name,
                    matchedProvince?.name,
                    matchedRegion?.name
                ]);
                detailInput.value = remainder || '';
            }
            card.removeAttribute('data-pending-address');
            updateNonResidentAddressSummary(card);
        }

        function initNonResidentAddressControls(card) {
            const regionSelect = card.querySelector('.nr-address-region');
            const provinceSelect = card.querySelector('.nr-address-province');
            const localitySelect = card.querySelector('.nr-address-locality');
            const detailsInput = card.querySelector('.nr-address-details');
            if (!regionSelect || !provinceSelect || !localitySelect) return;

            regionSelect.disabled = true;
            provinceSelect.disabled = true;
            localitySelect.disabled = true;

            getPhAddressData().then(data => {
                if (!data) return;
                fillAddressRegions(regionSelect, data.regions || []);
                regionSelect.addEventListener('change', () => {
                    fillAddressProvinces(provinceSelect, data, regionSelect.value);
                    fillAddressLocalities(localitySelect, data, null);
                    updateNonResidentAddressSummary(card);
                });
                provinceSelect.addEventListener('change', () => {
                    fillAddressLocalities(localitySelect, data, provinceSelect.value);
                    updateNonResidentAddressSummary(card);
                });
                localitySelect.addEventListener('change', () => updateNonResidentAddressSummary(card));
                if (detailsInput) {
                    detailsInput.addEventListener('input', () => updateNonResidentAddressSummary(card));
                    detailsInput.addEventListener('change', () => updateNonResidentAddressSummary(card));
                }

                const preset = card.getAttribute('data-pending-address') || card.querySelector('.nr-address')?.value || '';
                if (preset) {
                    applyAddressStringToSelectors(card, preset, data);
                } else {
                    updateNonResidentAddressSummary(card);
                }
            });
        }

        function updateParticipantVisibility(card) {
            const type = card.querySelector('.participant-type')?.value || 'resident';
            const residentFields = card.querySelectorAll('[data-field="resident"]');
            const nonResidentFields = card.querySelectorAll('[data-field="nonresident"]');
            residentFields.forEach(el => el.style.display = type === 'resident' ? '' : 'none');
            nonResidentFields.forEach(el => el.style.display = type === 'nonresident' ? '' : 'none');
        }

        function addParticipantCard() {
            const container = participantsList();
            const wrapper = document.createElement('div');
            wrapper.className = 'participant-card';
            wrapper.innerHTML = `
                <div class="participant-grid">
                    <div class="form-group">
                        <label>Type</label>
                        <select class="participant-type">
                            <option value="resident">Resident</option>
                            <option value="nonresident">Non-Resident</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select class="participant-role">
                            <option value="Complainant">Complainant</option>
                            <option value="Suspect">Suspect</option>
                            <option value="Witness">Witness</option>
                        </select>
                    </div>

                    <div class="form-group" data-field="resident" style="grid-column: 1 / -1;">
                        <label>Resident</label>
                        <div class="suggest-wrap">
                            <input type="text" class="resident-search" placeholder="Search residents by name, email, or phone..." autocomplete="new-password" autocapitalize="none" autocorrect="off" spellcheck="false">
                            <div class="suggest-box" style="display:none;"></div>
                        </div>
                        <input type="hidden" class="participant-resident-id">
                        <div class="muted resident-selected"></div>
                    </div>
                    <div class="form-group" data-field="resident">
                        <label>Handled By</label>
                        <input type="text" class="participant-handled-by" placeholder="Officer/Staff handling">
                    </div>

                    <div class="form-group" data-field="nonresident" style="display:none;">
                        <label>First Name</label>
                        <input type="text" class="nr-first" placeholder="First name">
                    </div>
                    <div class="form-group" data-field="nonresident" style="display:none;">
                        <label>Middle Name</label>
                        <input type="text" class="nr-middle" placeholder="Middle name">
                    </div>
                    <div class="form-group" data-field="nonresident" style="display:none;">
                        <label>Last Name</label>
                        <input type="text" class="nr-last" placeholder="Last name">
                    </div>
                    <div class="form-group" data-field="nonresident" style="display:none;">
                        <label>Sex</label>
                        <select class="nr-sex">
                            <option value="">Select</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="form-group" data-field="nonresident" style="display:none; grid-column:1 / -1;">
                        <label>Address</label>
                        <div class="nr-address-grid">
                            <select class="nr-address-select nr-address-region">
                                <option value="">Select Region</option>
                            </select>
                            <select class="nr-address-select nr-address-province" disabled>
                                <option value="">Select Province</option>
                            </select>
                            <select class="nr-address-select nr-address-locality" disabled>
                                <option value="">Select City / Municipality</option>
                            </select>
                        </div>
                        <input type="text" class="nr-address-details" placeholder="Street / Barangay / Sitio (optional)">
                        <input type="hidden" class="nr-address">
                        <div class="nr-address-summary"></div>
                    </div>
                </div>
                <div class="participant-actions">
                    <button type="button" class="btn btn-danger btn-remove-participant"><i class="fas fa-trash"></i> Remove</button>
                </div>`;

            wrapper.querySelector('.participant-type').addEventListener('change', () => {
                updateParticipantVisibility(wrapper);
                const isRes = wrapper.querySelector('.participant-type')?.value === 'resident';
                if (!isRes) {
                    // Clear any residual resident selection when switching away
                    const hid = wrapper.querySelector('.participant-resident-id');
                    const sel = wrapper.querySelector('.resident-selected');
                    const inp = wrapper.querySelector('.resident-search');
                    if (hid) hid.value = '';
                    if (sel) sel.textContent = '';
                    if (inp) inp.value = '';
                }
            });
            wrapper.querySelector('.btn-remove-participant').addEventListener('click', () => wrapper.remove());
            container.appendChild(wrapper);
            updateParticipantVisibility(wrapper);
            attachResidentSearch(wrapper);
            initNonResidentAddressControls(wrapper);
            // Ensure no phantom selection on create
            const hid = wrapper.querySelector('.participant-resident-id');
            const sel = wrapper.querySelector('.resident-selected');
            const inp = wrapper.querySelector('.resident-search');
            if (hid) hid.value = '';
            if (sel) sel.textContent = '';
            if (inp) inp.value = '';
        }

        function gatherParticipants() {
            const items = [];
            participantsList()?.querySelectorAll('.participant-card')?.forEach(card => {
                const type = card.querySelector('.participant-type')?.value || 'resident';
                const role = card.querySelector('.participant-role')?.value || '';
                const handledBy = card.querySelector('.participant-handled-by')?.value || '';
                if (type === 'resident') {
                    const residentId = card.querySelector('.participant-resident-id')?.value || '';
                    items.push({
                        isResident: 1,
                        Resident_ID: residentId ? parseInt(residentId, 10) : null,
                        Non_Resident: null,
                        Role: role,
                        Handled_by: handledBy
                    });
                } else {
                    updateNonResidentAddressSummary(card);
                    items.push({
                        isResident: 0,
                        Resident_ID: null,
                        Non_Resident: {
                            First_name: card.querySelector('.nr-first')?.value || '',
                            Middle_name: card.querySelector('.nr-middle')?.value || '',
                            Last_name: card.querySelector('.nr-last')?.value || '',
                            Sex: card.querySelector('.nr-sex')?.value || '',
                            Address: card.querySelector('.nr-address')?.value || ''
                        },
                        Role: role,
                        Handled_by: handledBy
                    });
                }
            });
            return items;
        }

        document.querySelector('#btnAddParticipant')?.addEventListener('click', addParticipantCard);

        document.querySelector('#btnSave')?.addEventListener('click', async (e) => {
            e.preventDefault();
            const form = document.getElementById('blotterForm');
            const data = Object.fromEntries(new FormData(form).entries());
            // Normalize datetime-local (YYYY-MM-DDTHH:MM) to MySQL DATETIME (YYYY-MM-DD HH:MM:SS)
            if (data.blotterTime && data.blotterTime.includes('T')) {
                let dt = data.blotterTime.replace('T', ' ');
                // Append seconds if missing
                if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/.test(dt)) {
                    dt += ':00';
                }
                data.blotterTime = dt;
            }
            data.participants = gatherParticipants();
            console.log('Saving participants:', data.participants); // Debug log
            const isEdit = !!state.editId;
            const url = isEdit ? API_UPDATE : API_CREATE;
            if (isEdit) data.id = state.editId;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const json = await res.json();
                if (json && json.success) {
                    closeModal();
                    await loadBlotters();
                    await loadBlotterReports();
                } else {
                    alert(json?.message || (isEdit ? 'Failed to update blotter' : 'Failed to create blotter'));
                }
            } catch (err) {
                console.error(isEdit ? 'Update blotter failed' : 'Create blotter failed', err);
                alert(isEdit ? 'Update blotter failed' : 'Create blotter failed');
            }
        });

        // Row actions (edit/delete) via event delegation
        document.getElementById('blotterTable')?.addEventListener('click', async (e) => {
            const btn = e.target.closest('button[data-action]');
            if (!btn) return;
            const tr = btn.closest('tr');
            const id = parseInt(tr?.dataset?.id || '0', 10);
            if (!id) {
                console.error('Edit/Delete clicked but missing row id dataset on <tr>', tr);
                console.error('This row has no ID. Try reloading the page.');
                return;
            }
            const action = btn.dataset.action;
            if (action === 'delete') {
                if (!confirm('Are you sure you want to delete this blotter record?\n\nThis action cannot be undone.')) return;
                try {
                    const res = await fetch(API_DELETE, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id })
                    });
                    const json = await res.json();
                    if (json && json.success) {
                        await loadBlotters();
                        await loadBlotterReports();
                    } else {
                        alert(json?.message || 'Delete failed');
                    }
                } catch (err) {
                    console.error('Delete failed', err);
                    alert('Delete failed');
                }
            } else if (action === 'print') {
                const url = `${API_PRINT}?id=${id}`;
                window.open(url, '_blank', 'noopener');
                return;
            } else if (action === 'view') {
                try {
                    const url = `${API_GET}?id=${id}`;
                    const res = await fetch(url);
                    const json = await res.json();
                    if (!json || !json.success) { alert(json?.message || 'Failed to load blotter'); return; }
                    const { blotter, participants } = json.data || {};
                    const viewOverlay = document.createElement('div');
                    viewOverlay.className = 'modal';
                    viewOverlay.classList.add('show');
                    viewOverlay.style.position = 'fixed';
                    viewOverlay.style.top = '0';
                    viewOverlay.style.left = '0';
                    viewOverlay.style.width = '100%';
                    viewOverlay.style.height = '100%';
                    viewOverlay.style.backgroundColor = 'rgba(0, 0, 0, 0.5)';
                    viewOverlay.style.zIndex = '1000';
                    console.log('Participants data:', participants); // Debug log
                    const participantsHtml = (participants||[]).map(p => {
                        console.log('Processing participant:', p); // Debug log
                        let name, contact = '';
                        if (p.isResident == 1) {
                            // For residents, show the actual name from joined residents table
                            name = [capitalizeNames(p.Firstname), capitalizeNames(p.Middlename), capitalizeNames(p.Lastname)].filter(Boolean).join(' ') || `Resident ID: ${p.Resident_ID}`;
                            if (p.Email || p.Mobile_Number) {
                                contact = `<div class="participant-contact">${p.Email || ''} ${p.Mobile_Number || ''}</div>`;
                            }
                        } else {
                            // For non-residents, show the name from non_resident table
                            name = [capitalizeNames(p.First_name), capitalizeNames(p.Middle_name), capitalizeNames(p.Last_name)].filter(Boolean).join(' ') || 'Non-Resident';
                            if (p.Address) {
                                contact = `<div class="participant-contact">${p.Address}</div>`;
                            }
                        }
                        const handledBy = p.Handled_by ? `<div class="participant-handled">Handled by: ${p.Handled_by}</div>` : '';
                        return `
                            <div class="participant-item">
                                <div class="participant-header">
                                    <span class="participant-name">${name}</span>
                                    <span class="participant-role role-${p.Role?.toLowerCase() || 'witness'}">${p.Role || 'Witness'}</span>
                                </div>
                                ${contact}
                                ${handledBy}
                            </div>
                        `;
                    }).join('');
                    const formatDateValue = (value, options) => {
                        if (!value) return 'Not specified';
                        const parsed = new Date(value);
                        if (!isNaN(parsed)) {
                            return parsed.toLocaleString('en-US', options || {
                                year: 'numeric',
                                month: 'long',
                                day: 'numeric',
                                hour: '2-digit',
                                minute: '2-digit'
                            });
                        }
                        return value;
                    };

                    const statusText = blotter.status || 'Pending';
                    const statusClass = (() => {
                        const lower = statusText.toLowerCase();
                        if (lower.includes('resolve')) return 'status-resolved';
                        if (lower.includes('ongoing')) return 'status-ongoing';
                        if (lower.includes('under')) return 'status-under';
                        if (lower.includes('close')) return 'status-closed';
                        return 'status-pending';
                    })();

                    const incidentTime = formatDateValue(blotter.blotterTime);
                    const filedDate = formatDateValue(blotter.blotterFileDate, { year: 'numeric', month: 'long', day: 'numeric' });
                    const purokLabel = blotter.blotterPurok ? `Purok ${blotter.blotterPurok}` : 'Not specified';
                    const descriptionHtml = (blotter.blotterDescription || 'No description provided.').replace(/(?:\r\n|\r|\n)/g, '<br>');

                    viewOverlay.innerHTML = `
                        <div class="modal-content blotter-view-modal">
                            <div class="modal-header">
                                <h5 class="modal-title">Blotter Details</h5>
                                <button type="button" class="modal-close close" id="btnCloseView" aria-label="Close blotter details">
                                    &times;
                                </button>
                            </div>
                            <div class="modal-body blotter-view-body">
                                <div class="blotter-view-card">
                                    <div class="blotter-view-summary">
                                        <div>
                                            <p class="summary-label">Case Code</p>
                                            <h3>${blotter.blotterCode || 'Not specified'}</h3>
                                        </div>
                                        <span class="status-chip ${statusClass}">${statusText}</span>
                                    </div>
                                    <div class="blotter-info-lines">
                                        <div class="info-line">
                                            <span>Filed Date</span>
                                            <strong>${filedDate}</strong>
                                        </div>
                                        <div class="info-line">
                                            <span>Incident Time</span>
                                            <strong>${incidentTime}</strong>
                                        </div>
                                        <div class="info-line">
                                            <span>Purok</span>
                                            <strong>${purokLabel}</strong>
                                        </div>
                                    </div>
                                    <div class="blotter-description">
                                        <div class="section-label">Incident Description</div>
                                        <p>${descriptionHtml}</p>
                                    </div>
                                    <div>
                                        <div class="section-label">Participants</div>
                                        <div class="participants-compact">
                                            ${participantsHtml || '<div class="no-participants">No participants added.</div>'}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer simple-footer">
                                <button class="btn btn-outline-primary" id="btnViewPrint"><i class="fas fa-print"></i> Print Case</button>
                                <button class="btn btn-secondary" id="btnCloseView2">Close</button>
                            </div>
                        </div>`;
                    document.body.appendChild(viewOverlay);
                    updateBodyModalState();
                    const closeView = ()=>{ 
                        viewOverlay.classList.remove('show');
                        viewOverlay.remove();
                        updateBodyModalState();
                    };
                    viewOverlay.querySelector('#btnCloseView').addEventListener('click', closeView);
                    viewOverlay.querySelector('#btnCloseView2').addEventListener('click', closeView);
                    viewOverlay.querySelector('#btnViewPrint')?.addEventListener('click', (ev) => {
                        ev.preventDefault();
                        const url = `${API_PRINT}?id=${id}`;
                        window.open(url, '_blank', 'noopener');
                    });
                    viewOverlay.addEventListener('click', (e) => {
                        if (e.target === viewOverlay) closeView();
                    });
                } catch (err) {
                    console.error('View blotter failed', err);
                    alert('Failed to load blotter');
                }
            } else if (action === 'edit') {
                try {
                    const url = `${API_GET}?id=${id}`;
                    console.debug('GET blotter url:', url);
                    const res = await fetch(url);
                    const text = await res.text();
                    let json;
                    try { json = JSON.parse(text); } catch (e) {
                        console.error('Non-JSON response from get.php:', text);
                        alert('Failed to load blotter (invalid response)');
                        return;
                    }
                    if (!json || !json.success) {
                        console.error('Blotter get error payload:', json);
                        alert(json?.message || 'Failed to load blotter');
                        return;
                    }
                    const { blotter, participants } = json.data || {};
                    // Fill form
                    state.editId = id;
                    document.getElementById('modalTitle').innerHTML = 'Edit Blotter';
                    document.getElementById('btnSave').innerHTML = '<i class="fas fa-save"></i> Update Blotter';
                    document.getElementById('btnSave').className = 'btn btn-pink';
                    document.getElementById('blotterCode').value = blotter.blotterCode || '';
                    document.getElementById('blotterTime').value = (blotter.blotterTime || '').replace(' ', 'T');
                    document.getElementById('blotterDescription').value = blotter.blotterDescription || '';
                    document.getElementById('blotterPurok').value = blotter.blotterPurok || '';
                    document.getElementById('status').value = blotter.status || 'Pending';
                    document.getElementById('blotterFileDate').value = blotter.blotterFileDate || '';
                    // Participants
                    console.log('Edit - Participants data:', participants); // Debug log
                    participantsList().innerHTML = '';
                    (participants || []).forEach(p => {
                        console.log('Edit - Processing participant:', p); // Debug log
                        addParticipantCard();
                        const lastCard = participantsList().lastElementChild;
                        const typeSel = lastCard.querySelector('.participant-type');
                        typeSel.value = p.isResident == 1 ? 'resident' : 'nonresident';
                        updateParticipantVisibility(lastCard);
                        lastCard.querySelector('.participant-role').value = p.Role || 'Witness';
                        const handled = lastCard.querySelector('.participant-handled-by');
                        if (handled) handled.value = p.Handled_by || '';
                        if (p.isResident == 1) {
                            const rid = lastCard.querySelector('.participant-resident-id');
                            if (rid) rid.value = p.Resident_ID || '';
                            const sel = lastCard.querySelector('.resident-selected');
                            if (sel && p.Resident_ID) sel.textContent = `Selected Resident_ID: ${p.Resident_ID}`;
                        } else {
                            lastCard.querySelector('.nr-first').value = p.First_name || '';
                            lastCard.querySelector('.nr-middle').value = p.Middle_name || '';
                            lastCard.querySelector('.nr-last').value = p.Last_name || '';
                            lastCard.querySelector('.nr-sex').value = p.Sex || '';
                            setNonResidentAddressValue(lastCard, p.Address || '');
                        }
                    });
                    modal.classList.add('show');
                    updateBodyModalState();
                } catch (err) {
                    console.error('Load blotter failed', err);
                    alert('Failed to load blotter');
                }
            }
        });

        // Set date restrictions and validation
        function initializeDateFilters() {
            const today = new Date().toISOString().split('T')[0];
            const fromDateInput = document.getElementById('fromDate');
            const toDateInput = document.getElementById('toDate');
            
            // Set maximum date to today for both inputs
            fromDateInput.max = today;
            toDateInput.max = today;
            
            // Add validation to ensure 'from' date is not after 'to' date
            fromDateInput.addEventListener('change', function() {
                if (toDateInput.value && this.value > toDateInput.value) {
                    toDateInput.value = this.value;
                }
                toDateInput.min = this.value;
            });
            
            toDateInput.addEventListener('change', function() {
                if (fromDateInput.value && this.value < fromDateInput.value) {
                    fromDateInput.value = this.value;
                }
                fromDateInput.max = this.value || today;
            });
        }

        // Initialize date filters
        initializeDateFilters();
        
        // Initial load
        loadBlotters();
        loadBlotterReports();

        // Load from backend with filters
        async function loadBlotters() {
            const params = new URLSearchParams();
            const q = document.getElementById('searchInput')?.value?.trim();
            const status = document.getElementById('statusFilter')?.value;
            const purok = document.getElementById('purokFilter')?.value;
            const from = document.getElementById('fromDate')?.value;
            const to = document.getElementById('toDate')?.value;
            if (q) params.set('q', q);
            if (status) params.set('status', status);
            if (purok) params.set('purok', purok);
            if (from) params.set('from', from);
            if (to) params.set('to', to);
            const url = params.toString() ? `${API_LIST}?${params.toString()}` : API_LIST;
            
            try {
                const res = await fetch(url);
                const json = await res.json();
                
                if (json && json.success && json.data && Array.isArray(json.data.rows)) {
                    state.rows = json.data.rows;
                } else {
                    state.rows = [];
                }
            } catch (e) {
                console.error('Failed to load blotters', e);
                state.rows = [];
            }
            renderTable();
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

        // Bind search and filters with automatic filtering
        const debouncedSearch = debounceSearch(loadBlotters, 300);
        document.getElementById('searchInput')?.addEventListener('input', debouncedSearch);
        document.getElementById('statusFilter')?.addEventListener('change', loadBlotters);
        document.getElementById('purokFilter')?.addEventListener('change', loadBlotters);
        document.getElementById('fromDate')?.addEventListener('change', loadBlotters);
        document.getElementById('toDate')?.addEventListener('change', loadBlotters);
        document.getElementById('btnClearFilters')?.addEventListener('click', () => {
            const ids = ['searchInput','statusFilter','purokFilter','fromDate','toDate'];
            ids.forEach(id => {
                const el = document.getElementById(id);
                if (!el) return;
                if (el.tagName === 'INPUT') el.value = '';
                if (el.tagName === 'SELECT') el.value = '';
            });
            loadBlotters();
        });
        
        // Name formatting function
        function capitalizeNames(input) {
            if (!input || typeof input !== 'string') return input;
            
            return input
                .toLowerCase()
                .split(' ')
                .map(word => {
                    if (word.length === 0) return word;
                    return word.charAt(0).toUpperCase() + word.slice(1);
                })
                .join(' ')
                .trim();
        }
    </script>
    
    <!-- Pusher JavaScript Library -->
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    
    <!-- Pusher Integration Module -->
    <script src="assets/js/pusher-integration.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/pusher-pages.js?v=<?php echo time(); ?>"></script>
    
    <!-- Initialize Pusher for this page -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Pusher for blotter page
            PusherPageConfigs.initializePage('blotter');
        });
    </script>
</body>
</html>
