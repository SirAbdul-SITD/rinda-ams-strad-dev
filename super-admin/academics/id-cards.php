<?php
// Academics > ID Cards: printable student ID cards (front and back) for a
// class or for chosen students. Card size is the standard 85.6 x 54 mm; ten
// cards fit on an A4 page.
declare(strict_types=1);

$pageTitle  = 'ID Cards';
$activePage = 'id-cards';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/person-picture.php'; // and school-logo.php
require_once __DIR__ . '/../../includes/class-list.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$classes = class_list_names($pdo);
$classId = (int) ($_GET['class_id'] ?? 0);
if (!isset($classes[$classId])) {
    $classId = 0;
}

$endDate = $pdo->prepare('SELECT end_date FROM sessions WHERE session = ?');
$endDate->execute([$curr_session]);
$sessionEnd = (string) ($endDate->fetchColumn() ?: '');
$defaultValid = $sessionEnd !== '' && strtotime($sessionEnd) ? date('F Y', strtotime($sessionEnd)) : 'End of ' . $curr_session;

/** The student's own photo when it can be printed; an iPhone HEIC file cannot. */
$printable = fn(array $s): string => preg_match('/\.(jpe?g|png|gif|webp)$/i', $p = person_photo($s['photo'] ?? '')) ? $p : '';

