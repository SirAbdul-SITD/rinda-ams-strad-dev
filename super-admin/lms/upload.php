<?php require '../settings.php' ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Upload - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/select2.css">
  <link rel="stylesheet" href="../css/dropzone.css">
  <link rel="stylesheet" href="../css/uppy.min.css">
  <link rel="stylesheet" href="../css/jquery.steps.css">
  <link rel="stylesheet" href="../css/jquery.timepicker.css">
  <link rel="stylesheet" href="../css/quill.snow.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 8px;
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
              <p style="padding: 0%; margin: 0%;">
                <?= $full_name; ?>
              </p>
              <strong>
                <?= $account_type; ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item text-muted" href="#">Profile</a>
            <a class="dropdown-item text-muted" href="#">Settings</a>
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
            <h2 class="page-title">File Uploads</h2>
            <p class="lead text-muted"></p>

            <div class="col-md-12">
              <div class="card shadow mb-4">

                <div class="card-body">
<?php
                  $flash = $_SESSION['toast'] ?? null;
                  unset($_SESSION['toast']);
                  if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert">
                      <?= htmlspecialchars($flash['message']) ?>
                      <?php if ($flash['type'] === 'success'): ?> <a href="file-manager.php" class="alert-link">Open File Manager</a><?php endif; ?>
                    </div>
                  <?php endif;

                  $classes = $pdo->query("SELECT id, class FROM classes ORDER BY class ASC")->fetchAll(PDO::FETCH_ASSOC);
                  $subjects = $pdo->query("SELECT s.subject, s.class_id FROM subjects s ORDER BY s.subject ASC")->fetchAll(PDO::FETCH_ASSOC);
                  try {
                    $upload_types = $pdo->query("SELECT type FROM upload_type WHERE status = 'allowed' ORDER BY type ASC")->fetchAll(PDO::FETCH_COLUMN);
                  } catch (PDOException $e) {
                    $upload_types = [];
                  }
                  if (!$upload_types) {
                    $upload_types = ['Audio', 'Document', 'Picture', 'Video'];
                  }
                  $all_folders = $pdo->query("SELECT id, name, parent_id FROM folders ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
                  ?>
                  <form action="upload-item.php" method="POST" enctype="multipart/form-data" class="needs-validation" id="uploadForm" novalidate>

                    <div class="input-space">

                      <div class="form-group mb-3">
                        <label for="uploadTitle">Title</label>
                        <input type="text" id="uploadTitle" class="form-control"
                          placeholder="Name your upload" required name="name" maxlength="255">
                        <div class="invalid-feedback">Please enter a title.</div>
                      </div>

                      <!-- Class & Subject -->
                      <div class="form-row">
                        <div class="col-md-6 mb-3">
                          <label for="uploadClass">Class</label>
                          <select class="form-control" id="uploadClass" required name="class">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                              <option value="<?= htmlspecialchars($class['class']) ?>" data-id="<?= (int) $class['id'] ?>"><?= htmlspecialchars($class['class']) ?></option>
                            <?php endforeach; ?>
                          </select>
                          <div class="invalid-feedback">Please select a class.</div>
                        </div>

                        <div class="col-md-6 mb-3">
                          <label for="uploadSubject">Subject</label>
                          <select class="form-control" id="uploadSubject" required name="subject">
                            <option value="">Select a class first</option>
                          </select>
                          <div class="invalid-feedback">Please select a subject.</div>
                        </div>
                      </div>

                      <!-- Type & Folder -->
                      <div class="form-row">
                        <div class="col-md-6 mb-3">
                          <label for="uploadType">Type</label>
                          <select class="form-control" id="uploadType" required name="type">
                            <option value="">Select Type</option>
                            <?php foreach ($upload_types as $type): ?>
                              <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars($type) ?></option>
                            <?php endforeach; ?>
                          </select>
                          <div class="invalid-feedback">Please select a type.</div>
                        </div>

                        <div class="col-md-6 mb-3">
                          <label for="uploadFolder">Folder</label>
                          <select class="form-control" id="uploadFolder" name="folder">
                            <option value="">Main folder (no sub-folder)</option>
                            <?php
                            $print_folders = function ($parent, $depth) use (&$print_folders, $all_folders) {
                              foreach ($all_folders as $f) {
                                if ((string) $f['parent_id'] === (string) $parent) {
                                  echo '<option value="' . (int) $f['id'] . '">' . str_repeat('&nbsp;&nbsp;&nbsp;', $depth) . htmlspecialchars($f['name']) . '</option>';
                                  $print_folders($f['id'], $depth + 1);
                                }
                              }
                            };
                            $print_folders('', 0);
                            ?>
                          </select>
                          <small class="form-text text-muted">New folders can be created in the <a href="file-manager.php">File Manager</a>.</small>
                        </div>
                      </div>

                      <div class="mb-3">
                        <p class="mb-2">Permission</p>
                        <div class="form-row">
                          <div class="col-md-6">
                            <div class="custom-control custom-radio">
                              <input type="radio" class="custom-control-input" id="permPrivate"
                                name="permission" checked required value="private">
                              <label class="custom-control-label" for="permPrivate">Private</label>
                              <p class="text-muted"> Only I & management will be able to see this. </p>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="custom-control custom-radio mb-3">
                              <input type="radio" class="custom-control-input" id="permPublic"
                                name="permission" required value="public">
                              <label class="custom-control-label" for="permPublic">Public</label>
                              <p class="text-muted"> Others will be able to see this. </p>
                            </div>
                          </div>
                        </div>
                      </div>

                      <div class="form-row">
                        <div class="col-md-4">
                          <div class="form-group mb-3">
                            <p class="mb-3">Available To Teachers</p>
                            <div class="custom-control custom-switch">
                              <input type="checkbox" checked class="custom-control-input" id="forTeachers" name="for_teachers" value="1">
                              <label class="custom-control-label" for="forTeachers">Yes</label>
                            </div>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group mb-3">
                            <p class="mb-3">Available To Parents</p>
                            <div class="custom-control custom-switch">
                              <input type="checkbox" class="custom-control-input" id="forParents" name="for_parents" value="1">
                              <label class="custom-control-label" for="forParents">Yes</label>
                            </div>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group mb-3">
                            <p class="mb-3">Available To Students</p>
                            <div class="custom-control custom-switch">
                              <input type="checkbox" class="custom-control-input" id="forStudents" name="for_students" value="1">
                              <label class="custom-control-label" for="forStudents">Yes</label>
                            </div>
                          </div>
                        </div>
                      </div>

                      <!-- upload area -->
                      <div class="custom-file mb-3">
                        <input type="file" class="custom-file-input" id="uploadFile" required name="file">
                        <label class="custom-file-label" for="uploadFile">Choose file...</label>
                        <div class="invalid-feedback">Please select what to upload</div>
                      </div>
                      <small class="form-text text-muted">Maximum size 100MB (or the server's upload limit, if lower).</small>

                      <button class="btn btn-primary" style="margin-top: 15px; width: 100%;" type="submit">Submit Upload</button>
                    </div>
                  </form>
                  <script>
                    window.uploadSubjects = <?= json_encode($subjects, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                  </script>
                  <!-- Preview -->
                  <!-- <div class="dropzone-previews mt-3" id="file-previews"></div> -->
                  <!-- file preview template -->
                  <div class="d-none" id="uploadPreviewTemplate">
                    <div class="card mt-1 mb-0 shadow-none border">
                      <div class="p-2">
                        <div class="row align-items-center">
                          <div class="col-auto">
                            <img data-dz-thumbnail src="#" class="avatar-sm rounded bg-light" alt="">
                          </div>
                          <div class="col pl-0">
                            <a href="javascript:void(0);" class="text-muted font-weight-bold" data-dz-name></a>
                            <p class="mb-0" data-dz-size></p>
                          </div>
                          <div class="col-auto">
                            <!-- Button -->
                            <a href="" class="btn btn-link btn-lg text-muted" data-dz-remove>
                              <i class="dripicons-cross"></i>
                            </a>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div> <!-- .card-body -->
              </div> <!-- .card -->
            </div> <!-- .col -->
          </div>
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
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
  <script src='../js/jquery.mask.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <script src='../js/jquery.steps.min.js'></script>
  <script src='../js/jquery.validate.min.js'></script>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/dropzone.min.js'></script>
  <script src='../js/uppy.min.js'></script>
  <script src='../js/quill.min.js'></script>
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
    $('.input-money').mask("#.##0,00", {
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

  <script>
    // Subjects for the chosen class
    $('#uploadClass').on('change', function () {
      var classId = String($(this).find(':selected').data('id') || '');
      var $subject = $('#uploadSubject').empty();
      if (!classId) {
        $subject.append(new Option('Select a class first', ''));
        return;
      }
      var list = (window.uploadSubjects || []).filter(function (s) { return String(s.class_id) === classId; });
      $subject.append(new Option(list.length ? 'Select Subject' : 'No subjects for this class', ''));
      list.forEach(function (s) { $subject.append(new Option(s.subject, s.subject)); });
    });

    // Limit the file picker to the chosen type
    var acceptByType = {
      video: 'video/*,.mp4,.webm,.mov,.avi,.mkv,.m4v',
      audio: 'audio/*,.mp3,.wav,.ogg,.m4a,.aac',
      picture: 'image/*,.jpg,.jpeg,.png,.gif,.webp,.bmp',
      image: 'image/*,.jpg,.jpeg,.png,.gif,.webp,.bmp',
      document: '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.rtf,.odt,.ods,.odp'
    };
    $('#uploadType').on('change', function () {
      var accept = acceptByType[String($(this).val()).toLowerCase()];
      if (accept) { $('#uploadFile').attr('accept', accept); } else { $('#uploadFile').removeAttr('accept'); }
    });

    // Show the chosen file name
    $('#uploadFile').on('change', function () {
      var name = this.files && this.files.length ? this.files[0].name : 'Choose file...';
      $(this).next('.custom-file-label').text(name);
    });
  </script>

  <!-- <script>
      var uptarg = document.getElementById('drag-drop-area');
      if (uptarg)
      {
        var uppy = Uppy.Core().use(Uppy.Dashboard,
        {
          inline: true,
          target: uptarg,
          proudlyDisplayPoweredByUppy: false,
          theme: 'dark',
          width: 770,
          height: 210,
          plugins: ['Webcam']
        }).use(Uppy.Tus,
        {
          endpoint: '/file-manager/upload'
        });
        uppy.on('complete', (result) =>
        {
          console.log('Upload complete! We’ve uploaded these files:', result.successful)
        });
      }
    </script> -->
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
</body>

</html>