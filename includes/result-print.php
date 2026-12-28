<?php
/**
 * Printing (or "Save as PDF") the report card, the same on every portal's result
 * page. The remarks sit in a pop-up on screen, so they are printed under the
 * marks; menus, buttons and pop-ups are left out.
 */

function result_print_css(): string
{
    return '<style>
  @media print {
    .sidebar-left, .vertnav, .topnav, nav.navbar, .no-print, .modal, .modal-backdrop, .popup, main .btn { display: none !important; }
    .main-content, .wrapper main { margin: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: 0 !important; }
    tr, .result-remark { page-break-inside: avoid; }
    @page { size: A4; margin: 10mm; }
    .result-letterhead { display: flex !important; align-items: center; justify-content: center; gap: 14px; }
    .result-letterhead img { width: 64px; height: 64px; object-fit: contain; }
    .result-sum td, .result-sum th { padding: 4px 8px !important; }
  }
</style>';
}

function result_print_button(): string
{
    return '<span class="m-1"><button type="button" onclick="window.print()" class="btn mb-2 btn-outline-secondary"><span class="fe fe-printer mr-2"></span>Print</button></span>';
}

/** The school's address as typed in School & Term. */
function result_school_address(PDO $pdo): string
{
    return (string) $pdo->query('SELECT address FROM general_settings LIMIT 1')->fetchColumn();
}

/** On paper only. $logo: address of the school's logo. */
function result_print_heading($school, $termName, $session, $address = '', string $logo = ''): string
{
    $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    return '<div class="d-none d-print-block result-letterhead text-center mb-3">' . ($logo === '' ? '' : '<img src="' . $h($logo) . '" alt="">')
        . '<div><h3 class="mb-1">' . $h($school) . '</h3>' . (trim((string) $address) === '' ? '' : '<div>' . $h($address) . '</div>')
        . '<div>' . $h($termName) . ', ' . $h($session) . '</div></div></div>';
}

/**
 * Total, average and grade under the marks, on paper only (the standard printout; a school's own format prints its own).
 * The same figures as on the broadsheet. $position: also the place in class.
 */
function result_print_summary(PDO $pdo, $student, $classId, $session, $term, bool $past, bool $position, string $who = 'main'): string
{
    require_once __DIR__ . '/report-card.php';
    if (!is_array($student) || !(int) $classId || (rf_ready($pdo) && rf_for_class($pdo, (int) $classId))) {
        return '';
    }
    $f = rc_marks($pdo, (int) $student['id'], (int) $classId, (string) $session, (int) $term, $past, $who)['f'];
    if ($f['total'] === '') {
        return '';
    }
    $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $cells = ['Total' => $f['total'] . ' of ' . $f['total_possible'], 'Average' => $f['average'], 'Overall grade' => trim($f['grade'] . ' ' . ($f['grade_remark'] === '' ? '' : '(' . $f['grade_remark'] . ')'))]
        + ($position && $f['position'] !== '' ? ['Position' => $f['position'] . ' of ' . count(rc_class_stats($pdo, (int) $classId, (string) $session, (int) $term)['avg'])] : []);
    return '<table class="table table-bordered result-sum no-stack d-none d-print-table mt-2 mb-0"><tr>' . implode('', array_map(static fn($k, $v) => '<th>' . $h($k) . '</th><td>' . $h($v) . '</td>', array_keys($cells), $cells)) . '</tr></table>';
}

/** The remarks, shown on paper only. $info is the result_info row (or false). */
function result_print_remarks($info): string
{
    $out = '';
    foreach (['class_teacher' => "Class Teacher's Comment", 'islamiyya_teacher' => "Islamiyya Teacher's Comment",
        'primary_head' => "Head Of Primary's Comment", 'islamiyya_head' => "Head Of Islamiyya's Comment",
        'school_head' => 'Head Of School Comment'] as $k => $label) {
        $v = is_array($info) ? trim((string) ($info[$k] ?? '')) : '';
        if ($v !== '') {
            $out .= '<p class="result-remark mb-2"><strong>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . ':</strong> '
                . nl2br(htmlspecialchars($v, ENT_QUOTES, 'UTF-8')) . '</p>';
        }
    }
    return $out === '' ? '' : '<div class="col-md-12 d-none d-print-block mt-3">' . $out . '</div>';
}
