<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'residence';

// Set header variables
$page_icon = 'fa-users-cog';
$page_title = 'Organization Management';

// Include admin header
include 'components/admin_header.php';
?>

<!-- Single Unified Card -->
<div class="admin-card">
    <div class="card-body">
        <!-- Action Bar -->
        <div class="action-bar">
            <div class="action-buttons">
                <button class="btn btn-pink" onclick="openCreateOrganizationModal()">
                    <i class="fas fa-plus"></i> New Organization
                </button>
            </div>
        </div>

        <!-- Search and Filter Section -->
        <div class="search-filter-section">
            <div class="search-filter-row">
                <div class="filter-controls-left">
                    <select id="filterStatus" class="filter-select">
                        <option value="">All Status</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                    <button class="btn btn-secondary" onclick="clearFilters()">
                        <i class="fas fa-times"></i> Clear Filters
                    </button>
                </div>
                <div class="search-controls-right">
                    <input type="text" id="searchOrganizations" placeholder="Search organizations, leaders, or contact info..." class="search-input">
                </div>
            </div>
        </div>

        <!-- Content Section -->
        <div class="content-section">
            <div class="table-responsive">
                <table class="data-table" id="organizationsTable">
                    <thead>
                        <tr>
                            <th>Organization Name</th>
                            <th>Organization Contact</th>
                            <th>Leader</th>
                            <th>Members</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="organizationsTableBody">
                        <tr>
                            <td colspan="6" class="text-center">
                                <div class="loading-spinner">
                                    <i class="fas fa-spinner fa-spin"></i> Loading organizations...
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

<!-- Create/Edit Organization Modal -->
<div id="organizationModal" class="modal compact-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="orgModalTitle">Create Organization</h5>
            <button type="button" class="modal-close close" onclick="closeOrganizationModal()" aria-label="Close organization form">&times;</button>
        </div>
        <form id="organizationForm">
            <div class="modal-body">
                <input type="hidden" id="Organization_ID" name="Organization_ID">
                <div class="form-group">
                    <label for="orgName">Name</label>
                    <input type="text" id="orgName" name="orgName" required>
                </div>
                <div class="form-group">
                    <label for="leaderSearch">Organization Leader (optional)</label>
                    <input type="text" id="leaderSearch" placeholder="Search for a resident..." autocomplete="off">
                    <div id="leaderResults" class="search-results" style="display: none;"></div>
                    <input type="hidden" id="selectedLeaderId" name="selectedLeaderId">
                    <div id="selectedLeaderDisplay" class="selected-resident" style="display: none;">
                        <span id="selectedLeaderName"></span>
                        <button type="button" class="remove-selection" onclick="clearLeaderSelection()">&times;</button>
                    </div>
                </div>
                <div class="form-group" id="statusFormGroup" style="display: none;">
                    <label for="orgStatus">Status</label>
                    <select id="orgStatus" name="orgStatus">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="contactInfo">Contact Info <span class="required-asterisk">*</span></label>
                    <input type="text" id="contactInfo" name="contactInfo" placeholder="e.g., email@example.com or +63 912 345 6789" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeOrganizationModal()">Cancel</button>
                <button type="submit" class="btn btn-pink">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Members Management Modal -->
