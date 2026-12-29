<?php
// Settings > Start next term: what is left to do before the term is closed, the change itself, and what comes after it.
// Nothing happens by itself: the term changes only when a person presses the button and says yes.
declare(strict_types=1);

$pageTitle  = 'Start next term';
$activePage = 'next-term';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/next-term.php';
require_once __DIR__ . '/../../includes/academic-year.php';

$csrf = (string) $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$flash = $_SESSION['next_term_flash'] ?? null;
unset($_SESSION['next_term_flash']);

$row = $pdo->query('SELECT * FROM general_settings ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
$key = term_change_key($row); // "2026/2027|1", '' when the school has no term yet
$cs = (string) ($row['curr_session'] ?? '');
$ct = (int) ($row['term_id'] ?? 0);
$next = $key === '' ? null : next_term_after($pdo, $cs, $ct);
$last = term_change_last($pdo);
$back = $last && $last['to'] === $key && strcmp((string) $last['from'], $key) < 0 ? explode('|', $last['from']) : null; // the term before, if it was left on this site
$dates = $key === '' ? null : next_term_dates($pdo, $cs, $ct);

// The first weeks of a term show what comes after the change, later on what comes before the next one.
$left = $dates ? next_term_days_to($dates['end']) : null;
$justOpened = ($dates && next_term_days_to($dates['start']) > -28 && $left > NEXT_TERM_NEAR) || ($back && strtotime((string) $last['at']) > time() - 28 * 86400);
$part = in_array($_GET['part'] ?? '', ['close', 'open'], true) ? $_GET['part'] : ($justOpened ? 'open' : 'close');
$typed = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $go = static function (string $type, string $message, string $part, string $at = ''): void {
        if ($message !== '') {
            $_SESSION['next_term_flash'] = ['type' => $type, 'message' => $message];
        }
        header('Location: next-term.php?part=' . $part . ($at !== '' ? '#' . $at : ''));
        exit;
    };
    $in = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    $action = $in('action');
    if (!hash_equals($csrf, $in('csrf_token'))) {
        $go('danger', 'Your session expired. Please try again.', $part);
    }
    if ($action === 'skip' || $action === 'unskip') {
        $list = $in('list');
        $of = strtok($list, '|');
        if (!in_array($of, ['close', 'open'], true) || $list !== "$of|$key") {
            $go('warning', 'The current term has changed in the meantime. Please look again.', $part);
        }
        $steps = $of === 'open' ? next_term_open_steps($pdo, $cs, $ct) : next_term_close_steps($pdo, $cs, $ct, $next, (bool) $is_owner);
        $step = $in('step');
        if (isset($steps[$step])) {
            steps_skip($pdo, $list, $step, $action === 'skip');
        }
        $go('', '', $of, isset($steps[$step]) ? 'step-' . $step : '');
    } elseif ($action === 'dates' && $next) {
        if ($in('for') !== "$next[session]|$next[term]") {
            $go('warning', 'The current term has changed in the meantime. Please look again.', 'close');
        }
        $typed = [$in('start'), $in('end')];
        try {
            $error = next_term_save_dates($pdo, $next, $typed[0], $typed[1]);
        } catch (PDOException $e) {
            error_log('next term dates: ' . $e->getMessage());
            $error = 'The dates could not be saved. Please try again.';
        }
        if ($error === '') {
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Term dates saved', 'settings/next-term.php', term_change_name($next['session'], $next['term']) . ": $typed[0] to $typed[1]");
            $go('success', 'The dates of ' . term_change_name($next['session'], $next['term']) . ' are saved.', 'close', 'step-dates');
        }
        $part = 'close';
    } elseif ($action === 'move' || $action === 'back') {
        // Only the next term or the one before the last change; $from says which term the person saw.
        $from = $in('from');
        if ($from !== $key && $in('to') === $key) { // a second click, or somebody else was first
            $go('info', term_change_name($cs, $ct) . ' is already the current term.', $action === 'back' ? 'close' : 'open');
        }
        $to = $action === 'move' ? ($next ? [$next['session'], $next['term']] : null) : $back;
        if (!$to || $from !== $key || $in('to') !== $to[0] . '|' . $to[1]) {
            $go('warning', 'The current term was changed in the meantime. Nothing was changed now. Please look again.', $part);
        }
        [$type, $message] = term_make_current($pdo, $from, (string) $to[0], (int) $to[1], (int) $user_id, $full_name);
        unset($_SESSION['attention_cache']);
        $go($type, $message, $type === 'danger' || $action === 'back' ? 'close' : 'open');
    } else {
        $go('danger', 'Unknown action.', $part);
    }
}

