<?php
// Settings > Admissions: the acceptance letter that families get when a child is given a place,
// and which questions and documents the admission form asks for (includes/application-rules.php).
declare(strict_types=1);

$pageTitle  = 'Admissions';
$activePage = 'admissions-settings';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/application-form.php';
require_once __DIR__ . '/../../includes/admission-letter.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
[$letter, $sign, $isOwn] = admission_letter($pdo, $SCH);
$post = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim(str_replace(["\r\n", "\r"], "\n", $_POST[$k])) : '';

// The preview, in the frame beside the letter: the saved letter, or the text that is being written. Nothing is saved.
if (isset($_GET['preview'])) {
    require_once __DIR__ . '/../../includes/email-layout.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($csrf, $post('csrf_token'))) {
        [$usual, $usualSign] = admission_letter_default(school_info_is_first_school($SCH['name'] ?? ''));
        $letter = $post('letter') ?: $usual;
        $sign = $post('sign') ?: $usualSign;
    }
    $class = '';
    try {
        $class = (string) $pdo->query('SELECT class FROM classes WHERE status = 1 ORDER BY section_id, id LIMIT 1')->fetchColumn();
    } catch (PDOException $e) {
        // no classes yet
    }
    $values = admission_letter_values($SCH, 'Sample Child', $class ?: 'Primary 1', 'Female', 'ABC/' . date('Y') . '/0001', $term_name, $curr_session, 150000);
    $logo = email_logo_bytes();
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: default-src 'none'; img-src data:; style-src 'unsafe-inline'; frame-ancestors 'self'");
    echo email_render(email_parts_from_html('Admission Granted', admission_letter_email($letter, $sign, $values)), email_brand(), $logo ? 'data:image/jpeg;base64,' . base64_encode($logo) : '');
    exit;
}

