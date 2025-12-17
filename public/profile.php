<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['resident_id'])) {
    header('Location: login.php');
    exit();
}

// Get resident data
require_once '../backend/db.php';
require_once '../backend/models/Resident.php';
require_once '../backend/models/UserAccount.php';

$resident_data = null;
$user_account_data = null;
$contact_locked = false;
$has_uploaded_ids = false;
$verification_status = '';
$profile_completion = 0;
$missing_fields = [];
$error_message = '';
$success_message = '';
$business_name_value = '';
$business_type_value = '';
$business_address_value = '';
$business_description_value = '';

// Helper to display a user-friendly label for stored ID type codes
function getReadableIdType($code) {
    $map = [
        'passport' => 'Passport',
        'drivers_license' => "Driver's License",
        'national_id' => 'National ID (PhilID)',
        'sss' => 'SSS ID',
        'gsis' => 'GSIS ID',
        'postal_id' => 'Postal ID',
        'voters_id' => "Voter's ID",
        'tin_id' => 'TIN ID',
        'other' => 'Other Government ID',
    ];

    if (isset($map[$code])) {
        return $map[$code];
    }

    // Fallback: replace underscores and capitalize words
    $label = str_replace('_', ' ', (string)$code);
    return ucwords($label);
}

if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

try {
    $pdo = getDBConnection();
    $residentModel = new Resident($pdo);
    $userAccountModel = new UserAccount($pdo);
    
    $resident_data = $residentModel->findById($_SESSION['resident_id']);
    
    // Try to get user account data, but don't fail if it doesn't exist
    try {
        $user_account_data = $userAccountModel->getByResidentId($_SESSION['resident_id']);
        if ($user_account_data) {
            $verification_status = strtolower($user_account_data['status']);
            $has_uploaded_ids =
                !empty($user_account_data['id_image_front_path']) &&
                !empty($user_account_data['id_image_back_path']) &&
                !empty($user_account_data['id_type']) &&
                !empty($user_account_data['id_number']);
            $is_verification_approved = $verification_status === 'approved' && $has_uploaded_ids;
            if ($is_verification_approved) {
                $contact_locked = true;
            }
        }
    } catch (Exception $e) {
        error_log("User account data not found for resident ID: " . $_SESSION['resident_id']);
        $user_account_data = null;
    }
    
    // Handle case where resident data was deleted but user account still exists
    if (!$resident_data) {
        // Check if user account still exists (resident_id might be NULL now)
        if (isset($_SESSION['user_account_id'])) {
            $user_account_data = $userAccountModel->getById($_SESSION['user_account_id']);
            if ($user_account_data) {
                // Show message that resident data was removed but account is still active
                $_SESSION['info_message'] = 'Your resident information has been removed from the system, but your account remains active. Please contact the barangay office for assistance.';
                $resident_data_deleted = true;
            } else {
                $_SESSION['error_message'] = 'Account not found. Please login again.';
                header('Location: login.php');
                exit();
            }
        } else {
            $_SESSION['error_message'] = 'Resident data not found. Please login again.';
            header('Location: login.php');
            exit();
        }
    } else {
        $resident_data_deleted = false;
        $business_name_value = trim($resident_data['Business_Name'] ?? '');
        $business_type_value = trim($resident_data['Business_Type'] ?? '');
        $business_address_value = trim($resident_data['Business_Address'] ?? '');
        $business_description_value = trim($resident_data['Business_Description'] ?? '');
    }
    
    // Calculate profile completion - required fields + ID verification
    $required_fields = [
        'Citizenship' => 'Citizenship',
        'Religion' => 'Religion',
        'Civil_Status' => 'Civil Status',
        'Educational_Attainment' => 'Educational Attainment',
        'Purok_Name' => 'Purok/Zone'
    ];
    
    // Check ID verification status
    $id_verification_complete = $has_uploaded_ids && $verification_status === 'approved';
    
    // Optional fields that don't affect completion percentage
    $optional_fields = ['Middlename', 'Suffix', 'Voter_Status']; // Voter_Status has default value
    
    $completed_fields = 0;
    $total_fields = count($required_fields) + 1; // +1 for ID verification
    
    foreach ($required_fields as $field => $label) {
        if (!empty($resident_data[$field]) && $resident_data[$field] !== '' && $resident_data[$field] !== null) {
            $completed_fields++;
        } else {
            $missing_fields[] = $label;
        }
    }
    
    // Add ID verification to completion
    if ($id_verification_complete) {
        $completed_fields++;
    } else {
        $missing_fields[] = 'ID Verification';
    }
    
    // Voter_Status is always considered complete since it has a default value
    // No need to check it for completion percentage
    
    $profile_completion = ($completed_fields / $total_fields) * 100;
    
} catch (Exception $e) {
    error_log("Error fetching resident data: " . $e->getMessage());
    $error_message = 'Error loading profile data';
}
?>

