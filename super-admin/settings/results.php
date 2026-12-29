<?php
// Settings > Results: may teachers change results of past terms, who writes the heads' comments, and do parents and students see the class position.
declare(strict_types=1);

$pageTitle  = 'Results';
$activePage = 'results';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/activity-log.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
require_once __DIR__ . '/../../includes/result-lock.php';
require_once __DIR__ . '/../../includes/result-summary.php';
require_once __DIR__ . '/../../includes/head-comments.php';
require_once __DIR__ . '/../../includes/teacher-pick.php';

$csrf = $_SESSION['csrf_token'];
$h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$day = static fn(string $d): string => date('j M Y', (int) strtotime($d));
$classes = $pdo->query('SELECT id, TRIM(class) FROM classes ORDER BY class')->fetchAll(PDO::FETCH_KEY_PAIR);
$classOf = static fn(int $id): string => $id === 0 ? 'Every class' : ($classes[$id] ?? 'A class that was removed');
$terms = result_earlier_terms($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = static function (string $type, string $msg): void {
        $_SESSION['results_settings_flash'] = [$type, $msg];
        header('Location: results.php');
        exit;
    };
    $text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    if (!hash_equals($csrf, $text('csrf_token'))) {
        $back('danger', 'Your session expired. Please try again.');
    }
    $log = static fn(string $action, string $what) => activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, $action, 'settings/results.php', $what);
    try {
        switch ($text('action')) {
            case 'position':
                $on = $text('on') === '1';
                admin_perm_ensure($pdo); // the settings table
                $pdo->prepare("INSERT INTO app_settings (name, value) VALUES ('result_show_position', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)")->execute([$on ? '1' : '0']);
                $log('Results settings changed', 'Class position for parents and students: ' . ($on ? 'shown' : 'not shown'));
                $back('success', $on ? 'Saved. Parents and students now see the class position.' : 'Saved. Parents and students do not see the class position.');
            case 'heads':
                $all = $pdo->query("SELECT id, TRIM(CONCAT(first_name, ' ', last_name)) FROM staffs WHERE status = 1")->fetchAll(PDO::FETCH_KEY_PAIR);
                $new = ['mode' => $text('mode') === 'chosen' ? 'chosen' : 'all'];
                $say = [];
                foreach (HEAD_COMMENTS as $col => $who) {
                    $ids = is_array($_POST[$col] ?? null) ? array_filter($_POST[$col], 'is_scalar') : [];
                    $new[$col] = array_values(array_intersect(array_unique(array_map('intval', $ids)), array_keys($all)));
                    $say[] = $who . ': ' . ($new[$col] ? implode(', ', array_map(static fn($i) => $all[$i], $new[$col])) : 'the office only');
                }
                $before = head_comments($pdo);
                if (!head_comments_set($pdo, $new, $text('was'))) {
                    $back('warning', "Not saved. Somebody else has changed who writes the heads' comments since you opened this page. This is how it is now.");
                }
                if ($new['mode'] === 'chosen') { // tell those who were not chosen before
                    require_once __DIR__ . '/../../includes/notices.php';
                    foreach (HEAD_COMMENTS as $col => $who) {
                        $fresh = array_diff($new[$col], $before['mode'] === 'chosen' ? $before[$col] : []);
                        notice($pdo, 'duty', 'staff', $fresh, "Heads' comments", "You now write the comment of the $who on report cards. Open Class remarks.", ['staffs' => 'assessments/class-remarks.php', 'admin' => 'assessments/class-remarks.php'], 'head-' . $col);
                    }
                }
                $log('Results settings changed', "Heads' comments: " . ($new['mode'] === 'all' ? 'class teachers write them too' : 'only the chosen heads. ' . implode('. ', $say)));
                $back('success', $new['mode'] === 'all' ? "Saved. Class teachers can write the heads' comments too." : "Saved. Only the people you chose, the admins and you can write the heads' comments now. " . implode('. ', $say) . '.');
            case 'all':
                $on = $text('on') === '1';
                result_lock_change($pdo, static fn(array $s) => ['all' => $on] + $s);
                $log('Results settings changed', 'Teachers can change results of all past terms: ' . ($on ? 'yes' : 'no'));
                $back('success', $on ? 'Saved. Teachers can now change results and attendance of every past term.' : 'Saved. Past terms are closed for teachers, except those opened below.');
            case 'attendance':
                $on = $text('on') === '1';
                result_lock_change($pdo, static fn(array $s) => ['attendance_closed' => !$on] + $s);
                $log('Results settings changed', 'Teachers can change attendance of past terms: ' . ($on ? 'yes' : 'no'));
                $back('success', $on ? 'Saved. Teachers can change the attendance of past terms.' : (result_lock_settings($pdo)['all'] ? 'Saved. It counts once you turn off "results of all past terms". Until then teachers can still change attendance too.' : 'Saved. The attendance of past terms is closed for teachers, except in terms opened below.'));
            case 'open':
                $one = $terms[(static fn($p) => count($p) === 2 ? grading_term_key($p[0], $p[1]) : '')(explode('|', $text('term')))] ?? null;
                $class = $text('class');
                $until = $text('until');
                if (!$one) {
                    $back('danger', 'Choose the term to open.');
                }
                if ($class !== '0' && !isset($classes[(int) $class])) {
                    $back('danger', 'Choose a class, or "Every class".');
                }
                $d = DateTime::createFromFormat('!Y-m-d', $until);
                if (!$d || $d->format('Y-m-d') !== $until || $until < date('Y-m-d')) {
                    $back('danger', 'Choose the last day teachers may change it: today or later.');
                }
                $new = $one + ['class' => (int) $class, 'until' => $until, 'by' => (string) $full_name];
                result_lock_change($pdo, static function (array $s) use ($new) {
                    // The same term and class again only gets the new date.
                    $s['open'] = array_filter($s['open'], static fn($o) => [$o['session'], $o['term'], $o['class']] !== [$new['session'], $new['term'], $new['class']]);
                    $s['open'][] = $new;
                    return $s;
                });
                $what = term_words($one['session'], $one['term']) . ', ' . $classOf((int) $class) . ', until ' . $day($until);
                $log('Past term opened for teachers', $what);
                $say = "Opened: $what. Teachers of the class can change those results until the end of that day.";
                if (result_lock_settings($pdo)['attendance_closed']) {
                    try {
                        $st = $pdo->prepare("SELECT 1 FROM academic_terms WHERE session = ? AND term_id = ? AND start_date > '1000-01-01'");
                        $st->execute([$one['session'], $one['term']]);
                        $dated = (bool) $st->fetchColumn();
                    } catch (PDOException $e) {
                        $dated = false;
                    }
                    if (!$dated) {
                        $back('warning', "$say Its attendance stays closed, because the dates of this term are not set.");
                    }
                    $say .= strcasecmp($one['session'], rtrim((string) $curr_session)) === 0 ? ' They can change its attendance too.'
                        : ' They can also correct attendance that was marked then. Days without marks in an earlier academic year stay as they are.';
                }
                $back('success', $say);
            case 'close':
                $gone = null;
                result_lock_change($pdo, static function (array $s) use ($text, &$gone) {
                    foreach ($s['open'] as $i => $o) {
                        if ($o['session'] . '|' . $o['term'] . '|' . $o['class'] === $text('which')) {
                            $gone = $o;
                            unset($s['open'][$i]);
                        }
                    }
                    return $s;
                });
                if (!$gone) {
                    $back('info', 'That term was closed already.');
                }
                $what = term_words($gone['session'], $gone['term']) . ', ' . $classOf($gone['class']);
                $log('Past term closed for teachers', $what);
                $back('success', "Closed: $what.");
        }
        $back('danger', 'Nothing was saved. Please try again.');
    } catch (PDOException $e) {
        error_log('results settings: ' . $e->getMessage());
        $back('danger', 'Could not save. Please try again.');
    }
}

