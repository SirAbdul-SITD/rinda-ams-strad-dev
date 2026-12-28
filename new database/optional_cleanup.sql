-- =====================================================================
-- OPTIONAL CLEAN-UP.  READ THIS BEFORE YOU RUN IT.
--
-- WARNING: THIS FILE DELETES ROWS FROM YOUR DATABASE.
--
--  * It is NOT part of the normal update and is NEVER run automatically.
--    The system works correctly without it.
--  * The normal update is "migrations_cleanup.sql". It only adds what is
--    missing and deletes nothing. Run that one first.
--  * Take a backup first (Settings > Backup). A deleted row cannot be
--    brought back without a backup.
--  * How to run it: Settings > Database update. The page shows how many
--    rows each step below would remove from YOUR database; tick "Also run
--    the optional clean-up" only if you agree. (A developer can also import
--    this file by hand, after the main file.)
--  * Running it twice is harmless: the second run finds nothing to remove.
--
-- What it removes (3 steps):
--   1. Old password-reset links that no page uses any more.
--   2. Staff attendance: where one staff member has more than one row for
--      the same day, the older rows (the latest row of the day is kept).
--   3. Parent-to-student links whose parent account no longer exists.
-- It never touches students, marks, results, fees, invoices or payments.
--
-- For the Database update page: each step is announced by the three lines
-- "-- STEP:", "-- TABLE:" and "-- COUNT:" (one line each). COUNT is a query
-- that returns how many rows the step would remove; the page runs it to show
-- the number before anything is deleted. Keep them when editing this file.
-- =====================================================================

-- STEP: Old password-reset links. They were kept as plain text and never expired; sign-in now uses a new, safer table, and no page reads these any more.
-- TABLE: password_reset
-- COUNT: SELECT COUNT(*) FROM password_reset
DELETE FROM password_reset;

-- STEP: Staff attendance duplicates. Where a staff member has more than one row for the same day, the older rows are removed and the latest one is kept; then the "one row per staff per day" key is added.
-- TABLE: staffs_attendance
-- COUNT: SELECT COALESCE(SUM(c - 1), 0) FROM (SELECT COUNT(*) AS c FROM staffs_attendance GROUP BY staff_id, `date` HAVING COUNT(*) > 1) d
DELETE a FROM staffs_attendance a
  JOIN staffs_attendance b ON b.staff_id = a.staff_id AND b.date = a.date AND b.id > a.id;
-- With the duplicates gone the key can be added (only when it is missing).
SET @rinda_has_key := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'staffs_attendance' AND INDEX_NAME = 'uq_staff_date');
SET @rinda_sql := IF(@rinda_has_key = 0, 'ALTER TABLE staffs_attendance ADD UNIQUE KEY uq_staff_date (staff_id, date)', 'SELECT 1');
PREPARE rinda_stmt FROM @rinda_sql;
EXECUTE rinda_stmt;
DEALLOCATE PREPARE rinda_stmt;

-- STEP: Parent-to-student links whose parent account no longer exists. A new parent who was later given the same number would otherwise see the old parent's children.
-- TABLE: parent_student
-- COUNT: SELECT COUNT(*) FROM parent_student ps LEFT JOIN parents p ON p.id = ps.parent_id WHERE p.id IS NULL
DELETE ps FROM parent_student ps
  LEFT JOIN parents p ON p.id = ps.parent_id
  WHERE p.id IS NULL;
