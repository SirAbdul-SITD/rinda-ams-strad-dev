<?php
/**
 * Learning materials (table files) are filed under the class NAME. When a class is renamed they
 * must take the new name, or parents no longer find them. Call it before the class itself is
 * renamed, inside the same transaction. If another class in use has the same name (in another section),
 * the materials belong to both and stay where they are.
 */
if (!function_exists('class_rename_files')) {
    function class_rename_files(PDO $pdo, int $classId, string $old, string $new): void
    {
        if (trim($old) === '' || trim($old) === trim($new)) {
            return;
        }
        $same = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE id <> ? AND status <> 3 AND TRIM(class) = TRIM(?)');
        $same->execute([$classId, $old]);
        if ((int) $same->fetchColumn() > 0) {
            return;
        }
        try {
            $pdo->prepare('UPDATE files SET class = ? WHERE TRIM(class) = TRIM(?)')->execute([$new, $old]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02' && $e->getCode() !== '42S22') { // a school without that table or column has nothing to move
                throw $e;
            }
        }
    }
}