$flash = $_SESSION['results_settings_flash'] ?? null;
unset($_SESSION['results_settings_flash']);
$set = result_lock_settings($pdo);
$open = array_filter($set['open'], static fn($o) => $o['until'] >= date('Y-m-d'));
$shown = result_position_shown($pdo);
$attOpen = $set['all'] || !$set['attendance_closed'];
$termStart = true;
try {
    $termStart = (bool) $pdo->query("SELECT 1 FROM academic_terms t INNER JOIN general_settings g ON g.curr_session = t.session AND g.term_id = t.term_id WHERE t.start_date > '1000-01-01' LIMIT 1")->fetchColumn();
} catch (PDOException $e) {
    $termStart = false;
}
$token = '<input type="hidden" name="csrf_token" value="' . $h($csrf) . '">';

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead">
      <div>
        <h1 class="page-title">Results</h1>
        <p>Who can change results and attendance of past terms, who writes the heads' comments, and what parents and students see.</p>
      </div>
      <div class="phead-actions"><a class="btn btn-secondary" href="grading.php">Grading</a></div>
    </div>
    <?php if ($flash): ?><div class="alert alert-<?= $h($flash[0]) ?>" role="status"><?= $h($flash[1]) ?></div><?php endif; ?>

    <section class="block">
      <header class="block-head"><h2>Teachers can change results of past terms</h2><span class="badge badge-<?= $set['all'] ? 'warning' : 'secondary' ?>"><?= $set['all'] ? 'On' : 'Off' ?></span></header>
      <div class="block-body">
        <p class="text-muted">This is about marks, remarks, behaviour ratings and days present of every term before the current one. When it is off, teachers can look at them but not change them.
          You and the admins can always change them. Every changed mark of a past term is written in the <?= demo_active() ? 'Activity Log' : '<a href="activity-log.php">Activity Log</a>' ?>.</p>
        <form method="post" id="allForm">
          <?= $token ?><input type="hidden" name="action" value="all">
          <div class="custom-control custom-switch mb-3">
            <input type="checkbox" class="custom-control-input" id="allOn" name="on" value="1" <?= $set['all'] ? 'checked' : '' ?>>
            <label class="custom-control-label" for="allOn">Teachers can change results of all past terms <small class="text-muted d-block">Better: leave this off and open one term for one class below.</small></label>
          </div>
          <button type="submit" class="btn btn-primary">Save</button>
        </form>
      </div>
    </section>

    <section class="block" id="attendance">
      <header class="block-head"><h2>Attendance of past terms</h2><span class="badge badge-<?= $attOpen ? 'warning' : 'secondary' ?>"><?= $attOpen ? 'On' : 'Off' ?></span></header>
      <div class="block-body">
        <form method="post">
          <?= $token ?><input type="hidden" name="action" value="attendance">
          <div class="custom-control custom-switch mb-3">
            <input type="checkbox" class="custom-control-input" id="attOn" name="on" value="1" <?= $set['attendance_closed'] ? '' : 'checked' ?>>
            <label class="custom-control-label" for="attOn">Teachers can change attendance of past terms <small class="text-muted d-block">When it is off, teachers can look at the register of an earlier term but not mark, correct or clear a day.
              The days present on report cards that parents already have do not change either way.</small></label>
          </div>
          <?php if ($set['all'] && $set['attendance_closed']): ?><p class="text-muted">It makes no difference now, because all past terms are open above.</p><?php endif; ?>
          <?php if (!$termStart): ?><p class="alert alert-warning">The first day of the current term is not set, so Rinda cannot always tell which days are in an earlier term. <a class="alert-link" href="index.php">Set the dates in School &amp; Term</a>.</p><?php endif; ?>
          <button type="submit" class="btn btn-primary">Save</button>
        </form>
      </div>
    </section>

    <section class="block">
      <header class="block-head"><h2>Open one term for a class</h2></header>
      <?php if ($open): ?>
        <ul class="rows">
          <?php foreach ($open as $o): $name = term_words($o['session'], $o['term']) . ', ' . $classOf($o['class']); ?>
            <li>
              <span class="row-main"><strong><?= $h($name) ?></strong><small>Open until <?= $h($day($o['until'])) ?><?= $o['by'] !== '' ? ' · opened by ' . $h($o['by']) : '' ?></small></span>
              <form method="post"><?= $token ?><input type="hidden" name="action" value="close"><input type="hidden" name="which" value="<?= $h($o['session'] . '|' . $o['term'] . '|' . $o['class']) ?>">
                <button type="submit" class="btn btn-secondary" aria-label="Close <?= $h($name) ?>">Close now</button></form>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <div class="block-body<?= $open ? ' pt-3' : '' ?>">
        <?php if (!$terms): ?>
          <p class="text-muted mb-0">There is nothing of past terms yet.</p>
        <?php else: ?>
          <?php if ($set['all']): ?><p class="text-muted">All past terms are open now, so this makes no difference until you turn that off.</p>
          <?php elseif (!$open): ?><p class="text-muted">No past term is open. If a teacher must correct something, open that term for the class. That opens its results<?= $set['attendance_closed'] ? ' and its attendance' : '' ?>. It closes by itself after the last day.</p><?php endif; ?>
          <form method="post">
            <?= $token ?><input type="hidden" name="action" value="open">
            <div class="row">
              <div class="col-md-4 form-group"><label for="oTerm">Term</label>
                <select class="custom-select" id="oTerm" name="term" required><option value="">Choose a term</option>
                  <?php foreach ($terms as $t): ?><option value="<?= $h($t['session'] . '|' . $t['term']) ?>"><?= $h(term_words($t['session'], $t['term'])) ?></option><?php endforeach; ?></select></div>
              <div class="col-md-4 form-group"><label for="oClass">Class</label>
                <select class="custom-select" id="oClass" name="class" required><option value="">Choose a class</option><option value="0">Every class</option>
                  <?php foreach ($classes as $id => $name): ?><option value="<?= (int) $id ?>"><?= $h($name) ?></option><?php endforeach; ?></select></div>
              <div class="col-md-4 form-group"><label for="oUntil">Last day</label>
                <input type="date" class="form-control" id="oUntil" name="until" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required></div>
            </div>
            <button type="submit" class="btn btn-primary">Open for teachers</button>
          </form>
        <?php endif; ?>
      </div>
    </section>

    <?php
      $heads = head_comments($pdo);
      $chosenOnly = $heads['mode'] === 'chosen';
      // Admins can always write them, so they are not in the lists.
      $staffList = $pdo->query("SELECT id, TRIM(CONCAT(first_name, ' ', last_name)) FROM staffs WHERE status = 1 AND COALESCE(admin, 0) <> 1 ORDER BY first_name, last_name")->fetchAll(PDO::FETCH_KEY_PAIR);
      $where = ['school_head' => 'every class', 'primary_head' => 'nursery and primary classes', 'islamiyya_head' => 'the Islamiyyah classes'];
    ?>
    <section class="block" id="heads">
      <header class="block-head"><h2>Heads' comments</h2><span class="badge badge-secondary"><?= $chosenOnly ? 'Only the heads you chose' : 'Class teachers too' ?></span></header>
      <div class="block-body">
        <p class="text-muted">Who may write the comments of the Head of School, Head of Primary and Head of Islamiyya on report cards. You and the admins always can.</p>
        <form method="post" id="headsForm">
          <?= $token ?><input type="hidden" name="action" value="heads"><input type="hidden" name="was" value="<?= $h(head_comments_mark($pdo)) ?>">
          <div class="custom-control custom-radio mb-2">
            <input type="radio" class="custom-control-input" id="headsAll" name="mode" value="all" <?= $chosenOnly ? '' : 'checked' ?>>
            <label class="custom-control-label" for="headsAll">Class teachers too <small class="text-muted d-block">A class teacher writes them for the pupils of the class.</small></label>
          </div>
          <div class="custom-control custom-radio mb-3">
            <input type="radio" class="custom-control-input" id="headsChosen" name="mode" value="chosen" <?= $chosenOnly ? 'checked' : '' ?>>
            <label class="custom-control-label" for="headsChosen">Only the heads I choose <small class="text-muted d-block">Class teachers can read these comments but not write them. A head you choose finds the pupils under Assessments, Class remarks in the staff portal.</small></label>
          </div>
          <div id="headsWho">
            <?php foreach (HEAD_COMMENTS as $col => $who): $picked = array_intersect_key($staffList, array_flip($heads[$col])); ?>
              <details class="fold heads-pick" <?= $chosenOnly && !$picked ? 'open' : '' ?>>
                <summary><span><?= $h($who) ?> <small class="text-muted d-block" data-said><?= $h($picked ? implode(', ', $picked) : 'Nobody chosen: only you and the admins') ?></small></span></summary>
                <p class="text-muted">Writes for <?= $h($where[$col]) ?>. You can choose more than one.</p>
                <input type="search" class="form-control mb-2" placeholder="Find a name" aria-label="Find a name for <?= $h($who) ?>">
                <div class="heads-list">
                  <?php foreach (teacher_split($pdo, $staffList) as $n => $part): ?>
                  <?php if ($n && $part): ?><strong class="heads-other">Other staff</strong><?php endif; ?>
                  <?php foreach ($part as $id => $name): ?>
                    <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="<?= $col . '-' . (int) $id ?>" name="<?= $col ?>[]" value="<?= (int) $id ?>" <?= isset($picked[$id]) ? 'checked' : '' ?>>
                      <label class="custom-control-label" for="<?= $col . '-' . (int) $id ?>"><?= $h($name) ?></label></div>
                  <?php endforeach; ?>
                  <?php endforeach; ?>
                  <?php if (!$staffList): ?><p class="mb-0">There are no teachers yet.</p><?php endif; ?>
                </div>
              </details>
            <?php endforeach; ?>
          </div>
          <button type="submit" class="btn btn-primary mt-3">Save</button>
        </form>
      </div>
    </section>
    <style>
      .heads-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(14rem,1fr));gap:0 1rem;max-height:20rem;overflow:auto}
      .heads-other{grid-column:1/-1;padding-top:.75rem}.heads-list .custom-control{min-height:44px;display:flex;align-items:center}.heads-list label{flex:1;min-height:44px;display:flex;align-items:center}
      .heads-list .custom-control-label::before,.heads-list .custom-control-label::after{top:50%;transform:translateY(-50%)}
    </style>

    <section class="block">
      <header class="block-head"><h2>Class position</h2><span class="badge badge-<?= $shown ? 'success' : 'secondary' ?>"><?= $shown ? 'On' : 'Off' ?></span></header>
      <div class="block-body">
        <form method="post">
          <?= $token ?><input type="hidden" name="action" value="position">
          <div class="custom-control custom-switch mb-3">
            <input type="checkbox" class="custom-control-input" id="posOn" name="on" value="1" <?= $shown ? 'checked' : '' ?>>
            <label class="custom-control-label" for="posOn">Show the class position to parents and students <small class="text-muted d-block">On the results page and on the standard printout. A report card your school designed itself shows what its design says. You, the admins and teachers always see the position.</small></label>
          </div>
          <button type="submit" class="btn btn-primary">Save</button>
        </form>
      </div>
    </section>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
