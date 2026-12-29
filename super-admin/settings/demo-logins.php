<?php
// Settings > Demo school (only on the public demo website, main super admin account only): sets this website's
// own data aside and puts a complete made-up school in its place, with five logins anyone may use; and back again.
// How the swap works: includes/demo-data/swap.php. What the five logins may not do: includes/demo.php.
declare(strict_types=1);

$pageTitle  = 'Demo school';
$activePage = 'demo-logins';

require_once __DIR__ . '/../settings.php';
if (!$is_owner) { require __DIR__ . '/locked.php'; } // main super admin account only
if (!demo_site()) {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/../../includes/login-guard.php';
require_once __DIR__ . '/../../includes/demo-data/swap.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$flash = $_SESSION['demo_flash'] ?? null;
unset($_SESSION['demo_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $done = static function (string $type, string $msg): void {
        $_SESSION['demo_flash'] = ['type' => $type, 'message' => $msg];
        header('Location: demo-logins.php', true, 303);
        exit;
    };
    if (!hash_equals($csrf, is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
        $done('danger', 'Your session expired. Please try again.');
    }
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'on') {
            // This page's own address, without /super-admin/settings/demo-logins.php: photos and links use it.
            $https = ($_SERVER['HTTPS'] ?? '') === 'on' || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
            $host = preg_match('/^[a-z0-9.-]+(:\d+)?$/i', (string) ($_SERVER['HTTP_HOST'] ?? '')) ? $_SERVER['HTTP_HOST'] : '';
            $base = $host === '' ? '' : ($https ? 'https' : 'http') . '://' . $host . rtrim(dirname((string) $_SERVER['SCRIPT_NAME'], 3), '/');
            demo_turn_on($pdo, (int) $user_id, $base);
            // Addresses trusted for password links start again from this one.
            app_private_update('known-hosts.json', static fn(array $d) => [[], null]);
            app_remember_host();
            $done('success', 'The demo school is on. Your own data is set aside and safe.');
        }
        if ($action === 'reset') {
            demo_reset($pdo);
            $done('success', 'The demo school is back to a clean copy.');
        }
        if ($action === 'off') {
            $missed = demo_turn_off($pdo);
            $done('success', 'The demo school is gone and your own data is back.' . ($missed === 0 ? '' :
                ' ' . ($missed === 1 ? 'One scheduled message was' : "$missed scheduled messages were") . ' due while the demo was on and not sent. See Messages > Sent.'));
        }
        $done('danger', 'Unknown action.');
    } catch (DemoSwapError $e) {
        $done('danger', $e->getMessage());
    } catch (Throwable $e) {
        error_log('demo-school ' . $action . ': ' . $e->getMessage());
        $on = demo_swap_is_on(demo_swap_tables($pdo));
        $done('danger', $action === 'on' && !$on ? 'The demo could not be turned on. Your own data is in place, unchanged.'
            : ($action === 'off' && $on ? 'The demo could not be turned off yet. Your own data is still safe. Try again in a minute.' : 'That did not work. Your own data is safe. Try again in a minute.'));
    }
}

$on = demo_swap_is_on(demo_swap_tables($pdo));
$made = demo_on() ? (int) $pdo->query('SELECT made_at FROM demo_info')->fetchColumn() : 0;
if (!$on) {
    demo_logo_swap(false); // in case an earlier switch-off was cut short
}
$own = [];
if ($on) {
    foreach (['students' => 'pupils', 'parents' => 'parents', 'staffs' => 'staff'] as $t => $label) {
        try {
            $own[] = number_format((int) $pdo->query("SELECT COUNT(*) FROM `real__$t`")->fetchColumn()) . ' ' . $label;
        } catch (PDOException $e) {
        }
    }
}

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-8">
        <div class="phead"><div>
          <h1 class="page-title">Demo school</h1>
          <p>A complete made-up school that anyone can sign in to and try.</p>
        </div></div>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?></div><?php endif; ?>

        <?php if ($on): ?>
          <div class="card shadow mb-4"><div class="card-body">
            <div class="d-flex align-items-center justify-content-between mb-2"><strong>The demo is on</strong><span class="badge badge-success">On</span></div>
            <p class="mb-0">Visitors see the demo school. Your own data is set aside, untouched<?= $own ? ': ' . $h(implode(', ', $own)) : '' ?>.</p>
          </div></div>

          <div class="card shadow mb-4"><div class="card-body">
            <?php foreach (['parent' => 'Parent', 'staff' => 'Staff', 'admin' => 'Admin', 'super-admin' => 'Super admin'] as $p => $label): ?>
              <div class="py-2"><strong><?= $label ?></strong><br><span class="text-muted" style="overflow-wrap:anywhere"><?= $h(DEMO_LOGINS[$p]) ?></span></div>
            <?php endforeach; ?>
            <?php if ($pupil = demo_login_offer('student')): ?>
              <div class="py-2"><strong>Student</strong><br><span class="text-muted">Admission number <?= $h($pupil[0]) ?>, PIN <?= $h($pupil[1]) ?></span></div>
            <?php endif; ?>
            <p class="mt-3 mb-0">Password for the others: <strong><?= $h(DEMO_PASSWORD) ?></strong></p>
          </div></div>

          <div class="card shadow mb-4"><div class="card-body">
            <p>Every night after 2am the demo goes back to a clean copy. Anything changed here while the demo is on is part of the demo and goes too, except your own password.<br>
              <?php if ($made): ?><span class="text-muted">Last clean copy: <?= $h(date('j M Y, g:ia', $made)) ?></span><?php endif; ?></p>
            <form method="post" data-demo-wait>
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="reset">
              <button class="btn btn-outline-secondary">Reset the demo now</button>
            </form>
          </div></div>

          <form method="post" class="mb-4" data-demo-wait>
            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="off">
            <button class="btn btn-primary">Turn off and bring my data back</button>
          </form>
        <?php else: ?>
          <div class="card shadow mb-4"><div class="card-body">
            <div class="d-flex align-items-center justify-content-between mb-2"><strong>The demo is off</strong><span class="badge badge-secondary">Off</span></div>
            <p>When you turn it on:</p>
            <ul class="pl-3">
              <li>this website's own pupils, parents, staff, marks, fees and settings are set aside, not copied or changed;</li>
              <li>a made-up school takes their place, with a parent, student, staff, admin and super admin login for visitors;</li>
              <li>only you and those logins can sign in until you turn it off.</li>
            </ul>
            <p>Your own login stays the same. If you would like a copy to keep first, <a href="backup.php">download a backup</a>.</p>
            <form method="post" data-demo-wait>
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="on">
              <button class="btn btn-primary">Turn on the demo school</button>
            </form>
          </div></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<script>
document.querySelectorAll('form[data-demo-wait]').forEach(function (f) {
  f.addEventListener('submit', function () {
    var b = f.querySelector('button');
    setTimeout(function () { document.querySelectorAll('form[data-demo-wait] button').forEach(function (x) { x.disabled = true; }); }, 0);
    b.textContent = 'Working… this can take up to a minute';
  });
});
</script>
<?php require_once __DIR__ . '/../includes/foot.php';
