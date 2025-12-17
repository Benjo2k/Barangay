// User Management JavaScript
let currentPage = 1;
let currentSearch = '';
const usersPerPage = 10;
const currentFilters = {
    status: '',
    registeredFrom: '',
    registeredTo: ''
};

function normalizeStatusValue(statusValue) {
    if (statusValue === null || statusValue === undefined) return '';
    return String(statusValue).trim().toLowerCase();
}

function getStatusDisplay(statusValue) {
    const normalized = normalizeStatusValue(statusValue);
    if (normalized === 'approved') {
        return { className: 'approved', label: 'Approved' };
    }
    if (!normalized) {
        return { className: 'pending', label: 'Pending' };
    }
    const label = normalized.charAt(0).toUpperCase() + normalized.slice(1);
    const className = normalized.replace(/\s+/g, '-');
    return { className, label };
}

function hasSubmittedIds(user) {
    if (!user) return false;
    const front = user.id_image_front_path && user.id_image_front_path.trim() !== '';
    const back = user.id_image_back_path && user.id_image_back_path.trim() !== '';
    return front && back;
}

function getMediaPath(path) {
    if (!path) return '';
    if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('data:')) {
        return path;
    }

    // Normalize slashes
    const cleaned = path.replace(/\\/g, '/');
    const withoutDot = cleaned.replace(/^(\.\.\/)+/, '').replace(/^public\//, '');

    if (cleaned.startsWith('../public/')) {
        return cleaned;
    }

    if (cleaned.startsWith('../')) {
        return cleaned;
    }

    if (cleaned.startsWith('/')) {
        return '..' + cleaned;
    }

    return '../public/' + withoutDot.replace(/^\/+/, '');
}

function shouldShowApprovalActions(user) {
    if (!hasSubmittedIds(user)) return false;
    const status = normalizeStatusValue(user.status);
    return status !== 'approved';
}

function getUserStatusDisplay(user) {
    const status = normalizeStatusValue(user.status);
    if (status === 'pending' && hasSubmittedIds(user)) {
        return { className: 'pending', label: 'Pending Verification' };
    }
    return getStatusDisplay(status);
}


// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    loadUsers();
    
    // Setup search functionality
    const searchInput = document.getElementById('searchInput');
    let searchTimeout;
    
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            currentSearch = this.value.trim();
            currentPage = 1;
            loadUsers();
        }, 500);
    });
    
    // Setup filters
    const statusFilter = document.getElementById('statusFilter');
    if (statusFilter) {
        statusFilter.addEventListener('change', function() {
            currentFilters.status = this.value;
            currentPage = 1;
            loadUsers();
        });
    }
    
    const registeredFrom = document.getElementById('registeredFrom');
    const registeredTo = document.getElementById('registeredTo');
    
    [registeredFrom, registeredTo].forEach(input => {
        if (!input) return;
        input.addEventListener('change', function() {
            if (registeredFrom && registeredTo && registeredFrom.value && registeredTo.value) {
                if (registeredFrom.value > registeredTo.value) {
                    if (this === registeredFrom) {
                        registeredTo.value = registeredFrom.value;
                    } else {
                        registeredFrom.value = registeredTo.value;
                    }
                }
            }
            
            currentFilters.registeredFrom = registeredFrom ? registeredFrom.value : '';
            currentFilters.registeredTo = registeredTo ? registeredTo.value : '';
            currentPage = 1;
            loadUsers();
        });
    });
    
    const resetBtn = document.getElementById('resetFiltersBtn');
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            if (statusFilter) statusFilter.value = '';
            if (registeredFrom) registeredFrom.value = '';
            if (registeredTo) registeredTo.value = '';
            currentFilters.status = '';
            currentFilters.registeredFrom = '';
            currentFilters.registeredTo = '';
            currentPage = 1;
            loadUsers();
        });
    }
});

