<?php
// Messages > compose a message to parents, teachers, staff or students.
// Every "send message" button in Messages ends up here; sends through send-message.php.
// ?to=parents|teachers|staff|students  ?ids=1,2  pre-selects people (from the contacts lists).
// ?tpl=ID starts from a template; ?schedule=ID edits a message waiting to be sent.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/message-preview.php';
require_once __DIR__ . '/../../includes/keep-message.php';
$smsOn = sms_configured();
$waOn = wa_configured();
msg_ensure($pdo);

// Editing a scheduled message
$sched = null;
$schedFiles = [];
if (!empty($_GET['schedule'])) {
    $st = $pdo->prepare("SELECT * FROM message_schedule WHERE id = ? AND status = 'pending'");
    $st->execute([(int) $_GET['schedule']]);
    $sched = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($sched) {
        $sched['p'] = (array) json_decode((string) $sched['payload'], true);
        $_GET['to'] = $sched['audience'];
        $st = $pdo->prepare('SELECT id, file_name, size FROM message_files WHERE schedule_id = ? AND log_id IS NULL ORDER BY id');
        $st->execute([$sched['id']]);
        $schedFiles = $st->fetchAll(PDO::FETCH_ASSOC);
    }
}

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

// Starting text: a scheduled message being edited, a template (?tpl=), or an older template cookie
$prefSubject = $prefContent = '';
if ($sched) {
    $prefSubject = (string) ($sched['p']['subject'] ?? '');
    $prefContent = (string) ($sched['p']['body'] ?? '');
} elseif (!empty($_GET['tpl'])) {
    $st = $pdo->prepare('SELECT title, body FROM message_templates WHERE id = ?');
    $st->execute([(int) $_GET['tpl']]);
    if ($t = $st->fetch(PDO::FETCH_ASSOC)) {
        $prefSubject = (string) $t['title'];
        $prefContent = (string) $t['body'];
    }
} else {
    $prefSubject = trim((string) ($_COOKIE['subject'] ?? ''));
    $prefContent = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", (string) ($_COOKIE['content'] ?? ''))));
}

$preIds = $sched ? array_map('intval', (array) ($sched['p']['ids'] ?? [])) : array_values(array_filter(array_map('intval', explode(',', (string) ($_GET['ids'] ?? '')))));
// A scheduled class message (from Message a class) keeps its classes; parents are worked out when it is sent
// A ready-made text about one child starts with nobody chosen: it must never go to everyone by itself
$aboutOne = !$sched && !$preIds && $prefSubject . $prefContent !== '' && msg_about_one($audience, $prefSubject . "\n" . $prefContent);
$schedClasses = $sched && $audience === 'parents' ? array_map('intval', (array) ($sched['p']['class_ids'] ?? [])) : [];
$chosen = $preIds || $schedClasses || $aboutOne;
$fields = msg_fields($audience);
$preChannels = $sched ? (array) ($sched['p']['channels'] ?? []) : ['email'];
$preStyle = $sched ? (string) ($sched['p']['sms_style'] ?? 'short') : 'short';

$people = [];
$loadError = '';
try {
    $people = message_recipients($pdo, $audience);
} catch (PDOException $e) {
    error_log('compose.php: ' . $e->getMessage());
    $loadError = 'Could not load the ' . strtolower($aud['label']) . '.';
}

// Staff and teachers can be picked by department or designation (used by HR).
$departments = $designations = [];
if (in_array($audience, ['teachers', 'staff'], true)) {
    try {
        $departments = $pdo->query('SELECT id, department AS name FROM departments ORDER BY department')->fetchAll(PDO::FETCH_ASSOC);
        $designations = $pdo->query('SELECT id, designation AS name FROM designations ORDER BY designation')->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('compose.php groups: ' . $e->getMessage());
    }
}

