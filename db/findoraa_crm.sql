-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 28, 2026 at 02:36 AM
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
(2, 1, 1, 'password_changed', 'User changed their password', '::1', '2026-04-28 01:37:59');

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
(3, NULL, 3, 2, 'Palm Hills Client Site Visit', 'Show Tarek Fouad the Palm Villa A1 unit. Bring unit brochure.', '2026-05-01', '14:00:00', '2026-04-24 19:24:00', '2026-04-24 19:24:00');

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
  `avatar_path` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `company_id`, `name`, `email`, `phone`, `address`, `notes`, `assigned_agent_id`, `deleted_at`, `created_at`, `updated_at`, `avatar_path`) VALUES
(1, NULL, 'Karim Mansour', 'karim@email.com', '01001111111', 'Heliopolis, Cairo', 'Interested in apartments', 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00', NULL),
(2, NULL, 'Dina El-Sayed', 'dina@email.com', '01002222222', 'Maadi, Cairo', 'Looking for family villa', 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00', NULL),
(3, NULL, 'Hassan Ibrahim', 'hassan@email.com', '01003333333', 'New Cairo', 'Cash buyer — wants penthouse', 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00', NULL),
(4, NULL, 'Nour Abdallah', 'nour@email.com', '01004444444', 'Zamalek, Cairo', 'Budget 3–5M, prefers New Cairo', 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00', NULL),
(5, NULL, 'Tarek Fouad', 'tarek@email.com', '01005555555', '6th October', 'Interested in Palm Hills villas', 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00', NULL);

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
  `subscription_plan` enum('free','pro','enterprise') NOT NULL DEFAULT 'free' COMMENT 'Current subscription plan',
  `subscription_status` enum('active','suspended','expired') NOT NULL DEFAULT 'active' COMMENT 'Subscription status',
  `subscription_start` date DEFAULT NULL COMMENT 'Subscription start date',
  `subscription_end` date DEFAULT NULL COMMENT 'Subscription end date',
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'JSON settings object' CHECK (json_valid(`settings`)),
  `billing_email` varchar(191) DEFAULT NULL COMMENT 'Billing contact email'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `companies`
--

INSERT INTO `companies` (`id`, `name`, `email`, `phone`, `is_active`, `created_at`, `updated_at`, `address`, `logo`, `subscription_plan`, `subscription_status`, `subscription_start`, `subscription_end`, `settings`, `billing_email`) VALUES
(1, 'FINDORAA Main', 'company@findoraa.com', '201001234567', 1, '2026-04-26 16:46:44', '2026-04-26 16:46:44', NULL, NULL, 'free', 'active', NULL, NULL, NULL, NULL),
(2, 'Real Estate Pro', 'admin@realestateproject.com', '201112345678', 1, '2026-04-26 16:46:44', '2026-04-26 16:46:44', NULL, NULL, 'free', 'active', NULL, NULL, NULL, NULL),
(3, 'Elite Properties', 'info@eliteproperties.com', '201223456789', 1, '2026-04-26 16:46:44', '2026-04-26 16:46:44', NULL, NULL, 'free', 'active', NULL, NULL, NULL, NULL),
(4, 'Findoraa Main', 'admin@findoraa.com', NULL, 1, '2026-04-26 16:53:55', '2026-04-26 16:53:55', NULL, NULL, 'free', 'active', NULL, NULL, NULL, NULL),
(10, 'Realtor Estate', 'nourkamal347@gmail.com', '+201149935973', 1, '2026-04-26 19:31:54', '2026-04-26 19:31:54', NULL, NULL, 'free', 'active', NULL, NULL, NULL, NULL),
(11, 'Realtor', 'youssefgaber194@gmail.com', '+201149935973', 1, '2026-04-26 19:38:38', '2026-04-26 19:38:38', NULL, NULL, 'free', 'active', NULL, NULL, NULL, NULL);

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
  `unit_id` int(10) UNSIGNED NOT NULL,
  `client_id` int(10) UNSIGNED DEFAULT NULL,
  `customer_id` int(10) UNSIGNED DEFAULT NULL,
  `agent_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `commission_amount` decimal(15,2) NOT NULL COMMENT 'Auto-computed: amount × rate/100',
  `notes` text DEFAULT NULL,
  `deal_date` date NOT NULL,
  `status` enum('active','cancelled') NOT NULL DEFAULT 'active',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `deals`
--

INSERT INTO `deals` (`id`, `company_id`, `unit_id`, `client_id`, `customer_id`, `agent_id`, `amount`, `commission_amount`, `notes`, `deal_date`, `status`, `deleted_at`, `created_at`) VALUES
(1, NULL, 3, 3, NULL, 1, 8500000.00, 255000.00, 'Cash purchase. Signed March 2024.', '2024-03-15', 'active', NULL, '2026-04-24 19:24:00'),
(2, NULL, 6, 1, NULL, 2, 4100000.00, 102500.00, 'Installment plan approved.', '2024-06-20', 'active', NULL, '2026-04-24 19:24:00'),
(3, NULL, 10, 5, NULL, 3, 1500000.00, 30000.00, 'Quick cash sale for retail space.', '2024-09-01', 'active', NULL, '2026-04-24 19:24:00');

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
(98, '::1', 'admin@findoraa.com', 1, '2026-04-28 02:03:48');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
  `user_id` int(10) UNSIGNED NOT NULL COMMENT 'Recipient (admin or hr)',
  `type` enum('deal','unit','project','event','system') NOT NULL,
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
(1, NULL, 1, 'deal', 'New Deal Closed', 'Omar Khalil closed a deal for Palm Apt 301 at 4.1M EGP.', 0, 2, 'deal', '2026-04-24 19:24:00'),
(2, NULL, 1, 'deal', 'Deal Logged', 'Mona Adel logged a deal for Zayed Shop 001 at 1.5M EGP.', 0, 3, 'deal', '2026-04-24 19:24:00'),
(3, NULL, 1, 'unit', 'Unit Status Updated', 'Creek Apt 202 has been moved to Pending status.', 1, 2, 'unit', '2026-04-24 19:24:00'),
(4, NULL, 1, 'project', 'New Project Added', 'Zayed Heights project has been created in Sheikh Zayed.', 1, 3, 'project', '2026-04-24 19:24:00'),
(5, NULL, 1, 'system', 'Welcome to Findoraa CRM', 'Your CRM system is set up and ready. All 3 roles configured.', 1, NULL, NULL, '2026-04-24 19:24:00'),
(6, NULL, 2, 'deal', 'New Deal Alert', 'A deal worth 8.5M EGP was closed on Creek Penthouse.', 0, 1, 'deal', '2026-04-24 19:24:00');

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
(6, 10, 9, 79.99, 'paid', 'fake_card', 'TXN-10-1777221114', '2026-04-26 19:31:54', '2026-04-26 19:31:54'),
(7, 11, 10, 79.99, 'paid', 'fake_card', 'TXN-11-1777221518', '2026-04-26 19:38:38', '2026-04-26 19:38:38');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_id` int(10) UNSIGNED DEFAULT NULL,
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
(1, NULL, 'Creek Town', 'New Cairo', 'Premium waterfront apartments in New Cairo near AUC.', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 1, NULL, '2026-04-24 19:24:00', '2026-04-25 01:10:27'),
(2, NULL, 'Palm Hills', '6th October', 'Luxury villas and apartments in the heart of 6th October.', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 1, NULL, '2026-04-24 19:24:00', '2026-04-25 01:10:49'),
(3, NULL, 'Zayed Heights', 'Sheikh Zayed', 'Modern residences with stunning views in Sheikh Zayed.', NULL, 1, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(16, 1, 'Modern Hills', 'Maadi', '', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 1, NULL, '2026-04-26 22:20:30', '2026-04-26 22:20:30'),
(17, 1, 'Mamsha Vista', 'New Cairo', 'تشاةلاؤتباشسعنبؤتاىلاسزنميؤ', 'https://new-projects-media.propertyfinder.com/project/31eb763e-48d6-4f44-974d-864d632ae94d/gallery/image/PsV5f_QGmf2XNTnc70FVe1ZrTqRjv11h-ieip0y3GQ4=/big.webp', 1, NULL, '2026-04-27 01:47:16', '2026-04-27 01:47:16'),
(18, 1, 'Palm Hills', 'Maadi', '', 'https://new-projects-media.propertyfinder.com/project/e40f43f0-b970-4f9f-a6ee-b4aaac3746cd/gallery/image/PCLKcfi94zqp83MNP0-x9yJwaR46Crsp3g1_eeooRH4=/original.webp', 1, NULL, '2026-04-27 23:01:59', '2026-04-27 23:01:59');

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
(2, 2, 1, '2026-04-26', '2026-05-26', 'active', '2026-04-26 16:46:44', '2026-04-26 16:46:44'),
(3, 3, 3, '2026-04-26', '2026-05-26', 'active', '2026-04-26 16:46:44', '2026-04-26 16:46:44'),
(9, 10, 2, '2026-04-26', '2026-05-26', 'active', '2026-04-26 19:31:54', '2026-04-26 19:31:54'),
(10, 11, 2, '2026-04-26', '2026-05-26', 'active', '2026-04-26 19:38:38', '2026-04-26 19:38:38');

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
  `status` enum('available','pending','sold') NOT NULL DEFAULT 'available',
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
(2, NULL, 1, 'Creek Apt 202', 'apartment', 3200000.00, 155.00, 2, 2, 2, NULL, 'pending', 'Cash', 'Immediate', NULL, 2, NULL, '2026-04-24 19:24:00', '2026-04-25 16:15:01'),
(3, NULL, 1, 'Creek Penthouse', 'penthouse', 8500000.00, 300.00, 4, 3, 10, NULL, 'sold', 'Cash', '2024 Q4', NULL, 1, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(4, NULL, 2, 'Palm Villa A1', 'villa', 12000000.00, 450.00, 5, 4, NULL, NULL, 'available', 'Installments 7y', '2026 Q3', NULL, 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(5, NULL, 2, 'Palm Studio 5', 'studio', 1800000.00, 55.00, 1, 1, 5, NULL, 'available', 'Cash', '2025 Q2', NULL, 3, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(6, NULL, 2, 'Palm Apt 301', 'apartment', 4100000.00, 180.00, 3, 2, 3, NULL, 'sold', 'Installments 5y', '2024 Q3', NULL, 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(7, NULL, 2, 'Palm Office B2', 'office', 3500000.00, 90.00, 2, 1, 2, NULL, 'pending', 'Cash / Lease', '2025 Q4', NULL, 3, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(8, NULL, 3, 'Zayed Apt 1A', 'apartment', 2900000.00, 135.00, 3, 2, 1, NULL, 'available', 'Installments 6y', '2026 Q2', NULL, 2, NULL, '2026-04-24 19:24:00', '2026-04-24 19:24:00'),
(9, NULL, 3, 'Zayed Villa Z1', 'villa', 9500000.00, 380.00, 6, 3, NULL, NULL, 'pending', 'Installments 10y', '2027 Q1', NULL, 1, NULL, '2026-04-24 19:24:00', '2026-04-25 00:33:27'),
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
(28, 1, 16, 'Creek Apt 101', 'apartment', 9500000.00, 170.00, 3, 3, 1, NULL, 'available', 'Cash', 'Immediate', NULL, NULL, NULL, '2026-04-27 01:45:42', '2026-04-27 21:44:16');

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
(4, 1, 26, 'https://prod-images.nawy.com/processed/compound/cover_image/148/high.webp', 1, 1, '2026-04-27 22:52:36');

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
  `status` enum('active','inactive') NOT NULL DEFAULT 'active' COMMENT 'User status',
  `created_by` int(10) UNSIGNED DEFAULT NULL COMMENT 'Admin/HR who created this user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`, `company_id`, `avatar_path`, `is_active`, `last_login_at`, `created_at`, `updated_at`, `agent_type`, `status`, `created_by`) VALUES
(1, 'Ahmed Samy', 'admin@findoraa.com', '+201149935973', '$2y$10$ZE3EslB3Mrl649s.B1yfp.nB75uwztisleyVlvHi0thV46eltnoiq', 'admin', 1, NULL, 1, '2026-04-28 02:03:48', '2026-04-24 19:24:00', '2026-04-28 02:03:48', NULL, 'active', NULL),
(2, 'Sara Hassan', 'hr@findoraa.com', NULL, '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'hr', NULL, NULL, 1, '2026-04-25 19:55:21', '2026-04-24 19:24:00', '2026-04-25 19:55:21', NULL, 'active', NULL),
(3, 'Omar Khalil', 'agent@findoraa.com', NULL, '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'agent', NULL, NULL, 1, '2026-04-25 19:54:11', '2026-04-24 19:24:00', '2026-04-25 19:54:11', NULL, 'active', NULL),
(9, 'Realtor Estate Admin', 'nourkamal347@gmail.com', NULL, '$2y$10$53RZEXQLqXAyifynXzx9/Ol34FIQ.0gaBdZpXOKfzi6LkzD5fk.hy', 'admin', 10, NULL, 1, NULL, '2026-04-26 19:31:54', '2026-04-26 19:31:54', NULL, 'active', NULL),
(10, 'Realtor Admin', 'youssefgaber194@gmail.com', NULL, '$2y$10$PkUyR3LI5MfVYds3rdvrEuF/vkdsZTDLPWZuCTiPH21R5C.fJaWEO', 'admin', 11, NULL, 1, '2026-04-28 01:31:16', '2026-04-26 19:38:38', '2026-04-28 01:31:16', NULL, 'active', NULL);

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
  ADD KEY `idx_deals_unit` (`unit_id`),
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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `calendar_events`
--
ALTER TABLE `calendar_events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `client_documents`
--
ALTER TABLE `client_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `deals`
--
ALTER TABLE `deals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=99;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `units`
--
ALTER TABLE `units`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `unit_images`
--
ALTER TABLE `unit_images`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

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
  ADD CONSTRAINT `fk_events_agent` FOREIGN KEY (`agent_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_events_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_events_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `clients`
--
ALTER TABLE `clients`
  ADD CONSTRAINT `fk_clients_agent` FOREIGN KEY (`assigned_agent_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_clients_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `client_documents`
--
ALTER TABLE `client_documents`
  ADD CONSTRAINT `fk_docs_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_docs_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `fk_customers_agent` FOREIGN KEY (`assigned_agent_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_customers_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `deals`
--
ALTER TABLE `deals`
  ADD CONSTRAINT `fk_deals_agent` FOREIGN KEY (`agent_id`) REFERENCES `employees` (`id`),
  ADD CONSTRAINT `fk_deals_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_deals_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_deals_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_deals_unit` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`);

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
  ADD CONSTRAINT `fk_units_agent` FOREIGN KEY (`assigned_agent_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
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
