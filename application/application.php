<?php
require 'db.php';
$ref = $_SESSION['ref'] ?? '';
if (empty($ref)) {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/../includes/application-guard.php';
require_once __DIR__ . '/../includes/application-leave.php';
$st = $pdo->prepare('SELECT * FROM applications WHERE ref = ? LIMIT 1');
$st->execute([$ref]);
$application = $st->fetch(PDO::FETCH_ASSOC);
if (!$application) {
    unset($_SESSION['ref']);
    header('Location: index.php');
    exit;
}
if ($application['status'] !== 'Initiated') { // sent already: show how far it is
    header('Location: application-status.php');
    exit;
}
$saved = application_may_refill($ref) ? $application : [];
$answered = trim((string) ($saved['student_firstName'] ?? '')) !== '';
$token = application_token();
require_once __DIR__ . '/../includes/public-page.php';
public_page_top($SCH, ['title' => 'Application form', 'h1' => 'New student application', 'sub' => 'Your answers are saved each time you press "Next".']);
?>
    <script>window.CSRF_TOKEN = <?= json_encode($token, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <div class="card app-intro">
      <p>Your reference number: <strong><?= application_h($ref) ?></strong>. With it and your email address you can come back and go on. Questions marked with * must be answered.</p>
      <?php if ($answered): ?><p><strong>We kept the answers you gave before.</strong> Please check them and go on.</p><?php endif; ?>
    </div>
    <div class="card">
      <?= application_form_html($pdo, $SCH, ['saved' => $saved, 'hidden' => ['ref' => $ref], 'draft' => true, 'ref' => $ref, 'upload' => ['ref' => $ref, 'csrf_token' => $token]]) ?>
    </div>
<?php
echo application_leave_js();
public_page_bottom($token);
