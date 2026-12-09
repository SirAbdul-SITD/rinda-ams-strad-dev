<?php
// Export lists to Excel (CSV that opens in Excel with ₦ and accents intact).
//   export.php?type=students[&class_id=]
//   export.php?type=parents
//   export.php?type=staff
//   export.php?type=invoices&session=2025/2026[&term=1-3]
//   export.php?type=results&class_id=&session=&term=
declare(strict_types=1);

require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/../includes/spreadsheet.php';

$type = (string) ($_GET['type'] ?? '');
$date = date('Y-m-d');
$termNames = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];

if (in_array($type, ['students', 'parents', 'staff', 'invoices', 'results'], true)) {
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Exported', 'export.php',
        activity_log_summarise(array_diff_key($_GET, ['type' => 1]) + ['list' => $type]));
}

try {
    switch ($type) {
        case 'students':
            $classId = (int) ($_GET['class_id'] ?? 0);
            $sql = "SELECT s.admission_no, s.firstName, s.lastName, s.gender, s.dob, c.class, c2.class AS second_class,
                    s.religion, s.phoneNumber, s.email, s.address, s.city, s.state, s.country, s.bloodGroup, s.join_date,
                    (SELECT GROUP_CONCAT(TRIM(CONCAT(p.firstName, ' ', COALESCE(p.lastName, ''))) SEPARATOR '; ')
                       FROM parent_student ps JOIN parents p ON p.id = ps.parent_id WHERE ps.student_id = s.id AND ps.status = 1) AS parents,
                    (SELECT GROUP_CONCAT(p.phoneNumber SEPARATOR '; ')
                       FROM parent_student ps JOIN parents p ON p.id = ps.parent_id WHERE ps.student_id = s.id AND ps.status = 1) AS parent_phones,
                    (SELECT GROUP_CONCAT(p.email SEPARATOR '; ')
                       FROM parent_student ps JOIN parents p ON p.id = ps.parent_id WHERE ps.student_id = s.id AND ps.status = 1) AS parent_emails
                FROM students s
                LEFT JOIN classes c ON c.id = s.class_id
                LEFT JOIN classes c2 ON c2.id = s.`2ndClass_id` AND s.multiClass = 1
                WHERE s.status = 1" . ($classId ? ' AND (s.class_id = ? OR (s.multiClass = 1 AND s.`2ndClass_id` = ?))' : '') . "
                ORDER BY c.class, s.firstName, s.lastName";
            $st = $pdo->prepare($sql);
            $st->execute($classId ? [$classId, $classId] : []);
            sheet_download("students-$date.csv",
                ['Admission no', 'First name', 'Last name', 'Gender', 'Date of birth', 'Class', 'Second class', 'Religion', 'Phone',
                    'Email', 'Address', 'City', 'State', 'Country', 'Blood group', 'Join date', 'Parents', 'Parent phones', 'Parent emails'],
                $st->fetchAll(PDO::FETCH_NUM));

        case 'parents':
            $st = $pdo->query("SELECT p.firstName, p.lastName, p.role, p.email, p.phoneNumber, p.occupation, p.address, p.city, p.state,
                    (SELECT GROUP_CONCAT(TRIM(CONCAT(s.firstName, ' ', s.lastName, ' (', COALESCE(TRIM(c.class), ''), ')')) SEPARATOR '; ')
                       FROM parent_student ps JOIN students s ON s.id = ps.student_id LEFT JOIN classes c ON c.id = s.class_id
                       WHERE ps.parent_id = p.id AND ps.status = 1 AND s.status = 1) AS children,
                    IF(p.status = 1, 'Active', 'Disabled')
                FROM parents p ORDER BY p.firstName, p.lastName");
            sheet_download("parents-$date.csv",
                ['First name', 'Last name', 'Relationship', 'Email', 'Phone', 'Occupation', 'Address', 'City', 'State', 'Children', 'Status'],
                $st->fetchAll(PDO::FETCH_NUM));

        case 'staff':
            // Bank details and passwords are never exported.
            $st = $pdo->query("SELECT s.first_name, s.last_name, s.gender, s.email, s.mobile_number, d.designation, dp.department,
                    s.employment_date, s.contract_type, s.type, s.qualifications, s.current_address, s.emergency_contact,
                    IF(s.status = 1, 'Active', 'Inactive')
                FROM staffs s
                LEFT JOIN designations d ON d.id = s.designation_id
                LEFT JOIN departments dp ON dp.id = s.department_id
                ORDER BY s.first_name, s.last_name");
            sheet_download("staff-$date.csv",
                ['First name', 'Last name', 'Gender', 'Email', 'Phone', 'Designation', 'Department', 'Employment date', 'Contract',
                    'Type', 'Qualifications', 'Address', 'Emergency contact', 'Status'],
                $st->fetchAll(PDO::FETCH_NUM));

        case 'invoices':
            $session = (string) ($_GET['session'] ?? $curr_session);
            $term = (int) ($_GET['term'] ?? 0);
            $sql = "SELECT i.invoice_ref, s.admission_no, TRIM(CONCAT(s.firstName, ' ', s.lastName)), TRIM(c.class), i.type, i.session, i.term,
                    i.amount, COALESCE(i.paid_amount, 0), i.status
                FROM fees_invoices i
                INNER JOIN students s ON s.id = i.student_id
                LEFT JOIN classes c ON c.id = i.class_id
                WHERE s.status = 1 AND i.amount != 0 AND i.session = ?" . ($term >= 1 && $term <= 3 ? ' AND i.term = ?' : '') . "
                ORDER BY i.term, c.class, s.firstName";
            $st = $pdo->prepare($sql);
            $st->execute($term >= 1 && $term <= 3 ? [$session, $term] : [$session]);
            $rows = [];
            foreach ($st->fetchAll(PDO::FETCH_NUM) as $r) {
                $settled = in_array($r[9], ['Paid', 'Paid (Discounted)'], true);
                if ($r[9] === 'Paid' && (float) $r[8] <= 0) {
                    $r[8] = $r[7];
                }
                $r[6] = $termNames[(int) $r[6]] ?? $r[6];
                $balance = $settled ? 0 : max(0, (float) $r[7] - (float) $r[8]);
                $rows[] = [$r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6],
                    number_format((float) $r[7], 2, '.', ''), number_format((float) $r[8], 2, '.', ''), number_format($balance, 2, '.', ''), $r[9]];
            }
            $suffix = str_replace('/', '-', $session) . ($term ? "-term$term" : '');
            sheet_download("invoices-$suffix.csv",
                ['Invoice ref', 'Admission no', 'Student', 'Class', 'Fee', 'Session', 'Term', 'Amount (NGN)', 'Paid (NGN)', 'Balance (NGN)', 'Status'],
                $rows);

        case 'results':
            require_once __DIR__ . '/assessments/broadsheet-data.php';
            $classId = (int) ($_GET['class_id'] ?? 0);
            $session = (string) ($_GET['session'] ?? $curr_session);
            $term = (int) ($_GET['term'] ?? 1);
            if (!$classId || $term < 1 || $term > 3) {
                throw new RuntimeException('Choose a class, academic year and term.');
            }
            $data = broadsheet_build($pdo, $classId, $session, $term);
            $header = ['Position', 'Admission no', 'Student'];
            foreach ($data['subjects'] as $s) {
                $header[] = $s;
                $header[] = $s . ' grade';
            }
            array_push($header, 'Total', 'Average', 'Subjects with marks');
            $rows = [];
            foreach ($data['students'] as $r) {
                $line = [broadsheet_ordinal($r['position']), $r['admission_no'], $r['name']];
                foreach ($data['subjects'] as $sid => $_) {
                    $line[] = $r['scores'][$sid] === null ? '' : round($r['scores'][$sid], 2);
                    $line[] = $r['grades'][$sid];
                }
                array_push($line, round($r['total'], 2), $r['average'] === null ? '' : round($r['average'], 2), $r['subjects_taken']);
                $rows[] = $line;
            }
            $name = preg_replace('/[^A-Za-z0-9]+/', '-', (string) $data['class']) . '-' . str_replace('/', '-', $session) . "-term$term";
            sheet_download("results-$name.csv", $header, $rows);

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
