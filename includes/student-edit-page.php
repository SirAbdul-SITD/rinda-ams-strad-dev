<?php
/**
 * Edit Student, the same page in super-admin/academics and admin/academics: edit_student.php loads settings.php and
 * then this file. It saves through update-student-info.php (student_record_save in student-record.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/student-record.php';
require_once __DIR__ . '/form-tools.php';
require_once __DIR__ . '/ui.php';

$csrf = (string) ($_SESSION['csrf_token'] ?? '');
$portalDir = dirname((string) $_SERVER['SCRIPT_FILENAME'], 2);
$admission_no = $_POST['admission_no'] ?? $_GET['admission_no'] ?? ''; // from a button on another page, or a link
$student = null;
if (is_string($admission_no) && trim($admission_no) !== '') {
  require_once __DIR__ . '/student-number.php';
  $st = $pdo->prepare('SELECT * FROM students WHERE id = ?');
  $st->execute([student_id_by_number($pdo, $admission_no)]);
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
    $out .= "<textarea $attr rows=\"2\">" . $h(student_text((string) $student[$col], true)) . '</textarea>';
  } else {
    $value = $col === 'dob' ? student_dob_iso((string) $student['dob']) : student_text((string) $student[$col]); // one line, as the server compares it
    $out .= "<input $attr type=\"$type\" value=\"" . $h($value) . "\" $more>";
  }
  // What this page was opened with: the server then knows which boxes were changed here, and when somebody else changed one meanwhile.
  $out .= '<input type="hidden" name="was[' . $col . ']" value="' . $h(student_field_was($student, $col)) . '">';
  return $out . ($help !== '' ? '<small class="form-text text-muted">' . $help . '</small>' : '') . '</div>';
};
$second = '';
if ((int) ($student['2ndClass_id'] ?? 0) > 0) {
  $st = $pdo->prepare('SELECT TRIM(class) FROM classes WHERE id = ?');
  $st->execute([(int) $student['2ndClass_id']]);
  $second = (string) $st->fetchColumn();
}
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
  <style>
    .se-save{align-items:center;margin-top:0;background:var(--surface);border:1px solid var(--border);border-radius:var(--r-lg);padding:.75rem 1.5rem;box-shadow:var(--shadow-2)}
    .se-state{flex:1 1 auto;color:var(--text-2)}.se-save .btn{min-height:44px;min-width:10rem}
    #editStudent .block,#sePhoto{scroll-margin-top:calc(var(--top-h) + 1rem)}
    body .toasts{bottom:96px}/* above the Save bar */
    @media (max-width:767.98px){body .toasts{bottom:calc(var(--tabbar-h) + var(--safe-b) + 76px)}.se-save{margin:0 -1rem;border-width:1px 0 0;border-radius:0;padding:.5rem 1rem;box-shadow:none}.se-state{font-size:.875rem;flex:1 1 0;min-width:0}.se-save .btn{flex:0 0 auto}}
  </style>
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
                <p><?= $h($admission_no) ?>. Change what you need and press Save. Only boxes marked * must be filled.</p>
              </div>
              <div class="phead-actions">
                <a class="btn btn-outline-primary" href="student.php?admission_no=<?= $h(rawurlencode($admission_no)) ?>">Back to the profile</a>
              </div>
            </div>

            <nav class="chips se-jump" aria-label="Parts of this page">
              <a class="chip" href="#seStudent">Student</a>
              <a class="chip" href="#seContact">Contact and address</a>
              <a class="chip" href="#seHealth">Health</a>
              <a class="chip" href="#sePickup">Pick-up persons</a>
              <a class="chip" href="#sePhoto">Picture</a>
            </nav>

            <form id="editStudent" action="update-student-info.php" method="POST" novalidate data-guard>
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
              <input type="hidden" name="admission_no" id="admission_no" value="<?= $h($admission_no) ?>">

              <section class="block" id="seStudent">
                <header class="block-head"><h2>Student</h2></header>
                <div class="block-body">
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
                        <input type="hidden" name="was[class_id]" value="<?= $h(student_field_was($student, 'class_id')) ?>">
                        <small class="form-text text-muted"><?= $second !== '' ? 'Islamiyyah class: ' . $h($second) . '. ' : '' ?>The Islamiyyah class is changed on <a href="class_management.php">Class Management</a>.</small>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <section class="block" id="seContact">
                <header class="block-head"><h2>Contact and address</h2></header>
                <div class="block-body">
                  <div class="row">
                    <div class="col-md-6"><?= $box('phoneNumber', 'Phone Number', 'tel', 'maxlength="60"') ?></div>
                    <div class="col-md-6"><?= $box('email', 'Email', 'email') ?></div>
                    <div class="col-md-12"><?= $box('address', 'Residential Address', 'area') ?></div>
                    <div class="col-md-4"><?= $box('country', 'Country', 'select', student_options(STUDENT_COUNTRIES, $has('country'), 'Select Country')) ?></div>
                    <div class="col-md-4"><?= $box('state', 'State', 'select', student_options(STUDENT_STATES, $has('state'), 'Select State')) ?></div>
                    <div class="col-md-4"><?= $box('city', 'City', 'text', 'list="cityList" autocomplete="off"') ?><datalist id="cityList"></datalist></div>
                  </div>
                </div>
              </section>

              <section class="block" id="seHealth">
                <header class="block-head"><h2>Health</h2></header>
                <div class="block-body">
                  <div class="row">
                    <div class="col-md-4"><?= $box('bloodGroup', 'Blood Group', 'select', student_options(STUDENT_BLOOD_GROUPS, $has('bloodGroup'), 'Select Blood Group')) ?></div>
                    <div class="col-6 col-md-4"><?= $box('height', 'Height (cm)', 'text', 'inputmode="decimal" data-min="30" data-max="250"') ?></div>
                    <div class="col-6 col-md-4"><?= $box('weight', 'Weight (kg)', 'text', 'inputmode="decimal" data-min="2" data-max="250"') ?></div>
                    <div class="col-md-6"><?= $box('allergies', 'Allergies', 'area') ?></div>
                    <div class="col-md-6"><?= $box('disorder', 'Any learning difficulty?', 'area') ?></div>
                    <div class="col-md-12"><?= $box('health_info', 'All vital health information', 'area') ?></div>
                    <div class="col-md-6"><?= $box('likes', 'Likes', 'area') ?></div>
                    <div class="col-md-6"><?= $box('dislikes', 'Dislikes', 'area') ?></div>
                  </div>
                </div>
              </section>

              <section class="block" id="sePickup">
                <header class="block-head"><h2>Pick-up persons</h2><p>Who may collect this child</p></header>
                <div class="block-body">
                  <?php foreach ([1, 2, 3] as $n): ?>
                    <h3 class="h6 mb-2<?= $n > 1 ? ' mt-3' : '' ?>">Person <?= $n ?></h3>
                    <div class="row">
                      <div class="col-md-4"><?= $box("pickup_name$n", 'Full Name') ?></div>
                      <div class="col-md-4"><?= $box("pickup_relationship$n", 'Relationship') ?></div>
                      <div class="col-md-4"><?= $box("pickup_number$n", 'Phone Number', 'tel', 'maxlength="60"') ?></div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </section>
            </form>

            <section class="block" id="sePhoto">
              <header class="block-head"><h2>Profile picture</h2></header>
              <div class="block-body">
                <p>A new photo replaces the one on record. It is saved as soon as it is uploaded, without the Save button.</p>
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

            <div class="se-save form-actions is-sticky">
              <span class="se-state" id="seState" role="status"></span>
              <button type="submit" form="editStudent" class="btn btn-primary" id="seButton">Save changes</button>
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
  <script src="../js/dropzone.min.js"></script>
  <script src="../../includes/js/photo-dropzone.js"></script>
  <script>Dropzone.autoDiscover = false;</script>
  <?= form_script('form-guard') ?>
  <script>
    $(function () {
      var form = $('#editStudent'), state = document.getElementById('seState'), sending = false;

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
      function fields() { return form.find(':input[name]').not('[type=hidden]'); }
      function changed() { return fields().filter(function () { return this.value !== this.getAttribute('data-was'); }).length; }
      function allOk() {
        var first = null, n = 0;
        fields().each(function () {
          var text = check(this);
          clear(this);
          if (text) { wrong(this, text); first = first || this; n++; }
        });
        if (first) { first.focus(); say(n === 1 ? '1 box needs your attention' : n + ' boxes need your attention'); }
        return !first;
      }
      function say(text) { state.textContent = text; }
      function tell() { var n = changed(); say(n ? (n === 1 ? '1 change not saved yet' : n + ' changes not saved yet') : ''); }

      form.on('submit', function (e) {
        e.preventDefault();
        if (sending || !allOk()) return;
        if (!changed()) { say('Nothing was changed'); return; }
        sending = true;
        var sent = {}, button = $('#seButton').prop('disabled', true).text('Saving...');
        fields().each(function () { sent[this.name] = this.value; });
        $.ajax({ type: 'POST', url: form.attr('action'), data: form.serialize(), dataType: 'json' }).done(function (r) {
          if (!r || !r.success) { refused(r); return; }
          fields().each(function () {
            // What was typed while it was being saved is a new change.
            var typed = this.value !== sent[this.name], v = r.saved && r.saved[this.name] !== undefined ? String(r.saved[this.name]) : sent[this.name];
            if (!typed) this.value = v;
            this.setAttribute('data-was', v);
          });
          $.each(r.was || {}, function (name, v) { form.find('[name="was[' + name + ']"]').val(v); });
          rindaToast(r.message, 'ok');
          tell();
          if (!changed()) say('Saved');
          else setTimeout(function () { form[0].dispatchEvent(new Event('input', { bubbles: true })); }, 50); // typed while it was being saved: ui/rinda.js must not take the next press for the same one
        }).fail(function (x) { refused(x.responseJSON); }).always(function () { sending = false; button.prop('disabled', false).text('Save changes'); });
      });
      // The answer names the box that is wrong: say it there.
      function refused(r) {
        var text = (r && r.message) || 'The changes were not saved. Check your connection and try again.', box = r && r.field && document.getElementById(r.field);
        rindaToast(text, 'bad');
        if (r && r.now !== undefined && box) form.find('[name="was[' + r.field + ']"]').val(r.now); // seen now: saving again keeps the new value
        say('Not saved');
        if (box) { wrong(box, text); box.focus(); }
      }
      form.on('input change', ':input', function () { if (this.classList.contains('is-invalid')) clear(this); tell(); });
      fields().each(function () { this.setAttribute('data-was', form.find('[name="was[' + this.name + ']"]').val()); }); // also after Back, when the browser puts typed words in the boxes again
      window.addEventListener('pageshow', function () { setTimeout(tell, 50); });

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
