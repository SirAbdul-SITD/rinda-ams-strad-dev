<?php
/**
 * How many days school was open and closed, per term (Settings > School & Term), as printed on report cards.
 *
 * Kept with the term's dates in academic_terms once Settings > Database update has added the two columns. The general
 * value in general_settings is always the one of the current term; it never stands in for another term.
 */
require_once __DIR__ . '/result-class.php';

if (!function_exists('term_days')) {
    /** The two columns are there (false until the school runs Settings > Database update). */
    function term_days_ready(PDO $pdo): bool
    {
        static $ok = null;
        if ($ok === null) {
            try {
                $ok = count($pdo->query("SHOW COLUMNS FROM academic_terms WHERE Field IN ('days_opened', 'days_closed')")->fetchAll()) === 2;
            } catch (PDOException $e) {
                $ok = false; // no table of terms yet
            }
        }
        return $ok;
    }

    /** @return array{opened: ?int, closed: ?int} null = never typed for that term */
    function term_days(PDO $pdo, $session, $term): array
    {
        static $cache = [];
        $key = $session . '|' . $term;
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        $out = ['opened' => null, 'closed' => null];
        if (term_days_ready($pdo)) {
            $st = $pdo->prepare('SELECT days_opened, days_closed FROM academic_terms WHERE session = ? AND term_id = ? LIMIT 1');
            $st->execute([(string) $session, (int) $term]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $out = ['opened' => $r['days_opened'] === null ? null : (int) $r['days_opened'], 'closed' => $r['days_closed'] === null ? null : (int) $r['days_closed']];
            }
        }
        if (!result_is_past_term($pdo, $session, $term)) { // the current term
            $g = $pdo->query('SELECT * FROM general_settings ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
            foreach (['opened', 'closed'] as $k) {
                if ($out[$k] === null && isset($g["days_$k"])) {
                    $out[$k] = (int) $g["days_$k"];
                }
            }
        }
        return $cache[$key] = $out;
    }

    /** Days school opened in that term, 0 when not known. */
    function term_days_opened(PDO $pdo, $session, $term): int
    {
        return (int) term_days($pdo, $session, $term)['opened'];
    }
}
