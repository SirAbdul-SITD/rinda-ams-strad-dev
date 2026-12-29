<?php
/**
 * School services a parent can subscribe a child to: breakfast, lunch, IEP and shadow teacher.
 * The plans and prices are the ones the school keeps under Administration (breakfast_fees,
 * lunch_fees, iep_fees, shadow_fees), so a plan added or edited there is what parents see.
 *
 * A plan named after a class or a section ("Primary", "Pre Nursery") is only offered to children
 * in that class or section; any other plan ("Weekly", "Fridays Only", "General") is offered to all.
 *
 *   service_plans_by_child($pdo, 'breakfast', [12, 13])   [student id => [plan rows]]
 *   service_quote('iep', $plan, '2')                      price and saved duration, or an error
 *   service_duration_label('iep', '2')                    "Whole Session"
 */

if (!function_exists('service_plans_by_child')) {

    /** kind => [plan table, members table, plan column in the members table] */
    function service_kinds(): array
    {
        return [
            'breakfast' => ['breakfast_fees', 'breakfast_members', 'breakfast_id'],
            'lunch' => ['lunch_fees', 'lunch_members', 'lunch_id'],
            'iep' => ['iep_fees', 'iep_members', 'iep_id'],
            'shadow' => ['shadow_fees', 'shadow_members', 'shadow_id'],
        ];
    }

    /** The level names in a class, section or plan name: "Creche/toddlers" gives creche and toddlers, "Nursery 1" gives nursery. */
    function service_level_names($text): array
    {
        $out = [];
        foreach (preg_split('~[/,&+]|\band\b~i', (string) $text) as $part) {
            $part = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($part, 'UTF-8')));
            foreach ([$part, trim((string) preg_replace('/\s*\d+$/', '', $part))] as $name) {
                // "Explorers" is the usual plan name for the creche class.
                $name = $name === 'explorers' || $name === 'explorer' ? 'creche' : $name;
                if ($name !== '') {
                    $out[$name] = true;
                }
            }
        }
        return $out;
    }

    /** The plans each of these children may take: [student id => [plan, ...]] (plan: id, category, amount, duration). */
    function service_plans_by_child(PDO $pdo, string $kind, array $studentIds): array
    {
        $table = service_kinds()[$kind][0] ?? null;
        $studentIds = array_values(array_unique(array_filter(array_map('intval', $studentIds))));
        if ($table === null || !$studentIds) {
            return [];
        }
        $plans = $pdo->query("SELECT id, category, amount, duration FROM `$table` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
        $levels = [];
        foreach ($pdo->query('SELECT class AS name FROM classes UNION SELECT section FROM sections')->fetchAll(PDO::FETCH_COLUMN) as $name) {
            $levels += service_level_names($name);
        }
        $marks = implode(',', array_fill(0, count($studentIds), '?'));
        $st = $pdo->prepare("SELECT s.id, c.class, t.section FROM students s
            LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN sections t ON t.id = c.section_id WHERE s.id IN ($marks)");
        $st->execute($studentIds);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $child) {
            $class = service_level_names($child['class']);
            $section = service_level_names($child['section']);
            $offer = [];
            $forClass = [];
            foreach ($plans as $p) {
                $names = service_level_names($p['category']);
                $rank = array_intersect_key($names, $class) ? 2 : (array_intersect_key($names, $section) ? 1 : 0);
                if ($rank === 0 && array_intersect_key($names, $levels)) {
                    continue; // for another class or section
                }
                $len = mb_strtolower(trim((string) $p['duration']), 'UTF-8');
                if ($rank === 2) {
                    $forClass[$len] = true;
                }
                $offer[] = [$rank, $len, $p];
            }
            // The class's own price replaces the section's price for the same duration.
            $offer = array_filter($offer, fn($o) => !($o[0] === 1 && isset($forClass[$o[1]])));
            usort($offer, fn($a, $b) => [-$a[0], (int) $a[2]['id']] <=> [-$b[0], (int) $b[2]['id']]);
            $out[(int) $child['id']] = array_map(fn($o) => $o[2], $offer);
        }
        return $out;
    }

    /** Price of a plan for the chosen duration: ['amount' =>, 'duration' =>] or ['error' => message]. */
    function service_quote(string $kind, array $plan, string $choice): array
    {
        $amount = (float) $plan['amount'];
        $len = mb_strtolower(trim((string) $plan['duration']), 'UTF-8');
        if (in_array($kind, ['iep', 'shadow'], true)) {
            if (strpos($len, 'session') !== false) {
                return ['amount' => $amount, 'duration' => $kind === 'iep' ? '2' : 'Whole Session'];
            }
            if ($kind === 'shadow' && $len === 'term') { // already the price of a whole term
                return $choice === '2' ? ['amount' => $amount, 'duration' => '2']
                    : ['error' => 'This plan is for a whole term. Please choose Whole Term.'];
            }
            return ['amount' => $choice === '1' ? $amount : $amount * 3, 'duration' => $choice];
        }
        return ['amount' => $amount, 'duration' => (string) $plan['duration']];
    }

    /** The durations a parent can choose for a plan, as [saved choice => shown name]. One entry: the plan has its own duration. */
    function service_duration_choices(string $kind, array $plan): array
    {
        if (!in_array($kind, ['iep', 'shadow'], true)) {
            return [];
        }
        $all = ['iep' => ['1' => 'A Term', '2' => 'Whole Session'], 'shadow' => ['1' => 'A Month', '2' => 'Whole Term']][$kind];
        $len = mb_strtolower(trim((string) $plan['duration']), 'UTF-8');
        if (strpos($len, 'session') !== false) {
            return ['2' => 'Whole Session'];
        }
        return $kind === 'shadow' && $len === 'term' ? ['2' => 'Whole Term'] : $all;
    }

    /** Shown duration of a subscription: parents' choices are saved as 1 or 2, the school's as the plan's own words. */
    function service_duration_label(string $kind, $duration): string
    {
        $names = ['iep' => ['1' => 'A Term', '2' => 'Whole Session'], 'shadow' => ['1' => 'A Month', '2' => 'Whole Term']];
        return $names[$kind][(string) $duration] ?? (string) $duration;
    }

    /** Durations (as saved) that run for the whole session, so the subscription also counts in later terms. */
    function service_session_durations(string $kind): array
    {
        return $kind === 'iep' ? ['2', 'Whole Session'] : ['Whole Session'];
    }

    /** How long a subscription lasts, whatever words it was saved with: 'session', 'term' or something shorter ('one week', 'fridays'). */
    function service_length(string $kind, $duration): string
    {
        $label = mb_strtolower(trim(service_duration_label($kind, $duration)), 'UTF-8');
        return strpos($label, 'session') !== false ? 'session' : (strpos($label, 'term') !== false ? 'term' : $label);
    }

    /** Does the child already have breakfast or lunch for the whole of this term, on any plan? */
    function service_term_covered(PDO $pdo, string $kind, int $studentId, string $session, int $term): bool
    {
        if (!in_array($kind, ['breakfast', 'lunch'], true)) {
            return false;
        }
        [$plans, $table, $col] = service_kinds()[$kind];
        $st = $pdo->prepare("SELECT m.term, p.duration FROM `$table` m INNER JOIN `$plans` p ON p.id = m.`$col` WHERE m.student_id = ? AND m.session = ? AND m.term <= ?");
        $st->execute([$studentId, $session, $term]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $len = service_length($kind, $m['duration']);
            if ($len === 'session' || ($len === 'term' && (int) $m['term'] === $term)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Is the child already on this plan now? Plans shorter than a term can be taken again
     * once the earlier one is paid; a whole-session one counts for the rest of the session.
     * Breakfast and lunch paid for the whole term also leave nothing to add on another plan.
     * The parents' portal and the office (membership-page.php) both ask here.
     */
    function service_already_subscribed(PDO $pdo, string $kind, int $planId, int $studentId, string $session, int $term, string $duration): bool
    {
        if (service_term_covered($pdo, $kind, $studentId, $session, $term)) {
            return true;
        }
        [, $table, $col] = service_kinds()[$kind];
        $long = in_array($kind, ['iep', 'shadow'], true);
        $st = $pdo->prepare("SELECT status, term, " . ($long ? 'duration' : "'' AS duration") . " FROM `$table`
            WHERE `$col` = ? AND student_id = ? AND session = ? AND term <= ?");
        $st->execute([$planId, $studentId, $session, $term]);
        $label = service_length($kind, $duration); // the office saves "Term", a parent's choice is saved as 1
        if (!$long) {
            $d = $pdo->prepare('SELECT duration FROM `' . service_kinds()[$kind][0] . '` WHERE id = ?');
            $d->execute([$planId]);
            $label = service_length($kind, (string) $d->fetchColumn());
        }
        $short = !preg_match('/term|session/', $label);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $length = $long ? service_length($kind, $m['duration']) : $label;
            $whole = $long && $length === 'session';
            if ((int) $m['term'] !== $term && !$whole) {
                continue;
            }
            if ($long && !$whole && $length !== $label && !($short && $length === 'term')) { // a whole term covers its months
                continue;
            }
            if ($short && !$whole && $length === $label && $m['status'] === 'Paid') {
                continue;
            }
            return true;
        }
        return false;
    }

    /**
     * Price a subscription for one child (the caller has checked the child is the parent's own).
     * $planId 0: an older page that only sent a duration; the child's matching plan is used.
     * Returns ['error' => message] or plan_id, amount, duration, student_id, student_name.
     */
    function service_subscription_offer(PDO $pdo, string $kind, int $studentId, int $planId, string $choice, string $session, int $term): array
    {
        $st = $pdo->prepare("SELECT CONCAT(firstName, ' ', lastName) FROM students WHERE id = ? AND status = 1");
        $st->execute([$studentId]);
        $name = $st->fetchColumn();
        if ($name === false) {
            return ['error' => 'Student not found'];
        }
        $long = in_array($kind, ['iep', 'shadow'], true);
        if ($long && !in_array($choice, ['1', '2'], true)) {
            return ['error' => 'Please choose a duration.'];
        }
        $plans = service_plans_by_child($pdo, $kind, [$studentId])[$studentId] ?? [];
        if (!$plans) {
            return ['error' => 'The school has no plan for this class yet. Please contact the school.'];
        }
        $plan = null;
        foreach ($plans as $p) {
            $isTerm = strcasecmp(trim((string) $p['duration']), 'Term') === 0;
            if ($planId > 0 ? (int) $p['id'] === $planId
                : ($long || ($choice === '1' ? $isTerm : (int) $p['id'] === (int) $choice))) {
                $plan = $p;
                break;
            }
        }
        if (!$plan) {
            return ['error' => 'That plan is not available for this child. Reload the page and choose again.'];
        }
        $quote = service_quote($kind, $plan, $choice);
        if (isset($quote['error'])) {
            return $quote;
        }
        if (service_already_subscribed($pdo, $kind, (int) $plan['id'], $studentId, $session, $term, $quote['duration'])) {
            $what = ['breakfast' => 'breakfast', 'lunch' => 'lunch'][$kind] ?? 'this plan';
            return ['error' => trim((string) $name) . (service_term_covered($pdo, $kind, $studentId, $session, $term)
                ? " already has $what for this term." : ' already has this plan.')];
        }
        return ['plan_id' => (int) $plan['id'], 'amount' => $quote['amount'], 'duration' => $quote['duration'],
            'student_id' => $studentId, 'student_name' => (string) $name];
    }

    /** Save the subscription a parent has just been quoted. False when it is already there. */
    function service_subscribe(PDO $pdo, string $kind, array $quote, int $studentId, int $parentId, string $session, int $term): bool
    {
        if (!service_lock($pdo, $studentId)) {
            return false;
        }
        try {
            return service_subscribe_now($pdo, $kind, $quote, $studentId, $parentId, $session, $term);
        } finally {
            service_lock($pdo, $studentId, false);
        }
    }

    /** One enrolment of a child at a time, from the office and the parents' portal: takes the lock, or gives it back. */
    function service_lock(PDO $pdo, int $studentId, bool $take = true): bool
    {
        // The name is for the whole server, so the database's name is in it.
        $st = $pdo->prepare($take ? "SELECT GET_LOCK(LEFT(CONCAT('svc_', ?, '_', DATABASE()), 64), 10)" : "SELECT RELEASE_LOCK(LEFT(CONCAT('svc_', ?, '_', DATABASE()), 64))");
        $st->execute([$studentId]);
        return (int) $st->fetchColumn() === 1;
    }

    function service_subscribe_now(PDO $pdo, string $kind, array $quote, int $studentId, int $parentId, string $session, int $term): bool
    {
        [, $table, $col] = service_kinds()[$kind];
        if (service_already_subscribed($pdo, $kind, (int) $quote['id'], $studentId, $session, $term, (string) ($quote['duration'] ?? ''))) {
            return false;
        }
        $cols = [$col => (int) $quote['id'], 'parent_id' => $parentId, 'student_id' => $studentId, 'fee' => $quote['amount'],
            'session' => $session, 'term' => $term];
        if (in_array($kind, ['iep', 'shadow'], true)) {
            $cols['duration'] = (string) $quote['duration'];
        }
        $pdo->prepare("INSERT INTO `$table` (`" . implode('`, `', array_keys($cols)) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
            ->execute(array_values($cols));
        $newId = (int) $pdo->lastInsertId();
        require_once __DIR__ . '/service-signup.php';
        service_signup_note($pdo, $kind, $newId, $studentId, $parentId); // the parent may take it back today
        unset($_SESSION['sub_quote'][$kind][$studentId]); // used: reloading the page must not subscribe again
        return true;
    }

    /**
     * What students were charged for school services (breakfast, lunch, IEP, shadow teacher, shuttle),
     * one row per subscription in the term it was taken. These are kept apart from fees_invoices, so every
     * page that adds up fees adds them from here. Read only.
     * Paid means settled; otherwise the fee less anything recorded as paid is still owed.
     * Islamiyyah is not here: enrolling creates ordinary fee invoices.
     * $only: any of session, term, students (list of ids), who ('current' or 'left'). Students who left are
     * counted as well: the money was charged and paid all the same.
     * Rows: id (of the subscription), student_id, student, admission_no, student_status, class_id, class, service, plan, session, term, amount, paid, owed, status.
     */
    function service_charges(PDO $pdo, array $only = []): array
    {
        $where = ['current' => 's.status = 1', 'left' => 'COALESCE(s.status, 0) != 1'][$only['who'] ?? ''] ?? '1 = 1';
        $args = [];
        foreach (['session', 'term'] as $k) {
            if (isset($only[$k])) {
                $where .= " AND m.$k = ?";
                $args[] = $only[$k];
            }
        }
        if (isset($only['students'])) {
            $ids = array_values(array_filter(array_map('intval', $only['students'])));
            if (!$ids) {
                return [];
            }
            $where .= ' AND m.student_id IN (' . implode(',', $ids) . ')';
        }
        $names = ['breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'iep' => 'IEP', 'shadow' => 'Shadow teacher', 'shuttle' => 'Shuttle'];
        $out = [];
        foreach ($names as $kind => $name) {
            if ($kind === 'shuttle') {
                [$plans, $table, $col, $cols] = ['routes', 'shuttle_members', 'route_id', 'm.fare AS fee, p.route AS category, p.type AS duration'];
            } else {
                [$plans, $table, $col] = service_kinds()[$kind];
                $cols = 'm.fee, p.category, ' . (in_array($kind, ['iep', 'shadow'], true) ? 'm.duration' : 'p.duration');
            }
            try {
                $st = $pdo->prepare("SELECT m.id, m.student_id, CONCAT(s.firstName, ' ', s.lastName) AS student, s.admission_no, s.status AS student_status, s.class_id, c.class,
                        m.session, m.term, m.status, m.paid_amount, $cols
                    FROM `$table` m INNER JOIN students s ON s.id = m.student_id LEFT JOIN classes c ON c.id = s.class_id
                    LEFT JOIN `$plans` p ON p.id = m.`$col` WHERE $where ORDER BY m.id");
                $st->execute($args);
                $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) { // a service this school does not have
                error_log('service_charges: ' . $e->getMessage());
                continue;
            }
            foreach ($rows as $r) {
                $amount = (float) str_replace(',', '', (string) $r['fee']);
                if ($amount <= 0) {
                    continue;
                }
                $settled = strncasecmp(trim((string) $r['status']), 'Paid', 4) === 0;
                $paid = (float) $r['paid_amount'] > 0 ? (float) $r['paid_amount'] : ($settled ? $amount : 0.0);
                $out[] = ['id' => (int) $r['id'], 'student_id' => (int) $r['student_id'], 'student' => $r['student'], 'admission_no' => $r['admission_no'],
                    'student_status' => (int) $r['student_status'], 'class_id' => $r['class_id'], 'class' => $r['class'],
                    'kind' => $kind, 'service' => $name, 'plan' => implode(', ', array_filter([trim((string) $r['category']), trim(service_duration_label($kind, $r['duration']))])),
                    'session' => (string) $r['session'], 'term' => (int) $r['term'], 'amount' => $amount, 'paid' => $paid,
                    'owed' => $settled ? 0.0 : max(0.0, $amount - $paid), 'status' => (string) $r['status']];
            }
        }
        return $out;
    }

    /** One parent's children on this service now (whole-session ones also in later terms), with the price agreed at the time. */
    function service_subscriptions(PDO $pdo, string $kind, int $parentId, string $session, int $term): array
    {
        [$plans, $table, $col] = service_kinds()[$kind];
        $long = in_array($kind, ['iep', 'shadow'], true);
        $whole = $long ? service_session_durations($kind) : [];
        $later = $whole ? ' OR (m.term < ? AND m.duration IN (' . implode(', ', array_fill(0, count($whole), '?')) . '))' : '';
        $st = $pdo->prepare("SELECT DISTINCT m.id, m.student_id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, m.fee, m.paid_amount, m.status,
                m.payment_date, m.term, r.category, " . ($long ? 'm.duration' : 'r.duration') . "
            FROM `$table` m INNER JOIN students s ON s.id = m.student_id
            INNER JOIN parent_student p ON p.student_id = s.id AND p.status = 1
            LEFT JOIN `$plans` r ON r.id = m.`$col`
            WHERE s.status = 1 AND p.parent_id = ? AND m.session = ? AND (m.term = ?$later) ORDER BY m.id");
        $st->execute(array_merge([$parentId, $session, $term], $whole ? [$term] : [], $whole));
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}
