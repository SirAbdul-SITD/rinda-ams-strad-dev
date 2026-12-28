<?php
// HR: staff attendance, leave, penalties, pay items, loans and seven months of payroll, worked out like hr_compute() in includes/hr.php.
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/hr.php';

return static function (DemoBuilder $d): void {
    $today = $d->today->format('Y-m-d');
    $now = $d->now->format('Y-m-d H:i:s');
    $by = $d->demoSuper;
    $add = static fn(string $day, int $n): string => (new DateTimeImmutable($day))->modify("$n days")->format('Y-m-d');
    $weekday = static fn(string $day): string => $add($day, max(0, [6 => 2, 7 => 1][(int) (new DateTimeImmutable($day))->format('N')] ?? 0));
    $stamp = static fn(string $day, string $time): string => min("$day $time:" . sprintf('%02d', mt_rand(0, 59)), $now);

    $settings = ['pension_on' => '1', 'pension_employee_rate' => '8', 'pension_employer_rate' => '10', 'nhf_on' => '1', 'nhf_rate' => '2.5', 'paye_on' => '1', 'penalties_to_payroll' => '1',
        'absence_deduction_on' => '1', 'late_fine' => '500', 'late_free_days' => '2', 'work_start' => '07:30', 'late_after' => '07:45'];
    $rows = [];
    foreach ($settings as $k => $v) {
        $rows[] = ['name' => $k, 'value' => $v];
    }
    $d->insert('hr_settings', $rows);
    $settings += HR_DEFAULT_SETTINGS;

    // Pension and tax numbers for the staff who joined without them, so every schedule is complete.
    foreach ($d->staff as $id => $s) {
        if ($s['pension_pin'] === null) {
            $new = ['pension_pfa' => 'Example Pensions', 'pension_pin' => sprintf('PEN1000%05d', $id), 'tax_id' => sprintf('TIN-%08d', $id)];
            $d->update('staffs', $new, ['id' => $id]);
            $d->staff[$id] = $new + $s;
        }
    }

    // The payroll months, oldest first: six closed ones and the current one.
    $months = [];
    for ($k = 6; $k >= 0; $k--) {
        $first = $d->today->modify('first day of this month')->modify("-$k months");
        $months[$k] = [$first->format('Y-m-d'), $first->format('Y-m-t'), $first->format('F Y')];
    }
    $from = $months[6][0];
    $setUp = $add($from, -20) . ' 10:30:00';

    $team = static fn(callable $f): array => $d->mix(array_keys(array_filter($d->staff, $f)));
    $teachers = $team(static fn($s) => $s['job'] === 'teacher' && $s['id'] !== $d->demoStaff);
    $others = $team(static fn($s) => $s['job'] !== 'teacher' && $s['id'] !== $d->demoAdmin);
    $one = static fn(string $job): int => (int) array_key_first(array_filter($d->staff, static fn($s) => $s['job'] === $job));

    // ---- Leave ----
    $types = ['Annual Leave' => 20, 'Casual Leave' => 5, 'Sick Leave' => 10, 'Maternity Leave' => 60, 'Compassionate Leave' => 5, 'Study Leave' => 10];
    $rows = [];
    foreach (array_keys($types) as $i => $n) {
        $rows[] = ['id' => $i + 1, 'category' => $n, 'days' => $types[$n], 'status' => 1, 'modified_by' => $by];
    }
    $d->insert('leave_categories', $rows);
    [$annual, $casual, $sick, $maternity, $compassionate, $study] = range(1, 6);
    $mothers = array_values(array_filter($teachers, static fn($id) => $d->staff[$id]['gender'] === 'Female'));
    $mother = array_pop($mothers);
    $queue = array_values(array_diff($teachers, [$mother]));
    $free = static function () use (&$queue): int {
        return array_shift($queue);
    };
    $leaves = $away = [];
    // [staff, type, first day (days from today), working days, status, reason, note from the school]
    foreach ([
        [$d->demoStaff, $sick, -48, 3, 'Approved', 'I have malaria and the doctor has asked me to rest for three days.', 'Get well soon.'],
        [$d->demoStaff, $annual, -20, 5, 'Rejected', 'Family trip to Abeokuta.', 'Too close to the examinations. Please choose dates in the holiday.'],
        [$d->demoStaff, $casual, -9, 1, 'Cancelled', 'Appointment at the bank.', null],
        [$d->demoStaff, $casual, 9, 2, 'Pending', 'My sister is getting married in Ibadan.', null],
        [$d->demoAdmin, $annual, -112, 5, 'Approved', 'Annual rest with my family.', null],
        [$d->demoAdmin, $study, 20, 3, 'Pending', 'School leadership course.', null],
        [$mother, $maternity, -24, 60, 'Approved', 'Maternity leave as advised by my doctor.', 'Congratulations. A colleague will cover your lessons.'],
        [$free(), $casual, -1, 3, 'Approved', 'I need to renew my passport.', null],
        [$free(), $sick, 0, 2, 'Approved', 'Severe headache and fever since last night.', 'Please bring the doctor\'s note when you return.'],
        [$free(), $annual, 11, 5, 'Approved', 'Travelling to see my parents in Enugu.', null],
        [$free(), $casual, 5, 2, 'Pending', 'Moving to a new house.', null],
        [$free(), $study, 13, 4, 'Pending', 'Final examinations for my postgraduate diploma.', null],
        [$one('driver'), $sick, 3, 2, 'Pending', 'Eye check-up and new glasses at the hospital.', null],
        [$free(), $compassionate, -36, 4, 'Approved', 'Burial of my uncle.', 'Please accept our condolences.'],
        [$free(), $sick, -65, 2, 'Approved', 'Tooth extraction.', null],
        [$one('accountant'), $annual, -96, 10, 'Approved', 'Annual leave during the holiday.', null],
        [$one('nurse'), $casual, -29, 1, 'Approved', 'Open day at my child\'s school.', null],
        [$one('security'), $casual, -15, 3, 'Rejected', 'Village meeting.', 'Your colleague is already away in the same week.'],
        [$free(), $casual, -80, 2, 'Approved', 'Family naming ceremony.', null],
        [$free(), $sick, -130, 5, 'Approved', 'Recovering from a minor operation.', 'Take care of yourself.'],
        [$free(), $annual, -52, 6, 'Rejected', 'Visit to relatives abroad.', 'Mid-term tests are in that week.'],
    ] as [$who, $type, $start, $days, $status, $why, $note]) {
        $first = $weekday($add($today, $start));
        $last = hr_leave_end($first, null, $days, null);
        $asked = $stamp(min($add($first, $type === $sick ? -1 : -mt_rand(7, 14)), $add($today, $type === $sick ? -1 : -mt_rand(1, 3))), sprintf('%02d:%02d', mt_rand(8, 15), mt_rand(0, 59)));
        $decided = in_array($status, ['Approved', 'Rejected'], true);
        $leaves[] = ['staff_id' => $who, 'category_id' => $type, 'start_date' => $first, 'end_date' => $last, 'days' => hr_working_days($first, $last), 'explanatory_note' => $why, 'status' => $status,
            'create_datetime' => $asked, 'date_created' => $asked, 'decided_by' => $decided ? $by : null,
            'decided_at' => $decided ? min($now, $weekday($add(substr($asked, 0, 10), 1)) . sprintf(' %02d:%02d:00', mt_rand(9, 13), mt_rand(0, 59))) : null, 'decision_note' => $note];
        if ($status === 'Approved') {
            for ($day = $first; $day <= $last; $day = $add($day, 1)) {
                $away[$who][$day] = true;
            }
        }
    }
    usort($leaves, static fn($a, $b) => $a['create_datetime'] <=> $b['create_datetime']);
    $d->insert('leave_applications', $leaves);

    // ---- Attendance: from the fingerprint device, and typed in by HR for the two people not on it yet ----
    $prints = [];
    $byHand = array_slice($team(static fn($s) => $s['job'] === 'cleaner'), 0, 2);
    $n = 1000;
    foreach (array_diff(array_keys($d->staff), $byHand) as $id) {
        $at = $stamp($add($from, -mt_rand(3, 9)), sprintf('%02d:%02d', mt_rand(9, 14), mt_rand(0, 59)));
        $prints[] = ['staff_id' => $id, 'fingerprint_id' => (string) ++$n, 'created_at' => $at, 'updated_at' => $at];
    }
    $d->insert('staff_fingerprints', $prints);

    $term = [];
    foreach ($d->terms as $t) {
        $term += array_fill_keys($d->schoolDays(max($t['start'], $from), min($t['end'], $today)), true);
    }
    $slow = [];
    foreach (array_keys($d->staff) as $id) {
        $slow[$id] = $id === $d->demoStaff ? 14 : $d->pick([1, 2, 4, 5, 8, 12, 18]); // late days in 100
    }
    $rows = $late = $absent = [];
    $clock = static fn(int $minutes, bool $exact): string => sprintf('%02d:%02d:%02d', intdiv($minutes, 60), $minutes % 60, $exact ? mt_rand(0, 59) : 0);
    foreach ($d->schoolDays($from, $today) as $day) {
        foreach ($d->staff as $id => $s) {
            // In the holidays only the office, the gate and the cleaners are at work.
            if (isset($away[$id][$day]) || $s['employment_date'] > $day || (!isset($term[$day]) && !in_array($s['job'], ['admin', 'accountant', 'security', 'cleaner'], true))) {
                continue;
            }
            $dice = mt_rand(1, 1000);
            $status = $dice <= 9 ? 'absent' : ($dice <= 16 && $day < $today ? 'half-day' : (mt_rand(1, 100) <= $slow[$id] ? 'late' : 'present'));
            $exact = !in_array($id, $byHand, true) && $status !== 'half-day';
            $in = $status === 'absent' ? null : $clock($status === 'late' ? mt_rand(466, 505) : mt_rand(432, 464), $exact);
            $out = $status === 'absent' || $day === $today ? null : $clock($status === 'half-day' ? mt_rand(720, 750) : mt_rand(885, 990), $exact);
            $at = $stamp($day, '17:10');
            $rows[] = ['staff_id' => $id, 'date' => $day, 'status' => $status, 'check_in' => $in, 'check_out' => $out,
                'working_hours' => $out ? round((strtotime("$day $out") - strtotime("$day $in")) / 3600, 2) : null, 'notes' => $exact ? ($in ? 'Fingerprint' : 'No fingerprint') : null,
                'source' => $exact ? 'fingerprint' : 'manual', 'created_at' => $at, 'updated_at' => $at, 'date_created' => $at];
            $month = substr($day, 0, 7);
            if ($status === 'late') {
                $late[$id][$month] = ($late[$id][$month] ?? 0) + 1;
            } elseif ($status === 'absent') {
                $absent[$id][$month] = ($absent[$id][$month] ?? 0) + 1;
            }
        }
    }
    $d->insert('staffs_attendance', $rows);

    // ---- Penalties ----
    $kinds = [['Late submission of lesson notes', 'Lesson notes sent in after the Friday deadline.', 2000], ['Unmarked class register', 'Pupil attendance not marked by the end of the day.', 1500],
        ['Phone use in class', 'Making personal calls or using social media during a lesson.', 2000], ['Damage to school property', 'Careless damage to furniture, books or equipment.', 5000],
        ['Missed duty post', 'Not at the assigned gate, corridor or playground duty.', 1500], ['Dress code', 'Not in the approved staff dress.', 1000]];
    $rows = [];
    foreach ($kinds as $i => [$name, $text, $amount]) {
        $rows[] = ['id' => $i + 1, 'type_name' => $name, 'description' => $text, 'amount' => $amount, 'created_at' => $setUp, 'updated_at' => $setUp];
    }
    $d->insert('penalty_types', $rows);
    $story = ['Lesson notes for the week came in on Monday.', 'The register was still open at closing time.', 'On a personal call during a lesson.', 'A classroom window was broken while moving desks.',
        'Not at the gate during morning duty.', 'Reminded twice about the staff dress code.'];
    $fines = [];
    $fine = static function (int $who, int $kind, string $day, string $status = 'pending', ?string $settled = null) use (&$fines, $kinds, $story, $stamp): void {
        $fines[] = ['id' => 0, 'staff_id' => $who, 'penalty_type_id' => $kind + 1, 'type' => $kinds[$kind][0], 'description' => $story[$kind], 'amount' => (float) $kinds[$kind][2], 'date' => $day,
            'status' => $status, 'created_at' => $stamp($day, '15:20'), 'resolved_at' => $settled, 'payroll_id' => null];
    };
    $pick = static fn(int $who, array $days): string => $d->pick(array_filter($days, static fn($x) => !isset($away[$who][$x])) ?: $days);
    foreach ($months as $k => [$first, $last]) {
        // Not on the last day: closed months were paid that morning.
        $days = array_values(array_filter(array_slice($d->schoolDays($first, min($last, $today)), 0, -1), static fn($x) => isset($term[$x])));
        if (!$days) {
            continue;
        }
        foreach ($d->some($teachers, 2) as $who) {
            $fine($who, $d->pick([0, 0, 1, 2, 3, 4]), $pick($who, $days));
        }
        $who = $d->pick($others);
        $fine($who, $d->pick([4, 5]), $pick($who, $days));
        if ($k === 0 || $k === 1 || $k === 5) {
            $fine($d->demoStaff, $k === 5 ? 4 : ($k ? 1 : 0), $pick($d->demoStaff, $days));
        }
        if ($k === 1) {
            $day = $days[0];
            $fine(end($teachers), 0, $day, 'resolved', $add($day, 3) . ' 11:15:00'); // waived
        }
    }
    usort($fines, static fn($a, $b) => $a['date'] <=> $b['date']);
    $noted = array_key_last($fines);
    // Written down after this month's payslips were prepared, so not on them yet.
    $here = array_values(array_filter($teachers, static fn($id) => !isset($away[$id][$today])));
    $fine($here[3], 4, $today, 'active');
    $fine($here[4], 0, $today);
    foreach ($fines as $i => &$f) {
        $f['id'] = $i + 1;
        $f['created_at'] = $i > $noted ? $now : $f['created_at'];
    }
    unset($f);

    // ---- Pay items ----
    $allowances = ['Data and Airtime' => [0, 0], 'Housing' => [1, 1], 'Responsibility' => [0, 1], 'Transport' => [1, 1]]; // [pensionable, taxable]
    $deductions = ['Cooperative Savings', 'Health Insurance', 'Union Dues'];
    $rows = [];
    foreach (array_keys($allowances) as $i => $n) {
        $rows[] = ['id' => $i + 1, 'name' => $n, 'status' => 'active', 'created_at' => $setUp, 'pensionable' => $allowances[$n][0], 'taxable' => $allowances[$n][1]];
    }
    $d->insert('allowances', $rows);
    $rows = [];
    foreach ($deductions as $i => $n) {
        $rows[] = ['id' => $i + 1, 'name' => $n, 'status' => 'active', 'created_at' => $setUp];
    }
    $d->insert('deductions', $rows);
    $plus = $minus = $rowsA = $rowsD = [];
    foreach ($d->staff as $id => $s) {
        $teacher = $s['job'] === 'teacher';
        $office = $teacher || in_array($s['job'], ['admin', 'accountant', 'librarian', 'nurse'], true);
        $plus[$id] = array_filter([
            'Data and Airtime' => $teacher ? 3000.0 : 0.0,
            'Housing' => $office ? round($s['salary'] * 0.15, -3) : 0.0,
            'Responsibility' => ['admin' => 40000.0, 'accountant' => 15000.0][$s['job']] ?? ((int) $s['designation_id'] === 2 ? 8000.0 : 0.0),
            'Transport' => $office ? 10000.0 : 6000.0,
        ]);
        $minus[$id] = array_filter([
            'Cooperative Savings' => $id === $d->demoStaff || $d->chance(45) ? ($office ? $d->pick([5000.0, 10000.0]) : 3000.0) : 0.0,
            'Health Insurance' => $s['contract_type'] === 'Permanent' ? 3500.0 : 0.0,
            'Union Dues' => $teacher ? 1000.0 : 0.0,
        ]);
        foreach ($plus[$id] as $n => $amount) {
            $rowsA[] = ['staff_id' => $id, 'allowance_id' => array_search($n, array_keys($allowances), true) + 1, 'amount' => $amount, 'status' => 'active', 'created_at' => $setUp];
        }
        foreach ($minus[$id] as $n => $amount) {
            $rowsD[] = ['staff_id' => $id, 'deduction_id' => array_search($n, $deductions, true) + 1, 'amount' => $amount, 'status' => 'active', 'created_at' => $setUp];
        }
    }
    foreach ($plus as $id => $extra) {
        $d->staff[$id]['gross'] = $d->staff[$id]['salary'] + array_sum($extra); // for the salary expenses
    }
    $d->insert('staff_allowances', $rowsA);
    $d->insert('staff_deductions', $rowsD);

    // ---- Loans and advances: [staff, kind, amount, monthly, first instalment (months ago), note] ----
    $loans = [];
    $next = $d->today->modify('first day of next month')->format('Y-m-d');
    foreach ([
        [$d->demoAdmin, 'loan', 120000, 20000, 6, 'Car repairs'], [$teachers[0], 'loan', 300000, 30000, 5, 'Rent for a new flat'], [$d->demoStaff, 'loan', 180000, 20000, 4, 'Laptop for lesson planning'],
        [$one('driver'), 'loan', 60000, 10000, 3, 'Hospital bill'], [$one('accountant'), 'advance', 50000, 50000, 2, 'School fees for a child'], [$teachers[1], 'loan', 90000, 15000, 2, 'Generator'],
        [$one('security'), 'advance', 20000, 20000, 0, 'Transport to his home town'], [$teachers[2], 'advance', 40000, 40000, -1, 'Wedding expenses'],
    ] as $i => [$who, $kind, $amount, $monthly, $k, $note]) {
        $first = $k < 0 ? $next : $months[$k][0];
        $loans[] = ['id' => $i + 1, 'staff_id' => $who, 'kind' => $kind, 'amount' => (float) $amount, 'monthly' => (float) $monthly, 'start_month' => $first, 'note' => $note,
            'status' => 'active', 'created_by' => $by, 'created_at' => $stamp($weekday(min($add($first, -12), $add($today, -3))), '11:40')];
    }

    // ---- Payroll ----
    $staff = $d->staff;
    uasort($staff, static fn($a, $b) => [$a['first_name'], $a['last_name'], $a['id']] <=> [$b['first_name'], $b['last_name'], $b['id']]);
    $bands = hr_paye_bands($settings);
    $repaid = array_fill_keys(array_column($loans, 'id'), 0.0);
    $pay = $lineA = $lineD = $payments = $parts = $repayments = [];
    $pid = 0;
    foreach ($months as $k => [$first, $last, $name]) {
        $month = substr($first, 0, 7);
        $open = $k === 0;
        $workDays = $d->schoolDays($first, $last);
        $payDay = end($workDays);
        $made = $open ? $d->now->modify('-2 minutes')->format('Y-m-d H:i:s') : "$payDay 10:05:00";
        $paid = "$payDay 11:15:00";
        if ($k === 1) {
            $cash = $weekday($add($first, 9));
            $repaid[4] += 10000;
            $repayments[] = ['loan_id' => 4, 'payroll_id' => null, 'amount' => 10000.0, 'paid_on' => $cash, 'note' => 'Paid in cash at the office', 'created_at' => "$cash 12:10:00"];
        }
        foreach ($staff as $id => $s) {
            if ($s['employment_date'] > $last) {
                continue;
            }
            $pid++;
            $basic = round((float) $s['salary'], 2);
            $pensionBase = $taxable = $basic;
            foreach ($plus[$id] as $n => $amount) {
                $pensionBase += $allowances[$n][0] ? $amount : 0;
                $taxable += $allowances[$n][1] ? $amount : 0;
                $lineA[] = ['payroll_id' => $pid, 'allowance_type' => 'allowance', 'amount' => $amount, 'description' => $n, 'created_at' => $made];
            }
            $extra = array_sum($plus[$id]);
            $ded = [];
            $pension = round($pensionBase * (float) $settings['pension_employee_rate'] / 100, 2);
            $nhf = round($basic * (float) $settings['nhf_rate'] / 100, 2);
            $ded[] = ['pension', 'Pension (' . (float) $settings['pension_employee_rate'] . '%)', $pension];
            $ded[] = ['nhf', 'NHF (' . (float) $settings['nhf_rate'] . '%)', $nhf];
            $relief = min(500000.0, (float) $s['annual_rent'] * 0.2);
            $paye = round(hr_paye_annual(max(0.0, ($taxable - $pension - $nhf) * 12 - $relief), $bands) / 12, 2);
            if ($paye > 0) {
                $ded[] = ['paye', 'PAYE tax', $paye];
            }
            foreach ($minus[$id] as $n => $amount) {
                $ded[] = ['recurring', $n, $amount];
            }
            if ($n = $absent[$id][$month] ?? 0) {
                $ded[] = ['absence', "Unpaid absence ($n day" . ($n === 1 ? '' : 's') . ')', round($basic / hr_working_days($first, $last) * $n, 2)];
            }
            $n = $late[$id][$month] ?? 0;
            $skip = (int) $settings['late_free_days'];
            if ($n > $skip) {
                $each = (float) $settings['late_fine'];
                $ded[] = ['late', 'Late arrival (' . ($n - $skip) . ' day' . ($n - $skip === 1 ? '' : 's') . ' × ₦' . number_format($each) . ") – $n late, first $skip free", round($each * ($n - $skip), 2)];
            }
            foreach ($fines as $i => &$f) {
                if ($i <= $noted && $f['staff_id'] === $id && $f['status'] === 'pending' && $f['payroll_id'] === null && $f['date'] <= $last) {
                    $ded[] = ['penalty', 'Penalty: ' . $f['type'] . ' (' . date('j M', strtotime($f['date'])) . ')', $f['amount']];
                    $f['payroll_id'] = $pid;
                    $parts[] = ['penalty_id' => $f['id'], 'payroll_id' => $pid, 'amount' => $f['amount'], 'created_at' => $made];
                    if (!$open) {
                        $f['status'] = 'resolved';
                        $f['resolved_at'] = $paid;
                    }
                }
            }
            unset($f);
            foreach ($loans as &$l) {
                $left = $l['amount'] - $repaid[$l['id']];
                if ($l['staff_id'] === $id && $l['start_month'] <= $first && $left > 0) {
                    $amount = min($l['monthly'], $left);
                    $repaid[$l['id']] += $amount;
                    $ded[] = ['loan', ($l['kind'] === 'advance' ? 'Salary advance' : 'Loan') . ' repayment (balance after: ₦' . number_format($left - $amount, 2) . ')', $amount];
                    $repayments[] = ['loan_id' => $l['id'], 'payroll_id' => $pid, 'amount' => $amount, 'paid_on' => $last, 'note' => "Payroll $name", 'created_at' => $made];
                    if ($amount >= $left) {
                        $l['status'] = 'closed';
                    }
                }
            }
            unset($l);
            foreach ($ded as [$type, $label, $amount]) {
                $lineD[] = ['payroll_id' => $pid, 'deduction_type' => $type, 'amount' => $amount, 'description' => $label, 'created_at' => $made];
            }
            $less = round(array_sum(array_column($ded, 2)), 2);
            $net = round($basic + $extra - $less, 2);
            $pay[] = ['id' => $pid, 'staff_id' => $id, 'month' => $first, 'basic_salary' => $basic, 'total_allowances' => $extra, 'total_deductions' => $less, 'net_salary' => $net,
                'status' => $open ? 'pending' : 'paid', 'payment_date' => $open ? null : $payDay, 'created_at' => $made, 'updated_at' => $open ? $made : $paid,
                'employer_pension' => round($pensionBase * (float) $settings['pension_employer_rate'] / 100, 2), 'notes' => null];
            if (!$open) {
                $hand = in_array($id, $byHand, true);
                $payments[] = ['payroll_id' => $pid, 'amount' => $net, 'payment_date' => $payDay, 'payment_method' => $hand ? 'cash' : 'bank_transfer',
                    'reference_number' => $hand ? null : 'SAL-' . $month, 'status' => 'completed', 'created_at' => $paid];
            }
        }
    }
    $d->insert('payroll', $pay);
    $d->insert('payroll_allowances', $lineA);
    $d->insert('payroll_deductions', $lineD);
    $d->insert('payroll_payments', $payments);
    $d->insert('penalties', $fines);
    $d->insert('penalty_deductions', $parts);
    $d->insert('staff_loans', $loans);
    $d->insert('staff_loan_repayments', $repayments);
};
