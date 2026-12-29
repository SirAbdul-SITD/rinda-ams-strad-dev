<?php
/**
 * Adding an academic year: the checks (also for Settings > Academic Years) and a small window for the pages where a year is
 * chosen (School & Term, Set up your school, Start next term). The window saves through settings/add-year.php.
 */
declare(strict_types=1);

if (!function_exists('year_add')) {
    define('YEAR_TERMS', [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term']);

    /** "2026-2027", "2026 / 27" and "2026/2027" are the same year: "2026/2027". '' when it is not a year of a school. */
    function year_name(string $typed): string
    {
        if (!preg_match('#^\s*(\d{4})\s*[/\-–]\s*(\d{4}|\d{2})\s*$#u', $typed, $m)) {
            return '';
        }
        $next = (int) $m[1] + 1;
        return (int) $m[2] === $next || $m[2] === substr((string) $next, -2) ? "$m[1]/$next" : '';
    }

    /** The year to suggest: the one we are in when it is missing, else the one after the last. */
    function year_suggest(PDO $pdo): string
    {
        $have = array_filter(array_map('year_name', $pdo->query('SELECT session FROM sessions')->fetchAll(PDO::FETCH_COLUMN)));
        $y = (int) date('Y') - (date('n') >= 8 ? 0 : 1);
        while (in_array("$y/" . ($y + 1), $have, true)) {
            $y++;
        }
        return "$y/" . ($y + 1);
    }

    function year_date_ok(string $d): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    }

    /** A saved date in words. Old years may have it written another way (the column is text): then it is shown as it is. */
    function year_day(?string $saved): string
    {
        $d = substr((string) $saved, 0, 10);
        return year_date_ok($d) ? date('j M Y', (int) strtotime($d)) : (string) $saved;
    }

    /** Why these dates cannot belong to a year, or ''. $id: the year they belong to, 0 for a new one. */
    function year_dates_problem(PDO $pdo, string $start, string $end, int $id = 0): string
    {
        if (($start !== '' && !year_date_ok($start)) || ($end !== '' && !year_date_ok($end)) || ($start !== '' && $end !== '' && $end < $start)) {
            return 'Check the start and end dates.';
        }
        if ($start === '' || $end === '') {
            return '';
        }
        $hit = $pdo->prepare("SELECT session, start_date, end_date FROM sessions WHERE id <> ? AND start_date <= ? AND end_date >= ?
            AND start_date LIKE '____-__-__%' AND end_date LIKE '____-__-__%' ORDER BY start_date LIMIT 1"); // old text such as 13/09/2023 cannot be compared
        $hit->execute([$id, $end, $start]);
        $x = $hit->fetch(PDO::FETCH_ASSOC);
        return $x ? "These dates overlap $x[session], which runs from " . year_day($x['start_date']) . ' to ' . year_day($x['end_date']) . '. Change the dates.' : '';
    }

    /** Why these term dates are wrong, or ''. $terms: [1 => ['2026-09-14', '2026-12-18'], ...], empty when not typed. */
    function year_terms_problem(array $terms, string $start, string $end): string
    {
        $before = '';
        foreach (YEAR_TERMS as $t => $label) {
            [$from, $to] = $terms[$t] ?? ['', ''];
            if ($from === '' && $to === '') {
                continue;
            }
            if (!year_date_ok($from) || !year_date_ok($to)) {
                return "$label needs both an opening and a closing date. Or leave both empty.";
            }
            if ($to < $from) {
                return "$label closes before it opens.";
            }
            if ($before !== '' && $from <= $before) {
                return "$label must open after the term before it closes.";
            }
            if (($start !== '' && $from < $start) || ($end !== '' && $to > $end)) {
                return "The dates of $label are outside the academic year.";
            }
            $before = $to;
        }
        return '';
    }

    /** Adds an open year. Returns ['name', 'error']; nothing is saved when error is not ''. */
    function year_add(PDO $pdo, string $typed, string $start, string $end, array $terms = []): array
    {
        $name = year_name($typed);
        if ($name === '') {
            return ['name' => '', 'error' => 'Write the academic year like ' . year_suggest($pdo) . '.'];
        }
        $lock = $pdo->prepare('SELECT GET_LOCK(CONCAT(\'year_\', LEFT(DATABASE(), 50)), 10)'); // two people, or two presses
        $lock->execute();
        $lock->fetchAll();
        try {
            foreach ($pdo->query('SELECT session, status FROM sessions')->fetchAll(PDO::FETCH_ASSOC) as $s) {
                if (year_name((string) $s['session']) === $name) {
                    return ['name' => $name, 'error' => "$name is already there" . ((int) $s['status'] === 1 ? '. Choose it in the list.' : ', but it is closed. Open it under Academic Years.')];
                }
            }
            $error = year_dates_problem($pdo, $start, $end) ?: year_terms_problem($terms, $start, $end);
            if ($error !== '') {
                return ['name' => $name, 'error' => $error];
            }
            $terms = array_filter($terms, static fn($t) => ($t[0] ?? '') !== '');
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO sessions (session, status, start_date, end_date, create_datetime) VALUES (?, 1, ?, ?, NOW())')
                ->execute([$name, $start ?: null, $end ?: null]);
            foreach ($terms as $t => [$from, $to]) {
                $pdo->prepare('INSERT IGNORE INTO academic_terms (session, term_id, start_date, end_date) VALUES (?, ?, ?, ?)')->execute([$name, (int) $t, $from, $to]);
            }
            $pdo->commit();
            return ['name' => $name, 'error' => ''];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('year_add: ' . $e->getMessage());
            return ['name' => $name, 'error' => 'The academic year could not be saved. Please try again.'];
        } finally {
            $pdo->query('SELECT RELEASE_LOCK(CONCAT(\'year_\', LEFT(DATABASE(), 50)))')->fetchAll();
        }
    }

    /**
     * The window and its script, for a settings page. Every link or button to "#addYear" opens it. When a year is added the page
     * ($page: term, setup or next) is told with the event "rinda:year" ({name, terms}); a page that does not handle it (preventDefault) is loaded again.
     */
    function year_window(PDO $pdo, string $csrf, string $page, string $name = ''): string
    {
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $name = $name !== '' ? $name : year_suggest($pdo);
        try {
            $pdo->query('SELECT 1 FROM academic_terms LIMIT 1')->fetchAll();
            $hasTerms = true;
        } catch (PDOException $e) {
            $hasTerms = false; // term dates come with the database update
        }
        $two = static function (string $a, string $b, string $la, string $lb, string $of = '') use ($h): string {
            $one = static fn(string $n, string $l): string => '<div class="form-group col-6"><label for="y_' . $h(preg_replace('/\W+/', '_', $n)) . '">' . $l . '</label><input type="date" class="form-control" id="y_' . $h(preg_replace('/\W+/', '_', $n)) . '" name="' . $h($n) . '"'
                . ($of !== '' ? ' aria-label="' . $h("$of, " . strtolower($l)) . '"' : '') . '></div>';
            return '<div class="form-row">' . $one($a, $la) . $one($b, $lb) . '</div>';
        };
        $terms = '';
        foreach ($hasTerms ? YEAR_TERMS : [] as $t => $label) {
            $terms .= '<p class="font-weight-bold mb-1">' . $label . '</p>' . $two("term_start[$t]", "term_end[$t]", 'Opens', 'Closes', $label);
        }
        return '<div class="modal fade" id="yearModal" tabindex="-1" role="dialog" aria-labelledby="yearModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-scrollable" role="document">'
            . '<form method="post" action="add-year.php" class="modal-content" id="yearForm" data-no-guard><div class="modal-header"><h5 class="modal-title" id="yearModalTitle">Add an academic year</h5>'
            . '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body">'
            . '<input type="hidden" name="csrf_token" value="' . $h($csrf) . '"><input type="hidden" name="page" value="' . $h($page) . '"><div class="alert alert-danger" role="alert" id="yearError" hidden></div>'
            . '<div class="form-group"><label for="yearName">Academic year</label><input class="form-control" id="yearName" name="session" required maxlength="12" autocomplete="off" placeholder="' . $h($name) . '" value="' . $h($name) . '">'
            . '<small class="form-text text-muted">Written like ' . $h($name) . '.</small></div>'
            . $two('start_date', 'end_date', 'Starts <span class="text-muted">(optional)</span>', 'Ends <span class="text-muted">(optional)</span>')
            . ($terms !== '' ? '<details class="more-info"><summary>Dates of the terms (optional)</summary><p class="text-muted small mb-2">You can also type them later under School &amp; Term.</p>' . $terms . '</details>' : '')
            . '</div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-primary" id="yearSave">Add the year</button></div></form></div></div>'
            . <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
  var box = $('#yearModal'), form = document.getElementById('yearForm'), err = document.getElementById('yearError'), btn = document.getElementById('yearSave'), from = null;
  function open() { err.hidden = true; box.modal('show'); }
  $(document).on('click', 'a[href$="#addYear"],button[data-year-add]', function (e) { e.preventDefault(); from = this; open(); });
  box.on('shown.bs.modal', function () { document.getElementById('yearName').focus(); });
  box.on('hidden.bs.modal', function () { if (from && document.contains(from)) from.focus(); });
  if (location.hash === '#addYear') { history.replaceState(null, '', location.pathname + location.search); open(); }
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (btn.disabled) return;
    btn.disabled = true; err.hidden = true;
    function fail(t) { btn.disabled = false; err.textContent = t; err.hidden = false; err.scrollIntoView({block: 'nearest'}); }
    fetch(form.action, {method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json'}})
      .then(function (r) { return r.json(); }).then(function (d) {
        if (!d || !d.ok) { fail(d && d.message || 'It could not be saved. Please try again.'); return; }
        var ev = new CustomEvent('rinda:year', {detail: d, cancelable: true});
        if (document.dispatchEvent(ev)) { location.reload(); return; }
        btn.disabled = false; document.getElementById('yearName').defaultValue = d.next; form.reset(); box.modal('hide');
      }).catch(function () { fail('No answer from the school’s site. Check your internet, then try again.'); });
  });
});
</script>
HTML;
    }
}
