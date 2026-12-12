<?php
// Messages > Templates: ready-made messages for parents, teachers, staff and students.
// Add, change and delete them; "Use" opens compose.php with the template filled in.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/message-send.php';
msg_ensure($pdo);

$audience = (string) ($_GET['to'] ?? 'parents');
if (!isset(MESSAGE_AUDIENCES[$audience])) {
    $audience = 'parents';
}
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$flash = $_SESSION['tpl_flash'] ?? null;
unset($_SESSION['tpl_flash']);
$back = function (string $type, string $msg, string $to) {
    $_SESSION['tpl_flash'] = ['type' => $type, 'message' => $msg];
    header('Location: templates.php?to=' . urlencode($to), true, 303);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to = (string) ($_POST['audience'] ?? $audience);
    if (!isset(MESSAGE_AUDIENCES[$to])) {
        $to = $audience;
    }
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $back('danger', 'Your session expired. Please try again.', $to);
    }
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'delete' && $id) {
        $st = $pdo->prepare('SELECT title FROM message_templates WHERE id = ?');
        $st->execute([$id]);
        $title = (string) $st->fetchColumn();
        $pdo->prepare('DELETE FROM message_templates WHERE id = ?')->execute([$id]);
        activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'delete', 'messages/templates', 'Deleted message template "' . mb_substr($title, 0, 100) . '"');
        $back('success', 'Template deleted.', $to);
    }
    if ($action === 'save') {
        $title = trim(preg_replace('/[\r\n]+/', ' ', (string) ($_POST['title'] ?? '')));
        $body = trim((string) ($_POST['body'] ?? ''));
        $cat = trim((string) ($_POST['category'] ?? '')) ?: 'General';
        if ($title === '' || $body === '') {
            $back('danger', 'A template needs a subject and a message.', $to);
        }
        $args = [$to, mb_substr($cat, 0, 100), mb_substr($title, 0, 255), mb_substr($body, 0, 20000)];
        if ($id) {
            $st = $pdo->prepare('UPDATE message_templates SET audience = ?, category = ?, title = ?, body = ?, updated_at = NOW() WHERE id = ?');
            $st->execute(array_merge($args, [$id]));
            $msg = 'Template saved.';
        } else {
            $pdo->prepare('INSERT INTO message_templates (audience, category, title, body) VALUES (?, ?, ?, ?)')->execute($args);
            $msg = 'Template added.';
        }
        activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, $id ? 'update' : 'create', 'messages/templates', ($id ? 'Changed' : 'Added') . ' message template "' . mb_substr($title, 0, 100) . '"');
        $back('success', $msg, $to);
    }
    $back('danger', 'Unknown action.', $to);
}

