<?php
/** The school's own report card format, without what a student does not see: height, weight and health, fees and bank details. */
if (!function_exists('student_card_clean')) {
    function student_card_clean(array $set): array
    {
        $body = ['start_height', 'end_height', 'start_weight', 'end_weight'];
        // A school can type anything in a text block, such as the next term's bill or its account number.
        $money = '/\b(fees?|bills?|banks?|payments?|payable|account (no|number|name)|naira|ngn|sort code)\b|₦|(?<!\d)\d{10}(?!\d)/iu';
        $health = '/\b(height|weight|health|medical|blood group|genotype)\b/i';
        $no = static fn(string $t): bool => preg_match($money, $t) || preg_match($health, $t);
        foreach ($set['designs'] as &$d) {
            unset($d['trace']);
            foreach ($d['blocks'] as $i => &$b) {
                if ($b['t'] === 'text') {
                    $lines = preg_split('/\R/', $b['p']['text']);
                    $keep = array_filter($lines, static fn($l) => !$no($l) && !preg_match('/\{(' . implode('|', $body) . ')\}/', $l));
                    if (count($keep) < count($lines)) {
                        $b['p']['text'] = implode("\n", $keep);
                    }
                } elseif ($b['t'] === 'details') {
                    $b['p']['fields'] = array_values(array_filter($b['p']['fields'], static fn($f) => !in_array($f['k'], $body, true) && !$no($f['label'])));
                    if (!$b['p']['fields']) {
                        unset($d['blocks'][$i]);
                    }
                } elseif ($b['t'] === 'ratings' && $no($b['p']['grp'] . ' ' . $b['p']['title'])) {
                    unset($d['blocks'][$i]);
                }
            }
            unset($b);
            $d['blocks'] = array_values($d['blocks']);
        }
        unset($d);
        foreach ($set['cards'] as &$c) {
            $c['f'] = array_diff_key($c['f'], array_flip($body));
            $c['ratings'] = array_values(array_filter($c['ratings'], static fn($r) => !$no($r[0] . ' ' . $r[1])));
        }
        unset($c);
        return $set;
    }
}
