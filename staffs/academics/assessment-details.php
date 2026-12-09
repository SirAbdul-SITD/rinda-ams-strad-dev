<?php
require_once('../settings.php');

// Check if assessment ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: courses.php');
    exit();
}

$assessmentId = $_GET['id'];

// Get assessment details
try {
    $stmt = $pdo->prepare("
        SELECT a.*, c.course_name, c.course_id
        FROM lesson_assessments a
        INNER JOIN courses c ON a.course_id = c.course_id
        WHERE a.id = ? AND a.created_by = ?
    ");
    $stmt->execute([$assessmentId, $user_id]);
    $assessment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$assessment) {
        header('Location: courses.php');
        exit();
    }

    // Get questions for this assessment
    $stmt = $pdo->prepare("
        SELECT * FROM assessment_questions 
        WHERE assessment_id = ?
        ORDER BY `order` ASC, id ASC
    ");
    $stmt->execute([$assessmentId]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get submissions for this assessment
    $stmt = $pdo->prepare("
        SELECT s.*, st.first_name, st.last_name, st.student_id as student_number
        FROM student_assessment_submissions s
        INNER JOIN students st ON s.student_id = st.id
        WHERE s.assessment_id = ?
        ORDER BY s.submitted_at DESC
    ");
    $stmt->execute([$assessmentId]);
    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error fetching assessment details: " . $e->getMessage());
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?= htmlspecialchars($assessment['title']) ?> - Assessment | <?= $school_name ?></title>
  <link rel="icon" href="../assets/images/logo.jpg">
  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
</head>
<body class="vertical light">
  <div class="wrapper">
    <!-- Navigation (same as course-details.php) -->
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <ul class="nav ml-auto">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown">
            <span class="avatar avatar-sm mt-2">
              <img src="../../uploads/staff-profiles/<?= $gender == 'Female' ? '2' : '1' ?>.jpeg" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right">
            <div class="col-12 text-left">
              <p style="padding: 0%; margin: 0%;"><?= $full_name; ?></p>
              <strong><?= $account_type; ?></strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile">Profile</a>
            <a class="dropdown-item" href="../change-password.php">Change password</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <!-- Header -->
            <div class="row align-items-center mb-4">
              <div class="col">
                <h2 class="h5 page-title">Assessment Details</h2>
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="courses.php">Courses</a></li>
                    <li class="breadcrumb-item"><a href="course-details.php?id=<?= $assessment['course_id'] ?>"><?= htmlspecialchars($assessment['course_name']) ?></a></li>
                    <li class="breadcrumb-item active"><?= htmlspecialchars($assessment['title']) ?></li>
                  </ol>
                </nav>
              </div>
              <div class="col-auto">
                <a href="course-details.php?id=<?= $assessment['course_id'] ?>" class="btn btn-secondary">
                  <i class="fe fe-arrow-left fe-12 mr-2"></i>Back to Course
                </a>
              </div>
            </div>

            <!-- Assessment Info -->
            <div class="card shadow mb-4">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title"><?= htmlspecialchars($assessment['title']) ?></h3>
                <div>
                  <span class="badge badge-<?= $assessment['type'] == 'quiz' ? 'info' : ($assessment['type'] == 'assignment' ? 'primary' : 'secondary') ?> mr-2">
                    <?= ucfirst($assessment['type']) ?>
                  </span>
                  <span class="badge badge-<?= $assessment['status'] == 'active' ? 'success' : 'secondary' ?>">
                    <?= ucfirst($assessment['status']) ?>
                  </span>
                </div>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-md-8">
                    <?php if ($assessment['description']): ?>
                      <p><?= nl2br(htmlspecialchars($assessment['description'])) ?></p>
                    <?php endif; ?>
                  </div>
                  <div class="col-md-4">
                    <p><strong>Total Marks:</strong> <?= $assessment['total_marks'] ?></p>
                    <p><strong>Duration:</strong> <?= $assessment['duration'] ? $assessment['duration'] . ' minutes' : 'No limit' ?></p>
                    <p><strong>Created:</strong> <?= date('M j, Y', strtotime($assessment['created_at'])) ?></p>
                    <p><strong>Questions:</strong> <?= count($questions) ?></p>
                    <p><strong>Submissions:</strong> <?= count($submissions) ?></p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Questions -->
            <div class="card shadow mb-4">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Questions</h3>
                <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addQuestionModal">
                  <i class="fe fe-plus fe-12 mr-1"></i>Add Question
                </button>
              </div>
              <div class="card-body">
                <?php if (empty($questions)): ?>
                  <p class="text-muted">No questions added yet.</p>
                <?php else: ?>
                  <div class="list-group">
                    <?php foreach ($questions as $index => $question): ?>
                      <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                          <div class="flex-grow-1">
                            <h6 class="mb-1">Question <?= $index + 1 ?> (<?= $question['marks'] ?> marks)</h6>
                            <p class="mb-1"><?= nl2br(htmlspecialchars($question['question_text'])) ?></p>
                            <small class="text-muted">Type: <?= ucfirst(str_replace('_', ' ', $question['question_type'])) ?></small>
                            
                            <?php if ($question['question_type'] == 'multiple_choice' && $question['options']): ?>
                              <?php $options = json_decode($question['options'], true); ?>
                              <div class="mt-2">
                                <small class="text-muted">Options:</small>
                                <ul class="small">
                                  <?php foreach ($options as $opt): ?>
                                    <li><?= htmlspecialchars($opt) ?></li>
                                  <?php endforeach; ?>
                                </ul>
                              </div>
                            <?php endif; ?>
                          </div>
                          <div>
                            <button class="btn btn-sm btn-outline-primary mr-1" title="Edit Question">
                              <i class="fe fe-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" title="Delete Question">
                              <i class="fe fe-trash-2"></i>
                            </button>
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- Submissions -->
            <div class="card shadow mb-4">
              <div class="card-header">
                <h3 class="card-title">Student Submissions</h3>
              </div>
              <div class="card-body">
                <?php if (empty($submissions)): ?>
                  <p class="text-muted">No submissions yet.</p>
                <?php else: ?>
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr>
                          <th>Student</th>
                          <th>Student ID</th>
                          <th>Score</th>
                          <th>Status</th>
                          <th>Submitted</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($submissions as $submission): ?>
                          <tr>
                            <td><?= htmlspecialchars($submission['first_name'] . ' ' . $submission['last_name']) ?></td>
                            <td><?= htmlspecialchars($submission['student_number']) ?></td>
                            <td>
                              <?php if ($submission['score'] !== null): ?>
                                <?= $submission['score'] ?>/<?= $submission['total_marks'] ?>
                                (<?= round(($submission['score'] / $submission['total_marks']) * 100, 1) ?>%)
                              <?php else: ?>
                                <span class="text-muted">Not graded</span>
                              <?php endif; ?>
                            </td>
                            <td>
                              <span class="badge badge-<?= $submission['status'] == 'graded' ? 'success' : ($submission['status'] == 'submitted' ? 'warning' : 'secondary') ?>">
                                <?= ucfirst(str_replace('_', ' ', $submission['status'])) ?>
                              </span>
                            </td>
                            <td>
                              <?= $submission['submitted_at'] ? date('M j, Y H:i', strtotime($submission['submitted_at'])) : 'Not submitted' ?>
                            </td>
                            <td>
                              <button class="btn btn-sm btn-info" title="View Submission">
                                <i class="fe fe-eye"></i>
                              </button>
                              <?php if ($submission['status'] == 'submitted'): ?>
                                <button class="btn btn-sm btn-warning" title="Grade Submission">
                                  <i class="fe fe-edit-3"></i>
                                </button>
                              <?php endif; ?>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Add Question Modal -->
  <div class="modal fade" id="addQuestionModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Add Question</h5>
          <button type="button" class="close" data-dismiss="modal">
            <span>&times;</span>
          </button>
        </div>
        <form method="post" action="save-question.php">
          <input type="hidden" name="assessment_id" value="<?= $assessmentId ?>">
          <div class="modal-body">
            <div class="form-group">
              <label for="questionText">Question Text *</label>
              <textarea class="form-control" id="questionText" name="question_text" rows="3" required></textarea>
            </div>
            <div class="form-group">
              <label for="questionType">Question Type *</label>
              <select class="form-control" id="questionType" name="question_type" required>
                <option value="">Select Type</option>
                <option value="multiple_choice">Multiple Choice</option>
                <option value="true_false">True/False</option>
                <option value="short_answer">Short Answer</option>
                <option value="essay">Essay</option>
              </select>
            </div>
            <div class="form-group d-none" id="optionsGroup">
              <label>Options (for Multiple Choice)</label>
              <div id="optionsList">
                <div class="input-group mb-2">
                  <input type="text" class="form-control" name="options[]" placeholder="Option 1">
                  <div class="input-group-append">
                    <button type="button" class="btn btn-outline-danger remove-option">Remove</button>
                  </div>
                </div>
              </div>
              <button type="button" class="btn btn-sm btn-secondary" id="addOption">Add Option</button>
            </div>
            <div class="form-group">
              <label for="correctAnswer">Correct Answer</label>
              <textarea class="form-control" id="correctAnswer" name="correct_answer" rows="2"></textarea>
              <small class="form-text text-muted">For grading reference</small>
            </div>
            <div class="form-group">
              <label for="marks">Marks *</label>
              <input type="number" class="form-control" id="marks" name="marks" min="1" value="1" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Add Question</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="../js/jquery.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/apps.js"></script>
  
  <script>
  $(document).ready(function() {
    // Handle question type change
    $('#questionType').change(function() {
      if ($(this).val() === 'multiple_choice') {
        $('#optionsGroup').removeClass('d-none');
      } else {
        $('#optionsGroup').addClass('d-none');
      }
    });

    // Add option for multiple choice
    $('#addOption').click(function() {
      var optionCount = $('#optionsList .input-group').length + 1;
      var newOption = $('<div class="input-group mb-2">' +
        '<input type="text" class="form-control" name="options[]" placeholder="Option ' + optionCount + '">' +
        '<div class="input-group-append">' +
        '<button type="button" class="btn btn-outline-danger remove-option">Remove</button>' +
        '</div></div>');
      $('#optionsList').append(newOption);
    });

    // Remove option
    $(document).on('click', '.remove-option', function() {
      if ($('#optionsList .input-group').length > 1) {
        $(this).closest('.input-group').remove();
      }
    });
  });
  </script>
</body>
</html>