<?php
/**
 * Copy assessment types from one class to many, the same page in super-admin/assessments and admin/assessments
 * (copy-types.php). A class that has types or marks is never touched.
 */
declare(strict_types=1);

require_once __DIR__ . '/bulk-setup-ui.php';
require_once __DIR__ . '/admin-permissions.php';

$h = 'dash_h';
$me = 'copy-types.php';
$admin = ui_here()['portal'] === 'admin';
if ($admin && !admin_can($pdo, 'assessment_types')) { // the same switch as on Assessment Types
    $_SESSION['atype_flash'] = ['type' => 'warning', 'message' => 'Changing assessment types is switched off for admins. Ask the super admin to allow it in Settings > Permissions.'];
    bulk_go('assessment-types.php');
}
$classes = bulk_classes($pdo);
$flash = bulk_flash();
$step = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string) ($_POST['step'] ?? '') : '';
$from = isset($classes[(int) ($_GET['from'] ?? 0)]) ? (int) $_GET['from'] : 0;
$to = [];
$types = bulk_types($pdo);

if ($step !== '') {
    $wrong = bulk_post_problem();
    $sent = bulk_input();
    if ($sent !== null) {
        $from = is_scalar($sent['from'] ?? null) && isset($classes[(int) $sent['from']]) ? (int) $sent['from'] : 0;
        $to = array_values(array_diff(bulk_ids($sent['classes'] ?? [], $classes), [$from]));
    } elseif ($wrong === '') {
        $wrong = 'That could not be read. Please try again.';
    }
    if ($wrong === '') {
        $wrong = !$from || empty($types[$from]) ? 'Choose a class that has assessment types.' : (!$to ? 'Tick at least one class.' : '');
    }
    if ($wrong === '' && $step === 'save') {
        $skip = array_filter(is_array($sent['skip'] ?? null) ? $sent['skip'] : [], 'is_string'); // "class id-0": taken off on the preview
        $go = array_values(array_filter($to, static fn($c) => !in_array("$c-0", $skip, true)));
        $flash = bulk_once((string) ($_POST['key'] ?? ''), static fn() => bulk_types_save($pdo, $from, $go, (int) $user_id));
        if (empty($flash['failed'])) {
            bulk_flash($flash);
            bulk_go($me);
        }
        $step = 'preview';
    }
    if ($wrong !== '') {
        $flash = ['type' => 'danger', 'message' => $wrong];
        $step = 'edit';
    }
}

$pageTitle = 'Copy assessment types';
$activePage = 'copy-types';
$extraScripts = '';
require __DIR__ . '/bulk-setup-top.php';
$plan = bulk_types_plan($pdo, array_keys($classes));

if ($step === 'preview'):
    $copy = $types[$from];
    $cells = [];
    $n = 0;
    foreach ($to as $c) {
        $state = $plan[$c];
        $n += $state === 'copy' ? 1 : 0;
        $cells[$c][0] = $state === 'copy' ? ['kind' => 'new', 'word' => bulk_types_text($copy)]
            : ['kind' => 'none', 'word' => 'Has its own, not changed', 'small' => $state === 'own' ? bulk_types_text($types[$c]) : 'Marks are recorded for it'];
    }
    echo dash_header('Check before saving', 'Copied from ' . $classes[$from]['class'] . '. Nothing is saved yet.');
    echo bulk_alert($flash); ?>
    <section class="block">
      <header class="block-head"><h2>What each class will have</h2><p><?= $n ? 'Untick a class you do not want.' : 'These classes have their own already, so there is nothing to copy.' ?></p></header>
      <div class="block-body bk-types"><?= bulk_grid($classes, [0 => 'Assessment types'], $cells) ?></div>
    </section>
    <form method="post" action="<?= $me ?>" class="bk-actions" data-preview>
      <?= bulk_fields(['from' => $from, 'classes' => $to, 'skip' => []], bin2hex(random_bytes(8))) ?>
      <span class="bk-count"><?= $h(bulk_n(count($copy), 'assessment type')) ?> for each class</span>
      <button class="btn btn-outline-secondary" name="step" value="edit" formnovalidate>Change</button>
      <?php if ($n): ?><button class="btn btn-primary" name="step" value="save" data-save="Copy to|class|classes">Copy to <?= $h(bulk_n($n, 'class', 'classes')) ?></button><?php endif; ?>
    </form>
    <?php

else:
    echo dash_header('Copy assessment types', 'Set up one class, then give other classes the same C.A.s and exam.', '<a class="btn btn-outline-secondary" href="assessment-types.php">Assessment types</a>');
    echo bulk_alert($flash);
    $some = array_values(array_filter(array_keys($classes), static fn($c) => !empty($types[$c])));
    $free = count(array_keys($plan, 'copy', true));
    if (!$some): ?>
      <section class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-sliders" aria-hidden="true"></i></span><h3>No assessment types yet</h3><p>Set up the C.A.s and exam of one class first. Then copy them to the others here.</p><a class="btn btn-primary" href="assessment-types.php">Set up a class</a></div></section>
    <?php elseif (!$free): ?>
      <section class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-check" aria-hidden="true"></i></span><h3>Every class has its own</h3><p>All your classes have assessment types or marks already, so nothing can be copied over them. You can change a class by itself.</p><a class="btn btn-primary" href="assessment-types.php">Assessment types</a></div></section>
    <?php else:
    $notes = [];
    foreach ($plan as $c => $state) {
        $notes[$c] = $c === $from ? ['copied from here', false] : ($state === 'copy' ? ['nothing yet', true] : [$state === 'own' ? 'has its own' : 'has marks', false]);
    } ?>
    <form method="post" action="<?= $me ?>" id="bulkForm" data-guard="<?= $step === 'edit' ? 'unsaved' : '' ?>">
      <?= bulk_fields([]) ?>
      <input type="hidden" name="step" value="preview">
      <section class="block">
        <header class="block-head"><h2>1. Copy from</h2></header>
        <div class="block-body"><div class="bk-pick"><label for="from">Class</label><select class="form-control" id="from" name="how"><option value="0">Choose a class…</option><?= bulk_class_options($classes, $from, $some) ?></select></div>
          <?php if ($from && !empty($types[$from])): ?><p class="mt-3 mb-0"><?= $h(bulk_types_text($types[$from])) ?></p><?php endif; ?></div>
      </section>
      <?php if ($from && !empty($types[$from])): ?>
        <section class="block">
          <header class="block-head"><h2>2. Copy to</h2><p>Classes with their own types or marks are never changed.</p></header>
          <div class="block-body"><?= bulk_class_picker($classes, $to, $notes) ?></div>
        </section>
        <div class="bk-actions"><span class="bk-count" data-count aria-live="polite"></span><button class="btn btn-primary">See what will be copied</button></div>
      <?php endif; ?>
    </form>
    <?php $extraScripts = '<script>
(function () {
  var B = Bulk, f = document.getElementById("bulkForm"), s = document.getElementById("from");
  s.addEventListener("change", function () { location.href = "' . $me . '?from=" + s.value; });
  if (!f.querySelector("[data-count]")) return;
  B.form(f, function () { var c = B.classes(); return c.length ? { from: ' . $from . ', classes: c } : "Tick at least one class."; }, function () { f.querySelector("[data-count]").textContent = B.many(B.classes().length, "class", "classes"); });
})();
</script>';
    endif;
endif;
require __DIR__ . '/bulk-setup-bottom.php';
