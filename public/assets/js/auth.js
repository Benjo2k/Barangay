const registerStepFields = {
    1: ['firstname', 'lastname', 'sex', 'birthdate'],
    2: ['email', 'mobile_number'],
    3: ['password', 'confirm_password'],
    4: ['id_type', 'id_number', 'id_image_front', 'id_image_back'],
    5: ['terms', 'data_consent']
};

let registerFormElement = null;
let registerFormSteps = [];
let registerProgressIndicators = [];
let registerNextBtn = null;
let registerPrevBtn = null;
let registerSubmitBtn = null;
let currentRegisterStep = 1;
let registerStepperInitialized = false;

// Authentication JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    registerFormElement = registerForm;

    // Login form validation
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            if (!validateLoginForm()) {
                e.preventDefault();
            }
        });

        // Real-time validation
        const emailInput = document.getElementById('email');
        const mobileInput = document.getElementById('mobile');
        const birthdateInput = document.getElementById('birthdate');

        if (emailInput) {
            emailInput.addEventListener('blur', validateEmail);
            emailInput.addEventListener('input', clearError);
        }

        if (mobileInput) {
            mobileInput.addEventListener('blur', validateMobile);
            mobileInput.addEventListener('input', clearError);
        }

        if (birthdateInput) {
            birthdateInput.addEventListener('blur', validateBirthdate);
            birthdateInput.addEventListener('input', clearError);
        }
    }

    // Registration form validation
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            if (!validateRegisterForm()) {
                e.preventDefault();
            }
        });

        // Real-time validation for registration
        const fields = [
            'firstname', 'lastname', 'sex', 'birthdate', 
            'email', 'mobile_number', 'password', 'confirm_password',
            'id_type', 'id_number', 'id_image_front', 'id_image_back',
            'terms', 'data_consent'
        ];

        fields.forEach(fieldName => {
            const field = document.getElementById(fieldName);
            if (field) {
                if (field.type === 'checkbox') {
                    field.addEventListener('change', function() {
                        validateField(fieldName);
                    });
                } else if (field.type === 'file') {
                    field.addEventListener('change', function() {
                        validateField(fieldName);
                    });
                } else {
                    field.addEventListener('blur', function() {
                        validateField(fieldName);
                    });
                    field.addEventListener('input', function() {
                        clearFieldError(fieldName);
                    });
                }
            }
        });

        // Format mobile number input
        const mobileRegInput = document.getElementById('mobile_number');
        if (mobileRegInput) {
            mobileRegInput.addEventListener('input', formatMobileNumber);
        }

        initializeRegisterStepper();
    }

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
        setupImageUpload(fileUploadAreaFront, fileInputFront, imagePreviewFront, previewImgFront, 'front');
    }

    // Setup back image upload
    if (fileUploadAreaBack && fileInputBack) {
        setupImageUpload(fileUploadAreaBack, fileInputBack, imagePreviewBack, previewImgBack, 'back');
    }

    function setupImageUpload(uploadArea, fileInput, preview, previewImg, type) {
        // Click to upload
        uploadArea.addEventListener('click', function() {
            fileInput.click();
        });

        // Drag and drop
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            uploadArea.style.backgroundColor = '#f0f8ff';
        });

        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            uploadArea.style.backgroundColor = '';
        });

        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            uploadArea.style.backgroundColor = '';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                handleFileSelect(files[0], uploadArea, preview, previewImg, type);
            }
        });

        // File input change
        fileInput.addEventListener('change', function(e) {
            if (e.target.files.length > 0) {
                handleFileSelect(e.target.files[0], uploadArea, preview, previewImg, type);
            }
        });
    }

    function handleFileSelect(file, uploadArea, preview, previewImg, type) {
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
            if (previewImg && preview) {
                previewImg.src = e.target.result;
                preview.style.display = 'block';
                uploadArea.style.display = 'none';
                const fieldName = type === 'front' ? 'id_image_front' : 'id_image_back';
                clearFieldError(fieldName);
            }
        };
        reader.readAsDataURL(file);
    }
});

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

function initializeRegisterStepper() {
    if (!registerFormElement || registerStepperInitialized) {
        return;
    }

    registerFormSteps = Array.from(registerFormElement.querySelectorAll('.form-step'));
    registerProgressIndicators = Array.from(document.querySelectorAll('.registration-progress .progress-step'));
    registerNextBtn = document.getElementById('nextStepBtn');
    registerPrevBtn = document.getElementById('prevStepBtn');
    registerSubmitBtn = document.getElementById('submitRegisterBtn');

    if (!registerFormSteps.length || !registerProgressIndicators.length || !registerNextBtn || !registerPrevBtn || !registerSubmitBtn) {
        return;
    }

    registerFormElement.classList.add('has-stepper');
    registerFormElement.dataset.currentStep = currentRegisterStep;
    registerStepperInitialized = true;

    registerNextBtn.addEventListener('click', function() {
        if (!validateRegisterStep(currentRegisterStep)) {
            return;
        }

        if (currentRegisterStep < registerFormSteps.length) {
            currentRegisterStep += 1;
            showRegisterStep(currentRegisterStep);
        }
    });

    registerPrevBtn.addEventListener('click', function() {
        if (currentRegisterStep > 1) {
            currentRegisterStep -= 1;
            showRegisterStep(currentRegisterStep);
        }
    });

    showRegisterStep(currentRegisterStep);
}

