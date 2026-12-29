<?php
// Settings > Backup: download the whole database as a compressed .sql.gz file,
// built in PHP (no mysqldump needed on the server). It can be restored with
// phpMyAdmin (Import) or `gunzip < file.sql.gz | mysql dbname`.
declare(strict_types=1);

$pageTitle  = 'Backup';
$activePage = 'backup';

require_once __DIR__ . '/../settings.php';
if (!$is_owner) { require __DIR__ . '/locked.php'; } // main super admin account only

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

/** Streams the dump. Rows are read unbuffered so large tables don't fill memory. */
function backup_stream(PDO $pdo, string $dbName): void
{
    @set_time_limit(0);
    @ini_set('zlib.output_compression', '0');
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $gz = function_exists('deflate_init');
    $file = preg_replace('/[^A-Za-z0-9_-]+/', '-', $dbName) . '-backup-' . date('Y-m-d-His') . ($gz ? '.sql.gz' : '.sql');
    header('Content-Type: ' . ($gz ? 'application/gzip' : 'application/sql'));
    header('Content-Disposition: attachment; filename="' . $file . '"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');

    $ctx = $gz ? deflate_init(ZLIB_ENCODING_GZIP, ['level' => 6]) : null;
    $buf = '';
    $out = function (string $s, bool $final = false) use (&$buf, $ctx): void {
        $buf .= $s;
        if (strlen($buf) >= 262144 || $final) {
            echo $ctx ? deflate_add($ctx, $buf, $final ? ZLIB_FINISH : ZLIB_NO_FLUSH) : $buf;
            $buf = '';
            flush();
        }
    };

    $reader = create_pdo();
    $reader->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
    $reader->exec("SET NAMES utf8mb4");
    // Timestamps are written in UTC, which is what the file's own "SET time_zone = '+00:00'" line
    // tells the restoring server to expect (otherwise every timestamp shifts by the server's offset).
    $reader->exec("SET time_zone = '+00:00'");
    $reader->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $reader->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');

    $out("-- Rinda AMS database backup\n-- Database: `$dbName`\n-- Created: " . date('Y-m-d H:i:s') . "\n"
        . "-- Restore: phpMyAdmin > Import, or: gunzip < this-file.sql.gz | mysql -u USER -p DATABASE\n\n"
        . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\nSET time_zone = '+00:00';\n\n");

    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
    $views = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_NUM);
    $q = fn(string $n) => '`' . str_replace('`', '``', $n) . '`';

    foreach ($tables as [$table]) {
        $create = $pdo->query('SHOW CREATE TABLE ' . $q($table))->fetch(PDO::FETCH_NUM)[1];
        $out("--\n-- Table " . $q($table) . "\n--\nDROP TABLE IF EXISTS " . $q($table) . ";\n$create;\n\n");

        $cols = $pdo->query('SHOW COLUMNS FROM ' . $q($table))->fetchAll(PDO::FETCH_ASSOC);
        $binary = [];
        $names = [];
        foreach ($cols as $i => $c) {
            $names[] = $q($c['Field']);
            $binary[$i] = (bool) preg_match('/blob|binary|bit\(/i', $c['Type']);
        }
        $prefix = 'INSERT INTO ' . $q($table) . ' (' . implode(', ', $names) . ') VALUES ';
        $st = $reader->query('SELECT * FROM ' . $q($table));
        $batch = [];
        $size = 0;
        while (($row = $st->fetch(PDO::FETCH_NUM)) !== false) {
            $vals = [];
            foreach ($row as $i => $v) {
                if ($v === null) {
                    $vals[] = 'NULL';
                } elseif ($binary[$i] ?? false) {
                    $vals[] = $v === '' ? "''" : '0x' . bin2hex((string) $v);
                } else {
                    $vals[] = $pdo->quote((string) $v);
                }
            }
            $line = '(' . implode(', ', $vals) . ')';
            $batch[] = $line;
            $size += strlen($line);
            if (count($batch) >= 200 || $size > 500000) {
                $out($prefix . "\n" . implode(",\n", $batch) . ";\n");
                $batch = [];
                $size = 0;
            }
        }
        $st->closeCursor();
        if ($batch) {
            $out($prefix . "\n" . implode(",\n", $batch) . ";\n");
        }
        $out("\n");
    }
    foreach ($views as [$view]) {
        $create = $pdo->query('SHOW CREATE VIEW ' . $q($view))->fetch(PDO::FETCH_NUM)[1];
        $create = preg_replace('/DEFINER=`[^`]*`@`[^`]*`\s*/', '', $create); // portable between servers
        $out("DROP VIEW IF EXISTS " . $q($view) . ";\n$create;\n\n");
    }
    $reader->exec('COMMIT');
    $out("SET FOREIGN_KEY_CHECKS = 1;\n-- End of backup\n", true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['backup_flash'] = 'Invalid session. Please refresh and try again.';
        header('Location: backup.php');
        exit;
    }
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Backup downloaded', 'settings/backup.php', 'database=' . $dbName);
    try {
        backup_stream($pdo, $dbName);
    } catch (Throwable $e) {
        error_log('backup: ' . $e->getMessage());
        if (!headers_sent()) {
            $_SESSION['backup_flash'] = 'The backup failed. Please try again.';
            header('Location: backup.php');
        }
    }
    exit;
}