// Parents and students can be picked by class
$classes = $classOf = [];
if (in_array($audience, ['parents', 'students'], true)) {
    try {
        $classes = msg_classes($pdo, null);
        $sql = $audience === 'parents'
            ? 'SELECT ps.parent_id AS id, GROUP_CONCAT(DISTINCT st.class_id) AS c FROM parent_student ps JOIN students st ON st.id = ps.student_id
               WHERE ps.status = 1 AND st.status = 1 GROUP BY ps.parent_id'
            : 'SELECT id, class_id AS c FROM students WHERE status = 1';
        foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $classOf[(int) $r['id']] = ',' . $r['c'] . ',';
        }
    } catch (PDOException $e) {
        error_log('compose.php classes: ' . $e->getMessage());
    }
}
// Parents with more than one child: which child the message is about (the class they were added through, or a chosen child)
$children = [];
$aboutNow = [];
if ($audience === 'parents') {
    try {
        $children = array_filter(msg_parents_children($pdo, null), static fn($c) => count($c) > 1);
    } catch (PDOException $e) {
        error_log('compose.php children: ' . $e->getMessage());
    }
    foreach (['child_classes' => 'c', 'child_ids' => 's'] as $k => $short) {
        foreach ($sched ? (array) ($sched['p'][$k] ?? []) : [] as $pid => $list) {
            $aboutNow[(int) $pid][$short] = array_map('intval', (array) $list);
        }
    }
}
$withPhone = count(array_filter($people, fn($p) => chan_phone((string) ($p['phone'] ?? '')) !== ''));

