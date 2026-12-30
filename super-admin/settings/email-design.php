<?php
// Settings > Email design: pick the look of every email the system sends
// (password resets, staff sign-in details, messages to parents and staff,
// help-request replies, invoices, admissions...). Five designs, an accent
// colour and an optional footer line; previews are rendered by this page.
declare(strict_types=1);

$pageTitle  = 'Email design';
$activePage = 'email-design';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/email-layout.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$designs = email_designs();
$samples = ['message' => 'Message to parents', 'reset' => 'Password reset', 'staff' => 'New staff sign-in'];

email_settings_ensure($pdo);
$row = $pdo->query('SELECT id, email_design, email_accent, email_footer FROM general_settings ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
$cur = [
    'design' => isset($designs[$row['email_design'] ?? '']) ? (string) $row['email_design'] : 'classic',
    'accent' => email_colour($row['email_accent'] ?? '') ?? '#1b68ff',
    'footer' => (string) ($row['email_footer'] ?? ''),
];

// Preview frame: ?preview=1&design=&accent=&footer=&sample=
if (isset($_GET['preview'])) {
    $d = (string) ($_GET['design'] ?? $cur['design']);
    $brand = email_brand([
        'design' => isset($designs[$d]) ? $d : $cur['design'],
        'accent' => email_colour((string) ($_GET['accent'] ?? '')) ?? $cur['accent'],
        'footer' => isset($_GET['footer']) ? mb_substr((string) $_GET['footer'], 0, 300) : $cur['footer'],
    ]);
    $logo = email_logo_bytes();
    $sample = (string) ($_GET['sample'] ?? 'message');
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: default-src 'none'; img-src data:; style-src 'unsafe-inline'; frame-ancestors 'self'");
    echo email_render(email_sample_parts(isset($samples[$sample]) ? $sample : 'message'), $brand, $logo ? 'data:image/jpeg;base64,' . base64_encode($logo) : '');
    exit;
}

$flash = $_SESSION['email_design_flash'] ?? null;
unset($_SESSION['email_design_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = function (string $type, string $msg): void {
        $_SESSION['email_design_flash'] = ['type' => $type, 'message' => $msg];
        header('Location: email-design.php');
        exit;
    };
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $back('danger', 'Your session expired. Please try again.');
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save') {
        $design = (string) ($_POST['design'] ?? '');
        $accent = email_colour((string) ($_POST['accent'] ?? ''));
        $footer = trim(preg_replace('/[ \t]+/', ' ', str_replace(["\r\n", "\r"], "\n", (string) ($_POST['footer'] ?? ''))));
        if (!isset($designs[$design])) {
            $back('danger', 'Choose one of the designs.');
        }
        if ($accent === null) {
            $back('danger', 'Choose a colour, or type one like #1b68ff.');
        }
        if (mb_strlen($footer) > 300) {
            $back('danger', 'Keep the footer line under 300 characters.');
        }
        if (!empty($row['id'])) {
            $pdo->prepare('UPDATE general_settings SET email_design = ?, email_accent = ?, email_footer = ? WHERE id = ?')
                ->execute([$design, $accent, $footer !== '' ? $footer : null, (int) $row['id']]);
        } else {
            $back('danger', 'School settings have not been set up yet. Save Settings > School & Term first.');
        }
        activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Email design changed', 'settings/email-design.php',
            $designs[$design][0] . ", $accent" . ($footer !== '' ? ', with footer line' : ''));
        $back('success', 'Saved. Every email the system sends now uses the ' . $designs[$design][0] . ' design.');
    }
    if ($action === 'test') {
        $to = trim((string) ($_POST['to'] ?? ''));
        $sample = (string) ($_POST['sample'] ?? 'message');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $back('danger', 'Enter a valid email address for the test.');
        }
        $parts = email_sample_parts(isset($samples[$sample]) ? $sample : 'message');
        $parts['note'] = trim(($parts['note'] ?? '') . "\nThis is a sample of the " . $designs[$cur['design']][0] . ' email design. The links in it do not work.');
        [$mh, $body] = email_build($parts);
        $GLOBALS['smtp_last_error'] = null;
        $ok = false;
        try {
            $ok = app_mail($to, 'Sample email: ' . $parts['title'], $body, 'From: ' . ($SCH['mail_from'] ?? $school_name) . "\r\n" . $mh);
        } catch (Throwable $e) {
            error_log('email-design test: ' . $e->getMessage());
        }
        activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Test email', 'settings/email-design.php', ($ok ? 'sent' : 'failed') . " sample to $to");
        $why = (string) ($GLOBALS['smtp_last_error'] ?? '');
        $ok ? $back('success', "Sample sent to $to. If it isn't in the inbox within a few minutes, check the spam folder.")
            : $back('danger', 'The sample could not be sent.' . ($why !== '' ? " $why" : (smtp_configured() ? '' : ' Email sending is not set up yet: see Settings > School & Term > Email sending.')));
    }
    $back('danger', 'Unknown action.');
}

