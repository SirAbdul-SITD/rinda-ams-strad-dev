<?php
/**
 * Report-card grading rules, shared by every portal (super-admin, admin,
 * staff report cards and the parent results page).
 *
 * Settings > Grading edits them:
 *   - grading_scale: one row per band (min_score, max_score, grade, remark)
 *   - general_settings.ca_best_count: how many of the best C.A. marks count
 *     towards the subject total (the exam is always added on top).
 *
 * Until the school changes anything, the bands and the "best 4 C.A.s" rule the
 * school has always used apply.
 *
 *   require_once __DIR__ . '/../../includes/grading.php';
 *   $GRADING = grading_scale($pdo, $session, $term);   // a term can have its own grading (includes/term-grading.php)
 *   $best = grading_best_ca($pdo, $session, $term);    // without a term: the grading in use now
 *   echo grade_label($total, $GRADING);      // A+ (EXCELLENT)
 */

require_once __DIR__ . '/table-make.php';

if (!function_exists('grading_scale')) {
    function grading_default_scale(): array
    {
        return [
            ['min_score' => 90, 'max_score' => 100, 'grade' => 'A+', 'remark' => 'Excellent'],
            ['min_score' => 80, 'max_score' => 89, 'grade' => 'A-', 'remark' => 'Very Good'],
            ['min_score' => 70, 'max_score' => 79, 'grade' => 'B+', 'remark' => 'Good Show'],
            ['min_score' => 60, 'max_score' => 69, 'grade' => 'B-', 'remark' => 'Good'],
            ['min_score' => 50, 'max_score' => 59, 'grade' => 'C', 'remark' => 'Pass'],
            ['min_score' => 41, 'max_score' => 49, 'grade' => 'D', 'remark' => 'Fair'],
            ['min_score' => 0, 'max_score' => 40, 'grade' => 'E', 'remark' => 'Retake'],
        ];
    }

    /** Creates the table/column if missing and seeds the default bands once. */
    function grading_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            table_make($pdo, "CREATE TABLE IF NOT EXISTS grading_scale (
                id INT AUTO_INCREMENT PRIMARY KEY,
                min_score DECIMAL(6,2) NOT NULL,
                max_score DECIMAL(6,2) NOT NULL,
                grade VARCHAR(10) NOT NULL,
                remark VARCHAR(60) NOT NULL DEFAULT '',
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $n = (int) $pdo->query("SELECT COUNT(*) FROM grading_scale")->fetchColumn();
            if ($n === 0) {
                $ins = $pdo->prepare("INSERT INTO grading_scale (min_score, max_score, grade, remark) VALUES (?, ?, ?, ?)");
                foreach (grading_default_scale() as $b) {
                    $ins->execute([$b['min_score'], $b['max_score'], $b['grade'], $b['remark']]);
                }
            }
            $col = $pdo->query("SHOW COLUMNS FROM general_settings LIKE 'ca_best_count'")->fetch();
            if (!$col) {
                $pdo->exec("ALTER TABLE general_settings ADD COLUMN ca_best_count TINYINT UNSIGNED NOT NULL DEFAULT 4");
            }
        } catch (Throwable $e) {
            // No rights to change the schema: fall back to the defaults below.
        }
    }

    /** Bands, highest first. With a term: the ones that term's report cards use. */
    function grading_scale(PDO $pdo, $session = null, $term = null): array
    {
        static $cache = null;
        if ($session !== null) {
            require_once __DIR__ . '/term-grading.php';
            if ($own = grading_kept($pdo, $session, $term)) {
                return $own['scale'];
            }
        }
        if ($cache !== null) {
            return $cache;
        }
        grading_ensure($pdo);
        try {
            $rows = $pdo->query("SELECT id, min_score, max_score, grade, remark FROM grading_scale ORDER BY min_score DESC")
                ->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $rows = [];
        }
        return $cache = ($rows ?: grading_default_scale());
    }

    /** How many of the best C.A. marks count (1-20, default 4). With a term: in that term. */
    function grading_best_ca(PDO $pdo, $session = null, $term = null): int
    {
        static $cache = null;
        if ($session !== null) {
            require_once __DIR__ . '/term-grading.php';
            if ($own = grading_kept($pdo, $session, $term)) {
                return $own['best'];
            }
        }
        if ($cache !== null) {
            return $cache;
        }
        grading_ensure($pdo);
        $n = 4;
        try {
            $v = $pdo->query("SELECT ca_best_count FROM general_settings LIMIT 1")->fetchColumn();
            if ($v !== false && $v !== null) {
                $n = (int) $v;
            }
        } catch (Throwable $e) {
        }
        return $cache = max(1, min(20, $n));
    }

    /** The band a total falls in, or null. Totals above the top band take the top band. */
    function grade_for($total, array $scale): ?array
    {
        $t = (float) $total;
        foreach ($scale as $b) {
            if ($t >= (float) $b['min_score'] && $t <= (float) $b['max_score']) {
                return $b;
            }
        }
        // Gaps from decimals (e.g. 89.5 with bands ...-89 / 90-...): take the highest band whose min is reached.
        foreach ($scale as $b) {
            if ($t >= (float) $b['min_score']) {
                return $b;
            }
        }
        return null;
    }

    /** "A+ (EXCELLENT)" as the report cards show it; HTML-escaped. */
    function grade_label($total, array $scale): string
    {
        $b = grade_for($total, $scale);
        if (!$b) {
            return '&mdash;';
        }
        $out = (string) $b['grade'];
        if (trim((string) $b['remark']) !== '') {
            $out .= ' (' . strtoupper((string) $b['remark']) . ')';
        }
        return htmlspecialchars($out, ENT_QUOTES, 'UTF-8');
    }

    /**
     * What looks like a slip in these rules, in words for the person saving them: scores no grade covers, a grade above 100,
     * more C.A.s counted than any class has. It is asked about, not refused. $bands: [['min', 'max', 'grade'], ...].
     * @return list<string>
     */
    function grading_questions(PDO $pdo, array $bands, int $best): array
    {
        $n = static fn($v): string => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        usort($bands, fn($a, $b) => (float) $b['min'] <=> (float) $a['min']);
        $out = [];
        foreach ($bands as $i => $b) {
            if ((float) $b['max'] > 100) {
                $out[] = "Grade {$b['grade']} goes up to {$n($b['max'])}. Subject totals are normally out of 100.";
            }
            $next = $bands[$i + 1] ?? null;
            if ($next !== null && (float) $b['min'] - (float) $next['max'] > 1) {
                $from = (float) $next['max'] + 1;
                $to = (float) $b['min'] - 1;
                $out[] = 'No grade covers ' . ($from >= $to ? $n($from) : $n($from) . ' to ' . $n($to)) . ". Totals there will get grade {$next['grade']}.";
            } elseif ($next === null && (float) $b['min'] > 0) {
                $out[] = "No grade covers totals below {$n($b['min'])}. They will have no grade.";
            }
        }
        if ($bands && (float) $bands[0]['max'] < 100) {
            $out[] = "The highest grade, {$bands[0]['grade']}, stops at {$n($bands[0]['max'])}. Totals above it will get {$bands[0]['grade']} too.";
        }
        try {
            $most = (int) $pdo->query("SELECT COALESCE(MAX(x.n), 0) FROM (SELECT COUNT(*) AS n FROM assessment_types WHERE assessment_type <> 'Exams' GROUP BY class_id) x")->fetchColumn();
            if ($most > 0 && $best > $most) {
                $out[] = "The best $best C.A.s will count, but no class has more than $most.";
            }
        } catch (PDOException $e) {
            // no assessment types yet
        }
        return $out;
    }

    /** "90 - 100" for a band, without trailing .00. */
    function grade_range_label(array $b): string
    {
        $fmt = static function ($v): string {
            $v = (float) $v;
            return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
        };
        return $fmt($b['min_score']) . ' - ' . $fmt($b['max_score']);
    }
}
