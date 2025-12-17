// E-Certificates Page JavaScript - Clean Implementation
document.addEventListener('DOMContentLoaded', function() {
    console.log('E-Certificates system loaded');
    
    // Pre-fill forms with resident data if available
    if (typeof window.residentData !== 'undefined') {
        prefillForms();
    }
    
    // Tab switching functionality
    const tabBtns = document.querySelectorAll('.tab-btn');
    const certificateForms = document.querySelectorAll('.certificate-form');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabType = this.getAttribute('data-tab');
            
            // Remove active class from all tabs and forms
            tabBtns.forEach(tab => tab.classList.remove('active'));
            certificateForms.forEach(form => form.classList.remove('active'));
            
            // Add active class to clicked tab and corresponding form
            this.classList.add('active');
            const targetForm = document.getElementById(tabType + '-form');
            if (targetForm) {
                targetForm.classList.add('active');
            }
        });
    });

    // Form submission handlers
    const forms = [
        { id: 'clearanceForm', type: 'clearance' },
        { id: 'permitForm', type: 'permit' },
        { id: 'indigencyForm', type: 'indigency' }
    ];

    forms.forEach(formConfig => {
        const form = document.getElementById(formConfig.id);
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                submitCertificateRequest(formConfig.type, this);
            });
        }
    });

    // Handle "Other" purpose selection
    const purposeSelects = document.querySelectorAll('[name="purpose"]');
    purposeSelects.forEach(select => {
        select.addEventListener('change', function() {
            // Handle different forms' other purpose fields
            let otherPurposeDiv = null;
            
            if (this.id === 'clearance_purpose') {
                otherPurposeDiv = document.getElementById('other-purpose');
            } else if (this.id === 'permit_purpose') {
                otherPurposeDiv = document.getElementById('permit-other-purpose');
            } else if (this.id === 'indigency_purpose') {
                // Indigency form doesn't have other purpose field in current implementation
                return;
            }
            
            if (otherPurposeDiv) {
                if (this.value === 'Others') {
                    otherPurposeDiv.style.display = 'block';
                    const otherInput = otherPurposeDiv.querySelector('input');
                    if (otherInput) otherInput.required = true;
                } else {
                    otherPurposeDiv.style.display = 'none';
                    const otherInput = otherPurposeDiv.querySelector('input');
                    if (otherInput) {
                        otherInput.required = false;
                        otherInput.value = '';
                    }
                }
            }
        });
    });
});

