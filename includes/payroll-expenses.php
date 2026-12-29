<?php
/**
 * Paid salaries in School Expenses: one line a month for the salaries and one for the school's part of the pension.
 *
 * payroll_expenses remembers which expense belongs to which month, so a line is made once and changes when more people are
 * marked paid or one is set back. Payroll asks each time; nothing is written on its own.
 *   kind 'month'    one row for the month: whoever holds it works on the month, others wait. Keeps how the salaries are counted.
 *   kind 'salary', 'pension'   expense_id = the line; NULL = someone took the line out of School Expenses, so it is not made again unasked.
 */
declare(strict_types=1);

require_once __DIR__ . '/bursar.php';
require_once __DIR__ . '/money-lines.php';

if (!function_exists('pe_ensure')) {

    function pe_ensure(PDO $pdo): void
    {
        try {
            $pdo->query('SELECT 1 FROM payroll_expenses LIMIT 1')->fetchAll();
            return; // some schools' accounts may not make tables, also when they are there
        } catch (PDOException $e) {
            // not there yet
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS payroll_expenses (
            month DATE NOT NULL,
            kind VARCHAR(10) NOT NULL,
            expense_id INT NULL,
            amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            basis VARCHAR(10) NOT NULL DEFAULT '',
            made_by INT NULL,
            made_at DATETIME NOT NULL,
            PRIMARY KEY (month, kind),
            KEY idx_expense (expense_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    /** How the salaries are counted. HR Settings chooses; a month keeps what it started with. */
    function pe_bases(): array
    {
        return ['full' => 'Full pay, before tax, staff pension and loans are taken off', 'net' => 'Take-home pay only'];
    }

    /** SQL: what one payslip p costs the school in salary. Days not worked and fines are not paid out, so they do not count. */
    function pe_cost_sql(string $basis): string
    {
        return $basis === 'net' ? 'p.net_salary'
            : "GREATEST(p.net_salary, p.basic_salary + COALESCE(p.total_allowances, 0) - COALESCE((SELECT SUM(d.amount) FROM payroll_deductions d WHERE d.payroll_id = p.id AND d.deduction_type IN ('absence', 'late', 'penalty')), 0))";
    }

    /** What is paid for a month ("2026-10"): ['n', 'salary', 'pension', 'last' => last day paid]. */
    function pe_totals(PDO $pdo, string $month, string $basis): array
    {
        $st = $pdo->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(' . pe_cost_sql($basis) . "), 0) AS salary, COALESCE(SUM(p.employer_pension), 0) AS pension, MAX(p.payment_date) AS last
            FROM payroll p WHERE p.month = ? AND p.status = 'paid'");
        $st->execute([$month . '-01']);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return ['n' => (int) $r['n'], 'salary' => round((float) $r['salary'], 2), 'pension' => round((float) $r['pension'], 2), 'last' => (string) $r['last']];
    }

    /** The lines of a month that are in School Expenses now: ['basis' => 'full'|'net'|'', 'salary' => [...]|null, 'pension' => ..., 'out' => kinds taken out by hand]. */
    function pe_lines(PDO $pdo, string $month): array
    {
        $out = ['basis' => '', 'salary' => null, 'pension' => null, 'out' => []];
        try {
            $st = $pdo->prepare('SELECT x.kind, x.amount AS wrote, x.basis, e.id, e.description, e.amount, e.date, e.session, e.term
                FROM payroll_expenses x LEFT JOIN expenses e ON e.id = x.expense_id WHERE x.month = ?');
            $st->execute([$month . '-01']);
        } catch (PDOException $e) {
            return $out; // the table is not there yet
        }
        return pe_sort_lines($st->fetchAll(PDO::FETCH_ASSOC));
    }

    function pe_sort_lines(array $rows): array
    {
        $out = ['basis' => '', 'salary' => null, 'pension' => null, 'out' => []];
        foreach ($rows as $r) {
            if ($r['kind'] === 'month') {
                $out['basis'] = (string) $r['basis'];
            } elseif ($r['id'] === null) {
                $out['out'][] = $r['kind'];
            } else {
                $out[$r['kind']] = ['id' => (int) $r['id'], 'description' => (string) $r['description'], 'amount' => round((float) $r['amount'], 2), 'date' => (string) $r['date'],
                    'session' => (string) $r['session'], 'term' => (int) $r['term'], 'by_hand' => abs((float) $r['amount'] - (float) $r['wrote']) > 0.004];
            }
        }
        return $out;
    }

    /** The lines Payroll made: expense id => ['month' => '2026-10', 'kind' => 'salary']. */
    function pe_links(PDO $pdo): array
    {
        $out = [];
        try {
            foreach ($pdo->query("SELECT expense_id, DATE_FORMAT(month, '%Y-%m') AS month, kind FROM payroll_expenses WHERE expense_id IS NOT NULL") as $r) {
                $out[(int) $r['expense_id']] = ['month' => (string) $r['month'], 'kind' => (string) $r['kind']];
            }
        } catch (PDOException $e) {
            // the table is not there yet
        }
        return $out;
    }

    /** Is a salary line with these words and this date about the payroll of $month? A month named in the words decides, else the date. */
    function pe_about_month(string $words, string $date, string $month): bool
    {
        [$y, $m] = array_map('intval', explode('-', $month));
        $names = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];
        // "May" only with a capital: "this may change" is not a month
        preg_match_all('/\b(?:((?i:jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|june?|july?|aug(?:ust)?|sept?(?:ember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?))|(M(?i:ay)))\b\.?,?\s*(20\d\d)?/', $words, $found, PREG_SET_ORDER);
        if ($found) {
            foreach ($found as $f) {
                $n = array_search(strtolower(substr($f[1] !== '' ? $f[1] : $f[2], 0, 3)), $names, true) + 1;
                if ($n === $m && (empty($f[3]) || (int) $f[3] === $y)) {
                    return true;
                }
            }
            return false;
        }
        return $date >= $month . '-01' && $date <= date('Y-m-10', strtotime($month . '-01 +1 month'));
    }

    /** Lines typed by hand that look like the salaries of this month, so that nothing is counted twice. */
    function pe_similar(PDO $pdo, string $month): array
    {
        $links = pe_links($pdo);
        $st = $pdo->prepare('SELECT id, description, note, amount, date FROM expenses WHERE ' . money_salary_sql($pdo) . ' AND date BETWEEN ? AND ? ORDER BY date, id');
        $st->execute([date('Y-m-d', strtotime($month . '-01 -15 days')), date('Y-m-t', strtotime($month . '-01 +3 months'))]);
        $out = [];
        foreach ($st as $r) {
            if (!isset($links[(int) $r['id']]) && pe_about_month($r['description'] . ' ' . $r['note'], (string) $r['date'], $month)) {
                $out[(int) $r['id']] = ['description' => (string) $r['description'], 'amount' => (float) $r['amount'], 'date' => (string) $r['date']];
            }
        }
        return $out;
    }

    /** The months whose salaries Payroll has put in School Expenses and that a line typed by hand is about. */
    function pe_months_of(PDO $pdo, string $words, string $date): array
    {
        $months = array_unique(array_column(pe_links($pdo), 'month'));
        return array_values(array_filter($months, static fn($m) => $date >= date('Y-m-d', strtotime("$m-01 -15 days")) && $date <= date('Y-m-t', strtotime("$m-01 +3 months")) && pe_about_month($words, $date, $m)));
    }

    /** The term a day belongs to: the last one that had started, else the term now. [academic year, term number] */
    function pe_term(PDO $pdo, string $date, string $session, int $term): array
    {
        try {
            $st = $pdo->prepare("SELECT session, term_id FROM academic_terms WHERE start_date IS NOT NULL AND start_date > '2000-01-01' AND start_date <= ? ORDER BY start_date DESC LIMIT 1");
            $st->execute([$date]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if ($r && in_array((int) $r['term_id'], [1, 2, 3], true)) {
                return [(string) $r['session'], (int) $r['term_id']];
            }
        } catch (PDOException $e) {
            // no dates here
        }
        return [$session, in_array($term, [1, 2, 3], true) ? $term : 1];
    }

    /** What the person sees on the screen of the two lines, sent with the form. */
    function pe_shown(array $lines): string
    {
        return ($lines['salary'] ? number_format($lines['salary']['amount'], 2, '.', '') : '-') . '|' . ($lines['pension'] ? number_format($lines['pension']['amount'], 2, '.', '') : '-');
    }

    /**
     * Brings the lines of a month in step with what is marked paid. Call it after the payslips are saved, never in a transaction.
     * $o: 'add' => make the lines when they are not there; 'basis' => 'full'|'net' for a new month; 'seen' => ids of look-alike lines the person was told about;
     *     'shown' => pe_shown() of the page; 'by' => account; 'session', 'term' => the term now.
     * Returns ['text' => what happened, 'log' => the same for the activity log, 'similar' => look-alike lines that stopped it, 'kept' => true when a line changed by hand was left alone].
     */
    function pe_sync(PDO $pdo, string $month, array $o): array
    {
        pe_ensure($pdo);
        $ready = money_ensure($pdo);
        $first = $month . '-01';
        $name = date('F Y', strtotime($first));
        $by = $o['by'] ?? null;
        $now = date('Y-m-d H:i:s');
        $money = static fn($v): string => fee_money($v, abs($v - round($v)) > 0.004 ? 2 : 0);
        $out = ['text' => '', 'log' => '', 'similar' => [], 'kept' => false];
        $pdo->beginTransaction();
        try {
            // The month's own row first: a second person waits here until this one is finished.
            $pdo->prepare("INSERT INTO payroll_expenses (month, kind, basis, made_by, made_at) VALUES (?, 'month', '', ?, ?) ON DUPLICATE KEY UPDATE month = VALUES(month)")->execute([$first, $by, $now]);
            $st = $pdo->prepare('SELECT x.kind, x.amount AS wrote, x.basis, e.id, e.description, e.amount, e.date, e.session, e.term
                FROM payroll_expenses x LEFT JOIN expenses e ON e.id = x.expense_id WHERE x.month = ? FOR UPDATE');
            $st->execute([$first]);
            $lines = pe_sort_lines($st->fetchAll(PDO::FETCH_ASSOC));
            $linked = $lines['salary'] || $lines['pension'];
            $basis = $linked && isset(pe_bases()[$lines['basis']]) ? $lines['basis'] : (isset(pe_bases()[$o['basis'] ?? '']) ? $o['basis'] : 'full');
            $add = !empty($o['add']);
            if ($add && !$lines['salary']) {
                $new = array_diff_key(pe_similar($pdo, $month), array_flip(array_map('intval', $o['seen'] ?? [])));
                if ($new) {
                    $pdo->rollBack();
                    $out['similar'] = $new;
                    return $out;
                }
            }
            $t = pe_totals($pdo, $month, $basis);
            [$shownSalary, $shownPension] = array_pad(explode('|', (string) ($o['shown'] ?? '')), 2, '');
            $said = $log = [];
            foreach (['salary' => ['Staff salaries', 'salaries', $basis === 'net' ? 'From Payroll: take-home pay' : 'From Payroll: pay before tax, pension and loans', $shownSalary],
                'pension' => ['Employer pension', 'the employer\'s pension', 'From Payroll: the school\'s part of the pension', $shownPension]] as $kind => [$title, $word, $note, $shown]) {
                $want = $t[$kind];
                $line = $lines[$kind];
                if ($line) {
                    if ($line['by_hand'] && $shown !== number_format($line['amount'], 2, '.', '')) {
                        $out['kept'] = true;
                        continue;
                    }
                    if ($want <= 0) {
                        $pdo->prepare('DELETE FROM expenses WHERE id = ?')->execute([$line['id']]);
                        if ($ready) {
                            money_expense_category($pdo, $line['id'], 0, $by);
                        }
                        $pdo->prepare('DELETE FROM payroll_expenses WHERE month = ? AND kind = ?')->execute([$first, $kind]);
                        $said[] = "$word taken out";
                        $log[] = "$title line {$money($line['amount'])} taken out";
                    } elseif (abs($want - $line['amount']) > 0.004) {
                        $pdo->prepare('UPDATE expenses SET amount = ?, updated_by = ? WHERE id = ?')->execute([$want, $by, $line['id']]);
                        $pdo->prepare('UPDATE payroll_expenses SET amount = ? WHERE month = ? AND kind = ?')->execute([$want, $first, $kind]);
                        $said[] = "$word now {$money($want)} (was {$money($line['amount'])})";
                        $log[] = "$title from {$money($line['amount'])} to {$money($want)}";
                    } elseif ($line['by_hand']) {
                        $pdo->prepare('UPDATE payroll_expenses SET amount = ? WHERE month = ? AND kind = ?')->execute([$want, $first, $kind]);
                    }
                    continue;
                }
                if ($want <= 0 || !($add || ($linked && !in_array($kind, $lines['out'], true)))) {
                    continue;
                }
                $date = $t['last'] !== '' && $t['last'] <= date('Y-m-d') ? $t['last'] : date('Y-m-d');
                [$session, $term] = $linked ? [($lines['salary'] ?? $lines['pension'])['session'], ($lines['salary'] ?? $lines['pension'])['term']] : pe_term($pdo, $date, (string) ($o['session'] ?? ''), (int) ($o['term'] ?? 0));
                $pdo->prepare('INSERT INTO expenses (description, amount, session, term, date, note, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute(["$title, $name", $want, $session, $term, $date, $note, $by]);
                $id = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO payroll_expenses (month, kind, expense_id, amount, made_by, made_at) VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE expense_id = VALUES(expense_id), amount = VALUES(amount), made_by = VALUES(made_by), made_at = VALUES(made_at)')->execute([$first, $kind, $id, $want, $by, $now]);
                if ($ready) {
                    $cat = $pdo->query("SELECT id FROM money_categories WHERE kind = 'expense' AND code = 'salaries' AND status = 1 LIMIT 1")->fetchColumn();
                    if ($cat) {
                        money_expense_category($pdo, $id, (int) $cat, $by);
                    }
                }
                $said[] = "$word {$money($want)} added" . ($said ? '' : ' under ' . ([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$term] ?? '') . " $session");
                $log[] = "$title {$money($want)} added";
            }
            if (!$linked && $log) {
                $pdo->prepare("UPDATE payroll_expenses SET basis = ? WHERE month = ? AND kind = 'month'")->execute([$basis, $first]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        $out['text'] = $said ? 'School Expenses: ' . implode('; ', $said) . '.' : '';
        $out['log'] = $log ? "$name: " . implode('; ', $log) : '';
        return $out;
    }

    /** Before an expense is deleted: a line of Payroll is remembered as taken out by hand. Call it inside the transaction, before the expense itself is locked. */
    function pe_forget(PDO $pdo, int $expenseId): void
    {
        $pdo->prepare('UPDATE payroll_expenses SET expense_id = NULL, amount = 0 WHERE expense_id = ?')->execute([$expenseId]);
    }
}
