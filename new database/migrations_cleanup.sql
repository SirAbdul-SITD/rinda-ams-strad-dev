-- Cleanup migration for super-admin feature completion.
-- Adds tables required by the rebuilt Administration, HR, and Messages modules.
-- Safe to run on an existing database; uses IF NOT EXISTS.
-- This file deletes NO rows and drops no table: it only adds what is missing.
-- The few clean-up steps that delete rows are in "optional_cleanup.sql",
-- which is never run automatically.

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


-- ---------------------------------------------------------------------------
-- Columns the application code writes to but older databases lack.
-- Each ALTER only runs when the column is missing, so this is safe to re-run
-- on MySQL 5.7/8 and MariaDB (neither needs ADD COLUMN IF NOT EXISTS).
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS rinda_add_column;
DELIMITER //
CREATE PROCEDURE rinda_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN def TEXT)
BEGIN
  IF EXISTS (SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tbl)
     AND NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tbl AND COLUMN_NAME = col) THEN
    SET @rinda_sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', def);
    PREPARE rinda_stmt FROM @rinda_sql;
    EXECUTE rinda_stmt;
    DEALLOCATE PREPARE rinda_stmt;
  END IF;
END //
DELIMITER ;

-- Academics > Parents: Add Parent collects a city.
CALL rinda_add_column('parents', 'city', 'VARCHAR(255) DEFAULT NULL AFTER `state`');

-- Administration > Expenses: listed and filtered by session and term.
CALL rinda_add_column('expenses', 'session', 'VARCHAR(30) DEFAULT NULL AFTER `amount`');
CALL rinda_add_column('expenses', 'term', 'TINYINT(1) DEFAULT NULL AFTER `session`');

