<?php
/**
 * Uploads above the server's post limit (PHP's post_max_size) reach a page as an
 * empty form: no token, no fields, no file. The shared e-learning and message
 * pages call this first, so the person is told instead of seeing the empty form
 * again. Uses csrf_post_too_large() of the portal the page belongs to.
 *
 * $portal: 'staff' | 'admin' | 'super-admin'
 * Returns the message to show, or ''.
 */
if (!function_exists('upload_too_large')) {
    function upload_too_large(string $portal): string
    {
        $dir = ['staff' => 'staffs', 'admin' => 'admin', 'super-admin' => 'super-admin'][$portal] ?? '';
        if ($dir === '' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return '';
        }
        require_once dirname(__DIR__) . '/' . $dir . '/csrf-check.php';
        $limit = csrf_post_too_large();
        return $limit === '' ? '' : 'That upload is too large: this server accepts at most ' . $limit
            . ' at a time. Please choose a smaller file and try again. Nothing was saved.';
    }
}
