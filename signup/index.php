<?php
declare(strict_types=1);

// Load config
require_once __DIR__ . '/../includes/config.php';

// ---- Security headers ----
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// ---- Session hardening ----
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// CSRF token for this form
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 32) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// School name (safe)
$school_name = get_school_name();

// This page only works for first-time setup: once any super admin exists it is
// closed, so nobody can make themselves an admin from the open internet.
// If the count cannot be read we fail closed.
$existingAccounts = -1;
try {
    $pdo = create_pdo();
    $stmt = $pdo->query("SELECT COUNT(*) FROM super_admin");
    $existingAccounts = (int) $stmt->fetchColumn();
} catch (Throwable $e) {
    error_log('signup/index.php count failed: ' . $e->getMessage());
}

require_once __DIR__ . '/../includes/public-page.php';
$open = $existingAccounts === 0;
$h = 'ui_e';
$eye = static fn(string $id): string => '<button type="button" class="eye" data-eye="' . $id . '" aria-label="Show the password" aria-pressed="false"><svg class="i-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>'
    . '<svg class="i-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.9 5.1A9.8 9.8 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 3.7M6.2 6.2A17 17 0 0 0 2 12s3.5 7 10 7a9.6 9.6 0 0 0 5.2-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18"/></svg></button>';
$lock = '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>';
$person = '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>';
ob_start();
echo public_card_css('super-admin');
?>
<section class="card" id="signup">
  <span class="portal">School owner</span>
  <?php if (!$open): ?>
  <h2>Already set up</h2>
  <p class="plain" style="margin:0 0 18px">This school already has its main account, so a new one cannot be made here. If you need access, ask your school administrator.</p>
  <a class="btn" href="../super-admin/login.php"><span>Go to sign in</span></a>
  <?php else: ?>
  <h2>Create your account</h2>
  <p class="plain" style="margin:0 0 18px">This is the first and main account of the school. It can see and change everything.</p>
  <form id="signupForm" novalidate>
    <div class="two">
      <div class="field"><label for="firstName">First name</label><div class="box"><input type="text" id="firstName" name="first_name" required maxlength="100" autocomplete="given-name"><?= $person ?></div></div>
      <div class="field"><label for="lastName">Last name</label><div class="box"><input type="text" id="lastName" name="last_name" required maxlength="100" autocomplete="family-name"><?= $person ?></div></div>
    </div>
    <div class="field"><label for="inputEmail">Email address</label><div class="box"><input type="email" id="inputEmail" name="email" required maxlength="255" autocomplete="username" inputmode="email" autocapitalize="none" placeholder="you@example.com"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M3 6l9 7 9-7"/></svg></div></div>
    <div class="field"><label for="inputPassword">Password (8 letters or more)</label><div class="box"><input type="password" id="inputPassword" name="password" required minlength="8" maxlength="128" autocomplete="new-password"><?= $lock . $eye('inputPassword') ?></div></div>
    <div class="field"><label for="inputConfirmPassword">The same password again</label><div class="box"><input type="password" id="inputConfirmPassword" name="confirm_password" required maxlength="128" autocomplete="new-password"><?= $lock . $eye('inputConfirmPassword') ?></div></div>
    <button type="submit" class="btn" id="signupBtn"><span class="spin" aria-hidden="true"></span><span>Create account</span></button>
    <div class="msg" id="signupMsg" role="alert"></div>
  </form>
  <p class="plain">Do you have an account? <a href="../super-admin/login.php">Sign in</a></p>
  <?php endif; ?>
  <div class="foot">Powered by <b>STRAD Africa</b> · &copy; <?= date('Y') ?></div>
</section>
<?php
$card = ob_get_clean();
$script = !$open ? '' : 'var TOKEN = ' . json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ";\n" . <<<'JS'
(function () {
  var form = document.getElementById('signupForm'), msg = document.getElementById('signupMsg'), btn = document.getElementById('signupBtn'), busy = false;
  document.querySelectorAll('[data-eye]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = document.getElementById(b.dataset.eye), show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.setAttribute('aria-pressed', show);
      b.setAttribute('aria-label', show ? 'Hide the password' : 'Show the password');
    });
  });
  function say(text, good, field) {
    msg.textContent = text;
    msg.classList.toggle('good', !!good);
    form.querySelectorAll('.bad').forEach(function (i) { i.classList.remove('bad'); });
    if (field) { field.classList.add('bad'); field.focus(); }
  }
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (busy) return;
    var f = form.elements, empty = [].slice.call(form.querySelectorAll('input')).filter(function (i) { return !i.value.trim(); })[0];
    if (empty) { say('Please fill in every box.', false, empty); return; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email.value.trim())) { say('Please type a valid email address.', false, f.email); return; }
    if (f.password.value.length < 8) { say('The password must have 8 letters or more.', false, f.password); return; }
    if (f.password.value !== f.confirm_password.value) { say('The two passwords are not the same.', false, f.confirm_password); return; }
    busy = true; btn.classList.add('busy'); say('');
    var data = new FormData(form);
    data.append('csrf_token', TOKEN);
    function done() { busy = false; btn.classList.remove('busy'); }
    fetch('process.php', { method: 'POST', body: data, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (!r.success) { done(); say(r.message || 'The account could not be created.'); return; }
      say(r.message || 'Your account is ready.', true);
      setTimeout(function () { location.href = r.redirect_url || '../super-admin/login.php'; }, 900);
    }).catch(function () { done(); say('The account could not be created. Please check your connection and try again.'); });
  });
})();
JS;
render_login_page([
    'school' => $school_name,
    'portal' => 'School owner',
    'title' => 'Create your account',
    'logo' => '../super-admin/assets/images/logo.jpg?v=',
    'headline_pre' => 'Set up',
    'headline' => 'your school',
    'subline' => 'One account to start. You add your staff, students and parents after this.',
    'palette' => public_palette('super-admin'),
    'card' => $card,
    'script' => $script,
]);
