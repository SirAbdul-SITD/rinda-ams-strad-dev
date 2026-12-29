<?php
// Settings > SMS & WhatsApp: shows whether SMS (BulkSMSNigeria) and WhatsApp
// (official Meta Cloud API) are set up, checks the SMS balance and sends tests.
// The keys live only in the server's .env file; this page never shows them.
declare(strict_types=1);

$pageTitle  = 'SMS & WhatsApp';
$activePage = 'messaging';

require_once __DIR__ . '/../settings.php';
if (!$is_owner) { require __DIR__ . '/locked.php'; } // main super admin account only
require_once __DIR__ . '/../../includes/channels.php';
require_once __DIR__ . '/../../includes/message-send.php';
require_once __DIR__ . '/../../includes/mail-bounce.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$school = (string) (($SCH['name'] ?? '') ?: 'School');

$flash = $_SESSION['chan_flash'] ?? null;
unset($_SESSION['chan_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $set = fn(string $t, string $m) => $_SESSION['chan_flash'] = ['type' => $t, 'message' => $m];
    try {
        if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Your session expired. Please try again.');
        }
        if ($action === 'bounces') {
            $b = bounce_check($pdo);
            $b['ok'] ? $set('success', 'Looked at ' . $b['checked'] . ' unread email' . ($b['checked'] === 1 ? '' : 's') . ': ' . ($b['bounced'] ? $b['bounced'] . ' bounced email' . ($b['bounced'] === 1 ? ' is' : 's are') . ' now marked failed in Sent messages.' : 'no new bounces.'))
                     : $set('danger', 'Could not check for bounces: ' . $b['error']);
        } elseif ($action === 'balance') {
            $err = '';
            $bal = sms_balance($err);
            $bal === null ? $set('danger', 'Could not get the SMS balance: ' . $err)
                          : $set('success', 'SMS balance: ₦' . number_format($bal, 2) . (sms_config()['sandbox'] ? ' (test mode)' : '') . '.');
        } elseif ($action === 'test_sms' || $action === 'test_wa') {
            $phone = chan_phone((string) ($_POST['phone'] ?? ''));
            if ($phone === '') {
                throw new RuntimeException('Enter a valid phone number, e.g. 08031234567.');
            }
            if ($action === 'test_sms') {
                $r = sms_send([$phone], "$school: test SMS. If you can read this, SMS from the system is working.");
                $label = 'SMS';
            } else {
                $r = wa_send([['phone' => $phone, 'name' => 'Test']], ['school' => $school, 'subject' => 'Test message',
                    'message' => 'If you can read this, WhatsApp from the system is working.', 'link' => (string) ($SCH['parent_portal_url'] ?? '')]);
                $label = 'WhatsApp';
            }
            $r['sent'] ? $set('success', "Test $label sent to +$phone" . (!empty($r['cost']) ? ' (₦' . number_format((float) $r['cost'], 2) . ')' : '') . '.')
                       : $set('danger', "The test $label could not be sent" . ($r['error'] !== '' ? ': ' . $r['error'] : '') . '.');
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, "Test $label", 'settings/messaging.php', ($r['sent'] ? 'sent' : 'failed'));
        }
    } catch (RuntimeException $e) {
        $set('danger', $e->getMessage());
    } catch (Throwable $e) {
        error_log('settings/messaging: ' . $e->getMessage());
        $set('danger', 'Something went wrong. Please try again.');
    }
    header('Location: messaging.php');
    exit;
}

