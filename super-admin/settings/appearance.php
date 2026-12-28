<?php
// Settings > Look & colours: the menu style and the school's colour, used in every
// portal (owner, admin, staff, parents). The page itself changes while you choose;
// nothing is kept until Save. Light or dark is each person's own choice (top bar).
declare(strict_types=1);

$pageTitle  = 'Look & colours';
$activePage = 'appearance';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$looks = [
    'light' => ['Light menu', 'A calm, light side menu.'],
    'brand' => ['School colour menu', 'The side menu carries your school colour.'],
    'dark'  => ['Dark menu', 'A dark side menu beside a light page.'],
];
$swatches = [
    '#2456d3' => 'Royal blue', '#0b6e99' => 'Ocean', '#0f766e' => 'Teal', '#15803d' => 'Green', '#5b7f0f' => 'Olive',
    '#b45309' => 'Amber', '#c2410c' => 'Orange', '#b91c1c' => 'Red', '#9f1239' => 'Maroon', '#be185d' => 'Pink', '#7a3fc4' => 'Purple', '#334155' => 'Slate',
];

// The colour values for the live preview: ?css=1&accent=#rrggbb
if (isset($_GET['css'])) {
    $a = (string) ($_GET['accent'] ?? '');
    header('Content-Type: text/css; charset=utf-8');
    echo ui_look_css(ui_color_valid($a) ? $a : ui_portal_seed('super-admin'));
    exit;
}

$flash = $_SESSION['appearance_flash'] ?? null;
unset($_SESSION['appearance_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = function (string $type, string $msg): void {
        $_SESSION['appearance_flash'] = ['type' => $type, 'message' => $msg];
        header('Location: appearance.php');
        exit;
    };
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($csrf, $_POST['csrf_token'])) {
        $back('danger', 'Your session expired. Please try again.');
    }
    $rail = is_string($_POST['rail'] ?? null) ? $_POST['rail'] : '';
    $accent = is_string($_POST['accent'] ?? null) ? strtolower(trim($_POST['accent'])) : '';
    $own = ($_POST['mode'] ?? '') === 'school';
    if (!isset($looks[$rail])) {
        $back('danger', 'Choose one of the three menu styles.');
    }
    if ($own && !ui_color_valid($accent)) {
        $back('danger', 'Choose a colour, or type one like #2456d3.');
    }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
            name VARCHAR(64) NOT NULL PRIMARY KEY,
            value TEXT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $save = $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
        $save->execute(['ui_rail', $rail]);
        $save->execute(['ui_accent', $own ? $accent : '']);
    } catch (Throwable $e) {
        error_log('appearance: ' . $e->getMessage());
        $back('danger', 'Could not save the look. Please try again.');
    }
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Look & colours changed', 'settings/appearance.php',
        $looks[$rail][0] . ', ' . ($own ? $accent : "each portal's own colour"));
    $back('success', 'Saved. Everyone sees the new look on the next page they open.');
}

