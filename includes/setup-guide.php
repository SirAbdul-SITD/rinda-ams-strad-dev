<?php
/**
 * "Set up your school": what a new school still has to fill in, in the right order, read from its own data.
 * Shown on the dashboard and in Settings from the first sign-in at an empty school until marks are entered, everything is
 * done or a person hides it. A school that already works with Rinda never sees it.
 *
 * Also setup_first(): one line on a page that cannot be used yet, with a link to what has to come first.
 */
require_once __DIR__ . '/step-list.php';

if (!function_exists('setup_guide_on')) {
    /** app_settings: "on" from the first sign-in at an empty school, "hidden" once a person hid it; no row = never. */
    define('SETUP_GUIDE', 'setup_guide');

    function setup_guide_value(PDO $pdo): ?string
    {
        try {
            $v = $pdo->query("SELECT value FROM app_settings WHERE name = '" . SETUP_GUIDE . "'")->fetchColumn();
        } catch (PDOException $e) {
            return null; // no settings table yet
        }
        return $v === false ? null : (string) $v;
    }

    function setup_guide_save(PDO $pdo, string $value): void
    {
        require_once __DIR__ . '/admin-permissions.php';
        admin_perm_ensure($pdo);
        $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)')->execute([SETUP_GUIDE, $value]);
    }

    /** Does this table have a row? When it cannot be read the answer is yes: rather no guide than a guide at a running school. */
    function setup_has(PDO $pdo, string $table): bool
    {
        try {
            return (bool) $pdo->query("SELECT 1 FROM `$table` LIMIT 1")->fetchColumn();
        } catch (PDOException $e) {
            return true;
        }
    }

    /** Is the guide shown? $first: from the dashboard, which starts it at a school without any student, mark or invoice. */
    function setup_guide_on(PDO $pdo, bool $first = false): bool
    {
        static $on = null;
        if ($on !== null && !$first) {
            return $on;
        }
        $v = setup_guide_value($pdo);
        if ($v === null && $first && !setup_has($pdo, 'students') && !setup_has($pdo, 'assessment_marks') && !setup_has($pdo, 'fees_invoices')) {
            try {
                setup_guide_save($pdo, $v = 'on');
            } catch (Throwable $e) {
                error_log('setup guide: ' . $e->getMessage());
            }
        }
        return $on = $v === 'on' && !setup_has($pdo, 'assessment_marks'); // marks: the school is running
    }

    /** All steps with their state; 'must' = cannot be skipped. Links are written from a page one folder inside super-admin. */
    function setup_guide_steps(PDO $pdo): array
    {
        require_once __DIR__ . '/school-logo.php';
        require_once __DIR__ . '/report-card.php';
        $SCH = school_info($pdo);
        $val = static function (string $sql, array $args = []) use ($pdo) {
            $st = $pdo->prepare($sql);
            $st->execute($args);
            return $st->fetchColumn();
        };
        $n = static fn(int $n, string $one, string $many = ''): string => number_format($n) . ' ' . ($n === 1 ? $one : ($many ?: $one . 's'));
        $steps = [];
        // $step: [done?, why, page, button]
        $add = static function (string $key, string $title, callable $step) use (&$steps): void {
            try {
                [$done, $why, $href, $button] = $step();
                $steps[$key] = ['title' => $title, 'state' => $done ? 'done' : 'todo', 'why' => $why, 'href' => $href, 'button' => $button,
                    'must' => in_array($key, ['year', 'school', 'term', 'classes'], true)];
            } catch (Throwable $e) {
                error_log("setup guide, $key: " . $e->getMessage()); // a table that is not there leaves its step out
            }
        };

        $add('year', 'Academic year', static function () use ($val) {
            $y = $val('SELECT session FROM sessions ORDER BY status DESC, session DESC LIMIT 1');
            return $y !== false ? [true, "$y is there.", '../settings/sessions.php', 'Change'] : [false, 'Add the year you are in now, such as 2026/2027. Everything else belongs to a year.', '../settings/setup-guide.php#addYear', 'Add the year'];
        });
        $add('school', 'School name, email and address', static function () use ($SCH) {
            $gone = array_keys(array_filter(['name' => $SCH['name'] === '', 'email' => $SCH['email'] === '', 'address' => $SCH['address'] === '']));
            return $gone ? [false, 'Still empty: ' . implode(', ', $gone) . '. They are printed on report cards, receipts and emails.', '../settings/index.php#school', 'Fill in'] : [true, $SCH['name'] . ', ' . $SCH['address'], '../settings/index.php#school', 'Change'];
        });
        $add('term', 'Current term and its dates', static function () use ($val) {
            $t = (int) $val('SELECT term_id FROM general_settings WHERE curr_session <> \'\' ORDER BY id LIMIT 1');
            $name = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$t] ?? '';
            $end = $val('SELECT t.end_date FROM academic_terms t INNER JOIN general_settings g ON g.curr_session = t.session AND g.term_id = t.term_id LIMIT 1');
            return $name === '' ? [false, 'Choose the term you are in now, and type the day it opens and the day it closes.', '../settings/index.php#term', 'Choose the term']
                : ($end ? [true, "$name, until " . date('j M Y', strtotime($end)) . '.', '../settings/index.php#term', 'Change'] : [false, "$name is chosen. Type the day it opens and the day it closes.", '../settings/index.php#term', 'Add the dates']);
        });
        $add('logo', 'School logo', static fn() => school_logo_neutral('super-admin') ? [false, 'It is shown on sign-in pages, receipts and report cards. A square picture is best.', '../settings/index.php#logo', 'Add the logo']
            : [true, 'Your logo is in place.', '../settings/index.php#logo', 'Change']);
        $add('classes', 'Sections and classes', static function () use ($val, $n) {
            $sections = (int) $val('SELECT COUNT(*) FROM sections');
            $classes = (int) $val('SELECT COUNT(*) FROM classes WHERE status = 1');
            return !$sections ? [false, 'First the sections of your school, such as Nursery, Primary and Junior Secondary.', '../academics/section.php', 'Add sections']
                : ($classes ? [true, $n($sections, 'section') . ' and ' . $n($classes, 'class', 'classes') . '.', '../academics/classes.php', 'Change'] : [false, $n($sections, 'section') . '. Now add the classes, such as Primary 1.', '../academics/classes.php', 'Add classes']);
        });
        $add('subjects', 'Subjects of each class', static function () use ($val, $n) {
            $classes = (int) $val('SELECT COUNT(*) FROM classes WHERE status = 1');
            $none = (int) $val('SELECT COUNT(*) FROM classes c WHERE c.status = 1 AND NOT EXISTS (SELECT 1 FROM subjects b WHERE b.class_id = c.id AND b.status = 1)');
            return !$classes || $none ? [false, $classes && $none < $classes ? $n($none, 'class has', 'classes have') . ' no subjects yet.' : 'Each class needs its own list of subjects.', '../academics/bulk-subjects.php', 'Add subjects']
                : [true, $n((int) $val('SELECT COUNT(*) FROM subjects WHERE status = 1'), 'subject') . ' in ' . $n($classes, 'class', 'classes') . '.', '../academics/subjects.php', 'Change'];
        });
        $add('staff', 'Staff', static function () use ($val, $n) {
            $staff = (int) $val('SELECT COUNT(*) FROM staffs WHERE status = 1');
            return $staff ? [true, $n($staff, 'person', 'people') . '.', '../hr/staffs.php', 'Staff directory']
                : (!$val('SELECT COUNT(*) FROM departments') ? [false, 'First add a department, such as Teaching. Then a designation, such as Class Teacher. Then the staff.', '../hr/department.php', 'Add a department']
                : (!$val('SELECT COUNT(*) FROM designations d INNER JOIN departments p ON p.id = d.department_id') ? [false, 'Now add a designation (a job title), such as Class Teacher. Then the staff.', '../hr/designation.php', 'Add a designation']
                : [false, 'Each person gets their own sign-in for the staff portal.', '../hr/add-staff.php', 'Add staff']));
        });
        $add('teachers', 'Class teachers', static function () use ($val, $n) {
            $classes = (int) $val('SELECT COUNT(*) FROM classes WHERE status = 1');
            $none = (int) $val('SELECT COUNT(*) FROM classes c WHERE c.status = 1 AND NOT EXISTS (SELECT 1 FROM assigned_classes a INNER JOIN staffs t ON t.id = a.teacher_id AND t.status = 1 WHERE a.class_id = c.id AND a.pos = 1)');
            return $classes && !$none ? [true, 'Every class has a class teacher.', '../academics/classes.php', 'Change']
                : [false, $classes && $none < $classes ? $n($none, 'class has', 'classes have') . ' no class teacher yet.' : 'A class teacher marks attendance and writes the remarks. Press Assign on the page of classes.', '../academics/classes.php', 'Choose class teachers'];
        });
        $add('subject-teachers', 'Subject teachers', static function () use ($val, $n) {
            $all = (int) $val('SELECT COUNT(*) FROM subjects b INNER JOIN classes c ON c.id = b.class_id AND c.status = 1 WHERE b.status = 1');
            $none = (int) $val('SELECT COUNT(*) FROM subjects b INNER JOIN classes c ON c.id = b.class_id AND c.status = 1 WHERE b.status = 1
                AND NOT EXISTS (SELECT 1 FROM staffs t WHERE t.status = 1 AND (t.id = b.assigned OR t.id IN (SELECT a.teacher_id FROM assigned_subjects a WHERE a.subject_id = b.id)))');
            return $all && !$none ? [true, 'Every subject has a teacher.', '../academics/bulk-teachers.php', 'Change']
                : [false, ($all && $none < $all ? $n($none, 'subject has', 'subjects have') . ' no teacher yet. ' : '') . 'A subject teacher enters the marks of that subject. A class teacher can enter all marks of the class, so skip this if your class teachers teach everything.', '../academics/bulk-teachers.php', 'Choose subject teachers'];
        });
        $add('marks', 'C.A.s, exam and grades', static function () use ($pdo, $val, $n) {
            $classes = (int) $val('SELECT COUNT(*) FROM classes WHERE status = 1');
            $none = (int) $val('SELECT COUNT(*) FROM classes c WHERE c.status = 1 AND NOT EXISTS (SELECT 1 FROM assessment_types t WHERE t.class_id = c.id)');
            // The C.A.s are typed first, so the step is not finished before the exam is there too (its name is always "Exams").
            $noExam = (int) $val("SELECT COUNT(*) FROM classes c WHERE c.status = 1 AND NOT EXISTS (SELECT 1 FROM assessment_types t WHERE t.class_id = c.id AND LOWER(TRIM(t.assessment_type)) = 'exams')");
            if ($classes && !$none && $noExam) {
                return [false, $n($noExam, 'class has', 'classes have') . ' C.A.s but no exam yet. Is there no exam in ' . ($noExam === 1 ? 'this class' : 'these classes') . '? Then press Not needed.', '../assessments/assessment-types.php', 'Add the exam'];
            }
            if ($classes && !$none) {
                require_once __DIR__ . '/mark-grid.php';
                if ($off = types_not_100($pdo)) { // the exam may be there, but no pupil can reach 100
                    $list = array_map(static fn($c, $t) => $c . ' (' . rtrim(rtrim(number_format($t, 2, '.', ''), '0'), '.') . ')', array_keys($off), $off);
                    return [false, 'The marks do not add up to 100 in ' . implode(', ', array_slice($list, 0, 4)) . (count($list) > 4 ? ' and ' . $n(count($list) - 4, 'more class', 'more classes') : '')
                        . '. Report cards count every subject out of 100.', '../assessments/assessment-types.php', 'Correct the marks'];
                }
            }
            return $classes && !$none ? [true, 'Every class has its C.A.s and exam. Check under Settings, Grading, that the grades are the ones you use.', '../assessments/assessment-types.php', 'Change']
                : [false, $classes && $none < $classes ? $n($none, 'class has', 'classes have') . ' no C.A. or exam yet.' : 'Say how each class is marked, for example two C.A.s of 20 and an exam of 60. Marks cannot be entered without it.', '../assessments/assessment-types.php', 'Set up marks'];
        });
        $add('format', 'Report card', static function () use ($pdo) {
            $on = rf_ready($pdo) && array_filter(rf_uses($pdo));
            return $on ? [true, 'Your own report card is in use.', '../assessments/result-format.php', 'Change'] : [false, 'Choose a ready-made report card and make it your own. Until then the usual one is used.', '../assessments/result-format.php', 'Choose one'];
        });
        $add('fees', 'Fees and bank account', static function () use ($val, $n, $SCH) {
            $of = (int) $val('SELECT COUNT(DISTINCT f.class_id) FROM compulsory_fees f INNER JOIN classes c ON c.id = f.class_id AND c.status = 1');
            return !$of ? [false, 'Type the school fees of each class for each term.', '../administration/bulk-fees.php', 'Set up fees']
                : (!$SCH['bank_set'] ? [false, 'Fees are set. Add the bank account that parents pay into.', '../settings/index.php#payments', 'Add the account'] : [true, 'Fees are set for ' . $n($of, 'class', 'classes') . ', and the bank account is there.', '../administration/fees.php', 'Change']);
        });
        $add('students', 'Students', static function () use ($val, $n) {
            $c = (int) $val('SELECT COUNT(*) FROM students WHERE status = 1');
            return $c ? [true, $n($c, 'student') . '.', '../academics/students.php', 'Students'] : [false, 'Bring in the whole school from one Excel list, or admit students one by one.', '../academics/import-students.php', 'Import students'];
        });
        $add('parents', 'Parents', static function () use ($val, $n) {
            $c = (int) $val('SELECT COUNT(*) FROM students WHERE status = 1');
            $none = (int) $val('SELECT COUNT(*) FROM students s WHERE s.status = 1 AND NOT EXISTS (SELECT 1 FROM parent_student p WHERE p.student_id = s.id AND p.status = 1)');
            return $c && !$none ? [true, 'Every student has a parent. Print their sign-in slips, so that each of them can sign in.', '../academics/parent-slips.php', 'Sign-in slips']
                : [false, $c ? $n($none, 'student has', 'students have') . ' no parent yet. Parents follow results and fees in their own portal.' : 'Parents follow results and fees in their own portal. The list of students can bring them in too.', $c ? '../academics/students.php' : '../academics/parents.php', $c ? 'Students' : 'Parents'];
        });
        $add('timetable', 'Periods of the school day', static function () use ($val, $n) {
            $c = (int) $val('SELECT COUNT(*) FROM timetable_periods');
            return $c ? [true, $n($c, 'period') . '. Fill in the week of each class when you are ready.', '../academics/timetable.php', 'Timetable'] : [false, 'Type when lessons and breaks start and end. The timetables are built on them.', '../academics/timetable.php?view=periods', 'Add periods'];
        });
        $add('web', 'Portal addresses and email', static function () use ($SCH) {
            $gone = array_intersect(['site_url', 'parent_portal_url', 'application_portal_url'], $SCH['not_set']);
            $mail = smtp_configured() || !in_array('mail', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true);
            return $gone ? [false, 'Emails to parents need the web addresses of your portals. Send yourself a test email too.', '../settings/index.php#payments', 'Fill in']
                : ($mail ? [true, 'The addresses are saved. Send yourself a test email to be sure.', '../settings/index.php#emailSending', 'Send a test'] : [false, 'Emails are not being sent yet. The page has a note for your website technician.', '../settings/index.php#emailSending', 'Look']);
        });
        return steps_mark($pdo, 'setup', $steps);
    }

    /** The card on the dashboard. */
    function setup_guide_card(array $steps): string
    {
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        [$key, $s] = steps_next($steps) ?? ['', null];
        if (!$s) {
            return '';
        }
        return '<section class="block mb-4" id="setupGuide"><header class="block-head"><h2>Set up your school</h2><a href="../settings/setup-guide.php">All steps</a></header><div class="block-body">'
            . steps_meter($steps) . '<p class="mt-3 mb-3"><strong>Next: ' . $h($s['title']) . '.</strong> ' . $h($s['why']) . '</p>'
            . '<a class="btn btn-primary" href="' . $h($s['href']) . '">' . $h($s['button']) . '</a></div></section>';
    }

    /**
     * A line for a page that needs something else first, or '' when it is there. $what: year, sections, classes, departments, designations or fees.
     * For super-admin pages one folder deep.
     */
    function setup_first(PDO $pdo, string $what): string
    {
        [$sql, $text, $href, $link] = [
            'year' => ['SELECT 1 FROM sessions LIMIT 1', 'Your school has no academic year yet. Add it first, then come back to this page.', '../settings/index.php#addYear', 'Add the academic year'],
            'sections' => ['SELECT 1 FROM sections LIMIT 1', 'A class belongs to a section, such as Nursery or Primary. Add your sections first.', '../academics/section.php', 'Add sections'],
            'classes' => ['SELECT 1 FROM classes WHERE status = 1 LIMIT 1', 'There are no classes yet. Add your classes first.', '../academics/classes.php', 'Add classes'],
            'departments' => ['SELECT 1 FROM departments LIMIT 1', 'A designation belongs to a department, such as Teaching. Add a department first.', '../hr/department.php', 'Add a department'],
            'designations' => ['SELECT 1 FROM designations d INNER JOIN departments p ON p.id = d.department_id LIMIT 1', 'Every staff member needs a designation (a job title), such as Class Teacher. Add one first.', '../hr/designation.php', 'Add a designation'],
            'fees' => ['SELECT 1 FROM compulsory_fees LIMIT 1', 'No fees are set yet, so there is nothing to invoice. Set up the fees first.', '../administration/fees.php', 'Set up fees'],
        ][$what];
        try {
            if ($pdo->query($sql)->fetchColumn()) {
                return '';
            }
        } catch (PDOException $e) {
            return '';
        }
        if (bursar_active() && !bursar_may($href)) { // not a page of theirs
            return '<div class="alert alert-info" id="setupFirst">' . $text . ' The main school account can do this.</div>';
        }
        return '<div class="alert alert-info" id="setupFirst">' . $text . ' <a class="alert-link" href="' . $href . '">' . $link . '</a></div>';
    }
}
