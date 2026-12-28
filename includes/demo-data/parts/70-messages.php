<?php
// The front office: messages sent and received, help requests, WhatsApp replies, admission applications and the activity log.
declare(strict_types=1);

return static function (DemoBuilder $d): void {
    $school = 'Rinda Model School';
    $cur = $d->current();
    $termNames = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
    $now = $d->now->format('Y-m-d H:i:s');
    $past = $d->schoolDays($cur['start'], $d->day('today'));
    $coming = $d->schoolDays($d->day('+1 day'), $d->day('+40 days'));
    $back = static fn(int $n) => $past[max(0, count($past) - 1 - $n)];           // the $n-th last school day
    $ahead = static fn(int $n) => date('l j F', strtotime($coming[$n]));
    $after = static fn(string $from, string $step) => date('l j F', strtotime($step, strtotime($from)));
    $later = static fn(string $t, int $min, int $max) => min($now, date('Y-m-d H:i:s', strtotime($t) + mt_rand($min * 60, $max * 60)));
    $wa = static fn(string $phone) => '234' . substr($phone, 1);                   // as WhatsApp and SMS write it
    $full = static fn(array $p) => isset($p['first_name']) ? $p['first_name'] . ' ' . $p['last_name'] : $p['firstName'] . ' ' . $p['lastName'];
    $list = static fn(array $a) => count($a) > 1 ? implode(', ', array_slice($a, 0, -1)) . ' and ' . end($a) : (string) ($a[0] ?? '');

    $boss = ['type' => 'super-admin', 'id' => $d->demoSuper, 'name' => 'Ade Bankole'];
    $teacher = ['type' => 'staff', 'id' => $d->demoStaff, 'name' => $full($d->staff[$d->demoStaff])];
    $head = ['type' => 'admin', 'id' => $d->demoAdmin, 'name' => $full($d->staff[$d->demoAdmin])];
    $kidIn = static function (int $class) use ($d): string {
        foreach ($d->parents[$d->demoParent]['children'] as $id) {
            if ($d->students[$id]['class_id'] === $class) {
                return $d->students[$id]['firstName'];
            }
        }
        return 'Your child';
    };
    $parentsOf = static function (array $classes) use ($d): array {
        $ids = [];
        foreach ($d->students as $s) {
            if (in_array($s['class_id'], $classes, true)) {
                $ids[$s['parent_id']] = $s['parent_id'];
            }
        }
        return array_values($ids);
    };
    $others = $d->mix(array_diff(array_keys($d->parents), [$d->demoParent], $parentsOf([7])));

    // ---- The app's own starter templates (it only adds them to an empty table, once per session) ----
    $rows = [];
    foreach (require __DIR__ . '/../../message-templates-seed.php' as [$aud, $cat, $title, $body]) {
        $rows[] = ['audience' => $aud, 'category' => $cat, 'title' => $title, 'body' => $body, 'created_at' => $d->moment('-300 days', '09:00')];
    }
    $d->insert('message_templates', $rows);

    // ---- Parents who turned a channel off ----
    $stopAt = $d->moment($back(4), '18:20');
    $prefs = [];
    foreach ([[1, 1, 0, $stopAt], [1, 0, 1, $cur['start'] . ' 19:10:00'], [0, 1, 1, $cur['start'] . ' 20:45:00'], [1, 0, 0, $cur['start'] . ' 08:30:00']] as $i => [$e, $s, $w, $at]) {
        $prefs[$others[$i]] = ['parent_id' => $others[$i], 'email' => $e, 'sms' => $s, 'whatsapp' => $w, 'updated_at' => $at];
    }
    $d->insert('parent_message_prefs', $prefs);

    // ---- Messages sent: [when, sender, audience, ids or null for everyone, channels, subject, text, more] ----
    $sends = [];
    $send = static function (string $at, array $from, string $to, ?array $ids, array $channels, string $subject, string $body, array $more = []) use (&$sends): void {
        $sends[] = compact('at', 'from', 'to', 'ids', 'channels', 'subject', 'body') + $more;
    };
    $before = array_slice($d->terms, -3, -1);
    foreach ($before as $t) {
        $n = $termNames[$t['term']];
        $here = array_keys(array_filter($d->parents, static fn($p) => min(array_map(static fn($k) => $d->students[$k]['session'], $p['children'])) <= $t['session']));
        $send($t['start'] . ' 07:30:12', $boss, 'parents', $here, ['email'], "Welcome to $n, {$t['session']}",
            "Dear Parent,\n\nWelcome back. School is open and lessons have started. The gate opens at 7:15am, assembly is at 7:45am and closing time is 2:30pm.\n\nThe calendar for the term is in the parent portal.\n\nThe School Office");
        $send($t['end'] . ' 16:05:40', $boss, 'parents', $here, ['email'], "$n report cards are ready",
            "Dear {first_name},\n\nThe $n report card for {child} is ready. Sign in to the parent portal and open Results to read or print it.\n\nThank you for your support this term. We wish you a restful holiday.\n\nThe School Office");
    }
    $tn = $termNames[$d->term];
    $send($d->moment($back(22), '07:20'), $boss, 'parents', null, ['email', 'whatsapp'], 'News from the school this month',
        "Dear Parent,\n\nThank you for your support so far in $tn. Please note:\n\n- The gate closes at 7:45am. Late pupils report to the office first.\n- Every child needs a named water bottle.\n- Lunch and shuttle places can now be booked in the parent portal.\n\nThe School Office");
    $send($d->moment($back(20), '15:10'), $boss, 'staff', null, ['email'], 'Gate and lunch duty rota',
        "Dear colleagues,\n\nThe new duty rota is on the staff room board. Morning duty starts at 7:10am and closing duty ends when the last child has been picked up.\n\nIf you cannot make your day, please swap with a colleague and tell the office the day before.\n\nThank you.");
    $send($d->moment($back(18), '16:30'), $teacher, 'parents', $parentsOf([7]), ['email'], 'What Primary 5 is learning in Mathematics',
        "Dear {first_name},\n\nThis month we are working on fractions, decimals and percentages. Ten minutes of practice at home, three evenings a week, makes a real difference.\n\nPlease check that your child brings a ruler, a pencil and the Mathematics workbook every day.\n\nTolu Adeyemi", ['inbox' => 'Primary 5']);
    $openDay = $back(16);
    $open = $after($openDay, 'saturday next week');
    $send($d->moment($openDay, '10:15'), $boss, 'parents', null, ['email', 'sms'], "Open morning for parents on $open",
        "Dear Parent,\n\nYou are invited to our open morning on $open, from 10:00am. We start in the school hall with a short talk about after-school clubs. Class teachers will be in their classrooms from 11:00am to show you your child's work.\n\nLight refreshments will be served.\n\nThe School Office", ['fails' => 5]);
    $send($d->moment($openDay, '14:40'), $boss, 'parents', [], ['whatsapp'], "Open morning for parents on $open", '', ['resend' => true]);
    $send($d->moment($back(15), '14:55'), $boss, 'teachers', null, ['email'], 'Continuous assessment marks',
        "Dear teachers,\n\nPlease enter the second continuous assessment marks for all your subjects by the end of next week. Check each class list for missing names before you save.\n\nHeads of section will look at the totals the week after.\n\nThank you.");
    $send($d->moment($back(13), '12:25'), $head, 'parents', $parentsOf([3, 4]), ['email'], 'Reading week for Primary 1 and 2',
        "Dear {first_name},\n\nNext week is reading week. Please let your child bring a favourite story book to share in class, with the name written inside the cover.\n\nParents who would like to read to a class for ten minutes are very welcome. Please tell the class teacher which morning suits you.\n\nThank you.", ['inbox' => 'Primary 1, Primary 2']);
    $seniors = array_keys(array_filter($d->students, static fn($s) => $s['class_id'] === 14));
    $send($d->moment($back(11), '13:05'), $boss, 'students', $seniors, ['email'], 'Documents for your final examinations',
        "Dear SS 3 student,\n\nPlease bring a clear passport photograph and a copy of your birth certificate to the school office this week. The office checks that your names are spelled the same way on every document.\n\nThe School Office");
    $owing = array_merge([$d->demoParent], array_slice(array_filter(array_slice($others, 4), static fn($id) => !empty($d->parents[$id]['owes'])), 0, 34));
    $send($d->moment($back(10), '09:30'), $boss, 'parents', $owing, ['email', 'sms', 'whatsapp'], "A reminder about $tn fees",
        "Dear {first_name},\n\nThis is a friendly reminder about the $tn fees for {child}. You can see what is left to pay, and the school's bank details, under Invoices in the parent portal.\n\nIf you have already paid, thank you, and please ignore this message. If you need a payment plan, talk to the accounts office.\n\n{school}", ['fails' => 2]);
    $send($d->moment($back(8), '15:45'), $teacher, 'parents', [$d->demoParent], ['email'], 'Well done to ' . $kidIn(7),
        'Dear ' . $d->parents[$d->demoParent]['firstName'] . ",\n\n" . $kidIn(7) . " had the best score in today's mental arithmetic round and helped two classmates with their corrections. Please say well done from me.\n\nTolu Adeyemi");
    $quiet = $d->pick(array_diff($parentsOf([7]), [$d->demoParent]));
    $child = $d->students[$d->pick(array_filter($d->parents[$quiet]['children'], static fn($k) => $d->students[$k]['class_id'] === 7))]['firstName'];
    $send($d->moment($back(7), '14:50'), $teacher, 'parents', [$quiet], ['email'], "$child's homework",
        'Dear ' . $d->parents[$quiet]['firstName'] . ",\n\n$child has not handed in the last two Mathematics homeworks. Is anything making it hard at home? I am free on Tuesdays and Thursdays after 2:45pm if you would like to talk.\n\nTolu Adeyemi");
    $send($d->moment($back(6), '08:10'), $boss, 'parents', null, ['email', 'whatsapp'], 'Eye and dental check for all pupils',
        "Dear {first_name},\n\nA visiting health team will check the eyes and teeth of all pupils next week, free of charge. If you do not want {child} to be checked, please tell the class teacher by Friday.\n\nThe School Nurse", ['fails' => 4]);
    $meeting = $after($back(5), 'next friday');
    $send($d->moment($back(5), '09:15'), $boss, 'staff', null, ['email', 'sms'], "Staff meeting on $meeting",
        "Dear colleagues,\n\nThere is a short staff meeting on $meeting at 2:45pm in the library. On the list: the examinations, invigilation and report cards.\n\nPlease be on time so that we can close by 3:30pm.\n\nThank you.", ['fails' => 1]);
    $send($d->moment($back(3), '16:10'), $teacher, 'parents', $parentsOf([7]), ['email'], 'After-school club for Primary 5',
        'Dear {first_name},' . "\n\nA reading and number club for Primary 5 runs from 2:45pm to 3:45pm every school day until the end of term, starting on " . $ahead(0) . ". It is free.\n\nReply through Help & Support in the portal if you would like your child to join.\n\nTolu Adeyemi", ['inbox' => 'Primary 5']);
    $send($d->moment($back(2), '11:35'), $boss, 'parents', null, ['whatsapp'], 'Picking up children at closing time',
        "Dear Parent,\n\nTo keep the children safe, please do not park in front of the main gate between 2:15pm and 3:00pm. Use the side road and walk to the gate.\n\nA child is only released to a person on the pick-up list. You can ask us to change the list through Help & Support.\n\nThe School Office", ['fails' => 3]);
    $send($d->moment($back(1), '13:20'), $head, 'parents', $parentsOf([10]), ['email'], 'Science project materials for JSS 2',
        "Dear {first_name},\n\nJSS 2 will build simple water filters on " . $ahead(1) . ". Please let your child bring one empty plastic bottle, a handful of cotton wool and a small bag of clean sand.\n\nThank you.", ['inbox' => 'JSS 2']);
    $send($d->moment($back(0), '07:55'), $boss, 'teachers', null, ['email'], 'Examination marks: last reminder',
        "Dear teachers,\n\nThank you to everyone who has entered their examination marks. If yours are not complete, please finish them by the end of " . $ahead(0) . ", so that the report cards can be checked.\n\nThank you.");
    usort($sends, static fn($a, $b) => strcmp($a['at'], $b['at']));

    $people = static function (string $to, ?array $ids) use ($d, $full): array {
        $out = [];
        $from = ['parents' => $d->parents, 'students' => $d->students][$to] ?? $d->staff;
        foreach ($from as $id => $p) {
            if ($ids === null ? $to !== 'teachers' || in_array($p['job'], ['teacher', 'admin'], true) : in_array($id, $ids, true)) {
                $out[$id] = ['id' => $id, 'name' => $full($p), 'email' => $p['email'], 'phone' => $p['phoneNumber'] ?? $p['mobile_number']];
            }
        }
        return $out;
    };
    $fields = [];
    foreach ($d->parents as $id => $p) {
        $kids = array_map(static fn($k) => $d->students[$k], $p['children']);
        usort($kids, static fn($a, $b) => strcmp($a['firstName'], $b['firstName']));
        $fields[$id] = ['{name}' => $full($p), '{first_name}' => $p['firstName'], '{child}' => $list(array_column($kids, 'firstName')), '{school}' => $school];
    }

    $logs = $inbox = $staffInbox = $deliveries = [];
    $lastSms = null;
    foreach ($sends as $i => $m) {
        $id = $i + 1;
        $resend = !empty($m['resend']);
        $to = $people($m['to'], $m['ids']);
        if ($resend) { // to the people the message before it did not reach
            $to = $lastSms['failed'];
            $m['body'] = $lastSms['body'];
        }
        $n = ['email' => [0, 0], 'sms' => [0, 0], 'whatsapp' => [0, 0]];
        $failed = [];
        $skipped = 0;
        foreach ($m['channels'] as $ch) {
            $on = array_filter($to, static fn($p) => $m['to'] !== 'parents' || $resend || !isset($prefs[$p['id']]) || $prefs[$p['id']][$ch] || $prefs[$p['id']]['updated_at'] > $m['at']);
            $skipped += count($to) - count($on);
            $bad = $ch === 'email' ? (count($on) > 100 ? 2 : 0) : ($m['fails'] ?? 0);
            $unlucky = array_flip($d->some(array_diff(array_keys($on), [$d->demoParent, $d->demoStaff, $d->demoAdmin]), $bad));
            foreach ($on as $pid => $p) {
                $isBad = isset($unlucky[$pid]);
                $sentAt = $later($m['at'], 0, 2);
                if ($ch === 'email') {
                    [$status, $error, $upd] = $isBad ? ['failed', '550 5.1.1 The email account that you tried to reach does not exist', null] : ['sent', null, null];
                } elseif ($isBad) {
                    [$status, $error, $upd] = ['failed', $ch === 'sms' ? 'Undelivered' : '131026 Message undeliverable', $later($m['at'], 3, 30)];
                    $failed[$pid] = $p;
                } elseif ($d->chance($ch === 'sms' ? 4 : 6)) {
                    [$status, $error, $upd] = [$ch === 'sms' ? 'accepted' : 'sent', null, $ch === 'sms' ? null : $later($m['at'], 2, 5)];
                } else {
                    [$status, $error, $upd] = [$ch === 'whatsapp' && $d->chance(70) ? 'read' : 'delivered', null, $later($m['at'], 2, 90)];
                }
                $n[$ch][$ch === 'email' && $isBad ? 1 : 0]++;
                $deliveries[] = ['log_id' => $id, 'channel' => $ch, 'recipient_id' => $pid, 'name' => $p['name'], 'phone' => $ch === 'email' ? '' : $wa($p['phone']),
                    'provider_id' => null, 'status' => $status, 'error' => $error, 'created_at' => $sentAt, 'updated_at' => $upd, 'address' => $ch === 'email' ? $p['email'] : null];
            }
        }
        if (in_array('sms', $m['channels'], true)) {
            $lastSms = ['failed' => $failed, 'body' => $m['body'], 'id' => $id];
        }
        $logs[] = ['id' => $id, 'sender_type' => $m['from']['type'], 'sender_id' => $m['from']['id'], 'sender_name' => $m['from']['name'], 'audience' => $m['to'], 'subject' => $m['subject'],
            'body' => $m['body'], 'channels' => implode(',', $m['channels']), 'recipients' => count($to), 'emailed' => $n['email'][0], 'email_failed' => $n['email'][1], 'created_at' => $m['at'],
            'sms_sent' => $n['sms'][0], 'sms_failed' => 0, 'sms_cost' => $n['sms'][0] * 6.98, 'wa_sent' => $n['whatsapp'][0], 'wa_failed' => 0,
            'sms_style' => in_array('sms', $m['channels'], true) ? 'short' : null, 'resend_of' => $resend ? $lastSms['id'] : null, 'opted_out' => $skipped];
        if ($resend) {
            continue;
        }
        $fresh = $m['at'] >= $back(3);
        foreach ($to as $pid => $p) {
            if ($m['to'] === 'parents') {
                $mine = $pid === $d->demoParent;
                $inbox[] = ['parent_id' => $pid, 'log_id' => $id, 'subject' => strtr($m['subject'], $fields[$pid]), 'body' => strtr($m['body'], $fields[$pid]),
                    'sender_name' => isset($m['inbox']) ? "{$m['from']['name']} ({$m['inbox']})" : ($m['from']['type'] === 'super-admin' ? $school : $m['from']['name']),
                    'created_at' => $m['at'], 'read_at' => ($mine ? !$fresh : $d->chance($fresh ? 35 : 78)) ? $later($m['at'], 10, 1500) : null];
            } elseif ($m['to'] !== 'students') {
                $mine = $pid === $d->demoStaff || $pid === $d->demoAdmin;
                $staffInbox[] = ['staff_id' => $pid, 'subject' => $m['subject'], 'message' => $m['body'], 'is_read' => (int) ($mine ? !$fresh : $d->chance($fresh ? 50 : 90)),
                    'email_sent' => 0, 'email_attempted' => (int) in_array('email', $m['channels'], true), 'created_at' => $m['at'], 'log_id' => $id];
            }
        }
    }
    $d->insert('message_log', $logs);
    $d->insert('message_deliveries', $deliveries);
    $d->insert('parent_messages', $inbox);

    // ---- Waiting to be sent. Written by the demo super admin, so they only ever look sent ----
    $plan = static function (string $run, string $to, array $who, array $channels, string $subject, string $body, ?string $every = null, ?string $until = null) use ($d, $boss, $back): array {
        return ['run_at' => $run, 'status' => 'pending', 'audience' => $to, 'subject' => $subject,
            'payload' => json_encode(['audience' => $to] + $who + ['subject' => $subject, 'body' => $body, 'channels' => $channels, 'sms_style' => 'short', 'force' => false]),
            'sender_type' => $boss['type'], 'sender_id' => $boss['id'], 'sender_name' => $boss['name'], 'created_at' => $d->moment($back(1), '15:30'), 'repeat_every' => $every, 'repeat_until' => $until];
    };
    $planned = [
        $plan($coming[2] . ' 07:30:00', 'parents', ['ids' => null], ['email', 'sms'], 'Report cards and closing day',
            "Dear Parent,\n\nThe $tn examinations are over. Report cards come out class by class in the parent portal, under Results. The date of closing day is in the school calendar.\n\nThank you for helping your child to prepare.\n\nThe School Office"),
        $plan(date('Y-m-d', strtotime('monday next week', strtotime($coming[0]))) . ' 06:45:00', 'staff', ['ids' => null], ['email'], 'Plan for the week',
            "Dear colleagues,\n\nPlease check the notice board for this week's duties and events, and submit your lesson notes by the end of today.\n\nHave a good week.", 'weekly', $d->day('+70 days')),
        $plan($coming[5] . ' 16:00:00', 'parents', ['class_ids' => [11, 14]], ['email', 'whatsapp'], 'Extra lessons for examination classes',
            "Dear {first_name},\n\nExtra lessons in English and Mathematics for JSS 3 and SS 3 hold on Saturdays from 9:00am to 12:00 noon until their final examinations. There is no charge.\n\nThe School Office"),
    ];
    $d->insert('message_schedule', $planned);

    // ---- Help requests: [who, subject, topic, urgency, status, [[from, when, text], ...]] ----
    $ask = static fn(int $id) => ['parent', $id, $full($d->parents[$id])];
    $askStaff = static fn(int $id) => ['staff', $id, $full($d->staff[$id])];
    $me = $ask($d->demoParent);
    // The first parent not asked yet with a child of this kind, else simply the next one.
    $queue = array_slice($others, 40);
    $p = [];
    foreach ([
        static fn($k) => $k['gender'] === 'Female', static fn($k) => $k['gender'] === 'Male' && isset($k['shuttle']), static fn($k) => true,
        static fn($k) => $k['gender'] === 'Male' && isset($k['lunch']), static fn($k) => !empty($d->parents[$k['parent_id']]['owes']), static fn($k) => $k['gender'] === 'Female' && isset($k['away']),
    ] as $wanted) {
        $fit = array_filter(array_merge($queue, array_slice($others, 4, 36)), static fn($id) => !in_array($id, $p, true) && array_filter($d->parents[$id]['children'], static fn($k) => $wanted($d->students[$k])));
        $p[] = array_values($fit ?: array_diff($queue, $p))[0];
    }
    $tutor = $d->pick(array_filter($d->staff, static fn($s) => $s['job'] === 'teacher' && $s['id'] !== $d->demoStaff))['id'];
    $T = static fn(int $n, string $time) => $d->moment($back($n), $time);
    $requests = [
        [$ask($p[0]), 'My daughter changed her surname', 'general', 'low', 'closed', [['ask', $T(21, '10:04'), 'Good morning. We have changed the surname on her birth certificate. What do you need from me to change it in the school records?'],
            ['school', $T(21, '13:30'), 'Good afternoon. Please bring the new certificate and the affidavit to the office, any morning before 11am.'], ['ask', $T(19, '09:12'), 'I brought them today. Thank you.'],
            ['school', $T(19, '12:02'), 'Thank you, the records are updated.']]],
        [$me, "I cannot open last term's report card", 'results', 'normal', 'resolved', [['ask', $T(17, '19:22'), 'Good evening. When I open the report card on my phone the page stays white. Can you help?'],
            ['school', $T(16, '08:40'), 'Good morning. Please update the browser on your phone and try again. If it is still white, use Print and save it as a PDF.'], ['ask', $T(16, '18:05'), 'It works now after the update. Thank you!']]],
        [$askStaff($d->demoStaff), 'Mathematics workbooks for Primary 5', 'other', 'normal', 'resolved', [['ask', $T(14, '14:45'), 'Four pupils in Primary 5 still have no Mathematics workbook. Is there any stock left in the store?'],
            ['school', $T(13, '09:20'), 'Yes, we kept five aside. Please collect them from the office and sign for them.']]],
        [$ask($p[1]), 'Shuttle came late twice this week', 'services', 'high', 'in_progress', [['ask', $T(9, '16:52'), 'The afternoon shuttle got to our stop at 4:10pm on two days this week. My son waits alone when I am at work. Please what is happening?'],
            ['school', $T(8, '09:05'), 'We are sorry about this. There are road works on the usual route. The driver now leaves ten minutes earlier and will call you when he is five minutes away.'],
            ['ask', $T(3, '16:44'), 'It is better, but it was late again today by about 15 minutes.']]],
        [$ask($p[2]), 'WhatsApp: Good morning. Please what time does the open morning start, and can grandma come instead of me?', 'whatsapp', 'normal', 'resolved', [
            ['ask', $T(12, '07:48'), 'Good morning. Please what time does the open morning start, and can grandma come instead of me?'],
            ['school', $T(12, '08:30'), 'Good morning. It starts at 10:00am in the school hall. Grandma is very welcome.'], ['ask', $T(12, '08:41'), 'Thank you so much.']]],
        [$askStaff($tutor), 'Password for the computer room', 'portal', 'low', 'closed', [['ask', $T(12, '11:15'), 'The password on computer 6 no longer works. Can someone reset it before my next lesson?'], ['school', $T(12, '11:50'), 'Done. It is the same as on the other computers now.']]],
        [$ask($p[3]), 'Lunch without groundnut', 'services', 'high', 'resolved', [['ask', $T(9, '20:16'), 'My son is allergic to groundnut. Can the kitchen make sure his lunch never contains it?'],
            ['school', $T(8, '08:25'), 'Thank you for telling us. His name is on the kitchen allergy list from today and the nurse has been told. Please also send his medicine to the nurse, with a note.'], ['ask', $T(8, '18:33'), 'Thank you. I will send it tomorrow morning.']]],
        [$me, 'New pick-up person for ' . $kidIn(3), 'services', 'normal', 'in_progress', [['ask', $T(3, '18:12'), 'From next week my sister Funke will sometimes pick up ' . $kidIn(3) . '. What do I need to do so that she is allowed at the gate?'],
            ['school', $T(2, '10:26'), "Thank you for telling us in good time. Please send us her phone number here and let her come once with you, with an ID card, so that the class teacher and the gate know her.\n\nWe will add her to the pick-up list the same day."]]],
        [$askStaff($d->demoStaff), 'Projector for a Mathematics lesson', 'other', 'normal', 'in_progress', [['ask', $T(4, '15:20'), 'May I use the projector for JSS 2 on two mornings next week? I would like to show the geometry videos.'],
            ['school', $T(3, '09:40'), 'Yes. Which two mornings, and which period? The library also needs it on Wednesday.']]],
        [$ask($p[4]), 'Can I pay the fees in three parts?', 'fees', 'normal', 'open', [['ask', $T(2, '12:07'), 'Good afternoon. Is it possible to pay the rest of the fees in three parts, at the end of each month? I can come to sign something if needed.']]],
        [$askStaff($d->demoAdmin), 'Ink and paper for the report cards', 'other', 'normal', 'open', [['ask', $T(1, '10:35'), 'We need four more reams of paper and one black toner before the report cards can be printed. Please can this be approved this week?']]],
        [$me, 'Receipt for my last payment', 'fees', 'normal', 'open', [['ask', $T(1, '20:09'), 'Good evening. I paid by bank transfer this week. How long does it take before the payment shows under Invoices, and can I get a receipt?']]],
        [$ask($p[5]), 'WhatsApp: Good morning, my daughter has a fever and will not come to school today. Please can the teacher send the homework?', 'whatsapp', 'normal', 'open', [
            ['ask', $d->moment($back(0), '07:12'), 'Good morning, my daughter has a fever and will not come to school today. Please can the teacher send the homework?']]],
    ];
    usort($requests, static fn($a, $b) => strcmp($a[5][0][1], $b[5][0][1]));
    $tickets = $replies = $inbound = [];
    $rid = 0;
    foreach ($requests as $i => [[$kind, $who, $name], $subject, $topic, $urgency, $status, $talk]) {
        $id = $i + 1;
        $last = end($talk);
        $tickets[] = ['id' => $id, 'requester_type' => $kind, 'requester_id' => $who, 'subject' => mb_substr($subject, 0, 160), 'category' => $topic, 'priority' => $urgency, 'status' => $status,
            'last_reply_by' => $last[0] === 'school' ? 'school' : 'requester', 'created_at' => $talk[0][1], 'updated_at' => $last[1]];
        foreach ($talk as [$from, $at, $body]) {
            $rid++;
            $byWa = $topic === 'whatsapp' && $from === 'ask';
            $replies[] = ['id' => $rid, 'ticket_id' => $id, 'author_type' => $from === 'school' ? 'school' : $kind, 'author_id' => $from === 'school' ? $boss['id'] : $who,
                'author_name' => $from === 'school' ? $boss['name'] : $name . ($byWa ? ' (WhatsApp)' : ''), 'body' => $body, 'created_at' => $at];
            if ($byWa) {
                $inbound[] = [$at, $wa($d->parents[$who]['phoneNumber']), $name, $who, 'text', $body, $id, $rid, null];
            } elseif ($from === 'school' && $kind === 'staff') {
                $ref = sprintf('T-%05d', $id);
                $label = ['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'][$status];
                $staffInbox[] = ['staff_id' => $who, 'subject' => "Reply to your help request $ref: $subject", 'message' => "$body\n\nStatus: $label.\nTo write back, open Help requests ($ref).",
                    'is_read' => (int) ($status !== 'in_progress'), 'email_sent' => 0, 'email_attempted' => 0, 'created_at' => $at, 'log_id' => null];
            }
        }
    }
    $d->insert('support_tickets', $tickets);
    $d->insert('support_ticket_replies', $replies);
    foreach ([1, 2] as $ago) {
        $payday = $d->today->modify("first day of -$ago month")->modify('last day of this month');
        $payday = $payday->modify('-' . max(0, (int) $payday->format('N') - 5) . ' days');
        foreach ($d->staff as $id => $who) {
            $staffInbox[] = ['staff_id' => $id, 'subject' => 'Your ' . $payday->format('F Y') . ' payslip is ready', 'message' => 'Your pay for ' . $payday->format('F Y') . ' has been marked as paid. Open Profile > My Payslips to see the details.',
                'is_read' => (int) ($id === $d->demoStaff || $id === $d->demoAdmin || $d->chance(90)), 'email_sent' => 0, 'email_attempted' => 0, 'created_at' => $payday->format('Y-m-d') . ' 11:30:00', 'log_id' => null];
        }
    }
    usort($staffInbox, static fn($a, $b) => strcmp($a['created_at'], $b['created_at']));
    $d->insert('staff_messages', $staffInbox);

    // ---- WhatsApp: the messages behind those requests, one STOP, and two numbers nobody knows ----
    [$new, $old] = [$wa($d->phone(5001)), $wa($d->phone(5002))];
    $inbound[] = [$stopAt, $wa($d->parents[$others[0]]['phoneNumber']), $full($d->parents[$others[0]]), $others[0], 'text', 'STOP', null, null, null];
    $inbound[] = [$T(6, '12:14'), $old, 'Mrs Ogbonna', null, 'text', 'Good afternoon. Do you have space in Primary 3 for next term? We are moving to Ikeja.', null, null, null];
    $inbound[] = [$T(6, '12:52'), $old, null, null, 'outgoing', 'Good afternoon. Yes, there are two places left. You can apply on our admissions page, or visit us on any weekday between 9am and 1pm.', null, null, $boss['name']];
    $inbound[] = [$T(6, '13:06'), $old, 'Mrs Ogbonna', null, 'text', 'Thank you. I will come on Thursday.', null, null, null];
    $inbound[] = [$d->moment($back(0), '08:02'), $new, 'Baba Yinka', null, 'text', 'Good morning, this is my new number. I am running late, please keep Yinka in the office until 3pm.', null, null, null];
    usort($inbound, static fn($a, $b) => strcmp($a[0], $b[0]));
    $rows = [];
    foreach ($inbound as $i => [$at, $phone, $profile, $pid, $type, $body, $tid, $reply, $by]) {
        $rows[] = ['channel' => 'whatsapp', 'provider_id' => sprintf('demo-message-%03d', $i + 1), 'phone' => $phone, 'profile_name' => $profile, 'parent_id' => $pid, 'msg_type' => $type, 'body' => $body,
            'ticket_id' => $tid, 'received_at' => $at, 'reply_id' => $reply, 'sent_by' => $by];
    }
    $d->insert('message_inbound', $rows);

    // ---- Admission applications ----
    $year = (int) substr($d->session, 0, 4);
    $phone = 5100;
    $ref = static fn(string $at, bool $portal) => 'RMS_' . strtotime($at) . '_' . ($portal ? 'P' : '') . sprintf('%06X', mt_rand(0, 0xFFFFFF));
    $langs = ['English', 'English and Yoruba', 'English and Igbo', 'English and Hausa'];
    $heard = ['A friend whose child is a pupil here', 'The school website', 'The signboard on the main road', 'A family member', 'Social media'];
    $why = ['We like the small classes and the friendly teachers.', 'It is close to our home and has good results.', 'We are moving house and want one school until SS 3.',
        'We want a school with science, music and sports.', 'An older cousin is very happy here.'];
    $schools = ['Example Nursery School', 'Sample Children School', 'Demo Primary School'];
    $fullForm = static function (array $a) use ($d, &$phone, $langs, $heard, $why, $schools, $year): array {
        $level = $d->classes[$a['class']]['level'];
        $home = mt_rand(2, 90) . ' ' . $d->pick(['Garden Road', 'Palm Close', 'Unity Crescent', 'Orchid Street']) . ', ' . $d->pick(['Ikeja', 'Ogba', 'Yaba', 'Magodo']) . ', Lagos';
        $muslim = $a['muslim'] ?? $d->chance(35);
        $state = $a['state'] ?? $d->pick(['Lagos', 'Ogun', 'Anambra', 'Kano', 'Edo', 'Enugu', 'Osun', 'Kaduna']);
        [$dadPhone, $mumPhone] = [$a['dadPhone'] ?? $d->phone($phone++), $a['mumPhone'] ?? $d->phone($phone++)];
        $mail = static fn(string $n) => strtolower("$n.{$a['last']}") . '@example.com';
        $row = [
            'student_firstName' => $a['first'], 'student_lastName' => $a['last'], 'student_gender' => $a['boy'] ? 'Male' : 'Female',
            'student_dob' => $a['dob'] ?? sprintf('%d-%02d-%02d', $year - 3 - $level, mt_rand(1, 12), mt_rand(1, 28)), 'student_country' => 'Nigeria', 'student_state' => $state,
            'student_origin' => $state, 'student_address' => $a['home'] ?? $home, 'student_pos_in_family' => (string) mt_rand(1, 4), 'student_prev_school' => $level ? $d->pick($schools) : 'None',
            'class_id' => $a['class'], 'student_juz_memorised' => $muslim ? $d->pick(['1', '2', 'Half']) : 'None', 'student_kyh' => $muslim ? $d->pick(['Yes', 'Partially']) : 'No',
            'student_quran' => $muslim ? $d->pick(['Partially', 'No']) : 'No', 'student_languages' => $d->pick($langs), 'referrer' => $d->pick($heard), 'rfj' => $d->pick($why),
            'student_genotype' => $d->pick(['AA', 'AA', 'AS']), 'student_bloodGroup' => $a['blood'] ?? $d->pick(['O+', 'A+', 'B+', 'O-']), 'student_likes' => $d->pick(['Football and drawing', 'Story books', 'Building blocks', 'Singing and dancing']),
            'student_dislikes' => $d->pick(['Loud noise', 'Vegetables', 'Waiting']), 'student_allergies' => $d->chance(20) ? 'Dust' : 'None', 'student_learning_disorder' => 'None',
            'student_health_info' => $d->chance(20) ? 'Mild asthma, uses an inhaler' : 'No known condition',
        ];
        // The form asks these only in a school with Islamiyyah classes, and the demo school has none.
        $row = array_merge($row, ['student_juz_memorised' => null, 'student_kyh' => null, 'student_quran' => null]);
        foreach (['father' => [$a['dad'], $dadPhone], 'mother' => [$a['mum'], $mumPhone]] as $k => [$name, $tel]) {
            $row += ["{$k}_firstName" => $name, "{$k}_lastName" => $a['last'], "{$k}_number" => $tel, "{$k}_email" => $name === ($a['who'] ?? '') ? $a['email'] : $mail($name), "{$k}_state" => $state,
                "{$k}_job" => $d->pick(['Trader', 'Engineer', 'Civil servant', 'Banker', 'Nurse', 'Architect', 'Caterer', 'Lecturer']), "{$k}_office" => mt_rand(1, 60) . ' Market Street, Ikeja, Lagos',
                "{$k}_ps" => $d->pick(['Firm but friendly', 'We talk things through', 'Clear rules and plenty of play'])];
        }
        return $row + ['emergency_name' => $a['mum'] . ' ' . $a['last'], 'emergency_number' => $mumPhone, 'pickup_name1' => $a['dad'] . ' ' . $a['last'], 'pickup_relationship1' => 'Father', 'pickup_number1' => $dadPhone,
            'pickup_name2' => $a['mum'] . ' ' . $a['last'], 'pickup_relationship2' => 'Mother', 'pickup_number2' => $mumPhone, 'pickup_name3' => null, 'pickup_relationship3' => null, 'pickup_number3' => null];
    };
    $forms = [];
    $add = static function (string $status, string $at, ?string $changed, string $email, ?array $a, bool $portal = false) use (&$forms, $ref, $boss): void {
        $forms[] = compact('status', 'at', 'changed', 'email', 'a') + ['ref' => $ref($at, $portal), 'by' => $changed ? $boss['id'] : null];
    };
    $onDay = static fn(int $ago) => ($days = $d->schoolDays($d->day('-' . ($ago + 6) . ' days'), $d->day("-$ago days"))) ? end($days) : $d->day("-$ago days");
    // [status, days ago, changed days ago, class, first name, boy, last name, father, mother]
    foreach ([
        ['Rejected', 47, 38, 5, 'Damilola', true, 'Ogunbanjo', 'Bode', 'Yetunde'], ['Interviewed', 33, 9, 9, 'Chinaza', false, 'Ezekwem', 'Ikenna', 'Adaobi'], ['Rejected', 29, 16, 12, 'Farouk', true, 'Danladi', 'Sani', 'Zulaihat'],
        ['Paid', 19, 11, 4, 'Oluwaseun', true, 'Olatunji', 'Gbenga', 'Folake'], ['Paid', 12, 5, 2, 'Kamsiyochukwu', false, 'Nnadi', 'Chuka', 'Ogechi'], ['Submitted', 8, null, 3, 'Ihuoma', false, 'Agu', 'Obiora', 'Nkechi'],
        ['Submitted', 5, null, 9, 'Abdulrahman', true, 'Bala', 'Nasir', 'Safiya'], ['Submitted', 3, null, 1, 'Morenike', false, 'Alabi', 'Rotimi', 'Bukola'], ['Submitted', 1, null, 6, 'Ehis', true, 'Omoregie', 'Osagie', 'Itohan'],
    ] as [$status, $ago, $done, $class, $first, $boy, $last, $dad, $mum]) {
        $email = strtolower("$mum.$last") . '@example.com';
        $add($status, $d->moment("-$ago days", sprintf('%02d:%02d', mt_rand(9, 20), mt_rand(0, 59))), $done ? $d->moment($onDay($done), '11:' . mt_rand(10, 50)) : null, $email,
            ['class' => $class, 'first' => $first, 'boy' => $boy, 'last' => $last, 'dad' => $dad, 'mum' => $mum, 'who' => $mum, 'email' => $email, 'muslim' => in_array($last, ['Danladi', 'Bala'], true)]);
    }
    foreach ([[4, 'tunji.komolafe@example.com'], [0, 'uzoma.chidiebere@example.com']] as [$ago, $email]) {
        $add('Initiated', $d->moment("-$ago days", '09:' . mt_rand(10, 50)), null, $email, null);
    }
    // The demo parent's twins, applied for in the parent portal
    $mum = $d->parents[$d->demoParent];
    $twins = ['class' => 1, 'last' => $mum['lastName'], 'dad' => 'Rasheed', 'mum' => $mum['firstName'], 'mumPhone' => $mum['phoneNumber'], 'dadPhone' => $d->phone($phone++), 'who' => $mum['firstName'], 'email' => $mum['email'],
        'home' => $mum['address'], 'state' => $mum['state_of_origin'], 'dob' => ($year - 3) . '-04-17', 'muslim' => true];
    $add('Interviewed', $d->moment('-24 days', '19:41'), $d->moment($onDay(6), '12:20'), $mum['email'], $twins + ['first' => 'Taiwo', 'boy' => true], true);
    $add('Paid', $d->moment('-24 days', '19:58'), $d->moment($onDay(13), '10:05'), $mum['email'], $twins + ['first' => 'Kehinde', 'boy' => false], true);
    // Admitted: pupils who joined this school year
    $new = array_filter($d->students, static fn($s) => $s['session'] === $d->session && $s['parent_id'] !== $d->demoParent && $s['class_id'] === $s['init_class_id']);
    foreach ($d->some($new, 3) as $i => $s) {
        $par = $d->parents[$s['parent_id']];
        $isMum = $par['role'] === 'Mother';
        $add('Admitted', "$year-07-" . (8 + 6 * $i) . ' 14:2' . $i . ':10', "$year-08-20 10:00:00", $par['email'], ['class' => $s['class_id'], 'first' => $s['firstName'], 'boy' => $s['gender'] === 'Male', 'last' => $s['lastName'],
            'dob' => $s['dob'], 'home' => $s['address'], 'state' => $s['state'], 'blood' => $s['bloodGroup'], 'muslim' => $s['religion'] === 'Islam', 'dad' => $isMum ? 'Kayode' : $par['firstName'], 'mum' => $isMum ? $par['firstName'] : 'Ronke',
            ($isMum ? 'mumPhone' : 'dadPhone') => $par['phoneNumber'], 'who' => $par['firstName'], 'email' => $par['email']]);
    }
    usort($forms, static fn($a, $b) => strcmp($a['at'], $b['at']));
    $blank = null;
    $rows = [];
    foreach ($forms as $i => $f) {
        $answers = $f['a'] ? $fullForm($f['a']) : [];
        $blank ??= array_fill_keys(array_keys($answers), null);
        $rows[] = ['id' => $i + 1, 'email' => $f['email'], 'ref' => $f['ref'], 'status' => $f['status']] + array_merge($blank, $answers)
            + ['apply_datetime' => $f['at'], 'modified_by' => $f['by'], 'modified_on' => $f['changed'] ?? $f['at'], 'created_at' => $f['at']];
    }
    $d->insert('applications', $rows);

    // ---- Activity log ----
    $log = [];
    $did = static function (string $at, string $portal, ?array $who, string $action, string $page, string $text = '', ?int $status = null) use (&$log): void {
        $log[] = ['portal' => $portal, 'user_id' => $who['id'] ?? null, 'user_name' => $who['name'] ?? null, 'action' => $action, 'page' => $page, 'summary' => $text === '' ? null : mb_substr($text, 0, 1000),
            'status' => $status, 'ip' => '192.0.2.' . (10 + crc32((string) ($who['name'] ?? $text)) % 200), 'created_at' => $at];
    };
    $posted = static function (array $fields): string { // the fields of a form, as the app writes them
        $out = [];
        foreach ($fields as $k => $v) {
            $v = is_array($v) ? null : trim(preg_replace('/\s+/', ' ', (string) $v));
            $out[] = $v === null ? "{$k}[" . count($fields[$k]) . ']' : "$k=" . (mb_strlen($v) > 60 ? mb_substr($v, 0, 57) . '...' : $v);
        }
        return implode(', ', $out);
    };
    $portals = ['super-admin' => 'super-admin', 'admin' => 'admin', 'staff' => 'staffs'];
    foreach ($sends as $m) {
        if ($m['at'] < $back(12)) {
            continue;
        }
        $type = $m['from']['type'];
        if ($type === 'super-admin') {
            $did($m['at'], $type, $m['from'], 'Form submitted', 'messages/send-message.php', $posted(['audience' => $m['to'], 'whom' => $m['ids'] === null ? 'all' : 'selected', 'subject' => $m['subject'], 'content' => $m['body'], 'channels' => $m['channels'], 'timing' => 'now']), 200);
        } elseif (isset($m['inbox'])) {
            $did($m['at'], $portals[$type], $m['from'], 'Form submitted', 'academics/message-class.php', $posted(['send_class' => 1, 'class_ids' => explode(', ', $m['inbox']), 'subject' => $m['subject'], 'message' => $m['body'], 'email' => 1, 'timing' => 'now']), 303);
        } else {
            $did($m['at'], $portals[$type], $m['from'], 'Form submitted', 'academics/message-parent.php', $posted(['parent_id' => $m['ids'][0], 'subject' => $m['subject'], 'message' => $m['body'], 'email' => 1, 'send_message' => 1]), 303);
        }
    }
    foreach ($planned as $m) {
        $did($m['created_at'], 'super-admin', $boss, 'create', 'messages/compose', "Scheduled message \"{$m['subject']}\" for " . date('j M Y H:i', strtotime($m['run_at'])));
    }
    foreach ($replies as $r) {
        if ($r['author_type'] === 'school' && $r['created_at'] >= $back(10)) {
            $did($r['created_at'], 'super-admin', $boss, 'Form submitted', 'messages/support-tickets.php', $posted(['action' => 'reply', 'ticket_id' => $r['ticket_id'], 'body' => $r['body']]), 302);
        }
    }
    foreach ($forms as $f) {
        if ($f['changed'] && $f['status'] !== 'Admitted') {
            $did($f['changed'], 'super-admin', $boss, 'Form submitted', 'academics/change_application_status.php', $posted(['ref' => $f['ref'], 'status' => $f['status']]), 200);
        }
    }
    $roll = count(array_filter($d->students, static fn($s) => $s['class_id'] === 7));
    $maths = 0;
    foreach ($d->classes[10]['subjects'] as $sid) {
        $maths = $d->subjects[$sid]['teacher_id'] === $d->demoStaff ? $sid : $maths;
    }
    $pupils = array_keys(array_filter($d->students, static fn($s) => $s['class_id'] === 10));
    for ($n = 7; $n >= 0; $n--) {
        $did($d->moment($back($n), '07:4' . mt_rand(0, 9)), 'staffs', $teacher, 'Signed in', 'login');
        $did($d->moment($back($n), '08:1' . mt_rand(0, 9)), 'staffs', $teacher, 'Form submitted', 'academics/mark_attendance.php', $posted(['class_id' => 7, 'attendance_date' => $back($n), 'attendance' => range(1, $roll)]), 200);
        $did($d->moment($back($n), '08:3' . mt_rand(0, 9)), 'super-admin', $boss, 'Signed in', 'login');
        if ($n % 2 === 0) {
            $did($d->moment($back($n), '08:0' . mt_rand(0, 9)), 'admin', $head, 'Signed in', 'login');
        } else {
            $did($d->moment($back($n), '19:' . mt_rand(10, 50)), 'parent', ['id' => $d->demoParent, 'name' => $full($mum)], 'Signed in', 'login');
        }
    }
    foreach (array_slice($pupils, 0, 6) as $i => $sid) {
        $did($d->moment($back(4), '13:1' . $i), 'staffs', $teacher, 'Form submitted', 'assessments/save-marks.php',
            $posted(['class_id' => 10, 'subject_id' => $maths, 'student_id' => $sid, 'assessment_id' => 1, 'marks' => mt_rand(9, 20), 'session' => $d->session, 'term' => $d->term]), 200);
    }
    $did($d->moment($back(6), '10:20'), 'super-admin', $boss, 'Exported', 'export.php', 'list=students');
    $did($d->moment($back(5), '15:02'), 'super-admin', $boss, 'Backup downloaded', 'settings/backup.php', 'database=school');
    $did($d->moment($back(3), '11:48'), 'super-admin', $boss, 'Exported', 'export.php', $posted(['list' => 'invoices', 'session' => $d->session, 'term' => $d->term]));
    $did($d->moment($back(2), '09:33'), 'admin', $head, 'Form submitted', 'academics/timetable.php', $posted(['action' => 'slot_save', 'class_id' => 10, 'day' => 3, 'period_id' => 2, 'subject_id' => $maths, 'teacher_id' => $d->demoStaff]), 303);
    foreach ([[5, '20:15', 'parent', $others[5]], [1, '21:02', 'parent', $others[6]], [1, '21:03', 'parent', $others[6]]] as [$n, $time, $portal, $pid]) {
        $did($d->moment($back($n), $time), $portal, null, 'Sign-in failed', 'login', 'email=' . $d->parents[$pid]['email'], 401);
    }
    usort($log, static fn($a, $b) => strcmp($a['created_at'], $b['created_at']));
    $d->insert('activity_log', $log);
};
