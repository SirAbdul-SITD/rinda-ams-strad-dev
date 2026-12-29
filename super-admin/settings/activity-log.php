<?php
// Settings > Activity Log: who signed in and what they did, in plain sentences, across all portals.
// Filter by person, area and day, page through, export. The words are made in includes/activity-words.php.
declare(strict_types=1);

$pageTitle  = 'Activity Log';
$activePage = 'activity-log';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/sheet-excel.php';
require_once __DIR__ . '/../../includes/activity-words.php';

activity_log_ensure($pdo);
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

const LOG_PORTALS = ['super-admin' => 'Super admin', 'admin' => 'Admin', 'staffs' => 'Staff', 'parent' => 'Parent', 'student' => 'Student'];
const LOG_KINDS = ['changes' => 'Everything but sign-ins', 'signin' => 'Sign-ins', 'failed' => 'Failed sign-ins', 'failed24' => 'Failed sign-ins, last 24 hours'];
const LOG_LINES = 50;

$get = static fn(string $k): string => is_string($_GET[$k] ?? null) ? trim(mb_substr($_GET[$k], 0, 100)) : '';
$isDate = static fn(string $d): bool => (bool) preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $d, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
$f = ['who' => $get('who'), 'person' => $get('person'), 'area' => $get('area'), 'from' => $get('from'), 'to' => $get('to'), 'portal' => $get('portal'), 'kind' => $get('kind'), 'q' => $get('q')];

$where = [];
$args = [];
$likeArg = static fn(string $v): string => '%' . addcslashes($v, '%_\\') . '%';
if ($f['person'] !== '' && preg_match('/^([a-z-]+):(\d{1,9})$/D', $f['person'], $m) && isset(LOG_PORTALS[$m[1]])) { // one exact person, from a click on the name
    $where[] = 'portal IN (?, ?) AND user_id = ?';
    array_push($args, $m[1], $m[1] === 'staffs' ? 'staff' : $m[1], (int) $m[2]); // "staff": see activity_lines()
} else {
    $f['person'] = '';
}
if ($f['who'] !== '') {
    $where[] = "(user_name LIKE ? OR (page = 'login' AND summary LIKE ?))"; // a failed sign-in has only the email typed
    array_push($args, $likeArg($f['who']), $likeArg($f['who']));
}
if (isset(ACTIVITY_AREAS[$f['area']])) {
    [$sql, $values] = activity_area_sql($f['area']);
    $where[] = $sql;
    $args = array_merge($args, $values);
} else {
    $f['area'] = '';
}
if (isset(LOG_PORTALS[$f['portal']])) {
    $where[] = 'portal IN (?, ?)';
    array_push($args, $f['portal'], $f['portal'] === 'staffs' ? 'staff' : $f['portal']);
} else {
    $f['portal'] = '';
}
$kinds = ['changes' => "action NOT IN ('Signed in', 'Sign-in failed')", 'signin' => "action IN ('Signed in', 'Sign-in failed')", 'failed' => "action = 'Sign-in failed'",
    'failed24' => "action = 'Sign-in failed' AND created_at > NOW() - INTERVAL 1 DAY"];
if (isset($kinds[$f['kind']])) {
    $where[] = $kinds[$f['kind']];
} else {
    $f['kind'] = '';
}
if ($f['q'] !== '') {
    $where[] = '(user_name LIKE ? OR action LIKE ? OR page LIKE ? OR summary LIKE ? OR ip LIKE ?)';
    array_push($args, ...array_fill(0, 5, $likeArg($f['q'])));
}
foreach (['from' => ['>=', ' 00:00:00'], 'to' => ['<=', ' 23:59:59']] as $k => [$op, $time]) {
    if ($isDate($f[$k])) {
        $where[] = "created_at $op ?";
        $args[] = $f[$k] . $time;
    } else {
        $f[$k] = '';
    }
}
$whereSql = $where ? implode(' AND ', $where) : '1 = 1';

if (isset($_GET['export'])) {
    $export = static function () use ($pdo, $whereSql, $args): Generator {
        $below = PHP_INT_MAX;
        for ($sent = 0; $sent < 50000; $sent += 2000) { // in pieces, so a long log does not fill the memory
            $st = $pdo->prepare("SELECT * FROM activity_log WHERE id < ? AND $whereSql ORDER BY id DESC LIMIT 2000");
            $st->execute(array_merge([$below], $args));
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach (activity_lines($pdo, $rows, PHP_INT_MAX, false)['lines'] as $l) {
                $r = $l['rows'][0];
                yield [sheet_time($r['created_at']), LOG_PORTALS[$r['portal']] ?? $r['portal'], $l['who'], $r['user_id'], $l['words'], $r['action'], $r['page'], activity_safe((string) $r['summary']), $r['status'], $r['ip']];
            }
            if (count($rows) < 2000) {
                return;
            }
            $below = (int) end($rows)['id'];
        }
    };
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Exported', 'settings/activity-log.php', 'activity log');
    sheet_excel('activity-log-' . date('Y-m-d') . '.xlsx', ['Time', 'Portal', 'User', 'User ID', 'What happened', 'Action', 'Page', 'Details', 'HTTP status', 'IP address'], $export());
}

