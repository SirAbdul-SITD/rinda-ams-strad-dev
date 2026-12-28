<?php
// Shared admission-number generator (Admit New Student, Grant Admission, Import).
// Uses the highest number already issued, so a deleted or out-of-order
// student never causes a duplicate. Existing numbers are never changed: the
// prefix (Settings > School & Term) only applies to pupils admitted later.
declare(strict_types=1);

const ADMISSION_PREFIX_SETTING = 'admission_prefix';

/** The prefix saved by the school, or '' when it has not chosen one. */
function admission_prefix_saved(PDO $pdo): string
{
    try {
        $st = $pdo->prepare('SELECT value FROM app_settings WHERE name = ?');
        $st->execute([ADMISSION_PREFIX_SETTING]);
        return trim((string) $st->fetchColumn());
    } catch (PDOException $e) {
        return ''; // app_settings is made on first use
    }
}

/** The prefix used when none is saved. */
function admission_prefix_default(PDO $pdo): string
{
    // A school already numbering in the original style carries on with it.
    if ($pdo->query("SELECT 1 FROM students WHERE admission_no LIKE 'GHA/2017/%' LIMIT 1")->fetchColumn()) {
        return 'GHA/2017/';
    }
    // Any other school: its initials and the year, e.g. "Bright Star School" -> BSS/2026/
    $name = '';
    try {
        $name = (string) $pdo->query('SELECT school_name FROM general_settings ORDER BY id LIMIT 1')->fetchColumn();
    } catch (PDOException $e) {
        // no settings yet
    }
    $year = '/' . date('Y') . '/';
    $prefix = admission_initials($name) . $year;
    // Names with Yoruba letters or 's used to be cut in pieces ("OWEMSS/2026/"): a school that has
    // given out numbers like that this year goes on with them.
    $before = admission_initials_before($name) . $year;
    if ($before !== $prefix) {
        $st = $pdo->prepare('SELECT 1 FROM students WHERE admission_no LIKE ? LIMIT 1');
        $st->execute([addcslashes($before, '\\%_') . '%']);
        if ($st->fetchColumn()) {
            return $before;
        }
    }
    return $prefix;
}

/** One plain letter for each word of the school's name: "Olúwaṣeun Model School's" -> OMS. */
function admission_initials(string $name): string
{
    $initials = '';
    $name = (string) preg_replace("/['\x{2018}\x{2019}\x{02BC}`]/u", '', mb_scrub($name, 'UTF-8'));
    foreach (preg_split('/[^\p{L}\p{M}\p{N}]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
        if (in_array(mb_strtolower($word), ['and', 'of', 'the', 'for'], true)) {
            continue;
        }
        $first = mb_strtoupper(mb_substr($word, 0, 1));
        // The plain letter: Á, À, Ẹ, Ọ, Ṣ and the like without their marks, and the hooked Hausa and Igbo letters.
        if (class_exists('Normalizer')) {
            $first = mb_substr((string) Normalizer::normalize($first, Normalizer::FORM_D), 0, 1);
        }
        $first = strtr($first, ['Ɓ' => 'B', 'Ɗ' => 'D', 'Ƙ' => 'K', 'Ƴ' => 'Y', 'Ẹ' => 'E', 'Ọ' => 'O', 'Ṣ' => 'S', 'Ị' => 'I', 'Ụ' => 'U', 'Ṅ' => 'N',
            'Ń' => 'N', 'Ǹ' => 'N', 'Ñ' => 'N', 'Ç' => 'C', 'Ə' => 'E', 'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U']);
        if (preg_match('/^[A-Z0-9]$/D', $first)) {
            $initials .= $first;
        }
    }
    return $initials !== '' ? substr($initials, 0, 6) : 'ADM';
}

/** The initials as they were worked out before, only to recognise numbers already given out. */
function admission_initials_before(string $name): string
{
    $initials = '';
    foreach (preg_split('/[^A-Za-z0-9]+/', $name, -1, PREG_SPLIT_NO_EMPTY) as $word) {
        if (!in_array(strtolower($word), ['and', 'of', 'the', 'for'], true)) {
            $initials .= strtoupper($word[0]);
        }
    }
    return $initials !== '' ? substr($initials, 0, 6) : 'ADM';
}

function admission_prefix(PDO $pdo): string
{
    $saved = admission_prefix_saved($pdo);
    return $saved !== '' ? $saved : admission_prefix_default($pdo);
}

/** Why a typed prefix cannot be used, or '' when it is fine (blank = automatic). */
function admission_prefix_error(string $prefix): string
{
    return $prefix === '' || preg_match('#^[A-Za-z0-9][A-Za-z0-9/._-]{0,19}$#D', $prefix) ? ''
        : 'The admission number prefix can have up to 20 letters, numbers, and / - . _ and must start with a letter or number.';
}

function next_admission_no(PDO $pdo): string
{
    $prefix = admission_prefix($pdo);
    // Only numbers of the form prefix + digits count ("2" must not read "2017/0001" as 17).
    $stmt = $pdo->prepare('SELECT MAX(CAST(SUBSTRING(admission_no, ?) AS UNSIGNED))
        FROM students WHERE admission_no LIKE ? AND SUBSTRING(admission_no, ?) REGEXP ?');
    $from = strlen($prefix) + 1;
    $stmt->execute([$from, addcslashes($prefix, '\\%_') . '%', $from, '^[0-9]{1,15}$']);
    $next = (int) $stmt->fetchColumn() + 1;
    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}
