<?php
/**
 * Notices: one line in the bell and one on the phone when something happens that a person should know about.
 *
 *   notice($pdo, 'library_ready', 'student', [12], 'Your book is ready', 'Collect Things Fall Apart.', 'dashboard/library.php');
 *   notice($pdo, 'library_ask', 'staff', $ids, $title, $text, ['staffs' => 'academics/library.php', 'admin' => 'academics/library.php'], 'library');
 *
 * $kind is a line of includes/notice-kinds.php; Settings > Notifications turns its bell and its phone notice on or off.
 * $who: student | parent | staff (teachers and admins) | owner (super admins). $url: a page of that portal, written from
 * the portal's own folder. $ref: a newer notice with the same kind and ref takes the place of an unread one, so ten
 * requests are one line and not ten.
 * $body: the text, or ['text in the bell', 'text on the phone']. A phone can be read while it is locked: no names of
 * children, marks, amounts or reasons in the title or the phone text.
 * Call it after the change is saved. It never stops the page that calls it.
 */
require_once __DIR__ . '/push.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('notice')) {
    define('NOTICE_KEEP_DAYS', 90);
    define('NOTICE_TABLE', "CREATE TABLE IF NOT EXISTS app_notices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  who VARCHAR(10) NOT NULL,
  user_id INT NOT NULL,
  kind VARCHAR(40) NOT NULL,
  ref VARCHAR(80) NOT NULL DEFAULT '',
  title VARCHAR(150) NOT NULL,
  body VARCHAR(300) NOT NULL DEFAULT '',
  url VARCHAR(400) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  read_at DATETIME NULL,
  KEY idx_person (who, user_id, read_at),
  KEY idx_made (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    /** Every kind of notice: kind => ['group', 'label', 'icon', 'bell' => true | text when another list shows it]. */
    function notice_kinds(): array
    {
        static $k = null;
        return $k ??= require __DIR__ . '/notice-kinds.php';
    }

    /** What the school chose in Settings > Notifications: ['library_ask:phone' => false]. Kinds it did not touch are not in it. */
    function notice_choices(PDO $pdo, bool $again = false): array
    {
        static $v = null;
        if ($v === null || $again) {
            $v = [];
            try {
                $j = json_decode((string) $pdo->query("SELECT value FROM app_settings WHERE name = 'notices'")->fetchColumn(), true);
                $v = is_array($j) ? $j : [];
            } catch (Throwable $e) {
                // no settings table yet: as they come
            }
        }
        return $v;
    }

    /** Does the school want this kind in the 'bell' or on the 'phone'? */
    function notice_on(PDO $pdo, string $kind, string $where): bool
    {
        return (bool) (notice_choices($pdo)[$kind . ':' . $where] ?? ($where === 'phone' ? (notice_kinds()[$kind]['phone'] ?? true) : true));
    }

    function notice(PDO $pdo, string $kind, string $who, array $ids, string $title, $body, $url, string $ref = ''): void
    {
        try {
            [$text, $phone] = is_array($body) ? $body : [$body, $body];
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
            if (!$ids) {
                return;
            }
            if ((notice_kinds()[$kind]['bell'] ?? true) === true && notice_on($pdo, $kind, 'bell')) {
                $row = [$who, $ids, $kind, mb_substr($ref, 0, 80), notice_line($title, 150), notice_line($text, 300), is_array($url) ? (string) json_encode($url, JSON_UNESCAPED_SLASHES) : (string) $url];
                if ($pdo->inTransaction()) { // kept once the change itself is kept
                    register_shutdown_function(static function () use ($pdo, $row): void {
                        if (!$pdo->inTransaction()) {
                            notice_keep($pdo, ...$row);
                        }
                    });
                } else {
                    notice_keep($pdo, ...$row);
                }
            }
            if ($phone === '') {
                return; // for the bell only
            }
            push_note($pdo, $who, $ids, $title, $phone, $url, $ref !== '' ? $kind . '-' . $ref : '', $kind);
        } catch (Throwable $e) {
            error_log('notice ' . $kind . ': ' . $e->getMessage());
        }
    }

    /** Tells every super admin. */
    function notice_owners(PDO $pdo, string $kind, string $title, $body, string $url, string $ref = ''): void
    {
        try {
            notice($pdo, $kind, 'owner', $pdo->query('SELECT id FROM super_admin WHERE status = 1')->fetchAll(PDO::FETCH_COLUMN), $title, $body, $url, $ref);
        } catch (Throwable $e) {
            error_log('notice_owners: ' . $e->getMessage());
        }
    }

    /** Ids of the people who may sign in to the admin portal. */
    function notice_admins(PDO $pdo): array
    {
        try {
            return array_map('intval', $pdo->query('SELECT id FROM staffs WHERE admin = 1 AND status = 1')->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable $e) {
            return [];
        }
    }

    /** Ids of the parents of these students (approved links only). */
    function notice_parents(PDO $pdo, array $studentIds): array
    {
        $out = [];
        try {
            foreach (array_chunk(array_values(array_unique(array_filter(array_map('intval', $studentIds)))), 500) as $ids) {
                $out = array_merge($out, $pdo->query('SELECT parent_id FROM parent_student WHERE status = 1 AND student_id IN (' . implode(',', $ids) . ')')->fetchAll(PDO::FETCH_COLUMN));
            }
        } catch (Throwable $e) {
            error_log('notice_parents: ' . $e->getMessage());
        }
        return array_values(array_unique(array_map('intval', $out)));
    }

    /** One line of plain text. */
    function notice_line(string $s, int $max): string
    {
        $s = trim((string) preg_replace('/\s+/u', ' ', $s));
        return mb_strlen($s) > $max ? rtrim(mb_substr($s, 0, $max - 1)) . '…' : $s;
    }

    function notice_keep(PDO $pdo, string $who, array $ids, string $kind, string $ref, string $title, string $body, string $url): void
    {
        try {
            static $made = false;
            if (!$made) {
                table_make($pdo, NOTICE_TABLE);
                $made = true;
            }
            if ($who === 'owner') { // a bursar only hears of money
                require_once __DIR__ . '/bursar.php';
                $ids = bursar_notice_ids($pdo, $ids, $url);
            }
            $now = date('Y-m-d H:i:s');
            foreach (array_chunk($ids, 300) as $some) {
                if ($ref !== '') {
                    $pdo->prepare('DELETE FROM app_notices WHERE who = ? AND kind = ? AND ref = ? AND read_at IS NULL AND user_id IN (' . implode(',', $some) . ')')->execute([$who, $kind, $ref]);
                }
                $args = [];
                foreach ($some as $id) {
                    array_push($args, $who, $id, $kind, $ref, $title, $body, $url, $now);
                }
                $pdo->prepare('INSERT INTO app_notices (who, user_id, kind, ref, title, body, url, created_at) VALUES ' . implode(',', array_fill(0, count($some), '(?,?,?,?,?,?,?,?)')))->execute($args);
            }
            if (random_int(1, 200) === 1) {
                $pdo->prepare('DELETE FROM app_notices WHERE created_at < ?')->execute([date('Y-m-d H:i:s', strtotime('-' . NOTICE_KEEP_DAYS . ' days'))]);
            }
        } catch (Throwable $e) {
            error_log('notice_keep: ' . $e->getMessage());
        }
    }

    /** Takes back unread notices, e.g. when a request was cancelled before anyone answered. $who, $ids: only of these people. */
    function notice_drop(PDO $pdo, string $kind, string $ref, string $who = '', ?array $ids = null): void
    {
        try {
            if ($ids === null || $ids) {
                $pdo->prepare('DELETE FROM app_notices WHERE kind = ? AND ref = ? AND read_at IS NULL' . ($who !== '' ? ' AND who = ?' : '')
                    . ($ids !== null ? ' AND user_id IN (' . implode(',', array_map('intval', $ids)) . ')' : ''))->execute($who !== '' ? [$kind, $ref, $who] : [$kind, $ref]);
            }
        } catch (Throwable $e) {
            // no table yet: nothing to take back
        }
    }

    /** The notice is no longer meant for these readers ('students', 'parents', 'staffs'): it goes, read or not. */
    function notice_withdraw(PDO $pdo, string $kind, string $ref, array $groups): void
    {
        try {
            foreach ($groups as $g) {
                $pdo->prepare('DELETE FROM app_notices WHERE kind = ? AND ref = ? AND who = ?')->execute([$kind, $ref, ['students' => 'student', 'parents' => 'parent', 'staffs' => 'staff'][$g]]);
            }
        } catch (Throwable $e) {
            // no table yet: nothing to take back
        }
    }

    /** True only the first time it is asked about $what; for things that a clock sets off (includes/notice-reminders.php). */
    function notice_once(PDO $pdo, string $kind, string $what): bool
    {
        try {
            table_make($pdo, NOTICE_TABLE);
            $st = $pdo->prepare("SELECT 1 FROM app_notices WHERE who = 'once' AND kind = ? AND ref = ? LIMIT 1");
            $st->execute([$kind, $what]);
            if ($st->fetchColumn()) {
                return false;
            }
            $now = date('Y-m-d H:i:s');
            return $pdo->prepare("INSERT INTO app_notices (who, user_id, kind, ref, title, created_at, read_at) VALUES ('once', 0, ?, ?, '', ?, ?)")->execute([$kind, $what, $now, $now]);
        } catch (Throwable $e) {
            error_log('notice_once: ' . $e->getMessage());
            return false; // it cannot be remembered, so better not at all than again and again
        }
    }

    // ---------- Showing them ----------

    /** The page a notice opens in this portal ('' = none), from the portal's folder. */
    function notice_url(array $n, string $portal): string
    {
        $u = (string) $n['url'];
        if ($u !== '' && $u[0] === '{') {
            $u = (string) (json_decode($u, true)[$portal] ?? '');
        }
        return preg_match('#^[a-z0-9_-]+(/[a-z0-9_.-]+)*(\?[^\s"<>\\\\]*)?(\#[\w-]*)?$#i', $u) ? $u : '';
    }

    /** Is the page being shown the one this notice opens? */
    function notice_is_here(string $url, string $path): bool
    {
        if ($url === '' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || strtok($url, '?#') !== $path) {
            return false;
        }
        parse_str((string) parse_url('/' . $url, PHP_URL_QUERY), $want);
        foreach ($want as $k => $v) {
            if (!is_string($_GET[$k] ?? null) || $_GET[$k] !== $v) {
                return false;
            }
        }
        return true;
    }

    /**
     * Unread notices of the signed-in person, newest first, with 'open' (the page) and 'icon'. Read once for each page.
     * Opening the page a notice points to marks it as read.
     */
    function notice_unread(PDO $pdo, string $portal, int $userId): array
    {
        static $kept = [];
        $who = push_people($portal);
        if (isset($kept[$who . $userId]) || $userId <= 0) {
            return $kept[$who . $userId] ?? [];
        }
        $out = $seen = [];
        try {
            $st = $pdo->prepare('SELECT id, kind, title, body, url, created_at FROM app_notices WHERE who = ? AND user_id = ? AND read_at IS NULL ORDER BY created_at DESC, id DESC LIMIT 100');
            $st->execute([$who, $userId]);
            $path = function_exists('ui_here') ? (string) ui_here()['path'] : '';
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $n) {
                $n['open'] = notice_url($n, $portal);
                $n['icon'] = notice_kinds()[$n['kind']]['icon'] ?? 'bell';
                if (notice_is_here($n['open'], $path)) {
                    $seen[] = (int) $n['id'];
                } else {
                    $out[] = $n;
                }
            }
            if ($seen) {
                $pdo->prepare('UPDATE app_notices SET read_at = ? WHERE id IN (' . implode(',', $seen) . ')')->execute([date('Y-m-d H:i:s')]);
            }
        } catch (Throwable $e) {
            // no notice was ever made here, so the table is not there yet
        }
        return $kept[$who . $userId] = $out;
    }

    function notice_mark_all(PDO $pdo, string $portal, int $userId): void
    {
        try {
            $pdo->prepare('UPDATE app_notices SET read_at = ? WHERE who = ? AND user_id = ? AND read_at IS NULL')->execute([date('Y-m-d H:i:s'), push_people($portal), $userId]);
        } catch (Throwable $e) {
            // nothing to mark
        }
    }

    /** "Today, 9:40am", "Yesterday, 2:05pm" or "Mon 3 Nov, 9:40am". */
    function notice_when(string $at): string
    {
        $t = (int) strtotime($at);
        $day = date('Y-m-d', $t);
        return ($day === date('Y-m-d') ? 'Today' : ($day === date('Y-m-d', strtotime('-1 day')) ? 'Yesterday' : date('D j M', $t))) . ', ' . date('g:ia', $t);
    }

    /** One line of a bell panel or of the notifications page. */
    function notice_row(array $n, string $prefix, bool $unread = true): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $in = '<div class="d-flex" style="gap:.75rem"><span class="row-ico' . ($unread ? ' is-accent' : '') . '"><i class="fe fe-' . $h($n['icon']) . '" aria-hidden="true"></i></span><div class="row-main">'
            . '<strong style="white-space:normal">' . $h($n['title']) . '</strong>' . ($n['body'] !== '' ? '<small style="white-space:normal">' . $h($n['body']) . '</small>' : '')
            . '<small>' . $h(notice_when($n['created_at'])) . ($unread ? ' <span class="sr-only">new</span>' : '') . '</small></div></div>';
        return $n['open'] !== '' ? '<a class="list-group-item list-group-item-action bg-transparent" href="' . $h($prefix . $n['open']) . '">' . $in . '</a>'
            : '<div class="list-group-item bg-transparent">' . $in . '</div>';
    }

    /** The first lines of a bell panel. */
    function notice_bell_rows($pdo, string $portal, int $userId, int $max = 8): string
    {
        require_once __DIR__ . '/ui.php';
        $all = $pdo instanceof PDO ? notice_unread($pdo, $portal, $userId) : [];
        $prefix = ui_here()['prefix'];
        $html = '';
        foreach (array_slice($all, 0, $max) as $n) {
            $html .= notice_row($n, $prefix);
        }
        if (($more = count($all) - $max) > 0) {
            $html .= '<a class="list-group-item list-group-item-action bg-transparent text-center" href="' . $prefix . notice_page($portal) . '"><small>' . $more . ' more</small></a>';
        }
        return $html;
    }

    /** The page with every notice, for each portal. */
    function notice_page(string $portal): string
    {
        return ['student' => 'dashboard', 'parent' => 'dashboard', 'staffs' => 'academics', 'admin' => 'profile', 'super-admin' => 'profile'][$portal] . '/notifications.php';
    }

    /** The page in the school's own portals (includes/student-school.php). */
    function notices_ui_post(PDO $pdo, array $viewer): void
    {
        notice_mark_all($pdo, $viewer['kind'] === 'staff' ? 'staffs' : $viewer['kind'], $viewer['id']);
        sp_back($viewer['self'], 'Everything is marked as read.');
    }

    function notices_ui_html(PDO $pdo, array $viewer): string
    {
        return notice_page_html($pdo, $viewer['kind'] === 'staff' ? 'staffs' : $viewer['kind'], $viewer['id']);
    }

    /** [heading, lines] of what the bell shows besides the notices: work that waits, unread messages. The same lines as in the bell. */
    function notice_waiting(PDO $pdo, string $portal, int $userId): array
    {
        try {
            if ($portal === 'super-admin') {
                require_once dirname(__DIR__) . '/super-admin/includes/attention.php';
                return ['Needs attention', attention_rows($pdo)];
            }
            if ($portal === 'parent') {
                require_once __DIR__ . '/parent-notify.php';
                return ['New for you', parent_notif_rows($pdo, $userId)];
            }
            if ($portal === 'student') {
                require_once __DIR__ . '/student-bell.php';
                return ['Waiting for you', student_bell_rows($pdo, $userId)];
            }
            require_once __DIR__ . '/staff-bell.php';
            return ['Messages', staff_message_rows($pdo, $userId, 'messages.php?id=')]; // in the same folder as this page
        } catch (Throwable $e) {
            error_log('notice_waiting: ' . $e->getMessage());
            return ['', ''];
        }
    }

    /** The notifications page: answers "mark all as read" and returns the page's HTML. */
    function notice_page_html(PDO $pdo, string $portal, int $userId): string
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (is_string($_POST['csrf_token'] ?? null) && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $_POST['csrf_token'])) {
                notice_mark_all($pdo, $portal, $userId);
            }
            header('Location: notifications.php', true, 303);
            exit;
        }
        if (isset($_GET['news'])) {
            require_once __DIR__ . '/notice-reads.php';
            notice_read_news($pdo, push_people($portal), $userId, $_GET['news']);
        }
        $rows = [];
        try {
            $st = $pdo->prepare('SELECT id, kind, title, body, url, created_at, read_at FROM app_notices WHERE who = ? AND user_id = ? ORDER BY created_at DESC, id DESC LIMIT 200');
            $st->execute([push_people($portal), $userId]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // none yet
        }
        $new = count(array_filter($rows, static fn($r) => $r['read_at'] === null));
        [$head, $waiting] = notice_waiting($pdo, $portal, $userId);
        $kept = 'Kept for ' . NOTICE_KEEP_DAYS . ' days.';
        $html = '<header class="phead"><div><h1 class="page-title">Notifications</h1><p>' . ($new ? $new . ' new. ' : '') . ($waiting === '' ? $kept : 'The same as in the bell, and your earlier news.') . '</p></div>'
            . ($new ? '<div class="phead-actions"><form method="post"><input type="hidden" name="csrf_token" value="' . htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES) . '"><button class="btn btn-secondary">Mark all as read</button></form></div>' : '') . '</header>';
        if ($waiting !== '') {
            $html .= '<h2 class="h5">' . $head . '</h2><div class="block mb-4"><div class="list-group list-group-flush">' . $waiting . '</div></div><h2 class="h5 mb-0">News</h2><p class="text-muted">' . ($rows ? '' : 'No other news yet. ') . $kept . '</p>';
            if (!$rows) {
                return $html;
            }
        }
        if (!$rows) {
            return $html . '<div class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-bell" aria-hidden="true"></i></span><h3>Nothing yet</h3><p>News for you will show here and in the bell.</p></div></div>';
        }
        $html .= '<div class="block"><div class="list-group list-group-flush">';
        foreach ($rows as $n) {
            $n['open'] = notice_url($n, $portal);
            $n['icon'] = notice_kinds()[$n['kind']]['icon'] ?? 'bell';
            $html .= notice_row($n, ui_here()['prefix'], $n['read_at'] === null);
        }
        return $html . '</div></div>';
    }
}
