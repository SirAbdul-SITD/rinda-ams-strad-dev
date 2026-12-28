<?php
/**
 * The picture shown for a pupil or a member of staff without a photo of their own.
 *
 * uploads/student-profiles/1.jpeg and 2.jpeg (and the same two for staff) show the uniform and
 * badge of the first school, so only that school sees them. Every other school gets a plain drawn
 * person, or a frame with the initials on printed cards. A school that has put its own pictures
 * in place of those files keeps them: only the files we ship are left out (compared by content).
 *
 *   person_picture($student['photo'], $student['gender'], '../../uploads/student-profiles/')
 *
 * All addresses are returned as they are: escape them when printing.
 */
require_once __DIR__ . '/school-logo.php';

if (!function_exists('person_picture')) {
    /** The two pictures we ship (md5). */
    define('PERSON_SHIPPED_PICTURES', ['410f2fe3e963e2ec8ef533983a2551b8', 'd411d9b66723c05a2ddeefe6413c4e43']);

    /** Is this file (1.jpeg or 2.jpeg) one that must not be shown at this school? $kind is 'student' or 'staff'. */
    function person_picture_hidden(string $file, string $kind): bool
    {
        static $known = [];
        if (!in_array($file, ['1.jpeg', '2.jpeg'], true)) {
            return false;
        }
        return $known[$kind . $file] ??= !school_is_first()
            && in_array((string) @md5_file(school_logo_root() . "/uploads/$kind-profiles/$file"), PERSON_SHIPPED_PICTURES + ['none' => ''], true);
    }

    /** The person's own photo file, or '' when there is none. */
    function person_photo(?string $saved, string $kind = 'student'): string
    {
        $p = basename(trim((string) $saved));
        return $p !== '' && !person_picture_hidden($p, $kind) && is_file(school_logo_root() . "/uploads/$kind-profiles/$p") ? $p : '';
    }

    /** Address of the picture to show. $base is the address of the photo folder, ending in "/" (or in "?f="). */
    function person_picture(?string $saved, ?string $gender, string $base, string $kind = 'student'): string
    {
        $p = person_photo($saved, $kind);
        if ($p === '') {
            $n = strtolower(trim((string) $gender)) === 'female' ? 2 : 1;
            if (person_picture_hidden("$n.jpeg", $kind)) {
                return neutral_picture("person-$n.svg");
            }
            $p = "$n.jpeg";
        }
        return $base . rawurlencode($p);
    }

    /** The same for a printed card: without a photo, a plain frame with the initials (the first school keeps its picture). */
    function person_card_picture(string $name, ?string $saved, ?string $gender, string $base): string
    {
        $src = person_picture($saved, $gender, $base);
        if (strpos($src, 'data:') !== 0) {
            return $src;
        }
        $w = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $i = mb_strtoupper(mb_substr($w[0] ?? '', 0, 1) . (count($w) > 1 ? mb_substr((string) end($w), 0, 1) : ''));
        return 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 88 108"><path fill="#fff" stroke="#9aa3b2" stroke-width="2" d="M1 1h86v106H1z"/>'
            . '<text x="44" y="66" font-family="Arial, sans-serif" font-size="34" font-weight="700" text-anchor="middle" fill="#6b7280">' . htmlspecialchars($i, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</text></svg>');
    }
}
