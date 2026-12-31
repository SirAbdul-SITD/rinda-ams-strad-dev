<?php
// Settings > Lesson notes: are the ready-made lesson notes there for the teachers, and may one be used without a change,
// and does the 2025 curriculum come first where there are notes for both.
// Switching them off deletes nothing: notes teachers made from them stay.
declare(strict_types=1);

$pageTitle  = 'Lesson notes';
$activePage = 'lesson-notes-settings';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/lesson-library-on.php';

$csrf = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = static function (string $type, string $msg): void {
        $_SESSION['lib_flash'] = [$type, $msg];
        header('Location: lesson-notes.php');
        exit;
    };
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($csrf, $_POST['csrf_token'])) {
        $back('danger', 'Your session expired. Please try again.');
    }
    $on = !empty($_POST['lib_on']);
    $asIs = !empty($_POST['lib_as_is']);
    $new = !empty($_POST['lib_new']);
    try {
        lib_setting_set($pdo, 'lib_on', $on);
        lib_setting_set($pdo, 'lib_as_is', $asIs);
        lib_setting_set($pdo, 'lib_new', $new);
    } catch (Throwable $e) {
        error_log('lesson note settings: ' . $e->getMessage());
        $back('danger', 'Could not save. Please try again, or run Settings > Database update first.');
    }
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Ready-made notes setting', 'settings/lesson-notes.php',
        'Ready-made notes ' . ($on ? 'on' : 'off') . ', without a change ' . ($asIs ? 'allowed' : 'not allowed') . ', 2025 curriculum first ' . ($new ? 'on' : 'off'));
    $back('success', !$on ? 'Saved. Teachers do not see the ready-made notes now. Notes they made from them stay.'
        : ($asIs ? 'Saved. Teachers can change a ready-made note or use it as it is.' : 'Saved. Teachers must change a ready-made note before they send it for approval.'));
}

$flash = $_SESSION['lib_flash'] ?? null;
unset($_SESSION['lib_flash']);
$isOn = lib_on($pdo);
$asIs = lib_setting($pdo, 'lib_as_is');
$new = lib_setting($pdo, 'lib_new');

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead">
      <div>
        <h1 class="page-title">Lesson notes</h1>
        <p>Rinda has ready-made lesson notes, week by week. A teacher can change one, use it as it is, or write their own.</p>
      </div>
      <?php if (lib_open($pdo)): ?><div class="phead-actions"><a class="btn btn-secondary" href="../lms/lesson-library.php">See the notes</a></div><?php endif; ?>
    </div>
    <?php if ($flash): ?><div class="alert alert-<?= ui_e($flash[0]) ?>" role="status"><?= ui_e($flash[1]) ?></div><?php endif; ?>

    <form method="post" class="block">
      <input type="hidden" name="csrf_token" value="<?= ui_e($csrf) ?>"><input type="hidden" name="action" value="save">
      <header class="block-head"><h2>Ready-made notes</h2><span class="badge badge-<?= $isOn ? 'success' : 'secondary' ?>"><?= $isOn ? 'On' : 'Off' ?></span></header>
      <div class="block-body">
        <div class="custom-control custom-switch mb-3">
          <input type="checkbox" class="custom-control-input" id="libOn" name="lib_on" value="1" <?= $isOn ? 'checked' : '' ?>>
          <label class="custom-control-label" for="libOn">Ready-made lesson notes <small class="text-muted d-block">Teachers find them beside their own notes, on the New lesson note form and on the scheme of work.</small></label>
        </div>
        <div class="custom-control custom-switch mb-3">
          <input type="checkbox" class="custom-control-input" id="libAsIs" name="lib_as_is" value="1" <?= $asIs ? 'checked' : '' ?>>
          <label class="custom-control-label" for="libAsIs">Teachers may use a ready-made note without changing it <small class="text-muted d-block">When this is off, a teacher must change something in a ready-made note before it can be sent for approval.</small></label>
        </div>
        <div class="custom-control custom-switch mb-3">
          <input type="checkbox" class="custom-control-input" id="libNew" name="lib_new" value="1" <?= $new ? 'checked' : '' ?>>
          <label class="custom-control-label" for="libNew">Offer the 2025 curriculum notes first <small class="text-muted d-block">Where a subject has notes for both the 2025 and the older curriculum, teachers get those of 2025 first and can still open the older ones.</small></label>
        </div>
        <?php if (!is_file(LIB_DIR . '/index.json')): ?><p class="text-muted">There are no ready-made notes on this website yet.</p><?php endif; ?>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
    <p class="text-muted">While they are on, whoever approves a lesson note sees whether it came from the ready-made notes, and whether the teacher changed it.</p>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
