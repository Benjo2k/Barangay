// My Applications JavaScript

class MyApplicationsManager {
    constructor() {
        this.currentPage = 1;
        this.itemsPerPage = 10;
        this.currentFilters = {
            status: '',
            certificate_type: '',
            search: ''
        };
        this.applications = [];
        this.statistics = {};
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.loadApplications();
    }
    
    bindEvents() {
        // Search input with debounce
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.currentFilters.search = e.target.value;
                    this.currentPage = 1;
                    this.loadApplications();
                }, 500);
            });
        }
        
        // Status filter
        const statusFilter = document.getElementById('statusFilter');
        if (statusFilter) {
            statusFilter.addEventListener('change', (e) => {
                this.currentFilters.status = e.target.value;
                this.currentPage = 1;
                this.loadApplications();
            });
        }
        
        // Type filter
        const typeFilter = document.getElementById('typeFilter');
        if (typeFilter) {
            typeFilter.addEventListener('change', (e) => {
                this.currentFilters.certificate_type = e.target.value;
                this.currentPage = 1;
                this.loadApplications();
            });
        }
        
        // Modal close events
        window.addEventListener('click', (e) => {
            const modal = document.getElementById('applicationModal');
            if (e.target === modal) {
                this.closeApplicationModal();
            }
        });
        
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeApplicationModal();
            }
        });
    }
    
    async loadApplications() {
        this.showLoading();
        
        try {
            const params = new URLSearchParams({
                page: this.currentPage,
                limit: this.itemsPerPage,
                ...this.currentFilters
            });
            
            // Remove empty filters
            for (const [key, value] of params.entries()) {
                if (!value) {
                    params.delete(key);
                }
            }
            
            console.log('Fetching applications with params:', params.toString());
            const response = await fetch(`auth/get_my_applications.php?${params}`);
            
            if (!response.ok) {
                const errorText = await response.text();
                console.error('HTTP Error:', response.status, errorText);
                throw new Error(`HTTP ${response.status}: ${errorText}`);
            }
            
            const data = await response.json();
            console.log('API Response:', data);
            
            if (data.success) {
                this.applications = data.applications;
                this.statistics = data.statistics;
                this.pagination = data.pagination;
                
                this.updateStatistics();
                this.renderApplications();
                this.renderPagination();
                this.hideLoading();
            } else {
                console.error('API Error:', data);
                throw new Error(data.message || 'Failed to load applications');
            }
        } catch (error) {
            console.error('Error loading applications:', error);
            this.showError('Failed to load applications. Please try again.');
            this.hideLoading();
        }
    }
    
    updateStatistics() {
        const stats = this.statistics;
        
        document.getElementById('totalApplications').textContent = stats.total_applications || 0;
        document.getElementById('pendingApplications').textContent = stats.pending_applications || 0;
        document.getElementById('approvedApplications').textContent = stats.approved_applications || 0;
        document.getElementById('completedApplications').textContent = stats.completed_applications || 0;
    }
    
    renderApplications() {
        const grid = document.getElementById('applicationsGrid');
        const emptyState = document.getElementById('emptyState');
        
        if (!this.applications || this.applications.length === 0) {
            grid.style.display = 'none';
            emptyState.style.display = 'block';
            document.getElementById('paginationContainer').style.display = 'none';
            return;
        }
        
        emptyState.style.display = 'none';
        grid.style.display = 'block';
        
        grid.innerHTML = this.applications.map(app => this.createApplicationCard(app)).join('');
        
        // Add click events to cards
        grid.querySelectorAll('.application-card').forEach((card, index) => {
            card.addEventListener('click', () => {
                this.showApplicationDetails(this.applications[index]);
            });
        });
    }
    
    createApplicationCard(app) {
        const statusClass = app.Status.toLowerCase();
        const certificateType = this.formatCertificateType(app.certificate_name);
        const isApproved = app.Status === 'approved';
        const isCompleted = app.Status === 'completed';
        const isDeclined = app.Status === 'declined';
        const needsNextStep = isApproved || isCompleted;
        const nextStepText = isCompleted
            ? 'Proceed to the barangay hall to claim your printed certificate.'
            : 'Please wait until your certificate is completed. Once completed, you may proceed to the barangay hall to claim your printed certificate.';
        const handledLabel = isDeclined ? 'Declined By' : 'Handled By';
        
        return `
            <div class="application-card" data-id="${app.Request_ID}">
                <div class="application-header">
                    <div class="application-info">
                        <h3>${certificateType}</h3>
                    </div>
                    <div class="application-status">
                        <span class="status-badge ${statusClass}">
                            ${this.getStatusIcon(app.Status)} ${app.Status}
                        </span>
                    </div>
                </div>
                
                <div class="application-details">
                    <div class="detail-item">
                        <span class="detail-label">Date Requested</span>
                        <span class="detail-value">${app.formatted_date}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">${handledLabel}</span>
                        <span class="detail-value">${app.Handled_by || 'Not assigned'}</span>
                    </div>
                    ${app.formatted_completed ? `
                    <div class="detail-item">
                        <span class="detail-label">Completed</span>
                        <span class="detail-value">${app.formatted_completed}</span>
                    </div>
                    ` : ''}
                    ${needsNextStep ? `
                    <div class="detail-item">
                        <span class="detail-label">Next Step</span>
                        <span class="detail-value">${nextStepText}</span>
                    </div>
                    ` : ''}
                    ${isDeclined && app.decline_reason ? `
                    <div class="detail-item">
                        <span class="detail-label">Decline Reason</span>
                        <span class="detail-value">${app.decline_reason}</span>
                    </div>
                    ` : ''}
                </div>
                
                <div class="application-purpose">
                    <div class="detail-label">Purpose</div>
                    <div class="detail-value">${app.Purpose}</div>
                </div>
            </div>
        `;
    }
    
    formatCertificateType(name) {
        return name || 'Certificate';
    }
    
    getStatusIcon(status) {
        const icons = {
            'pending': '<i class="fas fa-clock"></i>',
            'approved': '<i class="fas fa-check-circle"></i>',
            'declined': '<i class="fas fa-times-circle"></i>',
            'completed': '<i class="fas fa-certificate"></i>'
        };
        return icons[status.toLowerCase()] || '<i class="fas fa-file"></i>';
    }
    
    capitalizeNames(input) {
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
    
    showApplicationDetails(app) {
        const modal = document.getElementById('applicationModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalBody = document.getElementById('modalBody');
        
        modalTitle.textContent = `${this.formatCertificateType(app.certificate_name)} Details`;
        
        modalBody.innerHTML = this.createApplicationDetailsHTML(app);
        
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
    
    createApplicationDetailsHTML(app) {
        const parsedData = app.parsed_data || {};
        
        let specificDetails = '';
        
        // Add certificate-specific details
        switch (app.certificate_type) {
            case 'permit':
                specificDetails = `
                    <div class="modal-section">
                        <h4>Business Information</h4>
                        <div class="modal-detail-grid">
                            <div class="modal-detail-item">
                                <span class="modal-detail-label">Business Name</span>
                                <span class="modal-detail-value">${parsedData.business_name || 'N/A'}</span>
                            </div>
                            <div class="modal-detail-item">
                                <span class="modal-detail-label">Business Type</span>
                                <span class="modal-detail-value">${parsedData.business_type || 'N/A'}</span>
                            </div>
                            <div class="modal-detail-item">
                                <span class="modal-detail-label">Business Address</span>
                                <span class="modal-detail-value">${parsedData.business_address || 'N/A'}</span>
                            </div>
                            <div class="modal-detail-item">
                                <span class="modal-detail-label">Owner Name</span>
                                <span class="modal-detail-value">${parsedData.owner_name || 'N/A'}</span>
                            </div>
                        </div>
                        ${parsedData.business_description ? `
                        <div class="modal-detail-item" style="margin-top: 1rem;">
                            <span class="modal-detail-label">Business Description</span>
                            <span class="modal-detail-value">${parsedData.business_description}</span>
                        </div>
                        ` : ''}
                    </div>
                `;
                break;
                
            case 'indigency':
                specificDetails = `
                    <div class="modal-section">
                        <h4>Indigency Information</h4>
                        <div class="modal-detail-grid">
                            <div class="modal-detail-item">
                                <span class="modal-detail-label">Applicant Name</span>
                                <span class="modal-detail-value">${this.capitalizeNames(parsedData.first_name || '')} ${this.capitalizeNames(parsedData.middle_name || '')} ${this.capitalizeNames(parsedData.last_name || '')}</span>
                            </div>
                        </div>
                    </div>
                `;
                break;
                
            case 'clearance':
                specificDetails = '';
                break;
        }
        
        const declineDetails = app.Status === 'declined' && app.decline_reason ? `
            <div class="modal-section warning">
                <h4>Decline Details</h4>
                <div class="detail-row">
                    <span>Declined By:</span>
                    <strong>${app.Handled_by || 'Not specified'}</strong>
                </div>
                <div class="detail-row">
                    <span>Reason:</span>
                    <div class="detail-value">${app.decline_reason}</div>
                </div>
            </div>
        ` : '';

        return `
            <div class="modal-application-details">
                <div class="modal-section">
                    <h4>Request Information</h4>
                    <div class="modal-detail-grid">
                        <div class="modal-detail-item">
                            <span class="modal-detail-label">Certificate Type</span>
                            <span class="modal-detail-value">${app.certificate_name}</span>
                        </div>
                        <div class="modal-detail-item">
                            <span class="modal-detail-label">Status</span>
                            <span class="modal-detail-value">
                                <span class="status-badge ${app.Status.toLowerCase()}">
                                    ${this.getStatusIcon(app.Status)} ${app.Status}
                                </span>
                            </span>
                        </div>
                        <div class="modal-detail-item">
                            <span class="modal-detail-label">Date Requested</span>
                            <span class="modal-detail-value">${app.formatted_date}</span>
                        </div>
                        <div class="modal-detail-item">
                            <span class="modal-detail-label">Handled By</span>
                            <span class="modal-detail-value">${app.Handled_by || 'Not assigned'}</span>
                        </div>
                        ${app.formatted_completed ? `
                        <div class="modal-detail-item">
                            <span class="modal-detail-label">Completed Date</span>
                            <span class="modal-detail-value">${app.formatted_completed}</span>
                        </div>
                        ` : ''}
                    </div>
                </div>
                
                ${specificDetails}

                <div class="modal-section">
                    <h4>Purpose</h4>
                    <div class="modal-detail-item">
                        <span class="modal-detail-value">${app.Purpose}</span>
                    </div>
                </div>
                
                ${app.certificate_description ? `
                <div class="modal-section">
                    <h4>Certificate Description</h4>
                    <div class="modal-detail-item">
                        <span class="modal-detail-value">${app.certificate_description}</span>
                    </div>
                </div>
                ` : ''}
            </div>
        `;
    }
    
    closeApplicationModal() {
        const modal = document.getElementById('applicationModal');
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    renderPagination() {
        const container = document.getElementById('paginationContainer');
        const info = document.getElementById('paginationInfo');
        const controls = document.getElementById('paginationControls');
        
        if (!this.pagination || this.pagination.total_pages <= 1) {
            container.style.display = 'none';
            return;
        }
        
        container.style.display = 'flex';
        
        // Update pagination info
        const start = ((this.currentPage - 1) * this.itemsPerPage) + 1;
        const end = Math.min(this.currentPage * this.itemsPerPage, this.pagination.total_records);
        info.textContent = `Showing ${start}-${end} of ${this.pagination.total_records} applications`;
        
        // Generate pagination controls
        let paginationHTML = '';
        
        // Previous button
        if (this.currentPage > 1) {
            paginationHTML += `<button class="pagination-btn" onclick="myApplicationsManager.goToPage(${this.currentPage - 1})">
                <i class="fas fa-chevron-left"></i> Previous
            </button>`;
        }
        
        // Page numbers
        const startPage = Math.max(1, this.currentPage - 2);
        const endPage = Math.min(this.pagination.total_pages, this.currentPage + 2);
        
        if (startPage > 1) {
            paginationHTML += `<button class="pagination-btn" onclick="myApplicationsManager.goToPage(1)">1</button>`;
            if (startPage > 2) {
                paginationHTML += `<span class="pagination-ellipsis">...</span>`;
            }
        }
        
        for (let i = startPage; i <= endPage; i++) {
            const activeClass = i === this.currentPage ? 'active' : '';
            paginationHTML += `<button class="pagination-btn ${activeClass}" onclick="myApplicationsManager.goToPage(${i})">${i}</button>`;
        }
        
        if (endPage < this.pagination.total_pages) {
            if (endPage < this.pagination.total_pages - 1) {
                paginationHTML += `<span class="pagination-ellipsis">...</span>`;
            }
            paginationHTML += `<button class="pagination-btn" onclick="myApplicationsManager.goToPage(${this.pagination.total_pages})">${this.pagination.total_pages}</button>`;
        }
        
        // Next button
        if (this.currentPage < this.pagination.total_pages) {
            paginationHTML += `<button class="pagination-btn" onclick="myApplicationsManager.goToPage(${this.currentPage + 1})">
                Next <i class="fas fa-chevron-right"></i>
            </button>`;
        }
        
        controls.innerHTML = paginationHTML;
    }
    
    goToPage(page) {
        this.currentPage = page;
        this.loadApplications();
        
        // Scroll to top of applications section
        document.querySelector('.applications-section').scrollIntoView({ 
            behavior: 'smooth',
            block: 'start'
        });
    }
    
    showLoading() {
        document.getElementById('loadingState').style.display = 'block';
        document.getElementById('applicationsGrid').style.display = 'none';
        document.getElementById('emptyState').style.display = 'none';
        document.getElementById('paginationContainer').style.display = 'none';
    }
    
    hideLoading() {
        document.getElementById('loadingState').style.display = 'none';
    }
    
    showError(message) {
        // You can implement a toast notification system here
        console.error(message);
        alert(message); // Simple fallback
    }
}

// Global functions for modal
function closeApplicationModal() {
    if (window.myApplicationsManager) {
        window.myApplicationsManager.closeApplicationModal();
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.myApplicationsManager = new MyApplicationsManager();
});
