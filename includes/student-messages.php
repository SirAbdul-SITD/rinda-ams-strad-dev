<?php
/**
 * Messages between students and their teachers (student portal). A conversation is one student and one teacher.
 *
 * A student writes only to their own teachers, a teacher only to their own students. When that ends, the old messages
 * stay readable but nobody can add to them. Nothing is ever deleted, there are no files, and the school can read everything.
 * A message to a whole class is one row for each student with the same batch; each answer is private to the teacher.
 *
 * Pages: student/dashboard/messages.php and includes/student-messages-ui.php (staff, admin and owner).
 */
declare(strict_types=1);

require_once __DIR__ . '/student-portal.php';

if (!function_exists('smsg_teachers')) {
    define('SMSG_MAX', 1000);
    /** Messages a student may send in an hour. */
    define('SMSG_HOURLY', 20);
    /** Messages shown before "Show earlier messages". */
    define('SMSG_SHOWN', 100);

    /** The student's teachers who can answer: those who may sign in to the staff portal. */
    function smsg_teachers(PDO $pdo, array $student): array
    {
        $all = sp_teachers($pdo, $student);
        if (!$all) {
            return [];
        }
        $ok = array_filter($pdo->query('SELECT * FROM staffs WHERE status = 1 AND id IN (' . implode(',', array_keys($all)) . ')')->fetchAll(PDO::FETCH_ASSOC),
            static fn($t) => (int) ($t['privilege'] ?? 0) === 3); // the rule of the staff sign-in; no such column before Settings > Database update
        return array_intersect_key($all, array_flip(array_column($ok, 'id')));
    }

    /**
     * The typed text made ready to keep: [text, ''] or [text, why it is refused]. Only plain text: control characters go,
     * and so do the ones that turn the reading direction round (they can make a line look like something else).
     */
    function smsg_clean($raw): array
    {
        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
            return ['', 'That message could not be read. Please type it again.'];
        }
        $t = str_replace(["\r\n", "\r"], "\n", $raw);
        $t = (string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F]|[\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $t);
        $t = trim((string) preg_replace('/\n{3,}/', "\n\n", $t));
        if (preg_replace('/[\p{Z}\p{C}]+/u', '', $t) === '') {
            return ['', 'Write a message first.'];
        }
        if (mb_strlen($t) > SMSG_MAX) {
            return [$t, 'That message is too long: ' . number_format(mb_strlen($t)) . ' characters. The most is ' . number_format(SMSG_MAX) . '.'];
        }
        return [$t, ''];
    }

    /** Has the student written as much as they may in the last hour? */
    function smsg_too_many(PDO $pdo, int $studentId): bool
    {
        $st = $pdo->prepare('SELECT COUNT(*) FROM student_messages WHERE student_id = ? AND from_student = 1 AND created_at > ?');
        $st->execute([$studentId, date('Y-m-d H:i:s', time() - 3600)]);
        return (int) $st->fetchColumn() >= SMSG_HOURLY;
    }

    /**
     * Keeps a message for each of these students and tells the other side's phones, never with the text.
     * A second tap on Send is not kept: the same text, when it is still the newest of that conversation, within two minutes.
     * The caller has checked that they may write to each other. Returns how many were kept.
     */
    function smsg_send(PDO $pdo, array $studentIds, int $staffId, bool $fromStudent, string $name, string $body, bool $group = false): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $studentIds))));
        if (!$ids) {
            return 0;
        }
        $st = $pdo->prepare('SELECT m.student_id FROM student_messages m WHERE m.staff_id = ? AND m.from_student = ? AND m.created_at > ? AND BINARY m.body = ?
            AND m.student_id IN (' . implode(',', $ids) . ')
            AND NOT EXISTS (SELECT 1 FROM student_messages n WHERE n.student_id = m.student_id AND n.staff_id = m.staff_id AND n.id > m.id)');
        $st->execute([$staffId, (int) $fromStudent, date('Y-m-d H:i:s', time() - 120), $body]);
        $ids = array_values(array_diff($ids, array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN))));
        if (!$ids) {
            return 0;
        }
        $batch = $group ? bin2hex(random_bytes(8)) : null;
        $now = date('Y-m-d H:i:s');
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('INSERT INTO student_messages (student_id, staff_id, from_student, sender_name, body, batch, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($ids as $id) {
                $st->execute([$id, $staffId, (int) $fromStudent, mb_substr($name, 0, 150), $body, $batch, $now]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        if (!$fromStudent) {
            sp_push($pdo, $ids, 'New message from a teacher', 'Open the app to read it.', 'dashboard/messages.php?teacher=' . $staffId, 'student_message', 't' . $staffId);
            return count($ids);
        }
        try {
            require_once __DIR__ . '/notices.php';
            $url = 'academics/student-messages.php?student=' . $ids[0]; // the teacher answers there in both portals
            notice($pdo, 'message_from_student', 'staff', [$staffId], 'Message from a student', [$name . ' wrote to you.', 'Open the app to read it.'], ['staffs' => $url, 'admin' => $url], 's' . $ids[0]);
        } catch (Throwable $e) {
            error_log('smsg push: ' . $e->getMessage()); // a notice never stops the message
        }
        return 1;
    }

    /** One conversation, oldest first: ['rows' => ..., 'more' => earlier ones are left out]. */
    function smsg_thread(PDO $pdo, int $studentId, int $staffId, bool $all = false): array
    {
        $st = $pdo->prepare('SELECT id, from_student, sender_name, body, batch, read_at, created_at FROM student_messages
            WHERE student_id = ? AND staff_id = ? ORDER BY id DESC' . ($all ? '' : ' LIMIT ' . (SMSG_SHOWN + 1)));
        $st->execute([$studentId, $staffId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $more = !$all && count($rows) > SMSG_SHOWN;
        return ['rows' => array_reverse($more ? array_slice($rows, 0, SMSG_SHOWN) : $rows), 'more' => $more];
    }

    /** Marks what the other side wrote as read, up to the newest message on the page. Never called for the school office. */
    function smsg_mark_read(PDO $pdo, int $studentId, int $staffId, bool $readerIsStudent, array $rows): void
    {
        if ($rows) {
            $pdo->prepare('UPDATE student_messages SET read_at = ? WHERE student_id = ? AND staff_id = ? AND from_student = ? AND read_at IS NULL AND id <= ?')
                ->execute([date('Y-m-d H:i:s'), $studentId, $staffId, $readerIsStudent ? 0 : 1, (int) end($rows)['id']]);
        }
    }

    /**
     * The conversations of one student ($side 'student') or one teacher ('staff'): newest first, unread ones on top.
     * [other person's id => ['last' => newest row, 'unread' => n, 'own' => false when it is only messages to a whole class]]
     */
    function smsg_list(PDO $pdo, string $side, int $id): array
    {
        [$me, $other, $theirs] = $side === 'student' ? ['student_id', 'staff_id', 0] : ['staff_id', 'student_id', 1];
        $st = $pdo->prepare("SELECT x.unread, x.own, m.* FROM (SELECT MAX(id) AS last_id, SUM(from_student = $theirs AND read_at IS NULL) AS unread, SUM(batch IS NULL) AS own
                FROM student_messages WHERE $me = ? GROUP BY $other) x JOIN student_messages m ON m.id = x.last_id ORDER BY x.unread > 0 DESC, m.id DESC");
        $st->execute([$id]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r[$other]] = ['last' => $r, 'unread' => (int) $r['unread'], 'own' => (int) $r['own'] > 0];
        }
        return $out;
    }

    /** "10:20am" today, "Yesterday", "Mon 3 Nov", with the year when it is another one. */
    function smsg_when(string $at): string
    {
        $t = (int) strtotime($at);
        $day = date('Y-m-d', $t);
        return $day === date('Y-m-d') ? date('g:ia', $t) : ($day === date('Y-m-d', strtotime('-1 day')) ? 'Yesterday' : date(substr($day, 0, 4) === date('Y') ? 'D j M' : 'j M Y', $t));
    }

    /** The first words of a message on one line, with "You: " when the reader wrote it. */
    function smsg_short(array $m, bool $readerIsStudent): string
    {
        return ((int) $m['from_student'] === (int) $readerIsStudent ? 'You: ' : '') . mb_strimwidth(trim((string) preg_replace('/\s+/u', ' ', (string) $m['body'])), 0, 90, '…');
    }

    /** What one line of a list shows on its right side: the time, and how many are new. */
    function smsg_right(string $at, int $unread): string
    {
        return '<span class="smsg-right"><small class="text-muted">' . sp_h(smsg_when($at)) . '</small>' . ($unread ? '<span class="badge badge-primary">' . $unread . ' new</span>' : '') . '</span>';
    }

    /** The messages as speech bubbles. $viewer: 'student', 'staff' or 'office'. $moreUrl: where "Show earlier messages" goes. */
    function smsg_thread_html(array $thread, string $viewer, string $moreUrl = ''): string
    {
        $out = '<div class="smsg-thread" id="smsgThread" tabindex="0" role="region" aria-label="Messages">';
        if ($thread['more']) {
            $out .= '<a class="btn btn-secondary btn-sm align-self-center" href="' . sp_h($moreUrl) . '">Show earlier messages</a>';
        }
        $day = '';
        foreach ($thread['rows'] as $m) {
            $t = (int) strtotime($m['created_at']);
            if ($day !== date('Y-m-d', $t)) {
                $day = date('Y-m-d', $t);
                $out .= '<p class="smsg-day">' . ($day === date('Y-m-d') ? 'Today' : date('l j F' . (substr($day, 0, 4) === date('Y') ? '' : ' Y'), $t)) . '</p>';
            }
            $student = (int) $m['from_student'] === 1;
            $mine = $viewer === 'office' ? $student : $student === ($viewer === 'student');
            $who = $viewer !== 'office' && $mine ? 'You' : ($m['sender_name'] ?: ($student ? 'Student' : 'Teacher'));
            $out .= '<div class="smsg' . ($mine ? ' is-mine' : '') . '" id="m' . (int) $m['id'] . '"><strong class="' . ($viewer === 'office' ? 'smsg-who' : 'sr-only') . '">' . sp_h($who) . '</strong>'
                . '<div class="smsg-text">' . sp_h($m['body']) . '</div><small>' . date('g:ia', $t) . ($m['batch'] ? ' · to the whole class' : '')
                . ($viewer === 'office' ? ($m['read_at'] ? ' · read ' . sp_h(smsg_when($m['read_at'])) : ' · not read yet') : ($mine && $m['read_at'] ? ' · Read' : '')) . '</small></div>';
        }
        return $out . '</div>';
    }

    /** The box to write in. $before: ready-made fields above it. */
    function smsg_form(string $label, string $draft, string $error, string $before = '', string $button = 'Send'): string
    {
        require_once __DIR__ . '/keep-message.php';
        $keep = isset($_GET['new']) ? 'new' : 'to-' . (int) ($_GET['teacher'] ?? $_GET['student'] ?? 0); // the text comes back only for the same person
        return '<form method="post" class="smsg-form" id="smsgForm" autocomplete="off">' . ($error !== '' ? '<div class="alert alert-danger" role="alert">' . sp_h($error) . '</div>' : '')
            . '<input type="hidden" name="csrf_token" value="' . sp_h($_SESSION['csrf_token'] ?? '') . '">' . $before
            . '<label for="smsgBody">' . sp_h($label) . '</label><textarea class="form-control" id="smsgBody" name="body" rows="3" data-keep="' . sp_h($keep) . '" maxlength="' . SMSG_MAX . '" autocomplete="off" required aria-describedby="smsgLeft">'
            . "\n" . sp_h($draft) . '</textarea><div class="smsg-send"><small class="text-muted" id="smsgLeft">Up to ' . number_format(SMSG_MAX) . ' characters. Text only.</small><button class="btn btn-primary"><i class="fe fe-send" aria-hidden="true"></i> ' . sp_h($button) . '</button></div></form>' . keep_message();
    }

    function smsg_style(): string
    {
        return '<style>
.smsg-thread{display:flex;flex-direction:column;gap:.5rem;max-height:min(58vh,36rem);overflow-y:auto;overscroll-behavior:contain;padding:1rem 1.5rem;border-top:1px solid var(--border)}
.smsg-day{align-self:center;margin:.5rem 0 0;font-size:.75rem;color:var(--text-2)}
.smsg{align-self:flex-start;max-width:min(80%,38rem);padding:.5rem .75rem;border-radius:var(--r-lg) var(--r-lg) var(--r-lg) var(--r-sm);background:var(--surface-2);color:var(--text)}
.smsg.is-mine{align-self:flex-end;border-radius:var(--r-lg) var(--r-lg) var(--r-sm) var(--r-lg);background:var(--accent-subtle-2)}
.smsg:target{box-shadow:0 0 0 2px var(--accent)}
.smsg-who{display:block;font-size:.75rem;color:var(--text-2)}
.smsg-text{white-space:pre-wrap;overflow-wrap:anywhere}
.smsg>small{display:block;font-size:.75rem;color:var(--text-2)}
.smsg-form,.smsg-note{padding:1rem 1.5rem;border-top:1px solid var(--border)}
.smsg-note{margin:0;color:var(--text-2)}
.smsg-send{display:flex;align-items:center;justify-content:space-between;gap:.75rem;margin-top:.75rem}
.smsg-right{display:flex;flex:none;flex-direction:column;align-items:flex-end;gap:.25rem}
.smsg-filter{display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:.75rem 1rem;align-items:end}
.smsg-filter .form-group{margin:0}
@media (max-width:767.98px){.smsg-thread{max-height:44vh}.smsg-thread,.smsg-form,.smsg-note{padding-left:1rem;padding-right:1rem}.smsg{max-width:88%}.smsg-filter{grid-template-columns:repeat(2,minmax(0,1fr))}.smsg-filter .is-wide{grid-column:1/-1}}
</style>';
    }

    /** Opens a conversation at its newest message, counts the letters left, and asks before a message to a whole class. */
    function smsg_script(): string
    {
        return '<script>
(function () {
  var t = document.getElementById("smsgThread"), b = document.getElementById("smsgBody"), n = document.getElementById("smsgLeft"), f = document.getElementById("smsgForm"), to = document.getElementById("smsgTo");
  if (t && !location.hash) { t.scrollTop = t.scrollHeight; }
  if (b) { b.addEventListener("input", function () { var left = b.maxLength - b.value.length; n.textContent = left + (left === 1 ? " character left" : " characters left"); }); }
  if (f && to) { f.addEventListener("submit", function (e) {
    var ask = to.selectedOptions[0] && to.selectedOptions[0].getAttribute("data-ask");
    if (ask && !confirm(ask)) { e.preventDefault(); }
  }); }
})();
</script>';
    }
}
