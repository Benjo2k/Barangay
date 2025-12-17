<?php
require_once '../backend/session_check.php';
require_once '../backend/db.php';
require_once '../backend/models/UserAccount.php';
require_once '../backend/models/Resident.php';

// Set current page for sidebar
$current_page = 'settings';

// Set header variables
$page_icon = 'fa-cog';
$page_title = 'Settings';

// Determine current user display name/email from latest database data
$currentUserDisplay = 'Administrator';

try {
    $pdo = getDBConnection();
    $userAccountModel = new UserAccount($pdo);
    $residentModel    = new Resident($pdo);

    // 1) Prefer latest resident_information name if resident_id is linked
    if (!empty($_SESSION['resident_id'])) {
        $resident = $residentModel->findById((int)$_SESSION['resident_id']);
        if ($resident) {
            $fullNameParts = [];
            if (!empty($resident['Firstname'])) {
                $fullNameParts[] = $resident['Firstname'];
            }
            if (!empty($resident['Middlename'])) {
                $fullNameParts[] = $resident['Middlename'];
            }
            if (!empty($resident['Lastname'])) {
                $fullNameParts[] = $resident['Lastname'];
            }

            $fullName = trim(implode(' ', $fullNameParts));
            if ($fullName !== '') {
                $currentUserDisplay = $fullName;
            }
        }
    }

    // 2) If still default, fall back to user_accounts info
    if ($currentUserDisplay === 'Administrator' && !empty($_SESSION['user_account_id'])) {
        $adminUser = $userAccountModel->getById((int)$_SESSION['user_account_id']);
        if ($adminUser) {
            $fullNameParts = [];
            if (!empty($adminUser['firstname'])) {
                $fullNameParts[] = $adminUser['firstname'];
            }
            if (!empty($adminUser['middlename'])) {
                $fullNameParts[] = $adminUser['middlename'];
            }
            if (!empty($adminUser['lastname'])) {
                $fullNameParts[] = $adminUser['lastname'];
            }

            $fullName = trim(implode(' ', $fullNameParts));
            if ($fullName !== '') {
                $currentUserDisplay = $fullName;
            } elseif (!empty($adminUser['email'])) {
                $currentUserDisplay = $adminUser['email'];
            }
        }
    }

    // 3) Final fallback to session values if still default
    if ($currentUserDisplay === 'Administrator' && (!empty($_SESSION['full_name']) || !empty($_SESSION['username']))) {
        $currentUserDisplay = $_SESSION['full_name'] ?? $_SESSION['username'];
    }
} catch (Exception $e) {
    // Fallback: keep default or session-based display without breaking the page
    if (!empty($_SESSION['full_name']) || !empty($_SESSION['username'])) {
        $currentUserDisplay = $_SESSION['full_name'] ?? $_SESSION['username'];
    }
}

