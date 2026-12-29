<?php
// Assessments > Question Bank: past questions and answers by subject and class.
declare(strict_types=1);

$pageTitle  = 'Question Bank';
$activePage = 'question-bank';

require_once __DIR__ . '/../settings.php';

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$flash = $_SESSION['qbank_flash'] ?? null;
unset($_SESSION['qbank_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $result = null;
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $result = ['type' => 'danger', 'message' => 'Invalid session. Please refresh and try again.'];
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM question_bank WHERE id = ?')->execute([$id]);
        $result = ['type' => 'success', 'message' => 'Question deleted.'];
    } elseif ($action === 'save') {
        $f = [];
        foreach (['source', 'question', 'answer', 'subject', 'class'] as $k) {
            $f[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        if ($f['question'] === '' || $f['subject'] === '' || $f['class'] === '') {
            $result = ['type' => 'danger', 'message' => 'Question, subject and class are required.'];
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare('UPDATE question_bank SET source = ?, question = ?, answer = ?, subject = ?, class = ? WHERE id = ?')
                        ->execute([$f['source'], $f['question'], $f['answer'], $f['subject'], $f['class'], $id]);
                    $result = ['type' => 'success', 'message' => 'Question updated.'];
                } else {
                    $pdo->prepare('INSERT INTO question_bank (source, question, answer, subject, class) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$f['source'], $f['question'], $f['answer'], $f['subject'], $f['class']]);
                    $result = ['type' => 'success', 'message' => 'Question added.'];
                }
            } catch (PDOException $e) {
                error_log('question-bank save: ' . $e->getMessage());
                $result = ['type' => 'danger', 'message' => 'Could not save the question.'];
            }
        }
    }
    $_SESSION['qbank_flash'] = $result;
    header('Location: question-bank.php');
    exit;
}

$questions = $pdo->query('SELECT * FROM question_bank ORDER BY subject, class, id DESC')->fetchAll(PDO::FETCH_ASSOC);
$subjects = $pdo->query('SELECT DISTINCT subject FROM subjects WHERE subject IS NOT NULL AND subject <> "" ORDER BY subject')->fetchAll(PDO::FETCH_COLUMN);
$classes = $pdo->query('SELECT class FROM classes WHERE status = 1 ORDER BY section_id + 0, class')->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="h4 mb-1">Question Bank</h2>
            <p class="text-muted mb-0">Past questions and answers by subject and class.</p>
          </div>
          <div class="col-auto">
            <button type="button" class="btn btn-primary" id="newQuestionBtn"><span class="fe fe-plus fe-16 mr-2"></span>New Question</button>
          </div>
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
                    <td class="text-nowrap">
                      <button type="button" class="btn btn-sm copy-question" title="Copy question" data-question="<?= $h($q['question']) ?>"><i class="fe fe-copy"></i></button>
                      <button type="button" class="btn btn-sm edit-question" title="Edit" data-q="<?= $h(json_encode($q)) ?>"><i class="fe fe-edit-2"></i></button>
                      <form method="post" class="d-inline delete-question-form">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                        <button type="submit" class="btn btn-sm text-danger" title="Delete"><i class="fe fe-trash-2"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="questionModal" tabindex="-1" role="dialog" aria-labelledby="questionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <form method="post" class="modal-content" id="questionForm">
        <div class="modal-header">
          <h5 class="modal-title" id="questionModalLabel">New Question</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="">
          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="qSubject">Subject</label>
              <select class="custom-select" id="qSubject" name="subject" required>
                <option value="">Select subject</option>
                <?php foreach ($subjects as $s): ?><option value="<?= $h($s) ?>"><?= $h($s) ?></option><?php endforeach; ?>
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
          <button type="submit" class="btn btn-primary" id="questionSave">Add Question</button>
        </div>
      </form>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('#questionsTable').DataTable({ pageLength: 25, order: [], language: { emptyTable: 'No questions yet. Use New Question to add one.' } });
  function keep(sel, v) { // keep a subject/class name that is no longer in the list
    v = v ? String(v) : '';
    if (v && !$(sel + ' option').filter(function () { return this.value === v; }).length) $(sel).append($('<option>').val(v).text(v));
    $(sel).val(v);
  }
  $('#newQuestionBtn').on('click', function () {
    var f = $('#questionForm')[0]; f.reset(); $(f).find('[name=id]').val('');
    $('#questionModalLabel').text('New Question'); $('#questionSave').text('Add Question'); $('#questionModal').modal('show');
  });
  $(document).on('click', '.edit-question', function () {
    var q = $(this).data('q'), f = $('#questionForm');
    f.find('[name=id]').val(q.id); keep('#qSubject', q.subject); keep('#qClass', q.class);
    $('#qSource').val(q.source || ''); $('#qQuestion').val(q.question || ''); $('#qAnswer').val(q.answer || '');
    $('#questionModalLabel').text('Edit Question'); $('#questionSave').text('Save Changes'); $('#questionModal').modal('show');
  });
  $(document).on('submit', '.delete-question-form', function () { return confirm('Delete the question "' + String($(this).closest('tr').find('.copy-question').data('question')).slice(0, 90) + '"? This cannot be undone.'); });
  $(document).on('click', '.copy-question', function () {
    var btn = $(this), text = String(btn.data('question'));
    var done = function () { btn.attr('title', 'Copied').find('i').removeClass('fe-copy').addClass('fe-check'); };
    if (navigator.clipboard) { navigator.clipboard.writeText(text).then(done); }
    else { var t = $('<textarea>').val(text).appendTo('body').select(); document.execCommand('copy'); t.remove(); done(); }
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
