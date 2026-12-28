<?php
// Assessments and results: assessment types, every pupil's marks, report card details and remarks, behaviour ratings,
// report card formats, released results, grading, the promotion plan and the question bank.
declare(strict_types=1);

require_once __DIR__ . '/../../report-card-starters.php'; // the ready-made designs; nothing is read from the database

return static function (DemoBuilder $d): void {
    $cur = $d->current();
    $clamp = static fn(float $v, float $lo, float $hi): float => max($lo, min($hi, $v));
    $wobble = static fn(float $size): float => (mt_rand(-1000, 1000) + mt_rand(-1000, 1000)) / 2000 * $size;
    $fullName = static fn(array $s): string => $s['first_name'] . ' ' . $s['last_name'];
    $before = static fn(string $t): string => min($t, $d->now->modify('-20 minutes')->format('Y-m-d H:i:s'));
    $years = array_values(array_unique(array_column($d->terms, 'session')));
    $kidClasses = array_map(fn($id) => $d->students[$id]['class_id'], $d->parents[$d->demoParent]['children']);

    // ---- Rules: two C.A.s of 20 and an exam of 60 in every class ----
    // Days so far this term, 13 weeks at most; 40-calendar.php puts in the days present from the register.
    $openedNow = count($d->schoolDays($cur['start'], min($d->day('today'), (new DateTimeImmutable($cur['start']))->modify('+88 days')->format('Y-m-d'))));
    $d->update('general_settings', ['ca_best_count' => 2, 'days_opened' => $openedNow], ['id' => 1]);
    $scale = [[80, 100, 'A', 'Excellent'], [70, 79, 'B', 'Very good'], [60, 69, 'C', 'Good'], [50, 59, 'D', 'Fair'], [40, 49, 'E', 'Pass'], [0, 39, 'F', 'Needs support']];
    $d->insert('grading_scale', array_map(fn($b) => ['min_score' => $b[0], 'max_score' => $b[1], 'grade' => $b[2], 'remark' => $b[3]], $scale));
    $kinds = [['C.A 1', 20, '3 week', '4 week'], ['C.A 2', 20, '7 week', '8 week'], ['Exams', 60, '10 week', '12 week']];
    $rows = $types = [];
    foreach ($d->classes as $c) {
        foreach ($kinds as $k => [$name, $max, $from, $to]) {
            $types[$c['id']][$k] = $id = count($rows) + 1;
            $rows[] = ['assessment_id' => $id, 'class_id' => $c['id'], 'assessment_type' => $name, 'marks' => $max, 'start' => $from, 'deadline' => $to];
        }
    }
    $d->insert('assessment_types', $rows);

    // ---- How far each class is this term: released to parents, complete but waiting, or still being marked ----
    $released = array_unique(array_merge($kidClasses, [1, 5]));
    $marking = array_diff([8, 11, 12, 13, 14], $released);
    $progress = []; // subject id => share of the class with an exam mark (null = nothing entered yet)
    foreach ($marking as $cid) {
        foreach ($d->classes[$cid]['subjects'] as $i => $sid) {
            $progress[$sid] = $cid === 14 && in_array($i, [4, 7], true) ? null : [0.4, 1.0, 1.0, 1.0, 0.0, 0.6, 1.0][($i + $cid) % 7];
        }
    }

    // ---- Marks ----
    $pupils = $d->students;
    uasort($pupils, fn($a, $b) => [$a['firstName'], $a['lastName'], $a['id']] <=> [$b['firstName'], $b['lastName'], $b['id']]);
    $members = []; // year => class => pupils, in the order of the class lists
    foreach ($pupils as $s) {
        foreach ($years as $y) {
            if ($cid = $d->classIn($s, $y)) {
                $members[$y][$cid][] = $s['id'];
            }
        }
    }
    $bent = $harder = $marks = $totals = [];
    foreach ($d->terms as $ti => $t) {
        $when = array_map(fn($w) => $before((new DateTimeImmutable($t['start']))->modify($w)->format('Y-m-d') . ' 14:10:00'), ['+25 days', '+53 days', '+81 days']);
        if ($t['current']) { // the papers are being marked now
            $when = array_map(static fn($w, $ago) => min($w, $d->day("-$ago weekdays") . ' 14:10:00'), $when, [25, 11, 3]);
        }
        foreach ($members[$t['session']] ?? [] as $cid => $ids) {
            foreach ($d->classes[$cid]['subjects'] as $sid) {
                $subject = $d->subjects[$sid]['subject'];
                $hard = $harder["$cid|$subject"] ??= $wobble(0.07);
                $done = $t['current'] && array_key_exists($sid, $progress) ? $progress[$sid] : 1.0;
                if ($done === null) {
                    continue;
                }
                $exams = (int) round($done * count($ids));
                foreach ($ids as $n => $id) {
                    $base = 0.12 + 0.80 * $d->students[$id]['ability'] + ($bent["$id|$subject"] ??= $wobble(0.17)) + $hard + 0.008 * $ti + $wobble(0.06);
                    $sum = 0;
                    foreach ($kinds as $k => [, $max]) {
                        if ($k === 2 && $n >= $exams) {
                            continue;
                        }
                        // A pupil who was away for a test has no mark there.
                        if ($k < 2 && mt_rand(1, 250) === 1) {
                            continue;
                        }
                        $mark = (int) round($max * $clamp($base + ($k < 2 ? 0.05 : 0.0) + $wobble($k < 2 ? 0.20 : 0.10), 0.18, $k < 2 ? 0.98 : 0.88 + mt_rand(0, 9) / 100));
                        if ($t['current'] && $k === 1 && $cid === 11 && $subject === 'Mathematics' && $n % 4 === 1) {
                            continue; // to be filled from the online test (80-student-portal.php)
                        }
                        $sum += $mark;
                        $marks[] = ['student_id' => $id, 'class_id' => $cid, 'subject_id' => $sid, 'session' => $t['session'], 'term' => $t['term'], 'assessment_id' => $types[$cid][$k],
                            'mark' => $mark, 'created_at' => $when[$k], 'updated_at' => $when[$k]];
                    }
                    if ($n < $exams) {
                        $totals[$ti][$cid][$id][$sid] = $sum;
                    }
                }
            }
        }
    }
    $d->insert('assessment_marks', $marks);
    unset($marks);

    // ---- Report card details and remarks ----
    $openers = [
        80 => ['{n} has had an excellent term and sets a fine example for the class.', 'An outstanding result. {n} works with care and finishes every task well.', '{n} is a bright and curious learner who takes part in every lesson.'],
        70 => ['{n} has done very well this term and works steadily.', 'A very good result. {n} listens well and asks thoughtful questions.', '{n} is a dependable pupil who takes pride in neat work.'],
        60 => ['{n} has worked well this term and is making good progress.', 'A good result. {n} can go even higher with more revision at home.', '{n} is cheerful in class and gets along well with everyone.'],
        50 => ['{n} has made a fair effort this term.', '{n} understands the work but needs to finish tasks on time.', 'A fair result. {n} does better when working in a small group.'],
        0 => ['{n} found some of the work hard this term but keeps trying.', '{n} needs more support at home and in school to catch up.'],
    ];
    $strong = ['{S} is {p} best subject.', '{P} work in {S} was especially good.', '{H} did particularly well in {S}.'];
    $weak = ['More practice in {W} will help.', '{H} should read more and spend extra time on {W}.', 'Please help with {W} during the holiday.'];
    $heads = [80 => ['An excellent result. Keep it up!', 'Outstanding. The school is proud of you.'], 70 => ['A very good result. Well done.', 'Very good work. Aim for the top next term.'],
        60 => ['A good result. You can do even better.', 'Good work. Keep improving.'], 50 => ['A fair result. Work harder next term.', 'You can do better. Put in more effort.'], 0 => ['Please see the class teacher for a support plan.', 'Do not give up. We will help you to improve.']];
    $primaryHeads = [80 => 'A wonderful performance. Well done!', 70 => 'Very pleasing work this term.', 60 => 'Good progress. Keep reading every day.', 50 => 'A fair effort. More attention in class, please.', 0 => 'Needs close support. Let us work together.'];
    $gifts = ['Read the lesson at the cultural day', 'Helped to look after the class library', 'Played for the school football team', 'Sang in the school choir at assembly', 'Kept the class garden watered', 'Took part in the inter-house relay', 'Welcomed new pupils to the class'];
    $offices = ['Class Captain', 'Assistant Class Captain', 'Time Keeper', 'Library Prefect'];
    $band = static function (float $v, array $of) {
        foreach ($of as $min => $x) {
            if ($v >= $min) {
                return $x;
            }
        }
        return end($of);
    };
    $info = [];
    $last = count($d->terms) - 1;
    foreach ($d->terms as $ti => $t) {
        $opened = $t === $cur ? $openedNow : count($d->schoolDays($t['start'], $t['end']));
        $saved = $before((new DateTimeImmutable($t['end']))->modify('-1 day')->format('Y-m-d') . ' 13:25:00');
        foreach ($members[$t['session']] ?? [] as $cid => $ids) {
            $level = $d->classes[$cid]['level'];
            $avg = array_map(fn($m) => array_sum($m) / count($m), $totals[$ti][$cid] ?? []);
            arsort($avg);
            $place = array_flip(array_keys($avg));
            $posts = $level === 13 ? ['Head Boy or Girl', 'Assistant Head Prefect', 'Sports Prefect', 'Library Prefect'] : $offices;
            $holders = array_flip(array_slice($ids, (int) substr($t['session'], 3, 1), 4));
            foreach ($ids as $n => $id) {
                $writing = $t['current'] && in_array($cid, $marking, true);
                if ($writing && $n % 3 === 2) {
                    continue; // nothing filled in yet
                }
                $s = $d->students[$id];
                $man = $s['gender'] === 'Male';
                $ago = $last - $ti;
                $h = (int) $s['height'] - 2 * $ago;
                $w = (int) $s['weight'] - $ago;
                $note = $head = $primary = $award = '';
                if (!$writing && isset($avg[$id])) {
                    $by = $totals[$ti][$cid][$id];
                    asort($by);
                    $names = array_map(fn($x) => $d->subjects[$x]['subject'], array_keys($by));
                    $words = ['{n}' => $s['firstName'], '{S}' => end($names), '{W}' => $names[0], '{p}' => $man ? 'his' : 'her', '{P}' => $man ? 'His' : 'Her', '{H}' => $man ? 'He' : 'She'];
                    $a = $avg[$id];
                    $note = strtr(implode(' ', array_filter([$d->pick($band($a, $openers)), $d->pick($strong), $a < 78 ? $d->pick($weak) : ''])), $words);
                    $head = $d->pick($band($a, $heads));
                    $primary = $level < 8 ? $band($a, $primaryHeads) : '';
                    $award = $place[$id] === 0 ? 'Best pupil in class' : ($place[$id] < 4 ? 'Best effort in ' . end($names) : '');
                }
                $ours = $s['parent_id'] === $d->demoParent;
                $office = $level > 1 && isset($holders[$id]) ? $posts[$holders[$id]] : ($ours && $level > 5 ? 'Class Librarian' : '');
                $info[] = [
                    'student_id' => $id, 'session' => $t['session'], 'term' => (string) $t['term'], 'days_present' => (string) max(1, $opened - $d->pick([0, 0, 1, 1, 2, 2, 3, 4, 6, 8])),
                    'start_height' => (string) ($h - 1), 'end_height' => $writing ? '' : (string) $h, 'start_weight' => (string) ($w - 1), 'end_weight' => $writing ? '' : (string) $w,
                    'office_held' => $office === 'Head Boy or Girl' ? ($man ? 'Head Boy' : 'Head Girl') : $office, 'award' => $award, 'contributions' => $ours || $d->chance(35) ? $d->pick($gifts) : '',
                    'class_teacher' => $note, 'islamiyya_teacher' => '', 'primary_head' => $primary, 'islamiyya_head' => '', 'school_head' => $head, 'created_at' => $saved, 'updated_at' => $saved,
                ];
            }
        }
    }
    $d->insert('result_info', $info);

    // ---- Behaviour and skills ----
    $rows = [];
    foreach (['Behaviour' => ['Punctuality', 'Neatness', 'Politeness', 'Honesty', 'Relationship with others'], 'Skills' => ['Handwriting', 'Verbal fluency', 'Games and sports', 'Drawing and painting']] as $grp => $list) {
        foreach ($list as $name) {
            $n = count($rows) + 1;
            $rows[] = ['id' => $n, 'grp' => $grp, 'name' => $name, 'section_id' => 0, 'sort' => $n, 'status' => 1];
        }
    }
    $d->insert('result_rating_items', $rows);
    $items = array_column($rows, 'id');
    $rows = [];
    foreach ($d->terms as $t) {
        $saved = $before((new DateTimeImmutable($t['end']))->modify('-2 days')->format('Y-m-d') . ' 12:40:00');
        foreach ($members[$t['session']] ?? [] as $cid => $ids) {
            $writing = $t['current'] && in_array($cid, $marking, true);
            $by = $fullName($d->staff[$d->classes[$cid]['teacher_id']]);
            foreach ($ids as $n => $id) {
                if ($writing && $n % 3 !== 0) {
                    continue;
                }
                foreach ($items as $item) {
                    $rating = (int) round($clamp(1.6 + 3.2 * $d->students[$id]['ability'] + $wobble(1.6), 2, 5));
                    $rows[] = ['student_id' => $id, 'class_id' => $cid, 'session' => $t['session'], 'term' => $t['term'], 'item_id' => $item, 'rating' => (string) $rating, 'rated_by' => $by, 'updated_at' => $saved];
                }
            }
        }
    }
    $d->insert('result_ratings', $rows);

    // ---- Releases: results have waited for release since the second term on record ----
    $admin = $fullName($d->staff[$d->demoAdmin]);
    $d->insert('app_settings', ['name' => 'results_hold', 'value' => json_encode(['session' => $d->terms[1]['session'], 'term' => $d->terms[1]['term']])]);
    $rows = [];
    foreach ($d->terms as $ti => $t) {
        if ($ti === 0) {
            continue;
        }
        foreach (array_keys($members[$t['session']] ?? []) as $cid) {
            if ($t['current'] && !in_array($cid, $released, true)) {
                continue;
            }
            $at = $t['current'] ? $d->moment($cid < 6 ? '-2 weekdays' : '-1 weekday', '15:' . (10 + $cid)) : $t['end'] . sprintf(' 15:%02d:20', 10 + $cid);
            $rows[] = ['class_id' => $cid, 'session' => $t['session'], 'term' => $t['term'], 'released_at' => $at, 'released_by' => $cid % 3 ? $admin : 'Ade Bankole', 'told_at' => $at, 'created_at' => $at];
        }
    }
    $d->insert('result_releases', $rows);

    // ---- Report card formats: one for primary and junior secondary, one for nursery, a draft; SS keeps the standard printout ----
    $starters = rf_starters();
    $paint = static function (array $design, array $colours): array {
        $design = json_decode(str_replace(array_keys($colours), $colours, rf_json($design)), true);
        foreach ($design['blocks'] as $i => &$b) {
            $b['id'] = 'b' . ($i + 1);
            if ($b['t'] === 'marks') {
                $b['p']['fill'] = true;
            } elseif ($b['t'] === 'text' && strpos($b['p']['text'], '{next_term}') !== false) { // left out while the next term has no date
                $b = ['t' => 'details', 'h' => 5, 'p' => ['fields' => rf_f('next_term'), 'cols' => 1, 'bold' => 1, 'empty' => 'hide']] + $b;
            }
        }
        unset($b);
        return $design;
    };
    $main = $paint($starters['modern'][2], ['#1d4ed8' => '#0f4c5c', '#dbe6ff' => '#d7ecee', '#eef3ff' => '#e6f2f1', '#102a6b' => '#0f4c5c', '#d5dbe8' => '#cfdedd', '#f6f8fc' => '#f3f8f7']);
    // [y, height] of the lower half: nine ratings need less room than the ready-made design keeps for them.
    $places = [89 => [89, 97], 183 => [190, 35], 235 => [229, 24], 260 => [257, 22]];
    foreach ($main['blocks'] as &$b) {
        [$b['y'], $b['h']] = $places[(int) $b['y']] ?? [$b['y'], $b['h']];
        if ($b['t'] === 'marks') {
            $b['p']['cols'] = rf_c('subject ca exam total grade remark avg high pos');
            $b['p']['stripe'] = true;
            $b['p']['sc'] = '#f3f8f7';
        }
    }
    unset($b);
    $early = $paint($starters['nursery'][2], ['#6b2150' => '#b4532a', '#e2cfdb' => '#f0d9cb', '#fbf3f8' => '#fdf5ef']);
    $year = $paint($starters['year'][2], ['#1f3a5f' => '#0f4c5c']);
    $rows = [];
    $made = $cur['start'] . ' 10:15:00';
    foreach ([['Primary and junior report card', $main, true], ['Early years progress report', $early, true], ['Third term, whole year (draft)', $year, false]] as $i => [$name, $design, $live]) {
        $json = rf_json(rf_clean($design));
        $rows[] = ['id' => $i + 1, 'name' => $name, 'design' => $json, 'live' => $live ? $json : null, 'live_at' => $live ? $made : null, 'rev' => 3 - $i, 'updated_by' => $i === 1 ? $admin : 'Ade Bankole',
            'created_at' => $made, 'updated_at' => $made];
    }
    $d->insert('result_formats', $rows);
    $rows = [];
    foreach ([1, 3, 9] as $first) { // a class of the section
        $rows[] = ['scope' => 'section', 'scope_id' => $d->classes[$first]['section_id'], 'format_id' => $first === 1 ? 2 : 1, 'updated_at' => $made];
    }
    $d->insert('result_format_use', $rows);

    // ---- Promotion: where each class goes, and the promotion made before last year began ----
    $ids = array_column($d->classes, 'id');
    $target = [];
    foreach ($ids as $i => $cid) {
        $target[$cid] = isset($ids[$i + 1]) ? 'c:' . $ids[$i + 1] : 'graduate';
    }
    $first = (int) substr($d->prevSession, 0, 4);
    $at = $first . '-09-02 11:30:00';
    $d->insert('class_promotion_map', array_map(fn($c, $t) => ['class_id' => $c, 'target' => $t, 'updated_at' => $at], $ids, $target));
    $label = static fn(int $cid): string => $d->classes[$cid]['class'] . ' (' . $d->sections[$d->classes[$cid]['section_id']]['section'] . ')';
    $log = $lines = [];
    foreach ($d->students as $s) {
        $level = $d->classes[$s['class_id']]['level'] - 2;
        if ($level >= $s['joined_level']) {
            [$old, $new] = [$ids[$level], $ids[$level + 1]];
            $log[] = ['batch_id' => 1, 'student_id' => $s['id'], 'field' => 'class_id', 'old_class_id' => $old, 'new_class_id' => $new, 'old_status' => 1, 'new_status' => 1, 'old_multi' => 0, 'new_multi' => 0];
            $lines[$old] = $label($old) . ' → ' . $label($new);
        }
    }
    ksort($lines);
    $d->insert('student_promotion_batches', ['id' => 1, 'mode' => 'school', 'session' => ($first - 1) . '/' . $first, 'summary' => implode("\n", $lines), 'students_moved' => count($log), 'created_by' => $d->demoSuper, 'created_at' => $at]);
    $d->insert('student_promotion_log', $log);

    // ---- Question bank ----
    $exam = static fn(int $t): string => ['', 'First', 'Second', 'Third'][$t] . ' term exam, ' . $d->prevSession;
    $bank = [
        [1, 'Mathematics', 'Primary 3', "What is 246 + 178?\nA. 414   B. 424   C. 324   D. 434", 'B. 424'],
        [1, 'Mathematics', 'Primary 5', "A trader bought 12 crates of eggs. Each crate holds 30 eggs. If 15 eggs broke, how many good eggs were left?", '12 × 30 = 360. 360 − 15 = 345 eggs.'],
        [2, 'Mathematics', 'Primary 5', "Change 3/4 to a percentage.", '3/4 × 100 = 75%'],
        [3, 'Mathematics', 'Primary 5', "Find the area of a rectangle 9 cm long and 6 cm wide.", '9 × 6 = 54 square centimetres'],
        [1, 'Mathematics', 'JSS 1', "Express 84 as a product of its prime factors.", '2 × 2 × 3 × 7'],
        [2, 'Mathematics', 'JSS 2', "Solve for x: 3x − 7 = 14.", '3x = 21, so x = 7'],
        [2, 'Mathematics', 'JSS 3', "Find the simple interest on ₦20,000 for 2 years at 5% a year.", '(20,000 × 5 × 2) ÷ 100 = ₦2,000'],
        [3, 'Mathematics', 'SS 1', "Factorise x² + 5x + 6.", '(x + 2)(x + 3)'],
        [1, 'Mathematics', 'SS 2', "The 1st term of an A.P. is 4 and the common difference is 3. Find the 10th term.", '4 + 9 × 3 = 31'],
        [1, 'English Language', 'Primary 4', "Write the plural of each word: child, knife, box.", 'children, knives, boxes'],
        [2, 'English Language', 'Primary 5', "Choose the right word: Neither of the boys ___ here.\nA. are   B. were   C. is   D. have", 'C. is'],
        [3, 'English Language', 'Primary 6', "Give one word that means the opposite of: ancient, generous, victory.", 'modern, mean, defeat'],
        [2, 'English Studies', 'JSS 2', "Change to the passive voice: The chef cooked the rice.", 'The rice was cooked by the chef.'],
        [1, 'English Language', 'SS 2', "State the figure of speech in: The wind whispered through the trees.", 'Personification'],
        [1, 'Basic Science', 'Primary 3', "Name the three states of matter and give one example of each.", 'Solid (stone), liquid (water), gas (air)'],
        [2, 'Basic Science', 'Primary 5', "Which part of the plant makes food?\nA. Root   B. Stem   C. Leaf   D. Flower", 'C. Leaf'],
        [3, 'Basic Science', 'JSS 1', "List four bones or groups of bones that protect organs, and an organ each one protects.", 'Skull (brain), ribs (lungs), sternum (heart), vertebral column (spinal cord)'],
        [2, 'Basic Technology', 'JSS 2', "State three safety rules to follow in the workshop.", 'Wear the right clothing, keep the floor clean, use each tool only for its purpose.'],
        [1, 'Social Studies', 'Primary 4', "What is a nuclear family?", 'A family made up of the father, the mother and their children.'],
        [2, 'Civic Education', 'Primary 6', "Mention two duties of a good citizen.", 'Obeying the law and paying taxes.'],
        [3, 'Civic Education', 'SS 1', "Explain the rule of law in one sentence.", 'Everyone, including those in government, is subject to and equal before the law.'],
        [1, 'Computer Studies', 'Primary 6', "Which of these is an input device?\nA. Monitor   B. Keyboard   C. Printer   D. Speaker", 'B. Keyboard'],
        [2, 'Computer Studies', 'JSS 3', "What does CPU stand for?", 'Central Processing Unit'],
        [1, 'Biology', 'SS 1', "State three differences between plant and animal cells.", 'Plant cells have a cell wall, chloroplasts and a large central vacuole; animal cells do not.'],
        [2, 'Chemistry', 'SS 2', "Balance the equation: H₂ + O₂ → H₂O", '2H₂ + O₂ → 2H₂O'],
        [3, 'Physics', 'SS 1', "A car travels 150 km in 2.5 hours. Calculate its average speed.", '150 ÷ 2.5 = 60 km/h'],
        [2, 'Economics', 'SS 2', "What happens to the quantity demanded when the price of a normal good rises, other things being equal?", 'It falls (the law of demand).'],
        [1, 'Government', 'SS 3', "Name the three arms of government.", 'The legislature, the executive and the judiciary'],
        [3, 'Agricultural Science', 'JSS 2', "Give two examples of cash crops grown in Nigeria.", 'Cocoa and rubber'],
        [2, 'Business Studies', 'JSS 1', "What is an invoice?", 'A document that lists goods sold, their prices and the total to be paid.'],
    ];
    $d->insert('question_bank', array_map(fn($q) => ['source' => $exam($q[0]), 'question' => $q[3], 'answer' => $q[4], 'subject' => $q[1], 'class' => $q[2]], $bank));
};
