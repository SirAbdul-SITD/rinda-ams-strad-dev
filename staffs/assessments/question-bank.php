<?php
// Assessments > Question Bank: past questions and answers by subject and class.
// Teachers can add questions and copy them. Changing or removing a question is
// for the school admin (the table does not record who added each question).
require '../settings.php';
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$flash = $_SESSION['qbank_flash'] ?? null;
unset($_SESSION['qbank_flash']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $f = [];
  foreach (['source', 'question', 'answer', 'subject', 'class'] as $k) {
    $f[$k] = trim((string) ($_POST[$k] ?? ''));
  }
  if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    $flash = ['type' => 'danger', 'message' => 'Your session expired. Reload the page and try again.'];
  } elseif ($f['question'] === '' || $f['subject'] === '' || $f['class'] === '') {
    $flash = ['type' => 'danger', 'message' => 'Question, subject and class are required.'];
  } else {
    try {
      $pdo->prepare('INSERT INTO question_bank (source, question, answer, subject, class) VALUES (?, ?, ?, ?, ?)')
        ->execute([mb_substr($f['source'], 0, 255), $f['question'], $f['answer'], mb_substr($f['subject'], 0, 255), mb_substr($f['class'], 0, 255)]);
      $flash = ['type' => 'success', 'message' => 'Question added.'];
    } catch (PDOException $e) {
      error_log('staff question-bank: ' . $e->getMessage());
      $flash = ['type' => 'danger', 'message' => 'Could not save the question.'];
    }
  }
  $_SESSION['qbank_flash'] = $flash;
  header('Location: question-bank.php');
  exit;
}
$questions = $pdo->query('SELECT * FROM question_bank ORDER BY subject, class, id DESC')->fetchAll(PDO::FETCH_ASSOC);
$subjects = $pdo->query('SELECT DISTINCT subject FROM subjects WHERE subject IS NOT NULL AND subject <> "" ORDER BY subject')->fetchAll(PDO::FETCH_COLUMN);
$classes = $pdo->query('SELECT class FROM classes ORDER BY section_id, class')->fetchAll(PDO::FETCH_COLUMN);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Question Bank - Assessment | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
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
  </style>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <!--<form class="form-inline mr-auto searchform text-muted">-->
      <!--  <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"-->
      <!--    placeholder="Type something..." aria-label="Search">-->
      <!--</form>-->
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
            <a class="dropdown-item" href="../profile/edit_profile.php">Edit profile</a>
            <a class="dropdown-item" href="../change-password.php">Change password</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
      <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
        <i class="fe fe-x"><span class="sr-only"></span></i>
      </a>
      <nav class="vertnav navbar navbar-light">
        <!-- nav bar -->
        <div class="w-100 mb-4 d-flex">
          <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
            <span class="avatar avatar-sm mt-2">
              <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
        </div>

        <!-- Assessments -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Assessment</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="subjects.php">
              <i class="fe fe-check-circle fe-16"></i>
              <span class="ml-3 item-text">Mark by subject</span>
              </i>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="classes.php">
              <i class="fe fe-user-check fe-16"></i>
              <span class="ml-3 item-text">Mark by Class</span>
              </i>
            </a>
          </li>
        </ul>
        <!-- Questions -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Questions</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item active">
            <a class="nav-link text-primary" href="question-bank.php">
              <i class="fe fe-codesandbox fe-16"></i>
              <span class="ml-3 item-text">Bank</span>
              </i>
            </a>
          </li>
        </ul>


        <!-- Results -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Results</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="add-remarks.php">
              <i class="fe fe-edit-3 fe-16"></i>
              <span class="ml-3 item-text">Process result</span>
              </i>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="past-results.php">
              <i class="fe fe-tool fe-16"></i>
              <span class="ml-3 item-text">Edit past results</span>
              </i>
            </a>
          </li>
        </ul>
        <!-- Assignments & Materials -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Teaching Resources</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="assignments.php">
              <i class="fe fe-edit fe-16"></i>
              <span class="ml-3 item-text">Assignments</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="../resources/index.php">
              <i class="fe fe-file-text fe-16"></i>
              <span class="ml-3 item-text">Materials</span>
            </a>
          </li>
        </ul>
      </nav>
    </aside>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row">
              <!-- Small table -->
              <div class="col-md-12 my-4">
                <div class="d-flex align-items-center mb-3">
                  <div class="flex-fill">
                    <h2 class="h4 mb-1">Question Bank</h2>
                    <p class="text-muted mb-0">Past questions and answers by subject and class. Add yours so other teachers can use them.</p>
                  </div>
                  <button type="button" class="btn btn-primary" id="newQuestionBtn"><span class="fe fe-plus fe-16 mr-2"></span>New Question</button>
                </div>
                <?php if ($flash): ?>
                  <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
                <?php endif; ?>
                <div class="card shadow">
                  <div class="card-body">
                    <table class="table datatables" id="questionsTable">
                      <thead>
                        <tr><th>#</th><th>From</th><th>Question</th><th>Answer</th><th>Subject</th><th>Class</th><th></th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($questions as $i => $q): ?>
                          <tr>
                            <td><?= $i + 1 ?></td>
                            <td class="text-muted"><?= $h($q['source']) ?></td>
                            <td style="white-space:pre-line"><?= $h($q['question']) ?></td>
                            <td class="text-muted" style="white-space:pre-line"><?= $h($q['answer']) ?></td>
                            <td><?= $h($q['subject']) ?></td>
                            <td><?= $h($q['class']) ?></td>
                            <td><button type="button" class="btn btn-sm copy-question" title="Copy question" data-question="<?= $h($q['question']) ?>"><i class="fe fe-copy"></i></button></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>



                  </div>
                </div>
              </div> <!-- customized table -->
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
      <div class="modal fade" id="questionModal" tabindex="-1" role="dialog" aria-labelledby="questionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
          <form method="post" class="modal-content" id="questionForm">
            <div class="modal-header">
              <h5 class="modal-title" id="questionModalLabel">New Question</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
              <div class="form-row">
                <div class="form-group col-md-4">
                  <label for="qSubject">Subject</label>
                  <select class="custom-select" id="qSubject" name="subject" required>
                    <option value="">Select subject</option>
                    <?php foreach ($subjects as $sj): ?><option value="<?= $h($sj) ?>"><?= $h($sj) ?></option><?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group col-md-4">
                  <label for="qClass">Class</label>
                  <select class="custom-select" id="qClass" name="class" required>
                    <option value="">Select class</option>
                    <?php foreach ($classes as $c): ?><option value="<?= $h($c) ?>"><?= $h($c) ?></option><?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group col-md-4">
                  <label for="qSource">From (exam / year)</label>
                  <input type="text" class="form-control" id="qSource" name="source" maxlength="255" placeholder="e.g. 2024 Third Term Exam">
                </div>
              </div>
              <div class="form-group">
                <label for="qQuestion">Question</label>
                <textarea class="form-control" id="qQuestion" name="question" rows="4" required></textarea>
              </div>
              <div class="form-group mb-0">
                <label for="qAnswer">Answer</label>
                <textarea class="form-control" id="qAnswer" name="answer" rows="3"></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Add Question</button>
            </div>
          </form>
        </div>
      </div>
<?php include_once __DIR__ . '/../panels.php'; ?>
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
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script>
    $(function () {
      $('#questionsTable').DataTable({ pageLength: 25, order: [], language: { emptyTable: 'No questions yet. Use New Question to add one.' } });
      $('#newQuestionBtn').on('click', function () { $('#questionForm')[0].reset(); $('#questionModal').modal('show'); });
      $(document).on('click', '.copy-question', function () {
        var btn = $(this), text = String(btn.data('question'));
        var done = function () { btn.attr('title', 'Copied').find('i').removeClass('fe-copy').addClass('fe-check'); };
        if (navigator.clipboard) { navigator.clipboard.writeText(text).then(done, function () {}); }
        else { var t = $('<textarea>').val(text).appendTo('body').select(); document.execCommand('copy'); t.remove(); done(); }
      });
    });
  </script>
  <script src="../js/apps.js"></script>

  <script>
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
      }, 2000);
    }


  </script>

</body>

</html>