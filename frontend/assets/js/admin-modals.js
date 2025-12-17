/**
 * Custom Modal System for Admin Panel
 * Replaces browser alerts, confirms, and prompts with modern modals
 */

class AdminModals {
    constructor() {
        this.createToastContainer();
    }

    // Create toast container if it doesn't exist
    createToastContainer() {
        if (!document.querySelector('.toast-container')) {
            const container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
    }

    // Show toast notification
    showToast(type, title, message, duration = 5000) {
        const container = document.querySelector('.toast-container');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        
        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle'
        };

        toast.innerHTML = `
            <i class="toast-icon ${icons[type]}"></i>
            <div class="toast-content">
                <div class="toast-title">${title}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        `;

        container.appendChild(toast);
        
        // Trigger animation
        setTimeout(() => toast.classList.add('show'), 100);
        
        // Auto remove
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, duration);

        return toast;
    }

    // Show modal
    showModal(type, title, message, buttons = [], inputConfig = null) {
        return new Promise((resolve) => {
            // Remove existing modal
            const existingModal = document.querySelector('.custom-modal-overlay');
            if (existingModal) {
                existingModal.remove();
            }

            const overlay = document.createElement('div');
            overlay.className = 'custom-modal-overlay';

            const icons = {
                success: 'fas fa-check-circle',
                error: 'fas fa-exclamation-circle',
                warning: 'fas fa-exclamation-triangle',
                info: 'fas fa-info-circle',
                confirm: 'fas fa-question-circle'
            };

            let inputHTML = '';
            if (inputConfig) {
                if (inputConfig.type === 'textarea') {
                    inputHTML = `<textarea class="custom-modal-textarea" placeholder="${inputConfig.placeholder || ''}" id="modalInput">${inputConfig.value || ''}</textarea>`;
                } else {
                    inputHTML = `<input type="${inputConfig.type || 'text'}" class="custom-modal-input" placeholder="${inputConfig.placeholder || ''}" value="${inputConfig.value || ''}" id="modalInput">`;
                }
            }

            let buttonsHTML = '';
            if (buttons.length === 0) {
                buttonsHTML = '<button class="custom-modal-btn custom-modal-btn-primary" onclick="adminModals.closeModal(true)">OK</button>';
            } else {
                buttonsHTML = buttons.map(btn => 
                    `<button class="custom-modal-btn custom-modal-btn-${btn.type}" onclick="adminModals.closeModal(${btn.value})">${btn.text}</button>`
                ).join('');
            }

            overlay.innerHTML = `
                <div class="custom-modal">
                    <div class="custom-modal-header ${type}">
                        <i class="${icons[type]}"></i>
                        <h3 class="custom-modal-title">${title}</h3>
                    </div>
                    <div class="custom-modal-body">
                        <p>${message}</p>
                        ${inputHTML}
                    </div>
                    <div class="custom-modal-footer">
                        ${buttonsHTML}
                    </div>
                </div>
            `;

            document.body.appendChild(overlay);
            
            // Show modal with animation
            setTimeout(() => overlay.classList.add('show'), 10);

            // Focus input if exists
            if (inputConfig) {
                setTimeout(() => {
                    const input = document.getElementById('modalInput');
                    if (input) {
                        input.focus();
                        if (inputConfig.selectAll) {
                            input.select();
                        }
                    }
                }, 100);
            }

            // Store resolve function
            this.currentResolve = resolve;

            // Close on overlay click
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) {
                    this.closeModal(false);
                }
            });

            // Close on escape key
            const escapeHandler = (e) => {
                if (e.key === 'Escape') {
                    this.closeModal(false);
                    document.removeEventListener('keydown', escapeHandler);
                }
            };
            document.addEventListener('keydown', escapeHandler);
        });
    }

    // Close modal
    closeModal(result) {
        const overlay = document.querySelector('.custom-modal-overlay');
        if (overlay) {
            const input = document.getElementById('modalInput');
            let finalResult = result;
            
            if (input && result !== false) {
                finalResult = input.value;
            }

            overlay.classList.remove('show');
            setTimeout(() => overlay.remove(), 300);
            
            if (this.currentResolve) {
                this.currentResolve(finalResult);
                this.currentResolve = null;
            }
        }
    }

    // Replacement functions for browser dialogs
    alert(message, title = 'Notice') {
        return this.showModal('info', title, message);
    }

    success(message, title = 'Success') {
        return this.showModal('success', title, message);
    }

    error(message, title = 'Error') {
        return this.showModal('error', title, message);
    }

    warning(message, title = 'Warning') {
        return this.showModal('warning', title, message);
    }

    confirm(message, title = 'Confirm Action') {
        return this.showModal('confirm', title, message, [
            { text: 'Cancel', type: 'secondary', value: false },
            { text: 'Confirm', type: 'primary', value: true }
        ]);
    }

    confirmDelete(itemName = 'this item') {
        return this.showModal('warning', 'Confirm Delete', `Are you sure you want to delete ${itemName}? This action cannot be undone.`, [
            { text: 'Cancel', type: 'secondary', value: false },
            { text: 'Delete', type: 'danger', value: true }
        ]);
    }

    prompt(message, defaultValue = '', title = 'Input Required', placeholder = 'Enter value...') {
        return this.showModal('info', title, message, [
            { text: 'Cancel', type: 'secondary', value: false },
            { text: 'OK', type: 'primary', value: true }
        ], {
            type: 'text',
            value: defaultValue,
            placeholder: placeholder,
            selectAll: true
        });
    }

    promptTextarea(message, defaultValue = '', title = 'Input Required') {
        return this.showModal('info', title, message, [
            { text: 'Cancel', type: 'secondary', value: false },
            { text: 'OK', type: 'primary', value: true }
        ], {
            type: 'textarea',
            value: defaultValue,
            placeholder: 'Enter your text...'
        });
    }

    // Quick toast methods
    toastSuccess(message, title = 'Success') {
        return this.showToast('success', title, message);
    }

    toastError(message, title = 'Error') {
        return this.showToast('error', title, message);
    }

    toastWarning(message, title = 'Warning') {
        return this.showToast('warning', title, message);
    }

    toastInfo(message, title = 'Info') {
        return this.showToast('info', title, message);
    }
}

// Create global instance
const adminModals = new AdminModals();

// Override browser dialogs (optional - can be enabled per page)
function enableModalOverrides() {
    window.alert = (message) => adminModals.alert(message);
    window.confirm = (message) => adminModals.confirm(message);
    window.prompt = (message, defaultValue) => adminModals.prompt(message, defaultValue);
}

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AdminModals;
}
