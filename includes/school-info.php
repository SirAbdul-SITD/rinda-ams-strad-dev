<?php
/**
 * School details used in emails, payment instructions and links, for every
 * portal (super-admin, staff, admin, parent, application).
 *
 * Values come from general_settings (Settings > School & Term > Payments &
 * links). Until the migration that adds those columns has run, or while a
 * field is left blank, the values the school used before are used.
 *
 *   require_once __DIR__ . '/../includes/school-info.php';
 *   $SCH = school_info($pdo);
 *   "Pay to {$SCH['bank_sentence']}"         // Grithall Academy Ltd, Account Number: ... at Jaiz Bank
 *   'From: ' . $SCH['mail_from'] . "\r\n"    // Grit Hall Academy <noreply@strad.africa>
 *   school_upload_url($SCH, 'student-profiles/12.jpg')
 */

if (!function_exists('school_info')) {
    function school_info_defaults(): array
    {
        return [
        'name' => 'Grit Hall Academy',
        'email' => 'grithallacademy@gmail.com',
        'address' => '',
        'bank_name' => 'Jaiz Bank',
        'bank_account_name' => 'Grithall Academy Ltd',
        'bank_account_number' => '0003166996',
        'site_url' => 'https://grithallacademy.com.ng',
        'parent_portal_url' => 'https://parent.strad.africa',
        'application_portal_url' => 'https://application.strad.africa',
        'mail_from_email' => 'noreply@strad.africa',
        'notify_emails' => 'grithallacademy@gmail.com',
        // Settings > Email design
        'email_design' => 'classic',
        'email_accent' => '#1b68ff',
        'email_footer' => '',
        ];
    }

    function school_info(PDO $pdo): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $s = school_info_defaults();
        try {
            $row = $pdo->query('SELECT * FROM general_settings ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
            $map = ['school_name' => 'name', 'email' => 'email', 'address' => 'address'];
            foreach ($row as $col => $val) {
                $key = $map[$col] ?? $col;
                if (array_key_exists($key, $s) && is_string($val) && trim($val) !== '') {
                    $s[$key] = trim($val);
                }
            }
        } catch (PDOException $e) {
            error_log('school_info: ' . $e->getMessage());
        }
        foreach (['site_url', 'parent_portal_url', 'application_portal_url'] as $k) {
            $s[$k] = rtrim($s[$k], '/');
        }
        $clean = static fn(string $v) => str_replace(["\r", "\n", '<', '>', '"'], '', $v);
        $s['mail_from'] = $clean($s['name']) . ' <' . $clean($s['mail_from_email']) . '>';
        $s['name_upper'] = function_exists('mb_strtoupper') ? mb_strtoupper($s['name']) : strtoupper($s['name']);
        $s['bank_sentence'] = $s['bank_account_name'] . ', Account Number: ' . $s['bank_account_number'] . ' at ' . $s['bank_name'];
        $s['notify_list'] = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', $s['notify_emails'])),
            static fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
        return $cache = $s;
    }

    /** Public URL of a file under the main site's /uploads folder. */
    function school_upload_url(array $s, string $path): string
    {
        return $s['site_url'] . '/uploads/' . ltrim($path, '/');
    }
}
