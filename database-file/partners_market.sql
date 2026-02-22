-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Oct 11, 2025 at 04:53 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `partners_market`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_activity`
--

CREATE TABLE `admin_activity` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `activity_type` varchar(50) NOT NULL,
  `activity_details` text DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_activity`
--

INSERT INTO `admin_activity` (`id`, `admin_id`, `activity_type`, `activity_details`, `ip_address`, `created_at`) VALUES
(1, 1, 'login', NULL, '::1', '2025-09-20 14:39:11'),
(2, 1, 'login', NULL, '::1', '2025-09-20 20:13:28'),
(3, 1, 'login', NULL, '::1', '2025-09-20 20:17:28'),
(4, 1, 'login', NULL, '::1', '2025-09-20 21:04:05'),
(5, 1, 'login', NULL, '::1', '2025-09-20 21:19:16'),
(6, 1, 'login', NULL, '::1', '2025-09-20 21:27:58'),
(7, 1, 'logout', NULL, '::1', '2025-09-20 21:30:04'),
(8, 1, 'login', NULL, '::1', '2025-09-20 21:30:35'),
(9, 1, 'login', NULL, '::1', '2025-09-20 21:31:20'),
(10, 1, 'logout', NULL, '::1', '2025-09-20 22:27:26'),
(11, 1, 'login', NULL, '::1', '2025-09-20 22:28:03'),
(12, 1, 'logout', NULL, '::1', '2025-09-20 23:04:14'),
(13, 1, 'login', NULL, '::1', '2025-09-20 23:04:49'),
(14, 2, 'login', NULL, '::1', '2025-09-20 23:52:52'),
(15, 2, 'login', NULL, '::1', '2025-09-20 23:57:36'),
(16, 2, 'logout', NULL, '::1', '2025-09-21 00:01:29'),
(17, 2, 'login', NULL, '::1', '2025-09-21 00:02:50'),
(18, 2, 'login', NULL, '::1', '2025-09-21 13:48:17'),
(19, 1, 'login', NULL, '::1', '2025-09-21 14:39:39'),
(20, 1, 'login', NULL, '::1', '2025-09-21 15:00:15'),
(21, 1, 'login', NULL, '::1', '2025-09-21 15:19:17'),
(22, 2, 'login', NULL, '::1', '2025-09-21 17:15:36'),
(23, 2, 'login', NULL, '::1', '2025-09-21 19:50:00'),
(24, 1, 'login', NULL, '::1', '2025-09-21 21:03:51'),
(25, 2, 'login', NULL, '::1', '2025-09-21 21:27:57'),
(26, 2, 'login', NULL, '::1', '2025-09-21 21:52:48'),
(27, 2, 'login', NULL, '::1', '2025-09-22 14:22:14'),
(28, 1, 'login', NULL, '::1', '2025-09-22 14:44:52'),
(29, 1, 'login', NULL, '::1', '2025-09-22 15:22:52'),
(30, 2, 'login', NULL, '::1', '2025-09-22 18:48:39'),
(31, 2, 'login', NULL, '::1', '2025-09-22 19:45:02'),
(32, 2, 'login', NULL, '::1', '2025-09-22 19:55:15'),
(33, 2, 'login', NULL, '::1', '2025-09-22 20:08:51'),
(34, 1, 'login', NULL, '::1', '2025-09-22 21:25:01'),
(35, 1, 'login', NULL, '::1', '2025-09-22 22:17:04'),
(36, 1, 'login', NULL, '::1', '2025-09-22 23:17:59'),
(37, 1, 'login', NULL, '::1', '2025-09-22 23:53:52'),
(38, 1, 'login', NULL, '::1', '2025-09-22 23:56:51'),
(39, 1, 'login', NULL, '::1', '2025-09-23 02:10:51'),
(40, 1, 'create_order', 'Created new order: ORD-6-3-45-02237 for partner ID: 6', '::1', '2025-09-23 02:25:26'),
(41, 1, 'login', NULL, '::1', '2025-09-23 02:58:10'),
(42, 1, 'login', NULL, '::1', '2025-09-23 03:21:31'),
(43, 1, 'login', NULL, '::1', '2025-09-23 03:51:13'),
(44, 1, 'login', NULL, '::1', '2025-09-23 03:56:02'),
(45, 1, 'login', NULL, '::1', '2025-09-28 00:27:00'),
(46, 1, 'login', NULL, '::1', '2025-09-28 00:51:47'),
(47, 1, 'login', NULL, '::1', '2025-09-28 00:57:57'),
(48, 1, 'login', NULL, '::1', '2025-09-28 01:21:16'),
(49, 1, 'login', NULL, '::1', '2025-09-28 02:01:43'),
(50, 1, 'login', NULL, '::1', '2025-09-28 02:08:22'),
(51, 1, 'login', NULL, '::1', '2025-10-03 01:37:07'),
(52, 1, 'login', NULL, '::1', '2025-10-06 17:31:38');

-- --------------------------------------------------------

--
-- Table structure for table `admin_login_attempts`
--

CREATE TABLE `admin_login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `successful` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_login_attempts`
--

INSERT INTO `admin_login_attempts` (`id`, `email`, `ip_address`, `attempt_time`, `successful`) VALUES
(1, 'superadmin@partnersmarket.com', '::1', '2025-09-20 14:38:26', 0),
(2, 'superadmin@partnersmarket.com', '::1', '2025-09-20 21:30:31', 0),
(3, 'superadmin@partnersmarket.com', '::1', '2025-09-28 02:01:37', 0),
(4, 'superadmin@partnersmarket.com', '::1', '2025-10-06 17:31:32', 0);

-- --------------------------------------------------------

--
-- Table structure for table `admin_roles`
--

CREATE TABLE `admin_roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `assigned_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_roles`
--

INSERT INTO `admin_roles` (`id`, `admin_id`, `role_id`, `assigned_at`, `assigned_by`) VALUES
(1, 1, 1, '2025-09-21 21:08:43', 1),
(2, 2, 2, '2025-09-21 21:08:43', 1);

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `remember_token` varchar(255) DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `email_verification_token` varchar(255) DEFAULT NULL,
  `two_factor_secret` varchar(255) DEFAULT NULL,
  `two_factor_enabled` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `email`, `password`, `name`, `status`, `last_login`, `created_at`, `updated_at`, `remember_token`, `email_verified`, `email_verification_token`, `two_factor_secret`, `two_factor_enabled`) VALUES
(1, 'superadmin', 'superadmin@partnersmarket.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Super Admin', 'active', '2025-10-06 17:31:38', '2025-09-20 14:34:05', '2025-10-06 17:31:38', NULL, 0, NULL, NULL, 0),
(2, 'admin', 'admin@partnersmarket.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Admin', 'active', '2025-09-22 20:08:51', '2025-09-20 14:34:05', '2025-09-22 20:08:51', NULL, 0, NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `agents`
--

CREATE TABLE `agents` (
  `id` int(10) UNSIGNED NOT NULL,
  `partner_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `whatsapp_number` varchar(30) DEFAULT NULL,
  `messaging_tool` varchar(50) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `agents`
--

INSERT INTO `agents` (`id`, `partner_id`, `name`, `email`, `phone`, `whatsapp_number`, `messaging_tool`, `photo_path`, `created_at`) VALUES
(1, 1, 'Agent One', 'agent1@automaxdealers.com', '+1-555-123-4567', '+15551234567', 'Telegram', NULL, '2025-09-04 15:39:21'),
(2, 2, 'Agent Two', 'agent.two@speedlinemotors.com', '+1-555-234-5678', '+15552345678', 'WhatsApp', NULL, '2025-09-04 15:39:21'),
(3, 3, 'Agent Three', 'agent.three@luxuryridesinc.com', '+1-555-345-6789', '+15553456789', 'Telegram', NULL, '2025-09-04 15:39:21'),
(4, 4, 'Agent Four', 'agent.four@powerdriveautos.com', '+1-555-456-7890', '+15554567890', 'WhatsApp', NULL, '2025-09-04 15:39:21'),
(5, 5, 'Agent Five', 'agent.five@velocitywheels.com', '+1-555-567-8901', '+15555678901', 'Telegram', NULL, '2025-09-04 15:39:21'),
(6, 6, 'Agent Six', 'agent.six@eliteinteriors.com', '+1-555-678-9012', '+15556789012', 'WhatsApp', NULL, '2025-09-04 22:24:44'),
(7, 7, 'Agent Seven', 'agent.seven@decoluxefurniture.com', '+1-555-789-0123', '+15557890123', 'Telegram', NULL, '2025-09-04 22:24:44'),
(8, 8, 'Agent Eight', 'agent.eight@stylehausapparel.com', '+1-555-890-1234', '+15558901234', 'WhatsApp', NULL, '2025-09-04 22:24:44'),
(9, 9, 'Agent Nine', 'agent.nine@urbanvogue.com', '+1-555-901-2345', '+15559012345', 'Telegram', NULL, '2025-09-04 22:24:44'),
(10, 10, 'Agent Ten', 'agent.ten@nextgenautos.com', '+1-555-012-3456', '+15550123456', 'WhatsApp', NULL, '2025-09-04 22:24:44'),
(11, 1, 'Agent Eleven', 'agent11@automaxdealers.com', '+1-757-262-89899', '+1-757-262-89899', 'WhatsApp', NULL, '2025-09-12 17:22:55'),
(13, 1, 'Agent Twelve', 'agent12@automaxdealers.com', '+1-777-676-2022', '+1-777-676-2022', 'Telegram', NULL, '2025-09-13 17:36:52'),
(18, 1, 'Agent Thirteen', 'agent13@automaxdealers.com', '+ 1 575 808-3800', '+ 1 575 808-3800', 'Telegram', NULL, '2025-10-03 18:27:56'),
(22, 1, 'Agent Sixteen', 'agent16@gmail.com', '+1 723-838-8388', '+1 723-838-8388', 'WhatsApp', NULL, '2025-10-11 14:30:10');

