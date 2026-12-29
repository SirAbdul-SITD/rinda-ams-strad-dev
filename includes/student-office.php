<?php
/**
 * The student page of the owner and the admins (academics/student.php): the Islamiyyah class, and links to what the office is
 * asked for about one pupil: report cards, ID card, a new PIN and a message to the parents.
 */
declare(strict_types=1);

require_once __DIR__ . '/student-portal.php';

if (!function_exists('student_office_card')) {
    /** The name of the pupil's Islamiyyah (second) class, or ''. */
    function student_second_class(PDO $pdo, int $studentId): string
    {
        $st = $pdo->prepare('SELECT TRIM(c.class) FROM students s INNER JOIN classes c ON c.id = s.`2ndClass_id` WHERE s.id = ?');
        $st->execute([$studentId]);
        return (string) $st->fetchColumn();
    }

    /** Parents who are linked to the pupil: id, name, phoneNumber, relationship. */
    function student_office_parents(PDO $pdo, int $studentId): array
    {
        $st = $pdo->prepare("SELECT p.id, TRIM(CONCAT(COALESCE(p.firstName, ''), ' ', COALESCE(p.lastName, ''))) AS name, p.phoneNumber, MAX(ps.relationship_type) AS relationship
            FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id AND COALESCE(p.status, 1) = 1
            WHERE ps.student_id = ? AND ps.status = 1 GROUP BY p.id, p.firstName, p.lastName, p.phoneNumber ORDER BY p.id");
        $st->execute([$studentId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Terms the pupil has marks in, the newest first: [['session' => '2025/2026', 'term' => 3], ...]. */
    function student_office_terms(PDO $pdo, int $studentId): array
    {
        $st = $pdo->prepare("SELECT DISTINCT TRIM(m.session) AS session, m.term FROM assessment_marks m WHERE m.student_id = ? AND m.term IN (1, 2, 3) ORDER BY session DESC, m.term DESC");
        $st->execute([$studentId]);
        return array_values(array_filter($st->fetchAll(PDO::FETCH_ASSOC), static fn($t) => preg_match('#^\d{4}/\d{4}$#D', (string) $t['session'])));
    }

    /**
     * The card "For this student". $s: id, class_id, status, admission_no; $parents: rows of student_office_parents().
     * $portal: 'super-admin' or 'admin'. ID cards are made by the owner only.
     */
    function student_office_card(PDO $pdo, string $portal, array $s, array $parents, string $session, int $term): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $id = (int) $s['id'];
        $row = static fn(string $icon, string $title, string $sub, string $right): string => '<div><span class="row-ico"><i class="fe fe-' . $icon . '" aria-hidden="true"></i></span><span class="row-main"><strong>' . $title . '</strong>'
            . ($sub !== '' ? '<small>' . $sub . '</small>' : '') . '</span>' . $right . '</div>';
        $go = static fn(string $href, string $text, string $label, bool $tab = false): string => '<a class="btn btn-sm btn-outline-primary" href="' . $h($href) . '" aria-label="' . $h($label) . '"' . ($tab ? ' target="_blank" rel="noopener"' : '') . '>' . $h($text) . '</a>';
        $names = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];

        // Report cards: one link for each term with marks.
        try {
            $terms = student_office_terms($pdo, $id);
        } catch (Throwable $e) {
            error_log('student_office_terms: ' . $e->getMessage());
            $terms = [];
        }
        $links = '';
        foreach ($terms as $i => $t) {
            $links .= '<a class="chip" href="../assessments/student-remark.php?' . $h(http_build_query(['student' => $id, 'session' => $t['session'], 'term' => (int) $t['term']])) . '">'
                . $names[(int) $t['term']] . ' ' . $h($t['session']) . ($t['session'] === $session && (int) $t['term'] === $term ? ' (now)' : '') . '</a>';
        }
        $out = '<section class="block" id="studentOffice"><style>#studentOffice .so-cards{display:block}#studentOffice .chips{margin:.5rem 0 0;padding:0;flex-wrap:wrap;overflow:visible}#studentOffice .chip{min-height:44px}#studentOffice .rows .btn{flex:none}</style>'
            . '<header class="block-head"><h2>For this student</h2></header><div class="rows">'
            . '<div class="so-cards"><strong class="font-weight-500">Report cards</strong>' . ($links !== '' ? '<div class="chips">' . $links . '</div>' : '<small class="d-block text-muted">No marks have been entered for this student yet.</small>') . '</div>';

        if ($portal === 'super-admin') {
            $out .= $row('credit-card', 'ID card', 'Opens the card, ready to print', $go('id-cards.php?' . http_build_query(['class_id' => (int) $s['class_id'], 'print' => 1, 'ids' => [$id]]), 'Open', 'Open the ID card', true));
        }

        // Student portal: only for the classes that use it.
        if (sp_ready($pdo) && in_array((int) $s['class_id'], array_map('intval', sp_classes($pdo)), true) && (int) $s['status'] === 1) {
            try {
                $st = $pdo->prepare('SELECT blocked, last_login FROM student_accounts WHERE student_id = ?');
                $st->execute([$id]);
                $a = $st->fetch(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $a = false; // no PIN was ever made here
            }
            $say = !$a ? 'No PIN yet' : ((int) $a['blocked'] ? 'The account is closed' : ($a['last_login'] ? 'Last signed in ' . date('j M Y', strtotime((string) $a['last_login'])) : 'Has not signed in yet'));
            $out .= $row('key', 'Student portal PIN', $h($say), $go('student-pins.php?class=' . (int) $s['class_id'] . '&student=' . $id . '#pin' . $id, $a ? 'New PIN' : 'Make a PIN', $a ? 'New PIN for this student' : 'Make a PIN for this student'));
        }

        foreach ($parents as $p) {
            $who = $p['name'] !== '' ? $p['name'] : 'Parent';
            $out .= $row('message-circle', 'Message ' . $h($who), $h(implode(', ', array_filter([(string) $p['relationship'], (string) $p['phoneNumber']]))), $go('message-parent.php?parent_id=' . (int) $p['id'] . '&child=' . $id, 'Write', 'Write to ' . $who));
        }
        if (!$parents) {
            $out .= $row('message-circle', 'Message the parent', 'No parent is linked yet, so there is nobody to write to.', $go('manage_parents.php?id=' . $id, 'Add a parent', 'Add or link a parent'));
        }
        return $out . '</div></section>';
    }
}
