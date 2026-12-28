<?php
// Reference numbers with the school's own letters, for every portal:
//   application  RMS_1795603620_1B3553   (made in the parent portal: RMS_1795603620_P1B3553)
//   invoice      RMS_inv1795603620a1b2c3
// The letters are those of the admission numbers (Settings > School & Term). Numbers already
// given out are never changed; older ones start with GHA_ and go on working everywhere.

require_once __DIR__ . '/../super-admin/academics/admission-number.php';

if (!function_exists('school_ref_letters')) {
    /** The school's letters: "RMS/2026/" gives RMS. RIN when the school has none yet. */
    function school_ref_letters(PDO $pdo): string
    {
        static $letters = null;
        if ($letters === null) {
            $letters = '';
            try {
                if (preg_match('/[A-Za-z]+/', admission_prefix_saved($pdo), $m)) {
                    $letters = $m[0];
                } elseif (preg_match('/^[A-Za-z]+/', admission_prefix_default($pdo), $m) && $m[0] !== 'ADM') {
                    $letters = $m[0]; // ADM: the school has no name yet
                }
            } catch (PDOException $e) {
                error_log('school_ref_letters: ' . $e->getMessage());
            }
            $letters = strtoupper(substr($letters, 0, 6)) ?: 'RIN';
        }
        return $letters;
    }

    /** Number for a new application: not guessable, never shared by two families. */
    function new_application_ref(PDO $pdo, bool $parentPortal = false): string
    {
        return school_ref_letters($pdo) . '_' . time() . '_' . ($parentPortal ? 'P' : '') . strtoupper(bin2hex(random_bytes(3)));
    }

    /** Number for a new fee invoice. */
    function new_invoice_ref(PDO $pdo): string
    {
        return school_ref_letters($pdo) . '_inv' . time() . bin2hex(random_bytes(3));
    }
}
