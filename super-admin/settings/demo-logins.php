<?php
// Settings > Demo logins (only on the public demo website, main super admin account only):
// makes the four shared accounts anyone may use to try Rinda. What they may not do is in includes/demo.php.
// Parent and staff can take over a sample person, so visitors see children, classes and payslips straight away:
// only that account's sign-in email and password change.
declare(strict_types=1);

$pageTitle  = 'Demo logins';
$activePage = 'demo-logins';

require_once __DIR__ . '/../settings.php';
if (!$is_owner) { require __DIR__ . '/locked.php'; } // main super admin account only
if (!demo_site()) {
    header('Location: index.php');
    exit;
}

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$flash = $_SESSION['demo_flash'] ?? null;
unset($_SESSION['demo_flash']);

$rows = [];
foreach (array_keys(DEMO_LOGINS) as $p) {
    $rows[$p] = demo_login_row($pdo, $p);
}

// People a demo login could be. The ones with the most to show come first.
$parents = $pdo->query("SELECT p.id, TRIM(CONCAT(p.firstName, ' ', COALESCE(p.lastName, ''))) AS name, COUNT(DISTINCT s.id) AS n
    FROM parents p JOIN parent_student ps ON ps.parent_id = p.id AND ps.status = 1 JOIN students s ON s.id = ps.student_id AND s.status = 1
    WHERE COALESCE(p.status, 1) = 1 GROUP BY p.id, name ORDER BY n DESC, name LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);
$teachers = $pdo->query("SELECT st.id, TRIM(CONCAT(st.first_name, ' ', st.last_name)) AS name,
        (SELECT COUNT(*) FROM subjects su WHERE su.assigned = st.id AND su.status = 1) AS n,
        (SELECT COUNT(*) FROM assigned_classes ac WHERE ac.teacher_id = st.id) AS c
    FROM staffs st WHERE st.status = 1 AND st.privilege = 3 AND st.admin = 0 ORDER BY (c > 0) DESC, n DESC, name LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $done = static function (string $type, string $msg): void {
        $_SESSION['demo_flash'] = ['type' => $type, 'message' => $msg];
        header('Location: demo-logins.php', true, 303);
        exit;
    };
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $done('danger', 'Your session expired. Please try again.');
    }
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'off') {
            foreach (['parents', 'staffs', 'super_admin'] as $table) {
                $pdo->prepare("UPDATE $table SET status = 0 WHERE email IN (?, ?, ?, ?)")->execute(array_values(DEMO_LOGINS));
            }
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Demo logins turned off', 'settings/demo-logins.php');
            $done('success', 'The demo logins are off. Anyone using one is signed out on their next click.');
        }
        if ($action !== 'on') {
            $done('danger', 'Unknown action.');
        }
        if (empty($_POST['sample_only'])) {
            $done('danger', 'Tick the box to confirm that everyone in this school is made up.');
        }
        $parentId = (int) ($_POST['parent_id'] ?? 0);
        $staffId = (int) ($_POST['staff_id'] ?? 0);
        if (!$rows['parent'] && $parentId && !in_array($parentId, array_map('intval', array_column($parents, 'id')), true)
            || !$rows['staff'] && $staffId && !in_array($staffId, array_map('intval', array_column($teachers, 'id')), true)) {
            $done('danger', 'Choose the parent and the teacher from the lists.');
        }
        $hash = password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT);
        require_once __DIR__ . '/../../includes/account-security.php';
        acct_ensure($pdo); // before the transaction: it may add a missing column
        $pdo->beginTransaction();

        if ($rows['parent'] || $parentId) {
            $pdo->prepare('UPDATE parents SET email = ?, password = ?, status = 1 WHERE id = ?')
                ->execute([DEMO_LOGINS['parent'], $hash, $rows['parent']['id'] ?? $parentId]);
        } else {
            $pdo->prepare("INSERT INTO parents (firstName, lastName, email, phoneNumber, role, password, status) VALUES ('Demo', 'Parent', ?, '', 'Parent', ?, 1)")
                ->execute([DEMO_LOGINS['parent'], $hash]);
        }

        foreach (['staff' => [3, 0, 'Teacher'], 'admin' => [0, 1, 'Admin']] as $p => [$privilege, $admin, $last]) {
            $id = $rows[$p]['id'] ?? ($p === 'staff' ? $staffId : 0);
            if ($id) {
                $pdo->prepare('UPDATE staffs SET email = ?, password = ?, status = 1, privilege = ?, admin = ?, must_change_password = 0 WHERE id = ?')
                    ->execute([DEMO_LOGINS[$p], $hash, $privilege, $admin, $id]);
            } else {
                $pdo->prepare("INSERT INTO staffs (first_name, last_name, gender, email, password, status, privilege, admin, employment_date, must_change_password)
                    VALUES ('Demo', ?, 'Female', ?, ?, 1, ?, ?, CURDATE(), 0)")->execute([$last, DEMO_LOGINS[$p], $hash, $privilege, $admin]);
            }
        }

        // Never type 'super_admin': that is the main account.
        if ($rows['super-admin']) {
            $pdo->prepare("UPDATE super_admin SET password = ?, type = 'demo', status = 1 WHERE id = ?")->execute([$hash, $rows['super-admin']['id']]);
        } else {
            $pdo->prepare("INSERT INTO super_admin (first_name, last_name, email, type, password, status, create_datetime) VALUES ('Demo', 'Super Admin', ?, 'demo', ?, 1, NOW())")
                ->execute([DEMO_LOGINS['super-admin'], $hash]);
        }
        $pdo->commit();
        activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Demo logins turned on', 'settings/demo-logins.php');
        $done('success', 'The four demo logins are ready. Each sign-in page now shows its own.');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('demo-logins: ' . $e->getMessage());
        $done('danger', 'The demo logins could not be saved. Nothing was changed.');
    }
}

