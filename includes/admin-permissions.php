<?php
/**
 * What the admin portal may do beyond its defaults. Switched on/off by the super admin
 * in Settings > Permissions and stored in app_settings as admin_perm_<key> = '1' | '0'.
 * Each permission has a default (third value) that applies until a super admin saves the switch.
 */
declare(strict_types=1);

require_once __DIR__ . '/table-make.php';

if (!function_exists('admin_permissions')) {
    /** key => [label, help] */
    function admin_permissions(): array
    {
        return [
            'edit_parents' => ['Edit parent details', "Admins can change a parent's name, phone, email, address and status, or mark them inactive."],
            'assessment_types' => ['Change assessment types', 'Admins can add, edit, copy and delete the C.A.s and exam each class is marked on (Assessments > Assessment Types). Types that already have marks can never be deleted. When off, admins can still see the types.', true],
            'grading' => ['Change grading', 'Admins can change the grade bands and how many C.A.s count (Assessments > Grading). A change counts from the current term on; they can also change the grading of one earlier term.'],
            'release_results' => ['Release results', 'Admins can release results to parents, hide them again, and choose whether results wait for release (Assessments > Release Results).'],
            'result_format' => ['Design the result format', "Admins can change the school's report card designs, signatures and stamp, and choose which classes use them (Assessments > Result format). Every admin can already print results."],
            'student_export' => ['Export the student list', 'Admins can download the students as an Excel file from Academics > All Students and My Students. It has what they can already see on each student\'s page: address, phone, birth date, blood group and the parents.', true],
            'staff_files' => ['Staff photos and documents', "Admins can see staff documents (CV, letters, certificates, ID) on Academics > Staff, upload new ones, delete them, and change staff photos. Without it they see the staff directory and profiles only."],
        ];
    }

    function admin_perm_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS app_settings (
            name VARCHAR(64) NOT NULL PRIMARY KEY,
            value TEXT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $done = true;
    }

    function admin_can(PDO $pdo, string $key): bool
    {
        if (!isset(admin_permissions()[$key])) {
            return false;
        }
        try {
            admin_perm_ensure($pdo);
            $st = $pdo->prepare('SELECT value FROM app_settings WHERE name = ?');
            $st->execute(['admin_perm_' . $key]);
            $v = $st->fetchColumn();
            return $v === false ? (bool) (admin_permissions()[$key][2] ?? false) : $v === '1';
        } catch (PDOException $e) {
            error_log('admin_can: ' . $e->getMessage());
            return false;
        }
    }

    function admin_perm_set(PDO $pdo, string $key, bool $on): void
    {
        if (!isset(admin_permissions()[$key])) {
            return;
        }
        admin_perm_ensure($pdo);
        $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)')
            ->execute(['admin_perm_' . $key, $on ? '1' : '0']);
    }
}
