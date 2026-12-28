<?php
/**
 * The children of one parent (Parents > a parent > Manage children), the same page in super-admin/academics and
 * admin/academics: link-student.php loads settings.php and then this file. Saves through proccess_link.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/student-record.php';
require_once __DIR__ . '/parent-record.php';
require_once __DIR__ . '/ui.php';

$portalDir = dirname((string) $_SERVER['SCRIPT_FILENAME'], 2);
$parent_id = (int) ($_POST['parent_id'] ?? $_GET['parent_id'] ?? 0);
$st = $pdo->prepare("SELECT id, TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) AS name, phoneNumber, email FROM parents WHERE id = ?");
$st->execute([$parent_id]);
$parent = $st->fetch(PDO::FETCH_ASSOC);
if (!$parent) {
  header('Location: parents.php');
  exit;
}
$parentName = $parent['name'] !== '' ? $parent['name'] : 'this parent';
$st = $pdo->prepare("SELECT s.id, s.admission_no, TRIM(CONCAT(s.firstName, ' ', COALESCE(s.lastName, ''))) AS name, s.status, c.class, MAX(ps.relationship_type) AS relationship
    FROM parent_student ps INNER JOIN students s ON s.id = ps.student_id LEFT JOIN classes c ON c.id = s.class_id
    WHERE ps.parent_id = ? AND ps.status = 1 GROUP BY s.id, s.admission_no, s.firstName, s.lastName, s.status, c.class ORDER BY s.firstName, s.lastName");
$st->execute([$parent_id]);
$linked = $st->fetchAll(PDO::FETCH_ASSOC);
$linkedIds = array_flip(array_column($linked, 'id'));
$students = array_filter($pdo->query("SELECT s.id, s.admission_no, TRIM(CONCAT(s.firstName, ' ', COALESCE(s.lastName, ''))) AS name, c.class
    FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.status = 1 ORDER BY s.id")->fetchAll(PDO::FETCH_ASSOC), static fn($s) => !isset($linkedIds[$s['id']]));
$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Children of <?= $h($parentName) ?> | <?= $h($school_name ?: 'Rinda AMS') ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <?php rinda_ui_head(); ?>
</head>

<body class="vertical light">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="phead">
              <div>
                <h1 class="page-title">Children of <?= $h($parentName) ?></h1>
                <p><?= $h(implode(', ', array_filter([(string) $parent['phoneNumber'], (string) $parent['email']]))) ?></p>
              </div>
              <div class="phead-actions">
                <a href="parent.php?parent_id=<?= $parent_id ?>" class="btn btn-outline-primary"><i class="fe fe-arrow-left" aria-hidden="true"></i>Back to <?= $h($parentName) ?></a>
              </div>
            </div>

            <section class="block mb-4">
              <header class="block-head"><h2>Linked now</h2></header>
              <div class="rows">
                <?php if (!$linked): ?>
                  <div><span class="row-main text-muted">No children linked yet. Find the child below and press Link.</span></div>
                <?php endif; ?>
                <?php foreach ($linked as $s): ?>
                  <div class="flex-wrap" data-child="<?= (int) $s['id'] ?>" data-name="<?= $h($s['name']) ?>">
                    <span class="row-main" style="min-width: 13rem"><strong><?= $h($s['name']) ?></strong><small><?= $h(implode(', ', array_filter([$s['class'] ?: 'No class', (string) $s['admission_no'], (int) $s['status'] === 1 ? '' : 'disabled']))) ?></small></span>
                    <select class="form-control form-control-sm w-auto" aria-label="Relationship to <?= $h($s['name']) ?>" data-was="<?= $h($s['relationship']) ?>"><?= student_options(PARENT_RELATIONS, trim((string) $s['relationship']), trim((string) $s['relationship']) === '' ? 'Relationship' : null) ?></select>
                    <button type="button" class="btn btn-sm btn-outline-primary change-link" disabled>Change</button>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>

            <h2 class="h5">Link another child</h2>
            <p class="text-muted"><?= $h($parentName) ?> will see the child's results, fees and messages in the parent portal.</p>
            <div class="card shadow mb-4">
              <div class="card-body">
                <table class="table datatables table-stack no-fold" id="dataTable-1">
                  <thead>
                    <tr>
                      <th>Student</th>
                      <th>Class</th>
                      <th>Admission number</th>
                      <th>Relationship</th>
                      <th>Link</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($students as $s): ?>
                      <tr data-child="<?= (int) $s['id'] ?>" data-name="<?= $h($s['name']) ?>">
                        <td><?= $h($s['name']) ?></td>
                        <td><?= $h($s['class'] ?: 'No class') ?></td>
                        <td><?= $h($s['admission_no']) ?></td>
                        <td><select class="form-control" aria-label="Relationship to <?= $h($s['name']) ?>"><?= student_options(PARENT_RELATIONS, '', 'Choose') ?></select></td>
                        <td><button type="button" class="btn btn-sm btn-primary link-child">Link</button></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Notifications modal -->
      <?php if (is_file($portalDir . '/includes/attention.php')) { require_once $portalDir . '/includes/attention.php'; echo attention_modal_html($pdo ?? null); } ?>

      <div class="modal fade" id="linkModal" tabindex="-1" role="dialog" aria-labelledby="linkTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="linkTitle">Link this child?</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="linkText"></div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-primary" id="linkYes">Link child</button>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script src="../js/jquery.min.js"></script>
  <?php include $portalDir . '/csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/daterangepicker.js"></script>
  <script src="../js/jquery.stickOnScroll.js"></script>
  <script src="../js/jquery.dataTables.min.js"></script>
  <script src="../js/dataTables.bootstrap4.min.js"></script>
  <script>
    $(function () {
      var parentId = <?= $parent_id ?>, parentName = <?= json_encode($parentName, JSON_HEX_TAG | JSON_HEX_AMP) ?>, chosen = null;
      function send(data, button) {
        button.prop('disabled', true);
        $.post('proccess_link.php', $.extend({ parent_id: parentId }, data), null, 'json').done(function (r) {
          rindaToast(r.message, r.success ? 'ok' : 'bad');
          if (r.success) { setTimeout(function () { location.href = 'link-student.php?parent_id=' + parentId; }, 900); } else { button.prop('disabled', false); }
        }).fail(function (x) {
          rindaToast((x.responseJSON && x.responseJSON.message) || 'Nothing was saved. Check your connection and try again.', 'bad');
          button.prop('disabled', false);
        });
      }
      $('#dataTable-1').on('click', '.link-child', function () {
        var row = $(this).closest('[data-child]'), as = row.find('select');
        if (!as.val()) { rindaToast('Choose the relationship first.', 'bad'); as.focus(); return; }
        chosen = { data: { id: row.data('child'), relationship: as.val() }, button: $(this) };
        $('#linkText').text('Link ' + row.attr('data-name') + ' to ' + parentName + ' (' + as.val().toLowerCase() + ')? The parent then sees this child\'s details, results and fees.');
        $('#linkModal').modal('show');
      });
      $('#linkYes').on('click', function () {
        $('#linkModal').modal('hide');
        if (chosen) { send(chosen.data, chosen.button); chosen = null; }
      });
      $('.rows select').on('change', function () {
        $(this).siblings('.change-link').prop('disabled', this.value === this.getAttribute('data-was') || !this.value);
      });
      $('.change-link').on('click', function () {
        send({ id: $(this).closest('[data-child]').data('child'), relationship: $(this).siblings('select').val(), change: 1 }, $(this));
      });
      $('#dataTable-1').DataTable({ autoWidth: true, order: [], lengthMenu: [[16, 32, 64, -1], [16, 32, 64, 'All']], language: { emptyTable: 'Every student is linked to this parent already.' } });
    });
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
