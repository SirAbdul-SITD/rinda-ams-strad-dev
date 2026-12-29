<?php
/**
 * "Make my day": the school types when the day starts, how long a lesson is, how many there are and the breaks, and
 * Rinda works out all the times (page: super-admin/academics/timetable-day.php).
 *
 * Periods that exist are kept: the first lesson of the new day is the first lesson of the old one, and so on, so subjects and
 * teachers stay in their lesson and only its times change. Nothing is saved before the school has seen the plan.
 */
require_once __DIR__ . '/timetable.php';

if (!function_exists('tt_day_read')) {
    define('TT_DAY_BREAKS', 6);

    /** The form: [start, minutes, lessons, breaks[[name, after, minutes]]]; throws what is wrong in plain words. */
    function tt_day_read(array $in): array
    {
        $text = static fn($v): string => is_scalar($v) ? trim((string) $v) : '';
        $start = $text($in['start'] ?? '');
        $minutes = $text($in['minutes'] ?? '');
        $lessons = $text($in['lessons'] ?? '');
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $start)) {
            throw new RuntimeException('Choose when the day starts.');
        }
        if (!ctype_digit($minutes) || (int) $minutes < 10 || (int) $minutes > 180) {
            throw new RuntimeException('A lesson can be 10 to 180 minutes long.');
        }
        if (!ctype_digit($lessons) || (int) $lessons < 1 || (int) $lessons > 15) {
            throw new RuntimeException('Choose 1 to 15 lessons a day.');
        }
        $breaks = [];
        foreach (is_array($in['break_name'] ?? null) ? array_slice(array_keys($in['break_name']), 0, TT_DAY_BREAKS) : [] as $i) {
            $name = $text($in['break_name'][$i] ?? '');
            $long = $text($in['break_minutes'][$i] ?? '');
            $after = $text($in['break_after'][$i] ?? '');
            if ($name === '' && $long === '') {
                continue;
            }
            if ($name === '' || mb_strlen($name) > 40) {
                throw new RuntimeException('Give every break a name of up to 40 letters, for example Break or Lunch.');
            }
            if (!ctype_digit($long) || (int) $long < 5 || (int) $long > 180) {
                throw new RuntimeException("$name can be 5 to 180 minutes long.");
            }
            if (!ctype_digit($after) || (int) $after > (int) $lessons) {
                throw new RuntimeException("Choose where $name comes: the day has $lessons lesson" . ((int) $lessons === 1 ? '' : 's') . '.');
            }
            $breaks[] = [$name, (int) $after, (int) $long];
        }
        return ['start' => $start, 'minutes' => (int) $minutes, 'lessons' => (int) $lessons, 'breaks' => $breaks];
    }

    /** What the form opens with: the day as it is now, or a usual one. */
    function tt_day_now(array $periods): array
    {
        $min = static fn(array $p): int => (int) round((strtotime($p['end_time']) - strtotime($p['start_time'])) / 60);
        $long = [];
        $breaks = [];
        $n = 0;
        foreach ($periods as $p) {
            if ($p['is_break']) {
                $breaks[] = [(string) $p['label'], $n, $min($p)];
            } else {
                $long[] = $min($p);
                $n++;
            }
        }
        if (!$n) {
            return ['start' => '08:00', 'minutes' => 40, 'lessons' => 8, 'breaks' => $breaks ? array_slice($breaks, 0, TT_DAY_BREAKS) : [['Break', 3, 20], ['Lunch', 6, 30]]];
        }
        $often = array_count_values($long);
        arsort($often);
        return ['start' => substr((string) $periods[0]['start_time'], 0, 5), 'minutes' => (int) array_key_first($often), 'lessons' => $n, 'breaks' => array_slice($breaks, 0, TT_DAY_BREAKS)];
    }

    /** Period id => [lessons on the timetable, classes]. */
    function tt_day_use(PDO $pdo): array
    {
        $out = [];
        foreach ($pdo->query('SELECT period_id, COUNT(*) AS n, COUNT(DISTINCT class_id) AS c FROM timetable_entries GROUP BY period_id') as $u) {
            $out[(int) $u['period_id']] = [(int) $u['n'], (int) $u['c']];
        }
        return $out;
    }

    /**
     * The new day beside the old one: 'rows' [[id or 0, label, start, end, is_break, old row or null]], 'gone' (old periods that have
     * no place any more), 'moved' lessons on the timetable whose time changes, 'lost' lessons in periods that go, and a 'mark' of
     * how the periods are now, so that a plan is only saved on the day it was made for.
     */
    function tt_day_plan(array $want, array $periods, array $use): array
    {
        $old = [0 => [], 1 => []];
        foreach ($periods as $p) {
            $old[$p['is_break'] ? 1 : 0][] = $p;
        }
        $taken = [];
        foreach (array_slice($old[0], 0, $want['lessons']) as $p) {
            $taken[mb_strtolower(trim((string) $p['label']))] = 1;
        }
        $at = strtotime('2000-01-01 ' . $want['start']);
        $rows = [];
        $add = static function (string $label, int $long, int $break, ?array $was) use (&$at, &$rows): void {
            $end = $at + $long * 60;
            if ($end > strtotime('2000-01-01 23:59')) {
                throw new RuntimeException('This day would go on past midnight. Use fewer or shorter lessons.');
            }
            $rows[] = ['id' => (int) ($was['id'] ?? 0), 'label' => $label, 'start_time' => date('H:i:s', $at), 'end_time' => date('H:i:s', $end), 'is_break' => $break, 'was' => $was];
            $at = $end;
        };
        $breaks = static function (int $after) use ($want, &$old, $add): void {
            foreach ($want['breaks'] as [$name, $where, $long]) {
                if ($where === $after) {
                    $same = null; // a break of the same name first, whatever its place
                    foreach ($old[1] as $k => $p) {
                        if (mb_strtolower(trim((string) $p['label'])) === mb_strtolower($name)) {
                            $same = $k;
                            break;
                        }
                    }
                    $was = $same === null ? null : $old[1][$same];
                    unset($old[1][$same ?? -1]);
                    $add($name, $long, 1, $was);
                }
            }
        };
        $breaks(0);
        for ($i = 1; $i <= $want['lessons']; $i++) {
            $was = $old[0][$i - 1] ?? null;
            $label = $was ? (string) $was['label'] : '';
            for ($n = $i; $label === ''; $n++) {
                if (!isset($taken[mb_strtolower("Period $n")])) {
                    $label = "Period $n";
                    $taken[mb_strtolower($label)] = 1;
                }
            }
            $add($label, $want['minutes'], 0, $was);
            $breaks($i);
        }
        $names = [];
        foreach ($rows as $r) {
            $k = mb_strtolower(trim($r['label']));
            if (isset($names[$k]) && !($names[$k] && $r['is_break'])) {
                $same = $r['was'] && !$r['is_break'] && $names[$k] === 0; // two lessons that had one name long ago stay as they are
                if (!$same) {
                    throw new RuntimeException("The name {$r['label']} is used for a lesson and for a break. Give the break another name.");
                }
            }
            $names[$k] = $r['is_break'];
        }
        $gone = array_merge(array_slice($old[0], $want['lessons']), array_values($old[1]));
        $moved = $lost = 0;
        $change = (bool) $gone;
        foreach ($rows as $r) {
            $w = $r['was'];
            $time = $w && ($w['start_time'] !== $r['start_time'] || $w['end_time'] !== $r['end_time']);
            $change = $change || !$w || $time || $w['label'] !== $r['label'];
            $moved += $time && !$r['is_break'] ? ($use[(int) $w['id']][0] ?? 0) : 0;
        }
        foreach ($gone as $p) {
            $lost += $use[(int) $p['id']][0] ?? 0;
        }
        $now = array_map(static fn($p) => [(int) $p['id'], $p['label'], $p['start_time'], $p['end_time'], (int) $p['is_break'], $use[(int) $p['id']][0] ?? 0], $periods);
        return ['rows' => $rows, 'gone' => $gone, 'moved' => $moved, 'lost' => $lost, 'change' => $change, 'mark' => md5((string) json_encode($now))];
    }

    /** Saves the plan the school saw. Returns the ids of teachers whose lessons changed, or null when the day was like this already. */
    function tt_day_save(PDO $pdo, array $want, string $mark, bool $moveOk, bool $loseOk): ?array
    {
        timetable_ensure($pdo);
        $lock = $pdo->query("SELECT GET_LOCK(CONCAT('rinda_ttday_', LEFT(MD5(DATABASE()), 12)), 10)")->fetchColumn();
        try {
            if (!$lock) {
                throw new RuntimeException('Someone else is changing the periods at this moment. Please try again.');
            }
            $pdo->beginTransaction();
            $periods = $pdo->query('SELECT * FROM timetable_periods ORDER BY start_time, end_time, id FOR UPDATE')->fetchAll(PDO::FETCH_ASSOC);
            $pdo->query('SELECT id FROM timetable_entries FOR UPDATE')->fetchAll();
            $plan = tt_day_plan($want, $periods, tt_day_use($pdo));
            if (!$plan['change']) { // pressed twice: it is saved
                $pdo->commit();
                return null;
            }
            if (!hash_equals($plan['mark'], $mark)) {
                throw new RuntimeException('The periods or timetables were changed after you opened this page. Please look at the plan again.');
            }
            if ($plan['moved'] && !$moveOk) {
                throw new RuntimeException('Tick the box to say that the lesson times may change. Nothing was saved.');
            }
            if ($plan['lost'] && !$loseOk) {
                throw new RuntimeException('Tick the box to say that the lessons in the periods that go may be deleted. Nothing was saved.');
            }
            $ids = [];
            foreach ($plan['rows'] as $r) {
                if ($r['was'] && !$r['is_break'] && ($r['was']['start_time'] !== $r['start_time'] || $r['was']['end_time'] !== $r['end_time'])) {
                    $ids[] = $r['id'];
                }
            }
            $ids = array_merge($ids, array_map(static fn($p) => (int) $p['id'], $plan['gone']));
            $who = [];
            if ($ids) {
                $st = $pdo->prepare('SELECT DISTINCT teacher_id FROM timetable_entries WHERE teacher_id > 0 AND period_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
                $st->execute($ids);
                $who = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
            }
            $e = $pdo->prepare('DELETE FROM timetable_entries WHERE period_id = ?');
            $d = $pdo->prepare('DELETE FROM timetable_periods WHERE id = ?');
            foreach ($plan['gone'] as $p) {
                $e->execute([(int) $p['id']]);
                $d->execute([(int) $p['id']]);
            }
            $up = $pdo->prepare('UPDATE timetable_periods SET label = ?, start_time = ?, end_time = ? WHERE id = ?');
            $new = $pdo->prepare('INSERT INTO timetable_periods (label, start_time, end_time, is_break) VALUES (?, ?, ?, ?)');
            foreach ($plan['rows'] as $r) {
                $r['id'] ? $up->execute([$r['label'], $r['start_time'], $r['end_time'], $r['id']]) : $new->execute([$r['label'], $r['start_time'], $r['end_time'], $r['is_break']]);
            }
            $pdo->commit();
            return $who;
        } catch (Throwable $x) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $x;
        } finally {
            if ($lock) {
                $pdo->query("SELECT RELEASE_LOCK(CONCAT('rinda_ttday_', LEFT(MD5(DATABASE()), 12)))")->fetchColumn();
            }
        }
    }
}
