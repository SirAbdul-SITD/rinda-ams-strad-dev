<?php
/**
 * "Edit report card details" (days present, height, weight ...): reads and checks what was typed, the same in every portal.
 * Only what is new or changed is refused, so a record that already holds an odd value can still be saved.
 */
require_once __DIR__ . '/term-days.php';

if (!function_exists('result_info_read')) {
    /** Name of the box => column. */
    define('RESULT_INFO_COLUMNS', ['daysPresent' => 'days_present', 'startHeight' => 'start_height', 'startWeight' => 'start_weight', 'endHeight' => 'end_height',
        'endWeight' => 'end_weight', 'officeHeld' => 'office_held', 'award' => 'award', 'contributions' => 'contributions']);

    /** A posted text as it is, without spaces around it; a typed 0 stays 0. */
    function result_info_text($v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    /**
     * One save at a time for one pupil's details of a term: the table does not stop two people adding a row each.
     * Returns the lock's name for result_info_unlock(), '' on a server without locks (saves as before), null when it stayed busy.
     */
    function result_info_lock(PDO $pdo, $studentId, $session, $term): ?string
    {
        try {
            $lock = 'info_' . substr(md5((string) $pdo->query('SELECT DATABASE()')->fetchColumn()), 0, 8) . '_' . md5((int) $studentId . '|' . rtrim((string) $session) . '|' . (int) $term);
            $st = $pdo->prepare('SELECT GET_LOCK(?, 10)');
            $st->execute([$lock]);
            $got = (int) $st->fetchColumn();
            $st->closeCursor();
            return $got === 1 ? $lock : null;
        } catch (PDOException $e) {
            error_log('result_info_lock: ' . $e->getMessage());
            return '';
        }
    }

    function result_info_unlock(PDO $pdo, string $lock): void
    {
        try {
            if ($lock !== '') {
                $pdo->prepare('DO RELEASE_LOCK(?)')->execute([$lock]);
            }
        } catch (Throwable $e) {
            // the lock also ends with the connection
        }
    }

    /** For the save pages of one pupil: takes the lock and gives it back when the page ends. */
    function result_info_turn(PDO $pdo, $studentId, $session, $term): void
    {
        $lock = result_info_lock($pdo, $studentId, $session, $term);
        if ($lock) {
            register_shutdown_function('result_info_unlock', $pdo, $lock);
        }
    }

    /**
     * The form sends every box. $post['was'] holds them as they were when it was opened: a box the sender did not touch keeps
     * what is saved now, so nobody wipes what someone else has just typed (also on Class remarks).
     * @param bool $turn false when the caller holds the lock already
     * @return array{0: array<string, string>, 1: ?string} the posted values by the name of their box, and what is wrong (null = fine)
     */
    function result_info_read(PDO $pdo, array $post, bool $turn = true): array
    {
        $in = [];
        foreach (['student_id', 'session', 'term', 'daysPresent', 'startHeight', 'startWeight', 'endHeight', 'endWeight', 'officeHeld', 'award', 'contributions'] as $k) {
            $in[$k] = result_info_text($post[$k] ?? '');
        }
        if ($turn) {
            result_info_turn($pdo, $in['student_id'], $in['session'], $in['term']);
        }
        $st = $pdo->prepare('SELECT * FROM result_info WHERE student_id = ? AND session = ? AND term = ? LIMIT 1');
        $st->execute([(int) $in['student_id'], $in['session'], $in['term']]);
        $was = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        foreach ($was && is_array($post['was'] ?? null) ? RESULT_INFO_COLUMNS : [] as $k => $col) {
            if (is_string($post['was'][$k] ?? null) && trim($post['was'][$k]) === $in[$k]) {
                $in[$k] = trim((string) ($was[$col] ?? ''));
            }
        }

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
