<?php
/**
 * Centralized configuration loader.
 * Reads database credentials from .env file at project root.
 * All modules (admin, staffs, super-admin, application) should use this.
 */

// Prevent direct access
if (basename($_SERVER['PHP_SELF'] ?? '') === 'config.php') {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Load .env file and return values as associative array.
 */
function load_env(string $path): array
{
    $env = [];
    if (!file_exists($path)) {
        return $env;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            $env[$key] = $value;
        }
    }
    return $env;
}

// Load environment variables from project root
$_ENV_CONFIG = load_env(__DIR__ . '/../.env');

/*
 * Email. Some hosts disable PHP's mail() (shared hosting usually does). In PHP 8
 * a disabled function counts as not existing, so this file defines mail()
 * itself: it sends through SMTP when SMTP_HOST is set in .env (see
 * includes/smtp-mail.php), and otherwise logs the email and reports it as not
 * sent, so pages carry on and say "email could not be sent" instead of crashing.
 */
require_once __DIR__ . '/smtp-mail.php';
if (!function_exists('mail')) {
    function mail($to, $subject, $message, $additional_headers = [], $additional_params = ''): bool
    {
        if (smtp_configured()) {
            try {
                return smtp_send((string) $to, (string) $subject, (string) $message, $additional_headers);
            } catch (Throwable $e) {
                error_log('smtp: ' . $e->getMessage());
                return false;
            }
        }
        error_log('mail() is disabled on this server and SMTP is not set up in .env; email "' . (is_string($subject) ? $subject : '') . '" not sent.');
        return false;
    }
}

// Database configuration
define('DB_HOST', $_ENV_CONFIG['DB_HOST'] ?? 'localhost');
define('DB_USERNAME', $_ENV_CONFIG['DB_USERNAME'] ?? 'root');
define('DB_PASSWORD', $_ENV_CONFIG['DB_PASSWORD'] ?? '');
define('DB_DATABASE', $_ENV_CONFIG['DB_DATABASE'] ?? 'rinda');

// Production mode: disable error display, enable logging
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Safe session cookies (HttpOnly, SameSite, Secure on HTTPS, strict mode).
require_once __DIR__ . '/session.php';
secure_session_settings();

/**
 * Create a PDO database connection with secure defaults.
 */
function create_pdo(): PDO
{
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_DATABASE . ';charset=utf8mb4',
            DB_USERNAME,
            DB_PASSWORD,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        error_log('Database Connection Error: ' . $e->getMessage());
        http_response_code(500);
        exit('Server error. Please try again later.');
    }
}

/**
 * HTML-escape helper to prevent XSS.
 */
if (!function_exists('e')) {
    function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * JSON-escape helper for embedding PHP values in JavaScript.
 */
if (!function_exists('js_escape')) {
    function js_escape($value): string
    {
        return json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    }
}

/**
 * Safely fetch the school name from general_settings.
 * Returns a fallback if the DB is unreachable or the setting is missing.
 * Never throws, never exits — safe to call from public pages like login.
 */
if (!function_exists('get_school_name')) {
    function get_school_name(string $default = 'Rinda AMS'): string
    {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_DATABASE . ';charset=utf8mb4',
                DB_USERNAME,
                DB_PASSWORD,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            $stmt = $pdo->query("SELECT school_name FROM general_settings LIMIT 1");
            $row = $stmt->fetch();
            if ($row && !empty($row['school_name'])) {
                return (string) $row['school_name'];
            }
        } catch (Throwable $e) {
            error_log('get_school_name failed: ' . $e->getMessage());
        }
        return $default;
    }
}
