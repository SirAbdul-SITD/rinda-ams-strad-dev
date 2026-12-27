<?php
// A child's report card in the school's own format, ready to print. The same checks as results.php.
require_once '../settings.php';
require_once __DIR__ . '/../../includes/report-card-ui.php';
require_once __DIR__ . '/../../includes/result-release.php';
require_once __DIR__ . '/../includes/own-results.php';

$id = is_scalar($_GET['child'] ?? null) ? (int) $_GET['child'] : 0;
$term = is_scalar($_GET['term'] ?? null) ? (int) $_GET['term'] : 0;
$back = "past-results.php?child=$id";
// Only this parent's own children.
$own = $pdo->prepare('SELECT s.*, c.class FROM parent_student p INNER JOIN students s ON s.id = p.student_id LEFT JOIN classes c ON c.id = s.class_id WHERE p.parent_id = ? AND p.student_id = ? AND p.status = 1');
$own->execute([$user_id, $id]);
$kid = $own->fetch(PDO::FETCH_ASSOC);
// The year exactly as the school wrote it, so another spelling can't slip past the release check.
$known = $pdo->prepare('SELECT session FROM sessions WHERE session = ? LIMIT 1');
$known->execute([is_string($_GET['session'] ?? null) ? $_GET['session'] : '']);
$session = $known->fetchColumn();
if (!$kid || $session === false || !in_array($term, [1, 2, 3], true)) {
    header('Location: ' . ($kid ? $back : 'past-results.php'));
    exit;
}
$session = (string) $session;
$when = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$term] . ' ' . $session;
if (!release_open($pdo, result_term_classes($pdo, $kid, $session, $term)['class_id'], $session, $term)) {
    $_SESSION['results_wait'] = trim((string) $kid['firstName']) . "'s $when results are not out yet. The school will tell you when they are ready.";
} elseif (!parent_term_has_results($pdo, $id, $session, $term)) {
    $_SESSION['results_wait'] = "No marks have been entered for $when yet for " . trim((string) $kid['firstName']) . '.';
} elseif (rf_ready($pdo)) {
    $o = rf_options($pdo, 'parent');
    $set = rc_print_set($pdo, [$id], $session, $term, $o);
    // Earlier terms the school has not released stay out: their totals, and anything worked out from them.
    $closed = array_filter(range(1, $term), fn($t) => $t < $term && !release_open($pdo, result_term_classes($pdo, $kid, $session, $t)['class_id'], $session, $t));
    if ($closed) {
        foreach ($set['cards'] as &$c) {
            $c['f']['cum_average'] = $c['f']['cum_position'] = '';
            foreach (['main', 'second'] as $k) {
                foreach ($c[$k] ?? [] as $i => $_) {
                    $c[$k][$i]['cum'] = $c[$k][$i]['cum_grade'] = '';
                    foreach ($closed as $t) {
                        $c[$k][$i]["t$t"] = '';
                    }
                }
            }
        }
        unset($c);
    }
    if ($set['cards']) {
        rc_print_page($set, rc_meta($pdo), $o['image'], $set['cards'][0]['f']['student_name'] . ', ' . $when, $back);
    }
}
header('Location: ' . $back);
exit;
