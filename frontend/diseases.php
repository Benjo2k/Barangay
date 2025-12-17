<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'health';

// Set header variables
$page_icon = 'fa-virus';
$page_title = 'Disease Records';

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
    
    /* Treatment Badge Colors */
    .badge.treatment-yes { background-color: #17a2b8; color: white; }
    .badge.treatment-no { background-color: #6c757d; color: white; }
    
    .disease-type-other { display: none; margin-top: 8px; }
    .disease-type-other.active { display: block; }
    .disease-type-other label { font-size: 13px; font-weight: 600; color: #495057; margin-bottom: 4px; }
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
                    <select id="treatmentFilter" class="filter-select">
                        <option value="">All Treatment</option>
                        <option value="Yes">Treatment Required</option>
                        <option value="No">No Treatment</option>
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
                    <input type="text" id="searchInput" placeholder="Search disease records..." class="search-input">
                </div>
            </div>
        </div>

        <!-- Content Section -->
        <div class="content-section">
            <!-- Diseases Section -->
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h4>Disease Records</h4>
                <button class="btn btn-pink" onclick="showDiseaseModal()">
                    <i class="fas fa-plus"></i> New Disease Record
                </button>
            </div>
            <div class="table-responsive">
                <table class="data-table" id="diseasesTable">
                    <thead>
                        <tr>
                            <th>Resident Name</th>
                            <th>Disease Name</th>
                            <th>Disease Type</th>
                            <th>Symptoms</th>
                            <th>Treatment Required</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="diseasesTableBody">
                        <tr>
                            <td colspan="7" class="text-center">Loading diseases...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pagination-wrapper">
                <div class="pagination-info" id="paginationInfo">Showing disease records</div>
                <div class="pagination" id="pagination"></div>
            </div>
        </div>
    </div>
</div>

<!-- View Disease Modal -->
<div id="viewDiseaseModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Disease Record Details</h3>
            <button class="modal-close" onclick="hideModal('viewDiseaseModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="view-grid">
                <div class="detail-card">
                    <span class="detail-label">Resident</span>
                    <span id="viewDiseaseResident" class="detail-value"></span>
                </div>
                <div class="detail-card">
                    <span class="detail-label">Disease Name</span>
                    <span id="viewDiseaseName" class="detail-value"></span>
                </div>
                <div class="detail-card">
                    <span class="detail-label">Disease Type</span>
                    <span id="viewDiseaseType" class="detail-value"></span>
                </div>
                <div class="detail-card">
                    <span class="detail-label">Treatment</span>
                    <span id="viewDiseaseTreatment" class="detail-value"></span>
                </div>
                <div class="detail-card">
                    <span class="detail-label">Date Diagnosed</span>
                    <span id="viewDiseaseDate" class="detail-value"></span>
                </div>
                <div class="detail-card">
                    <span class="detail-label">Status</span>
                    <span id="viewDiseaseStatus" class="detail-value"></span>
                </div>
            </div>
            <div class="detail-block">
                <span class="detail-label">Symptoms</span>
                <div id="viewDiseaseSymptoms" class="detail-value"></div>
            </div>
            <div class="detail-block">
                <span class="detail-label">Notes</span>
                <div id="viewDiseaseNotes" class="detail-value"></div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="hideModal('viewDiseaseModal')">Close</button>
                <button type="button" class="btn btn-info" onclick="editFromView('disease')">Edit Record</button>
            </div>
        </div>
    </div>
</div>

<!-- Disease Modal -->
<div id="diseaseModal" class="modal compact-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="diseaseModalTitle">Add Disease Record</h3>
            <button class="modal-close" onclick="hideModal('diseaseModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="diseaseForm">
                <input type="hidden" id="diseaseRecordId" name="record_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="diseaseResidentSearch">Resident <span class="required">*</span></label>
                        <div class="resident-search">
                            <input type="text" id="diseaseResidentSearch" class="form-control" placeholder="Search resident..." autocomplete="off" required>
                            <input type="hidden" id="diseaseResidentId" name="resident_id" required>
                            <div id="diseaseResidentDropdown" class="resident-dropdown"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="diseaseName">Disease Name <span class="required">*</span></label>
                        <input type="text" id="diseaseName" name="disease_name" class="form-control" required placeholder="Enter disease name">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="diseaseType">Disease Type</label>
                        <select id="diseaseType" name="disease_type" class="form-control">
                            <option value="Viral">Viral</option>
                            <option value="Bacterial">Bacterial</option>
                            <option value="Fungal">Fungal</option>
                            <option value="Parasitic">Parasitic</option>
                            <option value="Other">Other</option>
                        </select>
                        <div id="diseaseTypeOtherGroup" class="disease-type-other">
                            <label for="diseaseTypeOther">Specify Disease Type</label>
                            <input type="text" id="diseaseTypeOther" name="disease_type_other" class="form-control" placeholder="Enter disease type">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="diseaseTreatmentRequired">Treatment Required</label>
                        <select id="diseaseTreatmentRequired" name="treatment_required" class="form-control">
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="diseaseStatus">Status</label>
                        <select id="diseaseStatus" name="status" class="form-control">
                            <option value="Active">Active</option>
                            <option value="Recovered">Recovered</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="diseaseDateDiagnosed">Date Diagnosed <span class="required">*</span></label>
                        <input type="date" id="diseaseDateDiagnosed" name="date_diagnosed" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="diseaseSymptoms">Symptoms</label>
                        <textarea id="diseaseSymptoms" name="symptoms" class="form-control" rows="2" placeholder="Describe the symptoms..."></textarea>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="diseaseNotes">Notes</label>
                        <textarea id="diseaseNotes" name="notes" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="hideModal('diseaseModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Disease Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        loadResidents();
        loadDiseases();
        setupFormHandlers();
        setupFilterEventListeners();
        setupDiseaseTypeField();
    });

    let allResidents = [];

    function normalizeStatusClass(label, fallback = 'default') {
        const text = (label && label.toString().trim()) ? label.toString().trim() : fallback;
        return text.toLowerCase().replace(/[^a-z0-9]+/g, '-');
    }

    function createStatusBadge(label, fallbackLabel = 'Status') {
        const text = (label && label.toString().trim()) ? label.toString().trim() : fallbackLabel;
        const className = normalizeStatusClass(text, fallbackLabel.toLowerCase());
        return `<span class="status-badge status-${className}">${text}</span>`;
    }

    function requiresOngoingTreatment(statusLabel) {
        const normalized = (statusLabel || '').toLowerCase();
        if (!normalized) return false;
        if (normalized.includes('not required') || normalized.includes('no treatment') || normalized.includes('recovered')) {
            return false;
        }
        return normalized.includes('under') || normalized.includes('yes') || normalized.includes('required');
    }

    function getTreatmentDisplay(statusLabel) {
        const requiresTreatment = requiresOngoingTreatment(statusLabel);
        const label = requiresTreatment ? 'Under Treatment' : 'No Treatment Needed';
        return { requiresTreatment, label };
    }

    function toggleDiseaseTypeOtherField(shouldShow, presetValue = null) {
        const otherGroup = document.getElementById('diseaseTypeOtherGroup');
        const otherInput = document.getElementById('diseaseTypeOther');
        if (!otherGroup || !otherInput) return;

        if (shouldShow) {
            otherGroup.classList.add('active');
            otherInput.required = true;
            if (presetValue !== null) {
                otherInput.value = presetValue;
            }
        } else {
            otherGroup.classList.remove('active');
            otherInput.required = false;
            otherInput.value = '';
        }
    }

    function setupDiseaseTypeField() {
        const typeSelect = document.getElementById('diseaseType');
        if (!typeSelect) return;

        typeSelect.addEventListener('change', () => {
            toggleDiseaseTypeOtherField(typeSelect.value === 'Other');
        });

        toggleDiseaseTypeOtherField(typeSelect.value === 'Other');
    }

    function applyDiseaseTypeValue(selectedType) {
        const typeSelect = document.getElementById('diseaseType');
        if (!typeSelect) return;
        const availableValues = Array.from(typeSelect.options).map(option => option.value);

        if (selectedType && availableValues.includes(selectedType) && selectedType !== 'Other') {
            typeSelect.value = selectedType;
            toggleDiseaseTypeOtherField(false);
        } else if (selectedType) {
            typeSelect.value = 'Other';
            toggleDiseaseTypeOtherField(true, selectedType);
        } else {
            typeSelect.selectedIndex = 0;
            toggleDiseaseTypeOtherField(typeSelect.value === 'Other');
        }
    }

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
            { search: 'diseaseResidentSearch', hidden: 'diseaseResidentId', dropdown: 'diseaseResidentDropdown' }
        ];

        searchInputs.forEach(config => {
            const searchInput = document.getElementById(config.search);
            const hiddenInput = document.getElementById(config.hidden);
            const dropdown = document.getElementById(config.dropdown);

            console.log(`Setting up ${config.search}:`, searchInput ? 'found' : 'not found');

            if (!searchInput || !hiddenInput || !dropdown) return;

            const currentValue = searchInput.value;
            searchInput.replaceWith(searchInput.cloneNode(true));
            const newSearchInput = document.getElementById(config.search);
            const newDropdown = document.getElementById(config.dropdown);
            const hiddenField = document.getElementById(config.hidden);

            if (currentValue) {
                newSearchInput.value = currentValue;
            }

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

    // Load diseases
    async function loadDiseases() {
        try {
            const response = await fetch('../backend/api/diseases/list.php');
            const data = await response.json();
            
            if (data.success) {
                renderDiseasesTable(data.data);
            } else {
                console.error('Failed to load diseases:', data.message);
            }
        } catch (error) {
            console.error('Error loading diseases:', error);
        }
    }

    // Render diseases table
    function renderDiseasesTable(diseases) {
        const tbody = document.getElementById('diseasesTableBody');
        
        if (diseases.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center">No diseases found</td></tr>';
            return;
        }

        tbody.innerHTML = diseases.map(disease => {
            const diseaseType = disease.DiseaseType || 'Other';
            const residentFirst = disease.Firstname || '';
            const residentLast = disease.Lastname || '';
            const treatmentStatus = disease.Treatment_required || disease.Treatment_Status || 'Under Treatment';
            const treatmentDisplay = getTreatmentDisplay(treatmentStatus);
            const recordStatus = disease.Status || 'Active';
            return `
            <tr data-resident-id="${disease.Resident_ID}">
                <td>${residentFirst} ${residentLast}</td>
                <td>${disease.Disease_Name || ''}</td>
                <td>${diseaseType}</td>
                <td>${disease.Symptoms || ''}</td>
                <td data-treatment-flag="${treatmentDisplay.requiresTreatment ? 'yes' : 'no'}">${createStatusBadge(treatmentDisplay.label, treatmentDisplay.requiresTreatment ? 'Under Treatment' : 'No Treatment Needed')}</td>
                <td>${createStatusBadge(recordStatus, 'Active')}</td>
                <td>
                    <div class="table-actions">
                        <button class="btn btn-sm btn-info" onclick="viewDisease(${disease.Record_ID})" title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-warning" onclick="editDisease(${disease.Record_ID})" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteDisease(${disease.Record_ID})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>`;
        }).join('');
    }

    // Modal functions
    function showDiseaseModal() {
        const modal = document.getElementById('diseaseModal');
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
        if (modalId === 'diseaseModal') {
            document.getElementById('diseaseForm').reset();
            document.getElementById('diseaseResidentSearch').value = '';
            document.getElementById('diseaseResidentId').value = '';
            document.getElementById('diseaseRecordId').value = '';
            toggleDiseaseTypeOtherField(false);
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
        document.getElementById('treatmentFilter').value = '';
        document.getElementById('dateFilter').value = '';
        document.getElementById('searchInput').value = '';
        
        // Show all rows
        const allRows = document.querySelectorAll('#diseasesTable tbody tr');
        allRows.forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = '';
            }
        });
        
        // Update pagination info
        loadDiseases();
    }

    // Setup filter event listeners
    function setupFilterEventListeners() {
        document.getElementById('statusFilter').addEventListener('change', filterRecords);
        document.getElementById('treatmentFilter').addEventListener('change', filterRecords);
        document.getElementById('dateFilter').addEventListener('change', filterRecords);
        document.getElementById('searchInput').addEventListener('input', filterRecords);
    }

    function filterRecords() {
        const statusFilter = document.getElementById('statusFilter').value;
        const treatmentFilter = document.getElementById('treatmentFilter').value;
        const dateFilter = document.getElementById('dateFilter').value;
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();

        const diseaseRows = document.querySelectorAll('#diseasesTable tbody tr');
        let visibleDiseases = 0;
        
        diseaseRows.forEach(row => {
            if (row.cells.length === 1) return; // Skip loading/empty rows
            
            const residentName = row.cells[0].textContent.toLowerCase();
            const diseaseName = row.cells[1].textContent.toLowerCase();
            const diseaseType = row.cells[2].textContent.toLowerCase();
            const symptoms = row.cells[3].textContent.toLowerCase();
            const treatmentCell = row.cells[4];
            const treatment = treatmentCell.textContent.trim();
            const treatmentFlag = ((treatmentCell && treatmentCell.dataset && treatmentCell.dataset.treatmentFlag) || '').toLowerCase();
            const status = row.cells[5].textContent.trim();
            
            let showRow = true;
            
            // Apply status filter
            if (statusFilter && !status.toLowerCase().includes(statusFilter.toLowerCase())) {
                showRow = false;
            }
            
            // Apply treatment filter
            if (treatmentFilter && treatmentFlag !== treatmentFilter.toLowerCase()) {
                showRow = false;
            }
            
            // Apply search filter
            if (searchTerm && !residentName.includes(searchTerm) && !diseaseName.includes(searchTerm) && 
                !diseaseType.includes(searchTerm) && !symptoms.includes(searchTerm)) {
                showRow = false;
            }
            
            row.style.display = showRow ? '' : 'none';
            if (showRow) visibleDiseases++;
        });

        document.getElementById('paginationInfo').textContent = 
            `Showing ${visibleDiseases} disease record${visibleDiseases !== 1 ? 's' : ''}`;
    }

    // Setup form handlers
    function setupFormHandlers() {
        // Disease form
        document.getElementById('diseaseForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            
            console.log('Disease form data:', data);
            
            // Validate required fields
            if (!data.resident_id) {
                showNotification('Please select a resident', 'error');
                return;
            }
            
            if (!data.disease_name) {
                showNotification('Please enter a disease name', 'error');
                return;
            }
            
            if (!data.date_diagnosed) {
                showNotification('Please select a date diagnosed', 'error');
                return;
            }

            const selectedType = data.disease_type;
            if (selectedType === 'Other') {
                const customType = (data.disease_type_other || '').trim();
                if (!customType) {
                    showNotification('Please specify the disease type when selecting Other.', 'error');
                    return;
                }
                data.disease_type = customType;
            }
            delete data.disease_type_other;
            
            try {
                const url = data.record_id ? '../backend/api/diseases/update.php' : '../backend/api/diseases/create.php';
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
                    hideModal('diseaseModal');
                    loadDiseases();
                    showNotification('Disease record saved successfully!', 'success');
                } else {
                    showNotification('Error: ' + result.message, 'error');
                }
            } catch (error) {
                console.error('Form submission error:', error);
                showNotification('Error saving disease record', 'error');
            }
        });
    }

    // View functions
    let currentViewRecordId = null;
    
    async function viewDisease(recordId) {
        try {
            const response = await fetch(`../backend/api/diseases/get.php?id=${recordId}`);
            const data = await response.json();
            
            if (data.success) {
                const record = data.data;
                currentViewRecordId = recordId;
                
                const residentNameParts = [record.Firstname, record.Lastname].filter(Boolean);
                document.getElementById('viewDiseaseResident').textContent = residentNameParts.join(' ') || 'Unknown Resident';
                document.getElementById('viewDiseaseName').textContent = record.Disease_Name || 'N/A';
                const viewDiseaseType = record.DiseaseType || 'Other';
                document.getElementById('viewDiseaseType').textContent = viewDiseaseType;
                const treatmentStatus = record.Treatment_Status || record.Treatment_required || 'Under Treatment';
                const treatmentDisplay = getTreatmentDisplay(treatmentStatus);
                document.getElementById('viewDiseaseTreatment').innerHTML = createStatusBadge(treatmentDisplay.label, treatmentDisplay.requiresTreatment ? 'Under Treatment' : 'No Treatment Needed');
                
                // Format date
                let dateDisplay = 'Not specified';
                if (record.Date_Diagnosed && record.Date_Diagnosed !== '0000-00-00') {
                    const date = new Date(record.Date_Diagnosed);
                    if (!isNaN(date.getTime())) {
                        dateDisplay = date.toLocaleDateString();
                    }
                }
                document.getElementById('viewDiseaseDate').textContent = dateDisplay;
                
                document.getElementById('viewDiseaseStatus').innerHTML = createStatusBadge(record.Status || 'Active', 'Active');
                document.getElementById('viewDiseaseSymptoms').textContent = record.Symptoms || 'No symptoms recorded';
                document.getElementById('viewDiseaseNotes').textContent = record.Notes || 'No additional notes';
                
                const viewModal = document.getElementById('viewDiseaseModal');
                if (viewModal) {
                    viewModal.classList.add('show');
                    viewModal.style.display = 'flex';
                }
            }
        } catch (error) {
            showNotification('Error loading disease record', 'error');
        }
    }

    function editFromView(type) {
        if (type === 'disease' && currentViewRecordId) {
            hideModal('viewDiseaseModal');
            editDisease(currentViewRecordId);
        }
    }

    // Edit functions
    async function editDisease(recordId) {
        try {
            const response = await fetch(`../backend/api/diseases/get.php?id=${recordId}`);
            const data = await response.json();
            
            if (data.success) {
                const record = data.data;
                document.getElementById('diseaseRecordId').value = record.Record_ID;
                document.getElementById('diseaseResidentId').value = record.Resident_ID;
                const residentDisplay = [record.Firstname, record.Middlename, record.Lastname, record.Suffix]
                    .filter(part => part && part.toString().trim().length > 0)
                    .join(' ')
                    .trim();
                document.getElementById('diseaseResidentSearch').value = residentDisplay;
                document.getElementById('diseaseName').value = record.Disease_Name || '';
                applyDiseaseTypeValue(record.DiseaseType);
                document.getElementById('diseaseSymptoms').value = record.Symptoms || '';
                document.getElementById('diseaseTreatmentRequired').value = record.Treatment_Status === 'Under Treatment' ? 'Yes' : 'No';
                document.getElementById('diseaseDateDiagnosed').value = record.Date_Diagnosed || '';
                document.getElementById('diseaseNotes').value = record.Notes || '';
                document.getElementById('diseaseStatus').value = record.Status || 'Active';
                
                showDiseaseModal();
            }
        } catch (error) {
            showNotification('Error loading disease record', 'error');
        }
    }

    // Delete functions
    async function deleteDisease(recordId) {
        if (confirm('Are you sure you want to delete this disease record?')) {
            try {
                const response = await fetch(`../backend/api/diseases/delete.php?id=${recordId}`, {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                if (data.success) {
                    loadDiseases();
                    showNotification('Disease record deleted successfully!', 'success');
                } else {
                    showNotification('Error deleting disease record', 'error');
                }
            } catch (error) {
                showNotification('Error deleting disease record', 'error');
            }
        }
    }
</script>
<script src="components/sidebar.js"></script>
</body>
</html>
