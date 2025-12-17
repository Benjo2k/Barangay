<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../db.php';

$connection = $pdo ?? getDBConnection();

class DemoDataSeeder
{
    private PDO $pdo;
    private array $residentIds = [];
    private array $residentMeta = [];
    private array $officialIds = [];
    private array $organizationIds = [];
    private array $certificateIds = [];
    private array $nonResidentIds = [];
    private array $blotterIds = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function run(): void
    {
        $this->log('Starting demo data seeding...');

        $this->ensureOrganizationLeaderColumn();
        $this->seedResidents();
        $this->seedHouseholds();
        $this->seedOfficials();
        $this->seedAnnouncements();
        $this->seedOrganizations();
        $this->seedOrganizationMembers();
        $this->seedDisabilities();
        $this->seedContagiousDiseases();
        $this->seedCertificates();
        $this->seedCertificateRequests();
        $this->seedNonResidents();
        $this->seedBlotters();
        $this->seedUserAccounts();

        $this->log('Demo data seeding finished.');
    }

    private function log(string $message): void
    {
        echo '[' . date('H:i:s') . "] {$message}\n";
    }

    private function ensureOrganizationLeaderColumn(): void
    {
        try {
            $columnCheck = $this->pdo->query("SHOW COLUMNS FROM organization LIKE 'Resident_ID'");
            if ($columnCheck->rowCount() === 0) {
                $this->log('Adding Resident_ID column to organization table...');
                $this->pdo->exec("ALTER TABLE organization ADD COLUMN Resident_ID INT NULL AFTER Contact_Info");
                $this->pdo->exec(
                    "ALTER TABLE organization ADD CONSTRAINT fk_organization_resident
                     FOREIGN KEY (Resident_ID) REFERENCES resident_information(Resident_ID)
                     ON DELETE SET NULL"
                );
            }
        } catch (PDOException $e) {
            $this->log('Organization table already has Resident_ID column or FK (skipping change)');
        }
    }

    private function seedResidents(): void
    {
        $residents = [
            [
                'key' => 'ramon',
                'firstname' => 'Ramon',
                'middlename' => 'Santos',
                'lastname' => 'Delos Reyes',
                'suffix' => null,
                'sex' => 'Male',
                'birthdate' => '1980-03-22',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Married',
                'education' => 'College Graduate',
                'occupation' => 'Barangay Captain',
                'purok' => '1',
                'voter_status' => 'Yes',
                'email' => 'ramon.delosreyes@example.com',
                'mobile' => '09170000001',
                'status' => 'Active'
            ],
            [
                'key' => 'elena',
                'firstname' => 'Elena',
                'middlename' => 'Marquez',
                'lastname' => 'Ramos',
                'suffix' => null,
                'sex' => 'Female',
                'birthdate' => '1986-07-14',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Married',
                'education' => 'College Graduate',
                'occupation' => 'Barangay Secretary',
                'purok' => '2',
                'voter_status' => 'Yes',
                'email' => 'elena.ramos@example.com',
                'mobile' => '09170000002',
                'status' => 'Active'
            ],
            [
                'key' => 'nina',
                'firstname' => 'Nina',
                'middlename' => 'Soriano',
                'lastname' => 'Velasco',
                'suffix' => null,
                'sex' => 'Female',
                'birthdate' => '1992-11-05',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Single',
                'education' => 'College Level',
                'occupation' => 'Nurse',
                'purok' => '3',
                'voter_status' => 'Yes',
                'email' => 'nina.velasco@example.com',
                'mobile' => '09170000003',
                'status' => 'Active'
            ],
            [
                'key' => 'marco',
                'firstname' => 'Marco',
                'middlename' => 'Dizon',
                'lastname' => 'Dela Cruz',
                'suffix' => null,
                'sex' => 'Male',
                'birthdate' => '1998-02-17',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Single',
                'education' => 'Senior High School Graduate',
                'occupation' => 'Youth Development Worker',
                'purok' => '4',
                'voter_status' => 'Yes',
                'email' => 'marco.delacruz@example.com',
                'mobile' => '09170000004',
                'status' => 'Active'
            ],
            [
                'key' => 'estella',
                'firstname' => 'Estella',
                'middlename' => 'Garcia',
                'lastname' => 'Navarro',
                'suffix' => null,
                'sex' => 'Female',
                'birthdate' => '1958-09-12',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Widowed',
                'education' => 'High School Graduate',
                'occupation' => 'Senior Citizen Association President',
                'purok' => '5',
                'voter_status' => 'Yes',
                'email' => 'estella.navarro@example.com',
                'mobile' => '09170000005',
                'status' => 'Active'
            ],
            [
                'key' => 'antonio',
                'firstname' => 'Antonio',
                'middlename' => 'Lopez',
                'lastname' => 'Villoria',
                'suffix' => null,
                'sex' => 'Male',
                'birthdate' => '1975-04-03',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Married',
                'education' => 'High School Graduate',
                'occupation' => 'Tricycle Driver',
                'purok' => '6',
                'voter_status' => 'Yes',
                'email' => 'antonio.villoria@example.com',
                'mobile' => '09170000006',
                'status' => 'Active'
            ],
            [
                'key' => 'luisa',
                'firstname' => 'Luisa',
                'middlename' => 'Ferrer',
                'lastname' => 'Domingo',
                'suffix' => null,
                'sex' => 'Female',
                'birthdate' => '2001-12-01',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Single',
                'education' => 'College Level',
                'occupation' => 'Student Volunteer',
                'purok' => '7',
                'voter_status' => 'No',
                'email' => 'luisa.domingo@example.com',
                'mobile' => '09170000007',
                'status' => 'Active'
            ],
            [
                'key' => 'victor',
                'firstname' => 'Victor',
                'middlename' => 'Tan',
                'lastname' => 'Soriano',
                'suffix' => null,
                'sex' => 'Male',
                'birthdate' => '1965-05-28',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Married',
                'education' => 'College Graduate',
                'occupation' => 'Business Owner',
                'purok' => '3',
                'voter_status' => 'Yes',
                'email' => 'victor.soriano@example.com',
                'mobile' => '09170000008',
                'status' => 'Active'
            ],
            [
                'key' => 'miguela',
                'firstname' => 'Miguela',
                'middlename' => 'Pascual',
                'lastname' => 'Reyes',
                'suffix' => null,
                'sex' => 'Female',
                'birthdate' => '1995-10-30',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Married',
                'education' => 'College Graduate',
                'occupation' => 'Barangay Nutrition Scholar',
                'purok' => '2',
                'voter_status' => 'Yes',
                'email' => 'miguela.reyes@example.com',
                'mobile' => '09170000009',
                'status' => 'Active'
            ],
            [
                'key' => 'daniel',
                'firstname' => 'Daniel',
                'middlename' => 'Flores',
                'lastname' => 'Agustin',
                'suffix' => null,
                'sex' => 'Male',
                'birthdate' => '2004-06-15',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Single',
                'education' => 'Senior High School Graduate',
                'occupation' => 'SK Councilor',
                'purok' => '4',
                'voter_status' => 'Yes',
                'email' => 'daniel.agustin@example.com',
                'mobile' => '09170000010',
                'status' => 'Active'
            ],
            [
                'key' => 'rosa',
                'firstname' => 'Rosa',
                'middlename' => 'Julian',
                'lastname' => 'Miranda',
                'suffix' => null,
                'sex' => 'Female',
                'birthdate' => '1949-01-18',
                'citizenship' => 'Filipino',
                'religion' => 'Catholic',
                'civil_status' => 'Widowed',
                'education' => 'Elementary Graduate',
                'occupation' => 'Community Elder',
                'purok' => '1',
                'voter_status' => 'Yes',
                'email' => 'rosa.miranda@example.com',
                'mobile' => '09170000011',
                'status' => 'Deceased'
            ],
        ];

        $selectStmt = $this->pdo->prepare("SELECT Resident_ID FROM resident_information WHERE Email = :email");
        $insertStmt = $this->pdo->prepare(
            "INSERT INTO resident_information (
                Firstname, Middlename, Lastname, Suffix, Sex, Birthdate, Citizenship, Religion,
                Civil_Status, Educational_Attainment, Occupation, Purok_Name, Voter_Status,
                Email, Mobile_Number, Status
            ) VALUES (
                :firstname, :middlename, :lastname, :suffix, :sex, :birthdate, :citizenship, :religion,
                :civil_status, :education, :occupation, :purok, :voter_status,
                :email, :mobile, :status
            )"
        );