function submitCertificateRequest(certificateType, form) {
    console.log('Submitting certificate request:', certificateType);
    
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    // Disable submit button and show loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    
    // Prepare form data
    const formData = new FormData(form);
    const requestData = {
        certificate_type: certificateType,
        purpose: formData.get('purpose')
    };

    // Attach all raw form inputs so backend can record exactly what was submitted
    const rawFormData = {};
    formData.forEach((value, key) => {
        rawFormData[key] = value;
    });
    requestData.form_data = rawFormData;
    
    // Handle "Other" purpose
    if (requestData.purpose === 'Others') {
        const otherPurpose = formData.get('other_purpose');
        if (otherPurpose) {
            requestData.purpose = otherPurpose;
        }
    }
    
    // Add certificate-specific data
    if (certificateType === 'permit') {
        requestData.business_name = formData.get('business_name');
        requestData.business_type = formData.get('business_type');
        requestData.business_address = formData.get('business_address');
        requestData.business_description = formData.get('business_description');
    } else if (certificateType === 'indigency') {
        requestData.monthly_income = formData.get('monthly_income') || '0';
    }
    
    // Submit the request
    fetch('auth/submit_certificate.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(requestData)
    })
    .then(response => {
        // Check if response is ok
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Server returned non-JSON response');
        }
        
        return response.json();
    })
    .then(data => {
        if (data.success) {
            showSuccessMessage(data, certificateType);
            form.reset();
            // Reset other purpose visibility for all forms
            const otherPurposeDivs = [
                document.getElementById('other-purpose'),
                document.getElementById('permit-other-purpose')
            ];
            otherPurposeDivs.forEach(div => {
                if (div) {
                    div.style.display = 'none';
                    const input = div.querySelector('input');
                    if (input) {
                        input.required = false;
                        input.value = '';
                    }
                }
            });
        } else {
            showErrorMessage(data.message || 'Request failed. Please try again.');
        }
    })
    .catch(error => {
        console.error('Certificate submission error:', error);
        showErrorMessage('An error occurred while submitting your request. Please try again.');
    })
    .finally(() => {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function showSuccessMessage(data, certificateType) {
    console.log('NEW SUCCESS MESSAGE FUNCTION CALLED - Updated version');
    const certificateNames = {
        'clearance': 'Barangay Clearance',
        'permit': 'Business Permit',
        'indigency': 'Certificate of Indigency'
    };
    
    const normalizedStatus = (data.status || 'pending').toLowerCase();
    const statusClass = getStatusClass(normalizedStatus);
    const statusLabel = getStatusLabel(normalizedStatus);
    const autoDeclined = Boolean(data.auto_declined);
    const declineReason = data.decline_reason ? escapeHtml(data.decline_reason) : 'Automatically declined due to active blotter involvement.';
    const headerTitle = autoDeclined ? 'Request Automatically Declined' : 'Request Submitted Successfully!';
    const headerIcon = autoDeclined ? 'fa-ban' : 'fa-check-circle';
    const notificationClass = autoDeclined ? 'success-notification auto-declined' : 'success-notification';
    const nextStepsMessage = autoDeclined
        ? `<p><i class="fas fa-ban"></i> ${declineReason} Please coordinate with the barangay office for clarification.</p>`
        : `<p><i class="fas fa-info-circle"></i> Your request has been sent to the barangay office for review. You will be notified of the decision.</p>`;
    
    // Remove any existing notifications
    const existingNotification = document.querySelector('.success-notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    const notification = `
        <div class="${notificationClass}">
            <div class="notification-header">
                <i class="fas ${headerIcon}"></i>
                <h4>${headerTitle}</h4>
                <button onclick="closeSuccessNotification()" class="notification-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="notification-body">
                <div class="request-summary">
                    <p><strong>Certificate:</strong> ${certificateNames[certificateType]}</p>
                    <p><strong>Status:</strong> <span class="${statusClass}">${statusLabel}</span></p>
                </div>
                <div class="next-steps-compact">
                    ${nextStepsMessage}
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', notification);
    
    // Auto-close after 8 seconds
    setTimeout(() => {
        closeSuccessNotification();
    }, 8000);
    
    // Reset form after successful submission
    const activeForm = document.querySelector('.certificate-form.active form');
    if (activeForm) {
        activeForm.reset();
    }
}

function showErrorMessage(message) {
    
    // Remove any existing error messages
    const existingError = document.querySelector('.error-message');
    if (existingError) {
        existingError.remove();
    }
    
    const errorDiv = `
        <div class="error-message">
            <div class="error-content">
                <i class="fas fa-exclamation-circle"></i>
                <h3>Request Failed</h3>
                <p>${message}</p>
                <button onclick="closeErrorMessage()" class="btn-close-error">Close</button>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', errorDiv);
    
    // Add click outside to close functionality
    const errorModal = document.querySelector('.error-message');
    if (errorModal) {
        errorModal.addEventListener('click', function(e) {
            if (e.target === errorModal) {
                closeErrorMessage();
            }
        });
    }
    
    // Add escape key to close
    const escapeHandler = function(e) {
        if (e.key === 'Escape') {
            closeErrorMessage();
            document.removeEventListener('keydown', escapeHandler);
        }
    };
    document.addEventListener('keydown', escapeHandler);
}

function closeSuccessNotification() {
    const notification = document.querySelector('.success-notification');
    if (notification) {
        notification.classList.add('notification-fade-out');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }
}

function closeErrorMessage() {
    const errorMessage = document.querySelector('.error-message');
    if (errorMessage) {
        errorMessage.remove();
    }
    // Remove event listeners
    document.removeEventListener('keydown', closeErrorMessage);
}

function getStatusClass(status) {
    const map = {
        'pending': 'status-pending',
        'approved': 'status-approved',
        'completed': 'status-completed',
        'declined': 'status-declined',
        'cancelled': 'status-declined'
    };
    return map[status] || 'status-pending';
}

function getStatusLabel(status) {
    const map = {
        'pending': 'Pending Review',
        'approved': 'Approved',
        'completed': 'Completed',
        'declined': 'Declined',
        'cancelled': 'Cancelled'
    };
    return map[status] || (status.charAt(0).toUpperCase() + status.slice(1));
}

function escapeHtml(value) {
    if (!value) return '';
    return value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function prefillForms() {
    const data = window.residentData;
    const nameParts = [];
    if (data.firstname) nameParts.push(data.firstname);
    if (data.middlename) nameParts.push(data.middlename);
    if (data.lastname) nameParts.push(data.lastname);
    if (data.suffix) nameParts.push(data.suffix);
    const fullName = nameParts.join(' ').trim();
    
    // Pre-fill clearance form
    const clearanceContact = document.getElementById('clearance_contact');
    const clearanceEmail = document.getElementById('clearance_email');
    const clearanceName = document.getElementById('clearance_full_name');
    if (clearanceContact && data.mobile_number) clearanceContact.value = data.mobile_number;
    if (clearanceEmail && data.email) clearanceEmail.value = data.email;
    if (clearanceName && fullName) {
        clearanceName.value = fullName;
        clearanceName.readOnly = true;
        clearanceName.classList.add('readonly-field');
    }
    
    // Pre-fill business permit form
    const permitContact = document.getElementById('permit_contact');
    const permitEmail = document.getElementById('permit_email');
    if (permitContact && data.mobile_number) permitContact.value = data.mobile_number;
    if (permitEmail && data.email) permitEmail.value = data.email;
    
    // Pre-fill indigency form
    const indigencyContact = document.getElementById('indigency_contact');
    const indigencyName = document.getElementById('indigency_full_name');
    if (indigencyContact && data.mobile_number) indigencyContact.value = data.mobile_number;
    if (indigencyName && fullName) {
        indigencyName.value = fullName;
        indigencyName.readOnly = true;
        indigencyName.classList.add('readonly-field');
    }
    
    console.log('Forms pre-filled with resident data');
}
