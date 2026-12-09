<?php
// Homework: assignments set for each child's class, with the teacher's marking.
require('../settings.php');
require_once __DIR__ . '/../../includes/assignments.php';
asg_ensure($pdo);
$page_title = 'Homework | ' . ($SCH['name'] ?? 'Rinda');
$h = 'asg_h';
$kids = asg_parent_children($pdo, (int) $user_id);
$show = (string) ($_GET['show'] ?? 'open');
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/sidebar.php'); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-0">Homework</h2>
            <p class="text-muted mb-0">Assignments your children's teachers have set, and how they were marked.</p>
          </div>
          <div class="col-auto mt-2 mt-md-0">
            <div class="btn-group btn-group-sm">
              <a class="btn btn-<?= $show === 'open' ? 'primary' : 'outline-primary' ?>" href="?show=open">Still due</a>
              <a class="btn btn-<?= $show === 'all' ? 'primary' : 'outline-primary' ?>" href="?show=all">All</a>
            </div>
          </div>
        </div>
        <?php if (!$kids): ?>
          <div class="card shadow"><div class="card-body text-muted">No children with a class are linked to your account yet.</div></div>
        <?php endif; ?>
        <?php foreach ($kids as $k):
          $today = date('Y-m-d');
          $items = $show === 'all' ? $k['assignments'] : array_values(array_filter($k['assignments'], fn($a) => !$a['due_date'] || $a['due_date'] >= $today)); ?>
          <div class="card shadow mb-4">
            <div class="card-header"><strong><?= $h($k['firstName'] . ' ' . $k['lastName']) ?></strong> <span class="text-muted">· <?= $h($k['class']) ?></span></div>
            <div class="list-group list-group-flush">
              <?php foreach ($items as $a):
                [$dueText, $dueClass] = asg_due($a['due_date']); ?>
                <div class="list-group-item">
                  <div class="d-flex flex-wrap align-items-start">
                    <span class="fe fe-clipboard fe-24 text-muted mr-3 mt-1"></span>
                    <div class="mr-auto" style="min-width:0;flex:1 1 260px">
                      <strong><?= $h($a['title']) ?></strong>
                      <div class="small text-muted"><?= $h($a['subject']) ?><?= $a['teacher'] ? ' · ' . $h($a['teacher']) : '' ?> · out of <?= (int) $a['max_score'] ?></div>
                      <div class="small mt-1" style="white-space:pre-wrap"><?= $h($a['description']) ?></div>
                      <?php if ($a['my_status'] !== null || $a['my_score'] !== null || $a['my_comment']): ?>
                        <div class="small mt-2 p-2 bg-light rounded">
                          <?= $a['my_status'] ? '<span class="mr-2">' . $h(ASG_STATUSES[$a['my_status']] ?? '') . '</span>' : '' ?>
                          <?= $a['my_score'] !== null ? '<strong>Score: ' . $fmt($a['my_score']) . ' / ' . (int) $a['max_score'] . '</strong>' : '' ?>
                          <?= $a['my_comment'] ? '<div class="text-muted mt-1">Teacher: ' . $h($a['my_comment']) . '</div>' : '' ?>
                        </div>
                      <?php endif; ?>
                    </div>
                    <div class="text-nowrap mt-2 mt-md-0 text-right">
                      <span class="badge badge-<?= $dueClass ?>"><?= $h($dueText) ?></span>
                      <?php if ($a['file_path']): ?>
                        <div class="mt-2"><a class="btn btn-sm btn-outline-primary" href="assignment-file.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener"><span class="fe fe-paperclip mr-1"></span>Attachment</a></div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
              <?php if (!$items): ?><div class="list-group-item text-muted"><?= $show === 'all' ? 'No homework has been set for ' . $h($k['class']) . ' yet.' : 'Nothing due right now.' ?></div><?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
</body>
</html>
