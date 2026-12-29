<?php
// Parent portal > Create an account. Same design as the sign-in page, with
// the wave join. Three short steps; saved by register_parent.php.
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
$school_name = get_school_name();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

secure_session_start();
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 32) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// The child is asked for here too, so that the school can link them at once (includes/parent-requests.php).
$askChild = true;
try {
  require_once __DIR__ . '/../includes/parent-requests.php';
  $askChild = parent_requests_on(create_pdo());
} catch (Throwable $x) {
  error_log('parent register page: ' . $x->getMessage());
}
$stepCount = $askChild ? 4 : 3;

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$states = ['FCT', 'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River', 'Delta',
  'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos',
  'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara'];
$stateOptions = static function (string $placeholder) use ($states, $e): string {
  $o = '<option value="">' . $e($placeholder) . '</option>';
  foreach ($states as $s) {
    $o .= '<option value="' . $e($s) . '">' . $e($s) . '</option>';
  }
  return $o;
};
$icon = [
  'user'  => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>',
  'phone' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M11 18h2"/></svg>',
  'mail'  => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M3 6l9 7 9-7"/></svg>',
  'home'  => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>',
  'map'   => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.5 7-12a7 7 0 0 0-14 0c0 5.5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>',
  'bag'   => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>',
  'heart' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6-8 11-8 11z"/></svg>',
  'lock'  => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>',
];
$field = static function (string $id, string $label, string $input, string $ico, string $cls = '') use ($icon): string {
  return '<div class="field ' . $cls . '"><label for="' . $id . '">' . $label . '</label><div class="box">' . $input . $icon[$ico] . '</div></div>';
};

