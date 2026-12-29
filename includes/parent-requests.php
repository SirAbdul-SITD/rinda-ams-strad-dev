<?php
/**
 * A parent asks the school to link their child: they type the child's name and admission number, the office accepts or
 * declines (includes/parent-requests-ui.php). Parent: parent/dashboard/link-child.php and the sign-up form.
 *
 * The parent gets the same answer whether or not the admission number exists, and sees nothing about the child before
 * the office has accepted. One small table of its own, parent_child_requests; without it nothing waits.
 */
declare(strict_types=1);

require_once __DIR__ . '/parent-details.php';
require_once __DIR__ . '/student-portal.php'; // sp_admission_key()
require_once __DIR__ . '/notices.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('parent_request_make')) {
    define('PARENT_REQUESTS_WAITING', 5); // waiting for one parent at a time
    define('PARENT_REQUESTS_PER_DAY', 8);

    /** The same table is in new database/migrations_cleanup.sql. Never call this inside a transaction. */
    function parent_requests_ensure(PDO $pdo): void
    {
        table_make($pdo, "CREATE TABLE IF NOT EXISTS parent_child_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            parent_id INT NOT NULL,
            child_name VARCHAR(200) NOT NULL,
            admission_no VARCHAR(60) NOT NULL,
            relationship VARCHAR(20) NOT NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'waiting',
            student_id INT NULL DEFAULT NULL,
            decided_by VARCHAR(150) NULL DEFAULT NULL,
            decided_at DATETIME NULL DEFAULT NULL,
            created_at DATETIME NOT NULL,
            KEY idx_parent (parent_id, status),
            KEY idx_status (status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    function parent_requests_on(PDO $pdo): bool
    {
        return parent_switch($pdo, 'parent_child_requests');
    }

    /** How many wait for the office. */
    function parent_requests_waiting(PDO $pdo): int
    {
        try {
            return (int) $pdo->query("SELECT COUNT(*) FROM parent_child_requests r INNER JOIN parents p ON p.id = r.parent_id AND COALESCE(p.status, 1) = 1 WHERE r.status = 'waiting'")->fetchColumn();
        } catch (Throwable $e) {
            return 0; // no table yet
        }
    }

    /** The requests of one parent, newest first. */
    function parent_requests_of(PDO $pdo, int $parentId): array
    {
        try {
            $st = $pdo->prepare('SELECT id, child_name, admission_no, relationship, status, created_at, decided_at FROM parent_child_requests WHERE parent_id = ? ORDER BY id DESC LIMIT 30');
            $st->execute([$parentId]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    /** The typed child: ['name', 'no', 'as'] tidied, and what is wrong or ''. */
    function parent_request_input(string $name, string $no, string $as): array
    {
        $tidy = static fn(string $v): string => trim((string) preg_replace('/\s+/u', ' ', parent_details_text(str_replace("\n", ' ', $v))));
        $v = ['name' => $tidy($name), 'no' => $tidy($no), 'as' => $as];
        if (mb_strlen($v['name']) < 2 || !preg_match('/\p{L}/u', $v['name'])) {
            return [$v, "Please type your child's name.", 'child_name'];
        }
        if ($v['no'] === '') {
            return [$v, "Please type your child's admission number.", 'admission_no'];
        }
        if (mb_strlen($v['name']) > 120 || mb_strlen($v['no']) > 60) {
            return [$v, 'That is too long. Please type only the name and the admission number.', mb_strlen($v['no']) > 60 ? 'admission_no' : 'child_name'];
        }
        if (!in_array($as, PARENT_RELATIONS, true)) {
            return [$v, 'Please choose whether you are the father, mother or guardian.', 'relationship'];
        }
        return [$v, '', ''];
    }

    /** Keeps a request and tells the office. Answers [ok, message]. The message never says whether the school knows the number. */
    function parent_request_make(PDO $pdo, int $parentId, string $parentName, array $v): array
    {
        try {
            parent_requests_ensure($pdo);
        } catch (PDOException $e) {
            error_log('parent request: ' . $e->getMessage());
            return [false, 'This cannot be saved at the moment. Please tell the school office: the school\'s database needs its update.'];
        }
        $sent = 'Your request is with the school. They check it, and the answer comes here.';
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT id FROM parents WHERE id = ? AND COALESCE(status, 1) = 1 FOR UPDATE'); // two tabs: one after the other
            $st->execute([$parentId]);
            if (!$st->fetchColumn()) {
                $pdo->rollBack();
                return [false, 'Your account was not found. Please sign in again.'];
            }
            $key = sp_admission_key($v['no']);
            // A child this parent already has: they see it in their own list, so this gives nothing away.
            $st = $pdo->prepare('SELECT s.admission_no FROM parent_student ps INNER JOIN students s ON s.id = ps.student_id WHERE ps.parent_id = ? AND ps.status = 1');
            $st->execute([$parentId]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $no) {
                if (sp_admission_key((string) $no) === $key) {
                    $pdo->rollBack();
                    return [false, 'The child with this admission number is already on your account.'];
                }
            }
            $st = $pdo->prepare('SELECT admission_no, status, created_at FROM parent_child_requests WHERE parent_id = ? AND (status = ? OR created_at > ?)');
            $st->execute([$parentId, 'waiting', date('Y-m-d H:i:s', time() - 86400)]);
            $waiting = $today = 0;
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if ($r['status'] === 'waiting') {
                    $waiting++;
                    if (sp_admission_key((string) $r['admission_no']) === $key) {
                        $pdo->rollBack();
                        return [true, 'You already asked for this child. ' . $sent];
                    }
                }
                $today += strtotime((string) $r['created_at']) > time() - 86400 ? 1 : 0;
            }
            if ($waiting >= PARENT_REQUESTS_WAITING || $today >= PARENT_REQUESTS_PER_DAY) {
                $pdo->rollBack();
                return [false, $waiting >= PARENT_REQUESTS_WAITING ? 'You have ' . $waiting . ' requests waiting. Please wait for the answer of the school first.' : 'You sent many requests today. Please try again tomorrow, or ask the school office.'];
            }
            $pdo->prepare("INSERT INTO parent_child_requests (parent_id, child_name, admission_no, relationship, status, created_at) VALUES (?, ?, ?, ?, 'waiting', ?)")
                ->execute([$parentId, $v['name'], $v['no'], $v['as'], date('Y-m-d H:i:s')]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('parent request: ' . $e->getMessage());
            return [false, 'Your request was not sent. Please try again.'];
        }
        $n = parent_requests_waiting($pdo);
        $say = [($parentName ?: 'A parent') . ' asks to link a child.' . ($n > 1 ? " $n requests are waiting." : ''), 'A parent asks to link a child to their account.'];
        notice_owners($pdo, 'child_ask', 'Request from a parent', $say, 'academics/parent-requests.php', 'all');
        notice($pdo, 'child_ask', 'staff', notice_admins($pdo), 'Request from a parent', $say, ['admin' => 'academics/parent-requests.php'], 'all');
        activity_log($pdo, 'parent', $parentId, $parentName, 'Parent asked to link a child', 'dashboard/link-child.php', $v['name'] . ', ' . $v['no'] . ' (' . mb_strtolower($v['as']) . ')');
        return [true, $sent];
    }

    /** The parent takes a waiting request back. */
    function parent_request_withdraw(PDO $pdo, int $parentId, int $id): bool
    {
        try {
            $st = $pdo->prepare("UPDATE parent_child_requests SET status = 'withdrawn', decided_at = ? WHERE id = ? AND parent_id = ? AND status = 'waiting'");
            $st->execute([date('Y-m-d H:i:s'), $id, $parentId]);
            if ($st->rowCount() !== 1) {
                return false;
            }
            parent_requests_quiet($pdo);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /** Nothing waits any more: the line in the bell of the office goes. */
    function parent_requests_quiet(PDO $pdo): void
    {
        if (parent_requests_waiting($pdo) === 0) {
            notice_drop($pdo, 'child_ask', 'all');
        }
        unset($_SESSION['attention_cache']);
    }

    // ---------- The office ----------

    /** The students with the typed admission number (capitals and spaces do not count), as in parent_child_rows(). Mostly one. */
    function parent_request_students(PDO $pdo, string $no): array
    {
        $key = sp_admission_key($no);
        if ($key === '') {
            return [];
        }
        $st = $pdo->prepare("SELECT id FROM students WHERE UPPER(REPLACE(admission_no, ' ', '')) = ? ORDER BY status = 1 DESC, id LIMIT 3");
        $st->execute([$key]);
        return array_values(parent_child_rows($pdo, $st->fetchAll(PDO::FETCH_COLUMN)));
    }

    /**
     * The office answers. $student > 0: accept and link that child; 0: decline. $by: the name of the person of the office.
     * Answers [ok, message, text for the activity log].
     */
    function parent_request_answer(PDO $pdo, int $id, int $student, string $as, int $user, string $by): array
    {
        if ($student > 0 && !in_array($as, PARENT_RELATIONS, true)) {
            return [false, 'Please choose the relationship.', ''];
        }
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT * FROM parent_child_requests WHERE id = ? FOR UPDATE');
            $st->execute([$id]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if (!$r || $r['status'] !== 'waiting') {
                $pdo->rollBack();
                return [false, !$r ? 'This request was not found.' : ($r['status'] === 'withdrawn' ? 'The parent took this request back. Nothing was changed.' : 'This request was answered already' . ($r['decided_by'] ? ' by ' . $r['decided_by'] : '') . '. Nothing was changed.'), ''];
            }
            $st = $pdo->prepare("SELECT TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) FROM parents WHERE id = ? AND COALESCE(status, 1) = 1 FOR UPDATE");
            $st->execute([(int) $r['parent_id']]);
            $parent = $st->fetchColumn();
            if ($parent === false) {
                $pdo->rollBack();
                return [false, 'The account of this parent is inactive now. Nothing was changed.', ''];
            }
            $child = null;
            $new = [];
            if ($student > 0) {
                $child = parent_child_rows($pdo, [$student])[$student] ?? null;
                if (!$child || !$child['active']) {
                    $pdo->rollBack();
                    return [false, 'This child is not on the student list any more. Nothing was changed.', ''];
                }
                $new = parent_children_link($pdo, (int) $r['parent_id'], [$student => $as], $user);
            }
            $pdo->prepare('UPDATE parent_child_requests SET status = ?, student_id = ?, decided_by = ?, decided_at = ? WHERE id = ?')
                ->execute([$student > 0 ? 'accepted' : 'declined', $student > 0 ? $student : null, mb_substr($by, 0, 150), date('Y-m-d H:i:s'), $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('parent request answer: ' . $e->getMessage());
            return [false, 'The answer was not saved. Please try again.', ''];
        }
        parent_requests_quiet($pdo);
        if ($student > 0) {
            if ($new) {
                require_once __DIR__ . '/parent-notify.php';
                child_linked_notice($pdo, $student, (int) $r['parent_id']);
            }
            return [true, $new ? "$child[name] is linked to $parent." : "$child[name] was already linked to $parent. The request is closed.", "$child[name] ($child[no]) to $parent, " . mb_strtolower($as)];
        }
        notice($pdo, 'child_ask_answer', 'parent', [(int) $r['parent_id']], 'Your request', ['The school did not accept your request to link a child. If you think this is wrong, ask the school office.', 'The school answered your request. Open the app to see it.'],
            'dashboard/link-child.php', 'ask' . $id);
        return [true, "The request of $parent is declined. The parent is told.", "$r[child_name] ($r[admission_no]) for $parent"];
    }
}
