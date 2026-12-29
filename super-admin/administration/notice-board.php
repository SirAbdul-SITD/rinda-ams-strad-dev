<?php
require_once '../settings.php'; // your PDO connection
$today = date('Y-m-d');
$flash = (string) ($_SESSION['notice_flash'] ?? '');
unset($_SESSION['notice_flash']);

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
require_once __DIR__ . '/../../includes/notice-reads.php';
$readers = $allNotices ? notice_read_counts($pdo, $allNotices) : []; // how many parents and staff opened each one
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
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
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

    .filter-btn {
      margin-right: 10px;
    }

    .filter-form .form-group {
      margin-bottom: 15px;
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php $activePage = 'notice-board';
    rinda_ui_menu(); ?>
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
            <?php if ($flash !== ''): ?>
              <div class="alert alert-success alert-dismissible" role="alert" id="noticeFlash">
                <?= htmlspecialchars($flash) ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
              </div>
            <?php endif; ?>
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
                <?php require_once __DIR__ . '/../../includes/student-portal.php'; if (!$allNotices): ?>
                  <p class="text-muted mb-0">No notices yet.</p>
                <?php else: ?>
                  <table class="table table-hover mb-0">
                    <thead><tr><th>Subject</th><th>From</th><th>To</th><th>Who can see it</th><th>Read by</th><th>Posted by</th><th></th></tr></thead>
                    <tbody>
                      <?php foreach ($allNotices as $n):
                        $notify = array_filter([$n['parents'] ? 'Parents' : '', $n['staffs'] ? 'Staff' : '', !empty($n['students']) && sp_ready($pdo) ? 'Students' : '']); ?>
                        <tr>
                          <td><?= htmlspecialchars((string) ($n['subject'] ?: $n['title'])) ?></td>
                          <td class="text-muted"><?= $n['start_date'] ? date('d/m/Y', strtotime($n['start_date'])) : '' ?></td>
                          <td class="text-muted"><?= $n['end_date'] ? date('d/m/Y', strtotime($n['end_date'])) : '—' ?></td>
                          <td class="text-muted"><?= htmlspecialchars($notify ? implode(', ', $notify) : '—') ?></td>
                          <td class="text-muted"><?php $seen = $readers['read'][(int) $n['id']] ?? [];
                            foreach ($seen as $group => $many): ?><a class="d-block text-nowrap py-1" href="notice-readers.php?id=<?= (int) $n['id'] ?>&amp;to=<?= $group ?>"><?= $many === null ? ($group === 'staff' ? 'Staff' : 'Parents') . ': not known' : number_format($many) . ' of ' . number_format($readers['people'][$group]) . ' ' . $group ?></a><?php endforeach; ?><?= $seen ? '' : '—' ?></td>
                          <td class="text-muted"><?= htmlspecialchars((string) $n['posted_by']) ?></td>
                          <td class="text-right">
                            <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown"
                              aria-haspopup="true" aria-expanded="false"><span class="text-muted sr-only">Action</span></button>
                            <div class="dropdown-menu dropdown-menu-right">
                              <?php if ($seen): ?>
                                <a class="dropdown-item" href="notice-readers.php?id=<?= (int) $n['id'] ?>">Who read it</a>
                                <a class="dropdown-item" href="notice-readers.php?id=<?= (int) $n['id'] ?>#again">Send again</a>
                              <?php endif; ?>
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
        <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>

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
                <div class="alert alert-danger d-none" role="alert" id="noticeError"></div>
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
                    <div class="form-group col-12 col-md-5">
                      <label for="start_date">Start Date:*</label>
                      <input type="date" class="form-control" name="start_date" id="start_date" required>
                    </div>

                    <div class="form-group col-12 col-md-2 text-md-center">
                      <div class="custom-control custom-switch mt-md-4">
                        <input type="checkbox" class="custom-control-input" id="toggleEndDate">
                        <label class="custom-control-label" for="toggleEndDate"><span class="d-md-none">Add an end date</span><span class="d-none d-md-inline">End</span></label>
                      </div>
                    </div>

                    <div class="form-group col-12 col-md-5">
                      <label for="end_date">End Date:</label>
                      <input type="date" class="form-control" name="end_date" id="end_date" disabled>
                    </div>
                  </div>


                  <hr>
                  <p class="mb-1"><strong>Who can see it*</strong></p>
                  <p class="small text-muted" id="waysNew">Choose at least one group. Tick a box to send the notice that way too, as soon as you save.</p>
                  <p class="small text-muted d-none" id="waysEdit">Tick a box to send the notice that way too, once, when you save. Boxes that are already ticked are not sent again.</p>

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
                        <label class="custom-control-label" for="toggleStaffs">Staff</label>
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
                  <?php if (sp_ready($pdo)): ?>
                    <input type="hidden" name="studentsAsked" value="1">
                    <div class="custom-control custom-switch">
                      <input type="checkbox" class="custom-control-input" id="toggleStudents" name="toggleStudents" value="1">
                      <label class="custom-control-label" for="toggleStudents">Students <small class="text-muted d-block">Shown in the student portal</small></label>
                    </div>
                  <?php endif; ?>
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
  <script src="../js/apps.js"></script>

  <script>
    $(function () {
      function setToggle(id, on) {
        var el = document.getElementById(id);
        el.checked = !!Number(on);
        el.dispatchEvent(new Event('change')); // the page's toggles listen natively
      }
      function mode(edit) {
        $('#noticeError').addClass('d-none');
        $('#waysNew').toggleClass('d-none', edit); $('#waysEdit').toggleClass('d-none', !edit);
      }
      function popup(msg, ok) {
        var d = $('<div class="popup"></div>').addClass(ok ? 'success' : 'error').text(msg).appendTo('body');
        setTimeout(function () { d.remove(); }, 4000);
      }
      $('[data-target="#newModal"]').on('click', function () {
        var f = $('#newForm'); f[0].reset(); f.find('[name=id]').val('');
        ['toggleEndDate', 'toggleParents', 'toggleStaffs'].forEach(function (id) { setToggle(id, 0); });
        mode(false);
        $('#newModalLabel').text('Add New Notice'); $('#saveBtn').text('Add Notice');
      });
      <?php if (($_GET['ready'] ?? '') === 'resumption') { // from Settings > Start next term: the words are ready, nothing is posted yet
        require_once __DIR__ . '/../../includes/next-term.php';
        if ($ready = next_term_notice($pdo, (string) $curr_session, (int) $term)): ?>
      (function (n) {
        $('[data-target="#newModal"]').first().trigger('click');
        $('#subject').val(n.subject); $('#content').val(n.content); $('#start_date').val(n.start);
        setToggle('toggleEndDate', n.end ? 1 : 0); $('#end_date').val(n.end);
        setToggle('toggleParents', 1);
        history.replaceState(null, '', 'notice-board.php'); // so that it does not open again after saving
      })(<?= json_encode($ready, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>);
      <?php endif; } ?>
      $(document).on('click', '.edit-notice', function (e) {
        e.preventDefault();
        var n = $(this).data('notice'), f = $('#newForm');
        f[0].reset(); f.find('[name=id]').val(n.id);
        $('#subject').val(n.subject || n.title); $('#content').val(n.content); $('#start_date').val(n.start_date);
        setToggle('toggleEndDate', n.end_date ? 1 : 0); $('#end_date').val(n.end_date || '');
        $('#toggleStudents').prop('checked', !!Number(n.students)); setToggle('toggleParents', n.parents); setToggle('toggleStaffs', n.staffs);
        $('#parentEmail').prop('checked', !!Number(n.notify_parents_email));
        $('#parentWhatsApp').prop('checked', !!Number(n.notify_parents_whatsapp));
        $('#parentSMS').prop('checked', !!Number(n.notify_parents_sms));
        $('#staffEmail').prop('checked', !!Number(n.notify_staff_email));
        $('#staffWhatsApp').prop('checked', !!Number(n.notify_staff_whatsapp));
        $('#staffSMS').prop('checked', !!Number(n.notify_staff_sms));
        mode(true);
        $('#newModalLabel').text('Edit Notice'); $('#saveBtn').text('Save Changes');
        $('#newModal').modal('show');
      });
      $(document).on('click', '.delete-notice', function (e) {
        e.preventDefault();
        var d = $(this).data();
        if (!confirm('Delete the notice "' + d.subject + '"?')) return;
        $.post('delete-notice.php', { id: d.id, csrf_token: <?= json_encode((string) ($_SESSION['csrf_token'] ?? '')) ?> }, null, 'json')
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
        // Read as text (.data() would turn a notice that is only a number into a number).
        const content = String($(this).attr('data-content') || '');
        const date = $(this).data('date');

        // Update main notice area
        $('.latest-notice .alert-heading').text(subject);
        $('.latest-notice span').last().text(date);
        // Escape first, as the page does for the newest notice, then keep the line breaks.
        $('.latest-notice p').html($('<div>').text(content).html().replace(/\n/g, '<br>'));
      });
    });
  </script>

  <script>
    $(document).ready(function () {

      // Event listener for saving changes
      var busy = false;
      $('#saveBtn').on('click', function () {
        if (busy) return; // one press saves (and sends) once
        var form = $('#newForm'), btn = $(this), label = btn.text();
        function failed(message) {
          busy = false;
          btn.prop('disabled', false).text(label);
          $('#noticeError').text(message).removeClass('d-none')[0].scrollIntoView({ block: 'nearest' });
        }
        busy = true;
        btn.prop('disabled', true).text('Saving…');
        $('#noticeError').addClass('d-none');
        $.ajax({
          url: 'add-notice.php',
          type: 'POST',
          data: form.serialize(),
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              location.reload(); // the page then says what was sent, until it is closed
            } else {
              failed(response.message);
            }
          },
          error: function (xhr) {
            failed((xhr.responseJSON && xhr.responseJSON.message) || 'Could not save the notice. Please try again.');
          }
        });
      });
    });
  </script>
</body>

</html>