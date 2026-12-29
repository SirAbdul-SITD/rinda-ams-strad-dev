<?php
/**
 * What a family hands in for homework: one file, a typed answer, or up to 6 photos; and the answer a pupil is still writing.
 *
 * assignment_submissions stays as it was: one row for each pupil, file_path is the file or the first photo. Beside it:
 *   homework_photos  the second and later photos of that row (place 2, 3 ...)
 *   homework_drafts  a typed answer that is not handed in yet, only for that pupil. stamp changes with every save, so that two
 *                    devices do not wipe each other's words. The row goes when the answer is handed in.
 * Both tables are made when they are first needed; pages that only read work without them.
 *
 * "seen" (hw_seen) is what was handed in when the page opened. When it is something else by now, nothing is replaced.
 */
declare(strict_types=1);

require_once __DIR__ . '/assignments.php';

const HW_MAX_PHOTOS = 6;
const HW_PHOTO_TYPES = ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp', 'bmp', 'tif', 'tiff', 'heic', 'heif', 'avif'];

/** The work was handed in or changed somewhere else since the page opened. */
class HwChanged extends RuntimeException {}

/** Are the two tables there? */
function hw_ready(PDO $pdo, bool $again = false): bool
{
    static $ready = null;
    if ($ready === null || $again) {
        try {
            foreach (['homework_photos', 'homework_drafts'] as $t) {
                $pdo->query("SELECT 1 FROM $t LIMIT 1")->fetchAll();
            }
            $ready = true;
        } catch (PDOException $e) {
            $ready = false;
        }
    }
    return $ready;
}

/** Makes them. The same tables are in new database/migrations_cleanup.sql. Not inside a transaction. */
function hw_ensure(PDO $pdo): bool
{
    if (hw_ready($pdo) || $pdo->inTransaction()) {
        return hw_ready($pdo);
    }
    try {
        $pdo->exec('CREATE TABLE IF NOT EXISTS homework_photos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            submission_id INT NOT NULL,
            place TINYINT NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            file_name VARCHAR(255) NULL,
            KEY idx_submission (submission_id, place)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        $pdo->exec('CREATE TABLE IF NOT EXISTS homework_drafts (
            assignment_id INT NOT NULL,
            student_id INT NOT NULL,
            answer MEDIUMTEXT NOT NULL,
            stamp VARCHAR(20) NOT NULL,
            saved_at DATETIME NOT NULL,
            PRIMARY KEY (assignment_id, student_id),
            KEY idx_student (student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    } catch (PDOException $e) {
        error_log('homework tables: ' . $e->getMessage());
    }
    return hw_ready($pdo, true);
}

/** Runs $f in a transaction in which this pupil's homework cannot be changed by anybody else. */
function hw_tx(PDO $pdo, int $studentId, callable $f)
{
    for ($try = 1; ; $try++) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('SELECT id FROM students WHERE id = ? FOR UPDATE')->execute([$studentId]);
            $out = $f();
            $pdo->commit();
            return $out;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($try < 4 && $e instanceof PDOException && in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true)) {
                usleep(random_int(20000, 80000));
                continue;
            }
            throw $e;
        }
    }
}

// ---------- What was handed in ----------

function hw_is_photo(string $path): bool
{
    return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), HW_PHOTO_TYPES, true);
}

/** Every file of these submissions, in order: [submission id => [['path', 'name'], ...]] */
function hw_files_of(PDO $pdo, array $subs): array
{
    $out = [];
    foreach ($subs as $s) {
        $out[(int) $s['id']] = [['path' => (string) $s['file_path'], 'name' => (string) $s['file_name']]];
    }
    if ($out && hw_ready($pdo)) {
        $st = $pdo->prepare('SELECT submission_id, file_path, file_name FROM homework_photos WHERE submission_id IN (' . implode(',', array_fill(0, count($out), '?')) . ') ORDER BY submission_id, place, id');
        $st->execute(array_keys($out));
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['submission_id']][] = ['path' => (string) $r['file_path'], 'name' => (string) $r['file_name']];
        }
    }
    return $out;
}

