<?php
// Home > Link a child: the parent types a child's name and admission number, and the school accepts or not.
// Never says whether the number exists. The rules are in includes/parent-requests.php.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/parent-requests.php';
require_once __DIR__ . '/../../includes/student-record.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$parentId = (int) $user_id;
$page_title = 'Link a child | ' . ($SCH['name'] ?? 'Rinda');
$may = parent_requests_on($pdo);
$flash = is_array($_SESSION['ask_flash'] ?? null) ? $_SESSION['ask_flash'] : null;
unset($_SESSION['ask_flash']);
$back = static function (string $message, string $kind = 'success'): void {
    $_SESSION['ask_flash'] = [$message, $kind];
    header('Location: link-child.php', true, 303);
    exit;
};
$role = $pdo->prepare('SELECT role FROM parents WHERE id = ?');
$role->execute([$parentId]);
$in = ['name' => '', 'no' => '', 'as' => (string) $role->fetchColumn()];
$error = $field = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $text = static fn($k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    if ($text('do') === 'withdraw') {
        if (!csrf_ok()) {
            $back('You were away for a while. Nothing was changed. Please try again.', 'danger');
        }
        parent_request_withdraw($pdo, $parentId, (int) $text('id')) ? $back('Your request was taken back.') : $back('This request can no longer be taken back: the school has already answered it.', 'danger');
    }
    if (!$may) {
        $back('This is switched off at the moment. Please ask the school office.', 'danger');
    }
    [$in, $error, $field] = parent_request_input($text('child_name'), $text('admission_no'), $text('relationship'));
    if (!csrf_ok()) {
        $error = 'You were away for a while. Nothing was sent. Please press the button again.';
    } elseif ($error === '') {
        [$ok, $message] = parent_request_make($pdo, $parentId, $full_name, $in);
        if ($ok) {
            $back($message);
        }
        $error = $message;
    }
}
$asked = array_filter(parent_requests_of($pdo, $parentId), static fn($r) => $r['status'] !== 'withdrawn');
$states = ['waiting' => ['info', 'Waiting'], 'accepted' => ['success', 'Accepted'], 'declined' => ['secondary', 'Not accepted']];
$bad = static fn(string $k): string => $field === $k ? ' is-invalid" aria-describedby="askError' : '';
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <style>main .form-control, main .btn { min-height: 44px }</style>
  <div class="wrapper">
    <?php rinda_ui_top(['title' => 'Link a child', 'back' => 'dashboard/index.php']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead"><div>
          <h1 class="page-title">Link a child</h1>
          <p>Is your child at the school, but not on your account? Ask the school to link them.</p>
        </div></div>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash[1]) ?>" role="status"><?= $h($flash[0]) ?></div><?php endif; ?>

        <div class="grid-2">
          <?php if (!$may): ?>
            <section class="block"><?= ui_empty('Ask the school office', 'The school links children itself at the moment. Send them a message with the name of your child.', 'users', '<a class="btn btn-primary" href="support.php">Ask the school</a>') ?></section>
          <?php else: ?>
          <form method="post" class="block" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
            <header class="block-head"><h2>Your child</h2></header>
            <div class="block-body">
              <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert" id="askError"><?= $h($error) ?></div><?php endif; ?>
              <div class="form-group"><label for="child_name">Name of your child</label>
                <input class="form-control<?= $bad('child_name') ?>" id="child_name" name="child_name" maxlength="120" autocomplete="off" placeholder="First name and last name" value="<?= $h($in['name']) ?>"></div>
              <div class="form-group"><label for="admission_no">Admission number</label>
                <input class="form-control<?= $bad('admission_no') ?>" id="admission_no" name="admission_no" maxlength="60" autocomplete="off" autocapitalize="characters" value="<?= $h($in['no']) ?>">
                <small class="form-text text-muted">It is on the report card and the ID card. The school office can also tell you.</small></div>
              <div class="form-group"><label for="relationship">You are the</label>
                <select class="form-control<?= $bad('relationship') ?>" id="relationship" name="relationship"><?= student_options(PARENT_RELATIONS, in_array($in['as'], PARENT_RELATIONS, true) ? $in['as'] : '', 'Choose') ?></select></div>
              <button class="btn btn-primary btn-block">Ask the school</button>
              <small class="form-text text-muted">The school checks each request. You see your child here once they have accepted.</small>
            </div>
          </form>
          <?php endif; ?>

          <section class="block">
            <header class="block-head"><h2>Your requests</h2></header>
            <?php if (!$asked): ?><?= ui_empty('No requests yet', 'What you ask for and the answer of the school are shown here.', 'user-plus') ?><?php else: ?>
            <div class="rows">
              <?php foreach ($asked as $r): [$tone, $say] = $states[$r['status']] ?? ['secondary', $r['status']]; ?>
                <div class="flex-wrap"><span class="row-main"><strong><?= $h($r['child_name']) ?></strong><small><?= $h($r['admission_no']) ?></small><small>Asked on <?= date('j M Y', (int) strtotime($r['created_at'])) ?></small>
                  <?php if ($r['status'] === 'declined'): ?><small>If you think this is wrong, ask the school office.</small><?php endif; ?></span>
                  <span class="badge badge-<?= $tone ?>"><?= $h($say) ?></span>
                  <?php if ($r['status'] === 'waiting'): ?>
                    <form method="post" onsubmit="return confirm('Take this request back?')"><input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>"><input type="hidden" name="do" value="withdraw"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-outline-secondary" aria-label="Take back the request for <?= $h($r['child_name']) ?>">Take back</button></form>
                  <?php elseif ($r['status'] === 'accepted'): ?><a class="btn btn-sm btn-outline-primary" href="students.php">My children</a><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </section>
        </div>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
</body>

</html>
