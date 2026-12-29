<?php
/**
 * Settings > Start next term: the steps to close this term and open the next one, each with its true state.
 * Everything here only reads. The term itself is changed by term_make_current() in term-change.php.
 */
require_once __DIR__ . '/term-change.php';
require_once __DIR__ . '/step-list.php';

if (!function_exists('next_term_after')) {
    /** From this many days before the end of the term the dashboard points to the page. */
    define('NEXT_TERM_NEAR', 21);

    /** The term after this one: ['session', 'term'], or null when the year's name cannot be read ("2026/2027"). */
    function next_term_after(PDO $pdo, string $session, int $term): ?array
    {
        if ($term < 3) {
            return ['session' => $session, 'term' => $term + 1];
        }
        if (preg_match('#^\s*(\d{4})/(\d{4})\s*$#', $session, $m)) {
            return ['session' => ((int) $m[1] + 1) . '/' . ((int) $m[2] + 1), 'term' => 1];
        }
        $st = $pdo->prepare('SELECT session FROM sessions WHERE session > ? ORDER BY session LIMIT 1');
        $st->execute([$session]);
        $next = $st->fetchColumn();
        return $next === false ? null : ['session' => (string) $next, 'term' => 1];
    }

    /** ['start', 'end'] of a term, or null when its dates are not set. */
    function next_term_dates(PDO $pdo, string $session, int $term): ?array
    {
        try {
            $st = $pdo->prepare('SELECT start_date, end_date FROM academic_terms WHERE session = ? AND term_id = ?');
            $st->execute([$session, $term]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return null; // no table of terms yet
        }
        return $r ? ['start' => substr((string) $r['start_date'], 0, 10), 'end' => substr((string) $r['end_date'], 0, 10)] : null;
    }

    function next_term_day(string $date): string
    {
        return date('j M Y', (int) strtotime($date));
    }

    /** Whole days from today to $date; less than 0 when it is past. */
    function next_term_days_to(string $date): int
    {
        return (int) round((strtotime($date) - strtotime(date('Y-m-d'))) / 86400);
    }

    /** For the dashboard and the bell: a line when the current term ends soon or is over, else null. */
    function next_term_attention(PDO $pdo): ?array
    {
        $r = $pdo->query('SELECT g.curr_session, g.term_id, t.end_date FROM general_settings g INNER JOIN academic_terms t ON t.session = g.curr_session AND t.term_id = g.term_id
                           WHERE t.end_date IS NOT NULL ORDER BY g.id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (!$r || ($days = next_term_days_to(substr((string) $r['end_date'], 0, 10))) > NEXT_TERM_NEAR) {
            return null;
        }
        $name = term_change_name('', (int) $r['term_id']);
        $day = next_term_day((string) $r['end_date']);
        return ['level' => $days < 0 ? 'warning' : 'info', 'icon' => 'calendar', 'count' => 1, 'href' => 'settings/next-term.php',
            'text' => $days < 0 ? "$name ended on $day. Start the next term when you are ready" : "$name ends " . ($days === 0 ? 'today' : "on $day") . '. See what is left to do'];
    }

    /** "3 pupils", "1 pupil" */
    function next_term_n(int $n, string $one, string $many = ''): string
    {
        return number_format($n) . ' ' . ($n === 1 ? $one : ($many ?: $one . 's'));
    }

    /** "JSS 1, JSS 2 and 3 more" */
    function next_term_names(array $names, int $max = 4): string
    {
        $names = array_values(array_map(static fn($n) => trim((string) $n), $names));
        $more = count($names) - $max;
        return $more > 0 ? implode(', ', array_slice($names, 0, $max)) . " and $more more" : implode(count($names) === 2 ? ' and ' : ', ', $names);
    }

    /** A report card has remarks and days present: pupils with a report card this term who miss one of them. */
    function next_term_remarks(PDO $pdo, string $session, int $term, array $reports): array
    {
        $st = $pdo->prepare('SELECT * FROM result_info WHERE session = ? AND term = ?');
        $st->execute([$session, $term]);
        $has = static fn($v): bool => trim((string) $v) !== '';
        $got = [];
        $head = false; // does this school write the head's remark at all?
        foreach ($st as $r) {
            $g = &$got[(int) $r['student_id']];
            $g ??= ['teacher' => false, 'days' => false, 'head' => false];
            $g['teacher'] = $g['teacher'] || $has($r['class_teacher']) || $has($r['islamiyya_teacher']);
            $g['days'] = $g['days'] || $has($r['days_present']);
            $g['head'] = $g['head'] || $has($r['primary_head']) || $has($r['school_head']) || $has($r['islamiyya_head']);
            $head = $head || $g['head'];
            unset($g);
        }
        $out = ['teacher' => 0, 'days' => 0, 'head' => 0];
        foreach ($reports as $id => $s) {
            if ((int) $s['status'] !== 1) {
                continue;
            }
            foreach ($out as $k => $_) {
                $out[$k] += ($k === 'head' && !$head) || !empty($got[$id][$k]) ? 0 : 1;
            }
        }
        return $out;
    }

    /** The steps to do before the change. $next: next_term_after(). $isOwner: may this account open Backup? */
    function next_term_close_steps(PDO $pdo, string $session, int $term, ?array $next, bool $isOwner): array
    {
        require_once __DIR__ . '/result-release.php';
        require_once __DIR__ . '/fee-totals.php';
        $here = term_change_name('', $term);
        $url = static fn(string $page, array $q = []) => '../' . $page . ($q ? '?' . http_build_query($q) : '');
        $one = static function (string $sql, array $args = []) use ($pdo) {
            $st = $pdo->prepare($sql);
            $st->execute($args);
            return $st->fetchColumn();
        };
        $steps = [];
        // A table that is not there yet leaves its step out; the page itself always opens.
        $try = static function (string $key, callable $step) use (&$steps): void {
            try {
                if ($s = $step()) {
                    $steps[$key] = $s + ['href' => '', 'button' => ''];
                }
            } catch (Throwable $e) {
                error_log("next term, $key: " . $e->getMessage());
            }
        };

        $reports = [];
        $try('marks', static function () use ($pdo, $session, $term, $here, $url, $one, &$reports) {
            $reports = release_reports($pdo, $session, $term);
            $s = ['title' => 'Marks and exam marks', 'href' => $url('assessments/release-results.php', ['session' => $session, 'term' => $term]), 'button' => 'See the list'];
            if (!$one('SELECT 1 FROM assessment_marks WHERE session = ? AND term = ? LIMIT 1', [$session, $term])) {
                return ['state' => 'todo', 'why' => "No marks have been entered for $here.", 'href' => $url('assessments/subjects.php'), 'button' => 'Enter marks'] + $s;
            }
            $gone = result_missing($pdo, $session, $term);
            $subjects = array_sum(array_map('count', $gone['subjects']));
            $pupils = count($gone['exam']);
            if (!$subjects && !$pupils) {
                return ['state' => 'done', 'why' => 'Every subject has marks and no exam mark is missing.', 'button' => 'Look'] + $s;
            }
            $what = array_filter([$subjects ? next_term_n($subjects, 'subject') . ' without marks' : '', $pupils ? next_term_n($pupils, 'pupil') . ' without an exam mark' : '']);
            return ['state' => 'todo', 'why' => ucfirst(implode(' and ', $what)) . '. A pupil without an exam mark gets no grade in that subject.'] + $s;
        });
        $try('remarks', static function () use ($pdo, $session, $term, $url, &$reports) {
            $s = ['title' => 'Remarks and days present', 'href' => $url('assessments/class-remarks.php'), 'button' => 'Fill in'];
            if (!$reports) {
                return ['state' => 'todo', 'why' => 'No pupil has a report card yet this term.'] + $s;
            }
            $m = next_term_remarks($pdo, $session, $term, $reports);
            $what = array_filter([$m['teacher'] ? next_term_n($m['teacher'], 'pupil has', 'pupils have') . " no class teacher's remark" : '',
                $m['head'] ? next_term_n($m['head'], 'pupil has', 'pupils have') . " no head teacher's remark" : '', $m['days'] ? next_term_n($m['days'], 'pupil has', 'pupils have') . ' no days present' : '']);
            return $what ? ['state' => 'todo', 'why' => implode(', ', $what) . '. They stay empty on the report card.'] + $s
                : ['state' => 'done', 'why' => 'Every report card has its remarks and days present.', 'button' => 'Look'] + $s;
        });
        $try('days', static function () use ($pdo, $here, $one) {
            $n = (int) $one('SELECT days_opened FROM general_settings ORDER BY id LIMIT 1');
            $s = ['title' => 'Days school opened', 'href' => 'index.php#days_opened', 'button' => $n ? 'Change' : 'Fill in'];
            return $n > 0 ? ['state' => 'done', 'why' => "School opened on $n days in $here. This is printed on report cards."] + $s
                : ['state' => 'todo', 'why' => "Report cards print how many days school opened in $here."] + $s;
        });
        $try('released', static function () use ($pdo, $session, $term, $url) {
            $s = ['title' => 'Results released to parents', 'href' => $url('assessments/release-results.php', ['session' => $session, 'term' => $term]), 'button' => 'Release results'];
            if (!release_ready($pdo) || !release_needed($pdo, $session, $term)) {
                return ['state' => 'none', 'why' => 'Parents see results as soon as marks are typed, so there is nothing to release.', 'button' => 'Look'] + $s;
            }
            $with = array_filter(release_classes($pdo, $session, $term), static fn($r) => $r['reports'] > 0);
            $wait = array_filter($with, static fn($r) => $r['released_at'] === null);
            if (!$with) {
                return ['state' => 'todo', 'why' => 'No class has results yet.'] + $s;
            }
            return $wait ? ['state' => 'todo', 'why' => 'Parents cannot see the results of ' . next_term_names(array_column($wait, 'class')) . ' yet.'] + $s
                : ['state' => 'done', 'why' => 'Parents can see the results of ' . (count($with) === 1 ? 'the class' : 'all ' . count($with) . ' classes') . '.', 'button' => 'Look'] + $s;
        });
        $try('debts', static function () use ($pdo, $session, $term, $here, $url) {
            $st = $pdo->prepare('SELECT i.student_id, i.amount, i.paid_amount, i.status FROM fees_invoices i INNER JOIN students s ON s.id = i.student_id WHERE i.session = ? AND i.term = ? AND ' . fee_invoice_shown_sql($pdo));
            $st->execute([$session, $term]);
            $sum = 0.0;
            $who = [];
            $any = false;
            foreach ($st as $i) {
                $any = true;
                if (($owed = fee_invoice_owed($i)) > 0) {
                    $sum += $owed;
                    $who[(int) $i['student_id']] = true;
                }
            }
            $new = is_file(__DIR__ . '/../super-admin/administration/debtors.php');
            $s = ['title' => 'Unpaid fees', 'href' => $new ? $url('administration/debtors.php') : $url('administration/invoices.php', ['session' => $session, 'term' => $term, 'who' => 'all']), 'button' => 'See who owes'];
            if (!$any) {
                return ['state' => 'todo', 'why' => "No invoices were made for $here.", 'href' => $url('administration/create-invoices.php', ['session' => $session, 'term' => $term]), 'button' => 'Create invoices'] + $s;
            }
            return $who ? ['state' => 'todo', 'why' => next_term_n(count($who), 'pupil owes', 'pupils owe') . ' ' . fee_money($sum, 0) . " on invoices of $here. You may go on: the debt stays with $here."] + $s
                : ['state' => 'done', 'why' => "Nobody owes fees for $here.", 'button' => 'Look'] + $s;
        });
        $try('backup', static function () use ($one, $isOwner) {
            $at = (string) $one("SELECT MAX(created_at) FROM activity_log WHERE action = 'Backup downloaded'");
            $days = $at === '' ? null : max(0, -next_term_days_to(substr($at, 0, 10)));
            $s = ['title' => 'Backup', 'href' => 'backup.php', 'button' => 'Make a backup'] + ($isOwner ? [] : ['locked' => 'Only the main super admin account can open this.']);
            return $days !== null && $days < 7 ? ['state' => 'done', 'why' => 'The last backup was downloaded on ' . next_term_day($at) . '.'] + $s
                : ['state' => 'todo', 'why' => ($days === null ? 'No backup has been downloaded yet.' : 'The last backup is from ' . next_term_day($at) . '.') . ' Keep a copy of everything before the new term.'] + $s;
        });

        if ($term === 3) {
            $try('preview', static function () use ($pdo, $session, $one, $url) {
                $s = ['title' => 'Who moves up', 'href' => $url('academics/promotion.php'), 'button' => 'Open the preview'];
                $at = next_term_promoted($pdo);
                if ($at !== null) {
                    return ['state' => 'done', 'why' => 'Students were promoted on ' . next_term_day($at) . '.', 'button' => 'Look'] + $s;
                }
                $seen = json_decode((string) ($one("SELECT value FROM app_settings WHERE name = 'promotion_preview'") ?: ''), true);
                if (is_array($seen) && ($seen['session'] ?? '') === $session) {
                    return ['state' => 'done', 'why' => 'The preview was opened on ' . next_term_day((string) $seen['at']) . '. Promote after the new year has started.', 'button' => 'Open it again'] + $s;
                }
                return ['state' => 'todo', 'why' => 'Check in the preview where each class goes. Promote only after the new year has started, so that report cards of this term keep their classes.'] + $s;
            });
            $try('year', static function () use ($pdo, $next) {
                $s = ['title' => 'Next academic year', 'href' => 'sessions.php', 'button' => 'Academic years'];
                if (!$next) {
                    return ['href' => 'next-term.php?part=close#addYear', 'button' => 'Add the year', 'state' => 'todo', 'why' => 'Add the next academic year, written like 2026/2027.'] + $s;
                }
                $st = $pdo->prepare('SELECT * FROM sessions WHERE session = ?');
                $st->execute([$next['session']]);
                $y = $st->fetch(PDO::FETCH_ASSOC);
                if (!$y || (int) $y['status'] !== 1) {
                    return ($y ? [] : ['href' => 'next-term.php?part=close#addYear', 'button' => 'Add the year']) + ['state' => 'todo', 'why' => $y ? "$next[session] is closed. Open it first." : "Add $next[session] with the day it starts and the day it ends."] + $s;
                }
                return trim((string) $y['start_date']) === '' || trim((string) $y['end_date']) === '' ? ['state' => 'todo', 'why' => "$next[session] is there, but its dates are missing."] + $s
                    : ['state' => 'done', 'why' => "$next[session] runs from " . next_term_day($y['start_date']) . ' to ' . next_term_day($y['end_date']) . '.', 'button' => 'Change'] + $s;
            });
            $try('classes', static function () use ($pdo, $url) {
                $rows = $pdo->query('SELECT TRIM(c.class) AS class, (SELECT COUNT(*) FROM subjects b WHERE b.class_id = c.id AND b.status = 1) AS n FROM classes c WHERE c.status = 1 ORDER BY c.section_id, c.class')->fetchAll(PDO::FETCH_ASSOC);
                $s = ['title' => 'Classes and subjects for the new year', 'href' => $url('academics/subjects.php'), 'button' => 'Subjects'];
                $none = array_column(array_filter($rows, static fn($r) => !$r['n']), 'class');
                return !$rows ? ['state' => 'todo', 'why' => 'There are no classes yet.', 'href' => $url('academics/classes.php'), 'button' => 'Classes'] + $s
                    : ($none ? ['state' => 'todo', 'why' => next_term_names($none) . (count($none) === 1 ? ' has' : ' have') . ' no subjects.'] + $s
                    : ['state' => 'done', 'why' => (count($rows) === 1 ? 'The class has' : 'All ' . count($rows) . ' classes have') . ' subjects. New ones can be added at any time.', 'button' => 'Look'] + $s);
            });
        }
        return $steps;
    }

    /** The promotion preview was opened in the Third Term: its step on Start next term is then done. */
    function next_term_preview_seen(PDO $pdo, string $session, int $term): void
    {
        if ($term === 3) {
            require_once __DIR__ . '/admin-permissions.php';
            admin_perm_ensure($pdo);
            $pdo->prepare("INSERT INTO app_settings (name, value) VALUES ('promotion_preview', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)")
                ->execute([json_encode(['session' => $session, 'at' => date('Y-m-d')], JSON_UNESCAPED_SLASHES)]);
        }
    }

    /** When the whole school was last promoted (not undone, in the last 8 months, as on the promotion page), or null. */
    function next_term_promoted(PDO $pdo): ?string
    {
        $st = $pdo->prepare("SELECT MAX(created_at) FROM student_promotion_batches WHERE mode = 'school' AND undone_at IS NULL AND created_at >= ?");
        $st->execute([date('Y-m-d H:i:s', strtotime('-8 months'))]);
        return $st->fetchColumn() ?: null;
    }

    /** The steps after the change, for the term that is current now. */
    function next_term_open_steps(PDO $pdo, string $session, int $term): array
    {
        require_once __DIR__ . '/student-portal.php';
        $here = term_change_name('', $term);
        $url = static fn(string $page, array $q = []) => '../' . $page . ($q ? '?' . http_build_query($q) : '');
        $one = static function (string $sql, array $args = []) use ($pdo) {
            $st = $pdo->prepare($sql);
            $st->execute($args);
            return $st->fetchColumn();
        };
        $steps = [];
        $try = static function (string $key, callable $step) use (&$steps): void {
            try {
                if ($s = $step()) {
                    $steps[$key] = $s + ['href' => '', 'button' => ''];
                }
            } catch (Throwable $e) {
                error_log("next term, $key: " . $e->getMessage());
            }
        };
        if ($term === 1) {
            $try('promote', static function () use ($pdo, $session, $one, $url) {
                if (!$one('SELECT 1 FROM assessment_marks WHERE session < ? LIMIT 1', [$session])) {
                    return null; // the school's first year here: nobody to move up
                }
                $s = ['title' => 'Promote students', 'href' => $url('academics/promotion.php'), 'button' => 'Promote students'];
                $at = next_term_promoted($pdo);
                return $at !== null ? ['state' => 'done', 'why' => 'Students were promoted on ' . next_term_day($at) . '.', 'button' => 'Look'] + $s
                    : ['state' => 'todo', 'why' => 'Do this before the invoices: fees go by the class a student is in.'] + $s;
            });
            $try('teachers', static function () use ($pdo, $url) {
                $none = $pdo->query('SELECT TRIM(c.class) FROM classes c WHERE c.status = 1 AND EXISTS (SELECT 1 FROM students s WHERE s.class_id = c.id AND s.status = 1)
                    AND NOT EXISTS (SELECT 1 FROM assigned_classes a INNER JOIN staffs t ON t.id = a.teacher_id AND t.status = 1 WHERE a.class_id = c.id AND a.pos = 1) ORDER BY c.section_id, c.class')->fetchAll(PDO::FETCH_COLUMN);
                $s = ['title' => 'Class teachers', 'href' => $url('academics/classes.php'), 'button' => 'Classes'];
                return $none ? ['state' => 'todo', 'why' => next_term_names($none) . (count($none) === 1 ? ' has' : ' have') . ' no class teacher.'] + $s
                    : ['state' => 'done', 'why' => 'Every class has a class teacher. Change them if they teach another class this year.', 'button' => 'Look'] + $s;
            });
        }
        $try('invoices', static function () use ($pdo, $session, $term, $here, $url, $one) {
            $s = ['title' => 'Invoices for ' . $here, 'href' => $url('administration/create-invoices.php', ['session' => $session, 'term' => $term]), 'button' => 'Create invoices'];
            $col = [1 => 'first_term', 2 => 'second_term', 3 => 'third_term'][$term];
            // Only students whose class has a fee for this term: the others get no invoice.
            $of = (int) $one("SELECT COUNT(*) FROM students s WHERE s.status = 1 AND s.class_id IN (SELECT f.class_id FROM compulsory_fees f WHERE f.$col > 0)");
            if (!$of) {
                return ['state' => 'todo', 'why' => "No fee is set for $here yet. Set the fees first, then make the invoices.", 'href' => $url('administration/fees.php'), 'button' => 'Set up fees'] + $s;
            }
            $none = (int) $one("SELECT COUNT(*) FROM students s WHERE s.status = 1 AND s.class_id IN (SELECT f.class_id FROM compulsory_fees f WHERE f.$col > 0)
                AND s.id NOT IN (SELECT i.student_id FROM fees_invoices i WHERE i.session = ? AND i.term = ? AND i.student_id IS NOT NULL)", [$session, $term]);
            if ($one("SELECT 1 FROM fees_invoices i WHERE i.session = ? AND i.term = ? AND NOT (i.status = 'Cancelled' AND i.amount = 0) LIMIT 1", [$session, $term]) === false) {
                $none = $of; // there are none, or all of them were cancelled
            }
            return $none ? ['state' => 'todo', 'why' => ($none === $of ? 'No student has an' : next_term_n($none, 'student has', 'students have') . ' ') . ($none === $of ? '' : 'no') . " invoice for $here yet. You see a preview first."] + $s
                : ['state' => 'done', 'why' => 'Every student whose class has a fee has an invoice.', 'button' => 'Look'] + $s;
        });
        $try('timetable', static function () use ($pdo, $one, $url) {
            $s = ['title' => 'Timetable', 'href' => $url('academics/timetable.php'), 'button' => 'Check the timetable'];
            if (!$one('SELECT 1 FROM timetable_periods LIMIT 1')) {
                return ['state' => 'todo', 'why' => 'The periods of the school day are not set up yet.', 'href' => $url('academics/timetable.php', ['view' => 'periods']), 'button' => 'Set up periods'] + $s;
            }
            $none = $pdo->query('SELECT TRIM(c.class) FROM classes c WHERE c.status = 1 AND EXISTS (SELECT 1 FROM students s WHERE s.class_id = c.id AND s.status = 1)
                AND NOT EXISTS (SELECT 1 FROM timetable_entries e WHERE e.class_id = c.id) ORDER BY c.section_id, c.class')->fetchAll(PDO::FETCH_COLUMN);
            return $none ? ['state' => 'todo', 'why' => next_term_names($none) . (count($none) === 1 ? ' has' : ' have') . ' no timetable.'] + $s
                : ['state' => 'done', 'why' => 'Every class has a timetable. It goes on as it is until you change it.', 'button' => 'Look'] + $s;
        });
        $try('pins', static function () use ($pdo, $one, $url) {
            $s = ['title' => 'Student PINs', 'href' => $url('academics/student-pins.php'), 'button' => 'Make PINs'];
            $on = sp_classes($pdo);
            if (!$on) {
                return ['state' => 'none', 'why' => 'The student portal is not open for any class, so students need no PIN.', 'href' => 'student-portal.php', 'button' => 'Student portal'] + $s;
            }
            $in = implode(',', $on);
            $none = (int) $one("SELECT COUNT(*) FROM students s WHERE s.status = 1 AND s.class_id IN ($in) AND NOT EXISTS (SELECT 1 FROM student_accounts a WHERE a.student_id = s.id)");
            return $none ? ['state' => 'todo', 'why' => next_term_n($none, 'student') . ' in the classes with the student portal cannot sign in yet.'] + $s
                : ['state' => 'done', 'why' => 'Every student in the classes with the student portal has a PIN.', 'button' => 'Look'] + $s;
        });
        $try('notice', static function () use ($pdo, $session, $term, $one, $url) {
            $s = ['title' => 'Tell parents when school resumes', 'href' => $url('administration/notice-board.php', ['ready' => 'resumption']), 'button' => 'Write the notice'];
            $d = next_term_dates($pdo, $session, $term);
            $from = date('Y-m-d', strtotime('-60 days', $d ? strtotime($d['start']) : time()));
            $at = $one("SELECT MAX(date_posted) FROM notices WHERE parents = 1 AND start_date >= ? AND CONCAT(subject, ' ', content) LIKE '%resum%' AND CONCAT(subject, ' ', content) LIKE ?", [$from, '%' . term_change_name('', $term) . '%']);
            return $at ? ['state' => 'done', 'why' => 'A notice about it was posted on ' . next_term_day($at) . '.', 'href' => $url('administration/notice-board.php'), 'button' => 'Look'] + $s
                : ['state' => 'todo', 'why' => 'The words are ready. You can change them before you post the notice.'] + $s;
        });
        return $steps;
    }

    /** The ready text for the notice board: ['subject', 'content', 'start', 'end']. */
    function next_term_notice(PDO $pdo, string $session, int $term): ?array
    {
        if ($session === '' || $term < 1 || $term > 3) {
            return null;
        }
        $name = term_change_name($session, $term);
        $d = next_term_dates($pdo, $session, $term);
        $day = $d ? date('l, j M Y', strtotime($d['start'])) : '(write the day here)';
        return ['subject' => "Resumption: $name", 'start' => date('Y-m-d'), 'end' => $d ? max(date('Y-m-d', strtotime($d['start'] . ' +7 days')), date('Y-m-d', strtotime('+7 days'))) : '',
            'content' => "Dear parents,\n\nSchool resumes for $name on $day." . ($d ? ' The term ends on ' . date('l, j M Y', strtotime($d['end'])) . '.' : '')
                . "\n\nPlease make sure that your child comes on the first day, in uniform and with all books. The fees for the term are in the parent portal, under Invoices.\n\nThank you."];
    }

    /**
     * Saves the dates of the term that comes next. Returns what is wrong, or ''.
     * Only this one row is written, and only when a person presses Save.
     */
    function next_term_save_dates(PDO $pdo, array $next, string $start, string $end): string
    {
        $ok = static function (string $d): bool {
            $x = DateTime::createFromFormat('Y-m-d', $d);
            return $x && $x->format('Y-m-d') === $d;
        };
        $name = term_change_name('', $next['term']);
        if (!$ok($start) || !$ok($end)) {
            return "$name needs both an opening and a closing date.";
        }
        if ($end <= $start) {
            return "$name closes before it opens.";
        }
        if (preg_match('#(\d{4})/(\d{4})#', $next['session'], $m) && ((int) substr($start, 0, 4) < (int) $m[1] || (int) substr($end, 0, 4) > (int) $m[2])) {
            return "These dates are not in $next[session]. Please check the year.";
        }
        $rows = $pdo->query('SELECT session, term_id, start_date, end_date FROM academic_terms WHERE start_date IS NOT NULL AND end_date IS NOT NULL ORDER BY start_date')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $order = [$r['session'], (int) $r['term_id']] <=> [$next['session'], $next['term']];
            $other = term_change_name($r['session'], (int) $r['term_id']);
            if ($order < 0 && substr($r['end_date'], 0, 10) >= $start) {
                return "$other ends on " . next_term_day($r['end_date']) . ". $name must open after that.";
            }
            if ($order > 0 && substr($r['start_date'], 0, 10) <= $end) {
                return "$other opens on " . next_term_day($r['start_date']) . ". $name must close before that.";
            }
        }
        $pdo->prepare('INSERT INTO academic_terms (session, term_id, start_date, end_date) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE start_date = VALUES(start_date), end_date = VALUES(end_date)')
            ->execute([$next['session'], $next['term'], $start, $end]);
        return '';
    }

    /** Why it is not yet the time to promote students, or null. ['level', 'text'] */
    function next_term_promotion_note(PDO $pdo, string $session, int $term): ?array
    {
        if ($session === '' || $term < 1) {
            return null;
        }
        $d = next_term_dates($pdo, $session, $term);
        if ($term === 3) {
            if ($d && $d['end'] >= date('Y-m-d')) {
                return ['warning', 'The Third Term is not over. It ends on ' . next_term_day($d['end']) . '. If you promote now, the report cards of this term are shown with the new classes.'];
            }
            return ['info', "The Third Term is still the current term. Start the new academic year first, then promote: the report cards of $session then keep their classes."];
        }
        // The start of a new year is the time to promote, also when the school began it late on this site.
        // (That a promotion was already made is said by the page itself.)
        $last = term_change_last($pdo);
        $began = $last && $last['to'] === "$session|1" && substr($last['from'], -2) === '|3' && next_term_days_to(substr((string) $last['at'], 0, 10)) > -60;
        if ($term === 1 && ($began || !$d || next_term_days_to($d['start']) > -60)) {
            return null;
        }
        return ['warning', 'The Third Term is not over. It is ' . term_change_name($session, $term) . ' now, and students normally move up after the Third Term.'];
    }
}
