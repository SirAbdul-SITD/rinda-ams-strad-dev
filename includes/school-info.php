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
        // Settings > School & Term > Application fee: JSON {"default": amount, "<section id>": amount}
        'application_fees' => '',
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
