<?php
/**
 * School details used in emails, payment instructions and links, for every
 * portal (super-admin, staff, admin, parent, application).
 *
 * Values come from general_settings (Settings > School & Term > Payments &
 * links).
 *
 * The first school to use the system had its name, bank account and web
 * addresses written into the code. Those built-in values are used for THAT
 * school only (recognised by its saved name), so nothing changes there: until
 * the migration that adds the columns has run, or while a field is left blank,
 * it keeps the values it used before.
 *
 * Every other school starts with these details "not set", so that one school's
 * bank account or links can never appear on another school's invoices and emails:
 *   - bank details: empty; 'bank_sentence' then asks the reader to get the
 *     account details from the school office ('bank_set' is false);
 *   - web addresses: worked out from the address the page was opened at, when
 *     that is an address the school is known to use; otherwise empty;
 *   - "from" address of emails: MAIL_FROM / SMTP_USERNAME from .env, else
 *     noreply@ this site.
 * A value saved for another school that is still identical to one of the
 * built-in values (an earlier update wrote them into empty settings, or the
 * school was set up from the first school's starter database) counts as not
 * set. The first school's account number, account name, web addresses and
 * mailbox can never be another school's own, so they stay "not set" whatever
 * happens; the bank's name and the "send emails from" address count as the
 * school's own choice once it has saved Settings > School & Term itself.
 * Nothing in the database is rewritten here. 'not_set' lists what the school
 * still has to fill in; Settings > School & Term shows it.
 *
 *   require_once __DIR__ . '/../includes/school-info.php';
 *   $SCH = school_info($pdo);
 *   "Pay to {$SCH['bank_sentence']}"         // <account name>, Account Number: ... at <bank>
 *   'From: ' . $SCH['mail_from'] . "\r\n"    // <school name> <noreply@...>
 *   school_upload_url($SCH, 'student-profiles/12.jpg')
 */

