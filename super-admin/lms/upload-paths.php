<?php
/*
 * Where E-Learning uploads live, and how stored paths become disk paths and URLs.
 *
 * Files are kept under super-admin/lms/uploads/. New uploads store their path
 * relative to that folder (e.g. "audio/Maths/audio_123.wav"). Older rows may
 * hold an absolute path from another server ("/opt/lampp/htdocs/strad/
 * super-admin/lms/uploads/...") or a web path ("/strad/super-admin/lms/
 * uploads/..."); those are mapped onto this server's uploads folder too.
 */

if (!defined('LMS_UPLOAD_DIR')) {
    define('LMS_UPLOAD_DIR', __DIR__ . '/uploads/');
}

/** A stored path as a path relative to lms/uploads/. */
function lms_rel_path(?string $stored): string
{
    $p = str_replace('\\', '/', (string) $stored);
    $marker = '/lms/uploads/';
    if (($pos = strpos($p, $marker)) !== false) {
        return ltrim(substr($p, $pos + strlen($marker)), '/');
    }
    $base = str_replace('\\', '/', LMS_UPLOAD_DIR);
    if (strpos($p, $base) === 0) {
        return ltrim(substr($p, strlen($base)), '/');
    }
    if (strpos($p, 'uploads/') === 0) {
        return substr($p, strlen('uploads/'));
    }
    return ltrim($p, '/');
}

/** Absolute path on this server for a stored path ('' if it would leave the uploads folder). */
function lms_abs_path(?string $stored): string
{
    $rel = lms_rel_path($stored);
    if ($rel === '' || preg_match('#(^|/)\.\.(/|$)#', $rel)) {
        return '';
    }
    return LMS_UPLOAD_DIR . $rel;
}

/** URL (relative to an lms/ page) for a stored path. */
function lms_url(?string $stored): string
{
    if (preg_match('#^https?://#i', (string) $stored)) {
        return (string) $stored; // e.g. a YouTube link
    }
    $rel = lms_rel_path($stored);
    return $rel === '' ? '' : 'uploads/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
}

/** Delete the file behind a stored path, if it exists inside the uploads folder. */
function lms_delete_file(?string $stored): void
{
    $abs = lms_abs_path($stored);
    if ($abs !== '' && is_file($abs)) {
        @unlink($abs);
    }
}

/**
 * Refuse file types the web server could run as code. Uploads are served
 * straight from lms/uploads/, so a .php file there would be executable.
 */
function lms_check_upload_name(string $original_name): string
{
    $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $blocked = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phps', 'phar', 'inc',
        'cgi', 'pl', 'py', 'sh', 'asp', 'aspx', 'jsp', 'shtml', 'htaccess', 'htpasswd', 'exe', 'bat', 'cmd', 'com', 'msi', 'js', 'html', 'htm', 'svg'];
    $base = strtolower(basename(str_replace('\\', '/', $original_name)));
    if ($ext === '' || in_array($ext, $blocked, true) || $base[0] === '.' || preg_match('/\.(php\d?|phtml|phar)\./', $base)) {
        throw new Exception('This type of file cannot be uploaded.');
    }
    return $ext;
}

/** A folder name that is safe to use as one directory on disk. */
function lms_clean_folder_name(string $name): string
{
    $name = trim($name);
    if ($name === '' || $name === '.' || $name === '..' || preg_match('#[/\\\\\x00]#', $name)) {
        throw new Exception('Folder names cannot be empty or contain / or \\.');
    }
    return $name;
}

/** Make sure lms/uploads/<sub>/ exists; returns its absolute path with a trailing slash. */
function lms_ensure_dir(string $sub = ''): string
{
    $sub = trim(str_replace('\\', '/', $sub), '/');
    if (preg_match('#(^|/)\.\.(/|$)#', $sub)) {
        throw new Exception('Invalid folder name.');
    }
    $dir = LMS_UPLOAD_DIR . ($sub === '' ? '' : $sub . '/');
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new Exception('Could not create the upload folder on the server.');
    }
    return $dir;
}
