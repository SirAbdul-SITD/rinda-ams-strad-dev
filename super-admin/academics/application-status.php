<?php require('../settings.php');

if (isset($_GET['ref'])) {
  $ref = $_GET['ref'];
  $_SESSION['ref'] = $ref;
} elseif (isset($_SESSION['ref'])) {
  $ref = $_SESSION['ref'];
} else {
  header('Location: index.php');
  exit;
}


$query = "SELECT * FROM applications WHERE ref = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$ref]);
$application_info = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$application_info) {
  // Unknown reference (e.g. a stale one left in the session): back to the list.
  unset($_SESSION['ref']);
  header('Location: index.php');
  exit;
}


$query = "SELECT class From classes WHERE id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$application_info['class_id']]);
$class = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['class' => '']; // no class chosen yet on a started application


$secQuery = "SELECT section_id FROM classes WHERE id = ?";
$sec = $pdo->prepare($secQuery);
$sec->execute([$application_info['class_id']]);
$section = $sec->fetch(PDO::FETCH_ASSOC);
$section_id = $section['section_id'] ?? null;


// Settings > School & Term > Application fee
$amount = school_application_fee_text($SCH, $section_id);

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$app = $application_info;
$status = (string) $app['status'];
$name = trim($app['student_firstName'] . ' ' . $app['student_lastName']) ?: 'Applicant';
$applied = $app['apply_datetime'] ? date('j M Y', strtotime((string) $app['apply_datetime'])) : '';
$tones = ['Submitted' => 'warning', 'Paid' => 'info', 'Interviewed' => 'info', 'Admitted' => 'success', 'Rejected' => 'danger'];
$comment = [
  'Initiated' => "Started $applied. The family has not finished the form yet: they do that on the admissions page, with reference {$app['ref']}.",
  'Submitted' => "Submitted $applied. " . ($amount !== '0' ? "The application fee of ₦$amount is not confirmed yet." : 'Waiting for your review.'),
  'Paid' => "Submitted $applied. The application fee is confirmed. The next step is the interview.",
  'Interviewed' => "Submitted $applied. The interview is done. Grant admission, or change the status if the child was not successful.",
  'Admitted' => "Submitted $applied. Admission has been granted and the child is on the students list.",
  'Rejected' => "Submitted $applied. This application was not successful.",
][$status] ?? "Submitted $applied.";
$canAdmit = !in_array($status, ['Admitted', 'Initiated'], true) && $class['class'] !== ''; // as on the Applications list: a class must have been chosen
$schoolName = (string) ($SCH['name'] ?: 'the school');

$day = fn($v) => $v && !str_starts_with((string) $v, '0000') ? date('j F Y', strtotime((string) $v)) : '';
$person = fn(string $k) => trim($app[$k . '_firstName'] . ' ' . $app[$k . '_lastName']);
$pickup = fn(int $i) => implode(', ', array_filter(array_map('trim', [(string) $app["pickup_name$i"], (string) $app["pickup_relationship$i"], (string) $app["pickup_number$i"]])));
$parentAnswers = fn(string $k) => ['Name' => $person($k), 'Phone number' => $app[$k . '_number'], 'Email' => $app[$k . '_email'], 'State of origin' => $app[$k . '_state'],
  'Job' => $app[$k . '_job'], 'Office address' => $app[$k . '_office'], 'Parenting style at home' => $app[$k . '_ps']];
