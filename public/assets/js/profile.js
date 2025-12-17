// Profile Page JavaScript
document.addEventListener('DOMContentLoaded', function() {
    console.log('Profile.js loaded');
    
    // Tab switching functionality
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    const setActiveTab = (tabType) => {
        const btn = document.querySelector(`.tab-btn[data-tab="${tabType}"]`);
        const content = document.getElementById(`${tabType}-tab`);
        if (!btn || !content) {
            return;
        }

        tabBtns.forEach(tab => tab.classList.remove('active'));
        tabContents.forEach(contentEl => contentEl.classList.remove('active'));
        btn.classList.add('active');
        content.classList.add('active');
    };

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabType = this.getAttribute('data-tab');
            setActiveTab(tabType);
        });
    });

    const handleHashChange = () => {
        const hash = window.location.hash.replace('#', '');
        if (hash === 'personal' || hash === 'contact' || hash === 'settings') {
            setActiveTab(hash);
        }
    };

    handleHashChange();
    window.addEventListener('hashchange', handleHashChange);

    // Debug: Check if elements exist
    console.log('Checking for upload elements...');
    console.log('fileUploadAreaFront:', document.getElementById('fileUploadAreaFront'));
    console.log('id_image_front:', document.getElementById('id_image_front'));
    console.log('imagePreviewFront:', document.getElementById('imagePreviewFront'));
    console.log('previewImgFront:', document.getElementById('previewImgFront'));

    // File upload handling for front and back images
    const fileUploadAreaFront = document.getElementById('fileUploadAreaFront');
    const fileInputFront = document.getElementById('id_image_front');
    const imagePreviewFront = document.getElementById('imagePreviewFront');
    const previewImgFront = document.getElementById('previewImgFront');

    const fileUploadAreaBack = document.getElementById('fileUploadAreaBack');
    const fileInputBack = document.getElementById('id_image_back');
    const imagePreviewBack = document.getElementById('imagePreviewBack');
    const previewImgBack = document.getElementById('previewImgBack');

    // Setup front image upload
    if (fileUploadAreaFront && fileInputFront) {
        console.log('Setting up front image upload');
        setupImageUpload(fileUploadAreaFront, fileInputFront, imagePreviewFront, previewImgFront, 'front');
    } else {
        console.log('Front image upload elements not found');
        console.log('fileUploadAreaFront exists:', !!fileUploadAreaFront);
        console.log('fileInputFront exists:', !!fileInputFront);
    }

    // Setup back image upload
    if (fileUploadAreaBack && fileInputBack) {
        console.log('Setting up back image upload');
        setupImageUpload(fileUploadAreaBack, fileInputBack, imagePreviewBack, previewImgBack, 'back');
    } else {
        console.log('Back image upload elements not found');
        console.log('fileUploadAreaBack exists:', !!fileUploadAreaBack);
        console.log('fileInputBack exists:', !!fileInputBack);
    }

    function setupImageUpload(uploadArea, fileInput, preview, previewImg, type) {
        console.log(`Setting up ${type} image upload`);
        
        // Click to upload
        uploadArea.addEventListener('click', function(e) {
            // If the user actually clicked the invisible file input, let the browser handle it
            if (e.target === fileInput) {
                console.log(`${type} file input clicked directly`);
                return;
            }
            
            console.log(`${type} upload area clicked`);
            try {
                fileInput.click();
                console.log(`File input click() called successfully for ${type}`);
            } catch (error) {
                console.error(`Error calling fileInput.click() for ${type}:`, error);
            }
        });

        // Drag and drop
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                console.log(`File dropped for ${type}:`, files[0].name);
                // Set the file to the input
                const dt = new DataTransfer();
                dt.items.add(files[0]);
                fileInput.files = dt.files;
                
                handleFileSelect(files[0], uploadArea, preview, previewImg, type);
            }
        });

        // File input change
        fileInput.addEventListener('change', function(e) {
            console.log(`${type} file input changed`);
            if (e.target.files.length > 0) {
                console.log(`File selected for ${type}:`, e.target.files[0].name);
                handleFileSelect(e.target.files[0], uploadArea, preview, previewImg, type);
            }
        });
    }

    function handleFileSelect(file, uploadArea, preview, previewImg, type) {
        console.log(`Handling file select for ${type}:`, file.name, file.type, file.size);
        
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!allowedTypes.includes(file.type)) {
            alert(`Please select a JPG, JPEG, or PNG image file for ID ${type}.`);
            return;
        }

        // Validate file size (5MB)
        const maxSize = 5 * 1024 * 1024;
        if (file.size > maxSize) {
            alert(`File size must be less than 5MB for ID ${type}.`);
            return;
        }

        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
            console.log(`File loaded for ${type}, showing preview`);
            if (previewImg && preview) {
                previewImg.src = e.target.result;
                preview.style.display = 'block';
                uploadArea.style.display = 'none';
            } else {
                console.log('Preview elements not found:', {previewImg: !!previewImg, preview: !!preview});
            }
        };
        reader.readAsDataURL(file);
    }

    // Form validation
    const personalForm = document.getElementById('personalForm');
    const contactForm = document.getElementById('contactForm');

    if (personalForm) {
        personalForm.addEventListener('submit', function(e) {
            if (!validatePersonalForm()) {
                e.preventDefault();
            }
        });

        // Real-time validation
        const fields = ['firstname', 'lastname', 'sex', 'birthdate', 'civil_status'];
        fields.forEach(fieldName => {
            const field = document.getElementById(fieldName);
            if (field) {
                field.addEventListener('blur', function() {
                    validateField(fieldName);
                });
                field.addEventListener('input', function() {
                    clearFieldError(fieldName);
                });
            }
        });
    }

    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            if (!validateContactForm()) {
                e.preventDefault();
            }
        });

        // Real-time validation for contact form
        const emailField = document.getElementById('email');
        const mobileField = document.getElementById('mobile_number');
        const idTypeField = document.getElementById('id_type');
        const idNumberField = document.getElementById('id_number');

        if (emailField) {
            emailField.addEventListener('blur', validateEmail);
            emailField.addEventListener('input', clearEmailError);
        }

        if (mobileField) {
            mobileField.addEventListener('blur', validateMobile);
            mobileField.addEventListener('input', function() {
                formatMobileNumber(this);
                clearMobileError();
            });
        }

        // ID type / number formatting & validation
        if (idTypeField && idNumberField) {
            // Apply initial formatting rules based on current value
            applyIdNumberFormat(idTypeField.value, idNumberField);

            idTypeField.addEventListener('change', function() {
                // Clear value when switching type to avoid mixed formats
                idNumberField.value = '';
                clearIdNumberError();
                applyIdNumberFormat(this.value, idNumberField);
            });

            idNumberField.addEventListener('input', function() {
                formatIdNumber(idTypeField.value, this);
                clearIdNumberError();
            });

            idNumberField.addEventListener('blur', function() {
                validateIdNumber(idTypeField.value, this);
            });
        }
    }
});

