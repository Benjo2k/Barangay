// Certificate Management JavaScript - Complete Implementation with Better Error Handling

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

let currentPage = 1;
let currentFilters = {};
let currentView = 'active'; // 'active' or 'archived'
const ITEMS_PER_PAGE = 10;
const PURPOSE_DELIMITER = '|';
let certificateMonthlyHighlights = [];

const residentSearchElements = {
    input: null,
    hidden: null,
    results: null,
    helper: null
};
let residentSearchOptions = [];
let residentSearchListenersAttached = false;
let currentResidentSelection = null;

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
    console.log('Certificate Management Page Loaded');
    
    // Small delay to ensure sidebar.js initializes first
    setTimeout(() => {
        loadStatistics();
        loadCertificates();
        loadCertificateReports();
        setupEventListeners();

    }, 50);
});

function setupEventListeners() {
    console.log('Setting up event listeners...');
    
    // Search input with debounce
    let searchTimeout;
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        console.log('Search input found, adding event listener');
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentPage = 1;
                loadCertificates();
            }, 500);
        });
    } else {
        console.warn('Search input not found');
    }

    // Filter changes
    const statusFilter = document.getElementById('statusFilter');
    const typeFilter = document.getElementById('typeFilter');
    
    if (statusFilter) {
        console.log('Status filter found, adding event listener');
        statusFilter.addEventListener('change', function() {
            console.log('Status filter changed to:', this.value);
            currentPage = 1;
            loadCertificates();
        });
    } else {
        console.warn('Status filter not found');
    }
    
    if (typeFilter) {
        console.log('Type filter found, adding event listener');
        typeFilter.addEventListener('change', function() {
            console.log('Type filter changed to:', this.value);
            currentPage = 1;
            loadCertificates();
        });
    } else {
        console.warn('Type filter not found');
    }
}

function loadStatistics() {
    console.log('Loading statistics...');
    fetch('../backend/api/certificates/stats.php')
        .then(response => {
            console.log('Stats response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.text();
        })
        .then(text => {
            console.log('Stats raw response:', text);
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('JSON parse error:', e);
                throw new Error('Invalid JSON response from server');
            }
        })
        .then(data => {
            console.log('Stats data:', data);
            if (data.success) {
                const stats = data.stats;
                updateStatCard('pendingCount', stats.pending || 0);
                updateStatCard('approvedCount', stats.approved || 0);
                updateStatCard('declinedCount', stats.declined || 0);
                updateStatCard('totalCount', stats.total || 0);
            } else {
                console.error('Error loading statistics:', data.message);
                console.error('Failed to load statistics:', (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error loading statistics:', error);
            console.error('Failed to load statistics:', error.message);
        });
}

function loadCertificateReports() {
    const todayList = document.getElementById('todayTransactionsList');
    const highlightsContainer = document.getElementById('monthlyHighlightsContainer');
    const todaySummary = document.getElementById('todayTransactionsSummary');

    if (todayList) {
        todayList.innerHTML = `
            <li class="report-empty">
                <i class="fas fa-spinner fa-spin"></i> Loading today's transactions...
            </li>
        `;
    }

    if (highlightsContainer) {
        highlightsContainer.innerHTML = `
            <div class="report-empty">
                <i class="fas fa-spinner fa-spin"></i> Loading monthly highlights...
            </div>
        `;
    }

    if (todaySummary) {
        todaySummary.textContent = 'Loading...';
    }

    fetch('../backend/api/certificates/report.php')
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || 'Failed to load certificate reports');
            }

            const reportData = data.data || {};
            renderTodayTransactions(reportData.today_transactions || [], reportData.today_summary || {});
            renderMonthlyHighlights(reportData.monthly_highlights || []);
        })
        .catch(error => {
            console.error('Error loading certificate reports:', error);
            certificateMonthlyHighlights = [];
            if (todayList) {
                todayList.innerHTML = `
                    <li class="report-empty">
                        <i class="fas fa-exclamation-circle"></i>
                        ${error.message || "Unable to load today's transactions."}
                    </li>
                `;
            }
            if (highlightsContainer) {
                highlightsContainer.innerHTML = `
                    <div class="report-empty">
                        <i class="fas fa-exclamation-circle"></i>
                        ${error.message || 'Unable to load monthly highlights.'}
                    </div>
                `;
            }
            if (todaySummary) {
                todaySummary.textContent = 'Unavailable';
            }
        });
}

function renderTodayTransactions(transactions, summary = {}) {
    const list = document.getElementById('todayTransactionsList');
    const summaryElement = document.getElementById('todayTransactionsSummary');

    if (summaryElement) {
        const total = summary.total ?? transactions.length;
        summaryElement.textContent = total === 1 ? '1 transaction' : `${total} transactions`;
    }

    if (!list) return;

    if (!transactions.length) {
        list.innerHTML = `
            <li class="report-empty">
                <i class="fas fa-info-circle"></i>
                No certificate requests have been recorded today.
            </li>
        `;
        return;
    }

    const itemsHtml = transactions.map(tx => {
        const certificateName = tx.certificate_name || 'Certificate';
        const purpose = tx.purpose ? escapeHtml(tx.purpose) : 'No purpose specified';
        const statusBadge = getStatusBadge(tx.status);
        const timestamp = tx.requested_at ? formatDateTime(tx.requested_at) : 'N/A';

        return `
            <li class="report-transaction">
                <div class="report-transaction-main">
                    <div>
                        <div class="report-resident">${escapeHtml(tx.resident_name || 'Unknown Resident')}</div>
                        <div class="report-certificate">${escapeHtml(certificateName)}</div>
                    </div>
                    <div class="report-meta">
                        <span class="report-time"><i class="far fa-clock"></i> ${timestamp}</span>
                        ${statusBadge}
                    </div>
                </div>
                <div class="report-purpose" title="${purpose}">
                    <i class="fas fa-quote-left"></i> ${purpose}
                </div>
            </li>
        `;
    }).join('');

    list.innerHTML = itemsHtml;
}

