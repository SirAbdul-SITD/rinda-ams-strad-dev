<?php
/**
 * A fee reminder to a whole family: everything their children owe in one message, at most once a day.
 * It goes the way school messages go (includes/message-send.php), so each parent's own choice of email, SMS and WhatsApp counts.
 *
 *   $done = fee_family_remind($pdo, $SCH, 12, ['email'], ['type' => 'super-admin', 'id' => 1, 'name' => 'Ade'], $currSession);
 *   // 'sent', 'today' (reminded before today), 'nothing' (owes nothing) or 'failed'
 */
require_once __DIR__ . '/fee-family.php';

if (!function_exists('fee_family_remind')) {
    /** [subject, body] of the reminder for these open lines. */
    function fee_remind_text(array $lines, array $SCH): array
    {
        $kids = [];
        foreach ($lines as $l) {
            $kids[$l['student']][] = '- ' . $l['label'] . ' (' . fee_term_words($l['session'] . '|' . $l['term']) . '): ' . fee_money($l['owed']);
        }
        $body = 'This is a friendly reminder that these school fees are still to be paid:';
        foreach ($kids as $name => $list) {
            $body .= "\n\n" . $name . "\n" . implode("\n", $list);
        }
        $body .= "\n\nTotal to pay: " . fee_money(array_sum(array_column($lines, 'owed')));
        $body .= "\n\nPlease pay to " . $SCH['bank_sentence'] . '. Use your child\'s name as the payment reference.';
        return ['Fee reminder', $body . "\n\nIf you have paid already, please send us the slip: in the parent portal open Fees and tap \"I have paid\". Thank you."];
    }

    /** When each parent was last reminded of fees: [parent id => 'Y-m-d H:i:s']. */
    function fee_reminded(PDO $pdo): array
    {
        try {
            return $pdo->query("SELECT parent_id, MAX(created_at) FROM parent_fee_notices WHERE kind = 'reminder' GROUP BY parent_id")->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable $e) {
            return []; // nobody was ever told anything
        }
    }

    function fee_family_remind(PDO $pdo, array $SCH, int $parentId, array $channels, array $sender, string $currSession): string
    {
        try {
            require_once __DIR__ . '/message-send.php';
            fee_ledger_ensure($pdo);
            $lines = fee_open_lines($pdo, $currSession, array_keys(fee_family_children($pdo, $parentId)));
            if (!$lines) {
                return 'nothing';
            }
            // The row that says "reminded today" is written first, under a lock: two people pressing Send at once write to nobody twice.
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT id FROM parents WHERE id = ? AND COALESCE(status, 1) = 1 FOR UPDATE');
            $st->execute([$parentId]);
            $there = (bool) $st->fetchColumn();
            $st = $pdo->prepare("SELECT COUNT(*) FROM parent_fee_notices WHERE parent_id = ? AND kind = 'reminder' AND created_at >= CURDATE()");
            $st->execute([$parentId]);
            if (!$there || $st->fetchColumn()) {
                $pdo->rollBack();
                return $there ? 'today' : 'failed';
            }
            [$subject, $body] = fee_remind_text($lines, $SCH);
            // Already read: the message itself rings the bell.
            $pdo->prepare("INSERT INTO parent_fee_notices (parent_id, student_id, invoice_id, kind, title, body, read_at) VALUES (?, 0, NULL, 'reminder', 'Fee reminder', ?, NOW())")
                ->execute([$parentId, 'Total to pay ' . fee_money(array_sum(array_column($lines, 'owed'))) . '.']);
            $mark = (int) $pdo->lastInsertId();
            $pdo->commit();

            $r = ['audience' => 'parents', 'ids' => [$parentId], 'subject' => $subject, 'body' => $body, 'channels' => $channels,
                'push' => ['Fee reminder', 'Please open the app to see your fees.', 'fees']];
            $done = msg_dispatch($pdo, $r, $sender, $SCH);
            if (($done['code'] ?? '') === 'low_balance') { // no money for the SMS: the rest still goes
                $done = msg_dispatch($pdo, ['channels' => array_values(array_diff($channels, ['sms']))] + $r, $sender, $SCH);
            }
            if (!$done['ok']) {
                error_log('fee_family_remind: ' . $done['message']);
                $pdo->prepare('DELETE FROM parent_fee_notices WHERE id = ?')->execute([$mark]); // our own row of a moment ago: it did not go out
                return 'failed';
            }
            return 'sent';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('fee_family_remind: ' . $e->getMessage());
            return 'failed';
        }
    }
}