<div id="membersModal" class="modal compact-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="membersModalTitle">Organization Members</h5>
            <button type="button" class="modal-close close" onclick="closeMembersModal()" aria-label="Close members list">&times;</button>
        </div>
        <div class="modal-body">
            <div class="members-section">
                <!-- Add Member Section -->
                <div class="add-member-section" style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h6>Add New Member</h6>
                    <div style="display: flex; gap: 10px; align-items: end;">
                        <div style="flex: 1;">
                            <label for="residentSearch">Search Resident:</label>
                            <input type="text" id="residentSearch" placeholder="Type resident name..." style="width: 100%;">
                            <div id="residentResults" style="display: none; position: absolute; background: white; border: 1px solid #ddd; border-radius: 3px; max-height: 200px; overflow-y: auto; z-index: 1000; width: 300px;"></div>
                        </div>
                        <div>
                            <label for="memberPosition">Position:</label>
                            <input type="text" id="memberPosition" placeholder="Type or select position..." list="positionSuggestions" value="Member">
                            <datalist id="positionSuggestions">
                                <option value="Member">
                                <option value="President">
                                <option value="Vice President">
                                <option value="Secretary">
                                <option value="Treasurer">
                                <option value="Auditor">
                                <option value="Board Member">
                                <option value="Team Leader">
                                <option value="Coordinator">
                                <option value="Assistant Secretary">
                                <option value="Assistant Treasurer">
                                <option value="Public Relations Officer">
                                <option value="Project Manager">
                                <option value="Committee Chair">
                                <option value="Committee Member">
                            </datalist>
                        </div>
                        <button type="button" class="btn btn-pink" onclick="addMember()" id="addMemberBtn" disabled>Add Member</button>
                    </div>
                    <input type="hidden" id="selectedResidentId">
                </div>
                
                <!-- Members List -->
                <div class="members-list">
                    <h6>Current Members</h6>
                    <div id="membersList">
                        <div class="loading-state">
                            <i class="fas fa-spinner fa-spin"></i> Loading members...
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeMembersModal()">Close</button>
        </div>
    </div>
</div>