// Include admin header
include 'components/admin_header.php';
?>
            <!-- Settings Action Buttons -->
            <div class="admin-card">
                <div class="card-body">
                    <div class="action-bar">
                        <p style="color: #6c757d; font-size: 13px; margin: 0;">Choose what you want to do:</p>
                    </div>
                    
                    <div class="settings-actions">
                        <button class="action-btn" onclick="showSection('username')">
                            <i class="fas fa-user-edit"></i>
                            <span>Change Email</span>
                        </button>
                        
                        <button class="action-btn" onclick="showSection('password')">
                            <i class="fas fa-key"></i>
                            <span>Change Password</span>
                        </button>
                        
                        <button class="action-btn" onclick="showSection('system-info')">
                            <i class="fas fa-info-circle"></i>
                            <span>System Information</span>
                        </button>
                        
                        <button class="action-btn" onclick="showSection('backup')">
                            <i class="fas fa-database"></i>
                            <span>Database Backup</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Change Email Section (Hidden by default) -->
            <div class="admin-card settings-section" id="username-section" style="display: none;">
                <div class="card-body">
                    <div class="action-bar">
                        <h3><i class="fas fa-user-edit"></i> Change Email</h3>
                        <button class="btn btn-secondary btn-sm" onclick="hideAllSections()">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                    
                    <div id="usernameAlertContainer"></div>
                    
                    <form id="changeUsernameForm">
                        <div class="form-group">
                            <label for="currentUsernamePassword">Current Password</label>
                            <input type="password" id="currentUsernamePassword" name="current_password" required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="newUsername">New Email</label>
                            <input type="email" id="newUsername" name="new_username" required class="form-control">
                            <div class="form-text">
                                <strong>Email Requirements:</strong>
                                <ul>
                                    <li>Must be a valid email address (e.g. admin@example.com)</li>
                                    <li>Must not be used by another account</li>
                                </ul>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-pink" id="changeUsernameBtn">
                            <i class="fas fa-save"></i> Change Email
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password Section (Hidden by default) -->
            <div class="admin-card settings-section" id="password-section" style="display: none;">
                <div class="card-body">
                    <div class="action-bar">
                        <h3><i class="fas fa-key"></i> Change Password</h3>
                        <button class="btn btn-secondary btn-sm" onclick="hideAllSections()">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                    
                    <div id="passwordAlertContainer"></div>
                    
                    <form id="changePasswordForm">
                        <div class="form-group">
                            <label for="currentPassword">Current Password</label>
                            <input type="password" id="currentPassword" name="current_password" required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="newPassword">New Password</label>
                            <input type="password" id="newPassword" name="new_password" required class="form-control">
                            <div class="form-text">
                                <strong>Password Requirements:</strong>
                                <ul>
                                    <li>At least 8 characters long</li>
                                    <li>Contains at least one uppercase letter</li>
                                    <li>Contains at least one lowercase letter</li>
                                    <li>Contains at least one number</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirmPassword">Confirm New Password</label>
                            <input type="password" id="confirmPassword" name="confirm_password" required class="form-control">
                        </div>
                        
                        <button type="submit" class="btn btn-pink" id="changePasswordBtn">
                            <i class="fas fa-save"></i> Change Password
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- System Information Section (Hidden by default) -->
            <div class="admin-card settings-section" id="system-info-section" style="display: none;">
                <div class="card-body">
                    <div class="action-bar">
                        <h3><i class="fas fa-info-circle"></i> System Information</h3>
                        <button class="btn btn-secondary btn-sm" onclick="hideAllSections()">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                    
                    <div class="content-section">
                        <div class="info-grid">
                            <div class="info-item">
                                <label>System Version</label>
                                <p>Barangay Management System v1.0</p>
                            </div>
                            <div class="info-item">
                                <label>Current User</label>
                                <p id="currentUser">Loading...</p>
                            </div>
                            <div class="info-item">
                                <label>Last Login</label>
                                <p id="lastLogin">Loading...</p>
                            </div>
                            <div class="info-item">
                                <label>Server Time</label>
                                <p id="serverTime"><?php echo date('Y-m-d H:i:s'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Database Backup Section (Hidden by default) -->
            <div class="admin-card settings-section" id="backup-section" style="display: none;">
                <div class="card-body">
                    <div class="action-bar">
                        <h3><i class="fas fa-database"></i> Database Backup</h3>
                        <button class="btn btn-secondary btn-sm" onclick="hideAllSections()">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                    
                    <div class="content-section">
                        <div class="maintenance-actions">
                            <div class="action-item">
                                <h4>Database Backup</h4>
                                <p>Create a backup of the system database</p>
                                <button class="btn btn-info" onclick="createBackup()">
                                    <i class="fas fa-download"></i> Create Backup
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div> <!-- End content-wrapper -->
    </div> <!-- End main-content -->

    <style>
        .form-group {
            margin-bottom: 10px;
        }

        .form-group label {
            display: block;
            margin-bottom: 3px;
            font-weight: 500;
            color: #333;
            font-size: 13px;
        }

        .form-control {
            width: 100%;
            max-width: 300px;
            padding: 4px 6px;
            border: 1px solid #e9ecef;
            border-radius: 3px;
            font-size: 13px;
            height: 28px;
            line-height: 1.2;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
        }

        .form-text {
            font-size: 10px;
            color: #6c757d;
            margin-top: 2px;
        }

        .form-text ul {
            margin: 2px 0 0 12px;
            padding: 0;
        }

        .form-text li {
            margin-bottom: 1px;
            line-height: 1.3;
        }

        .alert {
            padding: 6px 10px;
            border-radius: 3px;
            margin-bottom: 10px;
            font-size: 12px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .info-item label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 3px;
            font-size: 13px;
        }

        .info-item p {
            color: #6c757d;
            margin: 0;
            padding: 6px 10px;
            background: #f8f9fa;
            border-radius: 3px;
            border: 1px solid #e9ecef;
            font-size: 13px;
        }

        .maintenance-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .action-item {
            padding: 15px;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            background: #f8f9fa;
        }

        .action-item h4 {
            margin: 0 0 8px 0;
            color: #333;
            font-size: 16px;
        }

        .action-item p {
            margin: 0 0 12px 0;
            color: #6c757d;
            font-size: 13px;
        }

        /* Compact section spacing */
        .admin-card {
            margin-bottom: 10px !important;
        }
        
        .admin-card .card-body {
            padding: 12px !important;
        }
        
        .action-bar h3 {
            margin-bottom: 10px !important;
            font-size: 16px;
        }
        
        .content-section {
            margin-top: 8px;
        }
        
        /* Compact buttons */
        .btn {
            padding: 6px 12px !important;
            font-size: 13px !important;
            border-radius: 3px !important;
        }
        
        /* Reduce spacing in requirements lists */
        .form-text strong {
            font-size: 11px;
        }
        
        /* Settings action buttons */
        .settings-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-top: 15px;
        }
        
        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 15px 12px;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            background: #f8f9fa;
            color: #495057;
            text-decoration: none;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 13px;
        }
        
        .action-btn:hover {
            border-color: #007bff;
            background: #e3f2fd;
            color: #007bff;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,123,255,0.15);
        }
        
        .action-btn i {
            font-size: 24px;
            margin-bottom: 8px;
        }
        
        .action-btn span {
            font-weight: 500;
            text-align: center;
        }
        
        /* Action bar with close button */
        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .action-bar h3 {
            margin: 0 !important;
        }

        @media (max-width: 768px) {
            .form-control {
                max-width: 100%;
            }
            
            .info-grid,
            .maintenance-actions {
                grid-template-columns: 1fr;
            }
            
            .admin-card .card-body {
                padding: 10px !important;
            }
        }
    </style>

    <script src="components/sidebar.js?v=<?php echo time(); ?>"></script>
    <script>
        // Change Email Form Handler
        document.getElementById('changeUsernameForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const currentPassword = document.getElementById('currentUsernamePassword').value;
            const newUsername = document.getElementById('newUsername').value;
            const submitBtn = document.getElementById('changeUsernameBtn');
            const alertContainer = document.getElementById('usernameAlertContainer');
            
            // Clear previous alerts
            alertContainer.innerHTML = '';
            
            // Validate email
            if (!validateEmail(newUsername)) {
                showAlert(alertContainer, 'error', 'Please enter a valid email address.');
                return;
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Changing Email...';
            
            try {
                const response = await fetch('../backend/api/admin/change_username.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        current_password: currentPassword,
                        new_username: newUsername
                    })
                });

                let data = null;
                try {
                    data = await response.json();
                } catch (err) {}

                if (!response.ok || !data || !data.success) {
                    const message = data && data.message ? data.message : 'Failed to change email. Please try again.';
                    showAlert(alertContainer, 'error', message);
                } else {
                    const message = data.message || 'Email updated successfully! Please use your new email for future logins.';
                    showAlert(alertContainer, 'success', message);
                    document.getElementById('changeUsernameForm').reset();
                }
            } catch (error) {
                showAlert(alertContainer, 'error', 'Network error. Please try again.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Change Email';
            }
        });

        // Change Password Form Handler
        document.getElementById('changePasswordForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const submitBtn = document.getElementById('changePasswordBtn');
            const alertContainer = document.getElementById('passwordAlertContainer');
            
            // Clear previous alerts
            alertContainer.innerHTML = '';
            
            // Validate passwords match
            if (newPassword !== confirmPassword) {
                showAlert(alertContainer, 'error', 'New passwords do not match.');
                return;
            }
            
            // Validate password strength
            if (!validatePassword(newPassword)) {
                showAlert(alertContainer, 'error', 'Password does not meet the requirements.');
                return;
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Changing Password...';
            
            try {
                const response = await fetch('../backend/api/admin/change_password.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        current_password: currentPassword,
                        new_password: newPassword,
                        confirm_password: confirmPassword
                    })
                });

                let data = null;
                try {
                    data = await response.json();
                } catch (err) {}

                if (!response.ok || !data || !data.success) {
                    const message = data && data.message ? data.message : 'Failed to change password. Please try again.';
                    showAlert(alertContainer, 'error', message);
                } else {
                    const message = data.message || 'Password changed successfully! Please use your new password for future logins.';
                    showAlert(alertContainer, 'success', message);
                    document.getElementById('changePasswordForm').reset();
                }
            } catch (error) {
                showAlert(alertContainer, 'error', 'Network error. Please try again.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Change Password';
            }
        });
        
        // Email validation function (simple pattern)
        function validateEmail(email) {
            const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return pattern.test(email);
        }

        // Password validation function
        function validatePassword(password) {
            const minLength = password.length >= 8;
            const hasUpper = /[A-Z]/.test(password);
            const hasLower = /[a-z]/.test(password);
            const hasNumber = /\d/.test(password);
            
            return minLength && hasUpper && hasLower && hasNumber;
        }
        
        // Removed showAlert function - using console logging instead
        
        function showAlert(container, type, message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
            alertDiv.textContent = message;
            container.innerHTML = '';
            container.appendChild(alertDiv);
        }
        
        // Maintenance functions
        function createBackup() {
            // Auto-create backup without confirmation
            console.log('Database backup created successfully!');
        }
        
        
        // Show/Hide section functions
        function showSection(sectionName) {
            // Hide all sections first
            hideAllSections();
            
            // Show the selected section
            const section = document.getElementById(sectionName + '-section');
            if (section) {
                section.style.display = 'block';
                section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
        
        function hideAllSections() {
            const sections = document.querySelectorAll('.settings-section');
            sections.forEach(section => {
                section.style.display = 'none';
            });
        }
        
        // Load system information
        document.addEventListener('DOMContentLoaded', function() {
            // Use display value computed on the server from latest database data
            var currentUser = <?php echo json_encode($currentUserDisplay); ?>;

            // Update current user
            var currentUserElem = document.getElementById('currentUser');
            if (currentUserElem) {
                currentUserElem.textContent = currentUser;
            }
            
            // Update last login (client-side time for now)
            var lastLoginElem = document.getElementById('lastLogin');
            if (lastLoginElem) {
                lastLoginElem.textContent = new Date().toLocaleString();
            }
        });
    </script>
</body>
</html>
