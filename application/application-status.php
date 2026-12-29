<?php
require 'db.php';
require_once __DIR__ . '/../includes/application-guard.php';
require_once __DIR__ . '/../includes/application-progress.php';

// "Close my application": the next person on this phone or computer must not find it open.
if (isset($_POST['leave'])) {
  if (application_token_ok()) {
    unset($_SESSION['ref'], $_SESSION['app_typed']);
    session_regenerate_id(true);
  }
  header('Location: index.php', true, 303);
  exit;
}

// The status page opens for the reference number AND the email it was started
// with, so nobody can look up a family's application by guessing numbers.
if (isset($_POST['ref'])) {
  $lookupRef = is_string($_POST['ref']) ? mb_substr(trim($_POST['ref']), 0, 60) : '';
  $lookupEmail = is_string($_POST['email'] ?? null) ? mb_substr(trim($_POST['email']), 0, 200) : '';
  $_SESSION['status_typed'] = [$lookupRef, $lookupEmail]; // put back in the boxes after a mistake
  if (!application_token_ok()) {
    $_SESSION['status_error'] = 'This page was open for a long time. Please press Open again.';
    header('Location: index.php');
    exit;
  }
  // Wrong guesses are counted on the server, per email and per address
  // (includes/login-guard.php), and in this browser's session. Older
  // references are just GHA_<time>, so without a limit somebody who knows a
  // family's email could try numbers until one opens their application.
  $guardFile = __DIR__ . '/../includes/login-guard.php';
  if (is_file($guardFile)) {
    require_once $guardFile;
  }
  $useGuard = function_exists('login_guard_wait') && function_exists('login_guard_fail');
  // The database compares emails without regard to capitals or accents ("é" is
  // "e"), so wrong tries are counted against the address as it is stored.
  // Counted against what was typed, every spelling of a family's email had its
  // own 8 tries.
  $guardEmail = $lookupEmail;
  try {
    $ge = $pdo->prepare('SELECT MIN(LOWER(email)) FROM applications WHERE LOWER(email) = LOWER(?)');
    $ge->execute([$lookupEmail]);
    $storedEmail = $ge->fetchColumn();
    if (is_string($storedEmail) && $storedEmail !== '') {
      $guardEmail = $storedEmail;
    }
  } catch (Throwable $e) {
    error_log('application status guard: ' . $e->getMessage());
  }
  $_SESSION['status_misses'] = array_values(array_filter((array) ($_SESSION['status_misses'] ?? []), fn($t) => $t > time() - 900));
  // The count kept in this browser only decides when the server-side guard is
  // missing: a shared computer at the admissions desk must not be locked for
  // everybody after a few families mistype their numbers.
  if ($useGuard ? login_guard_wait('application', $guardEmail) > 0 : count($_SESSION['status_misses']) >= 8) {
    $_SESSION['status_error'] = 'Too many wrong attempts. Please wait 15 minutes and try again, or contact the school.';
    header('Location: index.php');
    exit;
  }
  $st = $pdo->prepare('SELECT ref FROM applications WHERE ref = ? AND LOWER(email) = LOWER(?) LIMIT 1');
  $st->execute([$lookupRef, $lookupEmail]);
  $found = $st->fetchColumn();
  if ($found === false) {
    $_SESSION['status_misses'][] = time();
    if ($useGuard) {
      login_guard_fail('application', $guardEmail);
    }
    $_SESSION['status_error'] = 'We could not find an application with that reference number and email. Please check both and try again.';
    header('Location: index.php');
    exit;
  }
  session_regenerate_id(true);
  $_SESSION['ref'] = $found;
  unset($_SESSION['status_typed']);
  // Opened with a normal address, so Back and refresh never ask to send the form again.
  header('Location: application-status.php');
  exit;
}
$ref = (string) ($_SESSION['ref'] ?? '');
if ($ref === '') {
  header('Location: index.php');
  exit;
}

$query = "SELECT * FROM applications WHERE ref = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$ref]);
$application_info = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$application_info) {
  unset($_SESSION['ref']);
  header('Location: index.php');
  exit;
}

$app = $application_info;
$status = (string) $app['status'];
$st = $pdo->prepare('SELECT class, section_id FROM classes WHERE id = ?');
$st->execute([$app['class_id']]);
$class = $st->fetch(PDO::FETCH_ASSOC) ?: ['class' => '', 'section_id' => null];
$now = application_progress($pdo, $SCH, $app, $class['section_id']);
$h = 'application_h';
$token = application_token();

