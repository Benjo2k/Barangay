const refreshModalBodyState = () => {
    const hasOpenModal = document.querySelector('.modal.show');
    if (hasOpenModal) {
        document.body.classList.add('modal-open');
    } else {
        document.body.classList.remove('modal-open');
    }
};

// Simple Modal JavaScript
class SimpleModal {
    constructor(modalId) {
        this.modal = document.getElementById(modalId);
        this.init();
    }

    init() {
        if (!this.modal) return;

        // Close on backdrop click
        this.modal.addEventListener('click', (e) => {
            if (e.target === this.modal) {
                this.hide();
            }
        });

        // Close on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.modal.classList.contains('show')) {
                this.hide();
            }
        });

        // Close button
        const closeBtn = this.modal.querySelector('.modal-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.hide());
        }
    }

    show() {
        this.modal.classList.add('show');
        refreshModalBodyState();
        
        // Focus first input
        const firstInput = this.modal.querySelector('input, select');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }
    }

    hide() {
        this.modal.classList.remove('show');
        refreshModalBodyState();
        
        // Reset form
        const form = this.modal.querySelector('form');
        if (form) {
            form.reset();
            this.clearErrors();
        }
    }

    clearErrors() {
        this.modal.querySelectorAll('.error-message').forEach(el => {
            el.style.display = 'none';
        });
        this.modal.querySelectorAll('.alert').forEach(el => {
            el.style.display = 'none';
        });
    }

    showAlert(message, type = 'success') {
        const alert = this.modal.querySelector(`.alert-${type}`);
        if (alert) {
            alert.textContent = message;
            alert.style.display = 'block';
        }
    }

    showErrors(errors) {
        Object.keys(errors).forEach(field => {
            const errorEl = this.modal.querySelector(`#${field}-error`);
            if (errorEl) {
                errorEl.textContent = errors[field];
                errorEl.style.display = 'block';
            }
        });
    }
}

// Global functions
window.showAddResidentModal = function() {
    const modal = new SimpleModal('addResidentModal');
    modal.show();
};

window.hideAddResidentModal = function() {
    const modal = new SimpleModal('addResidentModal');
    modal.hide();
};

window.showEditResidentModal = function() {
    const modal = new SimpleModal('editResidentModal');
    modal.show();
};

window.hideEditResidentModal = function() {
    const modal = new SimpleModal('editResidentModal');
    modal.hide();
};

window.showViewResidentModal = function() {
    const modal = new SimpleModal('viewResidentModal');
    modal.show();
};

window.hideViewResidentModal = function() {
    const modal = new SimpleModal('viewResidentModal');
    modal.hide();
};
