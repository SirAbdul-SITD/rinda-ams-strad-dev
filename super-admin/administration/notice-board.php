<?php
require_once '../settings.php'; // your PDO connection
$today = date('Y-m-d');

// Get the latest updated notice
$latestNotice = $pdo->query("
    SELECT * FROM notices 
    ORDER BY update_datetime DESC 
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

// Get all active notices (excluding the latest one)
$stmt = $pdo->prepare("
   SELECT * FROM notices WHERE start_date <= CURDATE() AND (end_date IS NULL OR end_date >= CURDATE()) ORDER BY start_date DESC;
");
$stmt->execute([

]);
$otherNotices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Every notice, for the manage table (edit / delete)
$allNotices = $pdo->query("SELECT * FROM notices ORDER BY start_date DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$latestNotice = $latestNotice ?: ['subject' => 'No notices yet', 'start_date' => date('Y-m-d'),
    'content' => 'Use the New button to post the first notice.'];
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Notice Board - Admin | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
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

    .filter-btn {
      margin-right: 10px;
    }

    .filter-form .form-group {
      margin-bottom: 15px;
    }
  </style>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <form class="form-inline mr-auto searchform text-muted">
        <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"
          placeholder="Type something..." aria-label="Search">
      </form>
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
            <i class="fe fe-sun fe-16"></i>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li>
        <li class="nav-item nav-notif">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>
            <span class="dot dot-md bg-success"></span>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php
              if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= $full_name; ?>
              </p>
              <strong>
                <?= $account_type; ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile/index.php">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php $activePage = 'notice-board';
    require_once __DIR__ . '/sidebar.php'; ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12 mb-4">
            <div class="row align-items-center my-3 mb-5">
              <div class="col">
                <h3 class="page-title">Notice Board</h3>
              </div>
              <div class="col-auto">
                <button type="button" class="btn  btn-primary" data-toggle="modal" data-target="#newModal"><span
                    class="fe fe-plus fe-16 mr-3"></span>New</button>
              </div>
            </div>
            <div class="row">
              <div class="col-md-8 mb-4">
                <div class="col-12 mb-4">
                  <div class="card shadow latest-notice">
                    <div class="card-body">
                      <div class="" role="alert">
                        <div class="d-flex w-100 justify-content-between mb-3">
                          <h4 class="alert-heading"><?= htmlspecialchars((string) ($latestNotice['subject'] ?: $latestNotice['title'])) ?></h4>
                          <span><?= date('D d/m/Y', strtotime($latestNotice['start_date'])) ?></span>
                        </div>
                        <div style="max-height: 53vh; overflow-y: auto;">
                          <p>
                            <?= nl2br(htmlspecialchars($latestNotice['content'])) ?>
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-md-4 mb-4">
                <div class="card shadow other-notice">
                  <div class="card-header">
                    <div class="d-flex w-100 justify-content-between">
                      <strong class="card-title mb-0">Upcoming Notices</strong>
                      <!-- <span> </span> -->
                    </div>
                  </div>
                  <div class="card-body">
                    <div style="max-height: 54vh; overflow-y: auto;">
                      <?php foreach ($otherNotices as $notice): ?>
                        <?php
                        $subject = $notice['subject'] ?? 'Event';
                        $content = $notice['content'] ?? '';
                        $startDate = $notice['start_date'] ?? '';
                        $formattedDate = $startDate ? date('D d/m/Y', strtotime($startDate)) : 'N/A';
                        ?>
                        <div class="mr-1 alert alert-secondary other-notice-item"
                          data-subject="<?= htmlspecialchars($subject) ?>"
                          data-content="<?= htmlspecialchars($content) ?>" data-date="<?= $formattedDate ?>">

                          <div class="d-flex w-100 justify-content-between">
                            <span class="fe fe-bell fe-16 mr-2"></span>
                            <small><?= $formattedDate ?></small>
                          </div>

                          <?= htmlspecialchars($subject) ?>
                        </div>
                      <?php endforeach; ?>
                    </div>

                  </div>
                </div>
              </div>
            </div> <!-- end section -->

            <div class="card shadow mb-4">
              <div class="card-header"><strong class="card-title mb-0">All Notices</strong></div>
              <div class="card-body">
                <?php if (!$allNotices): ?>
                  <p class="text-muted mb-0">No notices yet.</p>
                <?php else: ?>
                  <table class="table table-hover mb-0">
                    <thead><tr><th>Subject</th><th>From</th><th>To</th><th>Notify</th><th>Posted by</th><th></th></tr></thead>
                    <tbody>
                      <?php foreach ($allNotices as $n):
                        $notify = array_filter([$n['notify_parents'] ? 'Parents' : '', $n['notify_staff'] ? 'Staff' : '']); ?>
                        <tr>
                          <td><?= htmlspecialchars((string) ($n['subject'] ?: $n['title'])) ?></td>
                          <td class="text-muted"><?= $n['start_date'] ? date('d/m/Y', strtotime($n['start_date'])) : '' ?></td>
                          <td class="text-muted"><?= $n['end_date'] ? date('d/m/Y', strtotime($n['end_date'])) : '—' ?></td>
                          <td class="text-muted"><?= htmlspecialchars($notify ? implode(', ', $notify) : '—') ?></td>
                          <td class="text-muted"><?= htmlspecialchars((string) $n['posted_by']) ?></td>
                          <td class="text-right">
                            <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown"
                              aria-haspopup="true" aria-expanded="false"><span class="text-muted sr-only">Action</span></button>
                            <div class="dropdown-menu dropdown-menu-right">
                              <a class="dropdown-item edit-notice" href="#" data-notice="<?= htmlspecialchars(json_encode($n), ENT_QUOTES) ?>">Edit</a>
                              <a class="dropdown-item text-danger delete-notice" href="#" data-id="<?= (int) $n['id'] ?>"
                                data-subject="<?= htmlspecialchars((string) ($n['subject'] ?: $n['title'])) ?>">Delete</a>
                            </div>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                <?php endif; ?>
              </div>
            </div>

          </div> <!-- .row -->
        </div> <!-- .container-fluid -->
        <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
          aria-hidden="true">
          <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="defaultModalLabel">Notifications</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
              <div class="modal-body">
                <div class="list-group list-group-flush my-n3">
                  <div class="list-group-item bg-transparent">
                    <div class="row align-items-center">
                      <div class="col-auto">
                        <span class="fe fe-box fe-24"></span>
                      </div>
                      <div class="col">
                        <small><strong>Package has uploaded successfull</strong></small>
                        <div class="my-0 text-muted small">Package is zipped and uploaded</div>
                        <small class="badge badge-pill badge-light text-muted">1m ago</small>
                      </div>
                    </div>
                  </div>
                  <div class="list-group-item bg-transparent">
                    <div class="row align-items-center">
                      <div class="col-auto">
                        <span class="fe fe-download fe-24"></span>
                      </div>
                      <div class="col">
                        <small><strong>Widgets are updated successfull</strong></small>
                        <div class="my-0 text-muted small">Just create new layout Index, form, table</div>
                        <small class="badge badge-pill badge-light text-muted">2m ago</small>
                      </div>
                    </div>
                  </div>
                  <div class="list-group-item bg-transparent">
                    <div class="row align-items-center">
                      <div class="col-auto">
                        <span class="fe fe-inbox fe-24"></span>
                      </div>
                      <div class="col">
                        <small><strong>Notifications have been sent</strong></small>
                        <div class="my-0 text-muted small">Fusce dapibus, tellus ac cursus commodo</div>
                        <small class="badge badge-pill badge-light text-muted">30m ago</small>
                      </div>
                    </div> <!-- / .row -->
                  </div>
                  <div class="list-group-item bg-transparent">
                    <div class="row align-items-center">
                      <div class="col-auto">
                        <span class="fe fe-link fe-24"></span>
                      </div>
                      <div class="col">
                        <small><strong>Link was attached to menu</strong></small>
                        <div class="my-0 text-muted small">New layout has been attached to the menu</div>
                        <small class="badge badge-pill badge-light text-muted">1h ago</small>
                      </div>
                    </div>
                  </div> <!-- / .row -->
                </div> <!-- / .list-group -->
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal">Clear All</button>
              </div>
            </div>
          </div>
        </div>

        <!-- New Notice Modal -->
        <div class="modal fade" id="newModal" tabindex="-1" role="dialog" aria-labelledby="newModalLabel"
          aria-hidden="true">
          <div class="modal-dialog" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="newModalLabel">Add New Notice</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
              <div class="modal-body">
                <form id="newForm" class="needs-validation" novalidate>
                  <input type="hidden" name="id" value="">
                  <div class="form-group">
                    <label for="subject">Subject:*</label>
                    <input type="text" class="form-control" name="subject" id="subject" required>
                  </div>

                  <div class="form-group">
                    <label for="content">Content:*</label>
                    <textarea class="form-control" name="content" id="content" rows="4" required></textarea>
                  </div>

                  <div class="form-row align-items-end">
                    <div class="form-group col-5">
                      <label for="start_date">Start Date:*</label>
                      <input type="date" class="form-control" name="start_date" id="start_date" required>
                    </div>

                    <div class="form-group col-2 text-center">
                      <div class="custom-control custom-switch mt-4">
                        <input type="checkbox" class="custom-control-input" id="toggleEndDate">
                        <label class="custom-control-label" for="toggleEndDate">End</label>
                      </div>
                    </div>

                    <div class="form-group col-5">
                      <label for="end_date">End Date:</label>
                      <input type="date" class="form-control" name="end_date" id="end_date" disabled>
                    </div>
                  </div>


                  <hr>
                  <p><strong>Notification Settings</strong></p>

                  <div class="form-row">
                    <!-- Parents Group -->
                    <div class="form-group col-6">
                      <div class="custom-control custom-switch mb-2">
                        <input type="checkbox" class="custom-control-input" id="toggleParents" name="toggleParents" value="1">
                        <label class="custom-control-label" for="toggleParents">Parents</label>
                      </div>
                      <div>
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" class="custom-control-input" id="parentEmail" name="parentEmail" value="1" disabled>
                          <label class="custom-control-label" for="parentEmail">Send Email</label>
                        </div>
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" class="custom-control-input" id="parentWhatsApp" name="parentWhatsApp" value="1" disabled>
                          <label class="custom-control-label" for="parentWhatsApp">Send to WhatsApp</label>
                        </div>
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" class="custom-control-input" id="parentSMS" name="parentSMS" value="1" disabled>
                          <label class="custom-control-label" for="parentSMS">Send to SMS</label>
                        </div>
                      </div>
                    </div>

                    <!-- Staffs Group -->
                    <div class="form-group col-6">
                      <div class="custom-control custom-switch mb-2">
                        <input type="checkbox" class="custom-control-input" id="toggleStaffs" name="toggleStaffs" value="1">
                        <label class="custom-control-label" for="toggleStaffs">Staffs</label>
                      </div>
                      <div>
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" class="custom-control-input" id="staffEmail" name="staffEmail" value="1" disabled>
                          <label class="custom-control-label" for="staffEmail">Send Email</label>
                        </div>
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" class="custom-control-input" id="staffWhatsApp" name="staffWhatsApp" value="1" disabled>
                          <label class="custom-control-label" for="staffWhatsApp">Send to WhatsApp</label>
                        </div>
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" class="custom-control-input" id="staffSMS" name="staffSMS" value="1" disabled>
                          <label class="custom-control-label" for="staffSMS">Send to SMS</label>
                        </div>
                      </div>
                    </div>
                  </div>
                </form>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-primary w-100" id="saveBtn">Add Notice</button>
              </div>
            </div>
          </div>
        </div>

        <script>
          // End Date enable/disable
          document.getElementById('toggleEndDate').addEventListener('change', function () {
            const endInput = document.getElementById('end_date');
            endInput.disabled = !this.checked;
            this.checked ? endInput.setAttribute('required', 'required') : endInput.removeAttribute('required');
          });

          // Parents options enable/disable
          document.getElementById('toggleParents').addEventListener('change', function () {
            const enabled = this.checked;
            document.getElementById('parentEmail').disabled = !enabled;
            document.getElementById('parentWhatsApp').disabled = !enabled;
            document.getElementById('parentSMS').disabled = !enabled;
          });

          // Staffs options enable/disable
          document.getElementById('toggleStaffs').addEventListener('change', function () {
            const enabled = this.checked;
            document.getElementById('staffEmail').disabled = !enabled;
            document.getElementById('staffWhatsApp').disabled = !enabled;
            document.getElementById('staffSMS').disabled = !enabled;
          });
        </script>






        <!-- Shortcut Modal -->
        <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/apps.js"></script>
  <!-- Global site tag (gtag.js) - Google Analytics -->

  <script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
      dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'UA-56159088-1');
  </script>

  <script>
    $(function () {
      function setToggle(id, on) {
        var el = document.getElementById(id);
        el.checked = !!Number(on);
        el.dispatchEvent(new Event('change')); // the page's toggles listen natively
      }
      function popup(msg, ok) {
        var d = $('<div class="popup"></div>').addClass(ok ? 'success' : 'error').text(msg).appendTo('body');
        setTimeout(function () { d.remove(); }, 4000);
      }
      $('[data-target="#newModal"]').on('click', function () {
        var f = $('#newForm'); f[0].reset(); f.find('[name=id]').val('');
        ['toggleEndDate', 'toggleParents', 'toggleStaffs'].forEach(function (id) { setToggle(id, 0); });
        $('#newModalLabel').text('Add New Notice'); $('#saveBtn').text('Add Notice');
      });
      $(document).on('click', '.edit-notice', function (e) {
        e.preventDefault();
        var n = $(this).data('notice'), f = $('#newForm');
        f[0].reset(); f.find('[name=id]').val(n.id);
        $('#subject').val(n.subject || n.title); $('#content').val(n.content); $('#start_date').val(n.start_date);
        setToggle('toggleEndDate', n.end_date ? 1 : 0); $('#end_date').val(n.end_date || '');
        setToggle('toggleParents', n.notify_parents); setToggle('toggleStaffs', n.notify_staff);
        $('#parentEmail').prop('checked', !!Number(n.notify_parents_email));
        $('#parentWhatsApp').prop('checked', !!Number(n.notify_parents_whatsapp));
        $('#parentSMS').prop('checked', !!Number(n.notify_parents_sms));
        $('#staffEmail').prop('checked', !!Number(n.notify_staff_email));
        $('#staffWhatsApp').prop('checked', !!Number(n.notify_staff_whatsapp));
        $('#staffSMS').prop('checked', !!Number(n.notify_staff_sms));
        $('#newModalLabel').text('Edit Notice'); $('#saveBtn').text('Save Changes');
        $('#newModal').modal('show');
      });
      $(document).on('click', '.delete-notice', function (e) {
        e.preventDefault();
        var d = $(this).data();
        if (!confirm('Delete the notice "' + d.subject + '"?')) return;
        $.post('delete-notice.php', { id: d.id }, null, 'json')
          .done(function (r) { popup(r.message, r.success); if (r.success) setTimeout(function () { location.reload(); }, 900); })
          .fail(function () { popup('Could not delete the notice.', false); });
      });
    });
  </script>

  <!-- add notice -->
  <!-- add fee -->

  <script>
    $(document).ready(function () {
      $('.other-notice-item').on('click', function () {
        // Reset styling
        $('.other-notice-item').removeClass('alert-success').addClass('alert-secondary');

        // Highlight this one
        $(this).removeClass('alert-secondary').addClass('alert-success');

        // Get data
        const subject = $(this).data('subject');
        const content = $(this).data('content');
        const date = $(this).data('date');

        // Update main notice area
        $('.latest-notice .alert-heading').text(subject);
        $('.latest-notice span').last().text(date);
        $('.latest-notice p').html(content.replace(/\n/g, '<br>'));
      });
    });
  </script>

  <script>
    $(document).ready(function () {

      //Function to display a popup message
      function displayPopup(message, success) {
        var popup = document.createElement('div');
        popup.className = 'popup ' + (success ? 'success' : 'error');

        var iconClass = success ? 'fa fa-check-circle' : 'fa fa-times-circle';
        var icon = document.createElement('i');
        icon.className = iconClass;
        popup.appendChild(icon);

        var text = document.createElement('span');
        text.textContent = message;
        popup.appendChild(text);

        document.body.appendChild(popup);

        setTimeout(function () {
          popup.remove();
        }, 5000);
      }

      // Event listener for saving changes
      $('#saveBtn').on('click', function () {

        form = $('#newForm');
        // Perform AJAX request to update fee information in the database
        $.ajax({
          url: 'add-notice.php',
          type: 'POST',
          data: form.serialize(),
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              displayPopup(response.message, true);
              // Remove the row from the table
              $('#newModal').modal('hide');
              setTimeout(function () {
                location.reload();
              }, 1000);
            } else {
              displayPopup(response.message, false);
            }
          },
          error: function () {
            displayPopup('Could not save the notice. Please try again.', false);
          }
        });
      });
    });
  </script>
</body>

</html>