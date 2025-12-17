-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2025 at 02:57 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `barangay_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `Announcement_ID` int(11) NOT NULL,
  `Title` varchar(255) NOT NULL,
  `Content` text NOT NULL,
  `image` varchar(255) DEFAULT NULL COMMENT 'Path to announcement image file',
  `Type` enum('announcement','event','program') NOT NULL DEFAULT 'announcement',
  `datePosted` datetime NOT NULL DEFAULT current_timestamp(),
  `Official_ID` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`Announcement_ID`, `Title`, `Content`, `image`, `Type`, `datePosted`, `Official_ID`) VALUES
(2, 'Community Meeting - January 2024', 'Monthly barangay assembly meeting to discuss community issues, budget allocation, and upcoming projects. All residents are encouraged to attend. Meeting will be held at the Barangay Hall starting at 7:00 PM. graaaaaaaaaaasssssssssssssssssss', 'announcement_1763376538_691afd9a07963.jpg', 'announcement', '2025-10-30 13:38:39', 10);

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `Assignment_ID` int(11) NOT NULL,
  `Resident_ID` int(11) NOT NULL,
  `Household_ID` int(11) NOT NULL,
  `Role` varchar(50) DEFAULT NULL,
  `DateAssigned` date DEFAULT NULL,
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resident_businesses`
--

