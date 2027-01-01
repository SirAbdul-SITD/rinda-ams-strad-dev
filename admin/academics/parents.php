<?php require('../settings.php');
require_once __DIR__ . '/../../includes/admin-permissions.php';
require_once __DIR__ . '/../../includes/parent-record.php';
$canEditParent = admin_can($pdo, 'edit_parents');
$parentFlash = $_SESSION['parent_flash'] ?? null;
unset($_SESSION['parent_flash']);
$shows = ['active' => ['Active', 'COALESCE(status, 1) = 1'], 'inactive' => ['Inactive', 'COALESCE(status, 1) <> 1'], 'all' => ['All', '1 = 1']];
$show = isset($_GET['show']) && is_string($_GET['show']) && isset($shows[$_GET['show']]) ? $_GET['show'] : 'active';
$howMany = $pdo->query('SELECT COALESCE(SUM(COALESCE(status, 1) = 1), 0) AS active, COALESCE(SUM(COALESCE(status, 1) <> 1), 0) AS inactive, COUNT(*) AS `all` FROM parents')->fetch(PDO::FETCH_ASSOC); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Parents - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card {
      border-radius: 8px;
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>






    <main role="main" class="main-content">
      <div class="container-fluid">
        <?php if (!empty($parentFlash)): ?>
          <div class="alert alert-info mt-3"><?= htmlspecialchars((string) $parentFlash, ENT_QUOTES, 'UTF-8') . parent_flash_slip((string) $parentFlash, $canEditParent) ?></div>
        <?php endif; ?>
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Manage Parents</h2>
              </div>
              <div class="col-auto">

                <?php require_once __DIR__ . '/../../includes/parent-requests.php'; $asks = parent_requests_waiting($pdo); if ($asks): ?><a class="btn btn-outline-primary mr-2 mb-2 mb-md-0" href="parent-requests.php"><span class="fe fe-user-plus fe-16 mr-2"></span>Requests (<?= $asks ?>)</a><?php endif; ?>
                <?= $canEditParent ? parent_slips_button() : '' ?>
                <a href="add_parent.php">
                  <button type="button" class="btn btn-primary"><span class="fe fe-plus fe-16 mr-3"></span>Add
                    Parent</button></a>
              </div>
            </div>
            <nav class="chips" aria-label="Which parents to show">
              <?php foreach ($shows as $k => [$label]): ?>
                <a class="chip" href="parents.php<?= $k === 'active' ? '' : '?show=' . $k ?>"<?= $k === $show ? ' aria-current="true"' : '' ?>><?= $label ?> (<?= number_format((int) $howMany[$k]) ?>)</a>
              <?php endforeach; ?>
            </nav>
            <div class="row my-4">
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table datatables" id="dataTable-1">
                      <thead>
                        <tr>
                          <?php if ($canEditParent): ?><th data-orderable="false"><?= parent_tick() ?></th><?php endif; ?>
                          <th>#</th>
                          <th>Parent Name</th>
                          <th>Parent Occupation</th>
                          <th>Email</th>
                          <th>Phone Number</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        require_once __DIR__ . '/../../includes/list-page.php';
                        $n = $canEditParent ? 1 : 0; // the column "#"
                        try {
                          $parents = list_page($pdo, [
                            'select' => 'p.*',
                            'from' => 'parents p WHERE ' . $shows[$show][1],
                            'order' => ['p.id ASC'],
                            'num' => $n,
                            'cols' => [$n + 1 => list_name('p.firstName', 'p.lastName'), $n + 2 => 'p.occupation', $n + 3 => 'p.email', $n + 4 => 'p.phoneNumber'],
                            'ids' => ['p.id', 'COALESCE(p.status, 1) = 1'], // an inactive parent has no tick box
                          ]);
                        } catch (PDOException $e) {
                          // Handle database error
                          error_log($e->getMessage());
                          die();
                        }




                        foreach ($parents as $index => $parent): ?>
                          <tr>
                            <?php if ($canEditParent): ?><td><?= parent_tick((int) $parent['id'], trim($parent['firstName'] . ' ' . $parent['lastName']), (int) ($parent['status'] ?? 1) === 1) ?></td><?php endif; ?>
                            <td>
                              <?= empty($parent['id']) ? 'Nil' : (int) $parent['id'] ?>
                            </td>
                            <td>
                              <?= empty($parent['firstName']) && empty($parent['lastName']) ? 'Nil' : htmlspecialchars((string) ($parent['firstName'] . ' ' . $parent['lastName']), ENT_QUOTES, 'UTF-8') ?>
                              <?php if ((int) ($parent['status'] ?? 1) !== 1): ?> <span class="badge badge-secondary">Inactive</span><?php endif; ?>
                            </td>
                            <td>
                              <?= empty($parent['occupation']) ? 'Nil' : htmlspecialchars((string) $parent['occupation'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= empty($parent['email']) ? 'Nil' : htmlspecialchars((string) $parent['email'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= empty($parent['phoneNumber']) ? 'Nil' : htmlspecialchars((string) $parent['phoneNumber'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                              <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <form action="parent.php" method="post">
                                  <input type="hidden" name="parent_id" value="<?= (int) $parent['id'] ?>">
                                  <button type="submit" class="dropdown-item">View</button>
                                </form>
                                <?php if ($canEditParent): ?>
                                  <a class="dropdown-item" href="edit_parent.php?parent_id=<?= (int) $parent['id'] ?>">Edit</a>
                                <?php endif; ?>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>

                      </tbody>
                    </table><?= list_page_end() ?>
                  </div>
                </div>
              </div> <!-- simple table -->

            </div>
          </div>
        </div>
      </div>

      <!-- Notifications modal -->
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script>
    $('#dataTable-1').DataTable({
      order: [[<?= $canEditParent ? 1 : 0 ?>, 'asc']],
      language: { emptyTable: '<?= $show === 'inactive' ? 'No inactive parents.' : 'No parents yet.' ?>' },
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>
  <?= $canEditParent ? parent_tick_script() : '' ?>
  <script src="../js/apps.js"></script>
</body>

</html>