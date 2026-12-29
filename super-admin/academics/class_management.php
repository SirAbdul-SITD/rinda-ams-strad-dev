<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Class Management - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="phead">
              <div>
                <h1 class="page-title">Class Management</h1>
                <p>Change the class of one pupil at a time here.</p>
              </div>
              <div class="phead-actions">
                <a class="btn btn-primary" style="min-height:44px;display:inline-flex;align-items:center" href="class-move.php"><span class="fe fe-users mr-2" aria-hidden="true"></span>Many pupils at once</a>
              </div>
            </div>

            <div class="row my-4">
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <table class="table datatables table-stack" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Admission No.</th>
                          <th>Name</th>
                          <th>Conventional Class</th>
                          <th>Save</th>
                          <th>Islamiyyah Class</th>
                          <th>Save</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {
                          if (isset($_POST['id'])) {
                            $sent_student_id = (int) $_POST['id'];

                            $sql = "SELECT s.*, c.class
                              FROM students s
                              LEFT JOIN classes c ON s.class_id = c.id
                              WHERE s.status = 1 AND s.id = :id";

                            $stmt = $pdo->prepare($sql);
                            $stmt->bindParam(':id', $sent_student_id, PDO::PARAM_INT);
                            $stmt->execute();
                            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                          } else {
                            $sql = "SELECT s.*, c.class
                              FROM students s
                              LEFT JOIN classes c ON s.class_id = c.id
                              WHERE s.status = 1" . (!empty($_GET['no_class']) ? ' AND c.id IS NULL' : ''); // ?no_class=1 comes from the bell

                            $stmt = $pdo->prepare($sql);
                            $stmt->execute();
                            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                          }
                        } catch (PDOException $e) {
                          error_log($e->getMessage());
                          die();
                        }

                        // Class lists and names, loaded once for the whole table
                        require_once __DIR__ . '/../../includes/class-list.php';
                        $cmAllClasses = $pdo->query("SELECT c.* FROM classes c WHERE c.status = 1 ORDER BY " . class_order_sql())->fetchAll(PDO::FETCH_ASSOC);
                        $cmIslClasses = $pdo->query("SELECT c.* FROM classes c WHERE c.status = 1 AND c.section_id = COALESCE((SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1), 3) ORDER BY " . class_order_sql())->fetchAll(PDO::FETCH_ASSOC);
                        $cmClassName = [];
                        foreach ($cmAllClasses as $c) {
                          $cmClassName[(int) $c['id']] = $c['class'];
                        }

                        foreach ($students as $index => $student): ?>
                          <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars((string) $student['admission_no'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($student['firstName'] . ' ' . $student['lastName'], ENT_QUOTES, 'UTF-8') ?></td>

                            <!-- Conventional -->
                            
                              <td data-search="<?= htmlspecialchars((string) ($cmClassName[(int) ($student['class_id'] ?? 0)] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <select class="form-control select1" required name="class_id" form="cm-main-<?= (int) $student['id'] ?>">
                                  <?php
                                  $Class = (int) ($student['class_id'] ?? 0);

                                  $firstClass = 'Select Class';
                                  if ($Class > 0 && isset($cmClassName[$Class])) {
                                    $firstClass = $cmClassName[$Class];
                                  }
                                  $classes = $cmAllClasses;

                                  if (count($classes) === 0) {
                                    echo '<option value="" selected disabled>No class added Yet!</option>';
                                  } else {
                                    echo "<option disabled selected value=''>" . htmlspecialchars((string) $firstClass, ENT_QUOTES, 'UTF-8') . "</option>";
                                    foreach ($classes as $class) {
                                      $x = (int) $class['id'];
                                      $y = $class['class'];
                                      echo "<option value='{$x}'>" . htmlspecialchars((string) $y, ENT_QUOTES, 'UTF-8') . "</option>";
                                    }
                                  }
                                  ?>
                                </select>
                              </td>
                            <td>
                              <form id="cm-main-<?= (int) $student['id'] ?>" action="class_update.php" class="update_form" method="POST">
                                <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                                <input type="hidden" name="section" value="1">
                                <button type="submit" class="btn btn-sm w-100 btn-success">Save</button>
                              </form>
                            </td>

                            <!-- Islamiyyah -->
                            
                              <td data-search="<?= htmlspecialchars((string) ($cmClassName[(int) ($student['2ndClass_id'] ?? 0)] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <select class="form-control select1" required name="class_id" form="cm-isl-<?= (int) $student['id'] ?>">
                                  <?php
                                  $secondClass = (int) ($student['2ndClass_id'] ?? 0);

                                  $twoClass = 'Select Class';
                                  if ($secondClass > 0 && isset($cmClassName[$secondClass])) {
                                    $twoClass = $cmClassName[$secondClass];
                                  }
                                  $classes = $cmIslClasses;

                                  if (count($classes) === 0) {
                                    echo '<option value="" selected disabled>No Islamiyyah class</option>';
                                  } else {
                                    echo "<option disabled selected value=''>" . htmlspecialchars((string) $twoClass, ENT_QUOTES, 'UTF-8') . "</option>";
                                    if ($secondClass > 0) {
                                      echo "<option value='0'>None (leaves Islamiyyah)</option>";
                                    }
                                    foreach ($classes as $class) {
                                      $x = (int) $class['id'];
                                      $y = $class['class'];
                                      echo "<option value='{$x}'>" . htmlspecialchars((string) $y, ENT_QUOTES, 'UTF-8') . "</option>";
                                    }
                                  }
                                  ?>
                                </select>
                              </td>
                            <td>
                              <form id="cm-isl-<?= (int) $student['id'] ?>" action="class_update.php" class="update_form" method="POST">
                                <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                                <input type="hidden" name="section" value="2">
                                <button type="submit" class="btn btn-sm w-100 btn-success">Save</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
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
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>

  <script>
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var iconClass = success ? 'fe fe-check-circle' : 'fe fe-x-octagon';
      var icon = document.createElement('i');
      icon.className = iconClass;
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);

      setTimeout(function () {
        popup.remove();
      }, 1000);
    }

    $(document).ready(function () {
      // Bound on the document: rows on the other pages of the list are not in the page yet.
      $(document).on('submit', '.update_form', function (event) {
        event.preventDefault();
        var formData = $(this).serialize();

        $.ajax({
          url: 'class_update.php',
          type: 'POST',
          data: formData,
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              displayPopup(response.message, true);
              setTimeout(function () { location.reload(); }, 1000);
            } else {
              displayPopup(response.message, false);
            }
          },
          error: function (xhr) {
            console.error(xhr.responseText);
            displayPopup('Error occurred during request. Contact Admin', false);
          }
        });
      });
    });
  </script>

  <script>
    $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>

  <script src="../js/apps.js"></script>
</body>

</html>