<style>
.search-results {
    position: absolute;
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
    width: 100%;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.search-result-item {
    padding: 10px;
    cursor: pointer;
    border-bottom: 1px solid #eee;
}

.search-result-item:hover {
    background-color: #f5f5f5;
}

.search-result-item:last-child {
    border-bottom: none;
}

.selected-resident {
    margin-top: 8px;
    padding: 8px 12px;
    background: #e3f2fd;
    border: 1px solid #2196f3;
    border-radius: 4px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.remove-selection {
    background: none;
    border: none;
    color: #666;
    font-size: 18px;
    cursor: pointer;
    padding: 0;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.remove-selection:hover {
    color: #f44336;
}

.form-group {
    position: relative;
}

.required-asterisk {
    color: #dc3545;
    font-weight: bold;
    margin-left: 2px;
}

#memberPosition {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    width: 200px;
    background-color: white;
}

#memberPosition:focus {
    outline: none;
    border-color: #e91e63;
    box-shadow: 0 0 0 2px rgba(233, 30, 99, 0.2);
}


</style>

<script>
// Organization types are no longer needed - using free text input

function formatContactInfo(contactInfo) {
    if (!contactInfo) return '';
    
    // Just return the contact info without icons
    return contactInfo;
}

function renderOrganizations(orgs) {
    const tableBody = document.getElementById('organizationsTableBody');
    const paginationInfo = document.getElementById('paginationInfo');
    
    if (!orgs || orgs.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-users-cog"></i>
                        <h6>No Organizations Found</h6>
                        <p>Click "New Organization" to add your first organization.</p>
                    </div>
                </td>
            </tr>`;
        paginationInfo.textContent = 'Showing 0-0 of 0 entries';
        return;
    }

    tableBody.innerHTML = orgs.map(o => `
        <tr>
            <td>
                <strong>${o.OrganizationName || o.Name}</strong>
            </td>
            <td>
                ${o.Contact_Info ? formatContactInfo(o.Contact_Info) : '<span class="text-muted">No contact info</span>'}
            </td>
            <td>${o.LeaderName || '<span class="text-muted">No leader assigned</span>'}</td>
            <td>
                <span class="badge badge-primary">${o.MemberCount || 0} members</span>
            </td>
            <td>
                <span class="badge badge-${o.Status === 'Active' ? 'success' : 'secondary'}">${o.Status || 'Active'}</span>
            </td>
            <td>
                <div class="table-actions" style="justify-content: center;">
                    <button class="btn btn-success btn-sm" onclick="manageMembers(${o.Organization_ID})" title="Manage Members">
                        <i class="fas fa-users"></i>
                    </button>
                    <button class="btn btn-warning btn-sm" onclick="editOrganization(${o.Organization_ID})" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="deleteOrganization(${o.Organization_ID})" title="Delete">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
    
    // Update pagination info
    paginationInfo.textContent = `Showing 1-${orgs.length} of ${orgs.length} entries`;
}

async function loadOrganizations() {
    try {
        console.log('Loading organizations...');
        const [types, res] = await Promise.all([
            fetchOrgTypes(),
            fetch('../backend/api/organization/read.php')
        ]);
        console.log('API response status:', res.status);
        if (!res.ok) throw new Error('Failed to load organizations');
        const result = await res.json();
        console.log('API result:', result);
        const orgs = result.success ? result.data : [];
        console.log('Organizations found:', orgs.length);
        window.__ORG_TYPES__ = types; // cache for modal
        renderOrganizations(orgs);
    } catch (e) {
        console.error('Error loading organizations:', e);
        // Show error message in UI
        const tableBody = document.getElementById('organizationsTableBody');
        tableBody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-exclamation-triangle" style="color: #dc3545;"></i>
                        <h6>Error Loading Organizations</h6>
                        <p>There was an error loading the organizations. Please check the console for details.</p>
                        <button class="btn btn-pink" onclick="loadOrganizations()">Try Again</button>
                    </div>
                </td>
            </tr>`;
    }
}

function updateOrganizationBodyState() {
    const hasOpenModal = document.querySelector('.modal.show');
    if (hasOpenModal) {
        document.body.classList.add('modal-open');
    } else {
        document.body.classList.remove('modal-open');
    }
}

function showOrganizationModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    modal.classList.add('show');
    updateOrganizationBodyState();
}

function hideOrganizationModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    modal.classList.remove('show');
    updateOrganizationBodyState();
}

function openCreateOrganizationModal() {
    document.getElementById('orgModalTitle').innerText = 'Create Organization';
    document.getElementById('Organization_ID').value = '';
    document.getElementById('orgName').value = '';
    document.getElementById('contactInfo').value = '';
    
    // Hide status field for create mode
    document.getElementById('statusFormGroup').style.display = 'none';
    
    // Clear validation
    clearContactValidation();
    
    clearLeaderSelection();
    showOrganizationModal('organizationModal');
}

function closeOrganizationModal() {
    hideOrganizationModal('organizationModal');
}

document.getElementById('organizationForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    // Validate contact info before submission (now required)
    const contactValue = document.getElementById('contactInfo').value.trim();
    if (!contactValue) {
        document.getElementById('contactInfo').focus();
        return;
    }
    
    if (!validateContactInfo(contactValue)) {
        document.getElementById('contactInfo').focus();
        return;
    }
    
    const id = document.getElementById('Organization_ID').value;
    const payload = {
        name: document.getElementById('orgName').value.trim(),
        contact_info: contactValue, // Required field, no need for null fallback
        resident_id: document.getElementById('selectedLeaderId').value.trim() || null
    };
    
    // Only include status if we're editing (status field is visible)
    if (document.getElementById('statusFormGroup').style.display !== 'none') {
        payload.status = document.getElementById('orgStatus').value;
    } else {
        // For new organizations, status is automatically Active
        payload.status = 'Active';
    }

    const url = id ? '../backend/api/organization/update.php' : '../backend/api/organization/create.php';
    if (id) payload.organization_id = id;

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await res.json();
        if (!res.ok || !result.success) throw new Error(result.message || 'Request failed');
        closeOrganizationModal();
        await loadOrganizationsWithFilter();
        
        const organizationName = document.getElementById('orgName').value;
        const isEdit = document.getElementById('Organization_ID').value;
        showNotification(`Organization "${organizationName}" ${isEdit ? 'updated' : 'created'} successfully!`, 'success');
    } catch (err) {
        console.error(err);
        showNotification('Error saving organization: ' + err.message, 'error');
    }
});


async function editOrganization(orgId) {
    try {
        const res = await fetch(`../backend/api/organization/read.php?id=${orgId}`);
        const result = await res.json();
        if (!res.ok || !result.success) throw new Error(result.message || 'Failed to fetch organization');
        const o = result.data;

        document.getElementById('orgModalTitle').innerText = 'Edit Organization';
        document.getElementById('Organization_ID').value = o.Organization_ID;
        document.getElementById('orgName').value = o.Name || '';
        document.getElementById('orgStatus').value = o.Status || 'Active';
        document.getElementById('residentLeader').value = o.Resident_ID || '';
        document.getElementById('contactInfo').value = o.Contact_Info || '';

        const types = window.__ORG_TYPES__ || [];
        const sel = document.getElementById('orgType');
        sel.innerHTML = types.map(t => `<option value="${t.Org_ID}">${t.OrgName}</option>`).join('');
        sel.value = o.Org_ID;

        showOrganizationModal('organizationModal');
    } catch (e) {
        console.error('Error preparing edit:', e.message);
    }
}

async function editOrganization(orgId) {
    try {
        // Fetch organization details
        const res = await fetch(`../backend/api/organization/read.php?id=${orgId}`);
        const result = await res.json();
        
        if (result.success && result.data) {
            const org = result.data;
            
            // Populate form fields
            document.getElementById('orgModalTitle').innerText = 'Edit Organization';
            document.getElementById('Organization_ID').value = org.Organization_ID;
            document.getElementById('orgName').value = org.Name || '';
            document.getElementById('contactInfo').value = org.Contact_Info || '';
            
            // Show and populate status field for edit mode
            document.getElementById('statusFormGroup').style.display = 'block';
            document.getElementById('orgStatus').value = org.Status || 'Active';
            
            // Handle leader selection
            if (org.Resident_ID && org.LeaderName) {
                document.getElementById('selectedLeaderId').value = org.Resident_ID;
                document.getElementById('selectedLeaderName').textContent = org.LeaderName;
                document.getElementById('selectedLeaderDisplay').style.display = 'flex';
                document.getElementById('leaderSearch').style.display = 'none';
            } else {
                clearLeaderSelection();
            }
            
            // Clear validation styling
            clearContactValidation();
            
            showOrganizationModal('organizationModal');
        } else {
            console.error('Error loading organization details');
        }
    } catch (e) {
        console.error('Error loading organization:', e);
        console.error('Error loading organization details');
    }
}

async function deleteOrganization(orgId) {
    if (!confirm('Are you sure you want to delete this organization?\n\nThis action cannot be undone.')) return;
    try {
        const res = await fetch('../backend/api/organization/delete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ organization_id: orgId })
        });
        const result = await res.json();
        if (!res.ok || !result.success) throw new Error(result.message || 'Delete failed');
        await loadOrganizationsWithFilter();
        showNotification('Organization deleted successfully!', 'success');
    } catch (e) {
        console.error('Error deleting organization:', e.message);
        showNotification('Error deleting organization: ' + e.message, 'error');
    }
}

// Member Management Functions
let currentOrganizationId = null;

async function manageMembers(organizationId) {
    currentOrganizationId = organizationId;
    
    // Get organization details
    try {
        const res = await fetch(`../backend/api/organization/read.php?id=${organizationId}`);
        const result = await res.json();
        if (result.success) {
            document.getElementById('membersModalTitle').innerText = `Members - ${result.data.Name}`;
        }
    } catch (e) {
        console.error('Error loading organization details:', e);
    }
    
    // Load members
    await loadMembers(organizationId);
    
    // Show modal
    showOrganizationModal('membersModal');
}

function closeMembersModal() {
    hideOrganizationModal('membersModal');
    currentOrganizationId = null;
    
    // Clear search
    document.getElementById('residentSearch').value = '';
    document.getElementById('selectedResidentId').value = '';
    document.getElementById('addMemberBtn').disabled = true;
    document.getElementById('residentResults').style.display = 'none';
}

async function loadMembers(organizationId) {
    try {
        const res = await fetch(`../backend/api/organization/members.php?organization_id=${organizationId}`);
        const result = await res.json();
        
        const membersList = document.getElementById('membersList');
        
        if (result.success && result.data.length > 0) {
            membersList.innerHTML = `
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Date Joined</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${result.data.map(member => `
                            <tr>
                                <td>
                                    <strong>${member.ResidentName}</strong><br>
                                    <small>${member.Age} years old, ${member.Sex}</small>
                                </td>
                                <td><span class="badge badge-info">${member.Position}</span></td>
                                <td>${member.Date_Joined || 'Not set'}</td>
                                <td><span class="badge badge-${member.Status === 'Active' ? 'success' : 'secondary'}">${member.Status}</span></td>
                                <td>
                                    <button class="btn-sm btn-warning" onclick="editMember(${member.Member_ID}, '${member.Position}', '${member.Status}')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-sm btn-danger" onclick="removeMember(${member.Member_ID}, '${member.ResidentName}')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        } else {
            membersList.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <h6>No Members Yet</h6>
                    <p>Add residents to this organization using the search above.</p>
                </div>
            `;
        }
    } catch (e) {
        console.error('Error loading members:', e);
        document.getElementById('membersList').innerHTML = `
            <div class="empty-state">
                <i class="fas fa-exclamation-triangle" style="color: #dc3545;"></i>
                <h6>Error Loading Members</h6>
                <p>Could not load organization members.</p>
            </div>
        `;
    }
}

// Resident search functionality
let searchTimeout;
document.addEventListener('DOMContentLoaded', function() {
    const residentSearch = document.getElementById('residentSearch');
    if (residentSearch) {
        residentSearch.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();
            
            if (query.length < 2) {
                document.getElementById('residentResults').style.display = 'none';
                return;
            }
            
            searchTimeout = setTimeout(() => searchResidents(query), 300);
        });
    }
});

async function searchResidents(query) {
    if (!currentOrganizationId) return;
    
    try {
        const res = await fetch(`../backend/api/organization/search_residents.php?search=${encodeURIComponent(query)}&organization_id=${currentOrganizationId}`);
        const result = await res.json();
        
        const resultsDiv = document.getElementById('residentResults');
        
        if (result.success && result.data.length > 0) {
            resultsDiv.innerHTML = result.data.map(resident => `
                <div class="resident-result" onclick="selectResident(${resident.resident_id}, '${resident.full_name}')" style="padding: 8px; cursor: pointer; border-bottom: 1px solid #eee;">
                    <strong>${resident.full_name}</strong><br>
                    <small>${resident.age} years old, ${resident.purok || 'No purok'}</small>
                </div>
            `).join('');
            resultsDiv.style.display = 'block';
        } else {
            resultsDiv.innerHTML = '<div style="padding: 8px; color: #666;">No residents found</div>';
            resultsDiv.style.display = 'block';
        }
    } catch (e) {
        console.error('Error searching residents:', e);
    }
}

function selectResident(residentId, residentName) {
    document.getElementById('residentSearch').value = residentName;
    document.getElementById('selectedResidentId').value = residentId;
    document.getElementById('residentResults').style.display = 'none';
    document.getElementById('addMemberBtn').disabled = false;
}

async function addMember() {
    const residentId = document.getElementById('selectedResidentId').value;
    const position = document.getElementById('memberPosition').value;
    const residentName = document.getElementById('residentSearch').value;
    
    if (!residentId || !currentOrganizationId) {
        showNotification('Please select a resident first', 'error');
        return;
    }
    
    try {
        const res = await fetch('../backend/api/organization/members.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                organization_id: currentOrganizationId,
                resident_id: residentId,
                position: position,
                date_joined: new Date().toISOString().split('T')[0]
            })
        });
        
        const result = await res.json();
        
        if (result.success) {
            // Clear form
            document.getElementById('residentSearch').value = '';
            document.getElementById('selectedResidentId').value = '';
            document.getElementById('addMemberBtn').disabled = true;
            document.getElementById('memberPosition').value = 'Member';
            
            // Auto-refresh: Reload members and main organization table
            await Promise.all([
                loadMembers(currentOrganizationId),
                loadOrganizationsWithFilter() // Refresh main table to update member counts
            ]);
            
            showNotification(`${residentName} has been added to the organization successfully!`, 'success');
        } else {
            showNotification('Error adding member: ' + (result.message || 'Unknown error'), 'error');
        }
    } catch (e) {
        console.error('Error adding member:', e);
        showNotification('Error adding member. Please try again.', 'error');
    }
}

