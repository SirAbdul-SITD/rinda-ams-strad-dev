<?php require('../settings.php');
require_once __DIR__ . '/../../includes/parent-record.php';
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
  <title>Parents - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

    .modal-shortcut .con-item {
      transition: transform 0.2s ease, color 0.2s ease;
    }

    .modal-shortcut .con-item:hover {
      transform: scale(1.05);
    }

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }

    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical light">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>

    <?php rinda_ui_menu(); ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <?php if (!empty($_SESSION['parent_flash'])): ?>
          <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
            <?= htmlspecialchars((string) $_SESSION['parent_flash'], ENT_QUOTES, 'UTF-8') . parent_flash_slip((string) $_SESSION['parent_flash']) ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span>&times;</span></button>
          </div>
          <?php unset($_SESSION['parent_flash']); ?>
        <?php endif; ?>
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Parents</h2>
              </div>
              <div class="col-auto">
                <a class="btn btn-outline-success mr-2 mb-2 mb-md-0" href="../export.php?type=parents"><span class="fe fe-download fe-16 mr-2"></span>Export to Excel</a>
                <?php require_once __DIR__ . '/../../includes/parent-requests.php'; $asks = parent_requests_waiting($pdo); if ($asks): ?><a class="btn btn-outline-primary mr-2 mb-2 mb-md-0" href="parent-requests.php"><span class="fe fe-user-plus fe-16 mr-2"></span>Requests (<?= $asks ?>)</a><?php endif; ?>
                <?= parent_slips_button() ?>
                <a href="add_parent.php">
                  <button type="button" class="btn btn-primary mb-2 mb-md-0">
                    <span class="fe fe-plus fe-16 mr-3"></span>Add Parent
                  </button>
                </a>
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
                    <table class="table datatables" id="dataTable-1">
                      <thead>
                        <tr>
                          <th data-orderable="false"><?= parent_tick() ?></th>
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
                        try {
                          $parents = list_page($pdo, [
                            'select' => 'p.*',
                            'from' => 'parents p WHERE ' . $shows[$show][1],
                            'order' => ['p.id DESC'],
                            'num' => 1,
                            'cols' => [2 => list_name('p.firstName', 'p.lastName'), 3 => 'p.occupation', 4 => 'p.email', 5 => 'p.phoneNumber'],
                            'ids' => ['p.id', 'COALESCE(p.status, 1) = 1'], // an inactive parent has no tick box
                          ]);
                        } catch (PDOException $e) {
                          echo 'Error: ' . e($e->getMessage());
                          die();
                        }

                        foreach ($parents as $index => $parent):
                          $pid = $parent['id'] ?? '';
                          $first = trim((string) ($parent['firstName'] ?? ''));
                          $last = trim((string) ($parent['lastName'] ?? ''));
                          $name = trim($first . ' ' . $last);
                          $occupation = (string) ($parent['occupation'] ?? '');
                          $email = (string) ($parent['email'] ?? '');
                          $phone = (string) ($parent['phoneNumber'] ?? '');
                          ?>
                          <tr>
                            <td><?= parent_tick((int) $pid, $name, (int) ($parent['status'] ?? 1) === 1) ?></td>
                            <td><?= $index + 1; ?></td>
                            <td><?= $name !== '' ? e($name) : 'Nil'; ?><?php if ((int) ($parent['status'] ?? 1) !== 1): ?> <span class="badge badge-secondary">Inactive</span><?php endif; ?></td>
                            <td><?= $occupation !== '' ? e($occupation) : 'Nil'; ?></td>
                            <td><?= $email !== '' ? e($email) : 'Nil'; ?></td>
                            <td><?= $phone !== '' ? e($phone) : 'Nil'; ?></td>
                            <td>
                              <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <form action="parent.php" method="post">
                                  <input type="hidden" name="parent_id" value="<?= e((string) $pid) ?>">
                                  <button type="submit" class="dropdown-item">View</button>
                                </form>
                                <a class="dropdown-item" href="edit_parent.php?parent_id=<?= (int) $pid ?>">Edit</a>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table><?= list_page_end() ?>
                  </div>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      <!-- Notifications modal -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>


    </main>

  </div>

  <script src="../js/jquery.min.js"></script>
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
      order: [[1, 'asc']],
      language: { emptyTable: '<?= $show === 'inactive' ? 'No inactive parents.' : 'No parents yet.' ?>' },
      autoWidth: true,
      "lengthMenu": [[16, 32, 64, -1], [16, 32, 64, "All"]]
    });
  </script>
  <?= parent_tick_script() ?>
  <script src="../js/apps.js"></script>
</body>

</html>