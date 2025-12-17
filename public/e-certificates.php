<?php
// Public Barangay Website - E-Certificates Page

// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get certificate type from URL parameter
$certificate_type = isset($_GET['type']) ? $_GET['type'] : '';

// Get resident data if logged in
$resident_data = null;
$resident_full_name = '';
$resident_contact_number = '';
$profile_completed = false;
$account_approved = false;
$missing_fields = [];

if (isset($_SESSION['resident_id'])) {
    require_once '../backend/db.php';
    require_once '../backend/models/Resident.php';
    require_once '../backend/models/UserAccount.php';
    
    try {
        $pdo = getDBConnection();
        $residentModel = new Resident($pdo);
        $userAccountModel = new UserAccount($pdo);
        
        $resident_data = $residentModel->findById($_SESSION['resident_id']);
        
        if ($resident_data) {
            $name_parts = array_filter([
                $resident_data['Firstname'] ?? '',
                $resident_data['Middlename'] ?? '',
                $resident_data['Lastname'] ?? '',
                $resident_data['Suffix'] ?? ''
            ], function($part) {
                return !empty(trim($part));
            });
            $resident_full_name = trim(implode(' ', $name_parts));
            $resident_contact_number = $resident_data['Mobile_Number'] ?? '';
            // Check profile completion - only truly required fields
            $required_fields = [
                'Civil_Status' => 'Civil Status',
                'Purok_Name' => 'Purok/Zone',
                'Citizenship' => 'Citizenship',
                'Religion' => 'Religion'
            ];
            
            $profile_completed = true;
            foreach ($required_fields as $field => $label) {
                if (empty($resident_data[$field]) || $resident_data[$field] === '' || $resident_data[$field] === null) {
                    $profile_completed = false;
                    $missing_fields[] = $label;
                }
            }
            
            // Check account approval status
            $user_account = $userAccountModel->getByResidentId($_SESSION['resident_id']);
            if ($user_account) {
                // Account must be approved and have ID verification
                $account_approved = ($user_account['status'] === 'approved') &&
                                  !empty($user_account['id_image_front_path']) && 
                                  !empty($user_account['id_image_back_path']) &&
                                  !empty($user_account['id_type']) && 
                                  !empty($user_account['id_number']);
            }
        }
    } catch (Exception $e) {
        error_log("Error fetching resident data: " . $e->getMessage());
    }
}

