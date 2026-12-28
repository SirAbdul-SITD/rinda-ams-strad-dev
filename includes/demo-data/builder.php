<?php
/**
 * Fills the demo school (see swap.php). Each file in parts/ returns function (DemoBuilder $d): void and adds
 * one area of the school with $d->insert('table', $rows); tables are named without the demo__ prefix.
 *
 * Rules for parts:
 *   - write only through insert() / update(), and never read a table: names without a prefix are the
 *     website's own data. Everything a later part needs is kept on this object.
 *   - the same every time: use mt_rand() (seeded per part), $d->pick() ..., never random_int().
 *   - dates are worked out from $d->today, so the school always looks lived-in.
 *   - nobody is real: names are common ones put together at random, emails end in example.com,
 *     phone numbers start 0800 000 or 0800 001.
 *   - files: only samples from super-admin/lms/demo-files/, named demo-* (60-learning.php copies them to the uploads). Nothing else is written.
 *   - a part may use functions of the app that work on what they are given, never one that takes the database: it would read and
 *     change the website's own tables.
 */
declare(strict_types=1);

final class DemoBuilder
{
    /** Password hashes: the public demo password, and one nobody knows (everyone else in the school). */
    const HASH_DEMO = '$2y$10$rajBXPGI1dQYTlsbFiHwoOrRF9qWC642yvvx.0j646q3nB6Vmdr6y';
    const HASH_NONE = '$2y$10$d7GhucQSOOtX2PdqC3PcPOzqrOaFOg4kb0K105uhJcFJGloYX4x9.';

    /** Of DEMO_PIN, the demo student's PIN. */
    const HASH_PIN = '$2y$10$D8fBE6sE00xapiZMzZHhj.AWvWihEubjTnWxocliEGG6xLbpFXnjS';

    // Real uploads are named after ids (uploads/student-profiles/1039.jpg), so demo people start far above them.
    const STAFF_BASE = 90000;
    const PARENT_BASE = 90000;
    const STUDENT_BASE = 900000;

    public DateTimeImmutable $today;   // midnight
    public DateTimeImmutable $now;
    public string $session;            // current academic year, "2026/2027"
    public string $prevSession;
    public int $term;                  // current term, 1 to 3
    /** Every term with data, oldest first: ['session','term' (1-3),'start','end' (Y-m-d),'current' (bool)] */
    public array $terms = [];
    /** Public holidays and breaks without school, Y-m-d => name */
    public array $holidays = [];

    // Filled by parts/10-school.php and 20-people.php; keyed by id.
    /** id => ['id','section'] */
    public array $sections = [];
    /** id => ['id','class','section_id','level' (0 = youngest),'teacher_id','subjects' => [subject ids]] */
    public array $classes = [];
    /** id => ['id','subject' (name),'class_id','teacher_id'] : one row per subject per class */
    public array $subjects = [];
    /** id => the staffs row, plus 'job' (teacher, admin, accountant, nurse, librarian, driver, cook, security, cleaner) */
    public array $staff = [];
    /** id => the parents row, plus 'children' => [student ids] */
    public array $parents = [];
    /** id => the students row, plus 'parent_id', 'ability' (0.40 to 0.97), 'joined_level' */
    public array $students = [];

    public int $demoParent = self::PARENT_BASE + 1;
    public int $demoStaff = self::STAFF_BASE + 1;
    public int $demoAdmin = self::STAFF_BASE + 2;
    public int $demoSuper = 0;         // set in 20-people.php

    private array $columns = [];

    public function __construct(public PDO $pdo, public array $owners, public string $siteUrl)
    {
        $this->now = new DateTimeImmutable('now');
        $this->today = $this->now->setTime(0, 0);
        $this->calendar();
    }

    public function build(): void
    {
        foreach (glob(__DIR__ . '/parts/*.php') as $file) {
            mt_srand(crc32(basename($file)));
            (require $file)($this);
        }
        mt_srand();
    }

    /** Adds rows. Every row of one call has the same keys. */
    public function insert(string $table, array $rows): void
    {
        if (!$rows) {
            return;
        }
        if (!is_array(reset($rows))) {
            $rows = [$rows];
        }
        $this->check($table);
        $keys = array_keys(reset($rows));
        $head = 'INSERT INTO `' . DEMO_NEW . $table . '` (`' . implode('`,`', $keys) . '`) VALUES ';
        foreach (array_chunk($rows, 300) as $chunk) {
            $vals = [];
            foreach ($chunk as $r) {
                $one = [];
                foreach ($keys as $k) {
                    $one[] = $this->value($r[$k]);
                }
                $vals[] = '(' . implode(',', $one) . ')';
            }
            $this->pdo->exec($head . implode(',', $vals));
        }
    }

    /** Changes demo rows, e.g. update('students', ['status' => 0], ['id' => 900003]). */
    public function update(string $table, array $set, array $where): void
    {
        $this->check($table);
        $f = fn(array $a, string $glue) => implode($glue, array_map(fn($k, $v) => "`$k` = " . $this->value($v), array_keys($a), $a));
        $this->pdo->exec('UPDATE `' . DEMO_NEW . $table . '` SET ' . $f($set, ', ') . ' WHERE ' . $f($where, ' AND '));
    }

    private function check(string $table): void
    {
        if (!preg_match('/^\w+$/', $table)) {
            throw new InvalidArgumentException("Bad table name: $table");
        }
    }

    private function value($v): string
    {
        if ($v === null) {
            return 'NULL';
        }
        if (is_int($v) || is_bool($v)) {
            return (string) (int) $v;
        }
        if ($v instanceof DateTimeInterface) {
            $v = $v->format('Y-m-d H:i:s');
        }
        return $this->pdo->quote(is_float($v) ? number_format($v, 2, '.', '') : (string) $v);
    }

