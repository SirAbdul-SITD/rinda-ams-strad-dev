<?php
// The school itself: details, academic years, terms, sections, classes, departments and job titles.
declare(strict_types=1);

return static function (DemoBuilder $d): void {
    $cur = $d->current();
    $names = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
    $d->insert('general_settings', [
        'id' => 1, 'curr_session' => $d->session, 'curr_term' => $names[$d->term], 'term_id' => $d->term,
        'school_name' => 'Rinda Model School', 'days_opened' => count($d->schoolDays($cur['start'], $cur['end'])), 'user_accounts' => 'Active',
        'address' => '12 Example Avenue, Ikeja, Lagos', 'email' => 'office@example.com', 'days_closed' => 0,
        'bank_name' => 'Example Bank', 'bank_account_name' => 'Rinda Model School', 'bank_account_number' => '0123456789',
        'site_url' => $d->siteUrl, 'parent_portal_url' => $d->siteUrl === '' ? '' : $d->siteUrl . '/parent', 'application_portal_url' => $d->siteUrl === '' ? '' : $d->siteUrl . '/application',
        'mail_from_email' => '', 'notify_emails' => '', 'email_design' => 'classic', 'email_accent' => '#1b68ff',
        'email_footer' => 'Rinda Model School is a made-up school for trying Rinda.', 'application_fees' => '{"default":5000}', 'ca_best_count' => 4,
    ]);

    $years = [];
    foreach ([$d->prevSession, $d->session] as $i => $s) {
        $of = array_values(array_filter($d->terms, static fn($t) => $t['session'] === $s));
        $years[] = ['id' => $i + 1, 'session' => $s, 'status' => 1, 'start_date' => $of[0]['start'], 'end_date' => (new DateTimeImmutable(substr($s, 5) . '-07-23'))->modify('friday this week')->format('Y-m-d'), 'create_datetime' => substr($s, 0, 4) . '-08-10 09:00:00'];
    }
    $d->insert('sessions', $years);
    $terms = [];
    foreach ($d->terms as $t) {
        $terms[] = ['session' => $t['session'], 'term_id' => $t['term'], 'start_date' => $t['start'], 'end_date' => $t['end']];
    }
    // The term after this one, so that report cards can say when it begins.
    [$year, $next] = [(int) substr($d->session, 5), $d->term + 1];
    [$from, $to] = [2 => ["$year-01-08", "$year-04-01"], 3 => ["$year-04-27", "$year-07-23"], 4 => ["$year-09-14", "$year-12-11"]][$next];
    $terms[] = ['session' => $next === 4 ? $year . '/' . ($year + 1) : $d->session, 'term_id' => ($next - 1) % 3 + 1,
        'start_date' => (new DateTimeImmutable($from))->modify('monday this week')->format('Y-m-d'), 'end_date' => (new DateTimeImmutable($to))->modify('friday this week')->format('Y-m-d')];
    $d->insert('academic_terms', $terms);

    $rows = [];
    // The app takes section 3 for Islamiyyah classes, which this school does not have, so that number is left out.
    foreach ([1 => 'Nursery', 2 => 'Primary', 4 => 'Junior Secondary', 5 => 'Senior Secondary'] as $i => $s) {
        $d->sections[$i] = ['id' => $i, 'section' => $s];
        $rows[] = ['id' => $i, 'section' => $s, 'added_by' => '1', 'status' => 1];
    }
    $d->insert('sections', $rows);

    $rows = [];
    $list = ['Nursery 1' => 1, 'Nursery 2' => 1, 'Primary 1' => 2, 'Primary 2' => 2, 'Primary 3' => 2, 'Primary 4' => 2, 'Primary 5' => 2, 'Primary 6' => 2,
        'JSS 1' => 4, 'JSS 2' => 4, 'JSS 3' => 4, 'SS 1' => 5, 'SS 2' => 5, 'SS 3' => 5];
    foreach (array_keys($list) as $i => $c) {
        $d->classes[$i + 1] = ['id' => $i + 1, 'class' => $c, 'section_id' => $list[$c], 'level' => $i, 'teacher_id' => null, 'subjects' => []];
        $rows[] = ['id' => $i + 1, 'class' => $c, 'section_id' => (string) $list[$c], 'modified_by' => '1', 'marks' => null, 'status' => 1];
    }
    $d->insert('classes', $rows);

    $rows = $jobs = [];
    foreach (['Administration', 'Academics', 'Finance', 'Transport', 'Welfare', 'Security and Grounds'] as $i => $n) {
        $rows[] = ['id' => $i + 1, 'department' => $n, 'name' => $n, 'modified_by' => 1];
    }
    $d->insert('departments', $rows);
    foreach ([['Head Teacher', 1, 280000], ['Class Teacher', 2, 135000], ['Subject Teacher', 2, 120000], ['Accountant', 3, 150000], ['Driver', 4, 75000],
        ['School Nurse', 5, 110000], ['Librarian', 2, 95000], ['Cook', 5, 70000], ['Security Officer', 6, 65000], ['Cleaner', 6, 55000]] as $i => [$n, $dep, $pay]) {
        $jobs[] = ['id' => $i + 1, 'designation' => $n, 'name' => $n, 'department_id' => $dep, 'modified_by' => 1, 'salary' => $pay];
    }
    $d->insert('designations', $jobs);

    // What admins may do besides their usual work (Settings > Permissions).
    $rows = [];
    foreach (['edit_parents', 'assessment_types', 'grading', 'release_results', 'result_format', 'staff_files'] as $p) {
        $rows[] = ['name' => 'admin_perm_' . $p, 'value' => '1'];
    }
    $d->insert('app_settings', $rows);
};
