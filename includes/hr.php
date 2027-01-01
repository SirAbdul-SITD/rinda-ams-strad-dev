<?php
/**
 * HR and payroll rules shared by the super-admin HR module and the staff
 * portal.
 *
 * A payslip for one staff member and month is worked out like this:
 *
 *   Earnings   basic salary (staff record, else the designation's salary)
 *              + that staff member's recurring allowances (Salary Structure)
 *   Deductions pension (employee %, of basic + pensionable allowances)  [optional]
 *              NHF (% of basic)                                        [optional]
 *              PAYE from the yearly tax bands, after pension and NHF   [optional]
 *              recurring deductions (co-operative, union dues, ...)
 *              unpaid absence (absent days not covered by leave)       [optional]
 *              unpaid penalties up to the end of the month             [optional]
 *              loan / salary-advance instalments
 *
 * Penalties and loan instalments that would push net pay below zero are left
 * for the next month instead of producing a negative payslip. The other lines are
 * cut to the pay that is left, with a note, so gross - deductions is always the net.
 *
 * Every line is stored (payroll_allowances / payroll_deductions), so a payslip
 * shows exactly what was paid even if salaries or settings change later.
 * Tax and statutory rates are settings because schools must confirm them with
 * their accountant; all three are off until switched on in Payroll Settings.
 */

require_once __DIR__ . '/table-make.php';

