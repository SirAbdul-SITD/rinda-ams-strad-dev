<?php
// Settings > Student portal: on or off, which classes, which parts, and the results / library choices.
// Nothing about the portal exists for anyone until it is turned on here. Turning it off keeps everything students did.
declare(strict_types=1);

$pageTitle  = 'Student portal';
$activePage = 'student-portal';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/student-portal.php';
require_once __DIR__ . '/../../includes/entrance-practice.php';

$csrf = $_SESSION['csrf_token'];
$classes = sp_all_classes($pdo);
$staff = $pdo->query("SELECT id, TRIM(CONCAT(first_name, ' ', last_name)) AS name FROM staffs WHERE status = 1 ORDER BY first_name, last_name")->fetchAll(PDO::FETCH_KEY_PAIR);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = static function (string $type, string $msg): void {
        $_SESSION['sp_settings_flash'] = [$type, $msg];
        header('Location: student-portal.php');
        exit;
    };
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($csrf, $_POST['csrf_token'])) {
        $back('danger', 'Your session expired. Please try again.');
    }
    $on = !empty($_POST['on']);
    $wasOn = sp_ready($pdo);
    $ids = array_values(array_intersect(array_keys($classes), array_map('intval', is_array($_POST['classes'] ?? null) ? $_POST['classes'] : [])));
    if ($on && !$ids) {
        $back('danger', 'Choose at least one class before turning the portal on.');
    }
    $parts = is_array($_POST['parts'] ?? null) ? $_POST['parts'] : [];
    $features = [];
    foreach (SP_FEATURES as $k => $x) {
        $features[$k] = isset($parts[$k]) ? 1 : 0;
    }
    // Common Entrance practice: saved only when it was changed here, and not over somebody else's change.
    $entrance = null;
    if (is_string($_POST['entrance_was'] ?? null)) {
        $chosen = array_values(array_intersect(array_keys($classes), array_map('intval', is_array($_POST['entrance_classes'] ?? null) ? $_POST['entrance_classes'] : [])));
        $new = ce_setting_text(!empty($_POST['entrance']), $chosen, $classes);
        if ($new !== $_POST['entrance_was']) {
            if (ce_setting_now($pdo, $classes) !== $_POST['entrance_was']) {
                $back('warning', 'Common Entrance practice was changed by someone else since you opened this page. Nothing was saved. Please look at it again.');
            }
            if (!empty($_POST['entrance']) && !$chosen) {
                $back('danger', 'Choose at least one class for Common Entrance practice, or turn it off. Nothing was saved.');
            }
            $entrance = $new;
        } elseif (!isset(sp_settings($pdo)['sp_entrance']) && (bool) $features['practice'] !== ce_setting($pdo)['on']) {
            $entrance = $new; // it went along with exam practice until now: keep what the page showed
        }
    }
    $lib = array_values(array_intersect(array_keys($staff), array_map('intval', is_array($_POST['librarians'] ?? null) ? $_POST['librarians'] : [])));
    $oldLib = sp_list($pdo, 'sp_librarians');
    try {
        if ($on) {
            sp_ensure($pdo);
        }
        sp_save($pdo, 'sp_classes', json_encode($ids));
        sp_save($pdo, 'sp_features', json_encode($features));
        sp_save($pdo, 'sp_hide_unpaid', empty($_POST['hide_unpaid']) ? '0' : '1');
        sp_save($pdo, 'sp_librarians', json_encode($lib));
        if ($entrance !== null) {
            sp_save($pdo, 'sp_entrance', $entrance);
        }
        sp_save($pdo, 'sp_on', $on ? '1' : '0'); // last, so the portal never opens half set up
    } catch (Throwable $e) {
        error_log('student portal settings: ' . $e->getMessage());
        $back('danger', 'Could not save. Please try again, or run Settings > Database update first.');
    }
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Student portal settings changed', 'settings/student-portal.php',
        ($on ? 'On' : 'Off') . ', classes: ' . (implode(', ', array_map(static fn($i) => $classes[$i]['class'], $ids)) ?: 'none')
        . ($entrance !== null ? '. Common Entrance practice: ' . (empty($_POST['entrance']) ? 'off' : implode(', ', array_map(static fn($i) => $classes[$i]['class'], $chosen))) : ''));
    // Turning the portal or the library on or off tells nobody; being chosen or taken off does.
    if ($on && $features['library']) {
        require_once __DIR__ . '/../../includes/notices.php';
        $page = 'academics/library.php';
        notice($pdo, 'duty', 'staff', array_diff($lib, $oldLib), 'Library', 'You now look after the library. Requests from students come to you.', ['staffs' => $page, 'admin' => $page], 'library');
        notice($pdo, 'duty', 'staff', array_intersect(array_diff($oldLib, $lib), array_keys($staff)), 'Library', 'You no longer look after the library.', ['staffs' => notice_page('staffs'), 'admin' => notice_page('admin')], 'library');
    }
    $back('success', $on ? 'Saved. The student portal is on.' . ($wasOn ? '' : ' Next: make PINs for the classes and give out the slips.') : 'Saved. The student portal is off: nobody can sign in to it. Everything students did is kept.');
}