$here = $key === '' ? '' : term_change_name('', $ct);
$then = $next ? term_change_name('', $next['term']) : 'the next term';
$steps = $key === '' ? [] : ($part === 'open'
    ? steps_mark($pdo, "open|$key", next_term_open_steps($pdo, $cs, $ct))
    : steps_mark($pdo, "close|$key", next_term_close_steps($pdo, $cs, $ct, $next, (bool) $is_owner)));
$nextDates = $next ? next_term_dates($pdo, $next['session'], $next['term']) : null;
$yearOk = false;
if ($next) {
    $st = $pdo->prepare('SELECT 1 FROM sessions WHERE session = ? AND status = 1');
    $st->execute([$next['session']]);
    $yearOk = (bool) $st->fetchColumn();
}
$yearClosed = $next && !$yearOk && in_array($next['session'], $sessions, true); // it is there, so it only has to be opened
$daysReady = term_days_ready($pdo);
$when = !$dates ? 'Its dates are not set.' : ($left > 1 ? 'It ends on ' . next_term_day($dates['end']) . ", in $left days." : ($left >= 0 ? 'It ends ' . ($left ? 'tomorrow' : 'today') . '.' : 'It ended on ' . next_term_day($dates['end']) . '.'));
$open = array_filter($steps, fn($s) => $s['state'] === 'todo');
$daysNow = (int) ($row['days_opened'] ?? 0);

/** One question before the term changes. */
$ask = function (string $id, string $action, string $title, string $toKey, array $changes, array $warn, string $yes) use ($h, $csrf, $key, $cs, $ct): string {
    [$toSession, $toTerm] = explode('|', $toKey);
    $li = fn(array $rows) => implode('', array_map(fn($t) => '<li class="mb-2">' . $h($t) . '</li>', $rows));
    return '<div class="modal fade" id="' . $id . '" tabindex="-1" role="dialog" aria-labelledby="' . $id . 'Title" aria-hidden="true"><div class="modal-dialog modal-dialog-scrollable" role="document">'
        . '<form method="post" class="modal-content" data-once><div class="modal-header"><h5 class="modal-title" id="' . $id . 'Title">' . $h($title) . '</h5>'
        . '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body">'
        . '<div class="term-swap"><span class="text-muted">' . $h(term_change_name($cs, $ct)) . '</span><i class="fe fe-arrow-right" aria-label="to"></i><span>' . $h(term_change_name($toSession, (int) $toTerm)) . '</span></div>'
        . ($warn ? '<div class="alert alert-warning"><strong>Before you go on</strong><ul class="mb-0 pl-3 mt-1">' . $li($warn) . '</ul></div>' : '')
        . '<p class="mb-2"><strong>What changes</strong></p><ul class="pl-3 mb-0">' . $li($changes) . '</ul>'
        . '<input type="hidden" name="csrf_token" value="' . $h($csrf) . '"><input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="from" value="' . $h($key) . '"><input type="hidden" name="to" value="' . $h($toKey) . '">'
        . '</div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Not now</button><button class="btn btn-primary">' . $h($yes) . '</button></div></form></div></div>';
};

