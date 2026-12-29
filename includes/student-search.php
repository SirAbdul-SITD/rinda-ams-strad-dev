<?php
/**
 * What the search box of the student portal finds besides pages: homework, learning materials and notes, online tests, library books.
 * Everything comes from the same lists as the pages themselves (asg_for_student, lms_student_files, cbt_for_student, life_books), so a
 * student never finds something of another class, or of a part of the portal that is switched off. Other people are never found.
 */
declare(strict_types=1);

/** Small letters without marks and dots under them, so that "ojo" finds "Ọjọ́". */
function student_search_plain(string $s): string
{
    $s = mb_strtolower($s, 'UTF-8');
    if (class_exists('Normalizer') && ($n = Normalizer::normalize($s, Normalizer::FORM_D)) !== false) {
        $s = (string) preg_replace('/\p{Mn}+/u', '', $n);
    }
    return $s;
}

/**
 * The rows of $rows that have every word of $q, best first: a title that starts with it, then all words in the title, then the rest.
 * $title and $more: the texts of a row to look in.
 */
function student_search_pick(array $rows, string $q, callable $title, callable $more, int $limit = 5): array
{
    $q = student_search_plain($q);
    $words = array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 6);
    $has = static function (string $text) use ($words): bool {
        foreach ($words as $w) {
            if (strpos($text, $w) === false) {
                return false;
            }
        }
        return (bool) $words;
    };
    $found = [[], [], []];
    foreach ($rows as $r) {
        $t = student_search_plain($title($r));
        if ($has($t)) {
            $found[strpos($t, $q) === 0 ? 0 : 1][] = $r;
        } elseif ($has($t . ' ' . student_search_plain($more($r)))) {
            $found[2][] = $r;
        }
    }
    return array_slice(array_merge(...$found), 0, $limit);
}

/** Groups for ui_search_reply(): [['label', 'items' => [['title', 'sub', 'href', 'icon'], ...]], ...] */
function student_search(PDO $pdo, array $student, string $q): array
{
    $groups = [];
    $try = static function (string $label, callable $f) use (&$groups): void {
        try {
            if ($items = $f()) {
                $groups[] = ['label' => $label, 'items' => $items];
            }
        } catch (Throwable $e) {
            error_log('student search: ' . $e->getMessage()); // the other groups are still found
        }
    };
    $line = static fn(array $p): string => implode(' · ', array_filter(array_map(static fn($x) => trim((string) $x), $p), 'strlen'));

    $try('Homework', static function () use ($pdo, $student, $q, $line): array {
        require_once __DIR__ . '/assignments.php';
        asg_ensure($pdo);
        return array_map(static fn($a) => [
            'title' => (string) $a['title'],
            'sub' => $line([$a['subject'], $a['my_score'] !== null ? 'Marked' : ($a['sub_id'] || in_array($a['my_status'], ['done', 'late', 'excused'], true) ? 'Handed in' : asg_due($a['due_date'])[0])]),
            'href' => 'dashboard/homework.php#hw' . (int) $a['id'], 'icon' => 'clipboard',
        ], student_search_pick(asg_for_student($pdo, $student), $q, static fn($a) => (string) $a['title'], static fn($a) => $a['subject'] . ' ' . $a['description']));
    });
    $try('Learning materials', static function () use ($pdo, $student, $q, $line): array {
        require_once __DIR__ . '/lms-materials.php';
        lms_ensure($pdo);
        $kinds = ['document' => 'Document', 'video' => 'Video', 'audio' => 'Audio', 'image' => 'Picture', 'link' => 'Website', 'note' => 'Note'];
        $files = lms_student_files($pdo, $student, null, 'f.id, f.title, f.subject, f.topic, f.description, f.type');
        return array_map(static fn($f) => [
            'title' => (string) $f['title'], 'sub' => $line([$kinds[$f['type']] ?? 'File', $f['subject'], $f['topic']]), 'href' => 'dashboard/material.php?id=' . (int) $f['id'], 'icon' => lms_type_icon($f['type']),
        ], student_search_pick($files, $q, static fn($f) => (string) $f['title'], static fn($f) => implode(' ', [$f['subject'], $f['topic'], $f['description'], $kinds[$f['type']] ?? ''])));
    });
    if (sp_feature($pdo, 'tests')) {
        $try('Tests', static function () use ($pdo, $student, $q, $line): array {
            require_once __DIR__ . '/cbt.php';
            $rows = [];
            foreach (cbt_for_student($pdo, $student) as $state => $list) {
                foreach ($list as $t) {
                    $done = $state === 'done' && $t['attempt'];
                    $rows[] = $t + ['say' => $state === 'open' ? ($t['running'] ? 'Go on' : 'Open now') : ($state === 'upcoming' ? 'Opens ' . cbt_when($t['opens_at']) : ($done ? 'Handed in' : 'Not taken')),
                        'to' => $state === 'open' ? 'test.php?id=' . (int) $t['id'] : ($done ? 'test-result.php?id=' . (int) $t['attempt']['id'] : 'tests.php')];
                }
            }
            return array_map(static fn($t) => ['title' => (string) $t['title'], 'sub' => $line([$t['subject'], $t['say']]), 'href' => 'dashboard/' . $t['to'], 'icon' => $t['kind'] === 'practice' ? 'target' : 'edit-3'],
                student_search_pick($rows, $q, static fn($t) => (string) $t['title'], static fn($t) => $t['subject'] . ($t['kind'] === 'practice' ? ' practice' : ' test')));
        });
    }
    if (sp_feature($pdo, 'library')) {
        $try('Library', static function () use ($pdo, $q, $line): array {
            require_once __DIR__ . '/school-life.php';
            return array_map(static fn($b) => ['title' => (string) $b['title'], 'sub' => $line([$b['author'], (int) $b['copies'] > (int) $b['lent'] ? '' : 'All out']),
                'href' => 'dashboard/library.php?' . http_build_query(['q' => mb_substr((string) $b['title'], 0, 80)]) . '#book' . (int) $b['id'], 'icon' => 'book'], life_books($pdo, $q, '', false, 1, 5)[0]);
        });
    }
    return $groups;
}