<?php
$page_title = "My Profile - Barangay Maestrang Kikay";
$additional_css = ['assets/css/auth.css', 'assets/css/profile.css'];
include 'includes/header.php';
?>

    <!-- Profile Content -->
    <div class="profile-container">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="profile-info">
                <div class="profile-name-section">
                    <h2><?php 
                        require_once '../backend/utils/name_formatter.php';
                        $firstName = capitalizeNames($resident_data['Firstname']);
                        $middleName = $resident_data['Middlename'] ? capitalizeNames($resident_data['Middlename']) . ' ' : '';
                        $lastName = capitalizeNames($resident_data['Lastname']);
                        $suffix = $resident_data['Suffix'] ? ' ' . capitalizeNames($resident_data['Suffix']) : '';
                        echo htmlspecialchars($firstName . ' ' . $middleName . $lastName . $suffix);
                    ?></h2>
                    <div class="profile-completion-inline">
                        <span class="completion-percentage"><?php echo round($profile_completion); ?>%</span>
                        <div class="progress-bar-inline">
                            <div class="progress-fill" style="width: <?php echo $profile_completion; ?>%"></div>
                        </div>
                    </div>
                </div>
                <p><?php echo htmlspecialchars($resident_data['Email']); ?></p>
                <span class="status-badge <?php echo strtolower($resident_data['Status']); ?>">
                    <?php echo htmlspecialchars($resident_data['Status']); ?>
                </span>
            </div>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($profile_completion < 100): ?>
            <div class="completion-message">
                <p><i class="fas fa-info-circle"></i> Complete your profile to access all services including e-certificate requests.</p>
                <?php if (!empty($missing_fields)): ?>
                    <p><strong>Missing information:</strong> <?php echo implode(', ', $missing_fields); ?></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="completion-message success">
                <p><i class="fas fa-check-circle"></i> Your profile is complete! You can now request e-certificates and access all services.</p>
            </div>
        <?php endif; ?>

            <div class="profile-tabs">
                <button class="tab-btn active" data-tab="personal">
                    <i class="fas fa-user"></i> Personal Information
                </button>
                <button class="tab-btn" data-tab="contact">
                    <i class="fas fa-address-book"></i> Contact Information
                </button>
                <button class="tab-btn" data-tab="settings">
                    <i class="fas fa-cog"></i> Settings
                </button>
            </div>

            <!-- Personal Information Tab -->
            <div class="tab-content active" id="personal-tab">
                <form class="profile-form" action="auth/update_profile.php" method="POST" id="personalForm">
                    <input type="hidden" name="tab" value="personal">
                    
                    <div class="form-section">
                        <h3><i class="fas fa-user"></i> Personal Details</h3>
                        
                        <div class="form-row four-columns">
                            <div class="form-group">
                                <label for="firstname">First Name *</label>
                                <input type="text" id="firstname" name="firstname" value="<?php echo htmlspecialchars($resident_data['Firstname']); ?>" readonly style="background: #f8f9fa; cursor: not-allowed;">
                                <small class="help-text"><i class="fas fa-lock"></i> Name cannot be changed after registration</small>
                            </div>
                            <div class="form-group">
                                <label for="middlename">Middle Name</label>
                                <input type="text" id="middlename" name="middlename" value="<?php echo htmlspecialchars($resident_data['Middlename'] ?? ''); ?>" readonly style="background: #f8f9fa; cursor: not-allowed;">
                                <small class="help-text"><i class="fas fa-lock"></i> Name cannot be changed after registration</small>
                            </div>
                            <div class="form-group">
                                <label for="lastname">Last Name *</label>
                                <input type="text" id="lastname" name="lastname" value="<?php echo htmlspecialchars($resident_data['Lastname']); ?>" readonly style="background: #f8f9fa; cursor: not-allowed;">
                                <small class="help-text"><i class="fas fa-lock"></i> Name cannot be changed after registration</small>
                            </div>
                            <div class="form-group">
                                <label for="suffix">Suffix</label>
                                <input type="text" id="suffix" name="suffix" value="<?php echo htmlspecialchars($resident_data['Suffix'] ?? ''); ?>" readonly style="background: #f8f9fa; cursor: not-allowed;">
                                <small class="help-text"><i class="fas fa-lock"></i> Name cannot be changed after registration</small>
                            </div>
                        </div>

                        <div class="form-row four-columns">
                            <div class="form-group">
                                <label for="sex">Sex *</label>
                                <input type="text" id="sex" name="sex" value="<?php echo htmlspecialchars($resident_data['Sex']); ?>" readonly style="background: #f8f9fa; cursor: not-allowed;">
                                <small class="help-text"><i class="fas fa-lock"></i> Sex cannot be changed after registration</small>
                            </div>
                            <div class="form-group">
                                <label for="birthdate">Birthdate *</label>
                                <input type="text" id="birthdate" name="birthdate" value="<?php echo date('F j, Y', strtotime($resident_data['Birthdate'])); ?>" readonly style="background: #f8f9fa; cursor: not-allowed;">
                                <small class="help-text"><i class="fas fa-lock"></i> Birthdate cannot be changed after registration</small>
                            </div>
                            <div class="form-group">
                                <label for="citizenship">Citizenship</label>
                                <input type="text" id="citizenship" name="citizenship" value="<?php echo htmlspecialchars($resident_data['Citizenship'] ?? 'Filipino'); ?>">
                                <span class="error-message" id="citizenshipError"></span>
                            </div>
                            <div class="form-group">
                                <label for="religion">Religion</label>
                                <input type="text" id="religion" name="religion" value="<?php echo htmlspecialchars($resident_data['Religion'] ?? ''); ?>">
                                <span class="error-message" id="religionError"></span>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="civil_status">Civil Status *</label>
                                <select id="civil_status" name="civil_status" required>
                                    <option value="">Select Civil Status</option>
                                    <option value="Single" <?php echo ($resident_data['Civil_Status'] == 'Single') ? 'selected' : ''; ?>>Single</option>
                                    <option value="Married" <?php echo ($resident_data['Civil_Status'] == 'Married') ? 'selected' : ''; ?>>Married</option>
                                    <option value="Widowed" <?php echo ($resident_data['Civil_Status'] == 'Widowed') ? 'selected' : ''; ?>>Widowed</option>
                                    <option value="Separated" <?php echo ($resident_data['Civil_Status'] == 'Separated') ? 'selected' : ''; ?>>Separated</option>
                                    <option value="Divorced" <?php echo ($resident_data['Civil_Status'] == 'Divorced') ? 'selected' : ''; ?>>Divorced</option>
                                </select>
                                <span class="error-message" id="civil_statusError"></span>
                            </div>
                            <div class="form-group">
                                <label for="educational_attainment">Educational Attainment</label>
                                <select id="educational_attainment" name="educational_attainment">
                                    <option value="">Select Educational Attainment</option>
                                    <option value="No Formal Education" <?php echo (isset($resident_data['Educational_Attainment']) && $resident_data['Educational_Attainment'] == 'No Formal Education') ? 'selected' : ''; ?>>No Formal Education</option>
                                    <option value="Elementary Level (Not Completed)" <?php echo (isset($resident_data['Educational_Attainment']) && $resident_data['Educational_Attainment'] == 'Elementary Level (Not Completed)') ? 'selected' : ''; ?>>Elementary Level (Not Completed)</option>
                                    <option value="Elementary Graduate" <?php echo (isset($resident_data['Educational_Attainment']) && $resident_data['Educational_Attainment'] == 'Elementary Graduate') ? 'selected' : ''; ?>>Elementary Graduate</option>
                                    <option value="High School Level" <?php echo (isset($resident_data['Educational_Attainment']) && $resident_data['Educational_Attainment'] == 'High School Level') ? 'selected' : ''; ?>>High School Level</option>
                                    <option value="High School Graduate" <?php echo (isset($resident_data['Educational_Attainment']) && $resident_data['Educational_Attainment'] == 'High School Graduate') ? 'selected' : ''; ?>>High School Graduate</option>
                                    <option value="Senior High School Graduate" <?php echo (isset($resident_data['Educational_Attainment']) && $resident_data['Educational_Attainment'] == 'Senior High School Graduate') ? 'selected' : ''; ?>>Senior High School Graduate</option>
                                    <option value="College Level" <?php echo (isset($resident_data['Educational_Attainment']) && $resident_data['Educational_Attainment'] == 'College Level') ? 'selected' : ''; ?>>College Level</option>
                                    <option value="College Graduate" <?php echo (isset($resident_data['Educational_Attainment']) && $resident_data['Educational_Attainment'] == 'College Graduate') ? 'selected' : ''; ?>>College Graduate</option>
                                    <option value="Postgraduate" <?php echo (isset($resident_data['Educational_Attainment']) && $resident_data['Educational_Attainment'] == 'Postgraduate') ? 'selected' : ''; ?>>Postgraduate</option>
                                </select>
                                <span class="error-message" id="educational_attainmentError"></span>
                            </div>
                            <div class="form-group">
                                <label for="occupation">Occupation (Optional)</label>
                                <select id="occupation" name="occupation" onchange="handlePublicOccupationChange()">
                                    <option value="Not Specified" <?php echo (!isset($resident_data['Occupation']) || $resident_data['Occupation'] == 'Not Specified' || $resident_data['Occupation'] == '') ? 'selected' : ''; ?>>Not Specified</option>
                                    <option value="Farmer" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Farmer') ? 'selected' : ''; ?>>Farmer</option>
                                    <option value="Teacher" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Teacher') ? 'selected' : ''; ?>>Teacher</option>
                                    <option value="Driver" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Driver') ? 'selected' : ''; ?>>Driver</option>
                                    <option value="Vendor" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Vendor') ? 'selected' : ''; ?>>Vendor</option>
                                    <option value="Construction Worker" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Construction Worker') ? 'selected' : ''; ?>>Construction Worker</option>
                                    <option value="Government Employee" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Government Employee') ? 'selected' : ''; ?>>Government Employee</option>
                                    <option value="Student" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Student') ? 'selected' : ''; ?>>Student</option>
                                    <option value="Housewife" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Housewife') ? 'selected' : ''; ?>>Housewife</option>
                                    <option value="Retired" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Retired') ? 'selected' : ''; ?>>Retired</option>
                                    <option value="Self-Employed" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Self-Employed') ? 'selected' : ''; ?>>Self-Employed</option>
                                    <option value="Business Owner" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Business Owner') ? 'selected' : ''; ?>>Business Owner</option>
                                    <option value="Healthcare Worker" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Healthcare Worker') ? 'selected' : ''; ?>>Healthcare Worker</option>
                                    <option value="Security Guard" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Security Guard') ? 'selected' : ''; ?>>Security Guard</option>
                                    <option value="Mechanic" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Mechanic') ? 'selected' : ''; ?>>Mechanic</option>
                                    <option value="Electrician" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Electrician') ? 'selected' : ''; ?>>Electrician</option>
                                    <option value="Carpenter" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Carpenter') ? 'selected' : ''; ?>>Carpenter</option>
                                    <option value="Nurse" <?php echo (isset($resident_data['Occupation']) && $resident_data['Occupation'] == 'Nurse') ? 'selected' : ''; ?>>Nurse</option>
                                    <option value="Others" <?php echo (isset($resident_data['Occupation']) && !in_array($resident_data['Occupation'], ['Not Specified', 'Farmer', 'Teacher', 'Driver', 'Vendor', 'Construction Worker', 'Government Employee', 'Student', 'Housewife', 'Retired', 'Self-Employed', 'Healthcare Worker', 'Security Guard', 'Mechanic', 'Electrician', 'Carpenter', 'Nurse']) && $resident_data['Occupation'] != '') ? 'selected' : ''; ?>>Others</option>
                                </select>
                                <span class="error-message" id="occupationError"></span>
                            </div>
                        </div>

                        <?php
                            $showBusinessField = isset($resident_data['Occupation']) && in_array(
                                $resident_data['Occupation'],
                                ['Business Owner', 'Self-Employed'],
                                true
                            );
                        ?>
                        <div class="business-fields-group" id="businessNameRow" style="display: <?php echo $showBusinessField ? 'block' : 'none'; ?>;">
                            <div class="form-row two-columns">
                                <div class="form-group">
                                    <label for="business_name">Business Name</label>
                                    <input type="text" id="business_name" name="business_name" maxlength="255" placeholder="e.g., Aquino Sari-sari Store" value="<?php echo htmlspecialchars($business_name_value); ?>">
                                    <small class="form-text">Provide the registered or commonly known name of your business.</small>
                                </div>
                                <div class="form-group">
                                    <label for="business_type">Business Type</label>
                                    <input type="text" id="business_type" name="business_type" maxlength="255" placeholder="e.g., Retail, Food Stall" value="<?php echo htmlspecialchars($business_type_value); ?>">
                                    <small class="form-text">Describe the category or nature of the business.</small>
                                </div>
                            </div>
                            <div class="form-row two-columns">
                                <div class="form-group">
                                    <label for="business_address">Business Address</label>
                                    <input type="text" id="business_address" name="business_address" maxlength="255" placeholder="e.g., Purok 3, Barangay Maestrang Kikay" value="<?php echo htmlspecialchars($business_address_value); ?>">
                                    <small class="form-text">Enter the complete location where your business operates.</small>
                                </div>
                                <div class="form-group">
                                    <label for="business_description">Business Description</label>
                                    <textarea id="business_description" name="business_description" rows="3" maxlength="500" placeholder="Briefly describe the products or services you offer."><?php echo htmlspecialchars($business_description_value); ?></textarea>
                                    <small class="form-text">Share a short summary of your offerings or operations.</small>
                                </div>
                            </div>
                        </div>

                        <div class="form-row equal-compact">
                            <div class="form-group" id="customOccupationPublicGroup" style="display: <?php echo (isset($resident_data['Occupation']) && !in_array($resident_data['Occupation'], ['Not Specified', 'Farmer', 'Teacher', 'Driver', 'Vendor', 'Construction Worker', 'Government Employee', 'Student', 'Housewife', 'Retired', 'Self-Employed', 'Business Owner', 'Healthcare Worker', 'Security Guard', 'Mechanic', 'Electrician', 'Carpenter', 'Nurse']) && $resident_data['Occupation'] != '') ? 'block' : 'none'; ?>;">
                                <label for="customOccupationPublic">Custom Occupation</label>
                                <input type="text" id="customOccupationPublic" name="customOccupationPublic" placeholder="Enter your occupation" value="<?php echo (isset($resident_data['Occupation']) && !in_array($resident_data['Occupation'], ['Not Specified', 'Farmer', 'Teacher', 'Driver', 'Vendor', 'Construction Worker', 'Government Employee', 'Student', 'Housewife', 'Retired', 'Self-Employed', 'Business Owner', 'Healthcare Worker', 'Security Guard', 'Mechanic', 'Electrician', 'Carpenter', 'Nurse']) && $resident_data['Occupation'] != '') ? htmlspecialchars($resident_data['Occupation']) : ''; ?>">
                                <span class="error-message" id="customOccupationPublicError"></span>
                            </div>
                            <div class="form-group compact-column">
                                <label for="voter_status">Voter Status</label>
                                <select id="voter_status" name="voter_status">
                                    <option value="No" <?php echo ($resident_data['Voter_Status'] == 'No') ? 'selected' : ''; ?>>No</option>
                                    <option value="Yes" <?php echo ($resident_data['Voter_Status'] == 'Yes') ? 'selected' : ''; ?>>Yes</option>
                                </select>
                                <span class="error-message" id="voter_statusError"></span>
                            </div>
                            <div class="form-group compact-column">
                                <label for="purok_name">Purok/Zone</label>
                                <select id="purok_name" name="purok_name">
                                    <option value="">Select Purok</option>
                                    <option value="1" <?php echo ($resident_data['Purok_Name'] == '1' || $resident_data['Purok_Name'] == 'Purok 1') ? 'selected' : ''; ?>>1</option>
                                    <option value="2" <?php echo ($resident_data['Purok_Name'] == '2' || $resident_data['Purok_Name'] == 'Purok 2') ? 'selected' : ''; ?>>2</option>
                                    <option value="3" <?php echo ($resident_data['Purok_Name'] == '3' || $resident_data['Purok_Name'] == 'Purok 3') ? 'selected' : ''; ?>>3</option>
                                    <option value="4" <?php echo ($resident_data['Purok_Name'] == '4' || $resident_data['Purok_Name'] == 'Purok 4') ? 'selected' : ''; ?>>4</option>
                                    <option value="5" <?php echo ($resident_data['Purok_Name'] == '5' || $resident_data['Purok_Name'] == 'Purok 5') ? 'selected' : ''; ?>>5</option>
                                    <option value="6" <?php echo ($resident_data['Purok_Name'] == '6' || $resident_data['Purok_Name'] == 'Purok 6') ? 'selected' : ''; ?>>6</option>
                                    <option value="7" <?php echo ($resident_data['Purok_Name'] == '7' || $resident_data['Purok_Name'] == 'Purok 7') ? 'selected' : ''; ?>>7</option>
                                </select>
                                <span class="error-message" id="purok_nameError"></span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="auth-btn">
                        <i class="fas fa-save"></i> Update Personal Information
                    </button>
                </form>
            </div>

            <!-- Contact Information Tab -->
            <div class="tab-content" id="contact-tab">
                <form class="profile-form" action="auth/update_profile.php" method="POST" enctype="multipart/form-data" id="contactForm">
                    <input type="hidden" name="tab" value="contact">
                    
                    <div class="form-section">
                        <h3><i class="fas fa-address-book"></i> Contact Details</h3>
                        
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($resident_data['Email']); ?>" <?php echo $contact_locked ? 'readonly class="locked-field"' : 'required'; ?>>
                            <span class="error-message" id="emailError"></span>
                        </div>

                        <div class="form-group">
                            <label for="mobile_number">Mobile Number *</label>
                            <input type="tel" id="mobile_number" name="mobile_number" value="<?php echo htmlspecialchars($resident_data['Mobile_Number']); ?>" placeholder="09XXXXXXXXX" <?php echo $contact_locked ? 'readonly class="locked-field"' : 'required'; ?>>
                            <span class="error-message" id="mobileError"></span>
                        </div>
                        <?php if ($contact_locked): ?>
                            <p class="locked-note"><i class="fas fa-lock"></i> Contact details are locked because your ID verification is already approved. Contact the barangay admin if you need to update them.</p>
                        <?php endif; ?>
                    </div>

                    <!-- ID Verification Section -->
                    <div class="form-section">
                        <h3><i class="fas fa-id-card"></i> ID Verification</h3>
                        <p class="form-description">Upload a valid government-issued ID for account verification. This is required to access all barangay services.</p>

                        <?php if ($verification_status === 'approved' && $has_uploaded_ids): ?>
                            <div class="current-id-display">
                                <h4>Current ID Information</h4>
                                <div class="id-info-grid">
                                    <div>
                                        <label>ID Type:</label>
                                        <p><?php echo htmlspecialchars(isset($user_account_data['id_type']) ? getReadableIdType($user_account_data['id_type']) : 'N/A'); ?></p>
                                    </div>
                                    <div>
                                        <label>ID Number:</label>
                                        <p><?php echo htmlspecialchars($user_account_data['id_number'] ?? 'N/A'); ?></p>
                                    </div>
                                    <div style="grid-column: 1 / -1;">
                                        <label>ID Images:</label>
                                        <div class="id-images-display">
                                            <?php if (!empty($user_account_data['id_image_front_path'])): ?>
                                                <div class="id-image-item">
                                                    <label>Front:</label>
                                                    <img src="<?php echo htmlspecialchars($user_account_data['id_image_front_path']); ?>" alt="ID Front" style="max-width: 200px; max-height: 150px; border: 1px solid #ddd; border-radius: 4px; margin-top: 5px;">
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($user_account_data['id_image_back_path'])): ?>
                                                <div class="id-image-item">
                                                    <label>Back:</label>
                                                    <img src="<?php echo htmlspecialchars($user_account_data['id_image_back_path']); ?>" alt="ID Back" style="max-width: 200px; max-height: 150px; border: 1px solid #ddd; border-radius: 4px; margin-top: 5px;">
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <p style="color: #28a745; margin-top: 10px;"><i class="fas fa-check-circle"></i> ID verification approved. Contact admin if you need to update your ID.</p>
                            </div>
                        <?php else: ?>
                            <?php if ($has_uploaded_ids): ?>
                                <div class="current-id-display">
                                    <h4>Submitted ID Information</h4>
                                    <div class="id-info-grid">
                                        <div>
                                            <label>ID Type:</label>
                                            <p><?php echo htmlspecialchars(isset($user_account_data['id_type']) ? getReadableIdType($user_account_data['id_type']) : 'N/A'); ?></p>
                                        </div>
                                        <div>
                                            <label>ID Number:</label>
                                            <p><?php echo htmlspecialchars($user_account_data['id_number'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div style="grid-column: 1 / -1;">
                                            <label>ID Images:</label>
                                            <div class="id-images-display">
                                                <?php if (!empty($user_account_data['id_image_front_path'])): ?>
                                                    <div class="id-image-item">
                                                        <label>Front:</label>
                                                        <img src="<?php echo htmlspecialchars($user_account_data['id_image_front_path']); ?>" alt="ID Front" style="max-width: 200px; max-height: 150px; border: 1px solid #ddd; border-radius: 4px; margin-top: 5px;">
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($user_account_data['id_image_back_path'])): ?>
                                                    <div class="id-image-item">
                                                        <label>Back:</label>
                                                        <img src="<?php echo htmlspecialchars($user_account_data['id_image_back_path']); ?>" alt="ID Back" style="max-width: 200px; max-height: 150px; border: 1px solid #ddd; border-radius: 4px; margin-top: 5px;">
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <p style="color: #f59e0b; margin-top: 10px;"><i class="fas fa-clock"></i> ID verification submitted. You can upload a new ID if you need to make changes.</p>
                                </div>
                            <?php endif; ?>

                            <div class="form-group">
                                <label for="id_type">ID Type *</label>
                                <select id="id_type" name="id_type" required>
                                    <option value="">Select ID Type</option>
                                    <option value="passport" <?php echo ($user_account_data['id_type'] ?? '') === 'passport' ? 'selected' : ''; ?>>Passport</option>
                                    <option value="drivers_license" <?php echo ($user_account_data['id_type'] ?? '') === 'drivers_license' ? 'selected' : ''; ?>>Driver's License</option>
                                    <option value="national_id" <?php echo ($user_account_data['id_type'] ?? '') === 'national_id' ? 'selected' : ''; ?>>National ID (PhilID)</option>
                                    <option value="sss" <?php echo ($user_account_data['id_type'] ?? '') === 'sss' ? 'selected' : ''; ?>>SSS ID</option>
                                    <option value="gsis" <?php echo ($user_account_data['id_type'] ?? '') === 'gsis' ? 'selected' : ''; ?>>GSIS ID</option>
                                    <option value="postal_id" <?php echo ($user_account_data['id_type'] ?? '') === 'postal_id' ? 'selected' : ''; ?>>Postal ID</option>
                                    <option value="voters_id" <?php echo ($user_account_data['id_type'] ?? '') === 'voters_id' ? 'selected' : ''; ?>>Voter's ID</option>
                                    <option value="tin_id" <?php echo ($user_account_data['id_type'] ?? '') === 'tin_id' ? 'selected' : ''; ?>>TIN ID</option>
                                    <option value="other" <?php echo ($user_account_data['id_type'] ?? '') === 'other' ? 'selected' : ''; ?>>Other Government ID</option>
                                </select>
                                <span class="error-message" id="idTypeError"></span>
                            </div>

                            <div class="form-group">
                                <label for="id_image_front">Upload ID Front Image *</label>
                                <div class="file-upload-area" id="fileUploadAreaFront">
                                    <input type="file" id="id_image_front" name="id_image_front" accept="image/*" required>
                                    <div class="upload-content">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <p>Click to upload ID Front or drag and drop</p>
                                        <small>PNG, JPG, JPEG up to 5MB</small>
                                    </div>
                                </div>
                                <div id="imagePreviewFront" style="display: none;">
                                    <img id="previewImgFront" src="" alt="ID Front Preview" style="max-width: 200px; max-height: 150px; border: 1px solid #ddd; margin-top: 10px;">
                                    <button type="button" class="btn-small" onclick="removeImage('front')">Remove</button>
                                </div>
                                <span class="error-message" id="idImageFrontError"></span>
                            </div>

                            <div class="form-group">
                                <label for="id_image_back">Upload ID Back Image *</label>
                                <div class="file-upload-area" id="fileUploadAreaBack">
                                    <input type="file" id="id_image_back" name="id_image_back" accept="image/*" required>
                                    <div class="upload-content">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <p>Click to upload ID Back or drag and drop</p>
                                        <small>PNG, JPG, JPEG up to 5MB</small>
                                    </div>
                                </div>
                                <div id="imagePreviewBack" style="display: none;">
                                    <img id="previewImgBack" src="" alt="ID Back Preview" style="max-width: 200px; max-height: 150px; border: 1px solid #ddd; margin-top: 10px;">
                                    <button type="button" class="btn-small" onclick="removeImage('back')">Remove</button>
                                </div>
                                <span class="error-message" id="idImageBackError"></span>
                            </div>

                            <div class="form-group">
                                <label for="id_number">ID Number *</label>
                                <input type="text" id="id_number" name="id_number" placeholder="Enter ID number" value="<?php echo htmlspecialchars($user_account_data['id_number'] ?? ''); ?>" required>
                                <span class="error-message" id="idNumberError"></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="auth-btn">
                        <i class="fas fa-save"></i> Update Contact Information
                    </button>
                </form>
            </div>

            <!-- Settings Tab -->
            <div class="tab-content" id="settings-tab">
                <div class="form-section">
                    <h3><i class="fas fa-cog"></i> Account Settings</h3>
                    
                    <div class="settings-item">
                        <div class="setting-info">
                            <h4>Account Status</h4>
                            <p>Your account is currently <?php echo strtolower($resident_data['Status']); ?></p>
                        </div>
                        <span class="status-badge <?php echo strtolower($resident_data['Status']); ?>">
                            <?php echo htmlspecialchars($resident_data['Status']); ?>
                        </span>
                    </div>

                    <div class="settings-item">
                        <div class="setting-info">
                            <h4>Member Since</h4>
                            <p><?php echo date('F j, Y', strtotime($resident_data['dateCreated'])); ?></p>
                        </div>
                    </div>

                    <div class="form-section" id="password-settings">
                        <h3><i class="fas fa-key"></i> Change Password</h3>
                        <p class="form-description">Update your password regularly to protect your account. You will need your current password to make changes.</p>
                        <form class="profile-form" action="auth/change_password.php" method="POST">
                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
                            </div>

                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
                                <small class="help-text">
                                    Must be at least 8 characters. For a stronger password, mix uppercase and lowercase letters, numbers, and symbols.
                                </small>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
                            </div>

                            <button type="submit" class="auth-btn">
                                <i class="fas fa-save"></i> Update Password
                            </button>
                        </form>
                    </div>

                </div>

            </div>
    </div>

<?php 
$additional_js = ['assets/js/profile.js', 'assets/js/name-formatter.js'];
include 'includes/footer.php'; 
?>
