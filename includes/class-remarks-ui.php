<?php
/**
 * Assessments > Class remarks: one page to finish a whole class's report cards, the same for the owner, admins and class teachers.
 *   $cr = class_remarks_page($pdo, 'staffs', (int) $user_id, $full_name);   // answers the saves, before any output
 *   echo class_remarks_html($cr);
 *
 * A teacher sees the classes they are class teacher or assistant of; the office sees every class and keeps the school's own
 * ready sentences. The current term only. When only chosen heads write the heads' comments (Settings > Results), a teacher
 * reads them here, and a chosen head sees the classes too, with only that comment to write.
 */
require_once __DIR__ . '/class-remarks.php';
require_once __DIR__ . '/remark-sentences.php';
require_once __DIR__ . '/activity-log.php';
require_once __DIR__ . '/person-picture.php';
require_once dirname(__DIR__) . '/super-admin/includes/dash.php';

if (!function_exists('class_remarks_page')) {
    function class_remarks_page(PDO $pdo, string $portal, int $user, string $by): array
    {
        $office = $portal !== 'staffs';
        $p = ['portal' => $portal, 'office' => $office, 'user' => $user, 'csrf' => (string) ($_SESSION['csrf_token'] ?? ''), 'term' => class_remarks_term($pdo),
            'classes' => class_remarks_classes($pdo, $office ? null : $user), 'flash' => $_SESSION['class_remarks_flash'] ?? null];
        unset($_SESSION['class_remarks_flash']);
        $p['mine'] = $p['classes']; // the whole card; in the others this person only writes a head's comment
        $p['head_of'] = $office ? [] : head_comment_classes($pdo, $user);
        if ($p['head_of']) {
            $p['classes'] = array_filter(class_list_names($pdo), static fn($id) => isset($p['mine'][$id]) || isset($p['head_of'][$id]), ARRAY_FILTER_USE_KEY) + $p['classes'];
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            isset($_POST['sentence']) ? class_remarks_sentence_post($pdo, $p, $by) : class_remarks_save_post($pdo, $p, $by);
            exit;
        }
        $p['view'] = $office && isset($_GET['sentences']) ? 'sentences' : 'list';
        if ($p['view'] === 'sentences') {
            $p['own'] = remark_sentences_own($pdo);
            return $p;
        }
        $asked = is_scalar($_GET['class'] ?? null) ? (int) $_GET['class'] : 0;
        if ($p['term'] && $p['classes']) {
            $one = count($p['classes']) === 1 ? (int) array_key_first($p['classes']) : 0;
            $p['class'] = isset($p['classes'][$asked]) ? $asked : ($asked ? 0 : $one);
            $p['refused'] = $asked && !isset($p['classes'][$asked]);
            if ($p['class']) {
                require_once __DIR__ . '/term-days.php';
                $p['view'] = 'class';
                $p['todo'] = ($_GET['show'] ?? '') === 'todo';
                $p['pupils'] = class_remarks_read($pdo, $p['class'], $p['term']['session'], $p['term']['term']);
                foreach ($p['pupils'] as $k => &$x) {
                    $x['may'] = class_remarks_may($pdo, $p, $p['class'], $x['heads']);
                    if (!$x['may']) {
                        unset($p['pupils'][$k]); // somebody else's pupil, here for the second class
                    }
                }
                unset($x);
                $p['opened'] = term_days_opened($pdo, $p['term']['session'], $p['term']['term']);
                $p['sentences'] = remark_sentences($pdo);
                $p['head_by'] = array_combine(array_keys(HEAD_COMMENTS), array_map(static fn($c) => head_comment_by($pdo, $c), array_keys(HEAD_COMMENTS)));
            } else {
                $p['progress'] = class_remarks_progress($pdo, array_keys($p['classes']), $p['term']['session'], $p['term']['term']);
                // A class with only second-class pupils has nothing for the Head of School to write.
                $p['classes'] = array_filter($p['classes'], static fn($id) => isset($p['mine'][$id]) || $p['progress'][$id]['main'] || in_array('islamiyya_head', $p['head_of'][$id], true), ARRAY_FILTER_USE_KEY);
            }
        }
        return $p;
    }

    /**
     * The boxes this person may write in a class: the whole card for the office and the class teacher, only the comments they were
     * chosen for in another class. $heads: the heads' comments of the pupil, or null for all of them.
     */
    function class_remarks_may(PDO $pdo, array $p, int $class, ?array $heads = null): array
    {
        $heads ??= array_keys(HEAD_COMMENTS);
        if ($p['office']) {
            return array_values(array_diff(array_keys(CLASS_REMARK_BOXES), array_diff(array_keys(HEAD_COMMENTS), $heads)));
        }
        if (isset($p['mine'][$class])) {
            $may = array_filter($heads, static fn($c) => head_comment_may($pdo, $p['user'], $c));
            return array_merge(array_values(array_diff(array_keys(CLASS_REMARK_BOXES), array_keys(HEAD_COMMENTS))), array_values($may));
        }
        return array_values(array_intersect($heads, $p['head_of'][$class] ?? []));
    }

    /**
     * A line in the activity log for each box of each pupil, but not for every save while somebody is typing: only the first time,
     * and again when what stood there was not this person's own text, or half an hour later. $written: pupil's name => [column => [before, now]].
     */
    function class_remarks_log(PDO $pdo, array $p, string $by, string $where, array $written): void
    {
        $seen = array_filter(is_array($_SESSION['class_remarks_log'] ?? null) ? $_SESSION['class_remarks_log'] : [], static fn($x) => $x[1] > time() - 1800);
        $count = $old = [];
        foreach ($written as $id => $w) {
            foreach ($w['cols'] as $col => [$before, $now]) {
                $k = $where . '|' . $id . '|' . $col;
                $again = isset($seen[$k]) && $seen[$k][0] === md5($before);
                $seen[$k] = [md5($now), time()];
                if ($again) {
                    continue;
                }
                $count[$col][] = $w['name'];
                if ($before !== '') {
                    $old[] = $w['name'] . ', ' . mb_strtolower(CLASS_REMARK_BOXES[$col][0]) . ' was "' . mb_strimwidth(preg_replace('/\s+/u', ' ', $before), 0, 60, '...') . '"';
                }
            }
        }
        $_SESSION['class_remarks_log'] = $seen;
        if ($count) {
            $parts = [];
            foreach ($count as $col => $names) {
                $parts[] = mb_strtolower(CLASS_REMARK_BOXES[$col][0]) . ' for ' . (count($names) === 1 ? $names[0] : count($names));
            }
            activity_log($pdo, $p['portal'], $p['user'], $by, 'Class remarks saved', 'assessments/class-remarks.php', $where . ': ' . implode(', ', $parts) . ($old ? '. Changed: ' . implode('; ', $old) : ''));
        }
    }

    /** Saves the boxes sent as rows = {"pupil id": {"column": [as opened, as typed]}}. Answers with JSON, pupil by pupil and box by box. */
    function class_remarks_save_post(PDO $pdo, array $p, string $by): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $say = static function (array $a, int $status = 200): void {
            http_response_code($status);
            echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        };
        $text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        if ($p['csrf'] === '' || !hash_equals($p['csrf'], $text('csrf_token'))) {
            $say(['success' => false, 'renew' => true, 'message' => 'Not saved. This page was open for a long time. Please press Save again.'], 419);
            return;
        }
        if ((int) $text('me') !== $p['user']) { // signed in again as somebody else in another tab
            $say(['success' => false, 'message' => 'Not saved. Another person is signed in on this device now. Sign in as yourself, then open this page again.']);
            return;
        }
        $term = $p['term'];
        if (!$term || $text('when') !== $term['session'] . '|' . $term['term']) {
            $say(['success' => false, 'message' => 'Not saved. The school has moved to another term since this page was opened. Copy what you need, then open the page again.']);
            return;
        }
        $class = (int) $text('class');
        if (!isset($p['classes'][$class])) {
            $say(['success' => false, 'message' => 'Not saved. ' . ($p['office'] ? 'This class was not found.' : 'You are not the class teacher of this class.')], 403);
            return;
        }
        $rows = json_decode($text('rows'), true);
        if (!is_array($rows) || !$rows || count($rows) > 100) {
            $say(['success' => false, 'message' => 'Not saved. Please reload the page and try again.'], 400);
            return;
        }
        $st = $pdo->prepare("SELECT id, TRIM(CONCAT(firstName, ' ', lastName)) FROM students WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?)");
        $st->execute([$class, $class]);
        $mine = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        $may = class_remarks_may($pdo, $p, $class);
        $out = $written = [];
        foreach ($rows as $id => $fields) {
            if (!is_array($fields)) {
                continue;
            }
            if (!isset($mine[(int) $id])) {
                $out[(int) $id] = ['saved' => (object) [], 'changed' => (object) [], 'wrong' => array_fill_keys(array_map('strval', array_keys($fields)), 'This pupil is no longer in this class.')];
                continue;
            }
            $no = array_diff_key(array_intersect_key($fields, CLASS_REMARK_BOXES), array_flip($may)); // the setting was changed while the page was open, or a changed form
            $r = class_remark_save($pdo, (int) $id, $term['session'], $term['term'], array_diff_key($fields, $no));
            foreach ($no as $col => $_) {
                $r['wrong'][$col] = isset(HEAD_COMMENTS[$col]) ? head_comment_refused($col) : 'Not saved. Only the class teacher can write this.';
            }
            if ($r['before']) {
                $written[(int) $id] = ['name' => $mine[(int) $id], 'cols' => array_map(static fn($c, $was) => [$was, (string) $r['saved'][$c]], array_keys($r['before']), $r['before'])];
                $written[(int) $id]['cols'] = array_combine(array_keys($r['before']), $written[(int) $id]['cols']);
            }
            unset($r['before']);
            $out[(int) $id] = array_map(static fn($x) => (object) $x, $r);
        }
        class_remarks_log($pdo, $p, $by, $p['classes'][$class] . ', ' . $term['name'] . ' ' . $term['session'], $written);
        $say(['success' => true, 'rows' => (object) $out]);
    }

    /** Adds or removes one of the school's own ready sentences (office only). */
    function class_remarks_sentence_post(PDO $pdo, array $p, string $by): void
    {
        $text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        $say = null;
        if (!$p['office']) {
            http_response_code(403);
            exit('Only the school office can change the ready sentences.');
        }
        if ($p['csrf'] === '' || !hash_equals($p['csrf'], $text('csrf_token'))) {
            $say = ['danger', 'Your session expired. Please try again.', $text('text')];
        } elseif ($text('sentence') === 'add') {
            $who = in_array($text('who'), ['teacher', 'head'], true) ? $text('who') : 'both';
            $level = isset(REMARK_LEVELS[$text('level')]) ? $text('level') : 'any';
            $why = remark_sentence_add($pdo, $text('text'), $who, $level);
            $say = $why === null ? ['success', 'Added. Teachers can choose it now.'] : ['danger', $why, mb_substr($text('text'), 0, 1000)];
            if ($why === null) {
                activity_log($pdo, $p['portal'], $p['user'], $by, 'Ready sentence added', 'assessments/class-remarks.php', $text('text'));
            }
        } else {
            $gone = array_column(remark_sentences_own($pdo), 'text', 'id')[$text('id')] ?? null;
            $why = $gone === null ? null : remark_sentence_remove($pdo, $text('id'));
            $say = $why === null ? ['success', 'Removed. Remarks already written with it stay as they are.'] : ['danger', $why];
            if ($gone !== null && $why === null) {
                activity_log($pdo, $p['portal'], $p['user'], $by, 'Ready sentence removed', 'assessments/class-remarks.php', $gone);
            }
        }
        $_SESSION['class_remarks_flash'] = $say;
        header('Location: class-remarks.php?sentences=1');
    }

    function class_remarks_count(int $n, string $one, string $more): string
    {
        return $n . ' ' . ($n === 1 ? $one : $more);
    }

    function class_remarks_html(array $p): string
    {
        ob_start();
        echo '<div class="container-fluid cr">' . class_remarks_style();
        if ($p['view'] === 'sentences') {
            class_remarks_sentences_html($p);
        } elseif (!$p['term']) {
            echo dash_header('Class remarks', ''), '<div class="block">', ui_empty('The school has no current term yet', $p['office'] ? 'Choose the academic year and term in Settings, then come back.' : 'Please ask the school office to set the academic year and term.', 'calendar'), '</div>';
        } elseif (!$p['classes']) {
            echo dash_header('Class remarks', ''), '<div class="block">', $p['office'] ? ui_empty('No classes yet', 'Add your classes in Academics first.', 'home')
                : ui_empty('You are not a class teacher', 'This page is for class teachers and their assistants. The school office can choose you for a class.', 'users'), '</div>';
        } elseif ($p['view'] === 'class') {
            class_remarks_class_html($p);
        } else {
            class_remarks_list_html($p);
        }
        echo '</div>';
        return (string) ob_get_clean();
    }

    /** Which class? With how far each one is. */
    function class_remarks_list_html(array $p): void
    {
        $h = 'dash_h';
        echo dash_header('Class remarks', $p['term']['name'] . ' ' . $p['term']['session'] . '. Choose a class to write its remarks and days present on one page.',
            $p['office'] ? '<a class="btn btn-secondary" href="class-remarks.php?sentences=1">Ready sentences</a>' : '');
        if ($p['refused']) {
            echo '<div class="alert alert-warning">', $p['office'] ? 'That class was not found. Choose one below.' : 'You are not the class teacher of that class. Choose one of yours below.', '</div>';
        }
        echo '<div class="block"><div class="rows">';
        foreach ($p['classes'] as $id => $name) {
            $g = $p['progress'][$id];
            $n = $g['pupils'];
            if (!$p['office'] && !isset($p['mine'][$id])) { // chosen for a head's comment here
                $cols = $p['head_of'][$id];
                $of = static fn($c) => $c === 'primary_head' || $c === 'school_head' ? $g['main'] : $n;
                $done = $n && !array_filter($cols, static fn($c) => $g['by'][$c] < $of($c));
                $sub = implode('. ', array_map(static fn($c) => CLASS_REMARK_BOXES[$c][0] . ': ' . $g['by'][$c] . ' of ' . $of($c), $cols));
            } else {
            $done = $n && $g['remarks'] === $n && !$g['no_days'];
            $sub = !$n ? 'No pupils in this class' : $g['remarks'] . ' of ' . class_remarks_count($n, 'remark', 'remarks') . ' written'
                . ($g['no_days'] ? ', ' . $g['no_days'] . ' without days present' : '') . ($p['office'] ? '. Head\'s remark: ' . $g['heads'] . ' of ' . $n : '');
            }
            echo $n ? '<a href="class-remarks.php?class=' . (int) $id . '">' : '<div>',
                '<span class="row-ico ', $done ? 'is-ok' : '', '"><i class="fe fe-', $done ? 'check' : 'edit-3', '" aria-hidden="true"></i></span>',
                '<span class="row-main"><strong>', $h($name), '</strong><small>', $h($sub), '</small></span>',
                $done ? '<span class="badge badge-success">Finished</span>' : ($n ? '<i class="fe fe-chevron-right" aria-hidden="true"></i>' : ''), $n ? '</a>' : '</div>';
        }
        echo '</div></div>';
        class_remarks_past_html();
    }

    function class_remarks_past_html(): void
    {
        echo '<p class="text-muted">This page is for the current term. For an earlier term, open the pupil in <a class="d-inline-block py-2" href="add-remarks.php">Remarks and results</a> and choose Past results.</p>';
    }

    function class_remarks_class_html(array $p): void
    {
        $h = 'dash_h';
        $name = $p['classes'][$p['class']];
        $whole = $p['office'] || isset($p['mine'][$p['class']]); // else only a head's comment
        $more = count($p['classes']) > 1;
        $pick = '';
        if ($more) {
            $pick = '<label class="cr-pick"><span class="sr-only">Class</span><select class="custom-select" id="crClass">';
            foreach ($p['classes'] as $id => $c) {
                $pick .= '<option value="' . (int) $id . '"' . ($id === $p['class'] ? ' selected' : '') . '>' . $h($c) . '</option>';
            }
            $pick .= '</select></label>';
        }
        echo dash_header($name . ': class remarks', $p['term']['name'] . ' ' . $p['term']['session'] . '. ' . ($whole ? '' : 'You write the head\'s comment here. ') . 'What you type is saved by itself and goes on the report cards.', $pick);
        if (!$p['pupils']) {
            echo '<div class="block">', ui_empty($whole ? 'No pupils in this class' : 'No pupils for your comment in this class', 'When pupils are added to ' . $name . ', they show here.', 'users'), '</div>';
            return;
        }
        $marked = max(array_merge([0], array_map(static fn($x) => $x['register']['marked'] ?? 0, $p['pupils'])));
        $hasDays = $whole && array_filter($p['pupils'], static fn($x) => !$x['second']);
        $levels = array_map(static fn($l) => $l[0], REMARK_LEVELS);
        $data = ['class' => $p['class'], 'when' => $p['term']['session'] . '|' . $p['term']['term'], 'me' => $p['user'], 'opened' => $p['opened'], 'todo' => $p['todo'],
            'office' => $p['office'], 'head' => !$whole, 'say' => $p['sentences'], 'levels' => $levels + ['any' => 'For anyone'], 'longest' => CLASS_REMARK_LONGEST]; ?>
<div id="crTop" class="block cr-top" data-token="<?= $h($p['csrf']) ?>">
  <div class="cr-count"><p role="status"><strong id="crDone"></strong><span id="crLeft"></span></p><div class="meter" aria-hidden="true"><span id="crMeter" style="width:0"></span></div></div>
  <div class="chips cr-chips" role="group" aria-label="Show">
    <button type="button" class="chip" data-show="" aria-pressed="true">All</button>
    <button type="button" class="chip" data-show="todo" aria-pressed="false">Not finished</button>
    <?php if ($p['office']): ?><button type="button" class="chip" data-show="head" aria-pressed="false">No head's remark</button><?php endif; ?>
  </div>
  <?php if ($hasDays && $marked): ?>
  <div class="cr-fill"><button type="button" class="btn btn-secondary" id="crFill"><i class="fe fe-calendar mr-2" aria-hidden="true"></i>Fill all empty from the register</button>
    <small><?= $p['opened'] && $marked < $p['opened'] ? 'The register was marked on ' . $marked . ' of the ' . $p['opened'] . ' days school opened, so its numbers may be too low.' : 'Only empty boxes are filled. Check the numbers, then press Save.' ?></small><p id="crFilled" role="status"></p></div>
  <?php elseif ($hasDays): ?>
  <p class="cr-note">The attendance register has no days for this term yet, so type the days present yourself.</p>
  <?php endif; ?>
</div>
<div id="crKept" class="alert alert-info" hidden></div>
<div id="crList">
<?php foreach ($p['pupils'] as $x) {
            class_remarks_pupil_html($p, $x);
        } ?>
</div>
<p id="crNone" class="block cr-none" hidden></p>
<?php class_remarks_past_html(); ?>
<div class="mark-bar cr-bar no-print" id="crBar" data-no-busy hidden><p role="status"></p><button type="button" class="btn btn-primary">Save</button></div>
<script type="application/json" id="crData"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php
        echo class_remarks_script();
    }

    /** One pupil's card. */
    function class_remarks_pupil_html(array $p, array $x): void
    {
        $h = 'dash_h';
        $id = $x['id'];
        $photo = person_photo($x['photo']);
        $first = remark_first_name($x['first']);
        $box = static function (string $col, string $label, string $mode, string $extra = '') use ($x, $id, $h): string {
            return '<label for="cr-' . $id . '-' . $col . '">' . $h($label) . '</label>'
                . '<input type="text" class="form-control" id="cr-' . $id . '-' . $col . '" data-col="' . $col . '" inputmode="' . $mode . '" autocomplete="off" maxlength="6" value="' . $h($x['info'][$col]) . '"' . $extra . '>';
        };
        $area = static function (string $col, string $who, string $label) use ($x, $id, $h): string {
            return '<div class="cr-remark" data-who="' . $who . '"><div class="cr-label"><label for="cr-' . $id . '-' . $col . '">' . $h($label) . '</label>'
                . '<button type="button" class="link-btn cr-open" aria-expanded="false" aria-label="Ready sentences for ' . $h($x['name']) . ', ' . $h(mb_strtolower($label)) . '">Ready sentences</button></div>'
                . '<textarea class="form-control" rows="2" id="cr-' . $id . '-' . $col . '" data-col="' . $col . '" maxlength="' . CLASS_REMARK_LONGEST . '">' . $h($x['info'][$col]) . '</textarea><div class="cr-say" hidden></div></div>';
        };
        $labels = ['school_head' => "Head of School's remark", 'primary_head' => "Head of Primary's remark", 'islamiyya_head' => "Head of Islamiyya's remark"];
        // What this person may not write is shown as text.
        $read = static function (string $col, string $label, string $by) use ($x, $h): string {
            $text = $x['info'][$col];
            return '<div class="cr-remark cr-read"><p class="cr-label">' . $h($label) . '</p><p' . ($text === '' ? ' class="cr-note">Not written yet.' : '>' . nl2br($h($text))) . '</p>' . ($by !== '' ? '<p class="cr-note">' . $h($by) . '</p>' : '') . '</div>';
        };
        $whole = $p['office'] || isset($p['mine'][$p['class']]);
        $heads = '';
        foreach ($x['heads'] as $col) {
            $heads .= in_array($col, $x['may'], true) ? $area($col, 'head', $labels[$col]) : ($whole ? $read($col, $labels[$col], $p['head_by'][$col]) : '');
        }
        if (!$whole) { // a head: the teacher's remark is there to read, the head's own box comes first
            $x['teacher_says'] = $read($x['teacher'], $x['teacher'] === 'class_teacher' ? "Class teacher's remark" : "Islamiyya teacher's remark", '');
            $x['teacher'] = $x['head'] = $x['may'][0];
        }
        $reg = $x['register'];
        $second = $x['second'];
        $size = '';
        foreach (['start_height' => 'Height, start of term (cm)', 'end_height' => 'Height, end of term (cm)', 'start_weight' => 'Weight, start of term (kg)', 'end_weight' => 'Weight, end of term (kg)'] as $col => $l) {
            $size .= '<div>' . $box($col, $l, 'decimal') . '</div>';
        }
        $marks = $x['average'] === null ? 'No marks yet' : 'Average ' . rc_num(round((float) $x['average'], 1)) . ($x['position'] ? ', ' . rc_ordinal((int) $x['position']) . ' of ' . $x['placed'] : ''); ?>
<section class="block cr-card" id="p<?= $id ?>" data-id="<?= $id ?>" data-name="<?= $h($x['name']) ?>" data-first="<?= $h($first) ?>" data-sex="<?= remark_gender($x['gender']) ?>" data-level="<?= remark_level($x['average'] === null ? null : (float) $x['average']) ?>" data-teacher="<?= $x['teacher'] ?>" data-head="<?= $x['head'] ?>" data-second="<?= (int) $second ?>"<?= $reg ? ' data-register="' . $reg['present'] . '" data-marked="' . $reg['marked'] . '"' : '' ?>>
  <div class="cr-head">
    <?= ui_avatar($x['name'], $photo !== '' ? '../../uploads/student-profiles/' . rawurlencode($photo) : '') ?>
    <div class="cr-who"><h2><?= $h($x['name']) ?></h2><small><?= $h($marks) ?></small></div>
    <span class="badge cr-state" role="status"></span>
  </div>
  <?php if ($x['no_exam']): ?><p class="cr-warn"><i class="fe fe-alert-circle" aria-hidden="true"></i> <span>No exam mark yet: <?= $h(implode(', ', $x['no_exam'])) ?></span></p><?php endif; ?>
  <div class="cr-body">
    <div class="cr-side">
      <?php if (!$whole): ?>
        <p class="cr-note"><?= $second ? '' : 'Days present: ' . ($x['info']['days_present'] === '' ? 'not typed yet' : $h($x['info']['days_present']) . ($p['opened'] ? ' of ' . $p['opened'] : '')) ?></p>
      <?php elseif ($second): ?>
        <p class="cr-note">Days present are filled in with the main class<?= $x['main_class'] !== '' ? ' (' . $h($x['main_class']) . ')' : '' ?>.</p>
      <?php else: ?>
        <div class="cr-days"><?= $box('days_present', 'Days present', 'numeric', ' enterkeyhint="next"') ?><?php if ($p['opened']): ?><span>of <?= $p['opened'] ?> days opened</span><?php endif; ?></div>
        <div class="cr-reg"></div>
      <?php endif; ?>
    </div>
    <div class="cr-main"><?= !$whole ? $x['teacher_says'] . $heads : $area($x['teacher'], 'teacher', $x['teacher'] === 'class_teacher' ? "Class teacher's remark" : "Islamiyya teacher's remark") . ($p['office'] ? $heads : '') ?></div>
  </div>
  <?php if ($whole): ?>
  <details class="fold cr-fold"><summary><?= $second ? "Head's remark" : ($p['office'] ? 'Height, weight and more' : "Height, weight and heads' remarks") ?></summary>
    <?= $second ? '' : '<div class="cr-size">' . $size . '</div>' ?>
    <?= $p['office'] ? '' : $heads ?>
    <a class="cr-full" href="student-remark.php?student=<?= $id ?>">Open the full report card<span class="sr-only"> of <?= $h($x['name']) ?></span></a>
  </details>
  <?php endif; ?>
</section>
<?php
    }

    /** The school's own ready sentences. */
    function class_remarks_sentences_html(array $p): void
    {
        $h = 'dash_h';
        $who = ['both' => 'Teacher and head', 'teacher' => 'Teacher', 'head' => 'Head'];
        $level = ['any' => 'Any pupil'] + array_map(static fn($l) => $l[0], REMARK_LEVELS);
        $kept = $p['flash'][2] ?? '';
        echo dash_header('Ready sentences', "Your school's own sentences for remarks. They show first when someone taps Ready sentences on Class remarks.", '<a class="btn btn-secondary" href="class-remarks.php">Class remarks</a>');
        if ($p['flash']) {
            echo '<div class="alert alert-', $h($p['flash'][0]), '" role="alert">', $h($p['flash'][1]), '</div>';
        } ?>
<form method="post" action="class-remarks.php" class="block cr-new" id="crNew">
  <div class="block-head"><h2>Add a sentence</h2></div>
  <div class="block-body">
    <input type="hidden" name="csrf_token" value="<?= $h($p['csrf']) ?>"><input type="hidden" name="sentence" value="add">
    <div class="form-group"><label for="crText">Sentence</label>
      <textarea class="form-control" id="crText" name="text" rows="2" maxlength="<?= REMARK_SENTENCE_LONGEST ?>" required placeholder="[name] is a careful reader and helps others."><?= $h($kept) ?></textarea>
      <div class="cr-words"><span>Put in the pupil's:</span>
        <?php foreach (['[name]' => 'name', '[he/she]' => 'he/she', '[his/her]' => 'his/her', '[him/her]' => 'him/her'] as $w => $l): ?><button type="button" class="chip" data-word="<?= $w ?>"><?= $l ?></button><?php endforeach; ?></div>
      <p class="cr-note" id="crShow" hidden></p></div>
    <div class="form-row">
      <div class="form-group col-6"><label for="crWho">For the remark of</label><select class="custom-select" id="crWho" name="who"><?php foreach ($who as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="form-group col-6"><label for="crLevel">Fits a result that is</label><select class="custom-select" id="crLevel" name="level"><?php foreach ($level as $k => $l): ?><option value="<?= $k ?>"><?= $h($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <button class="btn btn-primary">Add sentence</button>
  </div>
</form>
<div class="block"><div class="block-head"><h2>Your sentences</h2></div>
  <?php if (!$p['own']): ?><?= ui_empty('None yet', 'Rinda already gives a short list for every result. Add your own above when you want your school\'s words.', 'message-square') ?>
  <?php else: ?><div class="rows">
    <?php foreach ($p['own'] as $s): ?><div><span class="row-main"><strong><?= $h($s['text']) ?></strong><small><?= $h($who[$s['who']] . ', ' . mb_strtolower($level[$s['level']])) ?></small></span>
      <form method="post" action="class-remarks.php" onsubmit="return confirm('Remove this sentence from the list? Remarks already written with it stay as they are.')"><input type="hidden" name="csrf_token" value="<?= $h($p['csrf']) ?>"><input type="hidden" name="sentence" value="remove"><input type="hidden" name="id" value="<?= $h($s['id']) ?>"><button class="btn btn-sm btn-outline-danger">Remove</button></form></div><?php endforeach; ?>
  </div><?php endif; ?>
</div>
<script>
(function () {
  var t = document.getElementById('crText'), show = document.getElementById('crShow');
  function say() {
    var v = t.value.trim().replace(/\[name\]/gi, 'Ada');
    show.hidden = t.value.indexOf('[') < 0;
    show.textContent = 'For a girl called Ada: ' + v.replace(/\[(he\/she|his\/her|him\/her)\]/gi, function (w, k, at) {
      var s = { 'he/she': 'she', 'his/her': 'her', 'him/her': 'her' }[k.toLowerCase()];
      return k[0] === 'H' || at === 0 || /[.!?]\s*$/.test(v.slice(0, at)) ? s[0].toUpperCase() + s.slice(1) : s;
    });
  }
  [].forEach.call(document.querySelectorAll('[data-word]'), function (b) {
    b.addEventListener('click', function () {
      var a = t.selectionStart, z = t.selectionEnd, w = b.getAttribute('data-word'), before = t.value.slice(0, a);
      if (before && !/\s$/.test(before)) w = ' ' + w;
      t.value = before + w + t.value.slice(z);
      t.focus(); t.selectionStart = t.selectionEnd = a + w.length;
      say();
    });
  });
  t.addEventListener('input', say); say();
})();
</script>
<?php
    }

    function class_remarks_style(): string
    {
        return <<<'HTML'
<style>
.cr .block p{margin:0}
.cr-pick{margin:0;min-width:12rem}
.cr-top{padding:1rem 1.5rem;display:grid;gap:.75rem}
.cr .cr-count p{margin:0 0 .5rem;color:var(--text-2)}.cr-count strong{color:var(--text)}
.cr .chip{min-height:44px}.cr-chips{margin:0}
.cr-fill{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem 1rem}.cr-fill small{flex:1 1 14rem;color:var(--text-2)}.cr-fill .btn{min-height:44px}.cr .cr-fill p{flex:1 0 100%;font-size:.875rem;font-weight:500}.cr-fill p:empty{display:none}
.cr-note,.cr-reg{font-size:.875rem;color:var(--text-2)}
.cr-none{padding:2rem 1.5rem;text-align:center;color:var(--text-2)}
.cr-card{overflow:visible;margin-bottom:1rem;scroll-margin-bottom:7rem}
.cr-card[data-state=edit]{border-color:var(--warn)}.cr-card[data-state=bad]{border-color:var(--bad)}
.cr-head{display:flex;align-items:center;gap:.75rem;padding:1rem 1.5rem .5rem}
.cr-who{flex:1;min-width:0}.cr-who h2{margin:0;font-size:1rem;line-height:1.4;overflow-wrap:anywhere}.cr-who small{font-size:.875rem;color:var(--text-2)}
.cr-state{flex:none;max-width:42%;white-space:normal;text-align:right}
.cr-warn{display:flex;gap:.5rem;padding:0 1.5rem;font-size:.875rem;color:var(--warn-text)}.cr-warn .fe{line-height:1.5}
.cr-body{display:grid;grid-template-columns:15rem minmax(0,1fr);gap:1rem 2rem;padding:.5rem 1.5rem .75rem}
.cr-main{display:grid;gap:1rem}
.cr label{margin:0 0 .25rem;font-size:.875rem;font-weight:500}
.cr-days{display:flex;flex-wrap:wrap;align-items:center;gap:0 .75rem}.cr-days label{flex:1 0 100%}.cr-days input{width:5.5rem}.cr-days span{font-size:.875rem;color:var(--text-2)}
.cr-reg{margin-top:.25rem}
.cr-label{display:flex;align-items:center;justify-content:space-between;gap:1rem}.cr-label label{margin:0}
.cr-read .cr-label{font-size:.875rem;font-weight:500}
.cr .link-btn{min-height:44px;font-size:.875rem;text-align:left}
.cr textarea.form-control{min-height:4.5rem;resize:vertical;overflow:hidden}
.cr-say{margin:.75rem 0 0;border:1px solid var(--border);border-radius:var(--r-md);background:var(--surface-2);overflow:hidden}
.cr-say>p{padding:.625rem .75rem;font-size:.875rem;color:var(--text-2)}
.cr-opt{display:flex;gap:.625rem;width:100%;min-height:44px;padding:.625rem .75rem;border:0;border-top:1px solid var(--border);background:var(--surface);color:var(--text);font:inherit;font-size:.9375rem;line-height:1.45;text-align:left;cursor:pointer}
.cr-opt::before{content:"+";flex:none;width:1rem;font-weight:600;color:var(--accent-text)}
.cr-opt:hover{background:var(--surface-2)}.cr-opt:focus-visible{outline-offset:-3px}
.cr-opt[aria-pressed=true]{background:var(--accent-subtle-2)}.cr-opt[aria-pressed=true]::before{content:"\2713"}
.cr-say .cr-foot{display:flex;flex-wrap:wrap;gap:0 1.25rem;padding:0 .75rem;border-top:1px solid var(--border)}.cr-foot a{display:inline-flex;align-items:center;min-height:44px;font-size:.875rem;font-weight:500}
.cr-err{margin-top:.25rem;font-size:.875rem;color:var(--bad-text)}.cr-err q{color:var(--text);white-space:pre-line;overflow-wrap:anywhere}
.cr-err .link-btn{margin-right:1.25rem}
.cr [aria-invalid=true]{border-color:var(--bad)!important}
.cr input.is-new{border-color:var(--warn)}
.cr-fold{margin:0 1.5rem}.cr-fold>summary{font-size:.875rem;color:var(--text-2)}.cr-fold .cr-remark{margin-top:.75rem}
.cr-size{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem 1rem}.cr-size label{display:flex;align-items:flex-end;min-height:2.6rem}
.cr-full{display:inline-flex;align-items:center;min-height:44px;font-size:.875rem;font-weight:500}
.mark-bar.cr-bar:not(.is-bad){border-color:var(--border-2);background:var(--surface);color:var(--text)}
.mark-bar.cr-bar.is-ok{border-color:var(--ok-line);background:var(--ok-bg);color:var(--ok-text)}
.cr-bar .btn{min-height:44px;min-width:6rem}
.cr-words{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;margin:.5rem 0;font-size:.875rem;color:var(--text-2)}
.cr .rows form .btn{min-height:44px}.cr .rows .row-main strong{overflow-wrap:anywhere}
@media screen and (min-width:768px){.cr-days label{min-height:44px;margin:0;display:flex;align-items:center}}
@media screen and (max-width:767.98px){
  .cr-pick{flex:1 1 100%}
  .cr-top{padding:1rem}.cr-chips{margin:0 -1rem}.cr-fill .btn{width:100%}.cr-fill small{flex-basis:100%}
  .cr-head{padding:1rem 1rem .5rem}.cr-warn{padding:0 1rem}.cr-body{grid-template-columns:minmax(0,1fr);padding:.5rem 1rem .75rem}
  .cr-fold{margin:0 1rem}.cr-size{grid-template-columns:repeat(2,minmax(0,1fr))}
}
</style>
HTML;
    }

    /**
     * What is typed is saved by itself a moment later, or when the box is left. Not by itself: a box that had something and is empty now
     * (it asks), a whole column filled from the register and text kept from an earlier visit (they wait for Save).
     * What is typed is also kept on this device until it is saved, so a lost connection, an ended session or a closed page loses nothing.
     */
    function class_remarks_script(): string
    {
        return <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
  var D = JSON.parse(document.getElementById('crData').textContent), $ = function (id) { return document.getElementById(id); }, each = function (l, f) { [].forEach.call(l, f); };
  var top = $('crTop'), list = $('crList'), bar = $('crBar'), told = bar.querySelector('p'), go = bar.querySelector('button'), kept = $('crKept'), none = $('crNone');
  var token = top.getAttribute('data-token'), KEY = 'rinda-remarks|' + location.pathname + '|' + D.me + '|' + D['class'] + '|' + D.when, OLD = 5 * 24 * 3600 * 1000;
  var cards = [], fields = [], sending = false, quiet = false, note = null, show = '', timer = 0, auto = 0, first = 0, retry = 0;

  function clean(v) { return String(v).replace(/\r\n?/g, '\n').trim(); }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function button(text, fn) { var b = el('button', 'link-btn', text); b.type = 'button'; b.addEventListener('click', fn); return b; }
  function count(n, one, more) { return n + ' ' + (n === 1 ? one : more); }

  /* ---- the boxes: was = what is saved on the server, as far as this page knows ---- */
  each(list.children, function (c) {
    var card = { el: c, id: c.getAttribute('data-id'), name: c.getAttribute('data-name'), f: {}, state: c.querySelector('.cr-state') };
    cards.push(card);
    each(c.querySelectorAll('[data-col]'), function (i) {
      var f = { i: i, col: i.getAttribute('data-col'), card: card, was: clean(i.defaultValue), bad: '', say: null };
      card.f[f.col] = f; fields.push(f); i._cr = f;
      if (i.value !== i.defaultValue) i.value = i.defaultValue; // the browser's own memory of an old visit is not what is saved
    });
    card.teacher = card.f[c.getAttribute('data-teacher')]; card.head = card.f[c.getAttribute('data-head')]; card.days = card.f.days_present;
  });
  function dirty(f) { return clean(f.i.value) !== f.was; }
  // To be saved without being asked: not a box to choose or to check first, and never an emptied one (see emptied).
  function ready(f) { return dirty(f) && !f.hold && f.now == null && !fault(f) && (clean(f.i.value) !== '' || f.clear) && !(f.bad && f.refused === clean(f.i.value)); }
  // No remark of the kind this person writes: the teacher's, or for a chosen head any of the comments.
  function noRemark(card) { if (!D.head) return !card.teacher.was; for (var k in card.f) if (!card.f[k].was) return true; return false; }
  function changed(card) { for (var k in card.f) if (dirty(card.f[k])) return true; return false; }
  function wrong(card) { for (var k in card.f) if (card.f[k].bad) return true; return false; }

  function grow(t) { if (t.tagName !== 'TEXTAREA' || !t.offsetParent) return; t.style.height = 'auto'; t.style.height = (t.scrollHeight + 2) + 'px'; }

  /* ---- what the person sees ---- */
  function problem(f, text, extra) {
    f.bad = text || '';
    if (f.say) { f.say.remove(); f.say = null; }
    if (!text) { f.i.removeAttribute('aria-invalid'); f.i.removeAttribute('aria-describedby'); return; }
    f.i.setAttribute('aria-invalid', 'true');
    f.say = el('div', 'cr-err', text); f.say.setAttribute('role', 'alert'); f.say.id = f.i.id + '-e';
    f.i.setAttribute('aria-describedby', f.say.id);
    if (extra) extra(f.say);
    var row = f.i.closest('.cr-days') || f.i;
    row.insertAdjacentElement('afterend', f.say);
  }
  function paint(card) {
    var d = changed(card), b = wrong(card), noR = noRemark(card), noD = card.days && !card.days.was, t, tone;
    if (b) { t = 'Please check'; tone = 'danger'; }
    else if (d && sending && card.going) { t = 'Saving…'; tone = 'secondary'; }
    else if (d) { t = 'Not saved yet'; tone = 'warning'; }
    else if (card.ok) { t = 'Saved' + (!noR && !noD ? ', finished' : noR && noD ? ', remark and days missing' : noR ? ', remark missing' : ', days missing'); tone = 'success'; }
    else if (!noR && !noD) { t = 'Finished'; tone = 'success'; }
    else { t = noR && noD ? 'Remark and days missing' : noR ? 'Remark missing' : 'Days missing'; tone = 'secondary'; }
    card.state.className = 'badge cr-state badge-' + tone;
    if (card.state.textContent !== t) card.state.textContent = t;
    card.el.setAttribute('data-state', b ? 'bad' : d ? 'edit' : '');
    if (card.days) register(card);
  }
  function register(card) {
    var box = card.el.querySelector('.cr-reg'), n = card.el.getAttribute('data-register'), m = card.el.getAttribute('data-marked'), v = clean(card.days.i.value);
    card.days.i.classList.toggle('is-new', dirty(card.days) && !card.days.bad);
    if (n === null) { if (!box.textContent) box.textContent = 'Nothing in the register.'; return; }
    var key = v === n ? 'same' : v === '' ? 'empty' : 'other';
    if (box.getAttribute('data-k') === key) return;
    box.setAttribute('data-k', key); box.textContent = '';
    if (key === 'same') { box.textContent = 'Same as the register (' + n + ' of ' + count(+m, 'day', 'days') + ').'; return; }
    box.appendChild(document.createTextNode('Register: present ' + n + ' of ' + count(+m, 'day', 'days') + ' marked. '));
    box.appendChild(button('Use ' + n, function () { card.days.i.value = n; touched(card.days); card.days.i.focus(); }));
  }
  function totals() {
    var r = 0, d = 0, h = 0, days = 0;
    cards.forEach(function (c) { if (!noRemark(c)) r++; if (c.head && c.head.was) h++; if (c.days) { days++; if (!c.days.was) d++; } });
    $('crDone').textContent = r + ' of ' + count(cards.length, 'remark', 'remarks') + ' written';
    $('crLeft').textContent = (days ? (d ? ', ' + d + ' without days present' : ', all days present filled in') : '') + (D.office ? ', head\'s remark: ' + h + ' of ' + cards.length : '');
    $('crMeter').style.width = (cards.length ? Math.round((r + days - d) / (cards.length + days) * 100) : 0) + '%';
  }
  function status() {
    var n = cards.filter(changed).length, b = cards.filter(wrong).length, t, cls = '', label = 'Save';
    if (sending && !quiet) t = 'Saving… please wait.';
    else if (note && note.bad) { t = note.text; cls = 'is-bad'; label = n ? 'Try again' : 'Close'; }
    else if (note && note.check) { t = note.text; cls = 'is-bad'; }
    else if (n) { t = count(n, 'pupil', 'pupils') + ' not saved yet' + (b ? ', ' + b + ' to check' : ''); label = 'Save'; if (b) cls = 'is-bad'; if (!b && !fields.some(function (f) { return f.hold && dirty(f); })) t = ''; } // it is saved in a moment
    else if (note) { t = note.text; cls = 'is-ok'; }
    bar.hidden = !t;
    document.body.classList.toggle('has-mark-bar', !bar.hidden);
    bar.className = 'mark-bar cr-bar no-print ' + cls;
    if (t && told.textContent !== t) told.textContent = t;
    var busy = sending && !quiet;
    go.hidden = !busy && !n && !(note && note.bad);
    go.setAttribute('aria-disabled', busy ? 'true' : 'false');
    go.textContent = busy ? 'Saving…' : label;
  }

  /* ---- kept on this device until it is saved ---- */
  function keep() {
    clearTimeout(timer); timer = 0;
    var rows = {}, any = false;
    cards.forEach(function (c) { for (var k in c.f) if (dirty(c.f[k])) { (rows[c.id] = rows[c.id] || {})[k] = [c.f[k].was, c.f[k].i.value, c.f[k].tried]; any = true; } });
    try { if (any) { localStorage.setItem(KEY, JSON.stringify({ at: Date.now(), rows: rows })); keep.mine = true; } else if (keep.mine) { localStorage.removeItem(KEY); keep.mine = false; } } catch (e) { /* no room or not allowed: the page still works */ }
  }
  function restore() {
    var i, k, d, n = {}, back = [];
    try {
      for (i = localStorage.length - 1; i >= 0; i--) { // old ones are thrown away
        k = localStorage.key(i);
        if (k && k.indexOf('rinda-remarks|') === 0) { d = JSON.parse(localStorage.getItem(k) || '{}'); if (!(d.at > Date.now() - OLD)) localStorage.removeItem(k); }
      }
      d = JSON.parse(localStorage.getItem(KEY) || 'null');
    } catch (e) { d = null; }
    if (!d || !d.rows) return;
    cards.forEach(function (c) {
      for (var col in d.rows[c.id] || {}) {
        var f = c.f[col], r = d.rows[c.id][col];
        if (!f || !r || clean(r[1]) === f.was) continue;
        var now = f.was;
        f.i.value = r[1]; f.hold = true; n[c.id] = 1; back.push(f);
        if (clean(r[0]) !== now && (r[2] || []).indexOf(now) < 0) { f.was = clean(r[0]); other(f, now); }
        if (f.i.closest('details')) f.i.closest('details').open = true;
      }
    });
    keep.mine = true;
    if (!back.length) { keep(); return; }
    var w = new Date(d.at), t = w.getHours() + ':' + ('0' + w.getMinutes()).slice(-2);
    kept.textContent = 'We kept what you typed for ' + count(Object.keys(n).length, 'pupil', 'pupils') + ' and did not save (' + w.getDate() + ' ' + ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][w.getMonth()] + ', ' + t + '). Check it, then press Save. ';
    kept.appendChild(button('Throw it away', function () {
      if (!confirm('Throw away what you typed and did not save?')) return;
      back.forEach(function (f) { f.i.value = f.now != null ? f.now : f.was; if (f.now != null) f.was = f.now; f.now = null; problem(f, ''); grow(f.i); });
      kept.hidden = true; cards.forEach(paint); keep(); totals(); status();
    }));
    kept.hidden = false;
  }

  /* ---- typing ---- */
  function fault(f) {
    var v = clean(f.i.value);
    if (!dirty(f) || v === '') return '';
    if (f.col === 'days_present') return !/^\d{1,3}$/.test(v) ? 'Type a whole number, 0 or more.' : D.opened && +v > D.opened ? 'School opened ' + D.opened + ' days this term.' : '';
    return /_(height|weight)$/.test(f.col) && !/^\d{1,4}([.,]\d+)?$/.test(v) ? 'Type a number, like 120 or 35.5.' : '';
  }
  function check(f, left) {
    if (f.now != null) return; // waiting for a choice
    if (left && dirty(f) && clean(f.i.value) === '' && !f.clear) return emptied(f);
    if (f.bad && f.refused === clean(f.i.value)) return; // the server has said no to this text
    problem(f, fault(f));
  }
  // A box is not emptied by an accident: what was saved stays until the person says so.
  function emptied(f) {
    problem(f, 'This box is empty, but what was saved is still there. ', function (box) {
      box.appendChild(button('Remove what was saved', function () { f.clear = true; problem(f, ''); paint(f.card); soon(50); }));
      box.appendChild(button('Put it back', function () { f.i.value = f.was; touched(f); }));
    });
  }
  function touched(f, quiet) {
    if (note && !sending && !note.bad) note = null;
    f.hold = f.clear = false; f.refused = null;
    if (f.now == null && (!quiet || f.bad)) check(f);
    if (ready(f)) soon(1500);
    grow(f.i); pressed(f); paint(f.card); status();
    if (!timer) timer = setTimeout(keep, 500);
  }
  list.addEventListener('input', function (e) { if (e.target._cr) touched(e.target._cr, true); });
  list.addEventListener('focusout', function (e) { var f = e.target._cr; if (f) { check(f, true); paint(f.card); status(); if (timer) keep(); if (ready(f)) soon(200); } });
  list.addEventListener('keydown', function (e) { // Enter goes to the same box of the next pupil
    var f = e.target._cr;
    if (!f || e.key !== 'Enter' || f.i.tagName !== 'INPUT') return;
    e.preventDefault();
    var c = f.card.el.nextElementSibling, i;
    while (c && (c.hidden || !(i = c.querySelector('[data-col="' + f.col + '"]')) || !i.offsetParent)) c = c.nextElementSibling;
    if (i) { i.focus(); i.select(); } else f.i.blur();
  });
  list.addEventListener('toggle', function (e) { each(e.target.querySelectorAll('textarea'), grow); }, true);
  window.addEventListener('resize', function () { fields.forEach(function (f) { grow(f.i); }); });

  /* ---- ready sentences ---- */
  function speak(text, c) {
    var name = c.getAttribute('data-first') || c.getAttribute('data-name'), g = c.getAttribute('data-sex');
    var w = { 'he/she': { m: 'he', f: 'she', '': name }, 'his/her': { m: 'his', f: 'her', '': 'the' }, 'him/her': { m: 'him', f: 'her', '': name } };
    return text.replace(/\[(name|he\/she|his\/her|him\/her)\]/gi, function (all, k, at) {
      if (k.toLowerCase() === 'name') return name;
      var s = w[k.toLowerCase()][g];
      return k.charAt(0) === 'H' || at === 0 || /[.!?]\s*$/.test(text.slice(0, at)) ? s.charAt(0).toUpperCase() + s.slice(1) : s;
    });
  }
  function options(f, box, all) {
    var c = f.card.el, who = box.parentNode.getAttribute('data-who'), level = c.getAttribute('data-level'), say = D.say[who], turn = +f.card.id;
    box.textContent = '';
    if (!level) all = true;
    box.appendChild(el('p', '', (level ? (all ? 'All sentences.' : (level === 'help' ? 'For a pupil who needs help.' : 'For a result that is ' + D.levels[level].toLowerCase() + '.')) : 'No marks yet, so here are all the sentences.') + ' Tap one to add it, then change it as you like.'));
    (all ? Object.keys(D.levels) : [level, 'any']).forEach(function (l) {
      var s = say[l] || [];
      if (!s.length) return;
      if (all || l === 'any') box.appendChild(el('p', '', D.levels[l]));
      var own = s.filter(function (x) { return x[1]; }), ours = s.filter(function (x) { return !x[1]; }), k = ours.length ? turn % ours.length : 0;
      own.concat(ours.slice(k), ours.slice(0, k)).forEach(function (x) { // not the same first sentence for every pupil
        var b = el('button', 'cr-opt'), t = speak(x[0], c);
        b.type = 'button'; b.appendChild(el('span', '', t)); b._say = t;
        b.addEventListener('click', function () { choose(f, t); });
        box.appendChild(b);
      });
    });
    var foot = el('div', 'cr-foot');
    if (level) foot.appendChild(button(all ? 'Show fewer' : 'Show all sentences', function () { options(f, box, !all); }));
    foot.appendChild(button('Close', function () { f.open.click(); f.open.focus(); }));
    if (D.office) { var a = el('a', '', 'Add your own'); a.href = 'class-remarks.php?sentences=1'; foot.appendChild(a); }
    box.appendChild(foot);
    pressed(f);
  }
  // A second tap takes the sentence out again; words the person typed are never touched.
  function choose(f, t) {
    var v = f.i.value, at = v.indexOf(t);
    if (at >= 0) v = v.slice(0, at).replace(/[ \t]+$/, '') + (at && v.slice(at + t.length).trim() ? ' ' : '') + v.slice(at + t.length).replace(/^[ \t]+/, '');
    else v = v.trim() ? v.replace(/\s+$/, '') + ' ' + t : t;
    if (v.length > D.longest) return window.rindaToast('There is no more room in this box.', 'bad');
    f.i.value = v; touched(f);
  }
  function pressed(f) {
    if (!f.box || f.box.hidden) return;
    each(f.box.querySelectorAll('.cr-opt'), function (b) { b.setAttribute('aria-pressed', f.i.value.indexOf(b._say) >= 0 ? 'true' : 'false'); });
  }
  list.addEventListener('click', function (e) {
    var b = e.target.closest('.cr-open');
    if (!b) return;
    var r = b.closest('.cr-remark'), f = r.querySelector('[data-col]')._cr, open = b.getAttribute('aria-expanded') !== 'true';
    f.open = b; f.box = r.querySelector('.cr-say');
    b.setAttribute('aria-expanded', open ? 'true' : 'false'); f.box.hidden = !open;
    if (open) options(f, f.box, false);
  });

  /* ---- the register ---- */
  if ($('crFill')) $('crFill').addEventListener('click', function () {
    var n = 0, high = [];
    cards.forEach(function (c) {
      var r = c.el.getAttribute('data-register');
      if (!c.days || r === null || clean(c.days.i.value) !== '') return;
      if (D.opened && +r > D.opened) { high.push(c.name); return; }
      c.days.i.value = r; n++; touched(c.days); c.days.hold = true;
    });
    var t = n ? 'Filled in for ' + count(n, 'pupil', 'pupils') + '. Check the numbers, then press Save.' : 'There is no empty box to fill.';
    status();
    if (high.length) t += ' Left empty, because the register has more days than school opened: ' + high.join(', ') + '.';
    $('crFilled').textContent = t;
  });

  /* ---- which pupils to show ---- */
  function filter(k, quiet) {
    show = k;
    var n = 0;
    each(top.querySelectorAll('[data-show]'), function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-show') === k ? 'true' : 'false'); });
    cards.forEach(function (c) {
      var on = !k || changed(c) || wrong(c) || (k === 'head' ? !c.head.was : noRemark(c) || (c.days && !c.days.was));
      c.el.hidden = !on; if (on) { n++; for (var x in c.f) grow(c.f[x].i); }
    });
    none.hidden = n > 0;
    none.textContent = k === 'head' ? 'Every pupil has a head\'s remark.' : 'All done. Every pupil in this class has a remark and days present.';
    if (!quiet) window.scrollTo(0, Math.min(window.scrollY, top.offsetTop));
  }
  top.addEventListener('click', function (e) { var b = e.target.closest('[data-show]'); if (b) filter(b.getAttribute('data-show')); });

  /* ---- saving ---- */
  // Somebody else has saved this box since it was opened: the person chooses.
  function other(f, now) {
    f.now = now;
    problem(f, now === '' ? 'Somebody else has emptied this box since you opened it. ' : 'Somebody else has saved something here since you opened it: ', function (box) {
      if (now !== '') { box.appendChild(el('q', '', now)); box.appendChild(el('br')); }
      box.appendChild(button('Keep mine', function () { f.was = now; f.now = null; problem(f, ''); touched(f); }));
      box.appendChild(button(now === '' ? 'Leave it empty' : 'Use theirs', function () { f.i.value = f.was = now; f.now = null; problem(f, ''); touched(f); keep(); totals(); status(); }));
    });
    f.i.closest('details') && (f.i.closest('details').open = true);
  }
  // Saves in $ms, and at the latest eight seconds after the first letter when somebody types on and on.
  function soon(ms) {
    clearTimeout(auto);
    if (!first) first = Date.now();
    auto = setTimeout(self, Math.max(0, Math.min(ms, first + 8000 - Date.now())));
  }
  function self() {
    clearTimeout(auto); clearTimeout(retry); auto = 0;
    if (sending) return; // done() looks again
    first = 0;
    collect(ready, true);
  }
  function save() {
    if (sending) return;
    clearTimeout(auto); auto = 0; first = 0;
    var rows = [], empty = 0, stuck = null;
    fields.forEach(function (f) { if (f.refused != null) { f.refused = null; problem(f, ''); } check(f); if (f.bad && !stuck) stuck = f; if (dirty(f) && !f.bad && clean(f.i.value) === '') empty++; });
    if (empty && !confirm(empty === 1 ? 'One box that was saved before is empty now. Remove what was in it?' : empty + ' boxes that were saved before are empty now. Remove what was in them?')) return;
    note = null;
    if (!collect(function (f) { return dirty(f) && !f.bad; }, false)) {
      if (stuck) { stuck.i.focus(); stuck.i.scrollIntoView({ block: 'center' }); }
      cards.forEach(paint); status();
    }
  }
  function collect(which, byItself) {
    var rows = [];
    cards.forEach(function (c) {
      var r = {}, any = false;
      for (var k in c.f) if (which(c.f[k])) { r[k] = [c.f[k].was, clean(c.f[k].i.value), c.f[k].tried || []]; any = true; }
      c.going = any;
      if (any) rows.push([c, r]);
    });
    if (!rows.length) return false;
    keep(); sending = true; quiet = byItself; rows.forEach(function (x) { paint(x[0]); }); status();
    next(rows, 0, false);
    return true;
  }
  // Ten pupils at a time, one after the other: a slow connection still gets the first ones saved.
  function next(rows, at, renewed) {
    var part = rows.slice(at, at + 10), send = {};
    if (!part.length) return done();
    // Without an answer nobody knows whether it was saved, so each text sent is remembered: finding it there is no conflict.
    part.forEach(function (x) { send[x[0].id] = x[1]; for (var k in x[1]) { var f = x[0].f[k]; f.tried = (f.tried || []).filter(function (t) { return t !== x[1][k][1]; }).concat(x[1][k][1]).slice(-20); } });
    jQuery.ajax({ url: 'class-remarks.php', type: 'POST', dataType: 'json', timeout: 40000,
      data: jQuery.param({ 'class': D['class'], when: D.when, me: D.me, rows: JSON.stringify(send), csrf_token: token }) }).then(function (r) {
      if (!r || !r.success) return failed((r && r.message) || 'Not saved. Please try again.');
      part.forEach(function (x) { answer(x[0], x[1], r.rows[x[0].id]); });
      keep(); totals();
      next(rows, at + 10, renewed);
    }, function (x, why) {
      var r = x.responseJSON;
      if (x.status === 419 && !renewed) return renew(rows, at);
      if (x.status === 401 || why === 'parsererror') return failed('Not saved. You are signed out. Sign in again in another tab, then press Try again here. What you typed is kept.');
      if (r && r.message) return failed(r.message);
      failed(x.status ? 'Not saved. Something went wrong. What you typed is kept, please try again.' : 'Not saved. Check your connection. What you typed is kept on this device.', true);
    });
  }
  // Signed in again since this page was opened: take the new session's key and go on.
  function renew(rows, at) {
    jQuery.ajax({ url: location.href, dataType: 'html', timeout: 30000 }).always(function (html, how) {
      var m = how === 'success' && /id="crTop"[^>]*data-token="([0-9a-f]{16,})"/.exec(html);
      if (!m) return failed('Not saved. You are signed out. Sign in again in another tab, then press Try again here. What you typed is kept.');
      token = m[1]; next(rows, at, true);
    });
  }
  function answer(card, sent, r) {
    for (var k in sent) {
      var f = card.f[k];
      if (!r) continue;
      if (k in r.saved) {
        f.was = clean(r.saved[k]); f.now = null; f.tried = []; f.refused = null; f.hold = f.clear = false; card.ok = true;
        if (clean(f.i.value) === sent[k][1] && f.was !== sent[k][1]) { // 07 is kept as 7; newer typing stays
          var at = f.i === document.activeElement ? f.i.selectionStart : null;
          f.i.value = r.saved[k]; grow(f.i);
          if (at !== null) f.i.setSelectionRange(at, at);
        }
        if (f.i !== document.activeElement || !dirty(f)) problem(f, '');
      } else if (k in r.changed) { f.tried = []; other(f, r.changed[k]); }
      else if (k in r.wrong) { f.refused = sent[k][1]; f.tried = []; if (clean(f.i.value) === sent[k][1]) problem(f, r.wrong[k]); }
    }
    card.going = false;
    paint(card);
  }
  function done() {
    sending = false;
    note = null;
    if (quiet) { // nothing jumps while somebody is typing
      kept.hidden = kept.hidden || !fields.some(function (f) { return f.hold; });
      if (fields.some(ready)) soon(800);
      keep(); totals(); cards.forEach(paint); return status();
    }
    var left = cards.filter(changed).length, bad = cards.filter(wrong);
    if (bad.length) {
      note = { check: true, text: 'Saved, except ' + bad.slice(0, 3).map(function (c) { return c.name; }).join(', ') + (bad.length > 3 ? ' and ' + (bad.length - 3) + ' more' : '') + '. Please check the boxes in red.' };
      var f = bad[0].el.querySelector('[aria-invalid=true]');
      if (f) f.scrollIntoView({ block: 'center' });
    } else if (!left) { note = { text: 'Everything is saved.' }; kept.hidden = true; if ($('crFilled')) $('crFilled').textContent = ''; }
    if (fields.some(ready)) soon(800); // typed while it was being saved
    keep(); totals(); cards.forEach(paint); status();
  }
  // $again: the connection, so it is tried again by itself.
  function failed(text, again) {
    sending = false; note = { bad: true, text: text }; keep(); totals(); cards.forEach(paint); status();
    clearTimeout(retry);
    if (again) retry = setTimeout(self, 15000);
  }
  window.addEventListener('online', function () { if (note && note.bad) self(); });
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden' && auto) self(); }); // another app, or the phone is put away
  go.addEventListener('click', function () { if (note && note.bad && !cards.some(changed)) { note = null; return status(); } save(); });

  // Leaving right after typing: the last words go along without waiting for an answer. They stay on this device too, in case they do not arrive.
  function last() {
    if (sending || (note && note.bad) || !navigator.sendBeacon || fields.some(function (f) { return dirty(f) && !ready(f); })) return false;
    var rows = {}, any = false;
    fields.forEach(function (f) { if (!dirty(f)) return; var v = clean(f.i.value); (rows[f.card.id] = rows[f.card.id] || {})[f.col] = [f.was, v, f.tried || []]; f.tried = (f.tried || []).concat(v); any = true; });
    if (!any) return true;
    keep();
    return navigator.sendBeacon('class-remarks.php', new URLSearchParams({ 'class': D['class'], when: D.when, me: D.me, rows: JSON.stringify(rows), csrf_token: token }));
  }
  window.addEventListener('beforeunload', function (e) { if (timer) keep(); if (last()) return; if (sending || cards.some(changed)) { e.preventDefault(); e.returnValue = ''; } });
  window.addEventListener('pagehide', keep);
  if ($('crClass')) $('crClass').addEventListener('change', function () { var s = this; location.href = 'class-remarks.php?class=' + s.value; setTimeout(function () { s.value = D['class']; }, 0); });

  restore();
  fields.forEach(function (f) { grow(f.i); });
  cards.forEach(paint); totals(); status();
  if (D.todo) filter('todo', true);
});
</script>
HTML;
    }
}