// Who sent it: the email it was started with, and the parent account with that email, if there is one.
$account = [];
if (trim((string) $app['email']) !== '') {
  $ps = $pdo->prepare('SELECT role, firstName, lastName, phoneNumber FROM parents WHERE email = ? AND COALESCE(status, 1) = 1 ORDER BY id LIMIT 1');
  $ps->execute([$app['email']]);
  $account = $ps->fetch(PDO::FETCH_ASSOC) ?: [];
} else { // a parent without email applied in the parent portal
  require_once __DIR__ . '/../../parent/includes/own-application.php';
  if ($by = parent_app_accounts($pdo, $app)) {
    $ps = $pdo->prepare('SELECT role, firstName, lastName, phoneNumber FROM parents WHERE id = ?');
    $ps->execute([(int) $by[0]['id']]);
    $account = $ps->fetch(PDO::FETCH_ASSOC) ?: [];
  }
}
$groups = [
  'Applied by' => ['Email' => $app['email'], 'Parent account' => trim(($account['firstName'] ?? '') . ' ' . ($account['lastName'] ?? '')) . (($account['role'] ?? '') ? ' (' . $account['role'] . ')' : ''),
    'Phone number of the account' => $account['phoneNumber'] ?? ''],
  'Child' => ['Name' => $person('student'), 'Class applied for' => $class['class'], 'Gender' => $app['student_gender'], 'Date of birth' => $day($app['student_dob']),
    'Nationality' => $app['student_country'], 'State of origin' => $app['student_state'], 'Place of origin' => $app['student_origin'], 'Home address' => $app['student_address'],
    'Position in the family' => $app['student_pos_in_family'], 'Previous school' => $app['student_prev_school'], 'Languages' => $app['student_languages'],
    'Juz memorised' => $app['student_juz_memorised'], 'Knows the huruf' => $app['student_kyh'], "Can blend the Qur'an" => $app['student_quran'],
    'Likes' => $app['student_likes'], 'Dislikes' => $app['student_dislikes'], "How they heard about $schoolName" => $app['referrer'], "Why they want to join $schoolName" => $app['rfj']],
  'Father' => $parentAnswers('father'),
  'Mother' => $parentAnswers('mother'),
  'Health' => ['Genotype' => $app['student_genotype'], 'Blood group' => $app['student_bloodGroup'], 'Allergies' => $app['student_allergies'],
    'Learning difficulty' => $app['student_learning_disorder'], 'Health information' => $app['student_health_info']],
  'Emergency and pickup' => ['Emergency contact' => implode(', ', array_filter([(string) $app['emergency_name'], (string) $app['emergency_number']])),
    'Pickup person 1' => $pickup(1), 'Pickup person 2' => $pickup(2), 'Pickup person 3' => $pickup(3)],
];
foreach ($groups as $title => $answers) {
  $groups[$title] = array_filter(array_map(fn($v) => trim((string) $v), $answers), fn($v) => $v !== '');
}
$groups = array_filter($groups);