$look = ui_look();
$own = $look['accent'] !== '';
$accent = $own ? $look['accent'] : ui_portal_seed('super-admin');

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead">
      <div>
        <h1 class="page-title">Look & colours</h1>
        <p>One look for the whole school: owner, admin, staff and parents. This page changes as you choose; nothing is kept until you save.</p>
      </div>
    </div>

    <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?></div><?php endif; ?>

    <form method="post" id="lookForm">
      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
      <section class="block">
        <header class="block-head"><h2>Menu style</h2></header>
        <div class="block-body">
          <div class="picks" role="radiogroup" aria-label="Menu style">
            <?php foreach ($looks as $k => [$name, $text]): ?>
              <label class="pick">
                <input type="radio" name="rail" value="<?= $h($k) ?>" <?= $look['rail'] === $k ? 'checked' : '' ?>>
                <span class="pick-art is-<?= $h($k) ?>" aria-hidden="true"><b><u></u><u></u><u></u></b><em><s></s><s></s></em></span>
                <span class="pick-text"><strong><?= $h($name) ?></strong><small><?= $h($text) ?></small></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <section class="block">
        <header class="block-head"><h2>Colour</h2></header>
        <div class="block-body">
          <div class="custom-control custom-radio mb-2">
            <input type="radio" class="custom-control-input" id="modePortal" name="mode" value="portal" <?= $own ? '' : 'checked' ?>>
            <label class="custom-control-label" for="modePortal">A different colour for each portal <small class="text-muted d-block">Owner blue, admin ocean, staff teal, parents purple. Handy for people who use more than one.</small></label>
          </div>
          <div class="custom-control custom-radio mb-3">
            <input type="radio" class="custom-control-input" id="modeSchool" name="mode" value="school" <?= $own ? 'checked' : '' ?>>
            <label class="custom-control-label" for="modeSchool">One school colour everywhere <small class="text-muted d-block">Pick the colour of your uniform or badge. Shades that would be hard to read are adjusted for you.</small></label>
          </div>
          <div id="colourPick" <?= $own ? '' : 'hidden' ?>>
            <div class="swatches">
              <?php foreach ($swatches as $hex => $name): ?>
                <button type="button" class="swatch" data-c="<?= $hex ?>" style="background:<?= $hex ?>" title="<?= $h($name) ?>" aria-label="<?= $h($name) ?>" aria-pressed="<?= $hex === $accent ? 'true' : 'false' ?>"></button>
              <?php endforeach; ?>
              <label class="swatch-own" for="accentPick"><input type="color" id="accentPick" value="<?= $h($accent) ?>"> Your own</label>
              <input type="text" class="form-control swatch-hex" name="accent" id="accent" value="<?= $h($accent) ?>" maxlength="7" autocomplete="off" spellcheck="false" aria-label="Colour code">
            </div>
          </div>
        </div>
      </section>

      <section class="block">
        <header class="block-head"><h2>How it looks</h2></header>
        <div class="block-body">
          <p class="d-flex flex-wrap align-items-center mb-0" style="gap:.625rem">
            <button type="button" class="btn btn-primary">Main button</button>
            <button type="button" class="btn btn-secondary">Second button</button>
            <span class="badge badge-success">Paid</span><span class="badge badge-warning">Part paid</span><span class="badge badge-danger">Unpaid</span>
            <a href="#lookForm">A link</a>
          </p>
        </div>
      </section>

      <button type="submit" class="btn btn-primary">Save look</button>
      <a href="appearance.php" class="btn btn-link">Undo changes</a>
    </form>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
(function () {
  var form = document.getElementById('lookForm'), hex = document.getElementById('accent'), pick = document.getElementById('accentPick'), box = document.getElementById('colourPick'), timer;
  var ok = function (v) { return /^#[0-9a-f]{6}$/i.test(v); };
  function show() {
    document.documentElement.setAttribute('data-rail', form.rail.value);
    var own = form.mode.value === 'school';
    box.hidden = !own;
    form.querySelectorAll('.swatch').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.c === hex.value.toLowerCase())); });
    clearTimeout(timer);
    timer = setTimeout(function () {
      fetch('appearance.php?css=1&accent=' + encodeURIComponent(own && ok(hex.value) ? hex.value : ''), {credentials: 'same-origin'})
        .then(function (r) { return r.ok && (r.headers.get('Content-Type') || '').indexOf('text/css') === 0 ? r.text() : null; })
        .then(function (css) { if (css) document.getElementById('rinda-look').textContent = css; }).catch(function () {});
    }, 120);
  }
  form.addEventListener('change', show);
  form.querySelectorAll('.swatch').forEach(function (b) { b.addEventListener('click', function () { hex.value = pick.value = b.dataset.c; show(); }); });
  pick.addEventListener('input', function () { hex.value = pick.value; show(); });
  hex.addEventListener('input', function () { if (ok(hex.value)) { pick.value = hex.value.toLowerCase(); show(); } });
})();
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
