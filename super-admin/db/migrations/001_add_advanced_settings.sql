-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Aug 14, 2025 at 10:49 PM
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
-- Database: `strad`
--

-- --------------------------------------------------------

--
-- Table structure for table `general_settings`
--

CREATE TABLE `general_settings` (
  `website` varchar(255) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `timezone` varchar(50) DEFAULT 'UTC',
  `date_format` varchar(20) DEFAULT 'Y-m-d',
  `time_format` varchar(20) DEFAULT 'H:i:s',
  `items_per_page` int(11) DEFAULT 10,
  `maintenance_mode` tinyint(1) DEFAULT 0,
  `maintenance_message` text DEFAULT NULL,
  `default_language` varchar(10) DEFAULT 'en',
  `registration_enabled` tinyint(1) DEFAULT 1,
  `terms_conditions` text DEFAULT NULL,
  `privacy_policy` text DEFAULT NULL,
  `google_analytics_id` varchar(50) DEFAULT NULL,
  `facebook_pixel_id` varchar(50) DEFAULT NULL,
  `recaptcha_site_key` varchar(100) DEFAULT NULL,
  `recaptcha_secret_key` varchar(100) DEFAULT NULL,
  `currency` varchar(10) DEFAULT 'USD',
  `currency_symbol` varchar(5) DEFAULT '$',
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `invoice_prefix` varchar(10) DEFAULT 'INV-',
  `invoice_logo` varchar(255) DEFAULT NULL,
  `smtp_host` varchar(255) DEFAULT NULL,
  `smtp_port` int(11) DEFAULT NULL,
  `smtp_username` varchar(255) DEFAULT NULL,
  `smtp_password` varchar(255) DEFAULT NULL,
  `smtp_encryption` varchar(10) DEFAULT 'tls',
  `smtp_test_email` varchar(255) DEFAULT NULL,
  `contact_email` varchar(255) DEFAULT NULL,
  `contact_phone` varchar(50) DEFAULT NULL,
  `id` int(11) NOT NULL,
  `curr_session` varchar(30) DEFAULT NULL,
  `curr_term` varchar(30) DEFAULT NULL,
  `term_id` int(11) NOT NULL,
  `school_name` varchar(200) DEFAULT NULL,
  `days_opened` int(11) DEFAULT NULL,
  `user_accounts` varchar(22) DEFAULT NULL,
  `address` varchar(2255) DEFAULT NULL,
  `favicon` varchar(255) DEFAULT NULL,
  `email` varchar(225) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `general_settings`
--

INSERT INTO `general_settings` (`website`, `logo`, `timezone`, `date_format`, `time_format`, `items_per_page`, `maintenance_mode`, `maintenance_message`, `default_language`, `registration_enabled`, `terms_conditions`, `privacy_policy`, `google_analytics_id`, `facebook_pixel_id`, `recaptcha_site_key`, `recaptcha_secret_key`, `currency`, `currency_symbol`, `tax_rate`, `invoice_prefix`, `invoice_logo`, `smtp_host`, `smtp_port`, `smtp_username`, `smtp_password`, `smtp_encryption`, `smtp_test_email`, `contact_email`, `contact_phone`, `id`, `curr_session`, `curr_term`, `term_id`, `school_name`, `days_opened`, `user_accounts`, `address`, `favicon`, `email`) VALUES
(NULL, NULL, 'UTC', 'Y-m-d', 'H:i:s', 10, 0, NULL, 'en', 1, NULL, NULL, NULL, NULL, NULL, NULL, 'USD', '$', 0.00, 'INV-', NULL, NULL, NULL, NULL, NULL, 'tls', NULL, NULL, NULL, 1, '2024/2025', 'Second Term', 2, 'Grit Hall Academy', 106, 'Active', '9022 Suspendisse Rd. High Wycombe 9022 Suspendisse Rd. High Wycombe', NULL, 'grithallacademy@gmail.com');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `general_settings`
--
ALTER TABLE `general_settings`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `general_settings`
--
ALTER TABLE `general_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
