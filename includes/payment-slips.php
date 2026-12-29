<?php
/**
 * "I have paid": a parent sends the slip of a transfer, and the office accepts it or not.
 * Parent: parent/dashboard/i-have-paid.php. Office: super-admin/administration/payment-slips.php.
 *
 * One table of its own, fee_payment_slips. A slip is no payment: no balance changes until the office accepts it,
 * and then fee_family_pay() (includes/fee-pay.php) records the money, in one transaction with the state of the slip.
 * States: waiting, accepted, declined (with the school's reason), withdrawn (by the parent).
 * The pictures are in uploads/payment-slips, closed to the web, and are only sent by slip_file_send() after the page checked who asks.
 */
require_once __DIR__ . '/fee-pay.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('slip_ensure')) {
    /** The most slips of one parent that may wait at the same time, and be sent in one day. */
    define('SLIP_MAX_WAITING', 5);
    define('SLIP_MAX_DAY', 15);
    define('SLIP_MAX_BYTES', 5 * 1024 * 1024);
    /** The picture of the demo school's slips; it is not in the uploads. */
    define('SLIP_DEMO_FILE', 'demo-slip.jpg');

    /** Makes the table. Never inside a transaction: making a table would save half of it. */
    function slip_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        fee_pay_ensure($pdo); // the lists look for the receipt of a slip too
        table_make($pdo, "CREATE TABLE IF NOT EXISTS fee_payment_slips (
            id INT AUTO_INCREMENT PRIMARY KEY,
            form_key VARCHAR(64) NOT NULL,
            parent_id INT NOT NULL,
            amount DECIMAL(14,2) NOT NULL,
            paid_on DATE NOT NULL,
            method VARCHAR(30) NOT NULL DEFAULT '',
            bank VARCHAR(100) NOT NULL DEFAULT '',
            reference VARCHAR(100) NOT NULL DEFAULT '',
            note VARCHAR(500) NOT NULL DEFAULT '',
            fees TEXT NULL,
            file VARCHAR(80) NOT NULL DEFAULT '',
            file_hash VARCHAR(40) NOT NULL DEFAULT '',
            status VARCHAR(12) NOT NULL DEFAULT 'waiting',
            reason VARCHAR(255) NOT NULL DEFAULT '',
            family_payment_id INT NULL,
            decided_by INT NULL,
            decided_by_name VARCHAR(150) NOT NULL DEFAULT '',
            decided_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            UNIQUE KEY uq_fee_payment_slips_form (form_key),
            KEY idx_fee_payment_slips_parent (parent_id, status),
            KEY idx_fee_payment_slips_status (status, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $done = true;
    }

    /** Rows of a query, or none when no slip was ever sent here (the table is made with the first one). */
    function slip_rows(PDO $pdo, string $sql, array $args = []): array
    {
        try {
            $st = $pdo->prepare($sql);
            $st->execute($args);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                error_log('payment slips: ' . $e->getMessage());
            }
            return [];
        }
    }

    function slip_get(PDO $pdo, int $id): ?array
    {
        return $id > 0 ? slip_rows($pdo, "SELECT s.*, TRIM(CONCAT(COALESCE(p.firstName, ''), ' ', COALESCE(p.lastName, ''))) AS parent, p.phoneNumber AS phone, p.email
            FROM fee_payment_slips s LEFT JOIN parents p ON p.id = s.parent_id WHERE s.id = ?", [$id])[0] ?? null : null;
    }

    /** The fees the parent chose (invoice-12, lunch-5 ...); none: left to the school. */
    function slip_fees(array $slip): array
    {
        $j = json_decode((string) $slip['fees'], true);
        return is_array($j) ? array_values(array_filter($j, 'is_string')) : [];
    }

    /** [word, colour of the badge] for the state of a slip. $cancelled: its payment was cancelled later. */
    function slip_state(string $status, bool $cancelled = false): array
    {
        if ($status === 'accepted' && $cancelled) {
            return ['Payment cancelled', 'danger'];
        }
        return ['waiting' => ['Waiting', 'warning'], 'accepted' => ['Accepted', 'success'], 'declined' => ['Not accepted', 'danger'], 'withdrawn' => ['Withdrawn', 'secondary']][$status] ?? ['Waiting', 'warning'];
    }

    function slip_badge(string $status, bool $cancelled = false): string
    {
        [$word, $tone] = slip_state($status, $cancelled);
        return '<span class="badge badge-' . $tone . '">' . $word . '</span>';
    }

    // ---------- The picture ----------

    function slip_dir(): string
    {
        return dirname(__DIR__) . '/uploads/payment-slips';
    }

    /**
     * Keeps an uploaded photo or PDF: ['ok', 'message', 'file', 'hash'].
     * A photo is drawn again: hidden data (where it was taken) is gone, and it is at most 1800 dots wide or high.
     */
    function slip_file_save(array $up): array
    {
        require_once __DIR__ . '/form-tools.php';
        $no = static fn(string $m): array => ['ok' => false, 'message' => $m, 'file' => '', 'hash' => ''];
        if ($why = upload_problem($up, SLIP_MAX_BYTES)) {
            return $no($why);
        }
        $tmp = (string) ($up['tmp_name'] ?? '');
        if (($up['error'] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
            return $no('The slip did not arrive. Please choose it again.');
        }
        $dir = slip_dir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return $no('The slip could not be saved. Please type the reference instead, or try again later.');
        }
        if (!is_file($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "# Files are only given out through the portals' own pages.\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
        }
        $hash = (string) sha1_file($tmp);
        $name = bin2hex(random_bytes(16));
        $mime = class_exists('finfo') ? (string) @(new finfo(FILEINFO_MIME_TYPE))->file($tmp) : '';
        if (strncmp((string) file_get_contents($tmp, false, null, 0, 5), '%PDF-', 5) === 0 && in_array($mime, ['', 'application/pdf'], true)) {
            $ok = move_uploaded_file($tmp, "$dir/$name.pdf");
            return $ok ? ['ok' => true, 'message' => '', 'file' => "$name.pdf", 'hash' => $hash] : $no('The slip could not be saved. Please try again.');
        }

        require_once __DIR__ . '/student-photo.php'; // turning a photo upright, and iPhone photos
        $work = $tmp;
        $extra = '';
        if (student_photo_is_heic($tmp, $mime)) {
            $extra = $work = $tmp . '-slip.jpg';
            if (!student_photo_heic_to_jpg($tmp, $work)) {
                @unlink($work);
                return $no('This kind of iPhone photo cannot be opened here. Please send a screenshot of it, or a PDF.');
            }
        }
        try {
            $info = @getimagesize($work);
            if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
                return $no('Please choose a photo (JPG or PNG) or a PDF.');
            }
            if ($info[0] * $info[1] > 24000000) {
                return $no('This photo is too large to open. Please send a screenshot of it, or take it again with a smaller size.');
            }
            @ini_set('memory_limit', '256M'); // a phone photo opened up takes about 100 MB
            if (!function_exists('imagecreatefromstring')) {
                return $no('This website cannot take photos yet. Please send a PDF, or type the reference instead.');
            }
            if (!($img = @imagecreatefromstring((string) file_get_contents($work)))) {
                return $no('This photo could not be opened. Please choose another one.');
            }
            if ($info[2] === IMAGETYPE_JPEG) {
                $img = student_photo_orient($img, $work);
            }
            [$w, $h] = [imagesx($img), imagesy($img)];
            $k = min(1, 1800 / max($w, $h));
            $out = imagecreatetruecolor(max(1, (int) round($w * $k)), max(1, (int) round($h * $k)));
            imagefill($out, 0, 0, (int) imagecolorallocate($out, 255, 255, 255));
            imagecopyresampled($out, $img, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
            if (!imagejpeg($out, "$dir/$name.jpg", 82)) {
                @unlink("$dir/$name.jpg");
                return $no('The slip could not be saved. Please try again.');
            }
            return ['ok' => true, 'message' => '', 'file' => "$name.jpg", 'hash' => $hash];
        } finally {
            if ($extra !== '') {
                @unlink($extra);
            }
        }
    }

    /** Where the file of a slip is, or '' when there is none. Only ever a name this page made itself. */
    function slip_file_path(string $file): string
    {
        $path = $file === SLIP_DEMO_FILE ? __DIR__ . '/demo-data/files/slip.jpg' : (preg_match('/^[0-9a-f]{32}\.(jpg|pdf)$/D', $file) ? slip_dir() . '/' . $file : '');
        return $path !== '' && is_file($path) ? $path : '';
    }

    function slip_file_delete(string $file): void
    {
        if ($file !== SLIP_DEMO_FILE && ($path = slip_file_path($file)) !== '') {
            @unlink($path);
        }
    }

    /** Sends the file of a slip and ends the page. The caller has checked that this person may see it. */
    function slip_file_send(?array $slip): void
    {
        $path = $slip ? slip_file_path((string) $slip['file']) : '';
        if ($path === '') {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            exit('This slip is not available.');
        }
        $pdf = substr($path, -4) === '.pdf';
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . ($pdf ? 'application/pdf' : 'image/jpeg'));
        header('X-Content-Type-Options: nosniff');
        if (!$pdf) { // the browser's PDF viewer needs its own scripts
            header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
        }
        header('Content-Disposition: inline; filename="payment-slip-' . (int) $slip['id'] . ($pdf ? '.pdf' : '.jpg') . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    /** The slip to look at: the picture, large, or a button for a PDF. '' when nothing was sent with it. */
    function slip_file_html(array $slip): string
    {
        $file = (string) $slip['file'];
        if ($file === '') {
            return '';
        }
        if (slip_file_path($file) === '') {
            return '<p class="text-muted mb-0">The picture of this slip is no longer on the server.</p>';
        }
        $src = 'payment-slip-file.php?id=' . (int) $slip['id'];
        if (substr($file, -4) === '.pdf') {
            return '<iframe class="slip-pdf" src="' . $src . '" title="The slip"></iframe><a class="btn btn-secondary btn-block" href="' . $src . '" target="_blank" rel="noopener"><i class="fe fe-file-text mr-2" aria-hidden="true"></i>Open the PDF</a>';
        }
        return '<a class="slip-pic" href="' . $src . '" target="_blank" rel="noopener"><img src="' . $src . '" alt="Picture of the payment slip. Opens larger."></a>';
    }

    function slip_css(): string
    {
        return '<style>.slip-pic{display:block;border:1px solid var(--border);border-radius:var(--r-lg);overflow:hidden;background:var(--surface-2);text-align:center}'
            . '.slip-pic img{display:block;margin:0 auto;max-width:100%;height:auto}.slip-pdf{display:none;width:100%;height:60vh;border:1px solid var(--border);border-radius:var(--r-lg);margin-bottom:.75rem}'
            . '@media (min-width:992px){.slip-pdf{display:block}}.slip-facts strong{overflow-wrap:anywhere}.slip-facts .row-main small{margin-bottom:.125rem}</style>';
    }

    // ---------- Sent before? ----------

    /** A number that belongs to one transfer. Many parents write their child's name as the reference, which says nothing. */
    function slip_reference_unique(string $reference): bool
    {
        return preg_match_all('/\d/', $reference) >= 4;
    }

    /**
     * Payments and other slips that look like this one: the same reference, or the same sum and date in this family, or the same picture.
     * [['text' => sentence for the office, 'mine' => sentence for the parent or '' (not theirs to know), 'href' => page of the office], ...]
     * $slip: parent_id, amount, paid_on, reference, and id and file_hash when it was sent already.
     */
    function slip_same(PDO $pdo, array $slip): array
    {
        $out = [];
        $parent = (int) $slip['parent_id'];
        $amount = number_format((float) $slip['amount'], 2, '.', '');
        $on = (string) $slip['paid_on'];
        $ref = trim((string) $slip['reference']);
        $day = static fn($d): string => date('j M Y', (int) strtotime((string) $d));
        $refSql = $ref === '' ? '0 = 1' : (slip_reference_unique($ref) ? 'reference = ?' : 'reference = ? AND amount = ?');
        $refArgs = $ref === '' ? [] : (slip_reference_unique($ref) ? [$ref] : [$ref, $amount]);

        foreach (slip_rows($pdo, "SELECT id, parent_id, payer_name, amount, paid_on, reference FROM fee_family_payments f WHERE " . fee_family_counts_sql() . " AND ((parent_id = ? AND amount = ? AND paid_on = ?) OR ($refSql)) ORDER BY id DESC LIMIT 5",
            array_merge([$parent, $amount, $on], $refArgs)) as $r) {
            $what = fee_money($r['amount']) . ' paid on ' . $day($r['paid_on']);
            $out[] = ['text' => "$what by {$r['payer_name']} is already recorded" . ($r['reference'] !== '' ? ", reference {$r['reference']}" : '') . ' (receipt ' . fee_family_number((int) $r['id']) . ').',
                'mine' => (int) $r['parent_id'] === $parent ? "The school has already recorded $what." : '', 'href' => 'family-receipt.php?id=' . (int) $r['id']];
        }

        // Payments recorded on one invoice. Several on one day may be parts of one transfer, so their total counts too.
        $kids = implode(',', array_keys(fee_family_children($pdo, $parent))) ?: '0';
        $rows = slip_rows($pdo, "SELECT p.id, p.invoice_id, p.amount, p.paid_on, p.reference, i.student_id, TRIM(CONCAT(s.firstName, ' ', COALESCE(s.lastName, ''))) AS student, i.type
            FROM fee_payments p INNER JOIN fees_invoices i ON i.id = p.invoice_id INNER JOIN students s ON s.id = i.student_id
            WHERE p.voided_at IS NULL AND ((i.student_id IN ($kids) AND p.paid_on = ?) OR (" . str_replace(['reference', 'amount'], ['p.reference', 'p.amount'], $refSql) . ')) ORDER BY p.id DESC LIMIT 60',
            array_merge([$on], $refArgs));
        $family = fee_family_of($pdo, array_column($rows, 'id')); // those are in the list above
        $rows = array_values(array_filter($rows, static fn($r) => !isset($family[(int) $r['id']])));
        $mine = array_flip(explode(',', $kids));
        $sameDay = array_filter($rows, static fn($r) => isset($mine[$r['student_id']]) && $r['paid_on'] === $on);
        $wholeDay = count($sameDay) > 1 && abs(array_sum(array_column($sameDay, 'amount')) - (float) $amount) < 0.005;
        $n = 0;
        foreach ($rows as $r) {
            $own = isset($mine[$r['student_id']]);
            $sameRef = $ref !== '' && strcasecmp(trim((string) $r['reference']), $ref) === 0 && (slip_reference_unique($ref) || abs((float) $r['amount'] - (float) $amount) < 0.005);
            $sameSum = $own && $r['paid_on'] === $on && ($wholeDay || abs((float) $r['amount'] - (float) $amount) < 0.005);
            if ((!$sameRef && !$sameSum) || ++$n > 5) {
                continue;
            }
            $what = fee_money($r['amount']) . ' paid on ' . $day($r['paid_on']);
            $out[] = ['text' => "$what is already recorded on {$r['type']} of {$r['student']}" . ($r['reference'] !== '' ? ", reference {$r['reference']}" : '') . '.',
                'mine' => $own ? "The school has already recorded $what for {$r['student']}." : '', 'href' => 'invoice.php?id=' . (int) $r['invoice_id']];
        }

        $hash = (string) ($slip['file_hash'] ?? '');
        foreach (slip_rows($pdo, "SELECT s.id, s.parent_id, s.amount, s.paid_on, s.reference, s.status, s.file_hash, TRIM(CONCAT(COALESCE(p.firstName, ''), ' ', COALESCE(p.lastName, ''))) AS parent
            FROM fee_payment_slips s LEFT JOIN parents p ON p.id = s.parent_id WHERE s.status IN ('waiting', 'accepted') AND s.id <> ?
            AND (s.family_payment_id IS NULL OR EXISTS (SELECT 1 FROM fee_family_payments f WHERE f.id = s.family_payment_id AND " . fee_family_counts_sql() . ")) AND ((s.parent_id = ? AND s.amount = ? AND s.paid_on = ?) OR ("
            . str_replace(['reference', 'amount'], ['s.reference', 's.amount'], $refSql) . ") OR (s.file_hash <> '' AND s.file_hash = ?)) ORDER BY s.id DESC LIMIT 5",
            array_merge([(int) ($slip['id'] ?? 0), $parent, $amount, $on], $refArgs, [$hash])) as $r) {
            $what = fee_money($r['amount']) . ' paid on ' . $day($r['paid_on']);
            $state = strtolower(slip_state((string) $r['status'])[0]);
            $out[] = ['text' => ($hash !== '' && $r['file_hash'] === $hash ? 'The same picture was sent' : 'A slip that looks the same was sent') . ' by ' . ($r['parent'] ?: 'a parent') . ": $what ($state).",
                'mine' => (int) $r['parent_id'] === $parent ? "You already sent a slip for $what ($state)." : '', 'href' => 'payment-slips.php?id=' . (int) $r['id']];
        }
        return $out;
    }

    // ---------- The parent ----------

    /**
     * Keeps a new slip and tells the office. $in: amount (number or null), paid_on, method, bank, reference, note, fees (list or []), key, same_ok.
     * $up: the file from $_FILES, or null. $open: the open lines this parent may choose from.
     * ['ok', 'id', 'again' => sent before with this form, 'message', 'same' => sentences when it looks sent before]
     */
    function slip_send(PDO $pdo, array $SCH, array $parent, array $in, ?array $up, array $open): array
    {
        $no = static fn(string $m, array $same = []): array => ['ok' => false, 'id' => 0, 'again' => false, 'message' => $m, 'same' => $same];
        $id = (int) $parent['id'];
        $cut = static fn($v, int $n): string => mb_substr(trim((string) preg_replace('/\s+/u', ' ', (string) $v)), 0, $n);
        $has = $up && ($up['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $on = (string) $in['paid_on'];
        $d = DateTime::createFromFormat('!Y-m-d', $on);
        $row = ['parent_id' => $id, 'amount' => (float) $in['amount'], 'paid_on' => $on, 'reference' => $cut($in['reference'], 100)];
        if (!$in['amount'] || $in['amount'] <= 0) {
            return $no('Type the amount you paid in numbers, like 150000.');
        }
        if (!$d || $d->format('Y-m-d') !== $on || $on > date('Y-m-d')) {
            return $no('Choose the date you paid. It cannot be in the future.');
        }
        if ($on < date('Y-m-d', strtotime('-1 year'))) {
            return $no('That date is more than a year ago. Please check it, or write to the school under Help & Support.');
        }
        if (!in_array($in['method'], fee_payment_methods(), true)) {
            return $no('Choose how you paid.');
        }
        if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/D', (string) $in['key'])) {
            return $no('This page is out of date. Please open it again.');
        }
        if (!$has && $row['reference'] === '' && !demo_active()) {
            return $no('Add a photo or PDF of the slip, or type the reference, so that the school can find your payment.');
        }
        $known = array_map(static fn($l) => $l['kind'] . '-' . $l['id'], $open);
        $fees = array_values(array_intersect($known, $in['fees']));
        $fees = count($fees) === count($known) ? [] : $fees; // all of them: the school shares it

        $kept = ['file' => '', 'hash' => ''];
        try {
            slip_ensure($pdo);
            if ($has) {
                $kept = slip_file_save($up);
                if (!$kept['ok']) {
                    return $no($kept['message']);
                }
            }
            $stop = static function (array $answer) use ($pdo, &$kept): array {
                $pdo->rollBack();
                slip_file_delete($kept['file']);
                return $answer;
            };
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM parents WHERE id = ? FOR UPDATE')->execute([$id]); // one slip of a parent at a time
            $st = $pdo->prepare('SELECT id, parent_id FROM fee_payment_slips WHERE form_key = ?');
            $st->execute([$in['key']]);
            if ($old = $st->fetch(PDO::FETCH_ASSOC)) {
                return $stop((int) $old['parent_id'] === $id ? ['ok' => true, 'id' => (int) $old['id'], 'again' => true, 'message' => 'This slip was already sent.', 'same' => []] : $no('This page is out of date. Please open it again.'));
            }
            $st = $pdo->prepare("SELECT COALESCE(SUM(status = 'waiting'), 0), COALESCE(SUM(created_at > ?), 0) FROM fee_payment_slips WHERE parent_id = ?");
            $st->execute([date('Y-m-d H:i:s', time() - 86400), $id]);
            [$waiting, $today] = $st->fetch(PDO::FETCH_NUM);
            if ($waiting >= SLIP_MAX_WAITING) {
                return $stop($no('You have ' . (int) $waiting . ' slips waiting. Please wait for the school to answer them before you send more.'));
            }
            if ($today >= SLIP_MAX_DAY) {
                return $stop($no('You sent many slips today. Please try again tomorrow, or write to the school under Help & Support.'));
            }
            $same = empty($in['same_ok']) ? array_values(array_unique(array_filter(array_column(slip_same($pdo, $row + ['file_hash' => $kept['hash']]), 'mine')))) : [];
            if ($same) {
                return $stop($no('This looks like a payment the school already knows about. Nothing was sent now. If you really paid twice, tick the box below' . ($has ? ', choose the slip again' : '') . ' and send it.', $same));
            }
            $pdo->prepare('INSERT INTO fee_payment_slips (form_key, parent_id, amount, paid_on, method, bank, reference, note, fees, file, file_hash, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$in['key'], $id, number_format($row['amount'], 2, '.', ''), $on, $in['method'], $cut($in['bank'], 100), $row['reference'], mb_substr(trim((string) $in['note']), 0, 500),
                    $fees ? json_encode($fees) : null, $kept['file'], $kept['hash'], date('Y-m-d H:i:s')]);
            $new = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            slip_file_delete($kept['file']);
            error_log('slip_send: ' . $e->getMessage());
            return $no('The slip could not be sent. Please try again.');
        }

        // The bell of the office counts what waits (super-admin/includes/attention.php); this is the phone and the email.
        try {
            require_once __DIR__ . '/notices.php';
            require_once __DIR__ . '/support-tickets.php';
            notice_owners($pdo, 'slip_new', 'New payment slip', 'A parent sent a payment slip. Open the app to check it.', 'administration/payment-slips.php?id=' . $new);
            ticket_mail($SCH, $SCH['notify_list'] ?? [], 'New payment slip from ' . $parent['name'],
                $parent['name'] . ' says that ' . fee_money($row['amount']) . ' was paid on ' . $d->format('j M Y') . ' (' . $in['method'] . ').'
                . ($row['reference'] !== '' ? "\nReference: " . $row['reference'] : '') . "\n\nCheck your bank account first. Then accept it in Rinda: Administration > Payment slips.\n", (string) ($parent['email'] ?? ''));
        } catch (Throwable $e) {
            error_log('slip_send tell: ' . $e->getMessage());
        }
        return ['ok' => true, 'id' => $new, 'again' => false, 'message' => 'Your slip was sent. The school will check it, and you will see the answer here.', 'same' => []];
    }

    /** The parent takes a waiting slip back. Its picture is removed. */
    function slip_withdraw(PDO $pdo, int $parentId, int $id): bool
    {
        try {
            $slip = slip_get($pdo, $id);
            if (!$slip || (int) $slip['parent_id'] !== $parentId) {
                return false;
            }
            $st = $pdo->prepare("UPDATE fee_payment_slips SET status = 'withdrawn', decided_at = ?, file = '' WHERE id = ? AND parent_id = ? AND status = 'waiting'");
            $st->execute([date('Y-m-d H:i:s'), $id, $parentId]);
            if (!$st->rowCount()) {
                return false;
            }
            slip_file_delete((string) $slip['file']);
            return true;
        } catch (Throwable $e) {
            error_log('slip_withdraw: ' . $e->getMessage());
            return false;
        }
    }

    // ---------- The office ----------

    /**
     * Records the money of a slip and marks it accepted, both or neither.
     * $lines and $pay as in fee_family_pay(); the parent and the form key are those of the slip, so that it can be recorded only once.
     */
    function slip_accept(PDO $pdo, array $slip, array $lines, array $pay, array $who): array
    {
        $id = (int) $slip['id'];
        $gone = '';
        $r = fee_family_pay($pdo, $lines, [
            'parent_id' => (int) $slip['parent_id'],
            'key' => 'payment-slip-' . $id,
            'inside' => static function (PDO $pdo, int $family) use ($id, $who, &$gone): void {
                $st = $pdo->prepare("UPDATE fee_payment_slips SET status = 'accepted', family_payment_id = ?, decided_by = ?, decided_by_name = ?, decided_at = ? WHERE id = ? AND status = 'waiting'");
                $st->execute([$family, (int) $who['id'], mb_substr((string) $who['name'], 0, 150), date('Y-m-d H:i:s'), $id]);
                if ($st->rowCount() !== 1) {
                    $gone = 'This slip is no longer waiting: it was answered or withdrawn while this page was open. Nothing was recorded.';
                    throw new RuntimeException('slip ' . $id . ' is no longer waiting');
                }
            },
        ] + $pay, $who);
        if ($gone !== '') {
            $r['message'] = $gone;
        } elseif ($r['ok'] && $r['again']) {
            $r['message'] = 'This slip was already accepted (receipt ' . fee_family_number($r['id']) . '). Nothing was recorded a second time.';
        } elseif ($r['ok']) {
            activity_log($pdo, (string) $who['portal'], (int) $who['id'], (string) $who['name'], 'Payment slip accepted', 'administration/payment-slips.php',
                sprintf('slip %d of %s, %s: receipt %s', $id, $slip['parent'], fee_money($slip['amount']), fee_family_number($r['id'])));
        }
        return $r;
    }

    /** The office does not accept a slip. The parent is told why: in the bell, by email, and on the phone without details. */
    function slip_decline(PDO $pdo, array $SCH, array $slip, string $reason, array $who): array
    {
        $no = static fn(string $m): array => ['ok' => false, 'message' => $m];
        $reason = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $reason)), 0, 255);
        if ($reason === '') {
            return $no('Tell the parent why the slip is not accepted.');
        }
        $id = (int) $slip['id'];
        try {
            $st = $pdo->prepare("UPDATE fee_payment_slips SET status = 'declined', reason = ?, decided_by = ?, decided_by_name = ?, decided_at = ? WHERE id = ? AND status = 'waiting'");
            $st->execute([$reason, (int) $who['id'], mb_substr((string) $who['name'], 0, 150), date('Y-m-d H:i:s'), $id]);
            if (!$st->rowCount()) {
                return $no('This slip is no longer waiting: it was answered or withdrawn while this page was open. Nothing was changed.');
            }
        } catch (Throwable $e) {
            error_log('slip_decline: ' . $e->getMessage());
            return $no('The answer could not be saved. Please try again.');
        }
        activity_log($pdo, (string) $who['portal'], (int) $who['id'], (string) $who['name'], 'Payment slip not accepted', 'administration/payment-slips.php',
            sprintf('slip %d of %s, %s: %s', $id, $slip['parent'], fee_money($slip['amount']), $reason));

        $mailed = false;
        try {
            $p = slip_rows($pdo, 'SELECT id, email FROM parents WHERE id = ? AND COALESCE(status, 1) = 1', [(int) $slip['parent_id']])[0] ?? null;
            if ($p) {
                require_once __DIR__ . '/notices.php';
                $url = 'dashboard/i-have-paid.php?slip=' . $id;
                $what = fee_money($slip['amount']) . ', paid on ' . date('j M Y', (int) strtotime((string) $slip['paid_on']));
                // Beside the other fee news, as in fee_family_tell().
                notice_keep($pdo, 'parent', [(int) $p['id']], 'fees', 'slip' . $id, 'Payment slip not accepted', notice_line("$what: $reason", 300), $url);
                fee_notice_phone($pdo, [(int) $p['id']], 'slip', $url);
                if (filter_var((string) $p['email'], FILTER_VALIDATE_EMAIL)) {
                    $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
                    $portal = rtrim((string) ($SCH['parent_portal_url'] ?? ''), '/');
                    $mailed = app_mail((string) $p['email'], 'Your payment slip was not accepted', "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'></head><body><h2>Payment slip not accepted</h2>"
                        . '<p>The school has not accepted the slip you sent for ' . $h($what) . '.</p><p>Reason: ' . $h($reason) . '</p><p>You can send a new slip, or contact the school.</p>'
                        . ($portal !== '' ? '<p><a href="' . $h("$portal/$url") . '">Open it in the parent portal</a></p>' : '') . '</body></html>',
                        'From: ' . $SCH['mail_from'] . "\r\nContent-Type: text/html; charset=UTF-8\r\n");
                }
            }
        } catch (Throwable $e) {
            error_log('slip_decline tell: ' . $e->getMessage());
        }
        return ['ok' => true, 'message' => 'The slip is not accepted. The parent can read your reason in the parent portal' . ($mailed ? ' and in an email' : '') . '.'];
    }
}
