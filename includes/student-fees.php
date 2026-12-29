<?php
/**
 * Fees and services of one student, for the student profile in the owner portal.
 *
 *   student_fees_summary($pdo, $studentId, $session, $term)   the figures (array)
 *   student_fees_card($pdo, $studentId, $session, $term)      the same as a card (HTML), links relative to super-admin/<module>/
 *
 * Same rules as Student Invoices and the Administration dashboard (includes/fee-totals.php): a "Paid" invoice
 * with no amount recorded counts as paid in full, and nothing is owed on Paid or Paid (Discounted).
 * School services (meals, shuttle, IEP, shadow teacher) are kept outside the invoices, so they are added
 * on their own line; unpaid ones from earlier years are only pointed out, not added.
 * Read-only.
 */

require_once __DIR__ . '/service-plans.php';
require_once __DIR__ . '/fee-totals.php';

if (!function_exists('student_fees_summary')) {
    function student_fees_summary(PDO $pdo, int $studentId, string $session, int $term): array
    {
        $rows = static function (string $sql, array $args) use ($pdo): array {
            try {
                $st = $pdo->prepare($sql);
                $st->execute($args);
                return $st->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) { // a table the school does not have yet
                error_log('student_fees_summary: ' . $e->getMessage());
                return [];
            }
        };
        $out = ['invoices' => [], 'total' => 0.0, 'paid' => 0.0, 'owed' => 0.0, 'services' => [], 'hostel' => null,
            'svc' => ['total' => 0.0, 'paid' => 0.0, 'owed' => 0.0], 'older' => []];
        foreach ($rows('SELECT i.id, i.invoice_ref, i.type, i.session, i.term, i.amount, i.paid_amount, i.status FROM fees_invoices i
                         WHERE i.student_id = ? AND ' . fee_invoice_shown_sql($pdo) . ' ORDER BY i.session DESC, i.term DESC, i.id', [$studentId]) as $r) {
            $amount = (float) $r['amount'];
            $paid = fee_invoice_paid($r);
            $owed = fee_invoice_owed($r);
            $out['total'] += $amount;
            $out['paid'] += $paid;
            $out['owed'] += $owed;
            $out['invoices'][] = ['paid_amount' => $paid, 'balance' => $owed] + $r;
        }
        foreach (service_charges($pdo, ['students' => [$studentId]]) as $c) {
            if ($c['session'] === $session) {
                $out['svc']['total'] += $c['amount'];
                $out['svc']['paid'] += $c['paid'];
                $out['svc']['owed'] += $c['owed'];
            } elseif ($c['owed'] > 0) {
                $out['older'][] = $c;
            }
        }
        foreach (service_kinds() as $kind => [$plans, $table, $col]) {
            $long = in_array($kind, ['iep', 'shadow'], true);
            $whole = $long ? " OR (m.term < ? AND m.duration IN ('" . implode("', '", service_session_durations($kind)) . "'))" : '';
            foreach ($rows("SELECT m.id, m.paid_amount, m.fee, m.status, p.category, " . ($long ? 'm.duration' : 'p.duration') . " FROM `$table` m LEFT JOIN `$plans` p ON p.id = m.`$col`
                             WHERE m.student_id = ? AND m.session = ? AND (m.term = ?$whole) ORDER BY m.id", array_merge([$studentId, $session, $term], $long ? [$term] : [])) as $r) {
                $name = ['breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'iep' => 'IEP', 'shadow' => 'Shadow teacher'][$kind];
                $out['services'][] = ['service' => $name, 'plan' => implode(', ', array_filter([trim((string) $r['category']), service_duration_label($kind, $r['duration'])])),
                    'fee' => (float) str_replace(',', '', (string) $r['fee']), 'status' => (string) $r['status'], 'kind' => $kind, 'id' => (int) $r['id'], 'paid' => (float) $r['paid_amount']];
            }
        }
        foreach ($rows('SELECT m.id, m.paid_amount, m.fare, m.status, r.route, r.type, r.category FROM shuttle_members m LEFT JOIN routes r ON r.id = m.route_id
                         WHERE m.student_id = ? AND m.session = ? AND m.term = ? ORDER BY m.id', [$studentId, $session, $term]) as $r) {
            $out['services'][] = ['service' => 'Shuttle', 'plan' => implode(', ', array_filter([$r['route'], $r['type'], $r['category']])),
                'fee' => (float) $r['fare'], 'status' => (string) $r['status'], 'kind' => 'shuttle', 'id' => (int) $r['id'], 'paid' => (float) $r['paid_amount']];
        }
        $h = $rows("SELECT h.hostel_name, r.room_number, m.check_in FROM hostel_members m INNER JOIN hostels h ON h.id = m.hostel_id
                    LEFT JOIN hostel_rooms r ON r.id = m.room_id
                    WHERE m.student_id = ? AND m.session = ? AND m.term = ? AND m.status = 'active' ORDER BY m.id DESC LIMIT 1", [$studentId, $session, $term]);
        $out['hostel'] = $h[0] ?? null;
        return $out;
    }

    function student_fees_card(PDO $pdo, int $studentId, string $session, int $term, ?array $f = null): string
    {
        $f ??= student_fees_summary($pdo, $studentId, $session, $term);
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $n = static fn($v) => '₦' . number_format((float) $v, 2);
        $terms = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
        $tone = static fn(float $v) => $v > 0 ? 'text-danger' : 'text-success';
        $left = static fn(float $v) => $v > 0 ? $n($v) . ' to pay' : 'Paid';
        $out = '<section class="block" id="studentFees"><header class="block-head"><h2>Fees and services</h2><a href="../administration/bill-students.php?student=' . $studentId . '">Add a fee</a></header><div class="block-body">';
        if ($f['svc']['total'] > 0) {
            $all = $f['owed'] + $f['svc']['owed'];
            $out .= '<p class="mb-1">Invoices and services together: <strong class="' . $tone($all) . '">' . $n($all) . '</strong> to pay</p>'
                . '<p class="mb-1">School services in ' . $h($session) . ': charged <strong>' . $n($f['svc']['total']) . '</strong>, paid <strong>' . $n($f['svc']['paid'])
                . '</strong>, balance <strong class="' . $tone($f['svc']['owed']) . '">' . $n($f['svc']['owed']) . '</strong></p>';
        }
        if ($f['invoices']) {
            $out .= '<p>' . ($f['svc']['total'] > 0 ? 'Invoices: charged' : 'Charged') . ' <strong>' . $n($f['total']) . '</strong>, paid <strong>' . $n($f['paid'])
                . '</strong>, balance <strong class="' . $tone($f['owed']) . '">' . $n($f['owed']) . '</strong></p>';
            $byTerm = []; // newest first, as they were read
            foreach ($f['invoices'] as $i) {
                $byTerm[$i['session'] . '|' . (int) $i['term']][] = $i;
            }
            $now = isset($byTerm["$session|$term"]) ? "$session|$term" : array_key_first($byTerm);
            foreach ($byTerm as $key => $list) {
                [$year, $t] = explode('|', $key);
                $owed = array_sum(array_column($list, 'balance'));
                $out .= '<details class="fold"' . ($key === $now ? ' open' : '') . '><summary><span class="row-main">' . $h(($terms[(int) $t] ?? 'Term ' . $t) . ' ' . $year)
                    . '</span><span class="row-end"><strong class="' . $tone($owed) . '">' . $left($owed) . '</strong></span></summary>'
                    . '<div class="table-responsive"><table class="table table-sm" data-sum="Balance,Status"><thead><tr><th>Fee</th><th>Amount</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead><tbody>';
                foreach ($list as $i) {
                    $out .= '<tr><td><a href="../administration/update-invoice-status.php?id=' . (int) $i['id'] . '">' . $h($i['type']) . '</a></td><td>' . $n($i['amount'])
                        . '</td><td>' . $n($i['paid_amount']) . '</td><td class="' . $tone($i['balance']) . '">' . $n($i['balance']) . '</td><td>' . $h($i['status']) . '</td></tr>';
                }
                $out .= '</tbody></table></div></details>';
            }
        } else {
            $out .= '<p class="text-muted mb-0">No invoices yet.</p>';
        }
        if ($f['older']) {
            $out .= '<p class="small text-muted mt-2 mb-0">Also still marked Unpaid from earlier years, not added above: '
                . implode('; ', array_map(static fn($c) => '<a href="../administration/service-payment.php?kind=' . $c['kind'] . '&amp;id=' . $c['id'] . '">'
                    . $h($c['service'] . ', ' . ($terms[$c['term']] ?? 'Term ' . $c['term']) . ' ' . $c['session'] . ', ' . $n($c['owed'])) . '</a>', $f['older'])) . '.</p>';
        }
        if ($f['services'] || $f['hostel']) {
            $out .= '<h3 class="h6 mt-4">Services this term</h3><ul class="list-unstyled mb-0">';
            foreach ($f['services'] as $s) {
                $part = $s['paid'] > 0 && $s['status'] !== 'Paid' ? ', ' . $n($s['paid']) . ' paid' : '';
                $out .= '<li><a href="../administration/service-payment.php?kind=' . $s['kind'] . '&amp;id=' . $s['id'] . '">' . $h($s['service']) . '</a>' . ($s['plan'] !== '' ? ' (' . $h($s['plan']) . ')' : '') . ': ' . $n($s['fee'])
                    . ' <span class="' . ($s['status'] === 'Paid' ? 'text-success' : 'text-danger') . '">' . $h($s['status'] . $part) . '</span></li>';
            }
            if ($f['hostel']) {
                $out .= '<li>Hostel: ' . $h($f['hostel']['hostel_name']) . (!empty($f['hostel']['room_number']) ? ', room ' . $h($f['hostel']['room_number']) : '')
                    . (!empty($f['hostel']['check_in']) ? ', since ' . $h(date('j M Y', strtotime((string) $f['hostel']['check_in']))) : '') . '</li>';
            }
            $out .= '</ul>';
        }
        return $out . '</div></section>';
    }
}
