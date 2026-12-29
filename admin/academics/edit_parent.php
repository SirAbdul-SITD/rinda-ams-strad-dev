<?php
// Admin > Parents > Edit: only when the super admin allows it (Settings > Permissions).
require_once '../settings.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';

if (!admin_can($pdo, 'edit_parents')) {
    $_SESSION['parent_flash'] = 'Editing parent details is not allowed for admins. Ask the super admin to allow it in Settings > Permissions.';
    $pid = (int) ($_POST['parent_id'] ?? $_GET['parent_id'] ?? 0);
    header('Location: ' . ($pid > 0 ? 'parent.php?parent_id=' . $pid : 'parents.php'));
    exit;
}

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$states = ['FCT', 'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River',
    'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi',
    'Kwara', 'Lagos', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto', 'Taraba',
    'Yobe', 'Zamfara'];
require_once __DIR__ . '/../../includes/parent-record.php';
$roles = ['Father', 'Mother', 'Guardian', 'Parent'];

$parent_id = (int) ($_POST['parent_id'] ?? $_GET['parent_id'] ?? 0);
$errors = $samePhone = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Invalid session. Please refresh and try again.';
    }
    $st = $pdo->prepare('SELECT * FROM parents WHERE id = ?');
    $st->execute([$parent_id]);
    $old = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $in = []; // a box the form does not send keeps what is saved
    foreach (['firstName' => 100, 'lastName' => 100, 'email' => 255, 'phoneNumber' => 200, 'address' => 5000, 'state' => 100,
              'city' => 255, 'state_of_origin' => 100, 'occupation' => 255, 'office_address' => 2500, 'ps' => 5000, 'role' => 50] as $k => $max) {
        $in[$k] = mb_substr(trim((string) ($_POST[$k] ?? $old[$k] ?? '')), 0, $max);
    }
    $in['status'] = (string) ($_POST['status'] ?? $old['status'] ?? '1') === '0' ? 0 : 1;

    if ($old) {
        $errors = array_merge($errors, parent_edit_changed($old, $in, $_POST['seen'] ?? null), parent_edit_errors($pdo, $old, $in));
        $samePhone = parent_edit_same_phone($pdo, $old, $in, $_POST['same_phone'] ?? '');
        if ($samePhone && !$errors) {
            $errors[] = 'Another parent already has this phone number. Nothing is saved yet: please look at the phone number below.';
        }
    }
    if ($in['role'] !== '' && !in_array($in['role'], $roles, true) && $in['role'] !== trim((string) ($old['role'] ?? ''))) {
        $in['role'] = 'Parent';
    }

    if (!$errors) {
        try {
            if (!$errors) {
                $stmt = $pdo->prepare('UPDATE parents SET firstName = ?, lastName = ?, email = ?, phoneNumber = ?, address = ?,
                    state = ?, city = ?, state_of_origin = ?, occupation = ?, office_address = ?, ps = ?, role = ?, status = ?
                    WHERE id = ?');
                $stmt->execute([$in['firstName'], $in['lastName'], $in['email'] ?: null, $in['phoneNumber'], $in['address'] ?: null,
                    $in['state'] ?: null, $in['city'] ?: null, $in['state_of_origin'] ?: null, $in['occupation'] ?: null,
                    $in['office_address'] ?: null, $in['ps'] ?: null, $in['role'] ?: null, $in['status'], $parent_id]);
                if ($in['phoneNumber'] !== trim((string) $old['phoneNumber'])) {
                    require_once __DIR__ . '/../../includes/parent-signin.php';
                    parent_phone_changed($pdo, $old, $in['phoneNumber']);
                }
                $_SESSION['parent_flash'] = $in['status'] === 1
                    ? 'Parent details updated.'
                    : 'Parent marked inactive. They are kept under Inactive, where you can open them and switch them on again.';
                header('Location: ' . ($in['status'] === 1 ? 'parent.php?parent_id=' . $parent_id : 'parents.php?show=inactive'));
                exit;
            }
        } catch (PDOException $e) {
            error_log('edit_parent.php: ' . $e->getMessage());
            $errors[] = 'Could not save the changes. Please try again.';
        }
    }
}

