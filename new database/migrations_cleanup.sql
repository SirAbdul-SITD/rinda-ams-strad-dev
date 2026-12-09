-- Cleanup migration for super-admin feature completion.
-- Adds tables required by the rebuilt Administration, HR, and Messages modules.
-- Safe to run on an existing database; uses IF NOT EXISTS.

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------
-- Academic terms: start/end dates of each term, used by the
-- Academic Calendar to show "Week N of <term>".
-- `session` uses the same format as general_settings.curr_session
-- (e.g. '2024/2025'); `term_id` is 1, 2 or 3.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `academic_terms` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `session` VARCHAR(30) NOT NULL,
  `term_id` TINYINT(1) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_term_unique` (`session`, `term_id`),
  KEY `date_range` (`start_date`, `end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------
-- Hostel: rooms and member allocations
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hostel_rooms` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `hostel_id` INT(11) NOT NULL,
  `room_number` VARCHAR(20) NOT NULL,
  `capacity` INT(11) NOT NULL DEFAULT 1,
  `occupied` INT(11) NOT NULL DEFAULT 0,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `hostel_id` (`hostel_id`),
  UNIQUE KEY `hostel_room_unique` (`hostel_id`, `room_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hostel_members` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `student_id` INT(11) UNSIGNED NOT NULL,
  `hostel_id` INT(11) NOT NULL,
  `room_id` INT(11) DEFAULT NULL,
  `session` VARCHAR(20) NOT NULL,
  `term` INT(11) NOT NULL,
  `check_in` DATE DEFAULT NULL,
  `check_out` DATE DEFAULT NULL,
  `status` ENUM('active','checked_out') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  KEY `hostel_id` (`hostel_id`),
  KEY `room_id` (`room_id`),
  UNIQUE KEY `student_session_term_unique` (`student_id`, `session`, `term`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------
-- Transport: vehicles and drivers
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicles` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `plate_number` VARCHAR(20) NOT NULL,
  `model` VARCHAR(100) DEFAULT NULL,
  `capacity` INT(11) NOT NULL DEFAULT 0,
  `vehicle_type` ENUM('bus','van','car','other') NOT NULL DEFAULT 'bus',
  `driver_id` INT(11) DEFAULT NULL,
  `status` ENUM('active','maintenance','retired') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plate_number_unique` (`plate_number`),
  KEY `driver_id` (`driver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `drivers` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `license_no` VARCHAR(50) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `license_no_unique` (`license_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------
-- Meals: per-plan member tables for breakfast and lunch
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `breakfast_members` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `breakfast_id` INT(11) NOT NULL,
  `parent_id` INT(11) UNSIGNED DEFAULT NULL,
  `student_id` INT(11) UNSIGNED NOT NULL,
  `fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_date` DATE DEFAULT NULL,
  `session` VARCHAR(20) NOT NULL,
  `term` INT(11) NOT NULL,
  `status` ENUM('Paid','Unpaid') NOT NULL DEFAULT 'Unpaid',
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  KEY `breakfast_id` (`breakfast_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `lunch_members` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `lunch_id` INT(11) NOT NULL,
  `parent_id` INT(11) UNSIGNED DEFAULT NULL,
  `student_id` INT(11) UNSIGNED NOT NULL,
  `fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_date` DATE DEFAULT NULL,
  `session` VARCHAR(20) NOT NULL,
  `term` INT(11) NOT NULL,
  `status` ENUM('Paid','Unpaid') NOT NULL DEFAULT 'Unpaid',
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  KEY `lunch_id` (`lunch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `shuttle_members` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `route_id` INT(11) NOT NULL,
  `parent_id` INT(11) UNSIGNED DEFAULT NULL,
  `student_id` INT(11) UNSIGNED NOT NULL,
  `fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_date` DATE DEFAULT NULL,
  `session` VARCHAR(20) NOT NULL,
  `term` INT(11) NOT NULL,
  `status` ENUM('Paid','Unpaid') NOT NULL DEFAULT 'Unpaid',
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  KEY `route_id` (`route_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;