ob_start();
?>
<style>
  .card.reg { max-width: 540px; }
  .reg .steps { display: flex; gap: 8px; margin: 0 0 18px; }
  .reg .steps i { flex: 1; height: 6px; border-radius: 999px; background: var(--line); transition: background .3s; }
  .reg .steps i.on { background: linear-gradient(90deg, var(--c1), var(--c2)); }
  .reg .step-name { font-size: .8rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; margin: -8px 0 14px; }
  .reg .step { display: none; }
  .reg .step.on { display: block; animation: rise .4s both; }
  .reg .two { display: grid; grid-template-columns: 1fr 1fr; gap: 0 14px; }
  .reg .field select { width: 100%; height: 52px; padding: 0 14px 0 46px; border: 2px solid var(--line); border-radius: 14px; font: inherit;
    font-size: 1rem; color: var(--ink); background: #fafbfc; appearance: auto; }
  .reg .field select:focus { outline: none; border-color: var(--c2); background: #fff; box-shadow: 0 0 0 5px color-mix(in srgb, var(--c2) 16%, transparent); }
  .reg .field input.bad, .reg .field select.bad { border-color: #dc2626; }
  .reg .opt { font-weight: 400; color: var(--muted); }
  .reg .roles { display: flex; gap: 8px; margin-bottom: 16px; }
  .reg .roles label { flex: 1; }
  .reg .roles input { position: absolute; opacity: 0; width: 1px; height: 1px; }
  .reg .roles span { display: block; text-align: center; padding: 11px 6px; border: 2px solid var(--line); border-radius: 14px; font-weight: 700;
    cursor: pointer; color: #374151; transition: border-color .2s, background .2s, color .2s; }
  .reg .roles input:checked + span { border-color: var(--c2); background: color-mix(in srgb, var(--c2) 10%, #fff); color: var(--c1); }
  .reg .roles input:focus-visible + span { box-shadow: 0 0 0 4px color-mix(in srgb, var(--c2) 25%, transparent); }
  .reg .roles.bad span { border-color: #dc2626; }
  .reg .nav { display: flex; gap: 10px; }
  .reg .nav .back { flex: 0 0 auto; height: 54px; padding: 0 20px; border-radius: 14px; border: 2px solid var(--line); background: #fff;
    font: inherit; font-weight: 700; color: #374151; cursor: pointer; }
  .reg .nav .back:hover { border-color: var(--c2); }
  .reg .meter { height: 6px; border-radius: 999px; background: var(--line); margin-top: 8px; overflow: hidden; }
  .reg .meter b { display: block; height: 100%; width: 0; background: #dc2626; transition: width .3s, background .3s; }
  .reg .have { margin-top: 14px; text-align: center; font-size: .92rem; color: var(--muted); }
  .reg .have a { color: var(--c1); font-weight: 700; text-decoration: none; }
  @media (max-width: 520px) { .reg .two { grid-template-columns: 1fr; } }
</style>
<form class="card reg" id="regForm" method="post" action="register_parent.php" novalidate>
  <span class="portal">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2.5 9 2.5 12 0v-5"/><path d="M22 9v6"/></svg>
    Parent portal
  </span>
  <h2>Create your account <span class="wave" aria-hidden="true">👋</span></h2>
  <p class="hint"><?= $askChild ? 'Four' : 'Three' ?> quick steps. You'll use your email and password to sign in.</p>
  <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
  <div>
    <div class="steps" aria-hidden="true"><i class="on"></i><?= str_repeat('<i></i>', $stepCount - 1) ?></div>
    <div class="step-name" id="stepName">Step 1 of <?= $stepCount ?> · About you</div>

    <div class="step on" data-name="About you">
      <div class="roles" role="radiogroup" aria-label="You are the child's">
        <?php foreach (['Father', 'Mother', 'Guardian'] as $r): ?>
          <label><input type="radio" name="role" value="<?= $r ?>" required><span><?= $r ?></span></label>
        <?php endforeach; ?>
      </div>
      <div class="two">
        <?= $field('firstName', 'First name', '<input id="firstName" name="firstName" type="text" maxlength="100" autocomplete="given-name" required>', 'user') ?>
        <?= $field('lastName', 'Last name', '<input id="lastName" name="lastName" type="text" maxlength="100" autocomplete="family-name" required>', 'user') ?>
      </div>
      <div class="two">
        <?= $field('number', 'Phone number', '<input id="number" name="number" type="tel" maxlength="30" autocomplete="tel" placeholder="080..." required>', 'phone') ?>
        <?= $field('email', 'Email address', '<input id="email" name="email" type="email" maxlength="255" autocomplete="email" placeholder="you@example.com" required>', 'mail') ?>
      </div>
    </div>

    <div class="step" data-name="Where you live and work">
      <?= $field('address', 'Home address', '<input id="address" name="address" type="text" maxlength="500" autocomplete="street-address" required>', 'home') ?>
      <div class="two">
        <?= $field('state', 'State you live in', '<select id="state" name="state" required>' . $stateOptions('Choose a state') . '</select>', 'map') ?>
        <?= $field('state_of_origin', 'State of origin', '<select id="state_of_origin" name="state_of_origin" required>' . $stateOptions('Choose a state') . '</select>', 'map') ?>
      </div>
      <div class="two">
        <?= $field('occupation', 'Occupation', '<input id="occupation" name="occupation" type="text" maxlength="255" autocomplete="organization-title" required>', 'bag') ?>
        <?= $field('office_address', 'Office address', '<input id="office_address" name="office_address" type="text" maxlength="500" required>', 'home') ?>
      </div>
      <?= $field('ps', 'Parenting style at home <span class="opt">(optional)</span>', '<input id="ps" name="ps" type="text" maxlength="500">', 'heart') ?>
    </div>

<?php if ($askChild): ?>
    <div class="step" data-name="Your child" data-child>
      <p class="hint" style="margin-top:0">Is your child already at the school? The school checks this and links your child to your account. If not, leave it empty and press Next.</p>
      <?= $field('child_name', 'Name of your child <span class="opt">(optional)</span>', '<input id="child_name" name="child_name" type="text" maxlength="120" autocomplete="off" placeholder="First name and last name">', 'user') ?>
      <?= $field('admission_no', 'Admission number <span class="opt">(optional)</span>', '<input id="admission_no" name="admission_no" type="text" maxlength="60" autocomplete="off" autocapitalize="characters" placeholder="It is on the report card">', 'bag') ?>
    </div>

<?php endif; ?>
    <div class="step" data-name="Your password">
      <?= $field('password', 'Password', '<input id="password" name="password" type="password" minlength="8" maxlength="128" autocomplete="new-password" placeholder="8 or more, letters and numbers" required>', 'lock') ?>
      <div class="meter" aria-hidden="true"><b id="pwMeter"></b></div>
      <div style="height:14px"></div>
      <?= $field('confirm_password', 'Type it again', '<input id="confirm_password" name="confirm_password" type="password" maxlength="128" autocomplete="new-password" required>', 'lock') ?>
    </div>
  </div>
  <div>
    <div class="nav">
      <button type="button" class="back" id="backBtn" hidden>Back</button>
      <button class="btn" id="nextBtn" type="submit">
        <span class="spin" aria-hidden="true"></span>
        <span class="label" id="btnLabel">Next</span>
        <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </button>
    </div>
    <div class="msg" id="regMsg" role="status" aria-live="polite"></div>
    <p class="have">Already have an account? <a href="login.php">Sign in</a></p>
  </div>
  <div class="foot">Powered by <b>STRAD Africa</b> · &copy; <?= date('Y') ?></div>
</form>
<?php
$card = (string) ob_get_clean();

$script = <<<'JS'
(function () {
  var form = document.getElementById('regForm'), steps = form.querySelectorAll('.step'), bars = form.querySelectorAll('.steps i');
  var back = document.getElementById('backBtn'), btn = document.getElementById('nextBtn'), label = document.getElementById('btnLabel');
  var msg = document.getElementById('regMsg'), name = document.getElementById('stepName'), at = 0, last = steps.length - 1;
  var reduce = (window.LOGIN_PAGE || {}).reduce;
  function say(t, good) {
    msg.textContent = t; msg.className = 'msg' + (good ? ' good' : '');
    if (!good && t && !reduce) { form.classList.remove('shake'); void form.offsetWidth; form.classList.add('shake'); }
  }
  function show(n) {
    at = n;
    steps.forEach(function (s, i) { s.classList.toggle('on', i === n); });
    bars.forEach(function (b, i) { b.classList.toggle('on', i <= n); });
    name.textContent = 'Step ' + (n + 1) + ' of ' + steps.length + ' · ' + steps[n].dataset.name;
    back.hidden = n === 0;
    label.textContent = n === last ? 'Create my account' : 'Next';
    say('');
    var first = steps[n].querySelector('input:not([type=radio]), select');
    if (first && n > 0) first.focus();
  }
  // Check the fields of one step; say what is missing.
  function check(n) {
    var s = steps[n], bad = null;
    s.querySelectorAll('.bad').forEach(function (el) { el.classList.remove('bad'); });
    if (n === 0 && !s.querySelector('input[name=role]:checked')) { s.querySelector('.roles').classList.add('bad'); return say('Choose whether you are the father, mother or guardian.'), false; }
    s.querySelectorAll('input[required], select[required]').forEach(function (el) {
      if (el.type === 'radio') return;
      if (!bad && !el.value.trim()) bad = el;
    });
    if (bad) { bad.classList.add('bad'); bad.focus(); say('Please fill in: ' + form.querySelector('label[for="' + bad.id + '"]').textContent.replace('(optional)', '').trim() + '.'); return false; }
    if (n === 0) {
      var em = form.email;
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em.value.trim())) { em.classList.add('bad'); em.focus(); say('Please enter a valid email address.'); return false; }
      if (form.number.value.replace(/\D/g, '').length < 7) { form.number.classList.add('bad'); form.number.focus(); say('Please enter a valid phone number.'); return false; }
    }
    if (s.hasAttribute('data-child')) { // both or none
      var kid = form.child_name.value.trim(), no = form.admission_no.value.trim(), miss = kid && !no ? form.admission_no : (!kid && no ? form.child_name : null);
      if (miss) { miss.classList.add('bad'); miss.focus(); say(miss === form.admission_no ? "Please type your child's admission number too, or empty both boxes." : "Please type your child's name too, or empty both boxes."); return false; }
    }
    if (n === last) {
      if (form.password.value.length < 8) { form.password.classList.add('bad'); form.password.focus(); say('The password must be at least 8 characters.'); return false; }
      if (!/[A-Za-z]/.test(form.password.value) || !/\d/.test(form.password.value)) { form.password.classList.add('bad'); form.password.focus(); say('The password must contain at least one letter and one number.'); return false; }
      if (form.password.value !== form.confirm_password.value) { form.confirm_password.classList.add('bad'); form.confirm_password.focus(); say('The two passwords are not the same.'); return false; }
    }
    return true;
  }
  form.querySelector('.roles').addEventListener('change', function () { this.classList.remove('bad'); say(''); });
  back.addEventListener('click', function () { show(Math.max(0, at - 1)); });
  form.password.addEventListener('input', function () {
    var v = this.value, sc = (v.length >= 8) + (v.length >= 12) + /[A-Z]/.test(v) + /[0-9]/.test(v) + /[^A-Za-z0-9]/.test(v);
    var m = document.getElementById('pwMeter');
    m.style.width = Math.min(100, sc * 20) + '%';
    m.style.background = sc >= 4 ? '#059669' : sc >= 2 ? '#f59e0b' : '#dc2626';
  });
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (!check(at)) return;
    if (at < last) return show(at + 1);
    btn.classList.add('busy'); btn.disabled = true; label.textContent = 'Creating your account…'; say('');
    fetch('register_parent.php', { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json().catch(function () { return {}; }); })
      .then(function (j) {
        if (j.success) {
          btn.classList.remove('busy'); btn.classList.add('ok'); label.textContent = 'Welcome!';
          say(j.message || 'Your account is ready. Taking you to sign in…', true);
          setTimeout(function () { window.location.href = 'login.php'; }, reduce ? 300 : 1600);
          return;
        }
        btn.classList.remove('busy'); btn.disabled = false; label.textContent = 'Create my account';
        if (typeof j.step === 'number') show(j.step);
        say(j.message || 'We could not create your account. Please try again.');
      })
      .catch(function () { btn.classList.remove('busy'); btn.disabled = false; label.textContent = 'Create my account'; say('No connection. Please check your internet and try again.'); });
  });
})();
JS;

require_once __DIR__ . '/../includes/login-page.php';
render_login_page([
  'school'       => $school_name,
  'portal'       => 'Parent portal',
  'title'        => 'Create an account',
  'headline_pre' => 'Join the',
  'headline'     => 'family',
  'subline'      => "Create your parent account to follow your children's results, invoices and school news.",
  'palette'      => ['#c2410c', '#ec4899', '#8b5cf6'],
  'edge'         => 'wave',
  'card'         => $card,
  'script'       => $script,
]);