async function removeMember(memberId, memberName) {
    if (!confirm(`Are you sure you want to remove ${memberName} from this organization?\n\nThis action cannot be undone.`)) {
        return;
    }
    
    try {
        const res = await fetch('../backend/api/organization/members.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ member_id: memberId })
        });
        
        const result = await res.json();
        
        if (result.success) {
            // Auto-refresh: Reload members and main organization table
            await Promise.all([
                loadMembers(currentOrganizationId),
                loadOrganizationsWithFilter() // Refresh main table to update member counts
            ]);
            
            showNotification(`${memberName} has been removed from the organization successfully!`, 'success');
        } else {
            showNotification('Error removing member: ' + (result.message || 'Unknown error'), 'error');
        }
    } catch (e) {
        console.error('Error removing member:', e);
        showNotification('Error removing member. Please try again.', 'error');
    }
}

async function editMember(memberId, currentPosition, currentStatus) {
    const newPosition = prompt('Enter new position:', currentPosition);
    if (newPosition === null) return;
    
    if (newPosition.trim() === '') {
        showNotification('Position cannot be empty', 'error');
        return;
    }
    
    const newStatus = 'Active'; // Default to Active status
    
    try {
        const res = await fetch('../backend/api/organization/members.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                member_id: memberId,
                position: newPosition.trim(),
                status: newStatus
            })
        });
        
        const result = await res.json();
        
        if (result.success) {
            // Auto-refresh: Reload members and main organization table
            await Promise.all([
                loadMembers(currentOrganizationId),
                loadOrganizationsWithFilter() // Refresh main table to update member counts
            ]);
            
            showNotification(`Member position updated to "${newPosition}" successfully!`, 'success');
        } else {
            showNotification('Error updating member: ' + (result.message || 'Unknown error'), 'error');
        }
    } catch (e) {
        console.error('Error updating member:', e);
        showNotification('Error updating member. Please try again.', 'error');
    }
}