$names = ['parent' => 'Parent', 'staff' => 'Staff', 'admin' => 'Admin', 'super-admin' => 'Super admin'];
$anyOn = (bool) array_filter($rows, fn($r) => $r && (int) $r['status'] === 1);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-8">
        <div class="phead"><div>
          <h1 class="page-title">Demo logins</h1>
          <p>Four shared accounts for people who want to try Rinda.</p>
        </div></div>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?></div><?php endif; ?>

        <div class="card shadow mb-4"><div class="card-body">
          <?php foreach ($names as $p => $label): $r = $rows[$p]; ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between py-2">
              <div><strong><?= $label ?></strong><br><span class="text-muted" style="overflow-wrap:anywhere"><?= $h(DEMO_LOGINS[$p]) ?></span></div>
              <span class="badge badge-<?= $r && (int) $r['status'] === 1 ? 'success' : 'secondary' ?>"><?= !$r ? 'Not made yet' : ((int) $r['status'] === 1 ? 'On' : 'Off') ?></span>
            </div>
          <?php endforeach; ?>
          <p class="mt-3 mb-0">Password for all four: <strong><?= $h(DEMO_PASSWORD) ?></strong></p>
        </div></div>

        <form method="post" class="card shadow mb-4"><div class="card-body">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="on">
          <?php if (!$rows['parent']): ?>
            <div class="form-group">
              <label for="parent_id">Demo parent</label>
              <select class="form-control" id="parent_id" name="parent_id">
                <?php foreach ($parents as $i): ?><option value="<?= (int) $i['id'] ?>"><?= $h($i['name']) ?> (<?= (int) $i['n'] ?> <?= (int) $i['n'] === 1 ? 'child' : 'children' ?>)</option><?php endforeach; ?>
                <option value="0">A new, empty account</option>
              </select>
              <small class="form-text text-muted">Visitors sign in as this sample parent. Only the sign-in email and password change.</small>
            </div>
          <?php endif; ?>
          <?php if (!$rows['staff']): ?>
            <div class="form-group">
              <label for="staff_id">Demo teacher</label>
              <select class="form-control" id="staff_id" name="staff_id">
                <?php foreach ($teachers as $i): ?><option value="<?= (int) $i['id'] ?>"><?= $h($i['name']) ?> (<?= (int) $i['n'] ?> <?= (int) $i['n'] === 1 ? 'subject' : 'subjects' ?><?= $i['c'] ? ', class teacher' : '' ?>)</option><?php endforeach; ?>
                <option value="0">A new, empty account</option>
              </select>
            </div>
          <?php endif; ?>
          <div class="custom-control custom-checkbox mb-3">
            <input type="checkbox" class="custom-control-input" id="sample_only" name="sample_only" value="1" required>
            <label class="custom-control-label" for="sample_only">Every pupil, parent and staff member in this school is made up. Anyone on the internet will be able to see them.</label>
          </div>
          <button class="btn btn-primary"><?= $anyOn ? 'Reset the demo logins' : 'Turn on the demo logins' ?></button>
        </div></form>

        <?php if ($anyOn): ?>
          <form method="post" class="mb-4">
            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
            <input type="hidden" name="action" value="off">
            <button class="btn btn-outline-secondary">Turn all four off</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
