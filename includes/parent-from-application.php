<?php
/**
 * After an application is accepted: the father and the mother of its form, ready for Add parent
 * (super-admin/academics/add_parent.php?application=<reference>). Nothing is saved here: the office checks the
 * details and presses Add, or links a parent who is already on the list.
 */
declare(strict_types=1);

require_once __DIR__ . '/parent-children.php';
require_once __DIR__ . '/student-record.php';
require_once __DIR__ . '/application-documents.php';

if (!function_exists('parent_application')) {
    /**
     * The application with this reference, or null: ref, status, admitted, name (the child), child (the student record
     * as in parent_child_rows(), or null), people ['Father' => [...], 'Mother' => [...]].
     * A person: name, fields (as on Add parent), and match: the parent on the list with the same phone number or email
     * address, or null: id, name, active, by ('phone number' or 'email address'), linked (already a parent of the child).
     * $student: the child the page was opened for, otherwise the student made from this application (an older one: the same names and birth date).
     */
    function parent_application(PDO $pdo, string $ref, int $student = 0): ?array
    {
        $st = $pdo->prepare('SELECT * FROM applications WHERE ref = ? ORDER BY id LIMIT 1');
        $st->execute([$ref]);
        $a = $st->fetch(PDO::FETCH_ASSOC);
        if (!$a) {
            return null;
        }
        $v = static fn(string $k): string => trim((string) ($a[$k] ?? ''));
        $child = null;
        $admitted = $v('status') === 'Admitted';
        if ($admitted) {
            // Only a student who surely is this child: kept when admission was granted, or the only one with the same names and birth date.
            // Never a guess by name, because the parent sees the child's results and fees. Otherwise the office chooses the child.
            $id = $student > 0 ? $student : application_student($pdo, $a);
            $child = parent_child_rows($pdo, [$id])[$id] ?? null;
        }
        $people = [];
        foreach (['Father' => 'father_', 'Mother' => 'mother_'] as $as => $p) {
            $f = ['firstName' => $v($p . 'firstName'), 'lastName' => $v($p . 'lastName'), 'phoneNumber' => $v($p . 'number'), 'email' => $v($p . 'email'),
                'address' => $v('student_address'), 'state_of_origin' => $v($p . 'state'), 'occupation' => $v($p . 'job'), 'office_address' => $v($p . 'office'), 'ps' => $v($p . 'ps')];
            if (phone_tidy($f['phoneNumber'])[1] === '') {
                $f['phoneNumber'] = phone_tidy($f['phoneNumber'])[0];
            }
            $match = null;
            $by = '';
            if ($f['phoneNumber'] !== '' && ($match = phone_parents($pdo, $f['phoneNumber'])[0] ?? null)) {
                $by = 'phone number';
            } elseif ($f['email'] !== '' && ($match = parent_by_email($pdo, $f['email']))) {
                $by = 'email address';
            }
            $people[$as] = ['name' => trim($f['firstName'] . ' ' . $f['lastName']), 'fields' => $f, 'match' => $match ? ['id' => (int) $match['id'], 'name' => $match['name'] ?: 'A parent',
                'active' => (bool) $match['active'], 'by' => $by, 'linked' => $child && in_array((int) $match['id'], $child['parent_ids'], true)] : null];
        }
        return ['ref' => $v('ref'), 'status' => $v('status'), 'admitted' => $admitted, 'name' => trim($v('student_firstName') . ' ' . $v('student_lastName')), 'child' => $child, 'people' => $people];
    }

    /** The box above the form of Add parent: father and mother with what can be done for each. */
    function parent_application_box(array $app): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $rows = '';
        foreach ($app['people'] as $as => $p) {
            $f = $p['fields'];
            $m = $p['match'];
            $there = $p['name'] !== '' || $f['phoneNumber'] !== '' || $f['email'] !== '';
            $say = $there ? implode(', ', array_filter([$f['phoneNumber'], $f['email']])) ?: 'No phone number or email on the form' : 'Not on the application form';
            $do = '';
            if ($m && $m['linked']) {
                $do = '<span class="badge badge-success">On the list and linked</span>';
            } elseif ($m) {
                $do = $app['child'] && $m['active'] ? '<button type="button" class="btn btn-sm btn-primary app-link" data-parent="' . $m['id'] . '" data-name="' . $h($m['name']) . '" data-as="' . $as . '"' . (parent_same_name($p['name'], $m['name']) ? '' : ' data-ask="' . $h('The form says ' . ($p['name'] ?: 'no name') . ', but this ' . $m['by'] . ' belongs to ' . $m['name'] . '. Link ' . $m['name'] . ' to the child?') . '"') . '>Link ' . $h($m['name']) . '</button>'
                    : '<a class="btn btn-sm btn-outline-primary" href="parent.php?parent_id=' . $m['id'] . '">Open ' . $h($m['name']) . '</a>';
            }
            if ($there && !($m && $m['linked'])) {
                $do .= '<button type="button" class="btn btn-sm btn-outline-primary app-fill" data-as="' . $as . '" aria-pressed="false">Fill the form</button>';
            }
            $rows .= '<div class="flex-wrap"><span class="row-main" style="min-width:12rem"><strong>' . $as . ($p['name'] !== '' ? ': ' . $h($p['name']) : '') . '</strong><small>' . $h($say) . '</small>'
                . ($m && !$m['linked'] ? '<small>' . $h($m['name']) . ' is already on the parents list with this ' . $m['by'] . ($m['active'] ? '.' : ', but the account is inactive.') . '</small>' : '') . '</span><span class="btn-row">' . $do . '</span></div>';
        }
        return '<section class="block mb-4" id="fromApplication"><header class="block-head"><h2>From the application of ' . $h($app['name'] ?: $app['ref']) . '</h2><a href="application-status.php?ref=' . $h(rawurlencode($app['ref'])) . '">Open the application</a></header>'
            . '<div class="rows">' . $rows . '</div></section>';
    }
}
