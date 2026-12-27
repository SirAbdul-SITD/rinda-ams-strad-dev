<?php
// HR > Attendance > Import fingerprint log.
// Most biometric clocks (ZKTeco and similar) can export their punch log as a
// .csv / .xlsx / .txt / .dat file: one row per punch with the enrolled user
// number and the date-time. This page turns that into staff attendance:
//   first punch of the day = check-in, last punch = check-out,
//   check-in after "late after" (HR Settings) = late,
//   optionally: no punch on a weekday = absent (unless on approved leave).
// Step 1 uploads and shows a preview; step 2 saves.
declare(strict_types=1);

$pageTitle  = 'Import Fingerprint Log';
$activePage = 'attendance-import';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../../includes/spreadsheet.php';
require_once __DIR__ . '/../includes/dash.php';

hr_ensure($pdo);
$h = 'dash_h';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$settings = hr_settings($pdo);

/** 'Y-m-d H:i:s' from the cells of one row, or null. $dayFirst for 01/02/2026. */
function att_parse_ts(array $cells, bool $dayFirst): ?string
{
    $date = null;
    $time = null;
    foreach ($cells as $c) {
        $c = trim((string) $c);
        if ($c === '') {
            continue;
        }
        // Excel date-time serial, e.g. 46000.3375
        if (preg_match('/^\d{5}\.\d+$/', $c) && (float) $c > 20000 && (float) $c < 80000) {
            $sec = (int) round(((float) $c - 25569) * 86400);
            return gmdate('Y-m-d H:i:s', $sec);
        }
        if (preg_match('#^(\d{1,4})[-/.](\d{1,2})[-/.](\d{1,4})(?:[ T]+(\d{1,2}):(\d{2})(?::(\d{2}))?\s*([AaPp][Mm])?)?$#', $c, $m)) {
            if (strlen($m[1]) === 4) {
                [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            } elseif (strlen($m[3]) === 4) {
                [$y, $mo, $d] = $dayFirst ? [(int) $m[3], (int) $m[2], (int) $m[1]] : [(int) $m[3], (int) $m[1], (int) $m[2]];
            } else {
                continue;
            }
            if (!checkdate($mo, $d, $y)) {
                continue;
            }
            $date = sprintf('%04d-%02d-%02d', $y, $mo, $d);
            if (isset($m[4]) && $m[4] !== '') {
                $time = att_time((int) $m[4], (int) $m[5], (int) ($m[6] ?? 0), $m[7] ?? '');
            }
        } elseif (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?\s*([AaPp][Mm])?$/', $c, $m) && $time === null) {
            $time = att_time((int) $m[1], (int) $m[2], (int) ($m[3] ?? 0), $m[4] ?? '');
        }
    }
    return $date && $time ? "$date $time" : null;
}

function att_time(int $hh, int $mm, int $ss, string $ampm): ?string
{
    $ampm = strtolower($ampm);
    if ($ampm === 'pm' && $hh < 12) {
        $hh += 12;
    } elseif ($ampm === 'am' && $hh === 12) {
        $hh = 0;
    }
    return $hh < 24 && $mm < 60 && $ss < 60 ? sprintf('%02d:%02d:%02d', $hh, $mm, $ss) : null;
}

$flash = $_SESSION['attimp_flash'] ?? null;
unset($_SESSION['attimp_flash']);
$preview = $_SESSION['attimp_preview'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    // A file above the server's limit arrives as an empty form (no token, no file): say that instead.
    require_once __DIR__ . '/../csrf-check.php';
    $tooLarge = csrf_post_too_large();
    if ($tooLarge !== '') {
        $flash['message'] = 'That file is too large: this server accepts at most ' . $tooLarge . ' at a time. Export a shorter period from the fingerprint device and try again.';
    }
    if (hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'upload') {
            unset($_SESSION['attimp_preview']);
            try {
                $f = $_FILES['file'] ?? null;
                if ($f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                    throw new RuntimeException('That file is too large: this server accepts files up to ' . ini_get('upload_max_filesize') . 'B. Export a shorter period from the fingerprint device and try again.');
                }
                if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10 * 1024 * 1024) {
                    throw new RuntimeException('Choose the log file exported from the fingerprint device (up to 10 MB).');
                }
                $rows = sheet_read($f['tmp_name'], (string) $f['name']);
                $dayFirst = ($_POST['date_order'] ?? 'dmy') !== 'mdy';
                // Which column holds the device user number? Use the header if there is one.
                $idCol = null;
                if ($rows && att_parse_ts($rows[0], $dayFirst) === null) {
                    foreach ($rows[0] as $i => $name) {
                        if (preg_match('/ac[- .]?no|user ?id|enrol|badge|emp|staff ?(id|no)|finger|pin|^id$|^no\.?$|number/i', trim((string) $name))) {
                            $idCol = $i;
                            break;
                        }
                    }
                    array_shift($rows);
                }
                $map = array_column(dash_rows($pdo, 'SELECT fingerprint_id, staff_id FROM staff_fingerprints'), 'staff_id', 'fingerprint_id');
                $useStaffId = !empty($_POST['staff_ids']);
                $active = array_flip(array_map('intval', $pdo->query('SELECT id FROM staffs WHERE status = 1')->fetchAll(PDO::FETCH_COLUMN)));
                $punches = [];
                $unknown = [];
                $bad = 0;
                foreach ($rows as $r) {
                    $ts = att_parse_ts($r, $dayFirst);
                    $id = $idCol !== null ? trim((string) ($r[$idCol] ?? '')) : '';
                    if ($idCol === null) {
                        foreach ($r as $c) {
                            if (preg_match('/^\d{1,9}$/', trim((string) $c))) {
                                $id = trim((string) $c);
                                break;
                            }
                        }
                    }
                    $id = ltrim($id, '0') === '' ? $id : ltrim($id, '0');
                    if (!$ts || $id === '') {
                        $bad++;
                        continue;
                    }
                    $sid = $map[$id] ?? $map[str_pad($id, 4, '0', STR_PAD_LEFT)] ?? null;
                    if ($sid === null && $useStaffId && isset($active[(int) $id])) {
                        $sid = (int) $id;
                    }
                    if ($sid === null || !isset($active[(int) $sid])) {
                        $unknown[$id] = ($unknown[$id] ?? 0) + 1;
                        continue;
                    }
                    $punches[] = [(int) $sid, $ts];
                }
                if (!$punches) {
                    throw new RuntimeException('No punches could be matched to staff. ' . ($unknown ? 'Device user IDs found: ' . implode(', ', array_slice(array_keys($unknown), 0, 15)) . '. Register them on the Fingerprints page.' : 'Check that the file has a user number and a date-time on each row.'));
                }
                $dates = array_map(fn($p) => substr($p[1], 0, 10), $punches);
                $_SESSION['attimp_preview'] = [
                    'file' => mb_substr((string) $f['name'], 0, 120), 'punches' => $punches, 'unknown' => $unknown, 'bad' => $bad,
                    'from' => min($dates), 'to' => max($dates), 'staff' => count(array_unique(array_column($punches, 0))),
                ];
                $flash = null;
            } catch (Throwable $e) {
                $flash = ['type' => 'danger', 'message' => $e instanceof RuntimeException ? $e->getMessage() : 'Could not read that file.'];
                if (!$e instanceof RuntimeException) {
                    error_log('attendance-import: ' . $e->getMessage());
                }
            }
        } elseif ($action === 'save' && $preview) {
            try {
                $pdo->beginTransaction();
                $replace = ($_POST['manual'] ?? 'keep') === 'replace';
                $r = hr_attendance_from_punches($pdo, $preview['punches'], $settings, !empty($_POST['mark_absent']), $replace);
                $pdo->commit();
                unset($_SESSION['attimp_preview']);
                $parts = ["{$r['added']} new"];
                if ($r['updated']) {
                    $parts[] = "{$r['updated']} updated from earlier imports";
                }
                if ($r['unchanged']) {
                    $parts[] = "{$r['unchanged']} already imported (no change)";
                }
                if ($r['kept']) {
                    $parts[] = "{$r['kept']} entered on the platform and kept";
                }
                if ($r['replaced']) {
                    $parts[] = "{$r['replaced']} entered on the platform and replaced";
                }
                $parts[] = "{$r['late']} late";
                if (!empty($_POST['mark_absent'])) {
                    $parts[] = "{$r['absent']} marked absent";
                }
                $flash = ['type' => 'success', 'message' => 'Attendance saved for ' . date('j M', strtotime($r['from'])) . ' – ' . date('j M Y', strtotime($r['to'])) . ': ' . implode(', ', $parts) . '.',
                    'differences' => array_slice($r['differences'], 0, 200), 'more' => max(0, count($r['differences']) - 200)];
                activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Imported fingerprint log', 'hr/attendance-import.php',
                    "{$preview['file']} {$r['from']}..{$r['to']} added={$r['added']} updated={$r['updated']} kept={$r['kept']} replaced={$r['replaced']}");
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('attendance-import save: ' . $e->getMessage());
                $flash = ['type' => 'danger', 'message' => 'Could not save the attendance. Nothing was changed.'];
            }
        } elseif ($action === 'cancel') {
            unset($_SESSION['attimp_preview']);
            $flash = null;
        }
    }
    $_SESSION['attimp_flash'] = $flash;
    header('Location: attendance-import.php');
    exit;
}

