<?php
// Settings > Notifications: what the school wants in the bell and on phones. The list itself: includes/notice-kinds.php
declare(strict_types=1);

$pageTitle  = 'Notifications';
$activePage = 'notifications';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/notices.php';
require_once __DIR__ . '/../../includes/student-portal.php';
require_once __DIR__ . '/../../includes/activity-log.php';

$csrf = $_SESSION['csrf_token'];
$kinds = notice_kinds();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = static function (string $type, string $msg): void {
        $_SESSION['notices_flash'] = [$type, $msg];
        header('Location: notifications.php');
        exit;
    };
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($csrf, $_POST['csrf_token'])) {
        $back('danger', 'Your session expired. Please try again.');
    }
    $reset = isset($_POST['reset']);
    $on = is_array($_POST['on'] ?? null) ? $_POST['on'] : [];
    $keep = [];
    foreach ($reset ? [] : $kinds as $key => $k) {
        foreach (['bell', 'phone'] as $where) {
            if ($where === 'bell' && $k['bell'] !== true) {
                continue;
            }
            $want = !empty($on[$key][$where]);
            if ($want !== ($where === 'bell' ? true : $k['phone'])) { // only what differs from the usual, so new kinds arrive as we suggest them
                $keep[$key . ':' . $where] = $want;
            }
        }
    }
    try {
        table_make($pdo, NOTICE_TABLE);
        sp_save($pdo, 'notices', (string) json_encode((object) $keep));
    } catch (Throwable $e) {
        error_log('notification settings: ' . $e->getMessage());
        $back('danger', 'Could not save. Please try again.');
    }
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Notifications changed', 'settings/notifications.php');
    $back('success', $reset ? 'Everything is back to our suggestion.' : 'Saved.');
}

$flash = $_SESSION['notices_flash'] ?? null;
unset($_SESSION['notices_flash']);
$groups = [];
foreach ($kinds as $key => $k) {
    $groups[$k['group']][$key] = $k;
}
$phones = [];
try {
    $phones = $pdo->query('SELECT who, COUNT(DISTINCT user_id) FROM push_subscriptions GROUP BY who')->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Throwable $e) {
    $phones = null; // the database update has not been run
}

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
$switch = static fn(string $key, string $where, bool $on, string $label): string => '<div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="n-' . $key . '-' . $where . '" name="on[' . $key . '][' . $where . ']" value="1"'
    . ($on ? ' checked' : '') . '><label class="custom-control-label" for="n-' . $key . '-' . $where . '"><span class="ntf-word">' . ($where === 'bell' ? 'Bell' : 'Phone') . '</span><span class="sr-only">: ' . sp_h($label) . '</span></label></div>';
?>
<style>
  .ntf-row{display:grid;grid-template-columns:minmax(0,1fr) 11rem 6rem;gap:.25rem 1rem;align-items:center;padding:.75rem 0;border-bottom:1px solid var(--border)}
  .ntf-row:last-child{border-bottom:0}
  .ntf-row small{color:var(--text-2)}
  @media (max-width:640px){.ntf-row{grid-template-columns:1fr 1fr}.ntf-row>:first-child{grid-column:1/-1}}
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead">
      <div>
        <h1 class="page-title">Notifications</h1>
        <p>Choose what shows in the bell and what goes to phones. Emails, SMS and WhatsApp are chosen where you send them.</p>
      </div>
    </div>
    <?php if ($flash): ?><div class="alert alert-<?= sp_h($flash[0]) ?>" role="status"><?= sp_h($flash[1]) ?></div><?php endif; ?>
    <?php if ($phones === null): ?>
      <div class="alert alert-warning">Phone notices need the database update first: <a href="db-update.php">Settings &gt; Database update</a>. The bell works now.</div>
    <?php else: ?>
      <div class="alert alert-info">Phones that get notices: <?= (int) ($phones['student'] ?? 0) ?> students, <?= (int) ($phones['parent'] ?? 0) ?> parents, <?= (int) ($phones['staff'] ?? 0) ?> staff, <?= (int) ($phones['owner'] ?? 0) ?> super admins. Each person turns notices on in their own phone or browser.</div>
    <?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= sp_h($csrf) ?>">
      <?php foreach ($groups as $name => $list): ?>
        <section class="block">
          <header class="block-head"><h2><?= sp_h($name) ?></h2></header>
          <div class="block-body py-2">
            <?php foreach ($list as $key => $k): ?>
              <div class="ntf-row">
                <div><?= sp_h($k['label']) ?></div>
                <?= $k['bell'] === true ? $switch($key, 'bell', notice_on($pdo, $key, 'bell'), $k['label']) : '<small>' . sp_h($k['bell']) . '</small>' ?>
                <?= $switch($key, 'phone', notice_on($pdo, $key, 'phone'), $k['label']) ?>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
      <div class="d-flex flex-wrap mb-4" style="gap:.75rem">
        <button type="submit" class="btn btn-primary">Save</button>
        <button type="submit" name="reset" value="1" class="btn btn-secondary" onclick="return confirm('Put every switch back to our suggestion?')">Back to our suggestion</button>
      </div>
    </form>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
