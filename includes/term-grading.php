<?php
/**
 * The grading of each term (Settings > Grading).
 *
 * The school has one grading in use: grading_scale and general_settings.ca_best_count (includes/grading.php). When it is
 * changed, the grading used until then is kept here for every earlier term that has marks, so report cards already given
 * out stay as they are. A term without a row here uses the grading in use, as before.
 *
 * Nothing here touches marks. Rows are written only when a person saves the Grading page.
 */
require_once __DIR__ . '/grading.php';
require_once __DIR__ . '/result-class.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('grading_kept')) {
    /** Made when it is first needed (also in Settings > Database update). */
    function term_grading_ensure(PDO $pdo): void
    {
        table_make($pdo, "CREATE TABLE IF NOT EXISTS term_grading (
            session VARCHAR(50) NOT NULL,
            term INT NOT NULL,
            ca_best_count TINYINT UNSIGNED NOT NULL,
            bands TEXT NOT NULL,
            kept_at DATETIME NOT NULL,
            kept_by VARCHAR(150) NOT NULL DEFAULT '',
            PRIMARY KEY (session, term)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    function grading_term_key($session, $term): string
    {
        return mb_strtolower(rtrim((string) $session)) . '|' . (int) $term;
    }

    /** The term's own grading: ['scale' => bands, 'best' => number, 'kept_at', 'kept_by'], or null when it uses the one in use. */
    function grading_kept(PDO $pdo, $session, $term, bool $again = false): ?array
    {
        static $all = null;
        if ($all === null || $again) {
            $all = [];
            try {
                foreach ($pdo->query('SELECT session, term, ca_best_count, bands, kept_at, kept_by FROM term_grading') as $r) {
                    $bands = json_decode((string) $r['bands'], true);
                    if (is_array($bands) && $bands) {
                        $all[grading_term_key($r['session'], $r['term'])] = ['scale' => $bands, 'best' => max(1, min(20, (int) $r['ca_best_count'])),
                            'kept_at' => (string) $r['kept_at'], 'kept_by' => (string) $r['kept_by']];
                    }
                }
            } catch (PDOException $e) {
                if ($e->getCode() !== '42S02') { // no table: no term has its own grading
                    $all = null;
                    throw $e; // never show a card with the wrong grades because of a database problem
                }
            }
        }
        return $all[grading_term_key($session, $term)] ?? null;
    }

    /** -1 for a term before the current one, 0 for the current one, 1 for a later one. */
    function term_order(PDO $pdo, $session, $term): int
    {
        static $now = null;
        $now ??= $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $year = strcasecmp(rtrim((string) $session), rtrim((string) ($now['curr_session'] ?? '')));
        return ($year <=> 0) ?: ((int) $term <=> (int) ($now['term_id'] ?? 0));
    }

    /** "First Term 2026/2027" */
    function term_words($session, $term): string
    {
        return ([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][(int) $term] ?? 'Term ' . (int) $term) . ' ' . $session;
    }

    /** The terms before the current one that have marks, newest first: [['session', 'term'], ...]. */
    function grading_earlier_terms(PDO $pdo): array
    {
        $out = [];
        foreach ($pdo->query('SELECT DISTINCT session, term FROM assessment_marks')->fetchAll(PDO::FETCH_ASSOC) as $t) {
            if (trim((string) $t['session']) !== '' && term_order($pdo, $t['session'], $t['term']) < 0) {
                $out[grading_term_key($t['session'], $t['term'])] = ['session' => rtrim((string) $t['session']), 'term' => (int) $t['term']];
            }
        }
        krsort($out, SORT_STRING);
        return array_values($out);
    }

    /** Bands as they are kept: numbers like the grading_scale table gives them. $bands: [['min', 'max', 'grade', 'remark'], ...] or its rows. */
    function grading_tidy(array $bands): array
    {
        $n = static fn($v): string => number_format((float) $v, 2, '.', '');
        $out = array_map(static fn($b) => ['min_score' => $n($b['min_score'] ?? $b['min']), 'max_score' => $n($b['max_score'] ?? $b['max']),
            'grade' => (string) $b['grade'], 'remark' => (string) $b['remark']], array_values($bands));
        usort($out, static fn($a, $b) => (float) $b['min_score'] <=> (float) $a['min_score']);
        return $out;
    }

    /** For the activity log: "best 2 C.A.s; A 80-100, B 70-79". */
    function grading_words(array $bands, int $best): string
    {
        return "best $best C.A.s; " . implode(', ', array_map(static fn($b) => $b['grade'] . ' ' . str_replace(' ', '', grade_range_label($b)), $bands));
    }

    /** What is in the tables now, not from memory: [bands, best]. */
    function grading_now(PDO $pdo): array
    {
        $rows = $pdo->query('SELECT min_score, max_score, grade, remark FROM grading_scale ORDER BY min_score DESC')->fetchAll(PDO::FETCH_ASSOC);
        $best = $pdo->query('SELECT ca_best_count FROM general_settings LIMIT 1')->fetchColumn();
        return [grading_tidy($rows ?: grading_default_scale()), max(1, min(20, $best === false || $best === null ? 4 : (int) $best))];
    }

    /**
     * Saves the grading in use. When it is different from before, the one used until now is first kept for every earlier
     * term with marks that has none of its own. All or nothing. Returns the sentence for the person.
     */
    function grading_save(PDO $pdo, array $bands, int $best, string $portal, int $userId, string $by): string
    {
        grading_ensure($pdo);
        term_grading_ensure($pdo); // before the transaction: making a table would end it
        $bands = grading_tidy($bands);
        $pdo->beginTransaction();
        try {
            $now = $pdo->query('SELECT curr_session, term_id FROM general_settings ORDER BY id LIMIT 1 FOR UPDATE')->fetch(PDO::FETCH_ASSOC) ?: []; // one person at a time
            $was = grading_now($pdo);
            $current = grading_kept($pdo, $now['curr_session'] ?? '', $now['term_id'] ?? 0, true);
            $kept = 0;
            $earlier = grading_earlier_terms($pdo);
            if ($was !== [$bands, $best]) {
                $ins = $pdo->prepare('INSERT IGNORE INTO term_grading (session, term, ca_best_count, bands, kept_at, kept_by) VALUES (?, ?, ?, ?, ?, ?)');
                foreach ($earlier as $t) {
                    $ins->execute([$t['session'], $t['term'], $was[1], json_encode($was[0], JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s'), mb_substr($by, 0, 150)]);
                    $kept += $ins->rowCount();
                }
                $pdo->exec('DELETE FROM grading_scale');
                $ins = $pdo->prepare('INSERT INTO grading_scale (min_score, max_score, grade, remark) VALUES (?, ?, ?, ?)');
                foreach ($bands as $b) {
                    $ins->execute([$b['min_score'], $b['max_score'], $b['grade'], $b['remark']]);
                }
                $pdo->prepare('UPDATE general_settings SET ca_best_count = ?')->execute([$best]);
            }
            if ($current) { // School & Term was moved on and back again: this term has its own copy, and it is the one being changed
                $pdo->prepare('UPDATE term_grading SET ca_best_count = ?, bands = ?, kept_at = ?, kept_by = ? WHERE session = ? AND term = ?')
                    ->execute([$best, json_encode($bands, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s'), mb_substr($by, 0, 150), $now['curr_session'], (int) $now['term_id']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->inTransaction() && $pdo->rollBack();
            throw $e;
        }
        if ($was === [$bands, $best] && !$current) {
            return 'Saved. Nothing was different.';
        }
        grading_kept($pdo, '', 0, true);
        activity_log($pdo, $portal, $userId, $by, 'Grading changed', activity_log_page($portal), 'From ' . term_words($now['curr_session'] ?? '', $now['term_id'] ?? 0)
            . ' on. Was: ' . grading_words($was[0], $was[1]) . '. Now: ' . grading_words($bands, $best) . ($kept ? ". Kept the old one for $kept earlier terms." : ''));
        return 'Grading saved. It counts from ' . term_words($now['curr_session'] ?? '', $now['term_id'] ?? 0) . ' on.' . ($earlier ? ' Report cards of earlier terms keep the grading they had.' : '');
    }

    /** Changes the grading of one earlier term, and of no other. The caller has checked the term with grading_term_asked(). */
    function grading_save_term(PDO $pdo, string $session, int $term, array $bands, int $best, string $portal, int $userId, string $by): string
    {
        term_grading_ensure($pdo);
        $bands = grading_tidy($bands);
        $name = term_words($session, $term);
        $pdo->beginTransaction();
        try {
            $pdo->query('SELECT id FROM general_settings ORDER BY id LIMIT 1 FOR UPDATE')->fetchAll();
            $kept = grading_kept($pdo, $session, $term, true);
            $was = $kept ? [grading_tidy($kept['scale']), $kept['best']] : grading_now($pdo);
            if ($was === [$bands, $best]) {
                $pdo->rollBack();
                return "Nothing was different. The grading of $name stays as it is.";
            }
            $pdo->prepare('INSERT INTO term_grading (session, term, ca_best_count, bands, kept_at, kept_by) VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE ca_best_count = VALUES(ca_best_count), bands = VALUES(bands), kept_at = VALUES(kept_at), kept_by = VALUES(kept_by)')
                ->execute([$session, $term, $best, json_encode($bands, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s'), mb_substr($by, 0, 150)]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->inTransaction() && $pdo->rollBack();
            throw $e;
        }
        grading_kept($pdo, '', 0, true);
        activity_log($pdo, $portal, $userId, $by, 'Grading of a past term changed', activity_log_page($portal),
            "$name. Was: " . grading_words($was[0], $was[1]) . '. Now: ' . grading_words($bands, $best));
        return "Grading of $name saved. Only the report cards of that term follow it.";
    }

    /** The earlier term named by ?term=2025/2026|2 or a form, or null for the grading in use. */
    function grading_term_asked(PDO $pdo, $v): ?array
    {
        foreach (is_string($v) && $v !== '' ? grading_earlier_terms($pdo) : [] as $t) {
            if (grading_term_key($t['session'], $t['term']) === mb_strtolower($v)) {
                return $t;
            }
        }
        return null;
    }

    /** The choice of term above the form on both Grading pages. $one: the earlier term that is shown, or null. */
    function grading_term_picker(PDO $pdo, ?array $one): string
    {
        $terms = grading_earlier_terms($pdo);
        if (!$terms) {
            return '';
        }
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $now = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $out = '<form method="get" class="block"><div class="block-body pt-3"><label for="gradingTerm">Grading of</label><div class="d-flex flex-wrap" style="gap:.5rem">'
            . '<select class="custom-select" style="flex:1 1 15rem;width:auto;min-width:0" id="gradingTerm" name="term"><option value="">' . $h(term_words($now['curr_session'] ?? '', $now['term_id'] ?? 0)) . ' (now)</option>';
        foreach ($terms as $t) {
            $out .= '<option value="' . $h($t['session'] . '|' . $t['term']) . '"' . ($one === $t ? ' selected' : '') . '>' . $h(term_words($t['session'], $t['term']))
                . (grading_kept($pdo, $t['session'], $t['term']) ? ' (its own)' : '') . '</option>';
        }
        $out .= '</select><button class="btn btn-secondary">Show</button></div><p class="text-muted small mt-2 mb-0">';
        if ($one) {
            $kept = grading_kept($pdo, $one['session'], $one['term']);
            $when = $kept ? strtotime($kept['kept_at']) : false;
            $out .= $kept ? 'This term has its own grading' . ($when ? ', kept on ' . $h(date('j M Y', $when)) : '') . '. Changing the grading of other terms does not touch it.'
                : 'This term uses the same grading as now. If the grading is changed later, this term keeps what you see here.';
        } else {
            $out .= 'A change counts from this term on. Report cards of earlier terms keep the grading they had. To look at or change an earlier term, choose it here.';
        }
        return $out . '</p></div></form>';
    }

    /** Asked before the grading of a past term is changed. */
    function grading_term_question(array $one): string
    {
        return 'Change the grading of ' . term_words($one['session'], $one['term']) . '? The grades and averages on its report cards change, also for parents who have seen them already.';
    }
}