$page_title = "E-Certificates - Barangay Maestrang Kikay";
$additional_css = ['assets/css/certificates.css?v=' . time()];
include 'includes/header.php';
?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Barangay E-Certificates</h1>
            <p>Apply for official barangay documents online - fast, secure, and convenient</p>
        </div>
    </section>

    <?php if (isset($_SESSION['resident_id']) && !$profile_completed): ?>
    <!-- Profile Completion Required -->
    <section class="profile-completion-required">
        <div class="container">
            <div class="completion-alert">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="alert-content">
                    <h3>Complete Your Profile First</h3>
                    <p>To request e-certificates, you need to complete your profile information. Please fill in the following missing details:</p>
                    <ul class="missing-fields">
                        <?php foreach ($missing_fields as $field): ?>
                            <li><?php echo htmlspecialchars($field); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="profile.php" class="complete-profile-btn">
                        <i class="fas fa-user-edit"></i>
                        Complete Profile Now
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Certificate Selection -->
    <section class="certificate-selection">
        <div class="container">
            <div class="certificate-tabs">
                <button class="tab-btn <?php echo $certificate_type === 'clearance' || empty($certificate_type) ? 'active' : ''; ?>" 
                        data-tab="clearance">
                    <i class="fas fa-user-check"></i>
                    Barangay Clearance
                </button>
                <button class="tab-btn <?php echo $certificate_type === 'permit' ? 'active' : ''; ?>" 
                        data-tab="permit">
                    <i class="fas fa-file-contract"></i>
                    Business Permit
                </button>
                <button class="tab-btn <?php echo $certificate_type === 'indigency' ? 'active' : ''; ?>" 
                        data-tab="indigency">
                    <i class="fas fa-hands-helping"></i>
                    Certificate of Indigency
                </button>
            </div>

            <!-- Barangay Clearance Form -->
            <div class="certificate-form <?php echo $certificate_type === 'clearance' || empty($certificate_type) ? 'active' : ''; ?>" 
                 id="clearance-form">
                <div class="form-header">
                    <h2>Barangay Clearance Application</h2>
                    <p>Required for employment, business registration, and other legal purposes</p>
                </div>
                
                <?php if (!isset($_SESSION['resident_id'])): ?>
                <div class="auth-required">
                    <div class="auth-message">
                        <i class="fas fa-lock"></i>
                        <h3>Login Required</h3>
                        <p>You need to login to apply for certificates</p>
                        <div class="auth-buttons">
                            <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn-login">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </div>
                    </div>
                </div>
                <?php elseif (!$profile_completed): ?>
                <div class="profile-incomplete">
                    <div class="incomplete-message">
                        <i class="fas fa-user-edit"></i>
                        <h3>Profile Incomplete</h3>
                        <p>Please complete your profile to apply for certificates</p>
                        <a href="profile.php" class="btn-complete-profile">
                            <i class="fas fa-user-edit"></i> Complete Profile
                        </a>
                    </div>
                </div>
                <?php elseif (!$account_approved): ?>
                <div class="account-pending">
                    <div class="pending-message">
                        <i class="fas fa-clock"></i>
                        <h3>Account Verification Pending</h3>
                        <p>Your account and ID verification are pending admin approval. You cannot request certificates until your account is approved.</p>
                        <div class="status-info">
                            <?php 
                            $user_account = $userAccountModel->getByResidentId($_SESSION['resident_id']);
                            if ($user_account): 
                                if (empty($user_account['id_image_front_path']) || empty($user_account['id_image_back_path'])): ?>
                                    <div class="status-item incomplete">
                                        <i class="fas fa-times-circle"></i>
                                        <span>ID Verification: Not uploaded</span>
                                    </div>
                                    <p class="help-text">Please upload both front and back images of your ID in your profile.</p>
                                    <a href="profile.php" class="btn-upload-id">
                                        <i class="fas fa-id-card"></i> Upload ID Verification
                                    </a>
                                <?php else: ?>
                                    <div class="status-item pending">
                                        <i class="fas fa-clock"></i>
                                        <span>ID Verification: Pending Review</span>
                                    </div>
                                    <div class="status-item pending">
                                        <i class="fas fa-user-check"></i>
                                        <span>Account Status: <?php echo ucfirst($user_account['status']); ?></span>
                                    </div>
                                    <p class="help-text">Your ID verification has been submitted and is awaiting admin approval. You will be notified once approved.</p>
                                <?php endif;
                            endif; ?>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <form class="cert-form" id="clearanceForm">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="clearance_full_name">Full Name *</label>
                            <input type="text" id="clearance_full_name" name="full_name" value="<?php echo htmlspecialchars($resident_full_name); ?>" <?php echo $resident_full_name ? 'readonly' : ''; ?> required>
                        </div>
                        <div class="form-group">
                            <label for="clearance_contact">Contact Number *</label>
                            <input type="tel" id="clearance_contact" name="contact_number" value="<?php echo htmlspecialchars($resident_contact_number); ?>" <?php echo $resident_contact_number ? 'readonly' : ''; ?> required>
                        </div>
                        <div class="form-group full-width">
                            <label for="clearance_purpose">Purpose *</label>
                            <select id="clearance_purpose" name="purpose" required>
                                <option value="">Select Purpose</option>
                                <option value="Employment">Employment</option>
                                <option value="Business Registration">Business Registration</option>
                                <option value="Loan Application">Loan Application</option>
                                <option value="School Requirement">School Requirement</option>
                                <option value="Travel">Travel</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>
                        <div class="form-group full-width" id="other-purpose" style="display: none;">
                            <label for="clearance_other_purpose">Specify Other Purpose</label>
                            <input type="text" id="clearance_other_purpose" name="other_purpose">
                        </div>
                    </div>
                    
                    <div class="form-footer">
                        <div class="fee-info">
                            <small>Processing time: 1-2 business days</small>
                        </div>
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-paper-plane"></i>
                            Submit Application
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>

            <!-- Business Permit Form -->
            <div class="certificate-form <?php echo $certificate_type === 'permit' ? 'active' : ''; ?>" 
                 id="permit-form">
                <div class="form-header">
                    <h2>Business Permit Application</h2>
                    <p>Required for operating a business within the barangay</p>
                </div>
                
                <?php if (!isset($_SESSION['resident_id'])): ?>
                <div class="auth-required">
                    <div class="auth-message">
                        <i class="fas fa-lock"></i>
                        <h3>Login Required</h3>
                        <p>You need to login to apply for certificates</p>
                        <div class="auth-buttons">
                            <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn-login">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </div>
                    </div>
                </div>
                <?php elseif (!$profile_completed): ?>
                <div class="profile-incomplete">
                    <div class="incomplete-message">
                        <i class="fas fa-user-edit"></i>
                        <h3>Profile Incomplete</h3>
                        <p>Please complete your profile to apply for certificates</p>
                        <a href="profile.php" class="btn-complete-profile">
                            <i class="fas fa-user-edit"></i> Complete Profile
                        </a>
                    </div>
                </div>
                <?php elseif (!$account_approved): ?>
                <div class="account-pending">
                    <div class="pending-message">
                        <i class="fas fa-clock"></i>
                        <h3>Account Verification Pending</h3>
                        <p>Your account and ID verification are pending admin approval. You cannot request certificates until your account is approved.</p>
                        <div class="status-info">
                            <?php 
                            $user_account = $userAccountModel->getByResidentId($_SESSION['resident_id']);
                            if ($user_account): 
                                if (empty($user_account['id_image_front_path']) || empty($user_account['id_image_back_path'])): ?>
                                    <div class="status-item incomplete">
                                        <i class="fas fa-times-circle"></i>
                                        <span>ID Verification: Not uploaded</span>
                                    </div>
                                    <p class="help-text">Please upload both front and back images of your ID in your profile.</p>
                                    <a href="profile.php" class="btn-upload-id">
                                        <i class="fas fa-id-card"></i> Upload ID Verification
                                    </a>
                                <?php else: ?>
                                    <div class="status-item pending">
                                        <i class="fas fa-clock"></i>
                                        <span>ID Verification: Pending Review</span>
                                    </div>
                                    <div class="status-item pending">
                                        <i class="fas fa-user-check"></i>
                                        <span>Account Status: <?php echo ucfirst($user_account['status']); ?></span>
                                    </div>
                                    <p class="help-text">Your ID verification has been submitted and is awaiting admin approval. You will be notified once approved.</p>
                                <?php endif;
                            endif; ?>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                
                <form class="cert-form" id="permitForm">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="permit_business_name">Business Name *</label>
                            <input type="text" id="permit_business_name" name="business_name" required>
                        </div>
                        <div class="form-group">
                            <label for="permit_business_type">Business Type *</label>
                            <input type="text" id="permit_business_type" name="business_type" placeholder="Enter business type" required>
                        </div>
                        <div class="form-group full-width">
                            <label for="permit_business_address">Business Address *</label>
                            <textarea id="permit_business_address" name="business_address" rows="3" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="permit_contact">Contact Number *</label>
                            <input type="tel" id="permit_contact" name="contact_number" value="<?php echo htmlspecialchars($resident_contact_number); ?>" <?php echo $resident_contact_number ? 'readonly' : ''; ?> required>
                        </div>
                        <div class="form-group full-width">
                            <label for="permit_description">Business Description *</label>
                            <textarea id="permit_description" name="business_description" rows="4" required 
                                    placeholder="Describe the nature of your business, products/services offered"></textarea>
                        </div>
                        <div class="form-group full-width">
                            <label for="permit_purpose">Purpose *</label>
                            <select id="permit_purpose" name="purpose" required>
                                <option value="">Select Purpose</option>
                                <option value="New Business">New Business</option>
                                <option value="Business Renewal">Business Renewal</option>
                                <option value="Business Expansion">Business Expansion</option>
                                <option value="Change of Business Name">Change of Business Name</option>
                                <option value="Change of Business Location">Change of Business Location</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>
                        <div class="form-group full-width" id="permit-other-purpose" style="display: none;">
                            <label for="permit_other_purpose">Specify Other Purpose</label>
                            <input type="text" id="permit_other_purpose" name="other_purpose">
                        </div>
                    </div>
                    
                    <div class="form-footer">
                        <div class="fee-info">
                            <small>Processing time: 3-5 business days</small>
                        </div>
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-paper-plane"></i>
                            Submit Application
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>

            <!-- Certificate of Indigency Form -->
            <div class="certificate-form <?php echo $certificate_type === 'indigency' ? 'active' : ''; ?>" 
                 id="indigency-form">
                <div class="form-header">
                    <h2>Certificate of Indigency Application</h2>
                    <p>For residents who need financial assistance or support</p>
                </div>
                
                <?php if (!isset($_SESSION['resident_id'])): ?>
                <div class="auth-required">
                    <div class="auth-message">
                        <i class="fas fa-lock"></i>
                        <h3>Login Required</h3>
                        <p>You need to login to apply for certificates</p>
                        <div class="auth-buttons">
                            <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn-login">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </div>
                    </div>
                </div>
                <?php elseif (!$profile_completed): ?>
                <div class="profile-incomplete">
                    <div class="incomplete-message">
                        <i class="fas fa-user-edit"></i>
                        <h3>Profile Incomplete</h3>
                        <p>Please complete your profile to apply for certificates</p>
                        <a href="profile.php" class="btn-complete-profile">
                            <i class="fas fa-user-edit"></i> Complete Profile
                        </a>
                    </div>
                </div>
                <?php elseif (!$account_approved): ?>
                <div class="account-pending">
                    <div class="pending-message">
                        <i class="fas fa-clock"></i>
                        <h3>Account Verification Pending</h3>
                        <p>Your account and ID verification are pending admin approval. You cannot request certificates until your account is approved.</p>
                        <div class="status-info">
                            <?php 
                            $user_account = $userAccountModel->getByResidentId($_SESSION['resident_id']);
                            if ($user_account): 
                                if (empty($user_account['id_image_front_path']) || empty($user_account['id_image_back_path'])): ?>
                                    <div class="status-item incomplete">
                                        <i class="fas fa-times-circle"></i>
                                        <span>ID Verification: Not uploaded</span>
                                    </div>
                                    <p class="help-text">Please upload both front and back images of your ID in your profile.</p>
                                    <a href="profile.php" class="btn-upload-id">
                                        <i class="fas fa-id-card"></i> Upload ID Verification
                                    </a>
                                <?php else: ?>
                                    <div class="status-item pending">
                                        <i class="fas fa-clock"></i>
                                        <span>ID Verification: Pending Review</span>
                                    </div>
                                    <div class="status-item pending">
                                        <i class="fas fa-user-check"></i>
                                        <span>Account Status: <?php echo ucfirst($user_account['status']); ?></span>
                                    </div>
                                    <p class="help-text">Your ID verification has been submitted and is awaiting admin approval. You will be notified once approved.</p>
                                <?php endif;
                            endif; ?>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <form class="cert-form" id="indigencyForm">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="indigency_full_name">Full Name *</label>
                            <input type="text" id="indigency_full_name" name="full_name" value="<?php echo htmlspecialchars($resident_full_name); ?>" <?php echo $resident_full_name ? 'readonly' : ''; ?> required>
                        </div>
                        <div class="form-group">
                            <label for="indigency_contact">Contact Number *</label>
                            <input type="tel" id="indigency_contact" name="contact_number" value="<?php echo htmlspecialchars($resident_contact_number); ?>" <?php echo $resident_contact_number ? 'readonly' : ''; ?> required>
                        </div>
                        <div class="form-group full-width">
                            <label for="indigency_purpose">Purpose *</label>
                            <select id="indigency_purpose" name="purpose" required>
                                <option value="">Select Purpose</option>
                                <option value="Medical Assistance">Medical Assistance</option>
                                <option value="Educational Assistance">Educational Assistance</option>
                                <option value="Financial Aid">Financial Aid</option>
                                <option value="Social Services">Social Services</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-footer">
                        <div class="fee-info">
                            <small>Processing time: 1-2 business days</small>
                        </div>
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-paper-plane"></i>
                            Submit Application
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Requirements Section -->
    <section class="requirements-section">
        <div class="container">
            <h2>Requirements & Guidelines</h2>
            <div class="requirements-grid">
                <div class="requirement-card">
                    <h3>General Requirements</h3>
                    <ul>
                        <li>Must be a resident of Barangay Maestrang Kikay</li>
                        <li>Valid government-issued ID</li>
                    </ul>
                </div>
                <div class="requirement-card">
                    <h3>Processing Guidelines</h3>
                    <ul>
                        <li>Submit complete and accurate information</li>
                        <li>All certificates are provided free of charge</li>
                        <li>Certificates are valid for 6 months from issue date</li>
                        <li>Pick up at Barangay Hall during office hours</li>
                    </ul>
                </div>
                <div class="requirement-card">
                    <h3>Office Hours</h3>
                    <ul>
                        <li><strong>Monday - Friday:</strong> 8:00 AM - 5:00 PM</li>
                        <li><strong>Saturday:</strong> 8:00 AM - 12:00 PM</li>
                        <li><strong>Sunday:</strong> Closed</li>
                        <li><strong>Holidays:</strong> Closed</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

