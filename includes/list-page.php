<?php
/**
 * Long lists, one page at a time. The page prints only the first rows; the browser asks the same address for the next
 * ones, and for a search, another order or one class (?list_rows=1). The database looks at every row, the phone gets 16.
 *
 *   $rows = list_page($pdo, [
 *     'select' => 's.id, ...',  'from' => 'students s LEFT JOIN classes c ON .. WHERE ..',  'args' => [..],
 *     'order'  => ['s.id ASC'],            // the usual order, and the column "#"; the last one must be different in every row
 *     'cols'   => [1 => 's.admission_no', 2 => list_name('s.firstName', 's.lastName'), 6 => ['sort' => 'x', 'find' => 'y']],
 *     // optional: 'num' => 0 (the column "#"), 'per' => 16, 'class' => ['at' => 3] or also 'where' => 'a = ? OR b = ?', 'names' => [..],
 *     //           'search' => 'first search', 'url' => [address values], 'ids' => ['s.id', 'extra condition'], 'map' => function (array $row): array
 *   ]);
 *   foreach ($rows as $index => $row) { ?> <tr>..</tr> <?php } ?> </tbody></table> <?= list_page_end() ?>
 *
 * $index counts through all pages. The rest (fetching, Back, ticks, "All classes") is in ui/rinda.js. Read only.
 */
