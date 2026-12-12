<?php
// Shown instead of a system page (SMS & WhatsApp, AI drafting, Backup, Student
// photos, Database update) to super admin accounts whose type isn't
// 'super_admin'. Included at page scope right after ../settings.php, before the
// page handles anything, so nothing on the page can run or be saved.
declare(strict_types=1);

require_once __DIR__ . '/../includes/owner.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(403);
    $wantsJson = stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'json') !== false
        || !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        || ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') === 'cors';
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'ok' => false, 'message' => sa_owner_only_text()]);
        exit;
    }
}

$pageTitle = $pageTitle ?? 'Restricted';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-8">
        <h2 class="page-title my-3"><?= htmlspecialchars((string) $pageTitle, ENT_QUOTES, 'UTF-8') ?></h2>
        <div class="card shadow mb-4" style="opacity:.75">
          <div class="card-body text-center py-5">
            <span class="fe fe-lock fe-32 text-muted d-block mb-3"></span>
            <h5 class="text-muted mb-2">Restricted</h5>
            <p class="text-muted mb-4"><?= htmlspecialchars(sa_owner_only_text(), ENT_QUOTES, 'UTF-8') ?></p>
            <a href="index.php" class="btn btn-outline-secondary">Back to Settings</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
exit;
