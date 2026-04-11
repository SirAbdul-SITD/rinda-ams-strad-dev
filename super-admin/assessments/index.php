<?php
declare(strict_types=1);

$pageTitle  = 'Assessments';
$activePage = 'assessments-dashboard';

require_once __DIR__ . '/../settings.php';

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// Load assigned subjects with teacher info
$subjects = [];
try {
    $subjects = $pdo->query(
        "SELECT s.id, s.subject, s.class_id, s.assigned,
                c.class,
                CONCAT(u.first_name, ' ', u.last_name) AS teacher_name
         FROM subjects s
         INNER JOIN classes c ON s.class_id = c.id
         LEFT JOIN staffs u ON s.assigned = u.id
         WHERE s.status = 1 AND c.status = 1
         ORDER BY c.class ASC, s.subject ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('assessments subjects load failed: ' . $e->getMessage());
}

// Load teachers for the assign modal
$teachers = [];
try {
    $teachers = $pdo->query(
        "SELECT id, first_name, last_name, email
         FROM staffs ORDER BY first_name ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ignore
}

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="row align-items-center my-3">
          <div class="col">
            <h3 class="page-title">Assigned Subjects</h3>
            <p class="text-muted mb-0">Subjects currently available for assessment and their assigned teachers.</p>
          </div>
          <div class="col-auto">
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#assignTeacher">
              <span class="fe fe-plus fe-16 mr-2"></span>Assign Teacher
            </button>
          </div>
        </div>

        <div class="card shadow">
          <div class="card-body">
            <table class="table table-hover" id="subjectsTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Subject</th>
                  <th>Class</th>
                  <th>Assigned Teacher</th>
                  <th class="text-right">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($subjects)): ?>
                  <tr><td colspan="5" class="text-center text-muted py-4">No subjects configured yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($subjects as $i => $s): ?>
                    <tr>
                      <td><?= $i + 1 ?></td>
                      <td><strong><?= htmlspecialchars((string) $s['subject'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><?= htmlspecialchars((string) $s['class'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td>
                        <?php if (!empty($s['teacher_name'])): ?>
                          <?= htmlspecialchars((string) $s['teacher_name'], ENT_QUOTES, 'UTF-8') ?>
                        <?php else: ?>
                          <span class="text-muted">Unassigned</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-right">
                        <form action="subject-assessment.php" method="post" class="d-inline">
                          <input type="hidden" name="subject" value="<?= (int) $s['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-primary">
                            <span class="fe fe-check-circle"></span> Process
                          </button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Assign teacher modal -->
  <div class="modal fade" id="assignTeacher" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form class="needs-validation assign_subject_form">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Assign Subject Teacher</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
          </div>
          <div class="modal-body">
            <div class="form-group">
              <label for="subject">Subject</label>
              <select id="subject" class="custom-select" required name="subject">
                <option value="">Select subject…</option>
                <?php foreach ($subjects as $s): ?>
                  <option value="<?= (int) $s['id'] ?>">
                    <?= htmlspecialchars((string) $s['subject'], ENT_QUOTES, 'UTF-8') ?>
                    — <?= htmlspecialchars((string) $s['class'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="teacher">Teacher</label>
              <select id="teacher" class="custom-select" required name="teacher">
                <option value="">Select teacher…</option>
                <?php foreach ($teachers as $t): ?>
                  <option value="<?= (int) $t['id'] ?>">
                    <?= htmlspecialchars(trim(($t['first_name'] ?? '') . ' ' . ($t['last_name'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                    <?php if (!empty($t['email'])): ?>
                      — <?= htmlspecialchars((string) $t['email'], ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Assign</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'HTML'
<script>
  if ($.fn && $.fn.DataTable) {
    $('#subjectsTable').DataTable({
      autoWidth: true,
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, 'All']]
    });
  }
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