$extraHead = steps_css();
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-9">
        <?= dash_header('Start next term', $key === '' ? 'Close a term and open the next one, step by step.' : term_change_name($cs, $ct) . ' is the current term. ' . $when) ?>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($key === ''): ?>
          <section class="block"><div class="empty">
            <span class="empty-ico"><i class="fe fe-calendar" aria-hidden="true"></i></span>
            <h3>Your school has no current term yet</h3>
            <p>Add your academic year, then choose the term you are in now.</p>
            <a class="btn btn-primary" href="<?= $sessions ? 'index.php#term' : '#addYear' ?>"><?= $sessions ? 'Choose the term' : 'Add the academic year' ?></a>
          </div></section>
        <?php else: ?>
        <nav class="chips" aria-label="Parts of this page">
          <a class="chip<?= $part === 'close' ? ' active' : '' ?>" href="next-term.php?part=close"<?= $part === 'close' ? ' aria-current="page"' : '' ?>>Close <?= $h($here) ?></a>
          <a class="chip<?= $part === 'open' ? ' active' : '' ?>" href="next-term.php?part=open"<?= $part === 'open' ? ' aria-current="page"' : '' ?>>Begin <?= $h($here) ?></a>
        </nav>

        <?php if ($part === 'close'): ?>
          <section class="block">
            <header class="block-head"><div><h2>Close <?= $h(term_change_name($cs, $ct)) ?></h2>
              <p>Do them in any order. Press "Not needed" for a step your school does not use.</p></div></header>
            <div class="block-body"><?= steps_meter($steps) ?></div>
            <?= steps_html($steps, "close|$key", $csrf) ?>
          </section>

          <section class="block" id="openNext">
            <header class="block-head"><h2>Open <?= $h($next ? term_change_name($next['session'], $next['term']) : 'the next term') ?></h2></header>
            <?php if (!$next || !$yearOk): ?>
              <div class="block-body"><?php if ($yearClosed): ?>
                <p class="mb-3">The academic year <?= $h($next['session']) ?> is closed. Open it first: press Edit beside it and choose Open.</p>
                <a class="btn btn-primary" href="sessions.php">Academic years</a>
              <?php else: ?>
                <p class="mb-3">Add the academic year <?= $h($next['session'] ?? '') ?> first. Then type the dates of its First Term here.</p>
                <a class="btn btn-primary" href="#addYear">Add the academic year</a>
              <?php endif; ?></div>
            <?php else: $no = count($steps) + 1; $d = $typed ?? [$nextDates['start'] ?? '', $nextDates['end'] ?? '']; ?>
              <ol class="rows steps-list" start="<?= $no ?>">
                <li id="step-dates">
                  <span class="row-ico <?= $nextDates ? 'is-ok' : 'is-warn' ?>" aria-hidden="true"><?= $nextDates ? '<i class="fe fe-check"></i>' : $no ?></span>
                  <div class="row-main">
                    <strong>Dates of <?= $h($then) ?> <span class="badge <?= $nextDates ? 'badge-success">Done' : 'badge-warning">To do' ?></span></strong>
                    <small>Used by attendance, the calendar and report cards.</small>
                    <?php if ($error !== ''): ?><div class="alert alert-danger mt-2 mb-0" role="alert"><?= $h($error) ?></div><?php endif; ?>
                    <form method="post" class="form-row align-items-end mt-2">
                      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="for" value="<?= $h("$next[session]|$next[term]") ?>">
                      <div class="form-group col-12 col-sm-4 mb-2"><label for="start">Opens</label><input type="date" class="form-control" id="start" name="start" required value="<?= $h($d[0]) ?>"></div>
                      <div class="form-group col-12 col-sm-4 mb-2"><label for="end">Closes</label><input type="date" class="form-control" id="end" name="end" required value="<?= $h($d[1]) ?>"></div>
                      <div class="form-group col-12 col-sm-4 mb-2"><button class="btn btn-<?= $nextDates ? 'outline-secondary' : 'primary' ?>" name="action" value="dates">Save dates</button></div>
                    </form>
                  </div>
                </li>
                <li id="step-move">
                  <span class="row-ico is-accent" aria-hidden="true"><?= $no + 1 ?></span>
                  <div class="row-main"><strong>Make <?= $h($then) ?> the current term</strong>
                    <small><?= $open ? $h(next_term_n(count($open), 'step')) . ' above ' . (count($open) === 1 ? 'is' : 'are') . ' still to do. You may go on without ' . (count($open) === 1 ? 'it' : 'them') . '.' : 'Everything above is finished.' ?>
                      You see what changes before anything is saved.</small></div>
                  <div class="steps-act"><button type="button" class="btn btn-primary" data-toggle="modal" data-target="#askMove">Make this the current term</button></div>
                </li>
              </ol>
            <?php endif; ?>
          </section>
          <p class="text-muted">After the change, this page shows what comes next: <?= $ct === 3 ? 'promoting students, class teachers, ' : '' ?>invoices, the timetable, PINs for new students and a notice to parents.</p>
        <?php else: ?>
          <section class="block">
            <header class="block-head"><div><h2>Begin <?= $h(term_change_name($cs, $ct)) ?></h2>
              <p>What a new term needs. Press "Not needed" for a step your school does not use.</p></div></header>
            <div class="block-body"><?= steps_meter($steps) ?></div>
            <?= steps_html($steps, "open|$key", $csrf) ?>
          </section>
          <?php if ($back): $backName = term_change_name($back[0], (int) $back[1]); ?>
            <section class="block" id="goBack">
              <header class="block-head"><h2>Changed too early?</h2></header>
              <div class="block-body">
                <p class="mb-3"><?= $h($backName) ?> was the current term until <?= $h(next_term_day((string) $last['at'])) ?><?= trim((string) ($last['by'] ?? '')) !== '' ? ', when ' . $h($last['by']) . ' changed it' : '' ?>. You can make it the current term again.</p>
                <button type="button" class="btn btn-outline-secondary" data-toggle="modal" data-target="#askBack">Go back to <?= $h($backName) ?></button>
              </div>
            </section>
          <?php endif; ?>
        <?php endif; ?>
        <p class="text-muted">The same setting, with the dates of every term, is under <a href="index.php">School &amp; Term</a>.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php
  if ($key !== '' && $part === 'close' && $next && $yearOk) {
      $warn = [];
      if ($dates && $left > 0) {
          $warn[] = "$here is not over: it ends on " . next_term_day($dates['end']) . '.';
      }
      if ($open) {
          $warn[] = 'Still to do: ' . implode(', ', array_map(fn($s) => lcfirst($s['title']), array_values($open))) . '.';
      }
      if ((!$daysReady || !$dates) && $daysNow > 0) {
          $warn[] = ($daysReady ? "$here has no term dates, so its" : 'Your database is not up to date, so the') . " $daysNow days opened cannot be kept. " . ($daysReady ? 'Add the dates first, under School & Term.' : 'Open Database update under Settings first.');
      }
      if (!$nextDates) {
          $warn[] = "The dates of $then are not set.";
      }
      $changes = ["From now on, marks, attendance, fees and invoices are entered for $then, in every portal.",
          "The marks, invoices and debts of $here stay as they are. To correct a mark later, use Edit Past Results."];
      require_once __DIR__ . '/../../includes/result-lock.php';
      if (!result_lock_settings($pdo)['all']) {
          $changes[] = "Teachers can no longer change the marks, remarks and ratings" . (result_lock_settings($pdo)['attendance_closed'] ? ' and the attendance' : '') . " of $here, unless you open that term for them in Settings > Results.";
      }
      if ($next['session'] !== $cs) {
          $changes[] = "The school moves to the academic year $next[session]. Students stay in their classes until you promote them.";
      }
      if ($daysReady && $dates && $daysNow > 0) {
          $changes[] = "The $daysNow days school opened stay with $here. $then has its own.";
      }
      $changes[] = "The class teachers of today are kept on the report cards of $here.";
      $changes[] = 'You can go back on this page if it was too early.';
      echo $ask('askMove', 'move', "Make $then the current term?", "$next[session]|$next[term]", $changes, $warn, 'Yes, start ' . $then);
  } elseif ($key !== '' && $part === 'open' && $back) {
      try {
          $movedUp = (int) $back[1] === 3 && next_term_promoted($pdo) !== null;
      } catch (PDOException $e) {
          $movedUp = false; // the promotion page was never opened
      }
      echo $ask('askBack', 'back', 'Go back to ' . term_change_name($back[0], (int) $back[1]) . '?', $back[0] . '|' . $back[1],
          ['Marks, attendance, fees and invoices are entered for ' . term_change_name('', (int) $back[1]) . ' again, in every portal.',
           "What was already entered for $here is not deleted. It shows again when $here becomes the current term."],
          $movedUp ? ['Students were already promoted. Undo the promotion first, or the report cards of ' . term_change_name('', (int) $back[1]) . ' show their new classes.'] : [], 'Yes, go back');
  }
  if (!$yearOk && !$yearClosed && ($key !== '' || !$sessions)) {
      echo year_window($pdo, $csrf, 'next', year_name((string) ($next['session'] ?? '')));
  }
  ?>
</main>
<?php
$extraScripts = <<<'JS'
<script>
// One press is enough: the button waits while the term is changed.
$('form[data-once]').on('submit', function () { var f = this; setTimeout(function () { $(f).find('.btn-primary').prop('disabled', true).text('Please wait…'); }, 0); });
window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
