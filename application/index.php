<?php
// The first page of the admissions site: start an application, or look one up with its number and email address.
require 'db.php';
require_once __DIR__ . '/../includes/application-guard.php';
require_once __DIR__ . '/../includes/application-form.php';
require_once __DIR__ . '/../includes/public-page.php';

$statusError = (string) ($_SESSION['status_error'] ?? '');
unset($_SESSION['status_error']);
$typed = (array) ($_SESSION['status_typed'] ?? []);
unset($_SESSION['status_typed']);
// ?ref= comes with the link in our emails: the number is filled in, the email address is still asked for.
$ref = (string) ($typed[0] ?? (is_string($_GET['ref'] ?? null) ? mb_substr(trim($_GET['ref']), 0, 60) : ''));
$look = $statusError !== '' || $ref !== '';
$e = 'ui_e';
$ico = static fn(string $path): string => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
$mail = $ico('<rect x="2" y="4" width="20" height="16" rx="3"/><path d="M3 6l9 7 9-7"/>');
$arrow = '<svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';

ob_start();
echo public_card_css();
?>
<section class="card" id="admissions">
  <span class="portal">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2.5 9 2.5 12 0v-5"/><path d="M22 9v6"/></svg>
    Admissions
  </span>
  <h2>Apply for a place</h2>
  <div class="pick" role="tablist" aria-label="What do you want to do?">
    <button type="button" role="tab" id="tabStart" aria-controls="paneStart" aria-selected="<?= $look ? 'false' : 'true' ?>">New application</button>
    <button type="button" role="tab" id="tabCheck" aria-controls="paneCheck" aria-selected="<?= $look ? 'true' : 'false' ?>">My application</button>
  </div>

  <div id="paneStart" role="tabpanel" aria-labelledby="tabStart"<?= $look ? ' hidden' : '' ?>>
    <form id="start-new" novalidate>
      <div class="field">
        <label for="email">Your email address</label>
        <div class="box"><input type="email" id="email" name="email" required maxlength="200" autocomplete="email" inputmode="email" autocapitalize="none" placeholder="you@example.com" aria-describedby="startMsg"><?= $mail ?></div>
      </div>
      <button type="submit" class="btn" id="startBtn"><span class="spin" aria-hidden="true"></span><span>Start</span><?= $arrow ?></button>
      <div class="msg" id="startMsg" role="alert"></div>
      <p class="plain">We send your reference number to this address. With it you can stop and go on later.<?= application_demo_words() ?></p>
    </form>
    <div id="started" tabindex="-1" hidden>
      <p class="plain" style="margin:0 0 12px">Your reference number. Keep it safe:</p>
      <div class="refbox" id="ref_number"></div>
      <a class="btn" href="application.php"><span>Fill in the form</span><?= $arrow ?></a>
      <p class="plain" id="startedMail"></p>
    </div>
  </div>

  <div id="paneCheck" role="tabpanel" aria-labelledby="tabCheck"<?= $look ? '' : ' hidden' ?>>
    <form action="application-status.php" method="post">
      <input type="hidden" name="csrf_token" value="<?= $e(application_token()) ?>">
      <?php if ($statusError !== ''): ?><div class="msg" role="alert" style="margin:0 0 14px;text-align:left"><?= $e($statusError) ?></div><?php endif; ?>
      <div class="field">
        <label for="ref">Reference number</label>
        <div class="box"><input type="text" id="ref" name="ref" required maxlength="60" autocomplete="off" autocapitalize="characters" spellcheck="false" value="<?= $e($ref) ?>" placeholder="ABC_1234567890_1A2B3C"><?= $ico('<path d="M4 9h16M4 15h16M10 3L8 21M16 3l-2 18"/>') ?></div>
      </div>
      <div class="field">
        <label for="status_email">Email address</label>
        <div class="box"><input type="email" id="status_email" name="email" required maxlength="200" autocomplete="email" inputmode="email" autocapitalize="none" value="<?= $e($typed[1] ?? '') ?>" placeholder="you@example.com"><?= $mail ?></div>
      </div>
      <button type="submit" class="btn"><span>Open</span><?= $arrow ?></button>
      <p class="plain">Use the number we sent you and the email address you started with.</p>
    </form>
  </div>
  <div class="foot">Powered by <b>STRAD Africa</b> · &copy; <?= date('Y') ?></div>
</section>
<?php
$card = ob_get_clean();
$token = json_encode(application_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$script = "var TOKEN = $token;\n" . <<<'JS'
(function () {
  var tabs = [document.getElementById('tabStart'), document.getElementById('tabCheck')];
  function open(i, move) {
    tabs.forEach(function (t, n) {
      t.setAttribute('aria-selected', n === i);
      t.tabIndex = n === i ? 0 : -1;
      document.getElementById(t.getAttribute('aria-controls')).hidden = n !== i;
    });
    if (move) tabs[i].focus();
  }
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { open(i); });
    t.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') open(1 - i, true); });
    t.tabIndex = t.getAttribute('aria-selected') === 'true' ? 0 : -1;
  });
  var form = document.getElementById('start-new'), email = document.getElementById('email'), msg = document.getElementById('startMsg'), btn = document.getElementById('startBtn'), busy = false;
  function say(text) { msg.textContent = text; email.classList.toggle('bad', text !== ''); if (text) email.focus(); }
  email.addEventListener('input', function () { msg.textContent = ''; email.classList.remove('bad'); });
  function send(again) {
    var data = new FormData();
    data.append('email', email.value.trim());
    data.append('csrf_token', TOKEN);
    return fetch('start-application.php', { method: 'POST', body: data, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (r.token) TOKEN = r.token;
      return r.code === 'session' && !again ? send(true) : r; // the page was open for a long time
    });
  }
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (busy) return;
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) { say('Please type a valid email address, such as you@example.com.'); return; }
    busy = true; btn.classList.add('busy'); say('');
    function done() { busy = false; btn.classList.remove('busy'); }
    send(false).then(function (r) {
      done();
      if (!r.success) { say(r.message || 'Your application could not be started. Please try again.'); return; }
      document.getElementById('ref_number').textContent = r.ref;
      document.getElementById('startedMail').textContent = r.mailed ? 'We have also sent it to ' + email.value.trim() + '.' + (r.demo || '') : 'We could not send it by email just now. Please write it down.';
      form.hidden = true;
      var box = document.getElementById('started');
      box.hidden = false;
      box.focus();
    }, function () { done(); say('Your application could not be started. Please check your connection and try again.'); });
  });
})();
JS;
render_login_page([
    'school' => $SCH['name'] ?? '',
    'portal' => 'Admissions',
    'title' => 'Apply for a place',
    'logo' => 'logo.jpg?v=',
    'headline_pre' => 'Join',
    'headline' => 'our school',
    'subline' => 'Apply for your child, or see how far your application is.',
    'palette' => public_palette(),
    'card' => $card,
    'script' => $script,
]);