// Load users from server
async function loadUsers() {
    const tableBody = document.getElementById('usersTableBody');
    const paginationContainer = document.getElementById('pagination');
    
    // Show loading state
    tableBody.innerHTML = `
        <tr>
            <td colspan="8" class="loading">
                <i class="fas fa-spinner fa-spin"></i> Loading users...
            </td>
        </tr>
    `;
    
    try {
        const params = new URLSearchParams({
            page: currentPage,
            search: currentSearch,
            limit: usersPerPage
        });
        
        if (currentFilters.status) {
            params.append('status', currentFilters.status);
        }
        if (currentFilters.registeredFrom) {
            params.append('registered_from', currentFilters.registeredFrom);
        }
        if (currentFilters.registeredTo) {
            params.append('registered_to', currentFilters.registeredTo);
        }
        
        const response = await fetch(`../backend/api/user_accounts/list.php?${params.toString()}`);
        const data = await response.json();
        
        if (data.success) {
            displayUsers(data.users);
            displayPagination(data.pagination);
            updatePaginationInfo(data.pagination, data.users.length);
            updateUserStats(data.users || [], data.pagination ? data.pagination.total_users : null);
        } else {
            showError(data.message || 'Failed to load users');
        }
    } catch (error) {
        console.error('Error loading users:', error);
        showError('Failed to load users. Please try again.');
    }
}

function getUserRoleDisplay(roleValue) {
    const normalized = (roleValue || 'user').toString().toLowerCase();
    if (normalized === 'admin') {
        return { className: 'role-admin', label: 'Admin' };
    }
    return { className: 'role-user', label: 'User' };
}

