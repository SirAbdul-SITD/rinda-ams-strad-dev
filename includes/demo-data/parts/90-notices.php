<?php
// The bell of the demo people: a few new lines and some they have read.
declare(strict_types=1);

return static function (DemoBuilder $d): void {
    $kids = $d->parents[$d->demoParent]['children'];
    $me = array_values(array_filter($kids, static fn($k) => $d->students[$k]['class_id'] === 10))[0]; // the demo student (JSS 2), as in 80-student-portal.php
    $sister = array_values(array_filter($kids, static fn($k) => $d->students[$k]['class_id'] === 7))[0];
    $name = static fn(int $id): string => $d->students[$id]['firstName'] . ' ' . $d->students[$id]['lastName'];
    $rows = [];
    $add = static function (string $who, int $id, string $kind, string $ref, string $title, string $body, $url, int $minutesAgo, bool $read = false) use (&$rows, $d): void {
        $at = $d->now->modify("-$minutesAgo minutes")->format('Y-m-d H:i:s');
        $rows[] = ['who' => $who, 'user_id' => $id, 'kind' => $kind, 'ref' => $ref, 'title' => $title, 'body' => $body, 'url' => is_array($url) ? json_encode($url, JSON_UNESCAPED_SLASHES) : $url,
            'created_at' => $at, 'read_at' => $read ? $at : null];
    };
    // the demo teacher is a librarian (sp_librarians); the office sees the number of requests in its bell
    $add('staff', $d->demoStaff, 'library_ask', 'all', 'Library request', $name($sister) . ' asked for Purple Hibiscus. 3 requests are waiting.',
        ['staffs' => 'academics/library.php?view=asked', 'admin' => 'academics/library.php?view=asked'], 35);
    $add('student', $me, 'library_answer', 'demo', 'Your book is ready', 'Collect Things Fall Apart from the library. Bring it back by ' . $d->now->modify('+1 day')->format('D j M') . '.', 'dashboard/library.php', 13 * 1440);
    $add('student', $me, 'homework_marked', 'demo', 'Homework marked', 'Mathematics: your teacher marked your homework.', 'dashboard/homework.php', 1500, true);
    $add('parent', $d->demoParent, 'child_linked', 'demo', 'A child was added to your account', $name($me) . ' is now in your account.', 'dashboard/students.php', 4000, true);
    $add('staff', $d->demoStaff, 'duty', 'demo', 'New subject', 'You now teach a new subject. See your subjects.', ['staffs' => 'academics/subjects.php'], 300);
    $d->insert('app_notices', $rows);
    // Who opened the notices of the last weeks (Notice Board > Read by); the older ones say "not known"
    $since = $d->now->modify('-14 days')->format('Y-m-d 00:00:00');
    $d->insert('app_settings', [['name' => 'notice_reads_since', 'value' => $since]]);
    $sends = $reads = [];
    $st = $d->pdo->prepare('SELECT id, event_id, parents, staffs, posted_by, date_posted FROM `' . DEMO_NEW . 'notices` WHERE date_posted >= ? ORDER BY id');
    $st->execute([$since]);
    $all = ['parents' => 'SELECT id FROM `' . DEMO_NEW . 'parents` WHERE COALESCE(status, 1) = 1', 'staff' => 'SELECT id FROM `' . DEMO_NEW . 'staffs` WHERE status = 1 AND (privilege = 3 OR admin = 1)'];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $n) {
        foreach (['parents' => 'parents', 'staff' => 'staffs'] as $audience => $column) {
            if (!$n[$column]) {
                continue;
            }
            $ids = $d->pdo->query($all[$audience])->fetchAll(PDO::FETCH_COLUMN);
            if ($n['event_id'] === null) { // school events are not sent as a message
                $sends[] = ['notice_id' => $n['id'], 'audience' => $audience, 'seq' => 1, 'people' => count($ids), 'ways' => 'email', 'sent_by' => $n['posted_by'], 'sent_at' => $n['date_posted'], 'result' => 'ok'];
            }
            foreach ($ids as $i => $person) {
                if (($i * 7 + (int) $n['id']) % 10 < ($audience === 'parents' ? 6 : 8)) {
                    $at = strtotime($n['date_posted']) + 600 + ($i * 7919) % max(60, min(170000, $d->now->getTimestamp() - strtotime($n['date_posted']) - 600));
                    $reads[] = ['notice_id' => $n['id'], 'who' => $audience === 'parents' ? 'parent' : 'staff', 'user_id' => $person, 'read_at' => date('Y-m-d H:i:s', min($at, $d->now->getTimestamp()))];
                }
            }
        }
    }
    $d->insert('notice_sends', $sends);
    $d->insert('notice_reads', $reads);
    $d->pdo->exec('UPDATE `' . DEMO_NEW . 'app_notices` SET created_at = (SELECT MAX(asked_at) FROM `' . DEMO_NEW . "library_loans` WHERE status = 'asked') WHERE kind = 'library_ask'");
};
