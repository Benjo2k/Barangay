<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'health';

// Set header variables
$page_icon = 'fa-wheelchair';
$page_title = 'Disability Records';

// Include admin header
include 'components/admin_header.php';
?>

<style>
    .modal-body { max-height: none; overflow: visible; padding: 15px; }
    .form-row { margin-bottom: 8px; display: flex; gap: 15px; }
    .form-row .form-group { flex: 1; }
    .form-group { margin-bottom: 8px; display: flex; flex-direction: column; }
    .form-group label { margin-bottom: 4px; font-weight: 600; color: #333; }
    .form-group input, .form-group select, .form-group textarea { 
        padding: 8px 12px; border: 2px solid #e9ecef; border-radius: 6px; 
        font-size: 14px; transition: border-color 0.3s; 
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        border-color: #e91e63; outline: none; box-shadow: 0 0 0 3px rgba(233, 30, 99, 0.1);
    }
    .required { color: #dc3545; font-weight: bold; }
    .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
    
    /* Status Badge Colors */
    
    /* Severity Badge Colors */
    .badge.severity-mild { background-color: #ffc107; color: #212529; }
    .badge.severity-moderate { background-color: #fd7e14; color: white; }
    .badge.severity-severe { background-color: #dc3545; color: white; }
    .section-header { margin: 1.5rem 0 1rem 0; padding-bottom: 0.5rem; border-bottom: 2px solid #e9ecef; }
    .section-header h4 { margin: 0; color: #495057; font-size: 1.1rem; font-weight: 600; }
    .section-header .btn { background-color: white; color: #e91e63; border: 2px solid #e91e63; }
    .section-header .btn:hover { background-color: #e91e63; color: white; }
    .resident-search { position: relative; }
    .resident-dropdown { position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #ddd; border-top: none; max-height: 200px; overflow-y: auto; z-index: 1000; display: none; }
    .resident-option { padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #eee; }
    .resident-option:hover { background-color: #f8f9fa; }
    .resident-option.selected { background-color: #e91e63; color: white; }
    
    /* View Modal Styles */
    .view-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px 16px;
        padding: 10px 0;
    }
    .detail-card {
        background-color: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .detail-label {
        font-size: 11px;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: #6b7280;
    }
    .detail-value {
        font-size: 14px;
        color: #1f2937;
        font-weight: 600;
    }
    .detail-block {
        margin-top: 10px;
    }
    .detail-block .detail-label {
        display: block;
        margin-bottom: 6px;
    }
    .detail-block .detail-value {
        background-color: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 12px;
        min-height: 48px;
        font-weight: 500;
    }
    
    @media (max-width: 768px) { 
        .section-header { flex-direction: column !important; align-items: flex-start !important; gap: 10px; }
        .section-header button { width: 100%; }
        .detail-row { flex-direction: column; }
        .detail-row strong { min-width: auto; margin-bottom: 5px; }
    }
</style>

<!-- Single Unified Card -->
<div class="admin-card">
    <div class="card-body">

        <!-- Search and Filter Section -->
        <div class="search-filter-section">
            <div class="search-filter-row">
                <div class="filter-controls-left">
                    <select id="statusFilter" class="filter-select">
                        <option value="">All Status</option>
                        <option value="Active">Active</option>
                        <option value="Recovered">Recovered</option>
                    </select>
                    <select id="severityFilter" class="filter-select">
                        <option value="">All Levels</option>
                        <option value="Mild">Mild</option>
                        <option value="Moderate">Moderate</option>
                        <option value="Severe">Severe</option>
                    </select>
                    <select id="dateFilter" class="filter-select">
                        <option value="">All Dates</option>
                        <option value="today">Today</option>
                        <option value="week">This Week</option>
                        <option value="month">This Month</option>
                        <option value="year">This Year</option>
                    </select>
                    <button class="btn btn-secondary" onclick="clearFilters()">
                        <i class="fas fa-times"></i> Clear Filters
                    </button>
                </div>
                <div class="search-controls-right">
                    <input type="text" id="searchInput" placeholder="Search disability records..." class="search-input">
                </div>
            </div>
        </div>

        <!-- Content Section -->
        <div class="content-section">
            <!-- Disabilities Section -->
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h4>Disability Records</h4>
                <button class="btn btn-pink" onclick="showDisabilityModal()">
                    <i class="fas fa-plus"></i> New Disability Record
                </button>
            </div>
            <div class="table-responsive">
                <table class="data-table" id="disabilitiesTable">
                    <thead>
                        <tr>
                            <th>Resident Name</th>
                            <th>Disability Name</th>
                            <th>Level</th>
                            <th>Date Identified</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="disabilitiesTableBody">
                        <tr>
                            <td colspan="6" class="text-center">Loading disabilities...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pagination-wrapper">
                <div class="pagination-info" id="paginationInfo">Showing disability records</div>
                <div class="pagination" id="pagination"></div>
            </div>
        </div>
    </div>
</div>

<!-- View Disability Modal -->
<div id="viewDisabilityModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Disability Record Details</h3>
            <button class="modal-close" onclick="hideModal('viewDisabilityModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="view-grid">
                <div class="detail-card">
                    <span class="detail-label">Resident</span>
                    <span id="viewDisabilityResident" class="detail-value"></span>
                </div>
                <div class="detail-card">
                    <span class="detail-label">Disability Name</span>
                    <span id="viewDisabilityName" class="detail-value"></span>
                </div>
                <div class="detail-card">
                    <span class="detail-label">Severity Level</span>
                    <span id="viewDisabilitySeverity" class="detail-value"></span>
                </div>
                <div class="detail-card">
                    <span class="detail-label">Date Identified</span>
                    <span id="viewDisabilityDate" class="detail-value"></span>
                </div>
                <div class="detail-card">
                    <span class="detail-label">Status</span>
                    <span id="viewDisabilityStatus" class="detail-value"></span>
                </div>
            </div>
            <div class="detail-block">
                <span class="detail-label">Description</span>
                <div id="viewDisabilityDescription" class="detail-value"></div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="hideModal('viewDisabilityModal')">Close</button>
                <button type="button" class="btn btn-info" onclick="editFromView('disability')">Edit Record</button>
            </div>
        </div>
    </div>
</div>

<!-- Disability Modal -->
<div id="disabilityModal" class="modal compact-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="disabilityModalTitle">Add Disability Record</h3>
            <button class="modal-close" onclick="hideModal('disabilityModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="disabilityForm">
                <input type="hidden" id="disabilityRecordId" name="record_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="disabilityResidentSearch">Resident <span class="required">*</span></label>
                        <div class="resident-search">
                            <input type="text" id="disabilityResidentSearch" class="form-control" placeholder="Search resident..." autocomplete="off" required>
                            <input type="hidden" id="disabilityResidentId" name="resident_id" required>
                            <div id="disabilityResidentDropdown" class="resident-dropdown"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="disabilityName">Disability Name <span class="required">*</span></label>
                        <input type="text" id="disabilityName" name="disability_name" class="form-control" required placeholder="Enter disability name">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="disabilitySeverity">Severity</label>
                        <select id="disabilitySeverity" name="severity" class="form-control">
                            <option value="Mild">Mild</option>
                            <option value="Moderate">Moderate</option>
                            <option value="Severe">Severe</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="disabilityDateIdentified">Date Identified <span class="required">*</span></label>
                        <input type="date" id="disabilityDateIdentified" name="date_identified" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="disabilityStatus">Status</label>
                        <select id="disabilityStatus" name="status" class="form-control">
                            <option value="Active">Active</option>
                            <option value="Recovered">Recovered</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="disabilityDescription">Description</label>
                        <textarea id="disabilityDescription" name="description" class="form-control" rows="3" placeholder="Description of the disability..."></textarea>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="hideModal('disabilityModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Disability Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        loadResidents();
        loadDisabilities();
        setupFormHandlers();
        setupFilterEventListeners();
    });

    let allResidents = [];

    // Load residents for dropdowns
    async function loadResidents() {
        try {
            console.log('Loading residents from database...');
            const response = await fetch('../backend/api/residents/search.php');
            const data = await response.json();
            
            console.log('Residents API response:', data);
            
            if (data.success) {
                allResidents = data.data;
                console.log('Loaded residents count:', allResidents.length);
                
                // Setup searchable resident inputs
                setupResidentSearch();
            } else {
                console.error('Failed to load residents:', data.message);
                showNotification('Failed to load residents from database', 'error');
            }
        } catch (error) {
            console.error('Error loading residents:', error);
            showNotification('Error connecting to residents database. Please refresh the page.', 'error');
            
            // Fallback: Still setup the search even if residents failed to load
            setupResidentSearch();
        }
    }

    // Setup searchable resident functionality
    function setupResidentSearch() {
        console.log('Setting up resident search...');
        
        const searchInputs = [
            { search: 'disabilityResidentSearch', hidden: 'disabilityResidentId', dropdown: 'disabilityResidentDropdown' }
        ];

        searchInputs.forEach(config => {
            const searchInput = document.getElementById(config.search);
            const hiddenInput = document.getElementById(config.hidden);
            const dropdown = document.getElementById(config.dropdown);

            console.log(`Setting up ${config.search}:`, searchInput ? 'found' : 'not found');

            if (!searchInput || !hiddenInput || !dropdown) return;

            // Clear any existing event listeners
            searchInput.replaceWith(searchInput.cloneNode(true));
            const newSearchInput = document.getElementById(config.search);
            const newDropdown = document.getElementById(config.dropdown);
            const hiddenField = document.getElementById(config.hidden);

            const hideDropdown = () => {
                newDropdown.style.display = 'none';
            };

            const renderResidentOptions = (matches) => {
                if (matches.length === 0) {
                    newDropdown.innerHTML = '<div class="resident-option" style="color: #999; cursor: default;">No residents found</div>';
                    newDropdown.style.display = 'block';
                    return;
                }

                const uniqueResidents = [];
                const seenIds = new Set();
                matches.forEach(resident => {
                    if (!seenIds.has(resident.Resident_ID)) {
                        seenIds.add(resident.Resident_ID);
                        uniqueResidents.push(resident);
                    }
                });

                newDropdown.innerHTML = uniqueResidents.slice(0, 10).map(resident => {
                    const displayName = `${resident.Firstname} ${resident.Lastname}${resident.Suffix ? ' ' + resident.Suffix : ''}`;
                    return `<div class="resident-option" data-id="${resident.Resident_ID}" data-name="${displayName}">
                        ${displayName}
                    </div>`;
                }).join('');
                newDropdown.style.display = 'block';
            };

            const resetHiddenField = () => {
                hiddenField.value = '';
                newSearchInput.dataset.selectedId = '';
            };

            const selectResident = (option) => {
                if (!option || !option.dataset.id) return;
                const residentId = option.dataset.id;
                const residentName = option.dataset.name;

                newSearchInput.value = residentName;
                newSearchInput.dataset.selectedId = residentId;
                hiddenField.value = residentId;
                hideDropdown();
            };

            newSearchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                console.log('Search query:', query, 'Total residents:', allResidents.length);
                
                resetHiddenField();

                if (query.length === 0) {
                    hideDropdown();
                    return;
                }

                const filtered = allResidents.filter(resident => {
                    const fullName = `${resident.Firstname || ''} ${resident.Middlename || ''} ${resident.Lastname || ''} ${resident.Suffix || ''}`.toLowerCase();
                    const firstName = (resident.Firstname || '').toLowerCase();
                    const lastName = (resident.Lastname || '').toLowerCase();
                    
                    return fullName.includes(query) || 
                           firstName.includes(query) || 
                           lastName.includes(query);
                });

                console.log('Filtered residents:', filtered.length);
                renderResidentOptions(filtered);
            });

            newSearchInput.addEventListener('focus', function() {
                if (this.value.trim().length > 0) {
                    newDropdown.style.display = 'block';
                }
            });

            newSearchInput.addEventListener('blur', function() {
                setTimeout(hideDropdown, 200);
            });

            ['mousedown', 'click'].forEach(evt => {
                newDropdown.addEventListener(evt, function(e) {
                    const option = e.target.closest('.resident-option');
                    if (!option || !option.dataset.id) return;
                    e.preventDefault();
                    selectResident(option);
                });
            });
        });
    }

    // Load disabilities
    async function loadDisabilities() {
        try {
            const response = await fetch('../backend/api/disabilities/list.php');
            const data = await response.json();
            
            if (data.success) {
                renderDisabilitiesTable(data.data);
            } else {
                console.error('Failed to load disabilities:', data.message);
            }
        } catch (error) {
            console.error('Error loading disabilities:', error);
        }
    }

    // Render disabilities table
    function renderDisabilitiesTable(disabilities) {
        const tbody = document.getElementById('disabilitiesTableBody');
        
        if (disabilities.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center">No disabilities found</td></tr>';
            return;
        }

        tbody.innerHTML = disabilities.map(disability => {
            // Format date properly or show blank
            let dateDisplay = '';
            if (disability.Date_Identified && disability.Date_Identified !== '0000-00-00') {
                const date = new Date(disability.Date_Identified);
                if (!isNaN(date.getTime())) {
                    dateDisplay = date.toLocaleDateString();
                }
            }
            
            return `
            <tr data-resident-id="${disability.Resident_ID}">
                <td>${disability.Firstname} ${disability.Lastname}</td>
                <td>${disability.Disability_name || ''}</td>
                <td><span class="badge severity-${disability.Level?.toLowerCase() || 'mild'}">${disability.Level || 'Mild'}</span></td>
                <td>${dateDisplay}</td>
                <td><span class="status-badge status-${disability.Status?.toLowerCase() || 'active'}">${disability.Status || 'Active'}</span></td>
                <td>
                    <div class="table-actions">
                        <button class="btn btn-info" onclick="viewDisability(${disability.Record_ID})" title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-warning" onclick="editDisability(${disability.Record_ID})" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-danger" onclick="deleteDisability(${disability.Record_ID})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
            `;
        }).join('');
    }

    // Modal functions
    function showDisabilityModal() {
        const modal = document.getElementById('disabilityModal');
        if (modal) {
            modal.classList.add('show');
            modal.style.display = 'flex';
        }
        // Ensure resident search is set up when modal opens
        setTimeout(() => {
            if (allResidents.length > 0) {
                setupResidentSearch();
            }
        }, 100);
    }

    function hideModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('show');
            modal.style.display = 'none';
        }
        // Reset forms and clear search inputs
        if (modalId === 'disabilityModal') {
            document.getElementById('disabilityForm').reset();
            document.getElementById('disabilityResidentSearch').value = '';
            document.getElementById('disabilityResidentId').value = '';
        }
    }

    // Show notification
    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type === 'success' ? 'success' : 'error'}`;
        notification.style.position = 'fixed';
        notification.style.top = '20px';
        notification.style.right = '20px';
        notification.style.zIndex = '10000';
        notification.style.padding = '15px 20px';
        notification.style.borderRadius = '5px';
        notification.style.color = 'white';
        notification.style.fontWeight = 'bold';
        notification.style.backgroundColor = type === 'success' ? '#28a745' : '#dc3545';
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    // Filter and search functionality
    function clearFilters() {
        document.getElementById('statusFilter').value = '';
        document.getElementById('severityFilter').value = '';
        document.getElementById('dateFilter').value = '';
        document.getElementById('searchInput').value = '';
        
        // Show all rows
        const allRows = document.querySelectorAll('#disabilitiesTable tbody tr');
        allRows.forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = '';
            }
        });
        
        // Update pagination info
        loadDisabilities();
    }

    // Setup filter event listeners
    function setupFilterEventListeners() {
        document.getElementById('statusFilter').addEventListener('change', filterRecords);
        document.getElementById('severityFilter').addEventListener('change', filterRecords);
        document.getElementById('dateFilter').addEventListener('change', filterRecords);
        document.getElementById('searchInput').addEventListener('input', filterRecords);
    }

    function filterRecords() {
        const statusFilter = document.getElementById('statusFilter').value;
        const severityFilter = document.getElementById('severityFilter').value;
        const dateFilter = document.getElementById('dateFilter').value;
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();

        const disabilityRows = document.querySelectorAll('#disabilitiesTable tbody tr');
        let visibleDisabilities = 0;
        
        disabilityRows.forEach(row => {
            if (row.cells.length === 1) return; // Skip loading/empty rows
            
            const residentName = row.cells[0].textContent.toLowerCase();
            const disabilityName = row.cells[1].textContent.toLowerCase();
            const level = row.cells[2].textContent.trim();
            const dateText = row.cells[3].textContent.trim();
            const status = row.cells[4].textContent.trim();
            
            let showRow = true;
            
            // Apply status filter
            if (statusFilter && !status.toLowerCase().includes(statusFilter.toLowerCase())) {
                showRow = false;
            }
            
            // Apply severity/level filter
            if (severityFilter && !level.toLowerCase().includes(severityFilter.toLowerCase())) {
                showRow = false;
            }
            
            // Apply search filter
            if (searchTerm && !residentName.includes(searchTerm) && !disabilityName.includes(searchTerm)) {
                showRow = false;
            }
            
            row.style.display = showRow ? '' : 'none';
            if (showRow) visibleDisabilities++;
        });

        document.getElementById('paginationInfo').textContent = 
            `Showing ${visibleDisabilities} disability record${visibleDisabilities !== 1 ? 's' : ''}`;
    }

    // Setup form handlers
    function setupFormHandlers() {
        // Disability form
        document.getElementById('disabilityForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            
            console.log('Disability form data:', data);
            
            // Validate required fields
            if (!data.resident_id) {
                showNotification('Please select a resident', 'error');
                return;
            }
            
            if (!data.disability_name) {
                showNotification('Please enter a disability name', 'error');
                return;
            }
            
            if (!data.date_identified) {
                showNotification('Please select a date identified', 'error');
                return;
            }
            
            try {
                const url = data.record_id ? '../backend/api/disabilities/update.php' : '../backend/api/disabilities/create.php';
                const method = data.record_id ? 'PUT' : 'POST';
                
                console.log('Sending to:', url, 'Method:', method, 'Data:', data);
                
                const response = await fetch(url, {
                    method: method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                
                // Check if response is actually JSON
                const responseText = await response.text();
                console.log('Raw API response:', responseText);
                
                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (jsonError) {
                    console.error('JSON Parse Error:', jsonError);
                    console.error('Response was:', responseText);
                    showNotification('Server returned invalid response. Check console for details.', 'error');
                    return;
                }
                
                console.log('Parsed API response:', result);
                
                if (result.success) {
                    hideModal('disabilityModal');
                    loadDisabilities();
                    showNotification('Disability record saved successfully!', 'success');
                } else {
                    showNotification('Error: ' + result.message, 'error');
                }
            } catch (error) {
                console.error('Form submission error:', error);
                showNotification('Error saving disability record', 'error');
            }
        });
    }

    // View functions
    let currentViewRecordId = null;
    
    async function viewDisability(recordId) {
        try {
            const response = await fetch(`../backend/api/disabilities/get.php?id=${recordId}`);
            const data = await response.json();
            
            if (data.success) {
                const record = data.data;
                currentViewRecordId = recordId;
                
                document.getElementById('viewDisabilityResident').textContent = `${record.Firstname} ${record.Lastname}`;
                document.getElementById('viewDisabilityName').textContent = record.Disability_name || 'N/A';
                document.getElementById('viewDisabilitySeverity').innerHTML = `<span class="badge severity-${record.Level?.toLowerCase() || 'mild'}">${record.Level || 'Mild'}</span>`;
                
                // Format date
                let dateDisplay = 'Not specified';
                if (record.Date_Identified && record.Date_Identified !== '0000-00-00') {
                    const date = new Date(record.Date_Identified);
                    if (!isNaN(date.getTime())) {
                        dateDisplay = date.toLocaleDateString();
                    }
                }
                document.getElementById('viewDisabilityDate').textContent = dateDisplay;
                
                document.getElementById('viewDisabilityStatus').innerHTML = `<span class="status-badge status-${record.Status?.toLowerCase() || 'active'}">${record.Status || 'Active'}</span>`;
                document.getElementById('viewDisabilityDescription').textContent = record.Description || 'No description provided';
                
                const viewModal = document.getElementById('viewDisabilityModal');
                if (viewModal) {
                    viewModal.classList.add('show');
                    viewModal.style.display = 'flex';
                }
            }
        } catch (error) {
            showNotification('Error loading disability record', 'error');
        }
    }

    function editFromView(type) {
        if (type === 'disability' && currentViewRecordId) {
            hideModal('viewDisabilityModal');
            editDisability(currentViewRecordId);
        }
    }

    // Edit functions
    async function editDisability(recordId) {
        try {
            const response = await fetch(`../backend/api/disabilities/get.php?id=${recordId}`);
            const data = await response.json();
            
            if (data.success) {
                const record = data.data;
                document.getElementById('disabilityRecordId').value = record.Record_ID;
                document.getElementById('disabilityResidentId').value = record.Resident_ID;
                document.getElementById('disabilityResidentSearch').value = `${record.Firstname} ${record.Lastname}`;
                document.getElementById('disabilityName').value = record.Disability_name;
                document.getElementById('disabilitySeverity').value = record.Level;
                // Fix date format - don't set invalid dates
                const dateValue = record.Date_Identified && record.Date_Identified !== '0000-00-00' ? record.Date_Identified : '';
                document.getElementById('disabilityDateIdentified').value = dateValue;
                document.getElementById('disabilityStatus').value = record.Status;
                document.getElementById('disabilityDescription').value = record.Description;
                
                showDisabilityModal();
            }
        } catch (error) {
            showNotification('Error loading disability record', 'error');
        }
    }

    // Delete functions
    async function deleteDisability(recordId) {
        if (confirm('Are you sure you want to delete this disability record?')) {
            try {
                const response = await fetch(`../backend/api/disabilities/delete.php?id=${recordId}`, {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                if (data.success) {
                    loadDisabilities();
                    showNotification('Disability record deleted successfully!', 'success');
                } else {
                    showNotification('Error deleting disability record', 'error');
                }
            } catch (error) {
                showNotification('Error deleting disability record', 'error');
            }
        }
    }
</script>
<script src="components/sidebar.js"></script>
</body>
</html>