$q = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT id, category, title, body FROM message_templates WHERE audience = ?';
$args = [$audience];
if ($q !== '') {
    $sql .= ' AND (title LIKE ? OR body LIKE ? OR category LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($args, $like, $like, $like);
}
$st = $pdo->prepare($sql . ' ORDER BY category, title');
$st->execute($args);
$byCat = [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $t) {
    $byCat[$t['category']][] = $t;
}
$counts = $pdo->query('SELECT audience, COUNT(*) FROM message_templates GROUP BY audience')->fetchAll(PDO::FETCH_KEY_PAIR);
$cats = $pdo->query('SELECT DISTINCT category FROM message_templates ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle  = 'Message templates';
$activePage = 'templates';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
          <h2 class="h4 mb-2 mr-3">Message templates</h2>
          <button type="button" class="btn btn-primary btn-sm mb-2 js-new"><span class="fe fe-plus mr-1"></span> New template</button>
        </div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <div class="d-flex flex-wrap align-items-center mb-3">
          <div class="btn-group mb-2 mr-3 flex-wrap">
            <?php foreach (MESSAGE_AUDIENCES as $key => $a): ?>
              <a href="templates.php?to=<?= $key ?>" class="btn btn-sm <?= $key === $audience ? 'btn-primary' : 'btn-outline-primary' ?>"><?= $h($a['label']) ?> <span class="badge badge-light"><?= (int) ($counts[$key] ?? 0) ?></span></a>
            <?php endforeach; ?>
          </div>
          <form class="form-inline mb-2" method="get">
            <input type="hidden" name="to" value="<?= $h($audience) ?>">
            <input type="search" class="form-control form-control-sm mr-2" name="q" value="<?= $h($q) ?>" placeholder="Search templates" aria-label="Search templates">
            <button class="btn btn-sm btn-outline-secondary">Search</button>
          </form>
        </div>

        <?php if (!$byCat): ?>
          <div class="card shadow"><div class="card-body text-muted"><?= $q !== '' ? 'No templates match your search.' : 'No templates for ' . $h(strtolower(MESSAGE_AUDIENCES[$audience]['label'])) . ' yet. Add one with New template.' ?></div></div>
        <?php endif; ?>
        <?php foreach ($byCat as $cat => $list): ?>
          <h3 class="h6 text-uppercase text-muted mt-4 mb-2"><?= $h($cat) ?></h3>
          <div class="row">
            <?php foreach ($list as $t): ?>
              <div class="col-md-6 col-lg-4 mb-3">
                <div class="card shadow h-100">
                  <div class="card-body">
                    <strong class="d-block mb-1"><?= $h($t['title']) ?></strong>
                    <p class="small text-muted mb-0" style="white-space:pre-line"><?= $h(mb_strimwidth($t['body'], 0, 220, '…')) ?></p>
                  </div>
                  <div class="card-footer bg-transparent d-flex flex-wrap">
                    <a class="btn btn-sm btn-primary mr-2 mb-1" href="compose.php?to=<?= $h($audience) ?>&amp;tpl=<?= (int) $t['id'] ?>">Use</a>
                    <button type="button" class="btn btn-sm btn-outline-secondary mr-2 mb-1 js-edit"
                      data-id="<?= (int) $t['id'] ?>" data-title="<?= $h($t['title']) ?>" data-category="<?= $h($t['category']) ?>" data-body="<?= $h($t['body']) ?>">Edit</button>
                    <form method="post" class="mb-1" onsubmit="return confirm('Delete this template?');">
                      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                      <input type="hidden" name="audience" value="<?= $h($audience) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</main>

<div class="modal fade" id="tplModal" tabindex="-1" role="dialog" aria-labelledby="tplModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <form class="modal-content" method="post">
      <div class="modal-header">
        <h5 class="modal-title" id="tplModalTitle">New template</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="tplId" value="0">
        <div class="form-row">
          <div class="form-group col-sm-6">
            <label for="tplAudience">For</label>
            <select class="custom-select" name="audience" id="tplAudience">
              <?php foreach (MESSAGE_AUDIENCES as $key => $a): ?>
                <option value="<?= $key ?>"<?= $key === $audience ? ' selected' : '' ?>><?= $h($a['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group col-sm-6">
            <label for="tplCategory">Category</label>
            <input type="text" class="form-control" name="category" id="tplCategory" list="tplCats" maxlength="100" placeholder="General">
            <datalist id="tplCats"><?php foreach ($cats as $c): ?><option value="<?= $h($c) ?>"><?php endforeach; ?></datalist>
          </div>
        </div>
        <div class="form-group">
          <label for="tplTitle">Subject</label>
          <input type="text" class="form-control" name="title" id="tplTitle" maxlength="255" required>
        </div>
        <div class="form-group mb-0">
          <label for="tplBody">Message</label>
          <textarea class="form-control" name="body" id="tplBody" rows="8" required></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save template</button>
      </div>
    </form>
  </div>
</div>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  var aud = $('#tplAudience').val();
  $('.js-new').on('click', function () {
    $('#tplModalTitle').text('New template');
    $('#tplId').val(0); $('#tplTitle, #tplBody, #tplCategory').val(''); $('#tplAudience').val(aud);
    $('#tplModal').modal('show');
  });
  $('.js-edit').on('click', function () {
    var b = $(this);
    $('#tplModalTitle').text('Edit template');
    $('#tplId').val(b.data('id')); $('#tplTitle').val(b.data('title')); $('#tplCategory').val(b.data('category'));
    $('#tplBody').val(b.attr('data-body')); $('#tplAudience').val(aud);
    $('#tplModal').modal('show');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
