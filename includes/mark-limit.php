<?php
/**
 * A mark can't be higher than its assessment's maximum (Assessments > Assessment Types).
 * Only NEW entries are checked: marks saved before stay as they are, on the marks pages
 * they are only outlined in red so the school can correct them.
 */

require_once __DIR__ . '/mark-absent.php';
require_once __DIR__ . '/mark-grid.php';

if (!function_exists('mark_max')) {
    /** The most this assessment can give, or null when no maximum is set. $type is its assessment_types row. */
    function mark_max($type): ?float
    {
        $m = is_array($type) ? ($type['marks'] ?? null) : null;
        return is_numeric($m) && (float) $m > 0 ? (float) $m : null;
    }

    /** 10.00 -> "10", 12.50 -> "12.5" */
    function mark_num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }

    /**
     * Why this mark can't be saved, or null when it is fine. $before is the mark already
     * saved there (null when none): saving the same number again changes nothing, so it is allowed.
     */
    function mark_too_high($type, $mark, $before = null): ?string
    {
        $max = mark_max($type);
        if ($max === null || round((float) $mark, 2) <= $max) {
            return null;
        }
        if ($before !== null && $before !== false && is_numeric($before) && round((float) $before, 2) === round((float) $mark, 2)) {
            return null;
        }
        $n = mark_num($max);
        return trim((string) ($type['assessment_type'] ?? '')) . " is out of $n. Enter $n or less. Not saved.";
    }

    /** The mark as posted, with a comma for the decimals (7,5) read as a point. */
    function mark_posted($v): string
    {
        return is_scalar($v) ? str_replace(',', '.', trim((string) $v)) : '';
    }

    /** Shown in place of the boxes for a class without assessment types; null when it has some. $office: this person can set them. */
    function mark_no_types(PDO $pdo, $classId, bool $office): ?string
    {
        $st = $pdo->prepare('SELECT 1 FROM assessment_types WHERE class_id = ? LIMIT 1');
        $st->execute([(int) $classId]);
        if ($st->fetchColumn()) {
            return null;
        }
        return "<div class='alert alert-info'>The C.A.s and exam of this class are not set yet, so no marks can be typed. "
            . ($office ? "Set them in <a href='assessment-types.php'>Assessment Types</a>." : 'Ask the school office to set them (Assessments &gt; Assessment Types).') . '</div>';
    }

    /** " /10" after the column's name. */
    function mark_max_html($type): string
    {
        $max = mark_max($type);
        return $max === null ? '' : ' <small class="text-muted">/' . mark_num($max) . '</small>';
    }

    /**
     * Attributes for the mark's box: what it is for ($who is the pupil, or the subject on a pupil's page),
     * the maximum, and a flag when the saved mark is above it.
     */
    function mark_input_attrs($type, $value, $who = ''): string
    {
        $max = mark_max($type);
        $label = trim(trim((string) $who) . ', ' . trim((string) ($type['assessment_type'] ?? '')), ', ') . ($max === null ? '' : ' out of ' . mark_num($max));
        $all = " inputmode='decimal' enterkeyhint='next' autocomplete='off' aria-label='" . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . "'";
        if ($max === null) {
            return $all;
        }
        $n = mark_num($max);
        return $all . " data-max='$n'" . (is_numeric($value) && round((float) $value, 2) > $max ? " data-over='1' title='Above the maximum of $n. Please check this mark.'" : '');
    }

    /**
     * A past term lists a pupil who has since moved class only because of the marks they hold there.
     * True when this box is the last of them: without it no page would offer the pupil again.
     */
    function mark_is_only_link(PDO $pdo, int $studentId, int $subjectId, int $assessmentId, string $session, int $term): bool
    {
        require_once __DIR__ . '/result-class.php';
        if (!result_is_past_term($pdo, $session, $term)) {
            return false;
        }
        $st = $pdo->prepare('SELECT 1 FROM subjects sb INNER JOIN students s ON (s.class_id = sb.class_id OR s.`2ndClass_id` = sb.class_id)
                              WHERE sb.id = ? AND s.id = ? LIMIT 1');
        $st->execute([$subjectId, $studentId]);
        if ($st->fetchColumn()) {
            return false;
        }
        $st = $pdo->prepare('SELECT 1 FROM assessment_marks m
                              INNER JOIN subjects sm ON sm.id = m.subject_id
                              INNER JOIN subjects sb ON sb.class_id = sm.class_id
                              WHERE sb.id = ? AND m.student_id = ? AND m.session = ? AND m.term = ?
                                AND NOT (m.subject_id = ? AND m.assessment_id = ?) LIMIT 1');
        $st->execute([$subjectId, $studentId, $session, $term, $subjectId, $assessmentId]);
        return !$st->fetchColumn();
    }

    /**
     * Empty a box: remove the mark typed for one pupil, subject and assessment in one term.
     * Only when the page asked for it (clear=1, sent after the teacher confirms) and the caller has
     * checked who may change these marks. The old value is written to the activity log.
     * Returns null when this is not a request to clear, else the answer for the page.
     */
    function mark_clear(PDO $pdo, string $portal, $userId, $userName, $studentId, $subjectId, $assessmentId, $session, $term): ?array
    {
        if (($_POST['clear'] ?? '') !== '1' || !is_string($_POST['marks'] ?? null) || trim($_POST['marks']) !== '') {
            return null;
        }
        $key = [(int) $studentId, (int) $subjectId, (int) $assessmentId, (string) $session, (int) $term];
        $where = 'student_id = ? AND subject_id = ? AND assessment_id = ? AND session = ? AND term = ?';
        $pdo->beginTransaction();
        try {
            // Every copy of this one box (old versions could save a second one), so no older mark shows up again.
            $st = $pdo->prepare("SELECT id, mark FROM assessment_marks WHERE $where ORDER BY id FOR UPDATE");
            $st->execute($key);
            $old = $st->fetchAll(PDO::FETCH_KEY_PAIR);
            if ($old && mark_is_only_link($pdo, ...$key)) {
                $pdo->rollBack();
                return ['success' => false, 'message' => "This is the pupil's only mark in this class for that term, so removing it would take the pupil off this list. Type the correct mark instead."];
            }
            $del = $pdo->prepare('DELETE FROM assessment_marks WHERE id = ?');
            foreach (array_keys($old) as $id) {
                $del->execute([$id]);
            }
            $absent = absent_lift($pdo, ...$key); // an ABS in this box goes too
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('mark_clear: ' . $e->getMessage());
            return ['success' => false, 'message' => 'The mark could not be removed. Please try again.'];
        }
        if (!$old && !$absent) {
            return ['success' => false, 'gone' => true, 'message' => 'There is no mark here to remove.'];
        }
        if (function_exists('activity_log')) {
            activity_log($pdo, $portal, (int) $userId, (string) $userName, 'Mark removed', 'assessments/' . basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')),
                vsprintf('Pupil #%d, subject #%d, assessment #%d, %s term %d: was ', $key) . ($old ? implode(', ', $old) : 'ABS'));
        }
        require_once __DIR__ . '/result-lock.php';
        result_lock_log($pdo, $portal, $userId, $userName, $studentId, $subjectId, $assessmentId, $session, $term, $old ? reset($old) : 'ABS', null);
        return ['success' => true, 'message' => $old ? 'Mark removed.' : 'ABS removed.'];
    }

    /**
     * One save at a time for one box, in the order the marks were typed. Two saves of a new mark can
     * reach the server together (a slow connection, two computers): without this both would add a row.
     * A save that arrives late, after a newer one for the same box, is refused: returns the answer for
     * the page, else null. Pages opened before this existed send no "seq" and are only queued.
     */
    function mark_turn(PDO $pdo, $studentId, $subjectId, $assessmentId, $session, $term): ?array
    {
        $box = md5(implode('|', [(int) $studentId, (int) $subjectId, (int) $assessmentId, rtrim((string) $session), (int) $term]));
        $lock = 'mark_' . substr(md5((string) $pdo->query('SELECT DATABASE()')->fetchColumn()), 0, 8) . '_' . $box;
        try {
            $st = $pdo->prepare('SELECT GET_LOCK(?, 10)');
            $st->execute([$lock]);
            $got = (int) $st->fetchColumn();
            $st->closeCursor();
        } catch (PDOException $e) {
            error_log('mark_turn: ' . $e->getMessage());
            $got = 1; // no locks on this server: save as before
        }
        if ($got !== 1) {
            return ['success' => false, 'busy' => true, 'message' => 'The server is busy. Not saved yet.'];
        }
        register_shutdown_function(static function () use ($pdo, $lock) {
            try {
                $pdo->prepare('DO RELEASE_LOCK(?)')->execute([$lock]);
            } catch (Throwable $e) {
                // the lock also ends with the connection
            }
        });
        $seq = $_POST['seq'] ?? '';
        if (is_string($seq) && ctype_digit($seq) && strlen($seq) < 17) {
            $seen = is_array($_SESSION['mark_seq'] ?? null) ? $_SESSION['mark_seq'] : [];
            if ((int) $seq < (int) ($seen[$box] ?? 0)) {
                return ['success' => false, 'stale' => (int) $seen[$box], 'message' => 'A newer mark was already saved here.'];
            }
            unset($seen[$box]);
            $seen[$box] = (int) $seq;
            $_SESSION['mark_seq'] = array_slice($seen, -300, null, true);
        }
        $absent = absent_here($pdo, $studentId, $subjectId, $assessmentId, $session, $term);
        // A mark must not replace what somebody else saved since the page was opened (before = what the page shows).
        if (is_string($_POST['before'] ?? null)) {
            $st = $pdo->prepare('SELECT mark FROM assessment_marks WHERE student_id = ? AND subject_id = ? AND assessment_id = ? AND session = ? AND term = ? ORDER BY id LIMIT 1');
            $st->execute([(int) $studentId, (int) $subjectId, (int) $assessmentId, (string) $session, (int) $term]);
            $cur = $st->fetchColumn();
            $cur = $cur === false && $absent ? 'ABS' : $cur;
            $norm = static fn($v) => is_numeric($v) ? (string) round((float) $v, 2) : (strcasecmp(trim((string) $v), 'ABS') === 0 ? 'ABS' : '');
            $known = array_map($norm, explode('|', $_POST['before'] . '|' . (is_string($_POST['marks'] ?? null) ? $_POST['marks'] : '')));
            if (!in_array($norm($cur), $known, true)) {
                $now = $cur === false ? '' : ($cur === 'ABS' ? 'ABS' : mark_num((float) $cur));
                return ['success' => false, 'changed' => $now, 'message' => 'Somebody else ' . ($now === '' ? 'removed this mark' : ($now === 'ABS' ? 'marked this pupil absent (ABS)' : "changed this mark to $now")) . ' meanwhile. Yours was not saved: type it again if it is the right one.'];
            }
        } elseif ($absent && !(is_string($_POST['marks'] ?? null) && strcasecmp(trim($_POST['marks']), 'ABS') === 0)) {
            // A page opened before ABS existed cannot show it, so the person does not know of it.
            $st = $pdo->prepare('SELECT 1 FROM assessment_marks WHERE student_id = ? AND subject_id = ? AND assessment_id = ? AND session = ? AND term = ? LIMIT 1');
            $st->execute(absent_key($studentId, $subjectId, $assessmentId, $session, $term));
            if (!$st->fetchColumn()) {
                return ['success' => false, 'changed' => 'ABS', 'message' => 'Somebody else marked this pupil absent (ABS) meanwhile. Yours was not saved: type it again if it is the right one.'];
            }
        }
        return null;
    }

    /**
     * The past term picked for a marks page, from the form or the page's address: [session, term, term's name].
     * Null when none was picked: the page then shows the current term.
     */
    function marks_past_term(): ?array
    {
        $in = $_POST + $_GET;
        $names = ['1' => 'First Term', '2' => 'Second Term', '3' => 'Third Term'];
        $session = $in['session'] ?? null;
        $term = $in['term'] ?? null;
        return is_string($session) && trim($session) !== '' && is_string($term) && isset($names[$term]) ? [$session, $term, $names[$term]] : null;
    }

    /**
     * For the teacher's subject list: how far each subject is this term, e.g. "C.A 2: 28 of 32", for the
     * latest assessment with marks. $subjects are rows with id and class_id; returns [subject id => text].
     */
    function marks_progress(PDO $pdo, array $subjects, $session, $term): array
    {
        $out = [];
        if (!$subjects) {
            return $out;
        }
        $ids = array_values(array_unique(array_map('intval', array_column($subjects, 'id'))));
        $classes = array_values(array_unique(array_map('intval', array_column($subjects, 'class_id'))));
        $in = static fn(array $a) => implode(',', $a); // whole numbers only
        try {
            $size = $pdo->query('SELECT c.id, COUNT(s.id) FROM classes c LEFT JOIN students s ON s.status = 1 AND (s.class_id = c.id OR s.`2ndClass_id` = c.id)
                                  WHERE c.id IN (' . $in($classes) . ') GROUP BY c.id')->fetchAll(PDO::FETCH_KEY_PAIR);
            $types = [];
            foreach ($pdo->query('SELECT assessment_id, class_id, assessment_type FROM assessment_types WHERE class_id IN (' . $in($classes) . ") ORDER BY (TRIM(assessment_type) = 'Exams') DESC, assessment_id DESC") as $t) { // the exam is the last one
                $types[(int) $t['class_id']][(int) $t['assessment_id']] = trim((string) $t['assessment_type']);
            }
            $st = $pdo->prepare('SELECT m.subject_id, m.assessment_id, COUNT(DISTINCT m.student_id) AS n
                                   FROM assessment_marks m
                                  INNER JOIN subjects sb ON sb.id = m.subject_id
                                  INNER JOIN students s ON s.id = m.student_id AND s.status = 1 AND (s.class_id = sb.class_id OR s.`2ndClass_id` = sb.class_id)
                                  WHERE m.session = ? AND m.term = ? AND m.subject_id IN (' . $in($ids) . ')
                                  GROUP BY m.subject_id, m.assessment_id');
            $st->execute([(string) $session, (int) $term]);
            $done = [];
            foreach ($st as $r) {
                $done[(int) $r['subject_id']][(int) $r['assessment_id']] = (int) $r['n'];
            }
            foreach (absent_counts($pdo, $ids, $session, $term) as $r) { // ABS is an answer too
                $done[(int) $r['subject_id']][(int) $r['assessment_id']] = ($done[(int) $r['subject_id']][(int) $r['assessment_id']] ?? 0) + (int) $r['n'];
            }
        } catch (PDOException $e) {
            error_log('marks_progress: ' . $e->getMessage());
            return $out;
        }
        foreach ($subjects as $s) {
            $id = (int) $s['id'];
            $class = (int) $s['class_id'];
            $out[$id] = 'No marks yet';
            foreach ($types[$class] ?? [] as $aid => $name) {
                if (!empty($done[$id][$aid])) {
                    $out[$id] = $name . ': ' . $done[$id][$aid] . ' of ' . (int) ($size[$class] ?? 0);
                    break;
                }
            }
        }
        return $out;
    }

    /** The pupils before and after this one in a class list (by name, as the lists show it): [previous, next], each null or [id, name]. */
    function marks_neighbours(PDO $pdo, $classId, $studentId): array
    {
        $st = $pdo->prepare("SELECT id, TRIM(CONCAT(firstName, ' ', lastName)) AS name FROM students
                              WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?) ORDER BY firstName, lastName, id");
        $st->execute([(int) $classId, (int) $classId]);
        $all = $st->fetchAll(PDO::FETCH_NUM);
        $at = array_search((int) $studentId, array_map('intval', array_column($all, 0)), true);
        return $at === false ? [null, null] : [$all[$at - 1] ?? null, $all[$at + 1] ?? null];
    }

    /** Previous and Next in class. $args are the other parts of the page's address. */
    function marks_neighbour_links(PDO $pdo, $classId, $studentId, string $page, array $args = []): string
    {
        $out = '';
        foreach (array_combine(['Previous', 'Next'], marks_neighbours($pdo, $classId, $studentId)) as $word => $s) {
            if ($s) {
                $href = $page . '?' . http_build_query(['student' => (int) $s[0]] + $args);
                $icon = '<span class="fe fe-chevron-' . ($word === 'Next' ? 'right' : 'left') . '" aria-hidden="true"></span>';
                $text = '<span>' . $word . '<small>' . htmlspecialchars((string) $s[1], ENT_QUOTES, 'UTF-8') . '</small></span>';
                $out .= '<a class="btn btn-secondary mark-' . strtolower($word) . '" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" title="' . $word . ' in class">'
                    . ($word === 'Next' ? $text . $icon : $icon . $text) . '</a>';
            }
        }
        return $out === '' ? '' : '<nav class="mark-near no-print" aria-label="Pupils in this class">' . $out . '</nav>';
    }

    /**
     * A pupils list that keeps its page, search and class when the user comes back to it in the same tab,
     * with a "Class" choice above it. $classCol is the place of the Class column, counted from 0.
     */
    function marks_list_script(int $classCol): string
    {
        return "<script>var LIST_CLASS_COL = $classCol;</script>" . <<<'HTML'

  <script>
    (function () {
      var list = $('#dataTable-1').DataTable({
        autoWidth: true,
        lengthMenu: [[16, 32, 64, -1], [16, 32, 64, "All"]],
        stateSave: true,
        stateDuration: -1, // this tab only
        // another class picked on the page before: start its list fresh
        stateSaveParams: function (_, d) { d.cls = new URLSearchParams(location.search).get('class_id') || ''; },
        stateLoadParams: function (_, d) { var c = new URLSearchParams(location.search).get('class_id'); if (c && c !== d.cls) return false; }
      });
      if (list.page.info().serverSide) return; // a long list: ui/rinda.js has its "All classes"
      var col = list.column(LIST_CLASS_COL), was = col.search(), names = {}, box = document.createElement('div'), pick, found = false;
      // A pupil in two classes reads "Basic 4 / Islamiyya 2".
      function rx(v) { return '(^|/)\\s*' + $.fn.dataTable.util.escapeRegex(v) + '\\s*(/|$)'; }
      col.nodes().each(function (td) { td.textContent.split(' / ').forEach(function (c) { c = c.replace(/\s+/g, ' ').trim(); if (c) names[c] = 1; }); });
      names = Object.keys(names).sort(function (a, b) { return a.localeCompare(b, undefined, { numeric: true }); });
      if (names.length > 1) {
        box.className = 'filters';
        box.innerHTML = '<div><label for="listClass">Class</label><select id="listClass" class="custom-select"><option value="">All classes</option></select></div>';
        pick = box.querySelector('select');
        names.forEach(function (c) { var o = document.createElement('option'); o.value = o.textContent = c; if (was && rx(c) === was) o.selected = found = true; pick.appendChild(o); });
        list.table().container().insertAdjacentElement('beforebegin', box);
        pick.addEventListener('change', function () { col.search(pick.value ? rx(pick.value) : '', true, false).draw(); });
      }
      if (was && !found) col.search('').draw(); // the class picked before is not in this list
    })();
  </script>
HTML;
    }

    /** On a pupil's report card details: the empty ones as one line, on the screen only (paper keeps every line). */
    function marks_empty_details_script(): string
    {
        return <<<'HTML'
  <script>
    (function () {
      var n = 0, last;
      [].forEach.call(document.querySelectorAll('#studentInfoWindow .row > p.text-muted + p'), function (p) {
        if (p.textContent.trim() === ': Nil') { p.parentNode.classList.add('detail-empty'); n++; }
        last = p.closest('.row.mb-4') || last;
      });
      if (n && last) last.insertAdjacentHTML('afterend', '<p class="no-print text-muted">' + n + (n === 1 ? ' detail' : ' details') + ' not filled in.</p>');
    })();
  </script>
HTML;
    }

    /**
     * Once per marks page. A changed box saves itself when the teacher leaves it or presses Enter, through its own
     * form, so the browser's checks, the question for an emptied box and save-marks.php all still apply.
     */
    function mark_limit_script(): string
    {
        return <<<'HTML'
  <style>
    .mark-line { display: inline-flex; align-items: center; gap: .25rem; }
    .mark-in { position: relative; display: inline-block; }
    .add_marks_form .mark-abs { display: inline-flex; align-items: center; justify-content: center; margin: 0; min-width: 2.75rem; min-height: 2.25rem; padding: 0 .375rem; border: 1px solid var(--border); border-radius: var(--r-sm); background: transparent; color: var(--text-2); font-size: .75rem; font-weight: 600; }
    .add_marks_form .mark-abs:hover { border-color: var(--text-2); color: var(--text); }
    .add_marks_form .mark-abs[aria-pressed="true"] { background: var(--text); border-color: var(--text); color: var(--surface); }
    .add_marks_form.is-abs input.form-control { font-weight: 700; }
    .add_marks_form.is-gap input.form-control { border: 1px dashed var(--warn); background: var(--warn-bg); }
    .add_marks_form.is-gap input.form-control::placeholder { color: var(--warn-text); font-size: .6875rem; opacity: 1; }
    th.mark-sum, td.mark-sum { text-align: center; min-width: 5rem; }
    td.mark-sum { vertical-align: middle; line-height: 1.2; font-variant-numeric: tabular-nums; }
    td.mark-sum small { display: block; color: var(--text-2); }
    .mark-how { display: none; }
    @media (max-width: 767.98px) { .add_marks_form .mark-abs { min-height: 44px; } .add_marks_form .form-control { min-height: 44px; } }
    @media screen and (max-width: 767.98px) {
      /* the choice of assessment and how many are saved stay in view */
      .mark-top { position: sticky; top: var(--top-h); z-index: 8; align-items: center; flex-wrap: nowrap; margin: 0 -.25rem .5rem; padding: .375rem .25rem; background: var(--surface); }
      .mark-top .mark-pick { flex: 1 1 0; min-width: 0; font-size: 0; }
      .mark-top .mark-pick .custom-select { margin: 0; }
      .mark-top .mark-count { flex: 0 1 auto; max-width: 50%; }
      .mark-top .mark-count strong { margin: 0; }
      .mark-top .mark-count span { display: none; }
      .mark-how { display: block; margin: 0 0 .5rem; font-size: .875rem; color: var(--text-2); }
    }
  </style>
  <script>
    (function () {
      var FORM = '.add_marks_form', ONCE = 2, all = [].slice, boxes = new Map(), line = [], going = 0, seq = 0, timer = 0, asking = false, token = '';
      var wrap = document.querySelector('.marks-table-wrap, .marks-wrap'), first = wrap && wrap.querySelector(FORM);
      if (!first) return;
      var table = first.closest('table'), kind = /subject/i.test(table.rows[0].cells[0].textContent) ? 'subject' : 'pupil';

      /* ---- one box ---- */
      function box(e) { return e.target && e.target.matches && e.target.matches(FORM + ' input[name="marks"]') ? e.target : null; }
      // Text boxes, so that 7,5 is read as 7.5 on every phone and computer.
      function plain(v) { v = String(v).trim().replace(',', '.'); return /^a(bs(ent)?)?$/i.test(v) ? 'ABS' : v; }
      function right(v) { return v === '' || v === 'ABS' || /^(\d+\.?\d*|\.\d+)$/.test(v); }
      function num(v) { v = plain(v); return v === '' || v === 'ABS' ? v : right(v) ? Math.round(parseFloat(v) * 100) / 100 : NaN; }
      // was: the mark on the server; aim: the last mark sent; next: waiting to be sent; now: on its way;
      // unsure: no answer came back, so the server may or may not have it.
      function get(f) {
        var s = boxes.get(f);
        if (!s) {
          var i = f.querySelector('input[name="marks"]');
          s = { f: f, i: i, b: f.querySelector('button[type="submit"]'), was: i.defaultValue, aim: i.defaultValue, next: null, now: null, unsure: false, bad: '', again: false, ok: false };
          boxes.set(f, s);
        }
        return s;
      }
      function moving(s) { return !!(s.next || s.now); }
      function changed(s) { return num(s.i.value) !== num(moving(s) ? s.aim : s.was) || (s.unsure && !moving(s)); }
      function state(s) { return s.bad ? 'bad' : changed(s) ? 'edit' : moving(s) ? 'wait' : s.ok ? 'done' : ''; }
      function name(s) { return s.i.getAttribute('aria-label') || 'This box'; }
      var SAY = { bad: 'Not saved', edit: 'Not saved yet', wait: 'Saving', done: 'Saved' };

      // A mark saved above the maximum before the limit existed may be saved again as it is.
      function limit(s) {
        var i = s.i;
        if (!i.dataset.max) return;
        if (num(i.value) > parseFloat(i.dataset.max)) i.setAttribute('data-over', '1');
        else { i.removeAttribute('data-over'); i.removeAttribute('title'); }
      }
      // What is wrong with the number in the box, or ''.
      function wrong(s) {
        var v = plain(s.i.value), max = s.i.dataset.max;
        if (/^-/.test(v)) return 'A mark can\'t be below 0.';
        if (!right(v)) return 'Enter a number, like 7 or 7.5.';
        return max && num(v) > parseFloat(max) && !(s.was !== '' && num(v) === num(s.was)) ? 'This is out of ' + max + '. Enter ' + max + ' or less.' : '';
      }
      function put(s, v) { s.over = null; s.i.value = v; s.i.setCustomValidity(''); s.bad = ''; limit(s); }

      /* ---- what the teacher sees ---- */
      var top = document.createElement('div'), bar = document.createElement('div');
      top.className = 'mark-top no-print';
      top.innerHTML = '<label class="mark-pick">Assessment<select class="custom-select"><option value="">All</option></select></label>'
        + '<p class="mark-count"><strong></strong> <span>Marks save by themselves as you go. Enter goes to the next ' + kind + '.</span></p>';
      wrap.parentNode.insertBefore(top, wrap);
      var how = document.createElement('p'); how.className = 'mark-how no-print'; how.textContent = top.querySelector('.mark-count span').textContent; // on a phone above the bar that stays
      wrap.parentNode.insertBefore(how, top);
      bar.className = 'mark-bar no-print'; bar.hidden = true; bar.setAttribute('data-no-busy', '');
      bar.innerHTML = '<p role="status"></p><button type="button" class="btn btn-primary"></button>';
      document.body.appendChild(bar);
      var pick = top.querySelector('select'), count = top.querySelector('strong'), told = bar.querySelector('p'), go = bar.querySelector('button'), col = 1, only = document.createElement('style');
      document.head.appendChild(only);
      function title(n) { var h = table.rows[0].cells[n].cloneNode(true), m = h.querySelector('small'); if (m) m.remove(); return h.textContent.trim(); }
      function column(n) { return all.call(table.tBodies[0].rows).map(function (r) { return r.cells[n] && r.cells[n].querySelector(FORM); }).filter(Boolean); }
      function tally() {
        var list = column(col), n = list.filter(function (f) {
          var s = boxes.get(f);
          return s ? !changed(s) && !moving(s) && !s.bad && s.was !== '' : f.querySelector('input[name="marks"]').defaultValue !== '';
        }).length, t = title(col) + ': ' + n + ' of ' + list.length + ' saved';
        if (count.textContent !== t) count.textContent = t;
      }
      function problems() { var p = []; boxes.forEach(function (s) { if (s.bad) p.push(s); }); return p; }
      function paint(s) {
        var st = state(s), dot = s.f.querySelector('.mark-dot');
        if (st) s.f.setAttribute('data-state', st); else s.f.removeAttribute('data-state');
        if (st && !dot) { dot = document.createElement('span'); dot.className = 'mark-dot'; s.i.insertAdjacentElement('afterend', dot); }
        if (dot) { dot.innerHTML = st ? '<span class="sr-only">' + SAY[st] + '</span>' : ''; dot.title = st ? SAY[st] : ''; }
        s.f.classList.toggle('is-abs', plain(s.i.value) === 'ABS');
        if (s.a) s.a.setAttribute('aria-pressed', plain(s.i.value) === 'ABS' ? 'true' : 'false');
        total(s.i.closest('tr'));
        if (s.b) s.b.textContent = s.again ? 'Retry' : s.i.value.trim() === '' ? 'Remove' : 'Save';
        if (s.bad) s.i.setAttribute('aria-invalid', 'true'); else s.i.removeAttribute('aria-invalid');
        var p = problems(), last = p[p.length - 1], again = p.filter(function (x) { return x.again; }), t;
        bar.hidden = !p.length;
        document.body.classList.toggle('has-mark-bar', !!p.length);
        if (last) {
          t = p.length === 1 ? name(last) + ': ' + last.bad : p.length + ' marks not saved. ' + (again.length ? again[again.length - 1].bad : last.bad).replace(/^Not saved\. /, '');
          if (told.textContent !== t) told.textContent = t;
          go.textContent = again.length > 1 ? 'Save all' : again.length ? 'Retry' : 'Show';
        }
        tally();
      }

      /* ---- total and grade while typing: the same sums as mark_sum() in mark-grid.php, which follow the report card ---- */
      function total(tr) {
        var cell = tr && tr.querySelector('td.mark-sum'), R = total.rules, D, ca = [], exam = null, own = false, absCa = false, absExam = false, sum = 0, t, out, grade = '', note = '';
        if (R === undefined) { var th = table.querySelector('th.mark-sum'); R = total.rules = th ? JSON.parse(th.dataset.rules) : null; }
        if (!cell || !R) return;
        D = cell.rinda || (cell.rinda = JSON.parse(cell.dataset.more || '{}'));
        all.call(tr.querySelectorAll(FORM)).forEach(function (f) {
          var id = +f.querySelector('input[name="assessment_id"]').value, i = f.querySelector('input[name="marks"]'), v = num(i.value), isExam = R.exams.indexOf(id) >= 0;
          if (wrong(get(f))) v = num(i.defaultValue); // not a mark that can be saved: what is saved now
          if (isExam) {
            f.classList.toggle('is-gap', v === ''); i.placeholder = v === '' ? 'No mark' : '';
            if (v === 'ABS') absExam = true; else if (v !== '' && exam === null) { exam = v; own = true; }
          } else if (v === 'ABS') absCa = true;
          else if (v !== '') { ca.push(v); ((D.copies || {})[id] || []).forEach(function (m) { ca.push(m); }); }
        });
        (D.ca || []).forEach(function (m) { ca.push(m); });
        if (D.first != null) exam = D.first; else if (!own && D.other != null) exam = D.other;
        ca.sort(function (a, b) { return b - a; });
        ca.slice(0, R.best).forEach(function (m) { sum += m; });
        if (exam === null && absExam && R.zero) exam = 0;
        if (ca.length || exam !== null || (R.zero && absCa)) {
          t = sum + (exam === null ? 0 : exam);
          if (R.waits && exam === null) note = absExam ? 'Exam absent' : 'No exam';
          else grade = band(t, R.scale);
          out = '<strong' + (note ? ' class="text-muted"' : '') + '></strong><small></small>';
          if (cell.innerHTML === '' || !cell.querySelector('strong')) cell.innerHTML = out;
          cell.querySelector('strong').className = note ? 'text-muted' : '';
          cell.querySelector('strong').textContent = String(Math.round(t * 100) / 100);
          cell.querySelector('small').textContent = note || grade;
        } else cell.textContent = '';
      }
      function band(t, scale) {
        var i;
        for (i = 0; i < scale.length; i++) if (t >= scale[i][0] && t <= scale[i][1]) return scale[i][2];
        for (i = 0; i < scale.length; i++) if (t >= scale[i][0]) return scale[i][2];
        return '';
      }

      /* ---- sending, a few at a time and never two for one box ---- */
      function pump() {
        while (going < ONCE && line.length) send(line.shift());
      }
      function ask(s) { if (!s.now && line.indexOf(s) < 0) line.push(s); pump(); }
      function send(s) {
        var w = s.next, data = {};
        s.next = null; s.now = w; going++;
        all.call(s.f.querySelectorAll('input[type="hidden"]')).forEach(function (h) { data[h.name] = h.value; });
        seq = Math.max(seq + 1, Date.now());
        data.marks = w.v; data.seq = String(seq);
        data.before = [s.was].concat(s.tried || []).join('|'); // what this page knows of, so that a newer mark of somebody else is not written over
        if (w.clear) data.clear = '1';
        if (w.over != null) data.over = w.over; // yes, take that mark away
        if (token) data.csrf_token = token;
        $.ajax({ url: 'save-marks.php', type: 'POST', data: $.param(data), dataType: 'json', timeout: 30000 }).then(function (r) { answer(s, w, r || {}); }, function (x, why) {
          var r = x.responseJSON;
          if (x.status === 419 && !w.renewed) return renew(s, w, r);
          if (x.status === 401) return answer(s, w, { lost: true, signedOut: true });
          if (r && r.success === false && r.message) return answer(s, w, r);
          answer(s, w, { lost: true, signedOut: why === 'parsererror' });
        });
      }
      // Signed in again since this page was opened: read the new session's key and send the mark once more.
      function renew(s, w, r) {
        w.renewed = true;
        $.ajax({ url: location.href, dataType: 'html', timeout: 30000 }).always(function (html, how) {
          var m = how === 'success' && /var t = "([0-9a-f]{16,})"/.exec(html);
          if (!m) return answer(s, w, r || { lost: true });
          token = m[1]; going--;
          s.now = null; s.next = s.next || w;
          ask(s);
        });
      }
      function answer(s, w, r) {
        going--; s.now = null;
        if (r.success || (w.clear && r.gone)) {
          s.was = w.v; s.i.defaultValue = w.v; s.unsure = false; s.tried = []; s.ok = true; s.over = null;
          limit(s);
        } else if (r.stale) { // this computer's clock went back: count on from the server's number
          seq = Math.max(seq, r.stale);
          s.next = s.next || w;
        } else {
          if (r.lost || r.busy) { s.unsure = true; s.tried = (s.tried || []).concat(w.v); }
          if (typeof r.changed === 'string') { // show the mark that is on the server now
            s.was = s.i.defaultValue = r.changed; s.unsure = false; s.tried = []; s.over = null;
            if (!s.next && num(s.i.value) === num(w.v)) put(s, r.changed); // not over what is being typed now
          }
          if (!s.next) { // a newer mark is about to be sent: only its answer counts
            s.aim = s.was;
            s.again = !!(r.lost || r.busy) && !w.clear;
            s.bad = r.signedOut ? 'Not saved. You may be signed out. Sign in again in another tab, then press Retry here.'
              : r.lost ? 'Not saved. Check your connection.' : r.message || 'Not saved. Please try again.';
            if (s.again && !r.signedOut) later();
          }
        }
        if (s.next) ask(s);
        paint(s); pump();
      }
      function later() { clearTimeout(timer); timer = setTimeout(retry, 20000); }
      function retry() { problems().forEach(function (s) { if (s.again && s.i !== document.activeElement) commit(s); }); }
      window.addEventListener('online', retry);

      /* ---- leaving a box ---- */
      // Sends what is in the box through its form. False when it can't be sent as it is.
      function commit(s, enter) {
        s.bad = ''; s.again = false;
        s.bad = wrong(s);
        s.i.setCustomValidity(s.bad);
        if (s.bad) {
          paint(s);
          return false;
        }
        var tidy = plain(s.i.value).replace(/\.$/, '').replace(/^\./, '0.'); // 7,5 -> 7.5
        if (s.i.value !== tidy) s.i.value = tidy;
        if (!changed(s)) { paint(s); return true; }
        if (s.i.value.trim() === '' && !enter) { // never saved as empty without the question below
          s.bad = s.was === 'ABS' ? 'The box is empty but ABS is still saved. Tap Remove to take it away.' : 'The box is empty but its old mark is still saved. Tap Remove to take the mark off.';
          paint(s);
          return true;
        }
        var e;
        try { e = new Event('submit', { bubbles: true, cancelable: true }); } catch (x) { e = document.createEvent('Event'); e.initEvent('submit', true, true); }
        s.f.dispatchEvent(e);
        return true;
      }
      function asked() { setTimeout(function () { asking = false; }, 0); } // once the question window has the cursor
      document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f.matches || !f.matches(FORM)) return;
        e.preventDefault();
        var s = get(f), v = plain(s.i.value), w = { v: v };
        s.bad = wrong(s); s.again = false;
        if (s.bad) return paint(s);
        if (v === '') {
          var had = moving(s) ? s.aim : s.was;
          if (had === '' && !s.unsure) return paint(s);
          // Emptied and saved: ask first, then remove the mark.
          asking = true; // the question takes the cursor out of the box: that is not leaving it
          try { var yes = confirm(had === 'ABS' ? 'Take ABS away? The box will be empty, as if nothing was ever typed.' : 'Remove this mark? The box will be empty, as if no mark was ever typed.', { tellNo: true }); }
          finally { asked(); }
          if (!yes) { put(s, had); return paint(s); }
          w.clear = true;
        }
        if (v === 'ABS') {
          var mark = moving(s) ? s.aim : s.was;
          if (mark === 'ABS' && !s.unsure) return paint(s);
          if (mark !== '' && mark !== 'ABS' && s.over !== mark) { // asked once for one mark, also when it is sent again
            asking = true;
            try { var sure = confirm(name(s) + ' has a mark of ' + mark + '. Take the mark away and put ABS (absent)?', { tellNo: true }); }
            finally { asked(); }
            if (!sure) { put(s, mark); return paint(s); }
            s.over = mark;
          }
          if (s.over != null) w.over = s.over;
        }
        s.next = w; s.aim = v;
        ask(s); paint(s);
      }, true);
      document.addEventListener('focusout', function (e) {
        var i = box(e);
        if (i && !asking) commit(get(i.form));
      });
      document.addEventListener('focusin', function (e) {
        var i = box(e);
        if (!i) return;
        col = i.closest('td').cellIndex; tally();
        i.select();
      });
      document.addEventListener('input', function (e) {
        var i = box(e);
        if (!i) return;
        var s = get(i.form);
        i.setCustomValidity(''); s.bad = ''; s.again = false;
        limit(s); paint(s);
      }, true);

      /* ---- moving about ---- */
      function step(i, by) {
        var td = i.closest('td'), r = td.parentNode, n;
        while ((r = by > 0 ? r.nextElementSibling : r.previousElementSibling)) {
          n = r.cells[td.cellIndex] && r.cells[td.cellIndex].querySelector('input[name="marks"]');
          if (n) { n.focus(); return; }
        }
        if (by > 0) i.blur();
      }
      document.addEventListener('keydown', function (e) {
        var i = box(e), enter = e.key === 'Enter' || e.keyCode === 13;
        if (!i || e.isComposing || e.ctrlKey || e.altKey || e.metaKey) return;
        if (enter) {
          e.preventDefault();
          if (commit(get(i.form), true)) step(i, e.shiftKey ? -1 : 1);
          else i.form.reportValidity();
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          step(i, e.key === 'ArrowDown' ? 1 : -1);
        }
      });

      /* ---- the bar and the assessment choice ---- */
      go.addEventListener('click', function () {
        var p = problems(), again = p.filter(function (s) { return s.again; });
        if (again.length) return again.forEach(function (s) { commit(s); });
        if (!p[0]) return;
        var n = p[0].i.closest('td').cellIndex;
        if (pick.value && +pick.value !== n) { pick.value = ''; show(); }
        p[0].i.scrollIntoView({ block: 'center', inline: 'center' });
        p[0].i.focus();
      });
      for (var n = 1; n < table.rows[0].cells.length; n++) { if (table.rows[0].cells[n].matches('.mark-sum')) continue; var o = document.createElement('option'); o.value = n; o.textContent = title(n); pick.appendChild(o); }
      function show() {
        only.textContent = pick.value ? '@media screen and (max-width:767.98px){.mark-grid tr>:nth-child(n+2):not(:nth-child(' + (+pick.value + 1) + ')):not(.mark-sum){display:none}'
          // the boxes of one test and the total beside each other
          + 'table.mark-grid{width:100%;min-width:0}table.mark-grid tr>*{padding-left:.5rem;padding-right:.5rem;width:auto;min-width:0}table.mark-grid tr>:first-child{width:6.5rem;min-width:6.5rem;max-width:6.5rem;white-space:normal}'
          + 'table.mark-grid .add_marks_form input.form-control{width:4rem!important;min-width:0!important;padding-left:.25rem;padding-right:.25rem}table.mark-grid tr>.mark-sum{white-space:normal;overflow-wrap:break-word}'
          + (/^exams\b/i.test(title(pick.value)) ? '' : '.mark-exam{display:none}') + '}' : '';
        if (pick.value) col = +pick.value;
        tally();
      }
      pick.addEventListener('change', function () { show(); try { localStorage.setItem('marks-column', pick.value ? title(pick.value) : ''); } catch (e) { /* not remembered */ } });
      var kept = null;
      try { kept = localStorage.getItem('marks-column'); } catch (e) { /* not remembered */ }
      all.call(pick.options).forEach(function (o) { if (o.value && o.textContent === kept) pick.value = o.value; });
      // Nothing chosen on this phone yet: the first assessment with empty boxes, so that nobody has to scroll sideways.
      if (kept === null) all.call(pick.options).some(function (o) {
        var open = o.value && column(+o.value).some(function (f) { return f.querySelector('input[name="marks"]').defaultValue === ''; });
        if (open) pick.value = o.value;
        return open;
      });
      table.classList.add('mark-grid');
      if (all.call(table.rows[0].cells).some(function (c) { return /^exams\b/i.test(c.textContent.trim()); })) {
        var hint = document.createElement('p');
        hint.className = 'text-muted small mb-2 mark-exam';
        hint.textContent = 'Leave the exam box empty until the mark is known. Type 0 for a score of 0. Press ABS (or type A) for a pupil who was absent.';
        (table.closest('.table-responsive') || wrap).insertAdjacentElement('beforebegin', hint);
      }

      /* ---- ABS beside every box ---- */
      all.call(table.querySelectorAll(FORM)).forEach(function (f) {
        var s = get(f), line = document.createElement('span'), inside = document.createElement('span'), a = document.createElement('button');
        line.className = 'mark-line'; inside.className = 'mark-in';
        a.type = 'button'; a.className = 'mark-abs'; a.tabIndex = -1; a.textContent = 'ABS'; // on a keyboard: type A in the box
        a.title = 'Absent for this one'; a.setAttribute('aria-label', 'Absent: ' + name(s));
        s.i.parentNode.insertBefore(line, s.i);
        inside.appendChild(s.i); line.appendChild(inside); line.appendChild(a);
        s.a = a;
        a.addEventListener('mousedown', function (e) { e.preventDefault(); }); // the cursor stays, so a half-typed mark is not saved first
        a.addEventListener('click', function () {
          s.i.value = plain(s.i.value) === 'ABS' ? '' : 'ABS';
          s.i.setCustomValidity('');
          var e;
          try { e = new Event('submit', { bubbles: true, cancelable: true }); } catch (x) { e = document.createEvent('Event'); e.initEvent('submit', true, true); }
          f.dispatchEvent(e);
          paint(s);
        });
        s.f.classList.toggle('is-abs', s.was === 'ABS');
        a.setAttribute('aria-pressed', s.was === 'ABS' ? 'true' : 'false');
      });
      all.call(table.tBodies[0].rows).forEach(total);
      all.call(table.querySelectorAll(FORM + ' input[data-over]')).forEach(function (i) { limit(get(i.form)); });
      show();

      window.addEventListener('beforeunload', function (e) {
        var open = false;
        boxes.forEach(function (s) { if (s.bad || moving(s) || changed(s)) open = true; });
        if (open) { e.preventDefault(); e.returnValue = ''; }
      });

      // Opened from Missing marks (?pupil=ID&box=ID): go straight to that box.
      var from = new URLSearchParams(location.search), to = from.get('pupil') && all.call(document.querySelectorAll(FORM)).filter(function (f) {
        return f.elements.student_id && f.elements.assessment_id && f.elements.student_id.value === from.get('pupil') && f.elements.assessment_id.value === from.get('box');
      })[0];
      if (to && pick.value && +pick.value !== to.closest('td').cellIndex) { pick.value = to.closest('td').cellIndex; show(); } // its column was hidden on a phone
      if (to) setTimeout(function () { var i = to.querySelector('input[name="marks"]'); i.scrollIntoView({ block: 'center', inline: 'center' }); i.focus({ preventScroll: true }); }, 300);
    })();
  </script>
HTML;
    }
}
