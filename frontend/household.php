<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'residence';

// Set header variables
$page_icon = 'fa-home';
$page_title = 'Household Management';

// Include admin header
include 'components/admin_header.php';
?>
    <link rel="stylesheet" href="assets/css/admin-compact.css">
    <style>
        /* Household-specific styles */
        .household-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        .household-table th,
        .household-table td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }

        .household-table th.actions,
        .household-table td.actions {
            text-align: center;
        }

        .household-table th.head,
        .household-table td.head {
            width: 45%;
        }

        .household-table th.members,
        .household-table td.members {
            width: 35%;
        }
        
        .household-table td.actions {
            width: 200px;
            white-space: nowrap;
        }
        
        .household-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
        
        .household-table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .head-name {
            font-weight: 500;
            color: #2c3e50;
        }
        
        .member-count {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        
        /* Modal styles */
        .add-member-section {
            display: flex;
            gap: 15px;
            align-items: end;
            margin-top: 15px;
        }
        
        .search-container {
            flex: 2;
            position: relative;
        }
        
        .role-container {
            flex: 1;
        }
        
        #searchResults {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            max-height: 150px;
            overflow-y: auto;
            z-index: 1000;
        }
        
        .search-result-item {
            padding: 8px 12px;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }
        
        .search-result-item:hover {
            background-color: #f8f9fa;
        }
        
        .member-item-edit {
            margin-bottom: 10px;
            padding: 10px;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            background: #f8f9fa;
        }
        
        .member-info {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .member-name {
            font-weight: 500;
            color: #2c2c2c;
            min-width: 150px;
            flex: 1;
        }
        
        .member-role-select {
            padding: 5px 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 13px;
            min-width: 120px;
        }

        .custom-role-input {
            margin-top: 6px;
            padding: 6px 8px;
            border-radius: 4px;
            border: 1px solid #d1d5db;
            width: 100%;
        }
        
        .remove-member-btn {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 5px 8px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .remove-member-btn:hover {
            background: #c82333;
        }
        
        /* View modal styles */
        .household-simple-header {
            margin-bottom: 14px;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 8px;
        }
        
        .household-simple-header h2 {
            margin: 0;
            font-size: 22px;
            color: #111827;
        }
        
        .household-simple-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .summary-item {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px 12px;
            background: #f9fafb;
        }
        
        .summary-label {
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.08em;
            color: #6b7280;
        }
        
        .summary-value {
            font-size: 16px;
            font-weight: 600;
            color: #111827;
        }
        
        .simple-members-section {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 14px;
            background: #fff;
        }
        
        .simple-members-section h4 {
            margin: 0 0 10px 0;
            font-size: 16px;
            color: #111827;
        }
        
        .simple-member-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .simple-member {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border: 1px solid #eceff3;
            border-radius: 8px;
        }
        
        .simple-member-initials {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #eef2f7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #1f2937;
        }
        
        .simple-member-info {
            display: flex;
            flex-direction: column;
        }
        
        .simple-member-role {
            font-size: 12px;
            color: #6b7280;
        }
        
        .simple-empty {
            text-align: center;
            padding: 24px 12px;
            color: #6b7280;
        }
        
        .no-members-card h5 {
            margin: 0 0 8px 0;
            color: #495057;
        }
        
        .no-members-card p {
            margin: 0;
            font-size: 14px;
        }
        
        /* Keep action buttons on one line and aligned */
        .household-table .table-actions {
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: nowrap;
        }

        .household-table .table-actions .btn {
            width: 38px;
            height: 32px;
            padding: 0;
            border-radius: 999px;
        }

        @media (max-width: 768px) {
            .add-member-section {
                flex-direction: column;
                gap: 10px;
            }
            
            .member-info {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            
            .household-simple-summary {
                grid-template-columns: 1fr;
            }
            
        }
    </style>
            <!-- Single Unified Card -->
            <div class="admin-card">
                <div class="card-body">
                    <!-- Action Bar -->
                    <div class="action-bar">
                        <div class="action-buttons">
                            <button class="btn btn-pink" onclick="openCreateHouseholdModal()">
                                <i class="fas fa-plus"></i> New Household
                            </button>
                        </div>
                    </div>

                    <!-- Search and Filter Section -->
                    <div class="search-filter-section">
                        <div class="search-controls">
                            <div class="search-input-group">
                                <input type="text" id="filterSearch" placeholder="Search households..." class="search-input">
                                <button class="btn btn-secondary" id="btnSearchHouseholds">
                                    <i class="fas fa-search"></i> Search
                                </button>
                            </div>
                            <div class="filter-controls">
                                <select id="filterMinMembers" class="filter-select">
                                    <option value="">Min Members</option>
                                    <option value="1">1+</option>
                                    <option value="2">2+</option>
                                    <option value="3">3+</option>
                                    <option value="4">4+</option>
                                    <option value="5">5+</option>
                                </select>
                                <select id="filterMaxMembers" class="filter-select">
                                    <option value="">Max Members</option>
                                    <option value="2">Up to 2</option>
                                    <option value="3">Up to 3</option>
                                    <option value="4">Up to 4</option>
                                    <option value="5">Up to 5</option>
                                    <option value="10">Up to 10</option>
                                </select>
                                <select id="filterSort" class="filter-select">
                                    <option value="head" selected>Sort by Head</option>
                                    <option value="members">Sort by Members</option>
                                    <option value="created">Sort by Date</option>
                                </select>
                                <select id="filterOrder" class="filter-select">
                                    <option value="DESC">Newest First</option>
                                    <option value="ASC">Oldest First</option>
                                </select>
                                <button class="btn btn-secondary" id="btnClearFilters">
                                    <i class="fas fa-times"></i> Clear Filters
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Content Section -->
                    <div class="content-section">
                        <div id="householdTableContainer">
                            <div class="loading-state">
                                <i class="fas fa-spinner fa-spin"></i> Loading households...
                            </div>
                        </div>
                        
                        <!-- Pagination -->
                        <div id="paginationContainer" class="pagination-container" style="display: none;">
                            <!-- Pagination will be inserted here -->
                        </div>
                    </div>
                </div>
            </div>
        </div> <!-- End content-wrapper -->
    </div> <!-- End main-content -->

    <!-- Create/Edit Household Modal -->
<div id="householdModal" class="modal compact-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Create Household</h5>
                <button type="button" class="modal-close" onclick="closeHouseholdModal()">&times;</button>
            </div>
            <form id="householdForm">
                <div class="modal-body">
                    <input type="hidden" id="householdId" name="householdId">
                    <div class="form-group">
                        <label for="headName">Household Name:</label>
                        <input type="text" id="headName" name="headName" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Current Members:</label>
                        <div id="membersContainer"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Add New Member:</label>
                        <div class="add-member-section">
                            <div class="search-container" style="position: relative;">
                                <input type="text" id="memberSearch" placeholder="Search for a resident to add..." style="width: 100%;">
                                <div id="searchResults"></div>
                            </div>
                            <div class="role-container">
                                <label for="memberRole">Role:</label>
                                <select id="memberRole">
                                    <option value="Head">Head</option>
                                    <option value="Spouse">Spouse</option>
                                    <option value="Child">Child</option>
                                    <option value="Parent">Parent</option>
                                    <option value="Sibling">Sibling</option>
                                    <option value="Grandparent">Grandparent</option>
                                    <option value="Grandchild">Grandchild</option>
                                    <option value="Relative">Other Relative</option>
                                    <option value="Boarder">Boarder</option>
                                    <option value="Helper">Helper</option>
                                    <option value="Other">Other</option>
                                </select>
                                <input type="text" id="customRole" class="custom-role-input" placeholder="Enter custom role" style="display: none;">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeHouseholdModal()">Cancel</button>
                    <button type="submit" class="btn btn-pink">Save Household</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Household Modal -->
    <div id="viewHouseholdModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Household Details</h5>
                <button type="button" class="modal-close" onclick="closeViewHouseholdModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div id="householdDetails">
                    <!-- Household details will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeViewHouseholdModal()">
                    <i class="fas fa-times"></i> Close
                </button>
                <button type="button" class="btn btn-warning" onclick="editHouseholdFromView()" id="editFromViewBtn">
                    <i class="fas fa-edit"></i> Edit Household
                </button>
            </div>
        </div>
    </div>

    <script src="components/sidebar.js"></script>
    <script>
        let members = [];
        const HOUSEHOLD_ROLE_OPTIONS = [
            { value: 'Head', label: 'Head' },
            { value: 'Spouse', label: 'Spouse' },
            { value: 'Child', label: 'Child' },
            { value: 'Parent', label: 'Parent' },
            { value: 'Sibling', label: 'Sibling' },
            { value: 'Grandparent', label: 'Grandparent' },
            { value: 'Grandchild', label: 'Grandchild' },
            { value: 'Relative', label: 'Other Relative' },
            { value: 'Boarder', label: 'Boarder' },
            { value: 'Helper', label: 'Helper' }
        ];
        // No debounce; match resident list behavior (auto-apply on change and clear via button)

        document.addEventListener('DOMContentLoaded', function() {
            loadHouseholds(getFilterParams());

            const memberSearch = document.getElementById('memberSearch');
            memberSearch.addEventListener('input', handleMemberSearch);

            const householdForm = document.getElementById('householdForm');
            householdForm.addEventListener('submit', handleFormSubmit);

            // Filter events (auto-apply on change/input)
            document.getElementById('filterSearch').addEventListener('input', () => {
                loadHouseholds(getFilterParams());
            });
            document.getElementById('btnSearchHouseholds').addEventListener('click', () => {
                loadHouseholds(getFilterParams());
            });
            document.getElementById('filterMinMembers').addEventListener('change', () => {
                loadHouseholds(getFilterParams());
            });
            document.getElementById('filterMaxMembers').addEventListener('change', () => {
                loadHouseholds(getFilterParams());
            });
            document.getElementById('filterSort').addEventListener('change', () => {
                loadHouseholds(getFilterParams());
            });
            document.getElementById('filterOrder').addEventListener('change', () => {
                loadHouseholds(getFilterParams());
            });
            document.getElementById('btnClearFilters').addEventListener('click', () => {
                resetFilters();
                loadHouseholds(getFilterParams());
            });

            const memberRoleSelect = document.getElementById('memberRole');
            if (memberRoleSelect) {
                memberRoleSelect.addEventListener('change', () => toggleCustomRoleInput(memberRoleSelect.value));
                toggleCustomRoleInput(memberRoleSelect.value);
            }
        });

        function toggleCustomRoleInput(selectedValue) {
            const customInput = document.getElementById('customRole');
            if (!customInput) return;
            if (selectedValue === 'Other') {
                customInput.style.display = 'block';
                customInput.focus();
            } else {
                customInput.style.display = 'none';
                customInput.value = '';
            }
        }

        function getFilterParams() {
            const search = document.getElementById('filterSearch').value.trim();
            const minMembers = document.getElementById('filterMinMembers').value;
            const maxMembers = document.getElementById('filterMaxMembers').value;
            const sort = document.getElementById('filterSort').value;
            const order = document.getElementById('filterOrder').value;

            const params = {};
            if (search) params.search = search;
            if (minMembers !== '') params.minMembers = minMembers;
            if (maxMembers !== '') params.maxMembers = maxMembers;
            if (sort) params.sort = sort;
            if (order) params.order = order;
            return params;
        }

        function resetFilters() {
            document.getElementById('filterSearch').value = '';
            document.getElementById('filterMinMembers').value = '';
            document.getElementById('filterMaxMembers').value = '';
            document.getElementById('filterSort').value = 'head';
            document.getElementById('filterOrder').value = 'DESC';
        }

        function buildQuery(params) {
            const usp = new URLSearchParams();
            Object.entries(params || {}).forEach(([k, v]) => {
                if (v !== undefined && v !== null && v !== '') usp.append(k, v);
            });
            const qs = usp.toString();
            return qs ? `?${qs}` : '';
        }

        async function loadHouseholds(filters = {}) {
            const container = document.getElementById('householdTableContainer');
            
            // Show loading state
            container.innerHTML = '<div class="loading-state"><i class="fas fa-spinner fa-spin"></i> Loading households...</div>';
            
            try {
                const query = buildQuery(filters);
                console.log('Loading households with filters:', filters, 'Query:', query); // Debug log
                const response = await fetch(`../backend/api/household/read.php${query}`);

                if (!response.ok) {
                    const errorText = await response.text();
                    throw new Error(`Failed to load households: ${response.status} ${response.statusText}. Response: ${errorText}`);
                }

                const result = await response.json();
                container.innerHTML = '';

                if (!result.success || !result.data || result.data.length === 0) {
                    container.innerHTML = `<div class="empty-state"><i class="fas fa-home"></i><h3>No Households Yet</h3><p>Click "Add New Household" to add one.</p></div>`;
                    return;
                }

                // Create table structure
                const table = document.createElement('table');
                table.className = 'household-table';
                
                // Create table header
                const thead = document.createElement('thead');
                thead.innerHTML = `
                    <tr>
                        <th class="head">Household Name</th>
                        <th class="members">Members</th>
                        <th class="actions">Actions</th>
                    </tr>
                `;
                table.appendChild(thead);
                
                // Create table body
                const tbody = document.createElement('tbody');
                result.data.forEach(household => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="head"><span class="head-name">${household.Head_Name || 'Not Assigned'}</span></td>
                        <td class="members"><span class="member-count">${household.Member_Count} Members</span></td>
                        <td class="actions">
                            <div class="table-actions">
                                <button class="btn btn-info btn-sm" onclick="viewHousehold(${household.Household_ID})" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-warning btn-sm" onclick="editHousehold(${household.Household_ID})" title="Edit Household">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="deleteHousehold(${household.Household_ID})" title="Delete Household">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
                table.appendChild(tbody);
                container.appendChild(table);

            } catch (error) {
                console.error('Error loading households:', error);
                container.innerHTML = `<p>Error loading households. Check the console for more details.</p>`;
            }
        }

        async function handleMemberSearch(event) {
            const searchTerm = event.target.value;
            const searchResults = document.getElementById('searchResults');
            if (searchTerm.length < 2) {
                searchResults.innerHTML = '';
                return;
            }
            try {
                const response = await fetch(`../backend/api/residents/quick_search.php?search=${searchTerm}`);
                if (!response.ok) {
                    throw new Error('Search request failed');
                }
                const data = await response.json();
                searchResults.innerHTML = '';
                if (data.success && data.data.residents && data.data.residents.length > 0) {
                    data.data.residents.forEach(resident => {
                        const residentName = `${resident.Firstname} ${resident.Lastname}`;
                        const resultItem = document.createElement('div');
                        resultItem.className = 'search-result-item';
                        resultItem.textContent = residentName;
                        resultItem.onclick = () => addMember(resident.Resident_ID, residentName);
                        searchResults.appendChild(resultItem);
                    });
                } else {
                    searchResults.innerHTML = '<div>No residents found.</div>';
                }
            } catch (error) {
                console.error('Error searching residents:', error);
                searchResults.innerHTML = '<div>Error searching.</div>';
            }
        }

        function addMember(residentId, residentName) {
            if (members.find(m => m.resident_id === residentId)) return; // Prevent duplicates
            const roleSelect = document.getElementById('memberRole');
            const customRoleInput = document.getElementById('customRole');
            let selectedRole = roleSelect ? roleSelect.value : '';
            if (selectedRole === 'Other') {
                const customRole = (customRoleInput?.value || '').trim();
                if (!customRole) {
                    alert('Please enter the custom role for this member.');
                    customRoleInput?.focus();
                    return;
                }
                selectedRole = customRole;
            }
            members.push({ 
                resident_id: residentId, 
                resident_name: residentName,
                role: selectedRole 
            });
            document.getElementById('memberSearch').value = '';
            document.getElementById('searchResults').innerHTML = '';
            if (customRoleInput) {
                customRoleInput.value = '';
                customRoleInput.style.display = 'none';
            }
            if (roleSelect) {
                roleSelect.value = HOUSEHOLD_ROLE_OPTIONS[0].value;
                toggleCustomRoleInput(roleSelect.value);
            }
            renderMembers();
        }

        function removeMember(residentId) {
            members = members.filter(m => m.resident_id !== residentId);
            renderMembers();
        }

        function updateMemberRole(memberIndex, newRole) {
            if (!members[memberIndex]) {
                return;
            }
            if (newRole === 'Other') {
                const customRole = prompt('Enter the custom role for this member:');
                if (!customRole || !customRole.trim()) {
                    renderMembers();
                    return;
                }
                members[memberIndex].role = customRole.trim();
                renderMembers();
            } else {
                members[memberIndex].role = newRole;
            }
        }

        function renderMembers() {
            const membersContainer = document.getElementById('membersContainer');
            membersContainer.innerHTML = '';
            members.forEach((member, index) => {
                const memberDiv = document.createElement('div');
                memberDiv.className = 'member-item-edit';
                memberDiv.innerHTML = `
                    <div class="member-info">
                        <span class="member-name">${member.resident_name}</span>
                        <select class="member-role-select" onchange="updateMemberRole(${index}, this.value)">
                            ${buildRoleOptions(member.role)}
                        </select>
                        <button type="button" class="remove-member-btn" onclick="removeMember(${member.resident_id})" title="Remove member">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
                membersContainer.appendChild(memberDiv);
            });
        }

        function buildRoleOptions(selectedRole) {
            let options = HOUSEHOLD_ROLE_OPTIONS.map(opt => {
                const isSelected = selectedRole === opt.value ? 'selected' : '';
                return `<option value="${opt.value}" ${isSelected}>${opt.label}</option>`;
            }).join('');
            const hasMatch = HOUSEHOLD_ROLE_OPTIONS.some(opt => opt.value === selectedRole);
            if (selectedRole && !hasMatch && selectedRole !== 'Other') {
                options += `<option value="${selectedRole}" selected>${selectedRole}</option>`;
            }
            const otherSelected = selectedRole === 'Other' ? 'selected' : '';
            options += `<option value="Other" ${otherSelected}>Other</option>`;
            return options;
        }

        async function handleFormSubmit(event) {
            event.preventDefault();
            const householdId = document.getElementById('householdId').value;
            const headName = document.getElementById('headName').value;
            const isEdit = householdId && householdId.trim() !== '';
            
            const payload = {
                Head_Name: headName,
                members: members
            };
            
            if (isEdit) {
                payload.Household_ID = householdId;
            }

            try {
                const url = isEdit ? '../backend/api/household/update.php' : '../backend/api/household/create.php';
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                
                const result = await response.json();
                
                if (response.ok && result.success) {
                    console.log(`Household ${isEdit ? 'updated' : 'created'} successfully!`);
                    closeHouseholdModal();
                    loadHouseholds();
                } else {
                    throw new Error(result.message || `Failed to ${isEdit ? 'update' : 'create'} household`);
                }
            } catch (error) {
                console.error(`Error ${isEdit ? 'updating' : 'creating'} household:`, error);
                console.error(`Error: ${error.message}`);
            }
        }

        function openCreateHouseholdModal() {
            document.getElementById('modalTitle').innerText = 'Create Household';
            document.getElementById('householdForm').reset();
            document.getElementById('householdId').value = ''; // Clear hidden ID field
            members = [];
            renderMembers();
            document.getElementById('householdModal').classList.add('show');
        }

        function closeHouseholdModal() {
            document.getElementById('householdModal').classList.remove('show');
        }

        async function viewHousehold(id) {
            try {
                const response = await fetch(`../backend/api/household/read.php?id=${id}`);
                const result = await response.json();
                
                if (response.ok && result.success) {
                    const household = result.data;
                    const detailsContainer = document.getElementById('householdDetails');
                    
                    // Store household ID for edit button
                    document.getElementById('editFromViewBtn').setAttribute('data-household-id', household.Household_ID);
                    
                    const memberCount = household.members ? household.members.length : 0;
                    const createdDate = household.dateCreated ? new Date(household.dateCreated).toLocaleDateString() : 'Unknown';
                    
                    // Generate member cards HTML
                    let membersHtml = '';
                    if (household.members && household.members.length > 0) {
                        membersHtml = household.members.map(member => {
                            const initials = `${member.Firstname.charAt(0)}${member.Lastname.charAt(0)}`.toUpperCase();
                            const role = member.Role || 'Other';
                            
                            return `
                                <div class="simple-member">
                                    <div class="simple-member-initials">${initials}</div>
                                    <div class="simple-member-info">
                                        <div>${member.Firstname} ${member.Lastname}</div>
                                        <span class="simple-member-role">${role}</span>
                                    </div>
                                </div>
                            `;
                        }).join('');
                    } else {
                        membersHtml = `
                            <div class="simple-empty">
                                <p>No members have been added to this household yet.</p>
                            </div>
                        `;
                    }
                    
                    detailsContainer.innerHTML = `
                        <div class="household-simple-summary">
                            <div class="summary-item">
                                <span class="summary-label">Household Name</span>
                                <div class="summary-value">${household.Head_Name || 'Not Set'}</div>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Members</span>
                                <div class="summary-value">${memberCount}</div>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Date Created</span>
                                <div class="summary-value">${createdDate}</div>
                            </div>
                        </div>
                        <div class="simple-members-section">
                            <h4>Household Members</h4>
                            <div class="simple-member-list">
                                ${membersHtml}
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('viewHouseholdModal').classList.add('show');
                } else {
                    console.error('Error loading household details:', (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error viewing household:', error);
                console.error('Error loading household details. Please try again.');
            }
        }

        async function editHousehold(id) {
            try {
                const response = await fetch(`../backend/api/household/read.php?id=${id}`);
                const result = await response.json();
                
                if (response.ok && result.success) {
                    const household = result.data;
                    
                    // Populate edit form
                    document.getElementById('modalTitle').innerText = 'Edit Household';
                    document.getElementById('householdId').value = household.Household_ID;
                    document.getElementById('headName').value = household.Head_Name || '';
                    
                    // Load existing members
                    members = household.members ? household.members.map(member => ({
                        resident_id: member.Resident_ID,
                        resident_name: `${member.Firstname} ${member.Lastname}`,
                        role: member.Role || 'Member'
                    })) : [];
                    
                    renderMembers();
                    document.getElementById('householdModal').classList.add('show');
                } else {
                    console.error('Error loading household for editing:', (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading household for edit:', error);
                console.error('Error loading household for editing. Please try again.');
            }
        }

        async function deleteHousehold(id) {
            if (!confirm('Are you sure you want to delete this household?\n\nThis will also remove all members assigned to this household.\n\nThis action cannot be undone.')) {
                return;
            }
            
            try {
                // Show loading state
                const deleteButton = event.target;
                const originalText = deleteButton.innerHTML;
                deleteButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                deleteButton.disabled = true;
                
                const response = await fetch(`../backend/api/household/delete.php?id=${id}`, {
                    method: 'GET'
                });
                
                // Reset button state
                deleteButton.innerHTML = originalText;
                deleteButton.disabled = false;
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    console.log('Household deleted successfully!');
                    loadHouseholds(getFilterParams()); // Reload the table with current filters
                } else {
                    console.error('Delete failed:', result);
                    console.error('Error deleting household:', (result.message || 'Unknown error occurred'));
                }
            } catch (error) {
                console.error('Error deleting household:', error);
                
                // More specific error messages
                let errorMessage = 'Error deleting household. ';
                if (error.message.includes('HTTP error')) {
                    errorMessage += 'Server error occurred.';
                } else if (error.message.includes('Failed to fetch')) {
                    errorMessage += 'Network error. Please check your connection.';
                } else {
                    errorMessage += 'Please try again.';
                }
                
                console.error(errorMessage);
            }
        }

        function closeViewHouseholdModal() {
            document.getElementById('viewHouseholdModal').classList.remove('show');
        }

        function editHouseholdFromView() {
            const householdId = document.getElementById('editFromViewBtn').getAttribute('data-household-id');
            closeViewHouseholdModal();
            
            // Small delay to ensure view modal is closed before opening edit modal
            setTimeout(() => {
                editHousehold(householdId);
            }, 100);
        }

 
    </script>
</body>
</html>