function hw_files(PDO $pdo, array $sub): array
{
    return hw_files_of($pdo, [$sub])[(int) $sub['id']];
}

/** A short mark of what is handed in now; '0' = nothing. */
function hw_seen(?array $sub, array $files): string
{
    return $sub ? substr(md5($sub['submitted_at'] . '|' . implode('|', array_column($files, 'path'))), 0, 16) : '0';
}

function hw_files_words(array $files): string
{
    return count($files) > 1 ? count($files) . ' photos' : ($files[0]['name'] ?: 'Open the file');
}

/** $_FILES['photos'] (several) or $_FILES['work'] (one) as a plain list; boxes left empty are left out. */
function hw_uploads(): array
{
    $out = [];
    foreach (['photos', 'work'] as $box) {
        $f = $_FILES[$box] ?? null;
        foreach ($f && is_array($f['name']) ? array_keys($f['name']) : ($f ? [null] : []) as $i) {
            $one = [];
            foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $k) {
                $one[$k] = $i === null ? $f[$k] : $f[$k][$i];
            }
            if (is_int($one['error']) && $one['error'] !== UPLOAD_ERR_NO_FILE) {
                $out[] = $one;
            }
        }
    }
    return $out;
}

/** "k1,n0": photos in the order wanted; k = one handed in before, n = one sent now. New ones that are not named come last. */
function hw_order(string $order, int $new): array
{
    preg_match_all('/([kn])(\d{1,2})/', $order, $m, PREG_SET_ORDER);
    $out = [];
    foreach ($m as [$key, $kind, $i]) {
        if ($kind === 'k' || (int) $i < $new) {
            $out[$kind . (int) $i] = [$kind, (int) $i];
        }
    }
    for ($i = 0; $i < $new; $i++) {
        $out += ["n$i" => ['n', $i]];
    }
    return array_values($out);
}

/**
 * Hands in or replaces a pupil's work. $parentId null = the pupil. The caller has checked that this homework is this pupil's.
 * $in: files (hw_uploads), order, note, typed, seen (null = a page that does not know it).
 * Ticks "Handed in" (or "late") on the marking sheet when the teacher has not set a status yet.
 */