<?php if ($resident_data): ?>
<script>
    // Pass resident data to JavaScript
    window.residentData = {
        firstname: <?php echo json_encode($resident_data['Firstname'] ?? ''); ?>,
        middlename: <?php echo json_encode($resident_data['Middlename'] ?? ''); ?>,
        lastname: <?php echo json_encode($resident_data['Lastname'] ?? ''); ?>,
        suffix: <?php echo json_encode($resident_data['Suffix'] ?? ''); ?>,
        birthdate: <?php echo json_encode($resident_data['Birthdate'] ?? ''); ?>,
        civil_status: <?php echo json_encode($resident_data['Civil_Status'] ?? ''); ?>,
        mobile_number: <?php echo json_encode($resident_data['Mobile_Number'] ?? ''); ?>,
        email: <?php echo json_encode($resident_data['Email'] ?? ''); ?>,
        purok_name: <?php echo json_encode($resident_data['Purok_Name'] ?? ''); ?>,
        citizenship: <?php echo json_encode($resident_data['Citizenship'] ?? ''); ?>
    };
    console.log('Resident data loaded:', window.residentData);
</script>
<?php else: ?>
<script>
    console.log('No resident data available - user not logged in or data not found');
</script>
<?php endif; ?>

<?php 
$additional_js = ['assets/js/certificates.js?v=' . time()];
include 'includes/footer.php'; 
?>
