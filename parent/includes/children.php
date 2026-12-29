<?php
// The signed-in parent's own children: the list shown wherever a child has to be picked,
// and what each child still owes. Used by Home, Fees, Results and My children.
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/service-plans.php';

if (!function_exists('parent_children')) {
    /** The children linked to this account who are in the school now, by first name. */
    function parent_children(PDO $pdo, int $parentId): array
    {
        $st = $pdo->prepare('SELECT DISTINCT s.id, s.firstName, s.lastName, s.admission_no, s.photo, s.gender, c.class
              FROM students s JOIN parent_student p ON p.student_id = s.id LEFT JOIN classes c ON c.id = s.class_id
             WHERE p.parent_id = ? AND p.status = 1 AND s.status = 1 ORDER BY s.firstName');
        $st->execute([$parentId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * What is still owed, by the same rule as the school's own finance pages:
     * [student id => ['sum' => money, 'later' => the part of it for terms after $term, 'n' => open invoices, 'services' => unpaid school services]].
     * Without $term nothing is 'later'.
     */
    function parent_owed(PDO $pdo, int $parentId, array $studentIds, string $session, int $term = 0): array
    {
        $owed = [];
        $add = function (int $id, float $left, string $what, array $of) use (&$owed, $session, $term): void {
            $owed[$id] = $owed[$id] ?? ['sum' => 0.0, 'later' => 0.0, 'n' => 0, 'services' => 0];
            $owed[$id]['sum'] += $left;
            $owed[$id]['later'] += parent_fee_later($of, $session, $term) ? $left : 0.0;
            $owed[$id][$what]++;
        };
        $st = $pdo->prepare('SELECT i.student_id, i.session, i.term, i.amount, i.paid_amount, i.status
              FROM fees_invoices i JOIN students s ON s.id = i.student_id AND s.status = 1
             WHERE i.amount != 0 AND i.student_id IN (SELECT ps.student_id FROM parent_student ps WHERE ps.parent_id = ? AND ps.status = 1)');
        $st->execute([$parentId]);
        foreach ($st as $b) {
            if ($b['status'] === 'Paid' || $b['status'] === 'Paid (Discounted)') {
                continue;
            }
            $left = max(0.0, (float) $b['amount'] - (float) $b['paid_amount']);
            if ($left > 0) {
                $add((int) $b['student_id'], $left, 'n', $b);
            }
        }
        // plus this year's unpaid school services (meals, shuttle, IEP, shadow teacher), which are not invoices
        foreach (service_charges($pdo, ['students' => $studentIds, 'session' => $session]) as $c) {
            if ($c['owed'] > 0) {
                $add($c['student_id'], $c['owed'], 'services', $c);
            }
        }
        return $owed;
    }

    /** Is this fee (session, term) for a term that has not begun? What is left of earlier terms is due now. */
    function parent_fee_later(array $fee, string $session, int $term): bool
    {
        if ($term <= 0 || $session === '' || (string) $fee['session'] === '') {
            return false;
        }
        $c = strcmp((string) $fee['session'], $session);
        return $c > 0 || ($c === 0 && (int) $fee['term'] > $term);
    }

    function parent_child_name(array $kid): string
    {
        return trim($kid['firstName'] . ' ' . $kid['lastName']);
    }

    function parent_child_avatar(array $kid, string $size = ''): string
    {
        $photo = person_photo($kid['photo'] ?? '');
        return ui_avatar(parent_child_name($kid), $photo !== '' ? ($GLOBALS['SCH']['site_url'] ?? '') . '/uploads/student-profiles/' . rawurlencode($photo) : '', $size);
    }

    /** One row for each child, the whole row a link. $href and $end take the child's row; $end gives ready-made HTML. */
    function parent_children_rows(array $kids, callable $href, ?callable $end = null): string
    {
        if (!$kids) {
            return '<section class="block">' . ui_empty('No child linked yet', 'The school links your children to your account. If yours are missing, send the school a message.',
                'users', '<a class="btn btn-primary" href="support.php">Ask the school</a>') . '</section>';
        }
        $out = '<section class="block"><div class="rows">';
        foreach ($kids as $k) {
            $out .= '<a href="' . ui_e($href($k)) . '">' . parent_child_avatar($k)
                . '<span class="row-main"><strong>' . ui_e(parent_child_name($k)) . '</strong><small>' . ui_e(trim(($k['class'] ?? 'No class') . ' · ' . $k['admission_no'], ' ·')) . '</small></span>'
                . ($end ? $end($k) : '') . '<i class="fe fe-chevron-right text-muted" aria-hidden="true"></i></a>';
        }
        return $out . '</div></section>';
    }
}
