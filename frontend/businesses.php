<?php
require_once '../backend/session_check.php';

$current_page = 'residence';
$page_icon = 'fa-briefcase';
$page_title = 'Resident Businesses';
$additional_css = ['assets/css/businesses.css'];

include 'components/admin_header.php';
?>
<div class="admin-card">
    <div class="card-body">
        <div class="action-bar">
            <div class="action-title">
            </div>
            <div class="action-buttons">
                <button class="btn btn-pink" id="addBusinessBtn">
                    <i class="fas fa-plus"></i> Add Business
                </button>
            </div>
        </div>

        <div class="search-filter-section">
            <div class="search-filter-row">
                <div class="filter-controls-left">
                    <select id="typeFilter" class="filter-select">
                        <option value="">All Business Types</option>
                        <option value="Retail">Retail</option>
                        <option value="Services">Services</option>
                        <option value="Food">Food & Beverage</option>
                        <option value="Manufacturing">Manufacturing</option>
                        <option value="Online">Online Business</option>
                        <option value="Others">Others</option>
                    </select>
                    <select id="purokFilter" class="filter-select">
                        <option value="">All Puroks</option>
                        <option value="1">Purok 1</option>
                        <option value="2">Purok 2</option>
                        <option value="3">Purok 3</option>
                        <option value="4">Purok 4</option>
                        <option value="5">Purok 5</option>
                        <option value="6">Purok 6</option>
                        <option value="7">Purok 7</option>
                    </select>
                    <button class="btn btn-secondary" id="clearFiltersBtn">
                        <i class="fas fa-times"></i> Clear Filters
                    </button>
                </div>
                <div class="search-controls-right">
                    <input type="text" id="searchInput" class="search-input" placeholder="Search by business or resident name...">
                </div>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Business Name</th>
                        <th>Type</th>
                        <th>Owner</th>
                        <th>Contact</th>
                        <th>Address / Purok</th>
                        <th>Registered</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="businessesTableBody">
                    <tr>
                        <td colspan="7" class="text-center">Loading businesses...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <div id="businessesStatus" class="status-text"></div>
            <div class="pagination" id="businessesPagination"></div>
        </div>
    </div>
</div>

<div class="modal" id="businessModal">
    <div class="modal-content large">
        <div class="modal-header">
            <h3 id="businessModalTitle">Add Business</h3>
            <button class="close-button" type="button" onclick="closeBusinessModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="businessForm">
                <input type="hidden" id="businessId">
                <div class="form-grid">
                    <div class="form-group resident-search-wrapper">
                        <label for="residentSearchInput">Resident Owner <span class="required">*</span></label>
                        <input type="text" id="residentSearchInput" class="form-control" placeholder="Search resident by name or contact">
                        <div class="resident-search-results hidden" id="residentSearchResults"></div>
                        <div class="selected-resident-pill hidden" id="selectedResidentPill">
                            <span id="selectedResidentName"></span>
                            <button type="button" onclick="clearSelectedResident()"><i class="fas fa-times"></i></button>
                        </div>
                        <input type="hidden" id="businessResidentId">
                    </div>
                    <div class="form-group">
                        <label for="businessNameInput">Business Name <span class="required">*</span></label>
                        <input type="text" id="businessNameInput" class="form-control" placeholder="e.g., Aquino Sari-Sari Store">
                    </div>
                    <div class="form-group">
                        <label for="businessTypeInput">Business Type</label>
                        <input type="text" id="businessTypeInput" class="form-control" placeholder="e.g., Retail, Services, Food">
                    </div>
                    <div class="form-group">
                        <label for="businessAddressInput">Business Address</label>
                        <input type="text" id="businessAddressInput" class="form-control" placeholder="Purok / Street / Landmark">
                    </div>
                </div>
                <div class="form-group">
                    <label for="businessDescriptionInput">Description</label>
                    <textarea id="businessDescriptionInput" class="form-control" placeholder="Short description of the business"></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" type="button" onclick="closeBusinessModal()">Cancel</button>
            <button class="btn btn-pink" type="button" id="businessSaveBtn">Save Business</button>
        </div>
    </div>
</div>

<div class="modal" id="deleteBusinessModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Delete Business</h3>
            <button class="close-button" type="button" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to remove this business record? This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" type="button" onclick="closeDeleteModal()">Cancel</button>
            <button class="btn btn-danger" type="button" id="confirmDeleteBtn">Delete</button>
        </div>
    </div>
</div>

