<?php
/**
 * Safe session cookies for every portal.
 *
 * - HttpOnly: page scripts (and any injected script) can't read the session id.
 * - SameSite=Lax: other websites can't make a signed-in browser submit forms here.
 * - Secure on HTTPS: the cookie is never sent over plain http.
 * - Strict mode: PHP refuses session ids it didn't issue (stops session fixation).
 *
 * includes/config.php applies these settings, so any session_start() after it is
 * covered. Files that start a session before loading config call
 * secure_session_start() instead of session_start().
 */

if (!function_exists('secure_session_settings')) {
    function secure_session_is_https(): bool
    {
        return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
    }

    /** Applies the cookie settings; does nothing once a session is running or output has started. */
    function secure_session_settings(): void
    {
        if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_NONE || headers_sent()) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        session_set_cookie_params([
            'lifetime' => (int) ini_get('session.cookie_lifetime'),
            'path' => ini_get('session.cookie_path') ?: '/',
            'domain' => (string) ini_get('session.cookie_domain'),
            'secure' => secure_session_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    function secure_session_start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            secure_session_settings();
            session_start();
        }
    }
}
