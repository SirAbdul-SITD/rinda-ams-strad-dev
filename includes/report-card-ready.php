<?php
/**
 * The report card that needs no setting up: Print results uses it for a whole class that has no format of its own, so a new
 * school can print from the first day. It is the Classic design with the school's name and logo, laid out for the class:
 * the heads who write for it, behaviour and skills only when the school rates them, and the class position only when
 * the school shows it to parents (Settings > Results).
 * Nothing is saved: a class with a format chosen for it prints that one, and a single pupil keeps the standard printout.
 */
require_once __DIR__ . '/report-card-starters.php';
require_once __DIR__ . '/head-comments.php';
require_once __DIR__ . '/result-summary.php';

if (!function_exists('rf_ready_design')) {
    function rf_ready_design(PDO $pdo, int $classId): array
    {
        $st = $pdo->prepare('SELECT c.section_id, s.section FROM classes c LEFT JOIN sections s ON s.id = c.section_id WHERE c.id = ?');
        $st->execute([$classId]);
        $class = $st->fetch(PDO::FETCH_ASSOC) ?: ['section_id' => 0, 'section' => ''];
        $name = (string) $class['section'];
        if (remark_section_islamiyya($name)) {
            $says = ['islamiyya_teacher' => "Teacher's comment", 'islamiyya_head' => "Head of Islamiyya's comment"];
        } else {
            $says = ['class_teacher' => "Class teacher's comment"] + (remark_section_primary($name) ? ['primary_head' => "Head of Primary's comment"] : []) + ['school_head' => "Head of School's comment"];
        }
        $place = result_position_shown($pdo);
        $groups = array_count_values(array_column(rf_rating_items($pdo, (int) $class['section_id']), 'grp')); // heading => how many
        $rated = (bool) $groups;

        $d = rf_starters()['classic'][2];
        $keep = [];
        foreach ($d['blocks'] as $b) {
            if (in_array($b['t'], ['comment', 'ratings'], true) || (!$rated && in_array($b['t'], ['ratingkey', 'gradekey'], true))) {
                continue;
            }
            if ($b['t'] === 'marks' && !$rated) {
                $b['h'] = 128;
            }
            if (!$place && isset($b['p'][$b['t'] === 'marks' ? 'cols' : 'fields'])) {
                $k = $b['t'] === 'marks' ? 'cols' : 'fields';
                $b['p'][$k] = array_values(array_filter($b['p'][$k], static fn($f) => !in_array($f['k'], ['pos', 'position'], true)));
            }
            $keep[] = $b;
        }
        // The school's own headings side by side; more than three share two columns.
        $n = count($groups) > 3 ? 2 : count($groups);
        $w = $n ? 126 / $n : 0;
        $cols = $n ? array_fill(0, $n, []) : [];
        if ($n && count($groups) > 3) {
            arsort($groups);
        }
        foreach ($groups as $grp => $many) {
            $rows = array_map(static fn($c) => array_sum($c), $cols);
            $cols[array_search(min($rows), $rows, true)][$grp] = $many + 2;
        }
        foreach ($cols as $i => $c) {
            $top = 173;
            foreach ($c as $grp => $many) {
                $tall = 56 * $many / array_sum($c);
                $keep[] = rf_b('ratings', 12 + $i * $w, $top, $w - 3, $tall - 1, ['grp' => (string) $grp, 'title' => (string) $grp, 'hb' => '#1f3a5f'], ['size' => 8]);
                $top += $tall;
            }
        }
        if (!$rated) {
            $keep[] = rf_b('gradekey', 12, 202, 186, 9, ['lay' => 'row'], ['size' => 8]);
        }
        [$y, $bottom] = [$rated ? 238 : 213, 263];
        $h = ($bottom - $y) / count($says);
        foreach ($says as $k => $label) {
            $keep[] = rf_b('comment', 12, $y, 186, $h - 1, ['k' => $k, 'label' => $label], ['size' => $rated && count($says) > 2 ? 8.5 : 9.5]);
            $y += $h;
        }
        $d['blocks'] = $keep;
        return rf_clean($d);
    }
}
