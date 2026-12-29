<?php
// Administration > Notice Board > one notice: who opened it, who did not, and sending it again (includes/notice-reads.php).
declare(strict_types=1);

$pageTitle  = 'Who read this notice';
$activePage = 'notice-board';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/notice-reads.php';
require_once __DIR__ . '/../../includes/activity-log.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$get = static fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$st = $pdo->prepare('SELECT * FROM notices WHERE id = ?');
$st->execute([(int) $get('id')]);
$n = $st->fetch(PDO::FETCH_ASSOC);
if (!$n) {
    $_SESSION['notice_flash'] = 'That notice no longer exists.';
    header('Location: notice-board.php');
    exit;
}
$id = (int) $n['id'];
$groups = array_filter(['parents' => $n['parents'] ? 'Parents' : '', 'staff' => $n['staffs'] ? 'Staff' : '']);
$to = isset($groups[$get('to')]) ? $get('to') : (string) (array_key_first($groups) ?? '');
$show = in_array($get('show'), ['read', 'unread'], true) ? $get('show') : '';
$link = static fn(array $x = []): string => 'notice-readers.php?' . http_build_query(array_filter($x + ['id' => $id, 'to' => $to, 'show' => $show]));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $done = static function (string $type, string $message) use ($link): void {
        $_SESSION['notice_again'] = [$type, $message];
        header('Location: ' . $link(['show' => '']), true, 303);
        exit;
    };
    if (!csrf_ok()) {
        $done('danger', 'You were away for a while. Nothing was sent. Please try again.');
    }
    $whom = $_POST['whom'] ?? '';
    if ($to === '' || !in_array($whom, ['all', 'unread'], true)) {
        $done('danger', 'Choose who gets the notice again.');
    }
    $SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');
    $channels = array_values(array_intersect(['email', 'whatsapp', 'sms'], array_filter((array) ($_POST['ways'] ?? []), 'is_string')));
    [$type, $message] = notice_send_again($pdo, $SCH, $n, $to, $whom, $channels, max(0, (int) ($_POST['seq'] ?? 0)),
        ['type' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) ($full_name ?: 'Admin')]);
    if ($type === 'success' || $type === 'warning') {
        activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Notice sent again', 'administration/notice-readers.php',
            '"' . mb_substr((string) ($n['subject'] ?: $n['title']), 0, 100) . '" to ' . ($whom === 'all' ? 'all ' . ($to === 'staff' ? 'staff' : 'parents') : 'the ' . ($to === 'staff' ? 'staff' : 'parents') . ' who had not read it'));
    }
    $done($type, $message);
}

$flash = $_SESSION['notice_again'] ?? null;
unset($_SESSION['notice_again']);
$people = $to !== '' ? notice_readers($pdo, $n, $to) : [];
$from = $to !== '' ? notice_known_from($pdo, $n, $to) : null;
$known = $from !== null;
$again = $known && strtotime($from) > strtotime((string) $n['date_posted']); // an old notice, followed since it was sent again
$sends = $to !== '' ? notice_sends_of($pdo, $id, $to) : [];
$read = array_filter($people, static fn($p) => $p['read'] !== null);
$one = $to === 'staff' ? 'member of staff' : 'parent';
$many = $to === 'staff' ? 'staff' : 'parents';
$count = static fn(int $c): string => number_format($c) . ' ' . ($c === 1 ? $one : $many);
$over = ($n['end_date'] ?: $n['start_date']) && ($n['end_date'] ?: date('Y-m-d', strtotime($n['start_date'] . ' +7 days'))) < date('Y-m-d');
$children = $to === 'parents' ? msg_parents_children($pdo, null) : [];
$q = mb_substr($get('q'), 0, 80);
$list = array_filter($people, static fn($p) => ($show === '' || ($show === 'read') === ($p['read'] !== null))
    && ($q === '' || mb_stripos($p['name'] . ' ' . implode(' ', array_column($children[(int) $p['id']] ?? [], 1)), $q) !== false));
