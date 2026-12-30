<?php
// One-off setup script: it changes the database structure, so it must not run
// from a browser visit. Run it from the command line if ever needed.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script is disabled.');
}
require_once '../settings.php';

try {
    // Create staffs_attendance table
    $pdo->exec("CREATE TABLE IF NOT EXISTS staffs_attendance (
        id INT(11) NOT NULL AUTO_INCREMENT,
        staff_id INT(11) NOT NULL,
        date DATE NOT NULL,
        status ENUM('present', 'absent', 'late') NOT NULL,
        check_in TIME,
        check_out TIME,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        FOREIGN KEY (staff_id) REFERENCES staffs(id) ON DELETE CASCADE
    )");

    // Add end_date column to leave_applications if it doesn't exist (MySQL has no ADD COLUMN IF NOT EXISTS)
    if (!$pdo->query("SHOW COLUMNS FROM leave_applications LIKE 'end_date'")->fetch()) {
        $pdo->exec("ALTER TABLE leave_applications ADD COLUMN end_date VARCHAR(50) AFTER start_date");
    }

    // Add department_id column to staffs if it doesn't exist
    if (!$pdo->query("SHOW COLUMNS FROM staffs LIKE 'department_id'")->fetch()) {
        $pdo->exec("ALTER TABLE staffs
                    ADD COLUMN department_id INT(11) AFTER designation_id,
                    ADD FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL");
    }

    echo "Tables and columns created successfully!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 