$sms = sms_config();
$wa = wa_config();
$smsOn = sms_configured();
$waOn = wa_configured();
$myPhone = '';
$hookBase = chan_webhook_base();
$smsHook = sms_callback_url();
$waHook = $hookBase !== '' ? $hookBase . '/whatsapp.php' : '';
$waSecretOn = wa_app_secret() !== '';

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
$ok = fn(bool $on) => $on ? '<span class="badge badge-success">Set up</span>' : '<span class="badge badge-secondary">Not set up</span>';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-10">
        <div class="phead"><div>
          <h1 class="page-title">SMS &amp; WhatsApp</h1>
          <p>Once set up, <strong>SMS</strong> and <strong>WhatsApp</strong> can be ticked when sending from Messages and from Message Parent. Every message is still saved in the parent portal, so parents without a phone on file miss nothing. Each SMS and WhatsApp message is charged to the school's own account with the provider.</p>
        </div></div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
          <div class="card-header d-flex justify-content-between align-items-center"><strong>SMS (BulkSMSNigeria)</strong> <?= $ok($smsOn) ?></div>
          <div class="card-body">
            <?php if ($smsOn): ?>
              <p class="mb-2">Sending as <strong><?= $h($sms['sender']) ?></strong> on the <strong><?= $h($sms['gateway']) ?></strong> route<?= $sms['sandbox'] ? ' in <strong>test mode</strong> (nothing is delivered or charged)' : '' ?>.</p>
              <form method="post" class="d-inline-block mr-2 mb-2">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="balance">
                <button class="btn btn-sm btn-outline-secondary"><span class="fe fe-credit-card mr-1"></span>Check balance</button>
              </form>
              <form method="post" class="form-inline d-inline-flex mb-2">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="test_sms">
                <input type="tel" name="phone" class="form-control form-control-sm mr-2" placeholder="08031234567" required value="<?= $h($myPhone) ?>" aria-label="Phone number for the test SMS">
                <button class="btn btn-sm btn-outline-primary"><span class="fe fe-send mr-1"></span>Send test SMS</button>
              </form>
            <?php endif; ?>
            <details class="more-info mt-2 mb-2"><summary>How to set it up (with your website technician)</summary>
            <ol class="small text-muted pl-3 mt-2">
              <li>Create an account at bulksmsnigeria.com and fund the wallet.</li>
              <li>Register a sender ID (the name parents see, up to 11 characters, e.g. the school's short name) and wait for approval.</li>
              <li>Create an API token in the BulkSMSNigeria dashboard.</li>
              <li>Add to the <code>.env</code> file on the server: <code>BULKSMSNG_API_TOKEN=</code>your token and <code>SMS_SENDER_ID=</code>your sender ID. Optional: <code>SMS_GATEWAY=direct-corporate</code> for the corporate route (needs the sender ID approved for it), <code>SMS_SANDBOX=1</code> to test without sending.</li>
            </ol>
            </details>
            <?php if ($smsOn): ?>
              <p class="small mb-2"><strong>Delivery reports:</strong>
                <?php if ($smsHook !== ''): ?>
                  sent automatically with each SMS; BulkSMSNigeria reports back to this site<?= str_starts_with($smsHook, 'https://') ? '' : ' (<span class="text-warning">use https on the live site</span>)' ?>.
                <?php else: ?>
                  this address can't be worked out from here, so use <em>Check SMS delivery now</em> on each sent message, or set <code>WEBHOOK_BASE_URL</code> in <code>.env</code> to the management portal address followed by <code>/super-admin/webhooks</code> (or <code>/webhooks</code> if the portal's address opens the super-admin folder directly).
                <?php endif; ?>
                You can always check a message by hand under Messages &gt; Sent messages.</p>
            <?php endif; ?>
            <p class="small text-muted mb-0">Cost is per 160-character page per person. The compose page shows how many pages a message uses; the <strong>short notice</strong> option (subject and where to read it) keeps it to one page.</p>
          </div>
        </div>

        <div class="card shadow-sm mb-5">
          <div class="card-header d-flex justify-content-between align-items-center"><strong>WhatsApp (official WhatsApp Cloud API)</strong> <?= $ok($waOn) ?></div>
          <div class="card-body">
            <?php if ($waOn): ?>
              <p class="mb-2">Sending the template <strong><?= $h($wa['template']) ?></strong> (<?= $h($wa['lang']) ?>) with
                <?php foreach ($wa['vars'] as $i => $v): ?><code>{{<?= $i + 1 ?>}}</code> = <?= $h($v) ?><?= $i < count($wa['vars']) - 1 ? ', ' : '' ?><?php endforeach; ?><?= $wa['vars'] ? '' : 'no variables' ?>.</p>
              <form method="post" class="form-inline mb-2">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="test_wa">
                <input type="tel" name="phone" class="form-control form-control-sm mr-2" placeholder="08031234567" required aria-label="Phone number for the test WhatsApp">
                <button class="btn btn-sm btn-outline-primary"><span class="fe fe-send mr-1"></span>Send test WhatsApp</button>
              </form>
            <?php endif; ?>
            <details class="more-info mt-2 mb-2"><summary>How to set it up (with your website technician)</summary>
            <ol class="small text-muted pl-3 mt-2">
              <li>In Meta Business Manager, verify the school's business and add a phone number to a WhatsApp Business account (the number can't be in use on the WhatsApp app at the same time).</li>
              <li>At developers.facebook.com, create an app with WhatsApp, and note the <strong>Phone number ID</strong>.</li>
              <li>Create a <strong>System User</strong> with a permanent access token that has the WhatsApp messaging permission.</li>
              <li>Create a message template, category <strong>Utility</strong>, for example named <code>school_notice</code> with the body:<br>
                <code>Message from {{1}}: {{2}}</code><br><code>{{3}}</code><br>and wait for Meta to approve it.</li>
              <li>Add to the <code>.env</code> file: <code>WHATSAPP_TOKEN=</code>, <code>WHATSAPP_PHONE_NUMBER_ID=</code>, <code>WHATSAPP_TEMPLATE=school_notice</code>, <code>WHATSAPP_TEMPLATE_LANG=en</code> (the template's language code). If your template uses different variables, set <code>WHATSAPP_TEMPLATE_VARS</code> to their order, from <code>school, subject, message, name, link</code> (default <code>school,subject,message</code>).</li>
            </ol>
            <p class="small mb-1 mt-3"><strong>Delivery reports (sent, delivered, read, failed)</strong> <?= $waSecretOn ? '<span class="badge badge-success">Set up</span>' : '<span class="badge badge-warning">Not set up</span>' ?></p>
            <ol class="small text-muted pl-3">
              <li>In the app dashboard, open <strong>WhatsApp &gt; Configuration</strong> and under Webhook enter:<br>
                Callback URL: <?= $waHook !== '' ? '<code>' . $h($waHook) . '</code>' : 'the management portal address followed by <code>/super-admin/webhooks/whatsapp.php</code> (it must be https)' ?><br>
                Verify token: <?= $waOn ? '<code>' . $h(wa_verify_token()) . '</code>' : '<em>shown here once WhatsApp is set up</em>' ?></li>
              <li>Press <strong>Verify and save</strong>, then subscribe to the <code>messages</code> field.</li>
              <li>Copy the <strong>App secret</strong> (App settings &gt; Basic) into <code>.env</code> as <code>WHATSAPP_APP_SECRET=</code>. Reports that aren't signed with it are refused.</li>
            </ol>
            </details>
            <p class="small text-muted mb-0">WhatsApp only lets a school start a conversation with an approved template, so each message goes out as that template with the subject and text filled in (line breaks become spaces). Meta charges per message; Utility messages cost much less than Marketing ones. When parents write back on WhatsApp, their messages arrive in <a href="../messages/support-tickets.php">Support Tickets</a> (numbers not on a parent's record: <a href="../messages/whatsapp-replies.php">WhatsApp replies</a>). Your ticket reply goes back on WhatsApp if it is within 24 hours of their last message. Parents can reply STOP to turn school WhatsApp messages off and START to turn them on again.</p>
          </div>
        </div>
        <div class="card shadow mb-4" id="bounces">
          <div class="card-header d-flex justify-content-between align-items-center"><strong>Emails that come back</strong> <?= $ok(bounce_configured()) ?></div>
          <div class="card-body small">
            <p class="mb-2">Each email a message sends is listed in its delivery report under <a href="../messages/sent.php">Sent messages</a>. "Accepted" means the school's mail server took it. When an address doesn't exist, a "delivery failed" notice comes back to the school mailbox later; the system can read the mailbox and mark those emails failed.</p>
            <?php if (bounce_configured()): $bc = bounce_config(); ?>
              <p class="mb-2">Reading <strong><?= $h($bc['host']) ?></strong> (port <?= (int) $bc['port'] ?>) about twice an hour with the timer set below. Only bounce notices are marked as read; other email is left alone.</p>
              <form method="post" class="mb-0">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="bounces">
                <button class="btn btn-sm btn-outline-primary"><span class="fe fe-inbox mr-1"></span>Check for bounced emails now</button>
              </form>
            <?php else: ?>
              <p class="mb-0">To turn it on, your website technician adds to <code>.env</code>: <code>BOUNCE_IMAP_HOST</code> (your mail server, often the same as <code>SMTP_HOST</code>), and <code>BOUNCE_IMAP_SECURE=ssl</code> with port 993. It logs in with the SMTP mailbox unless you set <code>BOUNCE_IMAP_USER</code> and <code>BOUNCE_IMAP_PASSWORD</code>.</p>
            <?php endif; ?>
          </div>
        </div>
        <div class="card shadow mb-4">
          <div class="card-header"><strong>Scheduled messages and SMS cost estimates</strong></div>
          <div class="card-body small">
            <p class="mb-2">For messages set to "Send later" to go out on time, your website technician adds this line to the timer of the server (cPanel: <em>Cron Jobs</em>), every 5 minutes:</p>
            <p><code><?= $h('*/5 * * * * php ' . realpath(__DIR__ . '/../../cron/send-scheduled-messages.php') . ' >/dev/null 2>&1') ?></code></p>
            <p class="text-muted">Without it, such a message goes out when someone next opens a page in Messages.</p>
            <p class="mb-0">SMS cost estimates use ₦<?= $h(number_format(sms_page_price(), 2)) ?> per SMS page. If your price is different, your website technician can change it (<code>SMS_PAGE_PRICE</code> in <code>.env</code>). Before a send, the system checks the SMS balance and warns if it looks too low.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
