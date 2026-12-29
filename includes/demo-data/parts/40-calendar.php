<?php
// The school day: pupil attendance, class timetables, the academic calendar and the notice board.
declare(strict_types=1);

return static function (DemoBuilder $d): void {
    $today = $d->today->format('Y-m-d');
    $cur = $d->current();
    $add = static fn(string $day, int $n): string => (new DateTimeImmutable($day))->modify("$n days")->format('Y-m-d');
    /** The first school day on or after $day. */
    $school = static function (string $day) use ($d, $add): string {
        while (!$d->schoolDays($day, $day)) {
            $day = $add($day, 1);
        }
        return $day;
    };
    $workday = static fn(string $day): string => $add($day, min(0, 5 - (int) (new DateTimeImmutable($day))->format('N')));
    /** A date and time, never later than now. */
    $stamp = static function (string $day, string $time) use ($d): string {
        return min("$day $time", $d->now->modify('-' . mt_rand(5, 40) . ' minutes')->format('Y-m-d H:i:s'));
    };

    // ---- Pupil attendance. Each pupil has a chance of falling ill; an illness lasts one to four days ----
    $risk = [];
    foreach ($d->students as $s) {
        $risk[$s['id']] = $d->pick([14, 18, 22, 28, 34, 60]); // per 1000 days
    }
    $register = static function (array $term, array $pupils, array $notYet = []) use ($d, $today, $stamp, $risk): array {
        $by = [];
        foreach ($pupils as $p) {
            if ($class = $d->classIn($p, $term['session'])) {
                $by[$class][] = $p['id'];
            }
        }
        ksort($by);
        $ill = $rows = [];
        foreach ($d->schoolDays($term['start'], min($today, $term['end'])) as $day) {
            foreach ($by as $class => $ids) {
                if ($day === $today && in_array($class, $notYet, true)) {
                    continue;
                }
                $at = $stamp($day, sprintf('08:%02d:%02d', mt_rand(5, 25), mt_rand(0, 59)));
                foreach ($ids as $id) {
                    if (empty($ill[$id]) && mt_rand(1, 1000) <= $risk[$id]) {
                        $ill[$id] = $d->pick([1, 1, 2, 2, 3, 4]);
                    }
                    $away = !empty($ill[$id]);
                    if ($away) {
                        $ill[$id]--;
                    }
                    $rows[] = ['student_id' => $id, 'class_id' => $class, 'date' => $day, 'status' => $away ? 'Absent' : 'Present',
                        'marked_by' => $d->classes[$class]['teacher_id'], 'created_at' => $at];
                }
            }
        }
        return $rows;
    };
    // This term for everyone. Earlier terms for the demo parent's classes as far as there is room, then only for the children themselves.
    $sets = [$register($cur, $d->students, [13])]; // SS 2 is still to be marked today
    foreach ($sets[0] as $r) {
        if ($r['date'] === $today && $r['status'] === 'Absent') {
            $d->students[$r['student_id']]['away'] = true; // for the messages of today
        }
    }
    $count = count($sets[0]);
    $focus = array_map(static fn($id) => $d->students[$id]['class_id'], $d->parents[$d->demoParent]['children']);
    foreach (array_reverse(array_slice($d->terms, 0, -1)) as $t) {
        $sets[] = $one = $register($t, array_filter($d->students, static fn($s) => $count < 18000 ? in_array($s['class_id'], $focus, true) : $s['parent_id'] === $d->demoParent));
        $count += count($one);
    }
    $d->insert('attendance', array_merge(...array_reverse($sets)));
    // Some came late or were excused. Chosen by a sum of the pupil and the day, so that everything after this stays as it was.
    $notes = [];
    foreach (array_merge(...$sets) as $r) {
        $n = crc32($r['student_id'] . ' ' . $r['date']) % 100;
        if ($r['status'] === 'Absent' ? $n < 45 : $n < 3) {
            $late = $r['status'] === 'Present';
            $notes[] = ['student_id' => $r['student_id'], 'class_id' => $r['class_id'], 'date' => $r['date'], 'kind' => $late ? 'late' : 'excused',
                'reason' => ($late ? ['Traffic', 'Heavy rain', ''] : ['Sick', 'Hospital visit', 'Family event', 'Travelled'])[$n % ($late ? 3 : 4)], 'marked_by' => $r['marked_by'], 'created_at' => $r['created_at']];
        }
    }
    $d->insert('attendance_notes', $notes);
    foreach (array_merge(...$sets) as $r) { // for their badges (80-student-portal.php)
        if ($d->students[$r['student_id']]['parent_id'] === $d->demoParent) {
            $d->students[$r['student_id']]['days'][$r['date']] = $r['status'] === 'Present';
        }
    }

    // Report cards count the same days: up to today for this term. A term kept open longer counts as 13 weeks.
    $soFar = count($d->schoolDays($cur['start'], min($today, $add($cur['start'], 88))));
    $d->update('general_settings', ['days_opened' => $soFar], ['id' => 1]);
    foreach (array_merge([$cur], array_reverse(array_slice($d->terms, 0, -1))) as $i => $t) {
        $opened = $t['current'] ? $soFar : count($d->schoolDays($t['start'], $t['end']));
        $d->update('academic_terms', ['days_opened' => $opened, 'days_closed' => 0], ['session' => $t['session'], 'term_id' => $t['term']]);
        $here = $gone = [];
        foreach ($sets[$i] as $r) {
            $kid = $r['student_id'];
            $here[$kid] = ($here[$kid] ?? 0) + ($r['status'] === 'Present' ? 1 : 0);
            $gone[$kid] = ($gone[$kid] ?? 0) + ($r['status'] === 'Present' ? 0 : 1);
        }
        foreach ($here as $kid => $days) {
            $days = $days + $gone[$kid] <= $opened ? $days : max(1, $opened - $gone[$kid]);
            $d->update('result_info', ['days_present' => (string) $days], ['student_id' => $kid, 'session' => $t['session'], 'term' => (string) $t['term']]);
        }
    }

    // ---- Timetable ----
    $periods = $lessons = [];
    foreach ([['Assembly', '07:45', '08:00'], ['Period 1', '08:00', '08:45'], ['Period 2', '08:45', '09:30'], ['Period 3', '09:30', '10:15'], ['Break', '10:15', '10:45'],
        ['Period 4', '10:45', '11:30'], ['Period 5', '11:30', '12:15'], ['Lunch', '12:15', '13:00'], ['Period 6', '13:00', '13:45'], ['Period 7', '13:45', '14:30']] as $i => [$label, $from, $to]) {
        $break = strncmp($label, 'Period', 6) !== 0;
        $periods[] = ['id' => $i + 1, 'label' => $label, 'start_time' => $from . ':00', 'end_time' => $to . ':00', 'is_break' => (int) $break, 'created_at' => $d->terms[0]['start'] . ' 09:00:00'];
        if (!$break) {
            $lessons[] = $i + 1;
        }
    }
    $d->insert('timetable_periods', $periods);

    $job = static fn(string $j) => array_key_first(array_filter($d->staff, static fn($s) => $s['job'] === $j));
    $load = array_fill_keys(array_keys(array_filter($d->staff, static fn($s) => (int) $s['designation_id'] === 3)), 0);
    foreach ($d->subjects as $s) {
        if (isset($load[$s['teacher_id']])) {
            $load[$s['teacher_id']]++;
        }
    }
    asort($load);
    [$pe, $music] = array_keys($load);
    $ict = 0;
    foreach ($d->subjects as $s) {
        if ($s['class_id'] === 7 && $s['subject'] === 'Computer Studies') {
            $ict = $s['teacher_id'];
        }
    }
    $week = [
        1 => [5, 5, 5, 5, 5, 5], // lessons a week, in the order of the class's subjects
        2 => [6, 6, 4, 3, 3, 2, 3, 3],
        4 => [5, 3, 4, 4, 3, 3, 3, 3, 3],
        5 => [5, 3, 4, 4, 4, 3, 3, 2, 3],
    ];
    $extra = [
        1 => [['Outdoor Play', $pe], ['Music', $music], ['Story Time', 'lead'], ['Show and Tell', 'lead']],
        2 => [['Physical Education', $pe], ['Music', $music], ['Library', $job('librarian')], ['Reading Time', 'lead']],
        4 => [['Physical Education', $pe], ['Library', $job('librarian')], ['Moral Instruction', $d->demoAdmin]],
        5 => [['Physical Education', $pe], ['Library', $job('librarian')], ['Moral Instruction', $d->demoAdmin]],
    ];
    $todo = $total = [];
    foreach ($d->classes as $c) {
        foreach ($c['subjects'] as $i => $sid) {
            $who = $d->subjects[$sid]['teacher_id'];
            if ($who === $d->demoStaff && $c['teacher_id'] === $who && $i > 1) {
                $who = $ict; // she also has secondary Mathematics, so a colleague helps out in her class
            }
            for ($n = 0; $n < $week[$c['section_id']][$i]; $n++) {
                $todo[] = [$c['id'], $sid, $who, null];
            }
        }
        foreach ($extra[$c['section_id']] as [$note, $who]) {
            $todo[] = [$c['id'], null, $who === 'lead' ? $c['teacher_id'] : $who, $note];
        }
    }
    foreach ($todo as [, , $who]) {
        $total[$who] = ($total[$who] ?? 0) + 1;
    }
    // Hardest first: the demo teacher, the rest of her class, then the busiest teachers.
    $rank = static fn(array $l) => [$l[2] === $d->demoStaff ? 0 : ($d->classes[$l[0]]['teacher_id'] === $d->demoStaff ? 1 : 2), -$total[$l[2]], $l[2], $l[0], $l[1]];
    usort($todo, static fn($a, $b) => $rank($a) <=> $rank($b));
    $last = end($lessons);
    $grid = $busy = $sameDay = [];
    foreach ($d->classes as $c) {
        $grid[$c['id']][5][$last] = [$c['id'], null, null, $c['section_id'] === 1 ? 'Free Play' : 'Clubs and Societies'];
    }
    $put = static function (array $l, int $day, int $p, bool $on) use (&$grid, &$busy, &$sameDay): void {
        [$class, $sid, $who, $note] = $l;
        $key = $sid ?? $note;
        $sameDay[$class][$day][$key] = ($sameDay[$class][$day][$key] ?? 0) + ($on ? 1 : -1);
        if ($on) {
            $grid[$class][$day][$p] = $l;
            $busy[$who][$day][$p] = true;
        } else {
            unset($grid[$class][$day][$p], $busy[$who][$day][$p]);
        }
    };
    /** Gives a lesson the best free slot, moving up to $moves other lessons of the class out of the way when there is none. */
    $place = static function (array $l, int $moves) use (&$place, &$grid, &$busy, &$sameDay, $put, $lessons): bool {
        [$class, $sid, $who, $note] = $l;
        $best = null;
        $taken = [];
        foreach (range(1, 5) as $day) {
            foreach ($lessons as $p) {
                if (isset($busy[$who][$day][$p])) {
                    continue;
                }
                if (!isset($grid[$class][$day][$p])) {
                    $score = 100 * ($sameDay[$class][$day][$sid ?? $note] ?? 0) + mt_rand(0, 60);
                    if (!$best || $score < $best[0]) {
                        $best = [$score, $day, $p];
                    }
                } elseif ($grid[$class][$day][$p][2]) {
                    $taken[] = [$day, $p];
                }
            }
        }
        if ($best) {
            $put($l, $best[1], $best[2], true);
            return true;
        }
        foreach ($moves ? $taken : [] as [$day, $p]) {
            $other = $grid[$class][$day][$p];
            $put($other, $day, $p, false);
            $put($l, $day, $p, true);
            if ($place($other, $moves - 1)) {
                return true;
            }
            $put($l, $day, $p, false);
            $put($other, $day, $p, true);
        }
        return false;
    };
    foreach ($todo as $l) {
        $place($l, 3);
    }
    $rows = [];
    foreach ($grid as $class => $days) {
        ksort($days);
        foreach ($days as $day => $slots) {
            ksort($slots);
            foreach ($slots as $p => [, $sid, $who, $note]) {
                $rows[] = ['class_id' => $class, 'day' => $day, 'period_id' => $p, 'subject_id' => $sid, 'teacher_id' => $who, 'note' => $note,
                    'updated_by' => $d->demoSuper, 'updated_at' => $add($cur['start'], -4) . ' 11:20:00'];
            }
        }
    }
    $d->insert('timetable_entries', $rows);

    // ---- Calendar and notice board ----
    $events = $notices = [];
    $board = static function (string $title, string $text, string $from, ?string $to, bool $staff, bool $parents, bool $students, string $posted, ?int $event = null) use (&$notices): void {
        $own = $event === null; // written on the Notice Board, so also sent as a message
        $notices[] = ['title' => $title, 'subject' => $title, 'content' => $text, 'posted_by' => $own ? 'Ade Bankole' : 'Admin', 'date_posted' => $posted, 'update_datetime' => $posted, 'event_id' => $event,
            'start_date' => $from, 'end_date' => $to, 'students' => (int) $students, 'staffs' => (int) $staff, 'parents' => (int) $parents,
            'notify_parents' => (int) ($own && $parents), 'notify_parents_email' => (int) ($own && $parents), 'notify_parents_whatsapp' => 0, 'notify_parents_sms' => 0,
            'notify_staff' => (int) ($own && $staff), 'notify_staff_email' => (int) ($own && $staff), 'notify_staff_whatsapp' => 0, 'notify_staff_sms' => 0];
    };
    /** $time: [from, to] or null for all day. $where: a place, or a web address for an online event. $who: '' (not a notice), 's' staff, 'p' parents, 'k' students. */
    $event = static function (string $title, string $type, string $from, ?string $to, ?array $time, ?string $where, string $text, string $who = '') use (&$events, $board, $add, $stamp, $today): void {
        $id = count($events) + 1;
        $online = $type === 'online';
        $made = $stamp(min($add($from, -14), $add($today, -1)), sprintf('10:%02d:%02d', mt_rand(0, 59), mt_rand(0, 59)));
        $events[] = ['id' => $id, 'title' => $title, 'subject' => $who === '' ? null : $title, 'event_type' => $type, 'start_date' => $from, 'end_date' => $to ?? $from,
            'start_time' => $time ? $time[0] . ':00' : null, 'end_time' => $time ? $time[1] . ':00' : null, 'all_day' => $time ? 0 : 1,
            'location' => $online ? null : $where, 'description' => $text, 'is_online' => (int) $online, 'meeting_link' => $online ? $where : null, 'is_notice' => (int) ($who !== ''),
            'created_at' => $made, 'updated_at' => $made];
        if ($who !== '') {
            $board($title, $text, $from, $to ?? $from, str_contains($who, 's'), str_contains($who, 'p'), str_contains($who, 'k'), $made, $id);
        }
    };

    $names = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
    $start = [];
    foreach ($d->terms as $t) {
        $start[$t['start']] = $names[$t['term']];
    }
    // The terms still to come this session, and the start of the next one.
    $year = (int) substr($d->session, 5);
    foreach (["$year-01-08" => 'Second Term', "$year-04-27" => 'Third Term', "$year-09-14" => 'First Term'] as $day => $n) {
        $day = (new DateTimeImmutable($day))->modify('monday this week')->format('Y-m-d');
        if ($day > $cur['end']) {
            $start[$day] = $n;
        }
    }
    ksort($start);

    foreach ($d->terms as $t) {
        $label = $names[$t['term']];
        $now = $t['current'];
        $in = static fn(int $week, int $day) => $school($add($t['start'], ($week - 1) * 7 + $day - 1));
        $event("$label begins", 'other', $school($t['start']), null, ['07:45', '14:30'], 'School premises', "Welcome back! Classes start on the first day. Pupils should come in full uniform with their books.", 'spk');
        $list = [
            [$in(1, 5), null, 'Staff meeting', 'meeting', ['14:45', '16:00'], 'Staff room', 'Plans for the term, duty rota and lesson note deadlines.', 's'],
            [$in(3, 4), null, 'Parent forum', 'meeting', ['16:00', '17:30'], 'School hall', 'Parents meet the class teachers and hear the plans for the term.', 'p'],
            [$in(6, 1), $in(6, 5), 'Mid-term tests', 'exam', null, 'Classrooms', 'Short tests in every subject. They count towards the continuous assessment.', 'spk'],
        ];
        $list = array_merge($list, [
            1 => [[$in(4, 3), null, 'Reading week opening', 'class', ['10:45', '12:15'], 'Library', 'Every class reads for thirty minutes and shares a favourite story.', 'k'],
                [$in(9, 5), null, 'Cultural day', 'other', ['09:00', '14:00'], 'School field', 'Pupils come in traditional dress. There will be food, music and dance from around Nigeria.', 'spk']],
            2 => [[$in(4, 4), null, 'Career talk for senior classes', 'class', ['11:30', '13:00'], 'School hall', 'Visiting parents talk about their work in medicine, law, farming and technology.', 'k'],
                [$in(8, 5), null, 'Inter-house sports', 'other', ['09:00', '15:00'], 'School field', 'All four houses compete in track and field events. Parents are welcome.', 'spk']],
            3 => [[$in(4, 3), null, 'Science and coding fair', 'class', ['10:00', '13:00'], 'Science laboratory', 'Class projects are on show for the whole school.', 'k'],
                [$in(11, 5), null, 'Prize-giving rehearsal', 'other', ['13:00', '14:30'], 'School hall', 'Choir, drama group and prize winners only.', '']],
        ][$t['term']]);
        foreach ($list as [$from, $to, $title, $type, $time, $where, $text, $who]) {
            if (!$now || ($to ?? $from) < $today) {
                $event($title, $type, $from, $to, $time, $where, $text, $who);
            }
        }
        if ($now) {
            $soon = static fn(int $n) => $school($add($today, $n));
            $event('Staff meeting on report cards', 'meeting', $soon(1), null, ['14:45', '15:45'], 'Staff room', 'Marking dates, how to enter scores, remarks and closing day.', 's');
            $event('Primary 5 visit to the science museum', 'class', $soon(2), null, ['09:00', '14:00'], 'Science museum', 'The bus leaves at 9:00 am. Pupils need a packed lunch, water and a notebook.', 'sp');
            $sat = $d->today->modify('+1 day')->modify('saturday this week')->format('Y-m-d');
            $event('PTA general meeting', 'meeting', $sat, null, ['10:00', '12:30'], 'School hall', 'Agenda: progress this term, the new library corner and next term\'s activities. Light refreshments will be served.', 'sp');
            $event('Online session: reading your child\'s report card', 'online', $soon(4), null, ['18:00', '19:00'], 'https://meet.example.com/rinda-parents', 'A one-hour online talk with questions and answers. Join with the link from any phone or computer.', 'p');
        }
        $days = $d->schoolDays($t['start'], $t['end']);
        [$lastExam, $close] = array_slice($days, -2);
        // This term's papers are nearly done, so that some classes have results and others are still being marked.
        $exam = $school($add($now ? $today : $t['end'], $now ? -9 : -11));
        $lastExam = $now ? $school($add($today, 2)) : $lastExam;
        $event("$label examinations", 'exam', $exam, $lastExam, null, 'Classrooms', 'Examinations in all subjects. Pupils should be seated by 8:00 am each day.', 'spk');
        $event($t['term'] === 3 ? 'Prize-giving day and end of session' : "End of $label and report cards", 'other', $close, null, ['09:00', '12:00'], 'School hall',
            $t['term'] === 3 ? 'Prizes for every class, songs and drama. School closes at noon.' : 'Report cards will be on the parent portal. School closes at noon.', 'spk');
        foreach ($start as $day => $next) {
            if ($day > $t['end']) {
                $event("$label holiday", 'holiday', $add($t['end'], 1), $add($day, -1), null, null, "School is closed. $next begins on " . (new DateTimeImmutable($day))->format('l, j F Y') . '.');
                break;
            }
        }
    }
    foreach ($start as $day => $n) {
        if ($day > $cur['end']) {
            $event("$n begins", 'other', $day, null, ['07:45', '14:30'], 'School premises', 'Classes start on the first day. Pupils should come in full uniform with their books.');
        }
    }
    foreach ($d->holidays as $day => $n) {
        if ($day >= $d->terms[0]['start']) {
            $event($n, 'holiday', $day, null, null, null, 'Public holiday. School is closed.');
        }
    }
    foreach ($events as &$e) {
        $e['updated_by'] = $d->demoSuper;
    }
    unset($e);
    $d->insert('academic_calendar', $events);

    foreach ([
        ['Drop-off and pick-up times', "The gate opens at 7:15 am and closes at 7:45 am. Pupils should be picked up by 3:00 pm.\nOnly the people named on a child's record may collect them.", -40, 45, 1, 1, 0],
        ['Please check your contact details', 'Kindly open your profile on the parent portal and make sure your phone number and address are correct.', -21, 9, 0, 1, 0],
        ['Healthy lunch boxes', 'Please send water and fruit instead of fizzy drinks and sweets. Tell the school nurse about any allergy.', -12, 12, 0, 1, 0],
        ['Lesson notes for next week', 'Teachers should send in their lesson notes for approval before 3:00 pm on Friday.', -6, 6, 1, 0, 0],
        ['Lost property', 'Sweaters, water bottles and lunch boxes left at school are in a box at the front desk. Please label your child\'s things.', -3, 11, 1, 1, 0],
        ['Library books', 'Books borrowed this term come back to the library before the term ends. Look under your bed and in your bag.', -2, 12, 0, 0, 1],
        ['Lost something?', 'Sweaters, water bottles and maths sets are in the box at the front desk. Come at break time and look.', -4, 9, 0, 0, 1],
        ['Clubs meet every Friday', 'Clubs meet in period 7 on Friday. To join one, open Clubs in the menu and ask the teacher in charge.', -30, 30, 0, 0, 1],
        ['New books in the library', 'Over a hundred new story books have arrived. Pupils may borrow two at a time.', -75, -45, 1, 1, 1],
        ['Staff photographs', 'The photographer will be in the staff room from 1:00 pm. Please dress formally.', -58, -58, 1, 0, 0],
        ['Water supply repairs', 'The borehole pump will be repaired. Pupils should bring extra drinking water.', -31, -30, 1, 1, 1],
        ['First aid training', 'A short first aid course for all staff, led by the school nurse.', 4, 4, 1, 0, 0],
    ] as [$title, $text, $from, $to, $staff, $parents, $students]) {
        $day = $school($add($today, $from));
        $board($title, $text, $day, max($day, $add($today, $to)), (bool) $staff, (bool) $parents, (bool) $students, $stamp($workday(min($add($day, -1), $add($today, -4))), sprintf('12:%02d:00', mt_rand(0, 59))));
    }
    usort($notices, static fn($a, $b) => $a['date_posted'] <=> $b['date_posted']);
    $d->insert('notices', $notices);
};
