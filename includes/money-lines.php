<?php
/**
 * School Expenses and Other income: categories, filters and the list, for the two pages, the Excel files and the home page.
 *
 * The expenses table is not changed. The category of an expense is kept beside it in expense_category_lines, and a line
 * without a row there has "No category". Other income has a table of its own (other_income).
 * A school that has none of these tables yet sees its expenses as before.
 */
declare(strict_types=1);

require_once __DIR__ . '/fee-totals.php';
require_once __DIR__ . '/bursar.php';

if (!function_exists('money_book')) {

    /** What the two pages say and which table they use. $kind: 'expense' or 'income'. */
    function money_book(string $kind): array
    {
        $books = [
            'expense' => ['table' => 'expenses', 'title' => 'School Expenses', 'one' => 'expense', 'many' => 'expenses', 'page' => 'expenses.php', 'save' => 'add-expense.php',
                'delete' => 'delete-expense.php', 'file' => 'expenses', 'spent' => 'spent', 'start' => [
                    'salaries' => 'Salaries and pension', 'Fuel and diesel', 'Electricity and water', 'Repairs and maintenance', 'Books and stationery', 'Printing and exams',
                    'Food and kitchen', 'Cleaning', 'Internet and phone', 'Transport', 'Furniture and equipment', 'Events and trips', 'Health and first aid', 'Bank charges and taxes', 'Other']],
            'income' => ['table' => 'other_income', 'title' => 'Other income', 'one' => 'income', 'many' => 'lines', 'page' => 'other-income.php', 'save' => 'other-income-save.php',
                'delete' => 'other-income-save.php', 'file' => 'other-income', 'spent' => 'received', 'start' => [
                    'Hall and field rent', 'Donations', 'Book sales', 'Uniform sales', 'Events and tickets', 'PTA contributions', 'Grants', 'Bank interest', 'Other']],
        ];
        return $books[$kind];
    }

    /** Makes the tables when they are first needed, and the starting list of categories once. Never call it inside a transaction. */
    function money_ensure(PDO $pdo): bool
    {
        static $done = null;
        if ($done !== null) {
            return $done;
        }
        if ($pdo->inTransaction()) {
            return money_ready($pdo);
        }
        try {
            if (!money_ready($pdo)) {
                $pdo->exec("CREATE TABLE IF NOT EXISTS money_categories (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    kind VARCHAR(10) NOT NULL,
                    name VARCHAR(60) NOT NULL,
                    code VARCHAR(20) NOT NULL DEFAULT '',
                    status TINYINT NOT NULL DEFAULT 1,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY uq_name (kind, name)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
                $pdo->exec("CREATE TABLE IF NOT EXISTS expense_category_lines (
                    expense_id INT NOT NULL PRIMARY KEY,
                    category_id INT NOT NULL,
                    set_by INT NULL,
                    set_at DATETIME NOT NULL,
                    KEY idx_category (category_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
                $pdo->exec("CREATE TABLE IF NOT EXISTS other_income (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    description VARCHAR(255) NOT NULL,
                    payer VARCHAR(150) NOT NULL DEFAULT '',
                    amount DECIMAL(14,2) NOT NULL,
                    session VARCHAR(30) NOT NULL,
                    term TINYINT NOT NULL,
                    `date` DATE NOT NULL,
                    note TEXT NULL,
                    category_id INT NULL,
                    created_by INT NULL,
                    updated_by INT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    KEY idx_term (session, term),
                    KEY idx_date (`date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
                money_ready($pdo, true);
            }
            // The starting list once only: what the school removes later stays removed.
            try {
                $pdo->query('SELECT 1 FROM app_settings LIMIT 1')->fetchAll();
            } catch (PDOException $e) { // made only when it is missing: some schools' accounts may not make tables, also when they are there
                require_once __DIR__ . '/admin-permissions.php';
                admin_perm_ensure($pdo);
            }
            if ($pdo->query("SELECT value FROM app_settings WHERE name = 'money_categories_made'")->fetchColumn() === false) {
                $add = $pdo->prepare('INSERT IGNORE INTO money_categories (kind, name, code) VALUES (?, ?, ?)');
                foreach (['expense', 'income'] as $kind) {
                    foreach (money_book($kind)['start'] as $code => $name) {
                        $add->execute([$kind, $name, is_string($code) ? $code : '']);
                    }
                }
                $pdo->exec("INSERT IGNORE INTO app_settings (name, value) VALUES ('money_categories_made', '1')");
            }
            return $done = money_ready($pdo);
        } catch (Throwable $e) {
            error_log('money_ensure: ' . $e->getMessage());
            return $done = false;
        }
    }

    /** Are the tables there? Only looks, so any page may ask. */
    function money_ready(PDO $pdo, bool $again = false): bool
    {
        static $ready = null;
        if ($ready === null || $again) {
            try {
                foreach (['money_categories', 'expense_category_lines', 'other_income'] as $t) {
                    $pdo->query("SELECT 1 FROM $t LIMIT 1")->fetchAll();
                }
                $ready = true;
            } catch (PDOException $e) {
                $ready = false;
            }
        }
        return $ready;
    }

    /** SQL: is this expense pay? Known by its words, or by the category for salaries that somebody chose for it. $t: the table's name in the query, with a dot. */
    function money_salary_sql(PDO $pdo, string $t = 'expenses.'): string
    {
        return '(' . bursar_salary_sql($t) . (money_ready($pdo) ? " OR EXISTS (SELECT 1 FROM expense_category_lines xs JOIN money_categories cs ON cs.id = xs.category_id
            WHERE xs.expense_id = {$t}id AND cs.code = 'salaries')" : '') . ')';
    }

    /** The same question for one saved expense. */
    function money_is_salary(PDO $pdo, int $expenseId): bool
    {
        $st = $pdo->prepare('SELECT 1 FROM expenses WHERE id = ? AND ' . money_salary_sql($pdo));
        $st->execute([$expenseId]);
        return (bool) $st->fetchColumn();
    }

    /** The school's categories: id => ['name', 'status', 'code'], by name with "Other" last. $all: also the ones taken off the list. */
    function money_categories(PDO $pdo, string $kind, bool $all = false): array
    {
        if (!money_ready($pdo)) {
            return [];
        }
        $st = $pdo->prepare('SELECT id, name, status, code FROM money_categories WHERE kind = ?' . ($all ? '' : ' AND status = 1')
            . (bursar_hides_salaries($pdo) ? " AND code <> 'salaries'" : '') . " ORDER BY name = 'Other', name");
        $st->execute([$kind]);
        $out = [];
        foreach ($st as $r) {
            $out[(int) $r['id']] = ['name' => (string) $r['name'], 'status' => (int) $r['status'], 'code' => (string) $r['code']];
        }
        return $out;
    }

    /** A category that may be chosen for a line, or null for "No category". $keep: the one the line has already may stay, also when it is off the list. */
    function money_category_ok(PDO $pdo, string $kind, int $id, ?int $keep = null): bool
    {
        return $id === 0 || $id === $keep || isset(money_categories($pdo, $kind)[$id]);
    }

    /** Puts one expense in a category, or in none (0). */
    function money_expense_category(PDO $pdo, int $expenseId, int $categoryId, ?int $by): void
    {
        if ($categoryId > 0) {
            $pdo->prepare('INSERT INTO expense_category_lines (expense_id, category_id, set_by, set_at) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE category_id = VALUES(category_id), set_by = VALUES(set_by), set_at = VALUES(set_at)')->execute([$expenseId, $categoryId, $by, date('Y-m-d H:i:s')]);
        } else {
            $pdo->prepare('DELETE FROM expense_category_lines WHERE expense_id = ?')->execute([$expenseId]);
        }
    }

    /** What the filters in the address mean. 'on': something is filtered. */
    function money_filters(PDO $pdo, string $kind, array $get, array $sessions): array
    {
        $text = static fn(string $k): string => is_string($get[$k] ?? null) ? trim($get[$k]) : '';
        $day = static function (string $v): string {
            $d = DateTime::createFromFormat('Y-m-d', $v);
            return $d && $d->format('Y-m-d') === $v ? $v : '';
        };
        $f = ['session' => in_array($text('session'), $sessions, true) ? $text('session') : '', 'term' => in_array((int) $text('term'), [1, 2, 3], true) ? (int) $text('term') : 0,
            'start_date' => $day($text('start_date')), 'end_date' => $day($text('end_date')), 'category' => '', 'turned' => false];
        $c = $text('category');
        if ($c === 'none' && money_ready($pdo)) {
            $f['category'] = 'none';
        } elseif ((int) $c > 0 && isset(money_categories($pdo, $kind, true)[(int) $c])) {
            $f['category'] = (string) (int) $c;
        }
        if ($f['start_date'] !== '' && $f['end_date'] !== '' && $f['start_date'] > $f['end_date']) { // the wrong way round: use them the right way and say so
            [$f['start_date'], $f['end_date'], $f['turned']] = [$f['end_date'], $f['start_date'], true];
        }
        $f['on'] = $f['session'] !== '' || $f['term'] || $f['start_date'] !== '' || $f['end_date'] !== '' || $f['category'] !== '';
        return $f;
    }

    /** The address of the list with these filters. */
    function money_query(array $f, array $change = []): string
    {
        $q = array_filter(array_intersect_key(array_merge($f, $change), array_flip(['session', 'term', 'start_date', 'end_date', 'category'])));
        return $q ? '?' . http_build_query($q) : '';
    }

    function money_day(?string $d): string
    {
        $t = $d ? strtotime($d) : false;
        return $t ? date('j M Y', $t) : (string) $d;
    }

    /** The filters in words, for the top of the page and the Excel file. */
    function money_filter_words(array $f, array $categories): string
    {
        $terms = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
        $parts = [];
        if ($f['term'] || $f['session'] !== '') {
            $parts[] = trim(($f['term'] ? $terms[$f['term']] : '') . ' ' . $f['session']);
        }
        if ($f['start_date'] !== '' || $f['end_date'] !== '') {
            $parts[] = $f['start_date'] !== '' && $f['end_date'] !== '' ? money_day($f['start_date']) . ' to ' . money_day($f['end_date'])
                : ($f['start_date'] !== '' ? 'from ' . money_day($f['start_date']) : 'until ' . money_day($f['end_date']));
        }
        if ($f['category'] !== '') {
            $parts[] = $f['category'] === 'none' ? 'No category' : ($categories[(int) $f['category']]['name'] ?? '');
        }
        return implode(', ', $parts);
    }

    /** The lines, newest first. A bursar who may not see salaries does not get those lines. */
    function money_rows(PDO $pdo, string $kind, array $f): array
    {
        $ready = money_ready($pdo);
        if ($kind === 'income' && !$ready) {
            return [];
        }
        $where = $args = [];
        if ($kind === 'expense' && bursar_hides_salaries($pdo)) {
            $where[] = 'NOT ' . money_salary_sql($pdo, 'm.');
        }
        foreach (['session' => 'm.session = ?', 'term' => 'm.term = ?', 'start_date' => 'm.`date` >= ?', 'end_date' => 'm.`date` <= ?'] as $k => $sql) {
            if ($f[$k]) {
                $where[] = $sql;
                $args[] = $f[$k];
            }
        }
        if ($f['category'] === 'none') {
            $where[] = 'c.id IS NULL';
        } elseif ($f['category'] !== '') {
            $where[] = 'c.id = ?';
            $args[] = (int) $f['category'];
        }
        $sql = 'SELECT m.id, m.description, m.amount, m.session, m.term, m.`date`, m.note, ' . ($kind === 'income' ? 'm.payer, ' : '') . ($ready ? 'c.id AS category_id, c.name AS category' : 'NULL AS category_id, NULL AS category')
            . ' FROM ' . money_book($kind)['table'] . ' m'
            . (!$ready ? '' : ($kind === 'income' ? ' LEFT JOIN money_categories c ON c.id = m.category_id' : ' LEFT JOIN expense_category_lines x ON x.expense_id = m.id LEFT JOIN money_categories c ON c.id = x.category_id'))
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY m.`date` DESC, m.id DESC';
        $st = $pdo->prepare($sql);
        $st->execute($args);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** A total for each category, biggest first and "No category" last: [['id' => 0, 'name' => ..., 'n' => ..., 'sum' => ...], ...]. */
    function money_by_category(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $id = (int) $r['category_id'];
            $out[$id] ??= ['id' => $id, 'name' => $id ? (string) $r['category'] : 'No category', 'n' => 0, 'sum' => 0.0];
            $out[$id]['n']++;
            $out[$id]['sum'] += (float) $r['amount'];
        }
        usort($out, static fn($a, $b) => [$a['id'] === 0, $b['sum']] <=> [$b['id'] === 0, $a['sum']]);
        return $out;
    }

    /** A short mark of how a line looks now. The form sends it back, so that nobody saves over somebody else's change without knowing. */
    function money_mark(array $r): string
    {
        return substr(sha1(json_encode([(string) $r['description'], number_format((float) $r['amount'], 2, '.', ''), (string) $r['session'], (int) $r['term'], (string) $r['date'],
            (string) ($r['note'] ?? ''), (string) ($r['payer'] ?? ''), (int) ($r['category_id'] ?? 0)], JSON_INVALID_UTF8_SUBSTITUTE)), 0, 16);
    }

    /** Was this form sent already? A second press of Save, or sending it again, must not add the same line twice. */
    function money_sent_before(string $once): bool
    {
        return $once !== '' && in_array($once, $_SESSION['money_once'] ?? [], true);
    }

    function money_sent(string $once): void
    {
        if ($once !== '') {
            $_SESSION['money_once'] = array_slice(array_merge($_SESSION['money_once'] ?? [], [$once]), -30);
        }
    }

    /** An amount as people type it: "45,000", "₦45000.50". Null when it is not one. */
    function money_typed($raw): ?float
    {
        $v = is_scalar($raw) ? (string) preg_replace('/[\s,₦\x{00A0}]+/u', '', (string) $raw) : '';
        return preg_match('/^\d{1,11}(\.\d{1,2})?$/D', $v) && (float) $v > 0 ? round((float) $v, 2) : null;
    }

    /** Other income of one term, for the home page. 0 when the school does not use it. */
    function other_income_total(PDO $pdo, string $session, int $term): float
    {
        if (!money_ready($pdo)) {
            return 0.0;
        }
        $st = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM other_income WHERE session = ? AND term = ?');
        $st->execute([$session, $term]);
        return (float) $st->fetchColumn();
    }
}