// The school fees of the class applied for.
$fees = [];
if (application_fees_shown($status) && $class['class'] !== '') {
  try {
    $st = $pdo->prepare('SELECT type, first_term, second_term, third_term FROM ' . ((int) $class['section_id'] === 3 ? 'islamiyyah_fees' : 'compulsory_fees') . ' WHERE class_id = ?');
    $st->execute([$app['class_id']]);
    $fees = $st->fetchAll(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
    error_log('admissions fees table: ' . $e->getMessage());
  }
}
$naira = static fn($v): string => '₦' . number_format((float) $v, floor((float) $v) == (float) $v ? 0 : 2);

require_once __DIR__ . '/../includes/public-page.php';
public_page_top($SCH, ['title' => 'My application', 'h1' => 'My application', 'sub' => 'Reference number ' . $ref]);
?>
    <section class="card">
      <div class="st-head">
        <div>
          <h2><?= $h(trim($app['student_firstName'] . ' ' . $app['student_lastName']) ?: 'Application ' . $ref) ?></h2>
          <p><?= $h($class['class'] ?: 'No class chosen yet') ?></p>
        </div>
        <span class="pill<?= $status === 'Admitted' ? ' is-good' : ($status === 'Rejected' ? ' is-bad' : '') ?>"><?= $h($now['word']) ?></span>
      </div>
      <?php if ($status !== 'Rejected'): ?>
      <ol class="st-steps" aria-label="How far your application is">
        <?php foreach (['Form', 'Fee', 'Interview', 'Answer'] as $i => $step): ?><li<?= $now['step'] > $i ? ' class="is-done"' : '' ?>><?= $step ?><?= $now['step'] > $i ? ' <span aria-label="done">&#10003;</span>' : '' ?></li><?php endforeach; ?>
      </ol>
      <?php endif; ?>
      <p class="st-text"><?= $h($now['text']) ?></p>
      <?php if ($now['fee'] !== ''): ?>
        <div class="st-box">
          <?php if ($SCH['bank_set']): ?>
          <dl class="kv">
            <dt>Amount</dt><dd>₦<?= $h($now['fee']) ?></dd>
            <?php foreach (['Account name' => $SCH['bank_account_name'], 'Account number' => $SCH['bank_account_number'], 'Bank' => $SCH['bank_name']] as $k => $v): if ($v !== ''): ?><dt><?= $k ?></dt><dd><?= $h($v) ?></dd><?php endif; endforeach; ?>
          </dl>
          <?php else: ?><p style="margin:0">Please ask the school office for the account details.</p><?php endif; ?>
        </div>
      <?php endif; ?>
      <?php if ($now['interview'] !== ''): ?>
        <div class="st-box"><dl class="kv"><dt>Interview</dt><dd><?= $h($now['interview']) ?></dd><?php if ($now['note'] !== ''): ?><dt>Please note</dt><dd><?= $h($now['note']) ?></dd><?php endif; ?></dl></div>
      <?php endif; ?>
      <div class="btn-row">
        <?php if ($status === 'Initiated'): ?><a class="btn btn-primary" href="application.php">Fill in the form</a><?php endif; ?>
        <?php if (application_fees_shown($status)): ?><button type="button" class="btn btn-secondary" id="reveal" aria-expanded="false" aria-controls="revealDetails">See the school fees</button><?php endif; ?>
      </div>
    </section>

    <?php if (application_fees_shown($status)): ?>
    <section class="card" id="revealDetails" hidden>
      <h2>School fees<?= $class['class'] !== '' ? ', ' . $h($class['class']) : '' ?></h2>
      <?php if (!$fees): ?><p>The fees for this class will show here once the school publishes them.</p><?php else: ?>
      <table class="fees">
        <thead><tr><th>Fee</th><th>First Term</th><th>Second Term</th><th>Third Term</th><th>Whole year</th></tr></thead>
        <tbody>
          <?php foreach ($fees as $f): ?>
          <tr><td><?= $h($f['type']) ?></td><td data-label="First Term"><?= $naira($f['first_term']) ?></td><td data-label="Second Term"><?= $naira($f['second_term']) ?></td><td data-label="Third Term"><?= $naira($f['third_term']) ?></td><td data-label="Whole year"><?= $naira($f['first_term'] + $f['second_term'] + $f['third_term']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if (!in_array($status, ['Initiated', 'Admitted', 'Rejected'], true) && application_documents_asked($pdo, $SCH)): // the same rule as upload.php; before that the documents are a step of the form ?>
    <section class="card">
      <h2>Documents</h2>
      <?= application_documents_html($pdo, $SCH, $ref, 'upload.php', ['ref' => $ref, 'csrf_token' => $token]) ?>
    </section>
    <?php endif; ?>

    <section class="card">
      <h2>Contact the school</h2>
      <dl class="kv">
        <?php // This address and these numbers belong to the first school; any other school shows its own saved address.
        if (school_info_is_first_school($SCH['name'] ?? '')): ?>
        <dt>Address</dt><dd>No. 1 JD Abubakar Close, Harmony Estate, Off Panaf Drive, Dawaki Abuja</dd>
        <dt>Phone</dt><dd>+234 809 907 2019<br>+234 905 140 9256</dd>
        <?php elseif (trim((string) ($SCH['address'] ?? '')) !== ''): ?>
        <dt>Address</dt><dd><?= $h($SCH['address']) ?></dd>
        <?php endif; ?>
        <?php if ($SCH['email'] !== ''): ?><dt>Email</dt><dd><a href="mailto:<?= $h($SCH['email']) ?>"><?= $h($SCH['email']) ?></a></dd><?php endif; ?>
      </dl>
    </section>
    <script>
      (function () {
        var b = document.getElementById('reveal'), box = document.getElementById('revealDetails');
        if (b) b.addEventListener('click', function () {
          box.hidden = !box.hidden;
          b.textContent = box.hidden ? 'See the school fees' : 'Hide the school fees';
          b.setAttribute('aria-expanded', !box.hidden);
          if (!box.hidden) box.scrollIntoView({ block: 'nearest' });
        });
      })();
    </script>
<?php
public_page_bottom($token);
