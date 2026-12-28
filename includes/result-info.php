<?php
/**
 * "Edit report card details" (days present, height, weight ...): reads and checks what was typed, the same in every portal.
 * Only what is new or changed is refused, so a record that already holds an odd value can still be saved.
 */
require_once __DIR__ . '/term-days.php';

if (!function_exists('result_info_read')) {
    /** A posted text as it is, without spaces around it; a typed 0 stays 0. */
    function result_info_text($v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    /**
     * @return array{0: array<string, string>, 1: ?string} the posted values by the name of their box, and what is wrong (null = fine)
     */
    function result_info_read(PDO $pdo, array $post): array
    {
        $in = [];
        foreach (['student_id', 'session', 'term', 'daysPresent', 'startHeight', 'startWeight', 'endHeight', 'endWeight', 'officeHeld', 'award', 'contributions'] as $k) {
            $in[$k] = result_info_text($post[$k] ?? '');
        }
        $st = $pdo->prepare('SELECT * FROM result_info WHERE student_id = ? AND session = ? AND term = ? LIMIT 1');
        $st->execute([(int) $in['student_id'], $in['session'], $in['term']]);
        $was = $st->fetch(PDO::FETCH_ASSOC) ?: [];

        if ($in['daysPresent'] !== '' && $in['daysPresent'] !== trim((string) ($was['days_present'] ?? ''))) {
            $open = term_days_opened($pdo, $in['session'], $in['term']);
            if (!preg_match('/^\d{1,3}$/', $in['daysPresent']) || (int) $in['daysPresent'] > 366) {
                return [$in, 'Days present must be a whole number, 0 or more.'];
            }
            $in['daysPresent'] = (string) (int) $in['daysPresent'];
            if ($open && (int) $in['daysPresent'] > $open) {
                return [$in, "Days present can't be more than $open: school opened $open days that term."];
            }
        }
        foreach (['startHeight' => ['start_height', 30, 250, 'Height', 'cm'], 'endHeight' => ['end_height', 30, 250, 'Height', 'cm'],
            'startWeight' => ['start_weight', 2, 250, 'Weight', 'kg'], 'endWeight' => ['end_weight', 2, 250, 'Weight', 'kg']] as $k => [$col, $lo, $hi, $name, $unit]) {
            if ($in[$k] === '' || $in[$k] === trim((string) ($was[$col] ?? ''))) {
                continue;
            }
            $n = str_replace(',', '.', $in[$k]);
            if (!preg_match('/^\d{1,4}(\.\d+)?$/', $n) || (float) $n < $lo || (float) $n > $hi) {
                return [$in, "$name must be a number from $lo to $hi $unit, or left empty."];
            }
            $in[$k] = rtrim(rtrim(number_format((float) $n, 1, '.', ''), '0'), '.');
        }
        return [$in, null];
    }
}
