<?php
/**
 * Edit Student, the same page in super-admin/academics and admin/academics: edit_student.php loads settings.php and
 * then this file. It saves through update-student-info.php (student_record_save in student-record.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/student-record.php';
require_once __DIR__ . '/ui.php';

$csrf = (string) ($_SESSION['csrf_token'] ?? '');
$portalDir = dirname((string) $_SERVER['SCRIPT_FILENAME'], 2);
$admission_no = $_POST['admission_no'] ?? '';
$postedCsrf = $_POST['csrf_token'] ?? '';
$student = null;
// A list left open since an earlier sign-in sends an old token: open the list afresh.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_string($admission_no) && trim($admission_no) !== '' && is_string($postedCsrf) && $csrf !== '' && hash_equals($csrf, $postedCsrf)) {
  $st = $pdo->prepare('SELECT * FROM students WHERE admission_no = ? LIMIT 1');
  $st->execute([trim($admission_no)]);
  $student = $st->fetch(PDO::FETCH_ASSOC);
}
if (!$student) {
  header('Location: students.php');
  exit;
}
$admission_no = (string) $student['admission_no'];
$_SESSION['photo_id'] = (int) $student['id'];
$classes = $pdo->query('SELECT c.id, c.class FROM classes c INNER JOIN sections s ON c.section_id = s.id
    WHERE s.status = 1 AND c.status = 1 ORDER BY c.section_id + 0, c.class')->fetchAll(PDO::FETCH_KEY_PAIR);
$classNow = (int) $student['class_id'];
if ($classNow > 0 && !isset($classes[$classNow])) { // a class no longer in use stays chosen until another one is picked
  $st = $pdo->prepare('SELECT class FROM classes WHERE id = ?');
  $st->execute([$classNow]);
  $classes[$classNow] = ((string) $st->fetchColumn() ?: 'Class ' . $classNow) . ' (no longer in use)';
}

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$has = static fn(string $col): string => trim((string) ($student[$col] ?? ''));
// One box of the form. * stands only on what may not be left empty; a box that is empty on an old record does not stop the other changes.
$box = static function (string $col, string $label, string $type = 'text', string $more = '', string $help = '') use ($h, $has, $student): string {
  $need = in_array($col, ['firstName', 'lastName', 'gender', 'dob', 'class_id'], true);
  $attr = 'id="' . $col . '" name="' . $col . '" class="form-control"' . ($need && $has($col) !== '' ? ' data-need="1" aria-required="true"' : '');
  $out = '<div class="form-group"><label for="' . $col . '">' . $h($label) . ($need ? ' *' : '') . '</label>';
  if ($type === 'select') {
    $out .= "<select $attr>$more</select>";
  } elseif ($type === 'area') {
    $out .= "<textarea $attr rows=\"2\">" . $h($student[$col]) . '</textarea>';
  } else {
    $value = $col === 'dob' ? student_dob_iso((string) $student['dob']) : student_text((string) $student[$col]); // one line, as the server compares it
    $out .= "<input $attr type=\"$type\" value=\"" . $h($value) . "\" $more>";
  }
  return $out . ($help !== '' ? '<small class="form-text text-muted">' . $help . '</small>' : '') . '</div>';
};
$dobIso = student_dob_iso((string) $student['dob']);
$dobHelp = $dobIso === '' && $has('dob') !== '' ? 'On record now: ' . $h($has('dob')) . '. Choose the date to correct it.' : '';
if ($dobHelp !== '') {
  $student['dob'] = ''; // the box starts empty and may stay so
}
$fullName = trim($student['firstName'] . ' ' . $student['lastName']);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Edit Student | <?= $h($school_name ?: 'Rinda AMS') ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dropzone.css">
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
                <h1 class="page-title">Edit <?= $h($fullName !== '' ? $fullName : 'student') ?></h1>
                <p><a href="student.php?admission_no=<?= $h(rawurlencode($admission_no)) ?>">Back to the student's profile</a>. Only fields marked * must be filled.</p>
              </div>
            </div>

            <div class="card mb-4" id="editCard">
              <div class="card-body">
                <form id="editStudent" action="update-student-info.php" method="POST" novalidate>
                  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="admission_no" id="admission_no" value="<?= $h($admission_no) ?>">

                  <div id="wizard">
                    <h3>Student's info</h3>
                    <section>
                      <div class="row">
                        <div class="col-md-6"><?= $box('firstName', 'First Name') ?></div>
                        <div class="col-md-6"><?= $box('lastName', 'Last Name') ?></div>
                        <div class="col-md-6"><?= $box('gender', 'Gender', 'select', student_options(STUDENT_GENDERS, $has('gender'), $has('gender') === '' ? 'Select Gender' : null)) ?></div>
                        <div class="col-md-6"><?= $box('dob', 'Date of Birth', 'date', 'max="' . date('Y-m-d') . '"', $dobHelp) ?></div>
                        <div class="col-md-6"><?= $box('religion', 'Religion', 'select', student_options(STUDENT_RELIGIONS, $has('religion'), 'Select Religion')) ?></div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="class_id">Current Class *</label>
                            <select id="class_id" name="class_id" class="form-control"<?= $classNow > 0 ? ' data-need="1" aria-required="true"' : '' ?>>
                              <?php if ($classNow <= 0): ?><option value="<?= $h($has('class_id')) ?>">Select Class</option><?php endif; ?>
                              <?php foreach ($classes as $cid => $cname): ?>
                                <option value="<?= (int) $cid ?>"<?= (int) $cid === $classNow ? ' selected' : '' ?>><?= $h($cname) ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-6"><?= $box('phoneNumber', 'Phone Number', 'tel', 'maxlength="60"') ?></div>
                        <div class="col-md-6"><?= $box('email', 'Email', 'email') ?></div>
                        <div class="col-md-12"><?= $box('address', 'Residential Address', 'area') ?></div>
                        <div class="col-md-4"><?= $box('country', 'Country', 'select', student_options(STUDENT_COUNTRIES, $has('country'), 'Select Country')) ?></div>
                        <div class="col-md-4"><?= $box('state', 'State', 'select', student_options(STUDENT_STATES, $has('state'), 'Select State')) ?></div>
                        <div class="col-md-4"><?= $box('city', 'City', 'text', 'list="cityList" autocomplete="off"') ?><datalist id="cityList"></datalist></div>
                      </div>
                    </section>

                    <h3>Health</h3>
                    <section>
                      <div class="row">
                        <div class="col-md-4"><?= $box('bloodGroup', 'Blood Group', 'select', student_options(STUDENT_BLOOD_GROUPS, $has('bloodGroup'), 'Select Blood Group')) ?></div>
                        <div class="col-md-4"><?= $box('height', 'Height (cm)', 'text', 'inputmode="decimal" data-min="30" data-max="250"') ?></div>
                        <div class="col-md-4"><?= $box('weight', 'Weight (kg)', 'text', 'inputmode="decimal" data-min="2" data-max="250"') ?></div>
                        <div class="col-md-6"><?= $box('allergies', 'Allergies', 'area') ?></div>
                        <div class="col-md-6"><?= $box('disorder', 'Any learning difficulty?', 'area') ?></div>
                        <div class="col-md-12"><?= $box('health_info', 'All vital health information', 'area') ?></div>
                        <div class="col-md-6"><?= $box('likes', 'Likes', 'area') ?></div>
                        <div class="col-md-6"><?= $box('dislikes', 'Dislikes', 'area') ?></div>
                      </div>
                    </section>

                    <h3>Pick-up persons</h3>
                    <section>
                      <?php foreach ([1, 2, 3] as $n): ?>
                        <p class="mb-3">Person <?= $n ?></p>
                        <div class="row">
                          <div class="col-md-4"><?= $box("pickup_name$n", 'Full Name') ?></div>
                          <div class="col-md-4"><?= $box("pickup_relationship$n", 'Relationship') ?></div>
                          <div class="col-md-4"><?= $box("pickup_number$n", 'Phone Number', 'tel', 'maxlength="60"') ?></div>
                        </div>
                      <?php endforeach; ?>
                    </section>

                    <h3>Profile picture</h3>
                    <section>
                      <div class="form-group">
                        <p>A new photo replaces the one on record. It is saved as soon as it is uploaded.</p>
                        <div id="my-dropzone" class="dropzone">
                          <div class="dz-message needsclick">
                            <div class="circle circle-lg bg-primary">
                              <i class="fe fe-upload fe-24 text-white"></i>
                            </div>
                            <h5 class="text-muted mt-4">Drop file here or click to upload</h5>
                          </div>
                        </div>
                      </div>
                    </section>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Notifications modal -->
      <?php if (is_file($portalDir . '/includes/attention.php')) { require_once $portalDir . '/includes/attention.php'; echo attention_modal_html($pdo ?? null); } ?>
    </main>
  </div>

  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/daterangepicker.js"></script>
  <script src="../js/jquery.stickOnScroll.js"></script>
  <script src="../js/apps.js"></script>
  <script src="../js/ng-cities.js"></script>
  <script src="../js/jquery.steps.min.js"></script>
  <script src="../js/dropzone.min.js"></script>
  <script src="../../includes/js/photo-dropzone.js"></script>
  <script>Dropzone.autoDiscover = false;</script>
  <script>
    $(function () {
      var form = $('#editStudent'), sending = false;

      function wrong(box, text) {
        clear(box);
        box.classList.add('is-invalid');
        box.setAttribute('aria-invalid', 'true');
        $('<div class="invalid-feedback d-block" role="alert"></div>').text(text).insertAfter(box);
      }
      function clear(box) {
        box.classList.remove('is-invalid');
        box.removeAttribute('aria-invalid');
        $(box).siblings('.invalid-feedback').remove();
      }
      // What is wrong with one box, or ''. What was already on record is never questioned.
      function check(box) {
        var v = box.value.trim(), label = $('label[for="' + box.id + '"]').text().replace(/\s*\*$/, '').toLowerCase();
        if (!v) return box.getAttribute('data-need') && box.getAttribute('data-was') ? 'Please ' + (box.tagName === 'SELECT' ? 'choose' : 'enter') + ' the ' + label + '.' : '';
        if (box.value === box.getAttribute('data-was')) return '';
        if (box.type === 'email' && !box.checkValidity()) return 'Please enter a valid email address.';
        if (box.type === 'date' && !box.checkValidity()) return 'Please enter a correct date of birth. It cannot be in the future.';
        if (box.type === 'tel' && (/[^\d\s+().\/-]/.test(v) || v.replace(/\D/g, '').length < 7)) return 'Please enter a real phone number, like 08031234567.';
        if (box.hasAttribute('data-min')) {
          var n = Number(v.replace(/\s*(cm|kg)\.?$/i, ''));
          if (!(n >= box.getAttribute('data-min') && n <= box.getAttribute('data-max'))) return 'Please enter a number from ' + box.getAttribute('data-min') + ' to ' + box.getAttribute('data-max') + '.';
        }
        return '';
      }
      function stepOk(index) {
        var first = null;
        $('#wizard-p-' + index).find(':input[name]').each(function () {
          var text = check(this);
          clear(this);
          if (text) { wrong(this, text); first = first || this; }
        });
        if (first) first.focus();
        return !first;
      }
      function remember() { form.find(':input[name]').each(function () { this.setAttribute('data-was', this.value); }); }

      $('#wizard').steps({
        headerTag: 'h3',
        bodyTag: 'section',
        transitionEffect: 'slideLeft',
        titleTemplate: '<span class="number">#index#.</span><span class="step-of">Step #index# of 4:</span> #title#',
        labels: { finish: 'Save changes' },
        enableAllSteps: true, // a record that exists: go straight to any step and save from there
        showFinishButtonAlways: true,
        onStepChanging: function (event, now, next) { return next < now || stepOk(now); },
        onStepChanged: function () {
          var top = $('#editCard').offset().top - 80;
          if (window.scrollY > top) window.scrollTo(0, top);
        },
        onFinishing: function (event, now) { return !sending && stepOk(now); },
        onFinished: function () {
          sending = true;
          var button = $('#wizard a[href="#finish"]').addClass('is-busy');
          $.ajax({ type: 'POST', url: form.attr('action'), data: form.serialize(), dataType: 'json' }).done(function (r) {
            if (r && r.success) { $.each(r.saved || {}, function (id, v) { $('#' + id).val(v); }); remember(); rindaToast(r.message, 'ok'); } else { refused(r); }
          }).fail(function (x) { refused(x.responseJSON); }).always(function () { sending = false; button.removeClass('is-busy'); });
        }
      });
      // The answer names the box that is wrong: go back to its step and say it there.
      function refused(r) {
        var text = (r && r.message) || 'The changes were not saved. Check your connection and try again.';
        rindaToast(text, 'bad');
        var box = r && r.field && document.getElementById(r.field);
        if (!box) return;
        var step = $(box).closest('[id^="wizard-p-"]').attr('id');
        if (step) $('#wizard-t-' + step.replace('wizard-p-', '')).trigger('click');
        setTimeout(function () { wrong(box, text); box.focus(); }, 450);
      }
      form.on('submit', function (e) { e.preventDefault(); });
      form.on('input change', '.is-invalid', function () { clear(this); });
      remember();

      function cities() {
        var list = $('#cityList').empty();
        (citiesByState[$('#state').val()] || []).forEach(function (c) { list.append($('<option>').attr('value', c)); });
      }
      $('#state').on('change', cities);
      cities();

      // Photo upload (iPhone HEIC photos are converted to JPG)
      rindaPhotoDropzone('#my-dropzone', {
        params: { csrf_token: <?= json_encode($csrf) ?>, admission_no: <?= json_encode($admission_no) ?>, student_id: <?= (int) $student['id'] ?> }
      });
    });
  </script>
</body>

</html>