$flash = $_SESSION['sp_settings_flash'] ?? null;
unset($_SESSION['sp_settings_flash']);
$isOn = sp_ready($pdo);
$set = sp_settings($pdo);
$features = json_decode($set['sp_features'] ?? '', true) ?: [];
try { // an earlier upload form also had a "for students" box, so some old files may be ticked already
    $shared = (int) $pdo->query('SELECT COUNT(*) FROM files WHERE for_students = 1')->fetchColumn();
} catch (Throwable $e) {
    $shared = 0; // no such column at this school
}
$librarians = sp_list($pdo, 'sp_librarians');
require_once __DIR__ . '/../../includes/account-security.php';
$url = acct_app_url('student');

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
$tick = static fn(string $id, string $name, string $value, bool $checked, string $label, string $help = '', string $attr = '') => '<div class="custom-control custom-checkbox mb-2"><input type="checkbox" class="custom-control-input" id="' . $id . '" name="' . $name
    . '" value="' . sp_h($value) . '"' . ($checked ? ' checked' : '') . $attr . '><label class="custom-control-label" for="' . $id . '">' . sp_h($label) . ($help !== '' ? ' <small class="text-muted d-block">' . sp_h($help) . '</small>' : '') . '</label></div>';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead">
      <div>
        <h1 class="page-title">Student portal</h1>
        <p>Students see their own lessons, homework, tests and results. They never see fees, addresses, health details or other students' records.</p>
      </div>
      <?php if ($isOn): ?><div class="phead-actions"><a class="btn btn-secondary" href="../academics/student-pins.php">Student PINs</a></div><?php endif; ?>
    </div>
    <?php if ($flash): ?><div class="alert alert-<?= sp_h($flash[0]) ?>" role="status"><?= sp_h($flash[1]) ?></div><?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= sp_h($csrf) ?>">
      <section class="block">
        <header class="block-head"><h2>Open or closed</h2><span class="badge badge-<?= $isOn ? 'success' : 'secondary' ?>"><?= $isOn ? 'On' : 'Off' ?></span></header>
        <div class="block-body">
          <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="spOn" name="on" value="1" <?= $isOn ? 'checked' : '' ?>>
            <label class="custom-control-label" for="spOn">The student portal is on <small class="text-muted d-block">Students of the classes below can sign in at <?= sp_h($url) ?>. Turn it off at any time: nothing is deleted.</small></label>
          </div>
        </div>
      </section>

      <section class="block">
        <header class="block-head"><h2>Classes</h2><button type="button" class="btn btn-sm btn-secondary" id="spSuggest">Primary 4 and up</button></header>
        <div class="block-body">
          <p class="text-muted">We suggest Primary 4 and up. Parents of younger children follow everything in the parent portal.</p>
          <div class="row">
            <?php foreach ($classes as $c): ?>
              <div class="col-sm-6 col-lg-4"><?= $tick('spc' . $c['id'], 'classes[]', (string) $c['id'], $c['on'], $c['class'], $c['students'] . ' student' . ($c['students'] === 1 ? '' : 's'), ' data-level="' . (int) $c['level'] . '"') ?></div>
            <?php endforeach; ?>
          </div>
          <?php if (!$classes): ?><p class="mb-0">Add your classes first in Academics.</p><?php endif; ?>
        </div>
      </section>

      <section class="block">
        <header class="block-head"><h2>What students can use</h2></header>
        <div class="block-body">
          <p class="text-muted">Homework, materials, timetable, attendance, events, results and the ID card are always there. Choose the rest:</p>
          <?php if ($shared): ?><p class="text-muted"><?= $shared === 1 ? '1 learning material is' : number_format($shared) . ' learning materials are' ?> marked to show to students. Look through them in <a href="../lms/materials.php">Materials</a> before you turn the portal on: older ones may have been marked long ago.</p><?php endif; ?>
          <?php foreach (SP_FEATURES as $k => [$name, $help]): ?>
            <?= $tick('spf' . $k, "parts[$k]", '1', (bool) ($features[$k] ?? true), $name, $help) ?>
          <?php endforeach; ?>
        </div>
      </section>

      <?php $ce = ce_setting($pdo); $ceOn = static fn(array $c): bool => $ce['classes'] === null ? ce_usual_class($c['class']) : in_array($c['id'], $ce['classes'], true); ?>
      <section class="block" id="entrance">
        <header class="block-head"><h2>Common Entrance practice</h2></header>
        <div class="block-body">
          <p class="text-muted">About <?= number_format(intdiv(array_sum(array_map(static fn($b) => count($b['questions']), ce_banks())), 50) * 50) ?> ready questions for the National Common Entrance: English, Mathematics, Quantitative and Verbal Reasoning, Science, National Values and Vocational Aptitude. They were written for Rinda and are not past questions. Pupils are marked at once; nothing counts for a report card. Parents see how their child does, and teachers see their own classes.</p>
          <input type="hidden" name="entrance_was" value="<?= sp_h(ce_setting_now($pdo, $classes)) ?>">
          <div class="custom-control custom-switch mb-3">
            <input type="checkbox" class="custom-control-input" id="ceOn" name="entrance" value="1" <?= $ce['on'] ? 'checked' : '' ?>>
            <label class="custom-control-label" for="ceOn">Pupils can practise for the Common Entrance <small class="text-muted d-block">Only in the classes ticked here, and only where the student portal is open.</small></label>
          </div>
          <div class="row">
            <?php foreach ($classes as $c): ?>
              <div class="col-sm-6 col-lg-4"><?= $tick('cec' . $c['id'], 'entrance_classes[]', (string) $c['id'], $ceOn($c), $c['class'], $ceOn($c) && !$c['on'] ? 'The student portal is not open for this class' : '') ?></div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <section class="block">
        <header class="block-head"><h2>Results</h2></header>
        <div class="block-body">
          <p class="text-muted">Students see a result only after the school has released it, like parents.</p>
          <?= $tick('spUnpaid', 'hide_unpaid', '1', ($set['sp_hide_unpaid'] ?? '') === '1', 'Hide results from a student whose fees are not fully paid', 'Fee invoices of every term count, also of later terms. School services such as lunch or the bus do not count. The student only sees "Please ask your parent to contact the school office". Fees are never mentioned to the child.') ?>
        </div>
      </section>

      <section class="block">
        <header class="block-head"><h2>Librarians</h2></header>
        <div class="block-body">
          <p class="text-muted">You and the admins can always run the library. Staff ticked here can run it from the staff portal too.</p>
          <details class="fold"<?= $librarians ? ' open' : '' ?>><summary><?= $librarians ? count($librarians) . ' chosen' : 'Choose staff' ?></summary>
            <div class="row pb-2">
              <?php foreach ($staff as $id => $name): ?><div class="col-sm-6 col-lg-4"><?= $tick('spl' . (int) $id, 'librarians[]', (string) $id, in_array((int) $id, $librarians, true), $name) ?></div><?php endforeach; ?>
            </div>
          </details>
        </div>
      </section>
      <button type="submit" class="btn btn-primary">Save</button>
    </form>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
document.getElementById('spSuggest').addEventListener('click', function () {
  document.querySelectorAll('[data-level]').forEach(function (c) { c.checked = +c.dataset.level >= 4; });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
