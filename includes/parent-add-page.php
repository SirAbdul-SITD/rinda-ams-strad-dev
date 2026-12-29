<?php
/**
 * Add Parent, the same page in super-admin/academics and admin/academics: add_parent.php loads settings.php and
 * then this file. It saves through register_parent.php (parent_register in parent-record.php).
 * Children are chosen on the same page (parent-children.php) and linked in the same save.
 * ?student_id=.. (from a student's parents page): that child is chosen already.
 * ?application=.. (super-admin only): the father and the mother of an accepted application (parent-from-application.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/student-record.php';
require_once __DIR__ . '/parent-record.php';
require_once __DIR__ . '/parent-children.php';
require_once __DIR__ . '/ui.php';

$portalDir = dirname((string) $_SERVER['SCRIPT_FILENAME'], 2);
$for = null;
if (!empty($_GET['student_id'])) {
  $st = $pdo->prepare("SELECT id, TRIM(CONCAT(COALESCE(firstName, ''), ' ', COALESCE(lastName, ''))) AS name FROM students WHERE id = ?");
  $st->execute([(int) $_GET['student_id']]);
  $for = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
$app = null;
$appNote = '';
if (basename($portalDir) === 'super-admin' && is_string($_GET['application'] ?? null) && $_GET['application'] !== '') { // the admin portal has no applications
  require_once __DIR__ . '/parent-from-application.php';
  $app = parent_application($pdo, $_GET['application'], $for ? (int) $for['id'] : 0);
  if (!$app) {
    $appNote = 'That application was not found. You can still type the details below.';
  } elseif (!$app['admitted']) {
    $appNote = 'This application is not accepted yet. Grant admission first, then add the parents from it.';
    $app = null;
  } elseif (!$app['child']) {
    $appNote = 'The student record of this application was not found by name and date of birth. Please choose the child below.';
  }
}
$picked = $for ? parent_child_rows($pdo, [(int) $for['id']]) : ($app && $app['child'] ? [$app['child']] : []);
$picked = array_map(static fn($k) => array_diff_key($k, ['parent_ids' => 1]), array_values($picked));
$json = static fn($v): string => json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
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
  <?= parent_child_css() ?>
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

            <?php if ($app && !empty($_SESSION['parent_flash'])): ?>
              <div class="alert alert-success" role="status"><?= $h($_SESSION['parent_flash']) . parent_flash_slip((string) $_SESSION['parent_flash']) ?></div>
              <?php unset($_SESSION['parent_flash']); ?>
            <?php endif; ?>
            <?php if ($appNote !== ''): ?><div class="alert alert-info" role="note"><?= $h($appNote) ?></div><?php endif; ?>
            <?= $app ? parent_application_box($app) : '' ?>


            <form id="registrationForm" class="card mb-4" novalidate>
              <div class="card-body">
                <h2 class="h5"><?= $for || $app ? 'Child' : 'Children' ?></h2>
                <div class="form-group">
                  <label for="childFind"><?= $for || $app ? 'Another child of this parent' : 'Find a child by name or admission number' ?></label>
                  <div class="kid-find">
                    <input id="childFind" type="search" class="form-control" maxlength="80" autocomplete="off" placeholder="Name or admission number" aria-describedby="childHelp">
                    <div class="kid-hits" id="childHits" aria-live="polite"></div>
                  </div>
                  <small class="form-text text-muted" id="childHelp">The parent sees the results, fees and messages of these children. You can also add children later.</small>
                </div>
                <div id="childList" class="mb-4"></div>
                <h2 class="h5">Parent</h2>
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
                <div class="alert alert-danger text-left" id="addError" role="alert" hidden><span></span> <a class="alert-link" hidden></a> <button type="button" class="btn btn-sm btn-primary mt-2" id="linkThere" hidden></button></div>
                <a class="btn btn-secondary mr-2" href="<?= $for || $app && $app['child'] ? 'manage_parents.php?id=' . (int) ($for['id'] ?? $app['child']['id']) : 'parents.php' ?>"><?= $app ? 'Close' : 'Cancel' ?></a>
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
  <?= parent_child_script() ?>
  <script>
    (function () {
      var form = document.getElementById('registrationForm'), button = document.getElementById('submitBtn'), error = document.getElementById('addError');
      var childId = <?= $for && !$app ? (int) $for['id'] : 0 ?>; // opened from this child's parents page
      var people = <?= $json($app ? array_map(static fn($p) => ['name' => $p['name'], 'fields' => $p['fields']], $app['people']) : (object) []) ?>, app = <?= $json($app['ref'] ?? '') ?>;
      var list = document.getElementById('childList'), relations = <?= $json(PARENT_RELATIONS) ?>, there = document.getElementById('linkThere');

      function addChild(k) {
        if (list.querySelector('[data-child="' + k.id + '"]')) { rindaToast(k.name + ' is chosen already.', 'bad'); return; }
        var row = document.createElement('div'), text = document.createElement('span'), name = document.createElement('strong'), more = document.createElement('small');
        row.className = 'kid-row'; row.dataset.child = k.id; row.dataset.name = k.name;
        name.textContent = k.name; more.textContent = rindaChildText(k); text.append(name, more);
        var id = document.createElement('input'); id.type = 'hidden'; id.name = 'child[]'; id.value = k.id;
        var as = document.createElement('select'); as.name = 'child_as[]'; as.id = 'childAs' + k.id; as.className = 'form-control'; as.setAttribute('aria-label', 'Relationship to ' + k.name);
        as.appendChild(new Option('Relationship *', ''));
        relations.forEach(function (r) { as.appendChild(new Option(r, r)); });
        var first = list.querySelector('select'); if (first) { as.value = first.value; } // brothers and sisters: mostly the same
        var off = document.createElement('button'); off.type = 'button'; off.className = 'btn btn-outline-secondary'; off.setAttribute('aria-label', 'Remove ' + k.name); off.innerHTML = '<i class="fe fe-x" aria-hidden="true"></i>';
        off.addEventListener('click', function () { row.remove(); label(); });
        row.append(text, id, as, off); list.appendChild(row); label();
        return as;
      }
      function label() { button.textContent = list.children.length ? 'Add and link parent' : 'Add parent'; }
      rindaChildSearch(document.getElementById('childFind'), document.getElementById('childHits'), function (k) { var as = addChild(k); if (as) { as.focus(); } });
      <?= $json($picked) ?>.forEach(addChild);

      // From an application: fill the form with the father or the mother.
      function fill(as) {
        var f = people[as].fields;
        Object.keys(f).forEach(function (n) {
          var box = form.elements[n]; if (!box) { return; }
          box.classList.remove('is-invalid');
          if (box.tagName === 'SELECT') { box.value = ''; [].forEach.call(box.options, function (o) { if (o.value.toLowerCase() === f[n].toLowerCase()) { box.value = o.value; } }); if (n === 'state') { populateCities(box, document.getElementById('city')); } }
          else { box.value = f[n]; }
        });
        list.querySelectorAll('select').forEach(function (s) { s.value = as; });
        document.querySelectorAll('.app-fill').forEach(function (b) { var on = b.dataset.as === as; b.setAttribute('aria-pressed', on); b.textContent = on ? 'In the form below' : 'Fill the form'; });
        error.hidden = true;
      }
      function linkParent(parent, kids) { // one after the other; stops at the first that does not work
        return kids.reduce(function (go, k) {
          return go.then(function () {
            var d = new FormData(); d.append('id', k.id); d.append('parent_id', parent); d.append('relationship', k.as);
            return fetch('proccess_link.php', { method: 'POST', body: d }).then(function (r) { return r.json(); }).then(function (r) { if (!r.success) { throw new Error(r.message); } });
          });
        }, Promise.resolve());
      }
      document.querySelectorAll('.app-fill').forEach(function (b) { b.addEventListener('click', function () { fill(b.dataset.as); form.firstName.focus(); }); });
      document.querySelectorAll('.app-link').forEach(function (b) {
        b.addEventListener('click', function () {
          var kid = list.querySelector('.kid-row'); if (!kid) { rindaToast('Choose the child below first.', 'bad'); return; }
          if (b.dataset.ask && !confirm(b.dataset.ask)) { return; }
          b.disabled = true;
          linkParent(b.dataset.parent, [{ id: kid.dataset.child, as: b.dataset.as }]).then(function () { location.reload(); })
            .catch(function (e) { b.disabled = false; rindaToast(e.message || 'The link was not saved. Please try again.', 'bad'); });
        });
      });
      var start = document.querySelector('.app-link') ? null : document.querySelector('.app-fill'); if (start) { fill(start.dataset.as); }
      document.getElementById('state').addEventListener('change', function () { populateCities(this, document.getElementById('city')); });

      function refuse(text, parent, field) {
        error.hidden = false;
        error.querySelector('span').textContent = text;
        var link = error.querySelector('a');
        link.hidden = !parent;
        there.hidden = !(parent && parent.active && list.children.length);
        if (parent) {
          link.textContent = 'Open ' + (parent.name || 'this parent');
          link.href = 'parent.php?parent_id=' + parent.id;
          there.textContent = 'Link ' + (list.children.length === 1 ? 'the child' : 'the ' + list.children.length + ' children') + ' to ' + (parent.name || 'this parent') + ' instead';
          there.onclick = function () {
            var kids = [].map.call(list.children, function (r) { return { id: r.dataset.child, as: r.querySelector('select').value }; });
            there.disabled = true;
            linkParent(parent.id, kids).then(function () { location.href = 'parent.php?parent_id=' + parent.id; }).catch(function (e) { there.disabled = false; rindaToast(e.message || 'The link was not saved. Please try again.', 'bad'); });
          };
        }
        var box = field && document.getElementById(field);
        if (box) { box.classList.add('is-invalid'); box.focus(); } else { error.scrollIntoView({ block: 'center' }); }
        button.disabled = false;
      }
      form.addEventListener('input', function (e) { e.target.classList.remove('is-invalid'); });
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var open = [].find.call(list.querySelectorAll('select'), function (x) { return !x.value; });
        if (open) { refuse('Please choose the relationship to ' + open.closest('.kid-row').dataset.name + '.', null, open.id); return; }
        var empty = [].find.call(form.querySelectorAll('[required]'), function (x) { return !x.value.trim(); });
        if (empty) {
          var name = form.querySelector('label[for="' + empty.id + '"]').textContent.replace(/\s*\*$/, '').toLowerCase();
          refuse('Please enter the ' + name + '.', null, empty.id);
          return;
        }
        if (!form.phoneNumber.value.trim() && !form.email.value.trim()) {
          refuse('Please enter a phone number or an email address. The parent signs in with it.', null, 'phoneNumber');
          return;
        }
        if (app && !list.children.length && !confirm('No child is chosen, so this parent will not see any child yet. Add the parent without a child?', { tellNo: true })) {
          document.getElementById('childFind').focus();
          return;
        }
        button.disabled = true;
        error.hidden = true;
        var data = new FormData(form);
        fetch('register_parent.php', { method: 'POST', body: data }).then(function (r) { return r.json(); }).then(function (r) {
          if (!r.success) { refuse(r.message || 'The parent was not saved. Please try again.', r.parent, r.field); return; }
          // the next page says how the parent signs in
          location.href = app ? 'add_parent.php?application=' + encodeURIComponent(app) + (list.children.length === 1 ? '&student_id=' + list.children[0].dataset.child : '') : (childId ? 'manage_parents.php?id=' + childId : 'parents.php');
        }).catch(function () { refuse('The parent was not saved. Check your connection and try again.'); });
      });
    })();
  </script>
</body>

</html>
