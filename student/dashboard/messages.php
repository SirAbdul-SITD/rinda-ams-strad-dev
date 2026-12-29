<?php
// Messages with my teachers: the list, one conversation (?teacher=), and writing to a teacher who teaches me now.
require __DIR__ . '/../settings.php';
student_need('messages');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/student-messages.php';
require_once __DIR__ . '/../../includes/ui.php';

$teachers = smsg_teachers($pdo, $student);
$talks = smsg_list($pdo, 'student', $user_id);
$open = (int) ($_GET['teacher'] ?? 0);
if ($open && !isset($teachers[$open]) && !isset($talks[$open])) {
    student_flash('You can write only to your own teachers.', 'warning');
    header('Location: messages.php');
    exit;
}

$draft = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../includes/keep-message.php';
    keep_message_guard();
    [$draft, $error] = smsg_clean($_POST['body'] ?? '');
    if (!csrf_ok()) {
        $error = 'Your session expired. Please send it again.';
    } elseif (!isset($teachers[$open])) {
        $error = 'You can write only to your own teachers.';
    } elseif ($error === '' && smsg_too_many($pdo, $user_id)) {
        $error = 'You have sent ' . SMSG_HOURLY . ' messages in the last hour. Please wait a while, then send this one.';
    }
    if ($error === '') {
        try {
            smsg_send($pdo, [$user_id], $open, true, $full_name, $draft);
            keep_message_sent();
            header('Location: messages.php?teacher=' . $open, true, 303);
            exit;
        } catch (Throwable $e) {
            error_log('student message: ' . $e->getMessage());
            $error = 'Your message could not be sent. Please try again.';
        }
    }
}

// Names of teachers who no longer teach this student: from the staff list, or else as on their last message.
$old = array_diff_key($talks, $teachers);
$names = [];
if ($old) {
    $st = $pdo->prepare('SELECT staff_id, sender_name FROM student_messages WHERE student_id = ? AND from_student = 0 ORDER BY id');
    $st->execute([$user_id]);
    $names = $pdo->query("SELECT id, TRIM(CONCAT(first_name, ' ', last_name)) FROM staffs WHERE id IN (" . implode(',', array_keys($old)) . ')')->fetchAll(PDO::FETCH_KEY_PAIR)
        + $st->fetchAll(PDO::FETCH_KEY_PAIR);
}
$nameOf = static fn(int $id): string => $teachers[$id]['name'] ?? ($names[$id] ?? 'A former teacher');

$thread = null;
if ($open) {
    $thread = smsg_thread($pdo, $user_id, $open, isset($_GET['all']));
    smsg_mark_read($pdo, $user_id, $open, true, $thread['rows']); // before the page starts, so the menu and bell are right
}

$pageTitle = 'Messages';
$extraHead = '<meta name="format-detection" content="telephone=no,email=no,address=no">' . smsg_style();
$extraScripts = smsg_script();
require __DIR__ . '/../includes/page-top.php';
$line = static function (int $id, string $sub) use ($talks, $nameOf): string {
    $t = $talks[$id] ?? null;
    return '<a href="messages.php?teacher=' . $id . '">' . ui_avatar($nameOf($id)) . '<span class="row-main"><strong>' . sp_h($nameOf($id)) . '</strong>' . ($sub !== '' ? '<small>' . sp_h($sub) . '</small>' : '')
        . ($t ? '<small>' . sp_h(smsg_short($t['last'], true)) . '</small>' : '') . '</span>' . ($t ? smsg_right($t['last']['created_at'], $t['unread']) : '<span class="text-muted">Write</span>') . '</a>';
};
?>
<div class="phead"><div><h1 class="page-title"><?= $open ? sp_h($nameOf($open)) : 'Messages' ?></h1><p><?= $open ? sp_h($teachers[$open]['what'] ?? 'No longer your teacher') : 'Write to your own teachers about your school work.' ?></p></div>
  <?php if ($open): ?><div class="phead-actions"><a class="btn btn-secondary" href="messages.php">All messages</a></div><?php endif; ?></div>
<div class="alert alert-info" role="note"><i class="fe fe-eye" aria-hidden="true"></i> Your school can read these messages.</div>
<?php if ($open): ?>
  <section class="block">
    <?php
    if ($thread['rows']) {
        echo smsg_thread_html($thread, 'student', 'messages.php?teacher=' . $open . '&all=1');
    } else {
        echo ui_empty('No messages yet', 'Write the first one below.', 'message-circle');
    }
    echo isset($teachers[$open]) ? smsg_form('Your message', $draft, $error)
        : '<p class="smsg-note">' . ($error !== '' ? sp_h($error) . ' ' : '') . 'This teacher no longer teaches you, so you can read these messages but not answer.</p>';
    ?>
  </section>
<?php else: ?>
  <section class="block">
    <header class="block-head"><h2>My teachers</h2></header>
    <?php if ($teachers): ?>
      <div class="rows"><?php
        foreach (array_keys(array_intersect_key($talks, $teachers) + $teachers) as $id) {
            echo $line($id, $teachers[$id]['what']);
        } ?></div>
    <?php else: ?><?= ui_empty('No teachers to show', 'Your teachers show here once the school has set them for your class.', 'users') ?><?php endif; ?>
  </section>
  <?php if ($old): ?>
    <section class="block">
      <header class="block-head"><h2>Earlier teachers</h2></header>
      <div class="rows"><?php foreach (array_keys($old) as $id) {
          echo $line($id, '');
      } ?></div>
    </section>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