if (!function_exists('list_page')) {

    /** Is this the browser asking for more of a list? */
    function list_page_asked(): bool
    {
        return isset($_GET['list_rows']) || isset($_GET['list_ids']);
    }

    function list_name(string $first, string $last): string
    {
        return "TRIM(CONCAT(COALESCE($first, ''), ' ', COALESCE($last, '')))";
    }

    /** An amount as it is written in a list. */
    function list_money_sql(string $x): string
    {
        return "CONCAT('₦', FORMAT($x, 2))";
    }

    /** Letters with marks are found without them (Ọlátúnjí: olatunji), as in the other lists (ui/rinda.js). */
    function list_plain_sql(string $x): string
    {
        $x = "CONVERT($x USING utf8mb4)";
        foreach (["\u{300}" => '', "\u{301}" => '', "\u{304}" => '', "\u{323}" => '', 'ɓ' => 'b', 'ɗ' => 'd', 'ƙ' => 'k', 'ƴ' => 'y', 'Ɓ' => 'B', 'Ɗ' => 'D', 'Ƙ' => 'K', 'Ƴ' => 'Y', '’' => "''", '‘' => "''", 'ʼ' => "''"] as $a => $b) {
            $x = "REPLACE($x, '$a', '$b')";
        }
        return $x;
    }

    /** Conditions for the words in the search box: every word must be somewhere in the row; "in quotes" stays together. */
    function list_search_sql(PDO $pdo, array $spec, array $args, string $search): array
    {
        $search = strtr(trim(mb_substr($search, 0, 100)), ['’' => "'", '‘' => "'", 'ʼ' => "'"]);
        if ($search === '') {
            return ['', []];
        }
        $find = [];
        foreach ($spec['cols'] as $c) {
            $x = is_array($c) ? $c['find'] ?? '' : $c;
            if ($x !== '') {
                $find[] = "COALESCE($x, '')";
            }
        }
        $row = list_plain_sql("CONCAT_WS(' | ', " . implode(', ', $find) . ')') . ' COLLATE utf8mb4_general_ci';
        $sql = '';
        $more = [];
        preg_match_all('/"([^"]*)"?|[^\s"]+/u', $search, $m, PREG_SET_ORDER);
        foreach ($m as $w) {
            $word = isset($w[1]) ? $w[1] : $w[0];
            if (trim($word) !== '') {
                $sql .= " AND $row LIKE ?";
                $more[] = '%' . addcslashes($word, '\\%_') . '%';
            }
        }
        // "JSS 1": a word with a number after it belongs together, if any row has the two side by side.
        preg_match_all('/([^\s\d]{2,})\s+(\d{1,2}[a-z]?)(?=\s|$)/iu', (string) preg_replace('/"[^"]*"?/u', ' ', $search), $m, PREG_SET_ORDER);
        foreach ($m as $w) {
            $near = '(^|[^a-z0-9])' . preg_replace('/[^\p{L}\p{N}]/u', '.', $w[1]) . '[ ]*0*' . $w[2] . '([^0-9]|$)';
            $st = $pdo->prepare("SELECT 1 FROM {$spec['from']} AND $row REGEXP ? LIMIT 1");
            $st->execute(array_merge($args, [$near]));
            if ($st->fetchColumn()) {
                $sql .= " AND $row REGEXP ?";
                $more[] = $near;
            }
        }
        return [$sql, $more];
    }

    /** What the browser asks for (DataTables), checked. */
    function list_page_ask(array $q, int $per): array
    {
        $text = static fn($v): string => is_string($v) ? $v : '';
        $order = [];
        foreach (is_array($q['order'] ?? null) ? array_slice($q['order'], 0, 9) : [] as $o) {
            if (is_array($o) && is_scalar($o['column'] ?? null)) {
                $order[] = [(int) $o['column'], ($o['dir'] ?? '') === 'desc' ? 'DESC' : 'ASC'];
            }
        }
        $length = is_scalar($q['length'] ?? null) ? (int) $q['length'] : $per;
        return ['search' => $text(is_array($q['search'] ?? null) ? $q['search']['value'] ?? '' : ''), 'class' => $text($q['list_class'] ?? ''), 'order' => $order,
            'start' => is_scalar($q['start'] ?? null) ? max(0, (int) $q['start']) : 0, 'length' => $length === -1 ? -1 : min(500, max(1, $length))];
    }

    function list_page_json(array $a): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    /** How many rows the list has in all, without a search. */
    function list_page_total(): int
    {
        return (int) ($GLOBALS['LIST_PAGE']['total'] ?? 0);
    }

    function list_page(PDO $pdo, array $spec): array
    {
        $asked = list_page_asked();
        if (!$asked) {
            return list_page_rows($pdo, $spec, ['search' => '', 'class' => '', 'order' => [], 'start' => 0, 'length' => $spec['per'] ?? 16]);
        }
        session_write_close();
        try {
            $rows = list_page_rows($pdo, $spec, list_page_ask($_GET, $spec['per'] ?? 16));
        } catch (Throwable $e) {
            error_log('list_page: ' . $e->getMessage());
            http_response_code(500);
            list_page_json(['failed' => true]);
        }
        if (!$rows) {
            list_page_json(['draw' => (int) ($_GET['draw'] ?? 0), 'recordsTotal' => list_page_total(), 'recordsFiltered' => $GLOBALS['LIST_PAGE']['count'], 'rows' => '']);
        }
        ob_start(); // the page now prints these rows, list_page_end() sends them
        return $rows;
    }

    function list_page_rows(PDO $pdo, array $spec, array $ask): array
    {
        $spec += ['args' => [], 'num' => 0, 'per' => 16, 'class' => null, 'search' => '', 'url' => $_GET, 'ids' => null, 'map' => null];
        if (stripos($spec['from'], ' WHERE ') === false) {
            $spec['from'] .= ' WHERE 1 = 1';
        }
        $args = $spec['args'];
        $run = static function (string $sql, array $args) use ($pdo): PDOStatement {
            $st = $pdo->prepare($sql);
            $st->execute($args);
            return $st;
        };
        $count = $total = (int) $run("SELECT COUNT(*) FROM {$spec['from']}", $args)->fetchColumn();
        [$where, $more] = list_search_sql($pdo, $spec, $args, $ask['search']);
        $col = static function (int $i, string $for) use ($spec): string {
            $c = $spec['cols'][$i] ?? '';
            return is_array($c) ? (string) ($c[$for] ?? '') : $c;
        };
        if ($ask['class'] !== '' && $spec['class']) {
            $is = $spec['class']['where'] ?? 'TRIM(' . $col($spec['class']['at'], 'find') . ') = ?';
            $where .= " AND ($is)";
            $more = array_merge($more, array_fill(0, substr_count($is, '?'), $ask['class']));
        }
        $args = array_merge($args, $more);
        if (isset($_GET['list_ids']) && $spec['ids']) {
            [$id, $only] = (array) $spec['ids'] + [1 => ''];
            list_page_json(['ids' => array_map('intval', $run("SELECT $id FROM {$spec['from']}$where" . ($only ? " AND ($only)" : ''), $args)->fetchAll(PDO::FETCH_COLUMN))]);
        }
        if ($where !== '') {
            $count = (int) $run("SELECT COUNT(*) FROM {$spec['from']}$where", $args)->fetchColumn();
        }
        $order = [];
        $back = false;
        foreach ($ask['order'] as [$i, $way]) {
            if ($i === $spec['num']) { // "#": the usual order, or that from the end
                $back = $way === 'DESC';
                break;
            }
            if ($col($i, 'sort') !== '') {
                $order[] = $col($i, 'sort') . ' ' . $way;
            }
        }
        foreach ($spec['order'] as $o) {
            $order[] = $back ? (substr($o, -5) === ' DESC' ? substr($o, 0, -5) . ' ASC' : preg_replace('/ ASC$/', '', $o) . ' DESC') : $o;
        }
        $per = $ask['length'];
        $start = $per > 0 ? $ask['start'] : 0;
        $rows = [];
        foreach ($run("SELECT {$spec['select']} FROM {$spec['from']}$where ORDER BY " . implode(', ', $order) . ($per > 0 ? " LIMIT $per OFFSET $start" : ''), $args)->fetchAll(PDO::FETCH_ASSOC) as $k => $r) {
            $rows[$back ? $count - $start - $k - 1 : $start + $k] = $spec['map'] ? $spec['map']($r) : $r;
        }
        $names = null;
        if ($spec['class'] && !list_page_asked() && $total >= 20) {
            $x = 'TRIM(' . $col($spec['class']['at'], 'find') . ')';
            $names = $spec['class']['names'] ?? $run("SELECT DISTINCT $x FROM {$spec['from']} AND COALESCE($x, '') <> ''", $spec['args'])->fetchAll(PDO::FETCH_COLUMN);
        }
        $GLOBALS['LIST_PAGE'] = ['total' => $total, 'count' => $count, 'per' => $spec['per'], 'names' => $names, 'search' => $spec['search'],
            'url' => basename((string) $_SERVER['SCRIPT_NAME']) . '?' . http_build_query(array_diff_key($spec['url'], ['list_rows' => 1, 'list_ids' => 1]) + ['list_rows' => 1])];
        return $rows;
    }

    /** Right after </table>. A list that fits on one page needs no fetching and stays as it is. */
    function list_page_end(): string
    {
        $p = $GLOBALS['LIST_PAGE'] ?? null;
        if (!$p) {
            return '';
        }
        if (list_page_asked()) {
            $html = (string) ob_get_contents();
            $from = stripos($html, '<tr', (int) stripos($html, '<tbody')); // not the headings
            $to = strripos($html, '</tr>');
            list_page_json(['draw' => (int) ($_GET['draw'] ?? 0), 'recordsTotal' => $p['total'], 'recordsFiltered' => $p['count'],
                'rows' => $from === false || $to === false ? '' : preg_replace('/>\s+</', '> <', substr($html, $from, $to + 5 - $from))]);
        }
        if ($p['total'] <= $p['per']) {
            return '';
        }
        $data = json_encode(['server-side' => 'true', 'ajax' => $p['url'], 'defer-loading' => (string) $p['total'], 'page-length' => (string) $p['per'],
            'list' => json_encode(['classes' => $p['names']], JSON_UNESCAPED_UNICODE)], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        // data-search and data-order are for lists that are searched in the browser; here they would make every cell an object.
        return "<script>(function (t, d) { for (var k in d) t.setAttribute('data-' + k, d[k]); t.querySelectorAll('tbody [data-search], tbody [data-order]').forEach(function (c) { c.removeAttribute('data-search'); c.removeAttribute('data-order'); }); })(document.currentScript.previousElementSibling, $data);</script>";
    }
}
