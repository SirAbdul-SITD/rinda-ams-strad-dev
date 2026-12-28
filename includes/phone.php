<?php
/**
 * Phone numbers typed or imported by the office: one way to tidy them, to refuse what cannot be a phone
 * number, and to find a parent whichever way the number was written down.
 * Numbers already saved are never rewritten: call phone_tidy() only on a number that is new or changed.
 */
declare(strict_types=1);

if (!function_exists('phone_tidy')) {
    /**
     * [number as Rinda keeps it, what is wrong or '']. "8031112229" (Excel drops the first 0), "+234 803 111 2229"
     * and "0803-111-2229" all become 08031112229. Numbers from other countries keep their +. Empty stays empty.
     */
    function phone_tidy(string $raw): array
    {
        $raw = trim((string) preg_replace('/[\s\x{00A0}\x{200B}-\x{200F}\x{202A}-\x{202E}]+/u', ' ', $raw));
        if ($raw === '') {
            return ['', ''];
        }
        $v = $raw;
        if (preg_match('/^\d\.\d{7,9}E\+?(9|10)$/i', $v)) { // a number cell written the scientific way, with every digit in it
            $v = sprintf('%.0f', (float) $v);
        }
        $v = (string) preg_replace('/^(\d+)\.0+$/', '$1', $v); // "8031112229.0" from a spreadsheet
        $v = (string) preg_replace('/[\s().\/\-\x{2010}-\x{2015}]+/u', '', $v);
        $bad = [$raw, '"' . mb_substr($raw, 0, 30) . '" is not a phone number. Type 11 digits like 08031234567, or start with + for a number from another country.'];
        if (!preg_match('/^\+?\d+$/D', $v)) {
            return $bad;
        }
        if (str_starts_with($v, '00')) {
            $v = '+' . substr($v, 2);
        }
        $d = ltrim($v, '+');
        if (preg_match('/^234(0?)([789]\d{9})$/D', $d, $m)) {
            return ['0' . $m[2], ''];
        }
        if ($v[0] === '+') {
            $ok = str_starts_with($d, '234') ? preg_match('/^2340?[1-9]\d{6,9}$/D', $d) : preg_match('/^[1-9]\d{7,14}$/D', $d);
            return $ok ? [$v, ''] : $bad;
        }
        if (preg_match('/^[789]\d{9}$/D', $v)) {
            return ['0' . $v, ''];
        }
        // Mobile numbers have 11 digits; house and office lines (01 234 5678) are shorter.
        if (preg_match('/^0[789]\d{9}$/D', $v) || (preg_match('/^0[1-9]\d{7,9}$/D', $v) && !preg_match('/^0[789][01]/', $v))) {
            return [$v, ''];
        }
        return $bad;
    }

    /** What two spellings of one number have in common: digits only, a Nigerian number without 0 or 234. '' when there is no number. */
    function phone_key(string $raw): string
    {
        $d = (string) preg_replace('/\D+/', '', $raw);
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        }
        if (preg_match('/^(?:234)?0?([789]\d{9})$/D', $d, $m)) {
            return $m[1];
        }
        return strlen($d) >= 7 ? $d : '';
    }

    /** Parents who have this number, however it is written; those in use first. Rows: id, name, email, phoneNumber, active. */
    function phone_parents(PDO $pdo, string $phone): array
    {
        $key = phone_key($phone);
        if ($key === '') {
            return [];
        }
        $st = $pdo->prepare("SELECT id, TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) AS name, email, phoneNumber, COALESCE(status, 1) = 1 AS active FROM parents
            WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phoneNumber, ' ', ''), '-', ''), '(', ''), ')', ''), '.', ''), '/', ''), '–', ''), '—', '') LIKE ? ORDER BY active DESC, id");
        $st->execute(['%' . substr($key, -7) . '%']);
        return array_values(array_filter($st->fetchAll(PDO::FETCH_ASSOC), static fn($p) => phone_key((string) $p['phoneNumber']) === $key));
    }
}
