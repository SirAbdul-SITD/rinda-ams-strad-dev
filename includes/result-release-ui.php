<?php
/**
 * Assessments > Release Results, the same page for the owner and for admins who are allowed.
 *   $rel = release_page($pdo, $byName, $schoolName);   // handles the form, before any output
 *   echo release_html($rel);
 */
require_once __DIR__ . '/result-release.php';
require_once __DIR__ . '/student-portal.php';

if (!function_exists('release_page')) {
    function release_page(PDO $pdo, string $by, string $school): array
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $flash = $_SESSION['release_flash'] ?? null;
        unset($_SESSION['release_flash']);
        $p = ['ready' => release_ready($pdo), 'portal' => sp_ready($pdo), 'flash' => $flash, 'csrf' => $_SESSION['csrf_token']];

        $cur = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $p['cur_session'] = (string) ($cur['curr_session'] ?? '');
        $p['cur_term'] = (int) ($cur['term_id'] ?? 1) ?: 1;
        $p['sessions'] = $pdo->query('SELECT session FROM sessions ORDER BY session DESC')->fetchAll(PDO::FETCH_COLUMN);
        $in = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
        $s = $in['session'] ?? null;
        $t = is_scalar($in['term'] ?? null) ? (int) $in['term'] : 0;
        $known = is_string($s) && in_array($s, $p['sessions'], true) && $t >= 1 && $t <= 3;
        $p['session'] = $known ? $s : $p['cur_session'];
        $p['term'] = $known ? $t : $p['cur_term'];

        if ($p['ready'] && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $back = static function (string $type, string $msg) use ($p): void {
                $_SESSION['release_flash'] = [$type, $msg];
                header('Location: release-results.php?' . http_build_query(['session' => $p['session'], 'term' => $p['term']]));
                exit;
            };
            if (!hash_equals($p['csrf'], is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
                $back('danger', 'Your session expired. Please try again.');
            }
            $when = release_term_name($p['term']) . ' ' . $p['session'];
            try {
                if (isset($_POST['hold'])) {
                    if ($_POST['hold'] === '1') {
                        if ($p['cur_session'] === '') {
                            $back('danger', 'Set the current academic year in School & Term first.');
                        }
                        if (release_hold($pdo) === null) { // pressed twice: keep the first start
                            release_hold_set($pdo, $p['cur_session'], $p['cur_term']);
                        }
                        $back('success', 'Results now wait for you. From ' . release_term_name($p['cur_term']) . ' ' . $p['cur_session'] . ', parents see a class\'s results only after you release them. Earlier terms stay visible.');
                    }
                    release_hold_set($pdo, null);
                    $back('success', 'Parents see results straight away again, as marks are typed.');
                }
                if (!$known) {
                    $back('danger', 'Choose the academic year and term again.');
                }
                if (isset($_POST['take_back'])) {
                    $ok = release_take_back($pdo, (int) $_POST['take_back'], $p['session'], $p['term']);
                    $back($ok ? 'success' : 'warning', $ok ? 'Hidden from parents again. Release the class when it is ready.' : 'Those results were already hidden.');
                }
                $ids = isset($_POST['one']) ? [$_POST['one']] : (is_array($_POST['classes'] ?? null) ? $_POST['classes'] : []);
                $ids = array_filter($ids, 'is_scalar');
                if (!$ids) {
                    $back('warning', 'Tick at least one class.');
                }
                // Not held: parents already see these results, so the button is there to tell them.
                $tell = !empty($_POST['tell']) || !release_needed($pdo, $p['session'], $p['term']);
                $r = release_classes_now($pdo, $ids, $p['session'], $p['term'], $tell, $by, $school);
                $msg = [];
                if ($r['released']) {
                    $msg[] = "$when results are out for " . implode(', ', $r['released']) . '.';
                }
                if ($r['told']) {
                    $msg[] = $r['told'] === 1 ? '1 parent was told.' : $r['told'] . ' parents were told.';
                } elseif ($r['tell'] && !$r['tell_failed']) {
                    $msg[] = 'No parent was told: none is linked to these pupils.';
                }
                if ($r['tell_failed']) {
                    $msg[] = 'Some parents could not be told. You can send them a message from Messages.';
                }
                if ($r['empty']) {
                    $msg[] = 'Skipped, no marks or remarks yet: ' . implode(', ', $r['empty']) . '.';
                }
                if ($r['unknown']) {
                    $msg[] = 'Some classes were not found. Please choose them from the list again.';
                }
                $back($r['tell_failed'] || (!$r['released'] && !$r['told']) ? 'warning' : 'success', $msg ? implode(' ', $msg) : 'Nothing changed: those results were already out.');
            } catch (PDOException $e) {
                error_log('release-results: ' . $e->getMessage());
                $back('danger', 'That could not be saved. Please try again.');
            }
        }

        if ($p['ready']) {
            $p['hold'] = release_hold($pdo);
            $p['needed'] = release_needed($pdo, $p['session'], $p['term'], $p['hold']);
            $p['classes'] = release_classes($pdo, $p['session'], $p['term']);
            $p['blank_waits'] = result_blank_waits($pdo, $p['session'], $p['term']);
            $p['missing'] = release_missing($pdo, $p['session'], $p['term']);
            require_once __DIR__ . '/marks-missing-ui.php';
            $p['cas'] = marks_missing_cas(marks_missing($pdo, $p['session'], $p['term']), array_map(static fn($s) => (int) $s['main'], release_reports($pdo, $p['session'], $p['term'])));
            $p['waiting'] = release_waiting($pdo, $p['session'], $p['term']);
            $p['over'] = is_scalar($_GET['check'] ?? null) && isset($p['classes'][(int) $_GET['check']]) ? (int) $_GET['check'] : 0;
            $p['over_rows'] = $p['over'] ? release_over_max($pdo, $p['over'], $p['session'], $p['term']) : [];
            $p['past'] = result_is_past_term($pdo, $p['session'], $p['term']);
        }
        return $p;
    }

    function release_html(array $p): string
    {
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $num = fn($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        ob_start(); ?>
  <div class="container-fluid">
    <div class="my-3">
      <h2 class="page-title mb-1">Release Results</h2>
      <p class="text-muted mb-0">Send a class's report cards to parents when they are ready.</p>
    </div>
    <?php if ($p['flash']): ?>
      <div class="alert alert-<?= $h($p['flash'][0]) ?>" role="alert"><?= $h($p['flash'][1]) ?></div>
    <?php endif; ?>
    <?php if (!$p['ready']): ?>
      <div class="card shadow"><div class="card-body">
        <p class="mb-0">This page needs one small addition to the database. The owner can add it in <strong>Settings &gt; Database update</strong>. Until then parents see results as before.</p>
      </div></div>
    <?php return (string) ob_get_clean(); endif;
        $when = release_term_name($p['term']) . ' ' . $p['session'];
        $hold = $p['hold'];
        $csrf = '<input type="hidden" name="csrf_token" value="' . $h($p['csrf']) . '"><input type="hidden" name="session" value="' . $h($p['session']) . '"><input type="hidden" name="term" value="' . (int) $p['term'] . '">';
        $link = fn($s, $t, $x = []) => 'release-results.php?' . $h(http_build_query(['session' => $s, 'term' => $t] + $x)); ?>

    <div class="card shadow mb-4"><div class="card-body d-md-flex align-items-center justify-content-between">
      <div class="mb-3 mb-md-0 pr-md-4">
        <?php if ($hold): ?>
          <h5 class="mb-1">Results wait for your release</h5>
          <p class="text-muted mb-0">From <?= $h(release_term_name($hold['term']) . ' ' . $hold['session']) ?>, parents see a class's results only after you release them. Earlier terms stay visible.</p>
        <?php else: ?>
          <h5 class="mb-1">Parents see marks as soon as they are typed</h5>
          <p class="text-muted mb-0">You can make results wait until you release them. It starts with this term (<?= $h(release_term_name($p['cur_term']) . ' ' . $p['cur_session']) ?>); earlier terms stay visible.</p>
        <?php endif; ?>
      </div>
      <form method="post" class="flex-shrink-0" onsubmit="return confirm(<?= $h(json_encode($hold
            ? 'Show all results to parents straight away, including classes you have not released?'
            : 'Hide ' . release_term_name($p['cur_term']) . ' ' . $p['cur_session'] . ' results from parents until you release each class?')) ?>)">
        <?= $csrf ?>
        <button class="btn <?= $hold ? 'btn-outline-secondary' : 'btn-primary' ?>" name="hold" value="<?= $hold ? 0 : 1 ?>"><?= $hold ? 'Stop holding results' : 'Hold results until I release them' ?></button>
      </form>
    </div></div>

    <?php foreach ($p['waiting'] as [$s, $t, $n]): ?>
      <div class="alert alert-warning"><?= $h(release_term_name($t) . ' ' . $s) ?>: <?= $n === 1 ? '1 class is' : $n . ' classes are' ?> still hidden from parents. <a class="alert-link" href="<?= $link($s, $t) ?>">See them</a></div>
    <?php endforeach; ?>

    <form method="get" class="card shadow mb-4"><div class="card-body"><div class="form-row align-items-end">
      <div class="form-group col-6 col-md-4 mb-md-0"><label for="relSession">Academic year</label>
        <select class="custom-select" id="relSession" name="session"><?php foreach ($p['sessions'] as $s): ?><option <?= $s === $p['session'] ? 'selected' : '' ?>><?= $h($s) ?></option><?php endforeach; ?></select></div>
      <div class="form-group col-6 col-md-4 mb-md-0"><label for="relTerm">Term</label>
        <select class="custom-select" id="relTerm" name="term"><?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $t === $p['term'] ? 'selected' : '' ?>><?= $h(release_term_name($t)) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2"><button class="btn btn-outline-primary btn-block">Show</button></div>
    </div></div></form>

    <?php if ($p['over']): $c = $p['classes'][$p['over']];
        $open = fn($sid) => '<form method="post" action="' . ($p['past'] ? 'past-subject-assessment.php' : 'subject-assessment.php') . '">'
            . '<input type="hidden" name="subject" value="' . (int) $sid . '"><input type="hidden" name="session" value="' . $h($p['session']) . '"><input type="hidden" name="term" value="' . (int) $p['term'] . '">'
            . '<button class="btn btn-sm btn-outline-primary text-nowrap">Open subject</button></form>'; ?>
      <div class="card shadow mb-4" id="check"><div class="card-body">
        <h5 class="mb-3">To check: <?= $h($c['class']) ?></h5>
        <?php $miss = $p['missing'][$p['over']] ?? ['subjects' => [], 'exam' => []]; ?>
        <?php if (!$miss['subjects'] && !$miss['exam'] && !$p['over_rows'] && empty($miss['remark']) && empty($miss['days']) && empty($p['cas'][$p['over']])): ?><p class="mb-0">Nothing. All subjects have marks and no exam mark is missing.</p><?php endif; ?>
        <?php if ($miss['subjects']): ?>
        <h6 class="mb-1">Subjects without marks</h6>
        <table class="table table-hover mb-4"><thead><tr><th>Subject</th><th>Action</th></tr></thead>
          <tbody><?php foreach ($miss['subjects'] as $sid => $name): ?><tr><td><?= $h($name) ?></td><td><?= $open($sid) ?></td></tr><?php endforeach; ?></tbody></table>
        <?php endif; ?>
        <?php if ($miss['exam']): ?>
        <h6 class="mb-1">Pupils without an exam mark</h6>
        <p class="text-muted">They have C.A. marks here. The exam shows a dash on the report card, and the total there is the C.A. alone<?= $p['blank_waits'] ? ', without a grade. The subject is left out of the average and position until the exam mark is typed. Type 0 for a pupil who scored 0' : '' ?>.</p>
        <table class="table table-hover mb-4"><thead><tr><th>Subject</th><th>Pupils</th><th>Action</th></tr></thead>
          <tbody><?php foreach ($miss['exam'] as $sid => $x): ?><tr><td><?= $h($x['subject']) ?></td><td><?= $h(implode(', ', $x['names'])) ?></td><td><?= $open($sid) ?></td></tr><?php endforeach; ?></tbody></table>
        <?php endif; ?>
        <?= marks_missing_release_html($p['cas'][$p['over']] ?? [], $open) ?>
        <?php if ($miss['subjects'] || $miss['exam'] || !empty($p['cas'][$p['over']])): ?>
        <p class="mb-4"><a class="btn btn-outline-primary" href="missing-marks.php?<?= $h(http_build_query(['t' => $p['session'] . '|' . $p['term'], 'class' => $p['over']])) ?>">See the missing marks and remind the teachers</a></p>
        <?php endif; ?>
        <?php if (!empty($miss['remark']) || !empty($miss['days'])): ?>
        <h6 class="mb-1">Remarks and days present</h6>
        <?php foreach (['remark' => "Without a teacher's remark", 'days' => 'Without days present'] as $k => $what): if (!empty($miss[$k])): ?>
        <p class="mb-2"><?= $what ?> (<?= count($miss[$k]) ?>): <?= $h(implode(', ', $miss[$k])) ?>.</p>
        <?php endif; endforeach; ?>
        <p class="mb-4"><a class="btn btn-outline-primary" href="class-remarks.php?<?= $h(http_build_query(['class' => $p['over'], 'show' => 'todo'])) ?>">Finish them on one page</a></p>
        <?php endif; ?>
        <?php if ($p['over_rows']): ?>
        <h6 class="mb-1">Marks above the maximum</h6>
        <p class="text-muted">These were saved earlier. Nothing is changed for you: open the subject, type the right mark and save. If the maximum itself is wrong, change it in Assessment Types.</p>
        <table class="table table-hover mb-0 table-stack" data-title="Pupil" data-sum="Subject,Mark">
          <thead><tr><th>Pupil</th><th>Subject</th><th>Assessment</th><th>Mark</th><th>Maximum</th><th>Action</th></tr></thead>
          <tbody><?php foreach ($p['over_rows'] as $r): ?>
            <tr>
              <td><?= $h($r['pupil'] ?: 'Deleted pupil') ?></td><td><?= $h($r['subject']) ?></td><td><?= $h($r['assessment_type']) ?></td>
              <td><strong class="text-danger"><?= $h($num($r['mark'])) ?></strong></td><td><?= $h($num($r['marks'])) ?></td>
              <td><?= $open($r['subject_id']) ?></td>
            </tr><?php endforeach; ?></tbody>
        </table>
        <?php if (count($p['over_rows']) >= 300): ?><p class="text-muted mt-3 mb-0">Only the first 300 are listed.</p><?php endif; ?>
        <?php endif; ?>
      </div></div>
    <?php endif; ?>

    <style>
      @media (min-width: 768px) and (max-width: 1199.98px) { #relForm .table th { white-space: normal; } #relForm .table th, #relForm .table td { padding-left: .5rem; padding-right: .5rem; } }
    </style>
    <form method="post" class="card shadow mb-4" id="relForm"><div class="card-body">
      <?= $csrf ?>
      <h5 class="mb-1"><?= $h($when) ?></h5>
      <p class="text-muted"><?= $p['needed'] ? 'Parents see only the classes marked Released.' . ($p['portal'] ? ' Students with the student portal see the same results at the same time, and are told.' : '') : 'Parents can already see these results. Use the button to tell them the report cards are ready.' ?>
        A child's Islamiyyah results go out with their main class.</p>
      <div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input" id="relAll"><label class="custom-control-label" for="relAll">Tick all classes with results</label></div>
      <table class="table table-hover table-stack" data-title="Class" data-sum="Status,Pupils with results">
        <thead><tr>
          <th style="width:2.5rem"><span class="sr-only">Tick</span></th>
          <th>Class</th><th>Pupils with results</th><th>Subjects marked</th><th>To check</th><th>Status</th><th>Action</th>
        </tr></thead>
        <tbody>
        <?php foreach ($p['classes'] as $id => $c): $out = $c['released_at'] !== null; $can = $c['reports'] > 0 && ($p['needed'] ? !$out : $c['told_at'] === null);
          $miss = $c['reports'] > 0 ? array_merge(marks_missing_cas_text($p['cas'][$id] ?? []), release_missing_text($p['missing'][$id] ?? null)) : [];
          $missSay = $miss ? ' ' . implode(' and ', $miss) . '. ' . ($p['needed'] ? 'Parents will see the report cards as they are.' : 'Parents see the report cards as they are.') : ''; ?>
          <tr>
            <td><?php if ($can): ?><input type="checkbox" name="classes[]" value="<?= $id ?>" class="rel-pick" data-miss="<?= $h($miss ? $c['class'] . ': ' . implode(', ', $miss) : '') ?>" aria-label="Tick <?= $h($c['class']) ?>"><?php endif; ?></td>
            <td><strong><?= $h($c['class']) ?></strong></td>
            <td><?= (int) $c['marked'] ?><?= $p['past'] ? '' : ' of ' . (int) $c['pupils'] ?></td>
            <td><?= (int) $c['marked_subjects'] ?><?= $p['past'] ? '' : ' of ' . max((int) $c['subjects'], (int) $c['marked_subjects']) ?></td>
            <td><?php $check = array_merge($miss, $c['over'] ? [$c['over'] === 1 ? '1 mark above the maximum' : (int) $c['over'] . ' marks above the maximum'] : []);
              if ($check): ?><a class="text-danger" href="<?= $link($p['session'], $p['term'], ['check' => $id]) ?>#check"><?= $h(implode(', ', $check)) ?></a><?php else: ?><span class="text-muted">Nothing</span><?php endif; ?></td>
            <td><?php if ($p['needed'] ? $out : $c['told_at'] !== null): ?><span class="badge badge-success"><?= $p['needed'] ? 'Released' : 'Parents told' ?></span> <small class="text-muted text-nowrap"><?= $h(date('j M Y', strtotime((string) ($p['needed'] ? $c['released_at'] : $c['told_at'])))) ?></small>
              <?php elseif (!$c['reports']): ?><span class="badge badge-light">Nothing yet</span>
              <?php elseif ($p['needed']): ?><span class="badge badge-warning">Hidden</span>
              <?php else: ?><span class="badge badge-light">Visible</span><?php endif; ?></td>
            <td><?php if ($can): ?><button class="btn btn-sm btn-primary" name="one" value="<?= $id ?>" data-ask="<?= $h(($p['needed'] ? 'Release ' . $when . ' results for ' : 'Tell parents that ' . $when . ' results are ready for ') . $c['class'] . '?' . $missSay) ?>"><?= $p['needed'] ? 'Release' : 'Tell parents' ?></button>
              <?php elseif ($out && $p['needed']): ?><button class="btn btn-sm btn-outline-secondary" name="take_back" value="<?= $id ?>" data-ask="<?= $h('Hide ' . $c['class'] . ' results from parents again?') ?>">Hide again</button><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <div class="d-md-flex align-items-center justify-content-between pt-2">
        <?php if ($p['needed']): ?>
          <div class="custom-control custom-checkbox mb-3 mb-md-0"><input type="checkbox" class="custom-control-input" id="relTell" name="tell" value="1" checked><label class="custom-control-label" for="relTell">Tell the parents (bell, inbox and phone notice)</label></div>
        <?php else: ?><span></span><?php endif; ?>
        <button class="btn btn-primary" id="relGo" data-ask="<?= $h($p['needed'] ? "Release $when results for the ticked classes?" : "Tell parents that $when results are ready for the ticked classes?") ?>"><i class="fe fe-send mr-2" aria-hidden="true"></i><?= $p['needed'] ? 'Release ticked classes' : 'Tell parents of ticked classes' ?></button>
      </div>
    </div></form>
  </div>
  <script>
    (function () {
      var f = document.getElementById('relForm'), all = document.getElementById('relAll'), last = null;
      var picks = [].slice.call(f.querySelectorAll('.rel-pick'));
      all.disabled = !picks.length;
      all.addEventListener('change', function () { picks.forEach(function (p) { p.checked = all.checked; }); });
      f.addEventListener('click', function (e) { var b = e.target.closest && e.target.closest('button[data-ask]'); if (b) last = b; });
      f.addEventListener('submit', function (e) {
        var b = e.submitter || last || document.getElementById('relGo');
        if (b.id === 'relGo' && !picks.some(function (p) { return p.checked; })) { e.preventDefault(); alert('Tick at least one class.'); return; }
        var ask = b.getAttribute('data-ask');
        if (b.id === 'relGo') {
          var miss = picks.filter(function (p) { return p.checked && p.getAttribute('data-miss'); }).map(function (p) { return p.getAttribute('data-miss'); });
          if (miss.length) ask += '\n\nStill missing:\n' + miss.join('\n');
        }
        if (!confirm(ask)) e.preventDefault();
      });
    })();
  </script>
<?php
        return (string) ob_get_clean();
    }
}
