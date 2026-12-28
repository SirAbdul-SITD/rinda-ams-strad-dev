<?php
/**
 * Small helpers for forms:
 *  - form_script('form-guard'): asks before a page with unsaved work is left. Put data-guard on the form;
 *    data-guard="unsaved" when it opens with something that is not saved yet (it came back with an error).
 *  - form_script('file-check') and upload_attrs(): the browser says before sending that a file is too large or
 *    empty, and makes big phone photos smaller.
 * The scripts are in super-admin/ui (copied to each portal by includes/ui-sync.php).
 */
if (!function_exists('form_script')) {
    /** $name: 'form-guard' or 'file-check'. For pages one folder inside their portal. */
    function form_script(string $name, bool $defer = true): string
    {
        return '<script' . ($defer ? ' defer' : '') . ' src="../ui/' . $name . '.js?v=' . (int) @filemtime(dirname(__DIR__) . '/super-admin/ui/' . $name . '.js') . '"></script>' . "\n";
    }

    /** The largest file in bytes that can really be sent: the page's own limit, or this server's when that is lower. */
    function upload_most(int $cap): int
    {
        foreach (['upload_max_filesize' => 0, 'post_max_size' => 65536] as $k => $rest) { // the rest of the form needs a little room too
            $raw = trim((string) ini_get($k));
            $n = (float) $raw * (['G' => 1073741824, 'M' => 1048576, 'K' => 1024][strtoupper(substr($raw, -1))] ?? 1);
            if ($n > 0) {
                $cap = (int) max(1024, min($cap, $n - $rest));
            }
        }
        return $cap;
    }

    /** "2 MB", "500 KB" */
    function upload_words(int $bytes): string
    {
        return $bytes >= 1048576 ? floor($bytes / 104857.6) / 10 . ' MB' : max(1, (int) floor($bytes / 1024)) . ' KB';
    }

    /** Attributes for <input type="file">, read by ui/file-check.js. */
    function upload_attrs(int $cap): string
    {
        $most = upload_most($cap);
        return ' data-max="' . $most . '" data-most="' . upload_words($most) . '"';
    }

    /** Why this uploaded file cannot be used, or null: too large, empty, or not a picture although its name says so. */
    function upload_problem(?array $file, int $cap): ?string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($error === UPLOAD_ERR_OK && (int) $file['size'] > $cap)) {
            return 'This file is too large. The limit is ' . upload_words(upload_most($cap)) . '. Please choose a smaller one.';
        }
        if ($error !== UPLOAD_ERR_OK) {
            return null;
        }
        if ((int) $file['size'] === 0) {
            return 'This file is empty. Please choose another one.';
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp', 'bmp'], true) && class_exists('finfo')) {
            $mime = (string) (@(new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']) ?: ''); // '' = this server cannot tell
            if ($mime !== '' && (strpos($mime, 'image/') !== 0 || $mime === 'image/svg+xml')) {
                return 'This file is not a picture, although its name says so. Please choose another one.';
            }
        }
        return null;
    }
}
