<?php
// The public admissions pages: the form token, and a limit on how much one internet address may send.

require_once __DIR__ . '/login-guard.php';

if (!function_exists('application_token')) {
    /** This browser's token; every form on the public pages sends it back. */
    function application_token(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function application_token_ok(): bool
    {
        $sent = $_POST['csrf_token'] ?? '';
        return is_string($sent) && $sent !== '' && !empty($_SESSION['csrf_token']) && hash_equals((string) $_SESSION['csrf_token'], $sent);
    }

    /** What to say when the token is wrong. A page opened before the pages had tokens sends none: pressing again never helps there. */
    function application_token_words(string $else): string
    {
        return isset($_POST['csrf_token']) ? $else : 'This page has changed since you opened it. Please reload it and go on: what you sent up to your last "Next" is kept.';
    }

    /**
     * Counts one more $what from this internet address; false when there were $max already in the last hour.
     * The numbers are high on purpose: a whole school or phone network can share one address.
     */
    function application_rate_ok(string $what, int $max): bool
    {
        $key = substr(hash('sha256', $what . '|' . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 32);
        return (bool) (app_private_update('application-limits.json', static function (array $d) use ($key, $max) {
            $now = time();
            $d = array_filter($d, static fn($e) => is_array($e) && ($e['start'] ?? 0) > $now - 3600);
            $e = $d[$key] ?? ['n' => 0, 'start' => $now];
            if ($e['n'] >= $max) {
                return [null, 0];
            }
            $e['n']++;
            $d[$key] = $e;
            return [$d, 1];
        }) ?? 1);
    }
}