$flash = $_SESSION['backup_flash'] ?? null;
unset($_SESSION['backup_flash']);
$stats = $pdo->query("SELECT COUNT(*) AS tables, COALESCE(SUM(data_length + index_length), 0) AS bytes, COALESCE(SUM(table_rows), 0) AS approx_rows
    FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'")->fetch(PDO::FETCH_ASSOC);
activity_log_ensure($pdo);
$last = $pdo->query("SELECT created_at, user_name FROM activity_log WHERE action = 'Backup downloaded' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$mb = fn($b) => number_format($b / 1048576, 1) . ' MB';

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-8">
        <div class="phead">
          <div>
            <h1 class="page-title">Backup</h1>
            <p>Download a complete copy of the school's database: students, results, fees, staff, everything.</p>
          </div>
        </div>
        <?php if ($flash): ?><div class="alert alert-danger"><?= $h($flash) ?></div><?php endif; ?>

        <div class="card shadow mb-4">
          <div class="card-body">
            <div class="row text-center mb-4">
              <div class="col-4"><div class="h4 mb-0"><?= (int) $stats['tables'] ?></div><small class="text-muted">lists (tables)</small></div>
              <div class="col-4"><div class="h4 mb-0">~<?= number_format((int) $stats['approx_rows']) ?></div><small class="text-muted">records</small></div>
              <div class="col-4"><div class="h4 mb-0"><?= $h($mb((int) $stats['bytes'])) ?></div><small class="text-muted">on the server</small></div>
            </div>
            <form method="post" id="backupForm" class="text-center">
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
              <button class="btn btn-primary btn-lg"><span class="fe fe-download mr-2"></span>Download backup</button>
              <p class="text-muted small mt-2 mb-0">
                <?php if ($last): ?>Last backup: <?= $h(date('j M Y, g:i a', strtotime($last['created_at']))) ?><?= $last['user_name'] ? ' by ' . $h($last['user_name']) : '' ?>.
                <?php else: ?>No backup has been downloaded from here yet.<?php endif; ?>
              </p>
            </form>
          </div>
        </div>

        <div class="card shadow mb-4">
          <div class="card-body small">
            <h5 class="card-title">Good to know</h5>
            <ul class="pl-3 mb-0">
              <li>You get one packed file (its name ends in <code>.sql.gz</code>), usually much smaller than the size above. You cannot read it in Word or Excel: it is for putting everything back.</li>
              <li><strong>Keep it safe.</strong> It holds children's and parents' personal details and everyone's passwords in secret code.
                Keep it in a private place, such as a memory stick that you lock away. Never send it by email or leave it on a shared computer.</li>
              <li>Download one at least weekly, and before big changes such as promoting students or the start of a new academic year.</li>
              <li>Photos and documents that were uploaded are not in this file. Ask the company that hosts your website if it keeps a copy of those.</li>
              <li>To put a backup back, give the file to your website technician (phpMyAdmin &rsaquo; Import). Everything saved after the backup is then lost.</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('#backupForm').on('submit', function () {
    var b = $(this).find('button');
    b.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2"></span>Preparing download…');
    setTimeout(function () { b.prop('disabled', false).html('<span class="fe fe-download mr-2"></span>Download backup'); }, 8000);
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
