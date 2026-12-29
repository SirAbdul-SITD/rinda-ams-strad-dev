<?php
/**
 * Add Parent, the same page in super-admin/academics and admin/academics: add_parent.php loads settings.php and
 * then this file. It saves through register_parent.php (parent_register in parent-record.php).
 * ?student_id=.. (from a student's parents page): the new parent is linked to that child as well.
 */
declare(strict_types=1);

require_once __DIR__ . '/student-record.php';
require_once __DIR__ . '/parent-record.php';
require_once __DIR__ . '/ui.php';

$portalDir = dirname((string) $_SERVER['SCRIPT_FILENAME'], 2);
$for = null;
if (!empty($_GET['student_id'])) {
  $st = $pdo->prepare("SELECT id, TRIM(CONCAT(COALESCE(firstName, ''), ' ', COALESCE(lastName, ''))) AS name FROM students WHERE id = ?");
  $st->execute([(int) $_GET['student_id']]);
  $for = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Add Parent | <?= $h($school_name ?: 'Rinda AMS') ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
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
        <div class="row">
          <div class="col-12 col-xl-10">
            <div class="phead">
              <div>
                <h1 class="page-title">Add parent<?= $for ? ' for ' . $h($for['name']) : '' ?></h1>
                <p><?php if ($for): ?><a href="manage_parents.php?id=<?= (int) $for['id'] ?>">Back to the student's parents</a><?php else: ?><a href="parents.php">Back to the parents list</a><?php endif; ?></p>
              </div>
            </div>

            <div class="alert alert-danger" id="addError" role="alert" hidden><span></span> <a class="alert-link" hidden></a></div>

            <form id="registrationForm" class="card mb-4" novalidate>
              <div class="card-body">
                <?php if ($for): ?>
                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label for="relationship">Relationship to <?= $h($for['name']) ?> *</label>
                      <select id="relationship" name="relationship" class="form-control" required><?= student_options(PARENT_RELATIONS, '', 'Choose') ?></select>
                    </div>
                  </div>
                <?php endif; ?>
                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label for="firstName">First Name *</label>
                    <input id="firstName" name="firstName" type="text" class="form-control" maxlength="100" required>
                  </div>
                  <div class="form-group col-md-6">
                    <label for="lastName">Last Name *</label>
                    <input id="lastName" name="lastName" type="text" class="form-control" maxlength="100" required>
                  </div>
                  <div class="form-group col-md-6">
                    <label for="phoneNumber">Phone Number</label>
                    <input id="phoneNumber" name="phoneNumber" type="tel" class="form-control" maxlength="60" aria-describedby="signinHelp">
                  </div>
                  <div class="form-group col-md-6">
                    <label for="email">Email Address</label>
                    <input id="email" name="email" type="email" class="form-control" maxlength="255" aria-describedby="signinHelp">
                  </div>
                  <p class="col-12 small text-muted" id="signinHelp">Enter the phone number, the email address or both. The parent signs in to the parent portal with either one. A parent without email gets a sign-in slip from you.</p>
                </div>
                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label for="address">Current Address</label>
                    <input id="address" name="address" type="text" class="form-control">
                  </div>
                  <div class="form-group col-md-3">
                    <label for="state">Current State</label>
                    <select id="state" name="state" class="form-control"><?= student_options(STUDENT_STATES, '', 'Select State') ?></select>
                  </div>
                  <div class="form-group col-md-3">
                    <label for="city">City</label>
                    <select id="city" name="city" class="form-control"><option value="">Select City</option></select>
                  </div>
                  <div class="form-group col-md-6">
                    <label for="state_of_origin">State of Origin</label>
                    <select id="state_of_origin" name="state_of_origin" class="form-control"><?= student_options(STUDENT_STATES, '', 'Select State') ?></select>
                  </div>
                  <div class="form-group col-md-6">
                    <label for="occupation">Job description</label>
                    <input id="occupation" name="occupation" type="text" class="form-control" maxlength="255">
                  </div>
                  <div class="form-group col-md-6">
                    <label for="office_address">Office Address</label>
                    <textarea id="office_address" name="office_address" class="form-control" rows="2"></textarea>
                  </div>
                  <div class="form-group col-md-6">
                    <label for="ps">Parenting style adopted at home</label>
                    <textarea id="ps" name="ps" class="form-control" rows="2"></textarea>
                  </div>
                </div>
              </div>
              <div class="card-footer text-right">
                <a class="btn btn-secondary mr-2" href="<?= $for ? 'manage_parents.php?id=' . (int) $for['id'] : 'parents.php' ?>">Cancel</a>
                <button id="submitBtn" class="btn btn-primary" type="submit"><?= $for ? 'Add and link parent' : 'Add parent' ?></button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Notifications modal -->
      <?php if (is_file($portalDir . '/includes/attention.php')) { require_once $portalDir . '/includes/attention.php'; echo attention_modal_html($pdo ?? null); } ?>
    </main>
  </div>

  <script src="../js/jquery.min.js"></script>
  <?php include $portalDir . '/csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/daterangepicker.js"></script>
  <script src="../js/jquery.stickOnScroll.js"></script>
  <script src="../js/apps.js"></script>
  <script src="../js/ng-cities.js"></script>
  <script>
    (function () {
      var form = document.getElementById('registrationForm'), button = document.getElementById('submitBtn'), error = document.getElementById('addError');
      var childId = <?= $for ? (int) $for['id'] : 0 ?>; // the student to link the new parent to
      document.getElementById('state').addEventListener('change', function () { populateCities(this, document.getElementById('city')); });

      function refuse(text, parent, field) {
        error.hidden = false;
        error.querySelector('span').textContent = text;
        var link = error.querySelector('a');
        link.hidden = !parent;
        if (parent) {
          link.textContent = childId ? 'Link an existing parent instead' : 'Open ' + (parent.name || 'this parent');
          link.href = childId ? 'manage_parents.php?id=' + childId : 'parent.php?parent_id=' + parent.id;
        }
        var box = field && document.getElementById(field);
        if (box) { box.classList.add('is-invalid'); box.focus(); } else { error.scrollIntoView({ block: 'center' }); }
        button.disabled = false;
      }
      form.addEventListener('input', function (e) { e.target.classList.remove('is-invalid'); });
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var empty = [].find.call(form.querySelectorAll('[required]'), function (x) { return !x.value.trim(); });
        if (empty) {
          var name = form.querySelector('label[for="' + empty.id + '"]').textContent.replace(/\s*\*$/, '').toLowerCase();
          refuse(empty.id === 'relationship' ? 'Please choose the relationship.' : 'Please enter the ' + name + '.', null, empty.id);
          return;
        }
        if (!form.phoneNumber.value.trim() && !form.email.value.trim()) {
          refuse('Please enter a phone number or an email address. The parent signs in with it.', null, 'phoneNumber');
          return;
        }
        button.disabled = true;
        error.hidden = true;
        var data = new FormData(form);
        fetch('register_parent.php', { method: 'POST', body: data }).then(function (r) { return r.json(); }).then(function (r) {
          if (!r.success) { refuse(r.message || 'The parent was not saved. Please try again.', r.parent, r.field); return; }
          if (!childId) { location.href = 'parents.php'; return; } // the list says how the parent signs in
          var link = new FormData();
          link.append('id', childId);
          link.append('parent_id', r.id);
          link.append('relationship', data.get('relationship'));
          return fetch('proccess_link.php', { method: 'POST', body: link }).then(function (x) { return x.json(); }).catch(function () { return { success: false }; }).then(function (l) {
            if (!l.success) { rindaToast('The parent was added but not linked. Use Link existing parent to link them.', 'bad'); }
            setTimeout(function () { location.href = 'manage_parents.php?id=' + childId; }, l.success ? 0 : 2500);
          });
        }).catch(function () { refuse('The parent was not saved. Check your connection and try again.'); });
      });
    })();
  </script>
</body>

</html>
