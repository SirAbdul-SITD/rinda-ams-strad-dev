<?php
/**
 * What a family owes: every open fee of the children of one parent, and the list of all debtors.
 * Used by Family payment, Debtors and the family receipt. Read only.
 *
 *   fee_open_lines($pdo, $session, [12, 13])   open invoices and unpaid school services, oldest first
 *   fee_family_people($pdo)                    which parent each student belongs to, with the phone number
 *   fee_debtors($pdo, $session, 'family')      one row for each family (or 'student') that owes money
 *
 * The figures are those of fee_balances() (includes/fee-totals.php): every unpaid invoice, and the school
 * services of the current academic year. Students who left are in them too.
 */
require_once __DIR__ . '/fee-ledger.php';
require_once __DIR__ . '/fee-totals.php';

if (!function_exists('fee_open_lines')) {

    /**
     * Rows: kind (invoice, breakfast, lunch, iep, shadow, shuttle), id, student_id, student, admission_no, status, class_id, class,
     * label, session, term, amount, paid, owed. Invoices come before the services of the same term.
     * $students null: everybody.
     */
    function fee_open_lines(PDO $pdo, string $currSession, ?array $students = null): array
    {
        $in = '';
        if ($students !== null) {
            $students = array_values(array_unique(array_filter(array_map('intval', $students))));
            if (!$students) {
                return [];
            }
            $in = ' AND i.student_id IN (' . implode(',', $students) . ')';
        }
        $out = [];
        foreach ($pdo->query("SELECT i.*, CONCAT(s.firstName, ' ', s.lastName) AS student, s.admission_no, s.status AS student_status, s.class_id AS class_now, c.class
                FROM fees_invoices i INNER JOIN students s ON s.id = i.student_id LEFT JOIN classes c ON c.id = s.class_id
                WHERE i.amount != 0$in ORDER BY i.id")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $owed = fee_invoice_owed($r);
            if ($owed > 0) {
                $out[] = ['kind' => 'invoice', 'id' => (int) $r['id'], 'student_id' => (int) $r['student_id'], 'student' => trim((string) $r['student']),
                    'admission_no' => (string) $r['admission_no'], 'status' => (int) $r['student_status'], 'class_id' => (int) $r['class_now'], 'class' => (string) $r['class'],
                    'label' => trim((string) $r['type']), 'session' => (string) $r['session'], 'term' => (int) $r['term'],
                    'amount' => (float) $r['amount'], 'paid' => fee_invoice_paid($r), 'owed' => $owed];
            }
        }
        foreach (service_charges($pdo, ['session' => $currSession] + ($students !== null ? ['students' => $students] : [])) as $c) {
            if ($c['owed'] > 0) {
                $out[] = ['kind' => $c['kind'], 'id' => $c['id'], 'student_id' => $c['student_id'], 'student' => trim((string) $c['student']),
                    'admission_no' => (string) $c['admission_no'], 'status' => $c['student_status'], 'class_id' => (int) $c['class_id'], 'class' => (string) $c['class'],
                    'label' => $c['service'] . ($c['plan'] !== '' ? ': ' . $c['plan'] : ''), 'session' => $c['session'], 'term' => $c['term'],
                    'amount' => $c['amount'], 'paid' => $c['paid'], 'owed' => $c['owed']];
            }
        }
        usort($out, static fn($a, $b) => [$a['session'], $a['term'], $a['kind'] !== 'invoice', $a['kind'] === 'invoice' ? '' : $a['kind'], $a['id']]
            <=> [$b['session'], $b['term'], $b['kind'] !== 'invoice', $b['kind'] === 'invoice' ? '' : $b['kind'], $b['id']]);
        return $out;
    }

    /**
     * ['parents' => [id => name, phone, email, active, children (ids)], 'main' => [student id => parent id], 'all' => [student id => parent ids]].
     * A child with two parents is counted once, with the parent in use who has more children here (then the one added first).
     */
    function fee_family_people(PDO $pdo): array
    {
        $parents = $all = $main = [];
        foreach ($pdo->query("SELECT DISTINCT ps.student_id, p.id, TRIM(CONCAT(p.firstName, ' ', COALESCE(p.lastName, ''))) AS name, p.phoneNumber, p.email, COALESCE(p.status, 1) = 1 AS active
                FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id INNER JOIN students s ON s.id = ps.student_id
                WHERE ps.status = 1 ORDER BY p.id, ps.student_id")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $id = (int) $r['id'];
            $parents[$id] ??= ['name' => (string) $r['name'] !== '' ? (string) $r['name'] : 'Parent without a name', 'phone' => trim((string) $r['phoneNumber']),
                'email' => trim((string) $r['email']), 'active' => (bool) $r['active'], 'children' => []];
            $parents[$id]['children'][] = (int) $r['student_id'];
            $all[(int) $r['student_id']][] = $id;
        }
        foreach ($all as $student => $ids) {
            usort($ids, static fn($a, $b) => [$parents[$b]['active'], count($parents[$b]['children']), $a] <=> [$parents[$a]['active'], count($parents[$a]['children']), $b]);
            $all[$student] = $ids;
            $main[$student] = $ids[0];
        }
        return ['parents' => $parents, 'main' => $main, 'all' => $all];
    }

    /** The children linked to a parent, also those who left: [id => id, student, admission_no, status, class]. $students: these instead. */
    function fee_family_children(PDO $pdo, int $parentId, array $students = []): array
    {
        $students = array_values(array_filter(array_map('intval', $students)));
        $where = $students ? 's.id IN (' . implode(',', $students) . ')' : 's.id IN (SELECT ps.student_id FROM parent_student ps WHERE ps.parent_id = ' . $parentId . ' AND ps.status = 1)';
        $out = [];
        foreach ($pdo->query("SELECT s.id, TRIM(CONCAT(COALESCE(s.firstName, ''), ' ', COALESCE(s.lastName, ''))) AS student, s.admission_no, s.status, c.class
                FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE $where ORDER BY s.status = 1 DESC, s.firstName, s.id")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['id']] = ['id' => (int) $r['id'], 'student' => (string) $r['student'], 'admission_no' => (string) $r['admission_no'], 'status' => (int) $r['status'], 'class' => (string) $r['class']];
        }
        return $out;
    }

    /**
     * Shares a sum over the open lines: the oldest invoices first, then the school services it covers
     * in full, then a part of the next one.
     * [index of the line => amount], and under 'left' what could not be placed.
     */
    function fee_family_spread(array $lines, float $sum): array
    {
        $left = (int) round($sum * 100);
        $out = array_fill_keys(array_keys($lines), 0.0);
        foreach (['invoices', 'whole services', 'the rest'] as $turn) {
            foreach ($lines as $i => $l) {
                if (($l['kind'] === 'invoice') !== ($turn === 'invoices') || $left <= 0 || $out[$i] > 0) {
                    continue;
                }
                $owed = (int) round($l['owed'] * 100);
                $give = $turn === 'whole services' ? ($owed <= $left ? $owed : 0) : min($owed, $left);
                $out[$i] = $give / 100;
                $left -= $give;
            }
        }
        return $out + ['left' => $left / 100];
    }

    /**
     * Everybody who owes money, one row for each family or student, most owed first:
     * key (p12 or s34), parent_id, name, phone, email, active, students [id => student, admission_no, status, class, class_id, owed],
     * terms ["2025/2026|3" => owed] oldest first, total.
     * $only: who (all, current, left), class (id) choose the students; more: only rows that owe more than this.
     */
    function fee_debtors(PDO $pdo, string $currSession, string $by = 'family', array $only = []): array
    {
        $people = fee_family_people($pdo);
        $rows = [];
        foreach (fee_open_lines($pdo, $currSession) as $l) {
            if ((($only['who'] ?? 'all') !== 'all' && ($l['status'] === 1) !== ($only['who'] === 'current')) || (!empty($only['class']) && $l['class_id'] !== (int) $only['class'])) {
                continue;
            }
            $sid = $l['student_id'];
            $pid = $people['main'][$sid] ?? 0;
            $key = $by === 'family' && $pid ? 'p' . $pid : 's' . $sid;
            $p = $people['parents'][$pid] ?? null;
            $rows[$key] ??= ['key' => $key, 'parent_id' => $pid, 'name' => $p['name'] ?? '', 'phone' => $p['phone'] ?? '', 'email' => $p['email'] ?? '',
                'active' => $p['active'] ?? false, 'students' => [], 'terms' => [], 'total' => 0.0];
            $rows[$key]['students'][$sid] ??= ['student' => $l['student'], 'admission_no' => $l['admission_no'], 'status' => $l['status'], 'class' => $l['class'], 'class_id' => $l['class_id'], 'owed' => 0.0];
            $rows[$key]['students'][$sid]['owed'] += $l['owed'];
            $t = $l['session'] . '|' . $l['term'];
            $rows[$key]['terms'][$t] = ($rows[$key]['terms'][$t] ?? 0.0) + $l['owed'];
            $rows[$key]['total'] += $l['owed'];
        }
        $more = (float) ($only['more'] ?? 0);
        $rows = array_filter($rows, static fn($r) => round($r['total'], 2) > $more);
        uasort($rows, static fn($a, $b) => [$b['total'], $a['key']] <=> [$a['total'], $b['key']]);
        return $rows;
    }

    /** Parents and students that match what was typed: a name, phone number or admission number. Families first, at most $max. */
    function fee_family_search(PDO $pdo, string $q, int $max = 20): array
    {
        require_once __DIR__ . '/phone.php';
        $words = array_slice(preg_split('/\s+/u', trim($q), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5);
        if (!$words) {
            return [];
        }
        $find = static function (string $sql, string $cols) use ($pdo, $words): array {
            $where = $args = [];
            foreach ($words as $w) {
                $where[] = "CONCAT_WS(' ', $cols) LIKE ?";
                $args[] = '%' . addcslashes($w, '%_\\') . '%';
            }
            $st = $pdo->prepare($sql . ' WHERE ' . implode(' AND ', $where) . ' LIMIT 200');
            $st->execute($args);
            return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        };
        $people = fee_family_people($pdo);
        $parents = $find('SELECT id FROM parents', 'firstName, lastName, phoneNumber, email');
        if (phone_key($q) !== '') { // however the number was written down
            $parents = array_merge(array_map('intval', array_column(phone_parents($pdo, $q), 'id')), $parents);
        }
        $out = [];
        foreach ($parents as $id) {
            if (isset($people['parents'][$id])) { // a parent with no child has nothing to pay
                $out['p' . $id] = ['parent_id' => $id, 'student_id' => 0];
            }
        }
        foreach ($find('SELECT id FROM students', 'firstName, lastName, admission_no') as $sid) {
            $ids = $people['all'][$sid] ?? [];
            if (!$ids) {
                $out['s' . $sid] = ['parent_id' => 0, 'student_id' => $sid];
            }
            foreach ($ids as $id) {
                $out['p' . $id] ??= ['parent_id' => $id, 'student_id' => 0];
            }
        }
        $out = array_slice($out, 0, $max, true);
        $students = [];
        foreach ($out as $r) {
            array_push($students, ...($r['parent_id'] ? $people['parents'][$r['parent_id']]['children'] : [$r['student_id']]));
        }
        $owes = [];
        foreach (fee_open_lines($pdo, (string) ($GLOBALS['curr_session'] ?? ''), $students) as $l) {
            $owes[$l['student_id']] = ($owes[$l['student_id']] ?? 0.0) + $l['owed'];
        }
        $kids = $students ? fee_family_children($pdo, 0, $students) : [];
        foreach ($out as $k => $r) {
            $mine = $r['parent_id'] ? $people['parents'][$r['parent_id']]['children'] : [$r['student_id']];
            $out[$k] += ['name' => $people['parents'][$r['parent_id']]['name'] ?? '', 'phone' => $people['parents'][$r['parent_id']]['phone'] ?? '',
                'children' => array_values(array_intersect_key($kids, array_flip($mine))), 'owed' => array_sum(array_intersect_key($owes, array_flip($mine)))];
        }
        return $out;
    }

    /** "First Term 2025/2026" from "2025/2026|1". */
    function fee_term_words(string $key): string
    {
        [$year, $t] = explode('|', $key) + ['', 0];
        return trim(fee_term_name((int) $t) . ' ' . $year);
    }

    /** An amount as people type it ("₦150,000", "150 000.50"), or null when it is not one. */
    function fee_typed_amount($raw): ?float
    {
        $v = is_scalar($raw) ? (string) preg_replace('/[\s,₦\x{00A0}]+/u', '', (string) $raw) : '';
        return preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $v) ? round((float) $v, 2) : null;
    }

    /** Names in a sentence: "Ada, Bola and Chidi". */
    function fee_join_names(array $names): string
    {
        $names = array_values(array_unique(array_filter(array_map(static fn($n) => trim((string) $n), $names), 'strlen')));
        return count($names) > 1 ? implode(', ', array_slice($names, 0, -1)) . ' and ' . end($names) : (string) ($names[0] ?? '');
    }
}