// Search and Filter Functions
let allOrganizations = [];
let filteredOrganizations = [];

function filterOrganizations() {
    const searchTerm = document.getElementById('searchOrganizations').value.toLowerCase();
    const statusFilter = document.getElementById('filterStatus').value;
    
    filteredOrganizations = allOrganizations.filter(org => {
        const matchesSearch = !searchTerm || 
            (org.OrganizationName || org.Name).toLowerCase().includes(searchTerm) ||
            (org.LeaderName || '').toLowerCase().includes(searchTerm) ||
            (org.Contact_Info || '').toLowerCase().includes(searchTerm);
            
        const matchesStatus = !statusFilter || 
            (org.Status || 'Active') === statusFilter;
            
        return matchesSearch && matchesStatus;
    });
    
    renderOrganizations(filteredOrganizations);
}

function clearFilters() {
    document.getElementById('searchOrganizations').value = '';
    document.getElementById('filterStatus').value = '';
    filteredOrganizations = [...allOrganizations];
    renderOrganizations(filteredOrganizations);
}

// Update loadOrganizations to store all organizations
async function loadOrganizationsWithFilter() {
    try {
        console.log('Loading organizations...');
        const res = await fetch('../backend/api/organization/read.php');
        console.log('API response status:', res.status);
        if (!res.ok) throw new Error('Failed to load organizations');
        const result = await res.json();
        console.log('API result:', result);
        const orgs = result.success ? result.data : [];
        console.log('Organizations found:', orgs.length);
        
        // Store all organizations for filtering
        allOrganizations = orgs;
        filteredOrganizations = [...orgs];
        
        renderOrganizations(filteredOrganizations);
    } catch (e) {
        console.error('Error loading organizations:', e);
        // Show error message in UI
        const tableBody = document.getElementById('organizationsTableBody');
        tableBody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-exclamation-triangle" style="color: #dc3545;"></i>
                        <h6>Error Loading Organizations</h6>
                        <p>There was an error loading the organizations. Please check the console for details.</p>
                        <button class="btn btn-pink" onclick="loadOrganizationsWithFilter()">Try Again</button>
                    </div>
                </td>
            </tr>`;
    }
}

// Resident Search Functions
let leaderSearchTimeout;

function setupLeaderSearch() {
    const leaderSearch = document.getElementById('leaderSearch');
    if (leaderSearch) {
        leaderSearch.addEventListener('input', function() {
            clearTimeout(leaderSearchTimeout);
            const query = this.value.trim();
            
            if (query.length < 2) {
                document.getElementById('leaderResults').style.display = 'none';
                return;
            }
            
            leaderSearchTimeout = setTimeout(() => searchLeaderResidents(query), 300);
        });
        
        // Hide results when clicking outside
        document.addEventListener('click', function(e) {
            if (!leaderSearch.contains(e.target) && !document.getElementById('leaderResults').contains(e.target)) {
                document.getElementById('leaderResults').style.display = 'none';
            }
        });
    }
}

async function searchLeaderResidents(query) {
    try {
        const res = await fetch(`../backend/api/organization/search_residents.php?search=${encodeURIComponent(query)}&limit=10`);
        const result = await res.json();
        
        const resultsDiv = document.getElementById('leaderResults');
        
        if (result.success && result.data.length > 0) {
            resultsDiv.innerHTML = result.data.map(resident => `
                <div class="search-result-item" onclick="selectLeader(${resident.resident_id}, '${resident.full_name}', '${resident.age}', '${resident.purok || 'No purok'}')">
                    <strong>${resident.full_name}</strong><br>
                    <small>${resident.age} years old • ${resident.sex}</small>
                </div>
            `).join('');
            resultsDiv.style.display = 'block';
        } else {
            resultsDiv.innerHTML = '<div class="search-result-item" style="color: #666;">No residents found</div>';
            resultsDiv.style.display = 'block';
        }
    } catch (e) {
        console.error('Error searching residents:', e);
        document.getElementById('leaderResults').style.display = 'none';
    }
}

function selectLeader(residentId, residentName, age, purok) {
    document.getElementById('selectedLeaderId').value = residentId;
    document.getElementById('selectedLeaderName').textContent = `${residentName} (${age} years old, ${purok})`;
    document.getElementById('selectedLeaderDisplay').style.display = 'flex';
    document.getElementById('leaderSearch').style.display = 'none';
    document.getElementById('leaderResults').style.display = 'none';
}

function clearLeaderSelection() {
    document.getElementById('selectedLeaderId').value = '';
    document.getElementById('selectedLeaderName').textContent = '';
    document.getElementById('selectedLeaderDisplay').style.display = 'none';
    document.getElementById('leaderSearch').style.display = 'block';
    document.getElementById('leaderSearch').value = '';
    document.getElementById('leaderResults').style.display = 'none';
}

// Contact Info Validation Functions
function validateContactInfo(input) {
    const value = input.trim();
    const contactInput = document.getElementById('contactInfo');
    
    // Clear previous validation styling
    contactInput.classList.remove('contact-input-valid', 'contact-input-invalid');
    
    if (!value) {
        // Empty is not allowed (required field) - no message, just return false
        return false;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const phoneRegex = /^(\+63|0)?[0-9\s\-\(\)]{10,15}$/;
    
    let isValid = false;
    let message = '';
    let type = '';
    
    if (emailRegex.test(value)) {
        isValid = true;
    } else if (phoneRegex.test(value.replace(/[\s\-\(\)]/g, ''))) {
        isValid = true;
        
        // Format phone number
        const cleanPhone = value.replace(/[\s\-\(\)]/g, '');
        if (cleanPhone.startsWith('63')) {
            // Format: +63 XXX XXX XXXX
            const formatted = '+63 ' + cleanPhone.substring(2).replace(/(\d{3})(\d{3})(\d{4})/, '$1 $2 $3');
            if (contactInput.value !== formatted) {
                contactInput.value = formatted;
            }
        } else if (cleanPhone.startsWith('0')) {
            // Format: 0XXX XXX XXXX
            const formatted = cleanPhone.replace(/(\d{4})(\d{3})(\d{4})/, '$1 $2 $3');
            if (contactInput.value !== formatted) {
                contactInput.value = formatted;
            }
        }
    } else {
        isValid = false;
    }
    
    return isValid;
}

function clearContactValidation() {
    const contactInput = document.getElementById('contactInfo');
    
    if (contactInput) {
        contactInput.classList.remove('contact-input-valid', 'contact-input-invalid');
    }
}

function setupContactValidation() {
    const contactInput = document.getElementById('contactInfo');
    if (contactInput) {
        contactInput.addEventListener('input', function() {
            validateContactInfo(this.value);
        });
        
        contactInput.addEventListener('blur', function() {
            validateContactInfo(this.value);
        });
    }
}

// Notification System
function showNotification(message, type) {
    // Remove any existing notifications
    const existingNotifications = document.querySelectorAll('.notification');
    existingNotifications.forEach(notification => notification.remove());
    
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification alert alert-${type === 'success' ? 'success' : 'error'}`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 10000;
        padding: 12px 20px;
        border-radius: 4px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        font-weight: 500;
        max-width: 400px;
        animation: slideInRight 0.3s ease-out;
    `;
    
    if (type === 'success') {
        notification.style.backgroundColor = '#d4edda';
        notification.style.color = '#155724';
        notification.style.border = '1px solid #c3e6cb';
    } else {
        notification.style.backgroundColor = '#f8d7da';
        notification.style.color = '#721c24';
        notification.style.border = '1px solid #f5c6cb';
    }
    
    notification.textContent = message;
    document.body.appendChild(notification);
    
    // Auto-hide after 3 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.style.animation = 'slideOutRight 0.3s ease-in';
            setTimeout(() => notification.remove(), 300);
        }
    }, 3000);
}

// Add CSS animations for notifications
if (!document.getElementById('notification-styles')) {
    const style = document.createElement('style');
    style.id = 'notification-styles';
    style.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    loadOrganizationsWithFilter();
    setupLeaderSearch();
    setupContactValidation();
    
    // Add event listeners for search and filters
    document.getElementById('searchOrganizations').addEventListener('input', filterOrganizations);
    document.getElementById('filterStatus').addEventListener('change', filterOrganizations);
});
</script>

        </div> <!-- End content-wrapper -->
    </div> <!-- End main-content -->
    
    <!-- Sidebar JavaScript -->
    <script src="components/sidebar.js?v=<?php echo time(); ?>"></script>
    
</body>
</html>