// Personal form validation
function validatePersonalForm() {
    let isValid = true;
    
    const requiredFields = ['firstname', 'lastname', 'sex', 'birthdate', 'civil_status'];
    
    requiredFields.forEach(fieldName => {
        if (!validateField(fieldName)) {
            isValid = false;
        }
    });
    
    return isValid;
}

// Contact form validation
function validateContactForm() {
    let isValid = true;
    
    if (!validateEmail()) isValid = false;
    if (!validateMobile()) isValid = false;
    
    // Validate ID number when ID verification fields are present
    const idTypeField = document.getElementById('id_type');
    const idNumberField = document.getElementById('id_number');
    if (idTypeField && idNumberField && idTypeField.value) {
        if (!validateIdNumber(idTypeField.value, idNumberField)) {
            isValid = false;
        }
    }
    
    return isValid;
}

// Individual field validation
function validateField(fieldName) {
    const field = document.getElementById(fieldName);
    if (!field) return true;

    let isValid = true;
    let errorMessage = '';

    switch (fieldName) {
        case 'firstname':
        case 'lastname':
            if (!field.value.trim()) {
                errorMessage = 'This field is required';
                isValid = false;
            } else if (field.value.trim().length < 2) {
                errorMessage = 'Must be at least 2 characters';
                isValid = false;
            } else if (!/^[a-zA-Z\s\-'\.]+$/.test(field.value.trim())) {
                errorMessage = 'Only letters, spaces, hyphens, and apostrophes allowed';
                isValid = false;
            }
            break;

        case 'sex':
        case 'civil_status':
            if (!field.value) {
                errorMessage = 'Please select an option';
                isValid = false;
            }
            break;

        case 'birthdate':
            if (!field.value) {
                errorMessage = 'Birthdate is required';
                isValid = false;
            } else {
                const birthDate = new Date(field.value);
                const today = new Date();
                const age = today.getFullYear() - birthDate.getFullYear();
                
                if (birthDate > today) {
                    errorMessage = 'Birthdate cannot be in the future';
                    isValid = false;
                } else if (age < 0 || age > 120) {
                    errorMessage = 'Please enter a valid birthdate';
                    isValid = false;
                }
            }
            break;
    }

    // Update UI
    const errorElement = document.getElementById(fieldName + 'Error');
    if (errorElement) {
        errorElement.textContent = errorMessage;
    }

    updateFieldState(field, isValid);
    return isValid;
}

// Email validation
function validateEmail() {
    const email = document.getElementById('email');
    if (!email) return true;

    let isValid = true;
    let errorMessage = '';

    if (!email.value.trim()) {
        errorMessage = 'Email is required';
        isValid = false;
    } else if (!isValidEmail(email.value.trim())) {
        errorMessage = 'Please enter a valid email address';
        isValid = false;
    }

    const errorElement = document.getElementById('emailError');
    if (errorElement) {
        errorElement.textContent = errorMessage;
    }

    updateFieldState(email, isValid);
    return isValid;
}

// Mobile validation
function validateMobile() {
    const mobile = document.getElementById('mobile_number');
    if (!mobile) return true;

    let isValid = true;
    let errorMessage = '';

    if (!mobile.value.trim()) {
        errorMessage = 'Mobile number is required';
        isValid = false;
    } else if (!isValidMobileNumber(mobile.value.trim())) {
        errorMessage = 'Please enter a valid Philippine mobile number (09XXXXXXXXX)';
        isValid = false;
    }

    const errorElement = document.getElementById('mobileError');
    if (errorElement) {
        errorElement.textContent = errorMessage;
    }

    updateFieldState(mobile, isValid);
    return isValid;
}

// Helper functions
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function isValidMobileNumber(mobile) {
    const mobileRegex = /^09\d{9}$/;
    return mobileRegex.test(mobile.replace(/\s+/g, ''));
}

function formatMobileNumber(field) {
    let value = field.value.replace(/\D/g, '');
    
    if (value.length > 0 && !value.startsWith('09')) {
        if (value.startsWith('9')) {
            value = '0' + value;
        } else if (!value.startsWith('0')) {
            value = '09' + value;
        }
    }
    
    if (value.length > 11) {
        value = value.substring(0, 11);
    }
    
    field.value = value;
}

// ID number formatting & validation helpers
// Rules are intentionally a bit flexible but guide users toward common PH ID formats
const ID_TYPE_RULES = {
    passport: {
        type: 'alnum',
        min: 7,
        max: 9,
        placeholder: 'Passport number'
    },
    drivers_license: {
        type: 'alnum',
        min: 5,
        max: 15,
        placeholder: "Driver's License number"
    },
    national_id: {
        type: 'digits',
        min: 12,
        max: 16,
        groups: [4, 4, 4, 4], // Allow PSN formats shown as XXXX-XXXX-XXXX or XXXX-XXXX-XXXX-XXXX
        placeholder: 'XXXX-XXXX-XXXX-XXXX'
    },
    sss: {
        type: 'digits',
        min: 10,
        max: 10,
        groups: [2, 7, 1], // XX-XXXXXXX-X
        placeholder: 'XX-XXXXXXX-X'
    },
    gsis: {
        type: 'digits',
        min: 11,
        max: 11,
        placeholder: '11-digit GSIS ID'
    },
    postal_id: {
        type: 'alnum',
        min: 5,
        max: 15,
        placeholder: 'Postal ID number'
    },
    voters_id: {
        type: 'alnum',
        min: 12,
        max: 16,
        groups: [4, 4, 4, 4],
        placeholder: 'XXXX-XXXX-XXXX-XXXX'
    },
    tin_id: {
        type: 'digits',
        min: 9,
        max: 12,
        groups: [3, 3, 3, 3], // XXX-XXX-XXX-XXX (12-digit TIN), shorter values still allowed
        placeholder: 'XXX-XXX-XXX-XXX'
    },
    other: {
        type: 'alnum',
        min: 5,
        max: 25,
        placeholder: 'Enter ID number'
    }
};

function applyIdNumberFormat(idType, field) {
    const rule = ID_TYPE_RULES[idType] || ID_TYPE_RULES.other;

    if (rule.placeholder) {
        field.placeholder = rule.placeholder;
    }

    // Approximate max length including hyphens when using groups
    if (rule.groups && Array.isArray(rule.groups)) {
        const digitCount = rule.groups.reduce((sum, n) => sum + n, 0);
        const dashCount = rule.groups.length - 1;
        field.maxLength = digitCount + dashCount;
    } else if (rule.max) {
        field.maxLength = rule.max;
    } else {
        field.removeAttribute('maxLength');
    }
}

function formatIdNumber(idType, field) {
    const rule = ID_TYPE_RULES[idType] || ID_TYPE_RULES.other;
    let raw = field.value || '';

    if (rule.type === 'digits') {
        raw = raw.replace(/\D/g, '');
    } else {
        raw = raw.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
    }

    // Enforce max raw length
    if (rule.max && raw.length > rule.max) {
        raw = raw.substring(0, rule.max);
    }

    let formatted = raw;
    if (rule.groups && Array.isArray(rule.groups)) {
        const parts = [];
        let index = 0;
        rule.groups.forEach(size => {
            if (index < raw.length) {
                parts.push(raw.substring(index, index + size));
                index += size;
            }
        });
        formatted = parts.join('-');
    }

    field.value = formatted;
}

function validateIdNumber(idType, field) {
    const rule = ID_TYPE_RULES[idType] || ID_TYPE_RULES.other;
    let raw = field.value || '';

    if (rule.type === 'digits') {
        raw = raw.replace(/\D/g, '');
    } else {
        raw = raw.replace(/[^a-zA-Z0-9]/g, '');
    }

    let isValid = true;
    let errorMessage = '';

    if (!raw) {
        errorMessage = 'ID number is required';
        isValid = false;
    } else if (rule.min && raw.length < rule.min) {
        errorMessage = `ID number looks too short for the selected ID type`;
        isValid = false;
    }

    const errorElement = document.getElementById('idNumberError');
    if (errorElement) {
        errorElement.textContent = errorMessage;
    }

    updateFieldState(field, isValid);
    return isValid;
}

function clearIdNumberError() {
    const errorElement = document.getElementById('idNumberError');
    if (errorElement) {
        errorElement.textContent = '';
    }

    const field = document.getElementById('id_number');
    if (field) {
        const formGroup = field.closest('.form-group');
        if (formGroup) {
            formGroup.classList.remove('has-error');
        }
    }
}

function updateFieldState(field, isValid) {
    const formGroup = field.closest('.form-group');
    if (formGroup) {
        formGroup.classList.remove('has-error', 'has-success');
        if (!isValid) {
            formGroup.classList.add('has-error');
        } else if (field.value.trim()) {
            formGroup.classList.add('has-success');
        }
    }
}

function clearFieldError(fieldName) {
    const errorElement = document.getElementById(fieldName + 'Error');
    if (errorElement) {
        errorElement.textContent = '';
    }
    
    const field = document.getElementById(fieldName);
    if (field) {
        const formGroup = field.closest('.form-group');
        if (formGroup) {
            formGroup.classList.remove('has-error');
        }
    }
}

function clearEmailError() {
    clearFieldError('email');
}

function clearMobileError() {
    clearFieldError('mobile_number');
}

// Create user account for residents who don't have one
async function createUserAccount() {
    const createBtn = document.querySelector('button[onclick="createUserAccount()"]');
    const originalText = createBtn.innerHTML;
    
    // Disable button and show loading
    createBtn.disabled = true;
    createBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
    
    try {
        const response = await fetch('auth/create_user_account.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            showMessage(
                `User account created successfully!<br><br>
                <strong>Temporary Password:</strong> ${data.temp_password}<br>
                <small>Please save this password for future logins.</small>`, 
                'success'
            );
            
            // Reload page after 3 seconds to show updated UI
            setTimeout(() => {
                location.reload();
            }, 3000);
        } else {
            showMessage(data.message || 'Failed to create user account.', 'error');
            createBtn.disabled = false;
            createBtn.innerHTML = originalText;
        }
    } catch (error) {
        console.error('Error creating user account:', error);
        showMessage('An error occurred. Please try again later.', 'error');
        createBtn.disabled = false;
        createBtn.innerHTML = originalText;
    }
}