-- --------------------------------------------------------

--
-- Table structure for table `agent_contacts`
--

CREATE TABLE `agent_contacts` (
  `id` int(10) UNSIGNED NOT NULL,
  `agent_id` int(10) UNSIGNED NOT NULL,
  `contact_type` varchar(50) NOT NULL,
  `contact_value` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Furniture', 'Home and office furniture.'),
(2, 'Clothing', 'Apparel and fashion items'),
(3, 'Cars', 'Vehicles and automobiles'),
(10, 'Electronics', 'Electronic gadgets are also very convenient.');

-- --------------------------------------------------------

--
-- Table structure for table `commissions`
--

CREATE TABLE `commissions` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `partner_id` int(10) UNSIGNED NOT NULL,
  `agent_id` int(10) UNSIGNED DEFAULT NULL,
  `commission_amount` decimal(10,2) NOT NULL,
  `commission_rate` decimal(5,2) NOT NULL,
  `status` enum('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `paid_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `commissions`
--

INSERT INTO `commissions` (`id`, `order_id`, `partner_id`, `agent_id`, `commission_amount`, `commission_rate`, `status`, `created_at`, `updated_at`, `paid_at`) VALUES
(1, 1, 1, 1, 395.00, 0.05, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(2, 3, 1, 1, 6.72, 0.08, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(3, 10, 1, 1, 60000.00, 0.10, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(4, 1, 1, 11, 395.00, 0.05, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(5, 3, 1, 11, 6.72, 0.08, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(6, 10, 1, 11, 60000.00, 0.10, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(7, 1, 1, 13, 395.00, 0.05, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(8, 3, 1, 13, 6.72, 0.08, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(9, 10, 1, 13, 60000.00, 0.10, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(10, 1, 1, NULL, 395.00, 0.05, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(11, 3, 1, NULL, 6.72, 0.08, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(12, 10, 1, NULL, 60000.00, 0.10, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(13, 1, 1, NULL, 395.00, 0.05, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(14, 3, 1, NULL, 6.72, 0.08, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(15, 10, 1, NULL, 60000.00, 0.10, 'paid', '2025-10-05 16:30:29', '2025-10-05 18:48:32', NULL),
(16, 1, 1, 18, 395.00, 0.05, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(17, 3, 1, 18, 6.72, 0.08, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(18, 10, 1, 18, 60000.00, 0.10, 'pending', '2025-10-05 16:30:29', '2025-10-05 16:30:29', NULL),
(19, 17, 1, 1, 10.08, 0.08, 'pending', '2025-10-05 16:44:16', '2025-10-05 16:44:16', NULL),
(20, 17, 1, 11, 10.08, 0.08, 'pending', '2025-10-05 16:44:16', '2025-10-05 16:44:16', NULL),
(21, 17, 1, 13, 10.08, 0.08, 'pending', '2025-10-05 16:44:16', '2025-10-05 16:44:16', NULL),
(22, 17, 1, NULL, 10.08, 0.08, 'pending', '2025-10-05 16:44:16', '2025-10-05 16:44:16', NULL),
(23, 17, 1, NULL, 10.08, 0.08, 'pending', '2025-10-05 16:44:16', '2025-10-05 16:44:16', NULL),
(24, 17, 1, 18, 10.08, 0.08, 'paid', '2025-10-05 16:44:16', '2025-10-05 18:54:22', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `commission_logs`
--

CREATE TABLE `commission_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `commission_id` int(10) UNSIGNED NOT NULL,
  `previous_status` enum('pending','paid','cancelled') DEFAULT NULL,
  `new_status` enum('pending','paid','cancelled') NOT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `commission_logs`
--

INSERT INTO `commission_logs` (`id`, `commission_id`, `previous_status`, `new_status`, `notes`, `created_by`, `created_at`) VALUES
(1, 24, 'pending', 'paid', 'Status updated via quick action', 1, '2025-10-05 18:39:28'),
(2, 15, 'pending', 'paid', 'Status updated via quick action', 1, '2025-10-05 18:48:32'),
(3, 24, 'paid', 'paid', 'Paid in full.', 1, '2025-10-05 18:54:22');

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

CREATE TABLE `leads` (
  `id` int(10) UNSIGNED NOT NULL,
  `partner_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_email` varchar(150) DEFAULT NULL,
  `customer_phone` varchar(30) DEFAULT NULL,
  `status` enum('New','Open','In Progress','Open deal','Unqualified','Attempted to contact','Connected','Bad timing') DEFAULT 'New',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_interaction_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leads`
--

INSERT INTO `leads` (`id`, `partner_id`, `product_id`, `customer_name`, `customer_email`, `customer_phone`, `status`, `created_at`, `updated_at`, `last_interaction_at`) VALUES
(1, 1, 21, 'Jinxy Brown', 'jbrown@gmail.com', '+1-383-393-9900', 'Connected', '2025-09-04 17:05:24', '2025-09-14 21:29:08', NULL),
(2, 1, 26, 'Ramsay Ray', 'rray@outlook.com', '+1-777-858-3970', 'New', '2025-09-04 19:51:10', '2025-09-04 19:51:10', NULL),
(3, 6, 50, 'Kathleen Ellis', 'kellis@outlook.com', '+44-20-7123-4567', 'New', '2025-09-04 22:34:18', '2025-09-04 22:34:18', NULL),
(4, 1, 11, 'Jon Jones', 'jjone@gmail.com', '+246-777-4780', 'Open deal', '2025-09-10 17:37:21', '2025-09-11 06:18:01', NULL),
(5, 1, 21, 'Daniel Disc', 'ddisc@outlook.com', '+1-555-808-4004', 'New', '2025-09-10 18:30:33', '2025-09-10 18:30:33', NULL),
(6, 1, 31, 'Quan Chi', 'qchi@outlook.com', '+1-373-888-8303', 'Attempted to contact', '2025-09-12 16:55:13', '2025-09-13 23:15:41', NULL),
(7, 1, 16, 'Andrea Mullings', 'amullings@gmail.com', '+1-736-333-1011', 'Connected', '2025-09-12 16:57:59', '2025-10-11 14:35:08', NULL),
(8, 1, 64, 'Fiona Fay', 'ffay@outlook.com', '+1-345-414-1211', 'Unqualified', '2025-09-13 17:38:16', '2025-10-03 20:31:09', NULL),
(9, 1, 6, 'Ureon Bonner', 'ubonner@gmail.com', '+1 387 93-3893', 'New', '2025-10-03 18:26:15', '2025-10-03 18:26:15', NULL),
(11, 1, 4, 'Terry Grant', 'tgrant@gmail.com', '+1 367-388-3837', 'Connected', '2025-10-05 16:27:57', '2025-10-05 19:53:08', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `successful` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `email`, `ip_address`, `attempt_time`, `successful`) VALUES
(1, 'contact@automaxdealers.com', '::1', '2025-09-11 03:57:55', 0),
(2, 'automax@example.com', '::1', '2025-09-12 12:22:57', 0),
(3, 'automax@example.com', '::1', '2025-09-12 12:25:38', 0),
(4, 'contact@automaxdealers.com', '::1', '2025-09-12 12:27:52', 0),
(5, 'contact@automaxdealers.com', '::1', '2025-09-12 22:00:26', 0),
(6, 'contact@automaxdealers.com', '::1', '2025-09-13 14:40:18', 0),
(7, 'contact@automaxdealers.com', '::1', '2025-09-13 20:57:05', 0),
(8, 'contact@automaxdealers.com', '::1', '2025-09-14 16:25:02', 0),
(9, 'contact@automaxdealers.com', '::1', '2025-09-15 12:34:50', 0),
(10, 'contact@automaxdealers.com', '::1', '2025-09-15 12:34:59', 0),
(11, 'contact@automaxdealers.com', '::1', '2025-09-15 12:35:13', 0),
(12, 'contact@automaxdealers.com', '::1', '2025-09-15 22:25:52', 0),
(13, 'contact@automaxdealer.com', '::1', '2025-09-16 00:34:12', 0),
(14, 'contact@automaxdealer.com', '::1', '2025-09-16 00:34:28', 0),
(15, 'contact@automaxdealers.com', '::1', '2025-09-19 21:45:53', 0),
(16, 'automax@automaxdealers.com', '::1', '2025-09-20 11:57:34', 0),
(17, 'superadmin@partnersmarket.com', '::1', '2025-09-21 13:29:20', 0),
(18, 'superadmin@partnersmarket.com', '::1', '2025-09-21 13:29:25', 0),
(19, 'superadmin@partnersmarket.com', '::1', '2025-09-21 13:29:44', 0),
(20, 'admin@partnersmarket.com', '::1', '2025-09-21 13:30:26', 0),
(21, 'admin@partnersmarket.com', '::1', '2025-09-21 13:30:34', 0),
(22, 'admin@partnersmarket.com', '::1', '2025-09-21 13:30:54', 0),
(23, 'admin@partnersmarket.com', '::1', '2025-09-21 13:30:58', 0),
(24, 'admin@partnersmarket.com', '::1', '2025-09-21 13:31:09', 0),
(25, 'admin@partnersmarket.com', '::1', '2025-09-21 13:33:30', 0),
(26, 'admin@partnersmarket.com', '::1', '2025-09-21 13:33:36', 0),
(27, 'admin@partnersmarket.com', '::1', '2025-09-21 13:34:34', 0),
(28, 'admin@partnersmarket.com', '::1', '2025-09-21 14:33:13', 0),
(29, 'superadmin@partnersmarket.com', '::1', '2025-09-21 14:33:21', 0),
(30, 'superadmin@partnersmarket.com', '::1', '2025-10-02 21:49:20', 0),
(31, 'superadmin@partnersmarket.com', '::1', '2025-10-02 21:49:38', 0),
(32, 'contact@automaxdealers.com', '::1', '2025-10-02 21:50:09', 0),
(33, 'contact@automaxdealers.com', '::1', '2025-10-03 01:04:06', 0),
(34, 'contact@automaxdealers.com', '::1', '2025-10-07 18:42:30', 0),
(35, 'contact@automaxdealers.com', '::1', '2025-10-07 18:42:39', 0);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `lead_id` int(10) UNSIGNED NOT NULL,
  `agent_id` int(10) UNSIGNED NOT NULL,
  `message_text` text NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `channel` enum('WhatsApp','Telegram','Email','SMS','Other') DEFAULT 'Other'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `lead_id` int(10) UNSIGNED DEFAULT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `order_reference` varchar(50) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `estimated_delivery` timestamp NULL DEFAULT NULL,
  `status` enum('Pending','Processing','Shipped','Delivered','Cancelled') DEFAULT 'Pending',
  `total_amount` decimal(12,2) DEFAULT NULL,
  `commission` decimal(10,2) DEFAULT NULL,
  `priority` enum('Low','Medium','High') NOT NULL DEFAULT 'Medium'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `lead_id`, `product_id`, `quantity`, `order_reference`, `order_date`, `estimated_delivery`, `status`, `total_amount`, `commission`, `priority`) VALUES
(1, 1, 1, 1, 'L1-P1-54280', '2025-09-04 17:06:03', NULL, 'Pending', 7900.00, NULL, 'Low'),
(2, 3, 48, 1, 'L3-P48-74092', '2025-09-04 22:34:39', NULL, 'Pending', 647.00, NULL, 'Medium'),
(3, 1, 26, 2, 'L1-P26-42920', '2025-09-09 17:14:07', NULL, 'Processing', 84.00, NULL, 'Medium'),
(4, 4, 36, 2, 'L4-P36-87282', '2025-09-10 17:38:15', '2025-09-25 05:00:00', 'Shipped', 300000.00, NULL, 'High'),
(5, 4, 41, 1, 'L4-P41-83285', '2025-09-10 18:18:05', '2025-09-30 05:00:00', 'Shipped', 350000.00, NULL, 'Low'),
(6, 5, 21, 2, 'L5-P21-14325', '2025-09-10 18:32:00', '2025-09-10 05:00:00', 'Cancelled', 360.00, NULL, 'Medium'),
(7, 4, 31, 1, 'L4-P31-81733', '2025-09-10 19:59:43', '2025-09-10 05:00:00', 'Delivered', 250000.00, NULL, 'Low'),
(8, 5, 16, 3, 'L5-P16-75782', '2025-09-10 20:03:01', NULL, 'Shipped', 100.00, NULL, 'Medium'),
(9, 4, 16, 1, 'L4-P16-81664', '2025-09-12 16:39:47', NULL, 'Pending', 50.00, NULL, 'Medium'),
(10, 1, 36, 4, 'L1-P36-97430', '2025-09-12 16:40:01', '2025-09-13 05:00:00', 'Delivered', 600000.00, NULL, 'Medium'),
(11, 5, 41, 1, 'L5-P41-59092', '2025-09-12 16:44:20', '2025-09-12 05:00:00', 'Delivered', 350000.00, NULL, 'Low'),
(12, 8, 64, 1, 'L8-P64-25218', '2025-09-13 17:38:47', NULL, 'Pending', 3700.00, NULL, 'High'),
(13, 5, 64, 1, 'L5-P64-10866', '2025-09-19 21:47:02', NULL, 'Pending', 3700.00, NULL, 'Medium'),
(14, 8, 6, 4, 'L8-P6-27480', '2025-09-19 21:52:10', NULL, 'Pending', 4800.00, NULL, 'High'),
(15, 3, 45, 1, 'ORD-6-3-45-02237', '2025-09-23 02:25:26', '2025-09-17 05:00:00', 'Pending', 80.00, NULL, 'Low'),
(16, 8, 36, 1, 'L8-P36-95762', '2025-10-03 18:24:59', NULL, 'Pending', 300000.00, NULL, 'Medium'),
(17, 11, 26, 3, 'L11-P26-05321', '2025-10-05 16:28:28', '2025-10-16 05:00:00', 'Shipped', 126.00, NULL, 'Low');

-- --------------------------------------------------------

--
-- Table structure for table `order_logs`
--

CREATE TABLE `order_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `log_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `log_message` text NOT NULL,
  `user_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_logs`
--

INSERT INTO `order_logs` (`id`, `order_id`, `log_time`, `log_message`, `user_name`) VALUES
(1, 1, '2025-09-10 18:08:29', 'Order created', 'Partner Sale Representative'),
(2, 1, '2025-09-10 18:08:29', 'Order shipped', 'Admin'),
(3, 2, '2025-09-10 18:08:29', 'Order received', 'CustomerSupport'),
(4, 6, '2025-09-11 01:32:00', 'Order created', 'Partner Sale'),
(5, 7, '2025-09-11 02:59:43', 'Order created', 'Partner Sale'),
(6, 8, '2025-09-11 03:03:01', 'Order created', 'Partner Sale'),
(7, 9, '2025-09-12 23:39:47', 'Order created', 'Partner Sale'),
(8, 10, '2025-09-12 23:40:01', 'Order created', 'Partner Sale'),
(9, 11, '2025-09-12 23:44:20', 'Order created', 'Partner Sale'),
(10, 12, '2025-09-14 00:38:47', 'Order created', 'Partner Sale'),
(11, 13, '2025-09-20 04:47:02', 'Order created', 'Partner Sale'),
(12, 14, '2025-09-20 04:52:10', 'Order created', 'Partner Sale'),
(13, 15, '2025-09-23 09:25:26', 'Order created', 'AutoMax Dealers'),
(14, 16, '2025-10-04 01:24:59', 'Order created', 'Partner Sale'),
(15, 17, '2025-10-05 23:28:28', 'Order created', 'Partner Sale'),
(16, 1, '2025-10-05 16:30:29', 'Commission of $395.00 (5%) automatically allocated for connected lead', 'System'),
(17, 3, '2025-10-05 16:30:29', 'Commission of $6.72 (8%) automatically allocated for connected lead', 'System'),
(18, 10, '2025-10-05 16:30:29', 'Commission of $60,000.00 (10%) automatically allocated for connected lead', 'System'),
(19, 1, '2025-10-05 16:30:29', 'Commission of $395.00 (5%) automatically allocated for connected lead', 'System'),
(20, 3, '2025-10-05 16:30:29', 'Commission of $6.72 (8%) automatically allocated for connected lead', 'System'),
(21, 10, '2025-10-05 16:30:29', 'Commission of $60,000.00 (10%) automatically allocated for connected lead', 'System'),
(22, 1, '2025-10-05 16:30:29', 'Commission of $395.00 (5%) automatically allocated for connected lead', 'System'),
(23, 3, '2025-10-05 16:30:29', 'Commission of $6.72 (8%) automatically allocated for connected lead', 'System'),
(24, 10, '2025-10-05 16:30:29', 'Commission of $60,000.00 (10%) automatically allocated for connected lead', 'System'),
(25, 1, '2025-10-05 16:30:29', 'Commission of $395.00 (5%) automatically allocated for connected lead', 'System'),
(26, 3, '2025-10-05 16:30:29', 'Commission of $6.72 (8%) automatically allocated for connected lead', 'System'),
(27, 10, '2025-10-05 16:30:29', 'Commission of $60,000.00 (10%) automatically allocated for connected lead', 'System'),
(28, 1, '2025-10-05 16:30:29', 'Commission of $395.00 (5%) automatically allocated for connected lead', 'System'),
(29, 3, '2025-10-05 16:30:29', 'Commission of $6.72 (8%) automatically allocated for connected lead', 'System'),
(30, 10, '2025-10-05 16:30:29', 'Commission of $60,000.00 (10%) automatically allocated for connected lead', 'System'),
(31, 1, '2025-10-05 16:30:29', 'Commission of $395.00 (5%) automatically allocated for connected lead', 'System'),
(32, 3, '2025-10-05 16:30:29', 'Commission of $6.72 (8%) automatically allocated for connected lead', 'System'),
(33, 10, '2025-10-05 16:30:29', 'Commission of $60,000.00 (10%) automatically allocated for connected lead', 'System'),
(34, 17, '2025-10-05 16:44:16', 'Commission of $10.08 (8%) automatically allocated for connected lead', 'System'),
(35, 17, '2025-10-05 16:44:16', 'Commission of $10.08 (8%) automatically allocated for connected lead', 'System'),
(36, 17, '2025-10-05 16:44:16', 'Commission of $10.08 (8%) automatically allocated for connected lead', 'System'),
(37, 17, '2025-10-05 16:44:16', 'Commission of $10.08 (8%) automatically allocated for connected lead', 'System'),
(38, 17, '2025-10-05 16:44:16', 'Commission of $10.08 (8%) automatically allocated for connected lead', 'System'),
(39, 17, '2025-10-05 16:44:16', 'Commission of $10.08 (8%) automatically allocated for connected lead', 'System'),
(40, 17, '2025-10-05 18:39:28', 'Commission of $0.00 marked as paid', 'Partner'),
(41, 10, '2025-10-05 18:48:32', 'Commission of $0.00 marked as paid', 'Partner');

-- --------------------------------------------------------

--
-- Table structure for table `order_status_history`
--

CREATE TABLE `order_status_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `status` enum('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_status_history`
--

INSERT INTO `order_status_history` (`id`, `order_id`, `status`, `changed_at`) VALUES
(1, 1, 'Pending', '2025-09-10 19:50:46'),
(2, 3, 'Pending', '2025-09-10 19:50:46'),
(3, 4, 'Pending', '2025-09-10 19:50:46'),
(4, 4, 'Pending', '2025-09-10 19:50:46'),
(5, 5, 'Pending', '2025-09-10 19:50:46'),
(6, 7, 'Pending', '2025-09-11 02:59:43'),
(7, 8, 'Pending', '2025-09-11 03:03:01'),
(8, 6, 'Cancelled', '2025-09-10 20:41:10'),
(9, 8, 'Shipped', '2025-09-10 21:53:40'),
(10, 8, 'Delivered', '2025-09-12 16:20:39'),
(11, 8, 'Shipped', '2025-09-12 16:25:13'),
(12, 9, 'Pending', '2025-09-12 23:39:47'),
(13, 10, 'Pending', '2025-09-12 23:40:01'),
(14, 10, 'Processing', '2025-09-12 16:40:17'),
(15, 11, 'Pending', '2025-09-12 23:44:20'),
(16, 11, 'Delivered', '2025-09-12 16:44:49'),
(17, 12, 'Pending', '2025-09-14 00:38:47'),
(18, 10, 'Delivered', '2025-09-13 18:01:24'),
(19, 13, 'Pending', '2025-09-20 04:47:02'),
(20, 14, 'Pending', '2025-09-20 04:52:10'),
(21, 15, 'Pending', '2025-09-23 09:25:26'),
(22, 16, 'Pending', '2025-10-04 01:24:59'),
(23, 17, 'Pending', '2025-10-05 23:28:28'),
(24, 17, 'Shipped', '2025-10-05 16:30:19');

-- --------------------------------------------------------

--
-- Table structure for table `partners`
--

CREATE TABLE `partners` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `password` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','pending') DEFAULT 'active',
  `remember_token` varchar(255) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `email_verification_token` varchar(255) DEFAULT NULL,
  `two_factor_secret` varchar(255) DEFAULT NULL,
  `two_factor_enabled` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `partners`
--

INSERT INTO `partners` (`id`, `name`, `email`, `phone`, `address`, `created_at`, `password`, `status`, `remember_token`, `last_login`, `profile_photo`, `email_verified`, `email_verification_token`, `two_factor_secret`, `two_factor_enabled`) VALUES
(1, 'AutoMax Dealers', 'contact@automaxdealers.com', '+1-800-101-0001', '100 First Ave', '2025-08-31 08:35:44', '$2a$12$RZ4rBs/QpdmBwI8w3WqkounAzHjlGSt7voXR7BjgGee/s7cY3EoKC', 'active', NULL, '2025-10-11 14:04:35', NULL, 0, NULL, NULL, 0),
(2, 'SpeedLine Motors', 'support@speedlinemotors.com', '+1-800-101-0002', '200 Second St', '2025-08-31 08:35:44', '$2a$12$RZ4rBs/QpdmBwI8w3WqkounAzHjlGSt7voXR7BjgGee/s7cY3EoKC', 'active', NULL, '2025-10-04 15:00:30', NULL, 0, NULL, NULL, 0),
(3, 'Luxury Rides Inc', 'info@luxuryridesinc.com', '+1-800-101-0003', '300 Third Blvd', '2025-08-31 08:35:44', '$2a$12$RZ4rBs/QpdmBwI8w3WqkounAzHjlGSt7voXR7BjgGee/s7cY3EoKC', 'active', NULL, '2025-09-15 12:38:19', NULL, 0, NULL, NULL, 0),
(4, 'PowerDrive Autos', 'sales@powerdriveautos.com', '+1-800-101-0004', '400 Fourth Dr', '2025-08-31 08:35:44', '$2a$12$RZ4rBs/QpdmBwI8w3WqkounAzHjlGSt7voXR7BjgGee/s7cY3EoKC', 'active', NULL, NULL, NULL, 0, NULL, NULL, 0),
(5, 'Velocity Wheels', 'contact@velocitywheels.com', '+1-800-101-0005', '500 Fifth Rd', '2025-08-31 08:35:44', '$2a$12$RZ4rBs/QpdmBwI8w3WqkounAzHjlGSt7voXR7BjgGee/s7cY3EoKC', 'active', NULL, NULL, NULL, 0, NULL, NULL, 0),
(6, 'Elite Interiors', 'service@eliteinteriors.com', '+1-800-202-1001', '600 Sixth Ave', '2025-08-31 13:35:44', '$2a$12$RZ4rBs/QpdmBwI8w3WqkounAzHjlGSt7voXR7BjgGee/s7cY3EoKC', 'active', NULL, NULL, NULL, 0, NULL, NULL, 0),
(7, 'DecoLuxe Furniture', 'sales@decoluxefurniture.com', '+1-800-202-1002', '700 Seventh St', '2025-08-31 13:35:44', '$2a$12$RZ4rBs/QpdmBwI8w3WqkounAzHjlGSt7voXR7BjgGee/s7cY3EoKC', 'active', NULL, NULL, NULL, 0, NULL, NULL, 0),
(8, 'StyleHaus Apparel', 'contact@stylehausapparel.com', '+1-800-303-2001', '800 Eighth Blvd', '2025-08-31 13:35:44', '$2a$12$RZ4rBs/QpdmBwI8w3WqkounAzHjlGSt7voXR7BjgGee/s7cY3EoKC', 'active', NULL, NULL, NULL, 0, NULL, NULL, 0),
(9, 'Urban Vogue', 'info@urbanvogue.com', '+1-800-303-2002', '900 Ninth Rd', '2025-08-31 13:35:44', '$2a$12$RZ4rBs/QpdmBwI8w3WqkounAzHjlGSt7voXR7BjgGee/s7cY3EoKC', 'active', NULL, '2025-09-13 20:19:33', NULL, 0, NULL, NULL, 0),
(10, 'NextGen Clothing', 'sales@nextgenclothing.com', '+1-800-404-3001', '1000 Tenth Ln', '2025-09-09 09:05:00', '$2a$12$RZ4rBs/QpdmBwI8w3WqkounAzHjlGSt7voXR7BjgGee/s7cY3EoKC', 'active', NULL, NULL, NULL, 0, NULL, NULL, 0),
(11, 'Elara & Co. Luxury Furniture', 'contact@elaraandco.com', '1 212 555-8743', '245 Madison Avenue, New York, NY 10016', '2025-09-11 14:06:49', '$2y$10$WUASfSrjwWN6TQatPvN1/..oUPGEOc92Og6JoahSVLpUU5eeWvNRC', 'active', NULL, '2025-09-11 14:10:25', NULL, 0, NULL, NULL, 0),
(14, 'Johnson & Co', 'jco@johnsonco.com', '+1-757-900-3781', '27 Industry Ave, Texus', '2025-09-11 14:48:51', '$2y$10$i7m1XPzAj6oOAQwkWPU9DOyOfuRgHSqS2m8Z0DfqRLGmFkwOr9Psq', 'pending', NULL, '2025-09-11 14:58:10', NULL, 0, NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `partner_activity`
--

CREATE TABLE `partner_activity` (
  `id` int(10) UNSIGNED NOT NULL,
  `partner_id` int(10) UNSIGNED NOT NULL,
  `activity_type` enum('login','logout','create_lead','update_lead','create_order','update_order','update_profile','change_password') NOT NULL,
  `activity_details` text DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `partner_activity`
--

INSERT INTO `partner_activity` (`id`, `partner_id`, `activity_type`, `activity_details`, `ip_address`, `created_at`) VALUES
(1, 1, 'login', NULL, '::1', '2025-09-11 02:45:34'),
(2, 1, 'login', NULL, '::1', '2025-09-11 02:58:44'),
(3, 1, 'login', NULL, '::1', '2025-09-11 03:09:51'),
(4, 1, 'login', NULL, '::1', '2025-09-11 03:13:29'),
(5, 1, 'login', NULL, '::1', '2025-09-11 03:16:25'),
(6, 1, 'login', NULL, '::1', '2025-09-11 03:22:02'),
(7, 1, 'login', NULL, '::1', '2025-09-11 03:36:33'),
(8, 1, 'login', NULL, '::1', '2025-09-11 03:44:40'),
(9, 1, 'login', NULL, '::1', '2025-09-11 03:49:41'),
(10, 1, 'login', NULL, '::1', '2025-09-11 03:52:14'),
(11, 1, 'login', NULL, '::1', '2025-09-11 03:58:05'),
(12, 1, 'login', NULL, '::1', '2025-09-11 04:34:59'),
(13, 3, 'login', NULL, '::1', '2025-09-11 04:59:17'),
(14, 1, 'login', NULL, '::1', '2025-09-11 05:00:50'),
(15, 1, 'login', NULL, '::1', '2025-09-11 05:12:44'),
(16, 1, 'login', NULL, '::1', '2025-09-11 05:18:31'),
(17, 1, 'login', NULL, '::1', '2025-09-11 05:30:26'),
(18, 1, 'login', NULL, '::1', '2025-09-11 06:06:12'),
(19, 1, 'login', NULL, '::1', '2025-09-11 06:29:00'),
(20, 1, 'login', NULL, '::1', '2025-09-11 06:34:08'),
(21, 1, 'login', NULL, '::1', '2025-09-11 06:49:48'),
(22, 1, 'login', NULL, '::1', '2025-09-11 06:54:20'),
(23, 1, 'login', NULL, '::1', '2025-09-11 07:02:24'),
(24, 11, 'login', NULL, '::1', '2025-09-11 14:10:25'),
(25, 14, 'login', NULL, '::1', '2025-09-11 14:52:32'),
(26, 14, 'login', NULL, '::1', '2025-09-11 14:58:10'),
(27, 1, 'login', NULL, '::1', '2025-09-11 15:52:37'),
(28, 1, 'login', NULL, '::1', '2025-09-12 12:28:02'),
(29, 1, 'login', NULL, '::1', '2025-09-12 12:33:04'),
(30, 1, 'login', NULL, '::1', '2025-09-12 13:32:05'),
(31, 1, 'login', NULL, '::1', '2025-09-12 13:52:28'),
(32, 1, 'login', NULL, '::1', '2025-09-12 13:54:05'),
(33, 1, 'login', NULL, '::1', '2025-09-12 14:07:49'),
(34, 1, 'login', NULL, '::1', '2025-09-12 14:35:17'),
(35, 1, 'login', NULL, '::1', '2025-09-12 14:39:37'),
(36, 1, 'login', NULL, '::1', '2025-09-12 15:05:47'),
(37, 1, 'login', NULL, '::1', '2025-09-12 15:15:06'),
(38, 1, 'login', NULL, '::1', '2025-09-12 15:31:45'),
(39, 1, 'login', NULL, '::1', '2025-09-12 15:33:18'),
(40, 1, 'login', NULL, '::1', '2025-09-12 15:39:34'),
(41, 1, 'login', NULL, '::1', '2025-09-12 15:44:36'),
(42, 1, 'login', NULL, '::1', '2025-09-12 15:54:58'),
(43, 1, 'login', NULL, '::1', '2025-09-12 17:10:46'),
(44, 1, 'login', NULL, '::1', '2025-09-12 18:10:10'),
(45, 1, 'login', NULL, '::1', '2025-09-12 18:38:53'),
(46, 1, 'login', NULL, '::1', '2025-09-12 19:34:17'),
(47, 1, 'login', NULL, '::1', '2025-09-12 19:40:17'),
(48, 1, 'login', NULL, '::1', '2025-09-12 21:02:26'),
(49, 1, 'login', NULL, '::1', '2025-09-12 21:07:03'),
(50, 1, 'login', NULL, '::1', '2025-09-12 21:25:16'),
(51, 1, 'login', NULL, '::1', '2025-09-12 21:29:34'),
(52, 1, 'login', NULL, '::1', '2025-09-12 21:30:48'),
(53, 1, 'login', NULL, '::1', '2025-09-12 21:55:44'),
(54, 1, 'login', NULL, '::1', '2025-09-12 22:00:34'),
(55, 1, 'login', NULL, '::1', '2025-09-12 22:28:46'),
(56, 1, 'login', NULL, '::1', '2025-09-12 22:30:24'),
(57, 1, 'login', NULL, '::1', '2025-09-13 14:09:15'),
(58, 1, 'login', NULL, '::1', '2025-09-13 14:29:07'),
(59, 1, 'login', NULL, '::1', '2025-09-13 14:40:28'),
(60, 1, 'login', NULL, '::1', '2025-09-13 14:51:11'),
(61, 1, 'login', NULL, '::1', '2025-09-13 15:12:54'),
(62, 1, 'login', NULL, '::1', '2025-09-13 15:28:16'),
(63, 1, 'login', NULL, '::1', '2025-09-13 15:39:25'),
(64, 1, 'login', NULL, '::1', '2025-09-13 15:56:00'),
(65, 1, 'login', NULL, '::1', '2025-09-13 16:00:56'),
(66, 1, 'login', NULL, '::1', '2025-09-13 18:12:02'),
(67, 1, 'login', NULL, '::1', '2025-09-13 18:13:20'),
(68, 1, 'login', NULL, '::1', '2025-09-13 18:27:13'),
(69, 1, 'login', NULL, '::1', '2025-09-13 18:36:06'),
(70, 1, 'login', NULL, '::1', '2025-09-13 20:04:43'),
(71, 1, 'login', NULL, '::1', '2025-09-13 20:11:24'),
(72, 9, 'login', NULL, '::1', '2025-09-13 20:19:33'),
(73, 1, 'login', NULL, '::1', '2025-09-13 20:23:15'),
(74, 1, 'login', NULL, '::1', '2025-09-13 20:36:40'),
(75, 1, 'login', NULL, '::1', '2025-09-13 20:53:26'),
(76, 1, 'login', NULL, '::1', '2025-09-13 20:55:37'),
(77, 1, 'login', NULL, '::1', '2025-09-13 20:57:13'),
(78, 1, 'login', NULL, '::1', '2025-09-13 21:02:07'),
(79, 1, 'login', NULL, '::1', '2025-09-13 21:06:47'),
(80, 1, 'login', NULL, '::1', '2025-09-13 21:13:52'),
(81, 1, 'login', NULL, '::1', '2025-09-13 21:15:18'),
(82, 1, 'login', NULL, '::1', '2025-09-13 21:45:18'),
(83, 1, 'login', NULL, '::1', '2025-09-13 21:46:29'),
(84, 1, 'login', NULL, '::1', '2025-09-13 22:04:12'),
(85, 1, 'login', NULL, '::1', '2025-09-13 22:07:10'),
(86, 1, 'login', NULL, '::1', '2025-09-13 22:18:03'),
(87, 1, 'login', NULL, '::1', '2025-09-13 22:39:46'),
(88, 1, 'login', NULL, '::1', '2025-09-13 22:45:28'),
(89, 1, 'login', NULL, '::1', '2025-09-13 22:58:46'),
(90, 1, 'login', NULL, '::1', '2025-09-14 15:00:31'),
(91, 1, 'login', NULL, '::1', '2025-09-14 15:16:49'),
(92, 1, 'login', NULL, '::1', '2025-09-14 15:48:01'),
(93, 1, 'login', NULL, '::1', '2025-09-14 15:50:02'),
(94, 1, 'login', NULL, '::1', '2025-09-14 15:59:28'),
(95, 1, 'login', NULL, '::1', '2025-09-14 16:01:30'),
(96, 1, 'login', NULL, '::1', '2025-09-14 16:25:09'),
(97, 1, 'login', NULL, '::1', '2025-09-14 16:49:58'),
(98, 1, 'login', NULL, '::1', '2025-09-14 17:58:47'),
(99, 1, 'login', NULL, '::1', '2025-09-14 18:44:49'),
(100, 1, 'login', NULL, '::1', '2025-09-14 19:11:39'),
(101, 1, 'login', NULL, '::1', '2025-09-14 19:34:26'),
(102, 1, 'login', NULL, '::1', '2025-09-14 20:05:47'),
(103, 1, 'login', NULL, '::1', '2025-09-14 20:50:45'),
(104, 1, 'login', NULL, '::1', '2025-09-14 21:55:18'),
(105, 1, 'login', NULL, '::1', '2025-09-14 22:10:35'),
(106, 1, 'login', NULL, '::1', '2025-09-14 22:24:21'),
(107, 2, 'login', NULL, '::1', '2025-09-15 12:35:51'),
(108, 3, 'login', NULL, '::1', '2025-09-15 12:38:19'),
(109, 1, 'login', NULL, '::1', '2025-09-15 12:39:06'),
(110, 1, 'login', NULL, '::1', '2025-09-15 12:46:26'),
(111, 1, 'login', NULL, '::1', '2025-09-15 12:52:48'),
(112, 1, 'login', NULL, '::1', '2025-09-15 12:55:57'),
(113, 1, 'login', NULL, '::1', '2025-09-15 13:27:31'),
(114, 1, 'login', NULL, '::1', '2025-09-15 14:16:18'),
(115, 1, 'login', NULL, '::1', '2025-09-15 14:26:35'),
(116, 1, 'login', NULL, '::1', '2025-09-15 14:37:35'),
(117, 1, 'login', NULL, '::1', '2025-09-15 22:26:01'),
(118, 1, 'login', NULL, '::1', '2025-09-15 23:09:44'),
(119, 1, 'login', NULL, '::1', '2025-09-15 23:18:00'),
(120, 1, 'login', NULL, '::1', '2025-09-15 23:34:08'),
(121, 1, 'login', NULL, '::1', '2025-09-15 23:49:36'),
(122, 1, 'login', NULL, '::1', '2025-09-16 00:17:25'),
(123, 1, 'login', NULL, '::1', '2025-09-16 00:35:15'),
(124, 1, 'login', NULL, '::1', '2025-09-16 01:09:19'),
(125, 1, 'login', NULL, '::1', '2025-09-16 01:16:03'),
(126, 1, 'login', NULL, '::1', '2025-09-16 01:44:42'),
(127, 1, 'login', NULL, '::1', '2025-09-19 21:46:03'),
(128, 1, 'login', NULL, '::1', '2025-09-19 21:51:54'),
(129, 1, 'login', NULL, '::1', '2025-09-19 22:10:55'),
(130, 1, 'login', NULL, '::1', '2025-09-19 22:17:55'),
(131, 1, 'login', NULL, '::1', '2025-09-19 23:00:30'),
(132, 1, 'login', NULL, '::1', '2025-09-19 23:11:02'),
(133, 1, 'login', NULL, '::1', '2025-09-19 23:42:10'),
(134, 1, 'login', NULL, '::1', '2025-09-20 00:26:26'),
(135, 1, 'login', NULL, '::1', '2025-09-20 00:57:43'),
(136, 1, 'login', NULL, '::1', '2025-09-20 01:13:48'),
(137, 1, 'login', NULL, '::1', '2025-09-20 01:16:28'),
(138, 1, 'login', NULL, '::1', '2025-09-20 01:21:08'),
(139, 1, 'login', NULL, '::1', '2025-09-20 01:22:04'),
(140, 1, 'login', NULL, '::1', '2025-09-20 01:32:29'),
(141, 1, 'login', NULL, '::1', '2025-09-20 01:48:48'),
(142, 1, 'login', NULL, '::1', '2025-09-20 01:56:25'),
(143, 1, 'login', NULL, '::1', '2025-09-20 01:59:43'),
(144, 1, 'login', NULL, '::1', '2025-09-20 02:06:53'),
(145, 1, 'login', NULL, '::1', '2025-09-20 02:08:32'),
(146, 1, 'login', NULL, '::1', '2025-09-20 02:10:00'),
(147, 1, 'login', NULL, '::1', '2025-09-20 11:58:24'),
(148, 1, 'login', NULL, '::1', '2025-09-20 12:04:10'),
(149, 1, 'login', NULL, '::1', '2025-09-20 12:10:18'),
(150, 1, 'login', NULL, '::1', '2025-09-20 12:11:10'),
(151, 1, 'login', NULL, '::1', '2025-09-20 12:41:35'),
(152, 1, 'login', NULL, '::1', '2025-09-20 13:02:21'),
(153, 1, 'login', NULL, '::1', '2025-09-20 13:11:51'),
(154, 1, 'login', NULL, '::1', '2025-09-20 13:25:31'),
(155, 1, 'login', NULL, '::1', '2025-09-20 13:37:10'),
(156, 1, 'login', NULL, '::1', '2025-10-02 21:50:16'),
(157, 1, 'login', NULL, '::1', '2025-10-02 22:49:10'),
(158, 1, 'login', NULL, '::1', '2025-10-02 23:39:07'),
(159, 1, 'login', NULL, '::1', '2025-10-02 23:53:44'),
(160, 1, 'login', NULL, '::1', '2025-10-03 00:37:09'),
(161, 1, 'login', NULL, '::1', '2025-10-03 01:04:14'),
(162, 1, 'login', NULL, '::1', '2025-10-03 02:02:39'),
(163, 1, 'login', NULL, '::1', '2025-10-03 02:32:47'),
(164, 1, 'login', NULL, '::1', '2025-10-03 02:56:47'),
(165, 1, 'login', NULL, '::1', '2025-10-03 03:40:18'),
(166, 1, 'login', NULL, '::1', '2025-10-03 03:42:47'),
(167, 1, 'login', NULL, '::1', '2025-10-03 17:18:21'),
(168, 1, 'login', NULL, '::1', '2025-10-03 17:33:11'),
(169, 1, 'login', NULL, '::1', '2025-10-03 18:01:57'),
(170, 1, 'login', NULL, '::1', '2025-10-03 18:08:46'),
(171, 1, 'login', NULL, '::1', '2025-10-03 18:38:45'),
(172, 1, 'login', NULL, '::1', '2025-10-03 18:43:43'),
(173, 2, 'login', NULL, '::1', '2025-10-04 15:00:30'),
(174, 1, 'login', NULL, '::1', '2025-10-04 15:02:28'),
(175, 1, 'login', NULL, '::1', '2025-10-04 15:06:26'),
(176, 1, 'login', NULL, '::1', '2025-10-04 15:08:22'),
(177, 1, 'login', NULL, '::1', '2025-10-04 15:23:38'),
(178, 1, 'login', NULL, '::1', '2025-10-04 15:32:24'),
(179, 1, 'login', NULL, '::1', '2025-10-04 15:49:17'),
(180, 1, 'login', NULL, '::1', '2025-10-04 15:52:33'),
(181, 1, 'login', NULL, '::1', '2025-10-04 16:09:13'),
(182, 1, 'login', NULL, '::1', '2025-10-04 16:53:10'),
(183, 1, 'login', NULL, '::1', '2025-10-04 17:16:25'),
(184, 1, 'login', NULL, '::1', '2025-10-04 18:04:59'),
(185, 1, 'login', NULL, '::1', '2025-10-04 18:17:11'),
(186, 1, 'login', NULL, '::1', '2025-10-04 18:56:46'),
(187, 1, 'login', NULL, '::1', '2025-10-04 18:58:49'),
(188, 1, 'login', NULL, '::1', '2025-10-04 19:41:45'),
(189, 1, 'login', NULL, '::1', '2025-10-05 16:15:27'),
(190, 1, 'login', NULL, '::1', '2025-10-05 16:44:16'),
(191, 1, 'login', NULL, '::1', '2025-10-05 17:05:58'),
(192, 1, 'login', NULL, '::1', '2025-10-05 17:41:51'),
(193, 1, 'login', NULL, '::1', '2025-10-05 18:31:40'),
(194, 1, 'login', NULL, '::1', '2025-10-05 20:03:25'),
(195, 1, 'login', NULL, '::1', '2025-10-06 17:27:50'),
(196, 1, 'login', NULL, '::1', '2025-10-06 17:54:58'),
(197, 1, 'login', NULL, '::1', '2025-10-06 17:55:53'),
(198, 1, 'login', NULL, '::1', '2025-10-06 18:35:02'),
(199, 1, 'login', NULL, '::1', '2025-10-06 18:47:34'),
(200, 1, 'login', NULL, '::1', '2025-10-06 18:51:57'),
(201, 1, 'login', NULL, '::1', '2025-10-07 18:42:54'),
(202, 1, 'login', NULL, '::1', '2025-10-07 19:05:16'),
(203, 1, 'login', NULL, '::1', '2025-10-07 19:06:30'),
(204, 1, 'login', NULL, '::1', '2025-10-07 19:21:44'),
(205, 1, 'login', NULL, '::1', '2025-10-07 19:26:43'),
(206, 1, 'login', NULL, '::1', '2025-10-07 19:38:57'),
(207, 1, 'login', NULL, '::1', '2025-10-07 19:42:32'),
(208, 1, 'login', NULL, '::1', '2025-10-11 13:44:21'),
(209, 1, 'login', NULL, '::1', '2025-10-11 14:00:27'),
(210, 1, 'login', NULL, '::1', '2025-10-11 14:04:35');

-- --------------------------------------------------------

--
-- Table structure for table `partner_categories`
--

CREATE TABLE `partner_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `partner_categories`
--

INSERT INTO `partner_categories` (`id`, `name`) VALUES
(1, 'Furniture'),
(2, 'Clothing'),
(3, 'Cars');

-- --------------------------------------------------------

--
-- Table structure for table `partner_preferences`
--

CREATE TABLE `partner_preferences` (
  `partner_id` int(10) UNSIGNED NOT NULL,
  `notification_email` tinyint(1) DEFAULT 1,
  `notification_sms` tinyint(1) DEFAULT 0,
  `language` varchar(10) DEFAULT 'en',
  `timezone` varchar(50) DEFAULT 'UTC',
  `date_format` varchar(20) DEFAULT 'Y-m-d',
  `theme` varchar(20) DEFAULT 'light'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `partner_preferences`
--

INSERT INTO `partner_preferences` (`partner_id`, `notification_email`, `notification_sms`, `language`, `timezone`, `date_format`, `theme`) VALUES
(11, 1, 0, 'en', 'UTC', 'Y-m-d', 'light'),
(12, 1, 0, 'en', 'UTC', 'Y-m-d', 'light'),
(13, 1, 0, 'en', 'UTC', 'Y-m-d', 'light'),
(14, 1, 0, 'en', 'UTC', 'Y-m-d', 'light');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `partner_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `agent_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `partner_id`, `category_id`, `agent_id`, `name`, `description`, `price`, `image_path`, `created_at`) VALUES
(1, 1, 1, 1, 'Arm Chair', 'A comfortable armchair perfect for your living room or study. Features ergonomic design and premium upholstery for maximum comfort.', 120.00, 'assets/img/categories/furnitures/arm-chair.png', '2025-09-05 07:09:37'),
(2, 2, 1, 2, 'Couch', 'A spacious and comfortable couch, ideal for family gatherings. Made with high-quality materials and designed to last for years.', 300.00, 'assets/img/categories/furnitures/couch.png', '2025-09-05 07:09:37'),
(3, 3, 1, 3, 'Cushion Chair', 'A soft cushioned chair that provides excellent comfort. Perfect for long sitting sessions with its supportive back and seat cushions.', 130.00, 'assets/img/categories/furnitures/cusion-chair.png', '2025-09-05 07:09:37'),
(4, 4, 1, 4, 'Double Stool', 'A practical double stool, perfect for kitchens or bars. Features sturdy construction and a comfortable seating surface.', 80.00, 'assets/img/categories/furnitures/double-stool.jpg', '2025-09-05 07:09:37'),
(5, 5, 1, 5, 'Living Room Set', 'A complete living room set that includes sofa, chairs, and tables. Designed to create a cohesive and stylish look in your living space.', 750.00, 'assets/img/categories/furnitures/living-room-set.jpg', '2025-09-05 07:09:37'),
(6, 1, 1, 1, 'Luxury Bed', 'An elegant luxury bed designed for a comfortable night\'s sleep. Features premium materials and exquisite craftsmanship.', 1200.00, 'assets/img/categories/furnitures/luxury-bed.jpg', '2025-09-05 07:09:37'),
(7, 2, 1, 2, 'Luxury Dining Table', 'A sophisticated dining table perfect for dinner parties. Crafted from high-quality wood with a beautiful finish that enhances any dining room.', 2000.00, 'assets/img/categories/furnitures/luxury-dining-exquisite-boulle-marquetry-work.jpg', '2025-09-05 07:09:37'),
(8, 3, 1, 3, 'Luxury Living Room Belvedere', 'A premium living room set with elegant design and comfort. Combines style with functionality for the ultimate living experience.', 1800.00, 'assets/img/categories/furnitures/luxury-living-room-belvedere.jpg', '2025-09-05 07:09:37'),
(9, 4, 1, 4, 'Modern Drawer Chest', 'A contemporary drawer chest with ample storage space. Features a sleek design that complements modern bedroom decor.', 400.00, 'assets/img/categories/furnitures/modern-drawer-bedroom-chest.jpg', '2025-09-05 07:09:37'),
(10, 5, 1, 5, 'Small Table', 'A compact table suitable for small spaces or as a side table. Versatile design that fits in various room settings.', 150.00, 'assets/img/categories/furnitures/small-table.jpg', '2025-09-05 07:09:37'),
(11, 1, 1, 1, 'Sofa Model 1', 'Comfortable sofa with modern design and durable upholstery. Perfect for relaxing after a long day.', 350.00, 'assets/img/categories/furnitures/sofa1.jpg', '2025-09-05 07:09:37'),
(12, 2, 1, 2, 'Sofa Model 2', 'Stylish sofa featuring plush cushions and sturdy construction. Adds elegance to any living room.', 360.00, 'assets/img/categories/furnitures/sofa2.jpg', '2025-09-05 07:09:37'),
(13, 3, 1, 3, 'Sofa Model 3', 'Contemporary sofa with clean lines and comfortable seating. Ideal for modern home decor.', 370.00, 'assets/img/categories/furnitures/sofa3.jpg', '2025-09-05 07:09:37'),
(14, 4, 1, 4, 'Stool', 'A simple yet functional stool for various uses. Lightweight and durable with a timeless design.', 75.00, 'assets/img/categories/furnitures/stool.jpg', '2025-09-05 07:09:37'),
(15, 5, 1, 5, 'Tall Chair', 'A high chair suitable for bars or high countertops. Features a footrest for added comfort and stability.', 95.00, 'assets/img/categories/furnitures/tall-chair.png', '2025-09-05 07:09:37'),
(16, 1, 2, 1, 'Black Bag', 'A stylish black bag suitable for both casual and formal occasions. Features multiple compartments for organization.', 50.00, 'assets/img/categories/clothing/black-bag.jpg', '2025-09-05 07:12:40'),
(17, 2, 2, 2, 'Black Dress (Front)', 'An elegant black dress with a flattering front design. Perfect for special events and formal occasions.', 120.00, 'assets/img/categories/clothing/black-dress-front.jpg', '2025-09-05 07:12:40'),
(18, 3, 2, 3, 'Black Dress', 'A classic black dress perfect for any formal event. Made from high-quality fabric with a comfortable fit.', 115.00, 'assets/img/categories/clothing/black-dress.jpg', '2025-09-05 07:12:40'),
(19, 4, 2, 4, 'Blue Shirt', 'A versatile blue shirt suitable for both casual and business wear. Made from breathable fabric for all-day comfort.', 40.00, 'assets/img/categories/clothing/blue-shirt.jpg', '2025-09-05 07:12:40'),
(20, 5, 2, 5, 'Brown Shoe', 'Durable brown shoes that combine style and comfort. Features quality craftsmanship and a timeless design.', 70.00, 'assets/img/categories/clothing/brown-shoe.jpg', '2025-09-05 07:12:40'),
(21, 1, 2, 1, 'Female Green Coat', 'A warm and stylish green coat for women. Perfect for cold weather while maintaining a fashionable look.', 90.00, 'assets/img/categories/clothing/female-green-coat.jpg', '2025-09-05 07:12:40'),
(22, 2, 2, 2, 'Female Green Hoodie', 'A comfortable green hoodie for casual wear. Made from soft material with a relaxed fit.', 85.00, 'assets/img/categories/clothing/female-green-woodie.jpg', '2025-09-05 07:12:40'),
(23, 3, 2, 3, 'Female Red Hoodie', 'A cozy red hoodie perfect for cooler days. Features a front pocket and adjustable hood.', 88.00, 'assets/img/categories/clothing/female-red-hoodie.jpg', '2025-09-05 07:12:40'),
(24, 4, 2, 4, 'Gray Sweat Pant', 'Comfortable gray sweatpants for lounging or exercise. Made from soft, breathable fabric.', 45.00, 'assets/img/categories/clothing/gray-swaet-pant.jpg', '2025-09-05 07:12:40'),
(25, 5, 2, 5, 'Gray T-shirt', 'A basic gray t-shirt made from quality materials. Versatile piece that pairs well with any outfit.', 35.00, 'assets/img/categories/clothing/gray-tshirt.jpg', '2025-09-05 07:12:40'),
(26, 1, 2, 1, 'Green Shirt', 'A vibrant green shirt that adds color to your wardrobe. Suitable for both casual and semi-formal occasions.', 42.00, 'assets/img/categories/clothing/green-shirt.jpg', '2025-09-05 07:12:40'),
(27, 2, 2, 2, 'Men Green Shirt', 'A stylish green shirt designed for men. Features a modern cut and comfortable fit.', 44.00, 'assets/img/categories/clothing/men-greean-shirt.jpg', '2025-09-05 07:12:40'),
(28, 3, 2, 3, 'Pajama Set', 'A comfortable pajama set for a good night\'s sleep. Made from soft, breathable fabric.', 60.00, 'assets/img/categories/clothing/pajama.jpg', '2025-09-05 07:12:40'),
(29, 4, 2, 4, 'Purple Sweat Pant', 'Trendy purple sweatpants for a casual look. Features an elastic waistband and comfortable fit.', 48.00, 'assets/img/categories/clothing/purple-sweat-pant.jpg', '2025-09-05 07:12:40'),
(30, 5, 2, 5, 'Smart Watch', 'A feature-rich smartwatch that complements any outfit. Tracks fitness, receives notifications, and more.', 150.00, 'assets/img/categories/clothing/smart-watch.jpg', '2025-09-05 07:12:40'),
(31, 1, 3, 1, '1951 Alfa Romeo 6C 2500', 'A classic 1951 Alfa Romeo 6C 2500, representing the pinnacle of Italian automotive design and engineering from the post-war era. Features elegant coachwork and a powerful inline-six engine.', 250000.00, 'assets/img/categories/cars/1951-alfa-romeo-6c-2500.jpeg', '2025-09-05 07:27:52'),
(32, 2, 3, 2, '2025 Lexus LC500', 'A luxury sports coupe with cutting-edge technology and performance. Combines Japanese precision with breathtaking design.', 98000.00, 'assets/img/categories/cars/2025-lexus-lc500.jpg', '2025-09-05 07:27:52'),
(33, 3, 3, 3, 'Audi R8', 'A high-performance sports car with exceptional handling and speed. Features Audi\'s Quattro all-wheel-drive system and a powerful V10 engine.', 140000.00, 'assets/img/categories/cars/audi-r8-car.jpg', '2025-09-05 07:27:52'),
(34, 4, 3, 4, 'Mercedes-Benz', 'A luxury vehicle known for comfort, safety, and elegant design. Combines German engineering with sophisticated styling.', 110000.00, 'assets/img/categories/cars/benz.jpg', '2025-09-05 07:27:52'),
(35, 5, 3, 5, 'BMW i8', 'A futuristic plug-in hybrid sports car with innovative design. Features scissor doors and advanced carbon fiber construction.', 135000.00, 'assets/img/categories/cars/bmw-i8.jpg', '2025-09-05 07:27:52'),
(36, 1, 3, 1, 'Concours of Elegance 2024 Model', 'A limited edition luxury car showcasing exquisite craftsmanship. Represents the finest in automotive design and engineering.', 300000.00, 'assets/img/categories/cars/concours-of-elegance-2024.jpg', '2025-09-05 07:27:52'),
(37, 2, 3, 2, 'Dodge Challenger R/T', 'A powerful muscle car with classic American styling. Features a Hemi V8 engine and retro-inspired design.', 65000.00, 'assets/img/categories/cars/dodge-challenger-rt.jpg', '2025-09-05 07:27:52'),
(38, 3, 3, 3, 'Ferrari V12', 'An exotic supercar with a powerful V12 engine and stunning design. Represents the pinnacle of Italian performance and luxury.', 280000.00, 'assets/img/categories/cars/ferrari_v12.jpg', '2025-09-05 07:27:52'),
(39, 4, 3, 4, 'McLaren P1', 'A hybrid hypercar that combines extreme performance with cutting-edge technology. Features active aerodynamics and carbon fiber construction.', 1200000.00, 'assets/img/categories/cars/mclaren-p1.jpg', '2025-09-05 07:27:52'),
(40, 5, 3, 5, 'Rimac Nevera R', 'An all-electric hypercar with mind-blowing acceleration and performance. Represents the future of automotive engineering.', 2200000.00, 'assets/img/categories/cars/rimac-nevera-r.jpg', '2025-09-05 07:27:52'),
(41, 1, 3, 1, 'Rolls-Royce Ghost', 'The epitome of luxury and refinement in automotive engineering. Offers unparalleled comfort and craftsmanship.', 350000.00, 'assets/img/categories/cars/rolls-royce-ghostbb.jpg', '2025-09-05 07:27:52'),
(42, 6, 1, 6, 'Arm Chair', 'A comfortable armchair perfect for your living room or study. Features ergonomic design and premium upholstery for maximum comfort.', 120.00, 'assets/img/categories/furnitures/arm-chair.png', '2025-09-05 08:21:42'),
(43, 6, 1, 6, 'Couch', 'A spacious and comfortable couch, ideal for family gatherings. Made with high-quality materials and designed to last for years.', 300.00, 'assets/img/categories/furnitures/couch.png', '2025-09-05 08:21:42'),
(44, 6, 1, 6, 'Cushion Chair', 'A soft cushioned chair that provides excellent comfort. Perfect for long sitting sessions with its supportive back and seat cushions.', 130.00, 'assets/img/categories/furnitures/cusion-chair.png', '2025-09-05 08:21:42'),
(45, 6, 1, 6, 'Double Stool', 'A practical double stool, perfect for kitchens or bars. Features sturdy construction and a comfortable seating surface.', 80.00, 'assets/img/categories/furnitures/double-stool.jpg', '2025-09-05 08:21:42'),
(46, 6, 1, 6, 'Living Room Set', 'A complete living room set that includes sofa, chairs, and tables. Designed to create a cohesive and stylish look in your living space.', 750.00, 'assets/img/categories/furnitures/living-room-set.jpg', '2025-09-05 08:21:42'),
(47, 7, 1, 7, 'Luxury Bed', 'An elegant luxury bed designed for a comfortable night\'s sleep. Features premium materials and exquisite craftsmanship.', 1200.00, 'assets/img/categories/furnitures/luxury-bed.jpg', '2025-09-05 08:21:42'),
(48, 7, 1, 7, 'Luxury Dining Table', 'A sophisticated dining table perfect for dinner parties. Crafted from high-quality wood with a beautiful finish that enhances any dining room.', 2000.00, 'assets/img/categories/furnitures/luxury-dining-exquisite-boulle-marquetry-work.jpg', '2025-09-05 08:21:42'),
(49, 7, 1, 7, 'Luxury Living Room Belvedere', 'A premium living room set with elegant design and comfort. Combines style with functionality for the ultimate living experience.', 1800.00, 'assets/img/categories/furnitures/luxury-living-room-belvedere.jpg', '2025-09-05 08:21:42'),
(50, 7, 1, 7, 'Modern Drawer Chest', 'A contemporary drawer chest with ample storage space. Features a sleek design that complements modern bedroom decor.', 400.00, 'assets/img/categories/furnitures/modern-drawer-bedroom-chest.jpg', '2025-09-05 08:21:42'),
(51, 7, 1, 7, 'Small Table', 'A compact table suitable for small spaces or as a side table. Versatile design that fits in various room settings.', 150.00, 'assets/img/categories/furnitures/small-table.jpg', '2025-09-05 08:21:42'),
(52, 8, 2, 8, 'Black Bag', 'A stylish black bag suitable for both casual and formal occasions. Features multiple compartments for organization.', 50.00, 'assets/img/categories/clothing/black-bag.jpg', '2025-09-05 08:21:42'),
(53, 8, 2, 8, 'Black Dress (Front)', 'An elegant black dress with a flattering front design. Perfect for special events and formal occasions.', 120.00, 'assets/img/categories/clothing/black-dress-front.jpg', '2025-09-05 08:21:42'),
(54, 8, 2, 8, 'Black Dress', 'A classic black dress perfect for any formal event. Made from high-quality fabric with a comfortable fit.', 115.00, 'assets/img/categories/clothing/black-dress.jpg', '2025-09-05 08:21:42'),
(55, 8, 2, 8, 'Blue Shirt', 'A versatile blue shirt suitable for both casual and business wear. Made from breathable fabric for all-day comfort.', 40.00, 'assets/img/categories/clothing/blue-shirt.jpg', '2025-09-05 08:21:42'),
(56, 8, 2, 8, 'Brown Shoe', 'Durable brown shoes that combine style and comfort. Features quality craftsmanship and a timeless design.', 70.00, 'assets/img/categories/clothing/brown-shoe.jpg', '2025-09-05 08:21:42'),
(57, 9, 2, 9, 'Female Green Coat', 'A warm and stylish green coat for women. Perfect for cold weather while maintaining a fashionable look.', 90.00, 'assets/img/categories/clothing/female-green-coat.jpg', '2025-09-05 08:21:42'),
(58, 9, 2, 9, 'Female Green Hoodie', 'A comfortable green hoodie for casual wear. Made from soft material with a relaxed fit.', 85.00, 'assets/img/categories/clothing/female-green-woodie.jpg', '2025-09-05 08:21:42'),
(59, 9, 2, 9, 'Female Red Hoodie', 'A cozy red hoodie perfect for cooler days. Features a front pocket and adjustable hood.', 88.00, 'assets/img/categories/clothing/female-red-hoodie.jpg', '2025-09-05 08:21:42'),
(60, 9, 2, 9, 'Gray Sweat Pant', 'Comfortable gray sweatpants for lounging or exercise. Made from soft, breathable fabric.', 45.00, 'assets/img/categories/clothing/gray-swaet-pant.jpg', '2025-09-05 08:21:42'),
(61, 9, 2, 9, 'Gray T-shirt', 'A basic gray t-shirt made from quality materials. Versatile piece that pairs well with any outfit.', 35.00, 'assets/img/categories/clothing/gray-tshirt.jpg', '2025-09-05 08:21:42'),
(63, 1, 2, NULL, 'Black & Cream Slim Fit Suit', 'Black and cream slim fit suit made with elegance', 780.00, 'assets/img/categories/clothing/68c4ab0827bbc.jpg', '2025-09-12 23:21:44'),
(65, 1, 10, 1, 'Headphones', 'Electronic devices can also be a source of entertainment for you.', 145.00, 'assets/img/categories/electronics/68ea6f1248d07.jpg', '2025-10-11 14:52:02');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'super admin', 'Full access to all features'),
(2, 'admin', 'Manage platform settings and users'),
(3, 'partner', 'Partner business user'),
(4, 'agent', 'Lead handler/communication agent');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(50) NOT NULL,
  `value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_key`, `value`) VALUES
('items_per_page', '10'),
('maintenance_mode', '0'),
('registration_enabled', '1'),
('site_email', 'info@partnersmarket.com'),
('site_name', 'Partners Market'),
('site_phone', '+1-800-123-4567');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_at`, `updated_by`) VALUES
(1, 'site_name', 'Partners Market', 'The name of the website', '2025-09-20 14:32:58', NULL),
(2, 'site_email', 'info@partnersmarket.com', 'The main contact email for the site', '2025-09-20 14:32:58', NULL),
(3, 'site_phone', '+1-800-123-4567', 'The main contact phone for the site', '2025-09-20 14:32:58', NULL),
(4, 'registration_enabled', '1', 'Whether new partner registration is enabled', '2025-09-20 14:32:58', NULL),
(5, 'maintenance_mode', '0', 'Whether the site is in maintenance mode', '2025-09-20 14:32:58', NULL),
(6, 'items_per_page', '10', 'Default number of items to display per page in lists', '2025-09-20 14:32:58', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_type` enum('partners','agents') NOT NULL COMMENT 'Indicates table of user reference',
  `user_id` int(10) UNSIGNED NOT NULL COMMENT 'Reference user ID',
  `role_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_activity`
--
ALTER TABLE `admin_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `activity_type` (`activity_type`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `admin_login_attempts`
--
ALTER TABLE `admin_login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`),
  ADD KEY `attempt_time` (`attempt_time`);

--
-- Indexes for table `admin_roles`
--
ALTER TABLE `admin_roles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `role_id` (`role_id`);

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `agents`
--
ALTER TABLE `agents`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `agent_contacts`
--
ALTER TABLE `agent_contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `commissions`
--
ALTER TABLE `commissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `partner_id` (`partner_id`),
  ADD KEY `agent_id` (`agent_id`);

--
-- Indexes for table `commission_logs`
--
ALTER TABLE `commission_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `commission_id` (`commission_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `leads`
--
ALTER TABLE `leads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`),
  ADD KEY `attempt_time` (`attempt_time`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_logs`
--
ALTER TABLE `order_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `partners`
--
ALTER TABLE `partners`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `partner_activity`
--
ALTER TABLE `partner_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `partner_id` (`partner_id`),
  ADD KEY `activity_type` (`activity_type`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `partner_preferences`
--
ALTER TABLE `partner_preferences`
  ADD PRIMARY KEY (`partner_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`),
  ADD KEY `token` (`token`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_activity`
--
ALTER TABLE `admin_activity`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `admin_login_attempts`
--
ALTER TABLE `admin_login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `admin_roles`
--
ALTER TABLE `admin_roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `agents`
--
ALTER TABLE `agents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `agent_contacts`
--
ALTER TABLE `agent_contacts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `commissions`
--
ALTER TABLE `commissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `commission_logs`
--
ALTER TABLE `commission_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `order_logs`
--
ALTER TABLE `order_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `order_status_history`
--
ALTER TABLE `order_status_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `partners`
--
ALTER TABLE `partners`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `partner_activity`
--
ALTER TABLE `partner_activity`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=211;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `commissions`
--
ALTER TABLE `commissions`
  ADD CONSTRAINT `commissions_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `commissions_ibfk_2` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `commissions_ibfk_3` FOREIGN KEY (`agent_id`) REFERENCES `agents` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