$error = '';
$rules = $shown = application_rules($pdo, $SCH);
$ownRules = application_setting($pdo, 'application_rules');
$rulesNow = md5($ownRules . '|' . application_setting($pdo, 'application_quran'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $done = static function (string $text): void {
        $_SESSION['admissions_flash'] = $text;
        header('Location: admissions.php');
        exit;
    };
    $save = static function (array $values) use ($pdo): void {
        $st = $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
        foreach ($values as $k => $v) {
            $st->execute([$k, $v]);
        }
    };
    $action = $post('action');
    try {
        if (!hash_equals($csrf, $post('csrf_token'))) {
            $error = 'Your session expired. Please try again.';
        } elseif ($action === 'usual') {
            $save(['admission_letter' => '', 'admission_letter_sign' => '']);
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Acceptance letter set back to the usual words', 'settings/admissions.php', '');
            $done('Families now get the usual letter again.');
        } elseif ($action === 'letter') {
            $letter = $post('letter');
            $sign = $post('sign');
            $unknown = admission_letter_unknown_place($letter . "\n" . $sign);
            if ($letter === '') {
                $error = 'Please write the letter, or press "Use the usual letter".';
            } elseif (mb_strlen($letter) > 6000 || mb_strlen($sign) > 500) {
                $error = 'The letter can have up to 6,000 letters, and the last lines up to 500.';
            } elseif ($unknown !== '') {
                $error = "We do not know the place $unknown. Please use one of the places in the list, written the same way.";
            } else {
                $usual = admission_letter_default(school_info_is_first_school($SCH['name'] ?? ''));
                // The usual words are not kept as the school's own, so that they stay up to date.
                $save(['admission_letter' => $letter === $usual[0] ? '' : $letter, 'admission_letter_sign' => $sign === $usual[1] ? '' : $sign]);
                activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Acceptance letter changed', 'settings/admissions.php', mb_substr($letter, 0, 200));
                $done('Saved. Families get this letter from now on.');
            }
        } elseif ($action === 'form') {
            $quran = $post('quran');
            $sent = is_array($_POST['rule'] ?? null) ? $_POST['rule'] : [];
            $start = application_rule_start(school_info_is_first_school($SCH['name'] ?? ''));
            $new = [];
            foreach ($start as $k => $v) {
                $new[$k] = is_string($sent[$k] ?? null) ? $sent[$k] : $shown[$k];
                if (!isset(application_rule_choices($k)[$new[$k]])) {
                    $error = 'Please choose one of the answers.';
                }
            }
            if ($error === '' && !in_array($quran, ['auto', 'yes', 'no'], true)) {
                $error = 'Please choose one of the answers.';
            }
            if ($error === '') {
                $shown = $new; // stays on the page when it cannot be saved
                require_once __DIR__ . '/../../includes/admin-permissions.php';
                admin_perm_ensure($pdo);
                // One at a time: two people saving together must not wipe each other's choices.
                $pdo->beginTransaction();
                $pdo->exec("INSERT IGNORE INTO app_settings (name, value) VALUES ('application_rules', '')");
                $own = (string) $pdo->query("SELECT value FROM app_settings WHERE name = 'application_rules' FOR UPDATE")->fetchColumn();
                $keptQuran = (string) $pdo->query("SELECT value FROM app_settings WHERE name = 'application_quran'")->fetchColumn();
                if (!hash_equals(md5($own . '|' . $keptQuran), $post('seen'))) {
                    $pdo->rollBack();
                    $error = 'Someone else changed these choices while you had the page open, so yours were not saved. Your choices are still shown here. Press Save again to use them, or open the page again to see the others.';
                    $rulesNow = md5($own . '|' . $keptQuran);
                } else {
                    $changed = array_diff_assoc($new, $rules);
                    $diff = array_diff_assoc($new, $start);
                    $save(['application_rules' => $diff ? json_encode($diff) : '', 'application_quran' => $quran]);
                    $pdo->commit();
                    $list = [];
                    foreach ($changed as $k => $v) {
                        $list[] = "$k: $v";
                    }
                    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Admission form questions changed', 'settings/admissions.php', mb_substr(implode(', ', $list) . ($quran !== $keptQuran ? "; Qur'an questions: $quran" : ''), 0, 240));
                    $done('Saved. The admission form uses these choices from now on.');
                }
            }
        } elseif ($action === 'form_start') {
            $save(['application_rules' => '']);
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Admission form questions changed', 'settings/admissions.php', 'Back to the starting choices');
            $done('The admission form uses the starting choices again.');
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('admissions settings: ' . $e->getMessage());
        $error = 'Could not save. Please try again, or run Settings > Database update first.';
    }
}
$flash = (string) ($_SESSION['admissions_flash'] ?? '');
unset($_SESSION['admissions_flash']);
$quran = in_array($post('quran'), ['auto', 'yes', 'no'], true) ? $post('quran') : (application_setting($pdo, 'application_quran') ?: 'auto');
$autoShows = school_info_is_first_school($SCH['name'] ?? '') || application_has_islamiyyah($pdo);

$extraScripts = <<<'JS'
<script>
(function () {
  var form = document.getElementById('letterForm'), timer;
  function preview() { form.querySelector('[data-preview]').click(); }
  form.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(preview, 700); });
  /* A place from the list goes in where the writing mark is. */
  var last = document.getElementById('letter');
  form.addEventListener('focusin', function (e) { if (e.target.tagName === 'TEXTAREA') last = e.target; });
  form.querySelectorAll('[data-place]').forEach(function (b) {
    b.addEventListener('click', function () {
      last.setRangeText(b.dataset.place, last.selectionStart, last.selectionEnd, 'end');
      last.focus();
      preview();
    });
  });
  /* "Set all" in a group of questions, and the short count beside its name. */
  document.querySelectorAll('.rule-group').forEach(function (g) {
    var lists = [].slice.call(g.querySelectorAll('.rule-row select'));
    function count() {
      var n = { must: 0, ask: 0, no: 0 };
      lists.forEach(function (s) { n[s.value]++; });
      g.querySelector('.rule-sum').textContent = [n.must && n.must + ' must', n.ask && n.ask + ' may be left out', n.no && n.no + ' not asked'].filter(Boolean).join(', ');
    }
    g.addEventListener('change', count);
    g.querySelectorAll('[data-all]').forEach(function (b) {
      b.addEventListener('click', function () {
        lists.forEach(function (s) { if (s.querySelector('option[value="' + b.dataset.all + '"]')) s.value = b.dataset.all; });
        g.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
  });
})();
</script>
JS;

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead"><div>
      <h1 class="page-title">Admissions</h1>
      <p>The letter families get when their child is given a place, and the questions on the admission form.</p>
    </div><div class="phead-actions"><a class="btn btn-secondary" href="../academics/applications.php">Applications</a></div></div>
    <?php if ($flash !== ''): ?><div class="alert alert-success" role="status"><?= $h($flash) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= $h($error) ?></div><?php endif; ?>

    <form method="post" id="letterForm">
      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
      <section class="block">
        <header class="block-head"><h2>Acceptance letter</h2><span class="badge badge-<?= $isOwn ? 'success' : 'secondary' ?>"><?= $isOwn ? 'Your own words' : 'The usual words' ?></span></header>
        <div class="block-body">
          <p class="text-muted">This is emailed when you press "Grant admission". Leave an empty line to start a new paragraph.</p>
          <div class="row">
            <div class="col-lg-6">
              <div class="form-group">
                <label for="letter">The letter</label>
                <textarea class="form-control" id="letter" name="letter" rows="16" maxlength="6000" required><?= $h($letter) ?></textarea>
              </div>
              <div class="form-group">
                <label for="sign">The last lines, with the name of the person who signs</label>
                <textarea class="form-control" id="sign" name="sign" rows="3" maxlength="500"><?= $h($sign) ?></textarea>
              </div>
              <details class="fold mb-3" open><summary>Places that are filled in for each child</summary>
                <p class="text-muted small mb-2">Tap one to put it in the letter. A sentence is left out when its place has nothing to show, for example when there are no fees. In capitals, like {SCHOOL}, the words come in capitals.</p>
                <?php foreach (admission_letter_places() as $k => $what): ?>
                  <div class="d-flex align-items-center mb-2"><button type="button" class="btn btn-sm btn-secondary mr-2" data-place="{<?= $k ?>}">{<?= $k ?>}</button><span class="small"><?= $h($what) ?></span></div>
                <?php endforeach; ?>
              </details>
            </div>
            <div class="col-lg-6">
              <p class="mb-2"><strong>How it looks</strong> <span class="text-muted small">with a sample child</span></p>
              <iframe name="letterPreview" title="Preview of the acceptance letter" src="admissions.php?preview=1" style="width:100%;height:640px;border:1px solid var(--border);border-radius:var(--r-lg);background:#fff"></iframe>
              <button type="submit" class="btn btn-sm btn-secondary mt-2" formaction="admissions.php?preview=1" formtarget="letterPreview" formnovalidate data-preview>Show the preview</button>
            </div>
          </div>
          <div class="btn-row mt-3">
            <button type="submit" class="btn btn-primary" name="action" value="letter">Save the letter</button>
            <?php if ($isOwn): ?><button type="submit" class="btn btn-secondary" name="action" value="usual" formnovalidate onclick="return confirm('Put the usual letter back? Your own words will be removed.')">Use the usual letter</button><?php endif; ?>
          </div>
        </div>
      </section>
    </form>

    <form method="post" id="rulesForm" action="admissions.php#questions">
      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="seen" value="<?= $h($rulesNow) ?>">
      <section class="block" id="questions">
        <header class="block-head"><h2>Questions on the admission form</h2></header>
        <div class="block-body">
          <p class="text-muted">Choose what families must answer, may leave empty, or are not asked. The child's name, the class, and one parent with a phone number are always asked. This counts for the admissions page and for the form in the parent portal. Applications you already have stay as they are.</p>
          <?php foreach (application_rule_groups() as $group => [$title, $help, $keys]):
            $n = array_count_values(array_intersect_key($shown, $keys)); ?>
            <details class="fold mb-3 rule-group">
              <summary><?= $h($title) ?> <small class="text-muted rule-sum"><?= $h(implode(', ', array_filter([!empty($n['must']) ? $n['must'] . ' must' : '', !empty($n['ask']) ? $n['ask'] . ' may be left out' : '', !empty($n['no']) ? $n['no'] . ' not asked' : '']))) ?></small></summary>
              <?php if ($help !== ''): ?><p class="text-muted small mb-2"><?= $h($help) ?></p><?php endif; ?>
              <?php if ($group === 'islamic'): ?>
                <div class="form-group"><label for="quran">When are these asked?</label>
                  <select class="form-control" id="quran" name="quran">
                    <?php foreach (['auto' => 'When the school has Islamiyyah classes (now: ' . ($autoShows ? 'asked' : 'not asked') . ')', 'yes' => 'Always', 'no' => 'Never'] as $k => $words): ?><option value="<?= $k ?>"<?= $quran === $k ? ' selected' : '' ?>><?= $h($words) ?></option><?php endforeach; ?>
                  </select></div>
              <?php elseif (count($keys) > 2): ?>
                <div class="rule-all" role="group" aria-label="Set all in this group"><span class="text-muted small">Set all:</span>
                  <?php foreach (['must' => $group === 'documents' ? 'Must be sent' : 'Must be answered', 'ask' => $group === 'documents' ? 'May be sent' : 'May be left empty', 'no' => 'Not asked'] as $k => $words): ?><button type="button" class="btn btn-sm btn-secondary" data-all="<?= $k ?>"><?= $words ?></button><?php endforeach; ?></div>
              <?php endif; ?>
              <?php foreach ($keys as $key => $words): ?>
                <div class="rule-row"><label for="r_<?= $key ?>"><?= $h($words) ?></label>
                  <select class="form-control" id="r_<?= $key ?>" name="rule[<?= $key ?>]"><?php foreach (application_rule_choices($key) as $v => $label): ?><option value="<?= $v ?>"<?= $shown[$key] === $v ? ' selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?></select></div>
              <?php endforeach; ?>
            </details>
          <?php endforeach; ?>
          <div class="btn-row mt-3">
            <button type="submit" class="btn btn-primary" name="action" value="form">Save the questions</button>
            <?php if ($ownRules): ?><button type="submit" class="btn btn-secondary" name="action" value="form_start" onclick="return confirm('Go back to the starting choices? The choices you made for the questions and documents will be removed.')">Use the starting choices</button><?php endif; ?>
          </div>
        </div>
      </section>
    </form>
    <style>
      .rule-row { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem 1rem; padding: .625rem 0; border-top: 1px solid var(--border); }
      .rule-row label { flex: 1 1 14rem; margin: 0; }
      .rule-row select { flex: 0 1 15rem; min-height: 44px; }
      .rule-all { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; padding-bottom: .75rem; }
      .rule-all .btn { min-height: 44px; }
      .rule-sum { margin-left: .5rem; font-weight: 400; }
      @media (max-width: 575.98px) { .rule-row select { flex: 1 1 100%; } .rule-sum { display: block; margin-left: 0; } }
    </style>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
