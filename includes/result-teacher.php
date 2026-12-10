<?php
/**
 * Class teacher and assistant on result pages, kept per term.
 *
 * assigned_classes only says who teaches a class today. The names are copied
 * into class_teacher_terms (one row per session, term, class and position)
 * while the term is current: whenever a current-term result is opened, and for
 * every class just before School & Term moves to another term. A past result
 * then shows the teacher saved for that term.
 *
 * If the table is not there yet (database update not run) everything falls
 * back to today's teacher, as before.
 */

/** pos 1 = class teacher, 2 = assistant. @return array<int, array<int, array{id:int,name:string}>> class_id => pos => teacher */
function class_teacher_live(PDO $pdo, ?array $classIds = null): array
{
    $sql = "SELECT a.class_id, a.pos, a.teacher_id, TRIM(CONCAT(s.first_name, ' ', s.last_name)) AS full_name
              FROM assigned_classes a INNER JOIN staffs s ON a.teacher_id = s.id
             WHERE a.pos IN (1, 2)";
    $params = [];
    if ($classIds !== null) {
        $classIds = array_values(array_unique(array_map('intval', $classIds)));
        if (!$classIds) {
            return [];
        }
        $sql .= ' AND a.class_id IN (' . implode(',', array_fill(0, count($classIds), '?')) . ')';
        $params = $classIds;
    }
    $st = $pdo->prepare($sql . ' ORDER BY a.id');
    $st->execute($params);
    $out = [];
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        // First assignment wins, the same row the result page used to show.
        $out[(int) $r['class_id']][(int) $r['pos']] ??= ['id' => (int) $r['teacher_id'], 'name' => (string) $r['full_name']];
    }
    return $out;
}

/**
 * Saves today's class teachers as the teachers for $session/$term.
 * $classIds null = every class. Returns rows written, or null if it could not save.
 */
function class_teacher_record_term(PDO $pdo, $session, $term, ?array $classIds = null): ?int
{
    if ((string) $session === '' || (string) $term === '') {
        return null;
    }
    try {
        $up = $pdo->prepare('INSERT INTO class_teacher_terms (session, term, class_id, pos, teacher_id, teacher_name)
                             VALUES (?, ?, ?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id), teacher_name = VALUES(teacher_name)');
        $n = 0;
        foreach (class_teacher_live($pdo, $classIds) as $classId => $byPos) {
            foreach ($byPos as $pos => $t) {
                $up->execute([(string) $session, (string) $term, $classId, $pos, $t['id'], $t['name']]);
                $n++;
            }
        }
        return $n;
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Name to print for a class's teacher (pos 1) or assistant (pos 2).
 * Current term: today's teacher (and it is saved for this term).
 * Past term: the teacher saved for that term, else today's teacher.
 */
function result_class_teacher_name(PDO $pdo, $classId, int $pos, $session, $term, bool $past): string
{
    static $recorded = [];
    if (!$past) {
        $key = $session . '|' . $term . '|' . $classId;
        if (!isset($recorded[$key])) {
            $recorded[$key] = true;
            class_teacher_record_term($pdo, $session, $term, [(int) $classId]);
        }
    } else {
        try {
            $st = $pdo->prepare('SELECT teacher_name FROM class_teacher_terms WHERE session = ? AND term = ? AND class_id = ? AND pos = ?');
            $st->execute([(string) $session, (string) $term, (int) $classId, $pos]);
            $saved = $st->fetchColumn();
            if ($saved !== false && trim((string) $saved) !== '') {
                return (string) $saved;
            }
        } catch (PDOException $e) {
            // Table not there yet: fall through to today's teacher.
        }
    }
    return class_teacher_live($pdo, [(int) $classId])[(int) $classId][$pos]['name'] ?? '';
}
