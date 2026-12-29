<?php
/**
 * Makes a table only when it is not there. At some schools the database account may not make tables, and then
 * CREATE TABLE IF NOT EXISTS is refused too when the table is there. A CREATE TABLE also ends an open transaction,
 * so call this before one begins.
 */
if (!function_exists('table_make')) {
    function table_there(PDO $pdo, string $table): bool
    {
        try {
            $pdo->query('SELECT 1 FROM `' . str_replace('`', '', $table) . '` LIMIT 0')->fetchAll();
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    /** $sql: one CREATE TABLE IF NOT EXISTS. Fails as before when the table is missing and cannot be made. */
    function table_make(PDO $pdo, string $sql): void
    {
        if (preg_match('/^\s*CREATE TABLE IF NOT EXISTS\s+`?(\w+)`?/i', $sql, $m) && table_there($pdo, $m[1])) {
            return;
        }
        $pdo->exec($sql);
    }
}
