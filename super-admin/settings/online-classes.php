<?php
// Settings > Online classes: one switch. Nothing about online classes exists for anyone until it is turned on here.
// Turning it off keeps every class and who joined.
declare(strict_types=1);

$pageTitle  = 'Online classes';
$activePage = 'online-classes';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/online-classes-ui.php';

$csrf = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = static function (string $type, string $msg): void {
        $_SESSION['oc_settings_flash'] = [$type, $msg];
        header('Location: online-classes.php');
        exit;
    };
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($csrf, $_POST['csrf_token'])) {
        $back('danger', 'Your session expired. Please try again.');
    }
    $on = !empty($_POST['on']);
    try {
        if ($on) {
            foreach (OC_TABLES as $sql) { // always looks: after a partial restore they may be gone
                $pdo->exec($sql);
            }
            oc_ensure($pdo);
        }
        sp_save($pdo, 'oc_on', $on ? '1' : '0'); // last, so it never opens without its tables
    } catch (Throwable $e) {
        error_log('online classes settings: ' . $e->getMessage());
        $back('danger', 'Could not save. Please try again, or run Settings > Database update first.');
    }
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Online classes turned ' . ($on ? 'on' : 'off'), 'settings/online-classes.php');
    $back('success', $on ? 'Online classes are on. Teachers find them under E-learning.' : 'Online classes are off. Nobody sees them now. Every class and who joined is kept.');
}

$flash = $_SESSION['oc_settings_flash'] ?? null;
unset($_SESSION['oc_settings_flash']);
$isOn = oc_ready($pdo);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead">
      <div>
        <h1 class="page-title">Online classes</h1>
        <p>Teachers plan classes by video. Students and parents join from Rinda with one button.</p>
      </div>
      <?php if ($isOn): ?><div class="phead-actions"><a class="btn btn-secondary" href="../lms/online-classes.php">See the classes</a></div><?php endif; ?>
    </div>
    <?php if ($flash): ?><div class="alert alert-<?= sp_h($flash[0]) ?>" role="status"><?= sp_h($flash[1]) ?></div><?php endif; ?>

    <form method="post" class="block">
      <input type="hidden" name="csrf_token" value="<?= sp_h($csrf) ?>">
      <header class="block-head"><h2>On or off</h2><span class="badge badge-<?= $isOn ? 'success' : 'secondary' ?>"><?= $isOn ? 'On' : 'Off' ?></span></header>
      <div class="block-body">
        <div class="custom-control custom-switch mb-3">
          <input type="checkbox" class="custom-control-input" id="ocOn" name="on" value="1" <?= $isOn ? 'checked' : '' ?>>
          <label class="custom-control-label" for="ocOn">Online classes are on <small class="text-muted d-block">Turn it off at any time: nothing is deleted.</small></label>
        </div>
        <?= oc_clock('ask whoever looks after this website to set its time zone (APP_TIMEZONE) first.') ?>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>

    <section class="block">
      <header class="block-head"><h2>How it works</h2></header>
      <div class="block-body">
        <ul class="pl-3 mb-0">
          <li>The video runs in Google Meet, Zoom or Teams, not in Rinda. Teachers use their own free or paid account. Free accounts often have a time limit.</li>
          <li>A teacher picks a class and subject, the date and time, and pastes the meeting link. It can repeat every week.</li>
          <li>Students join from the student portal, if it is open for their class. Parents can join from the parent portal for any child.</li>
          <li>The Join button works from 10 minutes before the start until the end, and only for that class. Nobody sees the link before.</li>
          <li>You see who joined. This is not the attendance register: attendance is marked as usual.</li>
        </ul>
      </div>
    </section>

    <section class="block">
      <header class="block-head"><h2>How to get a Google Meet link</h2></header>
      <div class="block-body">
        <ol class="pl-3">
          <li>Open meet.google.com and sign in with a Google account.</li>
          <li>Choose "New meeting", then "Create a meeting for later".</li>
          <li>Copy the link and paste it in Rinda when you set the class. The same link can be used every week.</li>
          <li>When the class starts, press "Open the meeting" in Rinda and let the students in.</li>
        </ol>
        <p class="mb-0 text-muted">With Zoom, plan the meeting and copy the invite link that has the passcode in it, so that students do not have to type one.</p>
      </div>
    </section>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
