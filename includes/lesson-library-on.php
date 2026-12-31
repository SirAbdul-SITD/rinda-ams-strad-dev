<?php
/**
 * Is the library of ready-made lesson notes open at this school? Small, because every menu asks.
 * Settings > Lesson notes keeps three switches in app_settings; without a row the first two are on and the third is off.
 *   lib_on     the library is there for the school
 *   lib_as_is  teachers may use a ready-made note without changing it
 *   lib_new    where there are notes for the old and for the 2025 curriculum, those of 2025 come first
 */
require_once __DIR__ . '/table-make.php';

if (!function_exists('lib_setting')) {
    define('LIB_DIR', __DIR__ . '/data/lesson-notes');

    function lib_setting(PDO $pdo, string $name, bool $again = false): bool
    {
        static $all = null;
        if ($all === null || $again) {
            $all = [];
            try {
                $all = $pdo->query("SELECT name, value FROM app_settings WHERE name IN ('lib_on', 'lib_as_is', 'lib_new')")->fetchAll(PDO::FETCH_KEY_PAIR);
            } catch (Throwable $e) {
                // no table yet: nothing was switched
            }
        }
        return ($all[$name] ?? ($name === 'lib_new' ? '0' : '1')) !== '0';
    }

    function lib_setting_set(PDO $pdo, string $name, bool $on): void
    {
        table_make($pdo, 'CREATE TABLE IF NOT EXISTS app_settings (
            name VARCHAR(64) NOT NULL PRIMARY KEY,
            value TEXT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)')->execute([$name, $on ? '1' : '0']);
        lib_setting($pdo, $name, true);
    }

    function lib_on(PDO $pdo): bool
    {
        return lib_setting($pdo, 'lib_on');
    }

    /** Switched on, and there are notes on this server. Without notes no page speaks of them. */
    function lib_open(?PDO $pdo): bool
    {
        return $pdo !== null && is_file(LIB_DIR . '/index.json') && lib_on($pdo);
    }

    /** The menu line, or nothing. */
    function lib_menu($pdo, string $href): array
    {
        return $pdo instanceof PDO && lib_open($pdo) ? [['label' => 'Ready-made notes', 'href' => $href, 'icon' => 'copy']] : [];
    }
}
