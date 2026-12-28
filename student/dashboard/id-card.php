<?php
// The student's ID card on the phone: the front of the printed card (super-admin/academics/id-cards.php), with nothing private on it.
require __DIR__ . '/../settings.php';

$st = $pdo->prepare('SELECT end_date FROM sessions WHERE session = ?');
$st->execute([$session]);
$end = strtotime((string) ($st->fetchColumn() ?: '')) ?: 0;
$valid = $end ? date('F Y', $end) : 'End of ' . $session; // as on the printed card
$photo = sp_photo($student);

$pageTitle = 'My ID card';
$extraHead = <<<'CSS'
<style>
  .idc{position:relative;max-width:400px;margin:0 auto 1.5rem;border:1px solid var(--border);border-radius:var(--r-xl);background:var(--surface);box-shadow:var(--shadow-2);overflow:hidden}
  .idc-top{display:flex;align-items:center;gap:.75rem;padding:1.25rem 1.25rem 4.5rem;background:var(--accent);color:var(--on-accent)}
  .idc-top img{flex:none;width:48px;height:48px;border-radius:50%;background:#fff;object-fit:contain}
  .idc-top strong{display:block;font-size:1.0625rem;line-height:1.25}.idc-top small{opacity:.9;font-size:.8125rem}
  .idc-photo{display:block;margin:-3.25rem auto 0;width:128px}
  .idc-photo .ava{width:128px;height:128px;border:4px solid var(--surface);font-size:2.5rem}
  .idc h2{margin:.75rem 1.25rem 0;font-size:1.5rem;line-height:1.2;text-align:center;overflow-wrap:anywhere}
  .idc-kind{margin:.25rem 0 0;text-align:center;color:var(--text-2)}
  .idc dl{display:grid;grid-template-columns:1fr 1fr;gap:1rem 1.25rem;margin:1.25rem 0 0;padding:1.25rem;border-top:1px solid var(--border)}
  .idc dt{color:var(--text-2);font-size:.8125rem;font-weight:400}.idc dd{margin:0;font-size:1.0625rem;font-weight:600;overflow-wrap:anywhere}
</style>
CSS;
require __DIR__ . '/../includes/page-top.php';
?>
<div class="phead"><div><h1 class="page-title">My ID card</h1><p>Show it at school when someone asks who you are.</p></div></div>
<article class="idc" aria-label="Student ID card">
  <div class="idc-top"><img src="../app.php?f=logo" alt="" onerror="this.remove()"><div><strong><?= sp_h($school_name ?: $SCH['name']) ?></strong><small>Student ID card</small></div></div>
  <div class="idc-photo"><?= ui_avatar($full_name, $photo) ?></div>
  <h2><?= sp_h($full_name) ?></h2>
  <p class="idc-kind">Student</p>
  <dl>
    <div><dt>Admission no</dt><dd><?= sp_h($student['admission_no'] ?: '-') ?></dd></div>
    <div><dt>Class</dt><dd><?= sp_h($student['class'] ?: '-') ?></dd></div>
    <div><dt>Session</dt><dd><?= sp_h($session) ?></dd></div>
    <div><dt>Valid until</dt><dd><?= sp_h($valid) ?></dd></div>
  </dl>
</article>
<?php require __DIR__ . '/../includes/page-bottom.php';
