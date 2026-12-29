<?php
// The sign-ups of today on the pages of the school services, each with a way to take it back (dashboard/cancel-signup.php).
// The rules are in includes/service-signup.php.
require_once __DIR__ . '/own-service.php';
require_once __DIR__ . '/../../includes/service-signup.php';

if (!function_exists('parent_signup_block')) {
    function parent_signup_block(PDO $pdo, string $kind, int $parentId): string
    {
        $mine = service_signup_mine($pdo, $parentId, $kind);
        if (!$mine) {
            return '';
        }
        $out = '<section class="block" id="signedUpToday"><header class="block-head"><div><h2>Signed up today</h2><p>Made a mistake? You can cancel it today, as long as nothing is paid.</p></div></header><ul class="rows">';
        foreach ($mine as $g) {
            $out .= '<li><span class="row-main"><strong>' . ui_e($g['student']) . '</strong><small>' . ui_e(implode(' · ', array_filter([$g['what'], fee_money($g['amount'])]))) . '</small></span>'
                . '<a class="btn btn-outline-danger" href="cancel-signup.php?id=' . (int) $g['id'] . '" aria-label="Cancel the sign-up of ' . ui_e($g['student']) . '">Cancel sign-up</a></li>';
        }
        return $out . '</ul></section>';
    }
}