function renderMonthlyHighlights(highlights) {
    const container = document.getElementById('monthlyHighlightsContainer');
    if (!container) return;

    certificateMonthlyHighlights = highlights || [];

    if (!highlights.length) {
        container.innerHTML = `
            <div class="report-empty">
                <i class="fas fa-info-circle"></i>
                Not enough data to build monthly highlights yet.
            </div>
        `;
        return;
    }

    const html = highlights.map((item, index) => {
        const label = escapeHtml(item.certificate_name || 'Certificate');
        const monthLabel = escapeHtml(item.month_label || '');
        const count = item.request_count ?? 0;

        return `
            <div class="highlight-item">
                <div class="highlight-header">
                    <div>
                        <div class="highlight-type">${label}</div>
                        <div class="highlight-meta">
                            Highest volume recorded in <strong>${monthLabel}</strong>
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

    container.innerHTML = html;

    container.querySelectorAll('.highlight-print-btn').forEach(button => {
        button.addEventListener('click', () => {
            const idx = parseInt(button.dataset.highlight, 10);
            printCertificateMonthlyReport(idx);
        });
    });
}

function printCertificateMonthlyReport(index) {
    if (!certificateMonthlyHighlights.length) {
        alert('There are no monthly report entries to print yet.');
        return;
    }

    const highlight = certificateMonthlyHighlights[index];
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
    const type = escapeHtml(highlight.certificate_name || 'Certificate');
    const monthLabel = escapeHtml(highlight.month_label || '');
    const count = highlight.request_count ?? 0;

    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>Certificate Monthly Report</title>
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
            <h1>${type} Monthly Highlight</h1>
            <div class="meta">Generated on ${generatedAt}</div>
            <table>
                <thead>
                    <tr>
                        <th>Certificate Type</th>
                        <th>Top Month</th>
                        <th>Requests</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>${type}</td>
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

function updateStatCard(elementId, value) {
    const element = document.getElementById(elementId);
    if (element) {
        element.textContent = value;
    }
}

function loadCertificates() {
    console.log('Loading certificates...');
    // Get current filters
    const filters = {
        page: currentPage,
        limit: ITEMS_PER_PAGE,
        search: getElementValue('searchInput'),
        status: getElementValue('statusFilter'),
        certificate_type: getElementValue('typeFilter')
    };

    console.log('Filters:', filters);

    // Build query string
    const queryParams = new URLSearchParams();
    Object.keys(filters).forEach(key => {
        if (filters[key]) {
            queryParams.append(key, filters[key]);
        }
    });

    // Show loading
    const tbody = document.getElementById('certificatesTableBody');
    if (tbody) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center">
                    <div class="loading-spinner">
                        <i class="fas fa-spinner fa-spin"></i> Loading...
                    </div>
                </td>
            </tr>
        `;
    }

    // Choose API endpoint based on current view
    const endpoint = currentView === 'archived' 
        ? '../backend/api/certificates/list_archived.php'
        : '../backend/api/certificates/list.php';
    
    const url = `${endpoint}?${queryParams.toString()}`;
    console.log('Fetching from:', url, 'Current view:', currentView);

    // Fetch certificates
    fetch(url)
        .then(response => {
            console.log('List response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.text();
        })
        .then(text => {
            console.log('List raw response:', text.substring(0, 500));
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('JSON parse error:', e);
                throw new Error('Invalid JSON response from server');
            }
        })
        .then(data => {
            console.log('List data:', data);
            if (data.success) {
                const certificates = data.data || data.certificates || [];
                console.log('Number of certificates:', certificates.length);
                renderCertificates(certificates);
                if (data.pagination) {
                    console.log('Pagination:', data.pagination);
                    renderPagination(data.pagination);
                } else {
                    console.log('No pagination data');
                    // Render default pagination for empty data
                    const info = document.getElementById('paginationInfo');
                    if (info) info.textContent = 'Showing 0-0 of 0 entries';
                }
            } else {
                console.error('API Error:', data.message);
                if (tbody) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center">
                                <div class="empty-state">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <h3>Error Loading Data</h3>
                                    <p>${data.message || 'Unable to load certificates'}</p>
                                    ${data.trace ? '<pre style="font-size: 11px; text-align: left; max-height: 200px; overflow: auto;">' + data.trace + '</pre>' : ''}
                                </div>
                            </td>
                        </tr>
                    `;
                }
            }
        })
        .catch(error => {
            console.error('Fetch Error:', error);
            if (tbody) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center">
                            <div class="empty-state">
                                <i class="fas fa-exclamation-triangle"></i>
                                <h3>Connection Error</h3>
                                <p>${error.message}</p>
                                <p style="font-size: 12px; color: #999;">Check browser console (F12) for details</p>
                            </div>
                        </td>
                    </tr>
                `;
            }
        });
}

function renderCertificates(certificates) {
    console.log('Rendering certificates:', certificates.length, 'Current view:', currentView);
    console.log('Certificate data sample:', certificates.length > 0 ? certificates[0] : 'No data');
    const tbody = document.getElementById('certificatesTableBody');
    
    if (!tbody) {
        console.error('Table body not found!');
        return;
    }
    
    if (certificates.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No Certificates Found</h3>
                        <p>There are no certificate requests matching your filters.</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }

    let html = '';
    certificates.forEach(cert => {
        const statusBadge = getStatusBadge(cert.status);
    const completeAddress = cert.Complete_Address || cert.complete_address || cert.address || '';
        const typeName = getCertificateTypeName(cert.certificate_type);
        const residentName = cert.full_name || cert.resident_name || `${capitalizeNames(cert.Firstname || '')} ${capitalizeNames(cert.Lastname || '')}`.trim() || 'Unknown';
        const purposeText = formatPurpose(cert);
        
        html += `
            <tr>
                <td><strong>${residentName}</strong></td>
                <td>${typeName}</td>
                <td>${escapeHtml(purposeText)}</td>
                <td>${statusBadge}</td>
                <td>${formatDate(cert.created_at)}</td>
                <td>
                    <div class="table-actions">
                        <button class="btn btn-info" onclick="viewCertificate(${cert.id})" title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${cert.status === 'pending' ? `
                            <button class="btn btn-success" onclick="approveCertificate(${cert.id})" title="Approve Request">
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="btn btn-danger" onclick="declineCertificate(${cert.id})" title="Decline Request">
                                <i class="fas fa-times"></i>
                            </button>
                        ` : ''}
                        ${(cert.status === 'approved' || cert.status === 'completed') ? `
                            <button class="btn btn-primary" onclick="generatePDF(${cert.id})" title="Generate PDF">
                                <i class="fas fa-file-pdf"></i>
                            </button>
                        ` : ''}
                        ${cert.status === 'declined' ? `
                            <button class="btn btn-secondary" onclick="viewCertificate(${cert.id})" title="View Decline Reason">
                                <i class="fas fa-info-circle"></i>
                            </button>
                        ` : ''}
                        ${currentView === 'active' ? `
                            <button class="btn btn-warning" onclick="archiveCertificate(${cert.id})" title="Archive Request">
                                <i class="fas fa-archive"></i>
                            </button>
                        ` : `
                            <button class="btn btn-success" onclick="unarchiveCertificate(${cert.id})" title="Unarchive Request">
                                <i class="fas fa-undo"></i>
                            </button>
                        `}
                    </div>
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
}

function getStatusBadge(status) {
    const normalized = (status || 'unknown').toLowerCase().replace(/\s+/g, '-');
    const label = (status || 'Unknown')
        .toString()
        .replace(/[-_]/g, ' ')
        .replace(/\b\w/g, char => char.toUpperCase());
    return `<span class="status-badge status-${normalized}">${label}</span>`;
}

function getCertificateTypeName(type) {
    const types = {
        'clearance': 'Barangay Clearance',
        'permit': 'Business Permit',
        'indigency': 'Certificate of Indigency'
    };
    return types[type] || type;
}

function renderPagination(pagination) {
    const info = document.getElementById('paginationInfo');
    const controls = document.getElementById('paginationControls');
    
    if (info) {
        const total = pagination.total || pagination.total_count || 0;
        const perPage = pagination.per_page || pagination.limit || 10;
        
        if (total === 0) {
            info.textContent = 'Showing 0-0 of 0 entries';
        } else {
            const start = ((pagination.current_page - 1) * perPage) + 1;
            const end = Math.min(start + perPage - 1, total);
            info.textContent = `Showing ${start}-${end} of ${total} entries`;
        }
    }
    
    if (controls) {
        let html = '';
        
        // Previous button
        if (pagination.current_page > 1) {
            html += `<button onclick="changePage(${pagination.current_page - 1})"><i class="fas fa-chevron-left"></i> Previous</button>`;
        } else {
            html += `<button disabled><i class="fas fa-chevron-left"></i> Previous</button>`;
        }
        
        // Page numbers
        const startPage = Math.max(1, pagination.current_page - 2);
        const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
        
        if (startPage > 1) {
            html += `<button onclick="changePage(1)">1</button>`;
            if (startPage > 2) {
                html += `<button disabled>...</button>`;
            }
        }
        
        for (let i = startPage; i <= endPage; i++) {
            const activeClass = i === pagination.current_page ? 'active' : '';
            html += `<button class="${activeClass}" onclick="changePage(${i})">${i}</button>`;
        }
        
        if (endPage < pagination.total_pages) {
            if (endPage < pagination.total_pages - 1) {
                html += `<button disabled>...</button>`;
            }
            html += `<button onclick="changePage(${pagination.total_pages})">${pagination.total_pages}</button>`;
        }
        
        // Next button
        if (pagination.current_page < pagination.total_pages) {
            html += `<button onclick="changePage(${pagination.current_page + 1})">Next <i class="fas fa-chevron-right"></i></button>`;
        } else {
            html += `<button disabled>Next <i class="fas fa-chevron-right"></i></button>`;
        }
        
        controls.innerHTML = html;
    }
}

function changePage(page) {
    currentPage = page;
    loadCertificates();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function clearFilters() {
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const typeFilter = document.getElementById('typeFilter');
    
    if (searchInput) searchInput.value = '';
    if (statusFilter) statusFilter.value = '';
    if (typeFilter) typeFilter.value = '';
    
    currentPage = 1;
    loadCertificates();
}

function viewCertificate(id) {
    console.log('Viewing certificate:', id);
    // Fetch certificate details
    fetch(`../backend/api/certificates/get.php?id=${id}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Certificate data:', data);
            if (data.success && data.certificate) {
                showCertificateModal(data.certificate);
            } else {
                console.error('Failed to load certificate details');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            console.error('Failed to load certificate details:', error.message);
        });
}

function showCertificateModal(cert) {
    const typeName = getCertificateTypeName(cert.certificate_type);
    const residentName = cert.full_name || cert.resident_name || `${capitalizeNames(cert.Firstname || '')} ${capitalizeNames(cert.Lastname || '')}`.trim();
    const rawPurpose = getRawPurpose(cert);
    const purposeText = formatPurpose(cert);
    const isBusinessPermit = (cert.certificate_type === 'permit') || (typeName && typeName.toLowerCase().includes('business'));
    const businessDetails = isBusinessPermit ? getBusinessDetails(cert) : null;
    
    const statusBadge = getStatusBadge(cert.status);
    const requestCode = cert.reference_code || cert.tracking_code || `#${cert.id}`;
    const completeAddress = cert.Complete_Address || cert.complete_address || cert.address || '';
    const approvedCard = cert.approved_at ? `
        <div class="detail-card">
            <span class="detail-label">Approved Date</span>
            <span class="detail-value">${formatDate(cert.approved_at)}</span>
        </div>` : '';
    const handledByCard = cert.handled_by ? `
        <div class="detail-card">
            <span class="detail-label">Handled By</span>
            <span class="detail-value">${cert.handled_by}</span>
        </div>` : '';
    const declineBlock = cert.decline_reason ? `
        <div class="detail-block">
            <span class="detail-label">Decline Reason</span>
            <div class="detail-value">${cert.decline_reason}</div>
        </div>` : '';
    const addressBlock = completeAddress ? `
        <div class="detail-block">
            <span class="detail-label">Complete Address</span>
            <div class="detail-value">${escapeHtml(completeAddress)}</div>
        </div>` : '';
    const notesBlock = cert.notes ? `
        <div class="detail-block">
            <span class="detail-label">Additional Notes</span>
            <div class="detail-value">${cert.notes}</div>
        </div>` : '';
    
    let applicationDetailsBlock = '';
    const displayFullName = (cert.full_name || residentName || '').toString().trim();

    const applicationRows = [];
    const pushRow = (label, value) => {
        if (value !== undefined && value !== null && value !== '') {
            applicationRows.push(`<div><strong>${label}:</strong> ${escapeHtml(value)}</div>`);
        }
    };

    if (cert.certificate_type === 'clearance' || cert.certificate_type === 'indigency') {
        pushRow('Full Name', displayFullName);
        pushRow('Date of Birth', cert.Birthdate);
        pushRow('Civil Status', cert.Civil_Status);
        pushRow('Contact Number', cert.Mobile_Number);
        pushRow('Purok / Zone', cert.Purok_Name);
    } else if (isBusinessPermit) {
        pushRow('Owner Full Name', displayFullName);
        pushRow('Business Name', cert.Business_Name || (businessDetails && businessDetails.name));
        pushRow('Business Type', cert.Business_Type || (businessDetails && businessDetails.type));
        pushRow('Business Address', cert.Business_Address || (businessDetails && businessDetails.address));
        pushRow('Contact Number', cert.Mobile_Number);
        pushRow('Business Description', cert.Business_Description || (businessDetails && businessDetails.description));
    }

    if (applicationRows.length) {
        applicationDetailsBlock = `
            <div class="detail-block">
                <span class="detail-label">Application Details</span>
                <div class="detail-value">
                    ${applicationRows.join('')}
                </div>
            </div>
        `;
    }
    
    const modalContent = `
        <div class="modal overlay show" id="certificateDetailsModal">
            <div class="modal-content" onclick="event.stopPropagation()">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-certificate"></i> Certificate Request Details</h5>
                    <button class="modal-close" onclick="closeModal()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="view-grid">
                        <div class="detail-card">
                            <span class="detail-label">Resident</span>
                            <span class="detail-value">${residentName || 'Unknown'}</span>
                        </div>
                        <div class="detail-card">
                            <span class="detail-label">Certificate Type</span>
                            <span class="detail-value">${typeName}</span>
                        </div>
                        <div class="detail-card">
                            <span class="detail-label">Status</span>
                            <span class="detail-value">${statusBadge}</span>
                        </div>
                        <div class="detail-card">
                            <span class="detail-label">Requested Date</span>
                            <span class="detail-value">${formatDate(cert.created_at)}</span>
                        </div>
                        ${approvedCard}
                        ${handledByCard}
                    </div>
                    <div class="detail-block">
                        <span class="detail-label">Purpose</span>
                        <div class="detail-value">${escapeHtml(purposeText)}</div>
                    </div>
                    ${applicationDetailsBlock}
                    ${addressBlock}
                    ${notesBlock}
                    ${declineBlock}
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="closeModal()">Close</button>
                    ${cert.status === 'pending' ? `
                        <button class="btn btn-success" onclick="closeModal(); approveCertificate(${cert.id})">
                            <i class="fas fa-check"></i> Approve
                        </button>
                        <button class="btn btn-danger" onclick="closeModal(); declineCertificate(${cert.id})">
                            <i class="fas fa-times"></i> Decline
                        </button>
                    ` : ''}
                    ${(cert.status === 'approved' || cert.status === 'completed') ? `
                        <button class="btn btn-primary" onclick="closeModal(); generatePDF(${cert.id})">
                            <i class="fas fa-file-pdf"></i> Generate PDF
                        </button>
                    ` : ''}
                </div>
            </div>
        </div>
    `;
    
    // Add modal to page
    const modalContainer = document.createElement('div');
    modalContainer.id = 'certificateDetailsOverlay';
    modalContainer.innerHTML = modalContent;
    document.body.appendChild(modalContainer);
}

function formatPurpose(cert) {
    const rawPurpose = getRawPurpose(cert);
    if (!rawPurpose) return 'No purpose provided';
    // If dynamic details were appended, keep only the main purpose before the delimiter or "Details -"
    let base = rawPurpose;
    if (base.includes(PURPOSE_DELIMITER)) {
        base = base.split(PURPOSE_DELIMITER)[0];
    }
    const detailsIndex = base.toLowerCase().indexOf('details -');
    if (detailsIndex > -1) {
        base = base.slice(0, detailsIndex);
    }
    base = base.trim();
    return base || rawPurpose.trim() || 'No purpose provided';
}

function closeModal() {
    const modal = document.getElementById('certificateDetailsOverlay');
    if (modal) {
        modal.remove();
    }
}

function getRawPurpose(cert) {
    return (cert.purpose || cert.Purpose || cert.purpose_text || cert.purposeDetails || '').toString().trim();
}

function parseBusinessDetails(rawPurpose) {
    if (!rawPurpose) return null;
    // Look in the appended details section if present, otherwise scan the whole string
    let detailsSegment = rawPurpose;
    if (rawPurpose.includes(PURPOSE_DELIMITER)) {
        detailsSegment = rawPurpose.split(PURPOSE_DELIMITER).slice(1).join(PURPOSE_DELIMITER);
    } else {
        const detailsIdx = rawPurpose.toLowerCase().indexOf('details -');
        if (detailsIdx > -1) {
            detailsSegment = rawPurpose.slice(detailsIdx);
        }
    }

    const nameMatch = detailsSegment.match(/Business Name[:\s-]*([^;|]+)/i);
    const typeMatch = detailsSegment.match(/Business Type[:\s-]*([^;|]+)/i);

    if (!nameMatch && !typeMatch) return null;

    return {
        name: nameMatch ? nameMatch[1].trim() : '',
        type: typeMatch ? typeMatch[1].trim() : ''
    };
}

function escapeHtml(str) {
    if (str === undefined || str === null) return '';
    return str
        .toString()
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function getBusinessDetails(cert) {
    const name = cert.business_name || cert.Business_Name || '';
    const type = cert.business_type || cert.Business_Type || '';
    const address = cert.business_address || cert.Business_Address || '';
    const description = cert.business_description || cert.Business_Description || '';

    if (name || type || address || description) {
        return { name, type, address, description };
    }

    return parseBusinessDetails(getRawPurpose(cert));
}

async function approveCertificate(id) {
    // Require the admin to specify who handled this certificate
    const handlerInput = prompt('Please enter the name of the person who handled this certificate:');
    if (handlerInput === null) {
        // Admin cancelled the prompt; do not proceed
        return;
    }

    const handledBy = handlerInput.trim();
    if (!handledBy) {
        // Empty string after trimming – block approval
        showError('Handler name is required before approving the certificate request.');
        return;
    }

    console.log('Approving certificate:', id, 'Handled by:', handledBy);

    fetch('../backend/api/certificates/update_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            id: id,
            status: 'approved',
            handled_by: handledBy
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Approve response:', data);
        if (data.success) {
            showSuccess('Certificate request approved successfully.');
            loadStatistics();
            loadCertificates();
        } else {
            showError(data.message || 'Failed to approve certificate request.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('Failed to approve certificate request: ' + error.message);
    });
}

async function declineCertificate(id) {
    const handlerInput = prompt('Please enter the name of the person who handled this certificate:');
    if (handlerInput === null) {
        return;
    }
    const handledBy = handlerInput.trim();
    if (!handledBy) {
        showError('Handler name is required before declining the certificate request.');
        return;
    }

    const reasonInput = prompt('Please enter the reason for declining this certificate request:');
    if (reasonInput === null) {
        return;
    }
    const reason = reasonInput.trim();
    if (!reason) {
        showError('Decline reason is required.');
        return;
    }
    
    console.log('Declining certificate:', id, 'Handled by:', handledBy, 'Reason:', reason);
    
    fetch('../backend/api/certificates/update_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            id: id,
            status: 'declined',
            reason: reason,
            handled_by: handledBy
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Decline response:', data);
        if (data.success) {
            console.log('âœ“ Certificate request declined');
            loadStatistics();
            loadCertificates();
        } else {
            console.error('âœ— ' + (data.message || 'Failed to decline certificate request'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        console.error('âœ— Failed to decline certificate request:', error.message);
    });
}

function generatePDF(id) {
    console.log('Generating PDF for certificate:', id);
    
    // Open PDF in new window for printing
    window.open(`../backend/api/certificates/generate_pdf.php?id=${id}`, '_blank');
    
    // Show success message without auto-archiving
    showSuccess('Certificate opened for printing');
}

// Utility functions
function getElementValue(id) {
    const element = document.getElementById(id);
    return element ? element.value : '';
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    
    const date = new Date(dateString);
    if (isNaN(date.getTime())) {
        return dateString;
    }

    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatDateTime(dateString) {
    if (!dateString) return 'N/A';
    
    const date = new Date(dateString);
    if (isNaN(date.getTime())) {
        return dateString;
    }

    return date.toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit'
    });
}

function showSuccess(message) {
    console.log('âœ“ ' + message);
}

function showError(message) {
    console.error('âœ— ' + message);
}

// Certificate Management - Create and Approve/Decline

// Variables for form data
let residents = [];
let certificateTypes = [];

// Load residents and certificate types for dropdowns
function loadFormData() {
    console.log('Loading form data...');
    
    const loadResidents = fetch('../backend/api/residents/list.php?limit=1000&_=' + Date.now())
        .then(response => {
            console.log('Residents API response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.text();
        })
        .then(text => {
            console.log('Residents API raw response:', text.substring(0, 500));
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('JSON parse error:', e);
                console.error('Raw response:', text);
                throw new Error('Invalid JSON response from residents API');
            }
        })
        .then(data => {
            console.log('Residents API parsed data:', data);
            if (data.success) {
                // Handle Response::success() structure: data.data.residents
                residents = (data.data && data.data.residents) || data.residents || [];
                console.log('Loaded residents count:', residents.length);
                prepareResidentSearch(residents);
            } else {
                console.error('API returned error:', data.message);
                throw new Error('API Error: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error loading residents:', error);
            resetResidentSearchState({
                placeholder: 'Unable to load residents',
                helperText: 'Error loading residents. Please refresh the page.',
                disableInput: true
            });
            throw error;
        });
    
    const loadCertificateTypes = fetch('../backend/api/certificates/types.php?_=' + Date.now())
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                certificateTypes = data.types || [];
                populateCertificateSelect();
            } else {
                // Fallback to hardcoded types
                certificateTypes = [
                    {Certificate_ID: 1, Name: 'Barangay Clearance'},
                    {Certificate_ID: 2, Name: 'Business Permit'},
                    {Certificate_ID: 3, Name: 'Certificate of Indigency'}
                ];
                populateCertificateSelect();
            }
        })
        .catch(error => {
            console.error('Error loading certificate types:', error);
            // Fallback to hardcoded types
            certificateTypes = [
                {Certificate_ID: 1, Name: 'Barangay Clearance'},
                {Certificate_ID: 2, Name: 'Business Permit'},
                {Certificate_ID: 3, Name: 'Certificate of Indigency'}
            ];
            populateCertificateSelect();
        });
    
    // Return Promise that resolves when both are loaded
    return Promise.all([loadResidents, loadCertificateTypes]);
}

function prepareResidentSearch(residentList) {
    residentSearchElements.input = document.getElementById('residentSearchInput');
    residentSearchElements.hidden = document.getElementById('residentIdInput');
    residentSearchElements.results = document.getElementById('residentSearchResults');
    residentSearchElements.helper = document.getElementById('residentSearchHelp');
    
    const hasElements = residentSearchElements.input && residentSearchElements.hidden && residentSearchElements.results;
    if (!hasElements) {
        console.warn('Resident search elements not found');
        return;
    }
    
    const sortedResidents = [...(residentList || [])].sort((a, b) => {
        const nameA = `${a.Firstname || ''} ${a.Lastname || ''}`.trim().toLowerCase();
        const nameB = `${b.Firstname || ''} ${b.Lastname || ''}`.trim().toLowerCase();
        return nameA.localeCompare(nameB);
    });
    
    residentSearchOptions = sortedResidents
        .map(resident => {
            const fullName = `${resident.Firstname || ''} ${resident.Middlename || ''} ${resident.Lastname || ''}`.replace(/\s+/g, ' ').trim();
            if (!fullName) {
                return null;
            }
            
            const purok = resident.Purok_Name ? ` (${resident.Purok_Name})` : '';
            const label = fullName + purok;
            const searchValue = [
                fullName,
                resident.Purok_Name || '',
                resident.Resident_ID || '',
                resident.Email || '',
                resident.Mobile_Number || ''
            ].join(' ').toLowerCase();
            
            return {
                value: resident.Resident_ID,
                label,
                search: searchValue
            };
        })
        .filter(Boolean);
    
    const hasData = residentSearchOptions.length > 0;
    
    resetResidentSearchState({
        placeholder: hasData ? 'Search residents...' : 'No residents available',
        helperText: hasData
            ? 'Start typing to search for a resident'
            : 'Add resident profiles before creating certificates.',
        disableInput: !hasData
    });
    
    if (residentSearchElements.input && !residentSearchListenersAttached) {
        residentSearchElements.input.addEventListener('input', handleResidentSearchInput);
        residentSearchElements.input.addEventListener('focus', handleResidentSearchFocus);
        residentSearchElements.input.addEventListener('blur', handleResidentSearchBlur);
        residentSearchElements.input.addEventListener('keydown', handleResidentSearchKeyDown);
        residentSearchListenersAttached = true;
    }
}

function populateCertificateSelect() {
    const select = document.getElementById('certificateSelect');
    if (!select) {
        console.error('Certificate select element not found');
        return;
    }
    
    console.log('Populating certificate select with', certificateTypes.length, 'types');
    select.innerHTML = '<option value="">Select Certificate Type</option>';
    
    if (certificateTypes.length === 0) {
        select.innerHTML += '<option value="" disabled>No certificate types found</option>';
        return;
    }
    
    certificateTypes.forEach(type => {
        const option = document.createElement('option');
        option.value = type.Certificate_ID;
        option.textContent = type.Name;
        select.appendChild(option);
    });
    
    // Remove existing event listeners to prevent duplicates
    select.removeEventListener('change', handleCertificateTypeChange);
    // Add change listener for dynamic fields
    select.addEventListener('change', handleCertificateTypeChange);
    
    console.log('Certificate select populated with', select.options.length - 1, 'options');
    console.log('Event listener added for certificate type change');
}

// Separate function for certificate type change handling
function handleCertificateTypeChange() {
    console.log('Certificate type change triggered');
    const select = document.getElementById('certificateSelect');
    const selectedOption = select.options[select.selectedIndex];
    console.log('Selected option:', selectedOption.value, selectedOption.textContent);
    
    if (selectedOption.value) {
        console.log('Generating dynamic fields for:', selectedOption.textContent.toLowerCase());
        generateDynamicFields(selectedOption.textContent.toLowerCase());
    } else {
        console.log('Clearing dynamic fields');
        clearDynamicFields();
    }
}

function showCreateModal() {
    console.log('Showing create modal...');
    
    const modal = document.getElementById('certificateModal');
    if (!modal) {
        showError('Modal not found. Please refresh the page.');
        return;
    }
    
    // Reset form first
    const form = document.getElementById('certificateForm');
    if (form) form.reset();
    
    const requestId = document.getElementById('requestId');
    if (requestId) requestId.value = '';
    
    const modalTitle = document.getElementById('modalTitle');
    if (modalTitle) modalTitle.innerHTML = '<i class="fas fa-plus"></i> Create Certificate Request';
    
    const saveBtn = document.getElementById('saveBtn');
    if (saveBtn) saveBtn.innerHTML = '<i class="fas fa-save"></i> Create Request';
    
    // Clear dynamic fields
    clearDynamicFields();
    
    // Show loading in dropdowns
    const certificateSelect = document.getElementById('certificateSelect');
    
    resetResidentSearchState({
        placeholder: 'Loading residents...',
        helperText: 'Loading residents...',
        disableInput: true
    });
    if (certificateSelect) {
        certificateSelect.innerHTML = '<option value="">Loading certificate types...</option>';
    }
    
    // Show modal first for better UX
    modal.style.display = 'block';
    modal.classList.add('show');
    
    // Load form data
    loadFormData().then(() => {
        console.log('Form data loaded successfully');
        // Focus on search input when available
        setTimeout(() => {
            const searchInput = document.querySelector('.resident-search-input');
            if (searchInput) {
                searchInput.focus();
            }
        }, 100);
    }).catch(error => {
        console.error('Error loading form data:', error);
        showError('Failed to load form data. Please try again.');
        
        resetResidentSearchState({
            placeholder: 'Unable to load residents',
            helperText: 'Error loading residents. Please refresh the page.',
            disableInput: true
        });
        if (certificateSelect) {
            certificateSelect.innerHTML = '<option value="" disabled>Error loading certificate types</option>';
        }
    });
}

function closeCertificateModal() {
    const modal = document.getElementById('certificateModal');
    if (modal) {
        modal.classList.remove('show');
        modal.style.display = 'none';
    }
    
    const form = document.getElementById('certificateForm');
    if (form) form.reset();
    
    clearDynamicFields();
    
    resetResidentSearchState();
}

function saveCertificateRequest() {
    const form = document.getElementById('certificateForm');
    const formData = new FormData(form);
    
    let residentIdValue = getSelectedResidentId();
    const certificateIdValue = parseInt(formData.get('certificate_id'), 10);
    
    // Validate required fields
    if (!residentIdValue) {
        showError('Please select a resident from the suggestions list');
        return;
    }
    
    if (!certificateIdValue) {
        showError('Please select a certificate type');
        return;
    }
    
    if (!formData.get('handled_by') || formData.get('handled_by').trim() === '') {
        showError('Please enter who will handle this request');
        return;
    }
    
    // Prepare data
    const data = {
        resident_id: residentIdValue,
        certificate_id: certificateIdValue,
        handled_by: formData.get('handled_by') || null,
        purpose: formData.get('purpose') || 'Manual request by admin'
    };

    const BUSINESS_FIELDS = new Set(['business_name', 'business_type', 'business_address', 'business_description']);
    
    // Collect dynamic field data and merge into purpose text
    const dynamicContainer = document.getElementById('dynamicFieldsContainer');
    if (dynamicContainer) {
        const dynamicFields = dynamicContainer.querySelectorAll('input, select, textarea');
        const summaryParts = [];
        dynamicFields.forEach(field => {
            const value = field.value.trim();
            if (!value) return;

            if (BUSINESS_FIELDS.has(field.name)) {
                data[field.name] = value;
                summaryParts.push(`${(field.previousElementSibling?.textContent || field.name).replace('*', '').trim()}: ${value}`);
                return;
            }

            if (field.name === 'purpose') {
                data.purpose = value;
                return;
            }
            const label = field.previousElementSibling && field.previousElementSibling.tagName === 'LABEL'
                ? field.previousElementSibling.textContent.replace('*', '').trim()
                : field.name;
            summaryParts.push(`${label}: ${value}`);
        });
        
        if (summaryParts.length > 0) {
            const summary = `Details - ${summaryParts.join('; ')}`;
            data.purpose = data.purpose ? `${data.purpose} | ${summary}` : summary;
        }
    }
    
    // Show loading
    const saveBtn = document.getElementById('saveBtn');
    const originalText = saveBtn.innerHTML;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
    saveBtn.disabled = true;
    
    fetch('../backend/api/certificates/create.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.text())
    .then(text => {
        console.log('Create API raw response:', text);
        try {
            return JSON.parse(text);
        } catch (error) {
            console.error('Create API JSON parse error:', error);
            throw new Error('Invalid JSON from create API');
        }
    })
    .then(data => {
        if (data.success) {
            showSuccess('Certificate request created successfully');
            closeCertificateModal();
            loadStatistics();
            loadCertificates();
        } else {
            showError(data.message || 'Failed to create certificate request');
        }
    })
    .catch(error => {
        console.error('Create request error:', error);
        showError('Failed to create certificate request');
    })
    .finally(() => {
        saveBtn.innerHTML = originalText;
        saveBtn.disabled = false;
    });
}

function generateDynamicFields(certificateType) {
    console.log('Generating dynamic fields for certificate type:', certificateType);
    const container = document.getElementById('dynamicFieldsContainer');
    if (!container) {
        console.error('Dynamic fields container not found');
        return;
    }
    
    container.innerHTML = '';
    
    // Simple dynamic fields based on certificate type
    if (certificateType.includes('clearance')) {
        console.log('Creating clearance fields');
        container.innerHTML = `
            <div class="form-group">
                <label for="purpose">Purpose <span class="required">*</span></label>
                <select id="purpose" name="purpose" required>
                    <option value="">Select Purpose</option>
                    <option value="Employment">Employment</option>
                    <option value="Business Registration">Business Registration</option>
                    <option value="Loan Application">Loan Application</option>
                    <option value="School Requirement">School Requirement</option>
                    <option value="Travel">Travel</option>
                    <option value="Others">Others</option>
                </select>
            </div>
        `;
    } else if (certificateType.includes('business')) {
        container.innerHTML = `
            <div class="form-row">
                <div class="form-group">
                    <label for="business_name">Business Name <span class="required">*</span></label>
                    <input type="text" id="business_name" name="business_name" required>
                </div>
                <div class="form-group">
                    <label for="business_type">Business Type <span class="required">*</span></label>
                    <input type="text" id="business_type" name="business_type" placeholder="Enter business type" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="business_address">Business Address <span class="required">*</span></label>
                    <input type="text" id="business_address" name="business_address" placeholder="Enter business address" required>
                </div>
                <div class="form-group">
                    <label for="business_description">Business Description</label>
                    <textarea id="business_description" name="business_description" rows="2" placeholder="Describe the business (optional)"></textarea>
                </div>
            </div>
        `;
    } else if (certificateType.includes('indigency')) {
        container.innerHTML = `
            <div class="form-group">
                <label for="reason">Reason for Request <span class="required">*</span></label>
                <textarea id="reason" name="reason" rows="3" placeholder="Please explain why this certificate is needed" required></textarea>
            </div>
        `;
    }
}

function clearDynamicFields() {
    const container = document.getElementById('dynamicFieldsContainer');
    if (container) {
        container.innerHTML = '';
    }
}

// Archive functionality
function switchView(view) {
    currentView = view;
    currentPage = 1;
    
    // Update button states
    const activeBtn = document.getElementById('activeViewBtn');
    const archivedBtn = document.getElementById('archivedViewBtn');
    
    if (view === 'active') {
        activeBtn.classList.add('active');
        activeBtn.classList.remove('btn-secondary');
        activeBtn.classList.add('btn-primary');
        archivedBtn.classList.remove('active');
        archivedBtn.classList.remove('btn-primary');
        archivedBtn.classList.add('btn-secondary');
    } else {
        archivedBtn.classList.add('active');
        archivedBtn.classList.remove('btn-secondary');
        archivedBtn.classList.add('btn-primary');
        activeBtn.classList.remove('active');
        activeBtn.classList.remove('btn-primary');
        activeBtn.classList.add('btn-secondary');
    }
    
    loadCertificates();
}

async function archiveCertificate(id) {
    if (!confirm('Are you sure you want to archive this certificate request?\n\nThis will move it to the archived section.')) {
        return;
    }
    console.log('Archiving certificate request');
    
    fetch('../backend/api/certificates/archive.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ id: id })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccess('Certificate request archived successfully');
            loadStatistics();
            loadCertificates();
        } else {
            showError('Failed to archive certificate request: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('Failed to archive certificate request: ' + error.message);
    });
}

async function unarchiveCertificate(id) {
    if (!confirm('Are you sure you want to unarchive this certificate request?\n\nThis will move it back to the active section.')) {
        return;
    }
    console.log('Unarchiving certificate request');
    
    fetch('../backend/api/certificates/unarchive.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ id: id })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccess('Certificate request unarchived successfully');
            loadStatistics();
            loadCertificates();
        } else {
            showError('Failed to unarchive certificate request: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('Failed to unarchive certificate request: ' + error.message);
    });
}

// Resident search helpers
function handleResidentSearchInput(event) {
    const { hidden, helper } = residentSearchElements;
    if (hidden) {
        hidden.value = '';
    }
    currentResidentSelection = null;

    if (helper) {
        helper.textContent = event.target.value.trim()
            ? 'Keep typing to narrow the results'
            : 'Start typing to search for a resident';
    }

    renderResidentSearchResults(event.target.value);
}

function handleResidentSearchFocus() {
    const { input } = residentSearchElements;
    if (!input || !input.value.trim()) {
        return;
    }
    renderResidentSearchResults(input.value);
}

function handleResidentSearchBlur() {
    const { results } = residentSearchElements;
    if (!results) return;

    setTimeout(() => {
        results.classList.remove('visible');
    }, 150);
}

function handleResidentSearchKeyDown(event) {
    const { results } = residentSearchElements;
    if (!results || event.key !== 'Enter') {
        return;
    }

    const firstResult = results.querySelector('.resident-result-item');
    if (firstResult) {
        event.preventDefault();
        firstResult.dispatchEvent(new Event('mousedown', { bubbles: true }));
    }
}

function renderResidentSearchResults(term) {
    const { results } = residentSearchElements;
    if (!results) {
        return;
    }

    const searchTerm = (term || '').toLowerCase().trim();
    results.innerHTML = '';

    if (!searchTerm) {
        results.classList.remove('visible');
        return;
    }

    const matches = residentSearchOptions
        .filter(option => option.search.includes(searchTerm))
        .slice(0, 8);

    if (!matches.length) {
        const emptyState = document.createElement('div');
        emptyState.className = 'resident-result-empty';
        emptyState.textContent = 'No residents found';
        results.appendChild(emptyState);
        results.classList.add('visible');
        return;
    }

    matches.forEach(option => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'resident-result-item';
        button.textContent = option.label;
        button.dataset.value = option.value;
        button.addEventListener('mousedown', event => {
            event.preventDefault();
            selectResidentSearchOption(option);
        });
        results.appendChild(button);
    });

    results.classList.add('visible');
}

function selectResidentSearchOption(option) {
    const { input, hidden, results, helper } = residentSearchElements;
    if (!input || !hidden) {
        return;
    }
    
    hidden.value = option.value;
    input.value = option.label;
    input.dataset.selectedValue = option.value;
    currentResidentSelection = option;

    if (results) {
        results.innerHTML = '';
        results.classList.remove('visible');
    }

    if (helper) {
        helper.textContent = 'Selected: ' + option.label;
    }
}

function resetResidentSearchState(options = {}) {
    residentSearchElements.input = residentSearchElements.input || document.getElementById('residentSearchInput');
    residentSearchElements.hidden = residentSearchElements.hidden || document.getElementById('residentIdInput');
    residentSearchElements.results = residentSearchElements.results || document.getElementById('residentSearchResults');
    residentSearchElements.helper = residentSearchElements.helper || document.getElementById('residentSearchHelp');
    currentResidentSelection = null;

    const hasData = residentSearchOptions.length > 0;
    const placeholder = options.placeholder !== undefined
        ? options.placeholder
        : (hasData ? 'Search residents...' : 'No residents available');
    const helperText = options.helperText !== undefined
        ? options.helperText
        : (hasData ? 'Start typing to search for a resident' : 'Add resident profiles before creating certificates.');
    const disableInput = options.disableInput !== undefined ? options.disableInput : !hasData;

    if (residentSearchElements.input) {
        residentSearchElements.input.value = '';
        residentSearchElements.input.placeholder = placeholder;
        residentSearchElements.input.disabled = disableInput;
        delete residentSearchElements.input.dataset.selectedValue;
    }

    if (residentSearchElements.hidden) {
        residentSearchElements.hidden.value = '';
    }

    if (residentSearchElements.results) {
        residentSearchElements.results.innerHTML = '';
        residentSearchElements.results.classList.remove('visible');
    }

    if (residentSearchElements.helper) {
        residentSearchElements.helper.textContent = helperText;
    }
}

function getSelectedResidentId() {
    const hiddenInput = residentSearchElements.hidden || document.getElementById('residentIdInput');
    const searchInput = residentSearchElements.input || document.getElementById('residentSearchInput');
    const helper = residentSearchElements.helper || document.getElementById('residentSearchHelp');
    
    if (currentResidentSelection) {
        return parseInt(currentResidentSelection.value, 10);
    }
    
    let value = hiddenInput ? parseInt(hiddenInput.value, 10) : NaN;
    if (value) {
        return value;
    }
    
    if (!searchInput) {
        return null;
    }
    
    const typed = searchInput.value.trim().toLowerCase();
    if (!typed) {
        return null;
    }
    
    const normalizedOptions = residentSearchOptions.filter(option => option.label.toLowerCase() === typed);
    if (normalizedOptions.length >= 1) {
        const match = normalizedOptions[0];
        if (hiddenInput) {
            hiddenInput.value = match.value;
        }
        searchInput.value = match.label;
        searchInput.dataset.selectedValue = match.value;
        currentResidentSelection = match;
        if (helper) {
            helper.textContent = normalizedOptions.length > 1
                ? 'Multiple exact matches found. Using the first result: ' + match.label
                : 'Selected: ' + match.label;
        }
        return parseInt(match.value, 10);
    }
    
    const matches = residentSearchOptions.filter(option => option.label.toLowerCase().includes(typed));
    if (matches.length >= 1) {
        const match = matches[0];
        if (hiddenInput) {
            hiddenInput.value = match.value;
        }
        searchInput.value = match.label;
        searchInput.dataset.selectedValue = match.value;
        currentResidentSelection = match;
        if (helper) {
            helper.textContent = matches.length > 1
                ? 'Multiple matches found. Using the first result: ' + match.label
                : 'Selected: ' + match.label;
        }
        return parseInt(match.value, 10);
    }
    
    if (helper) {
        helper.textContent = 'No resident matches found. Refine your search.';
    }
    
    return null;
}



