<?php
// Money and services: school fees, invoices and payments, expenses, meals, shuttle, learning support, hostels and the shop.
declare(strict_types=1);

return static function (DemoBuilder $d): void {
    $by = $d->demoSuper;
    $byName = 'Ade Bankole';
    $yesterday = $d->day('-1 day');
    $terms = $d->terms;
    $termName = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
    $naira = static fn($v) => '₦' . number_format((float) $v, 2);
    $shift = static fn(string $day, int $days) => (new DateTimeImmutable($day))->modify(($days < 0 ? '' : '+') . $days . ' days')->format('Y-m-d');
    // Office hours on that day, never later than now.
    $stamp = static fn(string $day) => min(sprintf('%s %02d:%02d:%02d', $day, mt_rand(8, 15), mt_rand(0, 59), mt_rand(0, 59)), $d->now->format('Y-m-d H:i:s'));
    $schoolDays = [];
    foreach ($terms as $i => $t) {
        $schoolDays[$i] = $d->schoolDays($t['start'], min($t['end'], $yesterday)) ?: [$t['start']];
    }
    // A school day in the first $weeks weeks of term $i.
    $early = static fn(int $i, int $weeks) => $schoolDays[$i][mt_rand(0, min(count($schoolDays[$i]), $weeks * 5) - 1)];
    [$kidB, $kidC, $kidA] = $d->parents[$d->demoParent]['children']; // Primary 5, JSS 2, Primary 1
    $demoKids = [$kidA, $kidB, $kidC];
    $place = array_flip(array_keys($d->sections)); // section id => 0 nursery, 1 primary, 2 junior, 3 senior
    $sectionOf = static fn(int $class) => $place[$d->classes[$class]['section_id']];

    // ---- What each class pays ----
    $feeRows = $price = [];
    $addFee = static function (string $type, int $class, array $amounts) use (&$feeRows, &$price, $d, $by): void {
        $id = count($feeRows) + 1;
        $feeRows[] = ['id' => $id, 'type' => $type, 'class_id' => $class, 'first_term' => $amounts[0], 'second_term' => $amounts[1], 'third_term' => $amounts[2],
            'annual' => array_sum($amounts), 'updated_by' => $by, 'updated_on' => $d->terms[count($d->terms) - $d->term]['start'] . ' 09:12:00'];
        $price[$class][] = [$id, $type, $amounts];
    };
    foreach ($d->classes as $c) {
        $s = $sectionOf($c['id']);
        $tuition = [85000, 105000, 135000, 160000][$s] + 2500 * ($c['level'] % 3);
        $addFee('Tuition', $c['id'], [$tuition, $tuition, $tuition]);
        $addFee('Computer and Exams', $c['id'], array_fill(0, 3, [5000, 8000, 12000, 15000][$s]));
        $addFee('Books and Materials', $c['id'], [[18000, 25000, 32000, 36000][$s], 0, 0]);
        $addFee('Development Levy', $c['id'], [[10000, 10000, 15000, 15000][$s], 0, 0]);
    }
    $addFee('BECE Registration', 11, [0, 32000, 0]);
    $addFee('WAEC Registration', 14, [0, 45000, 0]);
    $d->insert('compulsory_fees', $feeRows);

    // ---- Hostels: some of the older pupils board ----
    $houses = [1 => ['Palm House', 'Boys', 16, 'For boys from JSS 1 to SS 3. Four beds to a room.'], ['Orchid House', 'Girls', 12, 'For junior girls. Study room on the ground floor.'],
        ['Hibiscus House', 'Girls', 12, 'For senior girls, next to the dining hall.']];
    $rooms = $free = $members = $boarders = [];
    foreach ($houses as $h => [$name, , $beds]) {
        for ($n = 1; $n <= $beds / 4 + ($h === 1 ? 1 : 0); $n++) {
            $open = $n <= $beds / 4; // the last room of Palm House is being painted
            $rooms[count($rooms) + 1] = ['id' => count($rooms) + 1, 'hostel_id' => $h, 'room_number' => $name[0] . $n, 'capacity' => 4, 'occupied' => 0, 'status' => $open ? 1 : 0,
                'created_at' => $terms[0]['start'] . ' 09:30:00'];
            for ($b = 0; $open && $b < 4; $b++) {
                $free[$h][] = count($rooms);
            }
        }
    }
    foreach ($d->mix(array_filter($d->students, static fn($s) => $s['class_id'] >= 9 && !in_array($s['id'], $demoKids, true))) as $s) {
        $h = $s['gender'] === 'Male' ? 1 : ($s['class_id'] < 12 ? 2 : 3);
        if (count($free[$h]) > [1 => 3, 1, 6][$h]) {
            $boarders[$s['id']] = [$h, array_shift($free[$h])];
        }
    }
    $living = [1 => 0, 0, 0];
    $leaver = array_key_last($boarders);
    foreach ($terms as $i => $t) {
        foreach ($boarders as $id => [$h, $room]) {
            if ($d->classIn($d->students[$id], $t['session']) < 9) {
                continue; // too young, or not here yet
            }
            $in = $t['current'] && $id !== $leaver;
            $from = $shift($t['start'], $d->pick([-1, -1, 0]));
            $members[] = ['student_id' => $id, 'hostel_id' => $h, 'room_id' => $room, 'session' => $t['session'], 'term' => $t['term'], 'check_in' => $from,
                'check_out' => $in ? null : ($t['current'] ? $early($i, 5) : $t['end']), 'status' => $in ? 'active' : 'checked_out', 'created_at' => $from . ' 14:20:00'];
            if ($in) {
                $living[$h]++;
                $rooms[$room]['occupied']++;
            }
        }
    }
    $rows = [];
    foreach ($houses as $h => [$name, $type, $beds, $text]) {
        $rows[] = ['id' => $h, 'hostel_name' => $name, 'hostel_type' => $type, 'capacity' => $beds, 'current_students' => $living[$h],
            'occupancy_percentage' => (int) round(100 * $living[$h] / $beds), 'description' => $text, 'created_at' => $terms[0]['start'] . ' 09:10:00', 'created_' => $terms[0]['start'] . ' 09:10:00'];
    }
    $d->insert('hostels', $rows);
    $d->insert('hostel_rooms', $rooms);
    $d->insert('hostel_members', $members);

    // ---- Invoices, discounts, extra charges and payments ----
    $invoices = $payments = $charges = $notices = [];
    $tell = static function (int $student, ?int $invoice, string $kind, string $title, string $body, string $at) use (&$notices, $d): void {
        $notices[] = ['parent_id' => $d->demoParent, 'student_id' => $student, 'invoice_id' => $invoice, 'kind' => $kind, 'title' => $title, 'body' => $body, 'created_at' => $at, 'read_at' => null];
    };
    // One transfer often covers all of a child's fees, so payments share how, when and the reference.
    $visit = static function (string $day) use ($d, $stamp): array {
        $how = $d->pick(['Bank transfer', 'Bank transfer', 'Bank transfer', 'POS', 'POS', 'Cash', 'Cheque', 'Online']);
        $ref = ['Bank transfer' => 'TRF', 'POS' => 'POS', 'Cheque' => 'CHQ', 'Online' => 'WEB'][$how] ?? '';
        return [$day, $stamp($day), $how, $ref === '' ? '' : $ref . mt_rand(100000, 999999)];
    };
    $pay = static function (int $inv, float $amount, array $visit, string $note = '', ?string $void = null) use (&$payments, $d, $shift, $by, $byName): string {
        [$day, $at, $how, $ref] = $visit;
        $payments[] = ['invoice_id' => $inv, 'amount' => $amount, 'method' => $how, 'paid_on' => $day, 'reference' => $ref, 'note' => $note,
            'recorded_by' => $by, 'recorded_by_name' => $byName, 'created_at' => $at,
            'voided_at' => $void === null ? null : min($shift($day, 1) . ' 09:40:00', $d->now->format('Y-m-d H:i:s')), 'voided_by_name' => $void === null ? null : $byName, 'void_reason' => $void];
        return $at;
    };
    $lastTerm = count($terms) - 1;
    $extras = 0;
    $oneSum = null; // this term the demo parent paid for two children with one transfer
    foreach ($terms as $i => $t) {
        $made = $shift($t['start'], -10) . ' 10:';
        $voids = 0;
        foreach ($d->students as $s) {
            $class = $d->classIn($s, $t['session']);
            if ($class === null) {
                continue;
            }
            $id = $s['id'];
            $mine = in_array($id, $demoKids, true);
            // How this family pays this term.
            $luck = mt_rand(1, 100);
            $way = $t['current'] ? ($luck <= 54 ? 'paid' : ($luck <= 80 ? 'part' : 'none')) : ($luck <= [100, 97, 90][max(0, $i - $lastTerm + 3)] ? 'paid' : 'part');
            if ($mine) {
                $way = $t['current'] ? [$kidA => 'paid', $kidB => 'part', $kidC => 'none'][$id] : 'paid';
            }
            $lines = $price[$class];
            if (isset($boarders[$id]) && $class >= 9) {
                $lines[] = [0, 'Hostel', [120000, 120000, 120000]];
            }
            $family = $d->parents[$s['parent_id']]['children'];
            $third = count($family) > 2 && $id === max($family); // the family's third child pays 10% less tuition
            $day = $early($i, $t['current'] ? 9 : 5);
            $now = $visit($day);
            if ($mine && $t['current']) {
                $now = $oneSum ??= $now;
            }
            $then = $visit(min($shift($day, mt_rand(14, 28)), max($day, min($t['end'], $yesterday))));
            $total = 0;
            $list = [];
            foreach ($lines as [$fee, $type, $amounts]) {
                $amount = (float) $amounts[$t['term'] - 1];
                if ($amount <= 0) {
                    continue;
                }
                if ($t['session'] !== $d->session) {
                    $amount = round($amount * 0.9 / 500) * 500; // last year's price
                }
                $n = count($invoices) + 1;
                $changed = $madeAt = $made . sprintf('%02d:%02d', mt_rand(5, 9), mt_rand(0, 59));
                $total += $amount;
                $list[] = $type;
                $cut = $third && $type === 'Tuition';
                if ($cut) {
                    $off = $amount / 10;
                    $changed = substr($madeAt, 0, 11) . '15:' . mt_rand(10, 50) . ':00';
                    $charges[] = ['invoice_id' => $n, 'amount_before' => $amount, 'added_amount' => -$off, 'reason' => 'Sibling discount, third child', 'added_by' => $by, 'added_by_name' => $byName, 'created_at' => $changed];
                    $amount -= $off;
                    if ($mine && $t['current']) {
                        $tell($id, $n, 'discount', 'Discount of ' . $naira($off) . ' applied', $s['firstName'] . ', Tuition: Sibling discount, third child. Balance ' . $naira($amount) . '.', $changed);
                    }
                }
                $say = static fn(float $sum, float $left, string $at) => $mine && $t['current'] ? $tell($id, $n, 'payment', 'Payment of ' . $naira($sum) . ' received',
                    "{$s['firstName']}, $type ({$termName[$t['term']]} {$t['session']}). " . ($left > 0 ? 'Balance ' . $naira($left) . '.' : 'Fully paid.'), $at) : null;
                // Families who pay in part settle the small invoices first.
                $big = $type === 'Tuition' || $type === 'Hostel';
                $goal = $way === 'paid' || ($way === 'part' && !$big && $d->chance($mine ? 100 : 60)) ? $amount : ($way === 'part' && $big ? round($amount * mt_rand(6, 15) / 20 / 1000) * 1000 : 0.0);
                $first = $goal === $amount && $big && $d->chance(30) ? round($amount * mt_rand(9, 13) / 20 / 1000) * 1000 : $goal;
                if ($goal > 0) {
                    if ($big && $voids < 3 && !$mine && $d->chance(3)) {
                        $pay($n, $first, $visit($day), '', $d->pick(['Entered twice by mistake', 'Belongs to another pupil', 'Wrong amount entered']));
                        $voids++;
                    }
                    $at = $pay($n, $first, $now, $first < $goal || $goal < $amount ? 'First instalment' : '');
                    $changed = max($changed, $at);
                    $say($first, $amount - $first, $at);
                    if ($first < $goal) {
                        $at = $pay($n, $goal - $first, $then, 'Balance');
                        $changed = max($changed, $at);
                        $say($goal - $first, 0, $at);
                    }
                }
                $status = $goal >= $amount ? ($cut ? 'Paid (Discounted)' : 'Paid') : ($goal > 0 ? 'Part Payment' : 'Unpaid');
                if ($t['current'] && $status === 'Paid' && !$mine && $extras < 5 && $type === ($t['term'] === 1 ? 'Books and Materials' : 'Computer and Exams') && $d->chance(6)) {
                    [$what, $more] = [['Lost library book', 3500], ['Late pick-up, two days', 4000], ['Replacement textbook', 5500], ['Broken laboratory glassware', 2500], ['Second copy of ID card', 2000]][$extras++];
                    $changed = max($changed, $stamp($d->pick(array_slice($schoolDays[$i], -15))));
                    $charges[] = ['invoice_id' => $n, 'amount_before' => $amount, 'added_amount' => $more, 'reason' => $what, 'added_by' => $by, 'added_by_name' => $byName, 'created_at' => $changed];
                    $amount += $more;
                    $status = 'Additional Payment Required';
                }
                if ($t['current'] && $amount > $goal) {
                    $d->parents[$s['parent_id']]['owes'] = true;
                }
                $invoices[] = ['id' => $n, 'fee_id' => $fee, 'invoice_ref' => 'RMS_inv' . strtotime($madeAt) . sprintf('%06x', mt_rand(0, 0xffffff)), 'student_id' => $id, 'class_id' => $class, 'type' => $type,
                    'amount' => $amount, 'paid_amount' => $goal > 0 ? $goal : null, 'validity' => 'Per Term', 'session' => $t['session'], 'term' => $t['term'], 'status' => $status, 'updated_by' => $by, 'updated_ on' => $changed];
            }
            if ($mine && $t['current']) {
                $tell($id, null, 'invoice', "New invoice: {$termName[$t['term']]} {$t['session']}", $s['firstName'] . ': ' . implode(', ', $list) . '. Total ' . $naira($total) . '.', $made . '12:30');
            }
        }
    }
    usort($payments, static fn($a, $b) => $a['created_at'] <=> $b['created_at']);
    // One made by mistake and cancelled, for the list of cancelled invoices.
    $last = end($invoices);
    $oops = min($shift($terms[$lastTerm]['start'], 6) . ' 11:20:00', $d->now->format('Y-m-d H:i:s'));
    $invoices[] = ['id' => $last['id'] + 1, 'fee_id' => 0, 'invoice_ref' => 'RMS_inv' . strtotime($oops) . '0ca9ce', 'type' => 'Excursion', 'amount' => 0, 'paid_amount' => null,
        'validity' => 'One-off', 'status' => 'Cancelled', 'updated_by' => $by, 'updated_ on' => $oops] + $last;
    $d->insert('fees_invoices', $invoices);
    $d->insert('fee_invoice_cancellations', [['invoice_id' => $last['id'] + 1, 'amount_before' => 7500, 'status_before' => 'Unpaid', 'reason' => 'This student is not going on the trip',
        'cancelled_by' => $by, 'cancelled_by_name' => $byName, 'cancelled_at' => $oops]]);
    $d->insert('fee_payments', $payments);
    // That transfer as one family receipt (includes/fee-pay.php)
    $lines = [];
    foreach ($payments as $i => $p) {
        $v = $invoices[$p['invoice_id'] - 1];
        if ($oneSum !== null && in_array($v['student_id'], $demoKids, true) && [$p['created_at'], $p['reference'], $p['voided_at']] === [$oneSum[1], $oneSum[3], null]) {
            $s = $d->students[$v['student_id']];
            $lines[] = ['family_payment_id' => 1, 'kind' => 'invoice', 'item_id' => $v['id'], 'payment_id' => $i + 1, 'student_id' => $v['student_id'], 'student_name' => $s['firstName'] . ' ' . $s['lastName'],
                'label' => $v['type'], 'session' => $v['session'], 'term' => $v['term'], 'amount' => $p['amount'], 'balance_after' => $v['amount'] - $p['amount']];
        }
    }
    if ($lines) {
        $p = $d->parents[$d->demoParent];
        $d->insert('fee_family_payments', ['form_key' => 'demo-family-1', 'parent_id' => $d->demoParent, 'payer_name' => $p['firstName'] . ' ' . $p['lastName'], 'amount' => array_sum(array_column($lines, 'amount')),
            'method' => $oneSum[2], 'paid_on' => $oneSum[0], 'reference' => $oneSum[3], 'recorded_by' => $by, 'recorded_by_name' => $byName, 'created_at' => $oneSum[1]]);
        $d->insert('fee_family_payment_lines', $lines);
    }
    // Slips parents sent with "I have paid" (includes/payment-slips.php): three wait, one was accepted, one was not
    $debt = [];
    foreach ($invoices as $v) {
        if ($v['session'] === $d->session && $v['term'] === $d->term && $d->students[$v['student_id']]['status'] == 1) {
            $family = $d->students[$v['student_id']]['parent_id'];
            $debt[$family] = ($debt[$family] ?? 0) + $v['amount'] - (float) $v['paid_amount'];
        }
    }
    unset($debt[$d->demoParent]);
    $who = array_keys(array_filter($debt, static fn($v) => $v >= 60000));
    $slips = [];
    $slip = static function (int $parent, float $amount, string $on, array $more = []) use (&$slips): void {
        $slips[] = $more + ['form_key' => 'demo-slip-' . (count($slips) + 1), 'parent_id' => $parent, 'amount' => $amount, 'paid_on' => $on, 'method' => 'Bank transfer', 'bank' => '', 'reference' => '', 'note' => '',
            'file' => '', 'status' => 'waiting', 'reason' => '', 'family_payment_id' => null, 'decided_by' => null, 'decided_by_name' => '', 'decided_at' => null, 'created_at' => $on . ' 17:42:00'];
    };
    $answer = ['decided_by' => $by, 'decided_by_name' => $byName];
    if ($lines) {
        $slip($d->demoParent, (float) array_sum(array_column($lines, 'amount')), $oneSum[0], ['method' => $oneSum[2], 'reference' => $oneSum[3], 'status' => 'accepted', 'family_payment_id' => 1, 'decided_at' => $oneSum[1],
            'created_at' => $oneSum[1]] + $answer);
    }
    $slip($d->demoParent, 40000, $d->day('-6 days'), ['bank' => 'Sample Bank app', 'status' => 'declined', 'reason' => 'The money is not in our account yet. Please ask your bank.', 'decided_at' => $d->day('-4 days') . ' 11:05:00'] + $answer);
    $slip($d->demoParent, 50000, $yesterday, ['bank' => 'Sample Bank app', 'file' => 'demo-slip.jpg', 'note' => 'The rest will follow at the end of the month.']);
    if (count($who) > 1) {
        $slip($who[0], 50000, $yesterday, ['bank' => 'Sample Bank app', 'file' => 'demo-slip.jpg']);
        $slip($who[1], 35000, $d->day('-2 days'), ['method' => 'POS', 'reference' => 'POS 004417', 'note' => 'I paid at the school gate and have no picture.']);
    }
    $d->insert('fee_payment_slips', $slips);
    $d->insert('fee_invoice_charges', $charges);

    // ---- School services: plans, then who is on them each term ----
    $setUp = $shift($terms[0]['start'], -20);
    $plans = static function (string $table, array $list) use ($d, $setUp, $by): array {
        $rows = [];
        foreach ($list as $i => [$name, $amount, $length]) {
            $rows[] = ['id' => $i + 1, 'category' => $name, 'amount' => (string) $amount, 'duration' => $length, 'date' => $setUp, 'updated_by' => $by]
                + ($table === 'lunch_fees' ? [] : ['updated_on' => $setUp . ' 11:00:00']);
        }
        $d->insert($table, $rows);
        return $rows;
    };
    $breakfast = $plans('breakfast_fees', [['Nursery', 32000, 'Term'], ['Primary', 38000, 'Term'], ['Junior Secondary', 45000, 'Term'], ['Senior Secondary', 48000, 'Term'], ['Weekly', 4500, 'One Week']]);
    $lunch = $plans('lunch_fees', [['Nursery', 42000, 'Term'], ['Primary', 50000, 'Term'], ['Junior Secondary', 58000, 'Term'], ['Senior Secondary', 62000, 'Term'], ['Fridays Only', 14000, 'Fridays'], ['Weekly', 6000, 'One Week']]);
    $iep = $plans('iep_fees', [['Reading Support', 45000, 'Term'], ['Speech and Language', 65000, 'Term'], ['Full Support Plan', 150000, 'Whole Session']]);
    $shadow = $plans('shadow_fees', [['Morning Support', 90000, 'Term'], ['Full Day Support', 420000, 'Whole Session']]);
    $routes = [];
    foreach ([['Ikeja and Ogba', 'Both-ways', 'Weekdays', 48000], ['Magodo and Maryland', 'Both-ways', 'Weekdays', 52000], ['Yaba and Surulere', 'Both-ways', 'Weekdays', 60000], ['Ikeja and Ogba', 'One-way', 'Weekdays', 28000],
        ['Yaba and Surulere', 'One-way', 'Weekdays', 34000], ['Saturday lessons, Ikeja', 'Both-ways', 'Weekends', 18000]] as $i => [$name, $type, $when, $fare]) {
        $routes[] = ['id' => $i + 1, 'route' => $name, 'type' => $type, 'category' => $when, 'fare' => $fare, 'updated_by' => $by, 'updated_on' => $setUp . ' 11:20:00', 'create_datetime' => $setUp . ' 11:20:00'];
    }
    $d->insert('routes', $routes);

    $routeFor = static function (array $s) use ($routes, $d): array {
        foreach ([['Yaba', 'Surulere'], ['Magodo', 'Maryland']] as $i => $areas) {
            if (str_contains($s['address'], $areas[0] . ',') || str_contains($s['address'], $areas[1] . ',')) {
                return $routes[$i ? 1 : $d->pick([2, 2, 4])];
            }
        }
        return $routes[$d->pick([0, 0, 0, 3])];
    };
    $users = ['shuttle' => [], 'lunch' => [], 'breakfast' => [], 'iep' => [], 'shadow' => []]; // service => pupil => [plan, saved duration]
    foreach ($d->students as $id => $s) {
        $boards = isset($boarders[$id]);
        if (in_array($id, $demoKids, true) || $boards) {
            continue; // the demo family is set below; boarders live and eat at school
        }
        $sec = $sectionOf($s['class_id']);
        if ($d->chance(24)) {
            $users['shuttle'][$id] = [$routeFor($s), null];
        }
        if ($s['class_id'] > 10 && $d->chance(6)) {
            $users['shuttle'][$id] = [$routes[5], null];
        }
        if ($d->chance(26)) {
            $users['lunch'][$id] = [$lunch[$d->pick([$sec, $sec, $sec, $sec, 4, 5])], null];
        }
        if ($d->chance(12)) {
            $users['breakfast'][$id] = [$breakfast[$d->pick([$sec, $sec, $sec, 4])], null];
        }
    }
    $young = $d->mix(array_diff(array_keys(array_filter($d->students, static fn($s) => $s['class_id'] < 9)), $demoKids));
    foreach ([[$iep[0], 'Term'], [$iep[0], '1'], [$iep[1], 'Term'], [$iep[1], '1'], [$iep[2], 'Whole Session'], [$iep[2], '2'], [$shadow[0], 'Term'], [$shadow[0], '2'], [$shadow[1], 'Whole Session']] as $i => $plan) {
        $users[$i < 6 ? 'iep' : 'shadow'][$young[$i]] = $plan;
    }
    $users['shuttle'] += [$kidA => [$routeFor($d->students[$kidA]), null], $kidB => [$routeFor($d->students[$kidB]), null]];
    $users['shuttle'][$kidB][0] = $users['shuttle'][$kidA][0];
    $users['lunch'] += [$kidA => [$lunch[1], null], $kidC => [$lunch[2], null]];
    $users['breakfast'] += [$kidA => [$breakfast[1], null], $kidB => [$breakfast[1], null]];
    $users['iep'][$kidA] = [$iep[0], '1'];
    $users['shadow'][$kidA] = [$shadow[0], '2'];
    $unpaidMine = ['shuttle' => $kidB, 'lunch' => $kidC];

    foreach ($users as $kind => $list) {
        foreach (array_keys($list) as $id) {
            $d->students[$id][$kind] = true; // for the help requests
        }
        $rows = [];
        $long = $kind === 'iep' || $kind === 'shadow';
        foreach ($terms as $i => $t) {
            foreach ($list as $id => [$plan, $length]) {
                if ($d->classIn($d->students[$id], $t['session']) === null || ($long && $t['session'] !== $d->session)) {
                    continue;
                }
                if (in_array($length, $kind === 'iep' ? ['2', 'Whole Session'] : ['Whole Session'], true) && $t['term'] !== 1) {
                    continue; // paid for the whole session in the first term
                }
                $on = $shift($t['start'], mt_rand(-6, 4));
                $mine = in_array($id, $demoKids, true);
                $paid = $mine ? !$t['current'] || ($unpaidMine[$kind] ?? 0) !== $id : $d->chance($t['current'] ? 68 : ($t['session'] === $d->session ? 96 : 99));
                $day = $paid ? max($on, $early($i, 4)) : null;
                $fee = (int) ($plan['fare'] ?? $plan['amount']);
                $row = [($kind === 'shuttle' ? 'route' : $kind) . '_id' => $plan['id'], $kind === 'shuttle' ? 'fare' : 'fee' => $fee, 'student_id' => $id, 'parent_id' => $d->students[$id]['parent_id'],
                    'paid_amount' => $paid ? $fee : 0, 'payment_date' => $day, 'term' => $t['term'], 'session' => $t['session'], 'status' => $paid ? 'Paid' : 'Unpaid'];
                if ($long) {
                    $row['duration'] = $length;
                }
                if ($kind === 'lunch') {
                    $row['updated_on'] = $day;
                }
                $row[$kind === 'shuttle' ? 'updated_on' : 'create_datetime'] = ($kind === 'shuttle' && $paid ? $day : $on) . ' 12:' . mt_rand(10, 59) . ':00';
                $rows[] = $row;
                if ($mine && $t['current'] && $kind !== 'breakfast' && $paid) {
                    $label = ['shuttle' => 'Shuttle', 'lunch' => 'Lunch', 'iep' => 'IEP', 'shadow' => 'Shadow Teacher'][$kind];
                    $s = $d->students[$id];
                    $tell($id, null, $kind, "$label subscription: Paid", "{$s['firstName']} {$s['lastName']}: payment of {$naira($fee)} received.", $stamp($day));
                }
            }
        }
        $d->insert($kind . '_members', $rows);
    }

    // ---- Drivers and vehicles ----
    $drivers = $vehicles = [];
    foreach (array_values(array_filter($d->staff, static fn($s) => $s['job'] === 'driver')) as $i => $s) {
        $drivers[] = ['id' => $i + 1, 'first_name' => $s['first_name'], 'last_name' => $s['last_name'], 'phone' => $s['mobile_number'], 'license_no' => sprintf('DEMO%05dAA%02d', 48210 + 731 * $i, 11 + $i),
            'address' => $s['current_address'], 'status' => 1, 'created_at' => $setUp . ' 12:00:00'];
    }
    $d->insert('drivers', $drivers);
    foreach ([['Toyota Coaster', 30, 'bus', 1, 'active'], ['Toyota Hiace', 18, 'bus', 2, 'active'], ['Nissan Urvan', 14, 'van', 3, 'active'], ['Toyota Hiace', 18, 'bus', null, 'maintenance'], ['Toyota Corolla', 4, 'car', null, 'active']] as $i => [$model, $seats, $type, $driver, $state]) {
        $vehicles[] = ['id' => $i + 1, 'plate_number' => sprintf('RMS-%d DM', 101 + $i), 'model' => $model, 'capacity' => $seats, 'vehicle_type' => $type, 'driver_id' => $driver, 'status' => $state, 'created_at' => $setUp . ' 12:15:00'];
    }
    $d->insert('vehicles', $vehicles);

    // ---- Expenses, month by month ----
    $spend = [];
    $spent = static function (string $what, float $amount, string $day, string $note = '') use (&$spend, $terms, $by, $yesterday, $stamp): void {
        if ($day > $yesterday) {
            return;
        }
        $in = $terms[0];
        foreach ($terms as $t) {
            $in = $t['start'] <= $day ? $t : $in;
        }
        $spend[] = ['description' => $what, 'amount' => $amount, 'session' => $in['session'], 'term' => $in['term'], 'date' => $day, 'note' => $note === '' ? null : $note, 'updated_by' => $by, 'create_datetime' => $stamp($day)];
    };
    for ($m = new DateTimeImmutable(substr($terms[0]['start'], 0, 7) . '-01'); $m->format('Y-m-d') <= $yesterday; $m = $m->modify('+1 month')) {
        $on = static function (int $day) use ($m): string { // the working day on or after it
            $t = $m->modify('+' . ($day - 1) . ' days');
            return $t->modify('+' . ([6 => 2, 7 => 1][(int) $t->format('N')] ?? 0) . ' days')->format('Y-m-d');
        };
        $month = $m->format('F Y');
        $open = $m->format('n') !== '8';
        $wages = array_sum(array_map(static fn($s) => $s['employment_date'] <= $m->format('Y-m-d') ? $s['gross'] : 0, $d->staff));
        $spent("Staff salaries, $month", $wages, $m->modify('last day of this month')->modify('-' . max(0, (int) $m->modify('last day of this month')->format('N') - 5) . ' days')->format('Y-m-d'), 'Basic pay and allowances, before tax and pension');
        $spent("Electricity bill, $month", 500 * mt_rand($open ? 170 : 60, $open ? 260 : 90), $on(mt_rand(4, 8)));
        $litres = 10 * mt_rand($open ? 10 : 4, $open ? 16 : 6);
        $spent('Diesel for the generator', 1150 * $litres, $on(mt_rand(9, 13)), "$litres litres");
        $spent("Internet, $month", 45000, $on(2));
        if (!$open) {
            $spent('Painting of the primary block', 385000, $on(12), 'Holiday work, two coats');
            $spent('Repair of classroom furniture', 164500, $on(18), '32 desks and 18 chairs');
            continue;
        }
        $spent('Fuel for school buses', 1000 * mt_rand(140, 230), $on(mt_rand(14, 17)));
        $spent('Cleaning supplies', 500 * mt_rand(50, 95), $on(mt_rand(3, 10)));
        $spent('Food items for the kitchen', 1000 * mt_rand(620, 860), $on(mt_rand(4, 9)), 'Breakfast, lunch and hostel meals');
        if ($d->chance(50)) {
            [$what, $amount, $note] = $d->pick([['Borehole pump servicing', 38000, ''], ['Plumbing repairs, girls\' toilets', 27500, ''], ['Printer toner and paper', 64000, '3 toners, 20 reams'], ['Servicing of the Coaster bus', 92000, 'Oil, filters and brake pads'], ['Fumigation of the premises', 75000, '']]);
            $spent($what, (float) $amount, $on(mt_rand(18, 25)), $note);
        }
    }
    foreach ($terms as $i => $t) {
        $mid = static fn(int $w) => $d->schoolDays($shift($t['start'], $w * 7), $shift($t['start'], $w * 7 + 6))[0] ?? $shift($t['start'], $w * 7);
        $spent('Exercise books, chalk and markers', 1000 * mt_rand(180, 260), $mid(0), 'For all classes');
        $spent('First aid supplies for the sick bay', 500 * mt_rand(70, 110), $mid(2));
        $spent('Science laboratory reagents', 1000 * mt_rand(70, 120), $mid(3));
        $spent(['', 'Excursion transport, Primary 4 to 6', 'Inter-house sports day', 'Prize-giving day and graduation'][$t['term']], [0, 145000, 420000, 510000][$t['term']], $mid([0, 6, 7, 8][$t['term']]));
        $spent('Printing of examination papers', 1000 * mt_rand(150, 210), $mid(9));
    }
    usort($spend, static fn($a, $b) => $a['date'] <=> $b['date']);
    foreach ($spend as $i => &$row) {
        $row = ['id' => $i + 1] + $row;
    }
    unset($row);
    $d->insert('expenses', $spend);

    // Their categories (a few lines are left without one), and what came in besides the fees
    require_once __DIR__ . '/../../money-lines.php';
    $cats = $catOf = $lines = [];
    foreach (['expense', 'income'] as $kind) {
        foreach (money_book($kind)['start'] as $code => $name) {
            $cats[] = ['id' => count($cats) + 1, 'kind' => $kind, 'name' => $name, 'code' => is_string($code) ? $code : ''];
            $catOf[$kind][$name] = count($cats);
        }
    }
    $d->insert('money_categories', $cats);
    $d->insert('app_settings', [['name' => 'money_categories_made', 'value' => '1']]);
    $find = ['salaries' => 'Salaries and pension', 'Electricity' => 'Electricity and water', 'Borehole' => 'Electricity and water', 'Diesel' => 'Fuel and diesel', 'Fuel' => 'Fuel and diesel', 'Internet' => 'Internet and phone',
        'Painting' => 'Repairs and maintenance', 'Repair' => 'Repairs and maintenance', 'Plumbing' => 'Repairs and maintenance', 'Cleaning' => 'Cleaning', 'Food' => 'Food and kitchen', 'Exercise books' => 'Books and stationery',
        'First aid' => 'Health and first aid', 'reagents' => 'Books and stationery', 'Excursion' => 'Events and trips', 'sports day' => 'Events and trips', 'Prize-giving' => 'Events and trips', 'examination papers' => 'Printing and exams'];
    foreach ($spend as $row) {
        foreach ($find as $word => $name) {
            if (stripos($row['description'], $word) !== false) {
                $lines[] = ['expense_id' => $row['id'], 'category_id' => $catOf['expense'][$name], 'set_by' => $by, 'set_at' => $row['create_datetime']];
                break;
            }
        }
    }
    $d->insert('expense_category_lines', $lines);
    $came = [];
    foreach ($terms as $t) {
        foreach ([[2, 'School hall for a wedding', 'Hall hire, Saturday', 150000.0, 'Hall and field rent'], [5, 'Football field, community league', 'League committee', 80000.0, 'Hall and field rent'], [6, 'Library books', 'Old students', 250000.0, 'Donations'], [8, 'Workbooks sold to parents', '', 96500.0, 'Book sales']] as [$week, $what, $from, $sum, $cat]) {
            if (($day = $shift($t['start'], $week * 7 + 1)) <= $yesterday) {
                $came[] = ['description' => $what, 'payer' => $from, 'amount' => $sum, 'session' => $t['session'], 'term' => $t['term'], 'date' => $day, 'category_id' => $catOf['income'][$cat], 'created_by' => $by, 'created_at' => "$day 10:15:00"];
            }
        }
    }
    $d->insert('other_income', $came);

    // ---- School shop ----
    $at = $terms[0]['start'] . ' 08:30:00';
    $rows = [];
    foreach (['Uniforms' => 'Everyday and formal school wear', 'Sportswear' => 'House vests, tracksuits and socks', 'Books' => 'Textbooks, readers and workbooks', 'Stationery' => 'Exercise books, pens and maths sets', 'Bags and Accessories' => 'School bags, badges, caps and bottles'] as $name => $text) {
        $rows[] = ['category_id' => count($rows) + 1, 'category_name' => $name, 'category_description' => $text, 'created_at' => $at, 'updated_at' => $at];
    }
    $d->insert('product_categories', $rows);
    $products = [];
    // Our own drawings. Copies in the uploads folder are shown, so a visitor who deletes a product loses its picture only until the next reset.
    $drawn = __DIR__ . '/../files/shop/';
    $shown = __DIR__ . '/../../../uploads/shop/';
    $picture = static function (string $key) use ($drawn, $shown): ?string {
        $file = "demo-$key.webp";
        return is_file($shown . $file) || (is_file($drawn . $file) && (is_dir($shown) || @mkdir($shown, 0755, true)) && @copy($drawn . $file, $shown . $file)) ? $file : null;
    };
    foreach ([['Primary shirt', 'White short-sleeved shirt with the school badge. Sizes 4 to 12.', 6500, 64, 1, 'shirt'], ['Primary pinafore', 'Navy blue pinafore, knee length. Sizes 4 to 12.', 9500, 38, 1, 'pinafore'], ['Navy shorts', 'Hard-wearing shorts with an elastic back. Sizes 4 to 12.', 5500, 41, 1, 'shorts'],
        ['Secondary blazer', 'Lined navy blazer with an embroidered badge.', 24500, 4, 1, 'blazer'], ['School cardigan', 'Warm navy cardigan for the harmattan months.', 11000, 22, 1, 'cardigan'], ['School tie', 'Striped tie, ready knotted for primary pupils.', 2500, 73, 1, 'tie'],
        ['House vest', 'Sports vest in red, blue, green or yellow. Choose the house.', 4000, 55, 2, 'vest'], ['School tracksuit', 'Two-piece tracksuit for games and cold mornings.', 15500, 3, 2, 'tracksuit'], ['Sports socks, pair', 'White ankle socks with cushioned soles.', 1200, 90, 2, 'socks'],
        ['English workbook, primary', 'Reading and grammar practice for the year.', 3500, 47, 3, 'english'], ['Mathematics workbook, primary', 'Practice questions with answers at the back.', 3500, 0, 3, 'maths'], ['Junior secondary atlas', 'Colour maps of Nigeria, Africa and the world.', 7800, 16, 3, 'atlas'],
        ['Exercise books, pack of 12', 'Eighty-leaf ruled books with the school cover.', 4800, 120, 4, 'exercise'], ['Mathematical set', 'Compass, divider, protractor, set squares and ruler.', 2200, 34, 4, 'mathset'], ['Pens, box of 10', 'Blue ballpoint pens.', 1500, 5, 4, 'pens'],
        ['School backpack', 'Padded straps, two pockets and a name label.', 18500, 0, 5, 'bag'], ['Water bottle', 'Leak-proof 600 ml bottle.', 3800, 27, 5, 'bottle'], ['PE cap', 'Cotton cap with the school badge.', 2800, 31, 5, 'cap']] as $i => [$name, $text, $cost, $left, $group, $key]) {
        $products[$i + 1] = ['id' => $i + 1, 'name' => $name, 'description' => $text, 'price' => $cost, 'quantity_available' => $left, 'category_id' => (string) $group, 'image_url' => $picture($key)];
    }
    $d->insert('products', $products);
    // Sizes with the stock of each: together they are the stock of the product above.
    $sizes = $sizesOf = [];
    foreach ([1 => ['Size 4' => 9, 'Size 6' => 14, 'Size 8' => 16, 'Size 10' => 13, 'Size 12' => 12], 3 => ['Size 4' => 6, 'Size 6' => 9, 'Size 8' => 11, 'Size 10' => 8, 'Size 12' => 7],
        7 => ['Red house' => 17, 'Blue house' => 14, 'Green house' => 13, 'Yellow house' => 11]] as $item => $list) {
        foreach ($list as $label => $left) {
            $sizes[] = $sizesOf[$item][] = ['id' => count($sizes) + 1, 'product_id' => $item, 'label' => $label, 'quantity' => $left, 'sort' => count($sizesOf[$item] ?? []), 'active' => 1];
        }
    }
    $d->insert('product_sizes', $sizes);

    $plan = [];
    foreach ($terms as $i => $t) {
        $here = array_keys(array_filter($d->parents, static function ($p) use ($d, $t) {
            foreach ($p['children'] as $c) {
                if ($d->classIn($d->students[$c], $t['session']) !== null) {
                    return true;
                }
            }
            return false;
        }));
        for ($n = 0; $n < 26; $n++) {
            $plan[] = [$early($i, $n < 12 ? 3 : 20), $d->pick($here), $d->pick(array_keys($products)), null];
        }
        $plan[] = [$early($i, 2), $d->demoParent, $d->pick([1, 2, 13]), 'Completed'];
    }
    foreach ([[-34, 7, 'Completed'], [-19, 16, 'Cancelled'], [-1, 5, 'Processing']] as [$ago, $item, $state]) {
        $plan[] = [max($terms[$lastTerm]['start'], $d->day("$ago days")), $d->demoParent, $item, $state];
    }
    foreach ([-6, -4, -3, -2, -1] as $ago) {
        $plan[] = [$d->day("$ago days"), $d->pick(array_keys($d->parents)), $d->pick([1, 3, 6, 9, 13, 14, 17, 18]), 'Processing'];
    }
    $sent = [];
    foreach ($plan as [$day, $parent, $item, $state]) {
        // Parents order from their phones at any time of day.
        $sent[] = [sprintf('%s %02d:%02d:%02d', $day, mt_rand(7, 21), mt_rand(0, 59), mt_rand(0, 59)), $parent, $item, $state];
    }
    sort($sent);
    $orders = $items = $bySize = [];
    foreach ($sent as $i => [$when, $parent, $item, $state]) {
        $p = $d->parents[$parent];
        $many = $item === 16 || $item === 4 || $item === 8 ? 1 : $d->pick([1, 1, 2, 2, 3]);
        $state ??= substr($when, 0, 10) > $d->day('-8 days') && $d->chance(60) ? 'Processing' : ($d->chance(7) ? 'Cancelled' : 'Completed');
        $done = $state === 'Processing' ? $when : $stamp(min($shift(substr($when, 0, 10), mt_rand(1, 5)), $d->day('today')));
        $things = [[$item, $many]];
        if ($parent === $d->demoParent && $state === 'Processing' && $when > $d->day('-2 days')) {
            $things[] = [1, 2]; // one order with two kinds of things
        }
        $new = $state === 'Processing' && $when > $d->day('-4 days'); // ordered since the parents choose sizes and pay afterwards
        $sum = array_sum(array_map(static fn($x) => $x[1] * $products[$x[0]]['price'], $things));
        $orders[] = ['id' => $i + 1, 'order_ref' => '#' . strtotime($when), 'parent_id' => $parent, 'purchase_date' => $when, 'name' => $p['firstName'] . ' ' . $p['lastName'], 'phone' => $p['phoneNumber'], 'email' => $p['email'],
            'total' => $sum, 'total_amount' => $sum, 'payment' => $new ? 'Not paid' : 'Cash', 'status' => $state, 'order_date' => max($when, $done), 'stock_taken' => $state === 'Cancelled' ? 2 : 1];
        foreach ($things as [$item, $many]) {
            $items[] = ['id' => count($items) + 1, 'order_id' => $i + 1, 'product_id' => $item, 'quantity' => $many, 'price_at_purchase' => $products[$item]['price']];
            if ($new && isset($sizesOf[$item])) {
                $size = $sizesOf[$item][($i + 1) % count($sizesOf[$item])];
                $bySize[] = ['order_item_id' => count($items), 'size_id' => $size['id'], 'label' => $size['label']];
            }
        }
        if ($parent === $d->demoParent && $state !== 'Processing' && $when > $terms[$lastTerm]['start']) {
            $ref = '#' . strtotime($when);
            $notices[] = ['parent_id' => $parent, 'student_id' => 0, 'invoice_id' => null, 'kind' => 'order', 'title' => "Order $ref: $state",
                'body' => "Your order $ref" . ($state === 'Completed' ? ' is completed.' : ' was cancelled. Contact the school if you have already paid.'), 'created_at' => $done, 'read_at' => null];
        }
    }
    $d->insert('orders', $orders);
    $d->insert('order_items', $items);
    $d->insert('order_item_sizes', $bySize);

    // ---- The demo parent's bell: the last three pieces of news are unread ----
    usort($notices, static fn($a, $b) => $a['created_at'] <=> $b['created_at']);
    foreach ($notices as $i => &$n) {
        if ($i < count($notices) - 3) {
            $n['read_at'] = min($shift(substr($n['created_at'], 0, 10), 1) . ' 19:05:00', $d->now->format('Y-m-d H:i:s'));
        }
    }
    unset($n);
    $d->insert('parent_fee_notices', $notices);
};
