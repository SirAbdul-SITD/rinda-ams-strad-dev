<?php
/**
 * Ready sentences for report card remarks (Assessments > Class remarks): the ones we give, sorted by how the pupil did, and the
 * school's own, kept as one row of app_settings (remark_sentences). A sentence is only put in the box; the person can change it.
 *
 * In a sentence, [name], [he/she], [his/her] and [him/her] stand for the pupil. Without a gender on the pupil's record the first
 * name (or "the" for his/her) is used in their place, so nobody is ever guessed to be a boy or a girl.
 */
if (!function_exists('remark_sentences')) {
    /** How a pupil did, by average: key => [name, lowest average]. */
    define('REMARK_LEVELS', ['excellent' => ['Excellent', 70], 'good' => ['Good', 55], 'fair' => ['Fair', 45], 'help' => ['Needs help', 0]]);
    define('REMARK_SENTENCES_MOST', 60);
    define('REMARK_SENTENCE_LONGEST', 250);

    /** '' when there is no average yet. */
    function remark_level(?float $average): string
    {
        if ($average !== null) {
            foreach (REMARK_LEVELS as $k => [, $from]) {
                if ($average >= $from) {
                    return $k;
                }
            }
        }
        return $average === null ? '' : 'help';
    }

    /** who (teacher or head) => level (or 'any') => sentences */
    function remark_sentences_given(): array
    {
        return [
            'teacher' => [
                'excellent' => [
                    'An excellent result. [name] works hard and sets a fine example for the class.',
                    '[name] has done very well this term. Keep up the good work.',
                    'Outstanding work. [He/She] listens well and finishes every task with care.',
                    '[name] understands [his/her] lessons well and takes part with confidence.',
                    'A brilliant term. [name] should keep reading widely and aim even higher.',
                ],
                'good' => [
                    'A good result. [name] works steadily and can reach the top with a little more effort.',
                    '[name] has done well this term and shows real interest in [his/her] work.',
                    'Good progress. More practice at home will make [his/her] results even better.',
                    '[name] is pleasant and hard-working in class. Keep it up.',
                    'A good term. [He/She] should now give more time to the weaker subjects.',
                ],
                'fair' => [
                    'A fair result. [name] can do better with more reading at home.',
                    '[name] tries in class but needs to pay closer attention to [his/her] work.',
                    '[He/She] has the ability to do well. More effort is needed next term.',
                    'Fair progress. [name] should ask questions when a lesson is not clear.',
                    '[name] should spend more time on homework and revision.',
                ],
                'help' => [
                    '[name] needs extra help and regular practice at home to improve.',
                    'This term was not easy for [name]. With support at home and in school, [he/she] can do better.',
                    '[name] can do better than this. [He/She] needs to read and practise every day.',
                    '[name] must work much harder next term. Please check [his/her] homework daily.',
                    'We will give [name] more help next term. Please help [him/her] to revise each evening.',
                ],
                'any' => [
                    '[name] is polite and gets on well with others.',
                    '[name] takes an active part in class.',
                    '[name] missed many school days. Coming to school every day will help [him/her] to improve.',
                    '[name] should talk less in class and listen more.',
                ],
            ],
            'head' => [
                'excellent' => ['An excellent result. Well done, [name].', 'The school is proud of this result. Keep it up.', 'Outstanding performance. Aim to stay at the top.'],
                'good' => ['A good result. Keep working hard.', 'Well done, [name]. There is room to do even better.', 'A good performance. Aim higher next term.'],
                'fair' => ['A fair result. More effort is needed next term.', '[name] can do better. Read more and ask for help.', 'A fair performance. We expect an improvement next term.'],
                'help' => ['[name] must work harder next term. We are ready to help.', 'This result needs to improve. Parents, please work closely with the school.', '[name] needs extra lessons and steady support at home.'],
                'any' => [],
            ],
        ];
    }

    /** The school's own: [['id', 'text', 'who' => teacher|head|both, 'level' => a level or any], ...]. */
    function remark_sentences_own(PDO $pdo): array
    {
        try {
            $v = $pdo->query("SELECT value FROM app_settings WHERE name = 'remark_sentences'")->fetchColumn();
        } catch (PDOException $e) {
            return []; // no settings table yet
        }
        $out = [];
        foreach (is_string($v) && is_array($all = json_decode($v, true)) ? $all : [] as $s) {
            if (is_array($s) && is_string($s['text'] ?? null) && is_string($s['id'] ?? null)) {
                $out[] = ['id' => $s['id'], 'text' => $s['text'], 'who' => in_array($s['who'] ?? '', ['teacher', 'head'], true) ? $s['who'] : 'both',
                    'level' => isset(REMARK_LEVELS[$s['level'] ?? '']) ? $s['level'] : 'any'];
            }
        }
        return $out;
    }

    /** Everything the page offers: who => level => [[text, 1 = the school's own], ...], the school's own first. */
    function remark_sentences(PDO $pdo): array
    {
        $out = [];
        $own = remark_sentences_own($pdo);
        foreach (remark_sentences_given() as $who => $levels) {
            foreach ($levels as $level => $list) {
                $mine = array_filter($own, static fn($s) => $s['level'] === $level && in_array($s['who'], [$who, 'both'], true));
                $out[$who][$level] = array_merge(array_map(static fn($s) => [$s['text'], 1], array_values($mine)), array_map(static fn($t) => [$t, 0], $list));
            }
        }
        return $out;
    }

    /** Changes the school's list with nobody else changing it at the same moment. $do gets the list and returns the new one, or a message why not. */
    function remark_sentences_change(PDO $pdo, callable $do): ?string
    {
        require_once __DIR__ . '/admin-permissions.php';
        admin_perm_ensure($pdo); // the settings table; before the transaction, because making a table ends one
        $pdo->prepare("INSERT IGNORE INTO app_settings (name, value) VALUES ('remark_sentences', '[]')")->execute();
        $pdo->beginTransaction();
        try {
            $pdo->query("SELECT value FROM app_settings WHERE name = 'remark_sentences' FOR UPDATE")->fetchColumn();
            $new = $do(remark_sentences_own($pdo));
            if (is_string($new)) {
                $pdo->rollBack();
                return $new;
            }
            $pdo->prepare("UPDATE app_settings SET value = ? WHERE name = 'remark_sentences'")->execute([json_encode(array_values($new), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            $pdo->commit();
            return null;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('remark_sentences_change: ' . $e->getMessage());
            return 'That could not be saved. Please try again.';
        }
    }

    /** Null when added, else why not. */
    function remark_sentence_add(PDO $pdo, string $text, string $who, string $level): ?string
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            return 'Please type the sentence again.';
        }
        $text = trim((string) preg_replace('/[\s\x00-\x1F\x7F]+/u', ' ', $text));
        if (mb_strlen($text) < 3) {
            return 'Type the sentence first.';
        }
        if (mb_strlen($text) > REMARK_SENTENCE_LONGEST) {
            return 'Please keep the sentence under ' . REMARK_SENTENCE_LONGEST . ' letters.';
        }
        preg_match_all('/\[[^\]]*\]/u', $text, $m);
        foreach ($m[0] as $w) {
            if (!in_array(mb_strtolower($w), ['[name]', '[he/she]', '[his/her]', '[him/her]'], true)) {
                return 'We do not know ' . $w . '. Use [name], [he/she], [his/her] or [him/her].';
            }
        }
        return remark_sentences_change($pdo, static function (array $all) use ($text, $who, $level) {
            if (count($all) >= REMARK_SENTENCES_MOST) {
                return 'The list is full (' . REMARK_SENTENCES_MOST . ' sentences). Remove one first.';
            }
            foreach ($all as $s) {
                if (mb_strtolower($s['text']) === mb_strtolower($text) && $s['who'] === $who && $s['level'] === $level) {
                    return 'That sentence is already in the list.';
                }
            }
            $all[] = ['id' => bin2hex(random_bytes(6)), 'text' => $text, 'who' => $who, 'level' => $level];
            return $all;
        });
    }

    /** Null when removed (or already gone), else why not. */
    function remark_sentence_remove(PDO $pdo, string $id): ?string
    {
        return remark_sentences_change($pdo, static fn(array $all) => array_filter($all, static fn($s) => $s['id'] !== $id));
    }

    /** The name a remark calls the pupil by: the first of the first names, not in capitals. "ADAEZE JOY" -> "Adaeze", "Abdul Rahman" stays. */
    function remark_first_name(string $firstName): string
    {
        $n = trim((string) preg_replace('/\s+/u', ' ', $firstName));
        if ($n !== '' && (mb_strtoupper($n) === $n || mb_strtolower($n) === $n)) {
            $n = mb_convert_case($n, MB_CASE_TITLE, 'UTF-8');
        }
        $w = explode(' ', $n);
        return mb_strlen(rtrim($w[0], '.')) < 3 || in_array(mb_strtolower($w[0]), ['abd', 'abdul', 'abdur', 'abdus', 'abu', 'nur', 'umm', 'ummu', 'bint', 'ibn'], true) ? $n : $w[0];
    }

    /** 'm', 'f' or '' (not recorded). */
    function remark_gender(string $gender): string
    {
        $g = mb_strtolower(trim($gender));
        return in_array($g, ['male', 'm', 'boy'], true) ? 'm' : (in_array($g, ['female', 'f', 'girl'], true) ? 'f' : '');
    }
}
