<?php

function getDBConnection() {
    $host = 'localhost';
    $db   = 'barangay_system'; // change this to your database name
    $user = 'root';
    $pass = ''; // default XAMPP password

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass, [
            PDO::ATTR_TIMEOUT => 30,
            PDO::ATTR_PERSISTENT => false, // Disable persistent connections to avoid stale connections
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION wait_timeout=300, interactive_timeout=300, innodb_lock_wait_timeout=30"
        ]);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_AUTOCOMMIT, 1);
        
        // Test the connection
        $pdo->query("SELECT 1");
        error_log("Database connection established successfully");

        // --- Auto-migrations: ensure required columns exist (idempotent) ---
        try {
            // Ensure Image column exists on resident_information
            $check = $pdo->query("SHOW COLUMNS FROM resident_information LIKE 'Image'");
            if ($check->rowCount() === 0) {
                try {
                    // Try to add after Mobile_Number if it exists
                    $pdo->exec("ALTER TABLE resident_information ADD COLUMN Image VARCHAR(255) DEFAULT NULL AFTER Mobile_Number");
                } catch (PDOException $e) {
                    // Fallback: add without positioning if AFTER target is missing
                    $pdo->exec("ALTER TABLE resident_information ADD COLUMN Image VARCHAR(255) DEFAULT NULL");
                }
            }
        } catch (PDOException $e) {
            // Log but do not block app startup
            error_log('Auto-migration (Image column) failed: ' . $e->getMessage());
        }

        try {
            // Ensure Voter_Status column exists on resident_information
            $check = $pdo->query("SHOW COLUMNS FROM resident_information LIKE 'Voter_Status'");
            if ($check->rowCount() === 0) {
                try {
                    // Try to add after Purok_Name if it exists
                    $pdo->exec("ALTER TABLE resident_information ADD COLUMN Voter_Status ENUM('Yes','No') DEFAULT 'No' AFTER Purok_Name");
                } catch (PDOException $e) {
                    // Fallback: add without positioning if AFTER target is missing
                    $pdo->exec("ALTER TABLE resident_information ADD COLUMN Voter_Status ENUM('Yes','No') DEFAULT 'No'");
                }
            }
        } catch (PDOException $e) {
            // Log but do not block app startup
            error_log('Auto-migration (Voter_Status column) failed: ' . $e->getMessage());
        }

        try {
            // Ensure Educational_Attainment column exists on resident_information
            $check = $pdo->query("SHOW COLUMNS FROM resident_information LIKE 'Educational_Attainment'");
            if ($check->rowCount() === 0) {
                try {
                    // Try to add after Civil_Status if it exists
                    $pdo->exec("ALTER TABLE resident_information ADD COLUMN Educational_Attainment ENUM('No Formal Education','Elementary Level (Not Completed)','Elementary Graduate','High School Level','High School Graduate','Senior High School Graduate','College Level','College Graduate','Postgraduate') DEFAULT NULL AFTER Civil_Status");
                    error_log('Auto-migration: Educational_Attainment column added successfully');
                } catch (PDOException $e) {
                    // Fallback: add without positioning if AFTER target is missing
                    $pdo->exec("ALTER TABLE resident_information ADD COLUMN Educational_Attainment ENUM('No Formal Education','Elementary Level (Not Completed)','Elementary Graduate','High School Level','High School Graduate','Senior High School Graduate','College Level','College Graduate','Postgraduate') DEFAULT NULL");
                    error_log('Auto-migration: Educational_Attainment column added successfully (fallback)');
                }
            }
        } catch (PDOException $e) {
            // Log but do not block app startup
            error_log('Auto-migration (Educational_Attainment column) failed: ' . $e->getMessage());
        }

        try {
            // Ensure Head_Name column exists on households for UI friendly labels
            $check = $pdo->query("SHOW COLUMNS FROM households LIKE 'Head_Name'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE households ADD COLUMN Head_Name VARCHAR(255) DEFAULT NULL AFTER Head_Resident_ID");
                // Best effort backfill from resident reference if available
                $pdo->exec("
                    UPDATE households h
                    LEFT JOIN resident_information r ON h.Head_Resident_ID = r.Resident_ID
                    SET h.Head_Name = TRIM(CONCAT_WS(' ', r.Firstname, r.Lastname))
                    WHERE h.Head_Resident_ID IS NOT NULL
                ");
                error_log('Auto-migration: Head_Name column added to households table');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (Head_Name column on households) failed: ' . $e->getMessage());
        }
        try {
            // Backfill any missing head names using resident reference when possible
            $check = $pdo->query("SHOW COLUMNS FROM households LIKE 'Head_Name'");
            if ($check->rowCount() > 0) {
                $pdo->exec("
                    UPDATE households h
                    LEFT JOIN resident_information r ON h.Head_Resident_ID = r.Resident_ID
                    SET h.Head_Name = TRIM(CONCAT_WS(' ', r.Firstname, r.Lastname))
                    WHERE h.Head_Name IS NULL AND h.Head_Resident_ID IS NOT NULL
                ");
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (Head_Name backfill) failed: ' . $e->getMessage());
        }

        try {
            // Ensure blotterCode column exists for blotters (used throughout UI)
            $check = $pdo->query("SHOW COLUMNS FROM blotters LIKE 'blotterCode'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE blotters ADD COLUMN blotterCode VARCHAR(50) NOT NULL AFTER Blotter_ID");
                error_log('Auto-migration: blotterCode column added to blotters table');
            }
            // Backfill missing codes using fallback pattern
            $pdo->exec("
                UPDATE blotters
                SET blotterCode = CONCAT('B-', YEAR(IFNULL(blotterFileDate, dateCreated)), '-', LPAD(Blotter_ID, 3, '0'))
                WHERE blotterCode IS NULL OR blotterCode = ''
            ");
        } catch (PDOException $e) {
            error_log('Auto-migration (blotterCode column) failed: ' . $e->getMessage());
        }

        try {
            // Ensure resident_businesses table exists for normalized business data
            $pdo->exec("CREATE TABLE IF NOT EXISTS resident_businesses (
                Business_ID INT AUTO_INCREMENT PRIMARY KEY,
                Resident_ID INT NOT NULL,
                Business_Name VARCHAR(255) NOT NULL,
                Business_Type VARCHAR(255) DEFAULT NULL,
                Business_Address VARCHAR(255) DEFAULT NULL,
                Business_Description TEXT DEFAULT NULL,
                dateCreated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_resident_business (Resident_ID, Business_Name),
                KEY idx_business_resident (Resident_ID),
                CONSTRAINT fk_business_resident FOREIGN KEY (Resident_ID) REFERENCES resident_information(Resident_ID) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        } catch (PDOException $e) {
            error_log('Auto-migration (resident_businesses table) failed: ' . $e->getMessage());
        }

        try {
            // Ensure user_accounts table exists for public website authentication
            $check = $pdo->query("SHOW TABLES LIKE 'user_accounts'");
            if ($check->rowCount() === 0) {
                $pdo->exec("CREATE TABLE user_accounts (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    resident_id INT NOT NULL,
                    email VARCHAR(255) NOT NULL UNIQUE,
                    password_hash VARCHAR(255) NOT NULL,
                    status ENUM('pending','approved','declined','active','inactive','suspended') DEFAULT 'active',
                    role ENUM('admin','user') DEFAULT 'user',
                    id_type VARCHAR(50) DEFAULT NULL,
                    id_number VARCHAR(100) DEFAULT NULL,
                    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    last_login TIMESTAMP NULL,
                    FOREIGN KEY (resident_id) REFERENCES resident_information(Resident_ID) ON DELETE CASCADE,
                    INDEX idx_email (email),
                    INDEX idx_resident_id (resident_id),
                    INDEX idx_status (status)
                )");
                error_log('Auto-migration: user_accounts table created successfully');
            }
        } catch (PDOException $e) {
            // Log but do not block app startup
            error_log('Auto-migration (user_accounts table) failed: ' . $e->getMessage());
        }

        try {
            // Add ID verification columns if they don't exist
            $idVerificationColumns = [
                'id_image_front_path' => "ALTER TABLE user_accounts ADD COLUMN id_image_front_path VARCHAR(255) DEFAULT NULL",
                'id_image_back_path' => "ALTER TABLE user_accounts ADD COLUMN id_image_back_path VARCHAR(255) DEFAULT NULL",
                'id_type' => "ALTER TABLE user_accounts ADD COLUMN id_type VARCHAR(50) DEFAULT NULL", 
                'id_number' => "ALTER TABLE user_accounts ADD COLUMN id_number VARCHAR(100) DEFAULT NULL",
                'submitted_at' => "ALTER TABLE user_accounts ADD COLUMN submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
            ];

            foreach ($idVerificationColumns as $column => $sql) {
                $check = $pdo->query("SHOW COLUMNS FROM user_accounts LIKE '$column'");
                if ($check->rowCount() === 0) {
                    $pdo->exec($sql);
                    error_log("Auto-migration: $column column added to user_accounts table");
                }
            }
        } catch (PDOException $e) {
            // Log but do not block app startup
            error_log('Auto-migration (ID verification columns) failed: ' . $e->getMessage());
        }

        try {
            // Ensure role column exists on user_accounts for role-based access (admin/user)
            $check = $pdo->query("SHOW COLUMNS FROM user_accounts LIKE 'role'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE user_accounts ADD COLUMN role ENUM('admin','user') DEFAULT 'user' AFTER status");
                error_log('Auto-migration: role column added to user_accounts table');
            }
        } catch (PDOException $e) {
            // Log but do not block app startup
            error_log('Auto-migration (role column on user_accounts) failed: ' . $e->getMessage());
        }

        try {
            // Update status enum to include approval statuses
            $pdo->exec("ALTER TABLE user_accounts MODIFY COLUMN status ENUM('pending','approved','declined','active','inactive','suspended') DEFAULT 'active'");
        } catch (PDOException $e) {
            // Log but do not block app startup - this might fail if already updated
            error_log('Auto-migration (status enum update) note: ' . $e->getMessage());
        }

        try {
            // Ensure email verification columns exist (and mark existing accounts as verified)
            $check = $pdo->query("SHOW COLUMNS FROM user_accounts LIKE 'email_verified'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE user_accounts ADD COLUMN email_verified TINYINT(1) DEFAULT 0 AFTER status");
                $pdo->exec("UPDATE user_accounts SET email_verified = 1");
                error_log('Auto-migration: email_verified column added to user_accounts table');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (email_verified column) failed: ' . $e->getMessage());
        }

        try {
            $check = $pdo->query("SHOW COLUMNS FROM user_accounts LIKE 'email_verified_at'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE user_accounts ADD COLUMN email_verified_at TIMESTAMP NULL DEFAULT NULL AFTER email_verified");
                error_log('Auto-migration: email_verified_at column added to user_accounts table');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (email_verified_at column) failed: ' . $e->getMessage());
        }

        try {
            // Remove unused token columns from user_accounts table
            $tokenColumns = ['verification_token', 'reset_token', 'reset_expires'];
            foreach ($tokenColumns as $column) {
                $check = $pdo->query("SHOW COLUMNS FROM user_accounts LIKE '$column'");
                if ($check->rowCount() > 0) {
                    $pdo->exec("ALTER TABLE user_accounts DROP COLUMN $column");
                    error_log("Auto-migration: $column column removed from user_accounts table");
                }
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (remove token columns) failed: ' . $e->getMessage());
        }

        try {
            // Ensure email verification tokens table exists
            $pdo->exec("CREATE TABLE IF NOT EXISTS email_verification_tokens (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_account_id INT NOT NULL,
                token_type ENUM('link','code') DEFAULT 'link',
                token_hash CHAR(64) NOT NULL,
                expires_at TIMESTAMP NOT NULL,
                used_at TIMESTAMP NULL DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY idx_token_hash (token_hash),
                INDEX idx_user_account_id (user_account_id),
                CONSTRAINT fk_email_verification_user FOREIGN KEY (user_account_id) REFERENCES user_accounts(id) ON DELETE CASCADE
            )");
            error_log('Auto-migration: email_verification_tokens table ensured');
        } catch (PDOException $e) {
            error_log('Auto-migration (email_verification_tokens table) failed: ' . $e->getMessage());
        }

        try {
            // Ensure token_type column exists on email_verification_tokens for backwards compatibility
            $check = $pdo->query("SHOW COLUMNS FROM email_verification_tokens LIKE 'token_type'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE email_verification_tokens ADD COLUMN token_type ENUM('link','code') DEFAULT 'link' AFTER user_account_id");
                error_log('Auto-migration: token_type column added to email_verification_tokens table');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (token_type column) failed: ' . $e->getMessage());
        }

        try {
            // Ensure password reset tokens table exists
            $pdo->exec("CREATE TABLE IF NOT EXISTS password_reset_tokens (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_account_id INT NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at TIMESTAMP NOT NULL,
                used_at TIMESTAMP NULL DEFAULT NULL,
                request_ip VARCHAR(45) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY idx_prt_token_hash (token_hash),
                INDEX idx_prt_user_id (user_account_id),
                CONSTRAINT fk_password_reset_user FOREIGN KEY (user_account_id) REFERENCES user_accounts(id) ON DELETE CASCADE
            )");
            error_log('Auto-migration: password_reset_tokens table ensured');
        } catch (PDOException $e) {
            error_log('Auto-migration (password_reset_tokens table) failed: ' . $e->getMessage());
        }


        try {
            // Remove redundant personal information columns from user_accounts
            $redundantAccountColumns = ['firstname', 'lastname', 'mobile_number'];
            foreach ($redundantAccountColumns as $column) {
                $check = $pdo->query("SHOW COLUMNS FROM user_accounts LIKE '$column'");
                if ($check->rowCount() > 0) {
                    $pdo->exec("ALTER TABLE user_accounts DROP COLUMN `$column`");
                    error_log("Auto-migration: $column column dropped from user_accounts table");
                }
            }

            // Ensure registration_date column exists for tracking approvals
            $check = $pdo->query("SHOW COLUMNS FROM user_accounts LIKE 'registration_date'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE user_accounts ADD COLUMN registration_date DATE DEFAULT NULL AFTER last_login");
                error_log('Auto-migration: registration_date column added to user_accounts table');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (user account column adjustments) failed: ' . $e->getMessage());
        }

        // Note: certificate_requests table is deprecated - using Request + Certificate tables instead

        try {
            // Add archive column to request table if it doesn't exist
            $check = $pdo->query("SHOW COLUMNS FROM request LIKE 'archived'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE request ADD COLUMN archived TINYINT(1) DEFAULT 0 AFTER Status");
                error_log('Auto-migration: archived column added to request table');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (add archived column to request table) failed: ' . $e->getMessage());
        }

        try {
            // Ensure decline_reason column exists for request table
            $check = $pdo->query("SHOW COLUMNS FROM request LIKE 'decline_reason'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE request ADD COLUMN decline_reason TEXT DEFAULT NULL AFTER Status");
                error_log('Auto-migration: decline_reason column added to request table');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (add decline_reason column) failed: ' . $e->getMessage());
        }

        try {
            // Ensure Business_ID column and constraint exist on request table
            $check = $pdo->query("SHOW COLUMNS FROM request LIKE 'Business_ID'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE request ADD COLUMN Business_ID INT(11) DEFAULT NULL AFTER Certificate_ID");
                error_log('Auto-migration: Business_ID column added to request table');
            }

            // Ensure index exists
            $pdo->exec("ALTER TABLE request ADD KEY idx_business_id (Business_ID)");

            // Ensure FK exists (ignore if already there)
            $pdo->exec("ALTER TABLE request ADD CONSTRAINT fk_request_business FOREIGN KEY (Business_ID) REFERENCES resident_businesses(Business_ID) ON DELETE SET NULL");
        } catch (PDOException $e) {
            error_log('Auto-migration (Business_ID column/FK) note: ' . $e->getMessage());
        }

        try {
            // Drop redundant denormalized columns if they still exist
            $redundantColumns = ['Business_Name', 'Business_Type', 'Business_Address', 'Business_Description', 'full_name'];
            foreach ($redundantColumns as $column) {
                $check = $pdo->query("SHOW COLUMNS FROM request LIKE '$column'");
                if ($check->rowCount() > 0) {
                    $pdo->exec("ALTER TABLE request DROP COLUMN `$column`");
                    error_log("Auto-migration: $column column dropped from request table");
                }
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (drop redundant request columns) failed: ' . $e->getMessage());
        }

        try {
            // Drop deprecated Form_Data column from request table if it still exists
            $check = $pdo->query("SHOW COLUMNS FROM request LIKE 'Form_Data'");
            if ($check->rowCount() > 0) {
                $pdo->exec("ALTER TABLE request DROP COLUMN Form_Data");
                error_log('Auto-migration: Form_Data column dropped from request table');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (drop Form_Data column from request table) failed: ' . $e->getMessage());
        }

        try {
            // Drop deprecated business_request_details table if it exists
            $pdo->exec("DROP TABLE IF EXISTS business_request_details");
        } catch (PDOException $e) {
            error_log('Auto-migration (drop business_request_details table) failed: ' . $e->getMessage());
        }

        try {
            // Drop deprecated clearance_request_details table if it exists
            $pdo->exec("DROP TABLE IF EXISTS clearance_request_details");
        } catch (PDOException $e) {
            error_log('Auto-migration (drop clearance_request_details table) failed: ' . $e->getMessage());
        }

        try {
            // Drop deprecated indigency_request_details table if it exists
            $pdo->exec("DROP TABLE IF EXISTS indigency_request_details");
        } catch (PDOException $e) {
            error_log('Auto-migration (drop indigency_request_details table) failed: ' . $e->getMessage());
        }

        try {
            // Drop legacy request_data column if it still exists
            $check = $pdo->query("SHOW COLUMNS FROM request LIKE 'request_data'");
            if ($check->rowCount() > 0) {
                $pdo->exec("ALTER TABLE request DROP COLUMN request_data");
                error_log('Auto-migration: request_data column removed from request table');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (remove request_data column) failed: ' . $e->getMessage());
        }

        try {
            // Remove certificate_templates table if it exists (no longer needed)
            $check = $pdo->query("SHOW TABLES LIKE 'certificate_templates'");
            if ($check->rowCount() > 0) {
                $pdo->exec("DROP TABLE certificate_templates");
                error_log('Auto-migration: certificate_templates table removed (using static templates now)');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (remove certificate_templates table) failed: ' . $e->getMessage());
        }

        try {
            // Ensure blotters table exists
            $check = $pdo->query("SHOW TABLES LIKE 'blotters'");
            if ($check->rowCount() === 0) {
                $pdo->exec("CREATE TABLE blotters (
                    Blotter_ID INT AUTO_INCREMENT PRIMARY KEY,
                    blotterCode VARCHAR(50) UNIQUE NOT NULL,
                    blotterTime DATETIME NOT NULL,
                    blotterDescription TEXT NOT NULL,
                    blotterPurok VARCHAR(10) NOT NULL,
                    status ENUM('Pending', 'Under Investigation', 'Resolved', 'Closed') DEFAULT 'Pending',
                    blotterFileDate DATE NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )");
                error_log('Auto-migration: blotters table created');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (blotters table) failed: ' . $e->getMessage());
        }

        try {
            // Ensure non_resident table exists for non-resident participants
            $check = $pdo->query("SHOW TABLES LIKE 'non_resident'");
            if ($check->rowCount() === 0) {
                $pdo->exec("CREATE TABLE non_resident (
                    NonResident_ID INT AUTO_INCREMENT PRIMARY KEY,
                    First_name VARCHAR(100) NOT NULL,
                    Middle_name VARCHAR(100) DEFAULT NULL,
                    Last_name VARCHAR(100) NOT NULL,
                    Address TEXT DEFAULT NULL,
                    Sex ENUM('Male','Female','Other') DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )");
                error_log('Auto-migration: non_resident table created');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (non_resident table) failed: ' . $e->getMessage());
        }

        try {
            // Ensure blotter_reference table exists (used by Blotter model)
            $check = $pdo->query("SHOW TABLES LIKE 'blotter_reference'");
            if ($check->rowCount() === 0) {
                $pdo->exec("CREATE TABLE blotter_reference (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    blotterCode VARCHAR(50) NOT NULL,
                    Non_Resident_ID INT DEFAULT NULL,
                    Resident_ID INT DEFAULT NULL,
                    Blotter_ID INT NOT NULL,
                    isResident TINYINT(1) DEFAULT 0,
                    Handled_by VARCHAR(255) DEFAULT NULL,
                    Role ENUM('Complainant','Suspect','Witness','Other') DEFAULT 'Witness',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (Blotter_ID) REFERENCES blotters(Blotter_ID) ON DELETE CASCADE,
                    FOREIGN KEY (Resident_ID) REFERENCES resident_information(Resident_ID) ON DELETE SET NULL,
                    FOREIGN KEY (Non_Resident_ID) REFERENCES non_resident(NonResident_ID) ON DELETE SET NULL
                )");
                error_log('Auto-migration: blotter_reference table created');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (blotter_reference table) failed: ' . $e->getMessage());
        }

        try {
            // Ensure blotter_reference has blotterCode column for joins
            $check = $pdo->query("SHOW COLUMNS FROM blotter_reference LIKE 'blotterCode'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE blotter_reference ADD COLUMN blotterCode VARCHAR(50) DEFAULT NULL AFTER id");
                error_log('Auto-migration: blotterCode column added to blotter_reference');
            }
            $pdo->exec("
                UPDATE blotter_reference br
                INNER JOIN blotters b ON br.Blotter_ID = b.Blotter_ID
                SET br.blotterCode = b.blotterCode
                WHERE br.blotterCode IS NULL OR br.blotterCode = ''
            ");
            try {
                $pdo->exec("ALTER TABLE blotter_reference MODIFY COLUMN blotterCode VARCHAR(50) NOT NULL");
            } catch (PDOException $e) {
                // leave as nullable if constraint fails; column now exists
                error_log('Auto-migration (blotter_reference blotterCode NOT NULL) note: ' . $e->getMessage());
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (blotter_reference blotterCode column) failed: ' . $e->getMessage());
        }

        try {
            // Ensure blotter_reference tracks resident/non-resident flag
            $check = $pdo->query("SHOW COLUMNS FROM blotter_reference LIKE 'isResident'");
            if ($check->rowCount() === 0) {
                $pdo->exec("ALTER TABLE blotter_reference ADD COLUMN isResident TINYINT(1) DEFAULT 0 AFTER Blotter_ID");
                error_log('Auto-migration: isResident column added to blotter_reference');
            }
            // Backfill: mark rows with Resident_ID as residents
            $pdo->exec("
                UPDATE blotter_reference
                SET isResident = CASE WHEN Resident_ID IS NOT NULL THEN 1 ELSE 0 END
            ");
        } catch (PDOException $e) {
            error_log('Auto-migration (blotter_reference isResident column) failed: ' . $e->getMessage());
        }

        try {
            // Ensure barangay_officials table exists
            $check = $pdo->query("SHOW TABLES LIKE 'barangay_officials'");
            if ($check->rowCount() === 0) {
                $pdo->exec("CREATE TABLE barangay_officials (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    fullname VARCHAR(255) NOT NULL,
                    position VARCHAR(100) NOT NULL,
                    chairmanship VARCHAR(255) DEFAULT NULL,
                    contact_number VARCHAR(20) DEFAULT NULL,
                    email VARCHAR(255) DEFAULT NULL,
                    address TEXT DEFAULT NULL,
                    status ENUM('Active', 'Inactive', 'Archived') DEFAULT 'Active',
                    term VARCHAR(50) DEFAULT NULL,
                    term_start DATE DEFAULT NULL,
                    term_end DATE DEFAULT NULL,
                    position_description TEXT DEFAULT NULL,
                    image VARCHAR(255) DEFAULT NULL,
                    is_archived TINYINT(1) DEFAULT 0,
                    archived_at DATETIME DEFAULT NULL,
                    archived_reason VARCHAR(255) DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )");
                error_log('Auto-migration: barangay_officials table created');
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (barangay_officials table) failed: ' . $e->getMessage());
        }

        try {
            // Add missing columns to barangay_officials if they don't exist
            $missingColumns = [
                'contact_number' => "ALTER TABLE barangay_officials ADD COLUMN contact_number VARCHAR(20) DEFAULT NULL",
                'email' => "ALTER TABLE barangay_officials ADD COLUMN email VARCHAR(255) DEFAULT NULL", 
                'address' => "ALTER TABLE barangay_officials ADD COLUMN address TEXT DEFAULT NULL",
                'status' => "ALTER TABLE barangay_officials ADD COLUMN status ENUM('Active', 'Inactive', 'Archived') DEFAULT 'Active'",
                'term_start' => "ALTER TABLE barangay_officials ADD COLUMN term_start DATE DEFAULT NULL AFTER term",
                'term_end' => "ALTER TABLE barangay_officials ADD COLUMN term_end DATE DEFAULT NULL AFTER term_start",
                'is_archived' => "ALTER TABLE barangay_officials ADD COLUMN is_archived TINYINT(1) DEFAULT 0 AFTER image",
                'archived_at' => "ALTER TABLE barangay_officials ADD COLUMN archived_at DATETIME DEFAULT NULL AFTER is_archived",
                'archived_reason' => "ALTER TABLE barangay_officials ADD COLUMN archived_reason VARCHAR(255) DEFAULT NULL AFTER archived_at"
            ];

            foreach ($missingColumns as $column => $sql) {
                $check = $pdo->query("SHOW COLUMNS FROM barangay_officials LIKE '$column'");
                if ($check->rowCount() === 0) {
                    $pdo->exec($sql);
                    error_log("Auto-migration: $column column added to barangay_officials table");
                }
            }

            try {
                $pdo->exec("ALTER TABLE barangay_officials MODIFY COLUMN status ENUM('Active', 'Inactive', 'Archived') DEFAULT 'Active'");
            } catch (PDOException $e) {
                error_log('Auto-migration (barangay_officials status enum update) note: ' . $e->getMessage());
            }
        } catch (PDOException $e) {
            error_log('Auto-migration (barangay_officials columns) failed: ' . $e->getMessage());
        }

        try {
            // Add unique constraints to prevent duplicate residents
            // Check if constraints already exist before adding them
            
            // Check for unique_email constraint
            $result = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS 
                                  WHERE TABLE_SCHEMA = DATABASE() 
                                  AND TABLE_NAME = 'resident_information' 
                                  AND CONSTRAINT_NAME = 'unique_email'");
            if ($result->rowCount() === 0) {
                $pdo->exec("ALTER TABLE resident_information ADD CONSTRAINT unique_email UNIQUE (Email)");
                error_log('Auto-migration: unique_email constraint added to resident_information');
            }

            // Check for unique_mobile constraint
            $result = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS 
                                  WHERE TABLE_SCHEMA = DATABASE() 
                                  AND TABLE_NAME = 'resident_information' 
                                  AND CONSTRAINT_NAME = 'unique_mobile'");
            if ($result->rowCount() === 0) {
                $pdo->exec("ALTER TABLE resident_information ADD CONSTRAINT unique_mobile UNIQUE (Mobile_Number)");
                error_log('Auto-migration: unique_mobile constraint added to resident_information');
            }

            // Check for unique_person constraint (name + birthdate)
            $result = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS 
                                  WHERE TABLE_SCHEMA = DATABASE() 
                                  AND TABLE_NAME = 'resident_information' 
                                  AND CONSTRAINT_NAME = 'unique_person'");
            if ($result->rowCount() === 0) {
                $pdo->exec("ALTER TABLE resident_information ADD CONSTRAINT unique_person UNIQUE (Firstname, Lastname, Birthdate)");
                error_log('Auto-migration: unique_person constraint added to resident_information');
            }

            // Add indexes for faster duplicate checking
            $result = $pdo->query("SHOW INDEX FROM resident_information WHERE Key_name = 'idx_name_birthdate'");
            if ($result->rowCount() === 0) {
                $pdo->exec("CREATE INDEX idx_name_birthdate ON resident_information (Firstname, Lastname, Birthdate)");
                error_log('Auto-migration: idx_name_birthdate index added to resident_information');
            }

            $result = $pdo->query("SHOW INDEX FROM resident_information WHERE Key_name = 'idx_email_mobile'");
            if ($result->rowCount() === 0) {
                $pdo->exec("CREATE INDEX idx_email_mobile ON resident_information (Email, Mobile_Number)");
                error_log('Auto-migration: idx_email_mobile index added to resident_information');
            }

        } catch (PDOException $e) {
            // Log but do not block app startup - constraints might fail if duplicates exist
            error_log('Auto-migration (duplicate prevention constraints) note: ' . $e->getMessage());
        }

        return $pdo;
    } catch (PDOException $e) {
        // For API calls, we want to return JSON, not die with HTML.
        // So we re-throw the exception to be caught by the calling script's error handler.
        throw new PDOException("Database connection failed: " . $e->getMessage());
    }
}

// For backward compatibility, create a global $pdo variable
$pdo = getDBConnection();
?>