        $inserted = 0;
        foreach ($residents as $resident) {
            $selectStmt->execute([':email' => $resident['email']]);
            $existingId = $selectStmt->fetchColumn();
            if ($existingId) {
                $this->residentIds[$resident['key']] = (int)$existingId;
                $this->residentMeta[$resident['key']] = [
                    'firstname' => $resident['firstname'],
                    'lastname' => $resident['lastname']
                ];
                continue;
            }

            $insertStmt->execute([
                ':firstname' => $resident['firstname'],
                ':middlename' => $resident['middlename'],
                ':lastname' => $resident['lastname'],
                ':suffix' => $resident['suffix'],
                ':sex' => $resident['sex'],
                ':birthdate' => $resident['birthdate'],
                ':citizenship' => $resident['citizenship'],
                ':religion' => $resident['religion'],
                ':civil_status' => $resident['civil_status'],
                ':education' => $resident['education'],
                ':occupation' => $resident['occupation'],
                ':purok' => $resident['purok'],
                ':voter_status' => $resident['voter_status'],
                ':email' => $resident['email'],
                ':mobile' => $resident['mobile'],
                ':status' => $resident['status'],
            ]);

            $residentId = (int)$this->pdo->lastInsertId();
            $this->residentIds[$resident['key']] = $residentId;
            $this->residentMeta[$resident['key']] = [
                'firstname' => $resident['firstname'],
                'lastname' => $resident['lastname']
            ];
            $inserted++;
        }