function showMessage(message, type) {
    // Remove any existing message
    const existingMessage = document.querySelector('.profile-message');
    if (existingMessage) {
        existingMessage.remove();
    }
    
    // Create new message
    const messageDiv = document.createElement('div');
    messageDiv.className = `profile-message ${type}`;
    
    let icon = '';
    switch (type) {
        case 'success':
            icon = '<i class="fas fa-check-circle"></i>';
            break;
        case 'error':
            icon = '<i class="fas fa-exclamation-circle"></i>';
            break;
        case 'info':
            icon = '<i class="fas fa-info-circle"></i>';
            break;
    }
    
    messageDiv.innerHTML = `${icon} ${message}`;
    
    // Insert at the top of the profile content
    const profileContent = document.querySelector('.profile-content');
    if (profileContent) {
        profileContent.insertBefore(messageDiv, profileContent.firstChild);
        
        // Auto-hide after 10 seconds
        setTimeout(() => {
            messageDiv.style.opacity = '0';
            setTimeout(() => {
                messageDiv.remove();
            }, 300);
        }, 10000);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    if (typeof handlePublicOccupationChange === 'function') {
        handlePublicOccupationChange();
    }
});

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });
});

// Handle occupation selection change for public profile
function handlePublicOccupationChange() {
    const occupationSelect = document.getElementById('occupation');
    const customOccupationGroup = document.getElementById('customOccupationPublicGroup');
    const customOccupation = document.getElementById('customOccupationPublic');
    
    if (!occupationSelect) {
        return;
    }
    
    if (customOccupationGroup) {
        if (occupationSelect.value === 'Others') {
            customOccupationGroup.style.display = 'block';
            customOccupationGroup.classList.add('show');
        } else {
            customOccupationGroup.style.display = 'none';
            customOccupationGroup.classList.remove('show');
            if (customOccupation) {
                customOccupation.value = '';
            }
        }
    }
    
    toggleBusinessField(occupationSelect);
}

