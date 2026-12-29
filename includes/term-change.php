<?php
/**
 * Moving the school to another term. Settings > School & Term and Settings > Start next term both do it with these
 * functions, so that the days school opened stay with their own term and past results keep their class teachers.
 *
 * Only the settings row, the days beside the term dates and the saved class teacher names change. Marks, invoices and
 * attendance carry their own term and are never touched.
 */
require_once __DIR__ . '/term-days.php';
require_once __DIR__ . '/result-marks.php';
require_once __DIR__ . '/result-teacher.php';
require_once __DIR__ . '/admin-permissions.php';

if (!function_exists('term_change_name')) {
    /** The last change, kept in app_settings: {"from", "to", "days": [opened, closed] of the term that was left, "at", "by"} */
    define('TERM_CHANGE_LAST', 'term_moved');

    /** "First Term 2026/2027" */
    function term_change_name(string $session, int $term): string
    {
        return trim(([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$term] ?? 'Term ' . $term) . ' ' . $session);
    }

    /** The settings row's term, written "2026/2027|1". '' when the school has not chosen one yet. */
    function term_change_key(array $row): string
    {
        $session = (string) ($row['curr_session'] ?? '');
        $term = (int) ($row['term_id'] ?? 0);
        return trim($session) === '' || $term < 1 || $term > 3 ? '' : $session . '|' . $term;
    }

    /** First part, before anything is saved: what must be kept from the term that is ending. $row: the settings as they are now. */
    function term_change_begin(PDO $pdo, array $row, string $session, int $term): void
    {
        result_blank_from($pdo); // kept before the current term changes
        $oldSession = (string) ($row['curr_session'] ?? '');
        $oldTerm = (int) ($row['term_id'] ?? 0);
        if ($oldSession !== '' && $oldTerm > 0 && ($oldSession !== $session || $oldTerm !== $term)) {
            // Who teaches each class now is saved as the teachers of the term that is ending, so its results keep
            // them. This replaces every saved name for that term, including edited ones,
            // except those that were kept when the school came back to this term.
            class_teacher_record_term($pdo, $oldSession, $oldTerm, null, true);
            if (([$session, $term] <=> [$oldSession, $oldTerm]) < 0) {
                class_teacher_keep_term($pdo, $session, $term); // going back: its teachers were saved when it ended
            }
        }
    }

    /**
     * Second part, inside the transaction that saves the settings row: the days school opened and closed.
     * $ending: [opened, closed] just typed for the term that is ending ('' = not typed), or null.
     * Returns what to tell the person when the days could not be kept, or ''.
     */
    function term_change_days(PDO $pdo, array $row, string $session, int $term, ?array $ending, ?int $opened, ?int $closed): string
    {
        $lost = '';
        $oldSession = (string) ($row['curr_session'] ?? '');
        $oldTerm = (int) ($row['term_id'] ?? 0);
        if ($oldSession !== '' && $oldTerm > 0 && "$oldSession|$oldTerm" !== "$session|$term") {
            // The days typed so far stay with the term that is ending.
            $had = [$row['days_opened'] ?? null, $row['days_closed'] ?? null];
            if ($ending) {
                $had = [$ending[0] === '' ? $had[0] : (int) $ending[0], $ending[1] === '' ? $had[1] : (int) $ending[1]];
                $pdo->prepare('UPDATE academic_terms SET days_opened = COALESCE(?, days_opened), days_closed = COALESCE(?, days_closed) WHERE session = ? AND term_id = ?')
                    ->execute([$ending[0] === '' ? null : (int) $ending[0], $ending[1] === '' ? null : (int) $ending[1], $oldSession, $oldTerm]);
            }
            $pdo->prepare('UPDATE academic_terms SET days_opened = COALESCE(days_opened, ?), days_closed = COALESCE(days_closed, ?) WHERE session = ? AND term_id = ?')
                ->execute([$had[0], $had[1], $oldSession, $oldTerm]);
            $st = $pdo->prepare('SELECT COUNT(*) FROM academic_terms WHERE session = ? AND term_id = ?');
            $st->execute([$oldSession, $oldTerm]);
            if ((int) $had[0] > 0 && !$st->fetchColumn()) {
                $lost = ' ' . term_change_name($oldSession, $oldTerm) . ' has no term dates, so its ' . (int) $had[0] . ' days opened could not be kept with it. Type them under Earlier terms, with its dates.';
            }
        }
        $pdo->prepare('UPDATE academic_terms SET days_opened = ?, days_closed = ? WHERE session = ? AND term_id = ?')->execute([$opened, $closed, $session, $term]);
        return $lost;
    }

    /** Last part, once it is saved: remembers the change, so that it can be put back, and writes it in the activity log. */
    function term_change_done(PDO $pdo, array $row, string $session, int $term, int $userId, string $by): void
    {
        $from = term_change_key($row);
        if ($from === '' || $from === "$session|$term") {
            return;
        }
        try {
            admin_perm_ensure($pdo);
            $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)')->execute([TERM_CHANGE_LAST, json_encode(
                ['from' => $from, 'to' => "$session|$term", 'days' => [$row['days_opened'] ?? null, $row['days_closed'] ?? null], 'at' => date('Y-m-d H:i:s'), 'by' => $by],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            )]);
        } catch (Throwable $e) {
            error_log('term_change_done: ' . $e->getMessage()); // the term itself is changed
        }
        [$oldSession, $oldTerm] = explode('|', $from);
        activity_log($pdo, 'super-admin', $userId, $by, 'Current term changed', 'settings', term_change_name($oldSession, (int) $oldTerm) . ' to ' . term_change_name($session, $term));
    }

    /** The last change of term, or null. */
    function term_change_last(PDO $pdo): ?array
    {
        try {
            $v = json_decode((string) $pdo->query("SELECT value FROM app_settings WHERE name = '" . TERM_CHANGE_LAST . "'")->fetchColumn(), true);
        } catch (PDOException $e) {
            return null; // no settings table yet
        }
        return is_array($v) && preg_match('/^.+\|[123]$/', (string) ($v['from'] ?? '')) && preg_match('/^.+\|[123]$/', (string) ($v['to'] ?? '')) ? $v : null;
    }

    /**
     * Makes $session / $term the current term. $from: the current term the person saw ("2026/2027|1"). When it is
     * another one by now (a second click, or someone else was first), nothing changes.
     * @return array{0: string, 1: string} alert colour and sentence
     */
    function term_make_current(PDO $pdo, string $from, string $session, int $term, int $userId, string $by): array
    {
        $to = "$session|$term";
        $name = term_change_name($session, $term);
        $read = static fn(string $lock = ''): array => $pdo->query('SELECT * FROM general_settings ORDER BY id LIMIT 1' . $lock)->fetch(PDO::FETCH_ASSOC) ?: [];
        $moved = static fn(array $row): array => term_change_key($row) === $to
            ? ['info', "$name is already the current term."]
            : ['warning', 'The current term was changed by someone else in the meantime. Nothing was changed now. Please look again.'];
        $row = $read();
        if (term_change_key($row) !== $from || $from === '') {
            return $moved($row);
        }
        if ($from === $to || $term < 1 || $term > 3) {
            return ['info', "$name is already the current term."];
        }
        $st = $pdo->prepare('SELECT status FROM sessions WHERE session = ?');
        $st->execute([$session]);
        $open = $st->fetchColumn();
        if ($open === false || (int) $open !== 1) {
            return ['danger', $open === false ? "Add the academic year $session first." : "The academic year $session is closed. Open it first, under Academic Years."];
        }
        $last = term_change_last($pdo);
        $ready = term_days_ready($pdo);
        $closed = array_key_exists('days_closed', $row);
        term_change_begin($pdo, $row, $session, $term);
        try {
            $pdo->beginTransaction();
            $row = $read(' FOR UPDATE');
            if (term_change_key($row) !== $from) {
                $pdo->rollBack();
                return $moved($row);
            }
            // The days of the term that starts: its own when it had some, else empty.
            $days = [null, null];
            if ($ready) {
                $st = $pdo->prepare('SELECT days_opened, days_closed FROM academic_terms WHERE session = ? AND term_id = ?');
                $st->execute([$session, $term]);
                $days = array_values($st->fetch(PDO::FETCH_ASSOC) ?: $days);
            }
            if ($last && $last['from'] === $to && $last['to'] === $from) { // going back: a term without dates gets its days back too
                foreach ([0, 1] as $i) {
                    $days[$i] ??= isset($last['days'][$i]) ? (int) $last['days'][$i] : null;
                }
            }
            $days = array_map(static fn($d) => $d === null ? null : (int) $d, $days);
            $set = ['curr_session' => $session, 'curr_term' => term_change_name('', $term), 'term_id' => $term, 'days_opened' => $days[0]] + ($closed ? ['days_closed' => $days[1]] : []);
            $pdo->prepare('UPDATE general_settings SET ' . implode(' = ?, ', array_keys($set)) . ' = ? WHERE id = ?')->execute([...array_values($set), (int) $row['id']]);
            $lost = $ready ? term_change_days($pdo, $row, $session, $term, null, $days[0], $days[1])
                : ((int) ($row['days_opened'] ?? 0) > 0 ? ' The ' . (int) $row['days_opened'] . ' days school opened could not be kept with the old term: Settings, Database update has not been run yet.' : '');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('term_make_current: ' . $e->getMessage());
            return ['danger', 'The term could not be changed. Nothing was changed. Please try again.'];
        }
        term_change_done($pdo, $row, $session, $term, $userId, $by);
        return [$lost === '' ? 'success' : 'warning', "$name is now the current term." . $lost];
    }
}