        $this->log("Residents ready ({$inserted} added).");
    }

    private function seedHouseholds(): void
    {
        $households = [
            [
                'head' => 'Delos Reyes Family',
                'members' => [
                    ['key' => 'ramon', 'role' => 'Head'],
                    ['key' => 'elena', 'role' => 'Spouse'],
                    ['key' => 'nina', 'role' => 'Relative'],
                ]
            ],
            [
                'head' => 'Purok 4 Youth Flat',
                'members' => [
                    ['key' => 'marco', 'role' => 'Head'],
                    ['key' => 'luisa', 'role' => 'Member'],
                    ['key' => 'daniel', 'role' => 'Member'],
                ]
            ],
            [
                'head' => 'Navarro Compound',
                'members' => [
                    ['key' => 'estella', 'role' => 'Head'],
                    ['key' => 'antonio', 'role' => 'Family Driver'],
                    ['key' => 'victor', 'role' => 'Neighbor Representative'],
                    ['key' => 'rosa', 'role' => 'Elder'],
                ]
            ],
        ];

        $selectHousehold = $this->pdo->prepare("SELECT Household_ID FROM households WHERE Head_Name = :head");
        $insertHousehold = $this->pdo->prepare("INSERT INTO households (Head_Name) VALUES (:head)");

        $selectAssignment = $this->pdo->prepare(
            "SELECT Assignment_ID FROM assignments WHERE Household_ID = :household AND Resident_ID = :resident"
        );
        $insertAssignment = $this->pdo->prepare(
            "INSERT INTO assignments (Household_ID, Resident_ID, Role, DateAssigned)
             VALUES (:household, :resident, :role, CURDATE())"
        );

        $householdInserts = 0;
        $memberLinks = 0;

        foreach ($households as $household) {
            $selectHousehold->execute([':head' => $household['head']]);
            $householdId = $selectHousehold->fetchColumn();
            if (!$householdId) {
                $insertHousehold->execute([':head' => $household['head']]);
                $householdId = (int)$this->pdo->lastInsertId();
                $householdInserts++;
            }

            foreach ($household['members'] as $member) {
                if (!isset($this->residentIds[$member['key']])) {
                    continue;
                }
                $residentId = $this->residentIds[$member['key']];

                $selectAssignment->execute([
                    ':household' => $householdId,
                    ':resident' => $residentId
                ]);
                if ($selectAssignment->fetchColumn()) {
                    continue;
                }

                $insertAssignment->execute([
                    ':household' => $householdId,
                    ':resident' => $residentId,
                    ':role' => $member['role'],
                ]);
                $memberLinks++;
            }
        }

        $this->log("Households ready ({$householdInserts} new, {$memberLinks} member records).");
    }

    private function seedOfficials(): void
    {
        $officials = [
            [
                'fullname' => 'Carlos Dizon',
                'position' => 'Punong Barangay',
                'chairmanship' => 'Overall Governance',
                'term' => '2023-2026',
                'description' => 'Barangay Captain overseeing all programs',
            ],
            [
                'fullname' => 'Elena Ramos',
                'position' => 'Barangay Secretary',
                'chairmanship' => 'Administration',
                'term' => '2023-2026',
                'description' => 'Records management and documentation',
            ],
            [
                'fullname' => 'Victor Soriano',
                'position' => 'Barangay Treasurer',
                'chairmanship' => 'Finance and Budget',
                'term' => '2023-2026',
                'description' => 'Responsible for barangay funds',
            ],
            [
                'fullname' => 'Nina Velasco',
                'position' => 'Barangay Kagawad',
                'chairmanship' => 'Health and Sanitation',
                'term' => '2023-2026',
                'description' => 'Leads local health initiatives',
            ],
            [
                'fullname' => 'Antonio Villoria',
                'position' => 'Barangay Kagawad',
                'chairmanship' => 'Peace and Order',
                'term' => '2023-2026',
                'description' => 'Coordinates tanod and patrol operations',
            ],
            [
                'fullname' => 'Miguela Reyes',
                'position' => 'Barangay Kagawad',
                'chairmanship' => 'Women and Children',
                'term' => '2023-2026',
                'description' => 'Advocates for women and children welfare',
            ],
            [
                'fullname' => 'Marco Dela Cruz',
                'position' => 'SK Chairman',
                'chairmanship' => 'Youth Development',
                'term' => '2023-2026',
                'description' => 'Heads Sangguniang Kabataan projects',
            ],
            [
                'fullname' => 'Estella Navarro',
                'position' => 'Barangay Kagawad',
                'chairmanship' => 'Senior Citizens Affairs',
                'term' => '2023-2026',
                'description' => 'Represents the senior citizen sector',
            ],
            [
                'fullname' => 'Luisa Domingo',
                'position' => 'Barangay Kagawad',
                'chairmanship' => 'Education and Culture',
                'term' => '2023-2026',
                'description' => 'Handles educational support programs',
            ],
        ];

        $selectOfficial = $this->pdo->prepare("SELECT id FROM barangay_officials WHERE fullname = :fullname");
        $insertOfficial = $this->pdo->prepare(
            "INSERT INTO barangay_officials (fullname, chairmanship, position, term, position_description, status)
             VALUES (:fullname, :chairmanship, :position, :term, :description, 'Active')"
        );

        $inserted = 0;
        foreach ($officials as $official) {
            $selectOfficial->execute([':fullname' => $official['fullname']]);
            $id = $selectOfficial->fetchColumn();
            if ($id) {
                continue;
            }

            $insertOfficial->execute([
                ':fullname' => $official['fullname'],
                ':chairmanship' => $official['chairmanship'],
                ':position' => $official['position'],
                ':term' => $official['term'],
                ':description' => $official['description'],
            ]);
            $inserted++;
        }

        $stmt = $this->pdo->query("SELECT id, fullname FROM barangay_officials");
        $this->officialIds = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $this->officialIds[$row['fullname']] = (int)$row['id'];
        }

        $this->log("Officials ready ({$inserted} added, " . count($this->officialIds) . " total tracked).");
    }

    private function seedAnnouncements(): void
    {
        $announcements = [
            [
                'title' => 'Barangay Night Patrol Orientation',
                'content' => 'Reminder for residents about the nightly roving schedule and curfew enforcement.',
                'type' => 'announcement',
                'official' => 'Carlos Dizon',
                'date' => '2024-02-05 09:00:00'
            ],
            [
                'title' => 'Expanded Vaccination Drive',
                'content' => 'Health center offers free flu and pneumonia vaccines for senior citizens every Friday.',
                'type' => 'program',
                'official' => 'Nina Velasco',
                'date' => '2024-02-08 08:00:00'
            ],
            [
                'title' => 'Disaster Preparedness Drill',
                'content' => 'Community drill covering earthquake and fire evacuation procedures.',
                'type' => 'event',
                'official' => 'Antonio Villoria',
                'date' => '2024-02-12 14:30:00'
            ],
            [
                'title' => 'Youth Leadership Summit',
                'content' => 'Two-day camp for SK leaders and volunteers focusing on project planning.',
                'type' => 'program',
                'official' => 'Marco Dela Cruz',
                'date' => '2024-02-20 10:00:00'
            ],
            [
                'title' => 'Senior Citizens Fitness Session',
                'content' => 'Weekly tai-chi and wellness talk hosted at the covered court.',
                'type' => 'event',
                'official' => 'Estella Navarro',
                'date' => '2024-02-22 07:30:00'
            ],
        ];

        $selectAnnouncement = $this->pdo->prepare("SELECT Announcement_ID FROM announcements WHERE Title = :title");
        $insertAnnouncement = $this->pdo->prepare(
            "INSERT INTO announcements (Title, Content, Type, datePosted, Official_ID)
             VALUES (:title, :content, :type, :datePosted, :official)"
        );

        $inserted = 0;
        foreach ($announcements as $announcement) {
            if (empty($this->officialIds[$announcement['official']] ?? null)) {
                continue;
            }
            $selectAnnouncement->execute([':title' => $announcement['title']]);
            if ($selectAnnouncement->fetchColumn()) {
                continue;
            }

            $insertAnnouncement->execute([
                ':title' => $announcement['title'],
                ':content' => $announcement['content'],
                ':type' => $announcement['type'],
                ':datePosted' => $announcement['date'],
                ':official' => $this->officialIds[$announcement['official']],
            ]);
            $inserted++;
        }

        $this->log("Announcements ready ({$inserted} added).");
    }

    private function seedOrganizations(): void
    {
        $organizations = [
            [
                'name' => 'Sapang Liwanag Farmers Association',
                'contact' => '0955 111 2233',
                'status' => 'Active',
                'leader' => 'antonio'
            ],
            [
                'name' => 'Lingap Kabataan Volunteers',
                'contact' => '0947 222 3344',
                'status' => 'Active',
                'leader' => 'marco'
            ],
            [
                'name' => 'Golden Years Movement',
                'contact' => '0938 333 4455',
                'status' => 'Active',
                'leader' => 'estella'
            ],
            [
                'name' => 'Barangay Health Corps',
                'contact' => '0928 444 5566',
                'status' => 'Active',
                'leader' => 'nina'
            ],
            [
                'name' => 'Entrepreneur Cooperative',
                'contact' => '0918 555 6677',
                'status' => 'Active',
                'leader' => 'victor'
            ],
        ];

        $selectOrg = $this->pdo->prepare("SELECT Organization_ID FROM organization WHERE Name = :name");
        $insertOrg = $this->pdo->prepare(
            "INSERT INTO organization (Name, Status, Contact_Info, Resident_ID)
             VALUES (:name, :status, :contact, :leader)"
        );

        $inserted = 0;
        foreach ($organizations as $org) {
            $selectOrg->execute([':name' => $org['name']]);
            $organizationId = $selectOrg->fetchColumn();

            if (!$organizationId) {
                $leaderId = $this->residentIds[$org['leader']] ?? null;
                $insertOrg->execute([
                    ':name' => $org['name'],
                    ':status' => $org['status'],
                    ':contact' => $org['contact'],
                    ':leader' => $leaderId
                ]);
                $organizationId = (int)$this->pdo->lastInsertId();
                $inserted++;
            }
        }

        $this->organizationIds = [];
        $stmt = $this->pdo->query("SELECT Organization_ID, Name FROM organization");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $this->organizationIds[$row['Name']] = (int)$row['Organization_ID'];
        }

        $this->log("Organizations ready ({$inserted} added, " . count($this->organizationIds) . " total tracked).");
    }
    private function seedOrganizationMembers(): void
    {
        if (empty($this->organizationIds)) {
            return;
        }

        $memberships = [
            ['org' => 'Sapang Liwanag Farmers Association', 'resident' => 'antonio', 'position' => 'President', 'joined' => '2023-05-01'],
            ['org' => 'Sapang Liwanag Farmers Association', 'resident' => 'victor', 'position' => 'Auditor', 'joined' => '2023-05-01'],
            ['org' => 'Sapang Liwanag Farmers Association', 'resident' => 'ramon', 'position' => 'Adviser', 'joined' => '2023-05-05'],
            ['org' => 'Lingap Kabataan Volunteers', 'resident' => 'marco', 'position' => 'Coordinator', 'joined' => '2023-04-10'],
            ['org' => 'Lingap Kabataan Volunteers', 'resident' => 'luisa', 'position' => 'Secretary', 'joined' => '2023-04-10'],
            ['org' => 'Lingap Kabataan Volunteers', 'resident' => 'daniel', 'position' => 'Logistics', 'joined' => '2023-04-11'],
            ['org' => 'Golden Years Movement', 'resident' => 'estella', 'position' => 'Chair', 'joined' => '2023-03-01'],
            ['org' => 'Golden Years Movement', 'resident' => 'rosa', 'position' => 'Historian', 'joined' => '2023-03-01'],
            ['org' => 'Golden Years Movement', 'resident' => 'miguela', 'position' => 'Wellness Coach', 'joined' => '2023-03-05'],
            ['org' => 'Barangay Health Corps', 'resident' => 'nina', 'position' => 'Lead Nurse', 'joined' => '2023-02-15'],
            ['org' => 'Barangay Health Corps', 'resident' => 'elena', 'position' => 'Records Lead', 'joined' => '2023-02-16'],
            ['org' => 'Barangay Health Corps', 'resident' => 'miguela', 'position' => 'Nutrition Advocate', 'joined' => '2023-02-16'],
            ['org' => 'Entrepreneur Cooperative', 'resident' => 'victor', 'position' => 'President', 'joined' => '2023-01-05'],
            ['org' => 'Entrepreneur Cooperative', 'resident' => 'ramon', 'position' => 'Vice Chair', 'joined' => '2023-01-05'],
            ['org' => 'Entrepreneur Cooperative', 'resident' => 'elena', 'position' => 'Finance', 'joined' => '2023-01-10'],
        ];

        $selectMember = $this->pdo->prepare(
            "SELECT Member_ID FROM organization_members WHERE Organization_ID = :org AND Resident_ID = :resident"
        );
        $insertMember = $this->pdo->prepare(
            "INSERT INTO organization_members (Organization_ID, Resident_ID, Position, Date_Joined, Status)
             VALUES (:org, :resident, :position, :joined, 'Active')"
        );

        $inserted = 0;
        foreach ($memberships as $membership) {
            $orgId = $this->organizationIds[$membership['org']] ?? null;
            $residentId = $this->residentIds[$membership['resident']] ?? null;
            if (!$orgId || !$residentId) {
                continue;
            }

            $selectMember->execute([
                ':org' => $orgId,
                ':resident' => $residentId
            ]);

            if ($selectMember->fetchColumn()) {
                continue;
            }

            $insertMember->execute([
                ':org' => $orgId,
                ':resident' => $residentId,
                ':position' => $membership['position'],
                ':joined' => $membership['joined']
            ]);
            $inserted++;
        }

        $this->log("Organization membership ready ({$inserted} links added).");
    }
    private function seedDisabilities(): void
    {
        $records = [
            [
                'resident' => 'luisa',
                'name' => 'Hearing Impairment',
                'date' => '2023-06-15',
                'level' => 'Moderate',
                'description' => 'Requires assistive listening device during assemblies.',
                'status' => 'Active'
            ],
            [
                'resident' => 'rosa',
                'name' => 'Mobility Difficulty',
                'date' => '2019-02-01',
                'level' => 'Severe',
                'description' => 'Needs cane and ramp access when visiting barangay hall.',
                'status' => 'Active'
            ],
            [
                'resident' => 'antonio',
                'name' => 'Color Blindness',
                'date' => '2015-10-05',
                'level' => 'Mild',
                'description' => 'Documented as part of driver medical assessment.',
                'status' => 'Active'
            ],
        ];

        $selectRecord = $this->pdo->prepare(
            "SELECT Record_ID FROM disability WHERE Resident_ID = :resident AND Disability_name = :name"
        );
        $insertRecord = $this->pdo->prepare(
            "INSERT INTO disability (Resident_ID, Disability_name, Date_Identified, Level, Description, Status)
             VALUES (:resident, :name, :date_identified, :level, :description, :status)"
        );

        $inserted = 0;
        foreach ($records as $record) {
            $residentId = $this->residentIds[$record['resident']] ?? null;
            if (!$residentId) {
                continue;
            }
            $selectRecord->execute([
                ':resident' => $residentId,
                ':name' => $record['name']
            ]);

            if ($selectRecord->fetchColumn()) {
                continue;
            }

            $insertRecord->execute([
                ':resident' => $residentId,
                ':name' => $record['name'],
                ':date_identified' => $record['date'],
                ':level' => $record['level'],
                ':description' => $record['description'],
                ':status' => $record['status']
            ]);
            $inserted++;
        }

        $this->log("Disability records ready ({$inserted} added).");
    }
    private function seedContagiousDiseases(): void
    {
        $records = [
            [
                'resident' => 'nina',
                'name' => 'Influenza A',
                'type' => 'Viral',
                'symptoms' => 'Fever, cough, muscle pain',
                'diagnosed' => '2024-01-12',
                'recovered' => '2024-01-20',
                'treatment' => 'Recovered',
                'notes' => 'Responded to antiviral medication.',
                'status' => 'Recovered'
            ],
            [
                'resident' => 'luisa',
                'name' => 'Dengue Fever',
                'type' => 'Vector-borne',
                'symptoms' => 'High fever, rashes, vomiting',
                'diagnosed' => '2023-08-04',
                'recovered' => '2023-08-18',
                'treatment' => 'Recovered',
                'notes' => 'Completed 14-day monitoring at barangay health center.',
                'status' => 'Recovered'
            ],
            [
                'resident' => 'marco',
                'name' => 'Chickenpox',
                'type' => 'Viral',
                'symptoms' => 'Fever and skin blisters',
                'diagnosed' => '2024-02-10',
                'recovered' => null,
                'treatment' => 'Under Treatment',
                'notes' => 'Currently isolated at home.',
                'status' => 'Active'
            ],
        ];

        $selectRecord = $this->pdo->prepare(
            "SELECT Record_ID FROM contagious_disease WHERE Resident_ID = :resident AND Disease_Name = :name"
        );
        $insertRecord = $this->pdo->prepare(
            "INSERT INTO contagious_disease (
                Resident_ID, Disease_Name, DiseaseType, Symptoms, Date_Diagnosed,
                Date_Recovered, Treatment_Status, Notes, Status
             ) VALUES (
                :resident, :name, :type, :symptoms, :diagnosed,
                :recovered, :treatment, :notes, :status
             )"
        );

        $inserted = 0;
        foreach ($records as $record) {
            $residentId = $this->residentIds[$record['resident']] ?? null;
            if (!$residentId) {
                continue;
            }

            $selectRecord->execute([
                ':resident' => $residentId,
                ':name' => $record['name']
            ]);

            if ($selectRecord->fetchColumn()) {
                continue;
            }

            $insertRecord->execute([
                ':resident' => $residentId,
                ':name' => $record['name'],
                ':type' => $record['type'],
                ':symptoms' => $record['symptoms'],
                ':diagnosed' => $record['diagnosed'],
                ':recovered' => $record['recovered'],
                ':treatment' => $record['treatment'],
                ':notes' => $record['notes'],
                ':status' => $record['status']
            ]);
            $inserted++;
        }

        $this->log("Contagious disease records ready ({$inserted} added).");
    }
    private function seedCertificates(): void
    {
        $certificates = [
            ['name' => 'Barangay Clearance', 'description' => 'Issued for employment, travel, or legal requirements.'],
            ['name' => 'Business Permit', 'description' => 'Required for businesses operating within the barangay.'],
            ['name' => 'Certificate of Indigency', 'description' => 'Proof of low-income status for assistance programs.'],
        ];

        $insertStmt = $this->pdo->prepare(
            "INSERT INTO certificate (Name, Description)
             VALUES (:name, :description)
             ON DUPLICATE KEY UPDATE Description = VALUES(Description)"
        );

        foreach ($certificates as $certificate) {
            $insertStmt->execute([
                ':name' => $certificate['name'],
                ':description' => $certificate['description']
            ]);
        }

        $this->certificateIds = [];
        $stmt = $this->pdo->query("SELECT Certificate_ID, Name FROM certificate");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $this->certificateIds[$row['Name']] = (int)$row['Certificate_ID'];
        }

        $this->log("Certificate catalog ready (" . count($this->certificateIds) . " total types synced).");
    }
    private function seedCertificateRequests(): void
    {
        if (empty($this->certificateIds)) {
            return;
        }

        $requests = [
            [
                'resident' => 'ramon',
                'certificate' => 'Barangay Clearance',
                'date' => '2024-03-15 10:00:00',
                'handled' => 'Elena Ramos',
                'purpose' => 'Employment requirement',
                'status' => 'completed'
            ],
            [
                'resident' => 'elena',
                'certificate' => 'Business Permit',
                'date' => '2024-03-16 11:15:00',
                'handled' => 'Carlos Dizon',
                'purpose' => 'Home-based baking business',
                'status' => 'approved'
            ],
            [
                'resident' => 'nina',
                'certificate' => 'Certificate of Indigency',
                'date' => '2024-03-17 09:30:00',
                'handled' => 'Elena Ramos',
                'purpose' => 'Medical assistance for sibling',
                'status' => 'pending'
            ],
            [
                'resident' => 'victor',
                'certificate' => 'Business Permit',
                'date' => '2024-03-19 15:05:00',
                'handled' => 'Carlos Dizon',
                'purpose' => 'Retail store expansion',
                'status' => 'approved'
            ],
        ];

        $selectRequest = $this->pdo->prepare(
            "SELECT Request_ID FROM request
             WHERE Resident_ID = :resident AND Certificate_ID = :certificate AND Date_Request = :date_request"
        );
        $insertRequest = $this->pdo->prepare(
            "INSERT INTO request (
                Resident_ID, Certificate_ID, Date_Request, Handled_by, Purpose,
                Status, decline_reason, archived, completed_at
             ) VALUES (
                :resident, :certificate, :date_request, :handled_by, :purpose,
                :status, :reason, 0, :completed_at
             )"
        );

        $inserted = 0;
        foreach ($requests as $request) {
            $residentId = $this->residentIds[$request['resident']] ?? null;
            $certificateId = $this->certificateIds[$request['certificate']] ?? null;
            if (!$residentId || !$certificateId) {
                continue;
            }

            $selectRequest->execute([
                ':resident' => $residentId,
                ':certificate' => $certificateId,
                ':date_request' => $request['date']
            ]);
            if ($selectRequest->fetchColumn()) {
                continue;
            }

            $completedAt = $request['status'] === 'completed' ? $request['date'] : null;

            $insertRequest->execute([
                ':resident' => $residentId,
                ':certificate' => $certificateId,
                ':date_request' => $request['date'],
                ':handled_by' => $request['handled'],
                ':purpose' => $request['purpose'],
                ':status' => $request['status'],
                ':reason' => $request['reason'] ?? null,
                ':completed_at' => $completedAt
            ]);
            $inserted++;
        }

        $this->log("Certificate requests ready ({$inserted} added).");
    }
    private function seedNonResidents(): void
    {
        $nonResidents = [
            [
                'key' => 'ariel',
                'first' => 'Ariel',
                'middle' => 'Mendoza',
                'last' => 'Santos',
                'address' => 'Sitio Riverside, Barangay San Roque',
                'sex' => 'Male'
            ],
            [
                'key' => 'bea',
                'first' => 'Beatrice',
                'middle' => 'Lopez',
                'last' => 'Gomez',
                'address' => 'Purok 8, Barangay Malinis',
                'sex' => 'Female'
            ],
            [
                'key' => 'carlo',
                'first' => 'Carlo',
                'middle' => 'Natividad',
                'last' => 'Navarra',
                'address' => 'Greenfields Subdivision',
                'sex' => 'Male'
            ],
        ];

        $selectNonResident = $this->pdo->prepare(
            "SELECT NonResident_ID FROM non_resident
             WHERE First_name = :first AND Last_name = :last AND Address = :address"
        );
        $insertNonResident = $this->pdo->prepare(
            "INSERT INTO non_resident (First_name, Middle_name, Last_name, Address, Sex)
             VALUES (:first, :middle, :last, :address, :sex)"
        );

        foreach ($nonResidents as $person) {
            $selectNonResident->execute([
                ':first' => $person['first'],
                ':last' => $person['last'],
                ':address' => $person['address'],
            ]);

            $id = $selectNonResident->fetchColumn();
            if (!$id) {
                $insertNonResident->execute([
                    ':first' => $person['first'],
                    ':middle' => $person['middle'],
                    ':last' => $person['last'],
                    ':address' => $person['address'],
                    ':sex' => $person['sex'],
                ]);
                $id = (int)$this->pdo->lastInsertId();
            }

            $this->nonResidentIds[$person['key']] = (int)$id;
        }

        $this->log('Non-resident profiles ready (' . count($this->nonResidentIds) . ' tracked).');
    }
    private function seedBlotters(): void
    {
        $blotters = [
            [
                'code' => 'BL-2024-001',
                'time' => '2024-02-01 21:34:00',
                'description' => 'Noise disturbance reported due to extended karaoke past curfew hours.',
                'purok' => '2',
                'status' => 'Resolved',
                'file_date' => '2024-02-01',
                'participants' => [
                    ['type' => 'resident', 'key' => 'antonio', 'role' => 'Complainant', 'handled_by' => 'Tanod Patrol A'],
                    ['type' => 'resident', 'key' => 'victor', 'role' => 'Suspect', 'handled_by' => 'Tanod Patrol A'],
                    ['type' => 'resident', 'key' => 'nina', 'role' => 'Witness', 'handled_by' => 'Tanod Patrol A'],
                ]
            ],
            [
                'code' => 'BL-2024-002',
                'time' => '2024-02-10 19:10:00',
                'description' => 'Minor altercation between youth players at the covered court.',
                'purok' => '4',
                'status' => 'Pending',
                'file_date' => '2024-02-10',
                'participants' => [
                    ['type' => 'resident', 'key' => 'marco', 'role' => 'Complainant', 'handled_by' => 'Security Desk'],
                    ['type' => 'resident', 'key' => 'daniel', 'role' => 'Witness', 'handled_by' => 'Security Desk'],
                    ['type' => 'non_resident', 'key' => 'ariel', 'role' => 'Suspect', 'handled_by' => 'Security Desk'],
                ]
            ],
            [
                'code' => 'BL-2024-003',
                'time' => '2024-02-15 16:45:00',
                'description' => 'Boundary dispute between homeowner and visiting relative.',
                'purok' => '5',
                'status' => 'Under Investigation',
                'file_date' => '2024-02-15',
                'participants' => [
                    ['type' => 'resident', 'key' => 'victor', 'role' => 'Complainant', 'handled_by' => 'Barangay Captain'],
                    ['type' => 'non_resident', 'key' => 'bea', 'role' => 'Suspect', 'handled_by' => 'Barangay Captain'],
                    ['type' => 'resident', 'key' => 'ramon', 'role' => 'Witness', 'handled_by' => 'Barangay Captain'],
                ]
            ],
        ];

        $selectBlotter = $this->pdo->prepare("SELECT Blotter_ID FROM blotters WHERE blotterCode = :code");
        $insertBlotter = $this->pdo->prepare(
            "INSERT INTO blotters (blotterCode, blotterTime, blotterDescription, blotterPurok, status, blotterFileDate)
             VALUES (:code, :time, :description, :purok, :status, :file_date)"
        );

        $inserted = 0;
        foreach ($blotters as $blotter) {
            $selectBlotter->execute([':code' => $blotter['code']]);
            $blotterId = $selectBlotter->fetchColumn();

            if (!$blotterId) {
                $insertBlotter->execute([
                    ':code' => $blotter['code'],
                    ':time' => $blotter['time'],
                    ':description' => $blotter['description'],
                    ':purok' => $blotter['purok'],
                    ':status' => $blotter['status'],
                    ':file_date' => $blotter['file_date'],
                ]);
                $blotterId = (int)$this->pdo->lastInsertId();
                $inserted++;
            }

            $this->blotterIds[$blotter['code']] = (int)$blotterId;
            $this->seedBlotterParticipants($blotter, (int)$blotterId);
        }

        $this->log("Blotter cases ready ({$inserted} added, " . count($this->blotterIds) . " tracked).");
    }
    private function seedBlotterParticipants(array $blotter, int $blotterId): void
    {
        if (empty($blotter['participants'])) {
            return;
        }

        $checkResident = $this->pdo->prepare(
            "SELECT id FROM blotter_reference WHERE Blotter_ID = :blotter AND Resident_ID = :resident AND Role = :role"
        );
        $checkNonResident = $this->pdo->prepare(
            "SELECT id FROM blotter_reference WHERE Blotter_ID = :blotter AND Non_Resident_ID = :nonresident AND Role = :role"
        );
        $insertParticipant = $this->pdo->prepare(
            "INSERT INTO blotter_reference (
                blotterCode, Non_Resident_ID, Resident_ID, Blotter_ID, isResident, Handled_by, Role
             ) VALUES (
                :code, :non_resident, :resident, :blotter, :is_resident, :handled_by, :role
             )"
        );

        foreach ($blotter['participants'] as $participant) {
            $handledBy = $participant['handled_by'] ?? null;
            if (($participant['type'] ?? '') === 'resident') {
                $residentId = $this->residentIds[$participant['key']] ?? null;
                if (!$residentId) {
                    continue;
                }
                $checkResident->execute([
                    ':blotter' => $blotterId,
                    ':resident' => $residentId,
                    ':role' => $participant['role'],
                ]);
                if ($checkResident->fetchColumn()) {
                    continue;
                }

                $insertParticipant->execute([
                    ':code' => $blotter['code'],
                    ':non_resident' => null,
                    ':resident' => $residentId,
                    ':blotter' => $blotterId,
                    ':is_resident' => 1,
                    ':handled_by' => $handledBy,
                    ':role' => $participant['role']
                ]);
            } else {
                $nonResidentId = $this->nonResidentIds[$participant['key']] ?? null;
                if (!$nonResidentId) {
                    continue;
                }
                $checkNonResident->execute([
                    ':blotter' => $blotterId,
                    ':nonresident' => $nonResidentId,
                    ':role' => $participant['role'],
                ]);
                if ($checkNonResident->fetchColumn()) {
                    continue;
                }

                $insertParticipant->execute([
                    ':code' => $blotter['code'],
                    ':non_resident' => $nonResidentId,
                    ':resident' => null,
                    ':blotter' => $blotterId,
                    ':is_resident' => 0,
                    ':handled_by' => $handledBy,
                    ':role' => $participant['role']
                ]);
            }
        }
    }
    private function seedUserAccounts(): void
    {
        $accounts = [
            [
                'resident' => 'nina',
                'email' => 'nina.citizen@example.com',
                'status' => 'active',
                'last_login' => '2024-02-10 08:15:00',
                'registered' => '2024-01-05',
                'mobile' => '09170000003',
                'id_type' => 'PhilID',
                'id_number' => 'PH-2024-0001'
            ],
            [
                'resident' => 'marco',
                'email' => 'marco.community@example.com',
                'status' => 'pending',
                'last_login' => null,
                'registered' => '2024-01-10',
                'mobile' => '09170000004',
                'id_type' => 'School ID',
                'id_number' => 'SK-2024-020'
            ],
            [
                'resident' => 'luisa',
                'email' => 'luisa.applicant@example.com',
                'status' => 'approved',
                'last_login' => '2024-02-08 13:00:00',
                'registered' => '2024-01-15',
                'mobile' => '09170000007',
                'id_type' => 'Passport',
                'id_number' => 'PA-556677'
            ],
            [
                'resident' => 'victor',
                'email' => 'victor.business@example.com',
                'status' => 'inactive',
                'last_login' => '2024-01-20 09:00:00',
                'registered' => '2024-01-20',
                'mobile' => '09170000008',
                'id_type' => 'Driver License',
                'id_number' => 'DL-998877'
            ],
            [
                'resident' => 'antonio',
                'email' => 'antonio.driver@example.com',
                'status' => 'suspended',
                'last_login' => '2024-01-25 07:45:00',
                'registered' => '2024-01-25',
                'mobile' => '09170000006',
                'id_type' => 'Driver License',
                'id_number' => 'DL-123456'
            ],
        ];

        $passwordHash = password_hash('P@ssw0rd!', PASSWORD_BCRYPT);

        $selectAccount = $this->pdo->prepare("SELECT id FROM user_accounts WHERE email = :email");
        $insertAccount = $this->pdo->prepare(
            "INSERT INTO user_accounts (
                resident_id, email, password_hash, status, last_login,
                firstname, lastname, mobile_number, registration_date,
                id_type, id_number, submitted_at
             ) VALUES (
                :resident_id, :email, :password_hash, :status, :last_login,
                :firstname, :lastname, :mobile_number, :registration_date,
                :id_type, :id_number, NOW()
             )"
        );

        $inserted = 0;
        foreach ($accounts as $account) {
            $residentId = $this->residentIds[$account['resident']] ?? null;
            if (!$residentId) {
                continue;
            }

            $selectAccount->execute([':email' => $account['email']]);
            if ($selectAccount->fetchColumn()) {
                continue;
            }

            [$firstname, $lastname] = $this->getResidentName($residentId, $account['resident']);

            $insertAccount->execute([
                ':resident_id' => $residentId,
                ':email' => $account['email'],
                ':password_hash' => $passwordHash,
                ':status' => $account['status'],
                ':last_login' => $account['last_login'],
                ':firstname' => $firstname,
                ':lastname' => $lastname,
                ':mobile_number' => $account['mobile'],
                ':registration_date' => $account['registered'],
                ':id_type' => $account['id_type'],
                ':id_number' => $account['id_number'],
            ]);
            $inserted++;
        }

        $this->log("User accounts ready ({$inserted} added).");
    }

    private function getResidentName(int $residentId, ?string $key = null): array
    {
        if ($key && isset($this->residentMeta[$key])) {
            return [
                $this->residentMeta[$key]['firstname'],
                $this->residentMeta[$key]['lastname']
            ];
        }

        $stmt = $this->pdo->prepare("SELECT Firstname, Lastname FROM resident_information WHERE Resident_ID = :id");
        $stmt->execute([':id' => $residentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return [$row['Firstname'] ?? null, $row['Lastname'] ?? null];
    }
}

$seeder = new DemoDataSeeder($connection);
$seeder->run();
