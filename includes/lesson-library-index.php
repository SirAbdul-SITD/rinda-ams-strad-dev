<?php
/**
 * Makes the list of the ready-made lesson notes, includes/data/lesson-notes/index.json. Run it after a file there was added, changed or taken away:
 *   php includes/lesson-library-index.php            write the list
 *   php includes/lesson-library-index.php --check    only say whether it is up to date
 * It ends with 1 when the list is out of date or something was left out.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/lesson-library.php';
ini_set('error_log', '/dev/null'); // everything is said below
$said = [];
$text = lib_index_make($said);
$path = LIB_DIR . '/index.json';
$old = (is_file($path) ? file_get_contents($path) : '') !== $text;
echo implode("\n", $said) . ($said ? "\n" : '');
if (in_array('--check', $argv, true)) {
    echo $old ? "index.json is out of date. Run: php includes/lesson-library-index.php\n" : "index.json is up to date.\n";
    exit($old || $said ? 1 : 0);
}
if ($old && (!is_dir(LIB_DIR) || file_put_contents($path, $text, LOCK_EX) === false)) {
    echo "index.json could not be written.\n";
    exit(1);
}
$all = lib_index();
$figs = $care = 0;
foreach ($all as $f) {
    $figs += array_sum(array_column($f['notes'], 4));
    $care += count(array_filter(array_column($f['notes'], 5)));
}
echo count($all) . ' files, ' . array_sum(array_map(static fn($f) => count($f['notes']), $all)) . ' notes, ' . $figs . ' figures, ' . $care . ' to read first, ' . round(strlen($text) / 1024) . " KB\n";
exit($said ? 1 : 0);
