<?php
// The page of one subject: ?s=<subject>, &tab=work (Classwork), &post=<announcement> with its comments, &ask=<item> (a private question).
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/classroom-view.php';
require_once __DIR__ . '/../../includes/student-messages.php';
$num = static fn(string $k): int => is_string($_GET[$k] ?? null) ? (int) $_GET[$k] : 0;
$sid = $num('s');
$subject = cr_student_subjects($pdo, $student)[$sid] ?? null;
if (!$subject) {
    header('Location: ' . (cr_ready($pdo) ? 'classes.php' : 'index.php'));
    exit;
}
$url = 'class.php?s=' . $sid;
$post = $num('post') ? cr_post($pdo, $sid, $num('post')) : null;
$ask = is_string($_GET['ask'] ?? null) ? $_GET['ask'] : '';
if ($num('post') && !$post) {
    student_flash('That announcement is no longer there.', 'info');
    header('Location: ' . $url);
    exit;
}
if ($ask !== '' && !cr_asks($pdo, $student, $subject)) {
    header('Location: ' . $url);
    exit;
}
$items = cr_student_items($pdo, $student, [$sid => $subject])[$sid];
$asked = $ask !== '' ? (array_column($items, null, 'key')[$ask] ?? null) : null;

$draft = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../csrf-check.php';
    require_once __DIR__ . '/../../includes/keep-message.php';
    keep_message_guard();
    $do = (string) (is_string($_POST['do'] ?? null) ? $_POST['do'] : '');
    try {
        if (!csrf_ok()) {
            throw new CrError('Your session expired. Please send it again.');
        }
        if ($do === 'ask' && $ask !== '') {
            $to = cr_ask($pdo, $student, $subject, $asked, $_POST['body'] ?? '', $full_name);
            keep_message_sent();
            student_flash('Sent to ' . $to . '. The answer comes in your Messages.');
            header('Location: ' . $url, true, 303);
            exit;
        }
        if ($post && $do === 'comment') {
            cr_add_comment($pdo, $subject, $post, $_POST['body'] ?? '', cr_short_name($student), $student);
            keep_message_sent();
        } elseif ($post && $do === 'uncomment' && cr_comments_open($pdo, $post)) {
            cr_remove_comment($pdo, (int) $post['id'], is_string($_POST['comment'] ?? null) ? (int) $_POST['comment'] : 0, cr_short_name($student), $user_id);
        }
        header('Location: ' . $url . ($post ? '&post=' . (int) $post['id'] : ''), true, 303);
        exit;
    } catch (CrError $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log('class page: ' . $e->getMessage());
        $error = 'That could not be sent. Please try again.';
    }
    $draft = is_string($_POST['body'] ?? null) && mb_check_encoding($_POST['body'], 'UTF-8') ? mb_substr($_POST['body'], 0, CR_POST_MAX) : '';
}
$tab = !$post && $ask === '' && ($_GET['tab'] ?? '') === 'work' ? 'work' : 'stream';
if ($tab === 'stream' && $ask === '' && !$post) {
    cr_saw($pdo, $user_id, $sid); // before the page starts, so the number on the menu is right
}
if ($post) {
    cr_saw_post($pdo, $user_id, $post);
}
$hidden = '<input type="hidden" name="csrf_token" value="' . sp_h($_SESSION['csrf_token']) . '">';
$askLink = static fn(array $i): string => cr_asks($pdo, $student, $subject) ? '<a href="' . sp_h($url . '&ask=' . $i['key']) . '"><i class="fe fe-help-circle" aria-hidden="true"></i>Ask the teacher</a>' : '';

