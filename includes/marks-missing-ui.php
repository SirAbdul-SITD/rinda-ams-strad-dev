<?php
/**
 * Assessments > Missing marks, the same page for the owner, admins and teachers.
 *   $mm = marks_missing_page($pdo, 'staffs', (int) $user_id, $full_name, $SCH);   // answers the reminder buttons, before any output
 *   echo marks_missing_html($mm);
 *
 * The office sees every class and can remind the teachers; a teacher sees the subjects they may type marks for.
 * marks_missing_release_html() is the part of it on Release Results.
 */
require_once __DIR__ . '/marks-missing.php';
require_once __DIR__ . '/activity-log.php';
require_once dirname(__DIR__) . '/super-admin/includes/dash.php';

if (!function_exists('marks_missing_page')) {
    function marks_missing_page(PDO $pdo, string $portal, int $user, string $by, array $SCH): array
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $p = ['portal' => $portal, 'office' => $portal !== 'staffs', 'user' => $user, 'csrf' => $_SESSION['csrf_token'], 'flash' => $_SESSION['marks_missing_flash'] ?? null];
        unset($_SESSION['marks_missing_flash']);

        // The term: the current one, or one that has marks.
        $g = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $now = trim((string) ($g['curr_session'] ?? '')) !== '' && in_array((int) ($g['term_id'] ?? 0), [1, 2, 3], true) ? $g['curr_session'] . '|' . (int) $g['term_id'] : '';
        $p['terms'] = $now === '' ? [] : [$now];
        foreach ($pdo->query('SELECT DISTINCT session, term FROM assessment_marks ORDER BY session DESC, term DESC') as $t) {
            $p['terms'][] = $t['session'] . '|' . (int) $t['term'];
        }
        $p['terms'] = array_values(array_unique($p['terms']));
        $in = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? $_POST : $_GET;
        $p['t'] = is_string($in['t'] ?? null) && in_array($in['t'], $p['terms'], true) ? $in['t'] : $now;
        if ($p['t'] === '') {
            return $p + ['view' => 'none'];
        }
        [$session, $term] = explode('|', $p['t']);
        $p += ['session' => $session, 'term' => (int) $term, 'now' => $p['t'] === $now, 'all' => ($in['all'] ?? '') === '1'];
        $id = static fn(string $k): int => is_scalar($in[$k] ?? null) ? (int) $in[$k] : 0;
        $p['class'] = $id('class');
        $p['teacher'] = $p['office'] ? $id('teacher') : 0;

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $_SESSION['marks_missing_flash'] = marks_missing_post($pdo, $p, $by, $SCH);
            header('Location: ' . marks_missing_url($p));
            exit;
        }

        $only = null;
        if (!$p['office']) {
            $st = $pdo->prepare('SELECT s.id FROM subjects s WHERE s.status = 1 AND (s.assigned = ? OR s.class_id IN (SELECT a.class_id FROM assigned_classes a WHERE a.teacher_id = ?)
                OR s.id IN (SELECT b.subject_id FROM assigned_subjects b WHERE b.teacher_id = ?))');
            $st->execute([$user, $user, $user]);
            $only = $st->fetchAll(PDO::FETCH_COLUMN);
        }
        $p['data'] = marks_missing($pdo, $session, (int) $term, $only, $p['all']);
        $p['classes'] = array_filter($p['data']['classes'], static fn($c) => $c['total'] > 0);
        $p['by'] = $p['office'] ? marks_missing_by_teacher($p['all'] ? marks_missing($pdo, $session, (int) $term) : $p['data']) : [];
        $p['reminded'] = $p['office'] ? marks_missing_reminded($pdo, $session, (int) $term) : [];
        $p['teacher'] = isset($p['data']['teachers'][$p['teacher']]) ? $p['teacher'] : 0;
        if (!$p['office'] && !$p['class'] && count($p['classes']) === 1) {
            $p['class'] = (int) array_key_first($p['classes']);
        }
        $p['class'] = isset($p['classes'][$p['class']]) ? $p['class'] : 0;
        $p['view'] = $p['class'] || $p['teacher'] ? 'one' : 'list';
        return $p;
    }

    function marks_missing_url(array $p, array $x = []): string
    {
        $q = array_filter($x + ['t' => empty($p['now']) ? $p['t'] : null, 'class' => $p['class'] ?: null, 'teacher' => $p['teacher'] ?: null, 'all' => $p['all'] ? 1 : null]);
        return 'missing-marks.php' . ($q ? '?' . http_build_query($q) : '');
    }

    /** The reminder buttons: remind = a teacher's id, or "all". Returns [kind, text] to show after the page has opened again. */
    function marks_missing_post(PDO $pdo, array $p, string $by, array $SCH): array
    {
        if (!$p['office']) {
            return ['danger', 'Only the school office can remind teachers.'];
        }
        if (!hash_equals($p['csrf'], is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
            return ['danger', 'Your session expired. Please try again.'];
        }
        if (!$p['now']) {
            return ['danger', 'Teachers are only reminded about the current term.'];
        }
        $who = is_scalar($_POST['remind'] ?? null) ? (string) $_POST['remind'] : '';
        if ($who !== 'all' && !ctype_digit($who)) {
            return ['danger', 'Choose the teacher again.'];
        }
        try {
            $r = marks_missing_remind($pdo, $p['session'], $p['term'], $who === 'all' ? null : [(int) $who], $by, $p['portal'] === 'admin' ? $p['user'] : 0, $SCH);
        } catch (Throwable $e) {
            error_log('missing marks reminder: ' . $e->getMessage());
            return ['danger', 'The reminder could not be sent. Please try again.'];
        }
        if ($r['sent']) {
            activity_log($pdo, $p['portal'], $p['user'], $by, 'Marks reminder sent', 'assessments/missing-marks.php', marks_missing_title($p['session'], $p['term']) . ': ' . implode(', ', $r['sent']));
        }
        $say = [];
        if ($n = count($r['sent'])) {
            $say[] = $n === 1 ? $r['sent'][0] . ' was reminded.' : "$n teachers were reminded.";
        }
        if ($n = count($r['before'])) {
            $say[] = ($n === 1 ? $r['before'][0] . ' was' : "$n teachers were") . ' already reminded today. You can remind ' . ($n === 1 ? 'this teacher' : 'them') . ' again tomorrow.';
        }
        if ($r['done'] && !$r['sent']) {
            $say[] = $r['done'][0] . ' has nothing left to type.';
        }
        return [$r['sent'] ? 'success' : ($r['failed'] ? 'danger' : 'info'), implode(' ', $say ?: $r['failed'] ?: ['Nobody was reminded.'])];
    }

    function marks_missing_html(array $p): string
    {
        $h = 'dash_h';
        ob_start();
        echo '<div class="container-fluid mm">', marks_missing_style();
        if ($p['view'] === 'none') {
            echo dash_header('Missing marks', ''), '<div class="block">', ui_empty('The school has no current term yet', $p['office'] ? 'Choose the academic year and term in Settings, then come back.' : 'Please ask the school office to set the academic year and term.', 'calendar'), '</div></div>';
            return (string) ob_get_clean();
        }
        $pick = '';
        if (count($p['terms']) > 1) {
            $pick = '<form method="get" class="mm-pick"><label class="sr-only" for="mmT">Term</label><select class="custom-select" id="mmT" name="t" onchange="this.form.submit()">';
            foreach ($p['terms'] as $t) {
                [$s, $n] = explode('|', $t);
                $pick .= '<option value="' . $h($t) . '"' . ($t === $p['t'] ? ' selected' : '') . '>' . $h(dash_term_label((int) $n, $s)) . '</option>';
            }
            $pick .= '</select>' . ($p['class'] ? '<input type="hidden" name="class" value="' . $p['class'] . '">' : '') . ($p['teacher'] ? '<input type="hidden" name="teacher" value="' . $p['teacher'] . '">' : '')
                . '<noscript><button class="btn btn-secondary">Show</button></noscript></form>';
        }
        echo dash_header('Missing marks', dash_term_label($p['term'], $p['session']) . '. Which pupils have no mark yet, and for what.', $pick);
        if ($p['flash']) {
            echo '<div class="alert alert-', $h($p['flash'][0]), '" role="alert">', $h($p['flash'][1]), '</div>';
        }
        if (!$p['classes']) {
            echo '<div class="block">', $p['office']
                ? ui_empty('Nothing to check yet', 'Add the classes, their subjects, the C.A.s and exam, and the pupils first.', 'check-circle')
                : ui_empty('No subjects yet', 'This page lists the subjects you teach. The school office can give you a subject or a class.', 'book-open'), '</div>';
        } elseif ($p['view'] === 'one') {
            marks_missing_one_html($p);
        } else {
            marks_missing_list_html($p);
        }
        echo '</div>';
        return (string) ob_get_clean();
    }

    /** "Exams have not started in 14 classes": what is not listed, and a way to list it. */
    function marks_missing_note(array $p, array $classes): string
    {
        $h = 'dash_h';
        if ($p['all']) {
            return '<p class="mm-note">Assessments that nobody has started are listed too. <a href="' . $h(marks_missing_url($p, ['all' => null])) . '">Hide them</a></p>';
        }
        $waits = array_values(array_unique(array_merge([], ...array_column($classes, 'waits'))));
        return $waits ? '<p class="mm-note">Not listed, because the class has not started it: ' . $h(implode(', ', $waits)) . '. <a href="' . $h(marks_missing_url($p, ['all' => 1])) . '">List it too</a></p>' : '';
    }

    function marks_missing_list_html(array $p): void
    {
        $h = 'dash_h';
        echo marks_missing_note($p, $p['classes']), '<div class="block"><div class="block-head"><h2>Classes</h2></div><div class="rows">';
        foreach ($p['classes'] as $id => $c) {
            $n = count($c['subjects']);
            $k = [];
            foreach ($c['subjects'] as $s) {
                foreach ($s['boxes'] as $b) {
                    $k += array_flip($b['pupils']);
                }
            }
            $sub = $n ? 'Marks missing in ' . $n . ' of ' . dash_plural($c['total'], 'subject') . ($k ? ', for ' . dash_plural(count($k), 'pupil') : '')
                : ($c['waits'] ? 'Nothing is missing so far' : 'Every pupil has every mark');
            echo '<a href="', $h(marks_missing_url($p, ['class' => $id])), '"><span class="row-ico ', $n ? 'is-warn' : 'is-ok', '"><i class="fe fe-', $n ? 'edit-3' : 'check', '" aria-hidden="true"></i></span>',
                '<span class="row-main"><strong>', $h($c['class']), '</strong><small>', $h($sub), '</small></span><i class="fe fe-chevron-right" aria-hidden="true"></i></a>';
        }
        echo '</div></div>';
        if (!$p['office']) {
            return;
        }
        $left = array_diff_key($p['by'], $p['reminded'], $p['portal'] === 'admin' ? [$p['user'] => 1] : []);
        echo '<div class="block"><div class="block-head"><div><h2>Teachers</h2><p>A reminder is one message with all subjects of that teacher: in the inbox, by email and on the phone. At most one a day.</p></div>',
            $p['now'] && count($left) > 1 ? marks_missing_button($p, 'all', 'Remind all ' . count($left), 'Remind ' . count($left) . ' teachers about their missing marks? Each gets one message.', 'btn-primary') : '', '</div>';
        if (!$p['by']) {
            echo '<div class="block-body"><p class="mb-0">', $p['data']['teachers'] ? 'No teacher has marks left to type.' : 'There are no teachers yet.', '</p></div>';
        }
        echo '<div class="rows">';
        foreach ($p['by'] as $t => $subjects) {
            $names = [];
            foreach ($subjects as $s) {
                $names[$s['subject']][] = $s['class'];
            }
            $names = array_map(static fn($k, $v) => $k . ' (' . implode(', ', $v) . ')', array_keys($names), $names);
            echo '<div><span class="row-main"><strong><a href="', $h(marks_missing_url($p, ['teacher' => $t])), '">', $h($p['data']['teachers'][$t]), '</a></strong><small>', $h(implode(', ', $names)), '</small></span>', marks_missing_remind_html($p, $t), '</div>';
        }
        echo '</div></div>';
        $nobody = [];
        foreach ($p['classes'] as $c) {
            foreach ($c['subjects'] as $s) {
                if ($s['boxes'] && !$s['teachers']) {
                    $nobody[] = $s['subject'] . ' (' . $s['class'] . ')';
                }
            }
        }
        if ($nobody) {
            echo '<div class="alert alert-warning">Nobody can be reminded about ', $h(implode(', ', array_slice($nobody, 0, 12))), count($nobody) > 12 ? ' and ' . (count($nobody) - 12) . ' more' : '',
                ': there is no subject teacher and no class teacher. <a class="alert-link" href="index.php#subjects">Choose a teacher</a></div>';
        }
    }

    /** The button for one teacher, or why there is none. */
    function marks_missing_remind_html(array $p, int $t): string
    {
        $h = 'dash_h';
        if (!$p['office'] || !$p['now'] || !isset($p['by'][$t])) {
            return '';
        }
        if (isset($p['reminded'][$t])) {
            return '<span class="badge badge-success">Reminded today, ' . $h(date('g:i a', strtotime((string) $p['reminded'][$t]))) . '</span>';
        }
        if ($p['portal'] === 'admin' && $t === $p['user']) {
            return '<span class="badge badge-secondary">You</span>';
        }
        $n = count($p['by'][$t]);
        return marks_missing_button($p, (string) $t, 'Remind', 'Remind ' . $p['data']['teachers'][$t] . '? One message lists ' . ($n === 1 ? 'the subject' : "all $n subjects") . ' with missing marks.', 'btn-secondary', $p['data']['teachers'][$t]);
    }

    function marks_missing_button(array $p, string $who, string $label, string $ask, string $class, string $name = ''): string
    {
        $h = 'dash_h';
        return '<form method="post" action="' . $h(marks_missing_url($p)) . '" onsubmit="return confirm(' . $h(json_encode($ask, JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT | JSON_HEX_APOS)) . ')"><input type="hidden" name="csrf_token" value="' . $h($p['csrf']) . '">'
            . '<input type="hidden" name="t" value="' . $h($p['t']) . '">' . ($p['class'] ? '<input type="hidden" name="class" value="' . $p['class'] . '">' : '') . ($p['teacher'] ? '<input type="hidden" name="teacher" value="' . $p['teacher'] . '">' : '')
            . '<button class="btn ' . $class . '" name="remind" value="' . $h($who) . '">' . $h($label) . ($name !== '' ? '<span class="sr-only"> ' . $h($name) . '</span>' : '') . '</button></form>';
    }

    /** The address of the marks page of a subject; with a pupil, it opens at that pupil's box. */
    function marks_missing_link(array $p, int $subject, int $pupil = 0, int $box = 0, string $name = ''): string
    {
        $q = ['subject' => $subject] + (empty($p['now']) ? ['session' => $p['session'], 'term' => $p['term']] : []) + ($pupil ? ['pupil' => $pupil, 'box' => $box] : []);
        return (empty($p['now']) ? 'past-' : '') . 'subject-assessment.php?' . http_build_query($q)
            . ($name !== '' ? '#:~:text=' . str_replace('-', '%2D', rawurlencode(preg_replace('/\s+/u', ' ', $name))) : ''); // the browser scrolls to the name
    }

    /** One class, or one teacher's subjects in every class: subject by subject, with the names. */
    function marks_missing_one_html(array $p): void
    {
        $h = 'dash_h';
        $classes = $p['class'] ? [$p['class'] => $p['classes'][$p['class']]] : $p['classes'];
        if ($p['teacher']) {
            foreach ($classes as $c => &$x) {
                $x['subjects'] = array_filter($x['subjects'], static fn($s) => in_array($p['teacher'], $s['teachers'], true));
                if (!$x['subjects']) {
                    unset($classes[$c]);
                }
            }
            unset($x);
        }
        echo '<div class="mm-top">';
        if ($p['office'] || count($p['classes']) > 1) {
            echo '<a class="btn btn-secondary" href="', $h(marks_missing_url($p, ['class' => null, 'teacher' => null])), '"><i class="fe fe-arrow-left mr-2" aria-hidden="true"></i>All classes', $p['office'] ? ' and teachers' : '', '</a>';
        }
        if ($p['teacher']) {
            echo '<strong>', $h($p['data']['teachers'][$p['teacher']]), '</strong>', marks_missing_remind_html($p, $p['teacher']);
        }
        echo '</div>', marks_missing_note($p, $classes ?: $p['classes']);
        if (!$classes) {
            echo '<div class="block">', ui_empty('Nothing is missing', 'This teacher has no marks left to type.', 'check-circle'), '</div>';
        }
        foreach ($classes as $c) {
            echo '<div class="block"><div class="block-head"><h2>', $h($c['class']), '</h2><p>', $c['subjects'] ? $h(dash_plural(count($c['subjects']), 'subject') . ' to finish') : '', '</p></div>';
            if (!$c['subjects']) {
                echo ui_empty('Nothing is missing', $c['waits'] ? 'Every mark of what the class has started is there.' : 'Every pupil has every mark.', 'check-circle');
            }
            echo '<div class="block-body mm-list">';
            foreach ($c['subjects'] as $id => $s) {
                marks_missing_subject_html($p, $id, $s, count($c['subjects']) === 1);
            }
            echo '</div></div>';
        }
    }

    function marks_missing_subject_html(array $p, int $id, array $s, bool $open): void
    {
        $h = 'dash_h';
        $who = array_map(static fn($t) => $p['data']['teachers'][$t], $s['teachers']);
        $by = !$who ? 'No teacher' : implode(', ', $who) . ($s['stand_in'] ? ' (class teacher, the subject has no teacher)' : '');
        $names = static function (array $ids, int $box) use ($p, $id, $h): string {
            $out = '';
            foreach ($ids as $i) {
                $out .= '<li><a href="' . $h(marks_missing_link($p, $id, $i, $box, $p['data']['pupils'][$i])) . '">' . $h($p['data']['pupils'][$i]) . '</a></li>';
            }
            return '<ul class="mm-names">' . $out . '</ul>';
        };
        echo '<details class="fold"', $open ? ' open' : '', '><summary><span class="mm-sum"><strong>', $h($s['subject']), '</strong><small>', $h($by), '</small><span>', $h(ucfirst(implode(', ', marks_missing_words($s)))), '</span></span></summary><div class="mm-in">';
        if ($s['empty']) {
            echo '<p>No pupil has a mark in this subject yet.</p>';
        } else {
            foreach ($s['boxes'] as $box => $b) {
                echo '<h3>', $h($b['name']), $b['everyone'] ? ': nobody has a mark yet' : ': ' . $h(dash_plural(count($b['pupils']), 'pupil')) . ' without a mark', '</h3>', $b['everyone'] ? '' : $names($b['pupils'], $box);
            }
            if ($s['none']) {
                echo '<h3>No mark at all in this subject: ', $h(dash_plural(count($s['none']), 'pupil')), '</h3><p class="mm-note">A pupil who does not take the subject can stay like this.</p>', $names($s['none'], (int) (array_key_first($s['boxes']) ?? 0));
            }
        }
        echo '<div class="mm-do"><a class="btn btn-secondary" href="', $h(marks_missing_link($p, $id)), '">Open the marks<span class="sr-only"> of ', $h($s['subject']), '</span></a>';
        if ($p['office'] && $s['boxes'] && !$p['teacher']) {
            foreach ($s['teachers'] as $t) {
                echo marks_missing_remind_html($p, $t);
            }
        }
        echo '</div></div></details>';
    }

    /**
     * On Release Results, in the check of one class: the C.A.s pupils miss (exams have their own list there).
     * $cas: this class's part of marks_missing_cas().
     */
    function marks_missing_release_html(array $cas, callable $open): string
    {
        if (!$cas) {
            return '';
        }
        $h = 'dash_h';
        $out = '<h6 class="mb-1">Pupils without a C.A. mark</h6><p class="text-muted">The box is empty on their report card, and the C.A. adds nothing to the total. Type 0 for a pupil who scored 0, or ABS for one who was absent.</p>'
            . '<table class="table table-hover mb-4"><thead><tr><th>Subject</th><th>Pupils</th><th>Action</th></tr></thead><tbody>';
        foreach ($cas as $id => $s) {
            $list = [];
            foreach ($s['boxes'] as $name => $pupils) {
                $list[] = '<strong>' . $h($name) . '</strong>: ' . $h(implode(', ', $pupils));
            }
            $out .= '<tr><td>' . $h($s['subject']) . '</td><td>' . implode('<br>', $list) . '</td><td>' . $open($id) . '</td></tr>';
        }
        return $out . '</tbody></table>';
    }

    function marks_missing_style(): string
    {
        return <<<'HTML'
<style>
.mm-pick{margin:0;min-width:14rem}
.mm-note{margin:0 0 1rem;font-size:.875rem;color:var(--text-2)}
.mm .rows form{margin:0}.mm .rows .btn,.mm-do .btn,.mm-top .btn{min-height:44px;display:inline-flex;align-items:center}
.mm .rows .row-main a{display:inline-flex;align-items:center;min-height:32px}
.mm .badge{white-space:normal}
.mm-top{display:flex;flex-wrap:wrap;align-items:center;gap:.75rem 1rem;margin-bottom:1rem}.mm-top form{margin:0}
.mm-list>.fold:first-child{border-top:0}
.mm .fold>summary{padding:.75rem 0}
.mm-sum{flex:1;min-width:0;display:grid;gap:.125rem;overflow-wrap:anywhere}.mm-sum small{color:var(--text-2);font-weight:400}.mm-sum span{font-size:.875rem;font-weight:400;color:var(--warn-text)}
.mm-in{padding-left:1.5rem}.mm-in h3{margin:.75rem 0 .25rem;font-size:.9375rem;font-weight:500}.mm-in>p{margin:0 0 .5rem}
.mm-names{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(12rem,1fr));gap:0 1rem}
.mm-names a{display:flex;align-items:center;min-height:44px;overflow-wrap:anywhere}
.mm-do{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1rem}.mm-do form{margin:0}
@media screen and (max-width:767.98px){.mm-pick{flex:1 1 100%}.mm-pick select{width:100%}.mm-in{padding-left:0}.mm-names{grid-template-columns:minmax(0,1fr)}}
</style>
HTML;
    }
}
