<?php
/**
 * Class teacher and assistant on result pages, kept per term.
 *
 * assigned_classes only says who teaches a class today. The names are copied
 * into class_teacher_terms (one row per session, term, class and position)
 * while the term is current: whenever a current-term result is opened, and for
 * every class just before School & Term moves to another term (that last save
 * replaces everything, edits included). Names can also be typed in Update
 * Result Info. A past result shows the name saved for that term.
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
 * $classIds null = every class.
 *
 * $final = false (while the term is current): names typed in Update Result
 *   Info (`manual` = 1) are left alone.
 * $final = true (School & Term is moving to another term): every name is
 *   replaced with the teachers assigned now, edits included, since that is
 *   when the term's decisions are final. Only names kept by class_teacher_keep_term() stay.
 *
 * Returns rows written, or null if it could not save (e.g. table missing).
 */
function class_teacher_record_term(PDO $pdo, $session, $term, ?array $classIds = null, bool $final = false): ?int
{
    if ((string) $session === '' || (string) $term === '') {
        return null;
    }
    try {
        $live = class_teacher_live($pdo, $classIds);
        $up = $pdo->prepare($final
            ? 'INSERT INTO class_teacher_terms (session, term, class_id, pos, teacher_id, teacher_name, `manual`)
               VALUES (?, ?, ?, ?, ?, ?, 0)
               ON DUPLICATE KEY UPDATE teacher_name = IF(`manual` = 1 AND teacher_id IS NOT NULL, teacher_name, VALUES(teacher_name)),
                                       `manual` = IF(`manual` = 1 AND teacher_id IS NOT NULL, 1, 0),
                                       teacher_id = IF(`manual` = 1, teacher_id, VALUES(teacher_id))'
            : 'INSERT INTO class_teacher_terms (session, term, class_id, pos, teacher_id, teacher_name, `manual`)
               VALUES (?, ?, ?, ?, ?, ?, 0)
               ON DUPLICATE KEY UPDATE teacher_id = IF(`manual` = 1, teacher_id, VALUES(teacher_id)),
                                       teacher_name = IF(`manual` = 1, teacher_name, VALUES(teacher_name))');
        $n = 0;
        foreach ($live as $classId => $byPos) {
            foreach ($byPos as $pos => $t) {
                $up->execute([(string) $session, (string) $term, $classId, $pos, $t['id'], $t['name']]);
                $n++;
            }
        }

        // A class (or assistant post) with nobody assigned now: drop its saved
        // name so the result shows none, as the live page would.
        $sql = 'SELECT id, class_id, pos FROM class_teacher_terms WHERE session = ? AND term = ?' . ($final ? ' AND NOT (`manual` = 1 AND teacher_id IS NOT NULL)' : ' AND `manual` = 0');
        $params = [(string) $session, (string) $term];
        if ($classIds !== null) {
            $ids = array_values(array_unique(array_map('intval', $classIds)));
            if (!$ids) {
                return $n;
            }
            $sql .= ' AND class_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $params = array_merge($params, $ids);
        }
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $del = $pdo->prepare('DELETE FROM class_teacher_terms WHERE id = ?');
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (!isset($live[(int) $r['class_id']][(int) $r['pos']])) {
                $del->execute([$r['id']]);
            }
        }
        return $n;
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * The school goes back to an earlier term: names saved for it that are not today's teachers stay as they are, now and
 * when the school moves on again. Otherwise a teacher who took over a class later would be printed on its report cards.
 * Such a row is `manual` with a teacher_id (0 for a typed name); a name typed in Update Result Info has none.
 */
function class_teacher_keep_term(PDO $pdo, $session, $term): void
{
    try {
        $live = class_teacher_live($pdo);
        $st = $pdo->prepare('SELECT id, class_id, pos, teacher_id, `manual` FROM class_teacher_terms WHERE session = ? AND term = ?');
        $st->execute([(string) $session, (string) $term]);
        $keep = $pdo->prepare('UPDATE class_teacher_terms SET `manual` = 1, teacher_id = COALESCE(teacher_id, 0) WHERE id = ?');
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if ((int) $r['manual'] === 1 || (int) $r['teacher_id'] !== ($live[(int) $r['class_id']][(int) $r['pos']]['id'] ?? 0)) {
                $keep->execute([$r['id']]);
            }
        }
    } catch (PDOException $e) {
        // Table not there yet: there are no saved names.
    }
}

/**
 * Sets the class teacher (pos 1) or assistant (pos 2) of a class for one term
 * from Update Result Info. Blank = go back to the assigned teacher.
 * Applies to every student of that class for that term.
 */
function class_teacher_set_manual(PDO $pdo, $session, $term, $classId, int $pos, string $name): void
{
    $name = trim(preg_replace('/\s+/', ' ', $name));
    if ($name === '') {
        $pdo->prepare('DELETE FROM class_teacher_terms WHERE session = ? AND term = ? AND class_id = ? AND pos = ?')
            ->execute([(string) $session, (string) $term, (int) $classId, $pos]);
        return;
    }
    $pdo->prepare('INSERT INTO class_teacher_terms (session, term, class_id, pos, teacher_id, teacher_name, `manual`)
                   VALUES (?, ?, ?, ?, NULL, ?, 1)
                   ON DUPLICATE KEY UPDATE teacher_id = NULL, teacher_name = VALUES(teacher_name), `manual` = 1')
        ->execute([(string) $session, (string) $term, (int) $classId, $pos, mb_substr($name, 0, 255)]);
}

/**
 * Name to print for a class's teacher (pos 1) or assistant (pos 2).
 * Current term: an edited name if there is one, else today's teacher (which is
 * saved for this term as it goes). Past term: the name saved for that term,
 * else today's teacher.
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
    }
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
    return class_teacher_live($pdo, [(int) $classId])[(int) $classId][$pos]['name'] ?? '';
}
