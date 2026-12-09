<?php
// Messages > compose a message to parents, teachers, staff or students.
// Used by the *-notification.php and *-message.php pages; sends through send-message.php.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/messaging.php';

$audience = $composeAudience ?? (string) ($_GET['to'] ?? 'parents');
if (!isset(MESSAGE_AUDIENCES[$audience])) {
    $audience = 'parents';
}
$aud = MESSAGE_AUDIENCES[$audience];

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Template picked in choose-templates.php (stored in cookies)
$prefSubject = trim((string) ($_COOKIE['subject'] ?? ''));
$prefContent = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", (string) ($_COOKIE['content'] ?? ''))));

$people = [];
$loadError = '';
try {
    $people = message_recipients($pdo, $audience);
} catch (PDOException $e) {
    error_log('compose.php: ' . $e->getMessage());
    $loadError = 'Could not load the ' . strtolower($aud['label']) . '.';
}

$pageTitle  = 'Message ' . $aud['label'];
$activePage = 'compose';
$extraHead  = '<link rel="stylesheet" href="../css/select2.css">';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="h4 mb-0">Message <?= $h($aud['label']) ?></h2>
          <div class="btn-group">
            <?php foreach (MESSAGE_AUDIENCES as $key => $a): ?>
              <a href="compose.php?to=<?= $key ?>" class="btn btn-sm <?= $key === $audience ? 'btn-primary' : 'btn-outline-primary' ?>"><?= $h($a['label']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>

        <div id="result" class="alert d-none" role="alert"></div>
        <?php if ($loadError): ?>
          <div class="alert alert-danger"><?= $h($loadError) ?></div>
        <?php endif; ?>

        <form id="composeForm" class="card shadow mb-4">
          <div class="card-body">
            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
            <input type="hidden" name="audience" value="<?= $h($audience) ?>">

            <div class="form-group">
              <label>Send to</label>
              <div>
                <div class="custom-control custom-radio custom-control-inline">
                  <input type="radio" id="whomAll" name="whom" value="all" class="custom-control-input" checked>
                  <label class="custom-control-label" for="whomAll">All active <?= $h(strtolower($aud['label'])) ?> (<?= count($people) ?>)</label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                  <input type="radio" id="whomSome" name="whom" value="selected" class="custom-control-input">
                  <label class="custom-control-label" for="whomSome">Selected <?= $h(strtolower($aud['label'])) ?> only</label>
                </div>
              </div>
            </div>

            <div class="form-group d-none" id="recipientsGroup">
              <label for="recipients">Recipients <small class="text-muted" id="recipientCount"></small></label>
              <select id="recipients" name="recipients[]" class="form-control" multiple style="width:100%">
                <?php foreach ($people as $p): ?>
                  <option value="<?= (int) $p['id'] ?>"><?= $h($p['name']) ?><?= $p['email'] ? ' — ' . $h($p['email']) : '' ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="subject">Subject</label>
              <input type="text" id="subject" name="subject" class="form-control" maxlength="255" required value="<?= $h($prefSubject) ?>">
            </div>
            <div class="form-group">
              <label for="content">Message</label>
              <textarea id="content" name="content" class="form-control" rows="8" required><?= $h($prefContent) ?></textarea>
              <small class="text-muted">Choose a ready-made message from <a href="choose-templates.php">Templates</a>.</small>
            </div>

            <div class="form-group">
              <label>Channels</label>
              <div>
                <?php if (in_array($audience, ['teachers', 'staff'], true)): ?>
                  <span class="badge badge-light mr-2">Always delivered to the staff portal inbox</span>
                <?php endif; ?>
                <div class="custom-control custom-checkbox custom-control-inline">
                  <input type="checkbox" class="custom-control-input" id="chEmail" name="channels[]" value="email" checked>
                  <label class="custom-control-label" for="chEmail">Email</label>
                </div>
                <div class="custom-control custom-checkbox custom-control-inline">
                  <input type="checkbox" class="custom-control-input" id="chWhatsapp" name="channels[]" value="whatsapp" disabled>
                  <label class="custom-control-label" for="chWhatsapp">WhatsApp</label>
                </div>
                <div class="custom-control custom-checkbox custom-control-inline">
                  <input type="checkbox" class="custom-control-input" id="chSms" name="channels[]" value="sms" disabled>
                  <label class="custom-control-label" for="chSms">SMS</label>
                </div>
                <small class="d-block text-muted mt-1">WhatsApp and SMS need a messaging provider to be connected first.</small>
              </div>
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary" id="sendBtn"><span class="fe fe-send mr-1"></span> Send</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script src="../js/select2.min.js"></script>
<script>
$(function () {
  var $sel = $('#recipients');
  if ($.fn.select2) { $sel.select2({ theme: 'bootstrap4', placeholder: 'Search by name' }); }
  function count() { $('#recipientCount').text(($sel.val() || []).length + ' selected'); }
  $sel.on('change', count); count();
  $('input[name=whom]').on('change', function () {
    $('#recipientsGroup').toggleClass('d-none', this.value !== 'selected');
  });
  $('#composeForm').on('submit', function (e) {
    e.preventDefault();
    var $btn = $('#sendBtn').prop('disabled', true);
    var $res = $('#result').removeClass('d-none alert-success alert-danger').addClass('alert-info').text('Sending…');
    $.ajax({ url: 'send-message.php', method: 'POST', data: $(this).serialize(), dataType: 'json' })
      .done(function (r) {
        $res.removeClass('alert-info').addClass(r.success ? 'alert-success' : 'alert-danger').text(r.message);
        if (r.success) {
          document.cookie = 'subject=; path=/; max-age=0';
          document.cookie = 'content=; path=/; max-age=0';
          document.cookie = 'type=; path=/; max-age=0';
        }
      })
      .fail(function () { $res.removeClass('alert-info').addClass('alert-danger').text('Could not send the message. Please try again.'); })
      .always(function () { $btn.prop('disabled', false); window.scrollTo(0, 0); });
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
