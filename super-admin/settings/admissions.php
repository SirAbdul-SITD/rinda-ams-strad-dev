<?php
// Settings > Admissions: the acceptance letter that families get when a child is given a place,
// and whether the admission form asks about juz, huruf and the Qur'an.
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
            if (!in_array($quran, ['auto', 'yes', 'no'], true)) {
                $error = 'Please choose one of the answers.';
            } else {
                $save(['application_quran' => $quran]);
                activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Admission form questions changed', 'settings/admissions.php', "Qur'an questions: $quran");
                $done(application_quran_questions($pdo, $SCH) ? "Saved. The form asks the Qur'an questions." : "Saved. The form does not ask the Qur'an questions.");
            }
        }
    } catch (PDOException $e) {
        error_log('admissions settings: ' . $e->getMessage());
        $error = 'Could not save. Please try again, or run Settings > Database update first.';
    }
}
$flash = (string) ($_SESSION['admissions_flash'] ?? '');
unset($_SESSION['admissions_flash']);
$quran = application_setting($pdo, 'application_quran') ?: 'auto';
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

    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
      <section class="block">
        <header class="block-head"><h2>Qur'an questions on the admission form</h2></header>
        <div class="block-body">
          <p class="text-muted">"Juz memorised", "Know your huruf?" and "Can blend the Qur'an?"</p>
          <?php foreach (['auto' => ['Ask them when the school has Islamiyyah classes', $autoShows ? 'Right now they are asked.' : 'Right now they are not asked.'], 'yes' => ['Always ask them', ''], 'no' => ['Never ask them', '']] as $k => [$label, $help]): ?>
            <div class="custom-control custom-radio mb-2"><input type="radio" class="custom-control-input" id="quran-<?= $k ?>" name="quran" value="<?= $k ?>"<?= $quran === $k ? ' checked' : '' ?>>
              <label class="custom-control-label" for="quran-<?= $k ?>"><?= $h($label) ?><?= $help !== '' ? ' <small class="text-muted d-block">' . $h($help) . '</small>' : '' ?></label></div>
          <?php endforeach; ?>
          <button type="submit" class="btn btn-primary mt-2" name="action" value="form">Save</button>
        </div>
      </section>
    </form>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
