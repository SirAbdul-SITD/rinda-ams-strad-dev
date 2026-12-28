<?php
// Staff, parents, pupils, subjects and who teaches what, and the four demo logins.
declare(strict_types=1);

return static function (DemoBuilder $d): void {
    // Names that go together: [boys, girls, family names, home states, religion].
    [$english, $eve] = [['David', 'Samuel', 'Daniel', 'Michael', 'Joshua', 'Peter', 'Gideon', 'Victor', 'Philip'], ['Grace', 'Esther', 'Ruth', 'Blessing', 'Deborah', 'Joy', 'Precious']];
    [$yoruba, $yorubaGirls] = [['Tobi', 'Kunle', 'Segun', 'Femi', 'Tunde', 'Ayo', 'Dayo', 'Wale'], ['Temi', 'Bisi', 'Kemi', 'Simi', 'Funke', 'Tola', 'Lola', 'Titi', 'Ireti']];
    $peoples = [
        [array_merge($yoruba, $english), array_merge($yorubaGirls, $eve), ['Adeyemi', 'Adebayo', 'Ogunleye', 'Fashola', 'Olawale', 'Akande', 'Afolabi', 'Oyelaran', 'Ajayi', 'Omotola'], ['Lagos', 'Ogun', 'Oyo', 'Osun'], 'Christianity'],
        [array_merge($yoruba, ['Yusuf', 'Ibrahim', 'Hassan', 'Musa', 'Wasiu', 'Jamiu', 'Taofeek', 'Bashir']), array_merge($yorubaGirls, ['Zainab', 'Aisha', 'Fatima', 'Rukayat', 'Maryam', 'Halima', 'Khadija', 'Latifat', 'Sherifat']), ['Balogun', 'Lawal', 'Salami', 'Bakare', 'Tijani', 'Sanusi'], ['Lagos', 'Ogun', 'Oyo', 'Osun'], 'Islam'],
        [array_merge(['Emeka', 'Ifeanyi', 'Chidi', 'Obinna', 'Uche', 'Kelechi', 'Ebuka', 'Nnamdi'], $english), array_merge(['Amara', 'Chioma', 'Ngozi', 'Ifeoma', 'Adaeze', 'Nneka', 'Chinwe', 'Ebele', 'Uju'], $eve),
            ['Okafor', 'Eze', 'Okonkwo', 'Nwosu', 'Obi', 'Chukwu', 'Nnaji', 'Igwe', 'Onuoha', 'Umeh', 'Azubuike', 'Ibe', 'Dike'], ['Anambra', 'Enugu', 'Imo'], 'Christianity'],
        [['Musa', 'Yusuf', 'Ibrahim', 'Sadiq', 'Bashir', 'Hassan', 'Umar', 'Aminu', 'Bello', 'Kabiru', 'Nasiru', 'Abdullahi', 'Salisu', 'Suleiman', 'Isa'], ['Zainab', 'Halima', 'Aisha', 'Fatima', 'Hauwa', 'Maryam', 'Khadija', 'Amina', 'Hadiza', 'Safiya', 'Nafisa', 'Rahama', 'Bilkisu', 'Ramatu', 'Asabe'],
            ['Danjuma', 'Abubakar', 'Garba', 'Mohammed', 'Sule', 'Aliyu', 'Idris', 'Yakubu', 'Shehu'], ['Kano', 'Kaduna', 'Plateau'], 'Islam'],
        [array_merge(['Osaze', 'Tamuno', 'Ubong', 'Preye', 'Edidiong'], $english), array_merge(['Efe', 'Ebi', 'Idara', 'Emem', 'Itohan'], $eve), ['Etim', 'Ekpo', 'Osagie', 'Akpan', 'Bassey'], ['Rivers', 'Edo', 'Akwa Ibom'], 'Christianity'],
    ];
    // Well-known people are not in this school.
    $famous = array_flip(['Peter Obi', 'Ebuka Obi', 'Michael Obi', 'Amina Mohammed', 'Tunde Bakare', 'Tobi Bakare', 'Tunde Fashola', 'Femi Adebayo', 'Ayo Adebayo', 'Dayo Adebayo', 'Samuel Adeyemi', 'Samuel Ajayi',
        'Bisi Akande', 'Lola Akande', 'Kemi Afolabi', 'Simi Ogunleye', 'Ibrahim Idris', 'Sadiq Abubakar', 'Obinna Nwosu', 'Uche Nwosu', 'Victor Umeh', 'Uche Nnaji', 'Emeka Okafor', 'Osaze Osagie', 'Musa Danjuma', 'Bello Shehu']);
    $people = static fn() => $peoples[$d->pick([0, 0, 0, 1, 1, 2, 2, 2, 3, 3, 4])];
    $used = [];
    /** A first name for this family that nobody has yet. */
    $call = static function (array $names, string $last) use ($d, &$used, $famous): string {
        $open = array_filter($names, static fn($n) => !isset($famous["$n $last"]));
        $first = $d->pick(array_filter($open, static fn($n) => !isset($used["$n $last"])) ?: $open);
        $used["$first $last"] = true;
        return $first;
    };
    $streets = ['Example Avenue', 'Palm Close', 'Garden Road', 'Orchid Street', 'Unity Crescent', 'Lakeside Way', 'Hilltop Road', 'Acacia Drive', 'Market Street', 'Sunrise Lane'];
    $areas = ['Ikeja, Lagos', 'Yaba, Lagos', 'Surulere, Lagos', 'Magodo, Lagos', 'Ogba, Lagos', 'Maryland, Lagos'];
    $address = static fn() => mt_rand(1, 98) . ' ' . $d->pick($streets) . ', ' . $d->pick($areas);
    $mail = static fn(string $f, string $l, int $n) => strtolower($f . '.' . $l . $n) . '@example.com';
    $phone = 100;

    // ---- Staff: [job, designation, department, pay, how many] ----
    $jobs = [['teacher', 2, 2, 135000, 14], ['teacher', 3, 2, 120000, 8], ['accountant', 4, 3, 150000, 1], ['librarian', 7, 2, 95000, 1], ['nurse', 6, 5, 110000, 1],
        ['driver', 5, 4, 75000, 3], ['cook', 8, 5, 70000, 2], ['security', 9, 6, 65000, 2], ['cleaner', 10, 6, 55000, 2]];
    $queue = [['Tolu', 'Adeyemi', 'Female', 'teacher', 2, 2, 145000, DEMO_LOGINS['staff'], false], ['Ngozi', 'Okafor', 'Female', 'admin', 1, 1, 280000, DEMO_LOGINS['admin'], false]];
    $used += ['Tolu Adeyemi' => true, 'Ngozi Okafor' => true, 'Kemi Balogun' => true];
    foreach ($jobs as [$job, $des, $dep, $pay, $n]) {
        for ($i = $job === 'teacher' && $des === 2 ? 1 : 0; $i < $n; $i++) {
            $man = in_array($job, ['driver', 'security'], true) || (!in_array($job, ['nurse', 'cook'], true) && $d->chance(40));
            $of = $people();
            $last = $d->pick($of[2]);
            $queue[] = [$call($of[$man ? 0 : 1], $last), $last, $man ? 'Male' : 'Female', $job, $des, $dep, $pay + 5000 * mt_rand(0, 5), null, $of[4] === 'Islam'];
        }
    }
    $rows = [];
    $degrees = ['B.Ed. Mathematics', 'B.Sc. (Ed.) Biology', 'B.A. (Ed.) English', 'NCE Primary Education', 'B.Sc. Physics, PGDE', 'B.A. History, PGDE', 'M.Ed. Curriculum Studies'];
    foreach ($queue as $i => [$f, $l, $g, $job, $des, $dep, $pay, $email, $muslim]) {
        $id = DemoBuilder::STAFF_BASE + 1 + $i;
        // Class teachers and the head have been here for all the terms on record.
        $months = mt_rand($des <= 2 ? 27 : 8, 96);
        $start = $d->today->modify("-$months months")->modify('monday this week')->format('Y-m-d');
        $worked = intdiv($months, 12) + mt_rand($job === 'admin' ? 9 : 1, 11);
        $born = $d->today->modify('-' . ((23 + $worked + mt_rand(0, 12)) * 365 + mt_rand(0, 360)) . ' days')->format('Y-m-d');
        if (isset([4 => 1, 15 => 1, 23 => 1][$i])) { // there is always a birthday coming up
            $born = substr($born, 0, 4) . $d->today->modify('+' . ($i + 1) . ' days')->format('-m-') . sprintf('%02d', min(28, (int) $d->today->modify('+' . ($i + 1) . ' days')->format('d')));
        }
        $office = in_array($job, ['teacher', 'admin', 'accountant', 'librarian', 'nurse'], true);
        $row = [
            'id' => $id, 'designation_id' => $des, 'department_id' => $dep, 'employment_date' => $start, 'first_name' => $f, 'last_name' => $l, 'gender' => $g,
            'profile_image' => 'demo-' . ($g === 'Male' ? 'm' . (1 + $i % 4) : 'f' . ($muslim ? 3 : [1, 2, 4][$i % 3])) . '.jpg',
            'dob' => $born, 'marital_status' => $d->pick(['Single', 'Married', 'Married']),
            'email' => $email ?? $mail($f, $l, $i + 1), 'mobile_number' => $d->phone($phone++), 'emergency_contact' => $d->phone($phone++),
            'current_address' => $a = $address(), 'permanent_address' => $a,
            'qualifications' => $id === $d->demoStaff ? $degrees[0] : ($job === 'admin' ? $degrees[6] : ($job === 'teacher' ? $d->pick($degrees) : ($office ? 'HND' : 'SSCE'))), 'experience' => $worked . ' year' . ($worked === 1 ? '' : 's'),
            'salary' => (float) $pay, 'contract_type' => $c = $office || $d->chance(60) ? 'Permanent' : 'Contract', 'bank_name' => 'Example Bank', 'account_name' => "$f $l", 'account_number' => sprintf('00000%05d', $id),
            'status' => 1, 'type' => $c, 'admin' => $job === 'admin' ? 1 : 0, 'password' => $email ? DemoBuilder::HASH_DEMO : DemoBuilder::HASH_NONE,
            // 3 = may use the staff portal
            'privilege' => $job === 'admin' ? 0 : 3, 'pension_pfa' => $office ? 'Example Pensions' : null, 'pension_pin' => $office ? sprintf('PEN1000%05d', $id) : null,
            'tax_id' => $office ? sprintf('TIN-%08d', $id) : null, 'annual_rent' => $office ? 50000.0 * mt_rand(8, 24) : null, 'must_change_password' => 0,
            'created_at' => $start . ' 09:00:00',
        ];
        $rows[] = $row;
        $d->staff[$id] = $row + ['job' => $job];
    }
    $d->insert('staffs', $rows);

    // ---- Super admins: the website's own main account keeps working, plus the demo one ----
    $cols = $d->pdo->query('SHOW COLUMNS FROM `' . DEMO_NEW . 'super_admin`')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($d->owners as $o) {
        $o = ['first_name' => 'Main', 'last_name' => 'Account'] + $o; // visitors see this name in the recent activity
        $d->insert('super_admin', array_intersect_key($o, array_flip($cols))); // this website may have columns the demo has not
        $d->demoSuper = max($d->demoSuper, (int) $o['id']);
    }
    $d->demoSuper++;
    $d->insert('super_admin', ['id' => $d->demoSuper, 'first_name' => 'Ade', 'last_name' => 'Bankole', 'email' => DEMO_LOGINS['super-admin'], 'type' => 'demo',
        'password' => DemoBuilder::HASH_DEMO, 'status' => 1, 'create_datetime' => $d->moment('-400 days', '09:00')]);

    // ---- Subjects: class teachers take nursery and primary, subject teachers take secondary ----
    $primary = ['English Language', 'Mathematics', 'Basic Science', 'Social Studies', 'Civic Education', 'Computer Studies', 'Creative Arts', 'Verbal Reasoning'];
    $plans = [
        1 => ['Letters and Sounds', 'Number Work', 'Rhymes and Stories', 'Colouring and Craft', 'Health Habits', 'Handwriting'],
        2 => $primary,
        4 => ['English Studies', 'Mathematics', 'Basic Science', 'Basic Technology', 'Social Studies', 'Civic Education', 'Business Studies', 'Computer Studies', 'Agricultural Science'],
        5 => ['English Language', 'Mathematics', 'Biology', 'Chemistry', 'Physics', 'Economics', 'Government', 'Civic Education', 'Literature in English'],
    ];
    $teachers = array_values(array_filter($d->staff, static fn($s) => $s['job'] === 'teacher'));
    $form = array_values(array_filter($teachers, static fn($s) => (int) $s['designation_id'] === 2)); // 14: one per class
    $spare = array_values(array_filter($teachers, static fn($s) => (int) $s['designation_id'] === 3));
    // The demo teacher has Primary 5; everyone else follows in order.
    $demo = array_shift($form);
    array_splice($form, 6, 0, [$demo]);
    $subjects = $links = $classTeachers = $history = [];
    $bySubject = [];
    $sid = 1;
    foreach (array_values($d->classes) as $i => $c) {
        $lead = $form[$i]['id'];
        $d->classes[$c['id']]['teacher_id'] = $lead;
        foreach ([1 => $form[$i], $spare[$i % count($spare)]] as $pos => $t) { // the class teacher and the assistant
            $classTeachers[] = ['teacher_id' => $t['id'], 'class_id' => $c['id'], 'pos' => $pos, 'modified_by' => 1];
            foreach ($d->terms as $term) {
                if ($t['employment_date'] <= $term['end']) {
                    $history[] = ['session' => $term['session'], 'term' => (string) $term['term'], 'class_id' => $c['id'], 'pos' => $pos, 'teacher_id' => $t['id'],
                        'teacher_name' => $t['first_name'] . ' ' . $t['last_name'], 'manual' => 0];
                }
            }
        }
        foreach ($plans[$c['section_id']] as $j => $name) {
            if ($c['section_id'] <= 2) {
                $who = $name === 'Computer Studies' ? $spare[7]['id'] : $lead;
            } else {
                // One teacher per subject across secondary; form teachers there share the load.
                $pool = array_merge(array_slice($spare, 0, 7), array_slice($form, 8));
                $who = $bySubject[$name] ??= $name === 'Mathematics' ? $demo['id'] : $pool[count($bySubject) % count($pool)]['id'];
            }
            $subjects[] = ['id' => $sid, 'subject' => $name, 'class_id' => (string) $c['id'], 'assigned' => (string) $who, 'modified_by' => 1, 'status' => 1];
            $links[] = ['teacher_id' => $who, 'subject_id' => $sid, 'modified_by' => 1];
            $d->subjects[$sid] = ['id' => $sid, 'subject' => $name, 'class_id' => $c['id'], 'teacher_id' => $who];
            $d->classes[$c['id']]['subjects'][] = $sid++;
        }
    }
    $d->insert('subjects', $subjects);
    $d->insert('assigned_subjects', $links);
    $d->insert('assigned_classes', $classTeachers);
    $d->insert('class_teacher_terms', $history);

    // ---- Families. First the demo parent: three children, one in the demo teacher's class ----
    $plan = [[7, 10, 3]]; // class ids
    $seats = [];
    foreach ($d->classes as $c) {
        $seats[$c['id']] = 16 + mt_rand(0, 3) - (in_array($c['id'], $plan[0], true) ? 1 : 0);
    }
    while (array_sum($seats)) {
        $size = min($d->pick([1, 1, 1, 2, 2, 3]), count(array_filter($seats)));
        arsort($seats);
        $open = array_keys(array_filter($seats));
        $kids = array_merge([$open[0]], $d->some(array_slice($open, 1), $size - 1));
        foreach ($kids as $k) {
            $seats[$k]--;
        }
        $plan[] = $kids;
    }
    $parents = $students = $family = [];
    $likes = ['Football and drawing', 'Reading and singing', 'Chess', 'Swimming', 'Painting', 'Music', 'Science experiments', 'Dancing'];
    $year = (int) substr($d->session, 0, 4);
    $n = 0;
    foreach ($plan as $i => $kids) {
        $pid = DemoBuilder::PARENT_BASE + 1 + $i;
        $of = $i ? $people() : $peoples[1];
        $last = $i ? $d->pick($of[2]) : 'Balogun';
        $mum = $i ? $d->chance(55) : true;
        $first = $i ? $call($of[$mum ? 1 : 0], $last) : 'Kemi';
        $home = $address();
        $state = $d->pick($of[3]);
        $row = [
            'id' => $pid, 'status' => 1, 'role' => $mum ? 'Mother' : 'Father', 'firstName' => $first, 'lastName' => $last,
            'email' => $i ? $mail($first, $last, $i) : DEMO_LOGINS['parent'], 'phoneNumber' => $tel = $d->phone($phone++), 'address' => $home, 'state' => 'Lagos', 'city' => 'Lagos', 'state_of_origin' => $state,
            'occupation' => $d->pick(['Trader', 'Engineer', 'Civil servant', 'Banker', 'Nurse', 'Lawyer', 'Tailor', 'Pharmacist', 'Architect', 'Caterer', 'Software developer', 'Lecturer']),
            'office_address' => $address(), 'ps' => null, 'password' => $i ? DemoBuilder::HASH_NONE : DemoBuilder::HASH_DEMO,
        ];
        foreach ($kids as $class) {
            $boy = $i ? $d->chance(50) : $class === 10;
            $name = $call($of[$boy ? 0 : 1], $last);
            $level = $d->classes[$class]['level'];
            $here = $i ? min($level, $d->pick([0, 1, 1, 2, 2, 3, 4])) : min($level, 3); // years since joining
            $id = DemoBuilder::STUDENT_BASE + ++$n;
            $joined = $year - $here;
            $kid = [
                'id' => $id, 'admission_no' => sprintf('RMS/%d/%04d', $joined, $n), 'firstName' => $name, 'lastName' => $last, 'gender' => $boy ? 'Male' : 'Female',
                'dob' => sprintf('%d-%02d-%02d', $year - 3 - $level, mt_rand(1, 12), mt_rand(1, 28)), 'init_class_id' => $class - $here, 'class_id' => $class, 'term' => 1, 'session' => $joined . '/' . ($joined + 1),
                'address' => $home, 'phoneNumber' => $tel, 'religion' => $of[4], 'email' => $mail($name, $last, 1000 + $n), 'city' => 'Lagos', 'state' => $state, 'country' => 'Nigeria',
                'height' => (92 + $level * 6 + mt_rand(-4, 4)), 'weight' => (14 + $level * 3 + mt_rand(-2, 4)), 'bloodGroup' => $d->pick(['O+', 'O+', 'A+', 'B+', 'AB+', 'O-']),
                'likes' => $d->pick($likes), 'dislikes' => $d->pick(['Loud noise', 'Waking up early', 'Okra soup', 'Losing at games']), 'health_info' => 'No known condition', 'disorder' => 'None',
                'allergies' => $d->chance(12) ? $d->pick(['Peanuts', 'Dust', 'Penicillin', 'Shellfish']) : 'None', 'status' => 1, 'join_date' => "$joined-09-" . mt_rand(14, 18),
                'photo' => 'demo-' . ($boy ? 'b' . (1 + $n % 8) : 'g' . ($of[4] === 'Islam' && $n % 3 === 0 ? 5 : [1, 2, 3, 4, 6, 7, 8][$n % 7])) . '.jpg', 'multiClass' => 0, 'password' => DemoBuilder::HASH_NONE,
                'pickup_name1' => "$first $last", 'pickup_relationship1' => $row['role'], 'pickup_number1' => $tel,
                'pickup_name2' => $d->pick($of[1]) . " $last", 'pickup_relationship2' => 'Aunt', 'pickup_number2' => $d->phone($phone++), 'modified_by' => 1,
                'create_datetime' => "$joined-08-20 10:00:00",
            ];
            $students[] = $kid;
            $family[] = ['parent_id' => $pid, 'student_id' => $id, 'relationship_type' => $row['role'], 'status' => 1, 'modified_by' => 1];
            $d->students[$id] = $kid + ['parent_id' => $pid, 'ability' => $i ? round(min(0.97, max(0.40, 0.68 + ($d->between(-1, 1) + $d->between(-1, 1)) * 0.15)), 3) : $d->pick([0.86, 0.79, 0.9]),
                'joined_level' => $level - $here];
            $children[$pid][] = $id;
        }
        $parents[] = $row;
        $d->parents[$pid] = $row + ['children' => $children[$pid]];
    }
    $d->insert('parents', $parents);
    $d->insert('students', $students);
    $d->insert('parent_student', $family);

    $d->insert('groups', [
        ['id' => 1, 'group' => 'Chess Club', 'range' => 'Primary 4 - JSS 3', 'fees' => '5000'], ['id' => 2, 'group' => 'Coding Club', 'range' => 'Primary 5 - SS 2', 'fees' => '15000'],
        ['id' => 3, 'group' => 'Choir', 'range' => 'Primary 1 - SS 3', 'fees' => '0'], ['id' => 4, 'group' => 'Football Team', 'range' => 'Primary 4 - SS 3', 'fees' => '8000'],
    ]);
};