document.getElementById('allForm').addEventListener('submit', function (e) {
  var box = document.getElementById('allOn');
  if (box.checked && !box.defaultChecked && !confirm('Teachers will be able to change the results and attendance of every past term, also those parents already have. Turn this on?')) e.preventDefault();
});
(function () {
  var form = document.getElementById('headsForm'), who = document.getElementById('headsWho'), only = document.getElementById('headsChosen');
  function show() { who.hidden = !only.checked; }
  form.addEventListener('change', function (e) {
    show();
    var d = e.target.closest('.heads-pick');
    if (!d) return;
    d.querySelector('[data-said]').textContent = [].map.call(d.querySelectorAll(':checked'), function (c) { return c.nextElementSibling.textContent; }).join(', ') || 'Nobody chosen: only you and the admins';
  });
  form.addEventListener('input', function (e) {
    if (e.target.type !== 'search') return;
    var v = e.target.value.trim().toLowerCase();
    [].forEach.call(e.target.closest('.heads-pick').querySelectorAll('.custom-control'), function (c) { c.style.display = c.textContent.toLowerCase().indexOf(v) < 0 ? 'none' : ''; });
  });
  form.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.type === 'search') e.preventDefault(); });
  form.addEventListener('submit', function (e) {
    if (only.checked && !only.defaultChecked && !confirm('Class teachers will read the heads\u2019 comments but no longer write them. Comments that are written already stay. Turn this on?')) e.preventDefault();
  });
  show();
})();
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
