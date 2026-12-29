<?php
// Settings > Permissions: who may sign in where.
//  - Staff portal access  (staffs.privilege = 3)
//  - Admin portal access  (staffs.admin = 1)
//  - Super admin accounts (super_admin table)
//  - Bursar accounts (the same table, type 'bursar'; includes/bursar.php)
//  - What admins may do in the admin portal (includes/admin-permissions.php)
declare(strict_types=1);

$pageTitle  = 'Permissions';
$activePage = 'permissions';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/account-security.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
acct_ensure($pdo);
require_once __DIR__ . '/../../includes/notices.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$flash = $_SESSION['permissions_flash'] ?? null;
unset($_SESSION['permissions_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $result = ['type' => 'danger', 'message' => 'Unknown action.'];
    // A matter of safety: the other super admins hear of it.
    $tellOwners = function (int $who, string $text) use ($pdo, $user_id): void {
        $st = $pdo->prepare("SELECT TRIM(CONCAT(first_name, ' ', last_name)) FROM super_admin WHERE id = ?");
        $st->execute([$who]);
        $ids = array_map('intval', $pdo->query('SELECT id FROM super_admin WHERE status = 1')->fetchAll(PDO::FETCH_COLUMN));
        notice($pdo, 'account_change', 'owner', array_diff($ids, [(int) $user_id, $who]), 'Super admin accounts',
            [sprintf($text, $st->fetchColumn() ?: 'someone'), 'A super admin account was added or changed.'], 'settings/permissions.php#admins', 'sa' . $who);
    };
    try {
        if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Invalid session. Please refresh and try again.');
        }
        if ($action === 'staff_access') {
            $portal = !empty($_POST['staff_portal']) ? 3 : 0;
            $admin = !empty($_POST['admin_portal']) ? 1 : 0;
            $old = $pdo->prepare('SELECT privilege, admin, status FROM staffs WHERE id = ?');
            $old->execute([$id]);
            $old = $old->fetch(PDO::FETCH_ASSOC);
            $st = $pdo->prepare('UPDATE staffs SET privilege = ?, admin = ? WHERE id = ?');
            $st->execute([$portal, $admin, $id]);
            $new = array_filter([$portal && $old && (int) $old['privilege'] !== 3 ? 'staff portal' : '', $admin && $old && (int) $old['admin'] !== 1 ? 'admin portal' : '']);
            if ($new && (int) $old['status'] === 1) {
                notice($pdo, 'duty', 'staff', [$id], 'New access', 'You can now use the ' . implode(' and the ', $new) . '.', ['staffs' => 'academics/notifications.php', 'admin' => 'profile/notifications.php'], 'access');
            }
            $name = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) FROM staffs WHERE id = ?");
            $name->execute([$id]);
            $result = ['type' => 'success', 'message' => 'Access updated for ' . ($name->fetchColumn() ?: 'staff') . '.'];
        } elseif ($action === 'admin_portal_perms') {
            foreach (array_keys(admin_permissions()) as $key) {
                admin_perm_set($pdo, $key, !empty($_POST['perm'][$key]));
            }
            $result = ['type' => 'success', 'message' => 'Admin portal permissions saved.'];
        } elseif ($action === 'add_admin') {
            $first = trim((string) ($_POST['first_name'] ?? ''));
            $last = trim((string) ($_POST['last_name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $pass = (string) ($_POST['password'] ?? '');
            if ($first === '' || $last === '') {
                throw new RuntimeException('First and last name are required.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Enter a valid email address.');
            }
            if (($weak = acct_password_problem($pass, $pass, $email)) !== null) { // the same rule as everywhere else
                throw new RuntimeException($weak);
            }
            $dup = $pdo->prepare('SELECT COUNT(*) FROM super_admin WHERE email = ?');
            $dup->execute([$email]);
            if ($dup->fetchColumn()) {
                throw new RuntimeException('A super admin with that email already exists.');
            }
            $pdo->prepare("INSERT INTO super_admin (first_name, last_name, email, type, password, status)
                VALUES (?, ?, ?, 'Super Admin', ?, 1)")
                ->execute([mb_substr($first, 0, 200), mb_substr($last, 0, 200), $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $tellOwners((int) $pdo->lastInsertId(), '%s was added as a super admin.');
            $result = ['type' => 'success', 'message' => "$first $last can now sign in to the super admin portal."];
        } elseif ($action === 'bursar_salaries') {
            $on = ($_POST['on'] ?? '') === '1';
            $result = ['type' => 'success', 'message' => bursar_salaries_save($pdo, $on, bursar_may_manage($pdo, $is_owner))];
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Bursar settings changed', 'settings/permissions.php', 'Bursars see salaries under School Expenses: ' . ($on ? 'yes' : 'no'));
        } elseif (in_array($action, ['bursar_add', 'bursar_edit', 'bursar_status', 'bursar_password'], true)) {
            $tellMoney = function (int $who, string $text) use ($pdo, $user_id, $full_name, $tellOwners): void {
                $st = $pdo->prepare("SELECT TRIM(CONCAT(first_name, ' ', last_name)) FROM super_admin WHERE id = ?");
                $st->execute([$who]);
                activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Bursar account changed', 'settings/permissions.php', sprintf($text, $st->fetchColumn() ?: 'someone'));
                $tellOwners($who, $text);
            };
            $result = ['type' => 'success', 'message' => bursar_accounts_save($pdo, $action, $_POST, bursar_may_manage($pdo, $is_owner), $tellMoney)];
        } elseif (in_array($action, ['admin_status', 'admin_password'], true) && (function () use ($pdo, $id) {
            $t = $pdo->prepare('SELECT type FROM super_admin WHERE id = ?');
            $t->execute([$id]);
            return bursar_type($t->fetchColumn() ?: '');
        })()) {
            throw new RuntimeException('That is a bursar account. Change it in the Bursars list.');
        } elseif (in_array($action, ['admin_status', 'admin_password'], true) && (function () use ($pdo, $id) {
            $t = $pdo->prepare('SELECT type FROM super_admin WHERE id = ?');
            $t->execute([$id]);
            return sa_type_is_owner($t->fetchColumn() ?: '');
        })()) {
            // Main super admin accounts (type 'super_admin') can't be disabled or have
            // their password reset by anyone; they change their own password in Profile.
            throw new RuntimeException("That is a main super admin account. It can't be disabled or have its password reset.");
        } elseif ($action === 'admin_status') {
            $status = ($_POST['status'] ?? '') === '1' ? 1 : 0;
            if ($status === 0) {
                if ($id === (int) $user_id) {
                    throw new RuntimeException("You can't disable your own account.");
                }
                $active = (int) $pdo->query("SELECT COUNT(*) FROM super_admin WHERE status = 1 AND LOWER(TRIM(type)) <> 'bursar'")->fetchColumn();
                if ($active <= 1) {
                    throw new RuntimeException('At least one super admin must stay active.');
                }
            }
            $st = $pdo->prepare('UPDATE super_admin SET status = ? WHERE id = ?');
            $st->execute([$status, $id]);
            if ($st->rowCount()) {
                $tellOwners($id, $status ? 'The super admin account of %s was switched on.' : 'The super admin account of %s was switched off.');
            }
            $result = ['type' => 'success', 'message' => $status ? 'Super admin enabled.' : 'Super admin disabled. They can no longer sign in.'];
        } elseif ($action === 'admin_password') {
            $pass = (string) ($_POST['password'] ?? '');
            if (($weak = acct_password_problem($pass, $pass)) !== null) {
                throw new RuntimeException($weak);
            }
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE super_admin SET password = ? WHERE id = ?')->execute([$hash, $id]);
            require_once __DIR__ . '/../../includes/account-security.php';
            acct_unlock($pdo, 'super-admin', (int) $id);
            if ((int) $id === (int) ($_SESSION['user_id'] ?? 0)) {
                account_password_mark($hash); // the account holder's other devices are signed out; this one stays
                stay_password_changed($pdo, 'super-admin', $id, $hash);
            }
            $tellOwners($id, 'The super admin account of %s has a new password.');
            $result = ['type' => 'success', 'message' => 'Password reset. Share the new password with the account holder.'];
        }
    } catch (RuntimeException $e) {
        $result = ['type' => 'danger', 'message' => $e->getMessage()];
    } catch (PDOException $e) {
        error_log('permissions: ' . $e->getMessage());
        $result = ['type' => 'danger', 'message' => 'It was not saved. Please try again. If it happens again, open Settings > Database update (main account) and run it.'];
    }
    $_SESSION['permissions_flash'] = $result;
    $anchor = $action === 'admin_portal_perms' ? '#admin-portal' : (strncmp($action, 'bursar_', 7) === 0 ? '#bursars' : (str_starts_with($action, 'admin') || $action === 'add_admin' ? '#admins' : ''));
    header('Location: permissions.php' . $anchor);
    exit;
}

$loginFlash = staff_login_flash_html();
if (!empty($_SESSION['staff_login_error'])) {
    $flash = ['type' => 'danger', 'message' => $_SESSION['staff_login_error']];
    unset($_SESSION['staff_login_error']);
}
$staff = [];
try {
    $staff = $pdo->query("SELECT s.id, s.first_name, s.last_name, s.email, s.status, s.privilege, s.admin, d.designation,
        (s.password IS NULL OR s.password = '') AS no_password, s.must_change_password
        FROM staffs s LEFT JOIN designations d ON d.id = s.designation_id
        ORDER BY s.first_name, s.last_name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('permissions staff: ' . $e->getMessage());
    $flash = ['type' => 'danger', 'message' => 'The staff list could not be shown. Please try again. If it happens again, open Settings > Database update (main account) and run it.'];
}
$admins = $pdo->query('SELECT id, first_name, last_name, email, status, type FROM super_admin ORDER BY first_name')->fetchAll(PDO::FETCH_ASSOC);
$bursars = array_values(array_filter($admins, static fn($a) => bursar_type($a['type'])));
$admins = array_values(array_filter($admins, static fn($a) => !bursar_type($a['type'])));

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12">
        <div class="phead"><h1 class="page-title">Permissions</h1></div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>
        <?= $loginFlash ?>

        <div class="card shadow mb-4">
          <div class="card-header"><strong>Staff access</strong></div>
          <div class="card-body">
            <p class="text-muted small">Staff portal: teachers' and staff's own dashboard. Admin portal: the school
              administration dashboard. Disabled staff (HR &gt; Staff) can't sign in anywhere.</p>
            <table class="table table-sm" id="staffAccessTable">
              <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Staff portal</th><th>Admin portal</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($staff as $s):
                    $sid = (int) $s['id']; ?>
                  <tr>
                    <td><?= $h(trim($s['first_name'] . ' ' . $s['last_name'])) ?>
                      <?= (int) $s['status'] === 1 ? '' : '<span class="badge badge-secondary ml-1">Disabled</span>' ?>
                      <?= (int) $s['no_password'] === 1 ? '<span class="badge badge-danger ml-1">No password</span>' : ((int) $s['must_change_password'] === 1 ? '<span class="badge badge-info ml-1">Temporary password</span>' : '') ?></td>
                    <td class="text-break"><?= $h($s['email']) ?></td>
                    <td><?= $h($s['designation'] ?? '') ?></td>
                    <td><div class="custom-control custom-switch">
                      <input type="checkbox" class="custom-control-input" id="sp_<?= $sid ?>" name="staff_portal" value="1" form="access_<?= $sid ?>" <?= (int) $s['privilege'] === 3 ? 'checked' : '' ?>>
                      <label class="custom-control-label" for="sp_<?= $sid ?>"></label></div></td>
                    <td><div class="custom-control custom-switch">
                      <input type="checkbox" class="custom-control-input" id="ap_<?= $sid ?>" name="admin_portal" value="1" form="access_<?= $sid ?>" <?= (int) $s['admin'] === 1 ? 'checked' : '' ?>>
                      <label class="custom-control-label" for="ap_<?= $sid ?>"></label></div></td>
                    <td class="text-right text-nowrap">
                      <button type="button" class="btn btn-sm btn-outline-secondary staff-reset-pass" data-id="<?= $sid ?>" data-name="<?= $h(trim($s['first_name'] . ' ' . $s['last_name'])) ?>" data-email="<?= $h($s['email']) ?>"><?= (int) $s['no_password'] === 1 ? 'Create password' : 'Reset password' ?></button>
                      <form method="post" class="d-inline" id="access_<?= $sid ?>">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                        <input type="hidden" name="action" value="staff_access">
                        <input type="hidden" name="id" value="<?= $sid ?>">
                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card shadow mb-4" id="admin-portal">
          <div class="card-header"><strong>What admins can do</strong></div>
          <div class="card-body">
            <p class="text-muted small">Applies to everyone with Admin portal access above. Anything switched off here stays
              super admin only.</p>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
              <input type="hidden" name="action" value="admin_portal_perms">
              <?php foreach (admin_permissions() as $key => [$label, $help]): ?>
                <div class="custom-control custom-switch mb-3">
                  <input type="checkbox" class="custom-control-input" id="perm_<?= $h($key) ?>" name="perm[<?= $h($key) ?>]" value="1" <?= admin_can($pdo, $key) ? 'checked' : '' ?>>
                  <label class="custom-control-label" for="perm_<?= $h($key) ?>"><strong><?= $h($label) ?></strong>
                    <span class="d-block small text-muted"><?= $h($help) ?></span></label>
                </div>
              <?php endforeach; ?>
              <button type="submit" class="btn btn-sm btn-primary">Save</button>
            </form>
          </div>
        </div>
        <?= bursar_accounts_html($bursars, bursar_may_manage($pdo, $is_owner), $csrf, bursar_sees_salaries($pdo)) ?>
        <div class="card shadow mb-4" id="admins">
          <div class="card-header d-flex align-items-center">
            <strong class="mr-auto">Super admins</strong>
            <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addAdminModal">
              <span class="fe fe-plus mr-1"></span>Add super admin</button>
          </div>
          <div class="card-body">
            <p class="text-muted small">Super admins have full access to every module, including these settings.</p>
            <table class="table table-sm mb-0">
              <thead><tr><th>Name</th><th>Email</th><th>Status</th><th class="text-right">Action</th></tr></thead>
              <tbody>
                <?php foreach ($admins as $a):
                    $aid = (int) $a['id']; ?>
                  <tr>
                    <td><?= $h($a['first_name'] . ' ' . $a['last_name']) ?><?= $aid === (int) $user_id ? ' <span class="badge badge-info">You</span>' : '' ?></td>
                    <td><?= $h($a['email']) ?></td>
                    <td><?= (int) $a['status'] === 1 ? 'Active' : '<span class="text-muted">Disabled</span>' ?></td>
                    <td class="text-right text-nowrap">
                      <?php if (sa_type_is_owner($a['type'] ?? '')): ?>
                        <span class="badge badge-dark" title="Main super admin account: can't be disabled or have its password reset."><span class="fe fe-lock fe-12"></span> Protected</span>
                      <?php else: ?>
                      <button type="button" class="btn btn-sm btn-outline-secondary reset-pass" data-id="<?= $aid ?>" data-name="<?= $h($a['first_name'] . ' ' . $a['last_name']) ?>">Reset password</button>
                      <?php if ($aid !== (int) $user_id): ?>
                        <form method="post" class="d-inline admin-status-form">
                          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                          <input type="hidden" name="action" value="admin_status">
                          <input type="hidden" name="id" value="<?= $aid ?>">
                          <input type="hidden" name="status" value="<?= (int) $a['status'] === 1 ? '0' : '1' ?>">
                          <button type="submit" class="btn btn-sm <?= (int) $a['status'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                            <?= (int) $a['status'] === 1 ? 'Disable' : 'Enable' ?></button>
                        </form>
                      <?php endif; ?>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="addAdminModal" tabindex="-1" role="dialog" aria-labelledby="addAdminLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="addAdminLabel">Add Super Admin</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="add_admin">
          <div class="form-row">
            <div class="form-group col-6"><label for="admin_first">First name</label><input class="form-control" id="admin_first" name="first_name" required></div>
            <div class="form-group col-6"><label for="admin_last">Last name</label><input class="form-control" id="admin_last" name="last_name" required></div>
          </div>
          <div class="form-group"><label for="admin_email">Email</label><input type="email" class="form-control" id="admin_email" name="email" required></div>
          <div class="form-group mb-0"><label for="admin_pass">Password</label><input type="password" class="form-control" id="admin_pass" name="password" minlength="8" required autocomplete="new-password">
            <small class="form-text text-muted">At least 8 characters. They can change it under My Account.</small></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="addAdminSave">Add</button></div>
      </form>
    </div>
  </div>

  <div class="modal fade" id="staffResetModal" tabindex="-1" role="dialog" aria-labelledby="staffResetLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" action="../hr/staff-login.php" class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="staffResetLabel">New temporary password</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="back" value="permissions">
          <input type="hidden" name="staff_id" value="">
          <p>Give <strong id="staffResetName"></strong> a new temporary password? Their current password stops working.
            The new one is shown on the next screen, and they choose their own when they sign in.</p>
          <div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="staffResetEmail" name="send_email" value="1" checked>
            <label class="custom-control-label" for="staffResetEmail">Email it to <span id="staffResetAddr"></span></label>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Create password</button></div>
      </form>
    </div>
  </div>

  <div class="modal fade" id="resetPassModal" tabindex="-1" role="dialog" aria-labelledby="resetPassLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="resetPassLabel">Reset password</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="admin_password">
          <input type="hidden" name="id" value="">
          <div class="form-group mb-0"><label for="reset_pass">New password for <span id="resetName"></span></label>
            <input type="password" class="form-control" id="reset_pass" name="password" minlength="8" required autocomplete="new-password"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Reset</button></div>
      </form>
    </div>
  </div>
  <?= bursar_accounts_windows($csrf) ?>
</main>
<?php
$extraScripts = bursar_accounts_script() . <<<'JS'
<script>
$(function () {
  $(document).on('click', '.reset-pass', function () {
    var d = $(this).data();
    $('#resetPassModal [name=id]').val(d.id); $('#resetName').text(d.name); $('#reset_pass').val('');
    $('#resetPassModal').modal('show');
  });
  $(document).on('click', '.staff-reset-pass', function () {
    var d = $(this).data();
    $('#staffResetModal [name=staff_id]').val(d.id); $('#staffResetName').text(d.name); $('#staffResetAddr').text(d.email);
    $('#staffResetModal').modal('show');
  });
  $(document).on('submit', '.admin-status-form', function () {
    return $(this).find('[name=status]').val() === '1' || confirm('Disable ' + $(this).closest('td').find('.reset-pass').data('name') + '? They will no longer be able to sign in.');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