$pageTitle = $subject['subject'];
$extraHead = cr_css();
require __DIR__ . '/../includes/page-top.php';
?>
<div class="cr">
<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= sp_h($error) ?></div><?php endif; ?>
<?php if ($ask !== ''): [, $who] = cr_asks($pdo, $student, $subject, (int) ($asked['post']['staff_id'] ?? 0)); ?>
  <a class="cr-back" href="<?= sp_h($url) ?>"><i class="fe fe-chevron-left" aria-hidden="true"></i><?= sp_h($subject['subject']) ?></a>
  <header class="phead"><div><h1 class="page-title">Ask <?= sp_h($who) ?></h1><p><?= $asked ? 'About: ' . sp_h($asked['title']) : sp_h($subject['subject']) ?></p></div></header>
  <div class="cr-post"><?= cr_say_html($hidden, 'ask', 'Your question', 'Send', SMSG_MAX, 'ask-' . $sid . '-' . ($asked['key'] ?? ''), $draft, 'Only your teacher and the school office can read it. The answer comes in your Messages.') ?></div>
<?php elseif ($post): $open = cr_comments_open($pdo, $post); ?>
  <a class="cr-back" href="<?= sp_h($url) ?>"><i class="fe fe-chevron-left" aria-hidden="true"></i><?= sp_h($subject['subject']) ?></a>
  <?= cr_post_html($post, 'class-file.php?s=' . $sid . '&id=', array_filter([$askLink(['key' => 'post' . (int) $post['id']])])) ?>
  <?php if ($open): $list = cr_comments($pdo, (int) $post['id']); ?>
    <section class="cr-post"><h2 class="mt-0">Comments</h2>
      <?= $list ? cr_comments_html($list, static fn($c) => (int) $c['student_id'] === $user_id, $hidden) : '<p class="text-muted mb-0">No comments yet.</p>' ?>
      <?= cr_say_html($hidden, 'comment', 'Write a comment', 'Send', CR_COMMENT_MAX, 'post-' . (int) $post['id'], $draft, 'Your teacher and the whole class can see this.') ?>
    </section>
  <?php endif; ?>
<?php else: $next = cr_next_lessons($pdo, $subject['class_id'])[$sid] ?? ''; ?>
  <a class="cr-back" href="classes.php"><i class="fe fe-chevron-left" aria-hidden="true"></i>My classes</a>
  <?= cr_card($subject, cr_teacher_names($subject), $next !== '' ? ['clock', 'Next lesson: ' . $next] : cr_pressing($items)) ?>
  <?= cr_tabs(['stream' => 'Stream', 'work' => 'Classwork'], $tab, $url) ?>
  <?php if ($tab === 'work'): ?>
    <?= cr_classwork_html($pdo, $subject, $items, true, 'Homework, materials, tests and online classes show here when your teacher gives them.') ?>
  <?php else: $all = isset($_GET['all']);
      foreach ($all ? $items : array_slice($items, 0, CR_SHOWN) as $i) {
          if ($i['post']) {
              $p = $i['post'];
              $n = (int) $p['comments'];
              echo cr_post_html($p, 'class-file.php?s=' . $sid . '&id=', array_filter([
                  cr_comments_open($pdo, $p) ? '<a href="' . sp_h($url . '&post=' . (int) $p['id']) . '"><i class="fe fe-message-circle" aria-hidden="true"></i>' . ($n ? $n . ($n === 1 ? ' comment' : ' comments') : 'Comment') . '</a>' : '', $askLink($i)]));
          } else {
              $foot = $i['tone'] !== 'ok' && $i['kind'] !== 'online' ? $askLink($i) : '';
              echo '<div class="cr-post">' . cr_work_html($i) . ($foot !== '' ? '<div class="cr-foot">' . $foot . '</div>' : '') . '</div>';
          }
      }
      echo cr_more_html($items, $all, $url);
      if (!$items): ?><section class="block"><?= ui_empty('Nothing here yet', 'What your teacher gives in ' . $subject['subject'] . ' shows here.', 'message-square') ?></section>
      <?php endif; ?>
      <?php if (!$items && ($link = $askLink(['key' => 'class']))): ?><div class="cr-foot"><?= $link ?></div><?php endif; ?>
  <?php endif; ?>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
