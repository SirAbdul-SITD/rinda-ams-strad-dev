<?php
// Class pages (Settings > Classroom), with everything switched on: announcements of the last weeks, some comments, and who has looked.
declare(strict_types=1);

require_once __DIR__ . '/../../classroom.php';

return static function (DemoBuilder $d): void {
    $d->insert('app_settings', array_map(static fn($k, $v) => ['name' => $k, 'value' => $v], ['cr_on', 'cr_classes', 'cr_ask', 'cr_parents', 'cr_comments', 'cr_tables'], ['1', 'all', '1', '1', '1', CR_VERSION]));
    $now = $d->now->getTimestamp();
    $cur = $d->current();
    $kids = [];
    foreach ($d->students as $s) {
        $kids[$s['class_id']][] = $s;
    }
    // [days ago, time, words, comments of students, answer of the teacher]
    $say = [
        'Mathematics' => [[0, '08:05', "Good morning class. Please bring your mathematical set tomorrow. We will draw angles.", ['Ma, can we share one set?', 'I will bring mine.'], 'Yes, two people can share one.'],
            [6, '13:40', "Well done on last week's test. We go over question 4 together on Monday, because most of us missed it.", ['Thank you ma.'], ''],
            [13, '09:15', "The notes on simple interest are in Classwork. Read them before the next lesson.", [], '']],
        'English Language' => [[1, '12:20', "Our debate is on Friday: \"Homework should be done in school\". Choose your side and write down three points.", ['Can I speak first?'], 'Yes. Come and see me at break.'],
            [8, '10:05', "Please finish chapter 5 of the reader before our next lesson.", [], '']],
        'Basic Science' => [[2, '11:30', "Bring one leaf from home for the practical tomorrow. Any plant will do.", ['Can it be a dry leaf?'], 'A fresh one is better.']],
    ];
    $posts = $comments = $visits = [];
    foreach ($d->subjects as $s) {
        $class = (int) $s['class_id'];
        if (empty($kids[$class]) || empty($d->staff[$s['teacher_id']])) {
            continue;
        }
        $t = $d->staff[$s['teacher_id']];
        $name = trim($t['first_name'] . ' ' . $t['last_name']);
        foreach ($say[$s['subject']] ?? [] as [$days, $time, $words, $under, $answer]) {
            $at = $d->today->modify("-$days days $time")->getTimestamp();
            if ($at > $now) {
                $at -= 86400;
            }
            if ($t['gender'] === 'Male') {
                $under = str_replace([' ma.', 'Ma,'], [' sir.', 'Sir,'], $under);
            }
            $id = count($posts) + 1;
            $posts[] = ['id' => $id, 'subject_id' => (int) $s['id'], 'class_id' => $class, 'staff_id' => (int) $s['teacher_id'], 'author' => $name, 'body' => $words, 'session' => $cur['session'], 'term' => $cur['term'], 'created_at' => date('Y-m-d H:i:s', $at)];
            $add = static function (array $who, string $body, int $after) use (&$comments, $id, $at, $now): void {
                $comments[] = $who + ['post_id' => $id, 'student_id' => null, 'staff_id' => null, 'body' => $body, 'created_at' => date('Y-m-d H:i:s', min($now, $at + $after * 60))];
            };
            foreach ($under as $i => $body) {
                $k = $kids[$class][($i + 2) % count($kids[$class])];
                $add(['student_id' => (int) $k['id'], 'author' => cr_short_name($k)], $body, 12 + 9 * $i);
            }
            if ($answer !== '' && $under) {
                $add(['staff_id' => (int) $s['teacher_id'], 'author' => $name], $answer, 40);
            }
        }
        foreach (isset($say[$s['subject']]) ? $kids[$class] : [] as $k) {
            if ($d->chance(80) && !in_array((int) $k['id'], $d->parents[$d->demoParent]['children'], true)) { // visitors sign in as these: everything is new to them
                $visits[] = ['student_id' => (int) $k['id'], 'subject_id' => (int) $s['id'], 'seen_at' => date('Y-m-d H:i:s', $now - mt_rand(0, 3 * 86400))];
            }
        }
    }
    $comments = array_map(static function (array $c): array {
        ksort($c);
        return $c;
    }, $comments);
    $d->insert('class_posts', $posts);
    $d->insert('class_comments', $comments);
    $d->insert('class_visits', $visits);
};
