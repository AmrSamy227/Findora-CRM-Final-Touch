-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 04, 2026 at 06:45 PM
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
-- Database: `findoraa_crm`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL COMMENT 'FK → companies.id',
  `user_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'User who performed action (nullable for system)',
  `action` varchar(100) NOT NULL COMMENT 'e.g. user_created, login, profile_updated',
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `company_id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 1, 'profile_updated', 'User updated their profile', '::1', '2026-04-28 00:39:47'),
(2, 1, 1, 'password_changed', 'User changed their password', '::1', '2026-04-28 01:37:59'),
(3, 18, 25, 'password_reset', 'Password reset via email', '::1', '2026-05-04 05:05:51'),
(4, 18, 25, 'password_reset', 'Password reset via email', '::1', '2026-05-04 05:10:16');

-- --------------------------------------------------------

--
-- Table structure for table `calendar_events`
--

CREATE TABLE `calendar_events` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL COMMENT 'FK → users.id (any role)',
  `agent_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK → employees.id (optional)',
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_time` time DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `calendar_events`
--

INSERT INTO `calendar_events` (`id`, `company_id`, `created_by`, `agent_id`, `title`, `description`, `event_date`, `event_time`, `created_at`, `updated_at`) VALUES
(1, NULL, 1, 1, 'Q3 Sales Review Meeting', 'Review Q3 targets and set Q4 goals with the team.', '2026-04-27', '10:00:00', '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(2, NULL, 2, NULL, 'HR Performance Reviews', 'Monthly performance reviews for all agents.', '2026-05-04', '09:00:00', '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(3, NULL, 3, 2, 'Palm Hills Client Site Visit', 'Show Tarek Fouad the Palm Villa A1 unit. Bring unit brochure.', '2026-05-01', '14:00:00', '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(4, 13, 16, NULL, 'unit Zayed Villa Z1 closing', '', '2026-05-02', '17:00:00', '2026-05-01 03:29:30', '2026-05-01 03:29:30');

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(191) DEFAULT NULL,
  `phone` varchar(30) NOT NULL,
  `address` varchar(400) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `assigned_agent_id` int(10) UNSIGNED DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `avatar_path` varchar(500) DEFAULT NULL,
  `status` enum('new','contacted','qualified','lost') DEFAULT 'new',
  `last_contact` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `company_id`, `name`, `email`, `phone`, `address`, `notes`, `assigned_agent_id`, `deleted_at`, `created_at`, `updated_at`, `avatar_path`, `status`, `last_contact`) VALUES
(1, NULL, 'Karim Mansour', 'karim@email.com', '01001111111', 'Heliopolis, Cairo', 'Interested in apartments', 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00', NULL, 'new', NULL),
(2, NULL, 'Dina El-Sayed', 'dina@email.com', '01002222222', 'Maadi, Cairo', 'Looking for family villa', 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00', NULL, 'new', NULL),
(3, NULL, 'Hassan Ibrahim', 'hassan@email.com', '01003333333', 'New Cairo', 'Cash buyer — wants penthouse', 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00', NULL, 'new', NULL),
(4, NULL, 'Nour Abdallah', 'nour@email.com', '01004444444', 'Zamalek, Cairo', 'Budget 3–5M, prefers New Cairo', 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00', NULL, 'new', NULL),
(5, NULL, 'Tarek Fouad', 'tarek@email.com', '01005555555', '6th October', 'Interested in Palm Hills villas', 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00', NULL, 'new', NULL),
(8, 13, 'Youseff Gaber', NULL, '+201146538762', NULL, '', NULL, NULL, '2026-05-01 03:26:07', '2026-05-01 03:26:07', NULL, 'contacted', '2026-05-01 03:26:07'),
(10, 18, 'Youseff Gaber', NULL, '+201146538762', NULL, '', 27, NULL, '2026-05-04 04:39:25', '2026-05-04 04:39:25', NULL, 'new', '2026-05-04 04:39:25'),
(12, 20, 'Youseff Gaber', NULL, '+201146538762', NULL, '', 32, NULL, '2026-05-04 16:41:34', '2026-05-04 16:41:34', NULL, 'new', '2026-05-04 16:41:34');

-- --------------------------------------------------------

--
-- Table structure for table `client_documents`
--

CREATE TABLE `client_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `client_id` int(10) UNSIGNED NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(50) NOT NULL COMMENT 'MIME from mime_content_type()',
  `original_name` varchar(255) NOT NULL,
  `uploaded_by` int(10) UNSIGNED NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `companies`
--

CREATE TABLE `companies` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `email` varchar(191) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `address` varchar(500) DEFAULT NULL COMMENT 'Company physical address',
  `logo` varchar(500) DEFAULT NULL COMMENT 'Company logo URL',
  `subscription_plan` enum('basic','pro','enterprise') NOT NULL DEFAULT 'basic',
  `subscription_status` enum('active','suspended','expired') NOT NULL DEFAULT 'active' COMMENT 'Subscription status',
  `subscription_start` date DEFAULT NULL COMMENT 'Subscription start date',
  `subscription_end` date DEFAULT NULL COMMENT 'Subscription end date',
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'JSON settings object' CHECK (json_valid(`settings`)),
  `billing_email` varchar(191) DEFAULT NULL COMMENT 'Billing contact email',
  `website` varchar(255) DEFAULT NULL,
  `license_number` varchar(100) DEFAULT NULL,
  `tax_id` varchar(100) DEFAULT NULL,
  `logo_path` varchar(500) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `companies`
--

INSERT INTO `companies` (`id`, `name`, `email`, `phone`, `is_active`, `created_at`, `updated_at`, `address`, `logo`, `subscription_plan`, `subscription_status`, `subscription_start`, `subscription_end`, `settings`, `billing_email`, `website`, `license_number`, `tax_id`, `logo_path`, `city`, `country`, `description`) VALUES
(1, 'FINDORAA Main', 'company@findoraa.com', '201001234567', 1, '2026-04-26 16:46:44', '2026-05-01 01:43:31', NULL, NULL, 'basic', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 'Findoraa Main', 'admin@findoraa.com', NULL, 1, '2026-04-26 16:53:55', '2026-05-01 01:43:31', NULL, NULL, 'basic', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(11, 'Realtor', 'youssefgaber194@gmail.com', '+201149935973', 1, '2026-04-26 19:38:38', '2026-05-01 01:43:31', NULL, NULL, 'basic', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(13, 'Hawari', 'hossamelementary@gmail.com', '+201149935973', 1, '2026-04-28 20:10:00', '2026-05-01 02:21:47', NULL, 'uploads/logos/company_13_1777585595.webp', 'basic', 'active', NULL, NULL, NULL, NULL, NULL, '12355968965', '11286', 'uploads/logos/company_13_1777591307.jpg', NULL, NULL, NULL),
(14, 'Basic Corp Test', 'basic@corp.com', '12345678', 1, '2026-05-01 01:48:19', '2026-05-01 01:48:19', NULL, NULL, 'basic', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(18, 'Alantro', 'jassperjordan7@gmail.com', '+201149935973', 1, '2026-05-04 04:31:02', '2026-05-04 04:31:02', '742 Evergreen Terrace', NULL, 'pro', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Portland', 'United States', ''),
(20, 'Realtor', 'nourkamal347@gmail.com', '+201149935973', 1, '2026-05-04 16:29:30', '2026-05-04 16:38:57', '742 Evergreen Terrace', NULL, 'pro', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'uploads/logos/company_20_1777901937.jpg', 'Portland', 'United States', '');

-- --------------------------------------------------------

--
-- Table structure for table `company_profiles`
--

CREATE TABLE `company_profiles` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `employees_count` int(11) NOT NULL DEFAULT 0,
  `established_year` int(11) DEFAULT NULL,
  `address` varchar(500) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state_province` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `company_profiles`
--

INSERT INTO `company_profiles` (`id`, `company_id`, `industry`, `employees_count`, `established_year`, `address`, `city`, `state_province`, `country`, `postal_code`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'Real Estate', 5, 2020, '123 Real Estate Street', 'Cairo', NULL, 'Egypt', NULL, 'Leading real estate solutions provider', '2026-04-28 14:02:18', '2026-04-28 14:02:18'),
(2, 13, 'Real Estate', 50, 2024, '742 Evergreen Terrace', 'Portland', 'Oregon', 'United States', '97201', NULL, '2026-05-01 01:32:31', '2026-05-01 01:32:31');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(191) DEFAULT NULL,
  `phone` varchar(30) NOT NULL,
  `budget_min` decimal(15,2) DEFAULT NULL,
  `budget_max` decimal(15,2) DEFAULT NULL,
  `preferred_location` varchar(200) DEFAULT NULL,
  `preferred_type` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `assigned_agent_id` int(10) UNSIGNED DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `deals`
--

CREATE TABLE `deals` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `property_id` int(10) UNSIGNED DEFAULT NULL,
  `client_id` int(10) UNSIGNED DEFAULT NULL,
  `customer_id` int(10) UNSIGNED DEFAULT NULL,
  `agent_id` int(10) UNSIGNED DEFAULT NULL,
  `deal_value` decimal(15,2) DEFAULT NULL,
  `commission` decimal(15,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `deal_date` date NOT NULL,
  `status` enum('open','closed','lost') DEFAULT 'open',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `deals`
--

INSERT INTO `deals` (`id`, `company_id`, `property_id`, `client_id`, `customer_id`, `agent_id`, `deal_value`, `commission`, `notes`, `deal_date`, `status`, `deleted_at`, `created_at`, `closed_at`) VALUES
(1, NULL, 3, 3, NULL, 1, 8500000.00, 255000.00, 'Cash purchase. Signed March 2024.', '2024-03-15', 'open', NULL, '2026-04-24 19:24:00', NULL),
(2, NULL, 6, 1, NULL, 2, 4100000.00, 102500.00, 'Installment plan approved.', '2024-06-20', 'open', NULL, '2026-04-24 19:24:00', NULL),
(3, NULL, 10, 5, NULL, 3, 1500000.00, 30000.00, 'Quick cash sale for retail space.', '2024-09-01', 'open', NULL, '2026-04-24 19:24:00', NULL),
(4, 13, 30, 8, NULL, 19, 7300000.00, NULL, NULL, '0000-00-00', 'closed', NULL, '2026-05-01 03:58:59', '2026-05-01 04:03:04'),
(5, 13, 32, 8, NULL, 16, 7300000.00, NULL, NULL, '0000-00-00', 'closed', NULL, '2026-05-01 04:28:21', '2026-05-01 04:28:44'),
(6, 13, 31, 8, NULL, 16, 7300000.00, NULL, NULL, '0000-00-00', 'open', NULL, '2026-05-01 04:32:38', NULL),
(7, 18, 33, 10, NULL, 25, 7300000.00, NULL, NULL, '0000-00-00', 'closed', NULL, '2026-05-04 04:39:51', '2026-05-04 04:40:17'),
(9, 20, 35, 12, NULL, 32, 7300000.00, NULL, NULL, '0000-00-00', 'closed', NULL, '2026-05-04 16:42:05', '2026-05-04 16:42:16');

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL,
  `recipient_email` varchar(191) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `status` enum('pending','sent','failed') NOT NULL DEFAULT 'pending',
  `error_message` text DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'Linked user account (optional)',
  `name` varchar(150) NOT NULL,
  `email` varchar(191) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `role_title` varchar(100) DEFAULT NULL COMMENT 'e.g. Senior Sales Agent',
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 2.50,
  `avatar_path` varchar(500) DEFAULT NULL,
  `cover_image_path` varchar(500) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `company_id`, `user_id`, `name`, `email`, `phone`, `role_title`, `commission_rate`, `avatar_path`, `cover_image_path`, `status`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, NULL, 1, 'Ahmed Samy', 'ahmed@findoraa.com', '01001234567', 'Sales Manager', 3.00, NULL, NULL, 'active', NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(2, NULL, 3, 'Omar Khalil', 'omar@findoraa.com', '01112345678', 'Senior Sales Agent', 2.50, NULL, NULL, 'active', NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(3, NULL, NULL, 'Mona Adel', 'mona@findoraa.com', '01223456789', 'Sales Agent', 2.00, NULL, NULL, 'active', NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `email` varchar(191) NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `ip_address`, `email`, `success`, `attempted_at`) VALUES
(1, '::1', 'admin@findoraa.com', 1, '2026-04-24 20:06:35'),
(2, '::1', 'admin@findoraa.com', 1, '2026-04-24 20:10:12'),
(3, '::1', 'hr@findoraa.com', 1, '2026-04-24 20:10:56'),
(4, '::1', 'agent@findoraa.com', 1, '2026-04-24 20:12:00'),
(5, '::1', 'agent@findoraa.com', 1, '2026-04-24 20:15:09'),
(6, '::1', 'agent@findoraa.com', 1, '2026-04-24 20:17:51'),
(7, '::1', 'admin@findoraa.com', 1, '2026-04-24 20:26:34'),
(8, '::1', 'admin@findoraa.com', 1, '2026-04-24 23:01:13'),
(9, '::1', 'admin@findoraa.com', 1, '2026-04-24 23:14:33'),
(10, '::1', 'admin@findoraa.com', 1, '2026-04-24 23:57:43'),
(11, '::1', 'admin@findoraa.com', 1, '2026-04-25 00:07:57'),
(12, '::1', 'admin@findoraa.com', 1, '2026-04-25 00:07:59'),
(13, '::1', 'admin@findoraa.com', 1, '2026-04-25 00:08:09'),
(14, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:30:03'),
(15, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:30:06'),
(16, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:30:07'),
(17, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:30:22'),
(18, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:30:33'),
(19, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:30:40'),
(20, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:30:41'),
(21, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:32:20'),
(22, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:32:29'),
(23, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:32:45'),
(24, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:34:56'),
(25, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:35:20'),
(26, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:39:56'),
(27, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:39:59'),
(28, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:40:24'),
(29, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:40:38'),
(30, '::1', 'admin@findoraa.com', 1, '2026-04-25 13:42:30'),
(31, '::1', 'agent@findoraa.com', 1, '2026-04-25 19:49:25'),
(32, '::1', 'hr@findoraa.com', 1, '2026-04-25 19:53:10'),
(33, '::1', 'agent@findoraa.com', 1, '2026-04-25 19:54:11'),
(34, '::1', 'hr@findoraa.com', 1, '2026-04-25 19:55:21'),
(35, '::1', 'admin@findoraa.com', 1, '2026-04-25 19:55:47'),
(36, '::1', 'admin@findoraa.com', 1, '2026-04-26 00:44:05'),
(37, '::1', 'admin@findoraa.com', 1, '2026-04-26 01:51:43'),
(38, '::1', 'admin@findoraa.com', 1, '2026-04-26 02:34:34'),
(39, '::1', 'amrsamihst@gmail.com', 0, '2026-04-26 03:02:30'),
(40, '::1', 'amrsamihst@gmail.com', 0, '2026-04-26 03:02:31'),
(41, '::1', 'amrsamihst@gmail.com', 0, '2026-04-26 03:02:32'),
(42, '::1', 'amrsamihst@gmail.com', 0, '2026-04-26 03:02:33'),
(43, '::1', 'amrsamihst@gmail.com', 0, '2026-04-26 03:02:35'),
(44, '::1', 'admin@findoraa.com', 0, '2026-04-26 03:51:45'),
(45, '::1', 'admin@findoraa.com', 1, '2026-04-26 16:54:29'),
(46, '::1', 'amrsamihst@gmail.com', 0, '2026-04-26 17:31:39'),
(47, '::1', 'amrsamihst@gmail.com', 0, '2026-04-26 17:31:43'),
(48, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-26 17:44:42'),
(49, '::1', 'nourkamal@gmail.com', 0, '2026-04-26 19:32:52'),
(50, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-26 19:39:36'),
(51, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-26 20:31:40'),
(52, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-26 21:35:57'),
(53, '::1', 'admin@findoraa.com', 1, '2026-04-26 22:01:49'),
(54, '::1', 'admin@findoraa.com', 0, '2026-04-26 22:02:05'),
(55, '::1', 'admin@findoraa.com', 0, '2026-04-26 22:02:09'),
(56, '::1', 'admin@findoraa.com', 1, '2026-04-26 22:02:17'),
(57, '::1', 'admin9@findoraa.com', 0, '2026-04-26 22:02:26'),
(58, '::1', 'admin@findoraa.com', 1, '2026-04-26 22:02:32'),
(59, '::1', 'admin@findoraa.com', 1, '2026-04-27 00:05:30'),
(60, '::1', 'admin@findoraa.com', 1, '2026-04-27 19:53:37'),
(61, '::1', 'agent@findoraa.com', 0, '2026-04-27 19:57:58'),
(62, '::1', 'admin@findoraa.com', 1, '2026-04-27 21:21:32'),
(63, '::1', 'admin@findoraa.com', 1, '2026-04-28 00:33:23'),
(64, '::1', 'admin@findoraa.com', 1, '2026-04-28 00:33:25'),
(65, '::1', 'admin@findoraa.com', 1, '2026-04-28 00:33:29'),
(66, '::1', 'admin@findoraa.com', 1, '2026-04-28 00:33:38'),
(67, '::1', 'admin@findoraa.com', 1, '2026-04-28 00:35:32'),
(68, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 00:41:57'),
(69, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:15:23'),
(70, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:15:28'),
(71, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:16:01'),
(72, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:16:05'),
(73, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:17:14'),
(74, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:17:21'),
(75, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:17:55'),
(76, '::1', 'youssefgaber194@gmail.com', 0, '2026-04-28 01:18:04'),
(77, '::1', 'youssefgaber194@gmail.com', 0, '2026-04-28 01:18:06'),
(78, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:18:11'),
(79, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:18:12'),
(80, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:21:51'),
(81, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:21:58'),
(82, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:25:42'),
(83, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:26:17'),
(84, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:26:36'),
(85, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:26:50'),
(86, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 01:31:16'),
(87, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:31:26'),
(88, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:31:29'),
(89, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:31:32'),
(90, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:31:35'),
(91, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:31:38'),
(92, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:32:54'),
(93, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:35:04'),
(94, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:35:07'),
(95, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:35:58'),
(96, '::1', 'admin@findoraa.com', 0, '2026-04-28 01:38:30'),
(97, '::1', 'admin@findoraa.com', 1, '2026-04-28 01:38:39'),
(98, '::1', 'admin@findoraa.com', 1, '2026-04-28 02:03:48'),
(99, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:07:32'),
(100, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:26:44'),
(101, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:26:56'),
(102, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:31:08'),
(103, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:33:55'),
(104, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:34:02'),
(105, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:34:59'),
(106, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:36:29'),
(107, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:36:40'),
(108, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:41:05'),
(109, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:41:18'),
(110, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:41:32'),
(111, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:43:34'),
(112, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:44:50'),
(113, '::1', 'admin@findoraa.com', 1, '2026-04-28 14:56:35'),
(114, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 14:59:10'),
(115, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 15:02:58'),
(116, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 15:03:01'),
(117, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 15:03:04'),
(118, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 15:03:09'),
(119, '::1', 'admin@findoraa.com', 1, '2026-04-28 15:03:15'),
(120, '::1', 'admin@findoraa.com', 1, '2026-04-28 15:05:09'),
(121, '::1', 'admin@findoraa.com', 1, '2026-04-28 15:06:31'),
(122, '::1', 'admin@findoraa.com', 1, '2026-04-28 15:07:39'),
(123, '::1', 'admin@findoraa.com', 1, '2026-04-28 15:09:34'),
(124, '::1', 'admin@findoraa.com', 1, '2026-04-28 15:09:41'),
(125, '::1', 'admin@findoraa.com', 1, '2026-04-28 15:10:06'),
(126, '::1', 'admin@findoraa.com', 1, '2026-04-28 15:13:31'),
(127, '::1', 'admin@findoraa.com', 1, '2026-04-28 17:19:07'),
(128, '::1', 'admin@findoraa.com', 1, '2026-04-28 17:19:19'),
(129, '::1', 'admin@findoraa.com', 1, '2026-04-28 17:20:47'),
(130, '::1', 'admin@findoraa.com', 1, '2026-04-28 17:21:09'),
(131, '::1', 'admin@findoraa.com', 1, '2026-04-28 17:21:11'),
(132, '::1', 'admin@findoraa.com', 1, '2026-04-28 17:21:44'),
(133, '::1', 'admin@findoraa.com', 1, '2026-04-28 17:25:22'),
(134, '::1', 'admin@findoraa.com', 1, '2026-04-28 17:25:44'),
(135, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 17:26:25'),
(136, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 17:26:59'),
(137, '::1', 'youssefgaber194@gmail.com', 1, '2026-04-28 17:29:41'),
(138, '::1', 'admin@findoraa.com', 1, '2026-04-28 17:29:57'),
(139, '::1', 'admin@findoraa.com', 1, '2026-04-28 19:43:02'),
(140, '::1', 'admin@findoraa.com', 1, '2026-04-28 19:52:58'),
(141, '::1', 'admin@findoraa.com', 1, '2026-04-28 20:05:15'),
(142, '::1', 'admin@findoraa.com', 1, '2026-04-28 20:08:00'),
(143, '::1', 'hossamelementary@gmail.com', 1, '2026-04-28 20:10:33'),
(144, '::1', 'amrsami005@gmail.com', 0, '2026-04-28 20:12:20'),
(145, '::1', 'hossamelementary@gmail.com', 1, '2026-04-28 20:14:05'),
(146, '::1', 'Hossamhoda@findora.com', 1, '2026-04-28 20:22:19'),
(147, '::1', 'hossamelementary@gmail.com', 1, '2026-04-28 20:28:36'),
(148, '::1', 'amrsami005@findora.com', 1, '2026-04-28 20:29:37'),
(149, '::1', 'admin@findoraa.com', 1, '2026-04-28 20:29:54'),
(150, '::1', 'hossamelementary@gmail.com', 1, '2026-04-28 20:30:55'),
(151, '::1', 'amrsami005@findora.com', 1, '2026-04-28 20:32:05'),
(152, '::1', 'admin@findoraa.com', 1, '2026-04-28 20:32:12'),
(153, '::1', 'amrsami005@gmail.com', 0, '2026-04-28 20:33:10'),
(154, '::1', 'amrsami005@gmail.com', 0, '2026-04-28 20:33:20'),
(155, '::1', 'amrsami005@gmail.com', 0, '2026-04-28 20:33:21'),
(156, '::1', 'amrsami005@gmail.com', 0, '2026-04-28 20:33:23'),
(157, '::1', 'amrsami005@gmail.com', 0, '2026-04-28 20:33:31'),
(158, '::1', 'amrsami005@gmail.com', 0, '2026-04-28 20:33:37'),
(159, '::1', 'amrsami005@gmail.com', 0, '2026-04-28 20:33:38'),
(160, '::1', 'amrsami005@findora.com', 1, '2026-04-28 20:33:46'),
(161, '::1', 'amrsami005@findora.com', 1, '2026-04-28 20:51:01'),
(162, '::1', 'amrsami005@findora.com', 1, '2026-04-28 20:51:36'),
(163, '::1', 'admin@findoraa.com', 1, '2026-04-28 21:11:25'),
(164, '::1', 'amrsami005@findora.com', 1, '2026-04-28 21:19:23'),
(165, '::1', 'admin@findoraa.com', 1, '2026-04-28 21:20:49'),
(166, '::1', 'hossamelementary@gmail.com', 1, '2026-04-28 22:08:26'),
(167, '::1', 'hossamelementary@gmail.com', 1, '2026-04-28 22:10:05'),
(168, '::1', 'hosamelmentary@gmail.com', 0, '2026-04-30 23:39:35'),
(169, '::1', 'hossamelmentary@gmail.com', 0, '2026-04-30 23:40:11'),
(170, '::1', 'hossamelmentary@gmail.com', 0, '2026-04-30 23:40:27'),
(171, '::1', 'hossamelementary@gmail.com', 0, '2026-04-30 23:40:44'),
(172, '::1', 'hossamelementary@gmail.com', 0, '2026-04-30 23:40:46'),
(173, '::1', 'hossamelementary@gmail.com', 0, '2026-04-30 23:40:48'),
(174, '::1', 'hossamelementary@gmail.com', 0, '2026-04-30 23:40:49'),
(175, '::1', 'hossamelementary@gmail.com', 1, '2026-04-30 23:41:15'),
(176, '::1', 'hossamelementary@gmail.com', 1, '2026-05-01 00:32:40'),
(177, '::1', 'hossamelementary@gmail.com', 1, '2026-05-01 02:20:42'),
(178, '::1', 'admin@findoraa.com', 1, '2026-05-01 02:40:41'),
(179, '::1', 'hossamelementary@gmail.com', 1, '2026-05-01 03:17:26'),
(180, '::1', 'Amrsami005@gmail.com', 0, '2026-05-01 03:33:37'),
(181, '::1', 'Amrsami005@findora.com', 1, '2026-05-01 03:33:46'),
(182, '::1', 'amrsami005@findora.com', 1, '2026-05-01 03:59:31'),
(183, '::1', 'hossamelemetary@gmail.com', 0, '2026-05-01 04:09:40'),
(184, '::1', 'hossamelemetary@gmail.com', 0, '2026-05-01 04:09:46'),
(185, '::1', 'hossamelementary@gmail.com', 1, '2026-05-01 04:09:54'),
(186, '::1', 'hossamelementary@gmail.com', 0, '2026-05-01 05:17:58'),
(187, '::1', 'hossamelementary@gmail.com', 1, '2026-05-01 05:18:04'),
(188, '::1', 'hossamelementary@gmail.com', 0, '2026-05-04 00:43:48'),
(189, '::1', 'hossamelementary@gmail.com', 1, '2026-05-04 00:43:53'),
(190, '::1', 'admin@findoraa.com', 1, '2026-05-04 01:13:56'),
(191, '::1', 'hossamelementary@gmail.com', 1, '2026-05-04 03:02:22'),
(192, '::1', 'jassperjordan7@gmail.com', 1, '2026-05-04 03:28:47'),
(193, '::1', 'hossamelementary@gmail.com', 0, '2026-05-04 04:00:30'),
(194, '::1', 'jassperjordan7@gmail.com', 1, '2026-05-04 04:00:35'),
(195, '::1', 'jassperjordan7@gmail.com', 1, '2026-05-04 04:12:43'),
(196, '::1', 'jassperjordan7@gmail.com', 0, '2026-05-04 04:21:55'),
(197, '::1', 'jassperjordan7@gmail.com', 1, '2026-05-04 04:24:07'),
(198, '::1', 'jassperjordan7@gmail.com', 1, '2026-05-04 04:32:12'),
(199, '::1', 'jassperjordan7@gmail.com', 0, '2026-05-04 05:06:43'),
(200, '::1', 'jassperjordan7@gmail.com', 0, '2026-05-04 05:07:19'),
(201, '::1', 'jassperjordan7@gmail.com', 0, '2026-05-04 05:07:20'),
(202, '::1', 'jassperjordan7@gmail.com', 0, '2026-05-04 05:07:21'),
(203, '::1', 'jassperjordan7@gmail.com', 0, '2026-05-04 05:07:21'),
(204, '::1', 'jassperjordan7@gmail.com', 1, '2026-05-04 05:07:27'),
(205, '::1', 'jassperjordan7@gmail.com', 1, '2026-05-04 05:10:34'),
(206, '::1', 'jassperjordan7@gmail.com', 1, '2026-05-04 05:29:47'),
(207, '::1', 'nourkamal@gmail.com', 0, '2026-05-04 15:31:51'),
(208, '::1', 'nourkamal@gmail.com', 0, '2026-05-04 15:31:59'),
(209, '::1', 'nourkamal347@gmail.com', 1, '2026-05-04 15:32:07'),
(210, '::1', 'amrsami05@gmail.com', 1, '2026-05-04 15:40:04'),
(211, '::1', 'amrsami05@gmail.com', 1, '2026-05-04 15:40:30'),
(212, '::1', 'amrsami05@gmail.com', 1, '2026-05-04 15:40:38'),
(213, '::1', 'nourkamal347@gmail.com', 1, '2026-05-04 15:43:50'),
(214, '::1', 'nourkamal347@gmail.com', 1, '2026-05-04 15:53:55'),
(215, '::1', 'nourkamal347@gmail.com', 1, '2026-05-04 15:54:07'),
(216, '::1', 'nourkamal347@gmail.com', 1, '2026-05-04 15:56:08'),
(217, '::1', 'nourkamal347@gmail.com', 1, '2026-05-04 15:58:54'),
(218, '::1', 'nourkamal347@gmail.com', 1, '2026-05-04 15:58:55'),
(219, '::1', 'nourkamal347@gmail.com', 1, '2026-05-04 16:32:01'),
(220, '::1', 'amrsami05@gmail.com', 1, '2026-05-04 16:40:26'),
(221, '::1', 'amrsami05@gmail.com', 1, '2026-05-04 16:40:58'),
(222, '::1', 'amrsami05@gmail.com', 1, '2026-05-04 16:44:02'),
(223, '::1', 'amrsami05@gmail.com', 1, '2026-05-04 16:44:07'),
(224, '::1', 'hossamhoda05@findoraa.com', 0, '2026-05-04 16:44:30'),
(225, '::1', 'hossamhoda05@findoraa.com', 0, '2026-05-04 16:44:53'),
(226, '::1', 'nourkamal347@gmail.com', 1, '2026-05-04 16:45:04'),
(227, '::1', 'nourkamal347@gmail.com', 1, '2026-05-04 19:07:58'),
(228, '::1', 'amrsami05@gmail.com', 1, '2026-05-04 19:08:30'),
(229, '::1', 'amrsami05@gmail.com', 1, '2026-05-04 19:10:27');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `type` enum('deal','unit','project','event','system','agent') NOT NULL DEFAULT 'system',
  `title` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `related_id` int(10) UNSIGNED DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL COMMENT 'e.g. deal, unit',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `company_id`, `user_id`, `type`, `title`, `body`, `is_read`, `related_id`, `related_type`, `created_at`) VALUES
(1, 1, 1, 'deal', 'New Deal Closed', 'Omar Khalil closed a deal for Palm Apt 301 at 4.1M EGP.', 0, 2, 'deal', '2026-04-24 19:24:00'),
(2, 1, 1, 'deal', 'Deal Logged', 'Mona Adel logged a deal for Zayed Shop 001 at 1.5M EGP.', 0, 3, 'deal', '2026-04-24 19:24:00'),
(3, 1, 1, 'unit', 'Unit Status Updated', 'Creek Apt 202 has been moved to Pending status.', 1, 2, 'unit', '2026-04-24 19:24:00'),
(4, 1, 1, 'project', 'New Project Added', 'Zayed Heights project has been created in Sheikh Zayed.', 1, 3, 'project', '2026-04-24 19:24:00'),
(5, 1, 1, 'system', 'Welcome to Findoraa CRM', 'Your CRM system is set up and ready. All 3 roles configured.', 1, NULL, NULL, '2026-04-24 19:24:00'),
(6, NULL, 2, 'deal', 'New Deal Alert', 'A deal worth 8.5M EGP was closed on Creek Penthouse.', 0, 1, 'deal', '2026-04-24 19:24:00'),
(8, 13, NULL, 'system', 'System Test', 'Notifications are now working!', 0, NULL, NULL, '2026-05-01 04:08:19'),
(9, 13, NULL, 'unit', 'New Unit Added', 'Unit \'Creek Apt 101\' has been added to the system.', 0, 32, 'unit', '2026-05-01 04:27:04'),
(10, 13, NULL, 'unit', 'Unit Updated', 'Unit \'Creek Apt 101\' has been updated.', 0, 32, 'unit', '2026-05-01 04:27:06'),
(11, 13, 16, 'unit', 'Property Assigned', 'You have assigned yourself to property ID #32.', 0, 32, 'unit', '2026-05-01 04:27:34'),
(12, 13, NULL, 'deal', 'New Deal Started', 'A new deal for property \'Creek Apt 101\' has been opened.', 0, 5, 'deal', '2026-05-01 04:28:21'),
(13, 13, NULL, 'deal', 'Deal Closed!', 'Deal ID #5 has been successfully closed.', 1, 5, 'deal', '2026-05-01 04:28:44'),
(14, 13, NULL, 'unit', 'Unit Updated', 'Unit \'Zayed Villa Z1\' has been updated.', 1, 30, 'unit', '2026-05-01 04:32:08'),
(15, 13, 16, 'unit', 'Property Assigned', 'You have assigned yourself to property ID #31.', 0, 31, 'unit', '2026-05-01 04:32:31'),
(16, 13, NULL, 'deal', 'New Deal Started', 'Agent (Hawari Admin) has started a new deal with Youseff Gaber for property \'Zayed Villa Z2\'. Value: 7,300,000 EGP.', 0, 6, 'deal', '2026-05-01 04:32:38'),
(17, 13, NULL, 'agent', 'New Team Member', 'Anter naser has joined as a Senior Agent.', 0, 21, 'user', '2026-05-01 04:46:24'),
(18, 13, NULL, 'agent', 'Team Member Updated', 'User \'Amr sami\' profile has been updated.', 0, 19, 'user', '2026-05-01 04:46:36'),
(19, 13, NULL, 'agent', 'Team Member Updated', 'User \'Amr sami\' profile has been updated.', 0, 19, 'user', '2026-05-01 04:46:49'),
(20, 13, NULL, 'agent', 'Team Member Updated', 'User \'Amr sami\' profile has been updated.', 0, 19, 'user', '2026-05-04 03:19:56'),
(21, 13, NULL, 'project', 'New Project Created', 'Project \'Parkside (O West)\' has been created at New Administrative Capital.', 0, 21, 'project', '2026-05-04 03:24:36'),
(24, 18, NULL, 'project', 'New Project Created', 'Project \'Palm Hills\' has been created at 6th October.', 0, 23, 'project', '2026-05-04 04:33:15'),
(25, 18, NULL, 'unit', 'New Unit Added', 'Unit \'Zayed Villa Z1\' has been added to the system.', 0, 33, 'unit', '2026-05-04 04:34:05'),
(26, 18, NULL, 'unit', 'Unit Updated', 'Unit \'Zayed Villa Z1\' has been updated.', 0, 33, 'unit', '2026-05-04 04:34:31'),
(27, 18, 25, 'unit', 'Property Assigned', 'You have assigned yourself to property ID #33.', 0, 33, 'unit', '2026-05-04 04:35:09'),
(28, 18, NULL, 'agent', 'New Team Member', 'Amr sami has joined as a AGENT.', 0, 27, 'user', '2026-05-04 04:38:36'),
(29, 18, NULL, 'system', 'New Client Added', 'Client \'Youseff Gaber\' has been added to the system.', 0, 10, 'client', '2026-05-04 04:39:25'),
(30, 18, NULL, 'deal', 'New Deal Started', 'Agent (Alantro Admin) has started a new deal with Youseff Gaber for property \'Zayed Villa Z1\'. Value: 7,300,000 EGP.', 0, 7, 'deal', '2026-05-04 04:39:51'),
(31, 18, NULL, 'deal', 'Deal Closed!', 'Agent (Alantro Admin) has successfully closed Deal ID #7. Sold for 7,300,000 EGP by Youseff Gaber.', 0, 7, 'deal', '2026-05-04 04:40:17'),
(41, 20, NULL, 'project', 'New Project Created', 'Project \'Palm Hills\' has been created at 6th October.', 0, 25, 'project', '2026-05-04 16:33:13'),
(42, 20, NULL, 'unit', 'New Unit Added', 'Unit \'Zayed Villa Z1\' has been added to the system.', 0, 35, 'unit', '2026-05-04 16:34:37'),
(43, 20, NULL, 'unit', 'Unit Updated', 'Unit \'Zayed Villa Z1\' has been updated.', 0, 35, 'unit', '2026-05-04 16:35:05'),
(44, 20, NULL, 'agent', 'New Team Member', 'Amr sami has joined as a AGENT.', 0, 32, 'user', '2026-05-04 16:39:34'),
(45, 20, NULL, 'agent', 'New Team Member', 'Hossam Mahmoud has joined as a HR.', 0, 34, 'user', '2026-05-04 16:40:14'),
(46, 20, NULL, 'system', 'New Client Added', 'Client \'Youseff Gaber\' has been added to the system.', 0, 12, 'client', '2026-05-04 16:41:34'),
(47, 20, 32, 'agent', 'Property Assigned', 'You have assigned yourself to property ID #35.', 0, 35, 'unit', '2026-05-04 16:41:51'),
(48, 20, NULL, 'deal', 'New Deal Started', 'Agent (Amr sami) has started a new deal with Youseff Gaber for property \'Zayed Villa Z1\'. Value: 7,300,000 EGP.', 0, 9, 'deal', '2026-05-04 16:42:05'),
(49, 20, NULL, 'deal', 'Deal Closed!', 'Agent (Amr sami) has successfully closed Deal ID #9. Sold for 7,300,000 EGP by Youseff Gaber.', 0, 9, 'deal', '2026-05-04 16:42:16');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token` varchar(255) NOT NULL COMMENT 'Hashed token',
  `code` varchar(10) DEFAULT NULL COMMENT 'SMS/OTP code for phone reset',
  `method` enum('email','phone') NOT NULL DEFAULT 'email',
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`id`, `user_id`, `token`, `code`, `method`, `expires_at`, `used_at`, `created_at`) VALUES
(1, 25, 'c35e6b23e11267ffbef1d8a4a577ce813b679a91e23c00fe32fcb595a372fca6', NULL, 'email', '2026-05-04 04:56:17', '2026-05-04 05:03:41', '2026-05-04 04:56:17'),
(2, 25, 'd90402be687b61545bef7d2009f64527741c1c79e38b42245d3a074f11da88e8', NULL, 'email', '2026-05-05 04:03:41', '2026-05-04 05:03:54', '2026-05-04 05:03:41'),
(3, 25, 'bfd3cf943537c02bcb5f3ad8b0fbb5803aa34c675e5801dafd0e61138381d9a5', NULL, 'email', '2026-05-05 04:03:54', '2026-05-04 05:04:22', '2026-05-04 05:03:54'),
(4, 25, '4af5b257a5cc4e99195b111403950bb85dd2fb65b3fcd702b07ede561a4fe679', NULL, 'email', '2026-05-05 04:04:22', '2026-05-04 05:05:51', '2026-05-04 05:04:22'),
(5, 25, '42fcf1a15c48adbd1708a09606b7d13465a2d9be10a28ec3e091c88416ec6c54', NULL, 'email', '2026-05-05 04:09:08', '2026-05-04 05:09:51', '2026-05-04 05:09:08'),
(6, 25, '1731bde76e256346912514cd0518768b85fba2767044cb16758f47677b4012cd', NULL, 'email', '2026-05-05 04:09:51', '2026-05-04 05:10:16', '2026-05-04 05:09:51'),
(7, 16, '0231b7199ddf4ad67b33b30b70be85cd18518131606892f99cce9c704c5a3a14', NULL, 'email', '2026-05-05 04:14:23', NULL, '2026-05-04 05:14:23'),
(8, 1, 'a3c088f4681ad41c7d7234b7bbd3ca82a0f0bf905703ff15dd82c652c5459c00', '473201', 'phone', '2026-05-05 04:15:22', NULL, '2026-05-04 05:15:22');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL,
  `subscription_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `payment_method` varchar(50) NOT NULL COMMENT 'fake_card, fake_bank, etc.',
  `transaction_ref` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `company_id`, `subscription_id`, `amount`, `status`, `payment_method`, `transaction_ref`, `created_at`, `updated_at`) VALUES
(7, 11, 10, 79.99, 'paid', 'fake_card', 'TXN-11-1777221518', '2026-04-26 19:38:38', '2026-04-26 19:38:38'),
(8, 13, 11, 79.99, 'paid', 'fake_card', 'TXN-13-1777396200', '2026-04-28 20:10:00', '2026-04-28 20:10:00'),
(9, 14, 12, 29.99, 'paid', 'fake_card', 'TXN-14-1777589299', '2026-05-01 01:48:19', '2026-05-01 01:48:19'),
(13, 18, 16, 79.99, 'paid', 'fake_card', 'TXN-18-1777858262', '2026-05-04 04:31:02', '2026-05-04 04:31:02'),
(15, 20, 18, 79.99, 'paid', 'fake_card', 'TXN-20-1777901370', '2026-05-04 16:29:30', '2026-05-04 16:29:30');

-- --------------------------------------------------------

--
-- Table structure for table `payment_plans`
--

CREATE TABLE `payment_plans` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL,
  `plan_name` varchar(100) NOT NULL,
  `plan_type` enum('free','monthly','yearly','custom') NOT NULL DEFAULT 'free',
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `billing_cycle` enum('monthly','yearly','one-time') NOT NULL DEFAULT 'monthly',
  `max_users` int(11) NOT NULL DEFAULT 5,
  `max_projects` int(11) NOT NULL DEFAULT 10,
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `start_date` date NOT NULL,
  `renewal_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment_plans`
--

INSERT INTO `payment_plans` (`id`, `company_id`, `plan_name`, `plan_type`, `price`, `billing_cycle`, `max_users`, `max_projects`, `features`, `is_active`, `start_date`, `renewal_date`, `created_at`, `updated_at`) VALUES
(1, 1, 'Pro Plan', 'monthly', 299.00, 'monthly', 10, 20, '[\"crm\",\"reports\",\"analytics\",\"email_integration\"]', 1, '2024-01-01', '2024-05-01', '2026-04-28 14:02:18', '2026-04-28 14:02:18');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `location` varchar(300) NOT NULL,
  `description` text DEFAULT NULL,
  `cover_image_path` varchar(500) DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL COMMENT 'FK → users.id (admin)',
  `deleted_at` datetime DEFAULT NULL COMMENT 'Soft delete',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `company_id`, `name`, `location`, `description`, `cover_image_path`, `created_by`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'Creek Town', 'New Cairo', 'Premium waterfront apartments in New Cairo near AUC.', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 1, NULL, '2026-04-24 19:24:00', '2026-04-28 14:02:18'),
(2, 1, 'Palm Hills', '6th October', 'Luxury villas and apartments in the heart of 6th October.', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 1, NULL, '2026-04-24 19:24:00', '2026-04-28 14:02:18'),
(3, 1, 'Zayed Heights', 'Sheikh Zayed', 'Modern residences with stunning views in Sheikh Zayed.', NULL, 1, NULL, '2026-04-24 19:24:00', '2026-04-28 14:02:18'),
(16, 1, 'Modern Hills', 'Maadi', '', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 1, NULL, '2026-04-26 22:20:30', '2026-04-26 22:20:30'),
(17, 1, 'Mamsha Vista', 'New Cairo', 'تشاةلاؤتباشسعنبؤتاىلاسزنميؤ', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 1, NULL, '2026-04-27 01:47:16', '2026-04-27 01:47:16'),
(18, 1, 'Palm Hills', 'Maadi', '', 'https://new-projects-media.propertyfinder.com/project/e40f43f0-b970-4f9f-a6ee-b4aaac3746cd/gallery/image/PCLKcfi94zqp83MNP0-x9yJwaR46Crsp3g1_eeooRH4=/original.webp', 1, NULL, '2026-04-27 23:01:59', '2026-04-27 23:01:59'),
(19, 13, 'Palm Hills', 'Maadi', '', 'https://new-projects-media.propertyfinder.com/project/e40f43f0-b970-4f9f-a6ee-b4aaac3746cd/gallery/image/PCLKcfi94zqp83MNP0-x9yJwaR46Crsp3g1_eeooRH4=/original.webp', 16, NULL, '2026-04-28 20:14:21', '2026-04-28 20:14:21'),
(20, 13, 'Creek Town', '6th October', '', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 16, NULL, '2026-04-28 20:28:56', '2026-04-28 20:28:56'),
(21, 13, 'Parkside (O West)', 'New Administrative Capital', '', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 16, NULL, '2026-05-04 03:24:36', '2026-05-04 03:24:36'),
(23, 18, 'Palm Hills', '6th October', '', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 25, NULL, '2026-05-04 04:33:15', '2026-05-04 04:33:15'),
(25, 20, 'Palm Hills', '6th October', '', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 31, NULL, '2026-05-04 16:33:13', '2026-05-04 16:33:13');

-- --------------------------------------------------------

--
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token_hash` varchar(255) NOT NULL COMMENT 'SHA-256 of the cookie value',
  `expires_at` datetime NOT NULL COMMENT '30 days from creation',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL,
  `plan_id` int(10) UNSIGNED NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('active','expired','pending','cancelled') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `company_id`, `plan_id`, `start_date`, `end_date`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, '2026-04-26', '2026-05-26', 'active', '2026-04-26 16:46:44', '2026-04-26 16:46:44'),
(10, 11, 2, '2026-04-26', '2026-05-26', 'active', '2026-04-26 19:38:38', '2026-04-26 19:38:38'),
(11, 13, 2, '2026-04-28', '2026-05-28', 'active', '2026-04-28 20:10:00', '2026-04-28 20:10:00'),
(12, 14, 1, '2026-05-01', '2026-05-31', 'active', '2026-05-01 01:48:19', '2026-05-01 01:48:19'),
(16, 18, 2, '2026-05-04', '2026-06-03', 'active', '2026-05-04 04:31:02', '2026-05-04 04:31:02'),
(18, 20, 2, '2026-05-04', '2026-06-03', 'active', '2026-05-04 16:29:30', '2026-05-04 16:29:30');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `max_users` int(10) UNSIGNED NOT NULL DEFAULT 5,
  `max_projects` int(10) UNSIGNED NOT NULL DEFAULT 10,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `name`, `price`, `max_users`, `max_projects`, `description`, `is_active`, `created_at`) VALUES
(1, 'Basic', 29.99, 3, 5, 'Perfect for small teams', 1, '2026-04-26 02:11:45'),
(2, 'Pro', 79.99, 10, 25, 'For growing businesses', 1, '2026-04-26 02:11:45'),
(3, 'Enterprise', 199.99, 50, 100, 'Full-featured for large organizations', 1, '2026-04-26 02:11:45');

-- --------------------------------------------------------

--
-- Table structure for table `units`
--

CREATE TABLE `units` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `project_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL COMMENT 'e.g. Creek Apt 101',
  `type` enum('apartment','villa','studio','penthouse','office','shop') NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `area_sqm` decimal(8,2) NOT NULL,
  `rooms` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `bathrooms` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `floor` tinyint(4) DEFAULT NULL,
  `cover_image_path` varchar(500) DEFAULT NULL,
  `status` enum('available','reserved','sold') DEFAULT 'available',
  `payment_plan` varchar(100) DEFAULT NULL,
  `delivery_date` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `assigned_agent_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK → employees.id',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `units`
--

INSERT INTO `units` (`id`, `company_id`, `project_id`, `name`, `type`, `price`, `area_sqm`, `rooms`, `bathrooms`, `floor`, `cover_image_path`, `status`, `payment_plan`, `delivery_date`, `description`, `assigned_agent_id`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, NULL, 1, 'Creek Apt 101', 'apartment', 2500000.00, 120.00, 2, 1, 1, NULL, 'available', 'Cash / Installments', '2025 Q4', NULL, 2, NULL, '2026-04-24 19:24:00', '2026-04-25 00:55:53'),
(2, NULL, 1, 'Creek Apt 202', 'apartment', 3200000.00, 155.00, 2, 2, 2, NULL, '', 'Cash', 'Immediate', NULL, 2, NULL, '2026-04-24 19:24:00', '2026-05-01 03:03:50'),
(3, NULL, 1, 'Creek Penthouse', 'penthouse', 8500000.00, 300.00, 4, 3, 10, NULL, 'sold', 'Cash', '2024 Q4', NULL, 1, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(4, NULL, 2, 'Palm Villa A1', 'villa', 12000000.00, 450.00, 5, 4, NULL, NULL, 'available', 'Installments 7y', '2026 Q3', NULL, 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(5, NULL, 2, 'Palm Studio 5', 'studio', 1800000.00, 55.00, 1, 1, 5, NULL, 'available', 'Cash', '2025 Q2', NULL, 3, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(6, NULL, 2, 'Palm Apt 301', 'apartment', 4100000.00, 180.00, 3, 2, 3, NULL, 'sold', 'Installments 5y', '2024 Q3', NULL, 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(7, NULL, 2, 'Palm Office B2', 'office', 3500000.00, 90.00, 2, 1, 2, NULL, '', 'Cash / Lease', '2025 Q4', NULL, 3, NULL, '2026-04-24 19:24:00', '2026-05-01 03:03:50'),
(8, NULL, 3, 'Zayed Apt 1A', 'apartment', 2900000.00, 135.00, 3, 2, 1, NULL, 'available', 'Installments 6y', '2026 Q2', NULL, 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(9, NULL, 3, 'Zayed Villa Z1', 'villa', 9500000.00, 380.00, 6, 3, NULL, NULL, '', 'Installments 10y', '2027 Q1', NULL, 1, NULL, '2026-04-24 19:24:00', '2026-05-01 03:03:50'),
(10, NULL, 3, 'Zayed Shop 001', 'shop', 1500000.00, 40.00, 1, 1, NULL, NULL, 'sold', 'Cash', '2024 Q2', NULL, 3, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(17, 1, 16, 'Zayed Villa Z1', 'apartment', 9500000.00, 170.00, 3, 3, 1, 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 'available', 'Cash', 'Immediate', NULL, NULL, '2026-04-26 23:57:19', '2026-04-26 22:25:20', '2026-04-26 23:57:19'),
(18, 1, 16, 'Zayed Villa Z1', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', 'Cash', 'Immediate', NULL, NULL, '2026-04-27 00:37:24', '2026-04-26 23:56:36', '2026-04-27 00:37:24'),
(19, 1, 16, 'Zayed Villa Z1', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', NULL, NULL, NULL, NULL, '2026-04-27 00:53:48', '2026-04-27 00:36:58', '2026-04-27 00:53:48'),
(20, 1, 16, 'Zayed Villa Z1', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', NULL, NULL, NULL, NULL, '2026-04-27 01:10:20', '2026-04-27 00:37:33', '2026-04-27 01:10:20'),
(21, 1, 16, 'Zayed Villa Z1', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', 'Cash', 'Immediate', NULL, NULL, '2026-04-27 01:10:22', '2026-04-27 00:54:00', '2026-04-27 01:10:22'),
(22, 1, 16, 'Zayed Villa Z1', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', 'Cash', 'Immediate', NULL, NULL, '2026-04-27 01:10:24', '2026-04-27 00:56:24', '2026-04-27 01:10:24'),
(23, 1, 16, 'Creek Apt 101', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', 'Cash', 'Immediate', NULL, NULL, NULL, '2026-04-27 00:58:55', '2026-04-27 01:46:30'),
(24, 1, 16, 'Creek Apt 101', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', 'Cash', 'After period', NULL, NULL, '2026-04-27 01:10:26', '2026-04-27 01:02:13', '2026-04-27 01:10:26'),
(25, 1, 16, 'Creek Apt 101', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', NULL, NULL, NULL, NULL, NULL, '2026-04-27 01:03:33', '2026-04-27 01:03:33'),
(26, 1, 16, 'Creek Apt 101', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', 'Cash', 'Immediate', NULL, NULL, NULL, '2026-04-27 01:09:22', '2026-04-27 22:52:39'),
(27, 1, 16, 'Creek Apt 101', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', 'Cash', 'Immediate', NULL, NULL, NULL, '2026-04-27 01:10:55', '2026-04-27 22:04:19'),
(28, 1, 16, 'Creek Apt 101', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', 'Cash', 'Immediate', NULL, NULL, NULL, '2026-04-27 01:45:42', '2026-04-27 21:44:16'),
(29, 1, 18, 'Zayed Villa Z1', 'apartment', 7.00, 200.00, 4, 4, 1, NULL, 'available', 'Cash', 'Immediate', NULL, NULL, NULL, '2026-04-28 21:31:02', '2026-04-28 21:31:04'),
(30, 13, 19, 'Zayed Villa Z1', 'apartment', 7300000.00, 200.00, 4, 4, 1, NULL, 'available', 'Cash', 'Immediate', NULL, 19, NULL, '2026-04-30 23:46:46', '2026-05-01 04:32:08'),
(31, 13, 19, 'Zayed Villa Z2', 'apartment', 7300000.00, 200.00, 4, 4, 1, NULL, 'reserved', 'Cash', 'Immediate', NULL, 16, NULL, '2026-05-01 04:10:36', '2026-05-01 04:32:38'),
(32, 13, 20, 'Creek Apt 101', 'apartment', 7300000.00, 200.00, 4, 4, 1, NULL, 'sold', 'Cash', 'Immediate', NULL, 16, NULL, '2026-05-01 04:27:04', '2026-05-01 04:28:44'),
(33, 18, 23, 'Zayed Villa Z1', 'apartment', 7300000.00, 200.00, 4, 4, 1, NULL, 'sold', 'Cash', 'Immediate', NULL, 25, NULL, '2026-05-04 04:34:05', '2026-05-04 04:40:17'),
(35, 20, 25, 'Zayed Villa Z1', 'apartment', 7300000.00, 200.00, 4, 4, 1, NULL, 'sold', 'Cash', 'Immediate', NULL, 32, NULL, '2026-05-04 16:34:37', '2026-05-04 16:42:16');

-- --------------------------------------------------------

--
-- Table structure for table `unit_images`
--

CREATE TABLE `unit_images` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `unit_id` int(10) UNSIGNED NOT NULL,
  `image_path` varchar(500) NOT NULL,
  `sort_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `is_main` tinyint(1) NOT NULL DEFAULT 0,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `unit_images`
--

INSERT INTO `unit_images` (`id`, `company_id`, `unit_id`, `image_path`, `sort_order`, `is_main`, `uploaded_at`) VALUES
(1, 1, 28, 'uploads/units/unit_28_1777315437_85b95363.png', 1, 1, '2026-04-27 21:43:57'),
(2, 1, 28, 'uploads/units/unit_28_1777315451_6b1f0293.webp', 2, 0, '2026-04-27 21:44:11'),
(3, 1, 27, 'uploads/units/unit_27_1777316657_651b59a1.png', 1, 1, '2026-04-27 22:04:17'),
(4, 1, 26, 'https://prod-images.nawy.com/processed/compound/cover_image/148/high.webp', 1, 1, '2026-04-27 22:52:36'),
(5, 1, 29, 'uploads/units/unit_29_1777401062_94bfc3e1.jpg', 1, 1, '2026-04-28 21:31:02'),
(6, 13, 30, 'uploads/units/unit_30_1777582031_d0a522e9.png', 1, 1, '2026-04-30 23:47:11'),
(7, 13, 30, 'uploads/units/unit_30_1777582041_d63c41a7.webp', 2, 0, '2026-04-30 23:47:21'),
(8, 13, 30, 'uploads/units/unit_30_1777582056_3ffe1ef2.webp', 3, 0, '2026-04-30 23:47:36'),
(9, 13, 30, 'uploads/units/unit_30_1777582066_b1238934.webp', 4, 0, '2026-04-30 23:47:46'),
(10, 13, 30, 'uploads/units/unit_30_1777582075_cca56040.png', 5, 0, '2026-04-30 23:47:55'),
(11, 13, 31, 'uploads/units/unit_31_1777597836_fa9c2fb4.jpg', 1, 1, '2026-05-01 04:10:36'),
(12, 13, 32, 'uploads/units/unit_32_1777598824_9000a38e.jpg', 1, 1, '2026-05-01 04:27:04'),
(13, 18, 33, 'uploads/units/unit_33_1777858445_f325e48c.webp', 1, 1, '2026-05-04 04:34:05'),
(15, 20, 35, 'uploads/units/unit_35_1777901678_bb6c23e0.webp', 1, 1, '2026-05-04 16:34:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL COMMENT 'bcrypt via password_hash()',
  `role` enum('admin','hr','agent') NOT NULL DEFAULT 'agent',
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `avatar_path` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `agent_type` enum('junior','senior') DEFAULT NULL COMMENT 'Agent classification (only for agents)',
  `status` varchar(20) DEFAULT 'Active',
  `created_by` int(10) UNSIGNED DEFAULT NULL COMMENT 'Admin/HR who created this user',
  `team` varchar(50) DEFAULT NULL,
  `job_title` varchar(100) DEFAULT NULL,
  `commission_rate` decimal(5,2) DEFAULT 3.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`, `company_id`, `avatar_path`, `is_active`, `last_login_at`, `created_at`, `updated_at`, `agent_type`, `status`, `created_by`, `team`, `job_title`, `commission_rate`) VALUES
(1, 'Ahmed Samy', 'admin@findoraa.com', '+201149935973', '$2y$10$ZE3EslB3Mrl649s.B1yfp.nB75uwztisleyVlvHi0thV46eltnoiq', 'admin', 1, NULL, 1, '2026-05-04 01:13:56', '2026-04-24 19:24:00', '2026-05-04 01:13:56', NULL, 'active', NULL, NULL, NULL, 3.00),
(2, 'Sara Hassan', 'hr@findoraa.com', NULL, '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'hr', NULL, NULL, 1, '2026-04-25 19:55:21', '2026-04-24 19:24:00', '2026-04-25 19:55:21', NULL, 'active', NULL, NULL, NULL, 3.00),
(3, 'Omar Khalil', 'agent@findoraa.com', NULL, '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'agent', NULL, NULL, 1, '2026-04-25 19:54:11', '2026-04-24 19:24:00', '2026-04-25 19:54:11', NULL, 'active', NULL, NULL, NULL, 3.00),
(10, 'Realtor Admin', 'youssefgaber194@gmail.com', NULL, '$2y$10$PkUyR3LI5MfVYds3rdvrEuF/vkdsZTDLPWZuCTiPH21R5C.fJaWEO', 'admin', 11, NULL, 1, '2026-04-28 17:29:41', '2026-04-26 19:38:38', '2026-04-28 17:29:41', NULL, 'active', NULL, NULL, NULL, 3.00),
(11, 'Ahmed Ali', 'ahmed@findoraa.com', NULL, '$2y$10$dummy_hash_admin', 'admin', 1, NULL, 1, NULL, '2026-04-28 14:02:18', '2026-04-28 14:02:18', NULL, 'active', NULL, NULL, NULL, 3.00),
(12, 'Fatima Hassan', 'fatima@findoraa.com', NULL, '$2y$10$dummy_hash_hr', 'hr', 1, NULL, 1, NULL, '2026-04-28 14:02:18', '2026-04-28 14:02:18', NULL, 'active', NULL, NULL, NULL, 3.00),
(13, 'Mohamed Karim', 'mohamed@findoraa.com', NULL, '$2y$10$dummy_hash_agent1', 'agent', 1, NULL, 1, NULL, '2026-04-28 14:02:18', '2026-04-28 14:02:18', NULL, 'active', NULL, NULL, NULL, 3.00),
(14, 'Layla Noor', 'layla@findoraa.com', NULL, '$2y$10$dummy_hash_agent2', 'agent', 1, NULL, 1, NULL, '2026-04-28 14:02:18', '2026-04-28 14:02:18', NULL, 'active', NULL, NULL, NULL, 3.00),
(15, 'Khaled Omar', 'khaled@findoraa.com', NULL, '$2y$10$dummy_hash_agent3', 'agent', 1, NULL, 1, NULL, '2026-04-28 14:02:18', '2026-04-28 14:02:18', NULL, 'active', NULL, NULL, NULL, 3.00),
(16, 'Hawari Admin', 'hossamelementary@gmail.com', '+201149935973', '$2y$12$Q9CVR/X7.FY8HF/D65re2u01h94ld.w/5wuVwPscljC5qyBgiUxWe', 'admin', 13, NULL, 1, '2026-05-04 03:02:22', '2026-04-28 20:10:00', '2026-05-04 03:02:22', NULL, 'active', NULL, NULL, NULL, 3.00),
(18, 'Hossam Mahmoud', 'Hossamhoda@findora.com', '+201149935973', '$2y$10$BBk7c7FYIfozyibhVpwwRe2QfHSQFLAM21lEJRu1EQ4nIAIG0pe3S', 'hr', 13, NULL, 1, '2026-04-28 20:22:19', '2026-04-28 20:21:08', '2026-04-28 20:22:19', NULL, 'active', NULL, NULL, NULL, 3.00),
(19, 'Amr sami', 'amrsami005@findora.com', '+201149935973', '$2y$12$EmVCZC2Rba/Nd8PGURbenOG2nhl4OP2uwhZrnPhYACBABY.qHHWvK', 'agent', 13, NULL, 1, '2026-05-01 03:59:31', '2026-04-28 20:31:36', '2026-05-04 03:19:56', NULL, 'Active', NULL, NULL, NULL, NULL),
(20, 'Basic Corp Test Admin', 'basic@corp.com', NULL, '$2y$10$kVE0E5senv3HHOBnIeg.g.mVafHfySedwVe.2LGjjfLmqpJFDW76W', 'admin', 14, NULL, 1, NULL, '2026-05-01 01:48:19', '2026-05-01 01:48:19', NULL, 'active', NULL, NULL, NULL, 3.00),
(21, 'Anter naser', 'anternaser@findora.com', NULL, '$2y$10$jktu1/hUZKGyt.C2xFCfyufHQA3GwYtbQrxikT/0y04B/wHz97ofi', 'agent', 13, NULL, 1, NULL, '2026-05-01 04:46:24', '2026-05-01 04:46:24', NULL, 'Active', NULL, 'Residential', 'Senior Agent', 3.00),
(25, 'Alantro Admin', 'jassperjordan7@gmail.com', NULL, '$2y$10$4w1SxHcP4QtktgtqqawLJOYNWywUr8oRDbWlsWjpLM5RMxQ0CYmb2', 'admin', 18, NULL, 1, '2026-05-04 05:29:47', '2026-05-04 04:31:02', '2026-05-04 05:29:47', NULL, 'Active', NULL, NULL, NULL, 3.00),
(27, 'Amr sami', 'amrsami005@gmail.com', '+201149935973', '$2y$10$68TQggoYrJ5Fl4bTk8WlA.bfN3AXxstrfUAOaTjLquK8TAdDZ7Fq6', 'agent', 18, NULL, 1, NULL, '2026-05-04 04:38:36', '2026-05-04 04:38:36', NULL, 'Active', NULL, NULL, NULL, 3.00),
(31, 'Realtor Admin', 'nourkamal347@gmail.com', NULL, '$2y$10$rixomeK2GdDPXB5hummzMONOkJ4dfJBlJCvsYhjoYkpFDdgIe/Bcm', 'admin', 20, NULL, 1, '2026-05-04 19:07:58', '2026-05-04 16:29:30', '2026-05-04 19:07:58', NULL, 'Active', NULL, NULL, NULL, 3.00),
(32, 'Amr sami', 'amrsami05@gmail.com', '+201149935973', '$2y$10$buih.dnt2jTGy9XT4aetleB1nvdDT7GQU6Bb8uPxVGup9gpRZiwua', 'agent', 20, NULL, 1, '2026-05-04 19:10:27', '2026-05-04 16:39:34', '2026-05-04 19:10:27', NULL, 'Active', NULL, NULL, NULL, 3.00),
(34, 'Hossam Mahmoud', 'Hossamhoda05@findora.com', '+201149935973', '$2y$10$ZQuobJALcGrnw/OPeGGSouPoCi54AYLOF3DIDG/O83wwrySz9Atle', 'hr', 20, NULL, 1, NULL, '2026-05-04 16:40:14', '2026-05-04 16:40:14', NULL, 'Active', NULL, NULL, NULL, 3.00);

-- --------------------------------------------------------

--
-- Table structure for table `user_invites`
--

CREATE TABLE `user_invites` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `status` enum('pending','accepted','revoked','expired') DEFAULT 'pending',
  `sent_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `resend_count` int(11) DEFAULT 0,
  `company_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_profiles`
--

CREATE TABLE `user_profiles` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(500) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `agent_type` enum('junior','senior') DEFAULT NULL COMMENT 'Only for agent role',
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 2.50,
  `department` varchar(100) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `emergency_contact` varchar(200) DEFAULT NULL,
  `emergency_phone` varchar(30) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_profiles`
--

INSERT INTO `user_profiles` (`id`, `user_id`, `company_id`, `phone`, `address`, `city`, `country`, `bio`, `agent_type`, `commission_rate`, `department`, `hire_date`, `emergency_contact`, `emergency_phone`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, '742 Evergreen Terrace', 'Cairo', 'Egypt', NULL, NULL, 2.50, 'Real estate', NULL, 'James Mitchell', '+201158436921', '2026-04-28 00:39:47', '2026-04-28 00:39:47'),
(2, 10, 11, NULL, NULL, NULL, NULL, NULL, NULL, 2.50, NULL, NULL, NULL, NULL, '2026-04-28 01:21:51', '2026-04-28 01:21:51');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_company_date` (`company_id`,`created_at`),
  ADD KEY `idx_activity_user_date` (`user_id`,`created_at`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_company` (`company_id`),
  ADD KEY `idx_audit_user` (`user_id`);

--
-- Indexes for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_events_date_user` (`event_date`,`created_by`),
  ADD KEY `fk_events_user` (`created_by`),
  ADD KEY `fk_events_agent` (`agent_id`),
  ADD KEY `idx_events_company` (`company_id`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_clients_agent` (`assigned_agent_id`),
  ADD KEY `idx_clients_company` (`company_id`);

--
-- Indexes for table `client_documents`
--
ALTER TABLE `client_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_docs_client` (`client_id`),
  ADD KEY `fk_docs_user` (`uploaded_by`);

--
-- Indexes for table `companies`
--
ALTER TABLE `companies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_companies_email` (`email`),
  ADD KEY `idx_companies_active` (`is_active`);

--
-- Indexes for table `company_profiles`
--
ALTER TABLE `company_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_profiles_company` (`company_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customers_agent` (`assigned_agent_id`),
  ADD KEY `idx_customers_company` (`company_id`);

--
-- Indexes for table `deals`
--
ALTER TABLE `deals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_deals_agent_date` (`agent_id`,`deal_date`),
  ADD KEY `idx_deals_unit` (`property_id`),
  ADD KEY `idx_deals_client` (`client_id`),
  ADD KEY `fk_deals_customer` (`customer_id`),
  ADD KEY `idx_deals_company` (`company_id`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_logs_company` (`company_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_employees_email` (`email`),
  ADD UNIQUE KEY `uq_employees_user_id` (`user_id`),
  ADD KEY `idx_employees_company` (`company_id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_login_attempts_ip` (`ip_address`,`attempted_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_notifications_company` (`company_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reset_token` (`token`),
  ADD KEY `idx_reset_user` (`user_id`,`used_at`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_ref` (`transaction_ref`),
  ADD KEY `idx_payments_company` (`company_id`),
  ADD KEY `idx_payments_status` (`status`),
  ADD KEY `fk_payments_subscription` (`subscription_id`);

--
-- Indexes for table `payment_plans`
--
ALTER TABLE `payment_plans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_plans_company` (`company_id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_projects_created` (`created_by`,`deleted_at`),
  ADD KEY `idx_projects_company` (`company_id`);

--
-- Indexes for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_remember_token` (`token_hash`),
  ADD KEY `fk_rt_user` (`user_id`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_subscriptions_company` (`company_id`),
  ADD KEY `idx_subscriptions_status` (`status`),
  ADD KEY `fk_subscriptions_plan` (`plan_id`);

--
-- Indexes for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `idx_plans_active` (`is_active`);

--
-- Indexes for table `units`
--
ALTER TABLE `units`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_units_project_status` (`project_id`,`status`),
  ADD KEY `idx_units_agent` (`assigned_agent_id`),
  ADD KEY `idx_units_company` (`company_id`);

--
-- Indexes for table `unit_images`
--
ALTER TABLE `unit_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_unit_images_unit` (`unit_id`),
  ADD KEY `idx_unit_images_company` (`company_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_company` (`company_id`),
  ADD KEY `fk_users_created_by` (`created_by`);

--
-- Indexes for table `user_invites`
--
ALTER TABLE `user_invites`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_profile` (`user_id`),
  ADD KEY `idx_profiles_company` (`company_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `calendar_events`
--
ALTER TABLE `calendar_events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `client_documents`
--
ALTER TABLE `client_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `company_profiles`
--
ALTER TABLE `company_profiles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `deals`
--
ALTER TABLE `deals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=230;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `payment_plans`
--
ALTER TABLE `payment_plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `units`
--
ALTER TABLE `units`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `unit_images`
--
ALTER TABLE `unit_images`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `user_invites`
--
ALTER TABLE `user_invites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_profiles`
--
ALTER TABLE `user_profiles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_logs_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD CONSTRAINT `fk_calendar_agent` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_events_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_events_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `clients`
--
ALTER TABLE `clients`
  ADD CONSTRAINT `fk_clients_agent` FOREIGN KEY (`assigned_agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_clients_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `client_documents`
--
ALTER TABLE `client_documents`
  ADD CONSTRAINT `fk_docs_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_docs_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `company_profiles`
--
ALTER TABLE `company_profiles`
  ADD CONSTRAINT `fk_profile_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `fk_customers_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `deals`
--
ALTER TABLE `deals`
  ADD CONSTRAINT `fk_deals_agent` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_deals_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_deals_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_deals_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_deals_unit` FOREIGN KEY (`property_id`) REFERENCES `units` (`id`);

--
-- Constraints for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD CONSTRAINT `fk_email_logs_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `fk_employees_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_employees_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payments_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payment_plans`
--
ALTER TABLE `payment_plans`
  ADD CONSTRAINT `fk_plan_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `fk_projects_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_projects_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD CONSTRAINT `fk_rt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `fk_subscriptions_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_subscriptions_plan` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`);

--
-- Constraints for table `units`
--
ALTER TABLE `units`
  ADD CONSTRAINT `fk_units_agent` FOREIGN KEY (`assigned_agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_units_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_units_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `unit_images`
--
ALTER TABLE `unit_images`
  ADD CONSTRAINT `fk_unit_images_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_users_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD CONSTRAINT `fk_user_profiles_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