function validateRegisterStep(step) {
    const fields = registerStepFields[step] || [];
    let isValid = true;

    fields.forEach(fieldName => {
        if (!validateField(fieldName)) {
            isValid = false;
        }
    });

    return isValid;
}

function showRegisterStep(step) {
    if (!registerFormSteps.length) return;

    registerFormSteps.forEach(stepEl => {
        const stepNumber = parseInt(stepEl.dataset.step, 10);
        stepEl.classList.toggle('active', stepNumber === step);
    });

    registerProgressIndicators.forEach(progressEl => {
        const stepNumber = parseInt(progressEl.dataset.step, 10);
        progressEl.classList.toggle('active', stepNumber === step);
        progressEl.classList.toggle('completed', stepNumber < step);
    });

    if (registerPrevBtn) {
        registerPrevBtn.disabled = step === 1;
    }

    if (registerNextBtn) {
        registerNextBtn.classList.toggle('hidden', step === registerFormSteps.length);
    }

    if (registerSubmitBtn) {
        registerSubmitBtn.classList.toggle('hidden', step !== registerFormSteps.length);
    }

    registerFormElement.dataset.currentStep = step;
    const formCard = document.querySelector('.register-card');
    if (formCard) {
        formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Login form validation
function validateLoginForm() {
    let isValid = true;

    const emailField = document.getElementById('email');
    const allowUsername = emailField && emailField.dataset.allowUsername === 'true';

    if (allowUsername) {
        if (!validateLoginIdentifier()) isValid = false;
    } else {
        if (!validateEmail()) isValid = false;
    }

    if (!validateMobile()) isValid = false;
    if (!validateBirthdate()) isValid = false;

    return isValid;
}

// Registration form validation
function validateRegisterForm() {
    let isValid = true;

    // Required fields
    const requiredFields = [
        'firstname', 'lastname', 'sex', 'birthdate', 
        'email', 'mobile_number', 'password', 'confirm_password',
        'id_type', 'id_number', 'id_image_front', 'id_image_back'
    ];

    requiredFields.forEach(fieldName => {
        if (!validateField(fieldName)) {
            isValid = false;
        }
    });

    // Validate checkboxes
    if (!validateField('terms')) isValid = false;
    if (!validateField('data_consent')) isValid = false;

    return isValid;
}

// Individual field validation
function validateField(fieldName) {
    const field = document.getElementById(fieldName);
    const errorElement = document.getElementById(fieldName + 'Error');
    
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

        case 'password':
            if (!field.value) {
                errorMessage = 'Password is required';
                isValid = false;
            } else if (field.value.length < 8) {
                errorMessage = 'Password must be at least 8 characters long';
                isValid = false;
            }
            break;

        case 'confirm_password':
            const passwordField = document.getElementById('password');
            if (!field.value) {
                errorMessage = 'Please confirm your password';
                isValid = false;
            } else if (passwordField && field.value !== passwordField.value) {
                errorMessage = 'Passwords do not match';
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

        case 'email':
            if (!field.value.trim()) {
                errorMessage = 'Email is required';
                isValid = false;
            } else if (!isValidEmail(field.value.trim())) {
                errorMessage = 'Please enter a valid email address';
                isValid = false;
            }
            break;

        case 'mobile_number':
            if (!field.value.trim()) {
                errorMessage = 'Mobile number is required';
                isValid = false;
            } else if (!isValidMobileNumber(field.value.trim())) {
                errorMessage = 'Please enter a valid Philippine mobile number (09XXXXXXXXX)';
                isValid = false;
            }
            break;

        case 'terms':
        case 'data_consent':
            if (!field.checked) {
                errorMessage = 'You must agree to continue';
                isValid = false;
            }
            break;

        case 'id_type':
            if (!field.value) {
                errorMessage = 'Please select an ID type';
                isValid = false;
            }
            break;

        case 'id_number':
            if (!field.value.trim()) {
                errorMessage = 'ID number is required';
                isValid = false;
            } else if (field.value.trim().length < 5) {
                errorMessage = 'ID number must be at least 5 characters';
                isValid = false;
            }
            break;

        case 'id_image_front':
        case 'id_image_back':
            const files = field.files;
            if (!files || files.length === 0) {
                errorMessage = 'Please upload an image';
                isValid = false;
            } else {
                const allowedFileTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                const maxSize = 5 * 1024 * 1024;
                const file = files[0];
                if (!allowedFileTypes.includes(file.type)) {
                    errorMessage = 'Only JPG, JPEG, or PNG files are allowed';
                    isValid = false;
                } else if (file.size > maxSize) {
                    errorMessage = 'File must be smaller than 5MB';
                    isValid = false;
                }
            }
            break;
    }

    // Update UI
    if (errorElement) {
        errorElement.textContent = errorMessage;
    }

    const formGroup = field.closest('.form-group');
    if (formGroup) {
        formGroup.classList.remove('has-error', 'has-success');
        if (!isValid) {
            formGroup.classList.add('has-error');
        } else if (field.value.trim() || field.type === 'checkbox') {
            formGroup.classList.add('has-success');
        }
    }

    return isValid;
}

// Email validation for login
function validateEmail() {
    const email = document.getElementById('email');
    const errorElement = document.getElementById('emailError');
    const allowUsername = email && email.dataset.allowUsername === 'true';
    
    if (!email) return true;

    let isValid = true;
    let errorMessage = '';

    if (!email.value.trim()) {
        errorMessage = allowUsername ? 'Email or username is required' : 'Email is required';
        isValid = false;
    } else if (!allowUsername && !isValidEmail(email.value.trim())) {
        errorMessage = 'Please enter a valid email address';
        isValid = false;
    } else if (allowUsername) {
        const value = email.value.trim();
        const looksLikeEmail = isValidEmail(value);
        const looksLikeUsername = value.length >= 3;
        if (!looksLikeEmail && !looksLikeUsername) {
            errorMessage = 'Enter a valid email or username';
            isValid = false;
        }
    }

    if (errorElement) {
        errorElement.textContent = errorMessage;
    }

    updateFieldState(email, isValid);
    return isValid;
}

function validateLoginIdentifier() {
    const field = document.getElementById('email');
    const errorElement = document.getElementById('emailError');
    if (!field) return true;

    let isValid = true;
    let errorMessage = '';
    const value = field.value.trim();

    if (!value) {
        errorMessage = 'Email or username is required';
        isValid = false;
    } else if (value.length < 3) {
        errorMessage = 'Enter at least 3 characters';
        isValid = false;
    }

    if (errorElement) {
        errorElement.textContent = errorMessage;
    }

    updateFieldState(field, isValid);
    return isValid;
}

// Mobile validation for login
function validateMobile() {
    const mobile = document.getElementById('mobile');
    const errorElement = document.getElementById('mobileError');
    
    if (!mobile) return true;

    let isValid = true;
    let errorMessage = '';

    if (!mobile.value.trim()) {
        errorMessage = 'Mobile number is required';
        isValid = false;
    } else if (!isValidMobileNumber(mobile.value.trim())) {
        errorMessage = 'Please enter a valid Philippine mobile number';
        isValid = false;
    }

    if (errorElement) {
        errorElement.textContent = errorMessage;
    }

    updateFieldState(mobile, isValid);
    return isValid;
}

// Birthdate validation for login
function validateBirthdate() {
    const birthdate = document.getElementById('birthdate');
    const errorElement = document.getElementById('birthdateError');
    
    if (!birthdate) return true;

    let isValid = true;
    let errorMessage = '';

    if (!birthdate.value) {
        errorMessage = 'Birthdate is required for verification';
        isValid = false;
    } else {
        const birthDate = new Date(birthdate.value);
        const today = new Date();
        
        if (birthDate > today) {
            errorMessage = 'Birthdate cannot be in the future';
            isValid = false;
        }
    }

    if (errorElement) {
        errorElement.textContent = errorMessage;
    }

    updateFieldState(birthdate, isValid);
    return isValid;
}

// Helper functions
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function isValidMobileNumber(mobile) {
    // Philippine mobile number format: 09XXXXXXXXX (11 digits starting with 09)
    const mobileRegex = /^09\d{9}$/;
    return mobileRegex.test(mobile.replace(/\s+/g, ''));
}

function formatMobileNumber(e) {
    let value = e.target.value.replace(/\D/g, '');
    
    // Ensure it starts with 09
    if (value.length > 0 && !value.startsWith('09')) {
        if (value.startsWith('9')) {
            value = '0' + value;
        } else if (!value.startsWith('0')) {
            value = '09' + value;
        }
    }
    
    // Limit to 11 digits
    if (value.length > 11) {
        value = value.substring(0, 11);
    }
    
    e.target.value = value;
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

function clearError(e) {
    const fieldName = e.target.name || e.target.id;
    clearFieldError(fieldName);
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

// Form submission with loading state
function setFormLoading(form, isLoading) {
    const submitBtn = form.querySelector('.auth-btn');
    if (submitBtn) {
        if (isLoading) {
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
        } else {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }
    }
}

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