$me = '';
try {
    $st = $pdo->prepare('SELECT email FROM super_admin WHERE id = ?');
    $st->execute([(int) $user_id]);
    $me = (string) ($st->fetchColumn() ?: '');
} catch (Throwable $e) {
}
$preview = fn(string $design, string $sample = 'message') => 'email-design.php?' . http_build_query(['preview' => 1, 'design' => $design, 'sample' => $sample, 'accent' => $cur['accent'], 'footer' => $cur['footer']]);

$extraHead = <<<'HTML'
<style>
  .ed-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 14px; }
  @media (min-width: 1200px) { .ed-grid { grid-template-columns: repeat(5, 1fr); } }
  .ed-option { position: relative; display: block; margin: 0; cursor: pointer; border: 2px solid transparent; border-radius: 10px; background: var(--surface); color: var(--text); box-shadow: 0 1px 3px rgba(0,0,0,.12); overflow: hidden; transition: border-color .15s, box-shadow .15s; }
  .ed-option:hover { box-shadow: 0 4px 14px rgba(0,0,0,.14); }
  .ed-option input { position: absolute; opacity: 0; }
  .ed-option.is-on { border-color: var(--ed-accent, #1b68ff); box-shadow: 0 0 0 3px rgba(27,104,255,.15); }
  .ed-thumb { height: 230px; overflow: hidden; position: relative; background: #f3f4f6; pointer-events: none; }
  .ed-thumb iframe { width: 640px; height: 900px; border: 0; transform: scale(var(--ed-scale, .31)); transform-origin: 0 0; position: absolute; left: 0; top: 0; }
  .ed-meta { padding: 10px 12px; border-top: 1px solid rgba(0,0,0,.06); }
  .ed-meta strong { display: block; }
  .ed-meta small { color: #6c757d; line-height: 1.3; display: block; }
  .ed-tick { position: absolute; top: 8px; right: 8px; width: 26px; height: 26px; border-radius: 50%; background: var(--ed-accent, #1b68ff); color: #fff; display: none; align-items: center; justify-content: center; z-index: 2; }
  .ed-option.is-on .ed-tick { display: flex; }
  .ed-swatches { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
  .ed-swatch { width: 34px; height: 34px; border-radius: 50%; margin: 0; cursor: pointer; border: 3px solid #fff; box-shadow: 0 0 0 1px rgba(0,0,0,.15); position: relative; }
  .ed-swatch input { position: absolute; opacity: 0; }
  .ed-swatch.is-on { box-shadow: 0 0 0 3px rgba(0,0,0,.55); }
  .ed-big { width: 100%; height: 820px; border: 1px solid rgba(0,0,0,.1); border-radius: 8px; background: #fff; }
  @media (max-width: 576px) { .ed-big { height: 640px; } }
</style>
HTML;

$extraScripts = <<<'HTML'
<script>
(function () {
  var form = document.getElementById('edForm'); if (!form) return;
  var big = document.getElementById('edBig'), sample = document.getElementById('edSample');
  var custom = document.getElementById('edCustom'), footer = document.getElementById('edFooter');
  function val(name) { var el = form.querySelector('input[name="' + name + '"]:checked'); return el ? el.value : ''; }
  function accent() { return val('accent_pick') === 'custom' ? custom.value : val('accent_pick'); }
  function refresh() {
    var a = accent();
    form.querySelector('input[name="accent"]').value = a;
    document.documentElement.style.setProperty('--ed-accent', a);
    form.querySelectorAll('.ed-option').forEach(function (o) { o.classList.toggle('is-on', o.querySelector('input').checked); });
    form.querySelectorAll('.ed-swatch').forEach(function (o) { o.classList.toggle('is-on', o.querySelector('input').checked); });
    var q = function (d, s) { return 'email-design.php?preview=1&design=' + encodeURIComponent(d) + '&sample=' + encodeURIComponent(s) + '&accent=' + encodeURIComponent(a) + '&footer=' + encodeURIComponent(footer.value); };
    big.src = q(val('design'), sample.value);
    form.querySelectorAll('.ed-option iframe').forEach(function (f) { f.src = q(f.getAttribute('data-design'), 'message'); });
  }
  function fit() {
    form.querySelectorAll('.ed-thumb').forEach(function (t) { t.style.setProperty('--ed-scale', (t.clientWidth / 640).toFixed(3)); });
  }
  fit();
  window.addEventListener('resize', fit);
  var timer;
  form.addEventListener('change', function (e) { if (e.target === custom) { form.querySelector('input[value="custom"]').checked = true; } refresh(); });
  custom.addEventListener('input', function () { form.querySelector('input[value="custom"]').checked = true; clearTimeout(timer); timer = setTimeout(refresh, 250); });
  footer.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(refresh, 400); });
  sample.addEventListener('change', function () { big.src = big.src.replace(/sample=[^&]*/, 'sample=' + encodeURIComponent(sample.value)); });
  var ts = document.getElementById('edTestSample'); if (ts) sample.addEventListener('change', function () { ts.value = sample.value; });
})();
</script>
HTML;

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
$presets = email_accents();
$isPreset = isset($presets[$cur['accent']]);
?>
<main role="main" class="main-content" style="--ed-accent: <?= $h($cur['accent']) ?>">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-11">
        <div class="phead"><div>
          <h1 class="page-title">Email design</h1>
          <p>Choose how every email from the school looks: password resets, staff sign-in details, messages to parents and staff, replies to help requests, invoices and admission emails. Each one carries your logo, school name, address and email (from <a href="index.php">School &amp; Term</a>).</p>
        </div></div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <form method="post" id="edForm">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="accent" value="<?= $h($cur['accent']) ?>">

          <div class="card shadow-sm mb-4">
            <div class="card-header"><strong>1. Design</strong> <span class="text-muted small">the one you pick is used for every email</span></div>
            <div class="card-body">
              <div class="ed-grid">
                <?php foreach ($designs as $key => [$name, $desc]): ?>
                  <label class="ed-option<?= $key === $cur['design'] ? ' is-on' : '' ?>">
                    <input type="radio" name="design" value="<?= $h($key) ?>"<?= $key === $cur['design'] ? ' checked' : '' ?>>
                    <span class="ed-tick"><span class="fe fe-check fe-14"></span></span>
                    <div class="ed-thumb"><iframe data-design="<?= $h($key) ?>" src="<?= $h($preview($key)) ?>" title="<?= $h($name) ?> design preview" tabindex="-1" loading="lazy"></iframe></div>
                    <div class="ed-meta"><strong><?= $h($name) ?><?php if ($key === $cur['design']): ?> <span class="badge badge-dark align-middle">Default</span><?php endif; ?></strong><small><?= $h($desc) ?></small></div>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-lg-5">
              <div class="card shadow-sm mb-4">
                <div class="card-header"><strong>2. Colour</strong> <span class="text-muted small">buttons, links and highlights</span></div>
                <div class="card-body">
                  <div class="ed-swatches mb-3">
                    <?php foreach ($presets as $hex => $label): ?>
                      <label class="ed-swatch<?= $hex === $cur['accent'] ? ' is-on' : '' ?>" style="background: <?= $h($hex) ?>" title="<?= $h($label) ?>">
                        <input type="radio" name="accent_pick" value="<?= $h($hex) ?>"<?= $hex === $cur['accent'] ? ' checked' : '' ?> aria-label="<?= $h($label) ?>">
                      </label>
                    <?php endforeach; ?>
                    <label class="d-flex align-items-center mb-0 ml-1 small">
                      <input type="radio" name="accent_pick" value="custom" class="mr-1"<?= $isPreset ? '' : ' checked' ?>>
                      <input type="color" id="edCustom" value="<?= $h($cur['accent']) ?>" class="mr-1" style="width: 42px; height: 32px; padding: 0; border: 0; background: none" aria-label="Custom colour">
                      Your school colour
                    </label>
                  </div>

                  <label for="edFooter" class="mb-1"><strong>3. Footer line</strong> <span class="text-muted small">(optional)</span></label>
                  <textarea id="edFooter" name="footer" class="form-control" rows="2" maxlength="300" placeholder="e.g. Office hours: Monday to Friday, 8am to 4pm · 0803 123 4567"><?= $h($cur['footer']) ?></textarea>
                  <small class="form-text text-muted">Shown at the bottom of every email, under your address.</small>

                  <button class="btn btn-primary mt-3"><span class="fe fe-save mr-1"></span>Save as default</button>
                </div>
              </div>

              <div class="card shadow-sm mb-4">
                <div class="card-header"><strong>Send a sample</strong></div>
                <div class="card-body">
                  <p class="small text-muted mb-2">Sends the selected sample in the <strong>saved</strong> design, so you can see it in a real inbox. Save first if you changed something.</p>
                  <div class="form-inline">
                    <input type="email" form="edTest" name="to" class="form-control form-control-sm mr-2 mb-2" style="min-width: 220px" required placeholder="you@example.com" value="<?= $h($me) ?>" aria-label="Email address for the sample">
                    <button form="edTest" class="btn btn-sm btn-outline-primary mb-2"><span class="fe fe-send mr-1"></span>Send sample</button>
                  </div>
                  <?php if (!smtp_configured()): ?><small class="text-warning d-block">No mailbox for sending is set up yet, so the sample may not arrive. See School & Term, Email sending.</small><?php endif; ?>
                </div>
              </div>
            </div>

            <div class="col-lg-7">
              <div class="card shadow-sm mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                  <strong>Preview</strong>
                  <select id="edSample" class="custom-select custom-select-sm" style="width: auto" aria-label="Which email to preview">
                    <?php foreach ($samples as $k => $label): ?><option value="<?= $h($k) ?>"><?= $h($label) ?></option><?php endforeach; ?>
                  </select>
                </div>
                <div class="card-body p-2" style="background: #f8f9fa">
                  <iframe id="edBig" class="ed-big" src="<?= $h($preview($cur['design'])) ?>" title="Email preview"></iframe>
                </div>
              </div>
            </div>
          </div>
        </form>
        <form method="post" id="edTest">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="test">
          <input type="hidden" name="sample" id="edTestSample" value="message">
        </form>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
