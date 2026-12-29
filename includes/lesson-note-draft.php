<?php
/**
 * Lesson notes that save by themselves while the teacher types.
 *
 * What is typed goes into lesson_note_drafts: for its writer only, never sent for approval, and the lesson note
 * itself stays as it is until the teacher presses Save. Every open form has its own draft (draft_key). When the
 * same draft is typed in two windows, the second one goes on under a key of its own, so nobody's text is lost.
 *
 *   state 'open'  - typed, not in a lesson note yet
 *   state 'saved' - is in lesson note note_id now; kept a few days so that a second press of Save makes no second note
 *
 * The page's side is ui/note-draft.js: it also keeps the text on the device while there is no connection.
 */
require_once __DIR__ . '/lesson-notes.php';
require_once __DIR__ . '/lesson-library.php';
require_once __DIR__ . '/lesson-note-draft-ui.php';

if (!function_exists('lnd_ready')) {
    define('LND_MOST', 60); // unfinished notes of one teacher

    /** The note was changed or closed somewhere else; what was typed is kept in draft $key. */
    class LndClash extends RuntimeException
    {
        public string $key = '';
    }

    /** Is the table there? $make: make it when it is not (never inside a transaction). */
    function lnd_ready(PDO $pdo, bool $make = false): bool
    {
        static $there = false;
        if ($there) {
            return true;
        }
        try {
            $there = (bool) $pdo->query("SHOW TABLES LIKE 'lesson\\_note\\_drafts'")->fetchColumn();
            if (!$there && $make && !$pdo->inTransaction()) {
                $pdo->exec("CREATE TABLE IF NOT EXISTS lesson_note_drafts (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    draft_key CHAR(32) NOT NULL,
                    teacher_id INT NOT NULL,
                    note_id INT NULL,
                    state VARCHAR(10) NOT NULL DEFAULT 'open',
                    base CHAR(32) NOT NULL DEFAULT '',
                    ver INT NOT NULL DEFAULT 0,
                    tab CHAR(16) NOT NULL DEFAULT '',
                    seq INT NOT NULL DEFAULT 0,
                    data MEDIUMTEXT NULL,
                    updated_at DATETIME NOT NULL,
                    UNIQUE KEY uq_key (draft_key),
                    KEY idx_teacher (teacher_id, state)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
                $there = true;
            }
        } catch (Throwable $e) {
            error_log('lesson note drafts: ' . $e->getMessage()); // everything else still works
        }
        return $there;
    }

    function lnd_key(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** The boxes of the form, trimmed and cut the way ln_save() keeps them. */
    function lnd_fields(array $in): array
    {
        $out = [];
        foreach (['subject_id' => 0, 'term' => 0, 'week' => 0, 'topic' => 255, 'subtopic' => 255, 'duration' => 50] + array_fill_keys(array_keys(LN_SECTIONS), 60000) as $k => $most) {
            $v = is_scalar($in[$k] ?? null) ? (string) $in[$k] : '';
            $out[$k] = $most ? mb_substr(trim(str_replace(["\r\n", "\r"], "\n", mb_scrub($v, 'UTF-8'))), 0, $most) : max(0, (int) $v);
        }
        return $out;
    }

    /** What is kept: the boxes, and which ready-made note they were filled from (lesson-library.php). */
    function lnd_pack(array $in): array
    {
        $from = lib_id($in['library_id'] ?? '');
        return lnd_fields($in) + ($from !== '' ? ['library_id' => $from] : []);
    }

    /** A short mark of what a note says: two notes with the same mark say the same. */
    function lnd_mark(array $in): string
    {
        return md5((string) json_encode(lnd_fields($in), JSON_UNESCAPED_UNICODE));
    }

    /** Is there anything worth keeping? Only a subject or a week chosen is not. */
    function lnd_any(array $f): bool
    {
        return trim(implode('', array_diff_key($f, ['subject_id' => 1, 'term' => 1, 'week' => 1]))) !== '';
    }

    /** One draft of this teacher that is not in a note yet, with its boxes in 'fields', or null. */
    function lnd_get(PDO $pdo, string $key, int $teacherId): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $key) || !lnd_ready($pdo)) {
            return null;
        }
        $st = $pdo->prepare("SELECT * FROM lesson_note_drafts WHERE draft_key = ? AND teacher_id = ? AND state = 'open'");
        $st->execute([$key, $teacherId]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ? $r + ['fields' => lnd_fields(json_decode((string) $r['data'], true) ?: [])] : null;
    }

    /** The lesson note (still there) that the text of this key went into, or 0. */
    function lnd_saved_in(PDO $pdo, string $key, int $teacherId): int
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $key) || !lnd_ready($pdo)) {
            return 0;
        }
        $st = $pdo->prepare("SELECT n.id FROM lesson_note_drafts d JOIN lesson_notes n ON n.id = d.note_id AND n.teacher_id = d.teacher_id
              WHERE d.draft_key = ? AND d.teacher_id = ? AND d.state = 'saved'");
        $st->execute([$key, $teacherId]);
        return (int) $st->fetchColumn();
    }

    /** This teacher's unfinished notes, newest first; $noteId: only what was typed for that note. */
    function lnd_list(PDO $pdo, int $teacherId, ?int $noteId = null): array
    {
        if (!lnd_ready($pdo)) {
            return [];
        }
        $st = $pdo->prepare("SELECT d.*, n.id AS has_note, n.topic AS note_topic, n.status AS note_status FROM lesson_note_drafts d
                LEFT JOIN lesson_notes n ON n.id = d.note_id AND n.teacher_id = d.teacher_id
               WHERE d.teacher_id = ? AND d.state = 'open'" . ($noteId !== null ? ' AND d.note_id = ?' : '') . ' ORDER BY d.updated_at DESC, d.id DESC');
        $st->execute($noteId !== null ? [$teacherId, $noteId] : [$teacherId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['fields'] = lnd_fields(json_decode((string) $r['data'], true) ?: []);
        }
        return $rows;
    }

    /** Throws one unfinished note away (the teacher asked for it). */
    function lnd_drop(PDO $pdo, string $key, int $teacherId): bool
    {
        if (!lnd_ready($pdo)) {
            return false;
        }
        $st = $pdo->prepare("DELETE FROM lesson_note_drafts WHERE draft_key = ? AND teacher_id = ? AND state = 'open'");
        $st->execute([$key, $teacherId]);
        return $st->rowCount() > 0;
    }

    /** The row of a key, locked; made first when it is new. Inside a transaction. */
    function lnd_lock(PDO $pdo, string $key, int $teacherId, ?int $noteId, string $base): array
    {
        $pdo->prepare("INSERT IGNORE INTO lesson_note_drafts (draft_key, teacher_id, note_id, base, updated_at) VALUES (?, ?, ?, ?, ?)")
            ->execute([$key, $teacherId, $noteId, $base, date('Y-m-d H:i:s')]);
        $st = $pdo->prepare('SELECT * FROM lesson_note_drafts WHERE draft_key = ? FOR UPDATE');
        $st->execute([$key]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r || (int) $r['teacher_id'] !== $teacherId) {
            throw new RuntimeException('This page is too old. Please open the lesson note again.');
        }
        return $r;
    }

    function lnd_write(PDO $pdo, int $id, array $fields, string $tab, int $seq): void
    {
        $pdo->prepare('UPDATE lesson_note_drafts SET data = ?, tab = ?, seq = ?, ver = ver + 1, updated_at = ? WHERE id = ?')
            ->execute([json_encode($fields, JSON_UNESCAPED_UNICODE), $tab, $seq, date('Y-m-d H:i:s'), $id]);
    }

    /**
     * Keeps what a form holds. $in: the form with draft_key, tab, seq, ver, was (mark of the note as the form opened it) and id.
     * Returns key, ver, was, note_id and what happened: 'kept', 'gone' (already in the note, nothing left to keep) or
     * 'apart' (typed somewhere else too: this text goes on under the new key).
     */
    function lnd_keep(PDO $pdo, array $in, int $teacherId): array
    {
        $text = static fn(string $k): string => is_scalar($in[$k] ?? null) ? (string) $in[$k] : '';
        [$key, $tab, $was] = [$text('draft_key'), $text('tab'), $text('was')];
        [$seq, $ver, $noteId] = [(int) $text('seq'), (int) $text('ver'), (int) $text('id')];
        if (!preg_match('/^[a-f0-9]{32}$/D', $key) || ($tab !== '' && !preg_match('/^[a-f0-9]{16}$/D', $tab))) {
            throw new RuntimeException('This page is too old. Please open the lesson note again.');
        }
        $was = preg_match('/^[a-f0-9]{32}$/D', $was) ? $was : '';
        if (!lnd_ready($pdo, true)) {
            throw new RuntimeException('Notes cannot be kept by themselves at the moment. Please press Save draft.');
        }
        $fields = lnd_fields($in);
        $note = $noteId ? ln_get($pdo, $noteId) : null;
        if ($note && (int) $note['teacher_id'] !== $teacherId) {
            throw new RuntimeException('Lesson note not found.');
        }
        $most = $pdo->prepare("SELECT COUNT(*) FROM lesson_note_drafts WHERE teacher_id = ? AND state = 'open' AND draft_key <> ?");
        $most->execute([$teacherId, $key]);
        $full = (int) $most->fetchColumn() >= LND_MOST;
        $pdo->beginTransaction();
        try {
            $r = lnd_lock($pdo, $key, $teacherId, $note ? $noteId : null, $was);
            $kept = $r['data'] !== null && $r['data'] !== '' ? lnd_mark(json_decode((string) $r['data'], true) ?: []) : '';
            $how = 'kept';
            $same = $tab !== '' && $tab === $r['tab']; // the page that wrote it last
            if ($r['state'] === 'saved') {
                if (lnd_mark($fields) === $r['base'] || ($same && $seq <= (int) $r['seq'])) {
                    $how = 'gone';
                } else { // Back after saving and typed on, or an older window of the same draft
                    $how = $same ? 'kept' : 'apart';
                    $was = $same ? (string) $r['base'] : '';
                    $key = lnd_key();
                    $r = lnd_lock($pdo, $key, $teacherId, (int) $r['note_id'], $was);
                }
            } elseif ((int) $r['ver'] > 0 && !$same && $ver !== (int) $r['ver'] && lnd_mark($fields) !== $kept) {
                $how = 'apart';
                $key = lnd_key();
                $r = lnd_lock($pdo, $key, $teacherId, $r['note_id'] ? (int) $r['note_id'] : null, $was);
            }
            // Sent twice, or arriving late: what is kept is newer.
            $late = $how === 'kept' && $same && $tab === $r['tab'] && $seq <= (int) $r['seq'];
            if ($how !== 'gone' && !$late) {
                if ($full && (int) $r['ver'] === 0) {
                    throw new RuntimeException('You have ' . LND_MOST . ' unfinished lesson notes. Finish some or throw them away first; this text is not kept.');
                }
                lnd_write($pdo, (int) $r['id'], lnd_pack($in), $tab, $seq);
                $r['ver']++;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        $noteId = $r['note_id'] ? (int) $r['note_id'] : 0;
        $note = $noteId ? ($note && (int) $note['id'] === $noteId ? $note : ln_get($pdo, $noteId)) : null;
        return ['how' => $how, 'key' => $key, 'ver' => (int) $r['ver'], 'was' => $was, 'note_id' => $note ? $noteId : 0, 'status' => $note['status'] ?? '',
            'at' => date('g:i a')];
    }

    /**
     * The teacher pressed Save: puts the form into the lesson note, once. With text that cannot go in (the note was changed in
     * another window, or is approved by now, or something is missing) the text stays as a draft and the reason is thrown.
     */
    function lnd_save(PDO $pdo, array $post, int $teacherId, int $noteId, bool $submit): int
    {
        $key = is_string($post['draft_key'] ?? null) ? $post['draft_key'] : '';
        $use = preg_match('/^[a-f0-9]{32}$/D', $key) && lnd_ready($pdo, true);
        $was = is_string($post['was'] ?? null) ? $post['was'] : '';
        $new = lnd_mark($post);
        asg_ensure($pdo); // tables are looked at before the transaction, never inside it
        ln_ensure($pdo);
        $from = lib_id($post['library_id'] ?? '');
        lib_ready($pdo, $from !== '');
        $pdo->beginTransaction();
        try {
            $r = $use ? lnd_lock($pdo, $key, $teacherId, $noteId ?: null, $was) : null;
            $saved = $r && $r['state'] === 'saved';
            if ($saved) { // pressed twice, or Back and pressed again
                $noteId = (int) $r['note_id'];
                $was = (string) $r['base'];
            }
            $note = null;
            if ($noteId) {
                $pdo->prepare('SELECT id FROM lesson_notes WHERE id = ? FOR UPDATE')->execute([$noteId]);
                $note = ln_get($pdo, $noteId);
                if ($note && (int) $note['teacher_id'] !== $teacherId) {
                    throw new RuntimeException('Lesson note not found.');
                }
                if (!$note && !$saved) {
                    throw new RuntimeException('This lesson note was deleted. What you typed is kept: save it as a new note.');
                }
            }
            if ($saved && $note && $new === $was && ($note['status'] === 'submitted' || !$submit)) {
                $pdo->commit();
                return $noteId;
            }
            if ($note && in_array($note['status'], ['submitted', 'approved'], true)) {
                throw new RuntimeException($note['status'] === 'approved' ? 'This note is approved and can no longer be changed. What you typed is kept for you.'
                    : 'This note is waiting for approval. Withdraw it first, then go on with what you typed. It is kept for you.');
            }
            if ($note && isset($post['draft_key']) && lnd_mark($note) !== $was) {
                throw new RuntimeException('This note was changed in another window after you opened it here. Nothing was replaced, and what you typed is kept.');
            }
            if ($r && !$saved && (int) $r['ver'] > 0 && ($post['tab'] ?? '') !== $r['tab'] && (int) ($post['ver'] ?? 0) !== (int) $r['ver']
                && lnd_mark($typed = json_decode((string) $r['data'], true) ?: []) !== $new) { // typed on in another window: that text stays, under its own key
                $o = lnd_lock($pdo, lnd_key(), $teacherId, $r['note_id'] ? (int) $r['note_id'] : null, (string) $r['base']);
                lnd_write($pdo, (int) $o['id'], lnd_pack($typed), (string) $r['tab'], (int) $r['seq']);
            }
            if ($submit) {
                lib_may_send($pdo, $post, $note ? $noteId : 0, $from);
            }
            $id = ln_save($pdo, $post, $teacherId, $note, $submit);
            if ($from !== '') {
                lib_origin_set($pdo, $id, $from);
            }
            if ($use) {
                $pdo->prepare("UPDATE lesson_note_drafts SET state = 'saved', note_id = ?, base = ?, data = NULL, tab = ?, seq = ?, updated_at = ? WHERE draft_key = ?")
                    ->execute([$id, $new, preg_match('/^[a-f0-9]{16}$/D', (string) ($post['tab'] ?? '')) ? $post['tab'] : '', (int) ($post['seq'] ?? 0), date('Y-m-d H:i:s'), $key]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (!$use) {
                throw $e;
            }
            $why = $e->getMessage();
            if ($e instanceof PDOException || !($e instanceof RuntimeException)) {
                error_log('lesson note save: ' . $why);
                $why = 'Something went wrong. What you typed is kept. Please press Save again.';
            }
            $c = new LndClash($why);
            try {
                $c->key = lnd_keep($pdo, ['id' => $noteId ?: ''] + $post, $teacherId)['key'];
            } catch (Throwable $x) {
                throw $e;
            }
            throw $c;
        }
        if ($use && random_int(1, 20) === 1) { // only the empty marks of notes that are saved
            $pdo->prepare("DELETE FROM lesson_note_drafts WHERE state = 'saved' AND updated_at < ?")->execute([date('Y-m-d H:i:s', time() - 30 * 86400)]);
        }
        return $id;
    }
}
