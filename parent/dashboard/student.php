<?php
// Dependant profile: one of the signed-in parent's own children (opened by admission number).
require('../settings.php');
require_once __DIR__ . '/../includes/own-child.php';

$admission_no = $_POST['admission_no'] ?? $_GET['admission_no'] ?? ''; // from a list, a link or the search box
$admission_no = is_string($admission_no) ? $admission_no : '';
// A parent may only see their own children; anything else goes back to the list.
$student_id = parent_child_by_admission($pdo, $user_id, $admission_no);
if ($student_id <= 0) {
  header("Location: students.php");
  exit;
}

$stmt = $pdo->prepare("SELECT s.*, c.class FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
// Show "Not set" for empty values (escaped).
function displayIfEmpty($value)
{
  return ($value === null || $value === '' || $value === '0000-00-00') ? 'Not set' : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function getTermName($term)
{
  return [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][(int) $term] ?? 'Unknown Term';
}
// students.session holds either the session text (2024/2025) or an old sessions.id.
function getSessionName(PDO $pdo, $value)
{
  $value = trim((string) $value);
  if ($value === '') {
    return '';
  }
  if (ctype_digit($value)) {
    $st = $pdo->prepare("SELECT session FROM sessions WHERE id = ?");
    $st->execute([(int) $value]);
    $name = $st->fetchColumn();
    return $name !== false ? $name : $value;
  }
  return $value;
}

$page_title = 'Dependant | ' . ($SCH['name'] ?? 'Rinda');
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="page-title">Dependant Profile</h2>
              </div>
            </div>

            <div class="col-md-12 mb-12 my-3" id="studentInfoWindow">
              <div class="card profile shadow">
                <div class="card-body my-4">
                  <?php if ($student) {
                    if (empty($student['photo'])) {
                      $pic = ($student['gender'] ?? '') === 'female' ? '2.jpeg' : '1.jpeg';
                    } else {
                      $pic = $student['photo'];
                    }
                    $rows = [
                      ['Class', $student['class'] ?? ''], ['Gender', $student['gender'] ?? ''], ['Date of Birth', $student['dob'] ?? ''],
                      ['Religion', $student['religion'] ?? ''], ['Blood Group', $student['bloodGroup'] ?? ''], ['Height', $student['height'] ?? ''],
                      ['Weight', $student['weight'] ?? ''], ['Disorder', $student['disorder'] ?? ''],
                    ];
                    $rows2 = [
                      ['Email', $student['email'] ?? ''], ['Phone Number', $student['phoneNumber'] ?? ''],
                      ['Admitted Term', getTermName($student['term'] ?? 0)], ['Admitted Session', getSessionName($pdo, $student['session'] ?? '')],
                      ['Address', $student['address'] ?? ''], ['City', $student['city'] ?? ''], ['State', $student['state'] ?? ''], ['Country', $student['country'] ?? ''],
                    ];
                  ?>
                    <div class="row align-items-center">
                      <div class="col-md-3 text-center mb-5">
                        <span class="avatar avatar-xl mb-2">
                          <img src="<?= $h($SCH['site_url'] ?? '') ?>/uploads/student-profiles/<?= $h(rawurlencode($pic)) ?>" alt="Profile picture" class="avatar-img rounded-circle">
                        </span>
                        <div class="col-12">
                          <h5 class="mt-3 student-name"><?= $h(trim(($student['firstName'] ?? '') . ' ' . ($student['lastName'] ?? ''))) ?></h5>
                          <p class="mt-3"><span class="badge badge-dark student-grade"><?= $h($student['admission_no'] ?? '') ?></span></p>
                        </div>
                      </div>

                      <div class="col">
                        <div class="row mb-4">
                          <div class="col-md-7">
                            <?php foreach ($rows as [$label, $value]): ?>
                              <div class="row">
                                <p class="text-muted"><?= $h($label) ?>: </p>
                                <p class="ml-1"><?= displayIfEmpty($value) ?></p>
                              </div>
                            <?php endforeach; ?>
                          </div>
                          <div class="col">
                            <?php foreach ($rows2 as [$label, $value]): ?>
                              <div class="row">
                                <p class="text-muted"><?= $h($label) ?>: </p>
                                <p class="ml-1"><?= displayIfEmpty($value) ?></p>
                              </div>
                            <?php endforeach; ?>
                          </div>
                        </div>

                        <div class="row mb-2">
                          <span class="mb-0">Admission Date <span id="student-joined"><?= displayIfEmpty($student['join_date'] ?? '') ?></span></span>
                        </div>
                        <div class="row mb-2">
                          <form class="m-1" action="past-results.php" method="post">
                            <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                            <button type="submit" class="btn mb-2 btn-outline-success">View Past Results</button>
                          </form>
                        </div>
                      </div>
                    </div>
                  <?php } else { ?>
                    <p class="text-muted mb-0">Student data not found.</p>
                  <?php } ?>
                </div> <!-- / .card-body -->
              </div> <!-- / .card -->
            </div>
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
    </main>
  </div> <!-- .wrapper -->
  <?php include('../includes/footer.php'); ?>
</body>

</html>
