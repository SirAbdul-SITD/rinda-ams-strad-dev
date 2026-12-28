<?php
// E-learning: schemes of work, lesson notes and their approval, homework with handed-in work and marks, learning materials.
// The texts are in ../files/learning/. The sample files are in super-admin/lms/demo-files/, which the materials pages also read.
declare(strict_types=1);

return static function (DemoBuilder $d): void {
    $text = static fn(string $name): string => str_replace("\r", '', (string) file_get_contents(__DIR__ . "/../files/learning/$name.txt"));
    /** "# a | b | c" headings with the text under each: [[[a, b, c], text], ...] */
    $blocks = static function (string $s): array {
        $out = [];
        foreach (preg_split('/^# /m', $s, -1, PREG_SPLIT_NO_EMPTY) as $b) {
            [$head, $body] = explode("\n", $b, 2) + [1 => ''];
            $out[] = [array_map('trim', explode('|', $head)), trim($body)];
        }
        return $out;
    };
    $subject = [];
    foreach ($d->subjects as $s) {
        $subject[$s['class_id']][$s['subject']] = $s;
    }
    $staffName = static fn(int $id): string => $d->staff[$id]['first_name'] . ' ' . $d->staff[$id]['last_name'];
    $now = $d->now->format('Y-m-d H:i:s');
    $cur = $d->current();
    $today = $d->day('today');
    $weeksIn = intdiv((int) (new DateTimeImmutable($cur['start']))->diff($d->today)->days, 7) + 1;
    $curWeek = max(1, min(14, $weeksIn));
    $extra = $weeksIn - $curWeek; // in the holidays the last weeks of the term are dated later, so the work looks fresh
    /** A weekday of a term's week, at a time in the day. */
    $inWeek = static fn(array $term, int $week, int $weekday, string $time): string =>
        (new DateTimeImmutable($term['start']))->modify('+' . (($week - 1 + ($term['current'] && $week > 9 ? $extra : 0)) * 7 + $weekday - 1) . ' days')->format('Y-m-d') . ' ' . $time . sprintf(':%02d', mt_rand(0, 59));
    /** The same day, or the next (or last) day without a weekend or holiday. */
    $weekday = static function (DateTimeImmutable $t, string $step = '+1 day') use ($d): string {
        while ((int) $t->format('N') > 5 || isset($d->holidays[$t->format('Y-m-d')])) {
            $t = $t->modify($step);
        }
        return $t->format('Y-m-d');
    };
    $terms = array_values(array_filter($d->terms, static fn($t) => $t['session'] === $d->session));

    // ---- Schemes of work ----
    $schemes = []; // [class][subject][term][week] => [topic, details]
    foreach ($blocks($text('schemes')) as [[$head], $body]) {
        [$class, $name] = explode(' ', $head, 2);
        foreach (explode("\n\n", $body) as $t => $lines) {
            $week = 0;
            foreach (explode("\n", $lines) as $line) {
                [$topic, $details] = explode(': ', $line, 2) + [1 => ''];
                // Titles such as "Reading: My New School: reading aloud; ..." keep their second part.
                if (preg_match('/^([A-Z][^:;]*): (.+)$/', $details, $m) && preg_match('/^(Reading|Comprehension|Debate|Literature)$/', $topic)) {
                    [$topic, $details] = ["$topic: $m[1]", $m[2]];
                }
                $week += $week === 6 ? 2 : 1; // week 7 is the mid-term week
                $schemes[(int) $class][$name][$t + 1][$week] = [$topic, $details];
            }
        }
    }
    // Teachers of the next class started from a neighbour's scheme, with "Copy this scheme".
    foreach ([[3, 4, ['English Language', 'Basic Science', 'Social Studies']], [7, 6, ['English Language', 'Basic Science', 'Social Studies', 'Civic Education', 'Computer Studies', 'Creative Arts', 'Verbal Reasoning']],
        [7, 8, ['English Language', 'Basic Science', 'Social Studies', 'Civic Education', 'Computer Studies', 'Creative Arts', 'Verbal Reasoning']],
        [10, 9, ['Civic Education', 'Business Studies', 'Computer Studies', 'Agricultural Science']], [10, 11, ['English Studies', 'Basic Science', 'Basic Technology', 'Social Studies', 'Civic Education', 'Business Studies', 'Computer Studies', 'Agricultural Science']],
        [13, 14, ['English Language']]] as [$from, $to, $names]) {
        foreach ($names as $n) {
            $schemes[$to][$n] = $schemes[$from][$n];
        }
    }
    $rows = [];
    $written = ((int) substr($d->session, 0, 4)) . '-08-';
    foreach ($schemes as $class => &$list) {
        foreach ($list as $name => &$byTerm) {
            $s = $subject[$class][$name];
            $office = $d->chance(20);
            foreach ($byTerm as $t => &$weeks) {
                $weeks += [7 => ['Mid-term test and break', 'Test on weeks 1 to 6; corrections; mid-term break'], 12 => ['Revision', 'Main topics of the term; past questions; questions from the class'],
                    13 => ['Revision and examination', 'Short revision before each paper; examination'], 14 => ['Examination and closing', 'Examination; corrections; report cards; closing']];
                ksort($weeks);
                $when = $written . sprintf('%02d %02d:%02d:00', mt_rand(18, 31), mt_rand(9, 16), mt_rand(0, 59));
                foreach ($weeks as $w => [$topic, $details]) {
                    $rows[] = ['class_id' => $class, 'subject_id' => $s['id'], 'term' => $t, 'week' => $w, 'topic' => $topic, 'details' => $details === '' ? null : ucfirst($details),
                        'updated_by' => $office ? $d->demoAdmin : $s['teacher_id'], 'updated_by_type' => $office ? 'admin' : 'staff', 'updated_at' => min($when, $now)];
                }
            }
            unset($weeks);
        }
        unset($byTerm);
    }
    unset($list);
    $d->insert('scheme_of_work', $rows);

    // ---- Lesson notes: twelve written out in full, the others built from the scheme ----
    $sections = ['objectives', 'materials', 'previous_knowledge', 'introduction', 'presentation', 'evaluation', 'conclusion', 'assignment'];
    $full = [];
    foreach ($blocks($text('notes')) as [[$class, $name, $t, $topic, $sub, $time], $body]) {
        $n = ['topic' => $topic, 'subtopic' => $sub, 'duration' => $time];
        foreach (preg_split('/^\[(\w+)\]\n/m', $body, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $i => $part) {
            if ($i % 2) {
                $n[$key] = trim($part);
            } else {
                $key = $part;
            }
        }
        $full[$class][$name][$t][$topic] = $n;
    }
    $numbered = static fn(array $a): string => implode("\n", array_map(static fn($i, $l) => ($i + 1) . '. ' . $l, array_keys(array_values($a)), array_values($a)));
    $kindOf = static function (string $subject, int $level): string {
        if ($level < 2) {
            return 'nursery';
        }
        if ($subject === 'Mathematics') {
            return 'maths';
        }
        if (strncmp($subject, 'English', 7) === 0 || $subject === 'Verbal Reasoning') {
            return 'language';
        }
        return in_array($subject, ['Basic Science', 'Basic Technology', 'Biology', 'Chemistry', 'Physics', 'Computer Studies', 'Agricultural Science', 'Creative Arts'], true) ? 'practical' : 'social';
    };
    $make = static function (string $subject, int $level, string $topic, string $details, ?string $before) use ($d, $numbered, $kindOf): array {
        $parts = array_map('trim', explode(';', $details));
        $who = $level < 8 ? 'pupils' : 'students';
        $Who = ucfirst($who);
        $kind = $kindOf($subject, $level);
        $lead = "By the end of the lesson, $who should be able to:\n";
        $n = ['topic' => $topic, 'subtopic' => mb_substr(ucfirst(implode(', ', $parts)), 0, 255), 'duration' => $level < 2 ? '25 minutes' : ($level < 8 ? '35 minutes' : '40 minutes'),
            'previous_knowledge' => $before ? "In the last lesson $who learnt about: $before." : "$Who have met simple examples of this topic at home and in the class below."];
        $steps = $asks = [];
        switch ($kind) {
            case 'nursery':
                $n['objectives'] = $lead . $numbered(["join in the class activity on: $topic", 'answer when called by name', 'finish the page in the activity book']);
                $n['materials'] = 'Flash cards, bottle tops for counting, crayons, picture charts, activity book.';
                $n['introduction'] = 'The class sings a welcome song. The teacher shows a picture card and asks what the children can see.';
                foreach ($parts as $p) {
                    $steps[] = $d->pick(["$p. The teacher shows it first, then the class does it together, then each table alone.", "$p. The children try it with the cards on the mat and clap for one another."]);
                }
                $steps[] = 'The children complete one page in the activity book. The teacher holds the hand of any child who needs help.';
                $asks = ['Show me the right card.', 'Say it with me, then say it alone.', 'Which one is different?'];
                $n['conclusion'] = 'The class repeats the main point together. The teacher gives each child a star.';
                $n['assignment'] = 'Show a grown-up at home what we did today.';
                break;
            case 'maths':
                $n['objectives'] = $lead . $numbered(array_merge(array_map(static fn($p) => "work out questions on: $p", $parts), ['explain each step of the working']));
                $n['materials'] = $d->pick(['Mathematics textbook, chart of worked examples, coloured chalk, graph board.', 'Counters, number cards, ruler, mathematics textbook.', 'Mathematical set, chart of worked examples, textbook, plain paper.']);
                $n['introduction'] = $d->pick(["Five quick mental sums on the last lesson, answered on small boards. The teacher then writes today's topic and one everyday problem that needs it.", "The teacher puts a short problem on the board. $Who talk about it in pairs for two minutes before the lesson starts."]);
                foreach ($parts as $p) {
                    $steps[] = $d->pick([ucfirst($p) . ". The teacher works two examples on the board and asks why each step is taken. $Who copy the second one.", ucfirst($p) . ". One example is worked by the teacher and one by the class together. A volunteer explains the last step."]);
                }
                $steps[] = "$Who try three questions in pairs. Quick finishers make up a question for the next pair.";
                $steps[] = 'The answers are checked together and common mistakes are put right on the board.';
                foreach ($parts as $p) {
                    $asks[] = 'Solve one question on: ' . $p . '.';
                }
                $asks[] = 'Find and correct the mistake in the working on the board.';
                $n['conclusion'] = 'The class states the rule in its own words. The teacher reminds everyone to show all working and to check the answer.';
                $n['assignment'] = 'Textbook exercise on ' . lcfirst($topic) . ', first five questions. Show all working.';
                break;
            case 'language':
                $n['objectives'] = $lead . $numbered(array_merge(array_map(static fn($p) => "give correct examples of: $p", $parts), ['use what they have learnt in sentences of their own']));
                $n['materials'] = $d->pick(['English textbook, word cards, sentence strips, a short passage on cardboard.', 'Class reader, dictionary, flash cards, chart.']);
                $n['introduction'] = $d->pick(['The teacher reads a short text aloud. The class says what it noticed about the words.', "A quick game: $who stand up when they hear a right example and sit down when they hear a wrong one."]);
                foreach ($parts as $p) {
                    $steps[] = $d->pick([ucfirst($p) . ". The teacher gives three examples and $who add two of their own.", ucfirst($p) . ". $Who find examples in the passage and underline them in pairs."]);
                }
                $steps[] = "$Who write five sentences or a short paragraph, then swap books and read each other's work.";
                $asks = array_merge(array_map(static fn($p) => 'Give two examples of: ' . $p . '.', $parts), ['Correct the three sentences on the board.']);
                $n['conclusion'] = 'Three good pieces of work are read out. The teacher corrects spelling and punctuation mistakes seen in the books.';
                $n['assignment'] = 'Write eight sentences or a short paragraph using what we learnt today. Read it aloud to someone at home.';
                break;
            default:
                $n['objectives'] = $lead . $numbered(['explain the topic in their own words, with examples', 'answer questions on ' . implode(', ', $parts),
                    $kind === 'practical' ? 'draw or show what they observed' : 'take part in the class discussion', 'say why the topic matters in daily life']);
                $n['materials'] = $kind === 'practical' ? $d->pick(['Real objects brought from home, a labelled chart, drawing paper, textbook.', 'Samples for each group, chart, notebook for observations, textbook.'])
                    : $d->pick(['Pictures cut from old newspapers, wall chart, map of Nigeria, textbook.', 'Picture cards, a short story, textbook, chart paper and markers.']);
                $n['introduction'] = $kind === 'practical' ? "The teacher shows a real object and asks what it is, where it is found and what it does."
                    : "The teacher tells a short true-to-life story and asks $who what they would have done.";
                foreach ($parts as $p) {
                    $steps[] = $kind === 'practical' ? $d->pick([ucfirst($p) . '. Groups use the chart and samples, talk about what they notice and write it down.', ucfirst($p) . ". The teacher explains it with the chart, then $who make short notes and a sketch."])
                        : $d->pick([ucfirst($p) . ". The class gives examples from its own community and the teacher lists them on the board.", ucfirst($p) . ". Groups discuss it for five minutes and one person reports to the class."]);
                }
                $steps[] = $kind === 'practical' ? "$Who draw or write a short record of the activity." : "$Who write a short summary in their own words.";
                $asks = array_merge(array_map(static fn($p) => 'Write two sentences on: ' . $p . '.', $parts), ['Why is this topic useful to us?']);
                $n['conclusion'] = 'The teacher goes over the main points on the board and answers questions. Notes are copied and signed.';
                $n['assignment'] = $kind === 'practical' ? 'Look for two examples at home. Draw them and write one sentence about each.' : 'Ask a grown-up at home about today\'s topic and write five sentences on what you learnt.';
        }
        $n['presentation'] = implode("\n", array_map(static fn($i, $s) => 'Step ' . ($i + 1) . ': ' . ucfirst($s), array_keys($steps), $steps));
        $n['evaluation'] = $numbered(array_slice(array_values($asks), 0, 5));
        return $n;
    };

    // Two senior teachers and the demo teacher help management to approve notes.
    $seniors = [$d->classes[13]['teacher_id'], $d->classes[4]['teacher_id']];
    $rows = [];
    foreach (array_unique(array_merge([$d->demoStaff], $seniors)) as $i => $id) {
        $rows[] = ['staff_id' => $id, 'added_by' => $d->demoSuper, 'added_at' => $written . sprintf('%02d 10:15:00', 20 + $i)];
    }
    $d->insert('lesson_note_reviewers', $rows);

    $praise = [null, null, null, 'Well planned. Keep it up.', 'Good use of teaching aids.', 'Clear steps and good questions.', 'Approved. Please add one task for quick finishers next time.'];
    $changes = ['Please add worked examples to the presentation, with the answers.', 'The evaluation does not cover the second objective. Add one question for it.',
        'Say what the pupils will do in each step, not only the teacher.', 'Please list the materials you will really use. The projector is not free on that day.'];
    $noteRows = [];
    foreach ($schemes as $class => $list) {
        $level = $d->classes[$class]['level'];
        foreach ($list as $name => $byTerm) {
            $s = $subject[$class][$name];
            $mine = $s['teacher_id'] === $d->demoStaff;
            foreach ($terms as $term) {
                $done = $byTerm[$term['term']];
                $before = null;
                foreach ($done as $w => [$topic, $details]) {
                    $text1 = $full[$class][$name][$term['term']][$topic] ?? null;
                    $last = $before;
                    if ($w === 7) {
                        continue;
                    }
                    $before = $topic;
                    $ago = $term['current'] ? $curWeek - $w : 99;
                    if ($ago < -1 || ($ago === -1 && !($mine && $d->chance(45)) && !$d->chance(8))) {
                        continue;
                    }
                    // The demo teacher's notes go back to the start of the year, everyone else's a few weeks.
                    if (!$text1 && $ago > ($mine ? ($class === 7 ? 9 : 5) : 3)) {
                        continue;
                    }
                    $r = mt_rand(1, 100);
                    if ($ago >= 2) {
                        $status = $r <= 93 || $text1 || $mine ? 'approved' : '';
                    } elseif ($ago === 1) {
                        $status = $r <= 68 ? 'approved' : ($r <= 82 ? 'submitted' : ($r <= 91 ? 'returned' : ($mine ? 'approved' : '')));
                    } elseif ($ago === 0) {
                        $status = $r <= 45 ? 'approved' : ($r <= 66 ? 'submitted' : ($r <= 76 ? 'returned' : ($r <= 89 || $mine ? 'draft' : '')));
                    } else {
                        $status = $r <= 25 ? 'submitted' : 'draft';
                    }
                    if ($status === '') {
                        continue;
                    }
                    $made = min($now, $inWeek($term, max(1, $w - 1), mt_rand(1, 3), sprintf('%02d:%02d', mt_rand(14, 20), mt_rand(0, 59))));
                    $sent = $status === 'draft' ? null : max($made, $inWeek($term, max(1, $w - 1), mt_rand(4, 5), sprintf('%02d:%02d', mt_rand(8, 17), mt_rand(0, 59))));
                    if ($sent > $now) {
                        $sent = min($now, date('Y-m-d H:i:s', strtotime($made) + mt_rand(600, 9000)));
                    }
                    $seen = in_array($status, ['approved', 'returned'], true) ? min($now, max((string) $sent, $inWeek($term, $w, 1, sprintf('%02d:%02d', mt_rand(8, 15), mt_rand(0, 59))))) : null;
                    $by = [null, null, null];
                    if ($seen) {
                        $pool = array_values(array_diff($seniors, [$s['teacher_id']]));
                        $k = mt_rand(1, 10);
                        $by = $k <= 6 || !$pool ? [$d->demoAdmin, 'admin', $staffName($d->demoAdmin)] : ($k === 7 ? [$d->demoSuper, 'super-admin', 'Ade Bankole'] : [$x = $d->pick($pool), 'staff', $staffName($x)]);
                    }
                    $n = $text1 ?? $make($name, $level, $topic, $details, $last);
                    if ($status === 'draft' && !$text1 && $d->chance(60)) { // not finished yet
                        $n['evaluation'] = $n['conclusion'] = $n['assignment'] = null;
                    }
                    $row = ['class_id' => $class, 'subject_id' => $s['id'], 'teacher_id' => $s['teacher_id'], 'session' => $term['session'], 'term' => $term['term'], 'week' => $w,
                        'topic' => $n['topic'], 'subtopic' => $n['subtopic'], 'duration' => $n['duration']];
                    foreach ($sections as $k) {
                        $row[$k] = $n[$k];
                    }
                    $noteRows[] = $row + ['status' => $status, 'submitted_at' => $sent, 'reviewed_by' => $by[0], 'reviewer_type' => $by[1], 'reviewer_name' => $by[2], 'reviewed_at' => $seen,
                        'review_comment' => $status === 'returned' ? $d->pick($changes) : ($status === 'approved' ? $d->pick($praise) : null), 'created_at' => $made, 'updated_at' => $seen ?? $sent ?? $made];
                }
            }
        }
    }
    usort($noteRows, static fn($a, $b) => strcmp($a['created_at'], $b['created_at']));
    $d->insert('lesson_notes', $noteRows);

    // ---- Homework ----
    // Copies in the uploads folder take the place of the originals, so a visitor who deletes one loses it only until the next reset.
    $samples = __DIR__ . '/../../../super-admin/lms/demo-files/';
    $copies = __DIR__ . '/../../../super-admin/lms/uploads/demo-files/';
    if (is_dir($copies) || @mkdir($copies, 0755, true)) {
        foreach (glob($samples . 'demo-*') as $f) {
            if (!is_file($copies . basename($f))) {
                @copy($f, $copies . basename($f));
            }
        }
    }
    $room = [];
    foreach ($d->students as $s) {
        $room[$s['class_id']][] = $s;
    }
    $bank = [];
    foreach ($blocks($text('homework')) as [$h, $body]) {
        $bank[(int) $h[2]][(int) $h[0]][] = ['subject' => $h[1], 'max' => (int) $h[3], 'title' => $h[4], 'file' => $h[5] ?? '', 'work' => $h[6] ?? '', 'text' => $body];
    }
    $good = ['Excellent work.', 'Well done. Neat and correct.', 'Very good. Keep it up.', 'Lovely effort.'];
    $fair = ['Good try. Check question 3 again.', 'Good, but show all your steps.', 'You understand it. Watch your spelling.'];
    $weak = ['Please see me so we can go over it together.', 'Read the notes again and try the first two questions once more.', 'Half done. Finish the rest by Friday.'];
    $words = ['Ready for marking, thank you.', 'Done without help this time.', 'Question 4 took the longest.', 'Please let me know if the photo is not clear.', '', '', ''];
    $homework = $marks = $handed = [];
    $id = 0;
    $list = [];
    foreach ($terms as $term) {
        foreach ($bank[$term['term']] as $class => $items) {
            $many = count($items);
            foreach ($items as $i => $h) {
                if ($term['current']) {
                    // Newest first: due next week, due in two days, just past, then a week apart.
                    $days = $many > 1 ? ($many > 5 ? [6, 2, -1, -4, -8, -13] : [6, 2, -1, -8, -13])[$many - 1 - $i] : [-6, 3, -1, -9][($class + $term['term']) % 4];
                    $due = $weekday($d->today->modify("$days days"));
                    if ($days < 0 && $due >= $today) {
                        $due = $weekday($d->today->modify('-1 day'), '-1 day');
                    }
                } else {
                    $due = $weekday((new DateTimeImmutable($term['start']))->modify('+' . (18 + 12 * $i + $class % 4) . ' days'));
                }
                $set = min((new DateTimeImmutable($due))->modify('-' . mt_rand(5, 7) . ' days'), $d->today->modify('-1 day'));
                $set = $weekday($set, '-1 day') . sprintf(' %02d:%02d:00', mt_rand(13, 16), mt_rand(0, 59));
                $list[] = $h + ['class' => $class, 'due' => $due, 'set' => $set, 'term' => $term, 'many' => $many];
            }
        }
    }
    usort($list, static fn($a, $b) => strcmp($a['set'], $b['set']));
    foreach ($list as $h) {
        $s = $subject[$h['class']][$h['subject']];
        $id++;
        $mine = $s['teacher_id'] === $d->demoStaff;
        $homework[] = ['id' => $id, 'title' => $h['title'], 'description' => $h['text'], 'class_id' => $h['class'], 'subject_id' => $s['id'], 'teacher_id' => $s['teacher_id'], 'due_date' => $h['due'],
            'file_path' => $h['file'] === '' ? null : 'demo-files/' . $h['file'], 'attachment_name' => $h['file'] === '' ? null : substr($h['file'], 5), 'created_at' => $h['set'], 'updated_at' => $h['set'], 'date_created' => $h['set'],
            'max_score' => $h['max'], 'session' => $h['term']['session'], 'term' => $h['term']['term'], 'ca_assessment_id' => null, 'notified_at' => $d->chance(75) ? substr($h['set'], 0, 17) . '30' : null];
        $age = (int) (new DateTimeImmutable($h['due']))->diff($d->today)->format('%r%a');
        // In homework.txt: a .txt file is an answer the demo student typed in the student portal, "-" is work the demo student has not handed in yet.
        $typed = substr($h['work'], -4) === '.txt';
        if ($age <= 0) {
            foreach ($typed ? $room[$h['class']] : [] as $kid) {
                if ($kid['parent_id'] === $d->demoParent) {
                    $handed[] = ['assignment_id' => $id, 'student_id' => $kid['id'], 'parent_id' => null, 'file_path' => 'demo-files/' . $h['work'], 'file_name' => 'Typed answer.txt',
                        'note' => null, 'submitted_at' => $d->moment('-1 day', '18:' . mt_rand(10, 50))];
                    $marks[] = ['assignment_id' => $id, 'student_id' => $kid['id'], 'status' => 'done', 'score' => null, 'comment' => null, 'marked_by' => null, 'marked_at' => null];
                }
            }
            continue;
        }
        // Just past: the Primary 5 work waits for a mark, half of the JSS 2 work is marked. Older work is marked.
        $fresh = $age <= 5 && $h['many'] > 1;
        foreach ($room[$h['class']] as $n => $kid) {
            $ours = $kid['parent_id'] === $d->demoParent;
            if ($ours && $h['work'] === '-' && $h['term']['current']) {
                continue;
            }
            $scored = !$fresh || ($h['class'] !== 7 && ($ours || $n % 2 === 0));
            $r = mt_rand(1, 100);
            $status = $ours || $r <= 84 ? 'done' : ($r <= 92 ? 'late' : ($r <= 97 ? 'missing' : 'excused'));
            $online = strlen($h['work']) > 1 && in_array($status, ['done', 'late'], true) && ($ours || (!$typed && $d->chance(55)));
            $dueAt = new DateTimeImmutable($h['due'] . sprintf(' %02d:%02d:%02d', mt_rand(16, 21), mt_rand(0, 59), mt_rand(0, 59)));
            if ($online) {
                $at = $status === 'late' ? $dueAt->modify('+1 day') : $dueAt->modify('-' . mt_rand(0, 2) . ' days');
                $handed[] = ['assignment_id' => $id, 'student_id' => $kid['id'], 'parent_id' => $typed ? null : $kid['parent_id'], 'file_path' => 'demo-files/' . $h['work'],
                    'file_name' => $typed ? 'Typed answer.txt' : strtolower($kid['firstName']) . '-' . substr($h['work'], 5), 'note' => $typed ? null : ($ours ? 'Ready for marking, thank you.' : ($d->pick(array_merge($words, [''])) ?: null)),
                    'submitted_at' => min($at->format('Y-m-d H:i:s'), $now)];
            }
            if (!$scored && !$online) {
                continue;
            }
            $score = null;
            $comment = null;
            if ($scored && in_array($status, ['done', 'late'], true)) {
                $share = max(0.3, min(1, $kid['ability'] + $d->between(-0.14, 0.18)));
                $score = round($share * $h['max'] * 2) / 2;
                $share = $score / $h['max'];
                $comment = $ours || $d->chance(45) ? $d->pick($share >= 0.8 ? $good : ($share >= 0.55 ? $fair : $weak)) : null;
            } elseif ($scored) {
                $comment = $status === 'missing' ? 'Please hand it in this week.' : 'Was away from school.';
            }
            $markedAt = $scored ? min($now, max($dueAt->modify('+' . mt_rand(1, 3) . ' days')->setTime(mt_rand(9, 16), mt_rand(0, 59))->format('Y-m-d H:i:s'), $h['due'] . ' 23:00:00')) : null;
            $marks[] = ['assignment_id' => $id, 'student_id' => $kid['id'], 'status' => $status, 'score' => $score, 'comment' => $comment,
                'marked_by' => $scored ? $s['teacher_id'] : null, 'marked_at' => $markedAt];
        }
    }
    $d->insert('assignments', $homework);
    $d->insert('assignment_scores', $marks);
    $d->insert('assignment_submissions', $handed);

    // ---- Learning materials: [title, file or '', class, subject, who sees it, term, week, topic, description, uploader (null = office), note text] ----
    $materials = [
        ['Fractions worksheet', 'demo-p5-fractions-worksheet.pdf', 7, 'Mathematics', 'parents', 1, 9, 'Addition and subtraction of fractions', 'Five questions with space for working.', 1],
        ['Percentages worksheet', 'demo-p5-percentages-worksheet.pdf', 7, 'Mathematics', 'parents', 2, 2, 'Percentages of quantities', 'Five questions with space for working.', 1],
        ['Average speed worksheet', 'demo-p5-speed-worksheet.pdf', 7, 'Mathematics', 'parents', 3, 2, 'Average speed', 'Five questions with space for working.', 1],
        ['Fraction wall', 'demo-fraction-wall.png', 7, 'Mathematics', 'parents', 1, 8, 'Fractions', 'Print it in colour and keep it near the study table.', 1],
        ['The Honest Taxi Driver', 'demo-p5-reading-passage.pdf', 7, 'English Language', 'parents', 1, 2, 'Reading at home', 'A short story with new words and five questions.', 1],
        ['Sol-fa scale: d r m f s l t d', 'demo-solfa-scale.wav', 7, 'Creative Arts', 'parents', null, null, 'Tonic sol-fa', 'Play it and sing along.', 1],
        ['Algebra revision sheet', 'demo-jss2-algebra-notes.pdf', 10, 'Mathematics', 'parents', 2, 1, 'Algebraic expressions', 'Rules, short examples and practice with answers.', 1],
        ['Fraction wall for the study table', 'demo-fraction-wall.png', 10, 'Mathematics', 'parents', 1, 3, 'Fractions', 'See at a glance which fractions are equal.', 1],
        ['Angles in a triangle', 'demo-angles.png', 10, 'Mathematics', 'parents', 3, 3, 'Angles', 'Find angle x: the three angles add up to 180 degrees.', 1],
        ['Number practice at home', 'demo-p1-number-practice.pdf', 3, 'Mathematics', 'parents', null, null, 'Number practice', 'Ten minutes a day is enough.', 1],
        ['The hundred square', 'demo-hundred-square.png', 3, 'Mathematics', 'parents', 1, 2, 'Counting and writing 51 to 100', 'For counting on and back, and finding patterns.', 1],
        ['The cell: summary notes', 'demo-ss1-cell-notes.pdf', 12, 'Biology', 'parents', 1, 5, 'The cell', 'Read before the practical lesson.', 1],
        ['Practice questions for final year', 'demo-ss3-maths-practice.pdf', 14, 'Mathematics', 'parents', null, null, 'Revision', 'Ten questions with answers.', 1],
        ['Writing a good lesson note', 'demo-lesson-note-guide.pdf', null, null, 'teachers', null, null, 'Lesson planning', 'A one page guide for all teachers.', null],
        ['Classroom visit form', 'demo-classroom-visit-form.pdf', null, null, 'management', null, null, 'Supervision', 'Print one for each visit.', null],
        ['How to help with reading at home', '', 3, 'English Language', 'parents', null, null, 'Reading at home', null, 1,
            '<p>Ten minutes of reading every day does more than one hour on Saturday.</p><ul><li>Sit side by side so you can both see the page.</li><li>Let your child point to each word.</li><li>If a word is hard, say the first sound and wait.</li><li>Talk about the pictures. Ask: "What do you think will happen next?"</li><li>Praise the effort, not only the right answers.</li></ul><p>Any language you speak at home is good for telling stories.</p>'],
        ['Words to know: fractions', '', 7, 'Mathematics', 'parents', 1, 8, 'Fractions', null, 1,
            '<table><tr><th>Word</th><th>Meaning</th></tr><tr><td>Numerator</td><td>The top number. How many parts we have.</td></tr><tr><td>Denominator</td><td>The bottom number. How many equal parts make a whole.</td></tr><tr><td>Improper fraction</td><td>The top number is bigger than the bottom one, such as 7/4.</td></tr><tr><td>Mixed number</td><td>A whole number and a fraction, such as 1 3/4.</td></tr><tr><td>LCM</td><td>The smallest number that two numbers divide into. We need it to add unlike fractions.</td></tr></table>'],
        ['How to plan a story', '', 10, 'English Studies', 'parents', 1, 4, 'Essay writing', null, 1,
            '<ol><li><strong>Beginning:</strong> who is in the story, where are they and when?</li><li><strong>Middle:</strong> what goes wrong? What do they try first?</li><li><strong>End:</strong> how is it solved, and what did they learn?</li></ol><p>Write one line for each part before you start. Read the story aloud when you finish: your ear finds mistakes that your eye misses.</p>'],
        ['Living and non-living things: summary', '', 10, 'Basic Science', 'parents', 1, 2, 'Living things', null, 1,
            '<p>All living things do these seven things:</p><ul><li><strong>M</strong>ovement</li><li><strong>R</strong>espiration: they get energy from food</li><li><strong>S</strong>ensitivity: they notice light, sound or touch</li><li><strong>G</strong>rowth</li><li><strong>R</strong>eproduction: they make young ones</li><li><strong>E</strong>xcretion: they get rid of waste</li><li><strong>N</strong>utrition: they feed</li></ul><p>The first letters spell MRS GREN. A car moves and uses fuel. Which of the seven can it not do?</p>'],
        ['Words to know in Business Studies', '', 10, 'Business Studies', 'parents', 1, 6, 'Trade', null, 1,
            '<table><tr><th>Word</th><th>Meaning</th></tr><tr><td>Producer</td><td>Grows or makes the goods.</td></tr><tr><td>Wholesaler</td><td>Buys in large amounts and sells to shops.</td></tr><tr><td>Retailer</td><td>Sells to people in small amounts.</td></tr><tr><td>Consumer</td><td>Uses the goods.</td></tr></table>'],
        ['Study plan for JSS 2', '', 10, null, 'parents', null, null, 'Study skills', null, null,
            '<h3>One week at a glance</h3><ul><li><strong>Monday and Thursday:</strong> Mathematics and Basic Science, 30 minutes each.</li><li><strong>Tuesday:</strong> English Studies and Social Studies.</li><li><strong>Wednesday:</strong> Business Studies and Basic Technology.</li><li><strong>Friday:</strong> finish homework, pack the bag, rest.</li></ul><p>Take a five minute break after every 25 minutes. Sleep for at least nine hours.</p>'],
        ['Ideas for the first ten minutes of a lesson', '', null, null, 'teachers', null, null, 'Teaching ideas', null, 1,
            '<ol><li><strong>Quick five:</strong> five questions on the last lesson, answered on small boards.</li><li><strong>Odd one out:</strong> four words or numbers on the board. Pupils say which does not belong and why.</li><li><strong>Exit slips back:</strong> read out two good answers from yesterday and one common mistake.</li><li><strong>Picture talk:</strong> show a picture linked to the topic and take three questions from the class.</li></ol>'],
        ['My plan for quick finishers', '', 7, 'Mathematics', 'management', null, null, 'Planning', null, 1,
            '<p>Three cards on the side table each week:</p><ul><li>Green: one more question like the ones in class.</li><li>Yellow: a word problem with two steps.</li><li>Red: write your own question for a friend, with the answer.</li></ul>'],
        ['E-learning guide for management', '', null, null, 'management', null, null, 'Using Rinda', null, null,
            '<p>Check these once a week:</p><ol><li>Lesson notes waiting for approval.</li><li>Subjects with no note for the week.</li><li>Homework set for each class, so that no class has too much or none.</li><li>New materials and who can see them.</li></ol>'],
    ];
    $kinds = ['pdf' => 'document', 'png' => 'image', 'wav' => 'audio'];
    $rows = [];
    foreach ($materials as $i => $m) {
        [$title, $file, $class, $name, $who, $t, $w, $topic, $about, $teacher] = $m;
        $when = $d->moment($weekday($d->today->modify('-' . (4 + $i * 5) . ' days'), '-1 day'), sprintf('%02d:%02d', mt_rand(9, 16), mt_rand(0, 59)));
        if ($t) { // added while the topic was taught
            foreach ($d->terms as $x) {
                $at = $x['term'] === $t ? $inWeek($x, $w, mt_rand(1, 4), sprintf('%02d:%02d', mt_rand(9, 16), mt_rand(0, 59))) : $now;
                $when = $at < $now ? $at : $when;
            }
        }
        $by = $teacher === null ? $d->demoSuper : ($name === null ? $d->demoStaff : $subject[$class][$name]['teacher_id']);
        $rows[] = ['title' => $title, 'file_name' => $file === '' ? $title : substr($file, 5), 'file_path' => $file === '' ? '' : 'demo-files/' . $file, 'type' => $file === '' ? 'note' : $kinds[substr($file, -3)],
            'size' => $file === '' ? null : (int) @filesize($samples . $file), 'folder' => null, 'uploaded_by' => $by, 'permission' => $who === 'management' ? 'private' : 'public', 'uploaded_at' => $when,
            'class' => $class ? $d->classes[$class]['class'] : null, 'subject' => $name, 'for_teachers' => $who === 'management' ? 0 : 1, 'for_parents' => $who === 'parents' ? 1 : 0, 'for_students' => $who === 'parents' ? 1 : 0,
            'audience' => $who, 'uploader_type' => $teacher === null ? 'super-admin' : 'staff', 'description' => $about, 'content' => $m[10] ?? null, 'topic' => $topic, 'term' => $t, 'week' => $w];
    }
    usort($rows, static fn($a, $b) => strcmp($a['uploaded_at'], $b['uploaded_at']));
    $d->insert('files', $rows);
};