CREATE TABLE `resident_businesses` (
  `Business_ID` int(11) NOT NULL,
  `Resident_ID` int(11) NOT NULL,
  `Business_Name` varchar(255) NOT NULL,
  `Business_Type` varchar(255) DEFAULT NULL,
  `Business_Address` varchar(255) DEFAULT NULL,
  `Business_Description` text DEFAULT NULL,
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `barangay_officials`
--

CREATE TABLE `barangay_officials` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `chairmanship` varchar(100) DEFAULT NULL,
  `position` varchar(50) NOT NULL,
  `term` varchar(50) DEFAULT NULL,
  `term_start` date DEFAULT NULL,
  `term_end` date DEFAULT NULL,
  `position_description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_archived` tinyint(1) DEFAULT 0,
  `archived_at` datetime DEFAULT NULL,
  `archived_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `contact_number` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` enum('Active','Inactive','Archived') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barangay_officials`
--

INSERT INTO `barangay_officials` (`id`, `fullname`, `chairmanship`, `position`, `term`, `term_start`, `term_end`, `position_description`, `image`, `is_archived`, `archived_at`, `archived_reason`, `created_at`, `contact_number`, `email`, `address`, `status`) VALUES
(2, 'Larry Rodriguez', 'Committee on Health', 'Barangay Kagawad', '', NULL, NULL, '', '1763779243_692122ab2a201_official.png', 0, NULL, NULL, '2025-11-01 12:55:01', '09122121221', '', 'Purok 7', 'Active'),
(3, 'Ceazar Eser', 'Committee on Education', 'Barangay Kagawad', '', '2025-11-24', '2029-11-24', 'test', '1763779218_692122928cfc0_official.png', 0, NULL, '', '2025-11-01 12:55:01', '09535371799', '', 'Purok 1', 'Active'),
(4, 'Gerald Gaboy', 'Committee on Peace and Order', 'Barangay Kagawad', '', NULL, NULL, 'Basta', NULL, 0, NULL, NULL, '2025-11-01 12:55:01', '09535371799', '', 'assa', 'Active'),
(5, 'Marvin Cabilin', 'Committee on Infrastructure', 'Barangay Kagawad', '', NULL, NULL, '', '1761750634_69022e6ac1b8f_official.png', 0, NULL, NULL, '2025-11-01 12:55:01', '09122121221', '', 'Purok 6', 'Active'),
(6, 'Monolito De guzman', 'Committee on Environment', 'Barangay Kagawad', '', NULL, NULL, '', '1763779229_6921229d45903_official.png', 0, NULL, NULL, '2025-11-01 12:55:01', '09122121221', '', 'purok 1', 'Active'),
(7, 'Romel Limueco', 'Committee on Social Services', 'Barangay Kagawad', '', NULL, NULL, '', 'official_9_1758344802.jpg', 0, NULL, NULL, '2025-11-01 12:55:01', '09122121221', '', 'Purok 6', 'Active'),
(8, 'Rosalyn Sebastian', 'Committee on Women and Family', 'Barangay Kagawad', '', NULL, NULL, '', '1759412506_68de811a8533a_official.jpg', 0, NULL, NULL, '2025-11-01 12:55:01', '09122121221', '', 'Purok 3', 'Active'),
(10, 'Ronald Limueco', 'qwsw', 'Punong Barangay', '', NULL, NULL, 'punong barangay ng universe 7', '1763712016_69201c10c83f8_official.png', 0, NULL, NULL, '2025-11-01 15:31:50', '09123456789', 'benjobollozaaquino@gmail.com', 'assaas', 'Active'),
(12, 'Karen Corpuz', 'Administration', 'Secretary', '', NULL, NULL, 'Records management and documentation', NULL, 0, NULL, NULL, '2025-11-17 11:45:51', '09123456789', '', 'asasasas', 'Active'),
(13, 'Joard De guzman', 'Finance and Budget', 'Treasurer', '', NULL, NULL, 'Responsible for barangay funds', NULL, 0, NULL, NULL, '2025-11-17 11:45:51', '09535371799', '', 'assaas', 'Active'),
(17, 'Marco Dela Cruz', 'Youth Development', 'SK Chairman', '', NULL, NULL, 'Heads Sangguniang Kabataan projects', NULL, 0, NULL, NULL, '2025-11-17 11:45:51', '09938057662', '', 'Purok 1', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `blotters`
--

CREATE TABLE `blotters` (
  `Blotter_ID` int(11) NOT NULL,
  `blotterCode` varchar(50) NOT NULL,
  `blotterTime` datetime NOT NULL,
  `blotterDescription` text NOT NULL,
  `blotterPurok` varchar(50) NOT NULL,
  `status` enum('Pending','Under Investigation','Resolved','Closed') DEFAULT 'Pending',
  `blotterFileDate` date NOT NULL,
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blotters`
--

INSERT INTO `blotters` (`Blotter_ID`, `blotterCode`, `blotterTime`, `blotterDescription`, `blotterPurok`, `status`, `blotterFileDate`, `dateCreated`) VALUES
(7, 'B-2025-002', '2025-11-18 17:12:00', 'Di nagbabayad ng lending ', '1', 'Pending', '2025-11-22', '2025-11-22 09:14:45'),
(8, 'B-2025-010', '2025-11-27 00:53:00', 'Nagnakaw ng manok', '3', 'Pending', '2025-11-27', '2025-11-26 16:55:17'),
(9, 'B-2025-012', '2025-11-29 21:31:00', 'asasaas', '1', 'Under Investigation', '2025-11-29', '2025-11-29 13:32:06');

-- --------------------------------------------------------

--
-- Table structure for table `blotter_reference`
--

CREATE TABLE `blotter_reference` (
  `id` int(11) NOT NULL,
  `Non_Resident_ID` int(11) DEFAULT NULL,
  `Resident_ID` int(11) DEFAULT NULL,
  `Blotter_ID` int(11) NOT NULL,
  `Handled_by` varchar(255) DEFAULT NULL,
  `Role` enum('Complainant','Suspect','Witness','Other') DEFAULT 'Witness',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blotter_reference`
--

INSERT INTO `blotter_reference` (`id`, `Non_Resident_ID`, `Resident_ID`, `Blotter_ID`, `Handled_by`, `Role`, `created_at`) VALUES
(15, NULL, NULL, 7, 'Secretary', 'Suspect', '2025-11-22 09:14:45'),
(16, 6, NULL, 7, '', 'Complainant', '2025-11-22 09:14:45'),
(21, NULL, 26, 9, 'bebebe', 'Suspect', '2025-11-29 13:32:06'),
(22, NULL, 26, 8, 'Secretary', 'Suspect', '2025-11-29 13:32:18'),
(23, 9, NULL, 8, '', 'Complainant', '2025-11-29 13:32:18');

-- --------------------------------------------------------

--
-- Table structure for table `certificate`
--

CREATE TABLE `certificate` (
  `Certificate_ID` int(11) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Description` text DEFAULT NULL,
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `certificate`
--

INSERT INTO `certificate` (`Certificate_ID`, `Name`, `Description`, `dateCreated`) VALUES
(1, 'Barangay Clearance', 'Issued for employment, travel, or legal requirements.', '2025-10-29 11:47:41'),
(2, 'Business Permit', 'Required for businesses operating within the barangay.', '2025-10-29 11:47:41'),
(3, 'Certificate of Indigency', 'Proof of low-income status for assistance programs.', '2025-10-29 11:47:41');

-- --------------------------------------------------------

--
-- Table structure for table `contagious_disease`
--

CREATE TABLE `contagious_disease` (
  `Record_ID` int(11) NOT NULL,
  `Resident_ID` int(11) NOT NULL,
  `Disease_Name` varchar(150) NOT NULL,
  `DiseaseType` varchar(100) DEFAULT NULL,
  `Symptoms` text DEFAULT NULL,
  `Date_Diagnosed` date DEFAULT NULL,
  `Date_Recovered` date DEFAULT NULL,
  `Treatment_Status` enum('Under Treatment','Recovered','Chronic') DEFAULT 'Under Treatment',
  `Notes` text DEFAULT NULL,
  `Status` enum('Active','Inactive','Recovered') DEFAULT 'Active',
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `disability`
--

CREATE TABLE `disability` (
  `Record_ID` int(11) NOT NULL,
  `Resident_ID` int(11) NOT NULL,
  `Disability_name` varchar(150) NOT NULL,
  `Date_Identified` date DEFAULT NULL,
  `Level` enum('Mild','Moderate','Severe') DEFAULT 'Mild',
  `Description` text DEFAULT NULL,
  `Status` enum('Active','Inactive','Recovered') DEFAULT 'Active',
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `diseases`
--

CREATE TABLE `diseases` (
  `Disease_ID` int(11) NOT NULL,
  `Disease_Name` varchar(150) NOT NULL,
  `Category` varchar(100) DEFAULT NULL,
  `Is_Contagious` tinyint(1) DEFAULT 0,
  `Description` text DEFAULT NULL,
  `Status` enum('Active','Inactive') DEFAULT 'Active',
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `diseases`
--

INSERT INTO `diseases` (`Disease_ID`, `Disease_Name`, `Category`, `Is_Contagious`, `Description`, `Status`, `dateCreated`) VALUES
(1, 'Hypertension', 'Cardiovascular', 0, NULL, 'Active', '2025-10-29 11:47:41'),
(2, 'Diabetes', 'Metabolic', 0, NULL, 'Active', '2025-10-29 11:47:41'),
(3, 'Tuberculosis', 'Respiratory', 1, NULL, 'Active', '2025-10-29 11:47:41'),
(4, 'COVID-19', 'Respiratory', 1, NULL, 'Active', '2025-10-29 11:47:41'),
(5, 'Dengue', 'Vector-borne', 0, NULL, 'Active', '2025-10-29 11:47:41'),
(6, 'Malaria', 'Vector-borne', 0, NULL, 'Active', '2025-10-29 11:47:41'),
(7, 'Pneumonia', 'Respiratory', 1, NULL, 'Active', '2025-10-29 11:47:41');

-- --------------------------------------------------------

--
-- Table structure for table `email_verification_tokens`
--

CREATE TABLE `email_verification_tokens` (
  `id` int(11) NOT NULL,
  `user_account_id` int(11) NOT NULL,
  `token_type` enum('link','code') DEFAULT 'link',
  `token_hash` char(64) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `households`
--

CREATE TABLE `households` (
  `Household_ID` int(11) NOT NULL,
  `Head_Resident_ID` int(11) DEFAULT NULL,
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `households`
--

INSERT INTO `households` (`Household_ID`, `Head_Resident_ID`, `dateCreated`) VALUES
(6, NULL, '2025-11-17 11:45:51');

-- --------------------------------------------------------

--
-- Table structure for table `non_resident`
--

CREATE TABLE `non_resident` (
  `NonResident_ID` int(11) NOT NULL,
  `First_name` varchar(100) NOT NULL,
  `Middle_name` varchar(100) DEFAULT NULL,
  `Last_name` varchar(100) NOT NULL,
  `Address` text DEFAULT NULL,
  `Sex` enum('Male','Female','Other') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `non_resident`
--

INSERT INTO `non_resident` (`NonResident_ID`, `First_name`, `Middle_name`, `Last_name`, `Address`, `Sex`, `created_at`) VALUES
(1, 'Jpohnas', 'saasas', 'aasas', 'asasaas', 'Male', '2025-11-17 10:42:14'),
(2, 'Ariel', 'Mendoza', 'Santos', 'Sitio Riverside, Barangay San Roque', 'Male', '2025-11-17 11:45:51'),
(3, 'Beatrice', 'Lopez', 'Gomez', 'Purok 8, Barangay Malinis', 'Female', '2025-11-17 11:45:51'),
(4, 'Carlo', 'Natividad', 'Navarra', 'Greenfields Subdivision', 'Male', '2025-11-17 11:45:51'),
(5, 'Jpohnas', 'saasas', 'aasas', 'asasaas', 'Male', '2025-11-21 16:38:00'),
(6, 'John paul', '', 'garcia', 'San pascual talavera neuva ecija', 'Male', '2025-11-22 09:14:45'),
(7, 'Jera', 'Rabilas', 'Eusebio', 'Purok 6 Bugtong na Buli, Talavera, Talavera, Nueva Ecija, Region III - Central Luzon', 'Female', '2025-11-26 16:55:17'),
(8, 'Jera', 'Rabilas', 'Eusebio', 'Purok 6 Bugtong na Buli, Region III -, Region III -, Talavera, Nueva Ecija, Region III - Central Luzon', 'Female', '2025-11-29 13:24:24'),
(9, 'Jera', 'Rabilas', 'Eusebio', 'Purok 6 Bugtong na Buli, Region III -, Region III -, Region III -, Region III -, Talavera, Nueva Ecija, Region III - Central Luzon', 'Female', '2025-11-29 13:32:18');

-- --------------------------------------------------------

--
-- Table structure for table `organization`
--

CREATE TABLE `organization` (
  `Organization_ID` int(11) NOT NULL,
  `Name` varchar(150) NOT NULL,
  `Status` enum('Active','Inactive') DEFAULT 'Active',
  `Contact_Info` varchar(255) DEFAULT NULL,
  `Resident_ID` int(11) DEFAULT NULL,
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `organization`
--

INSERT INTO `organization` (`Organization_ID`, `Name`, `Status`, `Contact_Info`, `Resident_ID`, `dateCreated`) VALUES
(15, 'Barangay Health Workers', 'Active', '0993 805 7662', NULL, '2025-11-03 13:20:31');

-- --------------------------------------------------------

--
-- Table structure for table `organization_members`
--

CREATE TABLE `organization_members` (
  `Member_ID` int(11) NOT NULL,
  `Organization_ID` int(11) NOT NULL,
  `Resident_ID` int(11) NOT NULL,
  `Position` varchar(100) DEFAULT 'Member',
  `Date_Joined` date DEFAULT NULL,
  `Status` enum('Active','Inactive') DEFAULT 'Active',
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` int(11) NOT NULL,
  `user_account_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `used_at` timestamp NULL DEFAULT NULL,
  `request_ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`id`, `user_account_id`, `token_hash`, `expires_at`, `used_at`, `request_ip`, `created_at`) VALUES
(2, 18, 'b482c4c7ede4911f6bd28a001f0fcbf1bafdff04717819b023f83c7dd80c9263', '2025-11-29 13:13:47', '2025-11-29 13:13:47', '::1', '2025-11-29 13:13:16');

-- --------------------------------------------------------

--
-- Table structure for table `request`
--

CREATE TABLE `request` (
  `Request_ID` int(11) NOT NULL,
  `Resident_ID` int(11) NOT NULL,
  `Certificate_ID` int(11) NOT NULL,
  `Business_ID` int(11) DEFAULT NULL,
  `Date_Request` datetime NOT NULL DEFAULT current_timestamp(),
  `Handled_by` varchar(100) DEFAULT NULL,
  `Purpose` text DEFAULT NULL,
  `Status` enum('pending','approved','declined','completed','cancelled') DEFAULT 'pending',
  `decline_reason` text DEFAULT NULL,
  `archived` tinyint(1) DEFAULT 0,
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `request`
--

INSERT INTO `request` (`Request_ID`, `Resident_ID`, `Certificate_ID`, `Business_ID`, `Date_Request`, `Handled_by`, `Purpose`, `Status`, `decline_reason`, `archived`, `dateCreated`, `completed_at`, `updated_at`) VALUES
(36, 22, 1, NULL, '2025-11-22 10:09:37', 'Secretary', 'School Requirement', 'completed', NULL, 1, '2025-11-22 09:09:37', '2025-11-22 02:29:00', '2025-11-22 09:29:00'),
(37, 26, 1, NULL, '2025-11-29 14:24:35', 'System Auto Decline', 'Employment', 'declined', 'Automatically declined - resident is tagged as a suspect in a blotter record.', 0, '2025-11-29 13:24:35', NULL, '2025-11-29 13:32:06'),
(38, 26, 1, NULL, '2025-11-29 14:31:34', 'System Auto Decline', 'Employment', 'declined', 'Automatically declined - resident is tagged as a suspect in a blotter record.', 0, '2025-11-29 13:31:34', NULL, '2025-11-29 13:32:06');

-- --------------------------------------------------------

--
-- Table structure for table `resident_information`
--

CREATE TABLE `resident_information` (
  `Resident_ID` int(11) NOT NULL,
  `Firstname` varchar(100) NOT NULL,
  `Middlename` varchar(100) DEFAULT NULL,
  `Lastname` varchar(100) NOT NULL,
  `Suffix` varchar(20) DEFAULT NULL,
  `Sex` enum('Male','Female') NOT NULL,
  `Birthdate` date NOT NULL,
  `Citizenship` varchar(100) DEFAULT 'Filipino',
  `Religion` varchar(100) DEFAULT NULL,
  `Civil_Status` enum('Single','Married','Widowed','Separated','Divorced') DEFAULT 'Single',
  `Educational_Attainment` enum('No Formal Education','Elementary Level (Not Completed)','Elementary Graduate','High School Level','High School Graduate','Senior High School Graduate','College Level','College Graduate','Postgraduate') DEFAULT NULL,
  `Purok_Name` varchar(100) DEFAULT NULL,
  `Voter_Status` enum('Yes','No') DEFAULT 'No',
  `Email` varchar(150) DEFAULT NULL,
  `Mobile_Number` varchar(20) DEFAULT NULL,
  `Status` enum('Active','Inactive','Deceased') DEFAULT 'Active',
  `Image` varchar(255) DEFAULT NULL,
  `dateCreated` timestamp NOT NULL DEFAULT current_timestamp(),
  `Occupation` varchar(100) DEFAULT 'Not Specified'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resident_information`
--

INSERT INTO `resident_information` (`Resident_ID`, `Firstname`, `Middlename`, `Lastname`, `Suffix`, `Sex`, `Birthdate`, `Citizenship`, `Religion`, `Civil_Status`, `Educational_Attainment`, `Purok_Name`, `Voter_Status`, `Email`, `Mobile_Number`, `Status`, `Image`, `dateCreated`, `Occupation`) VALUES
(19, 'Karen', '', 'Corpuz', '', 'Female', '1990-01-01', 'Filipino', '', 'Single', '', '1', 'No', '', '09938057662', 'Active', NULL, '2025-11-22 03:38:41', 'Not Specified'),
(21, 'Gayle', '', 'De Jesus', '', 'Male', '2004-12-12', 'Filipino', 'Catholic', 'Single', 'College Graduate', '1', 'Yes', 'gayle@gmail.com', '09090909090', 'Active', NULL, '2025-11-22 08:57:21', 'Teacher'),
(22, 'Rey John', '', 'Aguilar', '', 'Male', '2003-12-12', 'Filipino', 'Catholic', 'Single', 'College Graduate', '2', 'Yes', 'reyjohn@gmail.com', '09126717351', 'Active', NULL, '2025-11-22 09:07:13', 'Business Owner'),
(24, 'Benjo', '', 'Aquino', '', 'Male', '2004-12-27', 'Filipino', '', 'Single', NULL, '', 'No', 'benjobollozaaquino@gmail.com', '09122121221', 'Active', NULL, '2025-11-24 13:57:59', 'Not Specified'),
(25, 'Maria', '', 'Cruz', '', 'Female', '2003-12-12', 'Filipino', '', 'Single', NULL, '', 'No', 'maestrangkikay63@gmail.com', '09217212112', 'Active', NULL, '2025-11-24 14:08:02', 'Not Specified'),
(26, 'Benjo', '', 'Aquino', '', 'Male', '2004-02-27', 'Filipino', 'Catholic', 'Single', 'College Level', '1', 'No', 'voidgamingaquino@gmail.com', '09987654321', 'Active', NULL, '2025-11-24 14:19:10', 'Not Specified');

-- --------------------------------------------------------

--
-- Table structure for table `user_accounts`
--

CREATE TABLE `user_accounts` (
  `id` int(11) NOT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `status` enum('pending','approved','declined','active','inactive','suspended') DEFAULT 'active',
  `email_verified` tinyint(1) DEFAULT 0,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `last_login` timestamp NULL DEFAULT NULL,
  `registration_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_image_front_path` varchar(255) DEFAULT NULL,
  `id_image_back_path` varchar(255) DEFAULT NULL,
  `id_type` varchar(50) DEFAULT NULL,
  `id_number` varchar(100) DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;

--
-- Dumping data for table `user_accounts`
--

INSERT INTO `user_accounts` (`id`, `resident_id`, `email`, `password_hash`, `status`, `email_verified`, `email_verified_at`, `role`, `last_login`, `registration_date`, `created_at`, `updated_at`, `id_image_front_path`, `id_image_back_path`, `id_type`, `id_number`, `submitted_at`) VALUES
(11, 19, 'admin@gmail.com', '$2y$10$FEbXkwMCaTwU/H6Kz850EuKQhlIFWgVYKXvePSIBL4MH5jAiuq6U2', 'active', 1, NULL, 'admin', '2025-11-29 12:58:00', NULL, '2025-11-22 03:39:30', '2025-11-29 12:58:00', NULL, NULL, NULL, NULL, '2025-11-22 03:39:30'),
(18, 26, 'voidgamingaquino@gmail.com', '$2y$10$SrGsDSTxUHlBdAg2cLapM.jMmMNdzAiIN4Ssyu7VZcRIlccm3FW.C', 'approved', 1, '2025-11-24 14:21:17', 'user', '2025-11-29 13:13:53', '2025-11-24', '2025-11-24 14:19:10', '2025-11-29 13:13:53', 'uploads/id_verification/6926f2fa68b59_front_1764160250.jpg', 'uploads/id_verification/6926f2fa68ff9_back_1764160250.jpg', 'national_id', '7450-8795-2403', '2025-11-24 14:19:10');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`Announcement_ID`),
  ADD KEY `idx_datePosted` (`datePosted`),
  ADD KEY `idx_type` (`Type`),
  ADD KEY `idx_announcements_image` (`image`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`Assignment_ID`),
  ADD KEY `Resident_ID` (`Resident_ID`),
  ADD KEY `Household_ID` (`Household_ID`);

--
-- Indexes for table `barangay_officials`
--
ALTER TABLE `barangay_officials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `blotters`
--
ALTER TABLE `blotters`
  ADD PRIMARY KEY (`Blotter_ID`);

--
-- Indexes for table `blotter_reference`
--
ALTER TABLE `blotter_reference`
  ADD PRIMARY KEY (`id`),
  ADD KEY `Blotter_ID` (`Blotter_ID`),
  ADD KEY `Resident_ID` (`Resident_ID`),
  ADD KEY `Non_Resident_ID` (`Non_Resident_ID`);

--
-- Indexes for table `certificate`
--
ALTER TABLE `certificate`
  ADD PRIMARY KEY (`Certificate_ID`),
  ADD UNIQUE KEY `unique_certificate_name` (`Name`);

--
-- Indexes for table `contagious_disease`
--
ALTER TABLE `contagious_disease`
  ADD PRIMARY KEY (`Record_ID`),
  ADD KEY `idx_disease_resident` (`Resident_ID`),
  ADD KEY `idx_disease_name` (`Disease_Name`);

--
-- Indexes for table `disability`
--
ALTER TABLE `disability`
  ADD PRIMARY KEY (`Record_ID`),
  ADD KEY `idx_disability_resident` (`Resident_ID`),
  ADD KEY `idx_disability_name` (`Disability_name`);

--
-- Indexes for table `diseases`
--
ALTER TABLE `diseases`
  ADD PRIMARY KEY (`Disease_ID`);

--
-- Indexes for table `email_verification_tokens`
--
ALTER TABLE `email_verification_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_token_hash` (`token_hash`),
  ADD KEY `idx_user_account_id` (`user_account_id`);

--
-- Indexes for table `households`
--
ALTER TABLE `households`
  ADD PRIMARY KEY (`Household_ID`),
  ADD KEY `idx_household_head_resident` (`Head_Resident_ID`);

--
-- Indexes for table `resident_businesses`
--
ALTER TABLE `resident_businesses`
  ADD PRIMARY KEY (`Business_ID`),
  ADD UNIQUE KEY `uniq_resident_business` (`Resident_ID`,`Business_Name`),
  ADD KEY `idx_business_resident` (`Resident_ID`);

--
-- Indexes for table `non_resident`
--
ALTER TABLE `non_resident`
  ADD PRIMARY KEY (`NonResident_ID`);

--
-- Indexes for table `organization`
--
ALTER TABLE `organization`
  ADD PRIMARY KEY (`Organization_ID`),
  ADD KEY `fk_organization_resident` (`Resident_ID`);

--
-- Indexes for table `organization_members`
--
ALTER TABLE `organization_members`
  ADD PRIMARY KEY (`Member_ID`),
  ADD UNIQUE KEY `unique_org_resident` (`Organization_ID`,`Resident_ID`),
  ADD KEY `idx_organization` (`Organization_ID`),
  ADD KEY `idx_resident` (`Resident_ID`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_prt_token_hash` (`token_hash`),
  ADD KEY `idx_prt_user_id` (`user_account_id`);

--
-- Indexes for table `request`
--
ALTER TABLE `request`
  ADD PRIMARY KEY (`Request_ID`),
  ADD KEY `idx_resident_id` (`Resident_ID`),
  ADD KEY `idx_certificate_id` (`Certificate_ID`),
  ADD KEY `idx_business_id` (`Business_ID`),
  ADD KEY `idx_status` (`Status`),
  ADD KEY `idx_date_request` (`Date_Request`),
  ADD KEY `idx_status_date` (`Status`,`Date_Request`),
  ADD KEY `idx_resident_status` (`Resident_ID`,`Status`),
  ADD KEY `idx_request_resident` (`Resident_ID`),
  ADD KEY `idx_request_status` (`Status`),
  ADD KEY `idx_request_date` (`Date_Request`);

--
-- Indexes for table `resident_information`
--
ALTER TABLE `resident_information`
  ADD PRIMARY KEY (`Resident_ID`),
  ADD UNIQUE KEY `unique_person` (`Firstname`,`Lastname`,`Birthdate`),
  ADD UNIQUE KEY `unique_email` (`Email`),
  ADD UNIQUE KEY `unique_mobile` (`Mobile_Number`),
  ADD KEY `idx_resident_name` (`Lastname`,`Firstname`),
  ADD KEY `idx_name_birthdate` (`Firstname`,`Lastname`,`Birthdate`),
  ADD KEY `idx_email_mobile` (`Email`,`Mobile_Number`);

--
-- Indexes for table `user_accounts`
--
ALTER TABLE `user_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `resident_id` (`resident_id`),
  ADD KEY `idx_user_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `Announcement_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `Assignment_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `barangay_officials`
--
ALTER TABLE `barangay_officials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `blotters`
--
ALTER TABLE `blotters`
  MODIFY `Blotter_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `blotter_reference`
--
ALTER TABLE `blotter_reference`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `certificate`
--
ALTER TABLE `certificate`
  MODIFY `Certificate_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `contagious_disease`
--
ALTER TABLE `contagious_disease`
  MODIFY `Record_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `disability`
--
ALTER TABLE `disability`
  MODIFY `Record_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `diseases`
--
ALTER TABLE `diseases`
  MODIFY `Disease_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `email_verification_tokens`
--
ALTER TABLE `email_verification_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `households`
--
ALTER TABLE `households`
  MODIFY `Household_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `resident_businesses`
--
ALTER TABLE `resident_businesses`
  MODIFY `Business_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `non_resident`
--
ALTER TABLE `non_resident`
  MODIFY `NonResident_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `organization`
--
ALTER TABLE `organization`
  MODIFY `Organization_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `organization_members`
--
ALTER TABLE `organization_members`
  MODIFY `Member_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `request`
--
ALTER TABLE `request`
  MODIFY `Request_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `resident_information`
--
ALTER TABLE `resident_information`
  MODIFY `Resident_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `user_accounts`
--
ALTER TABLE `user_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`Resident_ID`) REFERENCES `resident_information` (`Resident_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`Household_ID`) REFERENCES `households` (`Household_ID`) ON DELETE CASCADE;

--
-- Constraints for table `households`
--
ALTER TABLE `households`
  ADD CONSTRAINT `fk_household_head_resident` FOREIGN KEY (`Head_Resident_ID`) REFERENCES `resident_information` (`Resident_ID`) ON DELETE SET NULL;

--
-- Constraints for table `blotter_reference`
--
ALTER TABLE `blotter_reference`
  ADD CONSTRAINT `blotter_reference_ibfk_1` FOREIGN KEY (`Blotter_ID`) REFERENCES `blotters` (`Blotter_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `blotter_reference_ibfk_2` FOREIGN KEY (`Resident_ID`) REFERENCES `resident_information` (`Resident_ID`) ON DELETE SET NULL,
  ADD CONSTRAINT `blotter_reference_ibfk_3` FOREIGN KEY (`Non_Resident_ID`) REFERENCES `non_resident` (`NonResident_ID`) ON DELETE SET NULL;

--
-- Constraints for table `contagious_disease`
--
ALTER TABLE `contagious_disease`
  ADD CONSTRAINT `contagious_disease_ibfk_1` FOREIGN KEY (`Resident_ID`) REFERENCES `resident_information` (`Resident_ID`) ON DELETE CASCADE;

--
-- Constraints for table `disability`
--
ALTER TABLE `disability`
  ADD CONSTRAINT `disability_ibfk_1` FOREIGN KEY (`Resident_ID`) REFERENCES `resident_information` (`Resident_ID`) ON DELETE CASCADE;

--
-- Constraints for table `email_verification_tokens`
--
ALTER TABLE `email_verification_tokens`
  ADD CONSTRAINT `fk_email_verification_user` FOREIGN KEY (`user_account_id`) REFERENCES `user_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `organization`
--
ALTER TABLE `organization`
  ADD CONSTRAINT `fk_organization_resident` FOREIGN KEY (`Resident_ID`) REFERENCES `resident_information` (`Resident_ID`) ON DELETE SET NULL;

--
-- Constraints for table `organization_members`
--
ALTER TABLE `organization_members`
  ADD CONSTRAINT `organization_members_ibfk_1` FOREIGN KEY (`Organization_ID`) REFERENCES `organization` (`Organization_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `organization_members_ibfk_2` FOREIGN KEY (`Resident_ID`) REFERENCES `resident_information` (`Resident_ID`) ON DELETE CASCADE;

--
-- Constraints for table `resident_businesses`
--
ALTER TABLE `resident_businesses`
  ADD CONSTRAINT `fk_business_resident` FOREIGN KEY (`Resident_ID`) REFERENCES `resident_information` (`Resident_ID`) ON DELETE CASCADE;

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_account_id`) REFERENCES `user_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `request`
--
ALTER TABLE `request`
  ADD CONSTRAINT `fk_request_certificate` FOREIGN KEY (`Certificate_ID`) REFERENCES `certificate` (`Certificate_ID`),
  ADD CONSTRAINT `fk_request_resident` FOREIGN KEY (`Resident_ID`) REFERENCES `resident_information` (`Resident_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_request_business` FOREIGN KEY (`Business_ID`) REFERENCES `resident_businesses` (`Business_ID`) ON DELETE SET NULL;

--
-- Constraints for table `user_accounts`
--
ALTER TABLE `user_accounts`
  ADD CONSTRAINT `user_accounts_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `resident_information` (`Resident_ID`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
