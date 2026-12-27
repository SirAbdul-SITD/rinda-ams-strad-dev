<?php
/** Ready-made report cards to start from (Assessments > Result format > New format). Sizes are in millimetres. */
require_once __DIR__ . '/report-card.php';

if (!function_exists('rf_starters')) {
    function rf_b(string $t, float $x, float $y, float $w, float $h, array $p = [], array $s = []): array
    {
        return ['t' => $t, 'pg' => 0, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'p' => $p, 's' => $s];
    }

    function rf_f(string $keys, array $labels = []): array
    {
        return array_map(fn($k) => ['k' => $k, 'label' => $labels[$k] ?? rc_fields()[$k][0]], explode(' ', $keys));
    }

    function rf_c(string $keys, array $o = []): array
    {
        $names = ['subject' => 'Subject', 'n' => 'S/N', 'ca' => 'CA #', 'ca_total' => 'C.A. total', 'exam' => 'Exam', 'total' => 'Total', 'grade' => 'Grade', 'remark' => 'Remark', 'high' => 'Highest', 'low' => 'Lowest',
            'avg' => 'Class avg.', 'pos' => 'Position', 't1' => '1st term', 't2' => '2nd term', 't3' => '3rd term', 'cum' => 'Average', 'cum_grade' => 'Grade'];
        return array_map(fn($k) => ['k' => $k, 'label' => $o[$k] ?? $names[$k], 'w' => $k === 'subject' ? 24 : ($k === 'remark' ? 15 : 0)], explode(' ', $keys));
    }

    /** key => [name, what it is for, design] */
    function rf_starters(): array
    {
        $navy = '#1f3a5f';
        $green = '#14532d';
        $plum = '#6b2150';
        $head = static fn(string $c): array => [
            rf_b('logo', 12, 10, 26, 26),
            rf_b('text', 42, 10, 126, 11, ['text' => '{school_name}'], ['size' => 20, 'b' => 1, 'al' => 'center', 'va' => 'middle', 'c' => $c, 'up' => 1]),
            rf_b('text', 42, 21, 126, 7, ['text' => '{school_address}'], ['size' => 9, 'al' => 'center', 'va' => 'middle']),
            rf_b('photo', 172, 10, 26, 26, [], ['bw' => .3, 'bc' => $c]),
        ];
        $classic = ['paper' => 'A4', 'orient' => 'portrait', 'pages' => 1, 'font' => 'Arial', 'blocks' => array_merge([rf_b('box', 6, 6, 198, 285, [], ['bw' => .6, 'bc' => $navy])], $head($navy), [
            rf_b('text', 42, 29, 126, 7, ['text' => '{term} report card, {session}'], ['size' => 11, 'b' => 1, 'al' => 'center', 'va' => 'middle']),
            rf_b('details', 12, 40, 186, 27, ['fields' => rf_f('student_name admission_no class gender age class_size days_opened days_present position average total next_term'), 'cols' => 3, 'lay' => 'table', 'bold' => 1], ['size' => 9, 'bc' => '#9aa3af']),
            rf_b('marks', 12, 71, 186, 99, ['cols' => rf_c('subject ca exam total grade remark high pos'), 'hb' => $navy, 'grid' => 'all', 'stripe' => 1, 'up' => 1], ['size' => 9]),
            rf_b('ratings', 12, 173, 60, 56, ['grp' => 'Behaviour', 'title' => 'Behaviour', 'hb' => $navy], ['size' => 8]),
            rf_b('ratings', 75, 173, 60, 56, ['grp' => 'Skills', 'title' => 'Skills', 'hb' => $navy], ['size' => 8]),
            rf_b('gradekey', 138, 173, 60, 56, ['lay' => 'table', 'hb' => $navy], ['size' => 8]),
            rf_b('ratingkey', 12, 231, 186, 5, ['title' => 'Ratings:'], ['size' => 7.5, 'c' => '#555555']),
            rf_b('comment', 12, 238, 186, 12, ['k' => 'class_teacher', 'label' => "Class teacher's comment"], ['size' => 9.5]),
            rf_b('comment', 12, 251, 186, 12, ['k' => 'school_head', 'label' => "Head of school's comment"], ['size' => 9.5]),
            rf_b('sign', 14, 264, 52, 22, ['who' => 'teacher', 'label' => "Class teacher's signature", 'line' => 1], ['size' => 8.5]),
            rf_b('sign', 82, 264, 42, 22, ['who' => 'stamp', 'label' => 'School stamp'], ['size' => 8.5]),
            rf_b('sign', 144, 264, 52, 22, ['who' => 'head', 'label' => "Head's signature", 'line' => 1], ['size' => 8.5]),
        ])];

        $blue = '#1d4ed8';
        $modern = ['paper' => 'A4', 'orient' => 'portrait', 'pages' => 1, 'font' => 'Tahoma', 'blocks' => [
            rf_b('box', 0, 0, 210, 40, [], ['bg' => $blue]),
            rf_b('logo', 12, 8, 24, 24, ['shape' => 'round']),
            rf_b('text', 42, 8, 126, 11, ['text' => '{school_name}'], ['size' => 20, 'b' => 1, 'c' => '#ffffff', 'va' => 'middle']),
            rf_b('text', 42, 19, 126, 6, ['text' => '{school_address}'], ['size' => 9, 'c' => '#dbe6ff', 'va' => 'middle']),
            rf_b('text', 42, 26, 126, 7, ['text' => '{term} result, {session}'], ['size' => 11.5, 'b' => 1, 'c' => '#ffffff', 'va' => 'middle']),
            rf_b('photo', 172, 7, 26, 26, ['shape' => 'round'], []),
            rf_b('text', 12, 45, 186, 9, ['text' => '{student_name}'], ['size' => 16, 'b' => 1, 'va' => 'middle']),
            rf_b('details', 12, 55, 186, 13, ['fields' => rf_f('class admission_no gender age class_size days_present days_opened class_teacher_name'), 'cols' => 4, 'lay' => 'line', 'bold' => 1], ['size' => 8.5]),
            rf_b('details', 12, 71, 186, 14, ['fields' => rf_f('average position grade total class_average', ['total' => 'Total marks']), 'cols' => 5, 'lay' => 'stack', 'bold' => 1], ['size' => 12, 'bg' => '#eef3ff', 'r' => 3, 'pad' => 2, 'al' => 'center', 'c' => '#102a6b']),
            rf_b('marks', 12, 89, 186, 91, ['cols' => rf_c('subject ca exam total grade avg high'), 'hb' => $blue, 'grid' => 'rows', 'gc' => '#d5dbe8'], ['size' => 9]),
            rf_b('ratings', 12, 183, 91, 49, ['grp' => 'Behaviour', 'title' => 'Behaviour', 'hb' => '#eef3ff', 'hc' => '#102a6b', 'gc' => '#d5dbe8', 'show' => 'ticks'], ['size' => 7.5]),
            rf_b('ratings', 107, 183, 91, 49, ['grp' => 'Skills', 'title' => 'Skills', 'hb' => '#eef3ff', 'hc' => '#102a6b', 'gc' => '#d5dbe8', 'show' => 'ticks'], ['size' => 7.5]),
            rf_b('comment', 12, 235, 91, 22, ['k' => 'class_teacher', 'label' => "Class teacher's comment"], ['size' => 9, 'bg' => '#f6f8fc', 'r' => 2, 'pad' => 2]),
            rf_b('comment', 107, 235, 91, 22, ['k' => 'school_head', 'label' => "Head of school's comment"], ['size' => 9, 'bg' => '#f6f8fc', 'r' => 2, 'pad' => 2]),
            rf_b('sign', 12, 260, 50, 21, ['who' => 'teacher', 'label' => 'Class teacher', 'line' => 1], ['size' => 8.5, 'bc' => '#8a94a8']),
            rf_b('sign', 80, 260, 50, 21, ['who' => 'stamp', 'label' => ''], ['size' => 8.5]),
            rf_b('sign', 148, 260, 50, 21, ['who' => 'head', 'label' => 'Head of school', 'line' => 1], ['size' => 8.5, 'bc' => '#8a94a8']),
            rf_b('gradekey', 12, 284, 186, 5, ['lay' => 'row'], ['size' => 7, 'c' => '#555555', 'al' => 'center']),
            rf_b('text', 12, 289, 186, 5, ['text' => 'Next term begins: {next_term}'], ['size' => 8.5, 'b' => 1, 'al' => 'center']),
        ]];

        $nursery = ['paper' => 'A4', 'orient' => 'portrait', 'pages' => 1, 'font' => 'Trebuchet MS', 'blocks' => [
            rf_b('box', 5, 5, 200, 287, [], ['bw' => 1.2, 'bc' => $plum, 'r' => 6]),
            rf_b('logo', 12, 11, 26, 26, ['shape' => 'round']),
            rf_b('text', 42, 11, 126, 12, ['text' => '{school_name}'], ['size' => 20, 'b' => 1, 'al' => 'center', 'va' => 'middle', 'c' => $plum]),
            rf_b('text', 42, 23, 126, 6, ['text' => '{school_address}'], ['size' => 9, 'al' => 'center', 'va' => 'middle']),
            rf_b('text', 42, 30, 126, 7, ['text' => 'My progress report: {term}, {session}'], ['size' => 11, 'b' => 1, 'al' => 'center', 'va' => 'middle']),
            rf_b('photo', 150, 43, 46, 46, ['shape' => 'round'], []),
            rf_b('details', 14, 41, 130, 49, ['fields' => rf_f('student_name class age days_present days_opened start_height end_height class_teacher_name'), 'cols' => 1, 'lay' => 'line', 'bold' => 1], ['size' => 11]),
            rf_b('ratings', 14, 92, 89, 60, ['grp' => 'Behaviour', 'title' => 'How I behave', 'hb' => $plum, 'show' => 'word', 'fill' => 1], ['size' => 10]),
            rf_b('ratings', 107, 92, 89, 60, ['grp' => 'Skills', 'title' => 'What I can do', 'hb' => $plum, 'show' => 'word', 'fill' => 1], ['size' => 10]),
            rf_b('marks', 14, 156, 182, 69, ['cols' => rf_c('subject total grade remark', ['subject' => 'What I learned', 'total' => 'Score']), 'hb' => $plum, 'grid' => 'rows', 'gc' => '#e2cfdb', 'skip' => 1], ['size' => 9]),
            rf_b('comment', 14, 228, 182, 17, ['k' => 'class_teacher', 'label' => 'My teacher says'], ['size' => 10, 'bg' => '#fbf3f8', 'r' => 3, 'pad' => 2]),
            rf_b('comment', 14, 247, 182, 15, ['k' => 'school_head', 'label' => 'My head teacher says'], ['size' => 10, 'bg' => '#fbf3f8', 'r' => 3, 'pad' => 2]),
            rf_b('sign', 16, 264, 52, 22, ['who' => 'teacher', 'label' => 'Class teacher', 'line' => 1], ['size' => 9]),
            rf_b('text', 72, 272, 66, 10, ['text' => "Next term begins:\n{next_term}"], ['size' => 9.5, 'b' => 1, 'al' => 'center']),
            rf_b('sign', 142, 264, 52, 22, ['who' => 'head', 'label' => 'Head teacher', 'line' => 1], ['size' => 9]),
        ]];

        $islam = ['paper' => 'A4', 'orient' => 'portrait', 'pages' => 1, 'font' => 'Times New Roman', 'blocks' => array_merge([
            rf_b('box', 6, 6, 198, 285, [], ['bw' => 1, 'bc' => $green]), rf_b('box', 8, 8, 194, 281, [], ['bw' => .3, 'bc' => $green])], $head($green), [
            rf_b('text', 42, 29, 126, 8, ['text' => 'Islamiyyah report: {term}, {session}'], ['size' => 13, 'b' => 1, 'al' => 'center', 'va' => 'middle']),
            rf_b('details', 12, 41, 186, 29, ['fields' => rf_f('student_name admission_no class class_size class_teacher_name position average next_term'), 'cols' => 2, 'lay' => 'table', 'bold' => 1], ['size' => 10.5, 'bc' => $green]),
            rf_b('marks', 12, 73, 186, 96, ['cols' => rf_c('n subject ca exam total grade remark'), 'hb' => $green, 'gc' => $green], ['size' => 10.5]),
            rf_b('ratings', 12, 173, 60, 57, ['grp' => 'Behaviour', 'title' => 'Conduct', 'hb' => $green, 'gc' => $green], ['size' => 9]),
            rf_b('ratings', 75, 173, 60, 57, ['grp' => 'Skills', 'title' => 'Skills', 'hb' => $green, 'gc' => $green], ['size' => 9]),
            rf_b('gradekey', 138, 173, 60, 57, ['lay' => 'table', 'hb' => $green, 'gc' => $green], ['size' => 9]),
            rf_b('comment', 12, 233, 186, 13, ['k' => 'islamiyya_teacher', 'label' => "Teacher's comment"], ['size' => 11]),
            rf_b('comment', 12, 247, 186, 13, ['k' => 'islamiyya_head', 'label' => "Head of Islamiyyah's comment"], ['size' => 11]),
            rf_b('sign', 16, 262, 55, 23, ['who' => 'teacher', 'label' => "Teacher's signature", 'line' => 1], ['size' => 9.5]),
            rf_b('sign', 139, 262, 55, 23, ['who' => 'second', 'label' => 'Head of Islamiyyah', 'line' => 1], ['size' => 9.5]),
        ])];

        $year = $classic;
        foreach ($year['blocks'] as &$b) {
            if ($b['t'] === 'marks') {
                $b['p']['cols'] = rf_c('subject ca_total exam t1 t2 t3 cum cum_grade pos', ['ca_total' => 'C.A.', 'exam' => 'Exam', 'cum' => 'Year average']);
            } elseif ($b['t'] === 'details') {
                $b['p']['fields'] = rf_f('student_name admission_no class gender age class_size days_opened days_present cum_position cum_average average next_term',
                    ['average' => 'This term', 'cum_average' => 'Year average', 'cum_position' => 'Position in year']);
            }
        }
        unset($b);

        $out = ['classic' => ['Classic', 'Marks, behaviour, skills, grade key, comments and signatures on one page.', $classic],
            'modern' => ['Modern', 'Coloured header, the main figures in one strip, tick boxes for behaviour.', $modern],
            'nursery' => ['Early years', 'Large photo and ratings in words, with a short marks table.', $nursery],
            'islamiyyah' => ['Islamiyyah', 'A separate card for the second class, with its own comments.', $islam],
            'year' => ['Third term, whole year', 'Shows first, second and third term with the average for the year.', $year],
            'blank' => ['Blank page', 'Start from nothing, or trace your present report card.', ['paper' => 'A4', 'orient' => 'portrait', 'pages' => 1, 'font' => 'Arial', 'blocks' => []]]];
        foreach ($out as &$s) {
            $s[2] = rf_clean($s[2]);
        }
        return $out;
    }
}
