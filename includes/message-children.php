<?php
/**
 * Which children a message to parents names.
 *  - A message to a class names only the children of that class (all of them, when a parent has two there).
 *  - A parent chosen by name can be told about one child; without a choice all of their own children are named.
 * A name always comes through the parent's own links, so another family's child can never be named.
 *
 * The choice travels as $about: ['classes' => [class ids for everybody],
 *   'child_classes' => [parent id => [class ids]], 'child_ids' => [parent id => [student ids]]].
 */
if (!function_exists('msg_about')) {
    /** The choice in a message request (msg_dispatch), or null when all children are meant. */
    function msg_about(array $r): ?array
    {
        $list = static function ($v): array {
            $out = [];
            foreach (is_array($v) ? $v : [] as $pid => $ids) {
                $ids = array_values(array_unique(array_filter(array_map('intval', is_array($ids) ? array_filter($ids, 'is_scalar') : []))));
                if ((int) $pid > 0 && $ids) {
                    $out[(int) $pid] = $ids;
                }
            }
            return $out;
        };
        $about = [
            'classes' => array_values(array_filter(array_map('intval', (array) ($r['class_ids'] ?? [])))),
            'child_classes' => $list($r['child_classes'] ?? null),
            'child_ids' => $list($r['child_ids'] ?? null),
        ];
        return array_filter($about) ? $about : null;
    }

    /** Is this child ($r: parent_id, id, class_id) one the message is about? */
    function msg_about_child(?array $about, array $r): bool
    {
        if (!$about) {
            return true;
        }
        $pid = (int) $r['parent_id'];
        if (isset($about['child_ids'][$pid])) {
            return in_array((int) $r['id'], $about['child_ids'][$pid], true);
        }
        $classes = array_merge($about['classes'], $about['child_classes'][$pid] ?? []);
        return !$classes || in_array((int) $r['class_id'], $classes, true);
    }

    /** First names, or full names where two of these children have the same first name. $rows: firstName, lastName. */
    function msg_child_names(array $rows): array
    {
        $first = array_count_values(array_map(static fn($r) => mb_strtolower(trim((string) $r['firstName'])), $rows));
        return array_map(static fn($r) => $first[mb_strtolower(trim((string) $r['firstName']))] > 1 ? trim($r['firstName'] . ' ' . $r['lastName']) : trim((string) $r['firstName']), $rows);
    }

    /** The choice made in Messages > compose: JSON {"parent id": {"c": [class ids], "s": [student ids]}}. */
    function msg_about_posted($json): array
    {
        $out = ['child_classes' => [], 'child_ids' => []];
        $all = is_string($json) && strlen($json) < 500000 ? json_decode($json, true) : null;
        foreach (is_array($all) ? $all : [] as $pid => $x) {
            foreach (['c' => 'child_classes', 's' => 'child_ids'] as $k => $to) {
                if (is_array($x) && is_array($x[$k] ?? null) && $x[$k]) {
                    $out[$to][(int) $pid] = array_values(array_filter(array_map('intval', array_filter($x[$k], 'is_scalar'))));
                }
            }
        }
        return array_filter($out);
    }

    /**
     * The active children of these parents: [parent id => [[id, name, class id, class], ...]].
     * $staffId: only the children in this teacher's classes.
     */
    function msg_parents_children(PDO $pdo, ?array $parentIds, ?int $staffId = null): array
    {
        $out = [];
        $classes = $staffId === null ? null : array_map('intval', array_keys(msg_classes($pdo, $staffId)));
        $lists = $parentIds === null ? [null] : array_chunk(array_values(array_filter(array_map('intval', $parentIds))), 500);
        foreach ($lists as $chunk) {
            $st = $pdo->prepare('SELECT DISTINCT ps.parent_id, st.id, st.firstName, st.lastName, st.class_id, c.class FROM parent_student ps JOIN students st ON st.id = ps.student_id
                LEFT JOIN classes c ON c.id = st.class_id WHERE ps.status = 1 AND st.status = 1'
                . ($chunk === null ? '' : ' AND ps.parent_id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')') . ' ORDER BY st.firstName, st.lastName, st.id');
            $st->execute($chunk ?? []);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if ($classes === null || in_array((int) $r['class_id'], $classes, true)) {
                    $out[(int) $r['parent_id']][] = [(int) $r['id'], trim($r['firstName'] . ' ' . $r['lastName']), (int) $r['class_id'], (string) $r['class']];
                }
            }
        }
        return $out;
    }

    /**
     * Message a parent: which of their children it is about ($_POST about_child), as $about.
     * A teacher can only name the children in their own classes, and those are meant when nothing is chosen.
     */
    function msg_parent_about(PDO $pdo, int $parentId, ?int $staffId): ?array
    {
        $children = array_column(msg_parents_children($pdo, [$parentId], $staffId)[$parentId] ?? [], 0);
        $one = (int) (is_scalar($_POST['about_child'] ?? null) ? $_POST['about_child'] : 0);
        // Also when there is none (their class was closed): then the text says "your child", and no other child is named.
        return ['classes' => [], 'child_classes' => [], 'child_ids' => [$parentId => in_array($one, $children, true) ? [$one] : $children]];
    }

    /** The choice of child on "Message a parent", with the words that can be filled in. $children as in msg_parents_children(). */
    function msg_parent_child_field(array $children, int $chosen): string
    {
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $out = '';
        if (count($children) > 1) {
            $out = '<div class="form-group"><label for="aboutChild">About which child?</label><select class="custom-select" id="aboutChild" name="about_child"><option value="">' . (count($children) === 2 ? 'Both children' : 'All ' . count($children) . ' children') . '</option>';
            foreach ($children as [$id, $name, , $class]) {
                $out .= '<option value="' . $id . '"' . ($id === $chosen ? ' selected' : '') . '>' . $e($name . ($class !== '' ? ', ' . $class : '')) . '</option>';
            }
            $out .= '</select></div>';
        }
        return $out;
    }

    /**
     * What each parent was really sent for message $logId, for sending it again: [parent id => [subject, text]].
     * Read from their portal inbox; a message that was itself sent again leads to the first one.
     */
    function msg_words_sent(PDO $pdo, int $logId): array
    {
        $words = [];
        try {
            $up = $pdo->prepare('SELECT resend_of FROM message_log WHERE id = ?');
            $st = $pdo->prepare('SELECT parent_id, subject, body FROM parent_messages WHERE log_id = ?');
            for ($i = 0; $i < 10 && $logId && !$words; $i++) {
                $st->execute([$logId]);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $words[(int) $r['parent_id']] = [(string) $r['subject'], (string) $r['body']];
                }
                $up->execute([$logId]);
                $logId = (int) $up->fetchColumn();
            }
        } catch (PDOException $e) {
            error_log('msg_words_sent: ' . $e->getMessage());
        }
        return $words;
    }
}
