<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Student Groups | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
              <img src="../assets/avatars/face-1.jpg" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;"><?= $full_name; ?></p>
              <strong><?= $account_type; ?></strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item text-muted" href="../profile/index.php">Profile</a>
            <a class="dropdown-item text-muted" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="page-title">Student Groups</h2>
              </div>

            </div>
            <div class="row">
              <div class="col-md-8">
                <div class="card shadow mb-4">
                  <div class="card-body">
                    <?php
                    $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
                    $groups = $pdo->query("SELECT * FROM `groups` ORDER BY `group` ASC")->fetchAll(PDO::FETCH_ASSOC);
                    $classNames = $pdo->query("SELECT class FROM classes ORDER BY section_id, class")->fetchAll(PDO::FETCH_COLUMN);
                    if (count($groups) === 0) {
                      echo '<p class="text-center">None added Yet!</p>';
                    } else {
                      ?>
                      <div class="card-title">
                        <strong>Groups</strong>
                      </div>
                      <div class="row">
                        <div class="col-md-12">
                          <?php foreach ($groups as $group):
                            $range = array_map('trim', explode(' - ', (string) $group['range'], 2)); ?>
                            <div class="row align-items-center my-3">
                              <div class="col">
                                <strong><?= $h($group['group']) ?></strong>
                                <div class="my-0 text-muted small">
                                  <?= $h($group['range'] ?: 'All classes') ?><?= $group['fees'] !== null && $group['fees'] !== '' ? ' · Fee: ' . $h($group['fees']) : '' ?>
                                </div>
                              </div>
                              <div class="col-auto">
                                <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown"
                                  aria-haspopup="true" aria-expanded="false"><span class="text-muted sr-only">Action</span></button>
                                <div class="dropdown-menu dropdown-menu-right">
                                  <a class="dropdown-item edit-group" href="#" data-id="<?= (int) $group['id'] ?>"
                                    data-name="<?= $h($group['group']) ?>" data-from="<?= $h($range[0] ?? '') ?>"
                                    data-to="<?= $h($range[1] ?? '') ?>" data-fees="<?= $h($group['fees']) ?>">Edit</a>
                                  <a class="dropdown-item text-danger delete-group" href="#" data-id="<?= (int) $group['id'] ?>"
                                    data-name="<?= $h($group['group']) ?>">Delete</a>
                                </div>
                              </div>
                            </div>
                          <?php endforeach; ?>
                        </div> <!-- .col-md-12 -->
                      </div> <!-- .row -->
                    <?php } ?>
                  </div> <!-- .card-body -->
                </div> <!-- .card -->
              </div>
              <div class="col-md-4 mb-4">
                <div class="card shadow">
                  <div class="card-body">
                    <strong id="groupFormTitle">Add New Group</strong>
                    <form id="groupForm" method="post" class="mt-2">
                      <input type="hidden" name="id" value="">
                      <div class="form-group">
                        <label for="groupName">Group name</label>
                        <input class="form-control" type="text" id="groupName" name="group" maxlength="255" required>
                      </div>
                      <div class="form-row">
                        <div class="form-group col-md-6">
                          <label for="groupFrom">From class</label>
                          <select class="custom-select" id="groupFrom" name="from">
                            <option value="">Any</option>
                            <?php foreach ($classNames as $c): ?><option value="<?= $h($c) ?>"><?= $h($c) ?></option><?php endforeach; ?>
                          </select>
                        </div>
                        <div class="form-group col-md-6">
                          <label for="groupTo">To class</label>
                          <select class="custom-select" id="groupTo" name="to">
                            <option value="">Any</option>
                            <?php foreach ($classNames as $c): ?><option value="<?= $h($c) ?>"><?= $h($c) ?></option><?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="form-group">
                        <label for="groupFees">Fee (optional)</label>
                        <input class="form-control" type="text" id="groupFees" name="fees" maxlength="22">
                      </div>
                      <button type="submit" class="btn mb-2 btn-success w-100" id="groupSave">Add Group</button>
                      <button type="button" class="btn mb-2 btn-outline-secondary w-100 d-none" id="groupCancel">Cancel edit</button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->

      <!-- Notifications modal -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5> <button type="button" class="close"
                data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span> </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">
                    <div class="col text-center"> <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer"> <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal"
                disabled>Clear All</button> </div>
          </div>
        </div>
      </div>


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
  <script src='../js/jquery.mask.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <script src='../js/jquery.steps.min.js'></script>
  <script src='../js/jquery.validate.min.js'></script>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/dropzone.min.js'></script>
  <script src='../js/uppy.min.js'></script>
  <script src='../js/quill.min.js'></script>
  <script>
    $(function () {
      function notify(msg, ok) {
        var d = $('<div class="alert" style="position:fixed;top:20px;right:20px;z-index:9999"></div>')
          .addClass(ok ? 'alert-success' : 'alert-danger').text(msg).appendTo('body');
        setTimeout(function () { d.remove(); }, 4000);
      }
      function resetForm() {
        $('#groupForm')[0].reset(); $('#groupForm [name=id]').val('');
        $('#groupFormTitle').text('Add New Group'); $('#groupSave').text('Add Group'); $('#groupCancel').addClass('d-none');
      }
      $('#groupCancel').on('click', resetForm);
      $(document).on('click', '.edit-group', function (e) {
        e.preventDefault();
        var d = $(this).data();
        $('#groupForm [name=id]').val(d.id); $('#groupName').val(d.name);
        $.each({ '#groupFrom': d.from, '#groupTo': d.to }, function (sel, v) {
          v = v ? String(v) : '';
          if (v && !$(sel + ' option').filter(function () { return this.value === v; }).length) {
            $(sel).append($('<option>').val(v).text(v)); // keep an older class name
          }
          $(sel).val(v);
        });
        $('#groupFees').val(d.fees);
        $('#groupFormTitle').text('Edit Group'); $('#groupSave').text('Save Changes'); $('#groupCancel').removeClass('d-none');
        $('#groupName').focus();
      });
      $(document).on('click', '.delete-group', function (e) {
        e.preventDefault();
        var d = $(this).data();
        if (!confirm('Delete the "' + d.name + '" group?')) return;
        $.post('group-actions.php', { action: 'delete', id: d.id }, null, 'json')
          .done(function (r) { notify(r.message, r.success); if (r.success) setTimeout(function () { location.reload(); }, 900); })
          .fail(function () { notify('Could not delete the group.', false); });
      });
      $('#groupForm').on('submit', function (e) {
        e.preventDefault();
        $.post('group-actions.php', $(this).serialize() + '&action=save', null, 'json')
          .done(function (r) { notify(r.message, r.success); if (r.success) setTimeout(function () { location.reload(); }, 900); })
          .fail(function () { notify('Could not save the group.', false); });
      });
    });
  </script>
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
    $('.select2').select2({
      theme: 'bootstrap4',
    });
    $('.select2-multi').select2({
      multiple: true,
      theme: 'bootstrap4',
    });
    $('.drgpicker').daterangepicker({
      singleDatePicker: true,
      timePicker: false,
      showDropdowns: true,
      locale: {
        format: 'MM/DD/YYYY'
      }
    });
    $('.time-input').timepicker({
      'scrollDefault': 'now',
      'zindex': '9999' /* fix modal open */
    });
    /** date range picker */
    if ($('.datetimes').length) {
      $('.datetimes').daterangepicker({
        timePicker: true,
        startDate: moment().startOf('hour'),
        endDate: moment().startOf('hour').add(32, 'hour'),
        locale: {
          format: 'M/DD hh:mm A'
        }
      });
    }
    var start = moment().subtract(29, 'days');
    var end = moment();

    function cb(start, end) {
      $('#reportrange span').html(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'));
    }
    $('#reportrange').daterangepicker({
      startDate: start,
      endDate: end,
      ranges: {
        'Today': [moment(), moment()],
        'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
        'Last 7 Days': [moment().subtract(6, 'days'), moment()],
        'Last 30 Days': [moment().subtract(29, 'days'), moment()],
        'This Month': [moment().startOf('month'), moment().endOf('month')],
        'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
      }
    }, cb);
    cb(start, end);
    $('.input-placeholder').mask("00/00/0000", {
      placeholder: "__/__/____"
    });
    $('.input-zip').mask('00000-000', {
      placeholder: "____-___"
    });
    $('.input-money').mask("#,##0.00", {
      reverse: true
    });
    $('.input-phoneus').mask('(000) 000-0000');
    $('.input-mixed').mask('AAA 000-S0S');
    $('.input-ip').mask('0ZZ.0ZZ.0ZZ.0ZZ', {
      translation: {
        'Z': {
          pattern: /[0-9]/,
          optional: true
        }
      },
      placeholder: "___.___.___.___"
    });
    // editor
    var editor = document.getElementById('editor');
    if (editor) {
      var toolbarOptions = [
        [{
          'font': []
        }],
        [{
          'header': [1, 2, 3, 4, 5, 6, false]
        }],
        ['bold', 'italic', 'underline', 'strike'],
        ['blockquote', 'code-block'],
        [{
          'header': 1
        },
        {
          'header': 2
        }
        ],
        [{
          'list': 'ordered'
        },
        {
          'list': 'bullet'
        }
        ],
        [{
          'script': 'sub'
        },
        {
          'script': 'super'
        }
        ],
        [{
          'indent': '-1'
        },
        {
          'indent': '+1'
        }
        ], // outdent/indent
        [{
          'direction': 'rtl'
        }], // text direction
        [{
          'color': []
        },
        {
          'background': []
        }
        ], // dropdown with defaults from theme
        [{
          'align': []
        }],
        ['clean'] // remove formatting button
      ];
      var quill = new Quill(editor, {
        modules: {
          toolbar: toolbarOptions
        },
        theme: 'snow'
      });
    }
    // Example starter JavaScript for disabling form submissions if there are invalid fields
    (function () {
      'use strict';
      window.addEventListener('load', function () {
        // Fetch all the forms we want to apply custom Bootstrap validation styles to
        var forms = document.getElementsByClassName('needs-validation');
        // Loop over them and prevent submission
        var validation = Array.prototype.filter.call(forms, function (form) {
          form.addEventListener('submit', function (event) {
            if (form.checkValidity() === false) {
              event.preventDefault();
              event.stopPropagation();
            }
            form.classList.add('was-validated');
          }, false);
        });
      }, false);
    })();
  </script>
</body>

</html>