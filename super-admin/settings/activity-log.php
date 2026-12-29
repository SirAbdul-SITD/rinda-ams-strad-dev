<?php
// Settings > Activity Log: who signed in and what they changed, across the
// super-admin, admin, staff and parent portals. Filter, page through, export.
declare(strict_types=1);

$pageTitle  = 'Activity Log';
$activePage = 'activity-log';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/sheet-excel.php';

activity_log_ensure($pdo);
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

const LOG_PORTALS = ['super-admin' => 'Super admin', 'admin' => 'Admin', 'staffs' => 'Staff', 'parent' => 'Parent', 'student' => 'Student'];
const LOG_PER_PAGE = 50;

$f = [
    'portal' => (string) ($_GET['portal'] ?? ''),
    'kind' => (string) ($_GET['kind'] ?? ''),
    'q' => trim((string) ($_GET['q'] ?? '')),
    'from' => (string) ($_GET['from'] ?? ''),
    'to' => (string) ($_GET['to'] ?? ''),
];
$isDate = fn(string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d);

$where = [];
$args = [];
if (isset(LOG_PORTALS[$f['portal']])) {
    $where[] = 'portal = ?';
    $args[] = $f['portal'];
} else {
    $f['portal'] = '';
}
if ($f['kind'] === 'signin') {
    $where[] = "action IN ('Signed in', 'Sign-in failed')";
} elseif ($f['kind'] === 'failed') {
    $where[] = "action = 'Sign-in failed'";
} elseif ($f['kind'] === 'failed24') {
    $where[] = "action = 'Sign-in failed' AND created_at > NOW() - INTERVAL 1 DAY";
} elseif ($f['kind'] === 'changes') {
    $where[] = "action NOT IN ('Signed in', 'Sign-in failed')";
} else {
    $f['kind'] = '';
}
if ($f['q'] !== '') {
    $where[] = '(user_name LIKE ? OR page LIKE ? OR summary LIKE ? OR ip LIKE ?)';
    $like = '%' . addcslashes($f['q'], '%_\\') . '%';
    array_push($args, $like, $like, $like, $like);
}
if ($isDate($f['from'])) {
    $where[] = 'created_at >= ?';
    $args[] = $f['from'] . ' 00:00:00';
} else {
    $f['from'] = '';
}
if ($isDate($f['to'])) {
    $where[] = 'created_at <= ?';
    $args[] = $f['to'] . ' 23:59:59';
} else {
    $f['to'] = '';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

if (isset($_GET['export'])) {
    $st = $pdo->prepare("SELECT created_at, portal, COALESCE(user_name, ''), user_id, action, page, COALESCE(summary, ''), status, ip
        FROM activity_log $whereSql ORDER BY id DESC LIMIT 50000");
    $st->execute($args);
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Exported', 'settings/activity-log.php', 'activity log');
    sheet_excel('activity-log-' . date('Y-m-d') . '.xlsx', ['Time', 'Portal', 'User', 'User ID', 'Action', 'Page', 'Details', 'HTTP status', 'IP address'],
        (static function () use ($st): Generator {
            while ($r = $st->fetch(PDO::FETCH_NUM)) {
                $r[0] = sheet_time($r[0]);
                yield $r;
            }
        })());
}

$count = $pdo->prepare("SELECT COUNT(*) FROM activity_log $whereSql");
$count->execute($args);
$total = (int) $count->fetchColumn();
$pages = max(1, (int) ceil($total / LOG_PER_PAGE));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$st = $pdo->prepare("SELECT * FROM activity_log $whereSql ORDER BY id DESC LIMIT " . LOG_PER_PAGE . ' OFFSET ' . (($page - 1) * LOG_PER_PAGE));
$st->execute($args);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);
$failed24 = (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE action = 'Sign-in failed' AND created_at > NOW() - INTERVAL 1 DAY")->fetchColumn();

$qs = fn(array $over) => '?' . http_build_query(array_filter(array_merge($f, $over), fn($v) => $v !== '' && $v !== null));

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="phead">
          <div>
            <h1 class="page-title">Activity Log</h1>
            <p>Sign-ins and every change made in the super-admin, admin and staff portals, kept for a year.
              Passwords are never recorded.</p>
          </div>
          <div class="phead-actions">
            <a class="btn btn-outline-success" href="<?= $h($qs(['export' => 1, 'page' => null])) ?>"><span class="fe fe-download mr-2"></span>Export to Excel</a>
          </div>
        </div>
        <?php if ($failed24 >= 5): ?>
          <div class="alert alert-warning"><span class="fe fe-alert-triangle mr-2"></span><?= $failed24 ?> failed sign-ins in the last 24 hours.
            <a href="<?= $h('?kind=failed24') ?>">Review them</a>.</div>
        <?php endif; ?>

        <form method="get" class="card shadow mb-3">
          <div class="card-body pb-1">
            <div class="form-row align-items-end">
              <div class="form-group col-md-2">
                <label for="portal">Portal</label>
                <select class="custom-select" id="portal" name="portal">
                  <option value="">All</option>
                  <?php foreach (LOG_PORTALS as $k => $v): ?><option value="<?= $k ?>" <?= $f['portal'] === $k ? 'selected' : '' ?>><?= $h($v) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="form-group col-md-2">
                <label for="kind">Show</label>
                <select class="custom-select" id="kind" name="kind">
                  <option value="">Everything</option>
                  <option value="changes" <?= $f['kind'] === 'changes' ? 'selected' : '' ?>>Changes</option>
                  <option value="signin" <?= $f['kind'] === 'signin' ? 'selected' : '' ?>>Sign-ins</option>
                  <option value="failed" <?= $f['kind'] === 'failed' ? 'selected' : '' ?>>Failed sign-ins</option>
                  <option value="failed24" <?= $f['kind'] === 'failed24' ? 'selected' : '' ?>>Failed sign-ins, last 24 hours</option>
                </select>
              </div>
              <div class="form-group col-md-3">
                <label for="q">Search</label>
                <input class="form-control" id="q" name="q" value="<?= $h($f['q']) ?>" placeholder="Name, page, details or IP">
              </div>
              <div class="form-group col-md-2"><label for="from">From</label><input type="date" class="form-control" id="from" name="from" value="<?= $h($f['from']) ?>"></div>
              <div class="form-group col-md-2"><label for="to">To</label><input type="date" class="form-control" id="to" name="to" value="<?= $h($f['to']) ?>"></div>
              <div class="form-group col-md-1"><button class="btn btn-primary btn-block">Filter</button></div>
            </div>
          </div>
        </form>

        <div class="card shadow mb-4">
          <div class="card-body">
            <p class="text-muted small"><?= number_format($total) ?> entr<?= $total === 1 ? 'y' : 'ies' ?><?= $where ? ' match' : '' ?>.
              <?php if ($where): ?><a href="activity-log.php">Clear filters</a><?php endif; ?></p>
            <?php if (!$rows): ?>
              <p class="text-muted mb-0"><?= $where ? 'Nothing matches these filters.' : 'Nothing recorded yet.' ?></p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-sm table-hover" data-title="Who" data-sum="Action,Time">
                  <thead><tr><th>Time</th><th>Who</th><th>Action</th><th>Page</th><th>Details</th><th>IP</th></tr></thead>
                  <tbody>
                    <?php foreach ($rows as $r): ?>
                      <tr>
                        <td class="text-nowrap small"><?= $h(date('j M Y, g:i a', strtotime($r['created_at']))) ?></td>
                        <td class="small">
                          <?= $h($r['user_name'] ?: ($r['user_id'] ? '#' . $r['user_id'] : '—')) ?><br>
                          <span class="text-muted"><?= $h(LOG_PORTALS[$r['portal']] ?? $r['portal']) ?></span>
                        </td>
                        <td class="small text-nowrap">
                          <?php if ($r['action'] === 'Sign-in failed'): ?><span class="badge badge-danger">Sign-in failed</span>
                          <?php elseif ($r['action'] === 'Signed in'): ?><span class="badge badge-success">Signed in</span>
                          <?php else: ?><?= $h($r['action']) ?><?php endif; ?>
                          <?php if ($r['status'] !== null && (int) $r['status'] >= 400): ?><span class="badge badge-warning ml-1"><?= (int) $r['status'] ?></span><?php endif; ?>
                        </td>
                        <td class="small"><?= $h($r['page']) ?></td>
                        <td class="small text-muted" style="max-width:420px;word-break:break-word"><?= $h($r['summary'] ?? '') ?></td>
                        <td class="small text-nowrap text-muted"><?= $h($r['ip']) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php if ($pages > 1): ?>
                <nav aria-label="Pages"><ul class="pagination pagination-sm mb-0">
                  <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $h($qs(['page' => $page - 1])) ?>">Newer</a></li>
                  <li class="page-item disabled"><span class="page-link">Page <?= $page ?> of <?= $pages ?></span></li>
                  <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= $h($qs(['page' => $page + 1])) ?>">Older</a></li>
                </ul></nav>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
