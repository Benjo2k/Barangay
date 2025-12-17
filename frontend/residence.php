<?php
require_once '../backend/session_check.php';

// Set current page for sidebar
$current_page = 'residence';

// Set header variables
$page_icon = 'fa-users';
$page_title = 'Resident Management';

// Include admin header
include 'components/admin_header.php';
?>
            <!-- Single Unified Card -->
            <div class="admin-card">
                <div class="card-body">
                    <!-- Action Bar -->
                    <div class="action-bar">
                        <div class="action-buttons">
                            <button class="btn btn-pink" onclick="showAddResidentModal()">
                                <i class="fas fa-plus"></i> Add New Resident
                            </button>
                        </div>
                    </div>
                    
                    <!-- Search and Filter Section -->
                    <div class="search-filter-section">
                        <div class="search-filter-row">
                            <div class="filter-controls-left">
                                <select id="genderFilter" class="filter-select" onchange="applyFilters()">
                                    <option value="">All Genders</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                                <select id="purokFilter" class="filter-select" onchange="applyFilters()">
                                    <option value="">All Puroks</option>
                                    <option value="1">Purok 1</option>
                                    <option value="2">Purok 2</option>
                                    <option value="3">Purok 3</option>
                                    <option value="4">Purok 4</option>
                                    <option value="5">Purok 5</option>
                                    <option value="6">Purok 6</option>
                                    <option value="7">Purok 7</option>
                                </select>
                                <select id="voterFilter" class="filter-select" onchange="applyFilters()">
                                    <option value="">All Voter Status</option>
                                    <option value="Yes">Registered Voters</option>
                                    <option value="No">Non-Voters</option>
                                </select>
                                <select id="civilStatusFilter" class="filter-select" onchange="applyFilters()">
                                    <option value="">All Civil Status</option>
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Widowed">Widowed</option>
                                    <option value="Separated">Separated</option>
                                </select>
                                <select id="educationFilter" class="filter-select" onchange="applyFilters()">
                                    <option value="">All Education Levels</option>
                                    <option value="No Formal Education">No Formal Education</option>
                                    <option value="Elementary Level (Not Completed)">Elementary Level (Not Completed)</option>
                                    <option value="Elementary Graduate">Elementary Graduate</option>
                                    <option value="High School Level">High School Level</option>
                                    <option value="High School Graduate">High School Graduate</option>
                                    <option value="Senior High School Graduate">Senior High School Graduate</option>
                                    <option value="College Level">College Level</option>
                                    <option value="College Graduate">College Graduate</option>
                                    <option value="Postgraduate">Postgraduate</option>
                                </select>
                                <select id="statusFilter" class="filter-select" onchange="applyFilters()">
                                    <option value="">All Status</option>
                                    <option value="Active">Active</option>
                                    <option value="Deceased">Deceased</option>
                                </select>
                                <button class="btn btn-secondary" onclick="clearFilters()">
                                    <i class="fas fa-times"></i> Clear Filters
                                </button>
                            </div>
                            <div class="search-controls-right">
                                <input type="text" id="searchInput" class="search-input" placeholder="Search residents by name, email, or phone..." onkeyup="handleSearchInput(event)">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Content Section -->
                    <div class="content-section">
                        <div id="residentsTableContainer">
                            <div id="loadingSpinner" class="loading-spinner">
                                <i class="fas fa-spinner fa-spin"></i>
                                <p>Loading residents...</p>
                            </div>
                        </div>
                        
                        <div class="pagination-wrapper">
                            <div class="pagination-info" id="resultsInfo">Showing 0-0 of 0 entries</div>
                            <div class="pagination" id="pagination"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Resident Modal -->
    <div class="modal compact-modal" id="addResidentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    Add New Resident
                </h5>
                <button type="button" class="modal-close close" onclick="hideAddResidentModal()" aria-label="Close add resident form">
                    &times;
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-success" id="successAlert"></div>
                <div class="alert alert-error" id="errorAlert"></div>

                <form id="residentForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstname">First Name <span class="required">*</span></label>
                            <input type="text" id="firstname" name="firstname" required oninput="capitalizeFirstLetter(this)">
                            <div class="error-message" id="firstname-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="middlename">Middle Name</label>
                            <input type="text" id="middlename" name="middlename" oninput="capitalizeFirstLetter(this)">
                            <div class="error-message" id="middlename-error"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="lastname">Last Name <span class="required">*</span></label>
                            <input type="text" id="lastname" name="lastname" required oninput="capitalizeFirstLetter(this)">
                            <div class="error-message" id="lastname-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="suffix">Suffix</label>
                            <select id="suffix" name="suffix">
                                <option value="">Select Suffix</option>
                                <option value="Jr.">Jr.</option>
                                <option value="Sr.">Sr.</option>
                                <option value="II">II</option>
                                <option value="III">III</option>
                                <option value="IV">IV</option>
                            </select>
                            <div class="error-message" id="suffix-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="sex">Gender <span class="required">*</span></label>
                            <select id="sex" name="sex" required>
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                            <div class="error-message" id="sex-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="birthdate">Birth Date <span class="required">*</span></label>
                            <input type="date" id="birthdate" name="birthdate" required>
                            <div class="error-message" id="birthdate-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="citizenship">Citizenship <span class="required">*</span></label>
                            <input type="text" id="citizenship" name="citizenship" value="Filipino" required oninput="capitalizeFirstLetter(this)">
                            <div class="error-message" id="citizenship-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="religion">Religion</label>
                            <input type="text" id="religion" name="religion" oninput="capitalizeFirstLetter(this)">
                            <div class="error-message" id="religion-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="civil_status">Civil Status <span class="required">*</span></label>
                            <select id="civil_status" name="civil_status" required>
                                <option value="">Select Civil Status</option>
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Widowed">Widowed</option>
                                <option value="Separated">Separated</option>
                            </select>
                            <div class="error-message" id="civil_status-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="educational_attainment">Educational Attainment</label>
                            <select id="educational_attainment" name="educational_attainment">
                                <option value="">Select Educational Attainment</option>
                                <option value="No Formal Education">No Formal Education</option>
                                <option value="Elementary Level (Not Completed)">Elementary Level (Not Completed)</option>
                                <option value="Elementary Graduate">Elementary Graduate</option>
                                <option value="High School Level">High School Level</option>
                                <option value="High School Graduate">High School Graduate</option>
                                <option value="Senior High School Graduate">Senior High School Graduate</option>
                                <option value="College Level">College Level</option>
                                <option value="College Graduate">College Graduate</option>
                                <option value="Postgraduate">Postgraduate</option>
                            </select>
                            <div class="error-message" id="educational_attainment-error"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="occupation">Occupation</label>
                            <select id="occupation" name="occupation" onchange="handleResidentOccupationChange()">
                                <option value="Not Specified">Not Specified</option>
                                <option value="Farmer">Farmer</option>
                                <option value="Teacher">Teacher</option>
                                <option value="Driver">Driver</option>
                                <option value="Vendor">Vendor</option>
                                <option value="Construction Worker">Construction Worker</option>
                                <option value="Government Employee">Government Employee</option>
                                <option value="Student">Student</option>
                                <option value="Housewife">Housewife</option>
                                <option value="Retired">Retired</option>
                                <option value="Self-Employed">Self-Employed</option>
                                <option value="Business Owner">Business Owner</option>
                                <option value="Healthcare Worker">Healthcare Worker</option>
                                <option value="Security Guard">Security Guard</option>
                                <option value="Mechanic">Mechanic</option>
                                <option value="Electrician">Electrician</option>
                                <option value="Carpenter">Carpenter</option>
                                <option value="Nurse">Nurse</option>
                                <option value="Others">Others</option>
                            </select>
                            <div class="error-message" id="occupation-error"></div>
                        </div>
                        
                        <div class="form-group" id="customOccupationResidentGroup" style="display: none;">
                            <label for="customOccupationResident">Custom Occupation</label>
                            <input type="text" id="customOccupationResident" name="customOccupationResident" placeholder="Enter custom occupation">
                            <div class="error-message" id="customOccupationResident-error"></div>
                        </div>
                    </div>

                    <div class="form-row" id="businessNameResidentGroup" style="display: none;">
                        <div class="form-group">
                            <label for="business_name">Business Name / Type</label>
                            <input type="text" id="business_name" name="business_name" placeholder="e.g., Aquino Sari-sari Store" maxlength="255">
                            <div class="error-message" id="business_name-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="purok_name">Purok <span class="required">*</span></label>
                            <select id="purok_name" name="purok_name" required>
                                <option value="">Select Purok</option>
                                <option value="1">Purok 1</option>
                                <option value="2">Purok 2</option>
                                <option value="3">Purok 3</option>
                                <option value="4">Purok 4</option>
                                <option value="5">Purok 5</option>
                                <option value="6">Purok 6</option>
                                <option value="7">Purok 7</option>
                            </select>
                            <div class="error-message" id="purok_name-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="voter_status">Voter Status</label>
                            <select id="voter_status" name="voter_status">
                                <option value="No">No</option>
                                <option value="Yes">Yes</option>
                            </select>
                            <div class="error-message" id="voter_status-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" placeholder="example@email.com">
                            <div class="error-message" id="email-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="mobile_number">Mobile Number <span class="required">*</span></label>
                            <input type="tel" id="mobile_number" name="mobile_number" placeholder="09XXXXXXXXX" pattern="09[0-9]{9}" maxlength="11" required>
                            <div class="error-message" id="mobile_number-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="resident_image">Profile Image</label>
                            <input type="file" id="resident_image" name="resident_image" accept="image/*" onchange="previewImage(this, 'imagePreview')">
                            <div class="error-message" id="resident_image-error"></div>
                            <small class="form-text">Supported formats: JPG, PNG, GIF (Max 5MB)</small>
                        </div>
                        <div class="form-group">
                            <div class="image-preview" id="imagePreview" style="display: none;">
                                <img id="previewImg" src="" alt="Preview" style="max-width: 150px; max-height: 150px; border-radius: 8px; border: 2px solid #ddd;">
                                <button type="button" class="btn btn-sm btn-danger" onclick="removeImage('imagePreview')" style="margin-top: 5px;">
                                    <i class="fas fa-times"></i> Remove
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideAddResidentModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" form="residentForm" class="btn btn-pink" id="submitBtn">
                    <i class="fas fa-save"></i> Save Resident
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Resident Modal -->
    <div class="modal compact-modal" id="editResidentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    Edit Resident
                </h5>
                <button type="button" class="modal-close close" onclick="hideEditResidentModal()" aria-label="Close edit resident form">
                    &times;
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-success" id="editSuccessAlert"></div>
                <div class="alert alert-error" id="editErrorAlert"></div>

                <form id="editResidentForm">
                    <input type="hidden" id="editResidentId" name="id">
                    <input type="hidden" id="removeExistingImage" name="remove_image" value="0">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editFirstname">First Name <span class="required">*</span></label>
                            <input type="text" id="editFirstname" name="firstname" required oninput="capitalizeFirstLetter(this)">
                            <div class="error-message" id="editFirstname-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="editMiddlename">Middle Name</label>
                            <input type="text" id="editMiddlename" name="middlename" oninput="capitalizeFirstLetter(this)">
                            <div class="error-message" id="editMiddlename-error"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editLastname">Last Name <span class="required">*</span></label>
                            <input type="text" id="editLastname" name="lastname" required oninput="capitalizeFirstLetter(this)">
                            <div class="error-message" id="editLastname-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="editSuffix">Suffix</label>
                            <select id="editSuffix" name="suffix">
                                <option value="">Select Suffix</option>
                                <option value="Jr.">Jr.</option>
                                <option value="Sr.">Sr.</option>
                                <option value="II">II</option>
                                <option value="III">III</option>
                                <option value="IV">IV</option>
                            </select>
                            <div class="error-message" id="editSuffix-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="editSex">Gender <span class="required">*</span></label>
                            <select id="editSex" name="sex" required>
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                            <div class="error-message" id="editSex-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="editBirthdate">Birth Date <span class="required">*</span></label>
                            <input type="date" id="editBirthdate" name="birthdate" required>
                            <div class="error-message" id="editBirthdate-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="editCitizenship">Citizenship <span class="required">*</span></label>
                            <input type="text" id="editCitizenship" name="citizenship" required oninput="capitalizeFirstLetter(this)">
                            <div class="error-message" id="editCitizenship-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="editReligion">Religion</label>
                            <input type="text" id="editReligion" name="religion" oninput="capitalizeFirstLetter(this)">
                            <div class="error-message" id="editReligion-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="editCivilStatus">Civil Status <span class="required">*</span></label>
                            <select id="editCivilStatus" name="civil_status" required>
                                <option value="">Select Civil Status</option>
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Widowed">Widowed</option>
                                <option value="Separated">Separated</option>
                            </select>
                            <div class="error-message" id="editCivilStatus-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="editEducationalAttainment">Educational Attainment</label>
                            <select id="editEducationalAttainment" name="educational_attainment">
                                <option value="">Select Educational Attainment</option>
                                <option value="No Formal Education">No Formal Education</option>
                                <option value="Elementary Level (Not Completed)">Elementary Level (Not Completed)</option>
                                <option value="Elementary Graduate">Elementary Graduate</option>
                                <option value="High School Level">High School Level</option>
                                <option value="High School Graduate">High School Graduate</option>
                                <option value="Senior High School Graduate">Senior High School Graduate</option>
                                <option value="College Level">College Level</option>
                                <option value="College Graduate">College Graduate</option>
                                <option value="Postgraduate">Postgraduate</option>
                            </select>
                            <div class="error-message" id="editEducationalAttainment-error"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editOccupation">Occupation</label>
                            <select id="editOccupation" name="occupation" onchange="handleEditOccupationChange()">
                                <option value="Not Specified">Not Specified</option>
                                <option value="Farmer">Farmer</option>
                                <option value="Teacher">Teacher</option>
                                <option value="Driver">Driver</option>
                                <option value="Vendor">Vendor</option>
                                <option value="Construction Worker">Construction Worker</option>
                                <option value="Government Employee">Government Employee</option>
                                <option value="Student">Student</option>
                                <option value="Housewife">Housewife</option>
                                <option value="Retired">Retired</option>
                                <option value="Self-Employed">Self-Employed</option>
                                <option value="Business Owner">Business Owner</option>
                                <option value="Healthcare Worker">Healthcare Worker</option>
                                <option value="Security Guard">Security Guard</option>
                                <option value="Mechanic">Mechanic</option>
                                <option value="Electrician">Electrician</option>
                                <option value="Carpenter">Carpenter</option>
                                <option value="Nurse">Nurse</option>
                                <option value="Others">Others</option>
                            </select>
                            <div class="error-message" id="editOccupation-error"></div>
                        </div>
                        
                        <div class="form-group" id="editCustomOccupationGroup" style="display: none;">
                            <label for="editCustomOccupation">Custom Occupation</label>
                            <input type="text" id="editCustomOccupation" name="customOccupationResident" placeholder="Enter custom occupation">
                            <div class="error-message" id="editCustomOccupation-error"></div>
                        </div>
                    </div>

                    <div class="form-row" id="editBusinessNameGroup" style="display: none;">
                        <div class="form-group">
                            <label for="editBusinessName">Business Name / Type</label>
                            <input type="text" id="editBusinessName" name="business_name" placeholder="e.g., Aquino Sari-sari Store" maxlength="255">
                            <div class="error-message" id="editBusinessName-error"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editPurokName">Purok <span class="required">*</span></label>
                            <select id="editPurokName" name="purok_name" required>
                                <option value="">Select Purok</option>
                                <option value="1">Purok 1</option>
                                <option value="2">Purok 2</option>
                                <option value="3">Purok 3</option>
                                <option value="4">Purok 4</option>
                                <option value="5">Purok 5</option>
                                <option value="6">Purok 6</option>
                                <option value="7">Purok 7</option>
                            </select>
                            <div class="error-message" id="editPurokName-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="editVoterStatus">Voter Status</label>
                            <select id="editVoterStatus" name="voter_status">
                                <option value="No">No</option>
                                <option value="Yes">Yes</option>
                            </select>
                            <div class="error-message" id="editVoterStatus-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="editEmail">Email Address</label>
                            <input type="email" id="editEmail" name="email" placeholder="example@email.com">
                            <div class="error-message" id="editEmail-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="editMobileNumber">Mobile Number <span class="required">*</span></label>
                            <input type="tel" id="editMobileNumber" name="mobile_number" placeholder="09XXXXXXXXX" pattern="09[0-9]{9}" maxlength="11" required>
                            <div class="error-message" id="editMobileNumber-error"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="editStatus">Resident Status <span class="required">*</span></label>
                            <select id="editStatus" name="status" required>
                                <option value="Active">Active</option>
                                <option value="Deceased">Deceased</option>
                            </select>
                            <div class="error-message" id="editStatus-error"></div>
                        </div>
                        <div class="form-group">
                            <!-- Empty for spacing -->
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="editResidentImage">Profile Image</label>
                            <input type="file" id="editResidentImage" name="resident_image" accept="image/*" onchange="previewImage(this, 'editImagePreview')">
                            <div class="error-message" id="editResidentImage-error"></div>
                            <small class="form-text">Supported formats: JPG, PNG, GIF (Max 5MB)</small>
                        </div>
                        <div class="form-group">
                            <div class="image-preview" id="editImagePreview">
                                <img id="editPreviewImg" src="" alt="Current Image" style="max-width: 150px; max-height: 150px; border-radius: 8px; border: 2px solid #ddd;">
                                <button type="button" class="btn btn-sm btn-danger" onclick="removeImage('editImagePreview')" style="margin-top: 5px;">
                                    <i class="fas fa-times"></i> Remove
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideEditResidentModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" form="editResidentForm" class="btn btn-pink" id="editSubmitBtn">
                    <i class="fas fa-save"></i> Update Resident
                </button>
            </div>
        </div>
    </div>

    <!-- View Resident Modal -->
    <div class="modal" id="viewResidentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    View Resident Details
                </h5>
                <button type="button" class="modal-close close" onclick="hideViewResidentModal()" aria-label="Close resident details">
                    &times;
                </button>
            </div>
            <div class="modal-body compact-layout">
                <div class="resident-details-container">
                    <!-- Left Side: Profile Image -->
                    <div class="profile-side">
                        <div class="profile-image-container" id="viewImageContainer">
                            <img id="viewResidentImage" src="" alt="Profile Image" class="compact-profile-image">
                        </div>
                    </div>
                    
                    <!-- Right Side: Information -->
                    <div class="info-side">
                        <div class="compact-details-grid">
                            <div class="detail-row">
                                <div class="detail-item">
                                    <label>Full Name</label>
                                    <span id="viewFullName">-</span>
                                </div>
                                <div class="detail-item">
                                    <label>Gender</label>
                                    <span id="viewGender">-</span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-item">
                                    <label>Age</label>
                                    <span id="viewAge">-</span>
                                </div>
                                <div class="detail-item">
                                    <label>Birth Date</label>
                                    <span id="viewBirthDate">-</span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-item">
                                    <label>Civil Status</label>
                                    <span id="viewCivilStatus">-</span>
                                </div>
                                <div class="detail-item">
                                    <label>Educational Attainment</label>
                                    <span id="viewEducationalAttainment">-</span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-item">
                                    <label>Purok</label>
                                    <span id="viewPurok">-</span>
                                </div>
                                <div class="detail-item">
                                    <label>Voter Status</label>
                                    <span id="viewVoterStatus">-</span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-item">
                                    <label>Phone</label>
                                    <span id="viewPhone">-</span>
                                </div>
                                <div class="detail-item">
                                    <label>Email</label>
                                    <span id="viewEmail">-</span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-item">
                                    <label>Occupation</label>
                                    <span id="viewOccupation">-</span>
                                </div>
                                <div class="detail-item">
                                    <label>Status</label>
                                    <span id="viewStatus" class="status-badge">-</span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-item">
                                    <label>Business / Livelihood</label>
                                    <span id="viewBusinessName">-</span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-item">
                                    <label>Citizenship</label>
                                    <span id="viewCitizenship">-</span>
                                </div>
                                <div class="detail-item">
                                    <label>Religion</label>
                                    <span id="viewReligion">-</span>
                                </div>
                            </div>
                        </div>

                        <div class="health-conditions-section" id="healthConditionsSection" style="display:none;">
                            <h6><i class="fas fa-heartbeat"></i> Health Information</h6>
                            <div class="health-conditions-grid">
                                <div class="health-column">
                                    <div class="health-column-header">
                                        <span>Disabilities</span>
                                        <span class="health-count-badge" id="disabilitiesCount">0</span>
                                    </div>
                                    <div class="health-pill-list" id="disabilitiesList">
                                        <span class="health-empty-text">No disability records</span>
                                    </div>
                                </div>
                                <div class="health-column">
                                    <div class="health-column-header">
                                        <span>Diseases</span>
                                        <span class="health-count-badge" id="diseasesCount">0</span>
                                    </div>
                                    <div class="health-pill-list" id="diseasesList">
                                        <span class="health-empty-text">No disease records</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="suspect-cases-section" id="suspectCasesSection" style="display:none;">
                            <h6><i class="fas fa-exclamation-triangle"></i> Blotter Involvement</h6>
                            <p class="suspect-section-note">Resident is tagged as a suspect in the following blotter cases:</p>
                            <div class="suspect-case-list" id="suspectCasesList"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-warning" onclick="editResidentFromView()" id="editFromViewBtn">
                    <i class="fas fa-edit"></i> Edit Resident
                </button>
                <button type="button" class="btn btn-danger" onclick="deleteResidentFromView()" id="deleteFromViewBtn">
                    <i class="fas fa-trash-alt"></i> Delete Resident
                </button>
                <button type="button" class="btn btn-secondary" onclick="hideViewResidentModal()">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>
    </div>

    <style>
        .residents-table th:nth-child(2),
        .residents-table td:nth-child(2) {
            width: 220px;
            max-width: 220px;
        }

        .residents-table td:nth-child(2) {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Compact styling for View Resident modal */
        #viewResidentModal .modal-content {
            max-width: 1000px;
        }
        
        #viewResidentModal .modal-header {
            padding: 18px 22px;
        }
        
        #viewResidentModal .modal-body {
            padding: 16px 22px;
            max-height: calc(90vh - 130px);
        }
        
        #viewResidentModal .modal-footer {
            padding: 14px 22px;
            gap: 10px;
        }
        
        #viewResidentModal .resident-details-container {
            gap: 16px;
        }
        
        #viewResidentModal .profile-image-container {
            width: 110px;
            height: 110px;
        }
        
        #viewResidentModal .compact-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 8px 16px;
        }
        
        #viewResidentModal .detail-row {
            display: contents;
        }
        
        #viewResidentModal .detail-item {
            gap: 1px;
        }
        
        #viewResidentModal .detail-item span {
            padding: 1px 0;
        }

        .health-conditions-section {
            margin-top: 16px;
            padding: 14px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        }

        .health-conditions-section h6 {
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 12px;
            color: #0f172a;
        }

        .health-conditions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 12px 18px;
        }

        .health-column {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .health-column-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: #0f172a;
        }

        .health-count-badge {
            font-size: 0.65rem;
            padding: 3px 10px;
            border-radius: 999px;
            background: #e0e7ff;
            color: #3730a3;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .health-pill-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .health-pill {
            border-radius: 12px;
            padding: 10px 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .health-pill .pill-title {
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .health-pill .pill-meta {
            font-size: 0.8rem;
            color: #475569;
        }

        .health-pill.severity-mild {
            border-color: #bbf7d0;
            background: #f0fdf4;
        }

        .health-pill.severity-moderate {
            border-color: #fde68a;
            background: #fffbeb;
        }

        .health-pill.severity-severe {
            border-color: #fecdd3;
            background: #fff1f2;
        }

        .health-pill.treatment-active {
            border-color: #c7d2fe;
            background: #eef2ff;
        }

        .health-pill.treatment-recovered {
            border-color: #bfdbfe;
            background: #eff6ff;
        }

        .health-empty-text {
            font-size: 0.83rem;
            color: #94a3b8;
        }

        .suspect-cases-section {
            margin-top: 18px;
            padding-top: 12px;
            border-top: 1px solid #f1f5f9;
        }

        .suspect-cases-section h6 {
            font-size: 0.95rem;
            margin-bottom: 6px;
            color: #b91c1c;
        }

        .suspect-section-note {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 10px;
        }

        .suspect-case-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .suspect-case-card {
            border: 1px solid #ffe4e6;
            border-radius: 12px;
            padding: 12px 14px;
            background: #fff;
            box-shadow: 0 2px 4px rgba(15, 23, 42, 0.05);
        }

        .suspect-case-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }

        .suspect-case-title {
            font-weight: 600;
            color: #0f172a;
        }

        .case-status-badge {
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            background: #ffe4e6;
            color: #be123c;
        }

        .case-meta {
            font-size: 0.8rem;
            color: #475569;
            margin-bottom: 6px;
        }

        .case-description {
            font-size: 0.85rem;
            color: #334155;
            margin: 0;
        }
    
        /* Compact Layout Styles for View Resident Modal */
        .compact-layout {
            padding: 15px !important;
        }
        
        .resident-details-container {
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }
        
        .profile-side {
            flex: 0 0 150px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .profile-image-container {
            width: 150px;
            height: 150px;
            border-radius: 8px;
            overflow: hidden;
            border: 2px solid #ddd;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .compact-profile-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .info-side {
            flex: 1;
            min-width: 0;
        }
        
        .compact-details-grid {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .detail-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .detail-item label {
            font-size: 11px;
            font-weight: 600;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }
        
        .detail-item span {
            font-size: 14px;
            color: #333;
            font-weight: 500;
            padding: 4px 0;
        }
        
        
        /* Compact Modal */
        .compact-layout .modal-content {
            max-width: 600px;
            width: 90%;
        }
        
        .compact-layout .modal-header {
            padding: 15px 20px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .compact-layout .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #dee2e6;
            gap: 10px;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .resident-details-container {
                flex-direction: column;
                gap: 15px;
            }
            
            .profile-side {
                flex: none;
                align-self: center;
            }
            
            .profile-image-container {
                width: 120px;
                height: 120px;
            }
            
            .detail-row {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            
            .compact-layout .modal-content {
                width: 95%;
                margin: 10px;
            }
        }
    </style>

    <script src="components/sidebar.js"></script>
    <script src="assets/js/mobile-nav.js"></script>
    <script src="assets/js/modal.js"></script>
    <script>
        let currentPage = 1;
        let currentSearch = '';
        let currentFilters = {
            gender: '',
            purok: '',
            voter_status: '',
            civil_status: '',
            status: ''
        };
        let isClearingFilters = false;
        
        // Auto-refresh configuration
        let autoRefreshInterval = null;
        let isAutoRefreshEnabled = true;
        const REFRESH_INTERVAL = 30000; // 30 seconds
        let lastDataHash = null;
        
        // Load residents on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadResidents(1, '', {});
            
            // Start auto-refresh
            startAutoRefresh();
            
            // Add mobile number formatting
            setupMobileNumberFormatting();
            
            // Set max date for birthdate inputs to today
            setupBirthdateValidation();
        });
        
        // Setup birthdate validation
        function setupBirthdateValidation() {
            const today = new Date().toISOString().split('T')[0];
            const birthdateInputs = document.querySelectorAll('input[name="birthdate"]');
            birthdateInputs.forEach(input => {
                input.setAttribute('max', today);
                
                // Set minimum date to 120 years ago
                const minDate = new Date();
                minDate.setFullYear(minDate.getFullYear() - 120);
                input.setAttribute('min', minDate.toISOString().split('T')[0]);
            });
        }
        
        // Capitalize first letter function (proper case)
        function capitalizeFirstLetter(input) {
            let value = input.value;
            
            // Split by spaces to handle multiple words
            let words = value.split(' ');
            
            // Capitalize first letter of each word and make rest lowercase
            words = words.map(word => {
                if (word.length > 0) {
                    return word.charAt(0).toUpperCase() + word.slice(1).toLowerCase();
                }
                return word;
            });
            
            input.value = words.join(' ');
        }
        
        // Setup mobile number formatting
        function setupMobileNumberFormatting() {
            const mobileInputs = document.querySelectorAll('input[type="tel"]');
            mobileInputs.forEach(input => {
                input.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/[^0-9]/g, '');
                    
                    // Limit to 11 digits and ensure it starts with 09
                    if (value.length > 11) {
                        value = value.substring(0, 11);
                    }
                    
                    // If user starts typing and doesn't start with 09, prepend 09
                    if (value.length > 0 && !value.startsWith('09')) {
                        if (value.startsWith('9')) {
                            value = '0' + value;
                        } else if (!value.startsWith('0')) {
                            value = '09' + value;
                        }
                    }
                    
                    e.target.value = value;
                });
                
                input.addEventListener('keydown', function(e) {
                    // Allow: backspace, delete, tab, escape, enter
                    if ([46, 8, 9, 27, 13].indexOf(e.keyCode) !== -1 ||
                        // Allow: Ctrl+A, Ctrl+C, Ctrl+V, Ctrl+X
                        (e.keyCode === 65 && e.ctrlKey === true) ||
                        (e.keyCode === 67 && e.ctrlKey === true) ||
                        (e.keyCode === 86 && e.ctrlKey === true) ||
                        (e.keyCode === 88 && e.ctrlKey === true) ||
                        // Allow: home, end, left, right
                        (e.keyCode >= 35 && e.keyCode <= 39)) {
                        return;
                    }
                    // Ensure that it is a number and stop the keypress
                    if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && (e.keyCode < 96 || e.keyCode > 105)) {
                        e.preventDefault();
                    }
                });
            });
        }
        
        // Load residents function
        function loadResidents(page = 1, search = '', filters = {}) {
            currentPage = page;
            currentSearch = search;
            currentFilters = { ...currentFilters, ...filters };
            
            // Build URL with search and filter parameters
            let url = `../backend/api/residents/list.php?page=${page}&search=${encodeURIComponent(search)}&limit=10`;
            
            // Add filter parameters
            if (currentFilters.gender) url += `&gender=${encodeURIComponent(currentFilters.gender)}`;
            if (currentFilters.purok) url += `&purok=${encodeURIComponent(currentFilters.purok)}`;
            if (currentFilters.voter_status) url += `&voter_status=${encodeURIComponent(currentFilters.voter_status)}`;
            if (currentFilters.civil_status) url += `&civil_status=${encodeURIComponent(currentFilters.civil_status)}`;
            if (currentFilters.status) url += `&status=${encodeURIComponent(currentFilters.status)}`;
            
            console.log('Loading residents with URL:', url);
            
            fetch(url)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('API Response:', data);
                    if (data.success) {
                        // Check if data has changed
                        const newDataHash = generateDataHash(data.data.residents);
                        if (lastDataHash && lastDataHash !== newDataHash) {
                            // Only show notification if we're not currently filtering, searching, or clearing filters
                            const isFiltering = currentSearch.trim() !== '' || 
                                              currentFilters.gender !== '' || 
                                              currentFilters.purok !== '' || 
                                              currentFilters.voter_status !== '' || 
                                              currentFilters.civil_status !== '' ||
                                              currentFilters.status !== '';
                            
                            if (!isFiltering && !isClearingFilters) {
                                showDataUpdateNotification();
                            }
                        }
                        
                        // Reset the clearing filters flag after processing
                        isClearingFilters = false;
                        lastDataHash = newDataHash;
                        
                        displayResidents(data.data.residents);
                        displayPagination(data.data.pagination);
                        updateResultsInfo(data.data.pagination);
                    } else {
                        showErrorInContainer('Failed to load residents: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error in loadResidents:', error);
                    showErrorInContainer('An error occurred while loading residents: ' + error.message);
                })
                .finally(() => {
                    const spinner = document.getElementById('loadingSpinner');
                    if (spinner) spinner.style.display = 'none';
                });
        }
        
        // Display residents in table
        function displayResidents(residents) {
            const container = document.getElementById('residentsTableContainer');
            
            if (residents.length === 0) {
                // Check if we're filtering or searching
                const hasFilters = currentFilters && (currentFilters.gender || currentFilters.purok || currentFilters.voter_status || currentFilters.civil_status || currentFilters.status);
                const hasSearch = currentSearch && currentSearch.trim() !== '';
                
                if (hasFilters || hasSearch) {
                    // Show filtered/search results message
                    container.innerHTML = `
                        <div style="text-align: center; padding: 40px; color: #666;">
                            <i class="fas fa-search fa-3x" style="color: #ddd; margin-bottom: 20px;"></i>
                            <h3>No residents match your criteria</h3>
                            <p>Try adjusting your search terms or filters to find residents.</p>
                        </div>
                    `;
                } else {
                    // Show empty database message
                    container.innerHTML = `
                        <div style="text-align: center; padding: 40px; color: #666;">
                            <i class="fas fa-users fa-3x" style="color: #ddd; margin-bottom: 20px;"></i>
                            <h3>No residents found</h3>
                            <p>Start by adding your first resident to the system.</p>
                        </div>
                    `;
                }
                return;
            }
            
            const sortedResidents = [...residents].sort((a, b) => {
                const lastA = (a.Lastname || '').toLowerCase();
                const lastB = (b.Lastname || '').toLowerCase();
                if (lastA !== lastB) {
                    return lastA.localeCompare(lastB);
                }
                const firstA = (a.Firstname || '').toLowerCase();
                const firstB = (b.Firstname || '').toLowerCase();
                return firstA.localeCompare(firstB);
            });

            let tableHTML = `
                <table class="residents-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Gender</th>
                            <th>Birth Date</th>
                            <th>Purok</th>
                            <th>Voter Status</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            sortedResidents.forEach(resident => {
                // Format names for display
                const firstName = capitalizeNames(resident.Firstname || '');
                const middleName = capitalizeNames(resident.Middlename || '');
                const lastName = capitalizeNames(resident.Lastname || '');
                const suffix = capitalizeNames(resident.Suffix || '');
                const fullName = `${firstName} ${middleName} ${lastName} ${suffix}`.trim();
                const birthDate = resident.Birthdate ? new Date(resident.Birthdate).toLocaleDateString() : 'N/A';
                const statusClass = resident.Status === 'Active' ? 'active' : 'deceased';
                
                // Create image display - use placeholder for all images to avoid 404s
                const imageDisplay = `
                    <div class="resident-image-container" data-image="${resident.Image || ''}" data-resident-id="${resident.Resident_ID}">
                        <div class="image-placeholder" style="width: 40px; height: 40px; border-radius: 50%; background: #f0f0f0; display: flex; align-items: center; justify-content: center; border: 2px solid #ddd;">
                            <i class="fas fa-user" style="color: #999;"></i>
                        </div>
                    </div>
                `;
                
                tableHTML += `
                    <tr>
                        <td>${imageDisplay}</td>
                        <td><strong>${fullName}</strong></td>
                        <td>${resident.Sex || 'N/A'}</td>
                        <td>${birthDate}</td>
                        <td>${resident.Purok_Name || 'N/A'}</td>
                        <td>${resident.Voter_Status || 'No'}</td>
                        <td>${resident.Mobile_Number || 'N/A'}</td>
                        <td><span class="status-badge ${statusClass}">${resident.Status}</span></td>
                        <td>
                            <div class="table-actions">
                                <button class="btn btn-info btn-sm" onclick="viewResident(${resident.Resident_ID})" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-warning btn-sm" onclick="editResident(${resident.Resident_ID})" title="Edit Resident">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="deleteResident(${resident.Resident_ID}, '${fullName}')" title="Delete Resident">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
            
            tableHTML += `
                    </tbody>
                </table>
            `;
            
            container.innerHTML = tableHTML;
            
            // Load valid images after table is rendered
            loadValidImages();
            
            // Prevent modal from opening when clicking on images
            setupImageClickPrevention();
        }
        
        // Display pagination
        function displayPagination(pagination) {
            const container = document.getElementById('pagination');
            
            if (pagination.total_pages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let paginationHTML = `
                <button onclick="loadResidents(${pagination.current_page - 1}, '${currentSearch}', currentFilters)" 
                        ${pagination.current_page <= 1 ? 'disabled' : ''}>
                    <i class="fas fa-chevron-left"></i> Previous
                </button>
            `;
            
            // Show page numbers (max 5 pages)
            const startPage = Math.max(1, pagination.current_page - 2);
            const endPage = Math.min(pagination.total_pages, startPage + 4);
            
            for (let i = startPage; i <= endPage; i++) {
                paginationHTML += `
                    <button onclick="loadResidents(${i}, '${currentSearch}', currentFilters)" 
                            class="${i === pagination.current_page ? 'active' : ''}">
                        ${i}
                    </button>
                `;
            }
            
            paginationHTML += `
                <button onclick="loadResidents(${pagination.current_page + 1}, '${currentSearch}', currentFilters)" 
                        ${pagination.current_page >= pagination.total_pages ? 'disabled' : ''}>
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            `;
            
            container.innerHTML = paginationHTML;
        }
        
        // Search residents
        function searchResidents() {
            const searchTerm = document.getElementById('searchInput').value.trim();
            console.log('Searching for:', searchTerm);
            console.log('Current filters:', currentFilters);
            
            const spinner = document.getElementById('loadingSpinner');
            if (spinner) spinner.style.display = 'block';
            
            loadResidents(1, searchTerm, currentFilters);
        }
        
        // Handle search input (search on Enter key)
        function handleSearchInput(event) {
            if (event.key === 'Enter') {
                searchResidents();
            }
        }
        
        // Apply filters
        function applyFilters() {
            const filters = {
                gender: document.getElementById('genderFilter').value,
                purok: document.getElementById('purokFilter').value,
                voter_status: document.getElementById('voterFilter').value,
                civil_status: document.getElementById('civilStatusFilter').value,
                status: document.getElementById('statusFilter').value
            };
            
            console.log('Applying filters:', filters);
            const spinner = document.getElementById('loadingSpinner');
            if (spinner) spinner.style.display = 'block';
            loadResidents(1, currentSearch, filters);
        }
        
        // Clear all filters
        function clearFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('genderFilter').value = '';
            document.getElementById('purokFilter').value = '';
            document.getElementById('voterFilter').value = '';
            document.getElementById('civilStatusFilter').value = '';
            document.getElementById('statusFilter').value = '';
            
            currentFilters = {
                gender: '',
                purok: '',
                voter_status: '',
                civil_status: '',
                status: ''
            };
            
            // Set flag to prevent notification when clearing filters
            isClearingFilters = true;
            
            const spinner = document.getElementById('loadingSpinner');
            if (spinner) spinner.style.display = 'block';
            loadResidents(1, '', {});
        }
        
        // Update results info
        function updateResultsInfo(pagination) {
            const resultsInfo = document.getElementById('resultsInfo');
            if (resultsInfo) {
                const start = ((pagination.current_page - 1) * 10) + 1;
                const end = Math.min(pagination.current_page * 10, pagination.total_count);
                resultsInfo.textContent = `Showing ${start}-${end} of ${pagination.total_count} residents`;
            }
        }
        
        // View resident details
        function viewResident(id) {
            // Show loading
            showViewResidentModal();
            
            // Fetch resident data
            fetch(`../backend/api/residents/get.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        populateViewModal(
                            data.data.resident,
                            data.data.suspect_cases || [],
                            data.data.disabilities || [],
                            data.data.diseases || []
                        );
                    } else {
                        showError('Loading Failed', 'Failed to load resident data');
                        hideViewResidentModal();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Loading Error', 'An error occurred while loading resident data');
                    hideViewResidentModal();
                });
        }
        
        // Populate view modal with resident data
        function populateViewModal(resident, suspectCases = [], disabilities = [], diseases = []) {
            // Store resident ID for potential edit and delete actions
            document.getElementById('editFromViewBtn').setAttribute('data-resident-id', resident.Resident_ID);
            document.getElementById('deleteFromViewBtn').setAttribute('data-resident-id', resident.Resident_ID);
            
            // Display profile image - always show container with image or placeholder
            const imageContainer = document.getElementById('viewImageContainer');
            const residentImage = document.getElementById('viewResidentImage');
            
            // Always show the image container
            imageContainer.style.display = 'flex';
            
            if (resident.Image && resident.Image.trim() !== '' && resident.Image !== 'null') {
                // Check if image exists before displaying
                fetch(`../backend/api/residents/check_image.php?path=${encodeURIComponent(resident.Image)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.exists) {
                            residentImage.src = '../' + resident.Image;
                        } else {
                            // Show placeholder icon
                            residentImage.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgdmlld0JveD0iMCAwIDEwMCAxMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik01MCA2NUMzOC45NTQzIDY1IDMwIDU2LjA0NTcgMzAgNDVDMzAgMzMuOTU0MyAzOC45NTQzIDI1IDUwIDI1QzYxLjA0NTcgMjUgNzAgMzMuOTU0MyA3MCA0NUM3MCA1Ni4wNDU3IDYxLjA0NTcgNjUgNTAgNjVaIiBmaWxsPSIjOUI5QjlCIi8+CjxwYXRoIGQ9Ik0yMCA3NUMyMCA2Ni43MTU3IDI2LjcxNTcgNjAgMzUgNjBINjVDNzMuMjg0MyA2MCA4MCA2Ni43MTU3IDgwIDc1VjgwSDIwVjc1WiIgZmlsbD0iIzlCOUI5QiIvPgo8L3N2Zz4K';
                        }
                    })
                    .catch(error => {
                        console.log('Error checking image:', error);
                        // Show placeholder icon
                        residentImage.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgdmlld0JveD0iMCAwIDEwMCAxMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik01MCA2NUMzOC45NTQzIDY1IDMwIDU2LjA0NTcgMzAgNDVDMzAgMzMuOTU0MyAzOC45NTQzIDI1IDUwIDI1QzYxLjA0NTcgMjUgNzAgMzMuOTU0MyA3MCA0NUM3MCA1Ni4wNDU3IDYxLjA0NTcgNjUgNTAgNjVaIiBmaWxsPSIjOUI5QjlCIi8+CjxwYXRoIGQ9Ik0yMCA3NUMyMCA2Ni43MTU3IDI2LjcxNTcgNjAgMzUgNjBINjVDNzMuMjg0MyA2MCA4MCA2Ni43MTU3IDgwIDc1VjgwSDIwVjc1WiIgZmlsbD0iIzlCOUI5QiIvPgo8L3N2Zz4K';
                    });
            } else {
                // Show placeholder icon when no image
                residentImage.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgdmlld0JveD0iMCAwIDEwMCAxMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik01MCA2NUMzOC45NTQzIDY1IDMwIDU2LjA0NTcgMzAgNDVDMzAgMzMuOTU0MyAzOC45NTQzIDI1IDUwIDI1QzYxLjA0NTcgMjUgNzAgMzMuOTU0MyA3MCA0NUM3MCA1Ni4wNDU3IDYxLjA0NTcgNjUgNTAgNjVaIiBmaWxsPSIjOUI5QjlCIi8+CjxwYXRoIGQ9Ik0yMCA3NUMyMCA2Ni43MTU3IDI2LjcxNTcgNjAgMzUgNjBINjVDNzMuMjg0MyA2MCA4MCA2Ni43MTU3IDgwIDc1VjgwSDIwVjc1WiIgZmlsbD0iIzlCOUI5QiIvPgo8L3N2Zz4K';
            }
            
            // Personal Information - format names for display
            const firstName = capitalizeNames(resident.Firstname || '');
            const middleName = capitalizeNames(resident.Middlename || '');
            const lastName = capitalizeNames(resident.Lastname || '');
            const suffix = capitalizeNames(resident.Suffix || '');
            const fullName = `${firstName} ${middleName} ${lastName} ${suffix}`.trim();
            
            // Populate all fields
            document.getElementById('viewFullName').textContent = fullName;
            document.getElementById('viewGender').textContent = resident.Sex || '-';
            document.getElementById('viewCivilStatus').textContent = resident.Civil_Status || '-';
            document.getElementById('viewEducationalAttainment').textContent = resident.Educational_Attainment || '-';
            document.getElementById('viewCitizenship').textContent = resident.Citizenship || '-';
            document.getElementById('viewReligion').textContent = resident.Religion || '-';
            document.getElementById('viewPurok').textContent = resident.Purok_Name ? `Purok ${resident.Purok_Name}` : '-';
            document.getElementById('viewPhone').textContent = resident.Mobile_Number || 'Not provided';
            document.getElementById('viewEmail').textContent = resident.Email || 'Not provided';
            document.getElementById('viewVoterStatus').textContent = resident.Voter_Status || 'No';
            const occupation = resident.Occupation || resident.occupation || 'Not specified';
            document.getElementById('viewOccupation').textContent = occupation;
            document.getElementById('viewBusinessName').textContent = resident.Business_Name || 'Not provided';
            
            // Format birth date and calculate age
            if (resident.Birthdate && resident.Birthdate !== '0000-00-00') {
                const birthDate = new Date(resident.Birthdate);
                document.getElementById('viewBirthDate').textContent = birthDate.toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
                
                // Calculate age
                const today = new Date();
                let age = today.getFullYear() - birthDate.getFullYear();
                const monthDiff = today.getMonth() - birthDate.getMonth();
                if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                    age--;
                }
                document.getElementById('viewAge').textContent = age + ' years old';
            } else {
                document.getElementById('viewBirthDate').textContent = '-';
                document.getElementById('viewAge').textContent = '-';
            }
            
            // Status with proper styling
            const statusElement = document.getElementById('viewStatus');
            statusElement.textContent = resident.Status || '-';
            
            // Clear existing status classes
            statusElement.className = 'status-badge';
            
            // Apply status styling based on status
            if (resident.Status === 'Active') {
                statusElement.classList.add('active');
            } else if (resident.Status === 'Deceased') {
                statusElement.classList.add('deceased');
            }

            renderHealthConditions(disabilities, diseases);
            renderSuspectCases(suspectCases);
        }

        function renderHealthConditions(disabilities = [], diseases = []) {
            const section = document.getElementById('healthConditionsSection');
            const disabilityList = document.getElementById('disabilitiesList');
            const diseaseList = document.getElementById('diseasesList');
            const disabilityCount = document.getElementById('disabilitiesCount');
            const diseaseCount = document.getElementById('diseasesCount');

            if (!section || !disabilityList || !diseaseList || !disabilityCount || !diseaseCount) {
                return;
            }

            const hasAnyHealthRecords = (disabilities && disabilities.length > 0) || (diseases && diseases.length > 0);
            section.style.display = hasAnyHealthRecords ? 'block' : 'none';

            disabilityCount.textContent = disabilities ? disabilities.length : 0;
            diseaseCount.textContent = diseases ? diseases.length : 0;

            if (disabilities && disabilities.length > 0) {
                disabilityList.innerHTML = disabilities.map(record => {
                    const severity = (record.Level || record.level || '').toLowerCase();
                    let severityClass = 'severity-mild';
                    if (severity.includes('severe')) {
                        severityClass = 'severity-severe';
                    } else if (severity.includes('moderate')) {
                        severityClass = 'severity-moderate';
                    }

                    const identifiedDate = record.Date_Identified && record.Date_Identified !== '0000-00-00'
                        ? new Date(record.Date_Identified).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
                        : null;

                    const details = [
                        record.Level || null,
                        record.Status || null,
                        identifiedDate ? `Identified ${identifiedDate}` : null
                    ].filter(Boolean).join(' • ');

                    return `
                        <div class="health-pill ${severityClass}">
                            <div class="pill-title">${escapeHtml(record.Disability_name || 'Disability')}</div>
                            <div class="pill-meta">${details || 'No additional details'}</div>
                        </div>
                    `;
                }).join('');
            } else {
                disabilityList.innerHTML = '<span class="health-empty-text">No disability records</span>';
            }

            if (diseases && diseases.length > 0) {
                diseaseList.innerHTML = diseases.map(record => {
                    const treatmentStatus = (record.Treatment_Status || record.Treatment_required || '').toLowerCase();
                    let treatmentClass = '';
                    if (treatmentStatus.includes('treat')) {
                        treatmentClass = 'treatment-active';
                    } else if (treatmentStatus.includes('recover')) {
                        treatmentClass = 'treatment-recovered';
                    }

                    const diagnosedDate = record.Date_Diagnosed && record.Date_Diagnosed !== '0000-00-00'
                        ? new Date(record.Date_Diagnosed).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
                        : null;

                    const details = [
                        record.DiseaseType || null,
                        record.Treatment_Status || record.Treatment_required || null,
                        diagnosedDate ? `Diagnosed ${diagnosedDate}` : null
                    ].filter(Boolean).join(' • ');

                    return `
                        <div class="health-pill ${treatmentClass}">
                            <div class="pill-title">${escapeHtml(record.Disease_Name || 'Disease')}</div>
                            <div class="pill-meta">${details || 'No additional details'}</div>
                        </div>
                    `;
                }).join('');
            } else {
                diseaseList.innerHTML = '<span class="health-empty-text">No disease records</span>';
            }
        }

        function renderSuspectCases(cases = []) {
            const section = document.getElementById('suspectCasesSection');
            const list = document.getElementById('suspectCasesList');
            if (!section || !list) {
                return;
            }

            list.innerHTML = '';

            if (!cases || cases.length === 0) {
                section.style.display = 'none';
                return;
            }

            section.style.display = 'block';

            cases.forEach((caseItem) => {
                const filedDate = caseItem.blotterFileDate
                    ? new Date(caseItem.blotterFileDate).toLocaleDateString('en-US', {
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric'
                    })
                    : 'Not specified';

                const purok = caseItem.blotterPurok ? `Purok ${caseItem.blotterPurok}` : 'Purok not set';
                const handledBy = caseItem.Handled_by ? `Handled by: ${caseItem.Handled_by}` : '';
                const description = caseItem.blotterDescription || 'No details provided.';
                const statusLabel = caseItem.status || 'Pending';

                const card = document.createElement('div');
                card.className = 'suspect-case-card';
                card.innerHTML = `
                    <div class="suspect-case-header">
                        <span class="suspect-case-title">${caseItem.blotterCode || 'Blotter Case'}</span>
                        <span class="case-status-badge">${statusLabel}</span>
                    </div>
                    <div class="case-meta">Filed: ${filedDate} &bull; ${purok}</div>
                    ${handledBy ? `<div class="case-meta">${handledBy}</div>` : ''}
                    <p class="case-description">${description}</p>
                `;

                list.appendChild(card);
            });
        }
        
        // Edit resident from view modal
        function editResidentFromView() {
            const residentId = document.getElementById('editFromViewBtn').getAttribute('data-resident-id');
            hideViewResidentModal();
            
            // Small delay to ensure view modal is closed before opening edit modal
            setTimeout(() => {
                editResident(residentId);
            }, 100);
        }
        
        // Delete resident from view modal
        function deleteResidentFromView() {
            const residentId = document.getElementById('editFromViewBtn').getAttribute('data-resident-id');
            const residentName = document.getElementById('viewFullName').textContent;
            
            if (confirm(`Are you sure you want to delete resident "${residentName}"?\n\nThis action cannot be undone.`)) {
                hideViewResidentModal();
                deleteResidentById(residentId);
            }
        }
        
        // Delete resident function (from table)
        function deleteResident(id, name) {
            if (confirm(`Are you sure you want to delete resident "${name}"?\n\nThis action cannot be undone.`)) {
                // Get the delete button to show loading state
                const deleteBtn = event.target.closest('button');
                const originalHTML = deleteBtn.innerHTML;
                deleteBtn.disabled = true;
                deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                
                deleteResidentById(id, () => {
                    // Restore button on error
                    deleteBtn.disabled = false;
                    deleteBtn.innerHTML = originalHTML;
                });
            }
        }
        
        // Delete resident by ID (reusable function)
        function deleteResidentById(id, onError = null) {
            console.log('Attempting to delete resident ID:', id);
            
            fetch(`../backend/api/residents/delete.php?id=${id}`, {
                method: 'DELETE'
            })
            .then(response => {
                console.log('Delete response status:', response.status);
                console.log('Delete response headers:', response.headers);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                return response.json();
            })
            .then(data => {
                console.log('Delete response data:', data);
                
                if (data.success) {
                    // Show success message
                    showToast('Resident deleted successfully', 'success');
                    
                    // Reload residents list and restart auto-refresh
                    loadResidents(currentPage, currentSearch, currentFilters);
                    if (isAutoRefreshEnabled) {
                        startAutoRefresh();
                    }
                } else {
                    console.error('Delete failed:', data.message);
                    showError('Delete Failed', data.message || 'Unknown error occurred');
                    if (onError) onError();
                }
            })
            .catch(error => {
                console.error('Delete error:', error);
                showError('Delete Failed', 'An error occurred while deleting the resident: ' + error.message);
                if (onError) onError();
            });
        }
        
        // Edit resident function
        function editResident(id) {
            // Show loading
            showEditResidentModal();
            document.getElementById('editErrorAlert').style.display = 'none';
            document.getElementById('editSuccessAlert').style.display = 'none';
            
            // Fetch resident data
            fetch(`../backend/api/residents/get.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        populateEditForm(data.data.resident);
                    } else {
                        showError('Loading Failed', 'Failed to load resident data');
                        hideEditResidentModal();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Loading Error', 'An error occurred while loading resident data');
                    hideEditResidentModal();
                });
        }
        
        // Populate edit form with resident data
        function populateEditForm(resident) {
            // Reset image removal flag and clear file input
            document.getElementById('removeExistingImage').value = '0';
            document.getElementById('editResidentImage').value = '';

            document.getElementById('editResidentId').value = resident.Resident_ID;
            document.getElementById('editFirstname').value = resident.Firstname || '';
            document.getElementById('editMiddlename').value = resident.Middlename || '';
            document.getElementById('editLastname').value = resident.Lastname || '';
            document.getElementById('editSuffix').value = resident.Suffix || '';
            document.getElementById('editSex').value = resident.Sex || '';
            document.getElementById('editBirthdate').value = resident.Birthdate || '';
            document.getElementById('editCitizenship').value = resident.Citizenship || '';
            document.getElementById('editReligion').value = resident.Religion || '';
            document.getElementById('editCivilStatus').value = resident.Civil_Status || '';
            document.getElementById('editEducationalAttainment').value = resident.Educational_Attainment || '';
            
            // Handle occupation field (check if it's a predefined option or custom)
            const occupationSelect = document.getElementById('editOccupation');
            const predefinedOptions = Array.from(occupationSelect.options).map(option => option.value);
            const residentOccupation = resident.Occupation || resident.occupation || 'Not Specified';
            const editBusinessInput = document.getElementById('editBusinessName');
            if (editBusinessInput) {
                editBusinessInput.value = resident.Business_Name || '';
            }
            
            if (predefinedOptions.includes(residentOccupation)) {
                occupationSelect.value = residentOccupation;
                document.getElementById('editCustomOccupationGroup').style.display = 'none';
                document.getElementById('editCustomOccupation').value = '';
            } else {
                occupationSelect.value = 'Others';
                document.getElementById('editCustomOccupationGroup').style.display = 'block';
                document.getElementById('editCustomOccupation').value = residentOccupation;
            }
            
            toggleBusinessGroup(occupationSelect, document.getElementById('editBusinessNameGroup'), editBusinessInput);
            
            document.getElementById('editPurokName').value = resident.Purok_Name || '';
            document.getElementById('editVoterStatus').value = resident.Voter_Status || 'No';
            document.getElementById('editEmail').value = resident.Email || '';
            document.getElementById('editMobileNumber').value = resident.Mobile_Number || '';
            document.getElementById('editStatus').value = resident.Status || 'Active';
            
            // Load existing image if available
            if (resident.Image) {
                loadExistingImage(resident.Image, 'editImagePreview');
            } else {
                document.getElementById('editImagePreview').style.display = 'none';
            }
        }
        
        // Show error message in container
        function showErrorInContainer(message) {
            const container = document.getElementById('residentsTableContainer');
            container.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #dc3545;">
                    <i class="fas fa-exclamation-triangle fa-2x" style="margin-bottom: 15px;"></i>
                    <h3>Error Loading Residents</h3>
                    <p>${message}</p>
                    <button class="btn btn-primary" onclick="loadResidents()" style="margin-top: 15px;">
                        <i class="fas fa-refresh"></i> Retry
                    </button>
                </div>
            `;
        }
        // Form submission
        document.getElementById('residentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            
            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            
            // Clear previous errors
            document.querySelectorAll('.error-message').forEach(el => el.style.display = 'none');
            document.querySelectorAll('.alert').forEach(el => el.style.display = 'none');
            
            // Prepare form data
            const formData = new FormData(this);
            
            // Send request
            fetch('../backend/api/residents/create.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success toast and auto-refresh
                    showToast(data.message, 'success', 3000);
                    
                    // Reset form and refresh data immediately
                    document.getElementById('residentForm').reset();
                    document.getElementById('imagePreview').style.display = 'none';
                    hideAddResidentModal();
                    loadResidents(); // Immediate refresh after adding
                    if (isAutoRefreshEnabled) {
                        startAutoRefresh(); // Restart auto-refresh
                    }
                } else {
                    showError('Save Failed', data.message);
                    
                    if (data.errors) {
                        // Show field-specific errors in the modal
                        Object.keys(data.errors).forEach(field => {
                            const errorElement = document.getElementById(`${field}-error`);
                            if (errorElement) {
                                errorElement.textContent = data.errors[field];
                                errorElement.style.display = 'block';
                            }
                        });
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Save Failed', 'An error occurred while saving the resident');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });
        
        // Edit form submission
        let isUpdating = false; // Prevent concurrent updates from same user
        
        // Reset updating flag after 30 seconds as failsafe
        setInterval(() => {
            if (isUpdating) {
                console.log('Resetting stuck updating flag after 30 seconds');
                isUpdating = false;
            }
        }, 30000);
        
        document.getElementById('editResidentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Prevent multiple concurrent submissions from the same user only
            if (isUpdating) {
                console.log('Update already in progress from this user, please wait...');
                window.pusherManager?.showNotification('Please wait, update in progress...', 'warning');
                return;
            }
            
            const submitBtn = document.getElementById('editSubmitBtn');
            const originalText = submitBtn.innerHTML;
            
            // Set updating flag
            isUpdating = true;
            
            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            
            // Clear previous errors
            document.querySelectorAll('#editResidentModal .error-message').forEach(el => el.style.display = 'none');
            document.querySelectorAll('#editResidentModal .alert').forEach(el => el.style.display = 'none');
            
            // Prepare form data
            const formData = new FormData(this);
            
            // Add a timestamp to prevent caching
            formData.append('timestamp', Date.now());
            
            // Send request with timeout
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 30000); // 30 second timeout
            
            fetch('../backend/api/residents/update.php', {
                method: 'POST',
                body: formData,
                signal: controller.signal
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success toast and auto-refresh
                    showToast(data.message, 'success', 3000);
                    
                    // Close modal and refresh data immediately
                    hideEditResidentModal();
                    loadResidents(currentPage, currentSearch); // Immediate refresh after editing
                    if (isAutoRefreshEnabled) {
                        startAutoRefresh(); // Restart auto-refresh
                    }
                } else {
                    // Close the modal first to prevent the error popup from appearing behind it
                    hideEditResidentModal();
                    
                    // Then show the error popup
                    showError('Update Failed', data.message);
                    
                    if (data.errors) {
                        // Show edit-specific errors
                        Object.keys(data.errors).forEach(field => {
                            const errorElement = document.getElementById(`edit${field.charAt(0).toUpperCase() + field.slice(1)}-error`);
                            if (errorElement) {
                                errorElement.textContent = data.errors[field];
                                errorElement.style.display = 'block';
                            }
                        });
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                
                // Close the modal first to prevent the error popup from appearing behind it
                hideEditResidentModal();
                
                // Then show the error popup
                if (error.name === 'AbortError') {
                    showError('Update Failed', 'Request timed out. Please try again.');
                } else {
                    showError('Update Failed', 'An error occurred while updating the resident');
                }
            })
            .finally(() => {
                clearTimeout(timeoutId);
                isUpdating = false; // Clear updating flag
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });
        
        // Image preview functions
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            const previewImg = preview.querySelector('img');

            if (input.files && input.files[0]) {
                const file = input.files[0];

                // Validate file size (5MB max)
                if (file.size > 5 * 1024 * 1024) {
                    showError('File Too Large', 'File size must be less than 5MB');
                    input.value = '';
                    preview.style.display = 'none';
                    return;
                }

                // Validate file type
                if (!file.type.startsWith('image/')) {
                    showError('Invalid File Type', 'Please select a valid image file');
                    input.value = '';
                    preview.style.display = 'none';
                    return;
                }

                // If editing, reset the remove flag since we're uploading a new image
                if (previewId === 'editImagePreview') {
                    document.getElementById('removeExistingImage').value = '0';
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        }
        
        function removeImage(previewId) {
            const preview = document.getElementById(previewId);
            const previewImg = preview.querySelector('img');

            // Clear the file input
            if (previewId === 'imagePreview') {
                document.getElementById('resident_image').value = '';
            } else if (previewId === 'editImagePreview') {
                document.getElementById('editResidentImage').value = '';
                // Set flag to remove existing image
                document.getElementById('removeExistingImage').value = '1';
            }

            // Hide preview
            previewImg.src = '';
            preview.style.display = 'none';
        }
        
        // Load existing image in edit form
        function loadExistingImage(imagePath, previewId) {
            if (imagePath && imagePath.trim() !== '' && imagePath !== 'null') {
                // Check if image exists before loading
                fetch(`../backend/api/residents/check_image.php?path=${encodeURIComponent(imagePath)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.exists) {
                            const preview = document.getElementById(previewId);
                            const previewImg = preview.querySelector('img');
                            previewImg.src = '../' + imagePath;
                            preview.style.display = 'block';
                        } else {
                            // Hide preview if image doesn't exist
                            document.getElementById(previewId).style.display = 'none';
                        }
                    })
                    .catch(error => {
                        console.log('Error checking image:', error);
                        document.getElementById(previewId).style.display = 'none';
                    });
            } else {
                document.getElementById(previewId).style.display = 'none';
            }
        }
        
        // Load valid images for table display
        function loadValidImages() {
            const imageContainers = document.querySelectorAll('.resident-image-container');
            
            imageContainers.forEach(container => {
                const imagePath = container.getAttribute('data-image');
                const placeholder = container.querySelector('.image-placeholder');
                
                // Only proceed if imagePath exists and is not null/empty
                if (imagePath && imagePath.trim() !== '' && imagePath !== 'null') {
                    // Check if image exists before trying to load it
                    fetch(`../backend/api/residents/check_image.php?path=${encodeURIComponent(imagePath)}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.exists) {
                                // Image exists, replace placeholder with actual image
                                const img = document.createElement('img');
                                img.src = '../' + imagePath;
                                img.alt = 'Profile';
                                img.style.cssText = 'width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #ddd;';
                                placeholder.replaceWith(img);
                            }
                            // If image doesn't exist, keep the placeholder
                        })
                        .catch(error => {
                            console.log('Error checking image:', error);
                            // Keep placeholder on error
                        });
                }
                // If no image path, keep the placeholder
            });
        }
        
        // Prevent modal from opening when clicking on resident images
        function setupImageClickPrevention() {
            const imageContainers = document.querySelectorAll('.resident-image-container');
            
            imageContainers.forEach(container => {
                container.addEventListener('click', function(event) {
                    // Stop the event from bubbling up to parent elements
                    event.stopPropagation();
                    event.preventDefault();
                    
                    // Optionally show a tooltip or do nothing
                    console.log('Image clicked - modal prevented');
                });
                
                // Also prevent clicks on the image itself and placeholder
                const img = container.querySelector('img');
                const placeholder = container.querySelector('.image-placeholder');
                
                if (img) {
                    img.addEventListener('click', function(event) {
                        event.stopPropagation();
                        event.preventDefault();
                    });
                }
                
                if (placeholder) {
                    placeholder.addEventListener('click', function(event) {
                        event.stopPropagation();
                        event.preventDefault();
                    });
                }
            });
        }
        
        // Auto-refresh functions
        function startAutoRefresh() {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
            }
            
            autoRefreshInterval = setInterval(() => {
                if (isAutoRefreshEnabled && !document.hidden) {
                    // Only refresh if no modals are open
                    const openModals = document.querySelectorAll('.modal.show');
                    if (openModals.length === 0) {
                        loadResidentsQuietly();
                    }
                }
            }, REFRESH_INTERVAL);
        }
        
        function stopAutoRefresh() {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
                autoRefreshInterval = null;
            }
        }
        
        function toggleAutoRefresh() {
            isAutoRefreshEnabled = !isAutoRefreshEnabled;
            const indicator = document.getElementById('autoRefreshIndicator');
            if (indicator) {
                indicator.style.display = isAutoRefreshEnabled ? 'block' : 'none';
            }
            
            if (isAutoRefreshEnabled) {
                startAutoRefresh();
            } else {
                stopAutoRefresh();
            }
        }
        
        // Load residents without showing loading spinner (for auto-refresh)
        function loadResidentsQuietly() {
            let url = `../backend/api/residents/list.php?page=${currentPage}&search=${encodeURIComponent(currentSearch)}&limit=10`;
            
            if (currentFilters.gender) url += `&gender=${encodeURIComponent(currentFilters.gender)}`;
            if (currentFilters.purok) url += `&purok=${encodeURIComponent(currentFilters.purok)}`;
            if (currentFilters.voter_status) url += `&voter_status=${encodeURIComponent(currentFilters.voter_status)}`;
            if (currentFilters.civil_status) url += `&civil_status=${encodeURIComponent(currentFilters.civil_status)}`;
            if (currentFilters.status) url += `&status=${encodeURIComponent(currentFilters.status)}`;
            
            fetch(url)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const newDataHash = generateDataHash(data.data.residents);
                        if (lastDataHash && lastDataHash !== newDataHash) {
                            // Only show notification if we're not currently filtering, searching, or clearing filters
                            const isFiltering = currentSearch.trim() !== '' || 
                                              currentFilters.gender !== '' || 
                                              currentFilters.purok !== '' || 
                                              currentFilters.voter_status !== '' || 
                                              currentFilters.civil_status !== '' ||
                                              currentFilters.status !== '';
                            
                            if (!isFiltering && !isClearingFilters) {
                                showDataUpdateNotification();
                            }
                            lastDataHash = newDataHash;
                            displayResidents(data.data.residents);
                            displayPagination(data.data.pagination);
                            updateResultsInfo(data.data.pagination);
                        }
                        
                        // Reset the clearing filters flag after processing
                        isClearingFilters = false;
                    }
                })
                .catch(error => {
                    console.log('Auto-refresh error:', error);
                    // Silently fail for auto-refresh
                });
        }
        
        // Generate hash from residents data to detect changes
        function generateDataHash(residents) {
            const dataString = JSON.stringify(residents.map(r => ({
                id: r.id,
                first_name: r.first_name,
                last_name: r.last_name,
                updated_at: r.updated_at || r.created_at
            })));
            
            // Simple hash function
            let hash = 0;
            for (let i = 0; i < dataString.length; i++) {
                const char = dataString.charCodeAt(i);
                hash = ((hash << 5) - hash) + char;
                hash = hash & hash; // Convert to 32-bit integer
            }
            return hash.toString();
        }
        
        // Show notification when data updates
        function showDataUpdateNotification() {
            showToast('Data updated automatically', 'success', 3000);
        }
        
        // Custom popup system
        function showPopup(title, message, type = 'info', buttons = []) {
            return new Promise((resolve) => {
                // Remove existing popup
                const existingPopup = document.getElementById('customPopup');
                if (existingPopup) {
                    existingPopup.remove();
                }
                
                // Create popup overlay
                const overlay = document.createElement('div');
                overlay.id = 'customPopup';
                overlay.className = 'popup-overlay';
                
                // Create popup dialog
                const dialog = document.createElement('div');
                dialog.className = 'popup-dialog';
                
                // Get icon based on type
                let iconClass, iconBg;
                switch (type) {
                    case 'success':
                        iconClass = 'fas fa-check';
                        iconBg = 'success';
                        break;
                    case 'error':
                        iconClass = 'fas fa-times';
                        iconBg = 'error';
                        break;
                    case 'warning':
                        iconClass = 'fas fa-exclamation-triangle';
                        iconBg = 'warning';
                        break;
                    default:
                        iconClass = 'fas fa-info';
                        iconBg = 'info';
                }
                
                // Create popup content
                dialog.innerHTML = `
                    <div class="popup-header">
                        <div class="popup-icon ${iconBg}">
                            <i class="${iconClass}"></i>
                        </div>
                        <h3 class="popup-title">${title}</h3>
                    </div>
                    <div class="popup-body">
                        <p class="popup-message">${message}</p>
                    </div>
                    <div class="popup-buttons" id="popupFooter">
                        <!-- Buttons will be added here -->
                    </div>
                `;
                
                const footer = dialog.querySelector('#popupFooter');
                
                // Add buttons or default OK button
                if (buttons.length === 0) {
                    const okBtn = document.createElement('button');
                    okBtn.className = 'popup-btn popup-btn-primary';
                    okBtn.textContent = 'OK';
                    okBtn.onclick = () => {
                        closePopup();
                        resolve('ok');
                    };
                    footer.appendChild(okBtn);
                } else {
                    buttons.forEach(button => {
                        const btn = document.createElement('button');
                        btn.className = `popup-btn ${button.class || 'popup-btn-secondary'}`;
                        btn.textContent = button.text;
                        btn.onclick = () => {
                            closePopup();
                            resolve(button.value || button.text.toLowerCase());
                        };
                        footer.appendChild(btn);
                    });
                }
                
                overlay.appendChild(dialog);
                document.body.appendChild(overlay);
                
                // Close on overlay click
                overlay.onclick = (e) => {
                    if (e.target === overlay) {
                        closePopup();
                        resolve('dismiss');
                    }
                };
                
                // Close on Escape key
                const escapeHandler = (e) => {
                    if (e.key === 'Escape') {
                        closePopup();
                        resolve('dismiss');
                        document.removeEventListener('keydown', escapeHandler);
                    }
                };
                document.addEventListener('keydown', escapeHandler);
            });
        }
        
        function closePopup() {
            const popup = document.getElementById('customPopup');
            if (popup) {
                popup.style.animation = 'fadeOut 0.3s ease';
                setTimeout(() => popup.remove(), 300);
            }
        }
        
        // Toast notification system
        function showToast(message, type = 'info', duration = 5000) {
            // Remove existing notification
            const existingToast = document.getElementById('toastNotification');
            if (existingToast) {
                existingToast.remove();
            }
            
            // Get icon based on type
            let iconClass;
            switch (type) {
                case 'success':
                    iconClass = 'fas fa-check';
                    break;
                case 'error':
                    iconClass = 'fas fa-times';
                    break;
                case 'warning':
                    iconClass = 'fas fa-exclamation-triangle';
                    break;
                default:
                    iconClass = 'fas fa-info';
            }
            
            // Create toast
            const toast = document.createElement('div');
            toast.id = 'toastNotification';
            toast.className = `toast-notification ${type}`;
            
            // Only show close button for error and warning notifications, not for success
            const closeButton = (type === 'success') ? '' : `
                <button class="toast-close" onclick="this.parentNode.parentNode.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            toast.innerHTML = `
                <div class="toast-content">
                    <div class="toast-icon ${type}">
                        <i class="${iconClass}"></i>
                    </div>
                    <div class="toast-message">${message}</div>
                    ${closeButton}
                </div>
            `;
            
            document.body.appendChild(toast);
            
            // Auto remove after duration
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.style.animation = 'slideOut 0.3s ease';
                    setTimeout(() => toast.remove(), 300);
                }
            }, duration);
        }
        
        // Removed custom showConfirm function - using simple confirm() alerts instead
        
        // Success message
        function showSuccess(message, title = 'Success') {
            return showPopup(title, message, 'success');
        }
        
        // Error message
        function showError(title, message) {
            return showPopup(title, message, 'error');
        }
        
        // Name formatting functions
        function capitalizeFirstLetter(input) {
            if (!input || typeof input.value !== 'string') return;
            
            const originalValue = input.value;
            const cursorPosition = input.selectionStart;
            const trailingSpacesMatch = originalValue.match(/\s+$/);
            const trailingSpaces = trailingSpacesMatch ? trailingSpacesMatch[0] : '';
            const formattedValue = capitalizeNames(originalValue);
            const newValue = trailingSpaces ? `${formattedValue}${trailingSpaces}` : formattedValue;
            
            if (originalValue !== newValue) {
                input.value = newValue;
                
                if (typeof cursorPosition === 'number') {
                    const newCursorPosition = Math.min(cursorPosition, newValue.length);
                    input.setSelectionRange(newCursorPosition, newCursorPosition);
                }
            }
        }
        
        // Ensure capitalizeNames function is available (fallback if name-formatter.js not loaded)
        if (typeof capitalizeNames === 'undefined') {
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
        }

        function escapeHtml(text) {
            if (text === null || text === undefined) {
                return '';
            }
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
        
        // Pause auto-refresh when page is hidden
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                stopAutoRefresh();
            } else if (isAutoRefreshEnabled) {
                startAutoRefresh();
            }
        });
        
        // Handle occupation selection change for resident form
        function handleResidentOccupationChange() {
            const occupationSelect = document.getElementById('occupation');
            if (!occupationSelect) return;
            const customOccupationGroup = document.getElementById('customOccupationResidentGroup');
            const customOccupation = document.getElementById('customOccupationResident');
            const businessGroup = document.getElementById('businessNameResidentGroup');
            const businessInput = document.getElementById('business_name');
            
            if (occupationSelect.value === 'Others') {
                customOccupationGroup.style.display = 'block';
            } else {
                customOccupationGroup.style.display = 'none';
                customOccupation.value = '';
            }

            toggleBusinessGroup(occupationSelect, businessGroup, businessInput);
        }

        // Handle occupation selection change for edit form
        function handleEditOccupationChange() {
            const occupationSelect = document.getElementById('editOccupation');
            if (!occupationSelect) return;
            const customOccupationGroup = document.getElementById('editCustomOccupationGroup');
            const customOccupation = document.getElementById('editCustomOccupation');
            const businessGroup = document.getElementById('editBusinessNameGroup');
            const businessInput = document.getElementById('editBusinessName');
            
            if (occupationSelect.value === 'Others') {
                customOccupationGroup.style.display = 'block';
            } else {
                customOccupationGroup.style.display = 'none';
                customOccupation.value = '';
            }

            toggleBusinessGroup(occupationSelect, businessGroup, businessInput);
        }

        function shouldDisplayBusinessField(value) {
            if (!value) return false;
            return value.toLowerCase() === 'business owner';
        }

        function toggleBusinessGroup(selectEl, groupEl, inputEl) {
            if (!groupEl || !selectEl) return;
            const showField = shouldDisplayBusinessField(selectEl.value);
            groupEl.style.display = showField ? 'block' : 'none';
            if (!showField && inputEl) {
                inputEl.value = '';
            }
        }

        // Initialize dependent fields on load
        handleResidentOccupationChange();
    </script>
    
    <!-- Pusher JavaScript Library -->
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    
    <!-- Pusher Integration Module -->
    <script src="assets/js/pusher-integration.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/pusher-pages.js?v=<?php echo time(); ?>"></script>
    
    <!-- Initialize Pusher for this page -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Pusher for residents page
            PusherPageConfigs.initializePage('residents');
        });
    </script>
    
    <script src="assets/js/name-formatter.js"></script>
</body>
</html>