// ---------- Print view ----------
if (isset($_GET['print'])) {
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_GET['ids'] ?? [])))));
    if (!$ids) {
        header('Location: id-cards.php' . ($classId ? '?class_id=' . $classId : ''));
        exit;
    }
    $ids = array_slice($ids, 0, 500);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT s.id, s.firstName, s.lastName, s.admission_no, s.gender, s.photo, s.bloodGroup, s.dob,
            TRIM(c.class) AS class,
            (SELECT p.phoneNumber FROM parent_student ps JOIN parents p ON p.id = ps.parent_id
              WHERE ps.student_id = s.id AND ps.status = 1 AND p.phoneNumber <> '' ORDER BY ps.parent_student_id LIMIT 1) AS parent_phone
        FROM students s LEFT JOIN classes c ON c.id = s.class_id
        WHERE s.id IN ($in) ORDER BY c.class, s.firstName, s.lastName");
    $st->execute($ids);
    $students = $st->fetchAll(PDO::FETCH_ASSOC);
    $valid = trim((string) ($_GET['valid'] ?? '')) ?: $defaultValid;
    $backs = !empty($_GET['backs']);
    $logo = school_logo_src('../assets/images/logo.jpg?v=' . school_logo_version());
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ID cards &middot; <?= $h($SCH['name']) ?></title>
  <style>
    :root { --brand: #0b6b3a; --ink: #1f2937; --muted: #6b7280; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e5e7eb; font: 12px/1.3 -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: var(--ink); }
    .bar { position: sticky; top: 0; background: #fff; border-bottom: 1px solid #d1d5db; padding: 10px 16px; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; z-index: 2; }
    .bar a, .bar button { font: inherit; font-size: 14px; padding: 7px 14px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; color: var(--ink); text-decoration: none; cursor: pointer; }
    .bar button { background: #1b68ff; border-color: #1b68ff; color: #fff; }
    .bar span { color: var(--muted); font-size: 13px; }
    .sheet { display: flex; flex-wrap: wrap; gap: 6mm; padding: 10mm; justify-content: center; }
    .card { width: 85.6mm; height: 54mm; border-radius: 3mm; background: #fff; overflow: hidden; position: relative; box-shadow: 0 1px 3px rgba(0,0,0,.2); break-inside: avoid; page-break-inside: avoid; border: .2mm solid #d1d5db; }
    .front .top { background: var(--brand); color: #fff; display: flex; align-items: center; gap: 2mm; padding: 2mm 3mm; height: 12mm; }
    .front .top img { width: 8mm; height: 8mm; border-radius: 50%; background: #fff; object-fit: contain; }
    .front .top .school { font-weight: 700; font-size: 3.1mm; line-height: 1.1; }
    .front .top .kind { font-size: 2.2mm; letter-spacing: .12em; opacity: .9; }
    .front .body { display: flex; gap: 3mm; padding: 2.5mm 3mm; }
    .front .photo { width: 22mm; height: 27mm; border-radius: 1.5mm; object-fit: cover; background: #f3f4f6; border: .3mm solid #e5e7eb; flex: none; }
    .front .name { font-weight: 800; font-size: 3.6mm; line-height: 1.1; margin-bottom: 1.5mm; }
    .front dl { margin: 0; display: grid; grid-template-columns: auto 1fr; gap: .6mm 2mm; font-size: 2.6mm; }
    .front dt { color: var(--muted); }
    .front dd { margin: 0; font-weight: 600; }
    .front .foot { position: absolute; left: 0; right: 0; bottom: 0; height: 4.5mm; background: var(--brand); color: #fff; font-size: 2.2mm; display: flex; align-items: center; justify-content: space-between; padding: 0 3mm; }
    .back { padding: 4mm 5mm; font-size: 2.6mm; display: flex; flex-direction: column; justify-content: space-between; }
    .back h4 { margin: 0 0 1.5mm; font-size: 3mm; color: var(--brand); }
    .back p { margin: 0 0 1.2mm; }
    .back .sign { border-top: .2mm solid var(--ink); width: 32mm; text-align: center; padding-top: .8mm; font-size: 2.2mm; color: var(--muted); align-self: flex-end; }
    @media print {
      body { background: #fff; }
      .bar { display: none; }
      .sheet { padding: 0; gap: 4mm; justify-content: flex-start; }
      .card { box-shadow: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      @page { size: A4; margin: 10mm; }
    }
  </style>
<?php require_once __DIR__ . '/../../includes/paper-script.php'; echo paper_script(); ?>
</head>
<body>
  <div class="bar">
    <a href="id-cards.php<?= $classId ? '?class_id=' . $classId : '' ?>">&larr; Back</a>
    <button type="button" onclick="window.print()">Print</button>
    <span><?= count($students) ?> card<?= count($students) === 1 ? '' : 's' ?><?= $backs ? ' with backs' : '' ?>. Print at 100% scale (not "fit to page") so cards come out at the real size.</span>
  </div>
  <div class="sheet">
    <?php foreach ($students as $s): ?>
      <div class="card front">
        <div class="top">
          <img src="<?= $h($logo) ?>" alt="">
          <div><div class="school"><?= $h($SCH['name']) ?></div><div class="kind">STUDENT ID CARD</div></div>
        </div>
        <div class="body">
          <img class="photo" src="<?= $h(person_card_picture($s['firstName'] . ' ' . $s['lastName'], $printable($s), $s['gender'], '../../uploads/student-profiles/')) ?>" alt="" onerror="this.style.visibility='hidden'">
          <div>
            <div class="name"><?= $h(trim($s['firstName'] . ' ' . $s['lastName'])) ?></div>
            <dl>
              <dt>Adm. no</dt><dd><?= $h($s['admission_no'] ?: '—') ?></dd>
              <dt>Class</dt><dd><?= $h($s['class'] ?: '—') ?></dd>
              <dt>Session</dt><dd><?= $h($curr_session) ?></dd>
              <?php if (!empty($s['bloodGroup'])): ?><dt>Blood group</dt><dd><?= $h($s['bloodGroup']) ?></dd><?php endif; ?>
            </dl>
          </div>
        </div>
        <div class="foot"><span>Valid until <?= $h($valid) ?></span><span><?= $h($s['gender'] ?: '') ?></span></div>
      </div>
      <?php if ($backs): ?>
        <div class="card back">
          <div>
            <h4>If found, please return to</h4>
            <p><strong><?= $h($SCH['name']) ?></strong></p>
            <?php if (trim((string) $SCH['address']) !== ''): ?><p><?= $h($SCH['address']) ?></p><?php endif; ?>
            <p><?= $h($SCH['email']) ?></p>
            <?php if (!empty($s['parent_phone'])): ?><p>Parent / guardian: <?= $h($s['parent_phone']) ?></p><?php endif; ?>
            <p style="color:#6b7280">This card belongs to the school and must be shown on request.</p>
          </div>
          <div class="sign">Head of School</div>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</body>
</html>
    <?php
    exit;
}

// ---------- Choose students ----------
$students = [];
if ($classId) {
    $st = $pdo->prepare("SELECT id, TRIM(CONCAT(firstName, ' ', lastName)) AS name, admission_no, photo
        FROM students WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?) ORDER BY firstName, lastName");
    $st->execute([$classId, $classId]);
    $students = $st->fetchAll(PDO::FETCH_ASSOC);
}
$noPhoto = count(array_filter($students, fn($s) => $printable($s) === ''));

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-1">ID Cards</h2>
            <p class="text-muted mb-0">Print student ID cards for a class. Cards are standard bank-card size, ten to an A4 page.</p>
          </div>
        </div>

        <form method="get" class="form-inline mb-3">
          <label for="class_id" class="mr-2">Class</label>
          <select class="custom-select mr-2" id="class_id" name="class_id" onchange="this.form.submit()">
            <option value="">Choose a class</option>
            <?php foreach ($classes as $id => $name): ?>
              <option value="<?= $id ?>" <?= $id === $classId ? 'selected' : '' ?>><?= $h($name) ?></option>
            <?php endforeach; ?>
          </select>
          <noscript><button class="btn btn-primary">Show</button></noscript>
        </form>

        <?php if ($classId): ?>
          <form method="get" target="_blank" class="card shadow mb-4" id="cardsForm">
            <input type="hidden" name="print" value="1">
            <input type="hidden" name="class_id" value="<?= $classId ?>">
            <div class="card-body">
              <?php if (!$students): ?>
                <p class="text-muted mb-0">No active students in this class.</p>
              <?php else: ?>
                <div class="form-row align-items-end mb-3">
                  <div class="form-group col-md-4 mb-2">
                    <label for="valid">Valid until</label>
                    <input class="form-control" id="valid" name="valid" maxlength="40" value="<?= $h($defaultValid) ?>">
                  </div>
                  <div class="form-group col-md-4 mb-2">
                    <div class="custom-control custom-checkbox">
                      <input type="checkbox" class="custom-control-input" id="backs" name="backs" value="1" checked>
                      <label class="custom-control-label" for="backs">Print the back (return address)</label>
                    </div>
                  </div>
                  <div class="form-group col-md-4 mb-2 text-md-right">
                    <button class="btn btn-primary"><span class="fe fe-printer mr-2"></span>Print selected cards</button>
                  </div>
                </div>
                <?php if ($noPhoto): ?>
                  <p class="text-muted small"><?= $noPhoto === 1 ? '1 student has' : $noPhoto . ' students have' ?> no photo and <?= $noPhoto === 1 ? 'is' : 'are' ?> not ticked. Tick them to print their cards <?= school_is_first() ? 'with the school picture' : 'with their initials, so that a photo can be stuck on' ?>.</p>
                <?php endif; ?>
                <table class="table table-sm table-hover mb-0">
                  <thead><tr>
                    <th style="width:40px"><input type="checkbox" id="checkAll"<?= $noPhoto ? '' : ' checked' ?> aria-label="Select all"></th>
                    <th>Name</th><th>Admission no</th><th>Photo</th>
                  </tr></thead>
                  <tbody>
                    <?php foreach ($students as $s): ?>
                      <tr>
                        <td><input type="checkbox" class="pick" name="ids[]" value="<?= (int) $s['id'] ?>"<?= $printable($s) !== '' ? ' checked' : '' ?> aria-label="Select <?= $h($s['name']) ?>"></td>
                        <td><?= $h($s['name']) ?></td>
                        <td><?= $h($s['admission_no'] ?: '—') ?></td>
                        <td><?= $printable($s) !== '' ? '<span class="text-success small">Yes</span>' : '<span class="text-muted small">No photo</span>' ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              <?php endif; ?>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('#checkAll').on('change', function () { $('.pick').prop('checked', this.checked); });
  $('#cardsForm').on('submit', function (e) {
    if (!$('.pick:checked').length) { e.preventDefault(); alert('Select at least one student.'); }
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
