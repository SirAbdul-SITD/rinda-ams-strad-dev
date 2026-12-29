<?php
/**
 * Behaviour and skills ratings of one class and term: saving them (the page is rr_page() in report-card-ui.php).
 *
 * Every rating is sent with what the page showed before. A rating somebody else has changed meanwhile is not written
 * over: it comes back in 'changed' and the person chooses. Same table and same rows as before (result_ratings).
 */
require_once __DIR__ . '/report-card.php';

if (!function_exists('class_ratings_save')) {
    /**
     * $cells: [pupil id, item id, new rating, rating shown before (null: an old page that does not know), [ratings sent before without an answer]].
     * $ids and $items: the pupils and items of this page; anything else is refused.
     * @return array{saved: array, changed: array, wrong: array, written: array} lists of [pupil, item, rating now, ...]
     */
    function class_ratings_save(PDO $pdo, int $class, string $session, int $term, array $ids, array $items, array $scale, array $cells, string $by): array
    {
        $out = ['saved' => [], 'changed' => [], 'wrong' => [], 'written' => []];
        $ids = array_map('intval', $ids);
        $items = array_map('intval', $items);
        $todo = [];
        foreach ($cells as $c) {
            if (!is_array($c) || count($c) < 3 || !is_scalar($c[0]) || !is_scalar($c[1]) || !is_scalar($c[2])) {
                continue;
            }
            [$s, $i, $new] = [(int) $c[0], (int) $c[1], (string) $c[2]];
            if (!in_array($s, $ids, true)) {
                $out['wrong'][] = [$s, $i, 'This pupil is no longer in this class.'];
            } elseif (!in_array($i, $items, true)) {
                $out['wrong'][] = [$s, $i, 'The school no longer rates this.'];
            } else {
                $todo[$s . '|' . $i] = [$s, $i, $new, is_scalar($c[3] ?? null) ? (string) $c[3] : null, array_map('strval', array_filter(is_array($c[4] ?? null) ? array_slice($c[4], -20) : [], 'is_scalar'))];
            }
        }
        if (!$todo) {
            return $out;
        }
        $pdo->beginTransaction();
        try {
            $pdo->prepare('SELECT id FROM classes WHERE id = ? FOR UPDATE')->execute([$class]); // one save at a time for this class
            $got = rc_ratings($pdo, array_unique(array_column($todo, 0)), $class, $session, $term);
            $put = $pdo->prepare('INSERT INTO result_ratings (student_id, class_id, session, term, item_id, rating, rated_by) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE rating = VALUES(rating), rated_by = VALUES(rated_by)');
            $who = $pdo->prepare('SELECT rated_by FROM result_ratings WHERE student_id = ? AND session = ? AND term = ? AND item_id = ? ORDER BY (class_id = ?) DESC, updated_at DESC LIMIT 1');
            foreach ($todo as [$s, $i, $new, $was, $tried]) {
                $now = (string) ($got[$s][$i] ?? '');
                if ($new === $now) {
                    $out['saved'][] = [$s, $i, $now];
                } elseif ($was !== null && $was !== $now && !in_array($now, $tried, true)) {
                    $who->execute([$s, $session, $term, $i, $class]);
                    $out['changed'][] = [$s, $i, $now, (string) $who->fetchColumn()];
                } elseif ($new !== '' && !isset($scale[$new])) {
                    $out['wrong'][] = [$s, $i, 'The school has changed its ratings since this page was opened. Please open the page again.'];
                } else {
                    $put->execute([$s, $class, $session, $term, $i, $new, mb_substr($by, 0, 150)]);
                    $out['saved'][] = [$s, $i, $new];
                    $out['written'][] = [$s, $i, $now, $new];
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->inTransaction() && $pdo->rollBack();
            throw $e;
        }
        return $out;
    }

    /**
     * The activity log: one line for a class while somebody goes through it (again after half an hour), and a line with the old and
     * new rating when a rating given before, not one of this person's own a moment ago, is changed.
     * $names: pupil id => name; $items: item id => name; $where: "Primary 5, First Term 2026/2027".
     */
    function class_ratings_log(PDO $pdo, string $portal, int $user, string $by, string $where, array $names, array $items, array $written): void
    {
        if (!$written) {
            return;
        }
        require_once __DIR__ . '/activity-log.php';
        $seen = array_filter(is_array($_SESSION['class_ratings_log'] ?? null) ? $_SESSION['class_ratings_log'] : [], static fn($x) => is_array($x) && $x[1] > time() - 1800);
        $old = [];
        foreach ($written as [$s, $i, $before, $new]) {
            $k = substr(md5($where . '|' . $s . '|' . $i), 0, 12);
            if ($before !== '' && ($seen[$k][0] ?? null) !== $before) {
                $old[] = ($names[$s] ?? 'A pupil') . ', ' . ($items[$i] ?? 'a skill') . ': ' . $before . ($new === '' ? ' removed' : ' changed to ' . $new);
            }
            $seen[$k] = [$new, time()];
        }
        $told = $seen[$where] ?? null;
        $first = $told === null;
        unset($seen[$where]);
        $_SESSION['class_ratings_log'] = array_slice($seen, -800, null, true) + [$where => $told ?? ['', time()]];
        if ($first || $old) {
            $n = count($old);
            $text = $where . ($old ? '. ' . implode('; ', array_slice($old, 0, 12)) . ($n > 12 ? ' and ' . ($n - 12) . ' more' : '') : ': ' . (count($written) === 1 ? '1 rating' : count($written) . ' ratings') . ' so far') . '.';
            activity_log($pdo, $portal, $user, $by, 'Behaviour and skills saved', 'assessments/ratings.php', $text);
        }
    }

    /** What the page answers to ratings sent by its script (the phone view). Ends the request. $p: rr_page()'s own array. */
    function class_ratings_answer(PDO $pdo, array $p, string $portal, string $by): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $say = static function (array $a, int $status = 200): void {
            http_response_code($status);
            echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        };
        if (!rf_csrf_ok()) {
            $say(['success' => false, 'message' => 'Not saved. This page was open for a long time. Please try again.'], 419);
        }
        if ((int) (is_scalar($_POST['me'] ?? null) ? $_POST['me'] : 0) !== (int) ($_SESSION['user_id'] ?? 0)) { // signed in again as somebody else in another tab
            $say(['success' => false, 'message' => 'Not saved. Another person is signed in on this device now. Sign in as yourself, then open this page again.']);
        }
        if ($p['closed'] !== null) {
            $say(['success' => false, 'message' => $p['closed']], 403);
        }
        if ($p['teacher'] === null && ($wait = result_past_wait($pdo, $p['session'], $p['term']))) {
            $say(['success' => false, 'message' => $wait['message']]);
        }
        $cells = json_decode(is_string($_POST['cells'] ?? null) ? $_POST['cells'] : '', true);
        if (!is_array($cells) || !$cells || count($cells) > 3000) {
            $say(['success' => false, 'message' => 'Not saved. Please open the page again and try once more.'], 400);
        }
        $names = array_column($p['pupils'], 'name', 'id');
        $items = array_column($p['items'], 'name', 'id');
        try {
            $r = class_ratings_save($pdo, $p['class'], $p['session'], $p['term'], array_keys($names), array_keys($items), $p['scale'], $cells, $by);
        } catch (Throwable $e) {
            error_log('ratings: ' . $e->getMessage());
            $say(['success' => false, 'message' => 'Not saved. Something went wrong. Please try again.'], 500);
        }
        class_ratings_log($pdo, $portal, (int) ($_SESSION['user_id'] ?? 0), $by, class_ratings_where($p), $names, $items, $r['written']);
        unset($r['written']);
        $say(['success' => true] + $r);
    }

    function class_ratings_refuse(string $why): void
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $why]);
        exit;
    }

    function class_ratings_where(array $p): string
    {
        return $p['classes'][$p['class']] . ', ' . [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$p['term']] . ' ' . $p['session'];
    }
}
