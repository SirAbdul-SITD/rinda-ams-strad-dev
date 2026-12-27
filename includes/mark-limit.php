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
