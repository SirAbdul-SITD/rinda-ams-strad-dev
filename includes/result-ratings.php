<?php
/**
 * Behaviour and skills on the result page of parents and students, the same ratings as on the printed report card.
 * The page has checked who is asking and that the term is released (student/includes/result-body.php).
 * Not printed: the standard printout stays as it was.
 */
require_once __DIR__ . '/report-card.php';

if (!function_exists('result_ratings_lists')) {
    /**
     * [heading => [group => [[item, rating], ...]]]: only what was rated. $student with the classes of that term.
     * One list for both classes, as on the card; a second class with a report card of its own has its own list.
     */
    function result_ratings_lists(PDO $pdo, array $student, string $session, int $term): array
    {
        if (!rf_ready($pdo) || !($all = rf_rating_items($pdo))) {
            return [];
        }
        $id = (int) $student['id'];
        $main = (int) ($student['class_id'] ?? 0);
        $second = (int) ($student['2ndClass_id'] ?? 0);
        $st = $pdo->prepare('SELECT id, TRIM(class) AS class, section_id FROM classes WHERE id IN (?, ?)');
        $st->execute([$main, $second]);
        $class = array_column($st->fetchAll(PDO::FETCH_ASSOC), null, 'id');
        $of = static fn(int $c): array => isset($class[$c]) ? array_intersect_key(rc_ratings($pdo, [$id], $c, $session, $term)[$id] ?? [], array_flip(array_column(rf_rating_items($pdo, (int) $class[$c]['section_id']), 'id'))) : [];
        $lists = ['Behaviour and skills' => $of($main)];
        if ($second && $second !== $main && isset($class[$second])) {
            if (rf_for_class($pdo, $second, true)) {
                $lists['Behaviour and skills, ' . $class[$second]['class']] = $of($second);
            } else { // what only the second class rates
                $mine = isset($class[$main]) ? array_flip(array_column(rf_rating_items($pdo, (int) $class[$main]['section_id']), 'id')) : [];
                $lists['Behaviour and skills'] += array_diff_key($of($second), $mine);
            }
        }
        $out = [];
        foreach ($lists as $name => $got) {
            foreach ($all as $it) {
                if (trim((string) ($got[$it['id']] ?? '')) !== '') {
                    $out[$name][$it['grp']][] = [$it['name'], (string) $got[$it['id']]];
                }
            }
        }
        return $out;
    }

    function result_ratings_html(PDO $pdo, $student, $session, $term): string
    {
        if (!is_array($student) || empty($student['id'])) {
            return '';
        }
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        try {
            $lists = result_ratings_lists($pdo, $student, (string) $session, (int) $term);
        } catch (PDOException $e) {
            error_log('result ratings: ' . $e->getMessage());
            return '';
        }
        $scale = rf_rating_scale($pdo);
        $out = '';
        foreach ($lists as $name => $groups) {
            $out .= '<section class="block rr-block"><header class="block-head"><h2>' . $h($name) . '</h2></header><div class="rr-groups">';
            foreach ($groups as $grp => $items) {
                $out .= '<div><h3>' . $h($grp) . '</h3><dl>';
                foreach ($items as [$item, $v]) {
                    $means = trim((string) ($scale[$v] ?? ''));
                    $out .= '<div><dt>' . $h($item) . '</dt><dd><strong>' . $h($v) . '</strong>' . ($means !== '' ? ' ' . $h($means) : '') . '</dd></div>';
                }
                $out .= '</dl></div>';
            }
            $out .= '</div></section>';
        }
        return $out === '' ? '' : '<div class="col-md-12 no-print mt-3 rr">' . $out . '</div><style>'
            . '.rr-groups{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,16rem),1fr));gap:1rem 2rem;padding:.25rem 1.5rem 1.25rem}.rr-groups h3{margin:0 0 .25rem;font-size:.9375rem;font-weight:500;color:var(--text-2)}'
            . '.rr-groups dl{margin:0}.rr-groups dl>div{display:flex;justify-content:space-between;gap:1rem;padding:.5rem 0;border-top:1px solid var(--border)}.rr-groups dt{font-weight:400;min-width:0;overflow-wrap:anywhere}.rr-groups dd{margin:0;text-align:right;color:var(--text-2)}.rr-groups dd strong{color:var(--text)}'
            . '@media screen and (max-width:767.98px){.rr-groups{padding:.25rem 1rem 1rem}}</style>';
    }
}