<script>
const BUSINESS_API = '../backend/api/businesses/list.php';
const BUSINESS_CREATE_API = '../backend/api/businesses/create.php';
const BUSINESS_UPDATE_API = '../backend/api/businesses/update.php';
const BUSINESS_DELETE_API = '../backend/api/businesses/delete.php';
const RESIDENT_SEARCH_API = '../backend/api/residents/quick_search.php';

const tableBody = document.getElementById('businessesTableBody');
const pagination = document.getElementById('businessesPagination');
const statusText = document.getElementById('businessesStatus');
const searchInput = document.getElementById('searchInput');
const typeFilter = document.getElementById('typeFilter');
const purokFilter = document.getElementById('purokFilter');
const clearFiltersBtn = document.getElementById('clearFiltersBtn');
const addBusinessBtn = document.getElementById('addBusinessBtn');

const businessModal = document.getElementById('businessModal');
const businessForm = document.getElementById('businessForm');
const businessModalTitle = document.getElementById('businessModalTitle');
const businessSaveBtn = document.getElementById('businessSaveBtn');
const businessIdInput = document.getElementById('businessId');
const businessResidentId = document.getElementById('businessResidentId');
const businessNameInput = document.getElementById('businessNameInput');
const businessTypeInput = document.getElementById('businessTypeInput');
const businessAddressInput = document.getElementById('businessAddressInput');
const businessDescriptionInput = document.getElementById('businessDescriptionInput');
const residentSearchInput = document.getElementById('residentSearchInput');
const residentSearchResults = document.getElementById('residentSearchResults');
const selectedResidentPill = document.getElementById('selectedResidentPill');
const selectedResidentName = document.getElementById('selectedResidentName');
const deleteBusinessModal = document.getElementById('deleteBusinessModal');
const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

let currentPage = 1;
let totalPages = 1;
const limit = 12;
let searchTimeout = null;
let residentSearchTimeout = null;
let businessCache = new Map();
let businessMode = 'create';
let pendingDeleteId = null;

function formatResidentName(biz) {
    const parts = [biz.Firstname || '', biz.Middlename || '', biz.Lastname || '', biz.Suffix || ''].filter(Boolean);
    return parts.join(' ').trim() || 'Unknown Resident';
}

function formatContact(biz) {
    const phone = biz.Mobile_Number || 'No mobile';
    const email = biz.Email || 'No email';
    return `<div class="contact-block">
        <div><i class="fas fa-phone-alt"></i> ${phone}</div>
        <div><i class="fas fa-envelope"></i> ${email}</div>
    </div>`;
}

function setLoadingState(isLoading) {
    if (isLoading) {
        tableBody.innerHTML = `<tr><td colspan="7" class="text-center">Loading businesses...</td></tr>`;
        pagination.innerHTML = '';
        statusText.textContent = '';
    }
}

async function loadBusinesses(page = 1) {
    currentPage = page;
    setLoadingState(true);
    try {
        const params = new URLSearchParams({
            page,
            limit,
            search: searchInput.value.trim(),
            type: typeFilter.value,
            purok: purokFilter.value
        });
        const response = await fetch(`${BUSINESS_API}?${params.toString()}`);
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Failed to load businesses');
        }

        renderBusinesses(result.data.businesses || []);
        renderPagination(result.data.pagination);
    } catch (error) {
        console.error(error);
        tableBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">${error.message}</td></tr>`;
        pagination.innerHTML = '';
        statusText.textContent = '';
    }
}

