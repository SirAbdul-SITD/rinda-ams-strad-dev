<?php require_once '../settings.php';
// The buttons above the list. ?status=Submitted is also used by the bell.
$states = ['Submitted' => 'Waiting', 'Paid' => 'Paid', 'Interviewed' => 'Interviewed', 'Admitted' => 'Admitted', 'Rejected' => 'Rejected', 'Initiated' => 'Not finished'];
$onlyStatus = is_string($_GET['status'] ?? null) && isset($states[$_GET['status']]) ? $_GET['status'] : '';
$interviews = [];
try {
  $counts = $pdo->query('SELECT status, COUNT(*) FROM applications GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
  $stmt = $pdo->prepare('SELECT a.*, c.class FROM applications a LEFT JOIN classes c ON a.class_id = c.id WHERE ' . ($onlyStatus !== '' ? 'a.status = ?' : "a.status <> 'Initiated'") . ' ORDER BY a.apply_datetime DESC, a.id DESC');
  $stmt->execute($onlyStatus !== '' ? [$onlyStatus] : []);
  $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  error_log($e->getMessage());
  die('The applications could not be loaded. Please try again later.');
}
try {
  $interviews = $pdo->query('SELECT ref, interview_at FROM application_extra WHERE interview_at IS NOT NULL')->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
  // no interview was ever planned here
}
$all = array_sum($counts) - (int) ($counts['Initiated'] ?? 0);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Applications - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
      /* Background color with opacity */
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




    .loader {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      text-align: center;
      width: 160px;
      height: 160px
    }

    .logo {
      width: 90px;
      /* Adjust the size of the logo as needed */
      height: 90px;
      /* Adjust the size of the logo as needed */
      border-radius: 50%;
      overflow: hidden;
      position: relative;
    }

    .logo img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .clock {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
    }

    .hand {
      width: 2px;
      /* Adjust the width of the clock hands as needed */
      height: 40px;
      /* Adjust the height of the clock hands as needed */
      background-color: whitesmoke;
      /* Blue color */
      position: absolute;
      top: 50%;
      left: 50%;
      transform-origin: top;
    }

    .hour {
      animation: rotateHour 12s infinite linear;
    }

    .minute {
      height: 30px;
      /* Adjust the height of the minute hand */
      animation: rotateMinute 70s infinite linear;
    }

    @keyframes rotateHour {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }

    @keyframes rotateMinute {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }

    .dot-flashing {
      display: inline-block;
      width: 10px;
      height: 10px;
      background-color: green;
      /* Blue color */
      border-radius: 50%;
      animation: dot-flashing 1s infinite;
    }



    @keyframes dot-flashing {

      0%,
      10% {
        opacity: 0;
      }

      20% {
        opacity: 1;
      }

      30% {
        opacity: 0;
      }

      40% {
        opacity: 1;
      }

      50% {
        opacity: 0;
      }

      60% {
        opacity: 1;
      }

      70% {
        opacity: 0;
      }

      100% {
        opacity: 1;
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
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Applications</h2>
              </div>
              <div class="col-auto"><a class="btn btn-secondary" href="../settings/admissions.php">Letter and form</a></div>
            </div>
            <nav class="chips" aria-label="Which applications to show">
              <a class="chip" href="applications.php"<?= $onlyStatus === '' ? ' aria-current="true"' : '' ?>>All (<?= number_format($all) ?>)</a>
              <?php foreach ($states as $k => $word): if ($k !== 'Initiated' || !empty($counts[$k]) || $onlyStatus === $k): ?>
                <a class="chip" href="applications.php?status=<?= $k ?>"<?= $onlyStatus === $k ? ' aria-current="true"' : '' ?>><?= $word ?> (<?= number_format((int) ($counts[$k] ?? 0)) ?>)</a>
              <?php endif; endforeach; ?>
            </nav>
            <?php if ($onlyStatus === 'Initiated'): ?><p class="text-muted">These families started the form but have not sent it.</p><?php endif; ?>

            <div class="row my-4">
              <!-- Small table -->
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">

                    <?php if (!$applications): ?>
                      <?= ui_empty($all || $onlyStatus !== '' ? 'No applications here' : 'No applications yet', $onlyStatus !== '' ? 'No application is in this state now.' : 'Applications from the admissions page and the parent portal show here.', 'file-plus') ?>
                    <?php else: ?>
                    <!-- table -->
                    <table class="table datatables" id="dataTable-1" data-title="Applicant" data-sum="Class,Status,Interview">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Applicant</th>
                          <th>Class</th>
                          <th>Status</th>
                          <th>Interview</th>
                          <th>Parents</th>
                          <th>Applied</th>
                          <th>Reference</th>
                          <th>Action</th>
                        </tr>
                      </thead>

                      <tbody>
                        <?php
                        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
                        // An application from the parent portal may not name the parents: show the account that sent it.
                        $senders = [];
                        try {
                          foreach (array_chunk(array_values(array_unique(array_filter(array_column($applications, 'email')))), 500) as $emails) {
                            $ps = $pdo->prepare('SELECT email, firstName, lastName FROM parents WHERE email IN (' . implode(', ', array_fill(0, count($emails), '?')) . ')');
                            $ps->execute($emails);
                            foreach ($ps->fetchAll(PDO::FETCH_ASSOC) as $p) {
                              $senders[strtolower(trim((string) $p['email']))] = trim($p['firstName'] . ' ' . $p['lastName']);
                            }
                          }
                        } catch (PDOException $e) {
                          error_log('applications, senders: ' . $e->getMessage());
                        }
                        $tones = ['Submitted' => 'warning', 'Paid' => 'info', 'Interviewed' => 'info', 'Admitted' => 'success', 'Rejected' => 'danger'];

                        foreach ($applications as $index => $application):
                          $child = trim($application['student_firstName'] . ' ' . $application['student_lastName']);
                          $parents = array_filter([trim($application['father_firstName'] . ' ' . $application['father_lastName']), trim($application['mother_firstName'] . ' ' . $application['mother_lastName'])])
                            ?: array_filter([$senders[strtolower(trim((string) $application['email']))] ?? '']);
                          $status = (string) $application['status'];
                          $refUrl = $h(rawurlencode((string) ($application['ref'] ?? '')));
                          ?>
                          <tr>
                            <td><?= $index + 1 ?></td>
                            <td><a href="application-status.php?ref=<?= $refUrl ?>"><?= $h($child ?: 'No name yet') ?></a></td>
                            <td><?= $h($application['class']) ?></td>
                            <td><span class="badge badge-<?= $tones[$status] ?? 'secondary' ?>"><?= $h($states[$status] ?? $status) ?></span></td>
                            <?php $interview = $interviews[$application['ref']] ?? null; ?>
                            <td data-order="<?= $h($interview) ?>"><?php if ($interview): ?><?= $h(date('j M Y, g:ia', strtotime($interview))) ?><?php elseif ($status === 'Paid'): ?><a href="application-status.php?ref=<?= $refUrl ?>#interview">Set a day</a><?php endif; ?></td>
                            <td><?= implode('<br>', array_map($h, $parents)) ?></td>
                            <td data-order="<?= $h($application['apply_datetime']) ?>"><?= $application['apply_datetime'] ? date('j M Y', strtotime((string) $application['apply_datetime'])) : '' ?></td>
                            <td style="overflow-wrap:anywhere"><?= $h($application['ref']) ?></td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <?php if ($status !== 'Admitted') { ?>
                                  <a class="dropdown-item" href="update-application-status.php?ref=<?= $refUrl ?>">Change status</a>
                                <?php } ?>
                                <a class="dropdown-item" href="application-status.php?ref=<?= $refUrl ?>">View application</a>
                                <?php if ($status === 'Admitted') { ?>
                                  <a class="dropdown-item" href="add_parent.php?application=<?= $refUrl ?>">Add the parents</a>
                                <?php } ?>
                                <?php if (!in_array($status, ['Admitted', 'Initiated'], true) && $application['class'] !== null) { ?>
                                  <form class='update_form' action="grant-admission.php" method="post">
                                    <input type='hidden' name='ref' value='<?= $h($application['ref']) ?>'>
                                    <input type='hidden' name='email' value='<?= $h($application['email']) ?>'>
                                    <input type='hidden' name='name' value='<?= $h($child) ?>'>
                                    <input type='hidden' name='class' value='<?= $h($application['class']) ?>'>
                                    <input type='hidden' name='gender' value='<?= $h($application['student_gender']) ?>'>
                                    <button class="dropdown-item" type="submit">Grant Admission</button>
                                  </form>
                                <?php } ?>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>

                      </tbody>
                    </table>
                    <?php endif; ?>
                  </div>
                </div>
              </div> <!-- simple table -->
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->

      <!-- Notifications modal -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>





      <!-- Assign Warning Modal -->
      <div class="modal fade" id="warningModel" tabindex="-1" role="dialog" aria-labelledby="warningModelTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header justify-content-center">
              <h5 class="modal-title text-center" id="warningModelTitle">Confirm Admission</h5>
            </div>
            <div class="modal-body">Are you sure you want to grant admission to this student?</div>
            <div class="modal-footer">
              <button type="button" class="btn mb-2 btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn mb-2 btn-primary" id="link_button">Grant Admission</button>
            </div>
          </div>
        </div>
      </div>




      <!-- Loading Modal -->
      <div class="modal fade" id="loadingModal" tabindex="-1" role="dialog" aria-labelledby="loadingModalTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="card col-12 loader">
            <div class="mt-4" style="align-self: center">
              <div class="logo mb-3">
                <img src="../logo.jpg" alt="">
                <div class="clock">
                  <div class="hand hour"></div>
                  <div class="hand minute"></div>
                </div>
              </div>
              <strong>Processing <span class="dot-flashing"></span></strong>
            </div>
          </div>
        </div>
      </div>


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
    if (document.getElementById('dataTable-1')) $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>
  <script src="../js/apps.js"></script>



  <script>
    // Function to display a popup message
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
      }, 3000);
    }


    $(document).ready(function () {
      // Bound on the document: the list shows 16 rows at a time, and rows on the other pages
      // (or found with Search) are not in the page yet when this runs.
      $(document).on('submit', '.update_form', function (event) {
        event.preventDefault(); // Prevent the default form submission

        // Serialize form data
        var formData = $(this).serialize();

        // Show confirmation modal
        $('#warningModel .modal-body').text('Grant admission to ' + ($(this).find('[name=name]').val() || 'this child') + '? The child is added to ' + $(this).find('[name=class]').val() + ' and the fees set for that class are invoiced.');
        $('#warningModel').modal('show');

        // Add click event listener to the confirmation button
        $('#link_button').off('click').on('click', function grantAdmission() {
          // Submit form data via AJAX
          $.ajax({
            url: 'grant-admission.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            beforeSend: function () {
              $('#loadingModal').modal({
                backdrop: 'static',
                keyboard: false
              });
            },
            success: function (response) {
              setTimeout(function () {
                $('#loadingModal').modal('hide');

                // Handle the response
                if (response.success) {
                  $('#warningModel').modal('hide');
                  displayPopup(response.message, true);
                  setTimeout(function () {
                    location.reload();
                  }, 3000);
                } else if (response.code === 'possible_duplicate') {
                  rindaAsk(response.message).then(function (yes) {
                    if (!yes) return;
                    formData += '&allow_duplicate=1';
                    grantAdmission();
                  });
                } else {
                  displayPopup(response.message, false);
                }
              }, 500)
            },
            error: function (xhr, status, error) {
              console.error(xhr.responseText);
              setTimeout(function () { $('#loadingModal').modal('hide'); }, 500);
              displayPopup((xhr.responseJSON && xhr.responseJSON.message) || 'The request did not go through. Please try again.', false);
            }
          });

        });
      });
    });
  </script>
</body>

</html>