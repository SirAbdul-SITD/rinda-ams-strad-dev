<?php
// Export lists to Excel files (.xlsx): phone and admission numbers are text, money can be added up, dates are dates.
//   export.php?type=students[&class=][&gender=][&status=active|disabled|left|all]   the filter of Academics > Students
//   export.php?type=parents
//   export.php?type=staff
//   export.php?type=invoices&session=2025/2026[&term=1-3][&who=current|left]
//   export.php?type=results&class_id=&session=&term=
declare(strict_types=1);

require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/../includes/sheet-excel.php';

// A form is sent here when a list was searched first (the pupils that were found).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !(is_string($_POST['csrf_token'] ?? null) && hash_equals((string) $_SESSION['csrf_token'], $_POST['csrf_token']))) {
    header('Location: academics/students.php');
    exit;
}

$type = (string) ($_GET['type'] ?? '');
$date = date('Y-m-d');
$termNames = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];

if (in_array($type, ['students', 'parents', 'staff', 'invoices', 'results'], true)) {
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Exported', 'export.php',
        activity_log_summarise(array_diff_key($_GET, ['type' => 1]) + ['list' => $type]
            + (is_string($_POST['ids'] ?? null) ? ['searched' => count(explode(',', $_POST['ids']))] : [])));
}

try {
    switch ($type) {
        case 'students':
            require_once __DIR__ . '/../includes/student-list.php';
            student_list_export($pdo, 'owner', (int) $user_id, student_list_clean($_GET, 'owner'), student_list_only());

        case 'parents':
            $st = $pdo->query("SELECT p.firstName, p.lastName, p.role, p.email, p.phoneNumber, p.occupation, p.address, p.city, p.state,
                    (SELECT GROUP_CONCAT(TRIM(CONCAT(s.firstName, ' ', s.lastName, ' (', COALESCE(TRIM(c.class), ''), ')')) SEPARATOR '; ')
                       FROM parent_student ps JOIN students s ON s.id = ps.student_id LEFT JOIN classes c ON c.id = s.class_id
                       WHERE ps.parent_id = p.id AND ps.status = 1 AND s.status = 1) AS children,
                    IF(COALESCE(p.status, 1) = 1, 'Active', 'Disabled')
                FROM parents p ORDER BY p.firstName, p.lastName");
            sheet_excel("parents-$date.xlsx",
                ['First name', 'Last name', 'Relationship', 'Email', 'Phone', 'Occupation', 'Address', 'City', 'State', 'Children', 'Status'],
                $st->fetchAll(PDO::FETCH_NUM));

        case 'staff':
            // Bank details and passwords are never exported.
            $st = $pdo->query("SELECT s.first_name, s.last_name, s.gender, s.email, s.mobile_number, d.designation, dp.department,
                    s.employment_date, s.contract_type, s.type, s.qualifications, s.current_address, s.emergency_contact,
                    IF(s.status = 1, 'Active', 'Inactive')
                FROM staffs s
                LEFT JOIN designations d ON d.id = s.designation_id
                LEFT JOIN departments dp ON dp.id = COALESCE(s.department_id, d.department_id)
                ORDER BY s.first_name, s.last_name");
            $rows = $st->fetchAll(PDO::FETCH_NUM);
            foreach ($rows as $k => $r) {
                $rows[$k][7] = sheet_day($r[7]); // employment date
            }
            sheet_excel("staff-$date.xlsx",
                ['First name', 'Last name', 'Gender', 'Email', 'Phone', 'Designation', 'Department', 'Employment date', 'Contract',
                    'Type', 'Qualifications', 'Address', 'Emergency contact', 'Status'],
                $rows);

        case 'invoices':
            $session = (string) ($_GET['session'] ?? $curr_session);
            $term = (int) ($_GET['term'] ?? 0);
            require_once __DIR__ . '/../includes/fee-totals.php';
            $sql = "SELECT i.invoice_ref, s.admission_no, TRIM(CONCAT(s.firstName, ' ', s.lastName)), TRIM(c.class), i.type, i.session, i.term,
                    i.amount, " . fee_invoice_paid_sql() . ", i.status, s.status
                FROM fees_invoices i
                INNER JOIN students s ON s.id = i.student_id
                LEFT JOIN classes c ON c.id = i.class_id
                WHERE " . fee_who_sql((string) ($_GET['who'] ?? 'all')) . ' AND ' . fee_invoice_shown_sql($pdo) . ' AND i.session = ?' . ($term >= 1 && $term <= 3 ? ' AND i.term = ?' : '') . "
                ORDER BY i.term, c.class, s.firstName";
            $st = $pdo->prepare($sql);
            $st->execute($term >= 1 && $term <= 3 ? [$session, $term] : [$session]);
            $rows = [];
            foreach ($st->fetchAll(PDO::FETCH_NUM) as $r) {
                $settled = in_array($r[9], ['Paid', 'Paid (Discounted)'], true);
                $r[6] = $termNames[(int) $r[6]] ?? $r[6];
                $balance = $settled ? 0 : max(0, (float) $r[7] - (float) $r[8]);
                $rows[] = [$r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6],
                    (float) $r[7], (float) $r[8], (float) $balance, $r[9], (int) $r[10] === 1 ? 'Current' : 'Left'];
            }
            $suffix = str_replace('/', '-', $session) . ($term ? "-term$term" : '');
            sheet_excel("invoices-$suffix.xlsx",
                ['Invoice ref', 'Admission no', 'Student', 'Class', 'Fee', 'Session', 'Term', 'Amount (NGN)', 'Paid (NGN)', 'Balance (NGN)', 'Status', 'Current or left'],
                $rows);

        case 'results':
            require_once __DIR__ . '/assessments/broadsheet-data.php';
            $classId = (int) ($_GET['class_id'] ?? 0);
            $session = (string) ($_GET['session'] ?? $curr_session);
            $term = (int) ($_GET['term'] ?? 1);
            if (!$classId || $term < 1 || $term > 3) {
                throw new RuntimeException('Choose a class, academic year and term.');
            }
            broadsheet_download($pdo, $classId, $session, $term);

        default:
            throw new RuntimeException('Unknown export.');
    }
} catch (RuntimeException $e) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo $e->getMessage();
} catch (PDOException $e) {
    error_log('export ' . $type . ': ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'The export failed. Please try again.';
}