    // ---------- Chance (repeatable) ----------

    public function pick(array $a)
    {
        $a = array_values($a);
        return $a[mt_rand(0, count($a) - 1)];
    }

    /** $n different items. */
    public function some(array $a, int $n): array
    {
        $a = $this->mix($a);
        return array_slice($a, 0, $n);
    }

    public function mix(array $a): array
    {
        $a = array_values($a);
        for ($i = count($a) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$a[$i], $a[$j]] = [$a[$j], $a[$i]];
        }
        return $a;
    }

    /** True $percent times in 100. */
    public function chance(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    public function between(float $lo, float $hi): float
    {
        return $lo + ($hi - $lo) * mt_rand(0, 10000) / 10000;
    }

    /** A made-up phone number: 0800 000 xxxx / 0800 001 xxxx is not given to anyone. */
    public function phone(int $n): string
    {
        return sprintf('0800%03d%04d', intdiv($n, 10000), $n % 10000);
    }

    // ---------- Dates ----------

    /** "-3 days", "monday this week", "2026-10-01" ... as Y-m-d, from today. */
    public function day(string $when): string
    {
        return $this->today->modify($when)->format('Y-m-d');
    }

    /** The same with a time, never later than now unless $future. */
    public function moment(string $when, string $time, bool $future = false): string
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        $t = $this->today->modify($when)->setTime($h, $m, mt_rand(0, 59));
        if (!$future && $t > $this->now) {
            $t = $this->now->modify('-' . mt_rand(5, 50) . ' minutes');
        }
        return $t->format('Y-m-d H:i:s');
    }

    /** School days (Y-m-d) from $from to $to, both included: no weekends, no holidays. */
    public function schoolDays(string $from, string $to): array
    {
        $out = [];
        for ($t = new DateTimeImmutable($from); $t->format('Y-m-d') <= $to; $t = $t->modify('+1 day')) {
            if ((int) $t->format('N') < 6 && !isset($this->holidays[$t->format('Y-m-d')])) {
                $out[] = $t->format('Y-m-d');
            }
        }
        return $out;
    }

    /** The current term, as in $terms. */
    public function current(): array
    {
        return end($this->terms);
    }

    /** The class a pupil was in during $session (one class lower the year before), or null when not here yet. */
    public function classIn(array $student, string $session): ?int
    {
        $level = $this->classes[$student['class_id']]['level'] - ($session === $this->session ? 0 : 1);
        if ($level < $student['joined_level']) {
            return null;
        }
        foreach ($this->classes as $c) {
            if ($c['level'] === $level) {
                return $c['id'];
            }
        }
        return null;
    }

    /**
     * Works out the school year. A term stays "current" until the next one is some weeks old, and never ends
     * before two weeks from today, so a visitor in the holidays still finds a school in full swing.
     */
    private function calendar(): void
    {
        $y = (int) $this->today->format('Y');
        $md = $this->today->format('m-d');
        if ($md >= '10-15') {
            [$start, $this->term] = [$y, 1];
        } elseif ($md < '02-10') {
            [$start, $this->term] = [$y - 1, 1];
        } elseif ($md < '05-25') {
            [$start, $this->term] = [$y - 1, 2];
        } else {
            [$start, $this->term] = [$y - 1, 3];
        }
        $this->session = $start . '/' . ($start + 1);
        $this->prevSession = ($start - 1) . '/' . $start;
        $monday = static fn(string $d) => (new DateTimeImmutable($d))->modify('monday this week')->format('Y-m-d');
        $friday = static fn(string $d) => (new DateTimeImmutable($d))->modify('friday this week')->format('Y-m-d');
        foreach ([$start - 1, $start] as $s) {
            $e = $s + 1;
            $this->terms[] = ['session' => "$s/$e", 'term' => 1, 'start' => $monday("$s-09-14"), 'end' => $friday("$s-12-11")];
            $this->terms[] = ['session' => "$s/$e", 'term' => 2, 'start' => $monday("$e-01-08"), 'end' => $friday("$e-04-01")];
            $this->terms[] = ['session' => "$s/$e", 'term' => 3, 'start' => $monday("$e-04-27"), 'end' => $friday("$e-07-23")];
            foreach (["$s-10-01" => 'Independence Day', "$s-12-25" => 'Christmas Day', "$s-12-26" => 'Boxing Day', "$e-01-01" => "New Year's Day",
                "$e-05-01" => "Workers' Day", "$e-05-27" => "Children's Day", "$e-06-12" => 'Democracy Day'] as $d => $n) {
                $this->holidays[$d] = $n;
            }
            $easter = (new DateTimeImmutable("$e-03-21"))->modify('+' . easter_days_from_march21($e) . ' days');
            $this->holidays[$easter->modify('-2 days')->format('Y-m-d')] = 'Good Friday';
            $this->holidays[$easter->modify('+1 day')->format('Y-m-d')] = 'Easter Monday';
        }
        $this->terms = array_slice($this->terms, 0, 3 + $this->term);
        foreach ($this->terms as $i => &$t) {
            $t['current'] = $i === count($this->terms) - 1;
            if ($t['current']) {
                $t['end'] = max($t['end'], $friday($this->day('+14 days')));
            }
        }
        unset($t);
        ksort($this->holidays);
    }
}

/** Days from 21 March to Easter Sunday (PHP's easter_days() needs an extension many servers lack). */
function easter_days_from_march21(int $y): int
{
    $a = $y % 19;
    $b = intdiv($y, 100);
    $c = $y % 100;
    $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
    $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
    $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $month = intdiv($h + $l - 7 * $m + 114, 31);
    $day = ($h + $l - 7 * $m + 114) % 31 + 1;
    return ($month === 3 ? $day : $day + 31) - 21;
}
