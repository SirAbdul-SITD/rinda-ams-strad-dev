<?php
/**
 * Answers the "Search or jump to" box of every portal (Ctrl K). Each portal has a small
 * ui-search.php that checks the sign-in and then calls ui_search_reply().
 *
 *   ?pages=1   every page in this portal's menu
 *   ?q=aisha   people and invoices this user may see (the same ones the portal's lists show)
 *
 * A student finds homework, materials, tests and library books (student-search.php). It only reads. Parents only ever find their own children and invoices.
 */
require_once __DIR__ . '/ui.php';

if (!function_exists('ui_search_reply')) {

    /** Every page of the portal's menu, as [title, sub, href, icon]. */
    function ui_search_pages(): array
    {
        $out = [];
        foreach (ui_nav()['modules'] as $m) {
            foreach ($m['menu'] as $i) {
                if (isset($i['heading'])) {
                    continue;
                }
                foreach ($i['children'] ?? [$i] as $c) {
                    if (empty($c['href']) || !empty($c['locked'])) {
                        continue;
                    }
                    $out[] = [
                        'title' => $c['label'] === 'Dashboard' && $m['label'] !== '' ? $m['label'] . ' dashboard' : $c['label'],
                        'sub' => isset($i['children']) ? trim($m['label'] . ', ' . $i['label'], ', ') : $m['label'],
                        'href' => $c['href'],
                        'icon' => $c['icon'] ?? $i['icon'] ?? 'file',
                    ];
                }
            }
        }
        return $out;
    }

    /** People and invoices that match, grouped. */
    function ui_search_records(PDO $pdo, string $portal, int $uid, string $q): array
    {
        $words = array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 4);
        if (!$words) {
            return [];
        }
        // every word must be found somewhere in the given columns
        $where = static function (string $cols) use ($words): array {
            $sql = [];
            $args = [];
            foreach ($words as $w) {
                $sql[] = "CONCAT_WS(' ', $cols) LIKE ?";
                $args[] = '%' . addcslashes($w, '%_\\') . '%';
            }
            return ['(' . implode(' AND ', $sql) . ')', $args];
        };
        $rows = static function (string $sql, array $args) use ($pdo): array {
            try {
                $st = $pdo->prepare($sql);
                $st->execute($args);
                return $st->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                error_log('ui_search: ' . $e->getMessage());
                return [];
            }
        };
        $join = static fn(array $p): string => implode(' · ', array_filter(array_map(static fn($x) => trim((string) $x), $p), 'strlen'));
        $groups = [];
        if ($portal === 'student') {
            require_once __DIR__ . '/student-search.php'; // homework, materials, tests and books; a student never finds other people
            return student_search($pdo, $GLOBALS['student'], $q);
        }

        [$w, $a] = $where('s.firstName, s.lastName, s.admission_no');
        $mine = $portal === 'parent' ? ' AND EXISTS (SELECT 1 FROM parent_student ps WHERE ps.student_id = s.id AND ps.parent_id = ? AND ps.status = 1)' : '';
        if ($portal === 'staffs') { // teachers find the pupils they teach (the profile opens for no one else)
            require_once __DIR__ . '/../staffs/assessments/staff-scope.php';
            $ids = implode(',', staff_class_ids($pdo, $uid)) ?: '0';
            $only = " AND (s.class_id IN ($ids) OR s.`2ndClass_id` IN ($ids))";
        }
        // teachers and parents see current pupils only, as in their lists; the office also finds those who left, marked as such
        $now = $portal === 'parent' || $portal === 'staffs' ? ' AND s.status = 1' : '';
        $found = $rows("SELECT s.id, s.firstName, s.lastName, s.admission_no, s.status, c.class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE $w$mine$now" . ($only ?? '') . " ORDER BY s.firstName, s.lastName LIMIT 7",
            $mine ? array_merge($a, [$uid]) : $a);
        $money = $portal === 'super-admin' && bursar_active(); // a bursar gets the small card with the fees, and no staff
        $page = $portal === 'parent' ? 'dashboard/student.php?admission_no=' : ($money ? 'administration/student-card.php?admission_no=' : 'academics/student.php?admission_no=');
        $groups[] = ['label' => $portal === 'parent' ? 'My children' : 'Students', 'items' => array_map(static fn($r) => [
            'title' => trim($r['firstName'] . ' ' . $r['lastName']), 'sub' => $join([$r['class'], $r['admission_no'], (int) $r['status'] === 1 ? '' : 'Disabled']), 'href' => $page . rawurlencode((string) $r['admission_no']), 'icon' => 'user'], $found)];

        if ($portal === 'super-admin' || $portal === 'admin') {
            [$w, $a] = $where('firstName, lastName, phoneNumber, email');
            $groups[] = ['label' => 'Parents', 'items' => array_map(static fn($r) => [
                'title' => trim($r['firstName'] . ' ' . $r['lastName']), 'sub' => (string) $r['phoneNumber'], 'href' => ($money ? 'administration/student-card.php?parent_id=' : 'academics/parent.php?parent_id=') . (int) $r['id'], 'icon' => 'users'],
                $rows("SELECT id, firstName, lastName, phoneNumber FROM parents WHERE $w ORDER BY firstName, lastName LIMIT 5", $a))];
            [$w, $a] = $where('s.first_name, s.last_name, s.email, d.designation');
            if (!$money) $groups[] = ['label' => 'Staff', 'items' => array_map(static fn($r) => [
                'title' => trim($r['first_name'] . ' ' . $r['last_name']), 'sub' => (string) $r['designation'],
                'href' => ($portal === 'admin' ? 'academics/staff.php?id=' : 'hr/staff.php?id=') . (int) $r['id'], 'icon' => 'briefcase'],
                $rows("SELECT s.id, s.first_name, s.last_name, d.designation FROM staffs s LEFT JOIN designations d ON d.id = s.designation_id WHERE $w ORDER BY s.first_name, s.last_name LIMIT 5", $a))];
        }
        return array_values(array_filter($groups, static fn($g) => $g['items']));
    }

    function ui_search_reply(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        $q = trim((string) ($_GET['q'] ?? ''));
        $out = isset($_GET['pages'])
            ? ['pages' => ui_search_pages()]
            : ['groups' => mb_strlen($q) >= 2 && mb_strlen($q) <= 80 ? ui_search_records($GLOBALS['pdo'], ui_here()['portal'], (int) ($GLOBALS['user_id'] ?? 0), $q) : []];
        echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
