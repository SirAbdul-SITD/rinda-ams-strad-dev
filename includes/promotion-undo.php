<?php
/**
 * Undo of a promotion (super-admin/academics/promotion.php): until when it is possible, and what was made in the new
 * classes since then. Undo puts the students back; marks, attendance and invoices stay with the new class, so the
 * page says how many there are before anyone confirms.
 *
 *   app_settings promotion_undo_days   days after a promotion that it can be undone; no row or 0 = no limit, as before
 */
declare(strict_types=1);

const PROMOTION_UNDO_DAYS = [0, 7, 14, 30, 60, 90];

if (!function_exists('promotion_undo_days')) {
    /** 0 = no limit. */
    function promotion_undo_days(PDO $pdo): int
    {
        try {
            return max(0, (int) $pdo->query("SELECT value FROM app_settings WHERE name = 'promotion_undo_days'")->fetchColumn());
        } catch (PDOException $e) {
            return 0; // no settings table yet
        }
    }

    /** Saves the limit. $was: what the person saw. False when someone else has changed it. */
    function promotion_undo_set(PDO $pdo, int $days, int $was): bool
    {
        require_once __DIR__ . '/admin-permissions.php';
        admin_perm_ensure($pdo); // the settings table
        $pdo->prepare("INSERT IGNORE INTO app_settings (name, value) VALUES ('promotion_undo_days', '0')")->execute();
        $st = $pdo->prepare("UPDATE app_settings SET value = ? WHERE name = 'promotion_undo_days' AND value = ?");
        $st->execute([(string) $days, (string) $was]);
        return $st->rowCount() > 0 || promotion_undo_days($pdo) === $days;
    }

    /**
     * May this promotion (a row of student_promotion_batches) still be undone? Returns
     * ['days' => limit, 'until' => last moment or null, 'over' => bool]. The clock is the one of the database, as created_at.
     */
    function promotion_undo_state(PDO $pdo, array $batch): array
    {
        $days = promotion_undo_days($pdo);
        if (!$days) {
            return ['days' => 0, 'until' => null, 'over' => false];
        }
        $st = $pdo->prepare('SELECT DATE_ADD(created_at, INTERVAL ' . $days . ' DAY) AS until, NOW() > DATE_ADD(created_at, INTERVAL ' . $days . ' DAY) AS over_now FROM student_promotion_batches WHERE id = ?');
        $st->execute([(int) $batch['id']]);
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: ['until' => null, 'over_now' => 1];
        return ['days' => $days, 'until' => $r['until'], 'over' => (bool) $r['over_now']];
    }

    /**
     * What was made since the promotion for its students in their new class:
     * ['marks' => [rows, students], 'attendance' => [..], 'invoices' => [.., .., amount]], and 'ok' false when it could not be counted.
     */
    function promotion_undo_made(PDO $pdo, int $batchId): array
    {
        require_once __DIR__ . '/fee-totals.php';
        // Only students whose class really changed; one row for each student and new class.
        $moved = '(SELECT DISTINCT l.student_id, l.new_class_id AS class_id, b.created_at AS since FROM student_promotion_log l JOIN student_promotion_batches b ON b.id = l.batch_id
            WHERE l.batch_id = ? AND l.new_class_id IS NOT NULL AND NOT (l.new_class_id <=> l.old_class_id)) m';
        $out = ['ok' => true];
        foreach ([
            'marks' => "SELECT COUNT(*), COUNT(DISTINCT x.student_id) FROM $moved JOIN assessment_marks x ON x.student_id = m.student_id AND x.class_id = m.class_id AND x.created_at >= m.since",
            'attendance' => "SELECT COUNT(*), COUNT(DISTINCT x.student_id) FROM $moved JOIN attendance x ON x.student_id = m.student_id AND x.class_id = m.class_id AND x.created_at >= m.since",
            // An invoice keeps only the time it was last changed. A cancelled one does not count.
            'invoices' => "SELECT COUNT(*), COUNT(DISTINCT i.student_id), COALESCE(SUM(i.amount), 0) FROM $moved JOIN fees_invoices i ON i.student_id = m.student_id AND i.class_id = m.class_id AND i.`updated_ on` >= m.since
                WHERE " . fee_invoice_shown_sql($pdo),
        ] as $k => $sql) {
            try {
                $st = $pdo->prepare($sql);
                $st->execute([$batchId]);
                $out[$k] = array_map('floatval', $st->fetch(PDO::FETCH_NUM));
            } catch (PDOException $e) {
                error_log('promotion_undo_made ' . $k . ': ' . $e->getMessage());
                $out[$k] = [0.0, 0.0, 0.0];
                $out['ok'] = false;
            }
        }
        return $out;
    }

    /** How many students the undo would really put back: those still exactly as this promotion left them. */
    function promotion_undo_back(PDO $pdo, int $batchId): int
    {
        $st = $pdo->prepare("SELECT COUNT(DISTINCT s.id) FROM student_promotion_log l JOIN students s ON s.id = l.student_id
            WHERE l.batch_id = ? AND ((l.field = 'class_id' AND s.class_id <=> l.new_class_id AND s.status <=> l.new_status)
                OR (l.field <> 'class_id' AND s.`2ndClass_id` <=> l.new_class_id AND s.multiClass <=> l.new_multi))");
        $st->execute([$batchId]);
        return (int) $st->fetchColumn();
    }

    /** The numbers as one word, sent back with the form: when they changed since, the person is asked again. */
    function promotion_undo_seen(array $made): string
    {
        return implode('-', [(int) $made['marks'][0], (int) $made['attendance'][0], (int) $made['invoices'][0], (int) round($made['invoices'][2] * 100), (int) $made['ok']]);
    }

    /** "1,204 marks of 112 students", ... for the warning; empty when nothing was made. */
    function promotion_undo_lines(array $made): array
    {
        $n = static fn(float $n, string $one, string $many): string => number_format($n) . ' ' . ($n == 1 ? $one : $many);
        $of = static fn(array $m): string => ' of ' . $n($m[1], 'student', 'students');
        $out = [];
        if ($made['marks'][0]) {
            $out[] = $n($made['marks'][0], 'mark', 'marks') . $of($made['marks']);
        }
        if ($made['attendance'][0]) {
            $out[] = $n($made['attendance'][0], 'day of attendance', 'days of attendance') . $of($made['attendance']);
        }
        if ($made['invoices'][0]) {
            $out[] = $n($made['invoices'][0], 'invoice', 'invoices') . $of($made['invoices']) . ', together ' . fee_money($made['invoices'][2]);
        }
        return $out;
    }

    /** Before the undo itself, in its transaction: '' when it may go on, else why not. */
    function promotion_undo_check(PDO $pdo, int $batchId, array $post): string
    {
        $state = promotion_undo_state($pdo, ['id' => $batchId]);
        if ($state['over']) {
            return 'This promotion can no longer be undone. ' . promotion_undo_over_text($state);
        }
        $made = promotion_undo_made($pdo, $batchId);
        if (($post['seen'] ?? '') !== promotion_undo_seen($made)) {
            return 'Nothing was undone, because more was entered in the new classes since you opened the page. Please look at the numbers again.';
        }
        return (promotion_undo_lines($made) || !$made['ok']) && ($post['sure'] ?? '') !== '1' ? 'Nothing was undone. Tick the box that you have read the warning first.' : '';
    }

    function promotion_undo_over_text(array $state): string
    {
        return 'It could be undone for ' . $state['days'] . ' days, until ' . date('j M Y, g:ia', (int) strtotime((string) $state['until'])) . '. The number of days is in Settings, Promotions.';
    }

    /** The question before an undo: what goes back, what stays behind, and the button. */
    function promotion_undo_card(PDO $pdo, array $batch, string $csrf): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $made = promotion_undo_made($pdo, (int) $batch['id']);
        $lines = promotion_undo_lines($made);
        $n = promotion_undo_back($pdo, (int) $batch['id']);
        $stay = max(0, (int) $batch['students_moved'] - $n);
        $out = '<section class="block" id="undo"><header class="block-head"><h2>Undo the promotion of ' . date('j M Y', (int) strtotime((string) $batch['created_at'])) . '?</h2></header><div class="block-body">'
            . '<p>' . ($n ? number_format($n) : 'No') . ($n <= 1 ? ' student goes' : ' students go') . ' back to the class they were in before.' . ($stay ? ' <strong>' . number_format($stay) . ($stay === 1 ? ' student stays' : ' students stay') . ' where they are</strong>, because their class was changed again since then.' : '') . '</p>';
        if ($lines || !$made['ok']) {
            $out .= '<div class="alert alert-danger" role="alert"><strong>Work was already done in the new classes since this promotion:</strong><ul class="my-2 pl-3"><li>' . implode('</li><li>', array_map($h, $lines ?: ['It could not be counted'])) . '</li></ul>'
                . ($lines && !$made['ok'] ? 'Some of it could not be counted. ' : '') . 'It is not deleted and it does not move back: it stays with the new classes, while the students are in their old ones. Report cards, registers and fees of this term can then look wrong. To put back only a few students, change their class on their own page instead.</div>';
        } else {
            $out .= '<p>No marks, attendance or invoices were made for them in the new classes since then.</p>';
        }
        return $out . '<form method="post" class="undo-form" data-ask="' . $h(($n ? 'Put ' . number_format($n) . ($n === 1 ? ' student' : ' students') . ' back in the old class?' : 'Mark this promotion as undone? No student goes back.') . ($lines ? ' ' . implode('; ', $lines) . ' stay with the new classes.' : '')) . '">'
            . '<input type="hidden" name="csrf_token" value="' . $h($csrf) . '"><input type="hidden" name="action" value="undo"><input type="hidden" name="batch_id" value="' . (int) $batch['id'] . '"><input type="hidden" name="seen" value="' . $h(promotion_undo_seen($made)) . '">'
            . ($lines || !$made['ok'] ? '<div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input" id="undoSure" name="sure" value="1" required><label class="custom-control-label" for="undoSure">I have read this. Undo the promotion all the same.</label></div>' : '')
            . '<div class="btn-row"><button type="submit" class="btn btn-danger">Undo the promotion</button><a class="btn btn-secondary" href="promotion.php">Leave it as it is</a></div></form></div></section>';
    }
}
