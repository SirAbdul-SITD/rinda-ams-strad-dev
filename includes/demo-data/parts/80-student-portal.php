<?php
// The student portal: who can sign in, online tests with work handed in, exam practice, messages with teachers, clubs, elections, library and badges.
// Layout, checks and marks come from the engine itself (includes/cbt.php, practice.php), but only from functions that do not touch the database.
declare(strict_types=1);

require_once __DIR__ . '/../../practice.php';

return static function (DemoBuilder $d): void {
    $now = $d->now->getTimestamp();
    $cur = $d->current();
    $kids = $d->parents[$d->demoParent]['children'];
    $kidIn = static fn(int $class): int => array_values(array_filter($kids, static fn($k) => $d->students[$k]['class_id'] === $class))[0];
    [$me, $sister] = [$kidIn(10), $kidIn(7)]; // the demo student (JSS 2) and Primary 5
    $room = $subject = [];
    foreach ($d->students as $s) {
        $room[$s['class_id']][] = $s['id'];
    }
    foreach ($d->subjects as $s) {
        $subject[$s['class_id']][$s['subject']] = $s;
    }
    $name = static fn(int $id): string => isset($d->students[$id]) ? $d->students[$id]['firstName'] . ' ' . $d->students[$id]['lastName'] : $d->staff[$id]['first_name'] . ' ' . $d->staff[$id]['last_name'];
    $stamp = static fn(string $day, string $time): int => (new DateTimeImmutable("$day $time"))->getTimestamp();
    $text = static fn(int $t): string => date('Y-m-d H:i:s', $t);
    /** School days that are over (after 3pm), and those still to come. */
    $past = array_values(array_filter($d->schoolDays($cur['start'], $d->day('today')), static fn($day) => $stamp($day, '15:00') <= $now));
    $back = static fn(int $n): string => $past[max(0, count($past) - 1 - $n)] ?? $d->day('-1 day');
    $next = $d->schoolDays($d->day('+1 day'), $d->day('+40 days'));

    // ---- Switched on for Primary 4 to SS 3, with every part ----
    $classes = array_values(array_filter(array_keys($d->classes), static fn($c) => $d->classes[$c]['level'] >= 5));
    $librarian = array_key_first(array_filter($d->staff, static fn($s) => $s['job'] === 'librarian'));
    $rows = [];
    foreach (['sp_on' => '1', 'sp_tables' => SP_TABLES_VERSION, 'sp_classes' => json_encode($classes), 'sp_features' => json_encode(array_fill_keys(array_keys(SP_FEATURES), true)),
        'sp_hide_unpaid' => '0', 'sp_librarians' => json_encode([$d->demoStaff, $librarian])] as $k => $v) {
        $rows[] = ['name' => $k, 'value' => $v];
    }
    $d->insert('app_settings', $rows);

    // Only the demo student's PIN is known (DEMO_PIN); demo_login_offer() finds the account by set_by.
    $rows = [];
    foreach ($classes as $c) {
        foreach ($room[$c] as $id) {
            $mine = $id === $me;
            if (!$mine && $id !== $sister && $d->chance(7)) {
                continue; // no PIN yet
            }
            $used = $mine || $id === $sister || $d->chance(85);
            $rows[] = ['student_id' => $id, 'pin_hash' => $mine ? DemoBuilder::HASH_PIN : DemoBuilder::HASH_NONE, 'must_change' => $used ? 0 : 1, 'set_by' => $mine ? 'Demo login' : 'Ade Bankole',
                'set_at' => $cur['start'] . ' 11:40:00', 'last_login' => $used ? $d->moment('-' . ($mine ? 1 : mt_rand(1, 9)) . ' days', sprintf('%02d:%02d', $mine ? 17 : mt_rand(15, 20), mt_rand(0, 59))) : null];
        }
    }
    $d->insert('student_accounts', $rows);

    // ---- Online tests ----
    $tests = $questions = $attempts = $answers = $of = [];
    /** $list: [type, question, options, right answer, marks, explanation, wrong answers (blank) or [text, marks, comment] (written)], and 'image' or 'ai'. Returns the test's id. */
    $test = static function (string $title, array $s, array $more, array $list) use ($d, $cur, $text, $name, &$tests, &$questions, &$of): int {
        $id = count($tests) + 1;
        $made = $more['made'];
        unset($more['made']);
        $tests[$id] = $more + ['id' => $id, 'title' => $title, 'kind' => 'test', 'class_id' => $s['class_id'], 'subject_id' => $s['id'], 'teacher_id' => $s['teacher_id'],
            'instructions' => 'Answer all the questions. You may use rough paper.', 'minutes' => 30, 'opens_at' => null, 'closes_at' => null, 'shuffle_questions' => 1, 'shuffle_options' => 1, 'show_answers' => 1,
            'status' => 'open', 'released_at' => null, 'ca_assessment_id' => null, 'session' => $cur['session'], 'term' => $cur['term'], 'created_by' => $name($s['teacher_id']), 'created_at' => $text($made), 'updated_at' => $text($made + 1500)];
        ksort($tests[$id]);
        foreach ($list as $i => $q) {
            [$type, $body, $options, $right, $marks, $why] = $q;
            $x = cbt_check_question(['type' => $type, 'body' => $body, 'options' => $options, 'answer' => $right, 'marks' => $marks, 'explanation' => $why]);
            $qid = count($questions) + 1;
            $of[$id][$qid] = $x + ['id' => $qid, 'wrong' => $q[6] ?? [], 'ai' => !empty($q['ai'])];
            $questions[] = ['id' => $qid, 'test_id' => $id, 'position' => $i + 1, 'type' => $type, 'body' => $x['body'], 'image' => $q['image'] ?? null,
                'options' => $x['options'] ? json_encode($x['options'], JSON_UNESCAPED_UNICODE) : null, 'answer' => json_encode($x['answer'], JSON_UNESCAPED_UNICODE), 'explanation' => $why !== '' ? $x['explanation'] : null,
                'marks' => $x['marks'], 'approved' => empty($q['ai']) ? 1 : 0, 'source' => empty($q['ai']) ? 'teacher' : 'ai', 'created_at' => $text($made + 60 * $i)];
        }
        return $id;
    };
    /** One student's work. $end null = still writing, with $done answers so far. $skill: the share of right answers. $marked: the teacher has read the written answers. */
    $take = static function (int $tid, int $kid, int $start, ?int $end, float $skill, bool $marked = true, ?int $done = null, int $left = 0) use ($text, $name, $d, &$tests, &$attempts, &$answers, &$of): void {
        $t = $tests[$tid];
        $qs = array_filter($of[$tid], static fn($q) => !$q['ai']);
        $layout = cbt_layout($t, $qs);
        $id = count($attempts) + 1;
        $number = 1 + count(array_filter($attempts, static fn($a) => $a['test_id'] === $tid && $a['student_id'] === $kid));
        $limit = min($start + 60 * $t['minutes'], $t['closes_at'] ?? PHP_INT_MAX);
        $score = $max = 0.0;
        $toMark = 0;
        $wrong = (int) round((1 - $skill) * count($qs));
        $miss = array_flip($d->some(array_keys(array_filter($qs, static fn($q) => $q['type'] !== 'written')), $wrong));
        foreach ($layout['q'] as $n => $qid) {
            $q = $qs[$qid];
            $max += $q['marks'];
            if ($done !== null && $n >= $done) {
                continue;
            }
            $good = !isset($miss[$qid]);
            $mark = $comment = null;
            if ($q['type'] === 'single') {
                $a = json_encode([$good ? $q['answer'][0] : $d->pick(array_diff(array_keys($q['options']), $q['answer']))]);
            } elseif ($q['type'] === 'multi') {
                $a = json_encode($good ? $q['answer'] : array_slice($q['answer'], 0, 1));
            } elseif ($q['type'] === 'truefalse') {
                $a = $good === $q['answer'] ? 'true' : 'false';
            } elseif ($q['type'] === 'blank') {
                $a = $good ? $q['answer'][0] : $d->pick($q['wrong']);
            } else {
                [$a, $mark, $comment] = $q['wrong'][$skill > 0.8 ? 0 : ($skill > 0.55 ? 1 : 2)];
            }
            $byTeacher = $q['type'] === 'written' && $marked && $end !== null;
            $mark = $q['type'] === 'written' ? ($byTeacher ? (float) $mark : null) : ($end !== null ? cbt_mark($q, $a) : null);
            $score += (float) $mark;
            $toMark += $end !== null && $mark === null ? 1 : 0;
            $answers[] = ['attempt_id' => $id, 'question_id' => $qid, 'answer' => $a, 'marks' => $mark, 'by_teacher' => (int) $byTeacher, 'comment' => $byTeacher ? $comment : null,
                'saved_at' => $start + (int) (((($end ?? $d->now->getTimestamp()) - $start)) * ($n + 1) / (count($qs) + 1))];
        }
        $read = $end !== null && $marked && $t['kind'] === 'test' ? min($d->now->getTimestamp() - 600, $end + 86400 + 120 * $id) : null;
        $attempts[] = ['id' => $id, 'test_id' => $tid, 'student_id' => $kid, 'number' => $number, 'started_at' => $start, 'ends_at' => $limit, 'submitted_at' => $end === null ? null : min($end, $limit),
            'how' => $end === null ? null : ($end >= $limit ? 'time' : 'student'), 'layout' => json_encode($layout), 'left_page' => $left, 'score' => $end === null ? null : round($score, 2),
            'max_score' => $end === null ? null : round($max, 2), 'to_mark' => $toMark, 'checked_at' => $read ? $text($read) : null, 'checked_by' => $read ? $name($t['teacher_id']) : null];
    };
    /** The whole class on one day. $not: ids left out. $unread: how many written answers still wait for the teacher. */
    $class = static function (int $tid, string $day, string $time, array $kids, int $unread = 0) use ($d, $take, $stamp): void {
        foreach (array_values($kids) as $n => $kid) {
            $start = $stamp($day, $time) + mt_rand(20, 200);
            $take($tid, $kid, $start, $start + mt_rand(13, 31) * 60, min(1.0, max(0.3, $d->students[$kid]['ability'] + $d->between(-0.15, 0.15))), $n < count($kids) - $unread, null, $n % 9 === 5 ? 1 : 0);
        }
    };
    [$m5, $m10, $m11] = [$subject[7]['Mathematics'], $subject[10]['Mathematics'], $subject[11]['Mathematics']];
    $mates = array_values(array_diff($room[10], [$me]));

    // Closed and released: the student sees the score and the right answers.
    $a = $test('Whole numbers and fractions', $m10, ['made' => $stamp($back(20), '14:10'), 'opens_at' => $stamp($back(18), '10:45'), 'closes_at' => $stamp($back(18), '11:30'), 'status' => 'closed', 'released_at' => $back(16) . ' 15:05:00'], [
        ['single', 'What is 3/4 of 200 naira?', ['100 naira', '120 naira', '150 naira', '175 naira'], [2], 1, 'One quarter of 200 is 50. Three quarters is 3 × 50 = 150.'],
        ['single', 'What is 7 + 3 × 4?', ['40', '19', '25', '14'], [1], 1, 'Multiply before you add: 3 × 4 = 12, then 7 + 12 = 19.'],
        ['multi', 'Which of these are prime numbers?', ['2', '9', '11', '15'], [0, 2], 2, '9 = 3 × 3 and 15 = 3 × 5. Only 2 and 11 have exactly two factors.'],
        ['truefalse', '2/3 is greater than 3/5.', [], true, 1, 'With 15 below: 10/15 and 9/15.'],
        ['blank', 'Write 3.5 as a mixed number.', [], ['3 1/2'], 1, 'The .5 is one half.', ['3/5', '35/10', '3 5']],
        ['written', 'Explain how you would share 7 oranges equally between 4 children.', [], 'Each child gets 1 whole orange and 3/4 of another.', 4, '', [
            ["Give each child one orange. 3 oranges are left.\nCut each of the 3 into quarters. That is 12 quarters, so each child gets 3.\nEach one gets 1 3/4 oranges.", 4, 'Excellent. Every step is there.'],
            ["Give each child one orange first.\nThen cut the other three into quarters and share them.", 3, 'Good steps. Say how much each child gets in the end.'],
            ['I will cut all the oranges and share them.', 1, 'How many pieces, and how many for each child?']]],
    ]);
    $class($a, $back(18), '10:45', $mates);
    $start = $stamp($back(18), '10:46');
    $take($a, $me, $start, $start + 1460, 0.7);
    $a = $test('Parts of speech', $subject[10]['English Studies'], ['made' => $stamp($back(13), '13:20'), 'opens_at' => $stamp($back(11), '09:30'), 'closes_at' => $stamp($back(11), '10:15'), 'minutes' => 20, 'status' => 'closed', 'released_at' => $back(11) . ' 16:20:00'], [
        ['single', 'Which word is an adverb? "The boy ran quickly to the gate."', ['boy', 'ran', 'quickly', 'gate'], [2], 1, 'It tells us how the boy ran.'],
        ['single', 'Choose the right word: "Neither of the girls ___ here."', ['are', 'is', 'were', 'have'], [1], 1, 'Neither is singular: neither (one) is here.'],
        ['multi', 'Which of these words can be nouns?', ['kindness', 'honest', 'market', 'slowly'], [0, 2], 2, 'Kindness is an idea and market is a place. Honest is an adjective and slowly is an adverb.'],
        ['truefalse', '"Beautiful" is an adjective.', [], true, 1, 'It describes a noun: a beautiful cloth.'],
        ['blank', 'Write the plural of "child".', [], ['children'], 1, '', ['childs', 'childrens']],
        ['single', 'What kind of word is "and" in "rice and beans"?', ['A verb', 'A pronoun', 'A conjunction', 'An adjective'], [2], 1, 'A conjunction joins words or sentences.'],
    ]);
    $class($a, $back(11), '09:30', $mates);
    $start = $stamp($back(11), '09:31');
    $take($a, $me, $start, $start + 700, 0.83);
    $a = $test('Living things', $subject[10]['Basic Science'], ['made' => $stamp($back(9), '12:05'), 'opens_at' => $stamp($back(7), '11:30'), 'closes_at' => $stamp($back(7), '12:15'), 'minutes' => 20, 'status' => 'closed', 'released_at' => $back(6) . ' 14:45:00'], [
        ['single', 'Which part of a plant makes its food?', ['The root', 'The leaf', 'The flower', 'The seed'], [1], 1, 'Leaves use sunlight, water and air to make food.'],
        ['single', 'Which gas do we need from the air we breathe in?', ['Oxygen', 'Nitrogen', 'Carbon dioxide', 'Hydrogen'], [0], 1, 'The body uses oxygen to get energy from food.'],
        ['multi', 'Which of these are mammals?', ['Goat', 'Tilapia', 'Bat', 'Lizard'], [0, 2], 2, 'Goats and bats feed their young with milk.'],
        ['truefalse', 'A mushroom is a green plant.', [], false, 1, 'It has no green colouring and cannot make its own food.'],
        ['blank', 'What do we call an animal that eats only plants?', [], ['herbivore', 'a herbivore'], 1, '', ['carnivore', 'omnivore']],
        ['single', 'Which of these is NOT a living thing?', ['Yeast', 'Moss', 'A cloud', 'An ant'], [2], 1, 'A cloud moves, but it does not feed, grow or make young ones.'],
    ]);
    $class($a, $back(7), '11:30', $mates);
    $start = $stamp($back(7), '11:31');
    $take($a, $me, $start, $start + 655, 1.0);

    // Closed, the last written answers still to be marked: "your teacher will release the scores".
    $a = $test('Ratio and proportion', $m10, ['made' => $stamp($back(4), '14:30'), 'opens_at' => $stamp($back(1), '10:45'), 'closes_at' => $stamp($back(1), '11:30'), 'status' => 'closed'], [
        ['single', 'Write 48 : 72 in its simplest form.', ['4 : 6', '2 : 3', '3 : 2', '24 : 36'], [1], 1, 'Divide both sides by 24.'],
        ['single', 'Share 6,000 naira in the ratio 2 : 3. What is the bigger share?', ['2,400 naira', '3,000 naira', '3,600 naira', '4,000 naira'], [2], 2, 'There are 5 parts of 1,200 naira. Three parts are 3,600 naira.'],
        ['blank', '4 pens cost 600 naira. What do 7 pens cost, in naira?', [], ['1050', '1,050 naira', 'N1,050'], 2, 'One pen costs 150 naira.', ['1200', '900', '4200']],
        ['truefalse', 'The ratio 10 : 15 is the same as 2 : 3.', [], true, 1, 'Divide both sides by 5.'],
        ['single', 'A car uses 9 litres of petrol for 108 km. How far does it go on 1 litre?', ['9 km', '12 km', '99 km', '14 km'], [1], 1, '108 ÷ 9 = 12.'],
        ['written', 'The ratio of boys to girls in a club is 5 : 4. There are 20 boys. Show how you find the number of girls.', [], '20 ÷ 5 = 4, so one part is 4. Girls: 4 × 4 = 16.', 3, '', [
            ["5 parts = 20 boys\n1 part = 20 ÷ 5 = 4\nGirls = 4 parts = 4 × 4 = 16 girls", 3, 'Clear and correct.'],
            ["20 ÷ 5 = 4\n4 x 4 = 16", 3, 'Right. Next time write what each number means.'],
            ['There are 19 girls because 5 - 4 = 1.', 0, 'A ratio is not a difference. See the example on ratio in your notes.']]],
    ]);
    $class($a, $back(1), '10:45', array_slice($mates, 0, -1), 4);
    $start = $stamp($back(1), '10:46');
    $take($a, $me, $start, $start + 1310, 0.8, false);

    // Open now. The demo student has not started; some of the class handed in, and in school hours others are writing at this moment.
    $a = $test('Percentages and angles', $m10, ['made' => $stamp($back(2), '15:10'), 'opens_at' => $stamp($back(0), '08:00'), 'closes_at' => $stamp($next[0], '16:00')], [
        ['single', 'What is the size of angle x?', ['78°', '88°', '92°', '98°'], [1], 1, 'The angles of a triangle add up to 180°: 180 - 49 - 43 = 88.', 'image' => 'demo-files/demo-angles.png'],
        ['single', 'What is 15% of 2,000 naira?', ['150 naira', '300 naira', '315 naira', '30 naira'], [1], 1, '10% is 200 and 5% is 100.'],
        ['blank', 'A shirt costs 5,000 naira. What does it cost after a 10% discount, in naira?', [], ['4500', '4,500 naira', 'N4,500'], 2, '10% of 5,000 is 500. Take it away.', ['500', '4900', '5500']],
        ['multi', 'Which of these are the same as one quarter?', ['25%', '0.4', '0.25', '4%'], [0, 2], 2, '1 ÷ 4 = 0.25, and 0.25 is 25%.'],
        ['truefalse', 'An angle of 95° is an acute angle.', [], false, 1, 'Acute angles are smaller than 90°.'],
        ['written', 'A trader buys a bag of rice for 60,000 naira and sells it for 69,000 naira. Find the percentage profit. Show your steps.', [], 'Profit 9,000. 9,000 ÷ 60,000 × 100 = 15%.', 4, '', [
            ["Profit = 69,000 - 60,000 = 9,000\n9,000 / 60,000 x 100 = 15%", 4, ''], ["Profit is 9,000.\n9,000 / 69,000 x 100 = 13%", 2, ''], ['9,000 naira', 1, '']]],
    ]);
    $class($a, $back(0), '10:45', array_slice($mates, 0, 6), 6);
    if ((int) $d->today->format('N') < 6 && $now > $stamp($d->day('today'), '08:30') && $now < $stamp($d->day('today'), '15:00')) {
        foreach (array_slice($mates, 6, 6) as $n => $kid) {
            $take($a, $kid, $now - (24 - 4 * $n) * 60 - mt_rand(5, 50), null, 0.75, false, 5 - $n % 5, $n === 2 ? 2 : 0);
        }
    }
    $test('End of term revision', $m10, ['made' => $stamp($back(1), '14:50'), 'opens_at' => $stamp($next[1], '09:00'), 'closes_at' => $stamp($next[1], '10:00'), 'minutes' => 40], [
        ['single', 'Simplify 5a + 3b - 2a.', ['3a + 3b', '6ab', '7a + 3b', '3a - 3b'], [0], 1, 'Only like terms can be added: 5a - 2a = 3a.'],
        ['single', 'Find the LCM of 12 and 18.', ['6', '36', '72', '216'], [1], 1, 'It is the smallest number both divide into.'],
        ['blank', 'Solve 2x + 7 = 19.', [], ['6', 'x = 6'], 2, 'Take away 7, then divide by 2.'],
        ['truefalse', 'The square root of 144 is 12.', [], true, 1, ''],
        ['single', 'How many sides has a pentagon?', ['4', '5', '6', '8'], [1], 1, ''],
    ]);
    $a = $test('Quick practice: percentages', $m10, ['made' => $stamp($back(8), '14:20'), 'kind' => 'practice', 'minutes' => 10, 'instructions' => 'Take it as often as you like. You see the right answers after each try.'], [
        ['single', 'What is 10% of 450?', ['4.5', '45', '405', '10'], [1], 1, 'Divide by 10.'],
        ['single', 'What is 50% of 36?', ['18', '72', '13', '86'], [0], 1, '50% is one half.'],
        ['blank', 'Write 3/5 as a percentage.', [], ['60%', '60', '60 per cent'], 1, '1/5 is 20%, so 3/5 is 60%.', ['35%', '30%']],
        ['truefalse', '20% is the same as one fifth.', [], true, 1, '20/100 = 1/5.'],
        ['single', 'A phone costs 80,000 naira. Its price goes up by 5%. What is the new price?', ['84,000 naira', '85,000 naira', '80,005 naira', '120,000 naira'], [0], 1, '5% of 80,000 is 4,000.'],
        ['single', '12 out of 48 students wear glasses. What percentage is that?', ['12%', '20%', '25%', '40%'], [2], 1, '12/48 = 1/4 = 25%.'],
    ]);
    foreach ([[5, 0.5], [2, 0.84]] as [$n, $skill]) {
        $start = $stamp($back($n), '17:05') + mt_rand(0, 900);
        $take($a, $me, $start, $start + mt_rand(240, 420), $skill);
    }
    foreach (array_slice($mates, 0, 7) as $n => $kid) {
        $start = $stamp($back(1 + $n), '18:10') + mt_rand(0, 2400);
        $take($a, $kid, $start, $start + mt_rand(200, 500), min(1.0, $d->students[$kid]['ability'] + 0.1));
    }

    // JSS 3: all marked and linked to the second C.A., where 30-results.php left some marks empty for "Copy to marks" (three columns for each class: C.A 1, C.A 2, exam); and a draft with AI questions to check.
    $a = $test('Simple equations', $m11, ['made' => $stamp($back(6), '14:25'), 'opens_at' => $stamp($back(3), '08:45'), 'closes_at' => $stamp($back(3), '09:30'), 'status' => 'closed', 'ca_assessment_id' => ($m11['class_id'] - 1) * 3 + 2], [
        ['single', 'Solve 4(x - 1) = 20.', ['x = 4', 'x = 5', 'x = 6', 'x = 24'], [2], 2, 'x - 1 = 5, so x = 6.'],
        ['blank', 'Solve 7x + 3 = 4x + 18.', [], ['5', 'x = 5'], 2, '3x = 15.', ['7', '3', '21']],
        ['truefalse', 'x = 3 is a solution of 2x + 1 = 7.', [], true, 1, '2 × 3 + 1 = 7.'],
        ['multi', 'Which of these equations have the solution x = 2?', ['3x = 6', 'x + 5 = 8', '10 - x = 8', 'x/2 = 4'], [0, 2], 2, 'Put 2 in the place of x and see if both sides agree.'],
        ['written', 'I think of a number, double it and add 9. The answer is 31. Write the equation and solve it.', [], '2x + 9 = 31, so 2x = 22 and x = 11.', 3, '', [
            ["2x + 9 = 31\n2x = 22\nx = 11", 3, 'Well done.'], ["2x = 31 - 9 = 22\nx = 11", 3, 'Correct. Write the first equation too.'], ['31 + 9 = 40, so it is 20', 1, 'Undo the +9 by taking it away.']]],
    ]);
    $class($a, $back(3), '08:45', $room[11]);
    $test('Angles in polygons', $m11, ['made' => $stamp($back(1), '16:05'), 'status' => 'draft', 'session' => null, 'term' => null], [
        ['single', 'What do the interior angles of a hexagon add up to?', ['360°', '540°', '720°', '900°'], [2], 1, '(6 - 2) × 180° = 720°.'],
        ['single', 'Each exterior angle of a regular polygon is 40°. How many sides has it?', ['8', '9', '10', '12'], [1], 1, '360 ÷ 40 = 9.'],
        ['blank', 'Four angles of a pentagon are 95°, 105°, 115° and 125°. Find the fifth, in degrees.', [], ['100', '100°'], 2, 'They add up to 540°.'],
        ['truefalse', 'The exterior angles of every polygon add up to 360°.', [], true, 1, ''],
        ['single', 'What is each interior angle of a regular decagon?', ['36°', '120°', '144°', '150°'], [2], 1, 'The exterior angle is 360° ÷ 10 = 36°, and 180° - 36° = 144°.', 'ai' => true],
        ['truefalse', 'A regular polygon can have an interior angle of 180°.', [], false, 1, 'Then its sides would lie on one straight line.', 'ai' => true],
    ]);

    // Primary 5
    $a = $test('Our body', $subject[7]['Basic Science'], ['made' => $stamp($back(12), '14:15'), 'opens_at' => $stamp($back(10), '09:30'), 'closes_at' => $stamp($back(10), '10:15'), 'minutes' => 20, 'status' => 'closed', 'released_at' => $back(9) . ' 14:50:00'], [
        ['single', 'Which part of the body pumps blood?', ['The lungs', 'The heart', 'The stomach', 'The brain'], [1], 1, 'Put your hand on your chest: you can feel it work.'],
        ['single', 'How many senses do we have?', ['3', '4', '5', '10'], [2], 1, 'Sight, hearing, smell, taste and touch.'],
        ['truefalse', 'We breathe with our lungs.', [], true, 1, ''],
        ['multi', 'Which of these keep us healthy?', ['Washing our hands', 'Sleeping well', 'Eating only sweets', 'Never drinking water'], [0, 1], 2, ''],
        ['blank', 'Which part of the body do we see with?', [], ['eyes', 'the eyes', 'eye', 'our eyes'], 1, '', ['ears', 'nose']],
    ]);
    $class($a, $back(10), '09:30', array_diff($room[7], [$sister]));
    $start = $stamp($back(10), '09:31');
    $take($a, $sister, $start, $start + 580, 0.8);
    $a = $test('Times tables', $m5, ['made' => $stamp($back(12), '14:40'), 'kind' => 'practice', 'minutes' => 10, 'instructions' => 'Take it as often as you like. Try to beat your best score.'], [
        ['single', '7 × 8 =', ['54', '56', '63', '64'], [1], 1, ''], ['single', '9 × 6 =', ['54', '45', '56', '63'], [0], 1, ''], ['blank', '12 × 7 =', [], ['84'], 1, '', ['74', '94']],
        ['blank', '11 × 11 =', [], ['121'], 1, '', ['111', '112']], ['truefalse', '8 × 9 = 72', [], true, 1, ''], ['single', 'Which one makes 48?', ['6 × 9', '7 × 7', '6 × 8', '5 × 9'], [2], 1, ''],
    ]);
    foreach ([[9, 0.5], [6, 0.67], [2, 1.0]] as [$n, $skill]) {
        $start = $stamp($back($n), '16:35') + mt_rand(0, 1500);
        $take($a, $sister, $start, $start + mt_rand(180, 360), $skill);
    }
    foreach (array_slice(array_diff($room[7], [$sister]), 0, 5) as $n => $kid) {
        $start = $stamp($back(2 * $n + 1), '17:20') + mt_rand(0, 2400);
        $take($a, $kid, $start, $start + mt_rand(180, 500), $d->students[$kid]['ability']);
    }
    $test('Decimals and money', $m5, ['made' => $stamp($back(1), '15:20'), 'opens_at' => $stamp($next[1], '10:45'), 'closes_at' => $stamp($next[1], '11:30')], [
        ['single', 'What is 2.5 + 1.75?', ['3.25', '4.25', '4.00', '1.90'], [1], 1, 'Put the points under each other.'],
        ['single', 'A loaf costs 1,200 naira. You pay with 2,000 naira. What is your change?', ['700 naira', '800 naira', '900 naira', '3,200 naira'], [1], 1, ''],
        ['blank', 'Write 7/10 as a decimal.', [], ['0.7', '.7'], 1, ''], ['truefalse', '0.5 is greater than 0.45.', [], true, 1, '0.5 is the same as 0.50.'],
    ]);
    $d->insert('cbt_tests', array_values($tests));
    $d->insert('cbt_questions', $questions);
    $d->insert('cbt_attempts', $attempts);
    $d->insert('cbt_answers', $answers);

    // ---- Exam practice: each round leans on two topics the student finds hard, so "Topics to work on" has something to say ----
    $rounds = [];
    $practise = static function (int $kid, string $exam, string $file, int $daysAgo, int $total, int $right) use ($d, &$rounds): void {
        $bank = pr_banks()[$file] ?? null;
        if (!$bank) {
            return;
        }
        $hard = array_slice(array_keys($bank['topics']), 1, 2);
        $ids = $d->mix(array_keys($bank['questions']));
        $isHard = static fn($id) => in_array($bank['questions'][$id]['topic'], $hard, true);
        $tough = array_slice(array_values(array_filter($ids, $isHard)), 0, (int) ($total * 0.4));
        $ids = array_merge($tough, array_slice(array_values(array_filter($ids, static fn($id) => !$isHard($id))), 0, $total - count($tough)));
        $first = array_filter($ids, static fn($id, $n) => $n >= count($tough) || $n % 3 !== 1, ARRAY_FILTER_USE_BOTH); // one in three hard ones goes well
        $wrong = array_flip(array_slice($first, 0, $total - $right));
        $items = $given = [];
        foreach ($d->mix($ids) as $n => $id) {
            $q = $bank['questions'][$id];
            $order = array_keys($q['options']);
            $items[] = [$file, $id, cbt_fixed_options($q['options']) ? $order : $d->mix($order)];
            $given[$n + 1] = isset($wrong[$id]) ? $d->pick(array_diff($order, [$q['answer']])) : $q['answer'];
        }
        $start = strtotime($d->moment("-$daysAgo days", sprintf('%02d:%02d', mt_rand(16, 19), mt_rand(0, 59))));
        $rounds[] = ['student_id' => $kid, 'exam' => $exam, 'subject' => $bank['subject'], 'topic' => null, 'questions' => json_encode($items), 'answers' => json_encode((object) $given), 'score' => $right,
            'total' => count($items), 'started_at' => $start, 'ends_at' => $start + 60 * count($items), 'finished_at' => $start + mt_rand(32, 52) * count($items)];
    };
    foreach ([['jss-mathematics', 20, 10, 5], ['jss-english', 17, 10, 6], ['jss-mathematics', 14, 10, 6], ['jss-science', 11, 10, 5], ['jss-science', 8, 10, 7], ['jss-mathematics', 5, 20, 13], ['jss-english', 2, 20, 18]] as [$file, $ago, $n, $right]) {
        $practise($me, 'BECE', $file, $ago, $n, $right);
    }
    $senior = $room[14][0];
    foreach ([['WAEC', 'ss-english', 19, 10, 6], ['WAEC', 'ss-mathematics', 16, 10, 4], ['JAMB', 'ss-biology', 12, 20, 13], ['WAEC', 'ss-mathematics', 9, 10, 6], ['JAMB', 'ss-english', 6, 20, 15], ['JAMB', 'ss-mathematics', 3, 20, 14]] as [$exam, $file, $ago, $n, $right]) {
        $practise($senior, $exam, $file, $ago, $n, $right);
    }
    foreach (array_slice($mates, 0, 4) as $n => $kid) {
        $practise($kid, 'BECE', 'jss-mathematics', 3 + 2 * $n, 10, 5 + $n);
    }
    // Common Entrance practice in Primary 5
    foreach ([['ce-mathematics', 18, 10, 5], ['ce-english', 13, 10, 7], ['ce-quantitative', 9, 10, 5], ['ce-mathematics', 4, 20, 14], ['ce-verbal', 1, 10, 8]] as [$file, $ago, $n, $right]) {
        $practise($sister, 'Common Entrance', $file, $ago, $n, $right);
    }
    foreach (array_slice(array_values(array_diff($room[7], [$sister])), 0, 5) as $n => $kid) {
        $practise($kid, 'Common Entrance', ['ce-english', 'ce-science', 'ce-values', 'ce-verbal', 'ce-vocational'][$n], 2 + 2 * $n, 10, 5 + $n % 4);
    }
    usort($rounds, static fn($a, $b) => $a['started_at'] <=> $b['started_at']);
    $d->insert('practice_rounds', $rounds);

    // ---- Messages with teachers ----
    $rows = [];
    $T = $d->demoStaff;
    $say = static function (int $kid, int $staff, bool $byKid, string $body, string $at, bool $read = true, ?string $batch = null) use (&$rows, $name): void {
        $rows[] = ['student_id' => $kid, 'staff_id' => $staff, 'from_student' => (int) $byKid, 'sender_name' => $name($byKid ? $kid : $staff), 'body' => $body, 'batch' => $batch,
            'read_at' => $read ? date('Y-m-d H:i:s', strtotime($at) + mt_rand(300, 3000)) : null, 'created_at' => $at];
    };
    $two = $back(2);
    $one = $back(1);
    $today = $stamp($d->day('today'), '08:20') <= $now ? $d->day('today') : $back(0);
    foreach ($room[10] as $i => $kid) {
        $say($kid, $T, false, 'Please bring your maths sets to the next lesson. We are drawing angles.', "$two 14:05:00", $i % 3 !== 1 || $kid === $me, substr(md5('demo maths sets'), 0, 16));
    }
    $say($me, $T, true, 'Good evening ma. For percentage profit, do I divide by the cost price or by the selling price?', "$two 18:42:00");
    $say($me, $T, false, "Good evening, Taofeek. Always the cost price.\n\n1. Find the profit first.\n2. Divide it by the cost price.\n3. Multiply by 100.", "$two 19:10:00");
    $say($me, $T, true, 'Thank you ma. I got 25% for the example in the book.', "$two 19:31:00");
    $say($me, $T, false, 'That is right. Show the steps in your book.', "$today 08:15:00", false);
    $say($me, $subject[10]['English Studies']['teacher_id'], false, 'Your essay about the journey made me laugh. May I read it to the class on Friday?', "$one 13:20:00", false);
    $say($sister, $T, true, 'Good afternoon ma. May I use a pencil for the drawing?', "$one 15:30:00", false);
    $say($sister, $T, true, 'And do we need colours?', "$one 15:31:00", false);
    $say($mates[4], $T, true, 'Good morning ma. I was sick yesterday. What did the class do?', "$today 07:50:00", false);
    // A teacher of an earlier class: the conversation can be read, not answered.
    $teaches = array_column($subject[10], 'teacher_id');
    foreach ([9 => substr($d->prevSession, 5), 8 => substr($d->prevSession, 0, 4)] as $c => $year) {
        $old = $d->classes[$c]['teacher_id'];
        if (!in_array($old, array_merge($teaches, [$d->classes[10]['teacher_id']]), true)) {
            $sir = $d->staff[$old]['gender'] === 'Male' ? 'sir' : 'ma';
            $say($me, $old, true, "Good morning $sir. When is the reading day?", "$year-06-11 09:00:00");
            $say($me, $old, false, 'On Monday, in the library. Bring a book you like.', "$year-06-11 09:40:00");
            break;
        }
    }
    usort($rows, static fn($a, $b) => strcmp($a['created_at'], $b['created_at']));
    $d->insert('student_messages', $rows);

    // ---- Clubs ----
    $year = substr($d->session, 0, 4);
    $senr = json_encode([9, 10, 11, 12, 13, 14]);
    $rows = [];
    foreach ([
        ['Coding club', 'We write small programs and games, and enter one contest each year. You do not need your own computer.', 'Thursdays, 2:45pm', 'Computer room', 'cpu', $T, $senr, 12, 1, 1],
        ['Drama club', 'Plays, costumes and the end of year show. Everyone gets a part, on the stage or behind it.', 'Fridays, period 7', 'School hall', 'film', $d->classes[8]['teacher_id'], null, null, 1, 1],
        ['Young farmers', 'We look after the school garden and sell what it gives.', 'Wednesdays, 2:45pm', 'School garden', 'sun', $subject[10]['Agricultural Science']['teacher_id'], null, 6, 1, 1],
        ['Press club', 'The school magazine, and the news at assembly.', 'Fridays, period 7', 'Library', 'edit-3', $T, $senr, null, 0, 1],
        ['Reading circle', 'One book a month. We read it, talk about it and tell others what we think.', 'Tuesdays, 2:45pm', 'Library', 'book-open', $librarian, null, 20, 1, 1],
        ['Chess club', 'For beginners and good players.', 'Mondays, 2:45pm', null, 'target', null, null, null, 1, 0],
    ] as $i => [$n, $about, $meets, $place, $icon, $who, $for, $places, $joining, $open]) {
        $rows[] = ['id' => $i + 1, 'name' => $n, 'about' => $about, 'meets' => $meets, 'place' => $place, 'icon' => $icon, 'teacher_id' => $who, 'classes' => $for, 'places' => $places, 'joining' => $joining, 'status' => $open,
            'created_at' => "$year-08-28 10:00:00"];
    }
    $d->insert('clubs', $rows);
    $rows = [];
    $join = static function (int $club, array $ids, string $status, string $at, array $roles = []) use (&$rows): void {
        foreach (array_values($ids) as $i => $kid) {
            $rows["$club-$kid"] ??= ['club_id' => $club, 'student_id' => $kid, 'status' => $status, 'role' => $roles[$i] ?? null, 'updated_at' => $at];
        }
    };
    $joined = $d->schoolDays($cur['start'], $d->day('today'))[5] ?? $cur['start'];
    $join(1, array_merge([$room[12][0], $me], $d->some(array_merge($room[11], $room[12]), 6)), 'member', "$joined 10:20:00", ['President', 'Secretary']);
    $join(1, $d->some($room[9], 3), 'asked', "$one 12:35:00");
    $join(2, array_merge([$room[13][2]], $d->some(array_merge($room[8], $room[11], $room[13]), 13)), 'member', "$joined 13:50:00", ['Chairperson']);
    $join(2, [$me], 'asked', "$one 16:12:00");
    $join(3, $d->some(array_merge($room[8], $room[11]), 6), 'member', "$joined 14:50:00", ['Garden leader']);
    $join(4, array_merge([$room[13][0], $room[13][1]], $d->some(array_merge($room[10], $room[12]), 5)), 'member', "$joined 13:55:00", ['Editor', 'Assistant editor']);
    $join(5, array_merge([$sister], $d->some(array_merge($room[7], $room[8], $room[9]), 9)), 'member', "$joined 14:55:00");
    $d->insert('club_members', array_values($rows));

    // ---- Elections. Votes are counted from the list of voters, so the numbers always agree ----
    $sex = static fn(int $class, string $g): array => array_values(array_filter($room[$class], static fn($k) => $d->students[$k]['gender'] === $g));
    $voteTo = $next[1];
    $last = $d->terms[0]['start'];
    $lastDay = static fn(int $n): string => (new DateTimeImmutable($last))->modify('+' . (70 + $n) . ' days')->format('Y-m-d');
    $d->insert('elections', [
        ['id' => 1, 'title' => 'Class captains ' . $d->prevSession, 'about' => null, 'classes' => json_encode([10, 11, 12, 13, 14]), 'opens_at' => $stamp($lastDay(0), '08:00'), 'closes_at' => $stamp($lastDay(2), '14:00'), 'status' => 'published', 'created_at' => $lastDay(-5) . ' 09:00:00'],
        ['id' => 2, 'title' => 'Prefects ' . $d->session, 'about' => "Read what each candidate says. Then vote for the students who will serve the school best.", 'classes' => json_encode([10, 11, 12, 13, 14]), 'opens_at' => $stamp($back(1), '08:00'),
            'closes_at' => $stamp($voteTo, '14:00'), 'status' => 'open', 'created_at' => $back(6) . ' 11:10:00'],
        ['id' => 3, 'title' => 'Sports captains', 'about' => null, 'classes' => json_encode([10, 11]), 'opens_at' => null, 'closes_at' => $stamp($next[6], '14:00'), 'status' => 'draft', 'created_at' => $back(1) . ' 12:15:00'],
    ]);
    $voters = [1 => array_values(array_filter(array_merge(...array_intersect_key($room, array_flip([10, 11, 12, 13, 14]))), static fn($k) => $d->students[$k]['joined_level'] < $d->classes[$d->students[$k]['class_id']]['level'] && $d->chance(80))),
        2 => array_values(array_filter(array_merge($room[10], $room[11], $room[12], $room[13], $room[14]), static fn($k) => $k !== $me && $d->chance(42)))];
    $rows = [];
    foreach ($voters as $e => $ids) {
        foreach ($ids as $k) {
            $rows[] = ['election_id' => $e, 'student_id' => $k];
        }
    }
    $d->insert('election_voters', $rows);
    $posts = $stand = [];
    foreach ([
        [1, 'Captain of JSS', array_slice($room[11], 0, 3), ['Let us be on time, every day', 'Every voice counts', 'Clean classes, clear minds'], 'win'],
        [1, 'Captain of SS', array_slice($room[14], 0, 3), ['I will speak for you', 'Work hard, play fair', null], 'tie'],
        [2, 'Head boy', array_slice($sex(13, 'Male'), 0, 3), ['Fair play for every student', 'Listen first, then act', 'A clean school is a happy school'], 'open'],
        [2, 'Head girl', array_slice($sex(13, 'Female'), 0, 3), ['Together we do more', 'No one eats lunch alone', 'Your ideas, my job'], 'open'],
        [2, 'Library prefect', array_slice($room[12], 1, 2), ['A book for everyone', 'Quiet corners and new stories'], 'open'],
        [3, 'Football captain', array_slice($sex(11, 'Male'), 0, 2), ['Train hard, stay humble', null], ''],
        [3, 'Netball captain', [], [], ''],
    ] as $i => [$e, $title, $ids, $mottos, $how]) {
        $posts[] = ['id' => $i + 1, 'election_id' => $e, 'title' => $title, 'position' => $i + 1];
        $n = count($voters[$e] ?? []);
        $votes = ['win' => [(int) ($n * 0.5), (int) ($n * 0.28), (int) ($n * 0.15)], 'tie' => [(int) ($n * 0.38), (int) ($n * 0.38), (int) ($n * 0.17)]][$how] ?? [0, 0, 0];
        for ($v = 0; $how === 'open' && $v < $n; $v++) {
            if (!$d->chance(8)) { // the others skipped this post
                $votes[min(count($ids) - 1, $d->pick([0, 0, 1, 1, 1, 2]))]++;
            }
        }
        foreach ($ids as $k => $kid) {
            $stand[] = ['post_id' => $i + 1, 'student_id' => $kid, 'motto' => $mottos[$k], 'votes' => $votes[$k]];
        }
    }
    $d->insert('election_posts', $posts);
    $d->insert('election_candidates', $stand);

    // ---- Library ----
    $rows = [];
    foreach ([
        ['Things Fall Apart', 'Chinua Achebe', 'Novels', 'B2', 4, 'Okonkwo and his village as the world around them changes.'], ['Arrow of God', 'Chinua Achebe', 'Novels', 'B2', 2, null],
        ['The Lion and the Jewel', 'Wole Soyinka', 'Plays', 'C1', 3, 'A comedy about Sidi, the school teacher Lakunle and the old chief.'], ['Purple Hibiscus', 'Chimamanda Ngozi Adichie', 'Novels', 'B1', 1, 'Kambili and her brother find a different kind of home with their aunt in Nsukka.'],
        ['The Drummer Boy', 'Cyprian Ekwensi', 'Stories', 'D4', 3, 'Akin is blind and plays the drum wonderfully. Whom can he trust?'], ['Efuru', 'Flora Nwapa', 'Novels', 'B3', 2, null], ['Chike and the River', 'Chinua Achebe', 'Stories', 'D1', 4, 'Chike wants to cross the River Niger, but he has no money for the ferry.'],
        ['An African Night\'s Entertainment', 'Cyprian Ekwensi', 'Stories', 'D4', 2, null], ['The Gods Are Not to Blame', 'Ola Rotimi', 'Plays', 'C1', 3, null], ['Mathematics for Junior Secondary 2', null, 'Textbooks', 'A3', 10, null], ['Basic Science for Junior Secondary 2', null, 'Textbooks', 'A4', 8, null],
        ['Atlas for Nigerian schools', null, 'Reference', 'R1', 2, 'Read in the library only on examination days.'], ['English dictionary for students', null, 'Reference', 'R2', 5, null],
    ] as $i => [$title, $author, $kind, $shelf, $copies, $about]) {
        $rows[] = ['id' => $i + 1, 'title' => $title, 'author' => $author, 'category' => $kind, 'shelf' => $shelf, 'copies' => $copies, 'about' => $about, 'created_at' => "$year-08-26 12:00:00"];
    }
    $d->insert('library_books', $rows);
    $by = $name($librarian);
    $loans = [];
    /** Days from today; $home: brought back. */
    $lend = static function (int $book, int $kid, int $from, ?int $home = null, int $days = 14) use (&$loans, $d, $by): void {
        $day = static fn(int $n): string => $d->day(($n < 0 ? '' : '+') . "$n days");
        $loans[] = ['book_id' => $book, 'student_id' => $kid, 'status' => $home === null ? 'out' : 'returned', 'asked_at' => null, 'borrowed_on' => $day($from), 'due_on' => $day($from + $days), 'returned_on' => $home === null ? null : $day($home), 'handled_by' => $by];
    };
    $ask = static function (int $book, int $kid, string $at) use (&$loans): void {
        $loans[] = ['book_id' => $book, 'student_id' => $kid, 'status' => 'asked', 'asked_at' => $at, 'borrowed_on' => null, 'due_on' => null, 'returned_on' => null, 'handled_by' => null];
    };
    foreach ([[7, 60, 48], [5, 47, 35], [8, 34, 22], [1, 33, 21], [2, 20, 8]] as [$book, $from, $home]) {
        $lend($book, $sister, -$from, -$home); // five books back: the Reader badge
    }
    $lend(5, $me, -55, -43);
    $lend(9, $me, -40, -27);
    $lend(4, $me, -15);      // one day late
    $lend(1, $me, -13);      // due tomorrow
    $ask(3, $me, "$one 12:10:00");
    $lend(7, $sister, -5);
    $ask(4, $sister, "$one 12:25:00"); // the only copy is out
    foreach (array_merge($d->some($room[12], 3), $d->some($room[13], 2), $d->some($mates, 3)) as $i => $kid) {
        $lend([1, 6, 10, 13, 2, 11, 10, 12][$i], $kid, -[17, 9, 6, 12, 3, 8, 1, 4][$i]);
    }
    $ask(9, $mates[2], "$one 10:20:00");
    $d->insert('library_loans', $loans);

    // ---- Badges of the demo parent's children, on the day they were earned (rules: includes/student-progress.php) ----
    $rows = [];
    foreach ([$me, $sister] as $kid) {
        $earn = static function (string $badge, string $period, string $at) use (&$rows, $kid): void {
            $rows[] = ['student_id' => $kid, 'badge' => $badge, 'period' => $period, 'earned_at' => $at];
        };
        $days = $d->students[$kid]['days'] ?? [];
        $months = [];
        foreach ($days as $day => $here) {
            if (substr($day, 0, 7) < $d->today->format('Y-m')) {
                $months[substr($day, 0, 7)][] = $here;
            }
        }
        ksort($months);
        foreach ($months as $m => $list) {
            if (count($list) >= 10 && !in_array(false, $list, true)) {
                $earn('month_full', $m, (new DateTimeImmutable("$m-01"))->modify('first day of next month')->format('Y-m-d') . ' 16:05:00');
            }
        }
        foreach ($d->terms as $t) {
            $list = array_filter($days, static fn($day) => $day >= $t['start'] && $day <= $t['end'], ARRAY_FILTER_USE_KEY);
            if (!$t['current'] && count($list) >= 10 && count(array_filter($list)) >= 0.95 * count($list)) {
                $earn('term_95', $t['session'] . ' ' . $t['term'], (new DateTimeImmutable($t['end']))->modify('+2 days')->format('Y-m-d') . ' 10:30:00');
            }
        }
        $first = array_column(array_filter($attempts, static fn($a) => $a['student_id'] === $kid && $a['submitted_at']), 'submitted_at');
        $earn('test_1', '', $text(min($first)));
        $done = array_values(array_filter($rounds, static fn($r) => $r['student_id'] === $kid));
        if (isset($done[4])) {
            $earn('practice_5', '', $text($done[4]['finished_at']));
        }
        foreach ($done as $r) {
            if ($r['total'] >= 20 && $r['score'] >= 0.9 * $r['total']) {
                $earn('practice_90', '', $text($r['finished_at']));
                break;
            }
        }
        if ($kid === $sister) {
            $earn('reader_5', '', $d->day('-8 days') . ' 13:15:00');
        }
    }
    $d->insert('student_badges', $rows);
};
