<?php
/**
 * A mark can't be higher than its assessment's maximum (Assessments > Assessment Types).
 * Only NEW entries are checked: marks saved before stay as they are, on the marks pages
 * they are only outlined in red so the school can correct them. Nothing here writes marks.
 */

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

    /** " /10" after the column's name. */
    function mark_max_html($type): string
    {
        $max = mark_max($type);
        return $max === null ? '' : ' <small class="text-muted">/' . mark_num($max) . '</small>';
    }

    /** Attributes for the mark's box: the maximum, and a flag when the saved mark is above it. */
    function mark_input_attrs($type, $value): string
    {
        $max = mark_max($type);
        if ($max === null) {
            return '';
        }
        $n = mark_num($max);
        return " max='$n' data-max='$n'" . (is_numeric($value) && round((float) $value, 2) > $max ? " data-over='1' title='Above the maximum of $n. Please check this mark.'" : '');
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
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('mark_clear: ' . $e->getMessage());
            return ['success' => false, 'message' => 'The mark could not be removed. Please try again.'];
        }
        if (!$old) {
            return ['success' => false, 'message' => 'There is no mark here to remove.'];
        }
        if (function_exists('activity_log')) {
            activity_log($pdo, $portal, (int) $userId, (string) $userName, 'Mark removed', 'assessments/' . basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')),
                vsprintf('Pupil #%d, subject #%d, assessment #%d, %s term %d: was ', $key) . implode(', ', $old));
        }
        return ['success' => true, 'message' => 'Mark removed.'];
    }

    /** Once per marks page: a clear message in the box, and the Save button does not turn green for a refused mark. */
    function mark_limit_script(): string
    {
        return <<<'HTML'
  <style>
    .add_marks_form input[data-over] { border-color: var(--danger, #dc3545) !important; color: var(--danger, #dc3545) !important; }
  </style>
  <script>
    (function () {
      function box(e) { return e.target && e.target.matches && e.target.matches('.add_marks_form input[name="marks"]') ? e.target : null; }
      // A mark saved above the maximum before the limit existed may be saved again as it is.
      function limit(i) {
        if (!i.dataset.max) return;
        if (i.defaultValue !== '' && parseFloat(i.value) === parseFloat(i.defaultValue)) i.removeAttribute('max');
        else i.max = i.dataset.max;
      }
      [].forEach.call(document.querySelectorAll('.add_marks_form input[data-over]'), limit);
      document.addEventListener('invalid', function (e) {
        var i = box(e), b;
        if (!i) return;
        if (i.validity.rangeOverflow) i.setCustomValidity('This is out of ' + i.max + '. Enter ' + i.max + ' or less.');
        b = i.form.querySelector('button[type="submit"]');
        if (b) { b.classList.remove('btn-success'); b.classList.add('btn-secondary'); }
      }, true);
      // Emptied and saved: ask first, then remove the mark.
      document.addEventListener('submit', function (e) {
        var f = e.target, i = f.matches && f.matches('.add_marks_form') ? f.querySelector('input[name="marks"]') : null, c, b;
        if (!i) return;
        if (i.value.trim() !== '') { f.dataset.last = i.value; return; }
        var last = f.dataset.last || i.defaultValue;
        if (last === '') return;
        b = f.querySelector('button[type="submit"]');
        if (!confirm('Remove this mark? The box will be empty, as if no mark was ever typed.')) {
          e.preventDefault(); e.stopImmediatePropagation();
          i.value = last; limit(i);
          if (b) { b.classList.remove('btn-success'); b.classList.add('btn-secondary'); }
          return;
        }
        c = document.createElement('input');
        c.type = 'hidden'; c.name = 'clear'; c.value = '1';
        f.appendChild(c);
        setTimeout(function () { c.remove(); }, 0); // only for this one save
      }, true);
      document.addEventListener('input', function (e) {
        var i = box(e);
        if (!i) return;
        i.setCustomValidity('');
        limit(i);
        if (i.dataset.max && parseFloat(i.value) > parseFloat(i.dataset.max)) i.setAttribute('data-over', '1');
        else { i.removeAttribute('data-over'); i.removeAttribute('title'); }
      }, true);
    })();
  </script>
HTML;
    }
}
