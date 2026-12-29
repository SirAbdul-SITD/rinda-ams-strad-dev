<?php
/**
 * What a club has beside its own tables: the fee for a term, who was billed for it, and the name of the old list
 * "Student Groups" it came from. Used by includes/clubs-ui.php and super-admin/administration/club-fees.php.
 *
 * Clubs (with members) and groups (`groups`: a name, classes and a fee as text, no members) stay in their own tables.
 * They are shown on one page as two kinds. A group becomes a club only when the office presses the button for it; the
 * row of the group is kept as it is, and club_extra.group_id remembers which club it is now.
 *
 * Nobody is billed on their own. club_fee_bill() makes the invoices through bill_students_run(), as Bill Students does,
 * and club_bills keeps who was billed in which term, so the same member is never billed twice, also under a new club name.
 */
declare(strict_types=1);

if (!function_exists('clubs_have')) {
    /** Are the tables of the clubs there? A school that never had the student portal has none. */
    function clubs_have(PDO $pdo, bool $again = false): bool
    {
        static $have = null;
        if ($have === null || $again) {
            try {
                $pdo->query('SELECT 1 FROM clubs LIMIT 1')->fetchAll();
                $pdo->query('SELECT 1 FROM club_members LIMIT 1')->fetchAll();
                $have = true;
            } catch (PDOException $e) {
                $have = false;
            }
        }
        return $have;
    }

    /** Makes the two club tables where they are missing. Before a club is saved, never inside a transaction. */
    function clubs_make(PDO $pdo): void
    {
        if (!clubs_have($pdo)) {
            $sql = require __DIR__ . '/student-tables.php';
            $pdo->exec($sql['clubs']);
            $pdo->exec($sql['club_members']);
            clubs_have($pdo, true);
        }
    }

    /** Are club_extra and club_bills there? Only looks, so any page may ask. */
    function club_extra_ready(PDO $pdo, bool $again = false): bool
    {
        static $ready = null;
        if ($ready === null || $again) {
            try {
                $pdo->query('SELECT 1 FROM club_extra LIMIT 1')->fetchAll();
                $pdo->query('SELECT 1 FROM club_bills LIMIT 1')->fetchAll();
                $ready = true;
            } catch (PDOException $e) {
                $ready = false;
            }
        }
        return $ready;
    }

    function club_extra_ensure(PDO $pdo): void
    {
        if (club_extra_ready($pdo)) {
            return;
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS club_extra (
            club_id INT NOT NULL PRIMARY KEY,
            fee DECIMAL(12,2) NULL,
            group_id INT NULL,
            updated_by VARCHAR(150) NOT NULL DEFAULT '',
            updated_at DATETIME NOT NULL,
            UNIQUE KEY uq_group (group_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS club_bills (
            id INT AUTO_INCREMENT PRIMARY KEY,
            club_id INT NOT NULL,
            student_id INT NOT NULL,
            session VARCHAR(60) NOT NULL,
            term INT NOT NULL,
            invoice_id INT NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            made_by VARCHAR(150) NOT NULL DEFAULT '',
            made_at DATETIME NOT NULL,
            UNIQUE KEY uq_bill (club_id, student_id, session, term),
            KEY idx_invoice (invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        club_extra_ready($pdo, true);
    }

    /** [club id => ['fee' => money or null, 'group_id' => id or null]] of the clubs that have something here. */
    function club_extra_all(PDO $pdo): array
    {
        $out = [];
        if (club_extra_ready($pdo)) {
            foreach ($pdo->query('SELECT club_id, fee, group_id FROM club_extra')->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[(int) $r['club_id']] = ['fee' => $r['fee'] === null ? null : (float) $r['fee'], 'group_id' => $r['group_id'] === null ? null : (int) $r['group_id']];
            }
        }
        return $out;
    }

    /** The fee of a club for one term, 0.0 for none. */
    function club_fee(PDO $pdo, int $clubId): float
    {
        return (float) (club_extra_all($pdo)[$clubId]['fee'] ?? 0);
    }

    /** "₦5,000", or "₦5,000.50" */
    function club_money(float $v): string
    {
        return '₦' . number_format($v, abs($v - round($v)) < 0.005 ? 0 : 2);
    }

    /** Typed money ("₦5,000") as a number; null when it is not an amount. */
    function club_money_typed(string $v): ?float
    {
        $v = str_ireplace(['₦', 'NGN', ',', ' '], '', trim($v));
        return preg_match('/^\d{1,9}(\.\d{1,2})?$/D', $v) ? (float) $v : null;
    }

    /** Saves the fee. $was: the fee the person saw. Returns '' or why not. */
    function club_fee_save(PDO $pdo, int $clubId, ?float $fee, float $was, string $by): string
    {
        club_extra_ensure($pdo);
        $pdo->beginTransaction();
        try {
            $pdo->prepare('SELECT id FROM clubs WHERE id = ? FOR UPDATE')->execute([$clubId]);
            $now = club_fee($pdo, $clubId);
            if (abs($now - $was) >= 0.005) {
                $pdo->rollBack();
                return 'Someone else has just changed this fee to ' . ($now > 0 ? club_money($now) : 'no fee') . '. Nothing was saved.';
            }
            $pdo->prepare('INSERT INTO club_extra (club_id, fee, updated_by, updated_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE fee = VALUES(fee), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)')
                ->execute([$clubId, $fee, mb_substr($by, 0, 150), date('Y-m-d H:i:s')]);
            $pdo->commit();
            return '';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // ---------- Billing the members ----------

    /** What the invoice says: "Chess club fee". */
    function club_fee_item(string $club): string
    {
        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $club)), 0, 240) . ' fee';
    }

    /** Active members of a club: ids. */
    function club_member_ids(PDO $pdo, int $clubId): array
    {
        $st = $pdo->prepare("SELECT m.student_id FROM club_members m JOIN students s ON s.id = m.student_id AND s.status = 1 WHERE m.club_id = ? AND m.status = 'member'");
        $st->execute([$clubId]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * The members for one term, as rows of bill_students_plan() with 'state':
     *   bill       has no invoice for this club and term yet
     *   billed     has one ('invoice' => its row): made here, or by hand with the name of the club
     *   cancelled  had one that was cancelled: not made again here, Bill Students can
     * Empty when the club has no members, or the school has no current term yet.
     */
    function club_fee_plan(PDO $pdo, array $club, string $year, int $term): array
    {
        require_once __DIR__ . '/bill-students.php';
        $ids = club_member_ids($pdo, (int) $club['id']);
        if (!$ids || $year === '' || $term < 1 || $term > 3) {
            return [];
        }
        $mine = [];
        if (club_extra_ready($pdo)) {
            $st = $pdo->prepare('SELECT b.student_id, i.id, i.type, i.amount, i.paid_amount, i.status FROM club_bills b JOIN fees_invoices i ON i.id = b.invoice_id WHERE b.club_id = ? AND b.session = ? AND b.term = ?');
            $st->execute([(int) $club['id'], $year, $term]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $mine[(int) $r['student_id']] = $r;
            }
        }
        $named = bill_students_billed($pdo, $ids, $year, $term);
        $rows = bill_students_plan($pdo, $ids, ['item' => club_fee_item((string) $club['name']), 'amount' => club_fee($pdo, (int) $club['id'])], $year, $term);
        foreach ($rows as &$r) {
            $id = (int) $r['student_id'];
            $r['state'] = 'bill';
            $r['invoice'] = null;
            foreach ([club_fee_item((string) $club['name']), (string) $club['name']] as $name) {
                $n = $named[$id . '|' . fee_name_key($name)] ?? null;
                if ($n && $n['n']) {
                    [$r['state'], $r['invoice']] = ['billed', end($n['rows'])];
                } elseif ($n && $n['cancelled'] && $r['state'] === 'bill') {
                    $r['state'] = 'cancelled';
                }
            }
            if (isset($mine[$id]) && $r['state'] !== 'billed') {
                [$r['state'], $r['invoice']] = fee_invoice_cancelled($mine[$id]) ? ['cancelled', null] : ['billed', $mine[$id]];
            }
        }
        unset($r);
        return $rows;
    }

    /** Makes the invoices of the members in $seen (bill_students_seen). As bill_students_run(), which it uses. */
    function club_fee_bill(PDO $pdo, array $club, array $seen, string $year, int $term, int $userId, string $userName): array
    {
        require_once __DIR__ . '/bill-students.php';
        club_extra_ensure($pdo);
        $id = (int) $club['id'];
        $fee = club_fee($pdo, $id);
        if ($fee <= 0) {
            throw new RuntimeException('This club has no fee now. Nothing was created.');
        }
        $open = null; // who may still be billed, read again while nobody else can make invoices
        $keep = $pdo->prepare('INSERT INTO club_bills (club_id, student_id, session, term, invoice_id, amount, made_by, made_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        return bill_students_run($pdo, $seen, ['item' => club_fee_item((string) $club['name']), 'amount' => $fee], $year, $term, $userId, $userName,
            static function (array $r) use ($pdo, $club, $year, $term, &$open): bool {
                $open ??= array_flip(array_column(array_filter(club_fee_plan($pdo, $club, $year, $term), static fn($x) => $x['state'] === 'bill'), 'student_id'));
                return isset($open[$r['student_id']]);
            },
            static fn(array $r, int $invoice) => $keep->execute([$id, (int) $r['student_id'], $year, $term, $invoice, $r['amount'], mb_substr($userName, 0, 150), date('Y-m-d H:i:s')]));
    }

    // ---------- The old list "Student Groups" ----------

    /** Every group by name: [id => row]. Empty when the school has no such table. */
    function club_groups(PDO $pdo): array
    {
        try {
            return array_column($pdo->query('SELECT * FROM `groups` ORDER BY `group`, id')->fetchAll(PDO::FETCH_ASSOC), null, 'id');
        } catch (PDOException $e) {
            return [];
        }
    }

    /** An amount shows as money; anything else saved long ago shows as it was typed. '' for none. */
    function club_group_fee($fee): string
    {
        $fee = trim((string) $fee);
        return is_numeric($fee) ? ((float) $fee > 0 ? club_money((float) $fee) : '') : $fee;
    }

    /** The first and the last class of a group: ['Primary 4', 'JSS 3']. */
    function club_group_range(array $g): array
    {
        $r = array_map('trim', explode(' - ', (string) $g['range'], 2));
        return [$r[0] ?? '', $r[1] ?? ''];
    }

    /** The class ids a group stands for, or null for every class or a name the school no longer has. */
    function club_group_classes(PDO $pdo, array $g): ?array
    {
        require_once __DIR__ . '/class-list.php';
        [$from, $to] = club_group_range($g);
        $names = class_list_names($pdo);
        $a = array_search($from, array_values($names), true);
        $b = array_search($to !== '' ? $to : $from, array_values($names), true);
        return $from === '' || $a === false || $b === false || $a > $b || ($a === 0 && $b === count($names) - 1) ? null : array_slice(array_keys($names), $a, $b - $a + 1);
    }

    /** Adds or changes a group of the list, from the fields id, group, from, to, fees. Returns [saved?, words]. */
    function club_group_save(PDO $pdo, array $post): array
    {
        $text = static fn(string $k): string => is_scalar($post[$k] ?? null) ? trim((string) $post[$k]) : '';
        $id = (int) $text('id');
        [$name, $from, $to, $fees] = [mb_substr($text('group'), 0, 255), $text('from'), $text('to'), $text('fees')];
        if ($name === '') {
            return [false, 'Enter a group name.'];
        }
        $range = $from !== '' && $to !== '' ? "$from - $to" : ($from !== '' ? $from : $to);
        $fees = $fees === '' ? null : mb_substr($fees, 0, 22);
        // What is typed now is checked. Something odd saved long ago may stay while the rest is edited.
        $was = $pdo->prepare('SELECT `group`, `range`, fees FROM `groups` WHERE id = ?');
        $was->execute([$id]);
        $was = $was->fetch(PDO::FETCH_ASSOC);
        if ($id > 0 && !$was) {
            return [false, 'This group is no longer in the list.'];
        }
        if ($was && isset($post['seen']) && $text('seen') !== club_group_seal($was)) {
            return [false, 'Someone else has just changed this group. This is how it is now. Nothing was saved.'];
        }
        $was = $was ?: ['range' => null, 'fees' => null];
        if ($fees !== null && $fees !== (string) $was['fees']) {
            if (club_money_typed($fees) === null) {
                return [false, 'The fee must be an amount of 0 or more, e.g. 5,000. Leave it empty when there is no fee.'];
            }
            $fees = str_ireplace(['₦', 'NGN', ',', ' '], '', $fees);
        }
        if ($range !== '' && $range !== (string) $was['range']) {
            require_once __DIR__ . '/class-list.php';
            $order = array_values(array_unique(class_list_names($pdo)));
            $a = $from === '' ? 0 : array_search($from, $order, true);
            $b = $to === '' ? PHP_INT_MAX : array_search($to, $order, true);
            if ($a === false || $b === false) {
                return [false, 'Choose classes from the list. ' . ($a === false ? $from : $to) . ' is no longer a class of the school.'];
            }
            if ($a > $b) {
                return [false, "$from comes after $to. Choose the lower class first."];
            }
        }
        $dup = $pdo->prepare('SELECT COUNT(*) FROM `groups` WHERE `group` = ? AND id <> ?');
        $dup->execute([$name, $id]);
        if ($dup->fetchColumn() > 0) {
            return [false, 'A group with that name already exists.'];
        }
        if ($id > 0) {
            $pdo->prepare('UPDATE `groups` SET `group` = ?, `range` = ?, fees = ? WHERE id = ?')->execute([$name, $range ?: null, $fees, $id]);
            return [true, 'Group updated.'];
        }
        $pdo->prepare('INSERT INTO `groups` (`group`, `range`, fees, create_datetime) VALUES (?, ?, ?, NOW())')->execute([$name, $range ?: null, $fees]);
        return [true, 'Group added.'];
    }

    /** The group as a person saw it, to notice a change by someone else. */
    function club_group_seal(array $g): string
    {
        return md5((string) json_encode([(string) $g['group'], (string) $g['range'], (string) $g['fees']]));
    }

    /** Takes a group off the list. False when it was not there any more. */
    function club_group_delete(PDO $pdo, int $id): bool
    {
        $st = $pdo->prepare('DELETE FROM `groups` WHERE id = ?');
        $st->execute([$id]);
        if (!$st->rowCount()) {
            return false;
        }
        if (club_extra_ready($pdo)) { // a club that stood for it is free for another group
            $pdo->prepare('UPDATE club_extra SET group_id = NULL WHERE group_id = ?')->execute([$id]);
        }
        return true;
    }

    /** Remembers that this group of the list is that club now ($group 0: no group any more). The group itself is not changed. '' or why not. */
    function club_group_link(PDO $pdo, int $clubId, int $group, string $by): string
    {
        club_extra_ensure($pdo);
        try {
            // In two steps: a group that belongs to another club must be an error, not a change of that club's row.
            $pdo->prepare("INSERT IGNORE INTO club_extra (club_id, updated_by, updated_at) VALUES (?, '', ?)")->execute([$clubId, date('Y-m-d H:i:s')]);
            $pdo->prepare('UPDATE club_extra SET group_id = ?, updated_by = ?, updated_at = ? WHERE club_id = ?')
                ->execute([$group ?: null, mb_substr($by, 0, 150), date('Y-m-d H:i:s'), $clubId]);
            return '';
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return 'This group is a club already.';
            }
            throw $e;
        }
    }
}
