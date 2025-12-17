<?php
session_start();

// If user is already logged in, redirect to homepage
if (isset($_SESSION['resident_id'])) {
    header('Location: index.php');
    exit();
}

$error_message = '';
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
?>
<?php
$page_title = "Register - Barangay Maestrang Kikay";
$additional_css = ['assets/css/auth.css'];
include 'includes/header.php';
?>

    <!-- Registration Form -->
    <div class="auth-container">
        <div class="auth-card register-card">
            <div class="auth-header">
                <h2><i class="fas fa-user-plus"></i> Resident Registration</h2>
                <p>Register to access barangay services and apply for certificates</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form class="auth-form register-form" action="auth/resident_register.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>" method="POST" id="registerForm" data-total-steps="5" enctype="multipart/form-data">
                <div class="registration-progress">
                    <div class="progress-step active" data-step="1">
                        <div class="progress-step-circle">1</div>
                        <div class="progress-step-label">Basic Info</div>
                    </div>
                    <div class="progress-step" data-step="2">
                        <div class="progress-step-circle">2</div>
                        <div class="progress-step-label">Contact</div>
                    </div>
                    <div class="progress-step" data-step="3">
                        <div class="progress-step-circle">3</div>
                        <div class="progress-step-label">Security</div>
                    </div>
                    <div class="progress-step" data-step="4">
                        <div class="progress-step-circle">4</div>
                        <div class="progress-step-label">ID Verification</div>
                    </div>
                    <div class="progress-step" data-step="5">
                        <div class="progress-step-circle">5</div>
                        <div class="progress-step-label">Agreements</div>
                    </div>
                </div>

                <div class="form-steps">
                    <!-- Basic Information -->
                    <div class="form-step active" data-step="1">
                        <div class="form-section">
                            <h3><i class="fas fa-user"></i> Basic Information</h3>
                            <p class="form-description">You can complete your full profile after registration to access all services.</p>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="firstname">First Name *</label>
                                    <input type="text" id="firstname" name="firstname" autocomplete="given-name" required>
                                    <span class="error-message" id="firstnameError"></span>
                                </div>
                                <div class="form-group">
                                    <label for="lastname">Last Name *</label>
                                    <input type="text" id="lastname" name="lastname" autocomplete="family-name" required>
                                    <span class="error-message" id="lastnameError"></span>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="sex">Sex *</label>
                                    <select id="sex" name="sex" required>
                                        <option value="">Select Sex</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                    <span class="error-message" id="sexError"></span>
                                </div>
                                <div class="form-group">
                                    <label for="birthdate">Birthdate *</label>
                                    <input type="date" id="birthdate" name="birthdate" required>
                                    <span class="error-message" id="birthdateError"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information -->
                    <div class="form-step" data-step="2">
                        <div class="form-section">
                            <h3><i class="fas fa-address-book"></i> Contact Information</h3>
                            
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" autocomplete="email" required>
                                <span class="error-message" id="emailError"></span>
                            </div>

                            <div class="form-group">
                                <label for="mobile_number">Mobile Number *</label>
                                <input type="tel" id="mobile_number" name="mobile_number" autocomplete="tel" placeholder="09XXXXXXXXX" required>
                                <span class="error-message" id="mobileError"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Account Security -->
                    <div class="form-step" data-step="3">
                        <div class="form-section">
                            <h3><i class="fas fa-lock"></i> Account Security</h3>
                            
                            <div class="form-group">
                                <label for="password">Password *</label>
                                <input type="password" id="password" name="password" autocomplete="new-password" required minlength="8">
                                <small class="form-help">Password must be at least 8 characters long</small>
                                <span class="error-message" id="passwordError"></span>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Confirm Password *</label>
                                <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
                                <span class="error-message" id="confirmPasswordError"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Terms and Conditions -->
                    <div class="form-step" data-step="4">
                        <div class="form-section">
                            <h3><i class="fas fa-id-card"></i> ID Verification</h3>
                            <p class="form-description">Upload a valid government-issued ID so the barangay admin can verify your identity before approving your account.</p>

                            <div class="form-row id-row">
                                <div class="form-group">
                                    <label for="id_type">ID Type *</label>
                                    <select id="id_type" name="id_type" required>
                                        <option value="">Select ID Type</option>
                                        <option value="national_id">National ID (PhilID)</option>
                                        <option value="sss">SSS ID</option>
                                        <option value="gsis">GSIS ID</option>
                                        <option value="postal_id">Postal ID</option>
                                        <option value="voters_id">Voter's ID</option>
                                        <option value="tin_id">TIN ID</option>
                                        <option value="drivers_license">Driver's License</option>
                                        <option value="passport">Passport</option>
                                        <option value="other">Other Government ID</option>
                                    </select>
                                    <span class="error-message" id="id_typeError"></span>
                                </div>
                                <div class="form-group">
                                    <label for="id_number">ID Number *</label>
                                    <input type="text" id="id_number" name="id_number" placeholder="Enter the ID number" required>
                                    <span class="error-message" id="id_numberError"></span>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="id_image_front">Upload ID Front *</label>
                                    <div class="file-upload-area" id="fileUploadAreaFront">
                                        <input type="file" id="id_image_front" name="id_image_front" accept="image/png,image/jpeg,image/jpg" required>
                                        <div class="upload-content">
                                            <i class="fas fa-upload"></i>
                                            <p>Click to upload ID Front or drag and drop</p>
                                            <small>Accepted formats: JPG, JPEG, PNG (max 5MB)</small>
                                        </div>
                                    </div>
                                    <div class="image-preview" id="imagePreviewFront" style="display: none;">
                                        <img id="previewImgFront" src="#" alt="ID Front Preview">
                                        <button type="button" class="btn-small" onclick="removeImage('front')">Remove</button>
                                    </div>
                                    <span class="error-message" id="id_image_frontError"></span>
                                </div>

                                <div class="form-group">
                                    <label for="id_image_back">Upload ID Back *</label>
                                    <div class="file-upload-area" id="fileUploadAreaBack">
                                        <input type="file" id="id_image_back" name="id_image_back" accept="image/png,image/jpeg,image/jpg" required>
                                        <div class="upload-content">
                                            <i class="fas fa-upload"></i>
                                            <p>Click to upload ID Back or drag and drop</p>
                                            <small>Accepted formats: JPG, JPEG, PNG (max 5MB)</small>
                                        </div>
                                    </div>
                                    <div class="image-preview" id="imagePreviewBack" style="display: none;">
                                        <img id="previewImgBack" src="#" alt="ID Back Preview">
                                        <button type="button" class="btn-small" onclick="removeImage('back')">Remove</button>
                                    </div>
                                    <span class="error-message" id="id_image_backError"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Terms and Conditions -->
                    <div class="form-step" data-step="5">
                        <div class="form-section">
                            <h3><i class="fas fa-file-signature"></i> Agreements</h3>
                            <div class="form-group checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="terms" name="terms" required>
                                    <span class="checkmark"></span>
                                    I agree to the <a href="#" target="_blank">Terms and Conditions</a> and <a href="#" target="_blank">Privacy Policy</a>
                                </label>
                                <span class="error-message" id="termsError"></span>
                            </div>

                            <div class="form-group checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="data_consent" name="data_consent" required>
                                    <span class="checkmark"></span>
                                    I consent to the collection and processing of my personal data for barangay services
                                </label>
                                <span class="error-message" id="dataConsentError"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="step-navigation">
                    <button type="button" class="step-btn prev" id="prevStepBtn" disabled>
                        <i class="fas fa-arrow-left"></i>
                        Previous
                    </button>
                    <button type="button" class="step-btn next" id="nextStepBtn">
                        Next
                        <i class="fas fa-arrow-right"></i>
                    </button>
                    <button type="submit" class="auth-btn step-submit hidden" id="submitRegisterBtn">
                        <i class="fas fa-user-plus"></i>
                        Register Account
                    </button>
                </div>
            </form>

            <div class="auth-footer">
                <p>Already have an account? <a href="login.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>" class="login-link">Login here</a></p>
            </div>

        </div>
    </div>

    <script src="assets/js/public-script.js"></script>
    <script src="assets/js/auth.js"></script>
    <script src="assets/js/name-formatter.js"></script>
</body>
</html>
