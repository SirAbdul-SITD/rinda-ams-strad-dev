<?php
/**
 * How often and how well pupils practise for the Common Entrance, for the school. It only shows; nothing is changed here.
 * Owner and admin see every class that has the practice, a teacher only their own classes (class teacher or a subject teacher there).
 *   (first class)  ?class=7  ?student=12
 */
declare(strict_types=1);

require_once __DIR__ . '/entrance-practice.php';
require_once __DIR__ . '/student-page.php';
require_once dirname(__DIR__) . '/super-admin/includes/dash.php';

function ce_ui_post(PDO $pdo, array $viewer): void
{
    sp_back($viewer['self'], 'Nothing can be changed on this page.', 'info');
}

function ce_ui_html(PDO $pdo, array $viewer): string
{
    $classes = $viewer['office'] ? ce_classes($pdo) : ce_staff_classes($pdo, $viewer['id']);
    $get = static fn(string $k): int => is_string($_GET[$k] ?? null) ? (int) $_GET[$k] : 0;
    $settings = $viewer['kind'] === 'super-admin' ? '<a class="btn btn-secondary" href="../settings/student-portal.php#entrance">Settings</a>' : '';
    if (!$classes) {
        return dash_header('Common Entrance practice', '', $settings) . '<section class="block">' . ui_empty('Not open for ' . ($viewer['office'] ? 'any class' : 'your classes'),
            $viewer['office'] ? 'It opens in Settings > Student portal, for classes whose pupils can sign in.' : 'The school chooses the classes. Ask the office if your pupils should have it.', 'target') . '</section>';
    }
    $in = implode(',', array_keys($classes));

    if ($id = $get('student')) {
        $s = cbt_rows($pdo, "SELECT id, class_id, TRIM(CONCAT(firstName, ' ', lastName)) AS name FROM students WHERE id = ? AND status = 1 AND class_id IN ($in)", [$id])[0] ?? null;
        if ($s) {
            return ce_ui_student($pdo, $viewer, $s, $classes[(int) $s['class_id']]);
        }
        sp_back($viewer['self'], 'This pupil was not found in your classes.', 'danger');
    }

    $class = isset($classes[$get('class')]) ? $get('class') : (int) array_key_first($classes);
    $rows = cbt_rows($pdo, "SELECT s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, a.student_id IS NOT NULL AS has_pin, COALESCE(r.n, 0) AS n, COALESCE(r.month, 0) AS month, r.score, r.total, r.last
        FROM students s LEFT JOIN student_accounts a ON a.student_id = s.id
        LEFT JOIN (SELECT student_id, COUNT(*) AS n, SUM(finished_at >= ?) AS month, SUM(score) AS score, SUM(total) AS total, MAX(finished_at) AS last
                     FROM practice_rounds WHERE exam = ? AND finished_at IS NOT NULL AND student_id IN (SELECT id FROM students WHERE class_id = ?) GROUP BY student_id) r ON r.student_id = s.id
        WHERE s.class_id = ? AND s.status = 1 ORDER BY s.firstName, s.lastName, s.id", [time() - 30 * 86400, CE_EXAM, $class, $class]);
    $did = array_values(array_filter($rows, static fn($r) => (int) $r['n'] > 0));
    $not = array_values(array_filter($rows, static fn($r) => (int) $r['n'] === 0));
    $total = array_sum(array_column($did, 'total'));

    $html = dash_header('Common Entrance practice', 'Pupils practise in the student portal and are marked at once. It does not count for any report card.', $settings);
    if (count($classes) > 1) {
        $html .= '<form method="get" class="mb-3" style="max-width:20rem"><label for="ceClass">Class</label><select class="custom-select" id="ceClass" name="class" onchange="this.form.submit()">';
        foreach ($classes as $cid => $name) {
            $html .= '<option value="' . $cid . '"' . ($cid === $class ? ' selected' : '') . '>' . sp_h($name) . '</option>';
        }
        $html .= '</select><noscript><button class="btn btn-secondary mt-2">Show</button></noscript></form>';
    }
    $html .= '<div class="stats">' . dash_kpi('Have practised', count($did) . ' of ' . count($rows), $classes[$class], 'users', 'info')
        . dash_kpi('Rounds', number_format(array_sum(array_column($did, 'month'))), 'In the last 30 days', 'target', 'info')
        . dash_kpi('Right answers', $total ? round(100 * array_sum(array_column($did, 'score')) / $total) . '%' : '–', $total ? 'Of ' . ce_n((int) $total, 'question') : 'No rounds yet', 'check-circle', 'info') . '</div>';
    if (!$rows) {
        return $html . '<section class="block">' . ui_empty('No pupils in this class', '', 'users') . '</section>';
    }
    $html .= '<section class="block"><header class="block-head"><h2>' . sp_h($classes[$class]) . '</h2></header>';
    if ($did) {
        $html .= '<div class="rows">';
        foreach ($did as $r) {
            $html .= student_row('target', $r['name'], ce_n((int) $r['month'], 'round') . ' in the last 30 days, ' . number_format((int) $r['n']) . ' in all · last ' . cbt_when($r['last']),
                '<span class="row-end"><strong>' . (int) round(100 * $r['score'] / max(1, (int) $r['total'])) . '%</strong><br><small>right</small></span>', $viewer['self'] . '?student=' . (int) $r['id']);
        }
        $html .= '</div>';
    } else {
        $html .= ui_empty('Nobody has practised yet', 'Tell the pupils: sign in to the student portal and open Common Entrance.', 'target');
    }
    $html .= '</section>';
    if ($did && $not) {
        $html .= '<section class="block"><header class="block-head"><h2>Not practised yet</h2><p>' . ce_n(count($not), 'pupil') . '</p></header><div class="rows">';
        foreach ($not as $r) {
            $html .= student_row('user', $r['name'], $r['has_pin'] ? '' : 'Has no PIN for the student portal yet');
        }
        $html .= '</div></section>';
    }
    return $html;
}

function ce_ui_student(PDO $pdo, array $viewer, array $s, string $class): string
{
    $rounds = ce_history($pdo, (int) $s['id']);
    $sum = ce_summary($rounds);
    $html = dash_header($s['name'], $class . ' · Common Entrance practice', '<a class="btn btn-secondary" href="' . sp_h($viewer['self'] . '?class=' . (int) $s['class_id']) . '">All of ' . sp_h($class) . '</a>');
    if (!$rounds) {
        return $html . '<section class="block">' . ui_empty('No rounds yet', 'What this pupil practises shows here.', 'target') . '</section>';
    }
    $html .= '<div class="stats">' . dash_kpi('Rounds', number_format($sum['month']), 'In the last 30 days, ' . number_format($sum['rounds']) . ' in all', 'target', 'info')
        . dash_kpi('Right answers', $sum['percent'] . '%', 'Of ' . ce_n($sum['questions'], 'question'), 'check-circle', 'info')
        . dash_kpi('Last practised', date('j M', $sum['last']), ucfirst(cbt_when($sum['last'])), 'clock', 'info') . '</div>';
    $html .= '<div class="row"><div class="col-lg-6"><section class="block"><header class="block-head"><h2>Parts</h2><p>The last round</p></header><ul class="rows">';
    foreach ($sum['parts'] as $name => $p) {
        $html .= ce_bar((string) $name, ce_n($p['rounds'], 'round') . ' · best ' . $p['best'] . '%', $p['last']);
    }
    $html .= '</ul></section><section class="block"><header class="block-head"><h2>Last rounds</h2></header><div class="rows">';
    foreach (array_slice($rounds, 0, 10) as $r) {
        $html .= student_row('check-circle', $r['subject'] . ($r['topic'] !== null ? ': ' . $r['topic'] : ''), ucfirst(cbt_when($r['finished_at'])) . ($r['ends_at'] !== null ? ' · with a timer' : ''),
            '<span class="row-end"><strong>' . (int) $r['score'] . ' of ' . (int) $r['total'] . '</strong></span>');
    }
    return $html . '</div></section></div><div class="col-lg-6">' . ce_topics_html($sum) . '</div></div>';
}