if (!function_exists('school_info')) {
    /** Built-in details of the first school (see the note above). Never a default for any other school. */
    function school_info_legacy(): array
    {
        return [
        'name' => 'Grit Hall Academy',
        'email' => 'grithallacademy@gmail.com',
        'bank_name' => 'Jaiz Bank',
        'bank_account_name' => 'Grithall Academy Ltd',
        'bank_account_number' => '0003166996',
        'site_url' => 'https://grithallacademy.com.ng',
        'parent_portal_url' => 'https://parent.strad.africa',
        'application_portal_url' => 'https://application.strad.africa',
        'mail_from_email' => 'noreply@strad.africa',
        'notify_emails' => 'grithallacademy@gmail.com',
        ];
    }

    /**
     * Is the installed school the first school? Judged by its saved name only
     * (general_settings.school_name); the update file uses the same rule.
     */
    function school_info_is_first_school($savedName): bool
    {
        $n = str_replace([' ', '-', '.'], '', strtolower(trim((string) $savedName)));
        return strpos($n, 'grithall') !== false;
    }

    /**
     * Starting values, before the saved settings are read. For the first school: its built-in
     * details, as before. For every other school: nothing that belongs to someone else.
     */
    function school_info_defaults(bool $firstSchool = false): array
    {
        $d = [
        'name' => '',
        'email' => '',
        'address' => '',
        'bank_name' => '',
        'bank_account_name' => '',
        'bank_account_number' => '',
        'site_url' => '',
        'parent_portal_url' => '',
        'application_portal_url' => '',
        'mail_from_email' => '',
        'notify_emails' => '',
        // Settings > Email design
        'email_design' => 'classic',
        'email_accent' => '#1b68ff',
        'email_footer' => '',
        // Settings > School & Term > Application fee: JSON {"default": amount, "<section id>": amount}
        'application_fees' => '',
        ];
        return $firstSchool ? array_merge($d, school_info_legacy()) : $d;
    }

    /**
     * For a school other than the first one: the saved settings (column names of general_settings)
     * that are still identical to the first school's built-in values. They were written by an
     * earlier update or settings page, not typed by this school, and count as "not set".
     */
    function school_info_leftovers(array $row): array
    {
        $legacy = school_info_legacy();
        $norm = static fn($v) => rtrim(strtolower(trim((string) $v)), '/');
        $same = static fn(string $col) => $norm($row[$col] ?? '') !== '' && $norm($row[$col]) === $norm($legacy[$col]);
        $out = [];
        foreach (['bank_account_name', 'site_url', 'parent_portal_url', 'application_portal_url', 'mail_from_email', 'email'] as $col) {
            if ($same($col)) {
                $out[] = $col;
            }
        }
        $digits = static fn($v) => preg_replace('/\D+/', '', (string) $v);
        $number = $digits($row['bank_account_number'] ?? '');
        if ($number !== '' && $number === $digits($legacy['bank_account_number'])) {
            $out[] = 'bank_account_number';
        }
        // The bank's name alone proves nothing (another school may use the same bank): it is a
        // leftover only when the account number is missing or is the first school's.
        if ($same('bank_name') && ($number === '' || in_array('bank_account_number', $out, true))) {
            $out[] = 'bank_name';
        }
        if (stripos((string) ($row['notify_emails'] ?? ''), $legacy['notify_emails']) !== false) {
            $out[] = 'notify_emails'; // only that one address is dropped from the list
        }
        return $out;
    }

    /**
     * For a school other than the first one: the saved settings (column names) that count as
     * "not set" right now. Before the school has saved Settings > School & Term itself, that is
     * every leftover. Afterwards a leftover that could be the school's own choice counts (its
     * bank may be the same bank; it may send emails from the same address), but the first
     * school's account number, account name, web addresses and mailbox still never do: they
     * cannot belong to another school, even when a save carried them along unchanged.
     */
    function school_info_not_own(PDO $pdo, array $row): array
    {
        $left = school_info_leftovers($row);
        if ($left && school_info_saved_by_school($pdo)) {
            $free = ['mail_from_email'];
            if (!in_array('bank_account_number', $left, true)) {
                $free[] = 'bank_name';
            }
            $left = array_values(array_diff($left, $free));
        }
        return $left;
    }

    /** Has this school saved Settings > School & Term itself (see school_info_mark_saved)? */
    function school_info_saved_by_school(PDO $pdo): bool
    {
        try {
            return (string) $pdo->query("SELECT value FROM app_settings WHERE name = 'school_details_saved'")->fetchColumn() === '1';
        } catch (PDOException $e) {
            return false; // the table comes with the database update
        }
    }

    /**
     * Called by Settings > School & Term after a successful save: from now on a saved value that
     * could be this school's own choice counts as such (see school_info_not_own). No change to the
     * school's settings row.
     */
    function school_info_mark_saved(PDO $pdo): void
    {
        try {
            $pdo->exec("INSERT INTO app_settings (name, value) VALUES ('school_details_saved', '1') ON DUPLICATE KEY UPDATE value = '1'");
        } catch (PDOException $e) {
            error_log('school_info_mark_saved: ' . $e->getMessage());
        }
    }

    /**
     * This site's own addresses, worked out from the page being opened. Used only while a school
     * has not saved its web addresses. Empty when there is no web request (scheduled jobs), or when
     * the request did not come through an address the school is known to use (.env APP_HOSTS, or
     * one somebody has signed in through): a forged address must never end up in an email.
     */
    function school_info_request_urls(): array
    {
        if (PHP_SAPI === 'cli' || empty($_SERVER['HTTP_HOST'])) {
            return [];
        }
        if (!function_exists('app_request_host_trusted') && is_file(__DIR__ . '/login-guard.php')) {
            require_once __DIR__ . '/login-guard.php';
        }
        if (!function_exists('app_request_host_trusted') || !app_request_host_trusted([])) {
            return [];
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) $_SERVER['HTTP_HOST']);
        if ($host === '') {
            return [];
        }
        $origin = ($https ? 'https' : 'http') . '://' . $host;
        $root = str_replace('\\', '/', dirname(__DIR__));
        $file = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $name = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $base = $origin; // the usual set-up: the portals are folders of this address
        if ($file !== '' && strpos($file, $root . '/') === 0) {
            $rel = substr($file, strlen($root));               // "/super-admin/hr/save-staff.php"
            if ($rel !== '' && substr($name, -strlen($rel)) === $rel) {
                $base = $origin . substr($name, 0, -strlen($rel)); // "" or "/strad" added
            } else {
                // This portal has its own address (e.g. parent.school.com): only that one is known.
                $top = explode('/', ltrim($rel, '/'))[0];
                return $top === 'parent' ? ['parent_portal_url' => $origin]
                    : ($top === 'application' ? ['application_portal_url' => $origin] : []);
            }
        }
        return ['site_url' => $base, 'parent_portal_url' => $base . '/parent', 'application_portal_url' => $base . '/application'];
    }

    function school_info(PDO $pdo): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $row = [];
        try {
            $row = $pdo->query('SELECT * FROM general_settings ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log('school_info: ' . $e->getMessage());
        }
        $first = school_info_is_first_school($row['school_name'] ?? '');
        $s = school_info_defaults($first);
        // Another school: skip what an earlier update copied from the first school.
        $skip = $first ? [] : school_info_not_own($pdo, $row);
        $map = ['school_name' => 'name', 'email' => 'email', 'address' => 'address'];
        foreach ($row as $col => $val) {
            $key = $map[$col] ?? $col;
            if (array_key_exists($key, $s) && is_string($val) && trim($val) !== '') {
                if ($col === 'notify_emails' && in_array($col, $skip, true)) {
                    $val = str_ireplace(school_info_legacy()['notify_emails'], '', $val);
                } elseif (in_array($col, $skip, true)) {
                    continue;
                }
                $s[$key] = trim($val);
            }
        }
        // What the school still has to fill in (before anything is worked out for it below).
        $s['not_set'] = array_values(array_filter(
            ['bank_account_number', 'site_url', 'parent_portal_url', 'application_portal_url', 'mail_from_email'],
            static fn($k) => $s[$k] === ''
        ));
        if (!$first) {
            foreach (school_info_request_urls() as $k => $url) {
                if ($s[$k] === '') {
                    $s[$k] = $url;
                }
            }
            if (trim($s['notify_emails'], " ,;\t\r\n") === '') {
                $s['notify_emails'] = $s['email']; // new-application notices: the school's own address
            }
        }
        foreach (['site_url', 'parent_portal_url', 'application_portal_url'] as $k) {
            $s[$k] = rtrim($s[$k], '/');
        }
        if ($s['mail_from_email'] === '') {
            $env = (array) ($GLOBALS['_ENV_CONFIG'] ?? []);
            foreach ([$env['MAIL_FROM'] ?? '', $env['SMTP_USERNAME'] ?? ''] as $addr) {
                if (filter_var(trim((string) $addr), FILTER_VALIDATE_EMAIL)) {
                    $s['mail_from_email'] = trim((string) $addr);
                    break;
                }
            }
            if ($s['mail_from_email'] === '') {
                $host = (string) parse_url($s['site_url'], PHP_URL_HOST);
                if ($host === '' || strpos($host, '.') === false) {
                    $host = (string) gethostname();
                }
                $s['mail_from_email'] = 'noreply@' . (preg_match('/^[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', $host) ? strtolower($host) : 'localhost');
            }
        }
        $clean = static fn(string $v) => str_replace(["\r", "\n", '<', '>', '"'], '', $v);
        $s['mail_from'] = ($s['name'] !== '' ? $clean($s['name']) . ' ' : '') . '<' . $clean($s['mail_from_email']) . '>';
        $s['name_upper'] = function_exists('mb_strtoupper') ? mb_strtoupper($s['name']) : strtoupper($s['name']);
        // Payment instructions. With no account number saved there is nothing to pay into yet:
        // the sentence then sends the reader to the school office instead of showing blanks.
        $s['bank_set'] = $s['bank_account_number'] !== '';
        $s['bank_sentence'] = $s['bank_set']
            ? ($s['bank_account_name'] !== '' ? $s['bank_account_name'] . ', ' : '') . 'Account Number: ' . $s['bank_account_number']
                . ($s['bank_name'] !== '' ? ' at ' . $s['bank_name'] : '')
            : "the school's bank account (please ask the school office for the account details)";
        $s['notify_list'] = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', $s['notify_emails'])),
            static fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
        $s['application_fee_list'] = school_application_fee_list($s['application_fees']);
        return $cache = $s;
    }

    /**
     * Application fee per school section, from the saved setting.
     * Until the school sets one, the amounts used before: 5,000 for
     * section 3 (Islamiyyah) and 15,000 for every other section.
     * Returns ['default' => float, <section id> => float, ...].
     */
    function school_application_fee_list(string $json): array
    {
        $fees = ['default' => 15000.0, 3 => 5000.0];
        $saved = $json !== '' ? json_decode($json, true) : null;
        if (is_array($saved)) {
            $fees = [];
            foreach ($saved as $k => $v) {
                if (is_numeric($v) && (float) $v >= 0 && ($k === 'default' || ctype_digit((string) $k))) {
                    $fees[$k === 'default' ? 'default' : (int) $k] = (float) $v;
                }
            }
            $fees += ['default' => 15000.0];
        }
        return $fees;
    }

    /** The application fee for a class's section, as a number. */
    function school_application_fee(array $s, $sectionId): float
    {
        $list = $s['application_fee_list'] ?? school_application_fee_list((string) ($s['application_fees'] ?? ''));
        $id = (int) $sectionId;
        return (float) ($list[$id] ?? $list['default']);
    }

    /** The same, written for people: "15,000" (or "2,500.50"). */
    function school_application_fee_text(array $s, $sectionId): string
    {
        $fee = school_application_fee($s, $sectionId);
        return number_format($fee, floor($fee) == $fee ? 0 : 2);
    }

    /** Public URL of a file under the main site's /uploads folder. */
    function school_upload_url(array $s, string $path): string
    {
        return $s['site_url'] . '/uploads/' . ltrim($path, '/');
    }
}
