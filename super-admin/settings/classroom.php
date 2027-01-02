<?php
// Settings > Classroom: one page for each subject (includes/classroom.php). Off until it is turned on here; turning it off deletes nothing.
declare(strict_types=1);

$pageTitle  = 'Classroom';
$activePage = 'classroom';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/classroom.php';
require_once __DIR__ . '/../../includes/activity-log.php';

$csrf = $_SESSION['csrf_token'];
$options = [
    'ask' => ['Students can ask the teacher', 'Only the teacher and the office see the question. It comes in the teacher\'s Student messages, and the answer in the student\'s Messages.'],
    'parents' => ['Parents can see the class pages', 'They can read, not write. They see announcements, homework, materials for parents and online classes, never comments of students.'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = static function (string $type, string $msg): void {
        $_SESSION['cr_settings_flash'] = [$type, $msg];
        header('Location: classroom.php');
        exit;
    };
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($csrf, $_POST['csrf_token'])) {
        $back('danger', 'Your session expired. Please try again.');
    }
    $on = !empty($_POST['on']);
    $some = ($_POST['which'] ?? 'all') === 'some';
    $ids = array_values(array_intersect(array_map('intval', is_array($_POST['classes'] ?? null) ? $_POST['classes'] : []), array_keys(sp_all_classes($pdo))));
    if ($on && $some && !$ids) {
        $back('danger', 'Choose at least one class, or all classes. Nothing was saved.');
    }
    $was = (sp_settings($pdo)['cr_on'] ?? '') === '1';
    try {
        if ($on) {
            foreach (CR_TABLES as $sql) { // always looks: after a partial restore they may be gone
                table_make($pdo, $sql);
            }
            cr_ensure($pdo);
        }
        sp_save($pdo, 'cr_classes', $some ? (string) json_encode($ids) : 'all');
        foreach (['ask', 'parents', 'comments'] as $k) {
            sp_save($pdo, 'cr_' . $k, empty($_POST[$k]) ? '0' : '1');
        }
        sp_save($pdo, 'cr_on', $on ? '1' : '0'); // last, so it never opens without its tables
    } catch (Throwable $e) {
        error_log('classroom settings: ' . $e->getMessage());
        $back('danger', 'Could not save. Please try again, or run Settings > Database update first.');
    }
    $said = implode(', ', array_keys(array_filter(['questions' => !empty($_POST['ask']), 'parents' => !empty($_POST['parents']), 'open comments' => !empty($_POST['comments'])])));
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Classroom style ' . ($on ? 'on' : 'off'), 'settings/classroom.php', ($some ? count($ids) . ' classes' : 'All classes') . ($said !== '' ? '; on: ' . $said : ''));
    $back('success', $on ? ($was ? 'Saved.' : 'Classroom style is on. Teachers find the pages under My Classes, students under Classes.') : ($was ? 'Classroom style is off. Nobody sees the class pages now. Everything in them is kept.' : 'Saved. Classroom style is off.'));
}

$flash = $_SESSION['cr_settings_flash'] ?? null;
unset($_SESSION['cr_settings_flash']);
$set = sp_settings($pdo);
$isOn = ($set['cr_on'] ?? '') === '1';
$chosen = cr_classes($pdo);
$classes = sp_all_classes($pdo);
$portal = sp_ready($pdo);
$switch = static fn(string $name, string $label, string $help, bool $checked): string => '<div class="custom-control custom-switch mb-3"><input type="checkbox" class="custom-control-input" id="cr_' . $name . '" name="' . $name . '" value="1"' . ($checked ? ' checked' : '') . '>'
    . '<label class="custom-control-label" for="cr_' . $name . '">' . sp_h($label) . ' <small class="text-muted d-block">' . sp_h($help) . '</small></label></div>';

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead">
      <div><h1 class="page-title">Classroom</h1><p>One page for each subject, with everything the teacher gives.</p></div>
      <?php if ($isOn): ?><div class="phead-actions"><a class="btn btn-secondary" href="../lms/class-pages.php">See the class pages</a></div><?php endif; ?>
    </div>
    <?php if ($flash): ?><div class="alert alert-<?= sp_h($flash[0]) ?>" role="status"><?= sp_h($flash[1]) ?></div><?php endif; ?>
    <?php if (!$portal): ?><div class="alert alert-info">The student portal is off, so students cannot open class pages yet. You can turn it on in <a href="student-portal.php">Student portal</a>.</div><?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= sp_h($csrf) ?>">
      <section class="block">
        <header class="block-head"><h2>On or off</h2><span class="badge badge-<?= $isOn ? 'success' : 'secondary' ?>"><?= $isOn ? 'On' : 'Off' ?></span></header>
        <div class="block-body">
          <?= $switch('on', 'Use classroom style', 'Students and teachers get their classes as pages. Homework, materials and tests stay where they are. Work is shown by week, with the topic from your scheme of work. Turn it off at any time: nothing is deleted.', $isOn) ?>
        </div>
      </section>
      <section class="block">
        <header class="block-head"><h2>Which classes</h2></header>
        <div class="block-body">
          <div class="custom-control custom-radio mb-2"><input type="radio" class="custom-control-input" id="crAll" name="which" value="all"<?= $chosen === null ? ' checked' : '' ?>><label class="custom-control-label" for="crAll">All classes</label></div>
          <div class="custom-control custom-radio mb-3"><input type="radio" class="custom-control-input" id="crSome" name="which" value="some"<?= $chosen !== null ? ' checked' : '' ?>><label class="custom-control-label" for="crSome">Only these classes</label></div>
          <div class="row" id="crList"<?= $chosen === null ? ' hidden' : '' ?>>
            <?php foreach ($classes as $c): ?>
              <div class="col-sm-6 col-lg-4"><div class="custom-control custom-checkbox mb-2"><input type="checkbox" class="custom-control-input" id="crc<?= $c['id'] ?>" name="classes[]" value="<?= $c['id'] ?>"<?= $chosen !== null && in_array($c['id'], $chosen, true) ? ' checked' : '' ?>>
                <label class="custom-control-label" for="crc<?= $c['id'] ?>"><?= sp_h($c['class']) ?><?= $portal && !$c['on'] ? ' <small class="text-muted d-block">The student portal is not open for this class</small>' : '' ?></label></div></div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
      <section class="block">
        <header class="block-head"><h2>Who can do what</h2></header>
        <div class="block-body">
          <?php foreach ($options as $k => [$label, $help]) { echo $switch($k, $label, $help, ($set['cr_' . $k] ?? ($isOn || isset($set['cr_on']) ? '' : ($k === 'ask' ? '1' : ''))) === '1'); } ?>
          <?php if ($portal && !sp_feature($pdo, 'messages')): ?><p class="text-muted">Questions need "Messages with teachers", which is switched off in <a href="student-portal.php">Student portal</a>.</p><?php endif; ?>
        </div>
      </section>
      <section class="block">
        <header class="block-head"><h2>Open comments</h2></header>
        <div class="block-body">
          <?= $switch('comments', 'Students can comment under announcements', 'The whole class sees what a student writes. Teachers can remove any comment, or close comments under one announcement. The office can read everything, also what was removed.', ($set['cr_comments'] ?? '') === '1') ?>
        </div>
      </section>
      <button type="submit" class="btn btn-primary">Save</button>
    </form>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
document.querySelectorAll('[name=which]').forEach(function (r) {
  r.addEventListener('change', function () { document.getElementById('crList').hidden = document.getElementById('crAll').checked; });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