function hw_hand_in(PDO $pdo, array $row, int $studentId, ?int $parentId, array $in): void
{
    $id = (int) $row['id'];
    $typed = trim(str_replace(["\r\n", "\r"], "\n", (string) ($in['typed'] ?? '')));
    $files = $in['files'] ?? [];
    $order = hw_order((string) ($in['order'] ?? ''), count($files));
    $note = mb_substr(trim((string) ($in['note'] ?? '')), 0, 500);
    if (asg_is_marked($pdo, $id, $studentId)) {
        throw new RuntimeException('This has already been marked, so it can no longer be changed.');
    }
    if ($typed !== '') {
        if ($files) {
            throw new RuntimeException('Choose photos or type the answer, not both.');
        }
        $order = [];
        if (!mb_check_encoding($typed, 'UTF-8') || mb_strlen($typed) > ASG_TYPED_MAX) {
            throw new RuntimeException('The answer is too long. Use ' . number_format(ASG_TYPED_MAX) . ' letters at most.');
        }
    } elseif (!$order) {
        throw new RuntimeException('Choose what to hand in: photos of the work, a PDF or a document.');
    } elseif (count($order) > HW_MAX_PHOTOS) {
        throw new RuntimeException('You can hand in up to ' . HW_MAX_PHOTOS . ' photos. Nothing was handed in.');
    }
    foreach ($files as $f) {
        if (($problem = asg_file_problem($f)) !== null) {
            throw new RuntimeException($problem);
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The file could not be uploaded. Please try again.');
        }
        if ($f['size'] > ASG_MAX_BYTES) {
            throw new RuntimeException('The file is too large. The limit is ' . upload_words(upload_most(ASG_MAX_BYTES)) . '.');
        }
        if (count($order) > 1 && !hw_is_photo((string) $f['name'])) {
            throw new RuntimeException('Several photos can go together, but a document is handed in alone. Nothing was handed in.');
        }
    }
    $tables = hw_ensure($pdo);
    if (!$tables && count($order) > 1) {
        throw new RuntimeException('Only one photo can be handed in at the moment. Please try again later.');
    }

    $stored = [];
    try {
        try {
            $dir = lms_ensure_dir('assignments/handed-in');
            // Pupils' work is only served through pages that check who is asking.
            if (!is_file($dir . '.htaccess')) {
                @file_put_contents($dir . '.htaccess', "# Handed-in homework: no direct web access.\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n");
            }
            foreach ($typed !== '' ? [null] : $files as $f) {
                $ext = $f ? lms_check_upload_name((string) $f['name']) : 'txt';
                $path = 'assignments/handed-in/hw_' . bin2hex(random_bytes(12)) . '.' . random_int(10000000, 99999999) . '.' . $ext;
                $stored[] = ['path' => $path, 'name' => $f ? mb_substr(mb_scrub(basename(str_replace('\\', '/', (string) $f['name'])), 'UTF-8'), 0, 255) : 'Typed answer.txt'];
                if ($f ? !move_uploaded_file($f['tmp_name'], $dir . basename($path)) : file_put_contents($dir . basename($path), $typed) !== strlen($typed)) {
                    throw new RuntimeException('The work could not be saved on the server. Please try again.');
                }
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Exception $e) { // from lms_ensure_dir and lms_check_upload_name: words for people
            throw new RuntimeException($e->getMessage());
        }
        [$first, $gone] = hw_tx($pdo, $studentId, static function () use ($pdo, $row, $id, $studentId, $parentId, $in, $typed, $order, $note, $stored, $tables): array {
            if (asg_is_marked($pdo, $id, $studentId)) {
                throw new RuntimeException('This has already been marked, so it can no longer be changed.');
            }
            $old = asg_submission($pdo, $id, $studentId);
            $have = $old ? hw_files($pdo, $old) : [];
            if (isset($in['seen']) && $in['seen'] !== hw_seen($old, $have)) {
                if ($typed !== '' && $old && (int) $old['parent_id'] === (int) $parentId && asg_typed_text($old) === $typed) {
                    return [false, array_column($stored, 'path')]; // "Hand in" pressed twice
                }
                throw new HwChanged($old ? 'Not sent: this homework was already handed in or changed on another page or phone. Look at what is handed in now. If you still want yours, hand it in again.'
                    : 'Not sent: what was handed in before has been taken back on another page or phone. If you still want to hand in, do it again.');
            }
            $final = $typed !== '' ? $stored : [];
            foreach ($order as [$kind, $i]) {
                $file = $kind === 'n' ? $stored[$i] : ($have[$i] ?? null);
                if (!$file || (count($order) > 1 && !hw_is_photo($file['path']))) {
                    throw new RuntimeException('Those photos are not there any more. Please choose them again. Nothing was changed.');
                }
                $final[] = $file;
            }
            if ($note === '' && $old) {
                $note = (string) $old['note']; // replacing only the file keeps the earlier note
            }
            $set = [$parentId, $final[0]['path'], $final[0]['name'], $note !== '' ? $note : null];
            if ($old) {
                $sub = (int) $old['id'];
                $pdo->prepare('UPDATE assignment_submissions SET parent_id = ?, file_path = ?, file_name = ?, note = ?, submitted_at = NOW() WHERE id = ?')->execute(array_merge($set, [$sub]));
            } else {
                $pdo->prepare('INSERT INTO assignment_submissions (parent_id, file_path, file_name, note, assignment_id, student_id, submitted_at) VALUES (?, ?, ?, ?, ?, ?, NOW())')
                    ->execute(array_merge($set, [$id, $studentId]));
                $sub = (int) $pdo->lastInsertId();
            }
            if ($tables) {
                $pdo->prepare('DELETE FROM homework_photos WHERE submission_id = ?')->execute([$sub]);
                $add = $pdo->prepare('INSERT INTO homework_photos (submission_id, place, file_path, file_name) VALUES (?, ?, ?, ?)');
                foreach (array_slice($final, 1) as $i => $f) {
                    $add->execute([$sub, $i + 2, $f['path'], $f['name']]);
                }
                if ($parentId === null) { // the pupil has handed in: what was being written is done
                    $pdo->prepare('DELETE FROM homework_drafts WHERE assignment_id = ? AND student_id = ?')->execute([$id, $studentId]);
                }
            }
            $late = $row['due_date'] && date('Y-m-d') > $row['due_date'];
            $st = $pdo->prepare('SELECT id, status FROM assignment_scores WHERE assignment_id = ? AND student_id = ?');
            $st->execute([$id, $studentId]);
            $sc = $st->fetch(PDO::FETCH_ASSOC);
            if (!$sc) {
                $pdo->prepare('INSERT INTO assignment_scores (assignment_id, student_id, status) VALUES (?, ?, ?)')->execute([$id, $studentId, $late ? 'late' : 'done']);
            } elseif ($sc['status'] === null || $sc['status'] === 'missing') {
                $pdo->prepare('UPDATE assignment_scores SET status = ? WHERE id = ?')->execute([$late ? 'late' : 'done', (int) $sc['id']]);
            }
            return [!$old, array_diff(array_column($have, 'path'), array_column($final, 'path'))];
        });
    } catch (Throwable $e) {
        array_map('hw_unlink', array_column($stored, 'path'));
        throw $e;
    }
    array_map('hw_unlink', $gone);
    if ($first) { // another file for the same work is no news
        asg_tell_handed_in($pdo, $row, $studentId);
    }
}

/** Deletes a handed-in file; the samples of the demo school stay. */
function hw_unlink(string $path): void
{
    if (strncmp($path, 'assignments/handed-in/', 22) === 0) {
        lms_delete_file($path);
    }
}

/** Takes back what was handed in (only before it is marked). A pupil's own typed answer becomes the draft again. True when there was something. */
function hw_take_back(PDO $pdo, array $row, int $studentId, ?string $seen = null, bool $keep = false): bool
{
    $id = (int) $row['id'];
    $tables = $keep ? hw_ensure($pdo) : hw_ready($pdo);
    $gone = hw_tx($pdo, $studentId, static function () use ($pdo, $id, $studentId, $seen, $keep, $tables): array {
        if (asg_is_marked($pdo, $id, $studentId)) {
            throw new RuntimeException('This has already been marked, so it can no longer be removed.');
        }
        $old = asg_submission($pdo, $id, $studentId);
        if (!$old) {
            return [];
        }
        $files = hw_files($pdo, $old);
        if ($seen !== null && $seen !== hw_seen($old, $files)) {
            throw new HwChanged('Nothing was taken back: the work was changed on another page or phone. Look at what is handed in now.');
        }
        if ($keep && $tables && ($text = asg_typed_text($old)) !== null && !isset(hw_drafts($pdo, $studentId)[$id])) { // a changed answer that waits there is newer
            hw_draft_write($pdo, $id, $studentId, $text);
        }
        $pdo->prepare('DELETE FROM assignment_submissions WHERE id = ?')->execute([(int) $old['id']]);
        if ($tables) {
            $pdo->prepare('DELETE FROM homework_photos WHERE submission_id = ?')->execute([(int) $old['id']]);
        }
        // Undo the automatic tick only if nothing else was recorded.
        $pdo->prepare("UPDATE assignment_scores SET status = NULL WHERE assignment_id = ? AND student_id = ? AND status IN ('done','late')
                         AND score IS NULL AND (comment IS NULL OR comment = '') AND marked_by IS NULL")->execute([$id, $studentId]);
        return array_column($files, 'path');
    });
    array_map('hw_unlink', $gone);
    if ($gone && !asg_submissions($pdo, $id)) {
        require_once __DIR__ . '/notices.php';
        notice_drop($pdo, 'homework_in', 'hw' . $id);
    }
    return (bool) $gone;
}

/** The homework itself is deleted: its second and later photos and the drafts go too. Called before its submissions are deleted. */
function hw_forget(PDO $pdo, int $assignmentId): void
{
    if (!hw_ready($pdo)) {
        return;
    }
    foreach (hw_files_of($pdo, asg_submissions($pdo, $assignmentId)) as $files) {
        array_map('hw_unlink', array_column(array_slice($files, 1), 'path'));
    }
    $pdo->prepare('DELETE p FROM homework_photos p JOIN assignment_submissions u ON u.id = p.submission_id WHERE u.assignment_id = ?')->execute([$assignmentId]);
    $pdo->prepare('DELETE FROM homework_drafts WHERE assignment_id = ?')->execute([$assignmentId]);
}

// ---------- An answer still being written ----------

/** This pupil's drafts: [homework id => ['answer', 'stamp', 'saved_at']] */
function hw_drafts(PDO $pdo, int $studentId): array
{
    if (!hw_ready($pdo)) {
        return [];
    }
    $st = $pdo->prepare('SELECT assignment_id, answer, stamp, saved_at FROM homework_drafts WHERE student_id = ?');
    $st->execute([$studentId]);
    return array_column($st->fetchAll(PDO::FETCH_ASSOC), null, 'assignment_id');
}

function hw_draft_write(PDO $pdo, int $id, int $studentId, string $text): array
{
    $d = ['answer' => $text, 'stamp' => bin2hex(random_bytes(8)), 'saved_at' => date('Y-m-d H:i:s')];
    $pdo->prepare('INSERT INTO homework_drafts (assignment_id, student_id, answer, stamp, saved_at) VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE answer = VALUES(answer), stamp = VALUES(stamp), saved_at = VALUES(saved_at)')->execute([$id, $studentId, $d['answer'], $d['stamp'], $d['saved_at']]);
    return $d;
}

/**
 * Saves the draft. $base: stamp of the draft this page started from ('' = none); $seen as in hw_hand_in().
 * Gives ['state' => saved | marked | handed (handed in elsewhere since) | newer (saved elsewhere since)] and for saved and newer: answer, stamp, saved_at.
 */
function hw_draft_save(PDO $pdo, array $row, int $studentId, string $text, string $base, string $seen, bool $force = false): array
{
    $id = (int) $row['id'];
    $text = str_replace(["\r\n", "\r"], "\n", mb_scrub($text, 'UTF-8'));
    if (mb_strlen($text) > ASG_TYPED_MAX) {
        throw new RuntimeException('The answer is too long. Use ' . number_format(ASG_TYPED_MAX) . ' letters at most.');
    }
    if (!hw_ensure($pdo)) {
        throw new RuntimeException('Drafts cannot be saved at the moment.');
    }
    return hw_tx($pdo, $studentId, static function () use ($pdo, $id, $studentId, $text, $base, $seen, $force): array {
        if (asg_is_marked($pdo, $id, $studentId)) {
            return ['state' => 'marked'];
        }
        $sub = asg_submission($pdo, $id, $studentId);
        if ($seen !== hw_seen($sub, $sub ? hw_files($pdo, $sub) : [])) {
            return ['state' => 'handed'];
        }
        $now = hw_drafts($pdo, $studentId)[$id] ?? null;
        if ($now && $now['answer'] === $text) {
            return ['state' => 'saved'] + $now;
        }
        if (!$force && $now && $now['stamp'] !== $base) {
            return ['state' => 'newer'] + $now;
        }
        if (trim($text) === '' || ($sub && trim($text) === asg_typed_text($sub))) { // nothing to keep
            $pdo->prepare('DELETE FROM homework_drafts WHERE assignment_id = ? AND student_id = ?')->execute([$id, $studentId]);
            return ['state' => 'saved', 'answer' => $text, 'stamp' => '', 'saved_at' => date('Y-m-d H:i:s')];
        }
        return ['state' => 'saved'] + hw_draft_write($pdo, $id, $studentId, $text);
    });
}

// ---------- On the page ----------

/** The boxes to take and choose photos (ui/homework.js). $have: hw_files() of what is handed in; its photos can stay, move or go. $src: address of photo n of it, without the number. */
function hw_photos_field(array $have, string $src, int $max = HW_MAX_PHOTOS): string
{
    $most = upload_most(ASG_MAX_BYTES);
    $post = trim((string) ini_get('post_max_size'));
    $all = (int) ((float) $post * (['G' => 1073741824, 'M' => 1048576, 'K' => 1024][strtoupper(substr($post, -1))] ?? 1)) - 131072;
    $list = '';
    foreach (array_filter($have, static fn($f) => hw_is_photo($f['path'])) as $i => $f) {
        $list .= '<li data-key="k' . $i . '" data-src="' . asg_h($src . ($i + 1)) . '" data-name="' . asg_h($f['name']) . '"></li>';
    }
    return '<div class="hwp"' . upload_attrs(ASG_MAX_BYTES) . ' data-all="' . ($all > 0 ? $all : 0) . '" data-photos="' . $max . '">'
        . '<ol class="hwp-list" aria-label="Photos to hand in">' . $list . '</ol>'
        . '<div class="hwp-pick"><label class="btn btn-secondary hwp-camera" hidden><i class="fe fe-camera" aria-hidden="true"></i> <span>Take a photo</span><input type="file" class="sr-only" accept="image/*" capture="environment"></label>'
        . '<label class="btn btn-secondary"><i class="fe fe-image" aria-hidden="true"></i> <span>Choose photos or a file</span><input type="file" class="sr-only" name="photos[]" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt"></label></div>'
        . '<p class="hwp-said" role="status">' . ($max > 1 ? "Up to $max photos" : 'One photo') . ', or one PDF or document of up to ' . asg_h(upload_words($most)) . '. Big photos are made smaller by themselves.</p>'
        . '<input type="hidden" name="order" value=""></div>';
}

/** Styles for hw_photos_field() and hw_photos_html(). */
const HW_CSS = '<style>.hwp-list{margin:0;padding:0;list-style:none}.hwp-list:empty{display:none}.hwp-list li{display:flex;align-items:center;gap:.5rem;padding:.5rem 0;border-bottom:1px solid var(--border)}'
    . '.hwp-list a,.hwp-list .hwp-doc{flex:none;display:grid;place-items:center;width:52px;height:64px;border-radius:var(--r-md);overflow:hidden;background:var(--surface-3);color:var(--text-2)}.hwp-list img{width:100%;height:100%;object-fit:cover}'
    . '.hwp-list span.hwp-name{flex:1 1 0;min-width:0;font-weight:500}.hwp-name small{display:block;color:var(--text-2);font-weight:400;overflow:hidden;overflow-wrap:anywhere}'
    . '.hwp-list button{flex:none;width:44px;height:44px;padding:0;border:1px solid var(--border-2);border-radius:var(--r-md);background:var(--surface);color:var(--text)}.hwp-list button:disabled{opacity:.35}'
    . '.hwp-pick{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.75rem}.hwp-pick label{position:relative;margin:0;min-height:44px;display:inline-flex;align-items:center;gap:.5rem}.hwp-pick label[hidden]{display:none}'
    . '.hwp-pick label:focus-within{outline:2px solid var(--accent);outline-offset:2px}.hwp-said{margin:.75rem 0 1rem;color:var(--text-2);overflow-wrap:anywhere}.hwp-said.is-bad{color:var(--bad-text)}'
    . '.hwp-show{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,17rem),1fr));gap:1rem;margin:0;padding:0;list-style:none}.hwp-show img{display:block;width:100%;height:auto;border:1px solid var(--border);border-radius:var(--r-md);background:#fff}'
    . '.hwp-show a{display:block}.hwp-show small{display:block;margin-bottom:.25rem;color:var(--text-2)}</style>';

/** All photos under each other. $src as in hw_photos_field(). They are only fetched when they are really shown. */
function hw_photos_html(array $files, string $src): string
{
    $out = '<ol class="hwp-show">';
    foreach ($files as $i => $f) {
        $n = $i + 1;
        $url = asg_h($src . $n);
        $shown = in_array(strtolower(pathinfo($f['path'], PATHINFO_EXTENSION)), ['heic', 'heif', 'tif', 'tiff'], true) ? '<span class="btn btn-secondary">Download photo ' . $n . '</span>' // most browsers cannot show these
            : '<img src="' . $url . '" loading="lazy" alt="Photo ' . $n . '">';
        $out .= '<li><small>Photo ' . $n . ' of ' . count($files) . '</small><a href="' . $url . '" target="_blank" rel="noopener">' . $shown . '</a></li>';
    }
    return $out . '</ol>';
}

/** Sends the work handed in: a file as it is, ?photo=2 one photo, and several photos without a number as one page. The caller has checked who is asking. */
function hw_stream(PDO $pdo, array $row, array $sub, bool $download = false): void
{
    $files = hw_files($pdo, $sub);
    $n = count($files) === 1 ? 1 : (is_scalar($_GET['photo'] ?? null) ? (int) $_GET['photo'] : 0);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close(); // the photos of a page come side by side
    }
    if ($n || $download) {
        if (!($f = $files[max(1, $n) - 1] ?? null)) {
            http_response_code(404);
            exit('This photo is not available.');
        }
        lms_stream(['file_path' => $f['path'], 'file_name' => $f['name'] ?: basename($f['path']), 'title' => $row['title'] . (count($files) > 1 ? ' ' . max(1, $n) : ''), 'type' => 'document'], $download, true);
        return;
    }
    require_once __DIR__ . '/ui.php';
    $st = $pdo->prepare("SELECT TRIM(CONCAT(firstName, ' ', lastName)) FROM students WHERE id = ?");
    $st->execute([(int) $sub['student_id']]);
    $name = (string) $st->fetchColumn();
    $src = '?' . http_build_query(array_filter(['id' => (int) $row['id'], 'student' => (int) ($_GET['student'] ?? 0), 'mine' => empty($_GET['mine']) ? 0 : 1])) . '&photo=';
    header('Cache-Control: private, no-store');
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= asg_h($name . ': ' . $row['title']) ?></title>
  <link rel="stylesheet" href="../css/app-light.css">
  <?= HW_CSS ?>
  <?php rinda_ui_head(); ?>
  <style>.hwp-page{max-width:900px;margin:0 auto;padding:1.5rem 1rem 3rem}.hwp-page .hwp-show{grid-template-columns:minmax(0,1fr);gap:1.5rem;margin-top:1.5rem}</style>
</head>
<body>
<main class="hwp-page">
  <h1 class="page-title"><?= asg_h($name) ?></h1>
  <p class="text-muted mb-0"><?= asg_h($row['title'] . ' · handed in ' . date('j M Y, g:ia', strtotime((string) $sub['submitted_at']))) ?></p>
  <?php if ((string) $sub['note'] !== ''): ?><p class="mt-2 mb-0" style="white-space:pre-wrap;overflow-wrap:anywhere">Note: <?= asg_h($sub['note']) ?></p><?php endif; ?>
  <?= hw_photos_html($files, $src) ?>
</main>
</body>
</html>
<?php
    exit;
}