// One page: rows are read until there are enough lines, as many rows can be one line.
$before = max(0, (int) $get('before')) ?: PHP_INT_MAX;
$ahead = [];
if ($before !== PHP_INT_MAX) {
    $st = $pdo->prepare("SELECT * FROM activity_log WHERE id >= ? AND $whereSql ORDER BY id LIMIT 8");
    $st->execute(array_merge([$before], $args));
    $ahead = array_reverse($st->fetchAll(PDO::FETCH_ASSOC));
}
$rows = [];
$below = $before;
$more = true;
foreach ([200, 800, 3000] as $take) {
    $st = $pdo->prepare("SELECT * FROM activity_log WHERE id < ? AND $whereSql ORDER BY id DESC LIMIT $take");
    $st->execute(array_merge([$below], $args));
    $got = $st->fetchAll(PDO::FETCH_ASSOC);
    $rows = array_merge($rows, $got);
    $more = count($got) === $take;
    $below = $got ? (int) end($got)['id'] : $below;
    $result = activity_lines($pdo, array_merge($ahead, $rows), LOG_LINES, true, $before);
    if (!$more || $result['next'] !== null) {
        break;
    }
}
$lines = $result['lines'];
$next = $result['next'] ?? ($more ? $below : null);

$count = $pdo->prepare("SELECT COUNT(*) FROM activity_log WHERE $whereSql");
$count->execute($args);
$total = (int) $count->fetchColumn();
$failed24 = (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE created_at > NOW() - INTERVAL 1 DAY AND action = 'Sign-in failed'")->fetchColumn();
try { // names to choose from while typing
    $people = $pdo->query("SELECT DISTINCT n FROM (SELECT TRIM(CONCAT(first_name, ' ', last_name)) AS n FROM staffs WHERE status = 1 UNION SELECT TRIM(CONCAT(first_name, ' ', last_name)) FROM super_admin) p WHERE n <> '' ORDER BY n LIMIT 500")->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    $people = [];
}

$qs = static fn(array $over): string => '?' . http_build_query(array_filter(array_merge($f, $over), static fn($v) => $v !== '' && $v !== null));
$day = static fn(int $t): string => date('Y-m-d', $t) === date('Y-m-d') ? 'Today' : (date('Y-m-d', $t) === date('Y-m-d', strtotime('yesterday')) ? 'Yesterday' : date('l, j M Y', $t));
$today = date('Y-m-d');
$quick = ['Today' => [$today, $today], 'Yesterday' => [date('Y-m-d', strtotime('yesterday')), date('Y-m-d', strtotime('yesterday'))], 'Last 7 days' => [date('Y-m-d', strtotime('-6 days')), $today]];
$filtered = array_filter($f, static fn($v) => $v !== '') !== [];
$personName = $f['person'] !== '' ? ($lines[0]['who'] ?? '') : '';
$moreOpen = $f['portal'] . $f['kind'] . $f['q'] !== '';

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<style>
  .alog-filters{display:grid;grid-template-columns:repeat(4,minmax(0,1fr)) auto;gap:.75rem;align-items:end;margin-bottom:.75rem}
  .alog-filters>div{min-width:0}.alog-filters label{margin-bottom:.25rem}
  .alog-more{margin-bottom:1rem}.alog-more>summary{display:inline-flex;align-items:center;min-height:44px;color:var(--accent-text);font-weight:500;cursor:pointer}
  .alog-more .alog-filters{grid-template-columns:repeat(3,minmax(0,1fr));margin:0}
  .alog-day{margin:1.5rem 0 .5rem;font-size:1rem}
  .alog-quick>.btn{min-height:44px;display:inline-flex;align-items:center}
  .alog{margin:0;padding:0;list-style:none;border:1px solid var(--border);border-radius:var(--r-lg);background:var(--surface);overflow:hidden}
  .alog>li{display:grid;grid-template-columns:4.75rem minmax(0,1fr);column-gap:.75rem;padding:.75rem 1rem}
  .alog>li+li{border-top:1px solid var(--border)}
  .alog time{color:var(--text-2);font-size:.875rem;line-height:1.6;font-variant-numeric:tabular-nums}
  .alog p{margin:0;overflow-wrap:anywhere}.alog p>a{color:var(--text);font-weight:600}.alog p>b{font-weight:600}
  .alog details{color:var(--text-2);font-size:.875rem}
  .alog summary{display:inline-flex;align-items:center;min-height:44px;margin:0 0 -.5rem;padding-right:1rem;color:var(--text-2);cursor:pointer}
  .alog summary:hover{color:var(--text)}.alog summary::before,.alog-more>summary::before{content:"";width:.4rem;height:.4rem;margin:0 .6rem 0 .15rem;border:solid currentColor;border-width:0 1.5px 1.5px 0;transform:rotate(-45deg)}
  .alog summary::-webkit-details-marker,.alog-more>summary::-webkit-details-marker{display:none}
  .alog details[open]>summary::before,.alog-more[open]>summary::before{transform:rotate(45deg)}
  .alog-raw{margin:.25rem 0 .5rem;padding:0;list-style:none}.alog-raw li{padding:.5rem 0;border-top:1px solid var(--border);overflow-wrap:anywhere}
  .alog-raw code{display:block;margin-top:.15rem;color:var(--text);background:none;padding:0;font-size:.8125rem;white-space:pre-wrap}
  @media(max-width:767px){.alog-filters,.alog-more .alog-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.alog-filters>.btn,.alog-more .alog-filters>:last-child{grid-column:1/-1}
    .alog>li{grid-template-columns:minmax(0,1fr)}}
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead">
      <div>
        <h1 class="page-title">Activity Log</h1>
        <p>Who signed in and what they did, kept for a year. Passwords and PINs are never shown.</p>
      </div>
      <div class="phead-actions">
        <a class="btn btn-outline-primary" href="<?= $h($qs(['export' => 1])) ?>"><span class="fe fe-download mr-2" aria-hidden="true"></span>Export to Excel</a>
      </div>
    </div>
    <?php if ($failed24 >= 5): ?>
      <div class="alert alert-warning"><?= $failed24 ?> failed sign-ins in the last 24 hours. <a href="?kind=failed24">Look at them</a></div>
    <?php endif; ?>

    <form method="get">
      <?php if ($f['person'] !== ''): ?><input type="hidden" name="person" value="<?= $h($f['person']) ?>"><?php endif; ?>
      <div class="alog-filters">
        <div><label for="who">Person</label><input class="form-control" id="who" name="who" value="<?= $h($f['who']) ?>" list="alogPeople" autocomplete="off" placeholder="Name"></div>
        <div><label for="area">Area</label>
          <select class="custom-select" id="area" name="area"><option value="">All</option>
            <?php foreach (ACTIVITY_AREAS as $k => $a): ?><option value="<?= $k ?>" <?= $f['area'] === $k ? 'selected' : '' ?>><?= $h($a[0]) ?></option><?php endforeach; ?>
          </select></div>
        <div><label for="from">From day</label><input type="date" class="form-control" id="from" name="from" value="<?= $h($f['from']) ?>"></div>
        <div><label for="to">To day</label><input type="date" class="form-control" id="to" name="to" value="<?= $h($f['to']) ?>"></div>
        <button class="btn btn-primary">Show</button>
      </div>
      <datalist id="alogPeople"><?php foreach ($people as $n): ?><option value="<?= $h($n) ?>"><?php endforeach; ?></datalist>
      <details class="alog-more" <?= $moreOpen ? 'open' : '' ?>><summary>More filters</summary>
        <div class="alog-filters">
          <div><label for="portal">Portal</label><select class="custom-select" id="portal" name="portal"><option value="">All</option>
            <?php foreach (LOG_PORTALS as $k => $v): ?><option value="<?= $k ?>" <?= $f['portal'] === $k ? 'selected' : '' ?>><?= $h($v) ?></option><?php endforeach; ?></select></div>
          <div><label for="kind">Kind</label><select class="custom-select" id="kind" name="kind"><option value="">Everything</option>
            <?php foreach (LOG_KINDS as $k => $v): ?><option value="<?= $k ?>" <?= $f['kind'] === $k ? 'selected' : '' ?>><?= $h($v) ?></option><?php endforeach; ?></select></div>
          <div><label for="q">Search in the details</label><input class="form-control" id="q" name="q" value="<?= $h($f['q']) ?>" placeholder="Words, page or IP"></div>
        </div>
      </details>
    </form>
    <div class="chips alog-quick">
      <?php foreach ($quick as $label => [$a, $b]): $on = $f['from'] === $a && $f['to'] === $b; ?>
        <a class="btn btn-sm <?= $on ? 'btn-primary' : 'btn-outline-secondary' ?>" <?= $on ? 'aria-current="true"' : '' ?> href="<?= $h($qs(['from' => $a, 'to' => $b])) ?>"><?= $label ?></a>
      <?php endforeach; ?>
      <?php if ($f['person'] !== ''): ?><a class="btn btn-sm btn-primary" href="<?= $h($qs(['person' => null])) ?>" aria-label="Show everyone again">Only <?= $h($personName ?: 'one person') ?> <span aria-hidden="true">&times;</span></a><?php endif; ?>
      <?php if ($filtered): ?><a class="btn btn-sm btn-link" href="activity-log.php">Clear filters</a><?php endif; ?>
    </div>

    <p class="text-muted small mb-0"><?= number_format($total) ?> <?= $total === 1 ? 'entry' : 'entries' ?><?= $filtered ? ' found' : '' ?>. The same thing done again within minutes is one line.</p>
    <?php if (!$lines): ?>
      <div class="card shadow mt-3"><div class="card-body text-muted"><?= $before !== PHP_INT_MAX ? 'Nothing older.' : ($filtered ? 'Nothing matches these filters.' : 'Nothing recorded yet.') ?></div></div>
    <?php endif; ?>
    <?php $now = ''; foreach ($lines as $l): $d = $day($l['last']); ?>
      <?php if ($d !== $now): ?><?= $now !== '' ? '</ul>' : '' ?><h2 class="alog-day"><?= $h($d) ?></h2><ul class="alog"><?php $now = $d; endif; ?>
      <li>
        <time datetime="<?= $h(date('Y-m-d\TH:i', $l['last'])) ?>"><?= $h(date('g:i a', $l['last'])) ?></time>
        <div>
          <p><?php if (!$l['failed']): $r = $l['rows'][0]; $name = $l['who'] !== '' ? $l['who'] : 'Someone'; ?><?php if ($r['user_id'] && isset(LOG_PORTALS[$l['portal']])): ?><a href="<?= $h($qs(['person' => $l['portal'] . ':' . $r['user_id'], 'who' => null])) ?>" title="Only this person"><?= $h($name) ?></a><?php else: ?><b><?= $h($name) ?></b><?php endif; ?> (<?= $h($l['role']) ?>)
            <?php endif; ?><?= $h($l['words']) ?>
            <?php if ($l['failed']): ?><span class="badge badge-danger">Not signed in</span><?php elseif ($l['refused']): ?><span class="badge badge-warning">Not saved</span><?php endif; ?></p>
          <details><summary>Details<?= count($l['rows']) > 1 ? ' (' . count($l['rows']) . ')' : '' ?></summary>
            <ul class="alog-raw">
              <?php foreach (array_slice($l['rows'], 0, 60) as $r): ?>
                <li><?= $h(date('j M Y, g:i:s a', (int) strtotime($r['created_at']))) ?> &middot; <?= $h($r['action']) ?><?= $r['page'] !== '' && $r['page'] !== 'login' ? ' &middot; ' . $h($r['page']) : '' ?><?= $r['status'] !== null && (int) $r['status'] >= 400 ? ' &middot; refused (' . (int) $r['status'] . ')' : '' ?><?= (string) $r['ip'] !== '' ? ' &middot; IP ' . $h($r['ip']) : '' ?>
                  <?php if ((string) $r['summary'] !== ''): ?><code><?= $h(activity_safe((string) $r['summary'])) ?></code><?php endif; ?></li>
              <?php endforeach; ?>
              <?php if (count($l['rows']) > 60): ?><li><?= count($l['rows']) - 60 ?> more. The export has them all.</li><?php endif; ?>
            </ul>
          </details>
        </div>
      </li>
    <?php endforeach; ?>
    <?= $now !== '' ? '</ul>' : '' ?>
    <?php if ($next !== null || $before !== PHP_INT_MAX): ?>
      <nav class="d-flex justify-content-between my-4" aria-label="Pages">
        <?= $before !== PHP_INT_MAX ? '<a class="btn btn-outline-primary" href="' . $h($qs([])) . '">Newest</a>' : '<span></span>' ?>
        <?= $next !== null ? '<a class="btn btn-outline-primary" href="' . $h($qs(['before' => $next])) . '">Older</a>' : '' ?>
      </nav>
    <?php endif; ?>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
