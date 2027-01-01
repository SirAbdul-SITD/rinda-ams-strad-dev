<?php
/**
 * Pages of the report card formats, the same in the portals that have them:
 *   rf_page()/rf_html()           Assessments > Result format: formats, who uses which, behaviour lists, signatures
 *   rf_editor_html()              the drag and drop builder (ui/report-card-builder.js)
 *   rf_draft_answer()             what the builder saves to and reads from
 *   rc_print_page()/rc_choose()   Assessments > Print results
 *   rr_page()/rr_html()           Assessments > Behaviour and skills
 * Who may open them is decided by the small page in each portal.
 */
require_once __DIR__ . '/report-card.php';
require_once __DIR__ . '/report-card-starters.php';
require_once __DIR__ . '/school-logo.php';

if (!function_exists('rf_page')) {
    function rf_e($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    /** Addresses and school details the cards need, seen from an assessments/ page of the portal. */
    function rf_options(PDO $pdo, string $portal): array
    {
        $sch = school_info($pdo);
        $row = $pdo->query('SELECT curr_session, term_id, school_name, address FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        return ['school' => $sch, 'school_name' => (string) ($row['school_name'] ?? $sch['name'] ?? ''), 'school_address' => (string) ($row['address'] ?? ''),
            'session' => (string) ($row['curr_session'] ?? ''), 'term' => (int) ($row['term_id'] ?? 1) ?: 1,
            'photos' => ($portal === 'parent' && !empty($sch['site_url']) ? rtrim($sch['site_url'], '/') . '/' : '../../') . 'uploads/student-profiles/',
            'logo' => school_logo_src('../assets/images/logo.jpg?v=' . school_logo_version()), 'image' => 'result-image.php?f='];
    }

    function rf_csrf_ok(): bool
    {
        return is_string($_POST['csrf_token'] ?? null) && !empty($_SESSION['csrf_token']) && hash_equals((string) $_SESSION['csrf_token'], $_POST['csrf_token']);
    }

    /** An upload above the server's limit arrives as an empty form. */
    function rf_too_large(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
    }

    function rf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . rf_e($_SESSION['csrf_token'] ?? '') . '">';
    }

    function rf_not_ready(bool $owner): string
    {
        return '<div class="alert alert-info">' . ($owner
            ? 'One step first: open <a href="../settings/db-update.php">Settings &gt; Database update</a> and run it. It adds the new tables and changes nothing that is already there.'
            : 'This is not switched on yet. Please ask the super admin to run Settings &gt; Database update.') . '</div>';
    }

    function rf_scripts(array $names): string
    {
        $out = '';
        foreach ($names as $n) {
            $out .= '<script src="../ui/' . $n . '?v=' . (int) @filemtime(dirname(__DIR__) . '/super-admin/ui/' . $n) . '"></script>';
        }
        return $out;
    }

    /** Styles of these pages, for the page's <head>. */
    function rf_styles(): string
    {
        return '<link rel="stylesheet" href="../ui/report-card-builder.css?v=' . (int) @filemtime(dirname(__DIR__) . '/super-admin/ui/report-card-builder.css') . '">';
    }

    // ================================================================== Result format (list)

    function rf_page(PDO $pdo, string $portal, string $by): array
    {
        $p = ['ready' => rf_ready($pdo), 'owner' => $portal === 'super-admin', 'tab' => in_array($_GET['tab'] ?? '', ['ratings', 'signatures'], true) ? $_GET['tab'] : 'formats', 'flash' => $_SESSION['rf_flash'] ?? null];
        unset($_SESSION['rf_flash']);
        if (!$p['ready']) {
            return $p;
        }
        if (isset($_GET['download']) && is_scalar($_GET['download'])) {
            rf_download($pdo, (int) $_GET['download']);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            rf_action($pdo, $by);
        }
        $p['formats'] = $pdo->query('SELECT * FROM result_formats ORDER BY name, id')->fetchAll(PDO::FETCH_ASSOC);
        $p['sections'] = $pdo->query('SELECT id, section FROM sections WHERE status = 1 ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
        $p['classes'] = $pdo->query('SELECT id, TRIM(class) AS class, section_id FROM classes WHERE status = 1 ORDER BY section_id, class')->fetchAll(PDO::FETCH_ASSOC);
        $p['uses'] = rf_uses($pdo);
        $o = rf_options($pdo, $portal);
        $p['sample'] = rc_sample($pdo, $o);
        $p['meta'] = rc_meta($pdo);
        $p['image'] = $o['image'];
        $p['items'] = rf_rating_items($pdo);
        $p['scale'] = rf_rating_scale($pdo);
        $p['signatures'] = rf_signatures($pdo);
        return $p;
    }

    function rf_back(string $type, string $msg, string $to = 'result-format.php#top'): void
    {
        $_SESSION['rf_flash'] = [$type, $msg];
        header('Location: ' . $to);
        exit;
    }

    /** The usual behaviour and skills, put in once so a new format has something to show. */
    function rf_seed_items(PDO $pdo): void
    {
        if ($pdo->query('SELECT 1 FROM result_rating_items LIMIT 1')->fetchColumn()) {
            return;
        }
        $st = $pdo->prepare('INSERT INTO result_rating_items (grp, name, sort) VALUES (?, ?, ?)');
        $i = 0;
        foreach (rf_rating_defaults() as $g => $list) {
            foreach ($list as $n) {
                $st->execute([$g, $n, ++$i]);
            }
        }
    }

    function rf_add(PDO $pdo, string $name, array $design, string $by): int
    {
        $name = trim(preg_replace('/\s+/', ' ', $name)) ?: 'Report card';
        $pdo->prepare('INSERT INTO result_formats (name, design, updated_by) VALUES (?, ?, ?)')->execute([mb_substr($name, 0, 120), rf_json(rf_clean($design)), mb_substr($by, 0, 150)]);
        return (int) $pdo->lastInsertId();
    }

    function rf_action(PDO $pdo, string $by): void
    {
        $tab = in_array($_GET['tab'] ?? '', ['ratings', 'signatures'], true) ? $_GET['tab'] : '';
        $here = 'result-format.php' . ($tab !== '' ? "?tab=$tab" : '');
        if (rf_too_large()) {
            rf_back('danger', 'That file is too large for this server. Please use a smaller one.', $here);
        }
        if (!rf_csrf_ok()) {
            rf_back('danger', 'Your session expired. Please try again.', $here);
        }
        $str = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
        $id = is_scalar($_POST['id'] ?? null) ? (int) $_POST['id'] : 0;
        try {
            switch ($str('action')) {
                case 'create':
                    $s = rf_starters()[$str('starter')] ?? null;
                    if (!$s) {
                        rf_back('danger', 'Choose one of the formats to start from.');
                    }
                    rf_seed_items($pdo);
                    header('Location: result-format-edit.php?id=' . rf_add($pdo, $str('name') ?: $s[0], $s[2], $by));
                    exit;
                case 'copy':
                    $f = rf_get($pdo, $id);
                    if (!$f) {
                        rf_back('danger', 'That format is no longer there.');
                    }
                    rf_add($pdo, mb_substr($f['name'], 0, 110) . ' (copy)', json_decode($f['design'], true) ?: [], $by);
                    rf_back('success', 'Copied. The copy is a draft: nothing prints with it yet.');
                    // no break
                case 'delete':
                    $f = rf_get($pdo, $id);
                    if (!$f) {
                        rf_back('danger', 'That format is no longer there.');
                    }
                    // A class or section that was removed since no longer counts.
                    $st = $pdo->prepare("SELECT COUNT(*) FROM result_format_use u LEFT JOIN classes c ON u.scope = 'class' AND c.id = u.scope_id LEFT JOIN sections s ON u.scope = 'section' AND s.id = u.scope_id
                        WHERE u.format_id = ? AND (u.scope = 'all' OR c.status = 1 OR s.status = 1)");
                    $st->execute([$id]);
                    if ($st->fetchColumn()) {
                        rf_back('warning', $f['name'] . ' is in use. Choose another format for those classes first, then delete it.');
                    }
                    $pdo->prepare('DELETE FROM result_format_use WHERE format_id = ?')->execute([$id]);
                    $pdo->prepare('DELETE FROM result_formats WHERE id = ?')->execute([$id]);
                    rf_back('success', $f['name'] . ' was deleted. No marks or results were changed.');
                    // no break
                case 'use':
                    $live = $pdo->query('SELECT id FROM result_formats WHERE live IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN);
                    $live = array_map('intval', $live);
                    $want = [['all', 0, $_POST['all'] ?? '']];
                    foreach (['section', 'class'] as $scope) {
                        foreach (is_array($_POST[$scope] ?? null) ? $_POST[$scope] : [] as $k => $v) {
                            $want[] = [$scope, (int) $k, $v];
                        }
                    }
                    $pdo->beginTransaction();
                    foreach ($want as [$scope, $k, $v]) {
                        $v = is_scalar($v) ? (int) $v : 0;
                        if (in_array($v, $live, true)) {
                            $pdo->prepare('INSERT INTO result_format_use (scope, scope_id, format_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE format_id = VALUES(format_id)')->execute([$scope, $k, $v]);
                        } else {
                            $pdo->prepare('DELETE FROM result_format_use WHERE scope = ? AND scope_id = ?')->execute([$scope, $k]);
                        }
                    }
                    $pdo->commit();
                    rf_back('success', 'Saved. Results print with these formats from now on.');
                    // no break
                case 'import':
                    rf_back(...rf_import($pdo, $_FILES['file'] ?? null, $by));
                    // no break
                case 'items':
                    rf_items_save($pdo, json_decode($str('items'), true), json_decode($str('scale'), true));
                    rf_back('success', 'Saved. Ratings already given are kept.', $here);
                    // no break
                case 'sign':
                    $kind = $str('kind');
                    $ref = $kind === 'teacher' && is_scalar($_POST['ref'] ?? null) ? (int) $_POST['ref'] : 0;
                    if (!in_array($kind, ['head', 'second', 'stamp', 'teacher'], true) || ($kind === 'teacher' && !$ref)) {
                        rf_back('danger', $kind === 'teacher' ? 'Choose the class first.' : 'Choose what the picture is for.', $here);
                    }
                    if (isset($_POST['remove'])) {
                        $pdo->prepare('DELETE FROM result_signatures WHERE kind = ? AND ref_id = ?')->execute([$kind, $ref]);
                        rf_back('success', 'Removed. Report cards show an empty line there.', $here);
                    }
                    if ($bad = rf_upload_error($_FILES['file'] ?? null)) {
                        rf_back('danger', $bad, $here);
                    }
                    $file = rf_image_save($_FILES['file']['tmp_name'], 900);
                    $pdo->prepare('INSERT INTO result_signatures (kind, ref_id, file) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE file = VALUES(file)')->execute([$kind, $ref, $file]);
                    rf_back('success', 'Saved.', $here);
                    // no break
                default:
                    rf_back('danger', 'Nothing was changed. Please try again.', $here);
            }
        } catch (RuntimeException $e) {
            if ($e instanceof PDOException) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('result-format: ' . $e->getMessage());
                rf_back('danger', 'That could not be saved. Please try again.', $here);
            }
            rf_back('danger', $e->getMessage(), $here);
        }
    }

    /** Behaviour and skills: rows changed here keep their number, so ratings already given stay with them. */
    function rf_items_save(PDO $pdo, $items, $scale): void
    {
        if (!is_array($items) || !is_array($scale)) {
            throw new RuntimeException('Nothing was saved: the page did not send the list. Please try again.');
        }
        $pdo->beginTransaction();
        $keep = [];
        $n = 0;
        foreach (array_slice($items, 0, 100) as $r) {
            $grp = is_array($r) ? mb_substr(trim((string) ($r['grp'] ?? '')), 0, 60) : '';
            $name = is_array($r) ? mb_substr(trim((string) ($r['name'] ?? '')), 0, 120) : '';
            if ($grp === '' || $name === '') {
                continue;
            }
            $id = (int) ($r['id'] ?? 0);
            $v = [$grp, $name, max(0, (int) ($r['section'] ?? 0)), ++$n];
            $st = $pdo->prepare('SELECT 1 FROM result_rating_items WHERE id = ?');
            $st->execute([$id]);
            if ($id && $st->fetchColumn()) {
                $pdo->prepare('UPDATE result_rating_items SET grp = ?, name = ?, section_id = ?, sort = ?, status = 1 WHERE id = ?')->execute(array_merge($v, [$id]));
            } else {
                $pdo->prepare('INSERT INTO result_rating_items (grp, name, section_id, sort) VALUES (?, ?, ?, ?)')->execute($v);
                $id = (int) $pdo->lastInsertId();
            }
            $keep[] = $id;
        }
        // Taken off the list: hidden, not deleted, so old ratings are still in the database.
        $pdo->exec('UPDATE result_rating_items SET status = 0' . ($keep ? ' WHERE id NOT IN (' . implode(',', $keep) . ')' : ''));
        $out = [];
        foreach (array_slice($scale, 0, 10) as $r) {
            $k = is_array($r) ? mb_substr(trim((string) ($r[0] ?? '')), 0, 12) : '';
            if ($k !== '' && !isset($out[$k])) {
                $out[$k] = [$k, mb_substr(trim((string) ($r[1] ?? '')), 0, 60)];
            }
        }
        if (count($out) < 2) {
            $pdo->rollBack();
            throw new RuntimeException('Nothing was saved: the scale needs at least two ratings.');
        }
        $pdo->prepare("INSERT INTO app_settings (name, value) VALUES ('result_rating_scale', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)")->execute([json_encode(array_values($out), JSON_UNESCAPED_UNICODE)]);
        $pdo->commit();
    }

    /** A format as one file, with its pictures, to use in another school. Signatures and pupils are never in it. */
    function rf_download(PDO $pdo, int $id): void
    {
        $f = rf_get($pdo, $id);
        if (!$f) {
            rf_back('danger', 'That format is no longer there.');
        }
        $d = rf_clean(json_decode($f['design'], true));
        unset($d['trace']);
        $files = [];
        foreach ($d['blocks'] as $b) {
            $src = $b['p']['src'] ?? '';
            if ($b['t'] === 'image' && $src !== '' && is_file(rf_dir() . '/' . $src)) {
                $files[$src] = base64_encode((string) file_get_contents(rf_dir() . '/' . $src));
            }
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . (trim(preg_replace('/[^A-Za-z0-9]+/', '-', $f['name']), '-') ?: 'report-card') . '.rinda-format.json"');
        echo json_encode(['rinda_format' => 1, 'name' => $f['name'], 'design' => $d, 'files' => (object) $files], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    /** @return array{string, string} */
    function rf_import(PDO $pdo, $file, string $by): array
    {
        if ($bad = rf_upload_error($file)) {
            return ['danger', $bad];
        }
        $j = json_decode((string) file_get_contents($file['tmp_name']), true);
        if (!is_array($j) || ($j['rinda_format'] ?? 0) !== 1 || !is_array($j['design'] ?? null)) {
            return ['danger', 'That is not a format file. Use a file saved with "Download" on this page.'];
        }
        $d = rf_clean($j['design']);
        unset($d['trace']);
        $new = [];
        foreach ($d['blocks'] as &$b) {
            if ($b['t'] !== 'image' || $b['p']['src'] === '') {
                continue;
            }
            $src = $b['p']['src'];
            if (!isset($new[$src])) {
                $new[$src] = '';
                $raw = is_string($j['files'][$src] ?? null) && count($new) <= 30 ? base64_decode($j['files'][$src], true) : false;
                if ($raw !== false && $raw !== '' && ($tmp = tempnam(sys_get_temp_dir(), 'rf'))) {
                    file_put_contents($tmp, $raw);
                    try {
                        $new[$src] = rf_image_save($tmp);
                    } finally {
                        @unlink($tmp);
                    }
                }
            }
            $b['p']['src'] = $new[$src];
        }
        unset($b);
        rf_seed_items($pdo);
        $id = rf_add($pdo, is_string($j['name'] ?? null) ? $j['name'] : 'Report card', $d, $by);
        return ['success', 'Format added as a draft. Open it, check it with one of your pupils, then publish it.', "result-format-edit.php?id=$id"];
    }

    function rf_html(array $p): string
    {
        $h = 'rf_e';
        ob_start(); ?>
  <div class="container-fluid" id="rf">
    <div class="phead">
      <div>
        <h1 class="page-title">Result format</h1>
        <p>Design your school's own report card. Marks and results are never changed here.</p>
      </div>
      <?php if ($p['ready']): ?><div class="phead-actions"><a class="btn btn-secondary" href="print-results.php"><span class="fe fe-printer mr-2" aria-hidden="true"></span>Print results</a></div><?php endif; ?>
    </div>
    <?php if ($p['flash']): ?><div class="alert alert-<?= $h($p['flash'][0]) ?>" role="status"><?= $h($p['flash'][1]) ?></div><?php endif; ?>
    <?php if (!$p['ready']): ?><?= rf_not_ready($p['owner']) ?></div><?php return (string) ob_get_clean(); endif; ?>
    <ul class="nav nav-pills mb-4">
      <?php foreach (['formats' => 'Formats', 'ratings' => 'Behaviour and skills', 'signatures' => 'Signatures and stamp'] as $k => $l): ?>
        <li class="nav-item"><a class="nav-link<?= $p['tab'] === $k ? ' active' : '' ?>" href="result-format.php<?= $k === 'formats' ? '' : "?tab=$k" ?>"<?= $p['tab'] === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?= $p['tab'] === 'ratings' ? rf_html_ratings($p) : ($p['tab'] === 'signatures' ? rf_html_signatures($p) : rf_html_formats($p)) ?>
  </div>
        <?php
        return (string) ob_get_clean();
    }

    function rf_html_formats(array $p): string
    {
        $h = 'rf_e';
        $live = array_filter($p['formats'], fn($f) => $f['live'] !== null);
        $names = array_column($p['classes'], 'class', 'id');
        $used = [];
        foreach ($p['uses'] as $scope => $rows) {
            foreach ($rows as $k => $f) {
                $n = $scope === 'all' ? 'Whole school' : ($scope === 'section' ? ($p['sections'][$k] ?? '') : ($names[$k] ?? ''));
                if ($n !== '') {
                    $used[$f][] = $n;
                }
            }
        }
        $pick = static function (string $name, int $now, string $none, string $label) use ($live, $h): string {
            $o = '<select class="custom-select" name="' . $h($name) . '" aria-label="' . $h($label) . '"><option value="0">' . $h($none) . '</option>';
            foreach ($live as $f) {
                $o .= '<option value="' . (int) $f['id'] . '"' . ((int) $f['id'] === $now ? ' selected' : '') . '>' . $h($f['name']) . '</option>';
            }
            return $o . '</select>';
        };
        $previews = [];
        ob_start(); ?>
    <?php if ($p['formats']): ?>
    <div class="rf-grid mb-4">
      <?php foreach ($p['formats'] as $f): $previews['f' . $f['id']] = rf_clean(json_decode($f['design'], true)); $draft = $f['live'] === null; ?>
        <div class="card rf-card"><div class="card-body">
          <a class="rf-thumb" href="result-format-edit.php?id=<?= (int) $f['id'] ?>" data-design="f<?= (int) $f['id'] ?>" aria-label="Edit <?= $h($f['name']) ?>"></a>
          <h2 class="h5 mb-1"><?= $h($f['name']) ?></h2>
          <p class="mb-2"><?php if ($draft): ?><span class="badge badge-secondary">Draft</span><?php else: ?><span class="badge badge-success">Published</span><?php endif; ?>
            <?php if (!$draft && rf_json(rf_design_live($previews['f' . $f['id']])) !== rf_json(rf_clean(json_decode($f['live'], true)))): ?><span class="badge badge-warning">Changes not published</span><?php endif; ?></p>
          <p class="text-muted small"><?= isset($used[$f['id']]) ? 'Used by ' . $h(implode(', ', array_slice($used[$f['id']], 0, 4)) . (count($used[$f['id']]) > 4 ? ' and ' . (count($used[$f['id']]) - 4) . ' more' : '')) : 'Not used by any class yet' ?></p>
          <div class="d-flex flex-wrap" style="gap:8px">
            <a class="btn btn-primary btn-sm" href="result-format-edit.php?id=<?= (int) $f['id'] ?>">Edit</a>
            <form method="post"><?= rf_field() ?><input type="hidden" name="id" value="<?= (int) $f['id'] ?>"><button class="btn btn-secondary btn-sm" name="action" value="copy">Copy</button></form>
            <a class="btn btn-secondary btn-sm" href="result-format.php?download=<?= (int) $f['id'] ?>" download>Download</a>
            <form method="post" data-ask="Delete <?= $h($f['name']) ?>? Marks and results are not affected."><?= rf_field() ?><input type="hidden" name="id" value="<?= (int) $f['id'] ?>"><button class="btn btn-outline-danger btn-sm" name="action" value="delete">Delete</button></form>
          </div>
        </div></div>
      <?php endforeach; ?>
    </div>

    <form method="post" class="card mb-4" id="use"><div class="card-body">
      <?= rf_field() ?>
      <h2 class="h5">Who prints with which format</h2>
      <?php if (!$live): ?>
        <p class="text-muted mb-0">Publish a format first. Until then a pupil's page keeps the standard printout, and Print results uses a ready format for a whole class.</p>
      <?php else: ?>
        <p class="text-muted">A class uses its own choice, then its section's, then the whole school's. Give the Islamiyyah section a format of its own and pupils in two classes get a separate card for it.</p>
        <div class="rf-use"><label>Whole school</label><?= $pick('all', $p['uses']['all'][0] ?? 0, 'Standard printout', 'Whole school') ?></div>
        <?php foreach ($p['sections'] as $sid => $s): $in = array_filter($p['classes'], fn($c) => (int) $c['section_id'] === (int) $sid); ?>
          <div class="rf-use"><label><?= $h($s) ?></label><?= $pick("section[$sid]", $p['uses']['section'][$sid] ?? 0, 'Same as whole school', $s) ?></div>
          <?php if ($in): $open = array_filter($in, fn($c) => isset($p['uses']['class'][$c['id']])); ?>
            <details class="rf-classes"<?= $open ? ' open' : '' ?>><summary>Choose per class (<?= count($in) ?>)</summary>
              <?php foreach ($in as $c): ?><div class="rf-use"><label><?= $h($c['class']) ?></label><?= $pick("class[{$c['id']}]", $p['uses']['class'][$c['id']] ?? 0, 'Same as section', $c['class']) ?></div><?php endforeach; ?>
            </details>
          <?php endif; ?>
        <?php endforeach; ?>
        <button class="btn btn-primary mt-3" name="action" value="use">Save</button>
      <?php endif; ?>
    </div></form>
    <?php endif; ?>

    <div class="card mb-4" id="new"><div class="card-body">
      <h2 class="h5"><?= $p['formats'] ? 'New format' : 'Choose a format to start from' ?></h2>
      <p class="text-muted">Everything in it can be moved, changed or removed. To copy the report card you use now, start with any of these and add a photo of yours to trace.</p>
      <div class="rf-grid">
        <?php foreach (rf_starters() as $k => [$name, $what, $d]): $previews["s$k"] = $d; ?>
          <form method="post" class="rf-start"><?= rf_field() ?><input type="hidden" name="starter" value="<?= $h($k) ?>">
            <button name="action" value="create"><span class="rf-thumb" data-design="s<?= $h($k) ?>"></span><strong><?= $h($name) ?></strong><span class="text-muted small"><?= $h($what) ?></span></button></form>
        <?php endforeach; ?>
      </div>
      <form method="post" enctype="multipart/form-data" class="mt-4 rf-file"><?= rf_field() ?><input type="hidden" name="action" value="import">
        <label for="rfFile" class="mb-1">Have a format file from another school?</label>
        <div class="d-flex flex-wrap" style="gap:8px"><input type="file" class="form-control-file" id="rfFile" name="file" accept=".json,application/json" required style="max-width:320px"><button class="btn btn-secondary">Add it</button></div></form>
    </div></div>
    <?= rf_scripts(['report-card.js']) ?>
    <script>
    (function () {
      var D = <?= rf_js($previews) ?>, C = <?= rf_js($p['sample']) ?>, M = <?= rf_js($p['meta']) ?>, I = <?= rf_js($p['image']) ?>;
      function show(e) {
        var d = D[e.dataset.design], s = RC.paper(d), i = document.createElement('span'), px = 96 / 25.4, k = Math.min(e.clientWidth / (s[0] * px), e.clientHeight / (s[1] * px));
        i.className = 'rf-sheet'; i.style.width = s[0] + 'mm'; i.style.height = s[1] + 'mm'; i.style.transform = 'translate(-50%,-50%) scale(' + k + ')';
        e.replaceChildren(i); RC.mount(i, d, C, M, 0, { image: I });
      }
      var o = new IntersectionObserver(function (l) { l.forEach(function (x) { if (x.isIntersecting) { o.unobserve(x.target); show(x.target); } }); }, { rootMargin: '200px' });
      document.querySelectorAll('.rf-thumb').forEach(function (e) { o.observe(e); });
      document.querySelectorAll('form[data-ask]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.ask)) e.preventDefault(); }); });
    })();
    </script>
        <?php
        return (string) ob_get_clean();
    }

    /** What is printed: the design without the photo that was traced. */
    function rf_design_live(array $d): array
    {
        unset($d['trace']);
        return $d;
    }

    function rf_html_ratings(array $p): string
    {
        $h = 'rf_e';
        $items = array_map(fn($r) => ['id' => (int) $r['id'], 'grp' => $r['grp'], 'name' => $r['name'], 'section' => (int) $r['section_id']], $p['items']);
        $new = !$items;
        if ($new) {
            foreach (rf_rating_defaults() as $g => $l) {
                foreach ($l as $n) {
                    $items[] = ['id' => 0, 'grp' => $g, 'name' => $n, 'section' => 0];
                }
            }
        }
        $scale = [];
        foreach ($p['scale'] as $k => $v) {
            $scale[] = [(string) $k, $v];
        }
        ob_start(); ?>
    <form method="post" id="rfItems"><?= rf_field() ?><input type="hidden" name="action" value="items"><input type="hidden" name="items"><input type="hidden" name="scale">
      <div class="card mb-4"><div class="card-body">
        <h2 class="h5">What teachers rate</h2>
        <p class="text-muted">Class teachers fill these in at Assessments &gt; Behaviour and skills. Items with the same heading print together.<?= $new ? ' This is a usual list: change it as you like, then save.' : '' ?></p>
        <div id="rfRows"></div>
        <button type="button" class="btn btn-secondary btn-sm mt-2" id="rfAdd"><span class="fe fe-plus mr-1" aria-hidden="true"></span>Add an item</button>
      </div></div>
      <div class="card mb-4"><div class="card-body">
        <h2 class="h5">The scale</h2>
        <p class="text-muted">Best first. Use numbers or letters, up to ten.</p>
        <div id="rfScale"></div>
        <button type="button" class="btn btn-secondary btn-sm mt-2" id="rfAddS"><span class="fe fe-plus mr-1" aria-hidden="true"></span>Add a rating</button>
      </div></div>
      <button class="btn btn-primary mb-4">Save</button>
    </form>
    <datalist id="rfGroups"></datalist>
    <script>
    (function () {
      var items = <?= rf_js($items) ?>, scale = <?= rf_js($scale) ?>, sections = <?= rf_js(array_map(null, array_keys($p['sections']), array_values($p['sections']))) ?>;
      var rows = document.getElementById('rfRows'), sc = document.getElementById('rfScale'), form = document.getElementById('rfItems'), groups = document.getElementById('rfGroups');
      function input(v, label, max, list) { var i = document.createElement('input'); i.className = 'form-control'; i.value = v; i.maxLength = max; i.placeholder = label; i.setAttribute('aria-label', label); if (list) i.setAttribute('list', list); return i; }
      function btn(icon, label, fn) { var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-secondary btn-sm'; b.setAttribute('aria-label', label); b.title = label; var s = document.createElement('span'); s.className = 'fe fe-' + icon; b.appendChild(s); b.onclick = fn; return b; }
      function move(r, up) { var o = up ? r.previousElementSibling : r.nextElementSibling; if (o) { r.parentNode.insertBefore(up ? r : o, up ? o : r); form.dispatchEvent(new Event('input', { bubbles: true })); } }
      function names() { groups.replaceChildren(); var s = {}; rows.querySelectorAll('.g').forEach(function (i) { var v = i.value.trim(); if (v && !s[v]) { s[v] = 1; var o = document.createElement('option'); o.value = v; groups.appendChild(o); } }); }
      function add(x) {
        var r = document.createElement('div'); r.className = 'rf-row'; r.dataset.id = x.id;
        var g = input(x.grp, 'Heading', 60, 'rfGroups'), n = input(x.name, 'What is rated', 120), s = document.createElement('select'); g.classList.add('g'); n.classList.add('n');
        s.className = 'custom-select'; s.setAttribute('aria-label', 'For');
        [[0, 'All sections']].concat(sections).forEach(function (o) { var e = document.createElement('option'); e.value = o[0]; e.textContent = o[1]; if (+o[0] === x.section) e.selected = true; s.appendChild(e); });
        g.onchange = names;
        r.append(g, n, s, btn('arrow-up', 'Move up', function () { move(r, true); }), btn('arrow-down', 'Move down', function () { move(r, false); }), btn('trash-2', 'Remove', function () { r.remove(); names(); }));
        rows.appendChild(r); return r;
      }
      function addS(x) {
        var r = document.createElement('div'); r.className = 'rf-row rf-two'; var a = input(x[0], 'Rating', 12), b = input(x[1], 'Meaning', 60); a.classList.add('a'); b.classList.add('m');
        r.append(a, b, btn('arrow-up', 'Move up', function () { move(r, true); }), btn('arrow-down', 'Move down', function () { move(r, false); }), btn('trash-2', 'Remove', function () { r.remove(); })); sc.appendChild(r); return r;
      }
      items.forEach(add); scale.forEach(addS); names();
      document.getElementById('rfAdd').onclick = function () { var l = rows.lastElementChild; add({ id: 0, grp: l ? l.querySelector('.g').value : 'Behaviour', name: '', section: 0 }).querySelector('.n').focus(); };
      document.getElementById('rfAddS').onclick = function () { addS(['', '']).querySelector('.a').focus(); };
      form.addEventListener('submit', function () {
        form.elements.items.value = JSON.stringify([].map.call(rows.children, function (r) { return { id: +r.dataset.id, grp: r.querySelector('.g').value, name: r.querySelector('.n').value, section: +r.querySelector('select').value }; }));
        form.elements.scale.value = JSON.stringify([].map.call(sc.children, function (r) { return [r.querySelector('.a').value, r.querySelector('.m').value]; }));
      });
    })();
    </script>
        <?php
        return (string) ob_get_clean();
    }

    function rf_html_signatures(array $p): string
    {
        $h = 'rf_e';
        $img = $p['image'];
        ob_start(); ?>
    <p class="text-muted">Sign on white paper, take a clear photo and crop it close, or use a PNG with a see-through background. They print where the format has a signature or stamp block.</p>
    <div class="rf-grid mb-4">
      <?php foreach (['head' => ['Head of school', 'Signature of the head'], 'second' => ['Head of Islamiyyah', 'For Islamiyyah cards'], 'stamp' => ['School stamp', 'The school\'s stamp or seal']] as $k => [$l, $what]): $file = $p['signatures'][$k][0] ?? ''; ?>
        <div class="card"><div class="card-body">
          <h2 class="h5 mb-1"><?= $h($l) ?></h2><p class="text-muted small"><?= $h($what) ?></p>
          <div class="rf-sign"><?= $file !== '' ? '<img src="' . $h($img . $file) . '" alt="' . $h($l) . '">' : '<span class="text-muted">None yet</span>' ?></div>
          <form method="post" enctype="multipart/form-data"><?= rf_field() ?><input type="hidden" name="action" value="sign"><input type="hidden" name="kind" value="<?= $k ?>">
            <input type="file" class="form-control-file mb-2" name="file" accept="image/png,image/jpeg,image/webp" required aria-label="Picture for <?= $h($l) ?>">
            <button class="btn btn-primary btn-sm"><?= $file !== '' ? 'Replace' : 'Save' ?></button>
            <?php if ($file !== ''): ?><button class="btn btn-outline-danger btn-sm" name="remove" value="1" formnovalidate>Remove</button><?php endif; ?></form>
        </div></div>
      <?php endforeach; ?>
    </div>
    <div class="card mb-4"><div class="card-body">
      <h2 class="h5">Class teachers</h2>
      <p class="text-muted">One signature for each class. When the class teacher changes, replace the picture.</p>
      <form method="post" enctype="multipart/form-data" class="d-flex flex-wrap align-items-end mb-3" style="gap:12px"><?= rf_field() ?><input type="hidden" name="action" value="sign"><input type="hidden" name="kind" value="teacher">
        <div><label for="sgClass">Class</label><select class="custom-select" id="sgClass" name="ref" required><option value="">Choose a class</option><?php foreach ($p['classes'] as $c): ?><option value="<?= (int) $c['id'] ?>"><?= $h($c['class']) ?></option><?php endforeach; ?></select></div>
        <div><label for="sgFile">Signature</label><input type="file" class="form-control-file" id="sgFile" name="file" accept="image/png,image/jpeg,image/webp" required></div>
        <button class="btn btn-primary">Save</button></form>
      <?php $names = array_column($p['classes'], 'class', 'id'); foreach ($p['signatures']['teacher'] ?? [] as $ref => $file): if (!isset($names[$ref])) { continue; } ?>
        <div class="rf-use"><label><?= $h($names[$ref]) ?></label><span class="rf-sign rf-small"><img src="<?= $h($img . $file) ?>" alt="Signature for <?= $h($names[$ref]) ?>"></span>
          <form method="post"><?= rf_field() ?><input type="hidden" name="action" value="sign"><input type="hidden" name="kind" value="teacher"><input type="hidden" name="ref" value="<?= (int) $ref ?>"><button class="btn btn-outline-danger btn-sm" name="remove" value="1">Remove</button></form></div>
      <?php endforeach; ?>
    </div></div>
        <?php
        return (string) ob_get_clean();
    }

    // ================================================================== the builder

    function rf_say(array $a, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    /** Pupils to try a design with: the last term that has marks, those with most subjects first. */
    function rf_try_pupils(PDO $pdo): array
    {
        $last = $pdo->query('SELECT session, term FROM assessment_marks WHERE term BETWEEN 1 AND 3 GROUP BY session, term ORDER BY session DESC, term DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (!$last) {
            return ['session' => '', 'term' => 0, 'list' => []];
        }
        $st = $pdo->prepare("SELECT s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, TRIM(c.class) AS class, x.n FROM (SELECT student_id, COUNT(DISTINCT subject_id) AS n FROM assessment_marks WHERE session = ? AND term = ? GROUP BY student_id) x
            INNER JOIN students s ON s.id = x.student_id LEFT JOIN classes c ON c.id = s.class_id ORDER BY c.class, name");
        $st->execute([$last['session'], $last['term']]);
        return ['session' => (string) $last['session'], 'term' => (int) $last['term'], 'list' => $st->fetchAll(PDO::FETCH_ASSOC)];
    }

    /** What the builder asks for: save, publish, a picture, a pupil's card. */
    function rf_draft_answer(PDO $pdo, string $portal, string $by, int $userId): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            rf_say(['success' => false, 'message' => 'Nothing to do.'], 405);
        }
        if (rf_too_large()) {
            rf_say(['success' => false, 'message' => 'That is too large for this server. Please use a smaller picture.'], 413);
        }
        if (!rf_csrf_ok()) {
            rf_say(['success' => false, 'message' => 'Your session expired. Reload the page and try again.'], 419);
        }
        if (!rf_ready($pdo)) {
            rf_say(['success' => false, 'message' => 'Run Settings > Database update first.'], 409);
        }
        $act = $_POST['action'] ?? '';
        $id = is_scalar($_POST['id'] ?? null) ? (int) $_POST['id'] : 0;
        try {
            if ($act === 'upload') {
                if ($bad = rf_upload_error($_FILES['file'] ?? null)) {
                    rf_say(['success' => false, 'message' => $bad], 422);
                }
                rf_say(['success' => true, 'file' => rf_image_save($_FILES['file']['tmp_name'], ($_POST['for'] ?? '') === 'trace' ? 2200 : 1600)]);
            }
            if ($act === 'card') {
                $o = rf_options($pdo, $portal);
                $st = $pdo->prepare('SELECT s.*, c.class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
                $st->execute([$id]);
                $s = $st->fetch(PDO::FETCH_ASSOC);
                $t = rf_try_pupils($pdo);
                if (!$s || !$t['term']) {
                    rf_say(['success' => false, 'message' => 'That pupil was not found.'], 404);
                }
                $rc = result_term_classes($pdo, $s, $t['session'], $t['term']);
                rf_say(['success' => true, 'card' => rc_card($pdo, result_apply_term_classes($s, $rc), $t['session'], $t['term'], !empty($rc['past']), $o)]);
            }
            if ($act === 'save' || $act === 'publish') {
                $in = json_decode(is_string($_POST['design'] ?? null) ? $_POST['design'] : '', true);
                if (!is_array($in) || !is_array($in['blocks'] ?? null)) {
                    rf_say(['success' => false, 'message' => 'The design did not arrive complete, so nothing was changed. Please try again.'], 422);
                }
                $d = rf_clean($in);
                $name = trim(preg_replace('/\s+/', ' ', is_string($_POST['name'] ?? null) ? $_POST['name'] : ''));
                // Somebody else saved this format since it was opened here: never write over their work.
                $st = $pdo->prepare("UPDATE result_formats SET design = ?, name = IF(? = '', name, ?), rev = rev + 1, updated_by = ? WHERE id = ? AND rev = ?");
                $st->execute([rf_json($d), $name, mb_substr($name, 0, 120), mb_substr($by, 0, 150), $id, (int) ($_POST['rev'] ?? 0)]);
                if (!$st->rowCount()) {
                    $f = rf_get($pdo, $id);
                    // The same save again, because its answer got lost on the way: it is already stored.
                    if (!$f || (int) $f['rev'] !== (int) ($_POST['rev'] ?? 0) + 1 || $f['design'] !== rf_json($d) || ($name !== '' && $f['name'] !== mb_substr($name, 0, 120))) {
                        rf_say(['success' => false, 'conflict' => (bool) $f, 'message' => $f ? 'This format was changed in another window or by ' . ($f['updated_by'] ?: 'someone else') . '. Reload the page to continue from the latest version.' : 'This format was deleted.'], 409);
                    }
                }
                if ($act === 'publish') {
                    if (!$d['blocks']) {
                        rf_say(['success' => false, 'rev' => (int) $_POST['rev'] + 1, 'message' => 'The page is empty. Add something before publishing.'], 422);
                    }
                    $pdo->prepare('UPDATE result_formats SET live = ?, live_at = NOW() WHERE id = ?')->execute([rf_json(rf_design_live($d)), $id]);
                    if (function_exists('activity_log')) {
                        activity_log($pdo, $portal, $userId, $by, 'Published', 'assessments/result-format-edit.php', 'Report card format: ' . $name);
                    }
                }
                $st = $pdo->prepare('SELECT COUNT(*) FROM result_format_use WHERE format_id = ?');
                $st->execute([$id]);
                rf_say(['success' => true, 'rev' => (int) $_POST['rev'] + 1, 'used' => (bool) $st->fetchColumn()]);
            }
            rf_say(['success' => false, 'message' => 'Nothing to do.'], 400);
        } catch (PDOException $e) {
            error_log('draft-result-format: ' . $e->getMessage());
            rf_say(['success' => false, 'message' => 'That could not be saved. Please try again.'], 500);
        } catch (RuntimeException $e) {
            rf_say(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** The builder for one format, or null when it is not there. */
    function rf_editor_html(PDO $pdo, string $portal, int $id): ?string
    {
        $f = rf_ready($pdo) ? rf_get($pdo, $id) : null;
        if (!$f) {
            return null;
        }
        $o = rf_options($pdo, $portal);
        $fields = [];
        foreach (rc_fields() as $k => [$l, $g]) {
            $fields[] = [$k, $l, $g];
        }
        $types = $pdo->query("SELECT DISTINCT TRIM(assessment_type) FROM assessment_types WHERE assessment_type IS NOT NULL AND TRIM(assessment_type) NOT IN ('', 'Exams') ORDER BY 1 LIMIT 60")->fetchAll(PDO::FETCH_COLUMN);
        $data = ['csrf' => (string) ($_SESSION['csrf_token'] ?? ''), 'id' => (int) $f['id'], 'rev' => (int) $f['rev'], 'name' => $f['name'], 'live' => $f['live'] !== null, 'design' => rf_clean(json_decode($f['design'], true)), 'sample' => rc_sample($pdo, $o), 'meta' => rc_meta($pdo),
            'image' => $o['image'], 'fields' => $fields, 'columns' => rc_columns(), 'types' => $types, 'remarks' => RF_REMARKS, 'groups' => array_values(array_unique(array_column(rf_rating_items($pdo) ?: [['grp' => 'Behaviour'], ['grp' => 'Skills']], 'grp'))),
            'fonts' => RF_FONTS, 'papers' => RF_PAPERS, 'pupils' => rf_try_pupils($pdo)];
        return '<div id="rfb" class="rfb"><p class="text-muted p-4">Opening the builder…</p></div><script>window.RFB = ' . rf_js($data) . ';</script>' . rf_scripts(['report-card.js', 'report-card-builder.js']);
    }

    // ================================================================== printing

    /** Classes someone may print: every class, or only those the teacher is class teacher of. */
    function rc_classes(PDO $pdo, ?int $teacher = null): array
    {
        $sql = 'SELECT id, TRIM(class) AS class FROM classes WHERE status = 1' . ($teacher === null ? '' : ' AND id IN (SELECT class_id FROM assigned_classes WHERE teacher_id = ?)') . ' ORDER BY section_id, class';
        $st = $pdo->prepare($sql);
        $st->execute($teacher === null ? [] : [$teacher]);
        return array_column($st->fetchAll(PDO::FETCH_ASSOC), 'class', 'id');
    }

    /** Pupils of a class that term: those in it now (current term), or those with marks in it (past term). */
    function rc_pupils(PDO $pdo, int $classId, string $session, int $term): array
    {
        $past = result_is_past_term($pdo, $session, $term);
        $st = $pdo->prepare("SELECT s.id, s.admission_no, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name,
                (EXISTS (SELECT 1 FROM assessment_marks m WHERE m.student_id = s.id AND m.session = ? AND m.term = ?) OR EXISTS (SELECT 1 FROM result_info i WHERE i.student_id = s.id AND i.session = ? AND i.term = ?)) AS has
            FROM students s WHERE " . ($past ? 's.id IN (SELECT m.student_id FROM assessment_marks m INNER JOIN subjects b ON b.id = m.subject_id WHERE b.class_id = ? AND m.session = ? AND m.term = ?)'
                : 's.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?)') . ' ORDER BY name, s.id');
        $st->execute(array_merge([$session, $term, $session, $term], $past ? [$classId, $session, $term] : [$classId, $classId]));
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Year and term from the address, checked; the current ones when missing. */
    function rc_when(PDO $pdo, array $o): array
    {
        $st = $pdo->prepare('SELECT session FROM sessions WHERE session = ? LIMIT 1');
        $st->execute([is_string($_GET['session'] ?? null) ? $_GET['session'] : $o['session']]);
        $s = $st->fetchColumn();
        $t = is_scalar($_GET['term'] ?? null) ? (int) $_GET['term'] : 0;
        return [$s === false ? $o['session'] : (string) $s, in_array($t, [1, 2, 3], true) ? $t : $o['term']];
    }

    /** The printed pages: only the cards, one after the other. */
    function rc_print_page(array $set, array $meta, string $image, string $title, string $back): void
    {
        $h = 'rf_e';
        $papers = [];
        foreach ($set['designs'] as $id => $d) {
            $papers[$id] = rf_paper($d);
        }
        $set['cards'] = array_map(fn($c) => rc_trim($c, $set['designs'][$c['d']]), $set['cards']);
        $n = count($set['cards']);
        $sheets = array_sum(array_map(fn($c) => $set['designs'][$c['d']]['pages'], $set['cards']));
        $first = reset($papers) ?: [210, 297];
        header('Cache-Control: no-store');
        ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= $h($title) ?></title>
  <link rel="icon" href="<?= school_logo_src('../assets/images/logo.jpg') ?>">
  <style>
    @page { size: <?= $first[0] ?>mm <?= $first[1] ?>mm; margin: 0; }
    <?php foreach ($papers as $id => [$w, $hh]): ?>@page rc<?= (int) $id ?> { size: <?= $w ?>mm <?= $hh ?>mm; margin: 0; } .rc<?= (int) $id ?> { page: rc<?= (int) $id ?>; width: <?= $w ?>mm; height: <?= $hh ?>mm; }
    <?php endforeach; ?>
    * { box-sizing: border-box; }
    body { margin: 0; background: #e9ebef; color: #16181e; font: 15px/1.4 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
    .bar { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; padding: 10px 16px; background: #fff; border-bottom: 1px solid #d3d5da; }
    .bar b { flex: 1 1 200px; min-width: 0; } .bar span { font-weight: 400; color: #4f535b; }
    .bar a, .bar button { font: inherit; font-weight: 600; min-height: 44px; padding: 9px 18px; border-radius: 8px; border: 1px solid #8a8e95; background: #fff; color: #16181e; text-decoration: none; cursor: pointer; }
    .bar button { background: #1a56db; border-color: #1a56db; color: #fff; } .bar button:disabled { opacity: .6; cursor: progress; }
    .bar :focus-visible { outline: 3px solid #1a56db; outline-offset: 2px; }
    .note { max-width: 800px; margin: 16px auto 0; padding: 12px 16px; background: #fff0df; border: 1px solid #f6d0a6; border-radius: 8px; color: #704500; }
    .hold { margin: 16px auto; box-shadow: 0 4px 16px rgba(16, 24, 40, .15); overflow: hidden; }
    .sheet { overflow: hidden; transform-origin: 0 0; background: #fff; }
    @media print {
      body { background: none; } .bar, .note { display: none !important; }
      .hold { margin: 0 !important; box-shadow: none; width: auto !important; height: auto !important; overflow: visible; break-after: page; } .hold:last-child { break-after: auto; }
      .sheet { transform: none !important; }
    }
  </style>
<?php require_once __DIR__ . '/paper-script.php'; echo paper_script(); ?>
</head>
<body>
  <div class="bar"><a href="<?= $h($back) ?>">Back</a><b><?= $h($title) ?> <span><?= $n === 1 ? '1 report card' : $n . ' report cards' ?>, <?= $sheets === 1 ? '1 page' : $sheets . ' pages' ?></span></b><button type="button" id="go" disabled>Preparing…</button></div>
  <?php if (array_filter(array_column($set['cards'], 'no_exam'))): ?><p class="note">Exam not entered: a dash under the exam means its mark has not been typed yet. The total there is the C.A. alone<?= array_filter(array_column($set['cards'], 'waits')) ? ', and the subject is left out of the average and position until the exam mark is typed. Type 0 for a pupil who scored 0' : '' ?>.</p><?php endif; ?>
  <?php if ($set['partly']): ?><p class="note"><?= $h($set['partly'][0]) ?>: only the second class's card is here. The main class uses the standard printout: press Print on the results page for it.</p><?php endif; ?>
  <?php if ($set['standard']): ?><p class="note"><?= $h(count($set['standard']) === 1 ? $set['standard'][0] . ' is' : count($set['standard']) . ' pupils are') ?> left out: their class still uses the standard printout. Open the pupil under Remarks and results to print it.</p><?php endif; ?>
  <main id="out"></main>
  <noscript><p class="note">Please switch JavaScript on to print report cards.</p></noscript>
  <?= rf_scripts(['report-card.js']) ?>
  <script>
  (function () {
    var D = <?= rf_js((object) $set['designs']) ?>, C = <?= rf_js($set['cards']) ?>, M = <?= rf_js($meta) ?>, I = <?= rf_js($image) ?>;
    var out = document.getElementById('out'), go = document.getElementById('go'), i = 0, waits = [];
    function size() {
      out.querySelectorAll('.hold').forEach(function (h) { var s = h.firstChild, w = s.offsetWidth, k = Math.min(1, (document.documentElement.clientWidth - 16) / w); s.style.transform = k < 1 ? 'scale(' + k + ')' : ''; h.style.width = w * k + 'px'; h.style.height = s.offsetHeight * k + 'px'; });
    }
    function some() {
      var end = performance.now() + 40;
      while (i < C.length && performance.now() < end) {
        var c = C[i++], d = D[c.d];
        for (var p = 0; p < d.pages; p++) {
          var h = document.createElement('div'), s = document.createElement('div'); h.className = 'hold'; s.className = 'sheet rc' + c.d; h.appendChild(s); out.appendChild(h);
          RC.mount(s, d, c, M, p, { image: I });
          s.shadowRoot.querySelectorAll('img').forEach(function (g) { if (!g.complete) waits.push(new Promise(function (ok) { g.onload = g.onerror = ok; })); g.addEventListener('error', function () { g.style.visibility = 'hidden'; }); });
        }
      }
      size();
      if (i < C.length) return setTimeout(some);
      Promise.race([Promise.all(waits), new Promise(function (ok) { setTimeout(ok, 8000); })]).then(function () { go.disabled = false; go.textContent = 'Print or save as PDF'; document.body.dataset.ready = 1; });
    }
    go.onclick = function () { window.print(); };
    addEventListener('resize', size);
    some();
  })();
  </script>
</body>
</html>
        <?php
        exit;
    }

    /** Assessments > Print results: choose a class, then all or some of its pupils. $may(student id) = this person may print that pupil. */
    function rc_print_run(PDO $pdo, string $portal, ?int $teacher, ?callable $may = null): array
    {
        $o = rf_options($pdo, $portal);
        [$session, $term] = rc_when($pdo, $o);
        $p = ['ready' => rf_ready($pdo), 'owner' => $portal === 'super-admin', 'teacher' => $teacher, 'classes' => rc_classes($pdo, $teacher), 'session' => $session, 'term' => $term, 'note' => '',
            'sessions' => $pdo->query('SELECT session FROM sessions ORDER BY session DESC')->fetchAll(PDO::FETCH_COLUMN)];
        $class = is_scalar($_GET['class_id'] ?? null) ? (int) $_GET['class_id'] : 0;
        $p['class'] = isset($p['classes'][$class]) ? $class : ($class === 0 && count($p['classes']) === 1 ? (int) array_key_first($p['classes']) : 0); // the only class needs no choice
        $when = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$term] . ' ' . $session;
        $one = !$p['ready'] ? 0 : (is_scalar($_GET['student'] ?? null) ? (int) $_GET['student'] : 0);
        if ($one) {
            if (!$may || $may($one, $session, $term)) {
                $set = rc_print_set($pdo, [$one], $session, $term, $o);
                if ($set['cards']) {
                    rc_print_page($set, rc_meta($pdo, $session, $term), $o['image'], $set['cards'][0]['f']['student_name'] . ', ' . $when, 'student-remark.php?' . http_build_query(['student' => $one, 'session' => $session, 'term' => $term]));
                }
                $p['note'] = 'This pupil\'s class still uses the standard printout. Use Print on the pupil\'s page.';
            } else {
                $p['note'] = 'You are not a class teacher of that pupil\'s class.';
            }
        }
        $p['pupils'] = $p['class'] ? rc_pupils($pdo, $p['class'], $session, $term) : [];
        if ($may) { // a stray mark in this class does not make somebody else's pupil theirs
            $p['pupils'] = array_values(array_filter($p['pupils'], fn($s) => $may((int) $s['id'], $session, $term)));
        }
        $p['format'] = $p['class'] ? rf_for_class($pdo, $p['class']) : 0;
        if ($p['class'] && isset($_GET['print'])) {
            $ids = array_map('intval', array_filter(is_array($_GET['ids'] ?? null) ? $_GET['ids'] : [], 'is_scalar'));
            $ids = array_values(array_intersect(array_map('intval', array_column($p['pupils'], 'id')), $ids));
            if (!$ids) {
                $p['note'] = 'Tick at least one pupil.';
            } else {
                @set_time_limit(180);
                require_once __DIR__ . '/report-card-ready.php';
                $set = rc_print_set($pdo, $ids, $session, $term, $o, $p['class'], $p['format'] ? null : rf_ready_design($pdo, $p['class']));
                if ($set['cards']) {
                    rc_print_page($set, rc_meta($pdo, $session, $term), $o['image'], $p['classes'][$p['class']] . ', ' . $when, 'print-results.php?' . http_build_query(['class_id' => $p['class'], 'session' => $session, 'term' => $term]));
                }
                $p['note'] = 'These pupils\' classes still use the standard printout.';
            }
        }
        return $p;
    }

    /** Class, year and term boxes shared by Print results and Behaviour and skills. */
    function rc_choose(array $p): string
    {
        $h = 'rf_e';
        ob_start(); ?>
    <?php if ($p['class']): /* on a phone one line, that opens */ ?><details class="rc-choose" open><summary><span><?= $h($p['classes'][$p['class']] . ', ' . [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$p['term']] . ' ' . $p['session']) ?></span><b>Change</b></summary>
    <style>.rc-choose>summary{display:none}@media screen and (max-width:767.98px){.rc-choose{margin-bottom:.75rem}.rc-choose>summary{display:flex;align-items:center;justify-content:space-between;gap:1rem;min-height:44px;font-weight:500;cursor:pointer;list-style:none}.rc-choose>summary::-webkit-details-marker{display:none}.rc-choose>summary b{color:var(--accent-text);font-weight:500}.rc-choose .card{margin-bottom:0!important}}</style>
    <script>if (window.matchMedia('(max-width:767.98px)').matches) document.querySelector('.rc-choose').open = false; window.matchMedia('(min-width:768px)').addListener(function (m) { if (m.matches) document.querySelector('.rc-choose').open = true; });</script><?php endif; ?>
    <form method="get" class="card mb-4"><div class="card-body"><div class="form-row align-items-end">
      <div class="form-group col-md-4"><label for="class_id">Class</label><select class="custom-select" id="class_id" name="class_id" required><option value="">Choose a class</option>
        <?php foreach ($p['classes'] as $k => $c): ?><option value="<?= (int) $k ?>"<?= (int) $k === $p['class'] ? ' selected' : '' ?>><?= $h($c) ?></option><?php endforeach; ?></select></div>
      <div class="form-group col-md-3"><label for="session">Academic year</label><select class="custom-select" id="session" name="session"><?php foreach ($p['sessions'] as $s): ?><option<?= $s === $p['session'] ? ' selected' : '' ?>><?= $h($s) ?></option><?php endforeach; ?></select></div>
      <div class="form-group col-md-3"><label for="term">Term</label><select class="custom-select" id="term" name="term"><?php foreach ([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'] as $k => $t): ?><option value="<?= $k ?>"<?= $k === $p['term'] ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
      <div class="form-group col-md-2"><button class="btn btn-primary btn-block">Show</button></div>
    </div></div></form>
    <?= $p['class'] ? '</details>' : '' ?>
        <?php
        return (string) ob_get_clean();
    }

    function rc_print_html(array $p, bool $canDesign): string
    {
        $h = 'rf_e';
        ob_start(); ?>
  <div class="container-fluid">
    <div class="phead"><div><h1 class="page-title">Print results</h1><p>Report cards for a whole class at once.</p></div></div>
    <?php if ($p['note'] !== ''): ?><div class="alert alert-warning" role="status"><?= $h($p['note']) ?></div><?php endif; ?>
    <?php if (!$p['classes']): ?><div class="alert alert-info"><?= $p['teacher'] === null ? 'There are no classes yet.' : 'Only class teachers can print a class. You are not a class teacher of any class yet.' ?></div></div><?php return (string) ob_get_clean(); endif; ?>
    <?= rc_choose($p) ?>
    <?php if ($p['class'] && !$p['format']): ?>
      <p class="text-muted"><?= $h($p['classes'][$p['class']]) ?> has no format of its own yet, so it prints in a ready one with your school's name and logo.
        <?= $canDesign && $p['ready'] ? 'You can <a href="result-format.php">choose or make another</a> at any time.' : '' ?></p>
    <?php endif; ?>
    <?php if ($p['class']): $has = array_filter($p['pupils'], fn($s) => $s['has']); ?>
      <form method="get" class="card mb-4" id="rcPick"><div class="card-body">
        <input type="hidden" name="class_id" value="<?= $p['class'] ?>"><input type="hidden" name="session" value="<?= $h($p['session']) ?>"><input type="hidden" name="term" value="<?= $p['term'] ?>">
        <?php if (!$p['pupils']): ?><p class="mb-0 text-muted">No pupils in this class for that term.</p><?php else: ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap:12px">
          <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="rcAll"<?= $has ? ' checked' : ' disabled' ?>><label class="custom-control-label" for="rcAll">All pupils with results (<?= count($has) ?>)</label></div>
          <button class="btn btn-primary" name="print" value="1"<?= $has ? '' : ' disabled' ?>><span class="fe fe-printer mr-2" aria-hidden="true"></span>Show report cards</button>
        </div>
        <div class="rc-pupils">
          <?php foreach ($p['pupils'] as $s): ?><div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" name="ids[]" value="<?= (int) $s['id'] ?>" id="p<?= (int) $s['id'] ?>"<?= $s['has'] ? ' checked' : ' disabled' ?>><label class="custom-control-label" for="p<?= (int) $s['id'] ?>"><?= $h($s['name']) ?><?= $s['has'] ? '' : ' <small class="text-muted">no marks yet</small>' ?></label></div><?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div></form>
      <script>(function () { var a = document.getElementById('rcAll'); if (!a) return; var b = [].slice.call(document.querySelectorAll('#rcPick [name="ids[]"]:not(:disabled)'));
        a.onchange = function () { b.forEach(function (x) { x.checked = a.checked; }); }; b.forEach(function (x) { x.onchange = function () { a.checked = b.every(function (y) { return y.checked; }); }; }); })();</script>
    <?php endif; ?>
  </div>
        <?php
        return (string) ob_get_clean();
    }

    // ================================================================== behaviour and skills

    function rr_page(PDO $pdo, string $portal, ?int $teacher, string $by, ?callable $may = null): array
    {
        $o = rf_options($pdo, $portal);
        [$session, $term] = rc_when($pdo, $o);
        $p = ['ready' => rf_ready($pdo), 'owner' => $portal === 'super-admin', 'teacher' => $teacher, 'classes' => rc_classes($pdo, $teacher), 'session' => $session, 'term' => $term, 'flash' => $_SESSION['rf_flash'] ?? null,
            'sessions' => $pdo->query('SELECT session FROM sessions ORDER BY session DESC')->fetchAll(PDO::FETCH_COLUMN)];
        unset($_SESSION['rf_flash']);
        $class = is_scalar($_GET['class_id'] ?? null) ? (int) $_GET['class_id'] : 0;
        $p['class'] = isset($p['classes'][$class]) ? $class : ($class === 0 && count($p['classes']) === 1 ? (int) array_key_first($p['classes']) : 0); // the only class needs no choice
        require_once __DIR__ . '/class-ratings-ui.php';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cells']) && !$p['class']) {
            class_ratings_refuse($teacher === null ? 'Not saved. This class was not found.' : 'Not saved. You are not a class teacher of this class.');
        }
        if (!$p['ready'] || !$p['class']) {
            return $p;
        }
        $st = $pdo->prepare('SELECT section_id FROM classes WHERE id = ?');
        $st->execute([$p['class']]);
        $p['items'] = rf_rating_items($pdo, (int) $st->fetchColumn());
        $p['scale'] = rf_rating_scale($pdo);
        $p['pupils'] = rc_pupils($pdo, $p['class'], $session, $term);
        if ($may) {
            $p['pupils'] = array_values(array_filter($p['pupils'], fn($s) => $may((int) $s['id'], $session, $term)));
        }
        $ids = array_map('intval', array_column($p['pupils'], 'id'));
        require_once __DIR__ . '/result-lock.php';
        $p['closed'] = $teacher === null ? null : result_lock_why($pdo, $session, $term, [$p['class']]); // a past term, for teachers
        $p['ask'] = $teacher === null ? result_past_script($pdo, $session, $term, '#rr') : '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cells'])) {
            class_ratings_answer($pdo, $p, $portal, $by); // the phone view, saved by itself
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $here = 'ratings.php?' . http_build_query(['class_id' => $p['class'], 'session' => $session, 'term' => $term]);
            if (!rf_csrf_ok()) {
                rf_back('danger', 'Your session expired. Please try again.', $here);
            }
            if ($p['closed'] !== null) {
                rf_back('danger', $p['closed'], $here);
            }
            if ($teacher === null && ($wait = result_past_wait($pdo, $session, $term))) {
                rf_back('danger', $wait['message'], $here);
            }
            // Only the boxes that were changed are sent, each with what it was, so two people can fill in the same class.
            $in = json_decode(is_string($_POST['changes'] ?? null) ? $_POST['changes'] : '', true);
            $items = array_column($p['items'], 'name', 'id');
            $names = array_column($p['pupils'], 'name', 'id');
            try {
                $r = class_ratings_save($pdo, $p['class'], $session, $term, $ids, array_keys($items), $p['scale'], is_array($in) ? array_slice($in, 0, 20000) : [], $by);
            } catch (Throwable $e) {
                error_log('ratings: ' . $e->getMessage());
                rf_back('danger', 'That could not be saved. Please try again.', $here);
            }
            class_ratings_log($pdo, $portal, (int) ($_SESSION['user_id'] ?? 0), $by, class_ratings_where($p), $names, $items, $r['written']);
            $n = count($r['saved']);
            $text = $n ? ($n === 1 ? '1 rating saved.' : "$n ratings saved.") : 'Nothing was changed.';
            if ($r['changed']) {
                $text = ($n ? $text : 'Not saved.') . ' ' . (count($r['changed']) === 1 ? 'One rating was' : count($r['changed']) . ' ratings were') . ' changed by somebody else after you opened this page, so yours was not saved there: '
                    . implode('; ', array_map(static fn($c) => $names[$c[0]] . ', ' . $items[$c[1]] . ' is ' . ($c[2] === '' ? 'empty' : $c[2]) . ' now', array_slice($r['changed'], 0, 8))) . (count($r['changed']) > 8 ? ' and more' : '') . '.';
            }
            rf_back($r['changed'] ? 'warning' : ($n ? 'success' : 'info'), $text, $here);
        }
        $p['got'] = rc_ratings($pdo, $ids, $p['class'], $session, $term);
        return $p;
    }

    function rr_html(array $p, bool $canDesign): string
    {
        $h = 'rf_e';
        ob_start(); ?>
  <div class="container-fluid">
    <div class="phead"><div><h1 class="page-title">Behaviour and skills</h1><p>Ratings that print on the report card, next to the marks.</p></div></div>
    <?php if ($p['flash']): ?><div class="alert alert-<?= $h($p['flash'][0]) ?>" role="status"><?= $h($p['flash'][1]) ?></div><?php endif; ?>
    <?php if (!$p['ready']): ?><?= rf_not_ready($p['owner']) ?></div><?php return (string) ob_get_clean(); endif; ?>
    <?php if (!$p['classes']): ?><div class="alert alert-info"><?= $p['teacher'] === null ? 'There are no classes yet.' : 'Only class teachers rate behaviour and skills. You are not a class teacher of any class yet.' ?></div></div><?php return (string) ob_get_clean(); endif; ?>
    <?= rc_choose($p) ?>
    <?php if ($p['class'] && !$p['items']): ?><div class="alert alert-info"><?= $canDesign ? 'Choose what teachers rate first, at <a href="result-format.php?tab=ratings">Result format &gt; Behaviour and skills</a>.' : 'The school has not chosen what to rate yet.' ?></div>
    <?php elseif ($p['class'] && !$p['pupils']): ?><div class="alert alert-info">No pupils in this class for that term.</div>
    <?php elseif ($p['class'] && !empty($p['closed'])): ?>
    <?= result_lock_note($p['closed']) ?>
    <?= class_ratings_phone_html($p) ?>
    <div class="card mb-4" id="rr"><div class="card-body"><div class="rr-wrap" tabindex="0" role="region" aria-label="Ratings"><table class="rr no-stack">
      <thead><tr><th scope="col">Pupil</th><?php foreach ($p['items'] as $it): ?><th scope="col"><small><?= $h($it['grp']) ?></small><?= $h($it['name']) ?></th><?php endforeach; ?></tr></thead>
      <tbody><?php foreach ($p['pupils'] as $s): ?><tr><th scope="row"><?= $h($s['name']) ?></th><?php foreach ($p['items'] as $it): ?><td class="text-center"><?= $h($p['got'][(int) $s['id']][(int) $it['id']] ?? '') ?: '<span class="text-muted">&mdash;</span>' ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
    </table></div></div></div>
    <?php elseif ($p['class']): ?>
    <?= class_ratings_phone_html($p) ?>
    <form method="post" class="card mb-4" id="rr" data-guard action="ratings.php?<?= $h(http_build_query(['class_id' => $p['class'], 'session' => $p['session'], 'term' => $p['term']])) ?>"><div class="card-body">
      <?= rf_field() ?><input type="hidden" name="changes">
      <p class="text-muted"><?= $h(implode(', ', array_map(fn($k, $v) => $k . ($v !== '' ? " = $v" : ''), array_keys($p['scale']), $p['scale']))) ?>. Use the top row to give the whole class the same rating, then change the ones that differ.</p>
      <div class="rr-wrap" tabindex="0" role="region" aria-label="Ratings"><table class="rr no-stack">
        <thead><tr><th scope="col">Pupil</th><?php foreach ($p['items'] as $it): ?><th scope="col"><small><?= $h($it['grp']) ?></small><?= $h($it['name']) ?></th><?php endforeach; ?></tr>
          <tr class="all"><th scope="row">Whole class</th><?php foreach ($p['items'] as $i => $it): ?><td><select data-col="<?= $i ?>" aria-label="Whole class, <?= $h($it['name']) ?>"><option value="">Set all</option><?php foreach ($p['scale'] as $k => $_): ?><option><?= $h($k) ?></option><?php endforeach; ?></select></td><?php endforeach; ?></tr></thead>
        <tbody><?php foreach ($p['pupils'] as $s): ?><tr><th scope="row"><?= $h($s['name']) ?></th><?php foreach ($p['items'] as $i => $it): $v = $p['got'][(int) $s['id']][(int) $it['id']] ?? ''; ?>
          <td><select data-s="<?= (int) $s['id'] ?>" data-i="<?= (int) $it['id'] ?>" data-c="<?= $i ?>" data-was="<?= $h($v) ?>" aria-label="<?= $h($s['name'] . ', ' . $it['name']) ?>"><option value=""></option><?php foreach ($p['scale'] as $k => $_): ?><option<?= (string) $k === $v ? ' selected' : '' ?>><?= $h($k) ?></option><?php endforeach;
            if ($v !== '' && !isset($p['scale'][$v])): ?><option selected><?= $h($v) ?></option><?php endif; ?></select></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
      </table></div>
      <button class="btn btn-primary mt-3">Save ratings</button> <span class="text-muted ml-2" id="rrN" role="status"></span>
    </div></form>
    <script>
    (function () {
      var f = document.getElementById('rr'), all = [].slice.call(f.querySelectorAll('select[data-s]')), n = document.getElementById('rrN');
      function changed() { return all.filter(function (s) { return s.value !== s.dataset.was; }); }
      function count() { var c = changed().length; n.textContent = c ? c + (c === 1 ? ' change' : ' changes') + ' not saved yet' : ''; }
      f.addEventListener('change', function (e) {
        var c = e.target.dataset.col;
        if (c != null) { var v = e.target.value; if (v !== '') all.forEach(function (s) { if (s.dataset.c === c) s.value = v; }); e.target.value = ''; }
        count();
      });
      f.addEventListener('submit', function () { f.elements.changes.value = JSON.stringify(changed().map(function (s) { return [+s.dataset.s, +s.dataset.i, s.value, s.dataset.was]; })); });
    })();
    </script>
    <?= $p['ask'] ?? '' ?>
    <script defer src="../ui/form-guard.js?v=<?= (int) @filemtime(__DIR__ . '/../super-admin/ui/form-guard.js') ?>"></script>
    <?php endif; ?>
  </div>
        <?php
        return (string) ob_get_clean();
    }
}
