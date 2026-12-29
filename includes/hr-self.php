<?php
/**
 * What a signed-in staff member sees and changes about themselves, shared by the
 * staff portal (staffs/profile) and the admin portal (admin/profile), so both
 * follow the same rules: own profile, own attendance and own penalties.
 * Leave and payslips have their rules in includes/hr.php.
 */
require_once __DIR__ . '/hr.php';
require_once __DIR__ . '/staff-files.php';
require_once __DIR__ . '/notices.php';
require_once __DIR__ . '/activity-log.php';
require_once __DIR__ . '/password-again.php';

if (!function_exists('hr_self_record')) {

    /** The person's staff record with their department and designation names, or null. */
    function hr_self_record(PDO $pdo, int $staffId): ?array
    {
        $st = $pdo->prepare('SELECT s.*, ds.designation, ds.salary AS designation_salary, d.department
            FROM staffs s
            LEFT JOIN designations ds ON ds.id = s.designation_id
            LEFT JOIN departments d ON d.id = COALESCE(s.department_id, ds.department_id)
            WHERE s.id = ?');
        $st->execute([$staffId]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** A newly typed bank account number without its spaces, or null when it is not 10 digits. */
    function hr_account_number(string $typed): ?string
    {
        $n = preg_replace('/[\s-]+/', '', $typed);
        return preg_match('/^\d{10}$/D', $n) ? $n : null;
    }

    /**
     * Saves the person's own profile form (same checks as HR > Staff). Only the fields below can
     * be changed here; fields missing from $post are left as they are. All or nothing: returns
     * what is wrong, or '' when it was saved.
     */
    function hr_self_profile_save(PDO $pdo, int $staffId, array $post, $photo = null): string
    {
        $staff = hr_self_record($pdo, $staffId);
        if (!$staff) {
            return 'Your staff record was not found.';
        }
        $limits = ['first_name' => 255, 'last_name' => 255, 'email' => 255, 'mobile_number' => 30, 'emergency_contact' => 30,
            'current_address' => 5000, 'permanent_address' => 5000, 'qualifications' => 5000, 'experience' => 5000,
            'bank_name' => 255, 'account_name' => 255, 'account_number' => 50];
        $new = [];
        foreach ($limits as $f => $max) {
            if (isset($post[$f]) && is_string($post[$f])) {
                $v = mb_substr(trim($post[$f]), 0, $max);
                if ($v !== trim((string) $staff[$f])) {
                    $new[$f] = $v === '' ? null : $v;
                }
            }
        }
        // Each rule applies only to what is being changed, so an old record can still be saved.
        foreach (['first_name' => 'first name', 'last_name' => 'last name'] as $f => $what) {
            if (array_key_exists($f, $new) && $new[$f] === null) {
                return "Please enter your $what.";
            }
        }
        if (array_key_exists('email', $new)) { // what they sign in with
            if (!filter_var((string) $new['email'], FILTER_VALIDATE_EMAIL)) {
                return 'Please enter a valid email address.';
            }
            $dup = $pdo->prepare('SELECT 1 FROM staffs WHERE email = ? AND id <> ? LIMIT 1');
            $dup->execute([$new['email'], $staffId]);
            if ($dup->fetchColumn()) {
                return 'That email address is already used by another staff member.';
            }
        }
        foreach (['mobile_number' => 'mobile number', 'emergency_contact' => 'emergency contact number'] as $f => $what) {
            if (!array_key_exists($f, $new)) {
                continue;
            }
            // Stored the way HR > Staff stores it: digits, with an optional leading +.
            $new[$f] = preg_replace('/(?!^\+)[^\d]/', '', (string) $new[$f]);
            if ($new[$f] === '' && $f === 'emergency_contact') {
                $new[$f] = null;
            } elseif (!preg_match('/^\+?\d{10,15}$/', $new[$f])) {
                return "Enter a valid $what (10 to 15 digits).";
            }
        }
        if (isset($new['account_number'])) { // pay goes here: Nigerian account numbers have 10 digits
            $new['account_number'] = hr_account_number($new['account_number']);
            if ($new['account_number'] === null) {
                return 'An account number has 10 digits. Please check it and try again.';
            }
            if ($new['account_number'] === trim((string) $staff['account_number'])) { // only typed with spaces
                unset($new['account_number']);
            }
        }
        if (isset($new['mobile_number'])) {
            $dup = $pdo->prepare('SELECT 1 FROM staffs WHERE mobile_number = ? AND id <> ? LIMIT 1');
            $dup->execute([$new['mobile_number'], $staffId]);
            if ($dup->fetchColumn()) {
                return 'That mobile number is already used by another staff member.';
            }
        }
        // Pay goes to this account: somebody else at an open computer must not change it.
        $bank = array_intersect_key($new, ['bank_name' => 1, 'account_name' => 1, 'account_number' => 1]);
        if ($bank) {
            $wrong = password_again_problem($pdo, $staffId, $post['bank_password'] ?? '', 'bank',
                'Please type your password to change your bank details. Nothing was saved yet.', 'or ask the school office to change your bank details');
            if ($wrong !== '') {
                return $wrong;
            }
        }
        if (is_array($photo) && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $r = staff_photo_save($pdo, $staffId, $photo);
            if (!$r['ok']) {
                return $r['message'] . ' Nothing was saved.';
            }
        }
        if ($new) {
            $pdo->prepare('UPDATE staffs SET ' . implode(', ', array_map(fn($f) => "$f = ?", array_keys($new))) . ' WHERE id = ?')
                ->execute([...array_values($new), $staffId]);
            // Pay goes to this account, so a stolen login must not go unseen. Never the numbers.
            if ($bank) {
                $portal = ($_SESSION['portal'] ?? '') === 'admin' ? 'admin' : 'staffs';
                activity_log($pdo, $portal, $staffId, trim($staff['first_name'] . ' ' . $staff['last_name']), 'Own bank details changed', 'profile/edit_profile.php', bank_change_words($staff, $bank));
            }
            $what = array_filter(['bank' => $bank ? 'bank details' : '',
                'email' => isset($new['email']) ? 'email address' : '',
                'phone' => ($new['mobile_number'] ?? '') !== '' && $new['mobile_number'] !== preg_replace('/(?!^\+)[^\d]/', '', trim((string) $staff['mobile_number'])) ? 'phone number' : '']);
            if ($what) {
                $list = count($what) > 1 ? implode(', ', array_slice($what, 0, -1)) . ' and ' . end($what) : end($what);
                notice_owners($pdo, 'staff_change', isset($what['bank']) ? 'Bank details changed' : 'Staff details changed',
                    [trim($staff['first_name'] . ' ' . $staff['last_name']) . " changed their $list." . (isset($what['bank']) ? ' Check with them before the next pay.' : ''),
                        'A member of staff changed their ' . $list . '. Open the app to check.'],
                    'hr/staff.php?id=' . $staffId, $staffId . '-' . implode('-', array_keys($what)));
            }
        }
        // The name and email shown at the top of every page come from the session.
        foreach (['first_name', 'last_name', 'email'] as $f) {
            if (isset($new[$f])) {
                $_SESSION[$f] = $new[$f];
            }
        }
        return '';
    }

    /**
     * The person's attendance, one row per day (newest first), with approved leave shown:
     * 'days' => [['date', 'status', 'check_in', 'check_out', 'working_hours', 'notes', 'leave' => bool], ...]
     * plus counts: attended (present, late or half day), late, absent (not on leave), leave, percentage.
     * $from limits it to days from that date on.
     */
    function hr_self_attendance(PDO $pdo, int $staffId, string $from = '2000-01-01'): array
    {
        // SELECT *: an older database may not have every column yet.
        $st = $pdo->prepare('SELECT * FROM staffs_attendance
            WHERE staff_id = ? AND date >= ? ORDER BY id');
        $st->execute([$staffId, $from]);
        $days = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $days[$r['date']] = $r + ['check_in' => null, 'check_out' => null, 'working_hours' => null, 'notes' => null, 'leave' => false]; // two rows for one day: the latest counts, as in HR's summary
        }
        try {
            hr_ensure($pdo);
            $onLeave = array_keys(hr_leave_dates($pdo, $staffId, $from, date('Y-m-d')));
        } catch (Throwable $e) {
            error_log('hr_self_attendance leave: ' . $e->getMessage());
            $onLeave = [];
        }
        foreach ($onLeave as $d) {
            if (isset($days[$d])) {
                $days[$d]['leave'] = $days[$d]['status'] === 'absent';
            } elseif ((int) date('N', strtotime($d)) <= 5) {
                $days[$d] = ['date' => $d, 'status' => 'on leave', 'check_in' => null, 'check_out' => null,
                    'working_hours' => null, 'notes' => 'Approved leave', 'leave' => true];
            }
        }
        krsort($days);
        $out = ['days' => array_values($days), 'attended' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0];
        foreach ($days as $r) {
            if ($r['leave']) {
                $out['leave']++;
            } elseif ($r['status'] === 'absent') {
                $out['absent']++;
            } else {
                $out['attended']++;
                $out['late'] += $r['status'] === 'late' ? 1 : 0;
            }
        }
        $counted = $out['attended'] + $out['absent'];
        $out['percentage'] = $counted ? round($out['attended'] / $counted * 100, 1) : 0;
        return $out;
    }

    /** The person's penalties, recorded by HR or taken from attendance (what HR > Penalties lists for them), newest first. */
    function hr_self_penalties(PDO $pdo, int $staffId): array
    {
        $rows = hr_all_penalties($pdo, $staffId);
        usort($rows, fn($a, $b) => strcmp((string) $b['date'], (string) $a['date']));
        return $rows;
    }

    /** The person's own paid payslips, newest first. Unpaid ones may still change, so they are not shown. */
    function hr_self_payslips(PDO $pdo, int $staffId): array
    {
        $st = $pdo->prepare("SELECT p.id, DATE_FORMAT(p.month, '%Y-%m') AS ym, p.basic_salary + p.total_allowances AS gross,
                p.total_deductions, p.net_salary, p.status,
                COALESCE((SELECT MAX(pp.payment_date) FROM payroll_payments pp WHERE pp.payroll_id = p.id AND pp.status <> 'failed'), p.payment_date) AS paid_on
            FROM payroll p WHERE p.staff_id = ? AND p.status = 'paid' ORDER BY p.month DESC");
        $st->execute([$staffId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * The person's loans with 'repaid' and 'balance' as on their paid payslips. What an unpaid payslip
     * will take is apart in 'waiting' (HR > Loans already counts it) and 'waiting_text' says it in words.
     */
    function hr_self_loans(PDO $pdo, int $staffId): array
    {
        $st = $pdo->prepare("SELECT l.*, (SELECT COALESCE(SUM(r.amount), 0) FROM staff_loan_repayments r WHERE r.loan_id = l.id) AS taken
            FROM staff_loans l WHERE l.staff_id = ? ORDER BY l.start_month, l.id");
        $st->execute([$staffId]);
        $wait = $pdo->prepare("SELECT p.month, SUM(r.amount) AS amount FROM staff_loan_repayments r
            JOIN payroll p ON p.id = r.payroll_id AND p.status = 'pending' WHERE r.loan_id = ? GROUP BY p.month ORDER BY p.month");
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $l) {
            $wait->execute([$l['id']]);
            $months = $wait->fetchAll(PDO::FETCH_ASSOC);
            // Closed loans are over, except one whose last instalment is still on an unpaid payslip.
            if ($l['status'] !== 'active' && (!$months || (float) $l['taken'] < (float) $l['amount'])) {
                continue;
            }
            $l['waiting'] = round((float) array_sum(array_column($months, 'amount')), 2);
            $l['waiting_text'] = implode('; ', array_map(fn($m) => date('F', strtotime((string) $m['month'])) . ': ₦' . number_format((float) $m['amount'], 2)
                . ' will be taken when this pay is made', $months));
            $l['repaid'] = round((float) $l['taken'] - $l['waiting'], 2);
            $l['balance'] = max(0.0, round((float) $l['amount'] - $l['repaid'], 2));
            $out[] = $l;
        }
        return $out;
    }

    /** Last day of a leave row as stored, or null when its dates are unusable. */
    function hr_self_leave_end(array $r): ?string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r['start_date'])) {
            return null;
        }
        return hr_leave_end($r['start_date'], ($r['end_date'] ?? '') ?: null, isset($r['days']) ? (int) $r['days'] : null,
            isset($r['cat_days']) ? (int) $r['cat_days'] : null);
    }
}
