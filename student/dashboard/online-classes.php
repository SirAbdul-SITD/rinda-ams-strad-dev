<?php
// Online classes of the student's class: today's, coming and past ones. Join opens the teacher's meeting (Google Meet, Zoom).
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/online-classes-page.php';
if (!oc_ready($pdo)) { // the school has not turned online classes on
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../csrf-check.php';
    try {
        if (!csrf_ok()) {
            throw new OcError('This page was open for too long. Please press Join again.');
        }
        oc_go(oc_join($pdo, $student, is_string($_POST['class'] ?? null) ? (int) $_POST['class'] : 0));
    } catch (OcError $e) {
        student_flash($e->getMessage(), 'warning');
    } catch (PDOException $e) {
        error_log('online class join: ' . $e->getMessage());
        student_flash('That did not work. Please press Join again.', 'danger');
    }
    header('Location: online-classes.php', true, 303);
    exit;
}

$_SESSION['oc_page'] = 1; // not signed out as idle while a class is near or on: sp_in_test()
$classes = oc_for_student($pdo, $student);
$pageTitle = 'Online classes';
$extraHead = oc_page_css();
$extraScripts = oc_page_script();
require __DIR__ . '/../includes/page-top.php';
?>
<header class="phead"><div><h1 class="page-title">Online classes</h1><p>Join opens 10 minutes before the start. Your teacher sees that you joined.</p></div></header>
<?php if (oc_demo()): ?><div class="alert alert-info">In the demo, Join opens the front page of Google Meet, not a real class.</div><?php endif; ?>
<?= oc_page_blocks($classes, $student) ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
