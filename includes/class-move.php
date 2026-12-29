<?php
/**
 * Moving many pupils to another class in one go (Academics > Class Management > Many pupils). It changes what
 * class_update.php changes for one pupil, with the same checks and the same notice to the parents: the class
 * (students.class_id), or the Islamiyyah class (students.2ndClass_id with multiClass).
 * Moving up for a new year stays on Academics > Promote Students, which keeps a history that can be undone.
 */
declare(strict_types=1);

require_once __DIR__ . '/class-list.php';
require_once __DIR__ . '/parent-notify.php';

if (!function_exists('class_move')) {
    function class_move_islamiyyah(PDO $pdo): int
    {
        return (int) ($pdo->query("SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1")->fetchColumn() ?: 3); // as in class_update.php
    }

    /** What may be chosen as the new class: ['class' => [id => name], 'islamiyyah' => [id => name]]. */
    function class_move_targets(PDO $pdo): array
    {
        $isl = class_move_islamiyyah($pdo);
        $out = ['class' => [], 'islamiyyah' => []];
        foreach (class_list($pdo) as $c) {
            $out['class'][(int) $c['id']] = (string) $c['class'];
            if ((int) $c['section_id'] === $isl) {
                $out['islamiyyah'][(int) $c['id']] = (string) $c['class'];
            }
        }
        return $out;
    }

    /** The active pupils of a class (also those who have it as Islamiyyah class); 'none' = pupils without a class. */
    function class_move_pupils(PDO $pdo, string $class): array
    {
        $st = $pdo->prepare('SELECT s.id, s.admission_no, s.firstName, s.lastName, COALESCE(s.class_id, 0) AS class_id, COALESCE(s.`2ndClass_id`, 0) AS second_id,
                TRIM(c.class) AS class, TRIM(c2.class) AS second_class
            FROM students s LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN classes c2 ON c2.id = s.`2ndClass_id`
            WHERE s.status = 1 AND ' . ($class === 'none' ? 'c.id IS NULL' : '(s.class_id = ? OR s.`2ndClass_id` = ?)') . ' ORDER BY s.firstName, s.lastName, s.id');
        $st->execute($class === 'none' ? [] : [(int) $class, (int) $class]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** One tick: the pupil with the two classes the person saw, so that a change made meanwhile is noticed. */
    function class_move_pick(array $s): string
    {
        return (int) $s['id'] . ':' . (int) $s['class_id'] . ':' . (int) $s['second_id'];
    }

    /**
     * Moves the ticked pupils. $picks: class_move_pick() of each; $target: 'c:<class id>', 'i:<Islamiyyah class id>' or 'i:0' (leaves Islamiyyah).
     * Returns ['error' => text] when nothing can be done, or ['to' => words, 'moved' => [pupil...], 'skipped' => [[name, why]...]].
     */
    function class_move(PDO $pdo, array $picks, string $target): array
    {
        if (!preg_match('/^([ci]):(\d{1,9})$/D', $target, $m) || ($m[1] === 'c' && (int) $m[2] === 0)) {
            return ['error' => 'Choose the new class first.'];
        }
        [$second, $to] = [$m[1] === 'i', (int) $m[2]];
        $seen = [];
        foreach ($picks as $p) {
            if (is_string($p) && preg_match('/^(\d{1,9}):(\d{1,9}):(\d{1,9})$/D', $p, $x)) {
                $seen[(int) $x[1]] = [(int) $x[2], (int) $x[3]];
            }
        }
        if (!$seen) {
            return ['error' => 'Tick at least one pupil.'];
        }
        $moved = $skipped = [];
        $pdo->beginTransaction();
        try {
            $name = '';
            if ($to) {
                $st = $pdo->prepare('SELECT TRIM(class) AS class, section_id FROM classes WHERE id = ? AND status = 1');
                $st->execute([$to]);
                $class = $st->fetch(PDO::FETCH_ASSOC);
                if (!$class) {
                    $pdo->rollBack();
                    return ['error' => 'That class no longer exists. Choose another one.'];
                }
                if ($second && (int) $class['section_id'] !== class_move_islamiyyah($pdo)) {
                    $pdo->rollBack();
                    return ['error' => 'Please choose an Islamiyyah class.'];
                }
                $name = (string) $class['class'];
            }
            $in = implode(',', array_keys($seen)); // whole numbers only
            // Locked in the order of the ids, so two people saving at once wait for each other.
            $pdo->query("SELECT id FROM students WHERE id IN ($in) ORDER BY id FOR UPDATE")->fetchAll();
            $rows = $pdo->query("SELECT s.id, s.admission_no, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.status, COALESCE(s.class_id, 0) AS class_id,
                    COALESCE(s.`2ndClass_id`, 0) AS second_id, TRIM(c.class) AS class, TRIM(c2.class) AS second_class
                FROM students s LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN classes c2 ON c2.id = s.`2ndClass_id`
                WHERE s.id IN ($in) ORDER BY s.firstName, s.lastName, s.id")->fetchAll(PDO::FETCH_ASSOC);
            $stay = !$second ? class_move_demo_pupil($pdo) : 0;
            $set = $pdo->prepare($second ? 'UPDATE students SET `2ndClass_id` = ?, multiClass = ? WHERE id = ?' : 'UPDATE students SET class_id = ? WHERE id = ?');
            foreach ($rows as $s) {
                $id = (int) $s['id'];
                $now = (int) $s[$second ? 'second_id' : 'class_id'];
                $nowName = (string) $s[$second ? 'second_class' : 'class'];
                if ((int) $s['status'] !== 1) {
                    $skipped[] = [$s['name'], 'no longer an active student'];
                } elseif ($now === $to) {
                    $skipped[] = [$s['name'], $to ? "already in $name" : 'not in an Islamiyyah class'];
                } elseif ($now !== $seen[$id][$second ? 1 : 0]) {
                    $skipped[] = [$s['name'], 'someone else changed the class just now' . ($nowName !== '' ? ", to $nowName" : '')];
                } elseif ($id === $stay) {
                    $skipped[] = [$s['name'], 'this is the demo student, who stays in this class'];
                } else {
                    $set->execute($second ? [$to ?: null, $to ? 1 : 0, $id] : [$to, $id]);
                    $moved[] = ['id' => $id, 'name' => $s['name'], 'admission_no' => (string) $s['admission_no'], 'from' => $now, 'from_name' => $nowName,
                        'class_id' => $second ? (int) $s['class_id'] : $to, 'second_id' => $second ? $to : (int) $s['second_id']];
                }
            }
            if (count($rows) < count($seen)) {
                $skipped[] = [(count($seen) - count($rows)) . ' of the ticked pupils', 'no longer on the student list'];
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        foreach ($moved as $s) { // the same words as for one pupil
            child_notice($pdo, 'child_class', $s['id'], 'Class changed', !$second ? '{name} is now in {class}.' : ($to ? '{name} is now in {second} (Islamiyyah).' : '{name} is no longer in the Islamiyyah class.'),
                'Your child\'s class has changed.', 'dashboard/student.php?admission_no={no}', ($second ? 'isl' : 'class') . $s['id']);
        }
        return ['to' => $to ? $name : '', 'second' => $second, 'to_id' => $to, 'moved' => $moved, 'skipped' => $skipped];
    }

    /** On the demo website the pupil every visitor shares stays where the timetable, tests and homework are. 0 everywhere else. */
    function class_move_demo_pupil(PDO $pdo): int
    {
        if (!demo_active()) {
            return 0;
        }
        try {
            return (int) $pdo->query("SELECT student_id FROM student_accounts WHERE set_by = 'Demo login' LIMIT 1")->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
}
