<?php
// The student's own report card for one term, the same as the parent's page (student/includes/result-body.php).
//   ?session=..&term=..           on screen
//   ?session=..&term=..&print=..  in the school's own format, ready to print
//   ?f=..                         a picture of that format: signature, stamp
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../parent/includes/own-results.php';

function student_no_result(string $why = ''): void
{
    if ($why !== '') {
        student_flash($why, 'info');
    }
    header('Location: results.php');
    exit;
}

if (!sp_results_allowed($pdo, $user_id)) {
    if (isset($_GET['f'])) {
        http_response_code(404);
        exit;
    }
    student_no_result(); // the list says why
}
if (isset($_GET['f'])) {
    require_once __DIR__ . '/../../includes/report-card.php';
    rf_image_send($pdo, false);
}

$t = is_string($_GET['term'] ?? null) && in_array($_GET['term'], ['1', '2', '3'], true) ? (int) $_GET['term'] : 0;
// The year exactly as the school wrote it, so another spelling can't slip past the release check.
$known = $pdo->prepare('SELECT session FROM sessions WHERE session = ? LIMIT 1');
$known->execute([is_string($_GET['session'] ?? null) ? $_GET['session'] : '']);
$year = $known->fetchColumn();
if (!$t || $year === false || (isset($_GET['print']) && $_GET['print'] !== (string) $user_id)) {
    student_no_result('Please choose a term from the list.');
}
$year = (string) $year;
$when = release_term_name($t) . ' ' . $year;
if (!release_open($pdo, result_term_classes($pdo, $student, $year, $t)['class_id'], $year, $t)) {
    student_no_result("$when results are not out yet. The school will say when they are ready.");
}
if (!parent_term_has_results($pdo, $user_id, $year, $t)) {
    student_no_result("No marks have been entered for $when yet.");
}
$here = 'result.php?' . http_build_query(['session' => $year, 'term' => $t]);

if (isset($_GET['print'])) {
    require_once __DIR__ . '/../../includes/report-card-ui.php';
    require_once __DIR__ . '/../includes/result-print.php';
    if (rf_ready($pdo)) {
        $o = ['logo' => '../app.php?f=logo', 'photos' => '../photo.php?f=', 'image' => 'result.php?f='] + rf_options($pdo, 'student');
        $set = student_card_clean(parent_report_card_set($pdo, $student, $year, $t, $o));
        if ($set['cards']) {
            ob_start(static fn(string $html): string => str_replace('../assets/images/logo.jpg', '../app.php?f=logo', $html)); // the tab icon
            rc_print_page($set, rc_meta($pdo, $year, $t), $o['image'], $full_name . ', ' . $when, $here);
        }
    }
    header('Location: ' . $here); // no format of the school's own: the page itself is printed
    exit;
}

require_once __DIR__ . '/../../includes/result-print.php';
$pageTitle = 'Report card';
require_once __DIR__ . '/../../includes/result-summary.php';
$extraHead = result_print_css() . result_summary_css();
require __DIR__ . '/../includes/page-top.php';
(static function (int $id, string $session, int $term) use ($pdo, $SCH, $school_name, $days_opened): void {
    $term_name = release_term_name($term);
    $resultViewer = 'student';
    require __DIR__ . '/../includes/result-body.php';
})($user_id, $year, $t);
require __DIR__ . '/../includes/page-bottom.php';
