<?php
/**
 * The teacher's homework list: filters for class, subject and state, and the homework that waits for marking first.
 * The choice is kept while the teacher is signed in, so the list looks the same on coming back.
 */
if (!function_exists('hwl_apply')) {
    define('HWL_STATES', ['mark' => 'To mark', 'open' => 'Not due yet', 'past' => 'Due date passed', 'done' => 'All marked']);

    /**
     * Homework id => pupils whose work came in and has no mark or answer yet (as "Homework to mark" on the dashboard).
     * Only pupils who stand on the marking sheet (asg_sheet): work of a child who left or moved up can no longer be marked.
     */
    function hwl_waiting(PDO $pdo, array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $st = $pdo->prepare('SELECT u.assignment_id, COUNT(DISTINCT u.student_id) FROM assignment_submissions u
                JOIN assignments a ON a.id = u.assignment_id
                JOIN students st ON st.id = u.student_id AND st.status = 1 AND a.class_id IN (st.class_id, st.`2ndClass_id`)
                LEFT JOIN assignment_scores x ON x.assignment_id = u.assignment_id AND x.student_id = u.student_id
               WHERE x.score IS NULL AND x.marked_at IS NULL AND u.assignment_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') GROUP BY u.assignment_id');
        $st->execute($ids);
        return array_map('intval', $st->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /** What the teacher chose: from the address, or as it was the last time. */
    function hwl_choice(int $teacherId): array
    {
        $names = ['q', 'class_id', 'subject', 'state'];
        $kept = $_SESSION['homework_list'] ?? [];
        $kept = is_array($kept) && ($kept['who'] ?? 0) === $teacherId ? $kept : [];
        if (array_intersect_key($_GET, array_flip($names))) {
            $kept = ['who' => $teacherId];
            foreach ($names as $n) {
                $kept[$n] = is_string($_GET[$n] ?? null) ? mb_substr(trim($_GET[$n]), 0, 200) : '';
            }
        } elseif (isset($_GET['all'])) {
            $kept = [];
        }
        $_SESSION['homework_list'] = $kept;
        $c = ['q' => $kept['q'] ?? '', 'class_id' => (int) ($kept['class_id'] ?? 0), 'subject' => $kept['subject'] ?? '', 'state' => $kept['state'] ?? ''];
        $c['state'] = isset(HWL_STATES[$c['state']]) ? $c['state'] : '';
        return $c;
    }

    /** All of a teacher's homework to what the page shows: rows (each with 'waiting'), choices for the filters, and counts. */
    function hwl_apply(PDO $pdo, array $rows, array $c): array
    {
        $wait = hwl_waiting($pdo, array_map(static fn($r) => (int) $r['id'], $rows));
        $classes = $subjects = [];
        foreach ($rows as &$r) {
            $r['waiting'] = $wait[(int) $r['id']] ?? 0;
            $classes[(int) $r['class_id']] = trim((string) $r['class']);
            $s = trim((string) $r['subject']);
            $subjects[mb_strtolower($s)] = $s;
        }
        unset($r);
        natcasesort($classes);
        natcasesort($subjects);
        // A class or subject that is not in the list any more is no choice: else the page would stay empty for no reason.
        $c['class_id'] = isset($classes[$c['class_id']]) ? $c['class_id'] : 0;
        $c['subject'] = $subjects[mb_strtolower($c['subject'])] ?? '';
        $today = date('Y-m-d');
        $rows = array_values(array_filter($rows, static function (array $r) use ($c, $today): bool {
            $due = substr((string) $r['due_date'], 0, 10);
            return (!$c['class_id'] || (int) $r['class_id'] === $c['class_id'])
                && ($c['subject'] === '' || mb_strtolower(trim((string) $r['subject'])) === mb_strtolower($c['subject']))
                && ($c['q'] === '' || mb_stripos((string) $r['title'], $c['q']) !== false)
                && ($c['state'] === '' || ($c['state'] === 'mark' && $r['waiting'] > 0)
                    || ($c['state'] === 'open' && ($due === '' || $due >= $today)) || ($c['state'] === 'past' && $due !== '' && $due < $today)
                    || ($c['state'] === 'done' && (int) $r['pupils'] > 0 && (int) $r['marked'] >= (int) $r['pupils']));
        }));
        $first = array_values(array_filter($rows, static fn($r) => $r['waiting'] > 0));
        usort($first, static fn($a, $b) => strcmp((string) ($a['due_date'] ?: '9999'), (string) ($b['due_date'] ?: '9999')) ?: (int) $a['id'] <=> (int) $b['id']);
        $rest = array_values(array_filter($rows, static fn($r) => $r['waiting'] === 0));
        return ['rows' => array_merge($first, $rest), 'first' => count($first), 'pupils' => array_sum(array_column($first, 'waiting')),
            'classes' => $classes, 'subjects' => array_values($subjects), 'choice' => $c, 'on' => $c['q'] !== '' || $c['class_id'] || $c['subject'] !== '' || $c['state'] !== ''];
    }

    /** The filter boxes; they open the list again as soon as one is changed. */
    function hwl_filters(array $l): string
    {
        $c = $l['choice'];
        $pick = static function (string $name, string $say, string $blank, array $items, string $sel): string {
            $h = '<div class="hwl-one"><label for="hwl_' . $name . '">' . $say . '</label><select name="' . $name . '" id="hwl_' . $name . '" class="custom-select" onchange="this.form.submit()"><option value="">' . $blank . '</option>';
            foreach ($items as $k => $v) {
                $h .= '<option value="' . asg_h($k) . '"' . ((string) $k === $sel ? ' selected' : '') . '>' . asg_h($v) . '</option>';
            }
            return $h . '</select></div>';
        };
        return '<style>
  .hwl{display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) minmax(0,1.4fr) auto;gap:.75rem;align-items:end;margin-bottom:1rem}
  .hwl label{margin-bottom:.25rem;font-size:.875rem}.hwl .btn{min-height:40px}
  .hwl-head{padding:1rem 1.25rem .5rem;font-weight:600}.hwl-head small{display:block;font-weight:400;color:var(--text-2)}
  @media (max-width:767.98px){.hwl{grid-template-columns:repeat(2,minmax(0,1fr))}.hwl .btn,.hwl .custom-select,.hwl .form-control{min-height:44px}.hwl>.btn{grid-column:1/-1}}
</style><form method="get" class="hwl" id="hwlForm">'
            . $pick('class_id', 'Class', 'All classes', $l['classes'], $c['class_id'] ? (string) $c['class_id'] : '')
            . $pick('subject', 'Subject', 'All subjects', array_combine($l['subjects'], $l['subjects']), $c['subject'])
            . $pick('state', 'State', 'Everything', HWL_STATES, $c['state'])
            . '<div class="hwl-one hwl-q"><label for="hwl_q">Title</label><input class="form-control" id="hwl_q" name="q" value="' . asg_h($c['q']) . '" placeholder="Search by title"></div><button class="btn btn-outline-primary">Show</button></form>'
            . ($l['on'] ? '<p class="small text-muted">' . count($l['rows']) . ' shown. <a href="?all=1">Show all homework</a></p>' : '');
    }

    /** The heading before row $i, where a new part of the list starts. */
    function hwl_head(array $l, int $i): string
    {
        if ($i === 0 && $l['first']) {
            return '<div class="hwl-head">To mark first (' . $l['first'] . ')<small>' . $l['pupils'] . ' pupil' . ($l['pupils'] === 1 ? ' waits' : 's wait') . ' for a mark</small></div>';
        }
        return $i === $l['first'] && $i > 0 ? '<div class="hwl-head">Other homework</div>' : '';
    }
}
