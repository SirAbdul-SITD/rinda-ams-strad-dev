<?php
/**
 * What clubs, elections and the library share: which classes something is for, forms, transactions,
 * the state of an election, copies of a book left, and the lines for the student's bell.
 */
declare(strict_types=1);

require_once __DIR__ . '/student-portal.php';

if (!function_exists('life_tx')) {
    /** Days a book is lent for, unless the librarian chooses another date. */
    define('LIFE_LOAN_DAYS', 14);
    /** Requests for books one student may have waiting. */
    define('LIFE_MAX_ASKED', 5);

    /** Icons a club can have: name in the icon font => what it stands for. */
    define('LIFE_CLUB_ICONS', ['star' => 'General', 'cpu' => 'Computers', 'book-open' => 'Reading and debate', 'edit-3' => 'Writing and press', 'music' => 'Music', 'film' => 'Drama and dance',
        'pen-tool' => 'Art', 'activity' => 'Sport', 'target' => 'Chess and games', 'zap' => 'Science', 'globe' => 'Languages and culture', 'sun' => 'Farming and nature', 'heart' => 'Service', 'shield' => 'Uniformed group']);

    /** "1 student", "2 students" */
    function life_n(int $n, string $one, string $many = ''): string
    {
        return $n . ' ' . ($n === 1 ? $one : ($many ?: $one . 's'));
    }

    /** A posted text on one line (or with its line breaks), cut to the length the column takes. */
    function life_text(string $key, int $max, bool $lines = false): string
    {
        $v = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
        $v = mb_check_encoding($v, 'UTF-8') ? $v : '';
        return trim(mb_substr(trim($lines ? str_replace("\r", '', $v) : preg_replace('/\s+/u', ' ', $v)), 0, $max));
    }

    function life_id(array $from, string $key): int
    {
        return is_scalar($from[$key] ?? null) ? min(2147483647, max(0, (int) $from[$key])) : 0;
    }

    /** A form of one or more buttons. $hidden: [name => value]. $ask: a question before it is sent. */
    function life_form(string $do, array $hidden, string $inside, string $ask = '', string $class = 'd-inline'): string
    {
        $out = '<form method="post" autocomplete="off" class="' . sp_h($class) . '"' . ($ask !== '' ? ' onsubmit="return confirm(' . sp_h(json_encode($ask)) . ')"' : '') . '>'
            . '<input type="hidden" name="csrf_token" value="' . sp_h($_SESSION['csrf_token'] ?? '') . '"><input type="hidden" name="do" value="' . sp_h($do) . '">';
        foreach ($hidden as $k => $v) {
            $out .= '<input type="hidden" name="' . sp_h($k) . '" value="' . sp_h($v) . '">';
        }
        return $out . $inside . '</form>';
    }

    /**
     * Runs $f in a transaction. $f returns '' when all is well, or the reason why not: then nothing is kept.
     * It must lock (SELECT ... FOR UPDATE) before it counts, so that two people at the same moment are taken one after the other.
     */
    function life_tx(PDO $pdo, callable $f): string
    {
        for ($try = 1; ; $try++) {
            $pdo->beginTransaction();
            try {
                $why = $f();
                $why === '' ? $pdo->commit() : $pdo->rollBack();
                return $why;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                // 1213 and 1205: the database asks to try again
                if ($try < 4 && $e instanceof PDOException && in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true)) {
                    usleep(random_int(20000, 80000));
                    continue;
                }
                throw $e;
            }
        }
    }

    // ---------- For which classes ----------

    /** Class ids kept as JSON; null = every class with the portal. */
    function life_classes(?string $json): ?array
    {
        $v = $json === null || $json === '' ? null : json_decode($json, true);
        return is_array($v) ? array_values(array_map('intval', $v)) : null;
    }

    function life_for_class(?string $json, int $classId): bool
    {
        $c = life_classes($json);
        return $c === null || in_array($classId, $c, true);
    }

    function life_class_names(PDO $pdo, ?string $json): string
    {
        $c = life_classes($json);
        return $c === null ? 'Every class' : implode(', ', array_column(array_intersect_key(sp_all_classes($pdo), array_flip($c)), 'class'));
    }

    /** Boxes to tick; a class chosen earlier stays in the list when its portal is closed. $every: classes without the student portal too. */
    function life_class_boxes(PDO $pdo, ?string $json, string $label, bool $every = false): string
    {
        $chosen = life_classes($json) ?? [];
        $out = '<fieldset class="form-group"><legend class="h6">' . sp_h($label) . '</legend><p class="form-text mt-0">Leave all empty for every class.</p><div class="life-boxes">';
        foreach (sp_all_classes($pdo) as $c) {
            if ($every || $c['on'] || in_array($c['id'], $chosen, true)) {
                $out .= '<div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="class' . $c['id'] . '" name="classes[]" value="' . $c['id'] . '"' . (in_array($c['id'], $chosen, true) ? ' checked' : '')
                    . '><label class="custom-control-label" for="class' . $c['id'] . '">' . sp_h($c['class']) . '</label></div>';
            }
        }
        return $out . '</div></fieldset>';
    }

    /** The ticked classes as they are stored. False when only unknown classes were sent: that must not become "every class". */
    function life_classes_posted(PDO $pdo)
    {
        $sent = array_map('intval', array_filter(is_array($_POST['classes'] ?? null) ? $_POST['classes'] : [], 'is_scalar'));
        $ids = array_values(array_intersect(array_keys(sp_all_classes($pdo)), $sent));
        return $sent ? ($ids ? json_encode($ids) : false) : null;
    }

    /** Small styles of these pages, printed with the page. */
    function life_css(): string
    {
        return '<style>.life-in{padding-left:1.5rem;padding-right:1.5rem}.life-out{margin:0 -1.5rem}.life-boxes{display:grid;grid-template-columns:repeat(auto-fill,minmax(8.5rem,1fr));gap:.25rem 1rem}.life-pick{display:flex;align-items:center;gap:.75rem;min-height:56px;margin:0;padding:.5rem 1.5rem;border-top:1px solid var(--border);font-weight:400;cursor:pointer}'
            . '.life-pick:hover{background:var(--surface-2)}.life-pick:has(input:checked){background:var(--accent-subtle)}.life-pick input{flex:none;width:20px;height:20px;margin:0}.life-found{margin-top:.5rem;border:1px solid var(--border);border-radius:var(--r-md);overflow:hidden}'
            . '.life-found:empty{display:none}.life-found button{display:block;width:100%;min-height:48px;padding:.5rem .75rem;border:0;border-top:1px solid var(--border);background:var(--surface);color:var(--text);text-align:left}'
            . '.life-found button:first-child{border-top:0}.life-found button:hover,.life-found button:focus{background:var(--surface-2)}.life-found small{display:block;color:var(--text-2)}.life-found p{margin:0;padding:.75rem;color:var(--text-2)}.life-text{white-space:pre-line;overflow-wrap:anywhere}'
            . '@media (max-width:767.98px){.life-pick{padding:.5rem 1rem}.life-in{padding-left:1rem;padding-right:1rem}.life-out{margin:0 -1rem}}</style>';
    }

    // ---------- Clubs ----------

    /** Clubs with the teacher's name and how many are members or asking (students who left the school do not count). */
    function life_clubs(PDO $pdo, string $where = '1 = 1', array $args = []): array
    {
        $st = $pdo->prepare("SELECT c.*, TRIM(CONCAT(t.first_name, ' ', t.last_name)) AS teacher,
                (SELECT COUNT(*) FROM club_members m JOIN students s ON s.id = m.student_id AND s.status = 1 WHERE m.club_id = c.id AND m.status = 'member') AS members,
                (SELECT COUNT(*) FROM club_members m JOIN students s ON s.id = m.student_id AND s.status = 1 WHERE m.club_id = c.id AND m.status = 'asked') AS asking
            FROM clubs c LEFT JOIN staffs t ON t.id = c.teacher_id WHERE $where ORDER BY c.status DESC, c.name, c.id");
        $st->execute($args);
        return array_column($st->fetchAll(PDO::FETCH_ASSOC), null, 'id');
    }

    function life_club_icon(array $c): string
    {
        return isset(LIFE_CLUB_ICONS[$c['icon']]) ? $c['icon'] : 'star';
    }

    // ---------- Elections ----------

    /** draft | soon (opened by the office, its time has not come) | open | closed | published */
    function life_election_state(array $e): string
    {
        if ($e['status'] !== 'open') {
            return in_array($e['status'], ['closed', 'published'], true) ? $e['status'] : 'draft';
        }
        if ((int) $e['closes_at'] <= time()) {
            return 'closed';
        }
        return (int) $e['opens_at'] > time() ? 'soon' : 'open';
    }

    /** "Fri 27 Nov, 2:00pm" */
    function life_when(?int $t): string
    {
        return $t ? date(date('Y', $t) === date('Y') ? 'D j M, g:ia' : 'D j M Y, g:ia', $t) : '';
    }

    /** Posts with their candidates, by name. The votes are only read when $votes is true. */
    function life_posts(PDO $pdo, int $electionId, bool $votes = false): array
    {
        $st = $pdo->prepare('SELECT id, title FROM election_posts WHERE election_id = ? ORDER BY position, id');
        $st->execute([$electionId]);
        $posts = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $posts[(int) $p['id']] = $p + ['candidates' => []];
        }
        $st = $pdo->prepare('SELECT k.id, k.post_id, k.student_id, k.motto, ' . ($votes ? 'k.votes, ' : '') . "TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.photo, TRIM(c.class) AS class
            FROM election_candidates k JOIN election_posts p ON p.id = k.post_id LEFT JOIN students s ON s.id = k.student_id LEFT JOIN classes c ON c.id = s.class_id
            WHERE p.election_id = ? ORDER BY " . ($votes ? 'k.votes DESC, ' : '') . 'name, k.id');
        $st->execute([$electionId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $k) {
            $posts[(int) $k['post_id']]['candidates'][(int) $k['id']] = $k;
        }
        return $posts;
    }

    /** Results of all posts, most votes first. Candidates level at the top are all shown as a tie. */
    function life_results_html(array $posts): string
    {
        $out = '';
        foreach ($posts as $p) {
            $all = array_sum(array_column($p['candidates'], 'votes'));
            $top = $p['candidates'] ? (int) max(array_column($p['candidates'], 'votes')) : 0;
            $first = count(array_filter($p['candidates'], static fn($k) => (int) $k['votes'] === $top));
            $out .= '<section class="block"><header class="block-head"><h2>' . sp_h($p['title']) . '</h2><p>' . life_n((int) $all, 'vote') . '</p></header><ul class="rows">';
            foreach ($p['candidates'] as $k) {
                $n = (int) $k['votes'];
                $won = $top > 0 && $n === $top;
                $out .= '<li>' . ui_avatar((string) $k['name'], sp_photo($k)) . '<span class="row-main"><strong>' . sp_h($k['name'] ?: 'Former student')
                    . ($won ? ' <span class="badge badge-' . ($first > 1 ? 'warning">Tie' : 'success">Elected') . '</span>' : '') . '</strong><small>' . sp_h($k['class']) . '</small>'
                    . '<span class="meter mt-2 d-block"><span style="width:' . ($all ? round($n / $all * 100) : 0) . '%"></span></span></span>'
                    . '<span class="row-end" style="min-width:5.5rem"><strong>' . $n . '</strong> ' . ($n === 1 ? 'vote' : 'votes') . '</span></li>';
            }
            $out .= '</ul></section>';
        }
        return $out;
    }

    // ---------- Library ----------

    /** Copies of a book that are with students now. Call after locking the book's row when something depends on it. */
    function life_book_out(PDO $pdo, int $bookId): int
    {
        $st = $pdo->prepare("SELECT COUNT(*) FROM library_loans WHERE book_id = ? AND status = 'out'");
        $st->execute([$bookId]);
        return (int) $st->fetchColumn();
    }

    /**
     * Books that match, with the copies out and the requests waiting: [rows, total].
     * $q: every word must be in the title, author, ISBN or category.
     */
    function life_books(PDO $pdo, string $q, string $category, bool $hidden, int $page, int $per): array
    {
        $where = ['b.status = ' . ($hidden ? 0 : 1)];
        $args = [];
        foreach (array_slice(preg_split('/\s+/u', trim($q), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 6) as $w) {
            $where[] = "CONCAT_WS(' ', b.title, b.author, b.isbn, b.category) LIKE ?";
            $args[] = '%' . addcslashes($w, '%_\\') . '%';
        }
        if ($category !== '') {
            $where[] = 'b.category = ?';
            $args[] = $category;
        }
        $sql = ' FROM library_books b WHERE ' . implode(' AND ', $where);
        $st = $pdo->prepare('SELECT COUNT(*)' . $sql);
        $st->execute($args);
        $total = (int) $st->fetchColumn();
        $st = $pdo->prepare("SELECT b.*, (SELECT COUNT(*) FROM library_loans l WHERE l.book_id = b.id AND l.status = 'out') AS lent,
            (SELECT COUNT(*) FROM library_loans l WHERE l.book_id = b.id AND l.status = 'asked') AS waiting" . $sql . ' ORDER BY b.title, b.id LIMIT ' . max(1, $per) . ' OFFSET ' . (max(1, $page) - 1) * $per);
        $st->execute($args);
        return [$st->fetchAll(PDO::FETCH_ASSOC), $total];
    }

    function life_categories(PDO $pdo): array
    {
        return $pdo->query("SELECT DISTINCT category FROM library_books WHERE status = 1 AND category IS NOT NULL AND category != '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
    }

    /** When a book is due: [text, badge colour]. */
    function life_due(string $due): array
    {
        $days = (int) round((strtotime($due) - strtotime('today')) / 86400);
        if ($days < 0) {
            return [life_n(-$days, 'day') . ' late', 'danger'];
        }
        return $days < 2 ? [$days ? 'Due tomorrow' : 'Due today', 'warning'] : ['Due ' . date('D j M', strtotime($due)), 'secondary'];
    }

    /** "Newer / older" links under a long list. $query: what the address keeps. */
    function life_pager(int $page, int $total, int $per, array $query): string
    {
        $last = max(1, (int) ceil($total / $per));
        if ($last === 1) {
            return '';
        }
        $a = static fn(int $p, string $t): string => $p < 1 || $p > $last ? '' : '<a class="btn btn-secondary" href="?' . sp_h(http_build_query($query + ['page' => $p])) . '">' . $t . '</a>';
        return '<nav class="d-flex align-items-center justify-content-between mb-4" aria-label="Pages"><span>' . $a($page - 1, 'Previous') . '</span><span class="text-muted">Page ' . $page . ' of ' . $last . '</span><span>' . $a($page + 1, 'Next') . '</span></nav>';
    }

    /** A student asked for a book: tells the librarians, or the whole office when none is chosen. */
    function library_asked(PDO $pdo, int $bookId, string $student): void
    {
        try {
            require_once __DIR__ . '/notices.php';
            $st = $pdo->prepare('SELECT title FROM library_books WHERE id = ?');
            $st->execute([$bookId]);
            $n = (int) $pdo->query("SELECT COUNT(*) FROM library_loans WHERE status = 'asked'")->fetchColumn();
            $text = [$student . ' asked for ' . $st->fetchColumn() . '.' . ($n > 1 ? ' ' . $n . ' requests are waiting.' : ''), $n > 1 ? $n . ' requests are waiting.' : 'A student asked for a book.'];
            $ids = sp_list($pdo, 'sp_librarians');
            if ($ids) { // only those who still work here
                $ids = $pdo->query('SELECT id FROM staffs WHERE status = 1 AND id IN (' . implode(',', $ids) . ')')->fetchAll(PDO::FETCH_COLUMN);
            }
            notice($pdo, 'library_ask', 'staff', $ids ?: notice_admins($pdo), 'Library request', $text, ['staffs' => 'academics/library.php?view=asked', 'admin' => 'academics/library.php?view=asked'], 'all');
            if (!$ids) { // with a librarian, the super admins see the number of requests in their bell and their phones stay quiet
                notice_owners($pdo, 'library_ask', 'Library request', $text, 'lms/library.php?view=asked', 'all');
            }
        } catch (Throwable $e) {
            error_log('library_asked: ' . $e->getMessage());
        }
    }

    /** The bell line about waiting requests goes away once none is left. */
    function library_asked_none(PDO $pdo): void
    {
        try {
            if (!$pdo->query("SELECT 1 FROM library_loans WHERE status = 'asked' LIMIT 1")->fetchColumn()) {
                require_once __DIR__ . '/notices.php';
                notice_drop($pdo, 'library_ask', 'all');
            }
        } catch (Throwable $e) {
            error_log('library_asked_none: ' . $e->getMessage());
        }
    }

    // ---------- The student's bell ----------

    /** An open vote not yet used, and library books due tomorrow or late: [icon, tone, title, text, href] each. */
    function life_news(PDO $pdo, array $me): array
    {
        $id = (int) $me['id'];
        $out = [];
        if (sp_feature($pdo, 'elections')) {
            $st = $pdo->prepare("SELECT e.id, e.title, e.classes, e.status, e.opens_at, e.closes_at FROM elections e WHERE e.status = 'open' AND e.opens_at <= ? AND e.closes_at > ?
                AND NOT EXISTS (SELECT 1 FROM election_voters v WHERE v.election_id = e.id AND v.student_id = ?) ORDER BY e.closes_at LIMIT 10");
            $st->execute([time(), time(), $id]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $e) {
                if (life_for_class($e['classes'], (int) $me['class_id'])) {
                    $out[] = ['check-circle', 'warning', 'Vote: ' . $e['title'], 'Voting closes ' . life_when((int) $e['closes_at']), 'elections.php?vote=' . (int) $e['id']];
                }
            }
        }
        if (sp_feature($pdo, 'library')) {
            $st = $pdo->prepare("SELECT b.title, l.due_on FROM library_loans l JOIN library_books b ON b.id = l.book_id WHERE l.student_id = ? AND l.status = 'out' AND l.due_on <= ? ORDER BY l.due_on LIMIT 5");
            $st->execute([$id, date('Y-m-d', strtotime('+1 day'))]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $b) {
                [$text, $tone] = life_due($b['due_on']);
                $out[] = ['book', $tone, $b['title'], 'Library book · ' . $text, 'library.php'];
            }
        }
        return $out;
    }
}
