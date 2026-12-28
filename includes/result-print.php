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
    @page { margin: 10mm; }
  }
</style>';
}

function result_print_button(): string
{
    return '<span class="m-1"><button type="button" onclick="window.print()" class="btn mb-2 btn-outline-secondary"><span class="fe fe-printer mr-2"></span>Print</button></span>';
}

function result_print_heading($school, $termName, $session): string
{
    $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    return '<div class="d-none d-print-block text-center mb-3"><h3 class="mb-1">' . $h($school) . '</h3><div>'
        . $h($termName) . ', ' . $h($session) . '</div></div>';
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
