<?php
// Online classes: help rooms through the day (so one is always on), weekly classes with past and coming weeks, one cancelled, recordings and who joined.
// Every link is OC_DEMO_LINK: what a visitor opens is never another visitor's.
declare(strict_types=1);

require_once __DIR__ . '/../../online-classes.php';

return static function (DemoBuilder $d): void {
    $now = $d->now->getTimestamp();
    $session = $d->current()['session'];
    $d->insert('app_settings', [['name' => 'oc_on', 'value' => '1'], ['name' => 'oc_tables', 'value' => OC_VERSION]]);
    $room = $own = $other = [];
    foreach ($d->students as $s) {
        $room[$s['class_id']][] = $s['id'];
    }
    foreach ($d->subjects as $s) { // for each class one subject of the demo teacher and one of somebody else
        if ((int) $s['teacher_id'] === $d->demoStaff) {
            $own[$s['class_id']] = $s['subject'] === 'Mathematics' ? $s : ($own[$s['class_id']] ?? $s);
        } else {
            $other[$s['class_id']] = $s['subject'] === 'English Language' ? $s : ($other[$s['class_id']] ?? $s);
        }
    }
    $kids = $d->parents[$d->demoParent]['children']; // visitors join for these, so they have not joined the class that is on
    $classes = $joins = [];
    /** Times from midnight today. $byParent: how many percent joined with a parent. */
    $add = static function (?array $s, string $title, int $days, string $time, int $minutes, array $more = [], int $come = 75, int $byParent = 10) use ($d, $now, $session, $room, $kids, &$classes, &$joins): int {
        if (!$s) {
            return 0;
        }
        $id = count($classes) + 1;
        $start = $d->today->modify(($days < 0 ? '' : '+') . "$days days $time")->getTimestamp();
        $made = date('Y-m-d H:i:s', min($now, $start) - 5 * 86400);
        $t = $d->staff[$s['teacher_id']];
        $ids = $room[$s['class_id']] ?? [];
        $begun = $start - 300 < $now && ($more['status'] ?? 'on') === 'on';
        $over = $start + 60 * $minutes <= $now;
        $classes[] = $more + ['id' => $id, 'series_id' => null, 'class_id' => (int) $s['class_id'], 'subject_id' => (int) $s['id'], 'teacher_id' => (int) $s['teacher_id'], 'title' => $title, 'starts_at' => $start, 'ends_at' => $start + 60 * $minutes, 'minutes' => $minutes,
            'link' => OC_DEMO_LINK, 'status' => 'on', 'recording' => null, 'notes' => null, 'roster' => $begun ? json_encode($ids) : null, 'session' => $session, 'created_by' => $t['first_name'] . ' ' . $t['last_name'], 'created_at' => $made, 'updated_at' => $made];
        ksort($classes[$id - 1]);
        foreach ($begun ? $ids : [] as $kid) {
            if (!$d->chance($over ? $come : 45) || (!$over && in_array($kid, $kids, true))) {
                continue;
            }
            $first = min($now, $start + mt_rand(-420, 900));
            $times = $d->chance(20) ? 2 : 1;
            $joins[] = ['online_class_id' => $id, 'student_id' => $kid, 'parent_id' => $d->chance($byParent) ? (int) $d->students[$kid]['parent_id'] : 0, 'first_at' => $first,
                'last_at' => $times > 1 ? min($now, $first + mt_rand(60, 600)) : $first, 'times' => $times];
        }
        return $id;
    };

    foreach (['05:00' => 300, '10:00' => 300, '15:00' => 300, '20:00' => 235] as $time => $minutes) {
        $name = ['05:00' => 'Morning help room', '10:00' => 'Midday help room', '15:00' => 'Homework help room', '20:00' => 'Evening help room'][$time];
        $odd = in_array($time, ['10:00', '20:00'], true);
        $add($odd ? $own[10] ?? null : $other[10] ?? null, $name, 0, $time, $minutes);
        $add($other[7] ?? null, $name, 0, $time, $minutes, [], 75, 70);
    }
    // Weekly classes: three weeks behind, five to come.
    foreach ([[$own[10] ?? null, 'Mathematics revision', 1, '17:00', 45, 80, 10], [$other[7] ?? null, 'Reading together', 2, '16:30', 30, 70, 80], [$own[14] ?? null, 'WAEC preparation', 3, '18:00', 60, 85, 0]] as [$s, $title, $day, $time, $minutes, $come, $byParent]) {
        $first = 0;
        for ($w = -3; $w <= 5; $w++) {
            $more = $first ? ['series_id' => $first] : ['series_id' => count($classes) + 1];
            if ($w === -1) {
                $more += ['recording' => OC_DEMO_LINK, 'notes' => ['Mathematics revision' => "We solved simple equations step by step.\nBefore next week: exercise 4, questions 1 to 6.", 'Reading together' => 'We read chapter 3 together. Please read chapter 4 at home and write down three new words.',
                    'WAEC preparation' => 'Past questions on probability. Try the ones we did not finish.'][$title]];
            } elseif ($w === 1 && $title === 'WAEC preparation') {
                $more['status'] = 'cancelled';
            }
            $id = $add($s, $title, $day + 7 * $w, $time, $minutes, $more, $come, $byParent);
            $first = $first ?: $id;
        }
    }
    $d->insert('online_classes', $classes);
    $d->insert('online_class_joins', $joins);
};