function renderBusinesses(businesses) {
    businessCache = new Map();
    if (!businesses.length) {
        tableBody.innerHTML = `<tr><td colspan="7" class="text-center">No businesses found</td></tr>`;
        statusText.textContent = '0 businesses';
        return;
    }

    tableBody.innerHTML = businesses.map(biz => {
        businessCache.set(biz.Business_ID, biz);
        const ownerName = formatResidentName(biz);
        const address = biz.Business_Address || (biz.Purok_Name ? `Purok ${biz.Purok_Name}` : 'Not specified');
        const description = biz.Business_Description ? `<div class="text-muted">${biz.Business_Description}</div>` : '';
        const registeredDate = biz.dateCreated ? new Date(biz.dateCreated).toLocaleDateString() : '—';

        return `
            <tr>
                <td>
                    <div class="text-strong">${biz.Business_Name || 'Unnamed Business'}</div>
                    ${description}
                </td>
                <td>${biz.Business_Type || 'Not specified'}</td>
                <td>${ownerName}</td>
                <td>${formatContact(biz)}</td>
                <td>${address}</td>
                <td>${registeredDate}</td>
                <td class="text-right">
                    <div class="table-actions">
                        <button type="button" class="btn btn-edit" data-action="edit" data-id="${biz.Business_ID}">
                            <i class="fas fa-edit"></i><span>Edit</span>
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" data-action="delete" data-id="${biz.Business_ID}">
                            <i class="fas fa-trash"></i><span>Delete</span>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');

    const total = businesses.length;
    statusText.textContent = `Showing ${total} business${total === 1 ? '' : 'es'}`;

    tableBody.querySelectorAll('button[data-action]').forEach(btn => {
        const id = parseInt(btn.dataset.id, 10);
        if (btn.dataset.action === 'edit') {
            btn.addEventListener('click', () => openBusinessModal('edit', id));
        } else {
            btn.addEventListener('click', () => openDeleteModal(id));
        }
    });
}

function renderPagination(meta = {}) {
    totalPages = meta.total_pages || 1;
    const totalRecords = meta.total_records || 0;

    if (totalPages <= 1) {
        pagination.innerHTML = '';
        statusText.textContent = `${totalRecords} business${totalRecords === 1 ? '' : 'es'}`;
        return;
    }

    let buttons = '';
    const createButton = (page, label, disabled = false, active = false) => {
        const classes = ['page-btn'];
        if (disabled) classes.push('disabled');
        if (active) classes.push('active');
        return `<button class="${classes.join(' ')}" ${disabled ? 'disabled' : ''} data-page="${page}">${label}</button>`;
    };

    buttons += createButton(currentPage - 1, '&laquo;', currentPage === 1);

    for (let page = 1; page <= totalPages; page++) {
        if (page === 1 || page === totalPages || Math.abs(page - currentPage) <= 1) {
            buttons += createButton(page, page, false, page === currentPage);
        } else if (Math.abs(page - currentPage) === 2) {
            buttons += '<span class="page-ellipsis">...</span>';
        }
    }

    buttons += createButton(currentPage + 1, '&raquo;', currentPage === totalPages);

    pagination.innerHTML = buttons;
    pagination.querySelectorAll('.page-btn[data-page]').forEach(btn => {
        btn.addEventListener('click', () => loadBusinesses(parseInt(btn.dataset.page, 10)));
    });
}

function openBusinessModal(mode = 'create', businessId = null) {
    businessMode = mode;
    businessForm.reset();
    businessIdInput.value = businessId || '';
    businessResidentId.value = '';
    selectedResidentPill.classList.add('hidden');
    residentSearchResults.classList.add('hidden');
    residentSearchInput.disabled = false;

    if (mode === 'edit' && businessCache.has(businessId)) {
        const biz = businessCache.get(businessId);
        businessModalTitle.textContent = 'Edit Business';
        businessSaveBtn.textContent = 'Update Business';
        businessNameInput.value = biz.Business_Name || '';
        businessTypeInput.value = biz.Business_Type || '';
        businessAddressInput.value = biz.Business_Address || '';
        businessDescriptionInput.value = biz.Business_Description || '';
        businessResidentId.value = biz.Resident_ID;
        selectedResidentName.textContent = formatResidentName(biz);
        selectedResidentPill.classList.remove('hidden');
        residentSearchInput.disabled = true;
    } else {
        businessModalTitle.textContent = 'Add Business';
        businessSaveBtn.textContent = 'Save Business';
    }

    businessModal.classList.add('show');
    document.body.classList.add('modal-open');
}

function closeBusinessModal() {
    businessModal.classList.remove('show');
    document.body.classList.remove('modal-open');
}

function openDeleteModal(businessId) {
    pendingDeleteId = businessId;
    deleteBusinessModal.classList.add('show');
    document.body.classList.add('modal-open');
}

function closeDeleteModal() {
    pendingDeleteId = null;
    deleteBusinessModal.classList.remove('show');
    document.body.classList.remove('modal-open');
}

async function saveBusiness() {
    const payload = {
        resident_id: parseInt(businessResidentId.value || '0', 10),
        business_name: businessNameInput.value.trim(),
        business_type: businessTypeInput.value.trim(),
        business_address: businessAddressInput.value.trim(),
        business_description: businessDescriptionInput.value.trim()
    };

    if (businessMode === 'create') {
        if (!payload.resident_id || payload.business_name === '') {
            return showToast('Please select a resident and provide a business name.', 'warning');
        }
    } else {
        payload.id = parseInt(businessIdInput.value || '0', 10);
        if (!payload.id) {
            return showToast('Invalid business record.', 'error');
        }
        payload.resident_id = payload.resident_id || (businessCache.get(payload.id)?.Resident_ID || 0);
    }

    businessSaveBtn.disabled = true;
    businessSaveBtn.textContent = businessMode === 'create' ? 'Saving...' : 'Updating...';

    try {
        const endpoint = businessMode === 'create' ? BUSINESS_CREATE_API : BUSINESS_UPDATE_API;
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Failed to save business');
        }

        showToast(result.message || 'Business saved', 'success');
        closeBusinessModal();
        loadBusinesses(currentPage);
    } catch (error) {
        console.error(error);
        showToast(error.message, 'error');
    } finally {
        businessSaveBtn.disabled = false;
        businessSaveBtn.textContent = businessMode === 'create' ? 'Save Business' : 'Update Business';
    }
}

async function deleteBusiness() {
    if (!pendingDeleteId) return;

    confirmDeleteBtn.disabled = true;
    confirmDeleteBtn.textContent = 'Deleting...';

    try {
        const response = await fetch(BUSINESS_DELETE_API, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: pendingDeleteId })
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Failed to delete record');
        }

        showToast(result.message || 'Business deleted', 'success');
        closeDeleteModal();
        loadBusinesses(currentPage);
    } catch (error) {
        console.error(error);
        showToast(error.message, 'error');
    } finally {
        confirmDeleteBtn.disabled = false;
        confirmDeleteBtn.textContent = 'Delete';
    }
}

function clearSelectedResident() {
    businessResidentId.value = '';
    selectedResidentPill.classList.add('hidden');
    residentSearchInput.disabled = false;
}

function showResidentResults(residents) {
    if (!residents.length) {
        residentSearchResults.classList.add('hidden');
        residentSearchResults.innerHTML = '';
        return;
    }

    residentSearchResults.innerHTML = residents.map(resident => {
        const fullName = `${resident.Firstname ?? ''} ${resident.Middlename ?? ''} ${resident.Lastname ?? ''}`.trim();
        const info = [resident.Email, resident.Mobile_Number].filter(Boolean).join(' • ');
        return `<div class="result-item" data-id="${resident.Resident_ID}" data-name="${fullName}">
                    <strong>${fullName}</strong>
                    <span>${info || 'No contact info'}</span>
                </div>`;
    }).join('');
    residentSearchResults.classList.remove('hidden');

    residentSearchResults.querySelectorAll('.result-item').forEach(item => {
        item.addEventListener('click', () => {
            businessResidentId.value = item.dataset.id;
            selectedResidentName.textContent = item.dataset.name;
            selectedResidentPill.classList.remove('hidden');
            residentSearchResults.classList.add('hidden');
            residentSearchInput.value = '';
            if (businessMode === 'create') {
                residentSearchInput.disabled = true;
            }
        });
    });
}

async function searchResidents(term) {
    if (!term || term.length < 2) {
        residentSearchResults.classList.add('hidden');
        return;
    }

    try {
        const params = new URLSearchParams({ search: term, limit: 8 });
        const response = await fetch(`${RESIDENT_SEARCH_API}?${params.toString()}`);
        const data = await response.json();
        if (data.success) {
            showResidentResults(data.data.residents || []);
        }
    } catch (error) {
        console.error(error);
    }
}

function showToast(message, type = 'info', duration = 4000) {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<span>${message}</span>`;
    document.body.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('show'));
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

searchInput.addEventListener('keyup', () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => loadBusinesses(1), 300);
});

typeFilter.addEventListener('change', () => loadBusinesses(1));
purokFilter.addEventListener('change', () => loadBusinesses(1));

clearFiltersBtn.addEventListener('click', () => {
    searchInput.value = '';
    typeFilter.value = '';
    purokFilter.value = '';
    loadBusinesses(1);
});

addBusinessBtn.addEventListener('click', () => openBusinessModal('create'));
businessSaveBtn.addEventListener('click', saveBusiness);
confirmDeleteBtn.addEventListener('click', deleteBusiness);

residentSearchInput.addEventListener('keyup', () => {
    clearTimeout(residentSearchTimeout);
    const term = residentSearchInput.value.trim();
    residentSearchTimeout = setTimeout(() => searchResidents(term), 250);
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('.resident-search-wrapper')) {
        residentSearchResults.classList.add('hidden');
    }
});

loadBusinesses();
</script>
</body>
</html>