-- Administration > Notice Board: which groups to notify and on which channels.
CALL rinda_add_column('notices', 'notify_parents', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL rinda_add_column('notices', 'notify_parents_email', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL rinda_add_column('notices', 'notify_parents_whatsapp', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL rinda_add_column('notices', 'notify_parents_sms', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL rinda_add_column('notices', 'notify_staff', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL rinda_add_column('notices', 'notify_staff_email', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL rinda_add_column('notices', 'notify_staff_whatsapp', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL rinda_add_column('notices', 'notify_staff_sms', 'TINYINT(1) NOT NULL DEFAULT 0');

-- Administration > Lunch: record when a payment was made (breakfast already has this).
CALL rinda_add_column('lunch_members', 'payment_date', 'DATE DEFAULT NULL AFTER `paid_amount`');

-- HR > Message Center: messages from the school to staff. Kept apart from
-- `messages`, which is the parent/staff live-chat table with other columns.
CREATE TABLE IF NOT EXISTS `staff_messages` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `staff_id` INT(11) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `email_sent` TINYINT(1) NOT NULL DEFAULT 0,
  `email_attempted` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `staff_id` (`staff_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- HR > Attendance: hours worked, shown in the attendance table.
CALL rinda_add_column('staffs_attendance', 'working_hours', 'DECIMAL(5,2) DEFAULT NULL AFTER `check_out`');

-- HR > Payroll: recurring allowances/deductions per staff member, summed by
-- Generate Payroll and itemised on the payslip.
CREATE TABLE IF NOT EXISTS `allowances` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `deductions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `staff_allowances` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `staff_id` INT(11) NOT NULL,
  `allowance_id` INT(11) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `staff_id` (`staff_id`),
  KEY `allowance_id` (`allowance_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `staff_deductions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `staff_id` INT(11) NOT NULL,
  `deduction_id` INT(11) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `staff_id` (`staff_id`),
  KEY `deduction_id` (`deduction_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------------
-- Columns a form treats as optional but the table requires.
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS rinda_modify_column;
DELIMITER //
CREATE PROCEDURE rinda_modify_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN def TEXT)
BEGIN
  IF EXISTS (SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tbl AND COLUMN_NAME = col) THEN
    -- Strict mode for this one step (the server puts its own mode back when the
    -- step ends). An existing value that does not fit the new definition then
    -- stops the step with an error and the table stays as it was. A server that
    -- is not in strict mode would otherwise cut or blank the value quietly.
    SET SESSION sql_mode = CONCAT_WS(',', NULLIF(@@SESSION.sql_mode, ''), 'STRICT_ALL_TABLES');
    SET @rinda_sql = CONCAT('ALTER TABLE `', tbl, '` MODIFY COLUMN `', col, '` ', def);
    PREPARE rinda_stmt FROM @rinda_sql;
    EXECUTE rinda_stmt;
    DEALLOCATE PREPARE rinda_stmt;
  END IF;
END //
DELIMITER ;

-- E-Learning > Audio: Course is optional on the upload form.
CALL rinda_modify_column('lms_audio', 'course_id', 'INT(11) DEFAULT NULL');

-- E-Learning: schools on the first version have the original `files` table
-- (title = stored file name, extension, added_by name, permission 1 = private /
-- 2 = public, type = the upload's MIME type, file saved in .../upload/). Bring it
-- up to the current layout. Nothing is dropped: the old columns stay, they just get
-- defaults so new uploads (which don't fill them) are accepted.
DROP PROCEDURE IF EXISTS rinda_upgrade_old_files;
DELIMITER //
CREATE PROCEDURE rinda_upgrade_old_files()
BEGIN
  IF EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'files' AND COLUMN_NAME = 'extension')
     AND NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'files' AND COLUMN_NAME = 'file_name') THEN
    ALTER TABLE files
      MODIFY `extension` VARCHAR(10) NOT NULL DEFAULT '',
      MODIFY `students` VARCHAR(22) NOT NULL DEFAULT '',
      MODIFY `file` VARCHAR(225) NOT NULL DEFAULT '',
      MODIFY `permission` VARCHAR(10) NOT NULL DEFAULT 'private',
      MODIFY `type` VARCHAR(50) NOT NULL DEFAULT 'other',
      MODIFY `class` VARCHAR(100) DEFAULT NULL,
      MODIFY `subject` VARCHAR(255) DEFAULT NULL,
      ADD COLUMN `file_name` VARCHAR(255) NOT NULL DEFAULT '',
      ADD COLUMN `file_path` TEXT NULL,
      ADD COLUMN `size` BIGINT NULL,
      ADD COLUMN `uploaded_by` INT NULL,
      ADD COLUMN `uploaded_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
      ADD COLUMN `audience` ENUM('management','teachers','parents') NULL DEFAULT NULL;
    UPDATE files SET
      file_name = title,
      file_path = IF(`file` <> '', `file`, title),
      uploaded_at = COALESCE(`date`, uploaded_at),
      audience = IF(permission = '2', 'teachers', 'management'),
      permission = IF(permission = '2', 'public', 'private');
  END IF;
END //
DELIMITER ;
CALL rinda_upgrade_old_files();
DROP PROCEDURE rinda_upgrade_old_files;
-- Any `type` that isn't one of the library's kinds (e.g. a MIME type such as
-- image/png from the first version) is turned into its kind before the column
-- becomes a list of kinds further down.
UPDATE files SET type = CASE
    WHEN type IN ('image','video','audio','document','link','note','other') THEN type
    WHEN type LIKE 'image/%' THEN 'image'
    WHEN type LIKE 'video/%' THEN 'video'
    WHEN type LIKE 'audio/%' THEN 'audio'
    WHEN type IS NULL OR type = '' THEN 'other'
    ELSE 'document' END
  WHERE type IS NULL OR type NOT IN ('image','video','audio','document','link','note','other');

-- E-Learning > Upload: which class/subject a file is for, and who may see it.
CALL rinda_add_column('files', 'class', 'VARCHAR(100) DEFAULT NULL');
CALL rinda_add_column('files', 'subject', 'VARCHAR(255) DEFAULT NULL');
CALL rinda_add_column('files', 'for_teachers', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL rinda_add_column('files', 'for_parents', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL rinda_add_column('files', 'for_students', 'TINYINT(1) NOT NULL DEFAULT 0');

-- Administration > Breakfast/Lunch/Shuttle/IEP/Shadow/Islamiyyah: enrolling a
-- student creates an unpaid membership, so payment fields start empty.
CALL rinda_modify_column('breakfast_members', 'paid_amount', 'DOUBLE NOT NULL DEFAULT 0');
CALL rinda_modify_column('breakfast_members', 'payment_date', 'DATE DEFAULT NULL');
CALL rinda_modify_column('breakfast_members', 'parent_id', 'INT(11) DEFAULT NULL');
CALL rinda_modify_column('lunch_members', 'paid_amount', 'DOUBLE NOT NULL DEFAULT 0');
CALL rinda_modify_column('lunch_members', 'updated_on', 'DATE DEFAULT NULL');
CALL rinda_modify_column('lunch_members', 'parent_id', 'INT(11) DEFAULT NULL');
CALL rinda_modify_column('shuttle_members', 'paid_amount', 'DOUBLE NOT NULL DEFAULT 0');
CALL rinda_modify_column('shuttle_members', 'payment_date', 'DATE DEFAULT NULL');
CALL rinda_modify_column('shuttle_members', 'parent_id', 'INT(11) DEFAULT NULL');
CALL rinda_modify_column('iep_members', 'paid_amount', 'DOUBLE NOT NULL DEFAULT 0');
CALL rinda_modify_column('iep_members', 'payment_date', 'DATE DEFAULT NULL');
CALL rinda_modify_column('iep_members', 'duration', 'VARCHAR(225) DEFAULT NULL');
CALL rinda_modify_column('iep_members', 'parent_id', 'INT(11) DEFAULT NULL');
CALL rinda_modify_column('shadow_members', 'paid_amount', 'DOUBLE NOT NULL DEFAULT 0');
CALL rinda_modify_column('shadow_members', 'payment_date', 'DATE DEFAULT NULL');
CALL rinda_modify_column('shadow_members', 'duration', 'VARCHAR(225) DEFAULT NULL');
CALL rinda_modify_column('shadow_members', 'parent_id', 'INT(11) DEFAULT NULL');
CALL rinda_modify_column('islamiyyah_members', 'paid_amount', 'DOUBLE NOT NULL DEFAULT 0');
CALL rinda_modify_column('islamiyyah_members', 'payment_date', 'DATE DEFAULT NULL');
CALL rinda_modify_column('islamiyyah_members', 'parent_id', 'INT(11) DEFAULT NULL');

-- ---------------------------------------------------------------------------
-- Tables whose `id` was exported without AUTO_INCREMENT (and sometimes without
-- a primary key), so adding a row fails. Only runs when the id is not
-- auto-incrementing yet; existing ids are kept (a row whose id is 0 included).
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS rinda_auto_increment_id;
DELIMITER //
CREATE PROCEDURE rinda_auto_increment_id(IN tbl VARCHAR(64))
BEGIN
  IF EXISTS (SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tbl AND COLUMN_NAME = 'id'
               AND EXTRA NOT LIKE '%auto_increment%') THEN
    -- A row whose id is 0 keeps its id. Without NO_AUTO_VALUE_ON_ZERO the server
    -- would give that row a new number while it adds the auto-numbering. The
    -- server puts its own mode back when this step ends.
    SET SESSION sql_mode = CONCAT_WS(',', NULLIF(@@SESSION.sql_mode, ''), 'NO_AUTO_VALUE_ON_ZERO');
    IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tbl AND CONSTRAINT_TYPE = 'PRIMARY KEY') THEN
      SET @rinda_sql = CONCAT('ALTER TABLE `', tbl, '` ADD PRIMARY KEY (`id`)');
      PREPARE rinda_stmt FROM @rinda_sql;
      EXECUTE rinda_stmt;
      DEALLOCATE PREPARE rinda_stmt;
    END IF;
    SET @rinda_sql = CONCAT('ALTER TABLE `', tbl, '` MODIFY COLUMN `id` INT(11) NOT NULL AUTO_INCREMENT');
    PREPARE rinda_stmt FROM @rinda_sql;
    EXECUTE rinda_stmt;
    DEALLOCATE PREPARE rinda_stmt;
  END IF;
END //
DELIMITER ;

-- Administration > Fees: Add Fee inserts without an id.
CALL rinda_auto_increment_id('compulsory_fees');
-- Academics > Student Groups: add, edit and delete groups.
CALL rinda_auto_increment_id('groups');
CALL rinda_modify_column('groups', 'create_datetime', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_auto_increment_id('invoices');
-- Schools on the first version: these tables were made without an automatic id
-- (and without a primary key), so adding a row (an expense, a calendar event,
-- attendance, an assignment...) was refused. Existing ids are kept.
CALL rinda_auto_increment_id('academic_calendar');
CALL rinda_auto_increment_id('calendar_events');
CALL rinda_auto_increment_id('expenses');
CALL rinda_auto_increment_id('attendance');
CALL rinda_auto_increment_id('assignments');
CALL rinda_auto_increment_id('curriculum_plans');
CALL rinda_auto_increment_id('curriculum_contents');
CALL rinda_auto_increment_id('ai_chat_history');
CALL rinda_auto_increment_id('audio');
CALL rinda_auto_increment_id('audio_stats');

-- HR > Departments / Designations: an unused `name` column was required, so
-- adding a department or designation failed.
CALL rinda_modify_column('departments', 'name', "VARCHAR(255) NOT NULL DEFAULT ''");
CALL rinda_modify_column('designations', 'name', "VARCHAR(255) NOT NULL DEFAULT ''");
-- Staff > course materials: the upload form saves a description.
CALL rinda_add_column('materials', 'description', 'TEXT DEFAULT NULL');

-- Academics > Promote Students: each promotion run is a batch; every change
-- to a student is logged so the latest batch can be undone.
CREATE TABLE IF NOT EXISTS `student_promotion_batches` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `mode` VARCHAR(20) NOT NULL,
  `session` VARCHAR(30) DEFAULT NULL,
  `summary` TEXT,
  `students_moved` INT(11) NOT NULL DEFAULT 0,
  `created_by` INT(11) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `undone_at` DATETIME DEFAULT NULL,
  `undone_by` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `student_promotion_log` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `batch_id` INT(11) NOT NULL,
  `student_id` INT(11) NOT NULL,
  `field` VARCHAR(20) NOT NULL,
  `old_class_id` INT(11) DEFAULT NULL,
  `new_class_id` INT(11) DEFAULT NULL,
  `old_status` INT(11) DEFAULT NULL,
  `new_status` INT(11) DEFAULT NULL,
  `old_multi` INT(11) DEFAULT NULL,
  `new_multi` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `batch` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Where each class was last promoted to, so next year's mapping is prefilled.
CREATE TABLE IF NOT EXISTS `class_promotion_map` (
  `class_id` INT(11) NOT NULL,
  `target` VARCHAR(20) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Settings > Permissions: the staff portal login checks staffs.privilege
-- (3 = may sign in to the staff portal). Existing staff keep access.
CALL rinda_add_column('staffs', 'privilege', 'INT(11) NOT NULL DEFAULT 3');
-- Settings > School: days the school was closed this term (report cards).
CALL rinda_add_column('general_settings', 'days_closed', 'INT(11) DEFAULT NULL');
-- Settings > School & Term: the same two numbers kept per term, so the report
-- cards of an earlier term show that term's own days.
CALL rinda_add_column('academic_terms', 'days_opened', 'INT(11) DEFAULT NULL');
CALL rinda_add_column('academic_terms', 'days_closed', 'INT(11) DEFAULT NULL');

-- Settings > Payments & links: details that used to be typed into emails
-- and pages. Filled with the values in use before, so nothing changes until
-- the school edits them.
CALL rinda_add_column('general_settings', 'bank_name', 'VARCHAR(100) DEFAULT NULL');
CALL rinda_add_column('general_settings', 'bank_account_name', 'VARCHAR(200) DEFAULT NULL');
CALL rinda_add_column('general_settings', 'bank_account_number', 'VARCHAR(30) DEFAULT NULL');
CALL rinda_add_column('general_settings', 'site_url', 'VARCHAR(255) DEFAULT NULL');
CALL rinda_add_column('general_settings', 'parent_portal_url', 'VARCHAR(255) DEFAULT NULL');
CALL rinda_add_column('general_settings', 'application_portal_url', 'VARCHAR(255) DEFAULT NULL');
CALL rinda_add_column('general_settings', 'mail_from_email', 'VARCHAR(255) DEFAULT NULL');
CALL rinda_add_column('general_settings', 'notify_emails', 'VARCHAR(1000) DEFAULT NULL');
-- Settings > Email design
CALL rinda_add_column('general_settings', 'email_design', 'VARCHAR(20) DEFAULT NULL');
CALL rinda_add_column('general_settings', 'email_accent', 'VARCHAR(7) DEFAULT NULL');
CALL rinda_add_column('general_settings', 'email_footer', 'VARCHAR(300) DEFAULT NULL');
-- Settings > School & Term > Application fee: JSON {"default": 15000, "3": 5000}
CALL rinda_add_column('general_settings', 'application_fees', 'VARCHAR(1000) DEFAULT NULL');
-- The values below belong to ONE school (the first school to use the system,
-- whose details were written into the code before Settings had these fields).
-- They are filled in for that school only, recognised by its saved name, so
-- nothing changes there. Every other school keeps these fields empty until it
-- fills them in under Settings > School & Term: one school's bank account or
-- web addresses must never appear on another school's invoices and emails.
-- (includes/school-info.php follows the same rule when it reads the settings.)
UPDATE general_settings SET
  bank_name = COALESCE(NULLIF(bank_name, ''), 'Jaiz Bank'),
  bank_account_name = COALESCE(NULLIF(bank_account_name, ''), 'Grithall Academy Ltd'),
  bank_account_number = COALESCE(NULLIF(bank_account_number, ''), '0003166996'),
  site_url = COALESCE(NULLIF(site_url, ''), 'https://grithallacademy.com.ng'),
  parent_portal_url = COALESCE(NULLIF(parent_portal_url, ''), 'https://parent.strad.africa'),
  application_portal_url = COALESCE(NULLIF(application_portal_url, ''), 'https://application.strad.africa'),
  mail_from_email = COALESCE(NULLIF(mail_from_email, ''), 'noreply@strad.africa'),
  notify_emails = COALESCE(NULLIF(notify_emails, ''), email)
  WHERE REPLACE(REPLACE(REPLACE(LOWER(school_name), ' ', ''), '-', ''), '.', '') LIKE '%grithall%';
-- Every other school: notices about new applications go to the school's own
-- email address until it chooses others (empty field only; never the address
-- above).
UPDATE general_settings SET notify_emails = email
  WHERE (notify_emails IS NULL OR notify_emails = '')
    AND email IS NOT NULL AND TRIM(email) <> ''
    AND LOWER(TRIM(email)) <> 'grithallacademy@gmail.com';

-- Administration > Academic Calendar: the event form offers an "Online
-- Event" type and can post an event to the notice board. Older databases
-- lack the columns for these, and the type list never included 'online',
-- so saving such an event failed.
CALL rinda_add_column('academic_calendar', 'subject', 'VARCHAR(255) DEFAULT NULL');
CALL rinda_add_column('academic_calendar', 'is_online', 'TINYINT(1) DEFAULT 0');
CALL rinda_add_column('academic_calendar', 'meeting_link', 'VARCHAR(255) DEFAULT NULL');
CALL rinda_add_column('academic_calendar', 'is_notice', 'TINYINT(1) DEFAULT 0');
CALL rinda_modify_column('academic_calendar', 'event_type', "ENUM('class','exam','holiday','meeting','online','other') NOT NULL DEFAULT 'other'");
CALL rinda_add_column('notices', 'subject', 'VARCHAR(255) DEFAULT NULL');
CALL rinda_add_column('notices', 'event_id', 'INT(11) DEFAULT NULL');
CALL rinda_add_column('notices', 'students', 'TINYINT(1) DEFAULT 0');
CALL rinda_add_column('notices', 'staffs', 'TINYINT(1) DEFAULT 0');
CALL rinda_add_column('notices', 'parents', 'TINYINT(1) DEFAULT 0');

-- HR > Attendance offers a "Half Day" status, which the status list did
-- not allow, so saving it failed.
CALL rinda_modify_column('staffs_attendance', 'status', "ENUM('present','absent','late','half-day') NOT NULL");

-- Messages > Support Tickets: parents open tickets in the parent portal
-- (Help & Support) and the school answers them in super-admin. The pages also
-- create these tables on first use.
CREATE TABLE IF NOT EXISTS support_tickets (
  id INT NOT NULL AUTO_INCREMENT,
  requester_type ENUM('parent','staff') NOT NULL DEFAULT 'parent',
  requester_id INT NOT NULL,
  subject VARCHAR(160) NOT NULL,
  category VARCHAR(30) NOT NULL DEFAULT 'general',
  priority ENUM('low','normal','high') NOT NULL DEFAULT 'normal',
  status ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  last_reply_by ENUM('requester','school') NOT NULL DEFAULT 'requester',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_requester (requester_type, requester_id),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS support_ticket_replies (
  id INT NOT NULL AUTO_INCREMENT,
  ticket_id INT NOT NULL,
  author_type ENUM('parent','staff','school') NOT NULL,
  author_id INT NOT NULL,
  author_name VARCHAR(160) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ticket (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Settings > Grading: report-card grade bands and how many of the best C.A.
-- scores count. Seeded with the bands the report cards always used.
CREATE TABLE IF NOT EXISTS grading_scale (
  id INT NOT NULL AUTO_INCREMENT,
  min_score DECIMAL(6,2) NOT NULL,
  max_score DECIMAL(6,2) NOT NULL,
  grade VARCHAR(10) NOT NULL,
  remark VARCHAR(60) NOT NULL DEFAULT '',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO grading_scale (min_score, max_score, grade, remark)
SELECT * FROM (
  SELECT 90 AS a, 100 AS b, 'A+' AS c, 'Excellent' AS d UNION ALL
  SELECT 80, 89, 'A-', 'Very Good' UNION ALL
  SELECT 70, 79, 'B+', 'Good Show' UNION ALL
  SELECT 60, 69, 'B-', 'Good' UNION ALL
  SELECT 50, 59, 'C', 'Pass' UNION ALL
  SELECT 41, 49, 'D', 'Fair' UNION ALL
  SELECT 0, 40, 'E', 'Retake'
) defaults
WHERE NOT EXISTS (SELECT 1 FROM grading_scale);

CALL rinda_add_column('general_settings', 'ca_best_count', 'TINYINT UNSIGNED NOT NULL DEFAULT 4');

-- Academics > Timetable: the school day's periods and each class's week.
CREATE TABLE IF NOT EXISTS timetable_periods (
  id INT NOT NULL AUTO_INCREMENT,
  label VARCHAR(40) NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  is_break TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS timetable_entries (
  id INT NOT NULL AUTO_INCREMENT,
  class_id INT NOT NULL,
  day TINYINT NOT NULL,
  period_id INT NOT NULL,
  subject_id INT NULL,
  teacher_id INT NULL,
  note VARCHAR(60) NULL,
  updated_by INT NULL,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_slot (class_id, day, period_id),
  KEY idx_teacher (teacher_id, day, period_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Settings > Activity Log: sign-ins and changes in every portal (kept a year).
CREATE TABLE IF NOT EXISTS activity_log (
  id BIGINT NOT NULL AUTO_INCREMENT,
  portal VARCHAR(20) NOT NULL,
  user_id INT NULL,
  user_name VARCHAR(160) NULL,
  action VARCHAR(40) NOT NULL,
  page VARCHAR(255) NOT NULL DEFAULT '',
  summary VARCHAR(1000) NULL,
  status SMALLINT NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_created (created_at),
  KEY idx_user (portal, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- HR > Payroll (rebuilt): settings for pension / NHF / PAYE / penalties /
-- working hours / fingerprint device, staff loans and salary advances repaid
-- through payroll, and the extra columns payslips, remittance schedules and
-- leave decisions use. The app also creates these on first use.
CREATE TABLE IF NOT EXISTS `hr_settings` (
  `name` VARCHAR(60) NOT NULL,
  `value` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `staff_loans` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `staff_id` INT(11) NOT NULL,
  `kind` ENUM('loan','advance') NOT NULL DEFAULT 'loan',
  `amount` DECIMAL(12,2) NOT NULL,
  `monthly` DECIMAL(12,2) NOT NULL,
  `start_month` DATE NOT NULL,
  `note` VARCHAR(255) NULL,
  `status` ENUM('active','closed') NOT NULL DEFAULT 'active',
  `created_by` INT(11) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_staff` (`staff_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `staff_loan_repayments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `loan_id` INT(11) NOT NULL,
  `payroll_id` INT(11) NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `paid_on` DATE NOT NULL,
  `note` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_loan` (`loan_id`),
  KEY `idx_payroll` (`payroll_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CALL rinda_add_column('allowances', 'pensionable', 'TINYINT(1) NOT NULL DEFAULT 0');
CALL rinda_add_column('allowances', 'taxable', 'TINYINT(1) NOT NULL DEFAULT 1');
CALL rinda_add_column('payroll', 'employer_pension', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
CALL rinda_add_column('payroll', 'notes', 'VARCHAR(500) NULL');
CALL rinda_add_column('penalties', 'payroll_id', 'INT(11) NULL');
CALL rinda_add_column('staffs', 'pension_pfa', 'VARCHAR(120) NULL');
CALL rinda_add_column('staffs', 'pension_pin', 'VARCHAR(40) NULL');
CALL rinda_add_column('staffs', 'tax_id', 'VARCHAR(40) NULL');
CALL rinda_add_column('staffs', 'annual_rent', 'DECIMAL(12,2) NULL');

-- HR > Leave: requests have a first and last day and a count of working days;
-- approve / reject records who decided, when and why.
CALL rinda_add_column('leave_applications', 'days', 'INT(11) NULL');
CALL rinda_add_column('leave_applications', 'decided_by', 'INT(11) NULL');
CALL rinda_add_column('leave_applications', 'decided_at', 'DATETIME NULL');
CALL rinda_add_column('leave_applications', 'decision_note', 'VARCHAR(500) NULL');

-- E-Learning: one "who can see this" choice per file (management / teachers / parents of the file's class).
-- Old rows keep what they had: offered to parents -> parents, everything else -> teachers.
CALL rinda_add_column('files', 'audience', "ENUM('management','teachers','parents') NULL DEFAULT NULL");
CALL rinda_add_column('files', 'uploader_type', 'VARCHAR(20) NULL DEFAULT NULL');
UPDATE files SET audience = IF(for_parents = 1, 'parents', 'teachers') WHERE audience IS NULL;

-- E-Learning: one Materials library. Audio, Documents, Videos and Notes used to
-- live in their own tables; they are copied into `files` once (legacy_src +
-- legacy_id stop a second copy). Links and written notes are kinds of material.
CALL rinda_add_column('files', 'description', 'TEXT NULL');
CALL rinda_add_column('files', 'content', 'MEDIUMTEXT NULL');
CALL rinda_add_column('files', 'topic', 'VARCHAR(255) NULL');
CALL rinda_add_column('files', 'term', 'TINYINT NULL');
CALL rinda_add_column('files', 'week', 'TINYINT NULL');
CALL rinda_add_column('files', 'legacy_src', 'VARCHAR(20) NULL');
CALL rinda_add_column('files', 'legacy_id', 'INT NULL');
ALTER TABLE files MODIFY type ENUM('image','video','audio','document','link','note','other') DEFAULT 'other';
-- Unique key added only when missing (MySQL has no ADD UNIQUE KEY IF NOT EXISTS).
DROP PROCEDURE IF EXISTS rinda_add_files_uq_legacy;
DELIMITER //
CREATE PROCEDURE rinda_add_files_uq_legacy()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'files' AND INDEX_NAME = 'uq_legacy') THEN
    ALTER TABLE files ADD UNIQUE KEY uq_legacy (legacy_src, legacy_id);
  END IF;
END //
DELIMITER ;
CALL rinda_add_files_uq_legacy();
DROP PROCEDURE rinda_add_files_uq_legacy;
-- Copy the old E-learning tables into the library once. Each copy runs only where
-- its table still exists (schools may have archived them in Settings > Database update).
DROP PROCEDURE IF EXISTS rinda_run_if_table;
DELIMITER //
CREATE PROCEDURE rinda_run_if_table(IN tbl VARCHAR(64), IN q MEDIUMTEXT)
BEGIN
  IF EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tbl) THEN
    SET @rinda_sql = q;
    PREPARE rinda_stmt FROM @rinda_sql;
    EXECUTE rinda_stmt;
    DEALLOCATE PREPARE rinda_stmt;
  END IF;
END //
DROP PROCEDURE IF EXISTS rinda_run_if_column //
CREATE PROCEDURE rinda_run_if_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN q MEDIUMTEXT)
BEGIN
  IF EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tbl AND COLUMN_NAME = col) THEN
    SET @rinda_sql = q;
    PREPARE rinda_stmt FROM @rinda_sql;
    EXECUTE rinda_stmt;
    DEALLOCATE PREPARE rinda_stmt;
  END IF;
END //
DELIMITER ;
CALL rinda_run_if_table('lms_audio', 'INSERT IGNORE INTO files (title, file_name, file_path, type, size, folder, uploader_type, permission, subject, topic, audience,
    for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
SELECT a.title, SUBSTRING_INDEX(a.file_path, ''/'', -1), a.file_path, ''audio'', a.size, a.folder_id, ''super-admin'',
    IF(a.status = ''published'', ''public'', ''private''), NULLIF(a.subject, ''''), NULLIF(a.topic, ''''),
    IF(a.status = ''published'', ''teachers'', ''management''), IF(a.status = ''published'', 1, 0), 0, 0,
    COALESCE(a.created_at, NOW()), ''lms_audio'', a.id
FROM lms_audio a');
CALL rinda_run_if_table('lms_documents', 'INSERT IGNORE INTO files (title, file_name, file_path, type, size, folder, uploaded_by, uploader_type, permission, class, subject,
    audience, for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
SELECT d.title, d.file_name, d.file_path,
    IF(LOWER(SUBSTRING_INDEX(d.file_name, ''.'', -1)) IN (''jpg'',''jpeg'',''png'',''gif'',''webp'',''bmp''), ''image'', ''document''),
    d.file_size, d.folder_id, d.added_by, ''super-admin'', ''public'', NULLIF(d.class, ''''), NULLIF(d.subject, ''''),
    ''teachers'', 1, 0, 0, COALESCE(d.date, NOW()), ''lms_documents'', d.id
FROM lms_documents d');
CALL rinda_run_if_column('videos', 'youtube_url', 'INSERT IGNORE INTO files (title, file_name, file_path, type, folder, uploader_type, permission, class, subject, description,
    audience, for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
SELECT v.title, v.title, v.youtube_url, IF(v.youtube_url REGEXP ''^https?://'', ''link'', ''video''), v.folder_id, ''super-admin'',
    IF(v.status = ''published'', ''public'', ''private''), NULLIF(v.class, ''''), NULLIF(v.subject, ''''), NULLIF(v.description, ''''),
    IF(v.status = ''published'', ''teachers'', ''management''), IF(v.status = ''published'', 1, 0), 0, 0,
    COALESCE(v.created_at, NOW()), ''videos'', v.id
FROM videos v
WHERE v.youtube_url <> '''' AND NOT EXISTS (SELECT 1 FROM files f WHERE f.file_path = v.youtube_url AND f.legacy_src IS NULL)');
CALL rinda_run_if_table('lms_notes', 'INSERT IGNORE INTO files (title, file_name, file_path, type, uploaded_by, uploader_type, permission, topic, content,
    audience, for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
SELECT n.title, n.title, '''', ''note'', n.created_by, ''super-admin'', ''public'', NULLIF(NULLIF(n.folder, ''''), ''General''), n.content,
    ''teachers'', 1, 0, 0, COALESCE(n.created_at, NOW()), ''lms_notes'', n.id
FROM lms_notes n');
-- Staff portal Assessments > Materials kept its own table (teachers only); copied once.
CALL rinda_run_if_table('materials', 'INSERT IGNORE INTO files (title, file_name, file_path, type, uploaded_by, uploader_type, permission, class, subject, description,
    audience, for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
SELECT m.title, m.file_path, m.file_path,
    CASE WHEN LOWER(SUBSTRING_INDEX(m.file_path, ''.'', -1)) IN (''jpg'',''jpeg'',''png'',''gif'',''webp'',''bmp'') THEN ''image''
         WHEN LOWER(SUBSTRING_INDEX(m.file_path, ''.'', -1)) IN (''mp4'',''avi'',''mov'',''webm'',''mkv'') THEN ''video''
         WHEN LOWER(SUBSTRING_INDEX(m.file_path, ''.'', -1)) IN (''mp3'',''wav'',''ogg'',''m4a'') THEN ''audio''
         ELSE ''document'' END,
    m.uploaded_by, ''staff'', ''public'', c.class, TRIM(s.subject), NULLIF(m.description, ''''),
    ''teachers'', 1, 0, 0, COALESCE(m.uploaded_at, NOW()), ''materials'', m.id
FROM materials m LEFT JOIN classes c ON c.id = m.class_id LEFT JOIN subjects s ON s.id = m.subject_id');
-- First-version videos table (title = stored name, extension, no link): copied by file name.
CALL rinda_run_if_column('videos', 'extension', 'INSERT IGNORE INTO files (title, file_name, file_path, type, uploader_type, permission, class, subject,
    audience, for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
SELECT v.title, CONCAT(v.title, IF(v.extension <> '''', CONCAT(''.'', v.extension), '''')), CONCAT(''videos/'', v.title, IF(v.extension <> '''', CONCAT(''.'', v.extension), '''')),
    ''video'', ''super-admin'', ''public'', NULLIF(v.class, ''''), NULLIF(v.subject, ''''),
    ''teachers'', 1, 0, 0, COALESCE(v.date, NOW()), ''videos'', v.id
FROM videos v');
DROP PROCEDURE rinda_run_if_table;
DROP PROCEDURE rinda_run_if_column;
UPDATE files f JOIN folders d ON d.id = f.folder SET f.topic = d.name WHERE (f.topic IS NULL OR f.topic = '');
UPDATE files SET type = 'link' WHERE type IN ('video', 'other') AND file_path REGEXP '^https?://';

-- E-Learning > Assignments: session/term, optional C.A. column and attachment
-- name on each assignment; one marking row per pupil.
CALL rinda_add_column('assignments', 'session', 'VARCHAR(16) NULL');
CALL rinda_add_column('assignments', 'term', 'INT NULL');
CALL rinda_add_column('assignments', 'ca_assessment_id', 'INT NULL');
CALL rinda_add_column('assignments', 'attachment_name', 'VARCHAR(255) NULL');
CALL rinda_add_column('assignments', 'notified_at', 'DATETIME NULL');
CREATE TABLE IF NOT EXISTS assignment_scores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT NOT NULL,
  student_id INT NOT NULL,
  status ENUM('done','late','missing','excused') NULL,
  score DECIMAL(6,2) NULL,
  comment VARCHAR(500) NULL,
  marked_by INT NULL,
  marked_at DATETIME NULL,
  UNIQUE KEY uq_asg_student (assignment_id, student_id),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Homework a parent handed in online: one file (and note) per pupil.
CREATE TABLE IF NOT EXISTS assignment_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT NOT NULL,
  student_id INT NOT NULL,
  parent_id INT NULL,
  file_path VARCHAR(255) NOT NULL,
  file_name VARCHAR(255) NULL,
  note VARCHAR(500) NULL,
  submitted_at DATETIME NOT NULL,
  UNIQUE KEY uq_asg_sub (assignment_id, student_id),
  KEY idx_sub_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Messages: every message sent (management compose page and Message Parent),
-- and the parent portal inbox (one row per parent per message).
CREATE TABLE IF NOT EXISTS message_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sender_type VARCHAR(20) NOT NULL,
  sender_id INT NULL,
  sender_name VARCHAR(150) NULL,
  audience VARCHAR(20) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  body TEXT NOT NULL,
  channels VARCHAR(60) NULL,
  recipients INT NOT NULL DEFAULT 0,
  emailed INT NOT NULL DEFAULT 0,
  email_failed INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS parent_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NOT NULL,
  log_id INT NULL,
  subject VARCHAR(255) NOT NULL,
  body TEXT NOT NULL,
  sender_name VARCHAR(150) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  KEY idx_parent (parent_id, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CALL rinda_add_column('message_log', 'sms_sent', 'INT NOT NULL DEFAULT 0');
CALL rinda_add_column('message_log', 'sms_failed', 'INT NOT NULL DEFAULT 0');
CALL rinda_add_column('message_log', 'sms_cost', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
CALL rinda_add_column('message_log', 'wa_sent', 'INT NOT NULL DEFAULT 0');
CALL rinda_add_column('message_log', 'wa_failed', 'INT NOT NULL DEFAULT 0');

-- Messages: SMS / WhatsApp delivery report per person (filled by the provider webhooks).
CREATE TABLE IF NOT EXISTS message_deliveries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  log_id INT NOT NULL,
  channel VARCHAR(10) NOT NULL,
  recipient_id INT NULL,
  name VARCHAR(150) NULL,
  phone VARCHAR(20) NOT NULL,
  provider_id VARCHAR(128) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'accepted',
  error VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_log (log_id, channel),
  KEY idx_provider (provider_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Messages: templates (starter set added by the app on first use), attachments,
-- "send later", parents' channel choices and WhatsApp messages from parents.
CALL rinda_add_column('message_log', 'sms_style', 'VARCHAR(5) NULL');
CALL rinda_add_column('message_log', 'resend_of', 'INT NULL');
CALL rinda_add_column('message_log', 'opted_out', 'INT NOT NULL DEFAULT 0');
CALL rinda_add_column('staff_messages', 'log_id', 'INT NULL');
CREATE TABLE IF NOT EXISTS message_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  audience VARCHAR(20) NOT NULL,
  category VARCHAR(100) NOT NULL DEFAULT 'General',
  title VARCHAR(255) NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_aud (audience, category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS message_files (
  id INT AUTO_INCREMENT PRIMARY KEY,
  log_id INT NULL,
  schedule_id INT NULL,
  file_path VARCHAR(255) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  size INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_log (log_id),
  KEY idx_schedule (schedule_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS message_schedule (
  id INT AUTO_INCREMENT PRIMARY KEY,
  run_at DATETIME NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  audience VARCHAR(20) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  payload MEDIUMTEXT NOT NULL,
  sender_type VARCHAR(20) NOT NULL,
  sender_id INT NULL,
  sender_name VARCHAR(150) NULL,
  log_id INT NULL,
  result VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_due (status, run_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS parent_message_prefs (
  parent_id INT NOT NULL PRIMARY KEY,
  email TINYINT(1) NOT NULL DEFAULT 1,
  sms TINYINT(1) NOT NULL DEFAULT 1,
  whatsapp TINYINT(1) NOT NULL DEFAULT 1,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS message_inbound (
  id INT AUTO_INCREMENT PRIMARY KEY,
  channel VARCHAR(10) NOT NULL DEFAULT 'whatsapp',
  provider_id VARCHAR(128) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  profile_name VARCHAR(150) NULL,
  parent_id INT NULL,
  msg_type VARCHAR(20) NOT NULL DEFAULT 'text',
  body TEXT NULL,
  ticket_id INT NULL,
  received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_provider (provider_id),
  KEY idx_phone (phone, received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Messages: email delivery per person, WhatsApp files from parents, repeating messages.
CALL rinda_add_column('message_deliveries', 'address', 'VARCHAR(190) NULL');
CALL rinda_add_column('message_files', 'inbound_id', 'INT NULL');
CALL rinda_add_column('message_inbound', 'reply_id', 'INT NULL');
CALL rinda_add_column('message_inbound', 'sent_by', 'VARCHAR(150) NULL');
CALL rinda_add_column('message_schedule', 'repeat_every', 'VARCHAR(10) NULL');
CALL rinda_add_column('message_schedule', 'repeat_until', 'DATE NULL');

-- E-Learning > Scheme of work and Lesson notes (with approval). Courses and the
-- chatbot pages were removed; their tables are left as they are.
CREATE TABLE IF NOT EXISTS scheme_of_work (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    term TINYINT NOT NULL,
    week TINYINT NOT NULL,
    topic VARCHAR(255) NOT NULL,
    details TEXT NULL,
    updated_by INT NULL,
    updated_by_type VARCHAR(20) NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_scheme_week (class_id, subject_id, term, week)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS lesson_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    teacher_id INT NOT NULL,
    session VARCHAR(16) NULL,
    term TINYINT NOT NULL,
    week TINYINT NOT NULL,
    topic VARCHAR(255) NOT NULL,
    subtopic VARCHAR(255) NULL,
    duration VARCHAR(50) NULL,
    objectives TEXT NULL, materials TEXT NULL, previous_knowledge TEXT NULL, introduction TEXT NULL,
    presentation MEDIUMTEXT NULL, evaluation TEXT NULL, conclusion TEXT NULL, assignment TEXT NULL,
    status ENUM('draft','submitted','approved','returned') NOT NULL DEFAULT 'draft',
    submitted_at DATETIME NULL,
    reviewed_by INT NULL,
    reviewer_type VARCHAR(20) NULL,
    reviewer_name VARCHAR(120) NULL,
    reviewed_at DATETIME NULL,
    review_comment TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_teacher (teacher_id),
    KEY idx_status (status),
    KEY idx_class_subject (class_id, subject_id, term, week)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS lesson_note_reviewers (
    staff_id INT NOT NULL PRIMARY KEY,
    added_by INT NULL,
    added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Settings > AI drafting: which AI service drafts lesson notes (keys stay in .env).
CREATE TABLE IF NOT EXISTS app_settings (
    name VARCHAR(64) NOT NULL PRIMARY KEY,
    value TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Sign-in: staff temporary passwords and one-hour "forgot password" links for every portal.
CALL rinda_add_column('staffs', 'must_change_password', 'TINYINT(1) NOT NULL DEFAULT 0');
CREATE TABLE IF NOT EXISTS account_password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  account_type VARCHAR(20) NOT NULL,
  account_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_token (token_hash),
  KEY idx_account (account_type, account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Old reset links (table `password_reset`) stopped working when the pages moved
-- to the table above: no page reads the old table any more. Its rows are left
-- where they are; "optional_cleanup.sql" can empty it if the school wants.

-- HR > Attendance: where each row came from, and one row per staff per day.
CALL rinda_add_column('staffs_attendance', 'source', 'VARCHAR(20) NULL DEFAULT NULL');
UPDATE staffs_attendance SET source = 'fingerprint' WHERE source IS NULL AND notes IN ('Fingerprint', 'No fingerprint');
-- One row per staff per day: the key is added only when it is missing AND no
-- staff member has two rows for the same day. Where such duplicates exist
-- nothing is deleted and the key is simply left out (the attendance pages work
-- with or without it; summaries read the latest row of each day).
-- "optional_cleanup.sql" removes the older duplicates and then adds the key.
SET @rinda_has_key := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'staffs_attendance' AND INDEX_NAME = 'uq_staff_date');
SET @rinda_dupes := (SELECT COUNT(*) FROM (SELECT staff_id FROM staffs_attendance
  GROUP BY staff_id, `date` HAVING COUNT(*) > 1) rinda_d);
SET @rinda_sql := IF(@rinda_has_key = 0 AND @rinda_dupes = 0, 'ALTER TABLE staffs_attendance ADD UNIQUE KEY uq_staff_date (staff_id, date)', 'SELECT 1');
PREPARE rinda_stmt FROM @rinda_sql;
EXECUTE rinda_stmt;
DEALLOCATE PREPARE rinda_stmt;

-- HR > Payroll: fines can be taken over several payslips. Each row says how
-- much of a fine one payslip took. Fines already linked to a payslip count as
-- taken in full by it.
CREATE TABLE IF NOT EXISTS penalty_deductions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  penalty_id INT NOT NULL,
  payroll_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_penalty (penalty_id),
  KEY idx_payroll (payroll_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO penalty_deductions (penalty_id, payroll_id, amount)
  SELECT p.id, p.payroll_id, p.amount FROM penalties p
   WHERE p.payroll_id IS NOT NULL
     AND NOT EXISTS (SELECT 1 FROM penalty_deductions d WHERE d.penalty_id = p.id);

-- Academics > Parents: links whose parent row no longer exists are left in
-- place by this update. "optional_cleanup.sql" can remove them.
-- Parent shop orders: only `total` is used; `total_amount` was required too.
CALL rinda_modify_column('orders', 'total_amount', 'DECIMAL(10,2) NOT NULL DEFAULT 0');

-- Fee invoices: payment history (instalments) and extra charges. fees_invoices itself is unchanged.
CREATE TABLE IF NOT EXISTS fee_payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  method VARCHAR(30) NOT NULL DEFAULT '',
  paid_on DATE NOT NULL,
  reference VARCHAR(100) NOT NULL DEFAULT '',
  note VARCHAR(255) NOT NULL DEFAULT '',
  recorded_by INT NULL,
  recorded_by_name VARCHAR(150) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  voided_at DATETIME NULL,
  voided_by_name VARCHAR(150) NULL,
  void_reason VARCHAR(255) NULL,
  KEY idx_fee_payments_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS fee_invoice_charges (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  amount_before DECIMAL(14,2) NOT NULL,
  added_amount DECIMAL(14,2) NOT NULL,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  added_by INT NULL,
  added_by_name VARCHAR(150) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_fee_invoice_charges_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- One payment for several fees of a family: the receipt and what it paid (includes/fee-pay.php).
CREATE TABLE IF NOT EXISTS fee_family_payment_lines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  family_payment_id INT NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'invoice',
  item_id INT NOT NULL,
  payment_id INT NULL,
  student_id INT NOT NULL,
  student_name VARCHAR(255) NOT NULL DEFAULT '',
  class_name VARCHAR(255) NOT NULL DEFAULT '',
  label VARCHAR(255) NOT NULL DEFAULT '',
  session VARCHAR(30) NOT NULL DEFAULT '',
  term INT NOT NULL DEFAULT 0,
  amount DECIMAL(14,2) NOT NULL,
  balance_after DECIMAL(14,2) NOT NULL DEFAULT 0,
  voided_at DATETIME NULL,
  voided_by_name VARCHAR(150) NULL,
  void_reason VARCHAR(255) NULL,
  KEY idx_fee_family_lines_group (family_payment_id),
  KEY idx_fee_family_lines_payment (payment_id),
  KEY idx_fee_family_lines_item (kind, item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS fee_family_payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  form_key VARCHAR(64) NOT NULL,
  parent_id INT NULL,
  student_id INT NULL,
  payer_name VARCHAR(200) NOT NULL DEFAULT '',
  amount DECIMAL(14,2) NOT NULL,
  method VARCHAR(30) NOT NULL DEFAULT '',
  paid_on DATE NOT NULL,
  reference VARCHAR(100) NOT NULL DEFAULT '',
  note VARCHAR(255) NOT NULL DEFAULT '',
  owed_after DECIMAL(14,2) NULL,
  recorded_by INT NULL,
  recorded_by_name VARCHAR(150) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  voided_at DATETIME NULL,
  voided_by_name VARCHAR(150) NULL,
  void_reason VARCHAR(255) NULL,
  UNIQUE KEY uq_fee_family_payments_form (form_key),
  KEY idx_fee_family_payments_parent (parent_id),
  KEY idx_fee_family_payments_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Slips parents send with "I have paid" (includes/payment-slips.php).
CREATE TABLE IF NOT EXISTS fee_payment_slips (
  id INT AUTO_INCREMENT PRIMARY KEY,
  form_key VARCHAR(64) NOT NULL,
  parent_id INT NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  paid_on DATE NOT NULL,
  method VARCHAR(30) NOT NULL DEFAULT '',
  bank VARCHAR(100) NOT NULL DEFAULT '',
  reference VARCHAR(100) NOT NULL DEFAULT '',
  note VARCHAR(500) NOT NULL DEFAULT '',
  fees TEXT NULL,
  file VARCHAR(80) NOT NULL DEFAULT '',
  file_hash VARCHAR(40) NOT NULL DEFAULT '',
  status VARCHAR(12) NOT NULL DEFAULT 'waiting',
  reason VARCHAR(255) NOT NULL DEFAULT '',
  family_payment_id INT NULL,
  decided_by INT NULL,
  decided_by_name VARCHAR(150) NOT NULL DEFAULT '',
  decided_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_fee_payment_slips_form (form_key),
  KEY idx_fee_payment_slips_parent (parent_id, status),
  KEY idx_fee_payment_slips_status (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Cancelled invoices: the amount and status each one had, why, who, and who put it back (the same table as in includes/invoice-cancel.php).
CREATE TABLE IF NOT EXISTS fee_invoice_cancellations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  amount_before DOUBLE NOT NULL,
  status_before VARCHAR(255) NOT NULL,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  parents_told TINYINT(1) NOT NULL DEFAULT 0,
  cancelled_by INT NULL,
  cancelled_by_name VARCHAR(150) NOT NULL DEFAULT '',
  cancelled_at DATETIME NOT NULL,
  undone_by INT NULL,
  undone_by_name VARCHAR(150) NULL,
  undone_at DATETIME NULL,
  KEY idx_fee_invoice_cancellations_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Schools on the first version: columns the current pages read or write that the
-- first version's tables didn't have. Add-only; existing rows keep their values and
-- the new columns are filled from what the school already has where possible.
CALL rinda_add_column('staffs', 'department_id', 'INT(11) NULL');
CALL rinda_add_column('staffs', 'profile_image', 'VARCHAR(255) NULL');
UPDATE staffs s JOIN designations d ON d.id = s.designation_id SET s.department_id = d.department_id, s.updated_at = s.updated_at
  WHERE s.department_id IS NULL AND d.department_id IS NOT NULL;
CALL rinda_add_column('departments', 'name', "VARCHAR(255) NOT NULL DEFAULT ''");
UPDATE departments SET name = department WHERE name = '' AND department IS NOT NULL;
CALL rinda_add_column('designations', 'name', "VARCHAR(255) NOT NULL DEFAULT ''");
UPDATE designations SET name = designation WHERE name = '' AND designation IS NOT NULL;
CALL rinda_add_column('leave_applications', 'end_date', 'VARCHAR(50) NULL');
CALL rinda_add_column('leave_applications', 'date_created', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
UPDATE leave_applications SET end_date = start_date WHERE end_date IS NULL OR end_date = '';
CALL rinda_add_column('students', 'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('students', 'date_created', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('parents', 'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('parents', 'date_created', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('classes', 'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('subjects', 'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('applications', 'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('messages', 'date_created', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('folders', 'parent_id', 'INT(11) NULL');
CALL rinda_add_column('folders', 'course_id', 'INT(11) NULL');
CALL rinda_add_column('folders', 'created_by', 'INT(11) NULL');
CALL rinda_add_column('folders', 'path', 'VARCHAR(512) NULL');
CALL rinda_add_column('folders', 'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('curriculum_plans', 'created_by', 'INT(11) NULL');
CALL rinda_add_column('curriculum_plans', 'created_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('curriculum_plans', 'updated_by', 'INT(11) NULL');
CALL rinda_add_column('curriculum_plans', 'updated_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
CALL rinda_add_column('curriculum_contents', 'created_by', 'INT(11) NULL');
CALL rinda_add_column('curriculum_contents', 'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
CALL rinda_add_column('curriculum_contents', 'updated_by', 'INT(11) NULL');
CALL rinda_add_column('curriculum_contents', 'updated_at', 'TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP');

-- Fee notices for the parent portal bell (one row per parent per fee event).
CREATE TABLE IF NOT EXISTS parent_fee_notices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NOT NULL,
  student_id INT NOT NULL,
  invoice_id INT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT '',
  title VARCHAR(150) NOT NULL DEFAULT '',
  body VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  KEY idx_parent_fee_notices_parent (parent_id, read_at),
  KEY idx_parent_fee_notices_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Class teacher and assistant recorded per class per term, so past results
-- show who taught the class that term (assigned_classes only holds today's).
CREATE TABLE IF NOT EXISTS class_teacher_terms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session VARCHAR(50) NOT NULL,
  term VARCHAR(50) NOT NULL,
  class_id INT NOT NULL,
  pos TINYINT NOT NULL,
  teacher_id INT NULL,
  teacher_name VARCHAR(255) NOT NULL DEFAULT '',
  `manual` TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_class_teacher_terms (session, term, class_id, pos)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- manual = 1: typed in Update Result Info; the automatic saves never overwrite it.
CALL rinda_add_column('class_teacher_terms', 'manual', 'TINYINT(1) NOT NULL DEFAULT 0');

-- HR: documents kept on file for each staff member (CV, letters, certificates).
-- Files live in uploads/staff-documents/<staff id>/ and are only given out
-- through super-admin/hr/staff-files.php.
CREATE TABLE IF NOT EXISTS staff_documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  staff_id INT NOT NULL,
  title VARCHAR(150) NOT NULL DEFAULT '',
  original_name VARCHAR(255) NOT NULL DEFAULT '',
  filename VARCHAR(100) NOT NULL,
  mime VARCHAR(120) NOT NULL DEFAULT '',
  size INT NOT NULL DEFAULT 0,
  uploaded_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_staff_documents_staff (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Phones and browsers that asked for notifications (the installable app).
CREATE TABLE IF NOT EXISTS push_subscriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  endpoint_hash CHAR(64) NOT NULL,
  endpoint VARCHAR(1000) NOT NULL,
  p256dh VARCHAR(120) NOT NULL,
  auth VARCHAR(60) NOT NULL,
  who VARCHAR(10) NOT NULL,
  user_id INT NOT NULL,
  portal VARCHAR(20) NOT NULL,
  pw VARCHAR(32) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_push_endpoint (endpoint_hash),
  KEY idx_push_who (who, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Results released to parents, one row per class and term (Assessments > Release Results).
-- released_at empty = held back again. No marks are kept here.
CREATE TABLE IF NOT EXISTS result_releases (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_id INT NOT NULL,
  session VARCHAR(16) NOT NULL,
  term INT NOT NULL,
  released_at DATETIME NULL,
  released_by VARCHAR(150) NOT NULL DEFAULT '',
  told_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_result_releases (class_id, session, term)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Result format builder (Assessments > Result format): the school's own report card design.
-- "design" is what is being worked on, "live" what is printed. No marks are kept in any of these tables.
CREATE TABLE IF NOT EXISTS result_formats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  design MEDIUMTEXT NOT NULL,
  live MEDIUMTEXT NULL,
  live_at DATETIME NULL,
  rev INT NOT NULL DEFAULT 1,
  updated_by VARCHAR(150) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Which format the whole school, a section or a class prints with. Nothing here = the standard printout.
CREATE TABLE IF NOT EXISTS result_format_use (
  scope VARCHAR(10) NOT NULL,
  scope_id INT NOT NULL DEFAULT 0,
  format_id INT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (scope, scope_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Signature and stamp pictures for report cards (ref_id = the class, for a class teacher's signature).
CREATE TABLE IF NOT EXISTS result_signatures (
  kind VARCHAR(10) NOT NULL,
  ref_id INT NOT NULL DEFAULT 0,
  file VARCHAR(60) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (kind, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Behaviour and skills on report cards: what is rated, and each pupil's rating for a term.
CREATE TABLE IF NOT EXISTS result_rating_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  grp VARCHAR(60) NOT NULL,
  name VARCHAR(120) NOT NULL,
  section_id INT NOT NULL DEFAULT 0,
  sort INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS result_ratings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  class_id INT NOT NULL,
  session VARCHAR(16) NOT NULL,
  term INT NOT NULL,
  item_id INT NOT NULL,
  rating VARCHAR(12) NOT NULL,
  rated_by VARCHAR(150) NOT NULL DEFAULT '',
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_result_ratings (student_id, class_id, session, term, item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Shop: 1 = this order's items were taken off the stock count, so cancelling it puts them back (then 2).
-- Orders made before stock was counted stay 0 and never change the stock.
CALL rinda_add_column('orders', 'stock_taken', 'TINYINT(1) NOT NULL DEFAULT 0');

-- Faster marks pages and report cards: three indexes on assessment_marks, added only when missing.
-- An index is a lookup list kept beside the table: no mark, row or column is changed.
DROP PROCEDURE IF EXISTS rinda_add_index;
DELIMITER //
CREATE PROCEDURE rinda_add_index(IN tbl VARCHAR(64), IN idx VARCHAR(64), IN cols VARCHAR(255))
BEGIN
  IF EXISTS (SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tbl AND TABLE_TYPE = 'BASE TABLE')
     AND NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tbl AND INDEX_NAME = idx) THEN
    SET @rinda_sql = CONCAT('ALTER TABLE `', tbl, '` ADD INDEX `', idx, '` (', cols, ')');
    PREPARE rinda_stmt FROM @rinda_sql;
    EXECUTE rinda_stmt;
    DEALLOCATE PREPARE rinda_stmt;
  END IF;
END //
DELIMITER ;
CALL rinda_add_index('assessment_marks', 'idx_marks_student', 'student_id, session, term');
CALL rinda_add_index('assessment_marks', 'idx_marks_subject', 'subject_id, session, term');
CALL rinda_add_index('assessment_marks', 'idx_marks_term', 'session, term');
DROP PROCEDURE rinda_add_index;

DROP PROCEDURE IF EXISTS rinda_auto_increment_id;
DROP PROCEDURE IF EXISTS rinda_add_column;
DROP PROCEDURE IF EXISTS rinda_modify_column;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- Student portal: accounts, online tests, messages, clubs, elections, library.
-- New tables only (the same text as includes/student-tables.php). They stay empty until
-- the school turns the portal on in Settings > Student portal.
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS student_accounts (
  student_id INT NOT NULL PRIMARY KEY,
  pin_hash VARCHAR(255) NOT NULL,
  must_change TINYINT(1) NOT NULL DEFAULT 1,
  blocked TINYINT(1) NOT NULL DEFAULT 0,
  set_by VARCHAR(150) NOT NULL DEFAULT '',
  set_at DATETIME NOT NULL,
  last_login DATETIME NULL,
  KEY idx_last_login (last_login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS student_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  staff_id INT NOT NULL,
  from_student TINYINT(1) NOT NULL DEFAULT 0,
  sender_name VARCHAR(150) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  batch VARCHAR(20) NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY idx_student (student_id, staff_id, id),
  KEY idx_staff (staff_id, from_student, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cbt_tests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'test',
  class_id INT NOT NULL,
  subject_id INT NOT NULL,
  teacher_id INT NULL,
  instructions TEXT NULL,
  minutes INT NOT NULL DEFAULT 30,
  opens_at INT NULL,
  closes_at INT NULL,
  shuffle_questions TINYINT(1) NOT NULL DEFAULT 1,
  shuffle_options TINYINT(1) NOT NULL DEFAULT 1,
  show_answers TINYINT(1) NOT NULL DEFAULT 1,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  released_at DATETIME NULL,
  ca_assessment_id INT NULL,
  session VARCHAR(16) NULL,
  term INT NULL,
  created_by VARCHAR(150) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_class (class_id, status),
  KEY idx_teacher (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cbt_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  test_id INT NOT NULL,
  position INT NOT NULL DEFAULT 0,
  type VARCHAR(12) NOT NULL DEFAULT 'single',
  body TEXT NOT NULL,
  image VARCHAR(255) NULL,
  options TEXT NULL,
  answer TEXT NULL,
  explanation TEXT NULL,
  marks DECIMAL(6,2) NOT NULL DEFAULT 1,
  approved TINYINT(1) NOT NULL DEFAULT 1,
  source VARCHAR(10) NOT NULL DEFAULT 'teacher',
  created_at DATETIME NOT NULL,
  KEY idx_test (test_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cbt_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  test_id INT NOT NULL,
  student_id INT NOT NULL,
  number INT NOT NULL DEFAULT 1,
  started_at INT NOT NULL,
  ends_at INT NOT NULL,
  submitted_at INT NULL,
  how VARCHAR(10) NULL,
  layout MEDIUMTEXT NOT NULL,
  again TINYINT(1) NOT NULL DEFAULT 0,
  left_page INT NOT NULL DEFAULT 0,
  score DECIMAL(8,2) NULL,
  max_score DECIMAL(8,2) NULL,
  to_mark INT NOT NULL DEFAULT 0,
  checked_at DATETIME NULL,
  checked_by VARCHAR(150) NULL,
  UNIQUE KEY uq_attempt (test_id, student_id, number),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cbt_answers (
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  answer TEXT NULL,
  marks DECIMAL(6,2) NULL,
  by_teacher TINYINT(1) NOT NULL DEFAULT 0,
  comment VARCHAR(500) NULL,
  saved_at INT NOT NULL,
  PRIMARY KEY (attempt_id, question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS practice_rounds (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  exam VARCHAR(20) NOT NULL,
  subject VARCHAR(60) NOT NULL,
  topic VARCHAR(120) NULL,
  questions TEXT NOT NULL,
  answers TEXT NULL,
  score INT NULL,
  total INT NOT NULL,
  started_at INT NOT NULL,
  ends_at INT NULL,
  finished_at INT NULL,
  KEY idx_student (student_id, finished_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS student_badges (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  badge VARCHAR(30) NOT NULL,
  period VARCHAR(30) NOT NULL DEFAULT '',
  earned_at DATETIME NOT NULL,
  UNIQUE KEY uq_badge (student_id, badge, period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS clubs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  about TEXT NULL,
  meets VARCHAR(150) NULL,
  place VARCHAR(120) NULL,
  icon VARCHAR(30) NOT NULL DEFAULT 'star',
  teacher_id INT NULL,
  classes TEXT NULL,
  places INT NULL,
  joining TINYINT(1) NOT NULL DEFAULT 1,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS club_members (
  id INT AUTO_INCREMENT PRIMARY KEY,
  club_id INT NOT NULL,
  student_id INT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'asked',
  role VARCHAR(60) NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_member (club_id, student_id),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS elections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  about TEXT NULL,
  classes TEXT NULL,
  opens_at INT NULL,
  closes_at INT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS election_posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  election_id INT NOT NULL,
  title VARCHAR(120) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  KEY idx_election (election_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS election_candidates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  student_id INT NOT NULL,
  motto VARCHAR(300) NULL,
  votes INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_candidate (post_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS election_voters (
  election_id INT NOT NULL,
  student_id INT NOT NULL,
  PRIMARY KEY (election_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS library_books (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  author VARCHAR(200) NULL,
  category VARCHAR(80) NULL,
  isbn VARCHAR(20) NULL,
  shelf VARCHAR(40) NULL,
  about TEXT NULL,
  copies INT NOT NULL DEFAULT 1,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  KEY idx_title (title(60))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS library_loans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NOT NULL,
  student_id INT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'asked',
  asked_at DATETIME NULL,
  borrowed_on DATE NULL,
  due_on DATE NULL,
  returned_on DATE NULL,
  handled_by VARCHAR(150) NULL,
  KEY idx_book (book_id, status),
  KEY idx_student (student_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Online classes (the same tables as in includes/online-classes.php). They stay empty until the school turns it on in Settings.

CREATE TABLE IF NOT EXISTS online_classes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  series_id INT NULL,
  class_id INT NOT NULL,
  subject_id INT NOT NULL,
  teacher_id INT NULL,
  title VARCHAR(200) NOT NULL,
  starts_at INT NOT NULL,
  ends_at INT NOT NULL,
  minutes INT NOT NULL,
  link VARCHAR(500) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'on',
  recording VARCHAR(500) NULL,
  notes TEXT NULL,
  roster TEXT NULL,
  session VARCHAR(20) NULL,
  created_by VARCHAR(150) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_class (class_id, starts_at),
  KEY idx_teacher (teacher_id, starts_at),
  KEY idx_series (series_id),
  KEY idx_ends (ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS online_class_joins (
  online_class_id INT NOT NULL,
  student_id INT NOT NULL,
  parent_id INT NOT NULL DEFAULT 0,
  first_at INT NOT NULL,
  last_at INT NOT NULL,
  times INT NOT NULL DEFAULT 1,
  PRIMARY KEY (online_class_id, student_id, parent_id),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Notifications in the bell (the same table as in includes/notices.php).

CREATE TABLE IF NOT EXISTS app_notices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  who VARCHAR(10) NOT NULL,
  user_id INT NOT NULL,
  kind VARCHAR(40) NOT NULL,
  ref VARCHAR(80) NOT NULL DEFAULT '',
  title VARCHAR(150) NOT NULL,
  body VARCHAR(300) NOT NULL DEFAULT '',
  url VARCHAR(400) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  read_at DATETIME NULL,
  KEY idx_person (who, user_id, read_at),
  KEY idx_made (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- "Stay logged in" for 7 days (the same table as in includes/stay-signed-in.php).

CREATE TABLE IF NOT EXISTS account_stays (
  selector CHAR(24) NOT NULL PRIMARY KEY,
  validator_hash CHAR(64) NOT NULL,
  account_type VARCHAR(20) NOT NULL,
  account_id INT NOT NULL,
  pw_sig CHAR(32) NOT NULL,
  must_change TINYINT NOT NULL DEFAULT 0,
  expires_at INT NOT NULL,
  created_at INT NOT NULL,
  last_used_at INT NOT NULL,
  KEY idx_account (account_type, account_id),
  KEY idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Parents who have a temporary password from a sign-in slip (the same table as in includes/parent-signin.php).

CREATE TABLE IF NOT EXISTS parent_temp_passwords (
  parent_id INT NOT NULL PRIMARY KEY,
  pw_sig CHAR(32) NOT NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'temp',
  made_by VARCHAR(150) NULL DEFAULT NULL,
  made_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Late, excused and the reason for a mark in pupils' attendance (the same table as in includes/attendance-register.php).
-- The attendance table itself is not changed: late is kept there as Present and excused as Absent.

CREATE TABLE IF NOT EXISTS attendance_notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  class_id INT NOT NULL,
  `date` DATE NOT NULL,
  kind VARCHAR(10) NOT NULL,
  reason VARCHAR(200) NOT NULL DEFAULT '',
  marked_by INT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_mark (student_id, class_id, `date`),
  KEY idx_class (class_id, `date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- The grading (bands and how many C.A.s count) of earlier terms (the same table as in includes/term-grading.php).

CREATE TABLE IF NOT EXISTS term_grading (
  session VARCHAR(50) NOT NULL,
  term INT NOT NULL,
  ca_best_count TINYINT UNSIGNED NOT NULL,
  bands TEXT NOT NULL,
  kept_at DATETIME NOT NULL,
  kept_by VARCHAR(150) NOT NULL DEFAULT '',
  PRIMARY KEY (session, term)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Categories of School Expenses and Other income, the category of an expense, and other income
-- (the same tables as in includes/money-lines.php). The expenses table itself is not changed. The starting list of categories is
-- added by the page the first time it is opened.

CREATE TABLE IF NOT EXISTS money_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(10) NOT NULL,
  name VARCHAR(60) NOT NULL,
  code VARCHAR(20) NOT NULL DEFAULT '',
  status TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_name (kind, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS expense_category_lines (
  expense_id INT NOT NULL PRIMARY KEY,
  category_id INT NOT NULL,
  set_by INT NULL,
  set_at DATETIME NOT NULL,
  KEY idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS other_income (
  id INT AUTO_INCREMENT PRIMARY KEY,
  description VARCHAR(255) NOT NULL,
  payer VARCHAR(150) NOT NULL DEFAULT '',
  amount DECIMAL(14,2) NOT NULL,
  session VARCHAR(30) NOT NULL,
  term TINYINT NOT NULL,
  `date` DATE NOT NULL,
  note TEXT NULL,
  category_id INT NULL,
  created_by INT NULL,
  updated_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_term (session, term),
  KEY idx_date (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Which line in School Expenses belongs to which month of Payroll (the same table as in includes/payroll-expenses.php).

CREATE TABLE IF NOT EXISTS payroll_expenses (
  month DATE NOT NULL,
  kind VARCHAR(10) NOT NULL,
  expense_id INT NULL,
  amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  basis VARCHAR(10) NOT NULL DEFAULT '',
  made_by INT NULL,
  made_at DATETIME NOT NULL,
  PRIMARY KEY (month, kind),
  KEY idx_expense (expense_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Payments of school services (breakfast, lunch, shuttle, IEP, shadow teacher), one row each, also the cancelled ones
-- (the same table as in includes/service-pay.php). The tables of the services themselves are not changed.

CREATE TABLE IF NOT EXISTS service_payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  form_key VARCHAR(64) NULL,
  kind VARCHAR(20) NOT NULL,
  item_id INT NOT NULL,
  student_id INT NOT NULL,
  family_payment_id INT NULL,
  amount DECIMAL(14,2) NOT NULL,
  method VARCHAR(30) NOT NULL DEFAULT '',
  paid_on DATE NULL,
  reference VARCHAR(100) NOT NULL DEFAULT '',
  note VARCHAR(255) NOT NULL DEFAULT '',
  recorded_by INT NULL,
  recorded_by_name VARCHAR(150) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  voided_at DATETIME NULL,
  voided_by_name VARCHAR(150) NULL,
  void_reason VARCHAR(255) NULL,
  UNIQUE KEY uq_service_payments_form (form_key),
  KEY idx_service_payments_item (kind, item_id),
  KEY idx_service_payments_family (family_payment_id),
  KEY idx_service_payments_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Sign-ups for school services made by a parent, who may take them back on the same day (the same table as in includes/service-signup.php).

CREATE TABLE IF NOT EXISTS service_parent_signups (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(20) NOT NULL,
  item_id INT NOT NULL,
  student_id INT NOT NULL,
  parent_id INT NOT NULL,
  details TEXT NULL,
  created_at DATETIME NOT NULL,
  cancelled_at DATETIME NULL,
  KEY idx_service_parent_signups_item (kind, item_id),
  KEY idx_service_parent_signups_parent (parent_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- The second phone number of a parent (My details in the parent portal; the same table as in includes/parent-details.php).

CREATE TABLE IF NOT EXISTS parent_details (
  parent_id INT NOT NULL PRIMARY KEY,
  phone2 VARCHAR(30) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Links sent to parents who change their own email address (the same table as in includes/parent-details.php).

CREATE TABLE IF NOT EXISTS parent_email_changes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NOT NULL,
  old_email VARCHAR(255) NOT NULL DEFAULT '',
  new_email VARCHAR(255) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  state VARCHAR(10) NOT NULL DEFAULT 'waiting',
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  UNIQUE KEY uq_token (token_hash),
  KEY idx_parent (parent_id, state),
  KEY idx_old (old_email(100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Parents who ask the school to link their child (the same table as in includes/parent-requests.php).

CREATE TABLE IF NOT EXISTS parent_child_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NOT NULL,
  child_name VARCHAR(200) NOT NULL,
  admission_no VARCHAR(60) NOT NULL,
  relationship VARCHAR(20) NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'waiting',
  student_id INT NULL DEFAULT NULL,
  decided_by VARCHAR(150) NULL DEFAULT NULL,
  decided_at DATETIME NULL DEFAULT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_parent (parent_id, status),
  KEY idx_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Which document each file of an application is, the interview day, the email to the family and the student it became
-- (the same tables as in includes/application-documents.php). The tables applications and application_uploads are not changed.

CREATE TABLE IF NOT EXISTS application_document_kinds (
  upload_id INT NOT NULL PRIMARY KEY,
  kind VARCHAR(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS application_extra (
  ref VARCHAR(190) NOT NULL PRIMARY KEY,
  interview_at DATETIME NULL,
  interview_note VARCHAR(300) NOT NULL DEFAULT '',
  interview_by VARCHAR(150) NOT NULL DEFAULT '',
  sent_mail_at DATETIME NULL,
  student_id INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Pupils marked absent (ABS) for a test or exam (the same table as in includes/mark-absent.php). The marks themselves are not changed.

CREATE TABLE IF NOT EXISTS mark_absences (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  assessment_id INT NOT NULL,
  session VARCHAR(16) NOT NULL,
  term INT NOT NULL,
  marked_by VARCHAR(150) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_box (student_id, subject_id, assessment_id, session, term),
  KEY idx_term (session, term),
  KEY idx_type (assessment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Every import of students, so that a wrong one can be undone (the same tables as in includes/student-import.php).
-- kind: student, parent, or link (a row of parent_student). Older imports are not in here.

CREATE TABLE IF NOT EXISTS student_imports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  file_name VARCHAR(255) NOT NULL DEFAULT '',
  session VARCHAR(30) NOT NULL DEFAULT '',
  students INT NOT NULL DEFAULT 0,
  parents INT NOT NULL DEFAULT 0,
  made_by INT NULL,
  made_by_name VARCHAR(160) NOT NULL DEFAULT '',
  made_at DATETIME NOT NULL,
  undone_students INT NOT NULL DEFAULT 0,
  undone_parents INT NOT NULL DEFAULT 0,
  undone_by_name VARCHAR(160) NOT NULL DEFAULT '',
  undone_at DATETIME NULL,
  KEY idx_made (made_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS student_import_rows (
  import_id INT NOT NULL,
  kind VARCHAR(10) NOT NULL,
  person_id INT NOT NULL,
  name VARCHAR(310) NOT NULL DEFAULT '',
  info VARCHAR(60) NOT NULL DEFAULT '',
  made VARCHAR(30) NOT NULL DEFAULT '',
  details CHAR(40) NOT NULL DEFAULT '',
  pw_sig CHAR(32) NOT NULL DEFAULT '',
  removed_at DATETIME NULL,
  PRIMARY KEY (import_id, kind, person_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- The fee of a club for a term, the group of the old list it came from, and who was billed in which term
-- (the same tables as in includes/club-extra.php). The tables clubs, club_members, groups and fees_invoices are not changed.

CREATE TABLE IF NOT EXISTS club_extra (
  club_id INT NOT NULL PRIMARY KEY,
  fee DECIMAL(12,2) NULL,
  group_id INT NULL,
  updated_by VARCHAR(150) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_group (group_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS club_bills (
  id INT AUTO_INCREMENT PRIMARY KEY,
  club_id INT NOT NULL,
  student_id INT NOT NULL,
  session VARCHAR(60) NOT NULL,
  term INT NOT NULL,
  invoice_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  made_by VARCHAR(150) NOT NULL DEFAULT '',
  made_at DATETIME NOT NULL,
  UNIQUE KEY uq_bill (club_id, student_id, session, term),
  KEY idx_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- What a teacher is typing in a lesson note, kept for its writer only (the same table as in includes/lesson-note-draft.php). The lesson notes themselves are not changed.

CREATE TABLE IF NOT EXISTS lesson_note_drafts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  draft_key CHAR(32) NOT NULL,
  teacher_id INT NOT NULL,
  note_id INT NULL,
  state VARCHAR(10) NOT NULL DEFAULT 'open',
  base CHAR(32) NOT NULL DEFAULT '',
  ver INT NOT NULL DEFAULT 0,
  tab CHAR(16) NOT NULL DEFAULT '',
  seq INT NOT NULL DEFAULT 0,
  data MEDIUMTEXT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_key (draft_key),
  KEY idx_teacher (teacher_id, state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Who opened a notice, and each time a notice was sent (the same tables as in includes/notice-reads.php). The table notices is not changed.

CREATE TABLE IF NOT EXISTS notice_reads (
  notice_id INT NOT NULL,
  who VARCHAR(10) NOT NULL,
  user_id INT NOT NULL,
  read_at DATETIME NOT NULL,
  PRIMARY KEY (notice_id, who, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS notice_sends (
  id INT AUTO_INCREMENT PRIMARY KEY,
  notice_id INT NOT NULL,
  audience VARCHAR(10) NOT NULL,
  seq INT NOT NULL,
  whom VARCHAR(10) NOT NULL DEFAULT 'all',
  people INT NOT NULL DEFAULT 0,
  ways VARCHAR(60) NOT NULL DEFAULT '',
  log_id INT NULL,
  sent_by VARCHAR(150) NOT NULL DEFAULT '',
  sent_at DATETIME NOT NULL,
  result VARCHAR(500) NOT NULL DEFAULT '',
  UNIQUE KEY uq_send (notice_id, audience, seq),
  KEY idx_log (log_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Shop: sizes of a product with the stock of each, the size of an ordered thing, and extra facts about an order
-- (the same tables as in includes/shop-sizes.php). The tables products, orders and order_items are not changed.

CREATE TABLE IF NOT EXISTS product_sizes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  label VARCHAR(40) NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  sort INT NOT NULL DEFAULT 0,
  active TINYINT NOT NULL DEFAULT 1,
  KEY idx_product (product_id, active, sort)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS order_item_sizes (
  order_item_id INT NOT NULL PRIMARY KEY,
  size_id INT NOT NULL,
  label VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS shop_order_extra (
  order_id INT NOT NULL PRIMARY KEY,
  parent_id INT NOT NULL,
  token VARCHAR(40) NULL,
  note VARCHAR(300) NOT NULL DEFAULT '',
  cancelled_by VARCHAR(10) NOT NULL DEFAULT '',
  cancelled_at DATETIME NULL,
  UNIQUE KEY uq_token (parent_id, token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- More than one photo for a homework, and typed answers that are not handed in yet (the same tables as in includes/homework-work.php).
-- assignment_submissions is not changed: it keeps the file, or the first photo.

CREATE TABLE IF NOT EXISTS homework_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  submission_id INT NOT NULL,
  place TINYINT NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  file_name VARCHAR(255) NULL,
  KEY idx_submission (submission_id, place)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS homework_drafts (
  assignment_id INT NOT NULL,
  student_id INT NOT NULL,
  answer MEDIUMTEXT NOT NULL,
  stamp VARCHAR(20) NOT NULL,
  saved_at DATETIME NOT NULL,
  PRIMARY KEY (assignment_id, student_id),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- The exam practice subjects a pupil chose to have first (the same table as in includes/practice-view.php).

CREATE TABLE IF NOT EXISTS practice_subjects (
  student_id INT NOT NULL PRIMARY KEY,
  subjects TEXT NOT NULL,
  saved_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Ready-made lesson notes: which ones fit a subject of the school, and which lesson notes began as one (the same tables as in includes/lesson-library.php). The lesson notes themselves are not changed.

CREATE TABLE IF NOT EXISTS lesson_library_choices (
  teacher_id INT NOT NULL,
  subject_id INT NOT NULL,
  file VARCHAR(60) NOT NULL,
  chosen_by INT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (teacher_id, subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS lesson_note_origins (
  note_id INT NOT NULL PRIMARY KEY,
  library_id VARCHAR(80) NOT NULL,
  text_mark CHAR(32) NOT NULL,
  made_at DATETIME NOT NULL,
  no_figures TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- 1: the teacher took the diagrams of the ready-made note off this lesson note.
SET @rinda_has_column := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lesson_note_origins' AND COLUMN_NAME = 'no_figures');
SET @rinda_sql := IF(@rinda_has_column = 0, 'ALTER TABLE lesson_note_origins ADD COLUMN no_figures TINYINT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE rinda_stmt FROM @rinda_sql;
EXECUTE rinda_stmt;
DEALLOCATE PREPARE rinda_stmt;

-- Class pages (Settings > Classroom): announcements, comments, last look, questions (the same tables as in includes/classroom.php).

CREATE TABLE IF NOT EXISTS class_posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  class_id INT NOT NULL,
  staff_id INT NOT NULL,
  author VARCHAR(150) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  file_path VARCHAR(255) NULL,
  file_name VARCHAR(255) NULL,
  comments_off TINYINT(1) NOT NULL DEFAULT 0,
  session VARCHAR(20) NULL,
  term INT NULL,
  created_at DATETIME NOT NULL,
  edited_at DATETIME NULL,
  deleted_at DATETIME NULL,
  deleted_by VARCHAR(150) NULL,
  KEY idx_subject (subject_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS class_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  student_id INT NULL,
  staff_id INT NULL,
  author VARCHAR(150) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  deleted_at DATETIME NULL,
  deleted_by VARCHAR(150) NULL,
  KEY idx_post (post_id, id),
  KEY idx_student (student_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS class_visits (
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  seen_at DATETIME NOT NULL,
  PRIMARY KEY (student_id, subject_id),
  KEY idx_subject (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS class_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  item VARCHAR(20) NOT NULL DEFAULT '',
  student_id INT NOT NULL,
  staff_id INT NOT NULL,
  asked_at DATETIME NOT NULL,
  KEY idx_subject (subject_id, item),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