// Preview table: staff x days
$grid = [];
$names = [];
if ($preview) {
    foreach ($preview['punches'] as [$sid, $ts]) {
        $d = substr($ts, 0, 10);
        $t = substr($ts, 11, 5);
        $cur = $grid[$sid][$d] ?? [$t, $t];
        $grid[$sid][$d] = [min($cur[0], $t), max($cur[1], $t)];
    }
    $ids = array_keys($grid);
    $in = implode(',', array_map('intval', $ids));
    foreach (dash_rows($pdo, "SELECT id, CONCAT(first_name, ' ', last_name) AS name FROM staffs WHERE id IN ($in)") as $s) {
        $names[$s['id']] = $s['name'];
    }
    uksort($grid, fn($a, $b) => strcmp($names[$a] ?? '', $names[$b] ?? ''));
    $existing = hr_attendance_existing($pdo, $ids, $preview['from'], $preview['to']);
    $manualCount = 0;
    foreach ($existing as $sid => $byDay) {
        foreach ($byDay as $d => $row) {
            if (isset($grid[$sid][$d]) && hr_attendance_is_manual($row)) {
                $manualCount++;
            }
        }
    }
}
// Names for the "differences" list after saving
if (!empty($flash['differences'])) {
    $ids = array_unique(array_column($flash['differences'], 'staff_id'));
    $in = implode(',', array_map('intval', $ids));
    foreach (dash_rows($pdo, "SELECT id, CONCAT(first_name, ' ', last_name) AS name FROM staffs WHERE id IN ($in)") as $s) {
        $names[$s['id']] = $s['name'];
    }
}
$statusLabel = ['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'half-day' => 'Half day'];
$registered = (int) $pdo->query('SELECT COUNT(*) FROM staff_fingerprints')->fetchColumn();

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <?= dash_header('Import fingerprint log', 'Turn the clock-in machine\'s export into staff attendance', '<a class="btn btn-outline-primary" href="attendance.php"><span class="fe fe-arrow-left mr-1"></span>Attendance</a>') ?>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>
        <?php if (!empty($flash['differences'])): ?>
          <div class="card shadow-sm mb-4">
            <div class="card-header"><strong>Kept your entries where the fingerprint disagrees (<?= count($flash['differences']) + (int) $flash['more'] ?>)</strong>
              <div class="small text-muted">These days were entered on the platform, so they were not changed. Check them and edit any that are wrong on the <a href="attendance.php">Attendance</a> page.</div></div>
            <div class="table-responsive">
              <table class="table table-sm mb-0">
                <thead><tr><th>Staff</th><th>Day</th><th>On the platform</th><th>Fingerprint says</th></tr></thead>
                <tbody>
                  <?php foreach ($flash['differences'] as $df): ?>
                    <tr>
                      <td><?= $h($names[$df['staff_id']] ?? ('#' . $df['staff_id'])) ?></td>
                      <td><?= $h(date('D j M Y', strtotime($df['date']))) ?></td>
                      <td><?= $h($statusLabel[$df['saved']] ?? $df['saved']) ?><?= $df['saved_in'] ? ' · in ' . $h($df['saved_in']) : '' ?></td>
                      <td><?= $h($statusLabel[$df['punch']] ?? $df['punch']) ?> · in <?= $h($df['punch_in']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
              <?php if ($flash['more']): ?><p class="small text-muted px-3 my-2">And <?= (int) $flash['more'] ?> more.</p><?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!$preview): ?>
          <div class="card shadow-sm mb-4">
            <div class="card-body">
              <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="upload">
                <div class="form-group">
                  <label for="file">Log file from the device</label>
                  <input type="file" class="form-control-file" id="file" name="file" accept=".csv,.xlsx,.txt,.dat" required>
                  <small class="form-text text-muted">.csv, .xlsx, .txt or .dat. Each row needs the person's device user ID (User ID / AC-No on the clock) and the punch date and time.</small>
                </div>
                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label for="order">Dates like 03/04/2026 mean</label>
                    <select class="custom-select" id="order" name="date_order">
                      <option value="dmy">3 April (day first)</option>
                      <option value="mdy">March 4 (month first)</option>
                    </select>
                  </div>
                </div>
                <div class="custom-control custom-checkbox mb-3">
                  <input type="checkbox" class="custom-control-input" id="sid" name="staff_ids" value="1">
                  <label class="custom-control-label" for="sid">If a device user ID is not linked on the Fingerprints page, treat it as the staff ID (only if staff were enrolled on the clock using their platform staff ID)</label>
                </div>
                <button class="btn btn-primary"><span class="fe fe-upload mr-1"></span>Read file</button>
              </form>
            </div>
            <div class="card-footer small text-muted">
              <?= $registered ?> staff <?= $registered === 1 ? 'is' : 'are' ?> linked to a device user ID. Links are managed on the <a href="fingerprints.php">Fingerprints</a> page.
              Check-ins after <?= $h($settings['late_after']) ?> are marked late (<a href="payroll-settings.php">change</a>).
            </div>
          </div>
        <?php else: ?>
          <form method="post" class="card shadow-sm mb-4">
            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
            <div class="card-header">
              <strong class="card-title mb-0"><?= $h($preview['file']) ?></strong>
              <div class="small text-muted"><?= count($preview['punches']) ?> punches · <?= (int) $preview['staff'] ?> staff · <?= $h(date('j M', strtotime($preview['from']))) ?> – <?= $h(date('j M Y', strtotime($preview['to']))) ?></div>
            </div>
            <?php if ($preview['unknown'] || $preview['bad']): ?>
              <div class="alert alert-warning m-3 mb-0 small">
                <?php if ($preview['unknown']): ?>Not matched to staff (register them on <a href="fingerprints.php">Fingerprints</a>): device user ID<?= count($preview['unknown']) === 1 ? '' : 's' ?> <?= $h(implode(', ', array_slice(array_keys($preview['unknown']), 0, 20))) ?><?= count($preview['unknown']) > 20 ? '…' : '' ?>.<?php endif; ?>
                <?php if ($preview['bad']): ?> <?= (int) $preview['bad'] ?> row<?= $preview['bad'] === 1 ? ' has' : 's have' ?> no readable date-time and <?= $preview['bad'] === 1 ? 'was' : 'were' ?> skipped.<?php endif; ?>
              </div>
            <?php endif; ?>
            <div class="table-responsive">
              <table class="table table-sm mb-0">
                <thead><tr><th>Staff</th><th>Day</th><th>In</th><th>Out</th><th>Fingerprint says</th><th>Already on the platform</th></tr></thead>
                <tbody>
                  <?php $shown = 0; foreach ($grid as $sid => $days): ksort($days); foreach ($days as $d => [$in, $out]): if (++$shown > 300) break 2;
                      $st = hr_attendance_status($in, $settings); ?>
                    <tr>
                      <td><?= $h($names[$sid] ?? ('#' . $sid)) ?></td>
                      <td><?= $h(date('D j M', strtotime($d))) ?></td>
                      <td><?= $h($in) ?></td>
                      <td><?= $out !== $in ? $h($out) : '<span class="text-muted">—</span>' ?></td>
                      <td><span class="badge badge-<?= $st === 'late' ? 'warning' : 'success' ?>"><?= $st === 'late' ? 'Late' : 'Present' ?></span></td>
                      <td class="small"><?php $ex = $existing[$sid][$d] ?? null;
                        if (!$ex): ?><span class="text-muted">—</span><?php
                        else: ?><?= $h($statusLabel[$ex['status']] ?? $ex['status']) ?><?= $ex['check_in'] ? ' · in ' . $h(substr($ex['check_in'], 0, 5)) : '' ?>
                          <span class="text-muted">(<?= hr_attendance_is_manual($ex) ? 'entered on the platform' : 'earlier import' ?>)</span><?php endif; ?></td>
                    </tr>
                  <?php endforeach; endforeach; ?>
                </tbody>
              </table>
              <?php if ($shown > 300): ?><p class="small text-muted px-3">Showing the first 300 staff-days.</p><?php endif; ?>
            </div>
            <div class="card-footer">
              <div class="custom-control custom-checkbox mb-2">
                <input type="checkbox" class="custom-control-input" id="abs" name="mark_absent" value="1">
                <label class="custom-control-label" for="abs">Mark active staff with no punch on a weekday in this period as absent (skips approved leave and days already marked)</label>
              </div>
              <p class="small text-muted mb-2">Days from an earlier fingerprint import are combined with these punches (earliest in, latest out), so importing the same or an overlapping file again is safe.</p>
              <?php if ($manualCount): ?>
                <p class="mb-1"><strong><?= $manualCount ?> day<?= $manualCount === 1 ? ' was' : 's were' ?> already entered on the platform.</strong> For those:</p>
                <div class="custom-control custom-radio">
                  <input type="radio" class="custom-control-input" id="mKeep" name="manual" value="keep" checked>
                  <label class="custom-control-label" for="mKeep">Keep what is on the platform <span class="text-muted">(you will see a list where the fingerprint disagrees)</span></label>
                </div>
                <div class="custom-control custom-radio mb-3">
                  <input type="radio" class="custom-control-input" id="mReplace" name="manual" value="replace">
                  <label class="custom-control-label" for="mReplace">Replace them with the fingerprint times</label>
                </div>
              <?php endif; ?>
              <button class="btn btn-primary" name="action" value="save">Save attendance</button>
              <button class="btn btn-secondary" name="action" value="cancel" formnovalidate>Start again</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