// Documents the applicant uploaded on the admissions form, with their names (older ones have none), and the interview.
require_once __DIR__ . '/../../includes/application-documents.php';
$docs = [];
try {
  $docs = application_documents($pdo, (string) $app['ref']);
} catch (PDOException $e) {
  error_log('application documents: ' . $e->getMessage());
}
$missing = in_array($status, ['Admitted', 'Rejected'], true) ? [] : application_documents_missing($pdo, $SCH, (string) $app['ref']);
$extra = application_extra($pdo, (string) $app['ref']);
$interviewAt = (string) ($extra['interview_at'] ?? '');
// The passport photo can become the picture of the student, once the child is admitted.
$photo = application_photo($docs);
$studentId = $photo && $status === 'Admitted' ? application_student($pdo, $app) : 0;
$studentHasPhoto = false;
if ($studentId) {
  require_once __DIR__ . '/../../includes/person-picture.php';
  $st = $pdo->prepare('SELECT photo FROM students WHERE id = ?');
  $st->execute([$studentId]);
  $student = $st->fetch(PDO::FETCH_ASSOC);
  $studentHasPhoto = person_photo((string) $student['photo']) !== '';
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Student Applications | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
            <div class="phead">
              <div>
                <h1 class="page-title"><?= $h($name) ?></h1>
                <p><?= $class['class'] !== '' ? 'Applying for ' . $h($class['class']) . ' &middot; ' : '' ?><?= $h($app['ref']) ?> <span class="badge badge-<?= $tones[$status] ?? 'secondary' ?> ml-1"><?= $h($status) ?></span></p>
                <p><?= $h($comment) ?></p>
              </div>
              <?php if ($status !== 'Admitted'): ?>
                <div class="phead-actions" id="appActions">
                  <?php if ($canAdmit): ?>
                    <form class="update_form" action="grant-admission.php" method="post">
                      <input type="hidden" name="ref" value="<?= $h($app['ref']) ?>">
                      <input type="hidden" name="email" value="<?= $h($app['email']) ?>">
                      <input type="hidden" name="name" value="<?= $h($name) ?>">
                      <input type="hidden" name="class" value="<?= $h($class['class']) ?>">
                      <input type="hidden" name="gender" value="<?= $h($app['student_gender']) ?>">
                      <button class="btn btn-primary" type="submit"><i class="fe fe-user-check" aria-hidden="true"></i>Grant admission</button>
                    </form>
                  <?php endif; ?>
                  <a class="btn btn-outline-primary" href="update-application-status.php?ref=<?= $h(rawurlencode((string) $app['ref'])) ?>">Change status</a>
                </div>
              <?php else: ?>
                <div class="phead-actions"><a class="btn btn-primary" href="add_parent.php?application=<?= $h(rawurlencode((string) $app['ref'])) ?>"><i class="fe fe-user-plus" aria-hidden="true"></i>Add the parents</a></div>
              <?php endif; ?>
            </div>

            <div class="alert alert-success" id="admitDone" role="status" hidden>
              <p class="h5 mb-2"><i class="fe fe-check-circle mr-1" aria-hidden="true"></i> <span></span></p>
              <div class="btn-row">
                <a class="btn btn-primary" data-to="student.php?admission_no=">Open profile</a>
                <a class="btn btn-secondary" data-to="add_parent.php?application=<?= $h(rawurlencode((string) $app['ref'])) ?>&amp;student_id=">Add the parents</a>
                <a class="btn btn-secondary" href="applications.php">All applications</a>
              </div>
            </div>

            <?php if ($photo && ($studentId || $canAdmit)): // while the child is not admitted yet it waits, hidden, for "Grant admission" ?>
              <section class="block" id="usePhoto"<?= $studentId ? '' : ' hidden' ?>>
                <header class="block-head"><h2>Picture of the student</h2></header>
                <div class="block-body d-flex flex-wrap align-items-center" style="gap:1rem">
                  <?php if (preg_match('/\.(jpe?g|png|webp|gif)$/i', (string) $photo['filename'])): ?><img src="application-file.php?id=<?= (int) $photo['id'] ?>" alt="Passport photo sent by the family" style="width:88px;height:108px;object-fit:cover;border-radius:var(--r-md);border:1px solid var(--border)"><?php endif; ?>
                  <div style="flex:1 1 16rem">
                    <p class="mb-2"><?= $studentHasPhoto ? 'The student already has a picture. You can put this passport photo in its place.' : "The family sent this passport photo. Use it as the student's picture?" ?></p>
                    <button type="button" class="btn btn-<?= $studentHasPhoto ? 'secondary' : 'primary' ?>" id="usePhotoButton">Use this photo</button>
                  </div>
                </div>
              </section>
            <?php endif; ?>

            <?php if (in_array($status, ['Submitted', 'Paid'], true)): ?>
              <section class="block" id="interview">
                <header class="block-head"><h2>Interview</h2><?php if ($interviewAt !== ''): ?><span class="badge badge-info"><?= $h(application_interview_words($interviewAt)) ?></span><?php endif; ?></header>
                <div class="block-body">
                  <form id="interviewForm" novalidate>
                    <input type="hidden" name="ref" value="<?= $h($app['ref']) ?>"><input type="hidden" name="was" value="<?= $h($interviewAt) ?>">
                    <div class="row">
                      <div class="col-sm-6 col-lg-3 form-group"><label for="ivDate">Day</label><input type="date" class="form-control" id="ivDate" name="date" min="<?= date('Y-m-d') ?>" value="<?= $h(substr($interviewAt, 0, 10)) ?>" required></div>
                      <div class="col-sm-6 col-lg-3 form-group"><label for="ivTime">Time</label><input type="time" class="form-control" id="ivTime" name="time" value="<?= $h(substr($interviewAt, 11, 5) ?: '09:00') ?>" required></div>
                      <div class="col-lg-6 form-group"><label for="ivNote">Note for the family <span class="text-muted">(if you like)</span></label><input type="text" class="form-control" id="ivNote" name="note" maxlength="300" value="<?= $h($extra['interview_note'] ?? '') ?>" placeholder="What to bring, or who to ask for"></div>
                    </div>
                    <div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input" id="ivTell" name="tell" value="1" checked><label class="custom-control-label" for="ivTell">Tell the family<?= trim((string) $app['email']) !== '' ? ' (email to ' . $h($app['email']) . ')' : '' ?></label></div>
                    <div class="btn-row"><button type="submit" class="btn btn-primary"><?= $interviewAt !== '' ? 'Change the interview' : 'Set the interview' ?></button>
                    <?php if ($interviewAt !== ''): ?><button type="button" class="btn btn-secondary" id="ivRemove">Remove the interview</button><?php endif; ?></div>
                  </form>
                </div>
              </section>
            <?php endif; ?>

            <?php foreach ($groups as $title => $answers): ?>
              <section class="block">
                <header class="block-head"><h2><?= $h($title) ?></h2></header>
                <div class="block-body">
                  <dl class="kv">
                    <?php foreach ($answers as $label => $value): ?><dt><?= $h($label) ?></dt><dd><?= nl2br($h($value)) ?></dd><?php endforeach; ?>
                  </dl>
                </div>
              </section>
            <?php endforeach; ?>
            <?php if (array_keys($groups) === ['Applied by'] || !$groups): ?>
              <?= ui_empty('No answers yet', 'The parent has not filled in the application form.', 'file-text') ?>
            <?php endif; ?>
            <section class="block" id="applicationDocuments">
              <header class="block-head"><h2>Documents</h2></header>
              <div class="block-body">
                <?php if ($missing): ?><p><strong>Still missing:</strong> <?= $h(implode(', ', $missing)) ?>.</p><?php endif; ?>
                <?php if (!$docs): ?>
                  <p class="text-muted mb-0">The applicant has not uploaded any documents.</p>
                <?php else: ?>
                  <ul class="list-unstyled mb-0">
                    <?php foreach ($docs as $i => $d): ?>
                      <li class="mb-2">
                        <span class="fe fe-file mr-2"></span>
                        <a href="application-file.php?id=<?= (int) $d['id'] ?>" target="_blank" rel="noopener"><?= $h($d['name'] ?: 'Document ' . ($i + 1)) ?> (<?= htmlspecialchars(strtoupper(pathinfo((string) $d['filename'], PATHINFO_EXTENSION)), ENT_QUOTES, 'UTF-8') ?>)</a>
                        <small class="text-muted ml-2"><?= htmlspecialchars(date('j M Y, g:ia', strtotime((string) $d['create_datetime'])), ENT_QUOTES, 'UTF-8') ?></small>
                        <a class="small ml-2" href="application-file.php?id=<?= (int) $d['id'] ?>&amp;download=1">Download</a>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>
            </section>
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->


      <div class="modal fade" id="warningModel" tabindex="-1" role="dialog" aria-labelledby="warningModelTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="warningModelTitle">Grant admission to <?= $h($name) ?>?</h5>
            </div>
            <div class="modal-body">The child is added to <?= $h($class['class']) ?>, <?= trim((string) $app['email']) !== '' ? 'the fees set for that class are invoiced, and the acceptance letter is emailed to ' . $h($app['email']) . '.' : 'and the fees set for that class are invoiced. There is no email address on this application, so no acceptance letter is sent: please tell the parent yourself.' ?></div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-primary" id="link_button">Grant admission</button>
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
  <script src="../js/apps.js"></script>
  <script>
    $('.update_form').on('submit', function (event) {
      event.preventDefault();
      $('#warningModel').modal('show');
    });
    $('#link_button').on('click', function () { grant(''); });

    // The passport photo becomes the student's picture.
    $('#usePhotoButton').on('click', function () { usePhoto(''); });
    function usePhoto(replace) {
      var button = $('#usePhotoButton').prop('disabled', true);
      $.ajax({ url: 'application-photo.php', type: 'POST', data: { ref: <?= json_encode((string) $app['ref'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, replace: replace }, dataType: 'json' }).done(function (r) {
        button.prop('disabled', false);
        if (r.success) { button.closest('.block-body').find('p').text(r.message); button.remove(); rindaToast(r.message, 'good'); }
        else if (r.code === 'has_photo') { rindaAsk(r.message).then(function (yes) { if (yes) usePhoto('1'); }); }
        else rindaToast(r.message, 'bad');
      }).fail(failed(button));
    }
    // The day of the interview.
    $('#interviewForm').on('submit', function (e) { e.preventDefault(); interview($(this).serialize(), $(this).find('[type=submit]')); });
    $('#ivRemove').on('click', function () {
      if (confirm('Remove the interview day?' + ($('#ivTell').prop('checked') ? ' The family will be told.' : ''))) interview($('#interviewForm').serialize() + '&do=remove', $(this));
    });
    function interview(data, button) {
      button.prop('disabled', true);
      $.ajax({ url: 'application-interview.php', type: 'POST', data: data, dataType: 'json' }).done(function (r) {
        rindaToast(r.message, r.success ? 'good' : 'bad');
        if (r.success) setTimeout(function () { location.reload(); }, 1500); else button.prop('disabled', false);
      }).fail(failed(button));
    }
    function failed(button) {
      return function (x) {
        button.prop('disabled', false);
        rindaToast((x.responseJSON && x.responseJSON.message) || 'The request did not go through. Check your connection and try again.', 'bad');
      };
    }

    function grant(extra) {
      var button = $('#link_button').prop('disabled', true).addClass('is-busy');
      $.ajax({ url: 'grant-admission.php', type: 'POST', data: $('.update_form').serialize() + extra, dataType: 'json' }).done(function (r) {
        if (r.success) {
          $('#warningModel').modal('hide');
          $('#appActions').remove();
          var done = $('#admitDone').prop('hidden', false);
          done.find('p span').text(r.message);
          done.find('[data-to^="student"]').attr('href', 'student.php?admission_no=' + encodeURIComponent(r.admission_no));
          done.find('[data-to^="add_parent"]').attr('href', function () { return this.dataset.to + Number(r.id); }); // filled from this application
          $('.phead .badge').attr('class', 'badge badge-success ml-1').text('Admitted');
          $('.phead p').last().remove();
          if (document.getElementById('usePhoto')) document.getElementById('usePhoto').hidden = false;
          $('#interview').remove();
          window.scrollTo(0, 0);
        } else if (r.code === 'possible_duplicate') {
          rindaAsk(r.message).then(function (yes) { if (yes) grant('&allow_duplicate=1'); });
        } else {
          rindaToast(r.message, 'bad');
        }
        ready();
      }).fail(function (x) {
        rindaToast((x.responseJSON && x.responseJSON.message) || 'The request did not go through. Check your connection and try again.', 'bad');
        ready();
      });
      function ready() { button.prop('disabled', false).removeClass('is-busy'); }
    }
  </script>
</body>

</html>
