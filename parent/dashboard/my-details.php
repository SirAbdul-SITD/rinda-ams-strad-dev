<?php
// More > My details: the parent's own phone numbers, address, job and email address. The rules are in includes/parent-details.php.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/parent-details.php';
require_once __DIR__ . '/../../includes/student-record.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$parentId = (int) $user_id;
$page_title = 'My details | ' . ($SCH['name'] ?? 'Rinda');
$may = parent_details_on($pdo);
$now = parent_details_now($pdo, $parentId);
$in = $now;
$was = $now;
$typedEmail = '';
$error = ['message' => '', 'field' => '', 'form' => ''];
$flash = is_array($_SESSION['details_flash'] ?? null) ? $_SESSION['details_flash'] : null;
unset($_SESSION['details_flash']);
$back = static function (string $message, string $kind = 'success'): void {
    $_SESSION['details_flash'] = [$message, $kind];
    header('Location: my-details.php', true, 303);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $text = static fn($k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $form = in_array($text('form'), ['email', 'stop'], true) ? $text('form') : 'details';
    if ($form === 'details') {
        foreach (array_keys(parent_details_fields()) as $k) {
            $in[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : $now[$k];
            $was[$k] = is_string($_POST['was'][$k] ?? null) ? $_POST['was'][$k] : $now[$k];
        }
    }
    if (!$may) {
        $back('The school has switched this off. Ask the school office to change your details.', 'danger');
    }
    if (!csrf_ok()) {
        $error = ['message' => 'You were away for a while. Nothing was saved. Please press the button again.', 'field' => '', 'form' => $form === 'stop' ? 'email' : $form];
    } elseif ($form === 'stop') {
        parent_email_stop($pdo, $parentId);
        $back('The link in the email does not work any more. Your email address stays the same.');
    } elseif ($form === 'email') {
        $r = parent_email_ask($pdo, $SCH, $parentId, $full_name, $text('email'), $text('email_password'));
        if ($r['ok']) {
            $back($r['message']);
        }
        $error = ['form' => 'email'] + $r;
    } else {
        $r = parent_details_save($pdo, $parentId, $full_name, $in, $was, $text('password'));
        if ($r['ok']) {
            $back($r['message']);
        }
        $error = ['form' => 'details'] + $r;
        $now = parent_details_now($pdo, $parentId);
        if ($r['field'] !== '' && isset($now[$r['field']]) && $now[$r['field']] !== trim($was[$r['field']])) {
            $was[$r['field']] = $now[$r['field']]; // changed somewhere else: they have seen it now
        }
    }
    if ($form === 'email') {
        $typedEmail = trim($text('email'));
    }
}
$waiting = $may ? parent_email_waiting($pdo, $parentId) : null;
$bad = static fn(string $form, string $k): string => $error['form'] === $form && $error['field'] === $k ? ' is-invalid" aria-describedby="' . $form . 'Error' : '';
$note = static fn(string $form): string => $error['form'] === $form && $error['message'] !== '' ? '<div class="alert alert-danger" role="alert" id="' . $form . 'Error">' . $h($error['message']) . '</div>' : '';
$hidden = '<input type="hidden" name="csrf_token" value="' . $h($_SESSION['csrf_token']) . '">';
$states = STUDENT_STATES;
if ($in['state'] !== '' && !in_array($in['state'], $states, true)) {
    $states[] = $in['state'];
}
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <style>
    .own-fields { display: grid; gap: 0 1.5rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr)) }
    .own-fields .is-wide { grid-column: 1 / -1 }
    .own-pass[hidden] { display: none }
    main .form-control, main .btn { min-height: 44px }
  </style>
  <div class="wrapper">
    <?php rinda_ui_top(['title' => 'My details']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead"><div>
          <h1 class="page-title">My details</h1>
          <p><?= $may ? 'Keep these right, so that the school can reach you.' : 'Something wrong here? Ask the school office to correct it.' ?></p>
        </div></div>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash[1]) ?>" role="status"><?= $h($flash[0]) ?></div><?php endif; ?>

        <?php if (!$may): ?>
          <section class="block"><div class="block-body"><dl class="kv"><dt>Name</dt><dd><?= $h($full_name) ?></dd>
            <?php foreach (['email' => ['Email address', 0]] + parent_details_fields() as $k => [$label]): ?><dt><?= $h($label) ?></dt><dd><?= $h($now[$k] !== '' ? $now[$k] : 'Not filled in') ?></dd><?php endforeach; ?>
          </dl></div></section>
        <?php else: ?>
        <div class="grid-2 is-wide">
          <form method="post" class="block" id="detailsForm" novalidate>
            <?= $hidden ?>
            <input type="hidden" name="form" value="details">
            <?php foreach (array_keys(parent_details_fields()) as $k): ?><input type="hidden" name="was[<?= $k ?>]" value="<?= $h($was[$k]) ?>">
            <?php endforeach; ?>
            <header class="block-head"><h2><?= $h($full_name) ?></h2><p>Is your name wrong? Ask the school office.</p></header>
            <div class="block-body">
              <?= $note('details') ?>
              <div class="own-fields">
                <div class="form-group"><label for="phoneNumber">Phone number</label>
                  <input class="form-control<?= $bad('details', 'phoneNumber') ?>" id="phoneNumber" name="phoneNumber" type="tel" maxlength="60" autocomplete="tel" value="<?= $h($in['phoneNumber']) ?>">
                  <small class="form-text text-muted">You can sign in with this number.</small></div>
                <div class="form-group"><label for="phone2">Second phone number</label>
                  <input class="form-control<?= $bad('details', 'phone2') ?>" id="phone2" name="phone2" type="tel" maxlength="60" value="<?= $h($in['phone2']) ?>">
                  <small class="form-text text-muted">For the school only, when you do not answer.</small></div>
                <div class="form-group is-wide own-pass" id="passBox"<?= $in['phoneNumber'] === trim($was['phoneNumber']) ? ' hidden' : '' ?>><label for="password">Your present password</label>
                  <input class="form-control<?= $bad('details', 'password') ?>" id="password" name="password" type="password" maxlength="200" autocomplete="current-password">
                  <small class="form-text text-muted">Needed because you sign in with your phone number.</small></div>
                <div class="form-group is-wide"><label for="address">Home address</label>
                  <textarea class="form-control<?= $bad('details', 'address') ?>" id="address" name="address" rows="2" maxlength="500" autocomplete="street-address"><?= $h($in['address']) ?></textarea></div>
                <div class="form-group"><label for="state">State</label>
                  <select class="form-control<?= $bad('details', 'state') ?>" id="state" name="state"><?= student_options($states, $in['state'], 'Choose') ?></select></div>
                <div class="form-group"><label for="city">City</label>
                  <input class="form-control<?= $bad('details', 'city') ?>" id="city" name="city" maxlength="100" value="<?= $h($in['city']) ?>"></div>
                <div class="form-group"><label for="occupation">Job</label>
                  <input class="form-control<?= $bad('details', 'occupation') ?>" id="occupation" name="occupation" maxlength="255" autocomplete="organization-title" value="<?= $h($in['occupation']) ?>"></div>
                <div class="form-group is-wide"><label for="office_address">Office address</label>
                  <textarea class="form-control<?= $bad('details', 'office_address') ?>" id="office_address" name="office_address" rows="2" maxlength="500"><?= $h($in['office_address']) ?></textarea></div>
              </div>
              <button class="btn btn-primary">Save my details</button>
            </div>
          </form>

          <section class="block" id="email">
            <header class="block-head"><h2>Email address</h2></header>
            <div class="block-body">
              <p><?= $now['email'] !== '' ? '<strong style="overflow-wrap:anywhere">' . $h($now['email']) . '</strong>' : 'You have no email address here yet. With one, you can choose a new password yourself when you forget it.' ?></p>
              <?php if ($waiting): ?>
                <div class="alert alert-info" role="note">We sent a link to <strong style="overflow-wrap:anywhere"><?= $h($waiting['new_email']) ?></strong>. Open that email and press the button. The link works until <?= $h(date('j M Y, H:i', (int) strtotime($waiting['expires_at']))) ?>.</div>
                <form method="post" class="mb-3"><?= $hidden ?><input type="hidden" name="form" value="stop"><button class="btn btn-outline-secondary btn-block">Stop this change</button></form>
              <?php endif; ?>
              <?= $note('email') ?>
              <form method="post" action="my-details.php#email" novalidate>
                <?= $hidden ?>
                <input type="hidden" name="form" value="email">
                <div class="form-group"><label for="newEmail"><?= $now['email'] !== '' ? 'New email address' : 'Your email address' ?></label>
                  <input class="form-control<?= $bad('email', 'email') ?>" id="newEmail" name="email" type="email" maxlength="255" autocomplete="email" value="<?= $h($typedEmail) ?>"></div>
                <div class="form-group"><label for="emailPassword">Your present password</label>
                  <input class="form-control<?= $bad('email', 'email_password') ?>" id="emailPassword" name="email_password" type="password" maxlength="200" autocomplete="current-password"></div>
                <button class="btn btn-primary btn-block"><?= $waiting ? 'Send another link' : 'Send me a link' ?></button>
                <small class="form-text text-muted">We send a link to the new address. Your address changes when you open it.</small>
              </form>
              <hr>
              <a class="btn btn-secondary btn-block" href="../change-password.php">Change password</a>
            </div>
          </section>
        </div>
        <?php endif; ?>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
  <script>
    (function () {
      var phone = document.getElementById('phoneNumber'), box = document.getElementById('passBox'); if (!phone) { return; }
      var was = phone.form.elements['was[phoneNumber]'].value.trim();
      phone.addEventListener('input', function () { box.hidden = phone.value.trim() === was; });
      var bad = document.querySelector('main .is-invalid'); if (bad) { bad.focus(); }
    })();
  </script>
</body>

</html>
