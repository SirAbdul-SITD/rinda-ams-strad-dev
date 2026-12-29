<?php
/**
 * Results of past terms are closed for teachers.
 *
 * In the staff portal the marks, remarks, ratings and report card details of a term before the current one can be looked
 * at but not changed, unless the owner opens it in Settings > Results: for all past terms, or one term and class until a
 * date. The owner and the admins may still change them; they are asked once per term each time they are signed in.
 * Every change of a mark in a past term is written to the activity log, whoever makes it.
 *
 * The attendance register of earlier terms stays open to teachers until the owner closes it there too (attendance_lock_why).
 *
 * Kept in app_settings: past_results = {"all": false, "attendance_closed": false, "open": [{"session", "term", "class", "until", "by"}, ...]}.
 */
require_once __DIR__ . '/result-class.php';
require_once __DIR__ . '/term-grading.php'; // term_order(), term_words()

if (!function_exists('result_lock_why')) {
    /** Is this a term before the current one? A year the school does not have counts as past, so no other spelling gets around the lock. */
    function result_term_past(PDO $pdo, $session, $term): bool
    {
        static $names = [];
        if (!is_scalar($session) || !is_scalar($term)) {
            return true;
        }
        $session = (string) $session;
        if (!array_key_exists($session, $names)) {
            $st = $pdo->prepare('SELECT session FROM sessions WHERE session = ? LIMIT 1');
            $st->execute([$session]);
            $names[$session] = $st->fetchColumn();
        }
        if ($names[$session] === false && !result_is_past_term($pdo, $session, $term)) {
            return false; // the current year is not in the list of years
        }
        return $names[$session] === false || term_order($pdo, $names[$session], $term) < 0;
    }

    /** ['all' => bool, 'attendance_closed' => bool, 'open' => [['session', 'term', 'class' (0 = every class), 'until', 'by'], ...]] */
    function result_lock_settings(PDO $pdo): array
    {
        try {
            $v = json_decode((string) $pdo->query("SELECT value FROM app_settings WHERE name = 'past_results'")->fetchColumn(), true);
        } catch (PDOException $e) {
            $v = null; // no settings yet: closed
        }
        $open = [];
        foreach (is_array($v['open'] ?? null) ? $v['open'] : [] as $o) {
            if (is_array($o) && isset($o['session'], $o['term'], $o['class'], $o['until'])) {
                $open[] = ['session' => (string) $o['session'], 'term' => (int) $o['term'], 'class' => (int) $o['class'], 'until' => (string) $o['until'], 'by' => (string) ($o['by'] ?? '')];
            }
        }
        return ['all' => !empty($v['all']), 'attendance_closed' => !empty($v['attendance_closed']), 'open' => $open];
    }

    /** The terms before the current one that have marks or attendance, newest first, by grading_term_key: ['session', 'term']. */
    function result_earlier_terms(PDO $pdo): array
    {
        $out = [];
        foreach (grading_earlier_terms($pdo) as $t) {
            $out[grading_term_key($t['session'], $t['term'])] = $t;
        }
        try {
            $rows = $pdo->query("SELECT t.session, t.term_id AS term FROM academic_terms t WHERE t.start_date > '1000-01-01'
                AND EXISTS (SELECT 1 FROM attendance a WHERE a.date BETWEEN t.start_date AND t.end_date)")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $rows = []; // no term dates on this database
        }
        foreach ($rows as $t) {
            if (trim((string) $t['session']) !== '' && term_order($pdo, $t['session'], $t['term']) < 0) {
                $out[grading_term_key($t['session'], $t['term'])] ??= ['session' => rtrim((string) $t['session']), 'term' => (int) $t['term']];
            }
        }
        krsort($out, SORT_STRING);
        return $out;
    }

    /** Changes the setting. $change gets the current one and returns the new one; two people saving at once wait for each other. */
    function result_lock_change(PDO $pdo, callable $change): void
    {
        require_once __DIR__ . '/admin-permissions.php';
        admin_perm_ensure($pdo); // the settings table
        $pdo->exec("INSERT IGNORE INTO app_settings (name, value) VALUES ('past_results', '')");
        $pdo->beginTransaction();
        try {
            $pdo->query("SELECT value FROM app_settings WHERE name = 'past_results' FOR UPDATE")->fetchAll();
            $new = $change(result_lock_settings($pdo));
            $new['open'] = array_values(array_filter($new['open'], static fn($o) => $o['until'] >= date('Y-m-d'))); // drops those that are over
            $pdo->prepare("UPDATE app_settings SET value = ? WHERE name = 'past_results'")->execute([json_encode($new, JSON_UNESCAPED_UNICODE)]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Why a teacher may not change results of this term, in words for the page, or null when it is allowed.
     * $classIds: the class of the subject, or the classes the pupil was in that term. One open class is enough.
     */
    function result_lock_why(PDO $pdo, $session, $term, array $classIds): ?string
    {
        if (!result_term_past($pdo, $session, $term)) {
            return null;
        }
        $set = result_lock_settings($pdo);
        if ($set['all']) {
            return null;
        }
        $classIds = array_map('intval', $classIds);
        foreach ($set['open'] as $o) {
            if (grading_term_key($o['session'], $o['term']) === grading_term_key($session, $term) && $o['until'] >= date('Y-m-d') && ($o['class'] === 0 || in_array($o['class'], $classIds, true))) {
                return null;
            }
        }
        return 'Results of ' . term_words(is_scalar($session) ? trim((string) $session) : '', is_scalar($term) ? $term : 0) . ' are closed. You can look at them but not change them. If something is wrong, ask the school owner to open that term for your class.';
    }

    /**
     * Why a teacher may not mark, correct or clear the attendance of this class on this day, or null when it is allowed.
     * Closed only when the owner chose that in Settings > Results, for days before the first day of the current term.
     * Today is never closed: the school may have moved on to the next term a few days early.
     */
    function attendance_lock_why(PDO $pdo, int $classId, string $date): ?string
    {
        if ($date >= date('Y-m-d')) {
            return null;
        }
        $set = result_lock_settings($pdo);
        if (!$set['attendance_closed'] || $set['all']) {
            return null;
        }
        static $terms = null;
        if ($terms === null) {
            try {
                $terms = $pdo->query("SELECT session, term_id, start_date, end_date FROM academic_terms WHERE start_date > '1000-01-01' ORDER BY start_date DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $terms = []; // the dates are not set up on this database
            }
        }
        $start = '';
        $in = null; // the term this day belongs to; a day between two terms belongs to the one before it
        foreach ($terms as $t) {
            $t['session'] = preg_replace('~^\s*(\d{4})\s*[-/]\s*(\d{4})\s*$~', '$1/$2', (string) $t['session']); // one spelling of the year
            if ($start === '' && !result_is_past_term($pdo, $t['session'], $t['term_id'])) {
                $start = (string) $t['start_date'];
            }
            if ($in === null && $t['start_date'] <= $date) {
                $in = $t;
            }
        }
        if ($start > date('Y-m-d')) {
            $start = ''; // by its dates the current term has not begun: only days inside an earlier term are closed
        }
        if ($start === '' ? !$in || $date > $in['end_date'] : $date >= $start) {
            return null; // in the current term, or the dates do not say
        }
        if ($in && result_lock_why($pdo, $in['session'], $in['term_id'], [$classId]) === null) {
            return null; // opened for this class, or not a term before the current one
        }
        return 'The attendance of ' . ($in ? term_words(trim((string) $in['session']), $in['term_id']) : 'earlier terms') . ' is closed. You can look at it but not change it. If something is wrong, ask the school owner to open that term for your class.';
    }

    /** The same for one pupil's report card (remarks, details). */
    function result_lock_pupil(PDO $pdo, $studentId, $session, $term): ?string
    {
        if (!result_term_past($pdo, $session, $term)) {
            return null;
        }
        $st = $pdo->prepare('SELECT * FROM students WHERE id = ?');
        $st->execute([(int) $studentId]);
        $rc = result_term_classes($pdo, ($st->fetch(PDO::FETCH_ASSOC) ?: []) + ['id' => (int) $studentId], $session, $term);
        return result_lock_why($pdo, $session, $term, [(int) $rc['class_id'], (int) $rc['second_id']]);
    }

    /** The same for the marks of one subject. */
    function result_lock_subject(PDO $pdo, $subjectId, $session, $term): ?string
    {
        $st = $pdo->prepare('SELECT class_id FROM subjects WHERE id = ?');
        $st->execute([(int) $subjectId]);
        return result_lock_why($pdo, $session, $term, [(int) $st->fetchColumn()]);
    }

    /** For pages the portals share: closed when the person is signed in to the staff portal. */
    function result_lock_here(PDO $pdo, $classId, $session, $term): ?string
    {
        return ($_SESSION['portal'] ?? '') === 'staff' ? result_lock_why($pdo, $session, $term, [(int) $classId]) : null;
    }

    /** On top of a page that only shows a closed term. */
    function result_lock_note(?string $why): string
    {
        return $why === null ? '' : '<div class="alert alert-info no-print" role="note"><span class="fe fe-lock mr-2" aria-hidden="true"></span>' . htmlspecialchars($why, ENT_QUOTES, 'UTF-8') . '</div>';
    }

    /** A mark as text, where its box would be. */
    function result_lock_mark($mark): string
    {
        return $mark === 'ABS' ? '<strong title="Absent">ABS</strong>' : (is_numeric($mark) ? '<strong>' . rtrim(rtrim(number_format((float) $mark, 2, '.', ''), '0'), '.') . '</strong>' : '<span class="text-muted">&mdash;</span>');
    }

    // ------------------------------------------------------------ the owner and the admins

    /**
     * Before the first change of a past term. The page asks (result_past_script); a request that comes without the
     * answer is not saved. Returns the answer for the page, or null to go on.
     */
    function result_past_wait(PDO $pdo, $session, $term): ?array
    {
        if (!result_term_past($pdo, $session, $term)) {
            return null;
        }
        $key = grading_term_key(is_scalar($session) ? $session : '', is_scalar($term) ? $term : 0);
        if (($_POST['past_ok'] ?? '') === '1') {
            $_SESSION['past_ok'][$key] = true;
        }
        return !empty($_SESSION['past_ok'][$key]) ? null
            : ['success' => false, 'message' => 'Not saved. This is a past term: reload the page, then confirm that you want to change it.'];
    }

    function result_past_question($session, $term): string
    {
        return term_words($session, $term) . ' is a past term. A change here also changes the report cards that parents already have. Do you want to change it?';
    }

    /** Put once at the end of a page whose forms change a term. Nothing for the current term, or when the person has said yes already. */
    function result_past_script(PDO $pdo, $session, $term, string $forms): string
    {
        if (!result_term_past($pdo, $session, $term) || !empty($_SESSION['past_ok'][grading_term_key($session, $term)])) {
            return '';
        }
        $js = static fn(string $s): string => json_encode($s, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
        return '<script>(function () {
  var FORMS = ' . $js($forms) . ', QUESTION = ' . $js(result_past_question($session, $term)) . ', asking = false;
  // On the window, so it is asked before the page\'s own scripts send anything.
  window.addEventListener("submit", function (e) {
    var f = e.target, yes;
    if (!f.matches || !f.matches(FORMS) || f.querySelector("[name=past_ok]")) return;
    if (!asking) {
      asking = true; // the question takes the cursor out of the box, which would send the mark again
      try { yes = confirm(QUESTION, { tellNo: true }); } /* see ui/ask.js: "no" comes here too, it puts the old mark back */
      finally { setTimeout(function () { asking = false; }, 0); }
    }
    if (yes) {
      [].forEach.call(document.querySelectorAll(FORMS), function (x) {
        var i = document.createElement("input");
        i.type = "hidden"; i.name = "past_ok"; i.value = "1"; x.appendChild(i);
      });
      return;
    }
    e.preventDefault(); e.stopImmediatePropagation();
    var m = f.querySelector(".form-control[name=marks]");
    if (yes === false && m) { m.value = m.defaultValue; m.dispatchEvent(new Event("input", { bubbles: true })); }
  }, true);
})();</script>';
    }

    // ------------------------------------------------------------ the activity log

    /** Writes down one changed mark of a past term. $old and $new are null for an empty box, 'ABS' for an absent pupil. Nothing for the current term or when they are the same. */
    function result_lock_log(PDO $pdo, string $portal, $userId, $userName, $studentId, $subjectId, $assessmentId, $session, $term, $old, $new): void
    {
        $portal = $portal === 'staff' ? 'staffs' : $portal; // as the log calls it
        $n = static fn($v): string => is_numeric($v) ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : ($v === 'ABS' ? 'ABS' : 'empty');
        if ($n($old) === $n($new) || !function_exists('activity_log') || !result_term_past($pdo, $session, $term)) {
            return;
        }
        try {
            $st = $pdo->prepare("SELECT TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS pupil, s.admission_no,
                    (SELECT CONCAT(TRIM(b.subject), ' (', TRIM(c.class), ')') FROM subjects b LEFT JOIN classes c ON c.id = b.class_id WHERE b.id = ?) AS subject,
                    (SELECT TRIM(t.assessment_type) FROM assessment_types t WHERE t.assessment_id = ?) AS assessment FROM students s WHERE s.id = ?");
            $st->execute([(int) $subjectId, (int) $assessmentId, (int) $studentId]);
            $r = $st->fetch(PDO::FETCH_ASSOC) ?: [];
            activity_log($pdo, $portal, (int) $userId, (string) $userName, 'Mark of a past term changed', activity_log_page($portal),
                term_words(trim((string) $session), $term) . ': ' . ($r['pupil'] ?? 'pupil #' . (int) $studentId) . ' (' . ($r['admission_no'] ?? '') . '), '
                . ($r['subject'] ?? 'subject #' . (int) $subjectId) . ', ' . ($r['assessment'] ?? 'assessment #' . (int) $assessmentId) . ': ' . $n($old) . ' to ' . $n($new));
        } catch (PDOException $e) {
            error_log('result_lock_log: ' . $e->getMessage()); // the mark is saved all the same
        }
    }
}