if (!function_exists('hr_ensure')) {

    /** Nigeria Tax Act 2025 personal income tax bands (annual, from January 2026). */
    define('HR_DEFAULT_PAYE_BANDS', [
        [800000, 0], [3000000, 15], [12000000, 18], [25000000, 21], [50000000, 23], [null, 25],
    ]);

    define('HR_DEFAULT_SETTINGS', [
        'pension_on' => '0',
        'pension_employee_rate' => '8',
        'pension_employer_rate' => '10',
        'nhf_on' => '0',
        'nhf_rate' => '2.5',
        'paye_on' => '0',
        'paye_bands' => '',              // JSON; empty = HR_DEFAULT_PAYE_BANDS
        'penalties_to_payroll' => '1',
        'absence_deduction_on' => '0',
        'late_fine' => '0',              // naira per late day from attendance; 0 = off
        'late_free_days' => '0',         // late days each month that are not charged
        'work_start' => '08:00',
        'late_after' => '08:15',
        'tomprint_url' => '',            // fingerprint device server (optional)
        'tomprint_key' => '',
        'tomprint_device' => '',
        'payroll_to_expenses' => '0',    // Payroll offers "Also add to School Expenses": was it ticked last time?
        'payroll_cost' => 'full',        // full = pay before tax, pension and loans; net = take-home pay (includes/payroll-expenses.php)
    ]);

    function hr_column_exists(PDO $pdo, string $table, string $column): bool
    {
        $st = $pdo->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $st->execute([$table, $column]);
        return (bool) $st->fetchColumn();
    }

    function hr_add_column(PDO $pdo, string $table, string $column, string $definition): void
    {
        if (!hr_column_exists($pdo, $table, $column)) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
    }

    /** Creates/extends the HR tables (also done by the migration). Cheap after the first call per session. */
    function hr_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done || (isset($_SESSION['hr_schema_v']) && $_SESSION['hr_schema_v'] === 5)) {
            $done = true;
            return;
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS hr_settings (
            name VARCHAR(60) NOT NULL PRIMARY KEY,
            value TEXT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS allowances (
            id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS deductions (
            id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS staff_allowances (
            id INT AUTO_INCREMENT PRIMARY KEY, staff_id INT NOT NULL, allowance_id INT NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0, status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_staff (staff_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS staff_deductions (
            id INT AUTO_INCREMENT PRIMARY KEY, staff_id INT NOT NULL, deduction_id INT NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0, status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_staff (staff_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS payroll (
            id INT AUTO_INCREMENT PRIMARY KEY, staff_id INT NOT NULL, month DATE NOT NULL,
            basic_salary DECIMAL(12,2) NOT NULL, total_allowances DECIMAL(12,2) DEFAULT 0,
            total_deductions DECIMAL(12,2) DEFAULT 0, net_salary DECIMAL(12,2) NOT NULL,
            status ENUM('pending','paid') DEFAULT 'pending', payment_date DATE NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_payroll (staff_id, month)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS payroll_allowances (
            id INT AUTO_INCREMENT PRIMARY KEY, payroll_id INT NOT NULL, allowance_type VARCHAR(50) NOT NULL,
            amount DECIMAL(12,2) NOT NULL, description TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY payroll_id (payroll_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS payroll_deductions (
            id INT AUTO_INCREMENT PRIMARY KEY, payroll_id INT NOT NULL, deduction_type VARCHAR(50) NOT NULL,
            amount DECIMAL(12,2) NOT NULL, description TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY payroll_id (payroll_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS payroll_payments (
            id INT AUTO_INCREMENT PRIMARY KEY, payroll_id INT NOT NULL, amount DECIMAL(12,2) NOT NULL,
            payment_date DATE NOT NULL, payment_method VARCHAR(50) NOT NULL, reference_number VARCHAR(100) NULL,
            status ENUM('pending','completed','failed') DEFAULT 'pending', notes TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY payroll_id (payroll_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS staff_loans (
            id INT AUTO_INCREMENT PRIMARY KEY,
            staff_id INT NOT NULL,
            kind ENUM('loan','advance') NOT NULL DEFAULT 'loan',
            amount DECIMAL(12,2) NOT NULL,
            monthly DECIMAL(12,2) NOT NULL,
            start_month DATE NOT NULL,
            note VARCHAR(255) NULL,
            status ENUM('active','closed') NOT NULL DEFAULT 'active',
            created_by INT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_staff (staff_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS staff_loan_repayments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            loan_id INT NOT NULL,
            payroll_id INT NULL,
            amount DECIMAL(12,2) NOT NULL,
            paid_on DATE NOT NULL,
            note VARCHAR(255) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_loan (loan_id), KEY idx_payroll (payroll_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        hr_add_column($pdo, 'allowances', 'pensionable', 'TINYINT(1) NOT NULL DEFAULT 0');
        hr_add_column($pdo, 'allowances', 'taxable', 'TINYINT(1) NOT NULL DEFAULT 1');
        hr_add_column($pdo, 'payroll', 'employer_pension', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
        hr_add_column($pdo, 'payroll', 'notes', 'VARCHAR(500) NULL');
        hr_add_column($pdo, 'penalties', 'payroll_id', 'INT NULL');
        hr_add_column($pdo, 'leave_applications', 'days', 'INT NULL');
        hr_add_column($pdo, 'leave_applications', 'decided_by', 'INT NULL');
        hr_add_column($pdo, 'leave_applications', 'decided_at', 'DATETIME NULL');
        hr_add_column($pdo, 'leave_applications', 'decision_note', 'VARCHAR(500) NULL');
        hr_add_column($pdo, 'staffs', 'pension_pfa', 'VARCHAR(120) NULL');
        hr_add_column($pdo, 'staffs', 'pension_pin', 'VARCHAR(40) NULL');
        hr_add_column($pdo, 'staffs', 'tax_id', 'VARCHAR(40) NULL');
        hr_add_column($pdo, 'staffs', 'annual_rent', 'DECIMAL(12,2) NULL');
        // Where an attendance row came from: manual (HR), fingerprint (file import) or device (live API).
        if (!hr_column_exists($pdo, 'staffs_attendance', 'source')) {
            $pdo->exec("ALTER TABLE staffs_attendance ADD COLUMN source VARCHAR(20) NULL DEFAULT NULL");
            $pdo->exec("UPDATE staffs_attendance SET source = 'fingerprint' WHERE notes IN ('Fingerprint', 'No fingerprint')");
        }
        // One row per staff per day. Older data may hold duplicates: the key is then simply not
        // added and nothing is deleted. The owner can remove the duplicates (keeping the latest)
        // with the optional clean-up in Settings > Database update.
        $hasKey = $pdo->query("SHOW INDEX FROM staffs_attendance WHERE Key_name = 'uq_staff_date'")->fetch();
        if (!$hasKey && !$pdo->query('SELECT 1 FROM staffs_attendance GROUP BY staff_id, date HAVING COUNT(*) > 1 LIMIT 1')->fetch()) {
            try {
                $pdo->exec('ALTER TABLE staffs_attendance ADD UNIQUE KEY uq_staff_date (staff_id, date)');
            } catch (PDOException $e) {
                error_log('hr_ensure: ' . $e->getMessage()); // everything works without the key too
            }
        }

        // How much of each fine each payslip took, so a fine bigger than one month's
        // net pay can be taken over several months. Fines already linked to a
        // payslip before this existed count as taken in full by that payslip.
        table_make($pdo, "CREATE TABLE IF NOT EXISTS penalty_deductions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            penalty_id INT NOT NULL,
            payroll_id INT NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_penalty (penalty_id), KEY idx_payroll (payroll_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("INSERT INTO penalty_deductions (penalty_id, payroll_id, amount)
            SELECT p.id, p.payroll_id, p.amount FROM penalties p
             WHERE p.payroll_id IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM penalty_deductions d WHERE d.penalty_id = p.id)");

        $done = true;
        $_SESSION['hr_schema_v'] = 5;
    }

    function hr_settings(PDO $pdo): array
    {
        $s = HR_DEFAULT_SETTINGS;
        try {
            foreach ($pdo->query('SELECT name, value FROM hr_settings') as $r) {
                if (array_key_exists($r['name'], $s)) {
                    $s[$r['name']] = (string) $r['value'];
                }
            }
        } catch (Throwable $e) {
            // table not created yet: defaults
        }
        return $s;
    }

    function hr_settings_save(PDO $pdo, array $values): void
    {
        $st = $pdo->prepare('INSERT INTO hr_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
        foreach ($values as $k => $v) {
            if (array_key_exists($k, HR_DEFAULT_SETTINGS)) {
                $st->execute([$k, (string) $v]);
            }
        }
    }

    /** [[upper limit or null, rate%], ...] ascending. */
    function hr_paye_bands(array $settings): array
    {
        $bands = json_decode((string) ($settings['paye_bands'] ?? ''), true);
        if (!is_array($bands) || !$bands) {
            return HR_DEFAULT_PAYE_BANDS;
        }
        $out = [];
        foreach ($bands as $b) {
            if (is_array($b) && count($b) === 2 && is_numeric($b[1])) {
                $out[] = [$b[0] === null || $b[0] === '' ? null : (float) $b[0], (float) $b[1]];
            }
        }
        return $out ?: HR_DEFAULT_PAYE_BANDS;
    }

    /** Annual tax on annual taxable income using cumulative bands. */
    function hr_paye_annual(float $taxable, array $bands): float
    {
        $tax = 0.0;
        $lower = 0.0;
        foreach ($bands as [$upper, $rate]) {
            if ($taxable <= $lower) {
                break;
            }
            $top = $upper === null ? $taxable : min($taxable, (float) $upper);
            $tax += max(0.0, $top - $lower) * $rate / 100;
            if ($upper === null) {
                break;
            }
            $lower = (float) $upper;
        }
        return round($tax, 2);
    }

    /** Monday-Friday days between two dates, inclusive. */
    function hr_working_days(string $from, string $to): int
    {
        $d = new DateTime($from);
        $end = new DateTime($to);
        $n = 0;
        while ($d <= $end) {
            if ((int) $d->format('N') <= 5) {
                $n++;
            }
            $d->modify('+1 day');
        }
        return $n;
    }

    /** Last day of a leave: the stored end date, else start + (days or the category's days) working days. */
    function hr_leave_end(string $start, ?string $end, ?int $days, ?int $categoryDays): ?string
    {
        if ($end && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            return $end;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            return null;
        }
        $n = max(1, (int) ($days ?: $categoryDays ?: 1));
        $d = new DateTime($start);
        while ((int) $d->format('N') > 5) {
            $d->modify('+1 day');
        }
        $count = 1;
        while ($count < $n) {
            $d->modify('+1 day');
            if ((int) $d->format('N') <= 5) {
                $count++;
            }
        }
        return $d->format('Y-m-d');
    }

    /** Dates (Y-m-d) a staff member is on approved leave between $from and $to. */
    function hr_leave_dates(PDO $pdo, int $staffId, string $from, string $to): array
    {
        $st = $pdo->prepare("SELECT la.start_date, la.end_date, la.days, lc.days AS cat_days
            FROM leave_applications la LEFT JOIN leave_categories lc ON lc.id = la.category_id
            WHERE la.staff_id = ? AND LOWER(la.status) = 'approved'");
        $st->execute([$staffId]);
        $dates = [];
        foreach ($st as $r) {
            $start = (string) $r['start_date'];
            $end = hr_leave_end($start, $r['end_date'] ?: null, $r['days'] !== null ? (int) $r['days'] : null, $r['cat_days'] !== null ? (int) $r['cat_days'] : null);
            if (!$end || $end < $from || $start > $to) {
                continue;
            }
            $d = new DateTime(max($start, $from));
            $last = new DateTime(min($end, $to));
            while ($d <= $last) {
                $dates[$d->format('Y-m-d')] = true;
                $d->modify('+1 day');
            }
        }
        return $dates;
    }

    /** Outstanding balance of a loan. */
    function hr_loan_balance(PDO $pdo, int $loanId, float $amount): float
    {
        $st = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM staff_loan_repayments WHERE loan_id = ?');
        $st->execute([$loanId]);
        return round(max(0.0, $amount - (float) $st->fetchColumn()), 2);
    }

    /** Basic salary for a staff row (own salary, else the designation's). */
    function hr_basic_salary(PDO $pdo, int $staffId): float
    {
        $st = $pdo->prepare('SELECT COALESCE(s.salary, ds.salary, 0) FROM staffs s LEFT JOIN designations ds ON ds.id = s.designation_id WHERE s.id = ?');
        $st->execute([$staffId]);
        return (float) $st->fetchColumn();
    }

    /**
     * Works out one payslip without saving it.
     * $month is 'Y-m'. Returns basic, earnings[], deductions[], gross, deductions_total, net, employer_pension, notes[],
     * and short: how much of the fixed deductions did not fit in the pay (0 on a normal payslip).
     * Each deduction: ['type' => pension|nhf|paye|recurring|absence|late|penalty|loan, 'label' => ..., 'amount' => ..., 'ref' => id|null]
     */
    function hr_compute(PDO $pdo, int $staffId, string $month, array $settings): array
    {
        $first = $month . '-01';
        $last = date('Y-m-t', strtotime($first));
        $basic = round(hr_basic_salary($pdo, $staffId), 2);

        $earnings = [];
        $pensionBase = $basic;
        $taxableMonthly = $basic;
        $st = $pdo->prepare("SELECT a.name, a.pensionable, a.taxable, sa.amount
            FROM staff_allowances sa JOIN allowances a ON a.id = sa.allowance_id
            WHERE sa.staff_id = ? AND sa.status = 'active' AND a.status = 'active' AND sa.amount > 0 ORDER BY a.name");
        $st->execute([$staffId]);
        foreach ($st as $r) {
            $amt = round((float) $r['amount'], 2);
            $earnings[] = ['label' => (string) $r['name'], 'amount' => $amt];
            if ((int) $r['pensionable']) $pensionBase += $amt;
            if ((int) $r['taxable']) $taxableMonthly += $amt;
        }
        $gross = round($basic + array_sum(array_column($earnings, 'amount')), 2);

        $ded = [];
        $notes = [];
        $employerPension = 0.0;
        $pension = 0.0;
        $nhf = 0.0;
        if ($settings['pension_on'] === '1' && $pensionBase > 0) {
            $pension = round($pensionBase * (float) $settings['pension_employee_rate'] / 100, 2);
            $employerPension = round($pensionBase * (float) $settings['pension_employer_rate'] / 100, 2);
            $ded[] = ['type' => 'pension', 'label' => 'Pension (' . (float) $settings['pension_employee_rate'] . '%)', 'amount' => $pension, 'ref' => null];
        }
        if ($settings['nhf_on'] === '1' && $basic > 0) {
            $nhf = round($basic * (float) $settings['nhf_rate'] / 100, 2);
            $ded[] = ['type' => 'nhf', 'label' => 'NHF (' . (float) $settings['nhf_rate'] . '%)', 'amount' => $nhf, 'ref' => null];
        }
        if ($settings['paye_on'] === '1' && $taxableMonthly > 0) {
            $rentSt = $pdo->prepare('SELECT annual_rent FROM staffs WHERE id = ?');
            $rentSt->execute([$staffId]);
            $rentRelief = min(500000.0, max(0.0, (float) $rentSt->fetchColumn()) * 0.2);
            $annualTaxable = max(0.0, ($taxableMonthly - $pension - $nhf) * 12 - $rentRelief);
            $paye = round(hr_paye_annual($annualTaxable, hr_paye_bands($settings)) / 12, 2);
            if ($paye > 0) {
                $ded[] = ['type' => 'paye', 'label' => 'PAYE tax', 'amount' => $paye, 'ref' => null];
            }
        }

        $st = $pdo->prepare("SELECT d.name, sd.amount FROM staff_deductions sd JOIN deductions d ON d.id = sd.deduction_id
            WHERE sd.staff_id = ? AND sd.status = 'active' AND d.status = 'active' AND sd.amount > 0 ORDER BY d.name");
        $st->execute([$staffId]);
        foreach ($st as $r) {
            $ded[] = ['type' => 'recurring', 'label' => (string) $r['name'], 'amount' => round((float) $r['amount'], 2), 'ref' => null];
        }

        if ($settings['absence_deduction_on'] === '1' && $basic > 0) {
            $st = $pdo->prepare("SELECT date FROM staffs_attendance WHERE staff_id = ? AND status = 'absent' AND date BETWEEN ? AND ?");
            $st->execute([$staffId, $first, $last]);
            $absent = array_column($st->fetchAll(PDO::FETCH_ASSOC), 'date');
            $onLeave = hr_leave_dates($pdo, $staffId, $first, $last);
            // Unpaid time only. Fines are separate: any penalty recorded for the same
            // day is charged as well, because HR chose to record it.
            $unpaid = count(array_filter($absent, fn($d) => !isset($onLeave[$d])));
            $workDays = max(1, hr_working_days($first, $last));
            if ($unpaid > 0) {
                $ded[] = ['type' => 'absence', 'label' => "Unpaid absence ($unpaid day" . ($unpaid === 1 ? '' : 's') . ')',
                    'amount' => round($basic / $workDays * $unpaid, 2), 'ref' => null];
            }
        }

        // Late arrivals, straight from attendance: a fixed amount per late day,
        // after the month's free late days. Days on approved leave are never charged.
        $lateFine = (float) ($settings['late_fine'] ?? 0);
        if ($lateFine > 0) {
            $st = $pdo->prepare("SELECT DISTINCT date FROM staffs_attendance WHERE staff_id = ? AND status = 'late' AND date BETWEEN ? AND ?");
            $st->execute([$staffId, $first, $last]);
            $lateDays = array_column($st->fetchAll(PDO::FETCH_ASSOC), 'date');
            $onLeave = $onLeave ?? hr_leave_dates($pdo, $staffId, $first, $last);
            $late = count(array_filter($lateDays, fn($d) => !isset($onLeave[$d])));
            $free = max(0, (int) ($settings['late_free_days'] ?? 0));
            $charged = max(0, $late - $free);
            if ($charged > 0) {
                $label = "Late arrival ($charged day" . ($charged === 1 ? '' : 's') . ' × ₦' . number_format($lateFine) . ')';
                if ($free > 0) {
                    $label .= " – $late late, first $free free";
                }
                $ded[] = ['type' => 'late', 'label' => $label, 'amount' => round($lateFine * $charged, 2), 'ref' => null];
            }
        }

        // Nobody can have more taken than they earn: lines that do not fit are cut to the pay that is left.
        $short = 0.0;
        if (round(array_sum(array_column($ded, 'amount')), 2) > $gross) {
            $left = $gross;
            foreach ($ded as $i => $d) {
                $take = round(min((float) $d['amount'], max(0.0, $left)), 2);
                $miss = round((float) $d['amount'] - $take, 2);
                $left -= $take;
                if ($miss <= 0) {
                    continue;
                }
                $short += $miss;
                $notes[] = $d['label'] . ': ' . ($take > 0 ? 'only ₦' . number_format($take, 2) . ' of ₦' . number_format((float) $d['amount'], 2) . ' fitted in the pay; ' : 'no pay left; ')
                    . '₦' . number_format($miss, 2) . ' was not taken';
                $ded[$i]['amount'] = $take;
            }
            $ded = array_values(array_filter($ded, fn($d) => $d['amount'] > 0));
        }

        // Fixed items first; penalties and loans only while net pay stays above zero.
        $room = $gross - array_sum(array_column($ded, 'amount'));
        if ($settings['penalties_to_payroll'] === '1') {
            // Outstanding = the fine minus what payslips (paid or not yet paid) have already taken.
            $st = $pdo->prepare("SELECT p.id, p.amount, COALESCE(pt.type_name, p.type) AS name, p.date,
                       p.amount - COALESCE((SELECT SUM(d.amount) FROM penalty_deductions d WHERE d.penalty_id = p.id), 0) AS due
                FROM penalties p LEFT JOIN penalty_types pt ON pt.id = p.penalty_type_id
                WHERE p.staff_id = ? AND p.status IN ('active', 'pending') AND p.amount > 0 AND p.date <= ?
                ORDER BY p.date, p.id");
            $st->execute([$staffId, $last]);
            foreach ($st as $r) {
                $due = round((float) $r['due'], 2);
                if ($due <= 0) {
                    continue;
                }
                $label = 'Penalty: ' . $r['name'] . ' (' . date('j M', strtotime((string) $r['date'])) . ')';
                $amt = $due;
                if ($amt > $room) {
                    // Take what fits; the rest waits for the next payslip.
                    $amt = round(max(0.0, $room), 2);
                    if ($amt <= 0) {
                        $notes[] = 'Penalty "' . $r['name'] . '": no net pay left this month, ₦' . number_format($due, 2) . ' carried to next month';
                        continue;
                    }
                    $notes[] = 'Penalty "' . $r['name'] . '": only ₦' . number_format($amt, 2) . ' of ₦' . number_format($due, 2)
                        . ' fitted in net pay; ₦' . number_format($due - $amt, 2) . ' carried to next month';
                    $label .= ' – part, ₦' . number_format($due - $amt, 2) . ' left';
                } elseif ($due < (float) $r['amount']) {
                    $label .= ' – balance';
                }
                $ded[] = ['type' => 'penalty', 'label' => $label, 'amount' => $amt, 'ref' => (int) $r['id']];
                $room -= $amt;
            }
        }
        $st = $pdo->prepare("SELECT id, kind, amount, monthly FROM staff_loans WHERE staff_id = ? AND status = 'active' AND start_month <= ? ORDER BY start_month, id");
        $st->execute([$staffId, $first]);
        foreach ($st as $r) {
            $balance = hr_loan_balance($pdo, (int) $r['id'], (float) $r['amount']);
            $amt = round(min((float) $r['monthly'], $balance), 2);
            if ($amt <= 0) {
                continue;
            }
            $what = $r['kind'] === 'advance' ? 'Salary advance' : 'Loan';
            if ($amt > $room) {
                // Take as much as the net pay allows rather than nothing, so a
                // large advance is still recovered over the following months.
                $part = round(max(0.0, $room), 2);
                if ($part <= 0) {
                    $notes[] = "$what: no net pay left this month, ₦" . number_format($amt, 2) . ' carried to next month';
                    continue;
                }
                $notes[] = "$what: only ₦" . number_format($part, 2) . ' of the ₦' . number_format($amt, 2)
                    . ' due fitted in net pay; ₦' . number_format($amt - $part, 2) . ' carried to next month';
                $amt = $part;
            }
            $label = "$what repayment (balance after: ₦" . number_format($balance - $amt, 2) . ')';
            $ded[] = ['type' => 'loan', 'label' => $label, 'amount' => $amt, 'ref' => (int) $r['id']];
            $room -= $amt;
        }

        $dedTotal = round(array_sum(array_column($ded, 'amount')), 2);
        return [
            'basic' => $basic,
            'earnings' => $earnings,
            'gross' => $gross,
            'deductions' => $ded,
            'deductions_total' => $dedTotal,
            'net' => round(max(0.0, $gross - $dedTotal), 2),
            'employer_pension' => $employerPension,
            'notes' => $notes,
            'short' => round($short, 2),
        ];
    }

    /**
     * Removes unpaid payroll rows (and undoes their penalty / loan links). Paid rows are never touched.
     * $activeOnly leaves the payslips of disabled staff alone (a recalculation would not make them again).
     */
    function hr_discard_pending(PDO $pdo, string $month, ?int $departmentId = null, bool $activeOnly = false): int
    {
        $sql = "SELECT p.id FROM payroll p JOIN staffs s ON s.id = p.staff_id
                LEFT JOIN designations ds ON ds.id = s.designation_id
                WHERE p.month = ? AND p.status = 'pending'";
        $args = [$month . '-01'];
        if ($activeOnly) {
            $sql .= ' AND s.status = 1';
        }
        if ($departmentId) {
            $sql .= ' AND COALESCE(s.department_id, ds.department_id) = ?';
            $args[] = $departmentId;
        }
        $st = $pdo->prepare($sql);
        $st->execute($args);
        $ids = array_map('intval', array_column($st->fetchAll(PDO::FETCH_ASSOC), 'id'));
        if (!$ids) {
            return 0;
        }
        $in = implode(',', $ids);
        $pdo->exec("DELETE FROM penalty_deductions WHERE payroll_id IN ($in)");
        // Point each fine back at the latest payslip that still holds part of it (or none).
        $pdo->exec("UPDATE penalties p SET payroll_id = (SELECT MAX(d.payroll_id) FROM penalty_deductions d WHERE d.penalty_id = p.id)
                    WHERE p.payroll_id IN ($in)");
        $pdo->exec("DELETE FROM staff_loan_repayments WHERE payroll_id IN ($in)");
        $pdo->exec("UPDATE staff_loans l SET status = 'active' WHERE status = 'closed'
                    AND amount > (SELECT COALESCE(SUM(r.amount), 0) FROM staff_loan_repayments r WHERE r.loan_id = l.id)");
        $pdo->exec("DELETE FROM payroll_allowances WHERE payroll_id IN ($in)");
        $pdo->exec("DELETE FROM payroll_deductions WHERE payroll_id IN ($in)");
        $pdo->exec("DELETE FROM payroll WHERE id IN ($in)");
        return count($ids);
    }

    /**
     * Prepares payslips for every active staff member (optionally one department)
     * who has none for the month. With $recalculate, unpaid payslips are worked out again.
     * Returns ['created' => n, 'skipped_paid' => n, 'zero' => [names without a salary]].
     */
    function hr_generate(PDO $pdo, string $month, ?int $departmentId, bool $recalculate, ?string $paymentDate = null): array
    {
        // Callers pass on what a form sent: only a real month (YYYY-MM) and, when given, a real
        // calendar date (YYYY-MM-DD) may reach the payroll tables. Nothing is touched otherwise.
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new InvalidArgumentException('Payroll month must look like 2026-01.');
        }
        $paymentDate = trim((string) $paymentDate);
        if ($paymentDate === '') {
            $paymentDate = null;
        } elseif (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $paymentDate, $pd) || !checkdate((int) $pd[2], (int) $pd[3], (int) $pd[1])) {
            throw new InvalidArgumentException('Payroll payment date must be a real date like 2026-01-31.');
        }
        hr_ensure($pdo);
        $settings = hr_settings($pdo);
        $first = $month . '-01';
        $pdo->beginTransaction();
        try {
            if ($recalculate) {
                hr_discard_pending($pdo, $month, $departmentId, true);
            }
            $sql = "SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) AS name FROM staffs s
                    LEFT JOIN designations ds ON ds.id = s.designation_id
                    WHERE s.status = 1 AND NOT EXISTS (SELECT 1 FROM payroll p WHERE p.staff_id = s.id AND p.month = ?)";
            $args = [$first];
            if ($departmentId) {
                $sql .= ' AND COALESCE(s.department_id, ds.department_id) = ?';
                $args[] = $departmentId;
            }
            $st = $pdo->prepare($sql . ' ORDER BY s.first_name, s.last_name');
            $st->execute($args);
            $staff = $st->fetchAll(PDO::FETCH_ASSOC);

            $insPay = $pdo->prepare("INSERT INTO payroll (staff_id, month, basic_salary, total_allowances, total_deductions, net_salary,
                payment_date, status, employer_pension, notes) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)");
            $insA = $pdo->prepare('INSERT INTO payroll_allowances (payroll_id, allowance_type, amount, description) VALUES (?, ?, ?, ?)');
            $insD = $pdo->prepare('INSERT INTO payroll_deductions (payroll_id, deduction_type, amount, description) VALUES (?, ?, ?, ?)');
            $linkPen = $pdo->prepare('UPDATE penalties SET payroll_id = ? WHERE id = ?');
            $penPart = $pdo->prepare('INSERT INTO penalty_deductions (penalty_id, payroll_id, amount) VALUES (?, ?, ?)');
            $repay = $pdo->prepare('INSERT INTO staff_loan_repayments (loan_id, payroll_id, amount, paid_on, note) VALUES (?, ?, ?, ?, ?)');

            $created = 0;
            $zero = [];
            foreach ($staff as $s) {
                $c = hr_compute($pdo, (int) $s['id'], $month, $settings);
                if ($c['gross'] <= 0) {
                    $zero[] = $s['name'];
                    continue;
                }
                $insPay->execute([$s['id'], $first, $c['basic'], $c['gross'] - $c['basic'], $c['deductions_total'], $c['net'],
                    $paymentDate ?: null, $c['employer_pension'], $c['notes'] ? mb_substr(implode('; ', $c['notes']), 0, 500) : null]);
                $pid = (int) $pdo->lastInsertId();
                foreach ($c['earnings'] as $e) {
                    $insA->execute([$pid, 'allowance', $e['amount'], $e['label']]);
                }
                foreach ($c['deductions'] as $d) {
                    $insD->execute([$pid, $d['type'], $d['amount'], $d['label']]);
                    if ($d['type'] === 'penalty' && $d['ref']) {
                        $penPart->execute([$d['ref'], $pid, $d['amount']]);
                        $linkPen->execute([$pid, $d['ref']]);
                    }
                    if ($d['type'] === 'loan' && $d['ref']) {
                        $repay->execute([$d['ref'], $pid, $d['amount'], date('Y-m-t', strtotime($first)), 'Payroll ' . date('F Y', strtotime($first))]);
                    }
                }
                $created++;
            }
            // Loans paid off by this run.
            $pdo->exec("UPDATE staff_loans l SET status = 'closed' WHERE status = 'active'
                        AND amount <= (SELECT COALESCE(SUM(r.amount), 0) FROM staff_loan_repayments r WHERE r.loan_id = l.id)");
            $paidCount = $pdo->prepare("SELECT COUNT(*) FROM payroll WHERE month = ? AND status = 'paid'");
            $paidCount->execute([$first]);
            $pdo->commit();
            return ['created' => $created, 'skipped_paid' => (int) $paidCount->fetchColumn(), 'zero' => $zero];
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Marks payslips paid; their penalties count as settled. Returns how many changed. */
    function hr_mark_paid(PDO $pdo, array $ids, string $date, string $method, string $reference): int
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return 0;
        }
        $n = 0;
        $paid = [];
        $pdo->beginTransaction();
        try {
            $get = $pdo->prepare("SELECT id, staff_id, month, net_salary FROM payroll WHERE id = ? AND status = 'pending' FOR UPDATE");
            $upd = $pdo->prepare("UPDATE payroll SET status = 'paid', payment_date = ? WHERE id = ?");
            $pay = $pdo->prepare("INSERT INTO payroll_payments (payroll_id, amount, payment_date, payment_method, reference_number, status)
                                  VALUES (?, ?, ?, ?, ?, 'completed')");
            // A fine is settled once paid payslips have taken all of it.
            $pen = $pdo->prepare("UPDATE penalties p SET p.status = 'resolved', p.resolved_at = NOW()
                WHERE p.status <> 'resolved'
                  AND p.id IN (SELECT d.penalty_id FROM penalty_deductions d WHERE d.payroll_id = ?)
                  AND p.amount <= (SELECT COALESCE(SUM(d2.amount), 0) FROM penalty_deductions d2
                                     JOIN payroll pr ON pr.id = d2.payroll_id AND pr.status = 'paid'
                                    WHERE d2.penalty_id = p.id)");
            foreach ($ids as $id) {
                $get->execute([$id]);
                $row = $get->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    continue;
                }
                $upd->execute([$date, $id]);
                $pay->execute([$id, $row['net_salary'], $date, $method, $reference !== '' ? $reference : null]);
                $pen->execute([$id]);
                $paid[] = $row;
                $n++;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        foreach ($paid as $row) {
            $m = date('F Y', strtotime((string) $row['month']));
            hr_notify_staff($pdo, (int) $row['staff_id'], "Your $m payslip is ready",
                "Your pay for $m has been marked as paid. Open Profile > My Payslips to see the details.",
                'payslip', 'Payslip ready', "Your payslip for $m is ready.");
        }
        return $n;
    }

    /**
     * Takes back "paid" on one payslip that was marked by mistake: it is unpaid again. The payment row
     * is kept and marked failed, fines this payslip had settled are open again, and its loan
     * instalments stay with it (as on any unpaid payslip). Returns the payslip, or null when it is not paid.
     */
    function hr_unmark_paid(PDO $pdo, int $id): ?array
    {
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT p.id, p.staff_id, p.month, p.net_salary, p.payment_date, CONCAT(s.first_name, ' ', s.last_name) AS name
                FROM payroll p JOIN staffs s ON s.id = p.staff_id WHERE p.id = ? AND p.status = 'paid' FOR UPDATE");
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $pdo->rollBack();
                return null;
            }
            // Only fines that paid payslips had taken in full; one that HR resolved by hand stays resolved.
            $pdo->prepare("UPDATE penalties p SET p.status = 'pending', p.resolved_at = NULL
                WHERE p.status = 'resolved'
                  AND p.id IN (SELECT d.penalty_id FROM penalty_deductions d WHERE d.payroll_id = ?)
                  AND p.amount <= (SELECT COALESCE(SUM(d2.amount), 0) FROM penalty_deductions d2
                                     JOIN payroll pr ON pr.id = d2.payroll_id AND pr.status = 'paid'
                                    WHERE d2.penalty_id = p.id)")->execute([$id]);
            $pdo->prepare("UPDATE payroll SET status = 'pending', payment_date = NULL WHERE id = ?")->execute([$id]);
            $pdo->prepare("UPDATE payroll_payments SET status = 'failed', notes = ? WHERE payroll_id = ? AND status <> 'failed'")
                ->execute(['Payment undone on ' . date('j M Y'), $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        $m = date('F Y', strtotime((string) $row['month']));
        hr_notify_staff($pdo, (int) $row['staff_id'], "Your $m payslip is not paid yet",
            "Your payslip for $m was marked as paid by mistake, so it is waiting for payment again. You will hear from us when it is paid.",
            'payslip', 'Payslip changed', 'There is news about your payslip.');
        return $row;
    }

    /**
     * What a staff member is still responsible for, in words ('' when nothing): shown when their
     * account is disabled, because classes, subjects and timetable stay theirs until reassigned.
     */
    function hr_staff_duties(PDO $pdo, int $staffId): string
    {
        $names = function (string $sql) use ($pdo, $staffId): array {
            try {
                $st = $pdo->prepare($sql);
                $st->execute([$staffId]);
                return $st->fetchAll(PDO::FETCH_COLUMN);
            } catch (Throwable $e) {
                return []; // a table this school does not have yet
            }
        };
        $out = [];
        if ($v = $names('SELECT DISTINCT c.class FROM assigned_classes a JOIN classes c ON c.id = a.class_id AND c.status = 1 WHERE a.teacher_id = ? ORDER BY 1')) {
            $out[] = 'class teacher of ' . implode(', ', $v);
        }
        if ($v = $names('SELECT DISTINCT sb.subject FROM subjects sb WHERE ? IN (sb.assigned, (SELECT x.teacher_id FROM assigned_subjects x WHERE x.subject_id = sb.id ORDER BY x.id DESC LIMIT 1)) AND sb.status = 1 ORDER BY 1')) {
            $out[] = 'teacher of ' . count($v) . (count($v) === 1 ? ' subject (' : ' subjects (') . implode(', ', array_slice($v, 0, 6)) . (count($v) > 6 ? ', ...' : '') . ')';
        }
        $n = (int) ($names('SELECT COUNT(*) FROM timetable_entries WHERE teacher_id = ?')[0] ?? 0);
        if ($n) {
            $out[] = "$n timetable " . ($n === 1 ? 'period' : 'periods');
        }
        return implode('; ', $out);
    }

    /**
     * A notice in the staff member's own inbox (the bell) and on their phone. $title and $text are for
     * the phone, which others may see: no reasons, no amounts. Never stops the action that caused it.
     */
    function hr_notify_staff(PDO $pdo, int $staffId, string $subject, string $message, string $kind, string $title, string $text): void
    {
        try {
            $pdo->prepare('INSERT INTO staff_messages (staff_id, subject, message, email_attempted, email_sent) VALUES (?, ?, ?, 0, 0)')
                ->execute([$staffId, mb_substr($subject, 0, 255), $message]);
            require_once __DIR__ . '/push.php';
            push_staff_inbox($pdo, [$staffId], $kind, $title, $text);
        } catch (Throwable $e) {
            error_log('hr_notify_staff: ' . $e->getMessage());
        }
    }

    /** News on someone's HR record (penalties, loans): the bell says what, the phone only that there is news. */
    function hr_record_notice(PDO $pdo, array $staffIds, string $text, string $ref, string $page = 'profile/penalties.php'): void
    {
        require_once __DIR__ . '/notices.php';
        notice($pdo, 'penalty', 'staff', $staffIds, 'HR notice', [$text, 'There is news on your HR record. Open the app to see it.'], ['staffs' => $page, 'admin' => $page], $ref);
    }

    /** One saved payslip with its lines, or null. */
    function hr_payslip(PDO $pdo, int $payrollId): ?array
    {
        $st = $pdo->prepare("SELECT p.*, s.first_name, s.last_name, s.email, s.bank_name, s.account_name, s.account_number,
                s.pension_pfa, s.pension_pin, s.tax_id, ds.designation, d.department,
                (SELECT pp.reference_number FROM payroll_payments pp WHERE pp.payroll_id = p.id ORDER BY pp.id DESC LIMIT 1) AS reference,
                (SELECT pp.payment_method FROM payroll_payments pp WHERE pp.payroll_id = p.id ORDER BY pp.id DESC LIMIT 1) AS method
            FROM payroll p JOIN staffs s ON s.id = p.staff_id
            LEFT JOIN designations ds ON ds.id = s.designation_id
            LEFT JOIN departments d ON d.id = COALESCE(s.department_id, ds.department_id)
            WHERE p.id = ?");
        $st->execute([$payrollId]);
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!$p) {
            return null;
        }
        $a = $pdo->prepare('SELECT description AS label, amount FROM payroll_allowances WHERE payroll_id = ? ORDER BY id');
        $a->execute([$payrollId]);
        $p['earnings'] = $a->fetchAll(PDO::FETCH_ASSOC);
        $d = $pdo->prepare('SELECT deduction_type AS type, description AS label, amount FROM payroll_deductions WHERE payroll_id = ? ORDER BY id');
        $d->execute([$payrollId]);
        $p['deductions'] = $d->fetchAll(PDO::FETCH_ASSOC);
        // Payslips made before itemisation: show the totals as single lines.
        if (!$p['earnings'] && (float) $p['total_allowances'] > 0) {
            $p['earnings'][] = ['label' => 'Allowances', 'amount' => $p['total_allowances']];
        }
        if (!$p['deductions'] && (float) $p['total_deductions'] > 0) {
            $p['deductions'][] = ['type' => 'recurring', 'label' => 'Deductions', 'amount' => $p['total_deductions']];
        }
        return $p;
    }

    /** Standalone printable payslip page. */
    function hr_payslip_html(array $p, array $school, string $logoUrl = ''): string
    {
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $m = fn($v) => '₦' . number_format((float) $v, 2);
        $month = date('F Y', strtotime((string) $p['month']));
        $gross = (float) $p['basic_salary'] + (float) $p['total_allowances'];
        $rows = function (array $lines) use ($h, $m): string {
            $out = '';
            foreach ($lines as $l) {
                $out .= '<tr><td>' . $h($l['label']) . '</td><td class="r">' . $m($l['amount']) . '</td></tr>';
            }
            return $out;
        };
        $earn = '<tr><td>Basic salary</td><td class="r">' . $m($p['basic_salary']) . '</td></tr>' . $rows($p['earnings']);
        $ded = $p['deductions'] ? $rows($p['deductions']) : '<tr><td class="muted">None</td><td></td></tr>';
        $status = $p['status'] === 'paid'
            ? 'Paid ' . ($p['payment_date'] ? date('j M Y', strtotime((string) $p['payment_date'])) : '') . ($p['reference'] ? ' · Ref ' . $h($p['reference']) : '')
            : 'Not yet paid';
        $info = [
            'Staff ID' => 'STF-' . str_pad((string) $p['staff_id'], 4, '0', STR_PAD_LEFT),
            'Designation' => $p['designation'] ?? '',
            'Department' => $p['department'] ?? '',
            'Bank' => trim(($p['bank_name'] ?? '') . ' ' . ($p['account_number'] ?? '')),
            'Pension' => trim(($p['pension_pfa'] ?? '') . ($p['pension_pin'] ? ' · PIN ' . $p['pension_pin'] : '')),
            'Tax ID' => $p['tax_id'] ?? '',
        ];
        $infoHtml = '';
        foreach ($info as $k => $v) {
            if (trim((string) $v) !== '') {
                $infoHtml .= '<div><span class="muted">' . $h($k) . '</span><br>' . $h($v) . '</div>';
            }
        }
        $notes = trim((string) ($p['notes'] ?? ''));
        require_once __DIR__ . '/paper-script.php';
        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Payslip ' . $h($month) . ' · ' . $h($p['first_name'] . ' ' . $p['last_name']) . '</title><style>'
            . 'body{font-family:Arial,Helvetica,sans-serif;color:#222;background:#f3f4f6;margin:0;padding:24px}'
            . '.slip{max-width:760px;margin:0 auto;background:#fff;padding:32px;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,.08)}'
            . '.head{display:flex;align-items:center;gap:16px;border-bottom:2px solid #1b68ff;padding-bottom:16px;margin-bottom:16px}'
            . '.head img{width:64px;height:64px;object-fit:contain}.head h1{font-size:20px;margin:0}.muted{color:#6b7280;font-size:12px}'
            . '.title{display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:12px}.title h2{margin:0;font-size:18px}'
            . '.info{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;font-size:13px;margin-bottom:18px}'
            . '.cols{display:grid;grid-template-columns:1fr 1fr;gap:20px}table{width:100%;border-collapse:collapse;font-size:13px}'
            . 'th{text-align:left;border-bottom:1px solid #ddd;padding:6px 0}td{padding:6px 0;border-bottom:1px solid #f0f0f0}.r{text-align:right}'
            . '.tot td{font-weight:bold;border-top:1px solid #ccc}.net{margin-top:20px;background:#eef4ff;padding:14px 18px;border-radius:6px;display:flex;justify-content:space-between;font-size:18px;font-weight:bold}'
            . '.foot{margin-top:18px;font-size:12px;color:#6b7280}.btn{display:inline-block;margin:0 auto 16px;padding:8px 16px;background:#1b68ff;color:#fff;border:0;border-radius:4px;cursor:pointer}'
            . '.bar{max-width:760px;margin:0 auto 12px;text-align:right}'
            . '@media(max-width:600px){.info,.cols{grid-template-columns:1fr}.slip{padding:18px}}'
            . '@media print{body{background:#fff;padding:0}.slip{box-shadow:none}.bar{display:none}}'
            . '</style>' . paper_script() . '</head><body><div class="bar"><button class="btn" onclick="window.print()">Print / Save as PDF</button></div><div class="slip">'
            . '<div class="head">' . ($logoUrl !== '' ? '<img src="' . $h($logoUrl) . '" alt="">' : '')
            . '<div><h1>' . $h($school['name'] ?? '') . '</h1><div class="muted">' . $h($school['address'] ?? '') . '</div></div></div>'
            . '<div class="title"><div><h2>Payslip · ' . $h($month) . '</h2><div>' . $h($p['first_name'] . ' ' . $p['last_name']) . '</div></div>'
            . '<div class="muted">' . $status . '</div></div>'
            . '<div class="info">' . $infoHtml . '</div>'
            . '<div class="cols"><table><tr><th>Earnings</th><th class="r">Amount</th></tr>' . $earn
            . '<tr class="tot"><td>Gross pay</td><td class="r">' . $m($gross) . '</td></tr></table>'
            . '<table><tr><th>Deductions</th><th class="r">Amount</th></tr>' . $ded
            . '<tr class="tot"><td>Total deductions</td><td class="r">' . $m($p['total_deductions']) . '</td></tr></table></div>'
            . '<div class="net"><span>Net pay</span><span>' . $m($p['net_salary']) . '</span></div>'
            . '<div class="foot">' . ((float) ($p['employer_pension'] ?? 0) > 0 ? 'Employer pension contribution (not deducted from your pay): ' . $m($p['employer_pension']) . '<br>' : '')
            . ($notes !== '' ? $h($notes) . '<br>' : '') . 'This payslip was produced by the school\'s payroll system.</div>'
            . '</div></body></html>';
    }
    // ------------------------------------------------------------------ Leave
    //
    // A leave request runs from start_date to end_date (inclusive). Only
    // Monday-Friday count as leave days. A category's "days" is the yearly
    // entitlement per staff member (calendar year, counted by start date).
    // Old requests saved without an end date last the category's days.

    /** Working days a leave row covers. $r needs start_date, end_date, days, cat_days. */
    function hr_leave_row_days(array $r): int
    {
        if ($r['days'] !== null && (int) $r['days'] > 0) {
            return (int) $r['days'];
        }
        $end = hr_leave_end((string) $r['start_date'], $r['end_date'] ?: null, null, $r['cat_days'] !== null ? (int) $r['cat_days'] : null);
        return $end ? hr_working_days((string) $r['start_date'], $end) : 0;
    }

    /** Pending/approved leave rows of one staff member, each with its end date and days. */
    function hr_leave_active_rows(PDO $pdo, int $staffId, int $excludeId = 0): array
    {
        $st = $pdo->prepare("SELECT la.id, la.category_id, la.start_date, la.end_date, la.days, LOWER(la.status) AS status, lc.days AS cat_days, lc.category
            FROM leave_applications la LEFT JOIN leave_categories lc ON lc.id = la.category_id
            WHERE la.staff_id = ? AND la.id <> ? AND LOWER(la.status) IN ('pending', 'approved')");
        $st->execute([$staffId, $excludeId]);
        $rows = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r['start_date'])) {
                continue;
            }
            $r['end'] = hr_leave_end($r['start_date'], $r['end_date'] ?: null, $r['days'] !== null ? (int) $r['days'] : null, $r['cat_days'] !== null ? (int) $r['cat_days'] : null);
            $r['n'] = hr_leave_row_days($r);
            $rows[] = $r;
        }
        return $rows;
    }

    /**
     * Leave balances for a year: one row per staff member and active category
     * with entitled, approved (taken/booked), pending and remaining days.
     */
    function hr_leave_balances(PDO $pdo, int $year, ?int $staffId = null): array
    {
        $cats = $pdo->query('SELECT id, category, days FROM leave_categories WHERE status = 1 ORDER BY category')->fetchAll(PDO::FETCH_ASSOC);
        $sql = "SELECT id, CONCAT(first_name, ' ', last_name) AS name FROM staffs WHERE status = 1" . ($staffId ? ' AND id = ' . (int) $staffId : '') . ' ORDER BY first_name, last_name';
        $out = [];
        foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $used = [];
            foreach (hr_leave_active_rows($pdo, (int) $s['id']) as $r) {
                if ((int) substr($r['start_date'], 0, 4) === $year) {
                    $used[$r['category_id']][$r['status']] = ($used[$r['category_id']][$r['status']] ?? 0) + $r['n'];
                }
            }
            foreach ($cats as $c) {
                $a = $used[$c['id']]['approved'] ?? 0;
                $p = $used[$c['id']]['pending'] ?? 0;
                $out[] = ['staff_id' => (int) $s['id'], 'name' => $s['name'], 'category_id' => (int) $c['id'], 'category' => $c['category'],
                    'entitled' => (int) $c['days'], 'approved' => $a, 'pending' => $p, 'remaining' => (int) $c['days'] - $a - $p];
            }
        }
        return $out;
    }

    /**
     * Checks a request. Returns ['errors' => [...], 'days' => n, 'remaining' => n|null,
     * 'over' => bool]. 'over' means it goes past the yearly entitlement; that is an
     * error for staff, and something HR can choose to allow.
     */
    function hr_leave_check(PDO $pdo, int $staffId, int $categoryId, string $start, string $end, int $excludeId = 0): array
    {
        $errors = [];
        $cat = $pdo->prepare('SELECT category, days FROM leave_categories WHERE id = ? AND status = 1');
        $cat->execute([$categoryId]);
        $cat = $cat->fetch(PDO::FETCH_ASSOC);
        $okDate = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
        if (!$cat) {
            $errors[] = 'Choose a leave type.';
        }
        if (!$okDate($start) || !$okDate($end)) {
            return ['errors' => array_merge($errors, ['Choose the first and last day of the leave.']), 'days' => 0, 'remaining' => null, 'over' => false];
        }
        if ($end < $start) {
            $errors[] = 'The last day cannot be before the first day.';
        }
        $days = $end >= $start ? hr_working_days($start, $end) : 0;
        if ($end >= $start && $days === 0) {
            $errors[] = 'Those dates are a weekend only; there are no working days to take off.';
        }
        $remaining = null;
        $year = (int) substr($start, 0, 4);
        $usedInCat = 0;
        foreach (hr_leave_active_rows($pdo, $staffId, $excludeId) as $r) {
            if ($r['end'] && $r['start_date'] <= $end && $r['end'] >= $start) {
                $errors[] = 'This overlaps ' . $r['status'] . ' ' . ($r['category'] ?? 'leave') . ' from '
                    . date('j M', strtotime($r['start_date'])) . ' to ' . date('j M Y', strtotime($r['end'])) . '.';
            }
            if ((int) $r['category_id'] === $categoryId && (int) substr($r['start_date'], 0, 4) === $year) {
                $usedInCat += $r['n'];
            }
        }
        $over = false;
        if ($cat) {
            $remaining = (int) $cat['days'] - $usedInCat;
            $over = $days > $remaining;
        }
        return ['errors' => $errors, 'days' => $days, 'remaining' => $remaining, 'over' => $over, 'category' => $cat['category'] ?? ''];
    }

    /** Plain-text email to one or more addresses (skips bad addresses). Was it sent? */
    function hr_mail(array $school, array $to, string $subject, string $body): bool
    {
        $to = array_values(array_filter($to, fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
        if (!$to || empty($school['mail_from'])) {
            return false;
        }
        $headers = 'From: ' . $school['mail_from'] . "\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        try {
            return (bool) app_mail(implode(', ', $to), '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        } catch (Throwable $e) {
            error_log('mail failed: ' . $e->getMessage());
            return false;
        }
    }

    /** "3 working days, Mon 5 Jan – Wed 7 Jan 2026" */
    function hr_leave_span(string $start, ?string $end, int $days): string
    {
        $end = $end ?: $start;
        return $days . ' working day' . ($days === 1 ? '' : 's') . ', ' . date('D j M', strtotime($start))
            . ($end !== $start ? ' – ' . date('D j M Y', strtotime($end)) : ' ' . date('Y', strtotime($start)));
    }

    /**
     * Saves a request after hr_leave_check passed. $approvedBy set = HR filed and
     * approved it at once. Returns the new id.
     */
    function hr_leave_save(PDO $pdo, int $staffId, int $categoryId, string $start, string $end, int $days, string $note, ?int $approvedBy = null): int
    {
        $pdo->prepare('INSERT INTO leave_applications (staff_id, category_id, start_date, end_date, days, explanatory_note, status, decided_by, decided_at)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$staffId, $categoryId, $start, $end, $days, $note, $approvedBy ? 'Approved' : 'Pending', $approvedBy, $approvedBy ? date('Y-m-d H:i:s') : null]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Approve or reject a pending request, record who decided and why, and
     * tell the staff member. Returns [ok, message, was the email sent].
     */
    function hr_leave_decide(PDO $pdo, int $id, string $decision, int $byId, string $note, array $school): array
    {
        $decision = strtolower($decision);
        if (!in_array($decision, ['approved', 'rejected', 'cancelled'], true)) {
            return [false, 'Unknown decision.'];
        }
        $st = $pdo->prepare("SELECT la.*, lc.category, lc.days AS cat_days, s.first_name, s.last_name, s.email
            FROM leave_applications la JOIN staffs s ON s.id = la.staff_id LEFT JOIN leave_categories lc ON lc.id = la.category_id WHERE la.id = ?");
        $st->execute([$id]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            return [false, 'Leave request not found.'];
        }
        $current = strtolower((string) $r['status']);
        if ($decision === 'cancelled' ? $current !== 'approved' && $current !== 'pending' : $current !== 'pending') {
            return [false, 'This request has already been ' . $current . '.'];
        }
        $note = mb_substr(trim($note), 0, 500);
        $st = $pdo->prepare('UPDATE leave_applications SET status = ?, decided_by = ?, decided_at = NOW(), decision_note = ? WHERE id = ? AND LOWER(status) = ?');
        $st->execute([ucfirst($decision), $byId, $note !== '' ? $note : null, $id, $current]);
        if (!$st->rowCount()) { // pressed twice, or two people at the same moment: the first one counts
            return [false, 'This request has just been decided already.'];
        }
        $days = hr_leave_row_days($r);
        $end = hr_leave_end($r['start_date'], $r['end_date'] ?: null, $r['days'] !== null ? (int) $r['days'] : null, $r['cat_days'] !== null ? (int) $r['cat_days'] : null);
        $what = ($r['category'] ?: 'Leave') . ' (' . hr_leave_span($r['start_date'], $end, $days) . ')';
        hr_notify_staff($pdo, (int) $r['staff_id'], 'Your leave request has been ' . $decision,
            "Your request for $what has been $decision." . ($note !== '' ? "\n\nNote from the school: $note" : ''),
            'leave_answer', 'Leave request answered', 'Open the app to see the answer.');
        $emailed = hr_mail($school, [(string) $r['email']], 'Your leave request has been ' . $decision,
            'Dear ' . $r['first_name'] . ",\n\nYour request for $what has been $decision."
            . ($note !== '' ? "\n\nNote from the school: $note" : '')
            . "\n\nYou can see your requests in your portal under Profile > Request Leave.\n\n" . ($school['name'] ?? ''));
        return [true, $r['first_name'] . ' ' . $r['last_name'] . "'s $what was $decision.", $emailed];
    }
    // ------------------------------------------------------------- Attendance

    /**
     * Lateness and absence taken from attendance, one row per staff member per day,
     * shaped like rows of the penalties table so the Penalties page can list them.
     * Amounts follow the same rules as hr_compute(): late days after the month's free
     * days, absent days at basic ÷ working days, approved leave never charged.
     * Where a payroll already exists for the month, its late/absence line decides
     * whether (and how much) was deducted, so the list matches the payslips.
     */
    function hr_attendance_penalties(PDO $pdo, array $settings, int $months = 12, ?int $onlyStaff = null): array
    {
        $from = date('Y-m-01', strtotime('-' . max(0, $months - 1) . ' months'));
        try {
            $st = $pdo->prepare("SELECT a.staff_id, a.date, a.status, MIN(a.check_in) AS check_in,
                       CONCAT(s.first_name, ' ', s.last_name) AS staff_name, d.department
                FROM staffs_attendance a
                JOIN staffs s ON s.id = a.staff_id
                LEFT JOIN designations ds ON ds.id = s.designation_id
                LEFT JOIN departments d ON d.id = COALESCE(s.department_id, ds.department_id)
                WHERE a.status IN ('late', 'absent') AND a.date >= ?" . ($onlyStaff !== null ? ' AND a.staff_id = ' . $onlyStaff : '') . "
                GROUP BY a.staff_id, a.date, a.status, d.department
                ORDER BY a.staff_id, a.date");
            $st->execute([$from]);
            $days = $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
        if (!$days) {
            return [];
        }

        // Payroll already generated for these months: what it took for lateness / absence.
        $pay = [];
        try {
            $st = $pdo->prepare("SELECT p.id, p.staff_id, DATE_FORMAT(p.month, '%Y-%m') AS ym, p.status,
                       SUM(CASE WHEN d.deduction_type = 'late' THEN d.amount ELSE 0 END) AS late_amt,
                       SUM(CASE WHEN d.deduction_type = 'absence' THEN d.amount ELSE 0 END) AS absent_amt
                FROM payroll p LEFT JOIN payroll_deductions d ON d.payroll_id = p.id
                WHERE p.month >= ? GROUP BY p.id, p.staff_id, ym, p.status");
            $st->execute([$from]);
            foreach ($st as $r) {
                $pay[(int) $r['staff_id']][$r['ym']] = $r;
            }
        } catch (Throwable $e) {
            // no payroll tables yet
        }

        $lateFine = (float) ($settings['late_fine'] ?? 0);
        $free = max(0, (int) ($settings['late_free_days'] ?? 0));
        $absenceOn = ($settings['absence_deduction_on'] ?? '0') === '1';
        $lateAfter = substr((string) ($settings['late_after'] ?? '08:15'), 0, 5);

        // Group by staff and month, leaving out days on approved leave.
        $groups = [];
        foreach ($days as $r) {
            $groups[(int) $r['staff_id'] . '|' . substr((string) $r['date'], 0, 7)][] = $r;
        }
        $rows = [];
        foreach ($groups as $key => $list) {
            [$staffId, $ym] = explode('|', $key);
            $staffId = (int) $staffId;
            $first = $ym . '-01';
            $last = date('Y-m-t', strtotime($first));
            $onLeave = hr_leave_dates($pdo, $staffId, $first, $last);
            $list = array_values(array_filter($list, fn($r) => !isset($onLeave[$r['date']])));
            $late = array_values(array_filter($list, fn($r) => $r['status'] === 'late'));
            $absent = array_values(array_filter($list, fn($r) => $r['status'] === 'absent'));
            $p = $pay[$staffId][$ym] ?? null;
            $monthName = date('M Y', strtotime($first));

            $chargedLate = max(0, count($late) - $free);
            $absentDay = $absenceOn ? round(hr_basic_salary($pdo, $staffId) / max(1, hr_working_days($first, $last)), 2) : 0.0;

            foreach ([['late', $late, $chargedLate], ['absent', $absent, count($absent)]] as [$kind, $set, $charged]) {
                foreach ($set as $i => $r) {
                    $isFree = $kind === 'late' && $i < $free;
                    if ($p) {
                        $lineAmt = (float) ($kind === 'late' ? $p['late_amt'] : $p['absent_amt']);
                        $amount = (!$isFree && $lineAmt > 0 && $charged > 0) ? round($lineAmt / $charged, 2) : 0.0;
                    } else {
                        $amount = $isFree ? 0.0 : ($kind === 'late' ? $lateFine : $absentDay);
                    }
                    if ($kind === 'late') {
                        $desc = $r['check_in'] ? 'Checked in ' . substr((string) $r['check_in'], 0, 5) . " (late after $lateAfter)" : 'Marked late';
                        if ($isFree) {
                            $desc .= ' – free late day ' . ($i + 1) . " of $free this month";
                        } elseif (!$p && $lateFine <= 0) {
                            $desc .= ' – late deduction is off';
                        }
                    } else {
                        $desc = 'Absent, no approved leave';
                        if (!$p && !$absenceOn) {
                            $desc .= ' – absence deduction is off';
                        }
                    }
                    if ($amount <= 0) {
                        $status = 'not charged';
                    } elseif ($p) {
                        $status = $p['status'] === 'paid' ? 'resolved' : 'pending';
                    } else {
                        $status = 'active';
                    }
                    $rows[] = [
                        'id' => null,
                        'source' => 'attendance',
                        'staff_id' => $staffId,
                        'staff_name' => (string) $r['staff_name'],
                        'department' => $r['department'],
                        'type' => $kind === 'late' ? 'Late (from attendance)' : 'Absent (from attendance)',
                        'description' => $desc,
                        'amount' => $amount,
                        'date' => (string) $r['date'],
                        'status' => $status,
                        'payroll_month' => $p ? $monthName : null,
                        'payroll_status' => $p ? (string) $p['status'] : null,
                    ];
                }
            }
        }
        return $rows;
    }

    /**
     * Every penalty for the Penalties page: the ones recorded by hand (penalties table)
     * plus lateness/absence taken from attendance. Attendance rows are display-only;
     * payroll charges them through its own late/absence lines, never through penalties.
     * $onlyStaff: just that staff member's (My Penalties in the staff and admin portals).
     */
    function hr_all_penalties(PDO $pdo, ?int $onlyStaff = null): array
    {
        hr_ensure($pdo);
        $rows = $pdo->query("SELECT p.id, 'manual' AS source, p.staff_id,
                   CONCAT(s.first_name, ' ', s.last_name) AS staff_name, d.department,
                   p.type, p.description, p.amount, p.date, p.status,
                   DATE_FORMAT(pr.month, '%b %Y') AS payroll_month, pr.status AS payroll_status
            FROM penalties p
            JOIN staffs s ON p.staff_id = s.id
            LEFT JOIN designations ds ON ds.id = s.designation_id
            LEFT JOIN departments d ON d.id = COALESCE(s.department_id, ds.department_id)
            LEFT JOIN payroll pr ON pr.id = p.payroll_id" . ($onlyStaff !== null ? ' WHERE p.staff_id = ' . $onlyStaff : ''))->fetchAll(PDO::FETCH_ASSOC);
        return array_merge($rows, hr_attendance_penalties($pdo, hr_settings($pdo), 12, $onlyStaff));
    }

    /**
     * True for a penalty type name that means lateness or absence ("Late", "Late coming",
     * "Absent", "Absenteeism" ...). Those come from attendance automatically, so a type
     * for them would charge staff twice. Other "late" penalties (e.g. "Late submission
     * of lesson notes") are allowed.
     */
    function hr_is_attendance_penalty_name(string $name): bool
    {
        $n = strtolower(trim(preg_replace('/[^a-z ]+/i', ' ', $name)));
        if (preg_match('/absen|absc|awol/', $n)) {
            return true;
        }
        $n = trim(preg_replace('/\b(penalty|penalties|fine|fines|staff|for|the|a|of|day|days|deduction|charge)\b/', ' ', $n));
        $n = trim(preg_replace('/\s+/', ' ', preg_replace('/\b(to|at|in) (work|school|office|duty)\b/', ' ', $n)));
        return (bool) preg_match('/^(late|lateness|latecoming|late ?com(ing|er|ers)|late arrival|arriving late|coming late|late resumption|resuming late|tardiness|tardy)$/', $n);
    }

    /** What people read for a penalty's stored status. Active and pending both mean that it is not settled yet. */
    function hr_penalty_word(string $status): string
    {
        return ['active' => 'Not settled', 'pending' => 'Not settled', 'resolved' => 'Settled', 'not charged' => 'Not charged'][$status] ?? ucfirst($status);
    }

    /** A short mark of how a penalty looks now, sent back by the Edit form: nobody saves over someone else's change without knowing. */
    function hr_penalty_mark(array $p): string
    {
        return substr(sha1(json_encode([(int) $p['staff_id'], (int) ($p['penalty_type_id'] ?? 0), (string) $p['date'], number_format((float) $p['amount'], 2, '.', ''), (string) $p['description'], (string) $p['status']], JSON_INVALID_UTF8_SUBSTITUTE)), 0, 16);
    }

    /** Counts for the Penalties page cards, over hr_all_penalties(). */
    function hr_penalty_stats(array $rows): array
    {
        $s = ['active_count' => 0, 'pending_count' => 0, 'resolved_count' => 0, 'active_amount' => 0.0, 'resolved_amount' => 0.0];
        foreach ($rows as $r) {
            $st = (string) $r['status'];
            if (isset($s[$st . '_count'])) {
                $s[$st . '_count']++;
            }
            if ($st === 'active' || $st === 'resolved') {
                $s[$st . '_amount'] += (float) $r['amount'];
            }
        }
        return $s;
    }

    /** 'present' or 'late' for a check-in time (HH:MM[:SS]) using the late_after setting. */
    function hr_attendance_status(?string $checkIn, array $settings, string $default = 'present'): string
    {
        if (!$checkIn || $default !== 'present') {
            return $default;
        }
        return substr($checkIn, 0, 5) > substr((string) ($settings['late_after'] ?? '08:15'), 0, 5) ? 'late' : 'present';
    }

    /** Insert or update the one attendance row for a staff member and day. Returns 'added' or 'updated'. */
    function hr_attendance_upsert(PDO $pdo, int $staffId, string $date, string $status, ?string $in, ?string $out, ?string $note = null, string $source = 'fingerprint'): string
    {
        $hours = null;
        if ($in && $out && strtotime($out) > strtotime($in)) {
            $hours = round((strtotime($out) - strtotime($in)) / 3600, 2);
        }
        $st = $pdo->prepare('SELECT id FROM staffs_attendance WHERE staff_id = ? AND date = ? ORDER BY id DESC LIMIT 1');
        $st->execute([$staffId, $date]);
        $id = $st->fetchColumn();
        if ($id) {
            $pdo->prepare('UPDATE staffs_attendance SET status = ?, check_in = ?, check_out = ?, working_hours = ?, notes = COALESCE(?, notes), source = ? WHERE id = ?')
                ->execute([$status, $in, $out, $hours, $note, $source, $id]);
            return 'updated';
        }
        $pdo->prepare('INSERT INTO staffs_attendance (staff_id, date, status, check_in, check_out, working_hours, notes, source) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$staffId, $date, $status, $in, $out, $hours, $note, $source]);
        return 'added';
    }

    /** Attendance already saved for these staff between two dates: [staffId][date] => row (latest row wins). */
    function hr_attendance_existing(PDO $pdo, array $staffIds, string $from, string $to): array
    {
        $staffIds = array_values(array_unique(array_map('intval', $staffIds)));
        if (!$staffIds) {
            return [];
        }
        $in = implode(',', array_fill(0, count($staffIds), '?'));
        $st = $pdo->prepare("SELECT id, staff_id, date, status, check_in, check_out, source FROM staffs_attendance
            WHERE staff_id IN ($in) AND date BETWEEN ? AND ? ORDER BY id");
        $st->execute(array_merge($staffIds, [$from, $to]));
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['staff_id']][$r['date']] = $r;
        }
        return $out;
    }

    /** True for rows HR typed in (or edited) on the platform, as opposed to device / file imports. */
    function hr_attendance_is_manual(?array $row): bool
    {
        return $row !== null && !in_array($row['source'] ?? null, ['fingerprint', 'device'], true);
    }

    /**
     * Turns fingerprint punches into attendance. $punches = [[staffId, 'Y-m-d H:i:s'], ...].
     * First punch of the day is check-in, last is check-out (if there are two or more).
     *
     * Days already in attendance:
     *  - from an earlier fingerprint import or the device: merged (earliest in, latest
     *    out), so importing overlapping files twice is safe;
     *  - entered or edited by HR on the platform: kept as they are ($replaceManual
     *    false, the default) and listed in 'differences' when the punches disagree,
     *    or replaced by the punches ($replaceManual true).
     * With $markAbsent, active staff with no punch on a weekday in the file's date
     * range are marked absent, unless they are on approved leave or already marked.
     */
    function hr_attendance_from_punches(PDO $pdo, array $punches, array $settings, bool $markAbsent, bool $replaceManual = false): array
    {
        $days = [];
        foreach ($punches as [$sid, $ts]) {
            $d = substr($ts, 0, 10);
            $t = substr($ts, 11, 8);
            $cur = $days[$sid][$d] ?? [$t, $t];
            $days[$sid][$d] = [min($cur[0], $t), max($cur[1], $t)];
        }
        $out = ['added' => 0, 'updated' => 0, 'unchanged' => 0, 'kept' => 0, 'replaced' => 0, 'late' => 0, 'absent' => 0,
            'from' => null, 'to' => null, 'differences' => []];
        foreach ($days as $byDate) {
            foreach (array_keys($byDate) as $d) {
                $out['from'] = $out['from'] === null ? $d : min($out['from'], $d);
                $out['to'] = $out['to'] === null ? $d : max($out['to'], $d);
            }
        }
        if ($out['from'] === null) {
            return $out;
        }
        $existing = hr_attendance_existing($pdo, array_keys($days), $out['from'], $out['to']);
        foreach ($days as $sid => $byDate) {
            foreach ($byDate as $d => [$in, $last]) {
                $row = $existing[$sid][$d] ?? null;
                $punchStatus = hr_attendance_status($in, $settings);
                if ($row && hr_attendance_is_manual($row)) {
                    if (!$replaceManual) {
                        $out['kept']++;
                        if ($row['status'] !== $punchStatus || ($row['check_in'] && substr($row['check_in'], 0, 5) !== substr($in, 0, 5))) {
                            $out['differences'][] = ['staff_id' => (int) $sid, 'date' => $d, 'saved' => $row['status'],
                                'saved_in' => $row['check_in'] ? substr($row['check_in'], 0, 5) : null, 'punch' => $punchStatus, 'punch_in' => substr($in, 0, 5)];
                        }
                        continue;
                    }
                    $out['replaced']++;
                } elseif ($row) {
                    // Earlier import / device: combine both sets of punches.
                    if ($row['check_in']) {
                        $in = min($in, $row['check_in']);
                    }
                    foreach ([$row['check_out'], $row['check_in']] as $t) {
                        if ($t) {
                            $last = max($last, $t);
                        }
                    }
                    $punchStatus = hr_attendance_status($in, $settings);
                    $same = $row['status'] === $punchStatus && $row['check_in'] === $in
                        && (string) $row['check_out'] === (string) ($last !== $in ? $last : '');
                    if ($same) {
                        $out['unchanged']++;
                        continue;
                    }
                }
                if ($punchStatus === 'late') {
                    $out['late']++;
                }
                $r = hr_attendance_upsert($pdo, (int) $sid, $d, $punchStatus, $in, $last !== $in ? $last : null, 'Fingerprint', 'fingerprint');
                if (!($row && hr_attendance_is_manual($row))) {
                    $out[$r]++;
                }
            }
        }
        if ($markAbsent) {
            $staff = $pdo->query('SELECT id FROM staffs WHERE status = 1')->fetchAll(PDO::FETCH_COLUMN);
            $marked = $pdo->prepare('SELECT COUNT(*) FROM staffs_attendance WHERE staff_id = ? AND date = ?');
            foreach ($staff as $sid) {
                $leave = hr_leave_dates($pdo, (int) $sid, $out['from'], $out['to']);
                for ($d = new DateTime($out['from']); $d->format('Y-m-d') <= $out['to']; $d->modify('+1 day')) {
                    $ds = $d->format('Y-m-d');
                    if ((int) $d->format('N') > 5 || isset($days[$sid][$ds]) || isset($leave[$ds])) {
                        continue;
                    }
                    $marked->execute([$sid, $ds]);
                    if (!$marked->fetchColumn()) {
                        hr_attendance_upsert($pdo, (int) $sid, $ds, 'absent', null, null, 'No fingerprint', 'fingerprint');
                        $out['absent']++;
                    }
                }
            }
        }
        return $out;
    }

    /** One row per active staff member for a month: present, late, half-day, absent, on leave, not marked, hours. */
    function hr_attendance_month(PDO $pdo, string $month): array
    {
        $from = $month . '-01';
        $to = date('Y-m-t', strtotime($from));
        $lastCounted = min($to, date('Y-m-d'));
        $working = $lastCounted >= $from ? hr_working_days($from, $lastCounted) : 0;
        $st = $pdo->prepare("SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) AS name, MAX(dp.department) AS department,
                SUM(a.status = 'present') AS present, SUM(a.status = 'late') AS late, SUM(a.status = 'half-day') AS half,
                SUM(a.status = 'absent') AS absent, COUNT(a.id) AS marked, SUM(a.working_hours) AS hours,
                SEC_TO_TIME(AVG(TIME_TO_SEC(a.check_in))) AS avg_in
            FROM staffs s LEFT JOIN designations ds ON ds.id = s.designation_id LEFT JOIN departments dp ON dp.id = COALESCE(s.department_id, ds.department_id)
            LEFT JOIN staffs_attendance a ON a.staff_id = s.id AND a.date BETWEEN ? AND ?
                AND a.id = (SELECT MAX(a2.id) FROM staffs_attendance a2 WHERE a2.staff_id = a.staff_id AND a2.date = a.date)
            WHERE s.status = 1 GROUP BY s.id ORDER BY s.first_name, s.last_name");
        $st->execute([$from, $to]);
        // Days on approved leave that also have attendance: an absence is the leave itself (counted
        // once, as leave); a day they came in anyway counts as attended, not as leave.
        $day = $pdo->prepare('SELECT date, status FROM staffs_attendance WHERE staff_id = ? AND date BETWEEN ? AND ? ORDER BY id');
        $rows = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $leave = $lastCounted >= $from ? hr_leave_dates($pdo, (int) $r['id'], $from, $lastCounted) : [];
            if ($leave && (int) $r['marked']) {
                $day->execute([(int) $r['id'], $from, $lastCounted]);
                foreach ($day->fetchAll(PDO::FETCH_KEY_PAIR) as $d => $dayStatus) {
                    if (!isset($leave[$d])) {
                        continue;
                    }
                    if ($dayStatus === 'absent') {
                        $r['absent']--;
                        $r['marked']--;
                    } else {
                        unset($leave[$d]);
                    }
                }
            }
            $leaveDays = count(array_filter(array_keys($leave), fn($d) => (int) date('N', strtotime($d)) <= 5));
            $r['leave'] = $leaveDays;
            $r['working'] = $working;
            $r['unmarked'] = max(0, $working - (int) $r['marked'] - $leaveDays);
            $attended = (int) $r['present'] + (int) $r['late'] + 0.5 * (int) $r['half'];
            $r['rate'] = $working - $leaveDays > 0 ? round(100 * $attended / ($working - $leaveDays)) : null;
            $rows[] = $r;
        }
        return $rows;
    }
}