$per = 50;
$pages = max(1, (int) ceil(count($list) / $per));
$page = min($pages, max(1, (int) $get('page')));
$wayWords = ['email' => 'email', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS'];
$say = static fn(string $ways): string => ($w = array_intersect_key($wayWords, array_flip(explode(',', $ways)))) ? ', ' . implode(' and ', $w) : '';

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <?= dash_header((string) ($n['subject'] ?: $n['title']), 'Posted on ' . date('j M Y', strtotime((string) $n['date_posted'])) . ($n['posted_by'] ? ' by ' . $n['posted_by'] : ''),
        '<a class="btn btn-secondary" href="notice-board.php">Notice Board</a>' . ($to !== '' ? '<button type="button" class="btn btn-primary" data-toggle="modal" data-target="#againModal"><span class="fe fe-send mr-2" aria-hidden="true"></span>Send again</button>' : '')) ?>
    <?php if ($flash): ?><div class="alert alert-<?= $h($flash[0]) ?>" role="status"><?= $h($flash[1]) ?></div><?php endif; ?>
    <details class="fold block"><summary class="px-4"><strong>Read the notice</strong></summary><div class="px-4 pb-3" style="white-space:pre-line;overflow-wrap:anywhere"><?= $h($n['content']) ?></div></details>

    <?php if ($to === ''): ?>
      <section class="block"><?= ui_empty('Not for parents or staff', 'Only notices for parents or staff show who read them.', 'bell') ?></section>
    <?php else: ?>
    <?php if (count($groups) > 1): ?>
      <div class="chips" role="group" aria-label="Group"><?php foreach ($groups as $k => $label): ?><a class="chip" href="<?= $h($link(['to' => $k, 'show' => ''])) ?>"<?= $k === $to ? ' aria-current="true"' : '' ?>><?= $label ?></a><?php endforeach; ?></div>
    <?php endif; ?>
    <div class="stats">
      <?= dash_kpi('Read by', $known ? count($read) . ' of ' . count($people) : 'Not known', $known ? $many . ($again ? '. Who opened it before ' . date('j M Y', strtotime((string) notice_reads_since($pdo))) . ' is not known' : '') : 'It was posted before Rinda kept this', 'eye', 'primary', '', $known && $people ? count($read) / count($people) * 100 : null) ?>
      <?= dash_kpi('Sent', $sends ? (count($sends) === 1 ? 'Once' : count($sends) . ' times') : ($known ? 'Not as a message' : 'Not known'), $sends ? 'Last on ' . date('j M Y, g:ia', strtotime((string) $sends[0]['sent_at'])) : '', 'send', 'info') ?>
    </div>
    <p class="small text-muted">Read means that they opened it: in Messages<?= $to === 'parents' ? ', from the bell or on the School events page' : ' or from the bell' ?>. Reading only the email<?= $to === 'staff' ? ' or the card on the dashboard' : '' ?>, or &ldquo;Mark all as read&rdquo;, does not count.</p>

    <?php if ($sends): ?>
    <section class="block"><header class="block-head"><h2>Sent to <?= $many ?></h2></header><div class="rows">
      <?php foreach ($sends as $s): ?>
        <div><span class="row-ico"><i class="fe fe-send" aria-hidden="true"></i></span><span class="row-main"><strong><?= $h(date('j M Y, g:ia', strtotime((string) $s['sent_at']))) ?></strong>
          <small><?= $h(($s['whom'] === 'unread' ? $count((int) $s['people']) . ' who had not read it' : $count((int) $s['people'])) . '. ' . ($s['whom'] === 'way' ? 'Only by ' . ltrim($say((string) $s['ways']), ', ') : 'In the portal' . $say((string) $s['ways'])) . ($s['sent_by'] !== '' ? '. By ' . $s['sent_by'] : '')) ?></small>
          <?php if ($s['result'] === ''): ?><small class="text-warning">Still being sent, or it stopped halfway. Open the message to see who has it.</small><?php endif; ?></span>
          <?php if ($s['log_id']): ?><a class="btn btn-sm btn-secondary" href="../messages/sent.php?id=<?= (int) $s['log_id'] ?>">Open</a><?php endif; ?></div>
      <?php endforeach; ?>
    </div></section>
    <?php endif; ?>

    <?php if ($known): ?>
    <div class="chips" role="group" aria-label="Show">
      <?php foreach (['' => 'Everyone (' . count($people) . ')', 'unread' => 'Not opened (' . (count($people) - count($read)) . ')', 'read' => 'Opened (' . count($read) . ')'] as $k => $label): ?>
        <a class="chip" href="<?= $h($link(['show' => $k])) ?>"<?= $k === $show ? ' aria-current="true"' : '' ?>><?= $label ?></a><?php endforeach; ?>
    </div>
    <form method="get" class="filters"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="to" value="<?= $h($to) ?>"><input type="hidden" name="show" value="<?= $h($show) ?>">
      <div class="form-group"><label for="q">Find a name</label><input type="search" class="form-control" id="q" name="q" maxlength="80" value="<?= $h($q) ?>"></div><button class="btn btn-secondary">Find</button></form>
    <section class="block">
      <?php if (!$list): ?>
        <?= $q !== '' ? ui_empty('Nobody found', 'Try another name.', 'search') : ($show === 'read' ? ui_empty('Nobody has opened it yet', 'Names show here as soon as somebody opens the notice.', 'eye') : ui_empty($people ? 'Everyone has opened it' : 'Nobody to show', '', 'check')) ?>
      <?php else: ?>
      <div class="rows">
        <?php foreach (array_slice($list, ($page - 1) * $per, $per) as $p): $kids = implode(', ', array_map(static fn($c) => $c[1] . ($c[3] !== '' ? ' (' . $c[3] . ')' : ''), $children[(int) $p['id']] ?? [])); ?>
          <div><?= ui_avatar((string) $p['name']) ?><span class="row-main"><strong><?= $h($p['name']) ?></strong><?php if ($kids !== ''): ?><small><?= $h($kids) ?></small><?php endif; ?><?php if (!$p['portal']): ?><small>Cannot sign in to a portal, so this stays open</small><?php endif; ?></span>
            <?= $p['read'] !== null ? '<span class="badge badge-success">Opened ' . $h(date('j M, g:ia', strtotime($p['read']))) . '</span>' : '<span class="badge badge-secondary">Not opened</span>' ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>
    <?php if ($pages > 1): ?><nav class="d-flex align-items-center justify-content-between mb-4" aria-label="Pages"><?= $page > 1 ? '<a class="btn btn-secondary" href="' . $h($link(['q' => $q, 'page' => $page - 1])) . '">Back</a>' : '<span></span>' ?><span class="text-muted">Page <?= $page ?> of <?= $pages ?></span><?= $page < $pages ? '<a class="btn btn-secondary" href="' . $h($link(['q' => $q, 'page' => $page + 1])) . '">Next</a>' : '<span></span>' ?></nav><?php endif; ?>
    <?php else: ?>
      <section class="block"><?= ui_empty('Not known who read it', 'This notice is older than the list of readers. Send it again and you will see here who opens it from then on.', 'eye') ?></section>
    <?php endif; ?>
    <?php endif; ?>
  </div>

  <?php if ($to !== ''): $left = count($people) - count($read); ?>
  <div class="modal fade" id="againModal" tabindex="-1" role="dialog" aria-labelledby="againTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form class="modal-content" method="post" action="<?= $h($link()) ?>" id="againForm">
        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>"><input type="hidden" name="seq" value="<?= (int) ($sends[0]['seq'] ?? 0) ?>">
        <div class="modal-header"><h2 class="modal-title" id="againTitle">Send this notice again?</h2><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
          <?php if ($over): ?><div class="alert alert-warning">This notice was for <?= $h(date('j M Y', strtotime((string) ($n['end_date'] ?: $n['start_date'])))) ?>, which is over.</div><?php endif; ?>
          <?php if ($known): ?><div class="custom-control custom-radio py-2"><input type="radio" class="custom-control-input" id="whomUnread" name="whom" value="unread"<?= $left ? ' checked' : ' disabled' ?>><label class="custom-control-label" for="whomUnread">Only those who have not opened it (<?= $count($left) ?>)</label></div><?php endif; ?>
          <div class="custom-control custom-radio py-2"><input type="radio" class="custom-control-input" id="whomAll" name="whom" value="all"<?= $known && $left ? '' : ' checked' ?>><label class="custom-control-label" for="whomAll">Everyone (<?= $count(count($people)) ?>)</label></div>
          <?php if (!$known): ?><p class="small text-muted">It is not known who opened this older notice, so it goes to everyone.</p><?php endif; ?>
          <hr><p class="mb-1">It goes into their messages in the portal, with a notice on their phone. Send it also by:</p>
          <?php foreach (['email' => ['Email', true], 'whatsapp' => ['WhatsApp', wa_configured()], 'sms' => ['SMS (a short text; you pay for each one)', sms_configured()]] as $k => [$label, $ready]): ?>
            <div class="custom-control custom-checkbox py-2"><input type="checkbox" class="custom-control-input" id="way_<?= $k ?>" name="ways[]" value="<?= $k ?>"<?= $ready ? '' : ' disabled' ?>><label class="custom-control-label" for="way_<?= $k ?>"><?= $label . ($ready ? '' : ' (not set up yet)') ?></label></div>
          <?php endforeach; ?>
          <?php if ($to === 'parents'): ?><p class="small text-muted mb-0">A parent who turned one of these off does not get it that way.</p><?php endif; ?>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Not now</button><button class="btn btn-primary" id="againSend">Send again</button></div>
      </form>
    </div>
  </div>
  <?php endif; ?>
</main>
<?php
$extraScripts = <<<'HTML'
<script>
(function () {
  var f = document.getElementById('againForm'), b = document.getElementById('againSend');
  if (!f) { return; }
  f.addEventListener('submit', function (e) { if (b.disabled) { e.preventDefault(); return; } b.disabled = true; b.textContent = 'Sending…'; });
  window.addEventListener('pageshow', function () { b.disabled = false; b.textContent = 'Send again'; });
  if (location.hash === '#again') { window.jQuery('#againModal').modal('show'); }
})();
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