$parent = null;
if ($parent_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM parents WHERE id = ?');
    $stmt->execute([$parent_id]);
    $parent = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
if (!$parent) {
    header('Location: parents.php');
    exit;
}
$seen = parent_edit_stamp($parent); // the parent can correct their own details in the parent portal
// After a failed save, show what was typed
if ($errors && isset($in)) {
    $parent = array_merge($parent, $in);
}
$v = fn($k) => $h($parent[$k] ?? '');
$need = fn($k) => trim((string) ($parent[$k] ?? '')) !== '' ? ' required' : ''; // empty on an old record: the rest can still be saved

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Edit Parent - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <!-- Include Dropzone.js library -->

  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/select2.css">
  <link rel="stylesheet" href="../css/dropzone.css">
  <link rel="stylesheet" href="../css/uppy.min.css">
  <link rel="stylesheet" href="../css/jquery.timepicker.css">
  <link rel="stylesheet" href="../css/quill.snow.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card {
      border-radius: 8px;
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
      <div class="col-12 col-lg-10">
        <a href="parent.php?parent_id=<?= (int) $parent_id ?>" class="text-muted small"><span class="fe fe-arrow-left mr-1"></span>Back to parent</a>
        <h3 class="page-title mt-1">Edit Parent: <?= $h(($parent['firstName'] ?? '') . ' ' . ($parent['lastName'] ?? '')) ?></h3>

        <?php if ($errors): ?>
          <div class="alert alert-danger"><?= implode('<br>', array_map($h, $errors)) ?></div>
        <?php endif; ?>

        <form method="post" class="card shadow my-3">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="parent_id" value="<?= (int) $parent_id ?>">
          <input type="hidden" name="save" value="1">
          <input type="hidden" name="seen" value="<?= $seen ?>">
          <div class="card-body">
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="firstName">First Name *</label>
                <input class="form-control" id="firstName" name="firstName"<?= $need('firstName') ?> maxlength="100" value="<?= $v('firstName') ?>">
              </div>
              <div class="form-group col-md-6">
                <label for="lastName">Last Name *</label>
                <input class="form-control" id="lastName" name="lastName"<?= $need('lastName') ?> maxlength="100" value="<?= $v('lastName') ?>">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="email">Email</label>
                <input type="<?= $v('email') === '' || filter_var($parent['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'text' ?>" class="form-control" id="email" name="email" maxlength="255" value="<?= $v('email') ?>">
                <small class="form-text text-muted">Used for fee reminders and other emails. The parent can sign in with the email or the phone number: one of the two is needed.</small>
              </div>
              <div class="form-group col-md-6">
                <label for="phoneNumber">Phone Number</label>
                <input class="form-control" id="phoneNumber" name="phoneNumber" type="tel" maxlength="200" value="<?= $v('phoneNumber') ?>">
                <?= parent_edit_same_phone_box($samePhone, (string) $parent['phoneNumber']) ?>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group col-md-4">
                <label for="role">Relationship</label>
                <select class="custom-select" id="role" name="role">
                  <option value="">—</option>
                  <?php if (!empty($parent['role']) && !in_array($parent['role'], $roles, true)): ?>
                    <option value="<?= $v('role') ?>" selected><?= $v('role') ?></option>
                  <?php endif; ?>
                  <?php foreach ($roles as $r): ?>
                    <option value="<?= $h($r) ?>"<?= ($parent['role'] ?? '') === $r ? ' selected' : '' ?>><?= $h($r) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group col-md-4">
                <label for="occupation">Occupation</label>
                <input class="form-control" id="occupation" name="occupation" maxlength="255" value="<?= $v('occupation') ?>">
              </div>
              <div class="form-group col-md-4">
                <label for="status">Status</label>
                <select class="custom-select" id="status" name="status">
                  <option value="1"<?= (int) ($parent['status'] ?? 1) === 1 ? ' selected' : '' ?>>Active</option>
                  <option value="0"<?= (int) ($parent['status'] ?? 1) !== 1 ? ' selected' : '' ?>>Inactive (cannot sign in)</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label for="address">Home Address</label>
              <textarea class="form-control" id="address" name="address" rows="2"><?= $v('address') ?></textarea>
            </div>
            <div class="form-row">
              <div class="form-group col-md-4">
                <label for="state">State of Residence</label>
                <select class="custom-select" id="state" name="state">
                  <option value="">Select State</option>
                  <?php foreach ($states as $st): ?>
                    <option value="<?= $h($st) ?>"<?= ($parent['state'] ?? '') === $st ? ' selected' : '' ?>><?= $h($st) ?></option>
                  <?php endforeach; ?>
                  <?php if (!empty($parent['state']) && !in_array($parent['state'], $states, true)): ?>
                    <option value="<?= $v('state') ?>" selected><?= $v('state') ?></option>
                  <?php endif; ?>
                </select>
              </div>
              <div class="form-group col-md-4">
                <label for="city">City</label>
                <input class="form-control" id="city" name="city" maxlength="255" value="<?= $v('city') ?>">
              </div>
              <div class="form-group col-md-4">
                <label for="state_of_origin">State of Origin</label>
                <select class="custom-select" id="state_of_origin" name="state_of_origin">
                  <option value="">Select State</option>
                  <?php foreach ($states as $st): ?>
                    <option value="<?= $h($st) ?>"<?= ($parent['state_of_origin'] ?? '') === $st ? ' selected' : '' ?>><?= $h($st) ?></option>
                  <?php endforeach; ?>
                  <?php if (!empty($parent['state_of_origin']) && !in_array($parent['state_of_origin'], $states, true)): ?>
                    <option value="<?= $v('state_of_origin') ?>" selected><?= $v('state_of_origin') ?></option>
                  <?php endif; ?>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label for="office_address">Office Address</label>
              <textarea class="form-control" id="office_address" name="office_address" rows="2"><?= $v('office_address') ?></textarea>
            </div>
            <div class="form-group">
              <label for="ps">Parenting style adopted at home</label>
              <textarea class="form-control" id="ps" name="ps" rows="2"><?= $v('ps') ?></textarea>
            </div>
          </div>
          <div class="card-footer text-right">
            <a href="parent.php?parent_id=<?= (int) $parent_id ?>" class="btn btn-secondary mr-2">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
      </div> <!-- .container-fluid -->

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
  <script src="../js/d3.min.js"></script>
  <script src="../js/topojson.min.js"></script>
  <script src="../js/datamaps.all.min.js"></script>
  <script src="../js/datamaps-zoomto.js"></script>
  <script src="../js/datamaps.custom.js"></script>
  <script src="../js/Chart.min.js"></script>
  <script>
    /* defind global options */
    Chart.defaults.global.defaultFontFamily = base.defaultFontFamily;
    Chart.defaults.global.defaultFontColor = colors.mutedColor;
  </script>
  <script src="../js/gauge.min.js"></script>
  <script src="../js/jquery.sparkline.min.js"></script>
  <script src="../js/apexcharts.min.js"></script>
  <script src="../js/apexcharts.custom.js"></script>
  <script src='../js/jquery.mask.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <!-- <script src='../js/jquery.step.min.js'></script> -->
  <script src='../js/jquery.validate.min.js'></script>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/dropzone.min.js'></script>
  <script src='../js/uppy.min.js'></script>
  <script src='../js/quill.min.js'></script>
  <script>
    function toggleParentInfo(type) {
      var parentInfo = document.getElementById(type + 'Info');
      var checkbox = document.getElementById('customSwitch' + (type === 'father' ? 1 : (type === 'mother' ? 2 : 3)));
      var label = document.getElementById(type + 'Label');

      if (checkbox.checked) {
        // Add animation to slide down the parent info section
        $(parentInfo).slideDown();
        label.innerText = 'No';
      } else {
        // Add animation to slide up the parent info section
        $(parentInfo).slideUp();
        label.innerText = 'Yes';
      }
    }

    function toggleClassInfo(type) {
      var classInfo = document.getElementById(type + 'Info');
      var checkbox = document.getElementById('customSwitch4');
      var label = document.getElementById(type + 'Label');

      if (checkbox.checked) {
        // Add animation to slide down the parent info section
        $(classInfo).slideDown();
        label.innerText = 'No';
      } else {
        // Add animation to slide up the parent info section
        $(classInfo).slideUp();
        label.innerText = 'Yes';
      }
    }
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
    var uptarg = document.getElementById('drag-drop-area');
    if (uptarg) {
      var uppy = Uppy.Core().use(Uppy.Dashboard, {
        inline: true,
        target: uptarg,
        proudlyDisplayPoweredByUppy: false,
        theme: 'dark',
        width: 770,
        height: 210,
        plugins: ['Webcam']
      }).use(Uppy.Tus, {
        endpoint: 'https://master.tus.io/files/'
      });
      uppy.on('complete', (result) => {
        console.log('Upload complete! We’ve uploaded these files:', result.successful)
      });
    }
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
