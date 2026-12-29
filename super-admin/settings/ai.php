<?php
// Settings > AI drafting: which AI service drafts lesson notes for teachers.
// The service's key lives only in the server's .env file; this page only says
// whether it is there.
declare(strict_types=1);

$pageTitle  = 'AI drafting';
$activePage = 'ai';

require_once __DIR__ . '/../settings.php';
if (!$is_owner) { require __DIR__ . '/locked.php'; } // main super admin account only
require_once __DIR__ . '/../../includes/lesson-notes.php';
require_once __DIR__ . '/../../includes/ai-draft.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$providers = ai_providers();
ai_ensure($pdo);

$flash = $_SESSION['ai_flash'] ?? null;
unset($_SESSION['ai_flash']);
$sample = $_SESSION['ai_sample'] ?? null;
unset($_SESSION['ai_sample']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Your session expired. Please try again.');
        }
        if ($action === 'save') {
            $p = (string) ($_POST['provider'] ?? '');
            if ($p !== '' && !isset($providers[$p])) {
                throw new RuntimeException('Choose one of the listed services.');
            }
            $model = trim((string) ($_POST['model'][$p] ?? ''));
            if ($model !== '' && !preg_match('~^[A-Za-z0-9@/._:\-]{1,100}$~', $model)) {
                throw new RuntimeException('The model name can only use letters, numbers and @ / . _ : -');
            }
            if ($p !== '' && $model === $providers[$p]['model']) {
                $model = '';
            }
            ai_setting_set($pdo, 'ai_provider', $p);
            ai_setting_set($pdo, 'ai_model', $p === '' ? '' : $model);
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'update', 'settings/ai.php',
                $p === '' ? 'Switched AI drafting off' : 'AI drafting uses ' . $providers[$p]['name'] . ($model !== '' ? " ($model)" : ''));
            $_SESSION['ai_flash'] = ['type' => 'success', 'message' => $p === '' ? 'AI drafting is switched off.' : 'Saved. Teachers now see "Draft with AI" on the lesson-note form' . (ai_missing_keys($p) ? ' once your website technician has added the key.' : '.')];
        } elseif ($action === 'test') {
            $t0 = microtime(true);
            $draft = ai_draft_lesson_note($pdo, ['subject' => 'Mathematics', 'class' => 'Primary 2', 'term' => 1, 'week' => 3,
                'topic' => 'Addition of two-digit numbers', 'subtopic' => 'Addition without carrying', 'duration' => '40 minutes', 'scheme' => '']);
            $c = ai_config($pdo);
            $_SESSION['ai_flash'] = ['type' => 'success', 'message' => sprintf('It works. %s (%s) drafted a sample note in %.0f seconds.', $c['name'], $c['model'], microtime(true) - $t0)];
            $_SESSION['ai_sample'] = $draft;
        }
    } catch (RuntimeException $e) {
        $_SESSION['ai_flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
    } catch (Throwable $e) {
        error_log('settings/ai: ' . $e->getMessage());
        $_SESSION['ai_flash'] = ['type' => 'danger', 'message' => 'Something went wrong. Please try again.'];
    }
    header('Location: ai.php');
    exit;
}

$cfg = ai_config($pdo);
$savedModel = trim(ai_setting($pdo, 'ai_model'));

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-10">
        <div class="phead"><div>
          <h1 class="page-title">AI drafting</h1>
          <p>Teachers can press <strong>Draft with AI</strong> on the lesson-note form to fill in the objectives, presentation, evaluation and the other sections from the subject, class, topic and scheme of work. They read and correct the draft before they submit it; nothing is saved until they do. The AI service charges the school's account for each draft (each teacher can draft up to 20 notes an hour).</p>
        </div></div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <form method="post" class="card shadow-sm mb-4" id="aiForm">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="save">
          <div class="card-header"><strong>Which AI service</strong></div>
          <div class="list-group list-group-flush">
            <label class="list-group-item mb-0 d-flex align-items-start" for="pOff">
              <input type="radio" class="mt-1 mr-3" name="provider" id="pOff" value=""<?= $cfg['provider'] === '' ? ' checked' : '' ?>>
              <span><strong>Off</strong><br><span class="small text-muted">Teachers write lesson notes themselves; the AI button is hidden.</span></span>
            </label>
            <?php foreach ($providers as $k => $p): $miss = ai_missing_keys($k); ?>
              <div class="list-group-item">
                <label class="d-flex align-items-start mb-0" for="p_<?= $h($k) ?>">
                  <input type="radio" class="mt-1 mr-3" name="provider" id="p_<?= $h($k) ?>" value="<?= $h($k) ?>"<?= $cfg['provider'] === $k ? ' checked' : '' ?>>
                  <span class="flex-fill"><strong><?= $h($p['name']) ?></strong>
                    <?php if ($miss): ?>
                      <span class="badge badge-warning ml-1">No key yet</span><br>
                      <span class="small text-muted">Add <?= implode(' and ', array_map(fn($x) => '<code>' . $h($x) . '</code>', $miss)) ?> to the server's <code>.env</code> file (for your website technician). <?= $h($p['help']) ?></span>
                    <?php else: ?>
                      <span class="badge badge-success ml-1">Key is in place</span>
                    <?php endif; ?>
                  </span>
                </label>
                <div class="form-group mb-0 mt-2 ml-4 pl-1" style="max-width:420px">
                  <label class="small mb-1" for="m_<?= $h($k) ?>">Version of the service</label>
                  <input class="form-control form-control-sm" id="m_<?= $h($k) ?>" name="model[<?= $h($k) ?>]" maxlength="100"
                    value="<?= $h($cfg['provider'] === $k && $savedModel !== '' ? $savedModel : $p['model']) ?>">
                  <small class="form-text text-muted">Leave as <code><?= $h($p['model']) ?></code> unless your website technician says otherwise.</small>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="card-footer text-right"><button class="btn btn-primary" id="aiSave">Save</button></div>
        </form>

        <div class="card shadow-sm mb-4">
          <div class="card-header"><strong>Try it</strong></div>
          <div class="card-body">
            <?php if (ai_ready($pdo)): ?>
              <p class="small text-muted">Drafts a sample note (Primary 2 Mathematics, addition) with <?= $h($cfg['name']) ?> to check that it works. The service charges for one draft.</p>
              <form method="post" id="aiTest" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Drafting… up to a minute';">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="test">
                <button class="btn btn-outline-primary"><span class="fe fe-zap mr-1"></span>Draft a sample note</button>
              </form>
            <?php else: ?>
              <p class="small text-muted mb-0">Choose a service and save. When its key is in place, you can try it here.</p>
            <?php endif; ?>
            <?php if (is_array($sample)): ?>
              <hr>
              <?php foreach (LN_SECTIONS as $k => [$label]): if (trim((string) ($sample[$k] ?? '')) === '') continue; ?>
                <h6 class="mt-3"><?= $h($label) ?></h6>
                <div class="small" style="white-space:pre-wrap"><?= $h($sample[$k]) ?></div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