function shouldShowBusinessField(occupationValue) {
    if (!occupationValue) {
        return false;
    }
    const normalizedValue = occupationValue.toLowerCase();
    return normalizedValue === 'business owner' || normalizedValue === 'self-employed';
}

function toggleBusinessField(occupationSelect) {
    const businessRow = document.getElementById('businessNameRow');
    const businessInputs = [
        document.getElementById('business_name'),
        document.getElementById('business_type'),
        document.getElementById('business_address'),
        document.getElementById('business_description')
    ];
    
    if (!businessRow || !occupationSelect) {
        return;
    }
    
    const shouldShow = shouldShowBusinessField(occupationSelect.value);
    businessRow.style.display = shouldShow ? 'block' : 'none';
    
    if (!shouldShow) {
        businessInputs.forEach(input => {
            if (input) {
                input.value = '';
            }
        });
    }
}


// Global function for removing images
function removeImage(type) {
    if (type === 'front') {
        const fileInput = document.getElementById('id_image_front');
        const imagePreview = document.getElementById('imagePreviewFront');
        const fileUploadArea = document.getElementById('fileUploadAreaFront');
        
        if (fileInput) fileInput.value = '';
        if (imagePreview) imagePreview.style.display = 'none';
        if (fileUploadArea) fileUploadArea.style.display = 'block';
    } else if (type === 'back') {
        const fileInput = document.getElementById('id_image_back');
        const imagePreview = document.getElementById('imagePreviewBack');
        const fileUploadArea = document.getElementById('fileUploadAreaBack');
        
        if (fileInput) fileInput.value = '';
        if (imagePreview) imagePreview.style.display = 'none';
        if (fileUploadArea) fileUploadArea.style.display = 'block';
    } else {
        // Legacy support for single image
        const fileInput = document.getElementById('id_image');
        const imagePreview = document.getElementById('imagePreview');
        const fileUploadArea = document.getElementById('fileUploadArea');
        
        if (fileInput) fileInput.value = '';
        if (imagePreview) imagePreview.style.display = 'none';
        if (fileUploadArea) fileUploadArea.style.display = 'block';
    }
}