// Display users in table
function displayUsers(users) {
    const tableBody = document.getElementById('usersTableBody');
    
    if (users.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="8" class="empty-state">
                    <i class="fas fa-users"></i>
                    <br>No users found
                </td>
            </tr>
        `;
        return;
    }
    
    tableBody.innerHTML = users.map(user => {
        const statusInfo = getUserStatusDisplay(user);
        const roleInfo = getUserRoleDisplay(user.role);
        const approvalActions = shouldShowApprovalActions(user) ? `
                    <button class="btn btn-success btn-sm" onclick="quickUpdateUserStatus(${user.id}, 'approved', 'approve')" title="Approve ID verification">
                        <i class="fas fa-check"></i>
                    </button>
                    <button class="btn btn-secondary btn-sm" onclick="quickUpdateUserStatus(${user.id}, 'declined', 'decline')" title="Decline ID verification">
                        <i class="fas fa-times"></i>
                    </button>
        ` : '';
        
        const roleToggleButton = (roleInfo.label === 'Admin')
            ? `<button class="btn btn-secondary btn-sm" onclick="changeUserRole(${user.id}, 'user')" title="Set as normal user">
                    <i class="fas fa-user"></i>
               </button>`
            : `<button class="btn btn-primary btn-sm" onclick="changeUserRole(${user.id}, 'admin')" title="Make admin">
                    <i class="fas fa-user-shield"></i>
               </button>`;

        return `
        <tr>
            <td>
                <strong>${user.Firstname} ${user.Middlename || ''} ${user.Lastname} ${user.Suffix || ''}</strong>
                <br>
                <small class="text-muted">${user.Sex} • ${calculateAge(user.Birthdate)} years old</small>
            </td>
            <td>${user.email}</td>
            <td>${user.Mobile_Number || 'N/A'}</td>
            <td>
                <span class="status-badge status-${statusInfo.className}">
                    ${statusInfo.label}
                </span>
            </td>
            <td>
                <span class="status-badge ${roleInfo.className}">
                    ${roleInfo.label}
                </span>
            </td>
            <td>
                ${formatDate(user.created_at)}
                <br>
                <small class="text-muted">${formatTimeAgo(user.created_at)}</small>
            </td>
            <td>
                ${user.last_login ? formatDate(user.last_login) : 'Never'}
                ${user.last_login ? '<br><small class="text-muted">' + formatTimeAgo(user.last_login) + '</small>' : ''}
            </td>
            <td>
                <div class="table-actions">
                    ${approvalActions}
                    ${roleToggleButton}
                    <button class="btn btn-info btn-sm" onclick="viewUser(${user.id})" title="View Details">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-warning btn-sm" onclick="editUser(${user.id})" title="Edit User">
                        <i class="fas fa-user-edit"></i>
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="confirmDeleteUser(${user.id}, '${user.Firstname} ${user.Lastname}')" title="Delete User">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `;
    }).join('');
}

// Display pagination
function displayPagination(pagination) {
    const container = document.getElementById('pagination');
    
    if (!pagination || pagination.total_pages <= 1) {
        container.innerHTML = '';
        return;
    }
    
    let paginationHTML = `
        <button onclick="changePage(${pagination.current_page - 1})" ${pagination.current_page <= 1 ? 'disabled' : ''}>
            <i class="fas fa-chevron-left"></i> Previous
        </button>
    `;
    
    // Page numbers
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
    
    if (startPage > 1) {
        paginationHTML += `<button onclick="changePage(1)">1</button>`;
        if (startPage > 2) {
            paginationHTML += `<span>...</span>`;
        }
    }
    
    for (let i = startPage; i <= endPage; i++) {
        paginationHTML += `
            <button class="${i === pagination.current_page ? 'active' : ''}" onclick="changePage(${i})">
                ${i}
            </button>
        `;
    }
    
    if (endPage < pagination.total_pages) {
        if (endPage < pagination.total_pages - 1) {
            paginationHTML += `<span>...</span>`;
        }
        paginationHTML += `<button onclick="changePage(${pagination.total_pages})">${pagination.total_pages}</button>`;
    }
    
    paginationHTML += `
        <button onclick="changePage(${pagination.current_page + 1})" ${pagination.current_page >= pagination.total_pages ? 'disabled' : ''}>
            Next <i class="fas fa-chevron-right"></i>
        </button>
    `;
    
    container.innerHTML = paginationHTML;
}

// Update statistics counters if stats section exists
function updateUserStats(users, totalFromApi) {
    const pendingEl = document.getElementById('pendingUsersCount');
    const activeEl = document.getElementById('activeUsersCount');
    const inactiveEl = document.getElementById('inactiveUsersCount');
    const suspendedEl = document.getElementById('suspendedUsersCount');
    const totalEl = document.getElementById('totalUsersCount');

    // If stats elements are not present (e.g., on another page), do nothing
    if (!pendingEl || !activeEl || !inactiveEl || !suspendedEl || !totalEl) {
        return;
    }

    let pending = 0;
    let active = 0;
    let inactive = 0;
    let suspended = 0;

    users.forEach(user => {
        const status = normalizeStatusValue(user.status);
        if (status === 'pending' || status === 'waiting') {
            pending++;
        } else if (status === 'active' || status === 'approved') {
            active++;
        } else if (status === 'suspended') {
            suspended++;
        } else if (status === 'inactive' || status === 'declined' || status === 'disabled') {
            inactive++;
        }
    });

    const total = typeof totalFromApi === 'number' ? totalFromApi : users.length;

    pendingEl.textContent = pending;
    activeEl.textContent = active;
    inactiveEl.textContent = inactive;
    suspendedEl.textContent = suspended;
    totalEl.textContent = total;
}

function updatePaginationInfo(pagination, currentCount) {
    const infoEl = document.getElementById('paginationInfo');
    if (!infoEl) return;

    if (!pagination || pagination.total_users === 0 || currentCount === 0) {
        infoEl.textContent = 'Showing 0-0 of 0 entries';
        return;
    }

    const start = ((pagination.current_page - 1) * pagination.users_per_page) + 1;
    const end = Math.min(start + currentCount - 1, pagination.total_users);
    infoEl.textContent = `Showing ${start}-${end} of ${pagination.total_users} entries`;
}

// Change page
function changePage(page) {
    if (page < 1) return;
    currentPage = page;
    loadUsers();
}

// View user details
async function viewUser(userId) {
    try {
        if (!userId || userId <= 0) {
            showError('Invalid user ID');
            return;
        }
        
        const response = await fetch(`../backend/api/user_accounts/get.php?id=${userId}`);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (data.success) {
            showUserModal(data.user, 'view');
        } else {
            showError(data.message || 'Failed to load user details');
        }
    } catch (error) {
        console.error('Error loading user:', error);
        showError(`Failed to load user details: ${error.message}`);
    }
}

// Edit user
async function editUser(userId) {
    try {
        if (!userId || userId <= 0) {
            showError('Invalid user ID');
            return;
        }
        
        const response = await fetch(`../backend/api/user_accounts/get.php?id=${userId}`);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (data.success) {
            showUserModal(data.user, 'edit');
        } else {
            showError(data.message || 'Failed to load user details');
        }
    } catch (error) {
        console.error('Error loading user:', error);
        showError(`Failed to load user details: ${error.message}`);
    }
}

// Show user modal
function showUserModal(user, mode) {
    const modal = document.getElementById('userModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalBody = document.getElementById('modalBody');
    const saveBtn = document.getElementById('saveUserBtn');
    
    // Validate user data
    if (!user) {
        showError('User data is missing');
        return;
    }
    
    modalTitle.textContent = mode === 'edit' ? 'Edit User Account' : 'User Account Details';
    saveBtn.style.display = mode === 'edit' ? 'block' : 'none';
    
    const isReadonly = mode === 'view' ? 'readonly' : '';
    const isDisabled = mode === 'view' ? 'disabled' : '';
    
    // Helper function to safely get values
    const safeValue = (value) => value && value !== null && value !== undefined ? value : '';
    const safeName = () => {
        const parts = [
            safeValue(user.Firstname),
            safeValue(user.Middlename),
            safeValue(user.Lastname),
            safeValue(user.Suffix)
        ].filter(part => part.trim() !== '');
        return parts.length > 0 ? parts.join(' ') : 'Not available';
    };
    const normalizedStatus = normalizeStatusValue(user.status);
    
    const statusInfo = getUserStatusDisplay(user);
    const initials = safeName().split(' ').filter(Boolean).map(part => part.trim()[0]).join('').slice(0, 2).toUpperCase() || 'U';
    const ageText = user.Birthdate ? `${calculateAge(user.Birthdate)} yrs` : 'Age N/A';
    const memberSince = user.created_at ? formatDate(user.created_at) : 'Not set';
    const residentStatus = safeValue(user.resident_status) || 'Unverified';

    modalBody.innerHTML = `
        <div class="user-details simple-details">
            <input type="hidden" id="editUserId" value="${user.id || ''}">

            <div class="profile-header">
                <div class="avatar">${initials}</div>
                <div class="profile-meta">
                    <div class="name-row">
                        <span class="full-name">${safeName()}</span>
                        <span class="pill pill-${statusInfo.className}">${statusInfo.label}</span>
                    </div>
                    <div class="subline">${safeValue(user.email) || 'No email on file'}</div>
                    <div class="meta-line">
                        <span><i class="fas fa-venus-mars"></i>${safeValue(user.Sex) || 'Not set'}</span>
                        <span><i class="fas fa-birthday-cake"></i>${ageText}</span>
                        <span><i class="fas fa-user-check"></i>${residentStatus}</span>
                        <span><i class="fas fa-clock"></i>${memberSince}</span>
                    </div>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-section">
                    <div class="section-title"><i class="fas fa-user"></i> Personal Information</div>
                    <div class="info-list two-col">
                        <div class="info-item">
                            <span class="label">Birthdate</span>
                            <span class="value">${user.Birthdate ? formatDate(user.Birthdate) + ' (' + calculateAge(user.Birthdate) + ' years old)' : 'Not specified'}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Civil Status</span>
                            <span class="value">${safeValue(user.Civil_Status) || 'Not specified'}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Purok</span>
                            <span class="value">${safeValue(user.Purok_Name) || 'Not specified'}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Mobile Number</span>
                            <span class="value">${safeValue(user.Mobile_Number) || 'Not specified'}</span>
                        </div>
                    </div>
                </div>

                <div class="info-section">
                    <div class="section-title"><i class="fas fa-envelope"></i> Account & Contact</div>
                    <div class="info-list two-col">
                        <div class="info-item full">
                            <span class="label">Email Address</span>
                            <input type="email" value="${safeValue(user.email) || 'Not available'}" readonly>
                        </div>
                        <div class="info-item">
                            <span class="label">Account Status</span>
                            <select id="editUserStatus" ${isDisabled}>
                                <option value="pending" ${normalizedStatus === 'pending' ? 'selected' : ''}>Pending</option>
                                <option value="approved" ${normalizedStatus === 'approved' ? 'selected' : ''}>Approved</option>
                                <option value="declined" ${normalizedStatus === 'declined' ? 'selected' : ''}>Declined</option>
                                <option value="inactive" ${normalizedStatus === 'inactive' ? 'selected' : ''}>Inactive</option>
                                <option value="suspended" ${normalizedStatus === 'suspended' ? 'selected' : ''}>Suspended</option>
                            </select>
                        </div>
                        <div class="info-item">
                            <span class="label">Resident Status</span>
                            <span class="value">${residentStatus}</span>
                        </div>
                    </div>
                </div>

                <div class="info-section">
                    <div class="section-title"><i class="fas fa-address-card"></i> ID Verification</div>
                    ${hasSubmittedIds(user) ? `
                    <div class="id-preview-grid">
                        <div class="id-preview-card">
                            <label>ID Type</label>
                            <p>${safeValue(user.id_type) || 'Not specified'}</p>
                        </div>
                        <div class="id-preview-card">
                            <label>ID Number</label>
                            <p>${safeValue(user.id_number) || 'Not specified'}</p>
                        </div>
                    </div>
                    <div class="id-images-grid">
                        <div class="id-image-wrapper">
                            <div class="img-meta">
                                <span>Front Image</span>
                                <button type="button" class="btn btn-light ghost" onclick="downloadFile('${getMediaPath(user.id_image_front_path)}')">
                                    <i class="fas fa-download"></i> Download
                                </button>
                            </div>
                            <div class="img-frame">
                                <img src="${getMediaPath(user.id_image_front_path)}" alt="ID Front" onclick="openIdPreview('${getMediaPath(user.id_image_front_path)}', 'ID Front')" />
                            </div>
                        </div>
                        <div class="id-image-wrapper">
                            <div class="img-meta">
                                <span>Back Image</span>
                                <button type="button" class="btn btn-light ghost" onclick="downloadFile('${getMediaPath(user.id_image_back_path)}')">
                                    <i class="fas fa-download"></i> Download
                                </button>
                            </div>
                            <div class="img-frame">
                                <img src="${getMediaPath(user.id_image_back_path)}" alt="ID Back" onclick="openIdPreview('${getMediaPath(user.id_image_back_path)}', 'ID Back')" />
                            </div>
                        </div>
                    </div>` : `
                    <div class="id-missing-info">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>This resident has not submitted ID verification yet.</p>
                    </div>`}
                </div>
            </div>
        </div>

        <style>
            .simple-details {
                display: flex;
                flex-direction: column;
                gap: 14px;
            }

            .profile-header {
                display: grid;
                grid-template-columns: auto 1fr;
                gap: 10px;
                align-items: center;
                padding: 12px;
                border-radius: 10px;
                background: #f9fafb;
                border: 1px solid #e5e7eb;
            }

            .avatar {
                width: 60px;
                height: 60px;
                border-radius: 50%;
                background: #ff8ab8;
                color: #fff;
                display: grid;
                place-items: center;
                font-size: 20px;
                font-weight: 700;
            }

            .profile-meta .name-row {
                display: flex;
                align-items: center;
                gap: 8px;
                flex-wrap: wrap;
                font-weight: 700;
                font-size: 18px;
                color: #111827;
            }

            .profile-meta .subline {
                color: #4b5563;
                font-size: 14px;
            }

            .meta-line {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin-top: 6px;
                color: #6b7280;
                font-size: 13px;
            }

            .meta-line i {
                margin-right: 4px;
                color: #ff6fa6;
            }

            .pill {
                padding: 4px 8px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 700;
                letter-spacing: 0.03em;
                border: 1px solid #e5e7eb;
                background: #fff;
                color: #1f2937;
            }

            .pill-approved, .pill-active { background: #16a34a; color: #fff; }
            .pill-pending { background: #fbbf24; color: #111; }
            .pill-declined, .pill-inactive { background: #ef4444; color: #fff; }
            .pill-suspended { background: #9ca3af; color: #111; }

            .info-grid, .info-section {
                border: 1px solid #e5e7eb;
                border-radius: 10px;
                padding: 12px;
                background: #fff;
            }

            .section-title, .card-title {
                font-weight: 700;
                margin-bottom: 10px;
                color: #111827;
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .detail-grid, .info-list {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
                gap: 10px;
            }

            .detail-item, .info-item {
                display: flex;
                flex-direction: column;
                gap: 4px;
            }

            .detail-item.full, .info-item.full {
                grid-column: 1 / -1;
            }

            .detail-item .label, .info-item .label {
                font-size: 13px;
                color: #6b7280;
            }

            .detail-item .value, .info-item .value {
                font-weight: 600;
                color: #111827;
            }

            .detail-item input,
            .detail-item select,
            .info-item input,
            .info-item select {
                width: 100%;
                padding: 9px 10px;
                border-radius: 8px;
                border: 1px solid #e5e7eb;
                background: #f9fafb;
                font-size: 14px;
                color: #111827;
            }

            .id-preview-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                gap: 12px;
                margin-bottom: 12px;
            }

            .id-preview-card {
                border: 1px dashed #d1d5db;
                border-radius: 10px;
                padding: 12px;
                background: #f9fafb;
            }

            .id-preview-card label {
                font-weight: 600;
                color: #4b5563;
                display: block;
                margin-bottom: 6px;
            }

            .id-preview-card p {
                margin: 0;
                color: #111827;
                font-weight: 600;
            }

            .id-images-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
                gap: 16px;
            }

            .id-image-wrapper {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }

            .img-meta {
                display: flex;
                justify-content: space-between;
                align-items: center;
                font-weight: 600;
                color: #374151;
            }

            .img-frame {
                border: 1px solid #e5e7eb;
                border-radius: 10px;
                overflow: hidden;
                background: #f8fafc;
            }

            .img-frame img {
                width: 100%;
                height: 220px;
                object-fit: cover;
                cursor: pointer;
                display: block;
            }

            .btn.ghost {
                background: #fff;
                color: #374151;
                border: 1px solid #e5e7eb;
            }

            .id-missing-info {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 12px;
                border-radius: 10px;
                background: #fff7ed;
                color: #9a3412;
                border: 1px solid #fed7aa;
            }

            @media (max-width: 768px) {
                .profile-header {
                    grid-template-columns: 1fr;
                }

                .avatar {
                    width: 60px;
                    height: 60px;
                }
            }
        </style>
    `;
    
    modal.style.display = 'block';
}

function openIdPreview(src, title = 'ID Preview') {
    const resolvedSrc = getMediaPath(src);
    const previewWindow = window.open('', '_blank');
    if (previewWindow) {
        previewWindow.document.write('<html><head><title>' + title + '</title></head><body style="margin:0;padding:0;background:#111;display:flex;justify-content:center;align-items:center;height:100vh;">');
        previewWindow.document.write('<img src="' + resolvedSrc + '" alt="' + title + '" style="max-width:100%;max-height:100%;" />');
        previewWindow.document.write('</body></html>');
        previewWindow.document.close();
    } else {
        showError('Please allow pop-ups to preview the ID image.');
    }
}

function downloadFile(src) {
    const resolvedSrc = getMediaPath(src);
    const link = document.createElement('a');
    link.href = resolvedSrc;
    link.target = '_blank';
    link.rel = 'noopener';
    link.download = resolvedSrc.split('/').pop();
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

async function updateUserStatusRequest(userId, status, reason = '') {
    const response = await fetch('../backend/api/user_accounts/update.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            id: parseInt(userId, 10),
            status: status,
            reason: reason
        })
    });
    
    if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
    }
    
    return response.json();
}

// Update user role (admin/user)
async function changeUserRole(userId, role) {
    const parsedUserId = parseInt(userId, 10);
    if (!parsedUserId || parsedUserId <= 0) {
        showError('Invalid user ID');
        return;
    }

    const normalizedRole = (role || '').toString().toLowerCase();
    if (!['admin', 'user'].includes(normalizedRole)) {
        showError('Invalid role value');
        return;
    }

    const label = normalizedRole === 'admin' ? 'make this account an admin' : 'set this account as a normal user';
    if (!confirm(`Are you sure you want to ${label}?`)) {
        return;
    }

    try {
        const response = await fetch('../backend/api/user_accounts/update_role.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: parsedUserId,
                role: normalizedRole
            })
        });

        const data = await response.json();

        if (response.ok && data && data.success) {
            showSuccess('User role updated successfully');
            loadUsers();
        } else {
            const message = data && data.message ? data.message : 'Failed to update user role';
            showError(message);
        }
    } catch (error) {
        console.error('Error updating user role:', error);
        showError('Failed to update user role');
    }
}

async function quickUpdateUserStatus(userId, status, actionLabel = 'update') {
    const parsedUserId = parseInt(userId, 10);
    if (!parsedUserId || parsedUserId <= 0) {
        showError('Invalid user ID');
        return;
    }

    const action = actionLabel || 'update';
    if (!confirm(`Are you sure you want to ${action} this account?`)) {
        return;
    }
    
    try {
        const data = await updateUserStatusRequest(parsedUserId, status);
        
        if (data.success) {
            const pastTense = action.endsWith('e') ? `${action}d` : `${action}ed`;
            showSuccess(`User ${pastTense} successfully`);
            loadUsers();
        } else {
            showError(data.message || `Failed to ${action} user`);
        }
    } catch (error) {
        console.error('Error updating user status:', error);
        showError(`Failed to ${action} user: ${error.message}`);
    }
}

// Save user changes
async function saveUser() {
    const userIdElement = document.getElementById('editUserId');
    const statusElement = document.getElementById('editUserStatus');
    
    if (!userIdElement || !statusElement) {
        showError('Form elements not found');
        return;
    }
    
    const userId = userIdElement.value;
    const parsedUserId = parseInt(userId, 10);
    const status = statusElement.value;
    
    // Validation
    if (!parsedUserId || parsedUserId <= 0) {
        showError('Invalid user ID');
        return;
    }
    
    const allowedStatuses = ['pending', 'approved', 'declined', 'inactive', 'suspended'];
    if (!status || !allowedStatuses.includes(status)) {
        showError('Please select a valid status');
        return;
    }
    
    // Disable save button to prevent double-clicking
    const saveBtn = document.getElementById('saveUserBtn');
    if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';
    }
    
    try {
        const data = await updateUserStatusRequest(parsedUserId, status);
        
        if (data.success) {
            showSuccess('User status updated successfully');
            closeModal();
            loadUsers(); // Refresh the user list
        } else {
            showError(data.message || 'Failed to update user status');
        }
    } catch (error) {
        console.error('Error updating user:', error);
        showError(`Failed to update user: ${error.message}`);
    } finally {
        // Re-enable save button
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save Changes';
        }
    }
}

// Confirm delete user
function confirmDeleteUser(userId, userName) {
    if (confirm(`Are you sure you want to delete the account for ${userName}? This action cannot be undone.`)) {
        deleteUser(userId);
    }
}

// Delete user
async function deleteUser(userId) {
    try {
        const response = await fetch('../backend/api/user_accounts/delete.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: userId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showSuccess('User account deleted successfully');
            loadUsers();
        } else {
            showError(data.message || 'Failed to delete user');
        }
    } catch (error) {
        console.error('Error deleting user:', error);
        showError('Failed to delete user');
    }
}

// Close modal
function closeModal() {
    document.getElementById('userModal').style.display = 'none';
}

// Utility functions
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatTimeAgo(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now - date) / 1000);
    
    if (diffInSeconds < 60) return 'Just now';
    if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)} minutes ago`;
    if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)} hours ago`;
    if (diffInSeconds < 2592000) return `${Math.floor(diffInSeconds / 86400)} days ago`;
    if (diffInSeconds < 31536000) return `${Math.floor(diffInSeconds / 2592000)} months ago`;
    return `${Math.floor(diffInSeconds / 31536000)} years ago`;
}

function calculateAge(birthdate) {
    if (!birthdate) return 'N/A';
    const birth = new Date(birthdate);
    const today = new Date();
    let age = today.getFullYear() - birth.getFullYear();
    const monthDiff = today.getMonth() - birth.getMonth();
    
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
        age--;
    }
    
    return age;
}

function showError(message) {
    // Create a better error notification
    const notification = createNotification(message, 'error');
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 5000);
}

function showSuccess(message) {
    // Create a better success notification
    const notification = createNotification(message, 'success');
    document.body.appendChild(notification);
    
    // Auto-remove after 3 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 3000);
}

function createNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas ${type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i>
            <span>${message}</span>
            <button class="notification-close" onclick="this.parentNode.parentNode.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    // Add styles if not already added
    if (!document.getElementById('notification-styles')) {
        const styles = document.createElement('style');
        styles.id = 'notification-styles';
        styles.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                max-width: 400px;
                border-radius: 6px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                animation: slideIn 0.3s ease-out;
            }
            
            .notification-error {
                background-color: #f8d7da;
                border: 1px solid #f5c6cb;
                color: #721c24;
            }
            
            .notification-success {
                background-color: #d4edda;
                border: 1px solid #c3e6cb;
                color: #155724;
            }
            
            .notification-content {
                display: flex;
                align-items: center;
                padding: 12px 16px;
                gap: 10px;
            }
            
            .notification-content i:first-child {
                font-size: 18px;
            }
            
            .notification-content span {
                flex: 1;
                font-weight: 500;
            }
            
            .notification-close {
                background: none;
                border: none;
                color: inherit;
                cursor: pointer;
                padding: 4px;
                border-radius: 3px;
                opacity: 0.7;
                transition: opacity 0.2s;
            }
            
            .notification-close:hover {
                opacity: 1;
                background-color: rgba(0,0,0,0.1);
            }
            
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
        `;
        document.head.appendChild(styles);
    }
    
    return notification;
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('userModal');
    if (event.target === modal) {
        closeModal();
    }
}