$pageTitle  = 'Message ' . $aud['label'];
$activePage = 'compose';
$extraHead  = '<link rel="stylesheet" href="../css/select2.css">'
    . '<style>.select2-container--bootstrap4 .select2-selection--multiple .select2-selection__rendered .select2-search .select2-search__field { background: transparent; color: inherit; }</style>';
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-10">
        <div class="phead">
          <h1 class="page-title">Message <?= $h(strtolower($aud['label'])) ?></h1>
          <div class="chips mb-0" role="group" aria-label="Who to message">
            <?php foreach (MESSAGE_AUDIENCES as $key => $a): ?>
              <a href="compose.php?to=<?= $key ?>" class="chip"<?= $key === $audience ? ' aria-current="page"' : '' ?>><?= $h($a['label']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if (!empty($_GET['schedule']) && !$sched): ?>
          <div class="alert alert-warning">That scheduled message has already been sent or cancelled.</div>
        <?php elseif ($sched): ?>
          <div class="alert alert-info">You are changing a message scheduled for <strong><?= $h(date('D j M Y, g:ia', strtotime($sched['run_at']))) ?></strong>. <a href="sent.php#scheduled">Back to scheduled messages</a></div>
        <?php endif; ?>
        <div id="result" class="alert d-none" role="alert"></div>
        <?php if ($loadError): ?>
          <div class="alert alert-danger"><?= $h($loadError) ?></div>
        <?php endif; ?>

        <form id="composeForm" class="card shadow mb-4" data-school="<?= $h(($SCH['name'] ?? '') ?: 'School') ?>" data-read-at="<?= $h(msg_read_at($audience, $SCH)) ?>" data-price="<?= $h(sms_page_price()) ?>" data-phones-all="<?= (int) $withPhone ?>" data-all="<?= count($people) ?>" data-group="<?= $h(strtolower(count($people) === 1 ? $aud['singular'] : $aud['label'])) ?>" data-portal="<?= ['parents' => 'in the parent portal', 'teachers' => 'in the staff portal', 'staff' => 'in the staff portal'][$audience] ?? '' ?>" enctype="multipart/form-data">
          <div class="card-body">
            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
            <input type="hidden" name="audience" value="<?= $h($audience) ?>">
            <input type="hidden" name="force" id="force" value="0">
            <?php if ($sched): ?><input type="hidden" name="schedule_id" value="<?= (int) $sched['id'] ?>"><?php endif; ?>

            <div class="form-group">
              <label>Send to</label>
              <div>
                <div class="custom-control custom-radio custom-control-inline">
                  <input type="radio" id="whomAll" name="whom" value="all" class="custom-control-input"<?= $chosen ? '' : ' checked' ?>>
                  <label class="custom-control-label" for="whomAll">All active <?= $h(strtolower($aud['label'])) ?> (<?= count($people) ?>)</label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                  <input type="radio" id="whomSome" name="whom" value="selected" class="custom-control-input"<?= $chosen ? ' checked' : '' ?>>
                  <label class="custom-control-label" for="whomSome">Selected <?= $h(strtolower($aud['label'])) ?> only</label>
                </div>
              </div>
            </div>

            <div class="form-group<?= $chosen ? '' : ' d-none' ?>" id="recipientsGroup">
              <?php if ($aboutOne): ?>
                <p class="small text-muted mb-2" id="aboutOne">This text is about one <?= $audience === 'students' ? 'student' : 'child' ?>, so nobody is chosen yet. Choose who gets it.</p>
              <?php endif; ?>
              <?php if ($schedClasses): ?>
                <div class="alert alert-light border py-2 mb-2" id="schedClasses">
                  Parents of: <strong><?= $h(implode(', ', array_map(fn($c) => $classes[$c] ?? ('class #' . $c), $schedClasses))) ?></strong>
                  <small class="text-muted d-block">Worked out when it is sent, so new pupils' parents are included. Add more people below if needed.</small>
                  <?php foreach ($schedClasses as $c): ?><input type="hidden" name="class_ids[]" value="<?= (int) $c ?>"><?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if ($departments || $designations): ?>
                <div class="form-row mb-2">
                  <?php if ($departments): ?>
                    <div class="col-sm-6 mb-2 mb-sm-0">
                      <select class="custom-select custom-select-sm js-pick" data-field="dept" aria-label="Add a whole department">
                        <option value="">+ Add everyone in a department…</option>
                        <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= $h($d['name']) ?></option><?php endforeach; ?>
                      </select>
                    </div>
                  <?php endif; ?>
                  <?php if ($designations): ?>
                    <div class="col-sm-6">
                      <select class="custom-select custom-select-sm js-pick" data-field="desig" aria-label="Add everyone with a designation">
                        <option value="">+ Add everyone with a designation…</option>
                        <?php foreach ($designations as $d): ?><option value="<?= (int) $d['id'] ?>"><?= $h($d['name']) ?></option><?php endforeach; ?>
                      </select>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
              <?php if ($classes): ?>
                <div class="mb-2">
                  <select class="custom-select custom-select-sm js-pick" data-field="cls" aria-label="Add a whole class">
                    <option value="">+ Add <?= $audience === 'parents' ? 'parents of' : 'everyone in' ?> a class…</option>
                    <?php foreach ($classes as $cid => $cname): ?><option value="<?= (int) $cid ?>"><?= $h($cname) ?></option><?php endforeach; ?>
                  </select>
                </div>
              <?php endif; ?>
              <label for="recipients">Recipients <small class="text-muted" id="recipientCount"></small> <a href="#" class="small ml-2" id="clearRecipients">Clear</a></label>
              <select id="recipients" name="recipients[]" class="form-control" multiple style="width:100%">
                <?php foreach ($people as $p): ?>
                  <option value="<?= (int) $p['id'] ?>"<?= in_array((int) $p['id'], $preIds, true) ? ' selected' : '' ?> data-dept="<?= (int) ($p['department_id'] ?? 0) ?>" data-desig="<?= (int) ($p['designation_id'] ?? 0) ?>" data-cls="<?= $h($classOf[(int) $p['id']] ?? '') ?>" data-phone="<?= chan_phone((string) ($p['phone'] ?? '')) !== '' ? 1 : 0 ?>"><?= $h($p['name']) ?><?= $p['email'] ? ' — ' . $h($p['email']) : '' ?></option>
                <?php endforeach; ?>
              </select>
              <?php if ($audience === 'parents'): ?>
                <input type="hidden" name="about" id="about" value="" data-keep-too>
                <details id="aboutBox" class="mt-3 d-none" data-children="<?= $h(json_encode((object) $children)) ?>" data-now="<?= $h(json_encode((object) $aboutNow)) ?>">
                  <summary class="py-2"><strong>Which child is it about?</strong> <small class="text-muted" id="aboutSay"></small></summary>
                  <small class="text-muted d-block mb-2">This decides the names for {child} and {class}.</small>
                  <div id="aboutRows"></div>
                </details>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="subject">Subject</label>
              <input type="text" id="subject" name="subject" class="form-control" maxlength="255" required value="<?= $h($prefSubject) ?>">
            </div>
            <div class="form-group">
              <label for="content">Message</label>
              <textarea id="content" name="content" data-keep="<?= $h(http_build_query($_GET)) ?>" class="form-control" rows="8" required><?= $h($prefContent) ?></textarea>
              <div class="mt-1 small" id="fieldButtons">
                <span class="text-muted mr-1">Insert for each person:</span>
                <?php foreach ($fields as $fk => $fl): ?>
                  <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 mb-1 js-field" data-field="{<?= $h($fk) ?>}" title="Replaced with each person's <?= $h(strtolower($fl)) ?>"><?= $h($fl) ?></button>
                <?php endforeach; ?>
              </div>
              <small class="text-muted d-block">Words in braces, like {first_name}, are filled in for each person. Choose a ready-made message from <a href="templates.php?to=<?= $h($audience) ?>">Templates</a>.</small>
            </div>

            <div class="form-group">
              <label>Channels</label>
              <div>
                <?php if (in_array($audience, ['teachers', 'staff'], true)): ?>
                  <span class="badge badge-light mr-2 text-wrap text-left">Always delivered to the staff portal inbox</span>
                <?php elseif ($audience === 'parents'): ?>
                  <span class="badge badge-light mr-2 text-wrap text-left">Always saved in the parent portal under Messages</span>
                <?php endif; ?>
                <div class="custom-control custom-checkbox custom-control-inline">
                  <input type="checkbox" class="custom-control-input" id="chEmail" name="channels[]" value="email"<?= in_array('email', $preChannels, true) ? ' checked' : '' ?>>
                  <label class="custom-control-label" for="chEmail">Email</label>
                </div>
                <div class="custom-control custom-checkbox custom-control-inline">
                  <input type="checkbox" class="custom-control-input" id="chWhatsapp" name="channels[]" value="whatsapp"<?= $waOn ? (in_array('whatsapp', $preChannels, true) ? ' checked' : '') : ' disabled' ?>>
                  <label class="custom-control-label" for="chWhatsapp">WhatsApp</label>
                </div>
                <div class="custom-control custom-checkbox custom-control-inline">
                  <input type="checkbox" class="custom-control-input" id="chSms" name="channels[]" value="sms"<?= $smsOn ? (in_array('sms', $preChannels, true) ? ' checked' : '') : ' disabled' ?>>
                  <label class="custom-control-label" for="chSms">SMS</label>
                </div>
                <?php if (!$smsOn || !$waOn): ?>
                  <small class="d-block text-muted mt-1"><?= !$smsOn && !$waOn ? 'WhatsApp and SMS are' : (!$smsOn ? 'SMS is' : 'WhatsApp is') ?> not set up yet. <?php if (!empty($is_owner)): ?>See <a href="../settings/messaging.php">Settings &gt; SMS &amp; WhatsApp</a>.<?php else: ?>Ask the main super admin to set it up.<?php endif; ?></small>
                <?php endif; ?>
                <?php if ($waOn): ?>
                  <small class="d-block text-muted mt-1 d-none" id="waNote">WhatsApp sends your approved message template with the subject and text filled in.</small>
                <?php endif; ?>
                <?php if ($audience === 'parents'): ?>
                  <small class="d-block text-muted mt-1">Parents who turned a channel off in their portal are skipped for that channel.</small>
                <?php endif; ?>
              </div>
            </div>
            <?php if ($smsOn): ?>
            <div class="form-group d-none" id="smsOptions">
              <label>SMS text</label>
              <?php if ($audience !== 'students'): ?>
              <div class="custom-control custom-radio">
                <input type="radio" id="smsShort" name="sms_style" value="short" class="custom-control-input"<?= $preStyle !== 'full' ? ' checked' : '' ?>>
                <label class="custom-control-label" for="smsShort">Short notice: subject and where to read the full message (cheapest)</label>
              </div>
              <?php endif; ?>
              <div class="custom-control custom-radio">
                <input type="radio" id="smsFull" name="sms_style" value="full" class="custom-control-input"<?= $audience === 'students' || $preStyle === 'full' ? ' checked' : '' ?>>
                <label class="custom-control-label" for="smsFull">Full message</label>
              </div>
              <small class="d-block text-muted mt-1" id="smsPages"></small>
              <small class="d-block mt-1 font-weight-bold" id="smsCost"></small>
            </div>
            <?php endif; ?>

            <div class="form-group">
              <label for="attachments">Attachments <small class="text-muted">(optional: up to 3 files, 5 MB each; PDF, Word, Excel, JPG or PNG)</small></label>
              <?php foreach ($schedFiles as $f): ?>
                <div class="custom-control custom-checkbox">
                  <input type="checkbox" class="custom-control-input" id="keep<?= (int) $f['id'] ?>" name="keep_attachments[]" value="<?= (int) $f['id'] ?>" checked>
                  <label class="custom-control-label" for="keep<?= (int) $f['id'] ?>">Keep <?= $h($f['file_name']) ?></label>
                </div>
              <?php endforeach; ?>
              <input type="file" class="form-control-file" id="attachments" name="attachments[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
              <small class="text-muted">Files go with the email and are in the portal inbox. SMS and WhatsApp carry the text only.</small>
            </div>

            <div class="form-group mb-0">
              <label>When</label>
              <div>
                <div class="custom-control custom-radio custom-control-inline">
                  <input type="radio" id="timeNow" name="timing" value="now" class="custom-control-input"<?= $sched ? '' : ' checked' ?>>
                  <label class="custom-control-label" for="timeNow">Send now</label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                  <input type="radio" id="timeLater" name="timing" value="later" class="custom-control-input"<?= $sched ? ' checked' : '' ?>>
                  <label class="custom-control-label" for="timeLater">Send later</label>
                </div>
              </div>
              <div id="laterGroup" class="mt-2<?= $sched ? '' : ' d-none' ?>" style="max-width:280px">
                <input type="datetime-local" class="form-control" name="send_at" id="sendAt" aria-label="Date and time to send" value="<?= $sched ? $h(date('Y-m-d\TH:i', strtotime($sched['run_at']))) : '' ?>">
                <select class="custom-select mt-2" name="repeat_every" id="repeatEvery" aria-label="Repeat">
                  <?php foreach (MSG_REPEATS as $rk => $rl): ?><option value="<?= $h($rk) ?>"<?= (string) ($sched['repeat_every'] ?? '') === $rk ? ' selected' : '' ?>><?= $h($rl) ?></option><?php endforeach; ?>
                </select>
                <div id="untilGroup" class="mt-2<?= empty($sched['repeat_every']) ? ' d-none' : '' ?>">
                  <label for="repeatUntil" class="small mb-0">Until (optional)</label>
                  <input type="date" class="form-control" name="repeat_until" id="repeatUntil" value="<?= $h((string) ($sched['repeat_until'] ?? '')) ?>">
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer text-right">
            <?= msg_preview_button('composeForm', $aud['singular'], 'btn btn-outline-secondary mr-2 my-1') ?>
            <button type="submit" class="btn btn-primary" id="sendBtn"><span class="fe fe-send mr-1"></span> <span id="sendLabel"><?= $sched ? 'Save changes' : 'Send' ?></span></button>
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
  // Which child: {parent id: {c: [classes added through], s: [the chosen child]}}
  var $box = $('#aboutBox'), kids = $box.data('children') || {}, about = $box.data('now') || {};
  function aboutShow() {
    if (!$box.length) return;
    var vals = $sel.val() || [], many = [], $rows = $('#aboutRows').empty();
    Object.keys(about).forEach(function (p) { if (vals.indexOf(p) < 0) delete about[p]; });
    if (/\{(child|class)\}/.test($('#subject').val() + ' ' + $('#content').val())) { many = vals.filter(function (p) { return kids[p]; }); }
    many.slice(0, 12).forEach(function (p) {
      var a = about[p] || {}, name = $sel.find('option[value="' + p + '"]').text().split(' \u2014 ')[0];
      var $s = $('<select class="custom-select">').attr('id', 'about' + p).append($('<option value="all">').text('All: ' + kids[p].map(function (k) { return k[1]; }).join(', ')));
      var inClass = kids[p].filter(function (k) { return (a.c || []).indexOf(k[2]) >= 0; });
      if (inClass.length && inClass.length < kids[p].length) $s.append($('<option value="c">').text('In the class you added: ' + inClass.map(function (k) { return k[1]; }).join(', ')));
      kids[p].forEach(function (k) { $s.append($('<option>').val('s' + k[0]).text(k[1] + (k[3] ? ', ' + k[3] : ''))); });
      $s.val(a.s && a.s.length === 1 ? 's' + a.s[0] : (a.s && a.s.length ? 'all' : ((a.c || []).length && inClass.length && inClass.length < kids[p].length ? 'c' : 'all')));
      $s.on('change', function () {
        var v = this.value, x = about[p] = about[p] || {};
        if (v === 'c') { delete x.s; } else { x.s = v === 'all' ? kids[p].map(function (k) { return k[0]; }) : [Number(v.slice(1))]; }
        aboutKeep();
      });
      $rows.append($('<div class="form-group mb-2">').append($('<label class="mb-1">').attr('for', 'about' + p).text(name), $s));
    });
    if (many.length > 12) $rows.append($('<small class="text-muted d-block">').text('And ' + (many.length - 12) + ' more. A parent you added through a class is told about their child in that class, any other parent about all their children.'));
    $('#aboutSay').text(many.length + (many.length === 1 ? ' parent has' : ' parents have') + ' more than one child.');
    if ($box.hasClass('d-none')) $box.prop('open', many.length < 4); // a whole class: folded, the choice is made already
    $box.toggleClass('d-none', !many.length);
    aboutKeep();
  }
  function aboutKeep() { $('#about').val(JSON.stringify(about)); }
  $('#about').on('change', function () { // a kept message comes back: the choice of child too
    try { about = JSON.parse(this.value || '{}') || {}; } catch (e) { about = {}; }
    aboutShow();
  });
  $sel.on('change', aboutShow); $('#subject, #content').on('input change', aboutShow); $(aboutShow);
  function count() { $('#recipientCount').text(($sel.val() || []).length + ' selected'); }
  $sel.on('change', count); count();
  // Add everyone in the chosen department / designation to the recipients.
  $('.js-pick').on('change', function () {
    var field = $(this).data('field'), id = this.value;
    if (!id) return;
    var vals = $sel.val() || [], added = 0;
    $sel.find('option').each(function () {
      var v = String($(this).data(field));
      var hit = field === 'cls' ? v.indexOf(',' + id + ',') >= 0 : v === id;
      if (hit && field === 'cls' && $box.length) { // the message is about their child in this class
        var x = about[this.value] = about[this.value] || {};
        x.c = (x.c || []).concat(Number(id)); delete x.s;
      }
      if (hit && vals.indexOf(this.value) < 0) { vals.push(this.value); added++; }
    });
    $sel.val(vals).trigger('change');
    var name = $(this).find('option:selected').text();
    $('#recipientCount').text((vals.length) + ' selected (' + added + ' added from ' + name + ')');
    this.value = '';
  });
  $('#clearRecipients').on('click', function (e) { e.preventDefault(); $sel.val([]).trigger('change'); });
  // SMS: show the text options and how many pages (160 characters each) one SMS will use.
  var $f = $('#composeForm');
  function smsText() {
    var plain = function (t) { return t.replace(/[\u2018\u2019]/g, "'").replace(/[\u201C\u201D]/g, '"').replace(/[\u2013\u2014]/g, '-').replace(/\u2026/g, '...').replace(/\u00A0/g, ' '); };
    var subj = plain($('#subject').val().replace(/\s+/g, ' ').trim()), school = plain(String($f.data('school')));
    if ($('#smsFull').is(':checked')) return (school + ': ' + subj + '\n' + plain($('#content').val().trim())).slice(0, 1530);
    return (school + ': ' + subj + '. Read it in ' + $f.data('readAt')).slice(0, 300);
  }
  function smsInfo() {
    var on = $('#chSms').is(':checked');
    $('#smsOptions').toggleClass('d-none', !on);
    $('#waNote').toggleClass('d-none', !$('#chWhatsapp').is(':checked'));
    if (!on) return;
    var t = smsText(), uni = /[^\x00-\x7F]/.test(t), n = t.length + (uni ? 0 : (t.match(/[\[\]{}~^|\\]/g) || []).length); // these take the room of two, as in sms_pages()
    var pages = uni ? (n <= 70 ? 1 : Math.ceil(n / 67)) : (n <= 160 ? 1 : Math.ceil(n / 153));
    $('#smsPages').text(n + ' characters = ' + pages + ' SMS page' + (pages === 1 ? '' : 's') + ' per person' + (uni ? ' (special characters use more pages)' : '') + '.');
    // Estimated cost: pages x people with a valid phone number x price per page
    var phones = 0;
    if ($('#whomAll').is(':checked')) { phones = Number($f.data('phonesAll')) || 0; }
    else { (($sel.val()) || []).forEach(function (v) { if (String($sel.find('option[value="' + v + '"]').data('phone')) === '1') phones++; }); }
    var cost = phones * pages * (Number($f.data('price')) || 0);
    $('#smsCost').text('About \u20A6' + cost.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' for ' + phones + ' phone number' + (phones === 1 ? '' : 's') + ' (before any parent opt-outs).');
  }
  $sel.on('change', smsInfo);
  $('input[name=whom]').on('change', smsInfo);
  $('input[name=timing]').on('change', function () {
    var later = $('#timeLater').is(':checked');
    $('#laterGroup').toggleClass('d-none', !later);
    if (!$('input[name=schedule_id]').length) $('#sendLabel').text(later ? 'Schedule' : 'Send');
  });
  $('#chSms, #chWhatsapp, input[name=sms_style]').on('change', smsInfo);
  $('#subject, #content').on('input', smsInfo);
  smsInfo();
  $('input[name=whom]').on('change', function () {
    $('#recipientsGroup').toggleClass('d-none', this.value !== 'selected');
  });
  // Insert a personal field where the cursor is (subject or message, whichever was last used)
  var $last = $('#content');
  $('#subject, #content').on('focus', function () { $last = $(this); });
  $('.js-field').on('click', function () {
    var el = $last[0], f = $(this).data('field'), a = el.selectionStart || 0, b = el.selectionEnd || 0;
    el.value = el.value.slice(0, a) + f + el.value.slice(b);
    el.focus(); el.selectionStart = el.selectionEnd = a + f.length;
    $(el).trigger('input');
  });
  $('#repeatEvery').on('change', function () { $('#untilGroup').toggleClass('d-none', !this.value); });
  var busy = false, sentText = '';
  function what() { return JSON.stringify([$('#subject').val(), $('#content').val(), $('input[name=whom]:checked').val(), $sel.val(), $('#about').val()]); }
  $('#composeForm').on('submit', function (e) {
    e.preventDefault();
    if (busy) return; // one press sends once
    var form = this, later = $('#timeLater').is(':checked');
    if (!$('#whomAll').is(':checked') && !($sel.val() || []).length && !$('#schedClasses').length) {
      $('#result').removeClass('d-none alert-info alert-success alert-warning').addClass('alert-danger').text('Choose who gets the message.');
      window.scrollTo(0, 0);
      return;
    }
    // Template blanks like [Date] or [Time] left in the text
    if ($('#force').val() !== '1') {
      var blanks = ($('#subject').val() + ' ' + $('#content').val()).match(/\[[A-Za-z][^\]\n]{0,40}\]/g);
      if (blanks && !window.confirm('The message still has blanks to fill in: ' + blanks.filter(function (x, i, a) { return a.indexOf(x) === i; }).join(', ') + '\n\nSend it as it is?')) return;
      if (sentText && sentText === what() && !window.confirm('You have just sent this message. Send it again to the same people?')) return;
      if ($('#whomAll').is(':checked')) {
        var ways = [$f.data('portal'), $('#chEmail').is(':checked') && 'by email', $('#chWhatsapp').is(':checked') && 'on WhatsApp', $('#chSms').is(':checked') && 'by SMS'].filter(Boolean), n = Number($f.data('all'));
        if (!window.confirm((later ? 'Schedule this for' : 'Send to') + ' all ' + n + ' ' + $f.data('group') + '?'
          + (ways.length ? '\n\nThey get it ' + (ways.length > 1 ? ways.slice(0, -1).join(', ') + ' and ' : '') + ways[ways.length - 1] + '.' : ''))) return;
      }
    }
    busy = true;
    var $btn = $('#sendBtn').prop('disabled', true);
    var $res = $('#result').removeClass('d-none alert-success alert-danger alert-warning').addClass('alert-info').text($('#timeLater').is(':checked') ? 'Saving…' : 'Sending…');
    $.ajax({ url: 'send-message.php', method: 'POST', data: new FormData(form), processData: false, contentType: false, dataType: 'json' })
      .done(function (r) {
        if (!r.success && r.code === 'low_balance') {
          $res.removeClass('alert-info').addClass('alert-warning').text(r.message);
          rindaAsk(r.message + '\n\nSend anyway?').then(function (yes) { if (yes) { $('#force').val('1'); $(form).trigger('submit'); } });
          return;
        }
        if (r.success) sentText = what();
        $res.removeClass('alert-info').addClass(r.success ? 'alert-success' : 'alert-danger').text(r.message);
        if (r.success) {
          if (form.rindaKeep) form.rindaKeep.sent();
          document.cookie = 'subject=; path=/; max-age=0';
          document.cookie = 'content=; path=/; max-age=0';
          document.cookie = 'type=; path=/; max-age=0';
          $('#attachments').val('');
          if ($('input[name=schedule_id]').length) { setTimeout(function () { location.href = 'sent.php#scheduled'; }, 1200); }
        }
      })
      .fail(function (x) {
        $res.removeClass('alert-info').addClass('alert-danger').text(x.status === 401 ? 'You are signed out, so nothing was sent. What you wrote is kept on this device. ' : 'Could not send the message. Please try again.');
        if (x.status === 401) $('<a class="alert-link">Sign in and come back here</a>').attr('href', location.href.split('#')[0]).appendTo($res);
      })
      .always(function () {
        busy = false;
        $btn.prop('disabled', false);
        $('#force').val('0');
        window.scrollTo(0, 0);
      });
  });
});
</script>
JS;
$extraScripts = ($extraScripts ?? '') . keep_message();
require_once __DIR__ . '/../includes/foot.php';
