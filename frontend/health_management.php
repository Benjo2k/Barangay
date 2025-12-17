<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'health';

// Set header variables
$page_icon = 'fa-heartbeat';
$page_title = 'Health Management';

// Include admin header
include 'components/admin_header.php';
?>

<style>
    .severity-mild { background-color: #d4edda; color: #155724; }
    .severity-moderate { background-color: #fff3cd; color: #856404; }
    .severity-severe { background-color: #f8d7da; color: #721c24; }
    .treatment-yes { background-color: #f8d7da; color: #721c24; }
    .treatment-no { background-color: #d4edda; color: #155724; }
    .form-row { display: flex; gap: 15px; margin-bottom: 15px; }
    .form-group { display: flex; flex-direction: column; flex: 1; }
    .form-group label { margin-bottom: 8px; font-weight: 600; color: #333; }
    .form-group input, .form-group select, .form-group textarea { 
        padding: 12px; border: 2px solid #e9ecef; border-radius: 6px; 
        font-size: 14px; transition: border-color 0.3s; 
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        border-color: #e91e63; outline: none; box-shadow: 0 0 0 3px rgba(233, 30, 99, 0.1);
    }
    .required { color: #dc3545; font-weight: bold; }
    .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
    .section-header { margin: 1.5rem 0 1rem 0; padding-bottom: 0.5rem; border-bottom: 2px solid #e9ecef; }
    .section-header h4 { margin: 0; color: #495057; font-size: 1.1rem; font-weight: 600; }
    .section-header i { margin-right: 8px; color: #e91e63; }
    .section-header .btn { background-color: white; color: #e91e63; border: 2px solid #e91e63; }
    .section-header .btn:hover { background-color: #e91e63; color: white; }
    .resident-search { position: relative; }
    .resident-dropdown { position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #ddd; border-top: none; max-height: 200px; overflow-y: auto; z-index: 1000; display: none; }
    .resident-option { padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #eee; }
    .resident-option:hover { background-color: #f8f9fa; }
    .resident-option.selected { background-color: #e91e63; color: white; }
    .modal-body { max-height: none; overflow: visible; padding: 15px; }
    .form-row { margin-bottom: 8px; }
    .form-group { margin-bottom: 8px; }
    .form-group label { margin-bottom: 4px; }
    .form-group input, .form-group select, .form-group textarea { 
        padding: 8px 12px; 
        border: 2px solid #e9ecef; 
        border-radius: 6px; 
        font-size: 14px; 
        transition: border-color 0.3s; 
    }
    @media (max-width: 768px) { 
        .form-row { flex-direction: column; gap: 10px; } 
        .action-bar { flex-direction: column; gap: 10px; }
        .action-bar h3 { margin-bottom: 0; }
        .section-header { flex-direction: column !important; align-items: flex-start !important; gap: 10px; }
        .section-header button { width: 100%; }
    }
</style>

            <!-- Single Unified Card -->
            <div class="admin-card">
                <div class="card-body">

                    <!-- Search and Filter Section -->
                    <div class="search-filter-section">
                        <div class="search-filter-row">
                            <div class="filter-controls-left">
                                <select id="recordTypeFilter" class="filter-select">
                                    <option value="">All Records</option>
                                    <option value="disability">Disabilities Only</option>
                                    <option value="disease">Diseases Only</option>
                                </select>
                                <select id="statusFilter" class="filter-select">
                                    <option value="">All Status</option>
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                    <option value="Recovered">Recovered</option>
                                </select>
                                <select id="severityFilter" class="filter-select">
                                    <option value="">All Levels</option>
                                    <option value="Mild">Mild</option>
                                    <option value="Moderate">Moderate</option>
                                    <option value="Severe">Severe</option>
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
                                <input type="text" id="searchInput" placeholder="Search health records..." class="search-input">
                            </div>
                        </div>
                    </div>

                    <!-- Content Section with Sections -->
                    <div class="content-section">
                        <!-- Disabilities Section -->
                        <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                            <h4>Disabilities</h4>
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

                        <!-- Contagious Diseases Section -->
                        <div class="section-header" style="margin-top: 2rem; display: flex; justify-content: space-between; align-items: center;">
                            <h4>Contagious Diseases</h4>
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
                            <div class="pagination-info" id="paginationInfo">Showing health records</div>
                            <div class="pagination" id="pagination"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div> <!-- End content-wrapper -->
    </div> <!-- End main-content -->

<!-- Disability Modal -->
<div class="modal compact-modal" id="disabilityModal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">Manage Disability</h5>
            <button class="modal-close" onclick="hideModal('disabilityModal')"><i class="fas fa-times"></i></button>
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
                        <label for="disabilityDateIdentified">Date Identified</label>
                        <input type="date" id="disabilityDateIdentified" name="date_identified" class="form-control">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="disabilityStatus">Status</label>
                        <select id="disabilityStatus" name="status" class="form-control">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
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
                
                <div class="form-actions" style="margin-top: 20px; text-align: right;">
                    <button type="button" class="btn btn-secondary" onclick="hideModal('disabilityModal')">Cancel</button>
                    <button type="submit" class="btn btn-pink">Save Disability Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Disease Modal -->
<div class="modal compact-modal" id="diseaseModal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">Manage Contagious Disease</h5>
            <button class="modal-close" onclick="hideModal('diseaseModal')"><i class="fas fa-times"></i></button>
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
                        <input type="text" id="diseaseType" name="disease_type" class="form-control" placeholder="e.g., Viral, Bacterial, Fungal">
                    </div>
                    <div class="form-group">
                        <label for="diseaseSymptoms">Symptoms</label>
                        <input type="text" id="diseaseSymptoms" name="symptoms" class="form-control" placeholder="List main symptoms">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="diseaseContagionMethod">Contagion Method</label>
                        <input type="text" id="diseaseContagionMethod" name="contagion_method" class="form-control" placeholder="e.g., Airborne, Contact, Vector-borne">
                    </div>
                    <div class="form-group">
                        <label for="diseaseTreatmentRequired">Treatment Required</label>
                        <select id="diseaseTreatmentRequired" name="treatment_required" class="form-control">
                            <option value="No">No</option>
                            <option value="Yes">Yes</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="diseaseQuarantinePeriod">Quarantine Period (days)</label>
                        <input type="number" id="diseaseQuarantinePeriod" name="quarantine_period" class="form-control" min="0" placeholder="Number of days">
                    </div>
                    <div class="form-group">
                        <label for="diseaseStatus">Status</label>
                        <select id="diseaseStatus" name="status" class="form-control">
                            <option value="Active">Active</option>
                            <option value="Recovered">Recovered</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-actions" style="margin-top: 20px; text-align: right;">
                    <button type="button" class="btn btn-secondary" onclick="hideModal('diseaseModal')">Cancel</button>
                    <button type="submit" class="btn btn-pink">Save Disease Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    let currentResidentId = null;

    document.addEventListener('DOMContentLoaded', () => {
        loadResidents();
        loadAllHealthRecords();
        setupFormHandlers();
        
        // Setup filter event listeners
        setupFilterEventListeners();
    });

    let allResidents = [];

    // Load residents for dropdowns
    async function loadResidents() {
        try {
            console.log('Loading residents from database...'); // Debug log
            const response = await fetch('../backend/api/residents/search.php');
            const data = await response.json();
            
            console.log('Residents API response:', data); // Debug log
            
            if (data.success) {
                allResidents = data.data;
                console.log('Loaded residents count:', allResidents.length); // Debug log
                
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
            { search: 'disabilityResidentSearch', hidden: 'disabilityResidentId', dropdown: 'disabilityResidentDropdown' },
            { search: 'diseaseResidentSearch', hidden: 'diseaseResidentId', dropdown: 'diseaseResidentDropdown' }
        ];

        searchInputs.forEach(config => {
            const searchInput = document.getElementById(config.search);
            const dropdown = document.getElementById(config.dropdown);
            const hiddenField = document.getElementById(config.hidden);

            console.log(`Setting up ${config.search}:`, searchInput ? 'found' : 'not found');

            if (!searchInput || !dropdown || !hiddenField) return;

            searchInput.replaceWith(searchInput.cloneNode(true));
            const newSearchInput = document.getElementById(config.search);
            const newDropdown = document.getElementById(config.dropdown);
            const newHiddenField = document.getElementById(config.hidden);

            const hideDropdown = () => {
                newDropdown.style.display = 'none';
            };

            const resetHiddenField = () => {
                newHiddenField.value = '';
                newSearchInput.dataset.selectedId = '';
            };

            const renderResidentOptions = matches => {
                if (!matches || matches.length === 0) {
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

            const selectResident = option => {
                if (!option || !option.dataset.id) return;
                const residentId = option.dataset.id;
                const residentName = option.dataset.name;

                newSearchInput.value = residentName;
                newSearchInput.dataset.selectedId = residentId;
                newHiddenField.value = residentId;
                hideDropdown();
                console.log(`Selected resident for ${config.search}:`, { id: residentId, name: residentName });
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

    // Load all health records
    function loadAllHealthRecords() {
        loadDisabilities();
        loadDiseases();
    }

    // Load disabilities
    async function loadDisabilities() {
        try {
            const response = await fetch('../backend/api/disabilities/list_all.php');
            const data = await response.json();
            
            if (data.success) {
                renderDisabilitiesTable(data.data);
            } else {
                document.getElementById('disabilitiesTableBody').innerHTML = 
                    '<tr><td colspan="7" class="text-center">No disabilities found</td></tr>';
            }
        } catch (error) {
            console.error('Error loading disabilities:', error);
            document.getElementById('disabilitiesTableBody').innerHTML = 
                '<tr><td colspan="7" class="text-center text-danger">Error loading disabilities</td></tr>';
        }
    }

    // Load diseases
    async function loadDiseases() {
        try {
            const response = await fetch('../backend/api/diseases/list_all.php');
            const data = await response.json();
            
            if (data.success) {
                renderDiseasesTable(data.data);
            } else {
                document.getElementById('diseasesTableBody').innerHTML = 
                    '<tr><td colspan="7" class="text-center">No diseases found</td></tr>';
            }
        } catch (error) {
            console.error('Error loading diseases:', error);
            document.getElementById('diseasesTableBody').innerHTML = 
                '<tr><td colspan="7" class="text-center text-danger">Error loading diseases</td></tr>';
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
                    <button class="btn btn-sm btn-info" onclick="editDisability(${disability.Record_ID})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteDisability(${disability.Record_ID})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
            `;
        }).join('');
    }

    // Render diseases table
    function renderDiseasesTable(diseases) {
        const tbody = document.getElementById('diseasesTableBody');
        
        if (diseases.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center">No diseases found</td></tr>';
            return;
        }

        tbody.innerHTML = diseases.map(disease => `
            <tr data-resident-id="${disease.Resident_ID}">
                <td>${disease.Firstname} ${disease.Lastname}</td>
                <td>${disease.Disease_Name || 'N/A'}</td>
                <td>${disease.DiseaseType || 'N/A'}</td>
                <td>${disease.Symptoms || 'N/A'}</td>
                <td><span class="badge treatment-${disease.Treatment_required?.toLowerCase() || 'no'}">${disease.Treatment_required || 'No'}</span></td>
                <td><span class="status-badge status-${disease.Status?.toLowerCase() || 'active'}">${disease.Status || 'Active'}</span></td>
                <td>
                    <button class="btn btn-sm btn-info" onclick="editDisease(${disease.Record_ID})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteDisease(${disease.Record_ID})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }

    // Modal functions
    function showDisabilityModal() {
        document.getElementById('disabilityModal').style.display = 'block';
        // Ensure resident search is set up when modal opens
        setTimeout(() => {
            if (allResidents.length > 0) {
                setupResidentSearch();
            }
        }, 100);
    }

    function showDiseaseModal() {
        document.getElementById('diseaseModal').style.display = 'block';
        // Ensure resident search is set up when modal opens
        setTimeout(() => {
            if (allResidents.length > 0) {
                setupResidentSearch();
            }
        }, 100);
    }

    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
        // Reset forms and clear search inputs
        if (modalId === 'disabilityModal') {
            document.getElementById('disabilityForm').reset();
            document.getElementById('disabilityResidentSearch').value = '';
            document.getElementById('disabilityResidentId').value = '';
        }
        if (modalId === 'diseaseModal') {
            document.getElementById('diseaseForm').reset();
            document.getElementById('diseaseResidentSearch').value = '';
            document.getElementById('diseaseResidentId').value = '';
        }
    }


    // Setup form handlers
    function setupFormHandlers() {
        // Disability form
        document.getElementById('disabilityForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            
            console.log('Disability form data:', data); // Debug log
            
            // Validate required fields
            if (!data.resident_id) {
                showNotification('Please select a resident', 'error');
                return;
            }
            
            if (!data.disability_name) {
                showNotification('Please enter a disability name', 'error');
                return;
            }
            
            try {
                const url = data.record_id ? '../backend/api/disabilities/update.php' : '../backend/api/disabilities/create.php';
                const method = data.record_id ? 'PUT' : 'POST';
                
                console.log('Sending to:', url, 'Method:', method, 'Data:', data); // Debug log
                
                const response = await fetch(url, {
                    method: method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                
                // Check if response is actually JSON
                const responseText = await response.text();
                console.log('Raw API response:', responseText); // Debug log
                
                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (jsonError) {
                    console.error('JSON Parse Error:', jsonError);
                    console.error('Response was:', responseText);
                    showNotification('Server returned invalid response. Check console for details.', 'error');
                    return;
                }
                
                console.log('Parsed API response:', result); // Debug log
                
                if (result.success) {
                    hideModal('disabilityModal');
                    loadDisabilities();
                    showNotification('Disability record saved successfully!', 'success');
                } else {
                    showNotification('Error: ' + result.message, 'error');
                }
            } catch (error) {
                console.error('Form submission error:', error); // Debug log
                showNotification('Error saving disability record', 'error');
            }
        });

        // Disease form
        document.getElementById('diseaseForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            
            console.log('Disease form data:', data); // Debug log
            
            // Validate required fields
            if (!data.resident_id) {
                showNotification('Please select a resident', 'error');
                return;
            }
            
            if (!data.disease_name) {
                showNotification('Please enter a disease name', 'error');
                return;
            }
            
            try {
                const url = data.record_id ? '../backend/api/diseases/update.php' : '../backend/api/diseases/create.php';
                const method = data.record_id ? 'PUT' : 'POST';
                
                console.log('Sending to:', url, 'Method:', method, 'Data:', data); // Debug log
                
                const response = await fetch(url, {
                    method: method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                console.log('API response:', result); // Debug log
                
                if (result.success) {
                    hideModal('diseaseModal');
                    loadDiseases();
                    showNotification('Disease record saved successfully!', 'success');
                } else {
                    showNotification('Error: ' + result.message, 'error');
                }
            } catch (error) {
                console.error('Form submission error:', error); // Debug log
                showNotification('Error saving disease record', 'error');
            }
        });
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

    async function editDisease(recordId) {
        try {
            const response = await fetch(`../backend/api/diseases/get.php?id=${recordId}`);
            const data = await response.json();
            
            if (data.success) {
                const record = data.data;
                document.getElementById('diseaseRecordId').value = record.Record_ID;
                document.getElementById('diseaseResidentId').value = record.Resident_ID;
                document.getElementById('diseaseResidentSearch').value = `${record.Firstname} ${record.Lastname}`;
                document.getElementById('diseaseName').value = record.Disease_Name;
                document.getElementById('diseaseType').value = record.DiseaseType;
                document.getElementById('diseaseSymptoms').value = record.Symptoms;
                document.getElementById('diseaseContagionMethod').value = record.ContagionMethod;
                document.getElementById('diseaseTreatmentRequired').value = record.Treatment_required;
                document.getElementById('diseaseQuarantinePeriod').value = record.quarantinePeriod;
                document.getElementById('diseaseStatus').value = record.Status;
                
                showDiseaseModal();
            }
        } catch (error) {
            showNotification('Error loading disease record', 'error');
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
                    showNotification('Error: ' + data.message, 'error');
                }
            } catch (error) {
                showNotification('Error deleting disability record', 'error');
            }
        }
    }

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
                    showNotification('Error: ' + data.message, 'error');
                }
            } catch (error) {
                showNotification('Error deleting disease record', 'error');
            }
        }
    }

    // Notification function
    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type === 'success' ? 'success' : 'error'}`;
        notification.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 10000; padding: 15px; border-radius: 5px; color: white; font-weight: bold;';
        notification.style.backgroundColor = type === 'success' ? '#28a745' : '#dc3545';
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    // Filter and search functionality
    function clearFilters() {
        document.getElementById('recordTypeFilter').value = '';
        document.getElementById('statusFilter').value = '';
        document.getElementById('severityFilter').value = '';
        document.getElementById('treatmentFilter').value = '';
        document.getElementById('dateFilter').value = '';
        document.getElementById('searchInput').value = '';
        
        // Reset section visibility
        const disabilitiesHeader = document.querySelectorAll('.section-header')[0];
        const disabilitiesTable = document.getElementById('disabilitiesTable').parentElement;
        const diseasesHeader = document.querySelectorAll('.section-header')[1];
        const diseasesTable = document.getElementById('diseasesTable').parentElement;
        
        // Show both sections
        disabilitiesHeader.style.display = 'flex';
        disabilitiesTable.style.display = 'block';
        diseasesHeader.style.display = 'flex';
        diseasesTable.style.display = 'block';
        
        // Show all rows in both tables
        const allRows = document.querySelectorAll('#disabilitiesTable tbody tr, #diseasesTable tbody tr');
        allRows.forEach(row => {
            if (row.cells.length > 1) { // Skip loading/empty rows
                row.style.display = '';
            }
        });
        
        // Update pagination info
        loadAllHealthRecords();
    }

    // Setup filter event listeners
    function setupFilterEventListeners() {
        // Record type filter
        document.getElementById('recordTypeFilter').addEventListener('change', function() {
            filterRecords();
        });

        // Status filter
        document.getElementById('statusFilter').addEventListener('change', function() {
            filterRecords();
        });

        // Severity/Level filter
        document.getElementById('severityFilter').addEventListener('change', function() {
            filterRecords();
        });

        // Treatment filter
        document.getElementById('treatmentFilter').addEventListener('change', function() {
            filterRecords();
        });

        // Date filter
        document.getElementById('dateFilter').addEventListener('change', function() {
            filterRecords();
        });

        // Search input
        document.getElementById('searchInput').addEventListener('input', function() {
            filterRecords();
        });
    }

    function filterRecords() {
        const typeFilter = document.getElementById('recordTypeFilter').value;
        const statusFilter = document.getElementById('statusFilter').value;
        const severityFilter = document.getElementById('severityFilter').value;
        const treatmentFilter = document.getElementById('treatmentFilter').value;
        const dateFilter = document.getElementById('dateFilter').value;
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();

        // Show/hide entire sections based on type filter
        const disabilitiesHeader = document.querySelectorAll('.section-header')[0];
        const disabilitiesTable = document.getElementById('disabilitiesTable').parentElement;
        const diseasesHeader = document.querySelectorAll('.section-header')[1];
        const diseasesTable = document.getElementById('diseasesTable').parentElement;

        if (typeFilter === 'disease') {
            // Hide disabilities section, show diseases section
            disabilitiesHeader.style.display = 'none';
            disabilitiesTable.style.display = 'none';
            diseasesHeader.style.display = 'flex';
            diseasesTable.style.display = 'block';
        } else if (typeFilter === 'disability') {
            // Hide diseases section, show disabilities section
            disabilitiesHeader.style.display = 'flex';
            disabilitiesTable.style.display = 'block';
            diseasesHeader.style.display = 'none';
            diseasesTable.style.display = 'none';
        } else {
            // Show both sections
            disabilitiesHeader.style.display = 'flex';
            disabilitiesTable.style.display = 'block';
            diseasesHeader.style.display = 'flex';
            diseasesTable.style.display = 'block';
        }

        // Filter disabilities table
        const disabilityRows = document.querySelectorAll('#disabilitiesTable tbody tr');
        let visibleDisabilities = 0;
        
        disabilityRows.forEach(row => {
            if (row.cells.length === 1) return; // Skip loading/empty rows
            
            const residentName = row.cells[0].textContent.toLowerCase();
            const disabilityName = row.cells[1].textContent.toLowerCase();
            const level = row.cells[2].textContent.trim();
            const dateText = row.cells[3].textContent.trim();
            const status = row.cells[4].textContent.trim();
            const residentId = row.getAttribute('data-resident-id');
            
            let showRow = true;
            
            // Apply status filter
            if (statusFilter && !status.toLowerCase().includes(statusFilter.toLowerCase())) {
                showRow = false;
            }
            
            // Apply severity/level filter
            if (severityFilter && !level.toLowerCase().includes(severityFilter.toLowerCase())) {
                showRow = false;
            }
            
            // Apply date filter
            if (dateFilter && dateText !== 'N/A') {
                const recordDate = new Date(dateText);
                const today = new Date();
                const showByDate = checkDateFilter(recordDate, today, dateFilter);
                if (!showByDate) {
                    showRow = false;
                }
            }
            
            // Apply search filter
            if (searchTerm && !residentName.includes(searchTerm) && !disabilityName.includes(searchTerm)) {
                showRow = false;
            }
            
            row.style.display = showRow ? '' : 'none';
            if (showRow) visibleDisabilities++;
        });

        // Filter diseases table
        const diseaseRows = document.querySelectorAll('#diseasesTable tbody tr');
        let visibleDiseases = 0;
        
        diseaseRows.forEach(row => {
            if (row.cells.length === 1) return; // Skip loading/empty rows
            
            const residentName = row.cells[0].textContent.toLowerCase();
            const diseaseName = row.cells[1].textContent.toLowerCase();
            const diseaseType = row.cells[2].textContent.toLowerCase();
            const symptoms = row.cells[3].textContent.toLowerCase();
            const treatment = row.cells[4].textContent.trim();
            const status = row.cells[5].textContent.trim();
            const residentId = row.getAttribute('data-resident-id');
            
            let showRow = true;
            
            // Apply status filter
            if (statusFilter && !status.toLowerCase().includes(statusFilter.toLowerCase())) {
                showRow = false;
            }
            
            // Apply treatment filter
            if (treatmentFilter && !treatment.toLowerCase().includes(treatmentFilter.toLowerCase())) {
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

        // Update pagination info
        const totalVisible = visibleDisabilities + visibleDiseases;
        document.getElementById('paginationInfo').textContent = 
            `Showing ${totalVisible} health record${totalVisible !== 1 ? 's' : ''}`;
    }

    // Date filter helper function
    function checkDateFilter(recordDate, today, filterType) {
        const recordTime = recordDate.getTime();
        const todayTime = today.getTime();
        
        switch (filterType) {
            case 'today':
                const todayStart = new Date(today.getFullYear(), today.getMonth(), today.getDate()).getTime();
                const todayEnd = todayStart + (24 * 60 * 60 * 1000) - 1;
                return recordTime >= todayStart && recordTime <= todayEnd;
                
            case 'week':
                const weekStart = new Date(today);
                weekStart.setDate(today.getDate() - today.getDay());
                weekStart.setHours(0, 0, 0, 0);
                return recordTime >= weekStart.getTime();
                
            case 'month':
                const monthStart = new Date(today.getFullYear(), today.getMonth(), 1).getTime();
                return recordTime >= monthStart;
                
            case 'year':
                const yearStart = new Date(today.getFullYear(), 0, 1).getTime();
                return recordTime >= yearStart;
                
            default:
                return true;
        }
    }
</script>
<script src="components/sidebar.js"></script>
</body>
</html>
